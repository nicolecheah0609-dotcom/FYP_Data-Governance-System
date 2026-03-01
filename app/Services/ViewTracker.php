<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;
use Carbon\Carbon;

class ViewTracker
{
    const CACHE_KEY = 'all_item_views';
    const ACTIVITIES_KEY = 'recent_activities';
    const USER_ACTIVITIES_KEY = 'user_activities_';
    const DAILY_VIEWS_KEY = 'daily_views';
    const CACHE_DURATION = 60 * 24 * 7; // 1 week
    const MAX_ACTIVITIES = 100;
    const MAX_USER_ACTIVITIES = 50;

    /**
     * Track an activity - MAIN METHOD for data catalog tracking
     */
    public static function trackActivity($userId, $type, $description, $modelType = null, $modelId = null)
    {
        try {
            $activity = [
                'user_id' => $userId,
                'type' => $type,
                'description' => $description,
                'timestamp' => time(),
                'model_type' => $modelType,
                'model_id' => $modelId,
                'ip_address' => Request::ip(),
                'user_agent' => Request::userAgent()
            ];
            
            self::recordActivity($activity);
            
            // Also record as a view if it's a view activity
            if ($type === 'view' && $modelType && $modelId) {
                self::recordViewByTypeAndId($modelType, $modelId, $userId);
            }
            
            Log::info('Data catalog activity tracked:', [
                'user_id' => $userId,
                'type' => $type,
                'model_type' => $modelType,
                'model_id' => $modelId,
                'description' => $description
            ]);
            
        } catch (\Exception $e) {
            Log::error("Error tracking data catalog activity: " . $e->getMessage());
        }
    }

    /**
     * Record a view by model type and ID (for data catalog items)
     */
    public static function recordViewByTypeAndId($modelType, $modelId, $userId = null)
    {
        try {
            $userId = $userId ?? Auth::id();
            $itemKey = $modelType . ':' . $modelId;
            $viewKey = self::getViewKey($userId);
            
            // Get existing views
            $allViews = Cache::get(self::CACHE_KEY, []);
            
            // Initialize item views if not exists
            if (!isset($allViews[$itemKey])) {
                $allViews[$itemKey] = [];
            }
            
            // For data catalog, allow more frequent tracking (every hour instead of daily)
            $now = Carbon::now();
            $hourKey = $viewKey . '_' . $now->format('Y-m-d-H');
            
            if (!isset($allViews[$itemKey][$hourKey])) {
                // Record new view
                $allViews[$itemKey][$hourKey] = [
                    'timestamp' => time(),
                    'user_id' => $userId,
                    'ip_address' => Request::ip(),
                    'user_agent' => Request::userAgent(),
                    'date' => $now->format('Y-m-d'),
                    'hour' => $now->format('H')
                ];
                
                // Store back to cache
                Cache::put(self::CACHE_KEY, $allViews, now()->addMinutes(self::CACHE_DURATION));
                
                // Update daily statistics
                self::updateDailyStats($modelType, $now->format('Y-m-d'));
                
                Log::info("Data catalog view recorded: {$itemKey}", [
                    'user_id' => $userId,
                    'model_type' => $modelType,
                    'model_id' => $modelId
                ]);
            }
            
        } catch (\Exception $e) {
            Log::error("Error recording data catalog view: " . $e->getMessage());
        }
    }

    /**
     * Record a view for a specific model (existing method - enhanced for data catalog)
     */
    public static function recordView($model, $userId = null)
    {
        try {
            $userId = $userId ?? Auth::id();
            $itemKey = self::getItemKey($model);
            $viewKey = self::getViewKey($userId);
            
            // Get existing views
            $allViews = Cache::get(self::CACHE_KEY, []);
            
            // Initialize item views if not exists
            if (!isset($allViews[$itemKey])) {
                $allViews[$itemKey] = [];
            }
            
            // For data catalog, track hourly instead of daily to capture more granular usage
            $now = Carbon::now();
            $hourKey = $viewKey . '_' . $now->format('Y-m-d-H');
            
            if (!isset($allViews[$itemKey][$hourKey])) {
                // Record new view
                $allViews[$itemKey][$hourKey] = [
                    'timestamp' => time(),
                    'user_id' => $userId,
                    'ip_address' => Request::ip(),
                    'user_agent' => Request::userAgent(),
                    'date' => $now->format('Y-m-d'),
                    'hour' => $now->format('H')
                ];
                
                // Store back to cache
                Cache::put(self::CACHE_KEY, $allViews, now()->addMinutes(self::CACHE_DURATION));
                
                // Record activity using trackActivity method
                self::trackActivity(
                    $userId,
                    'view',
                    self::getViewDescription($model, $userId),
                    get_class($model),
                    $model->id
                );
                
                // Update daily statistics
                self::updateDailyStats($model, $now->format('Y-m-d'));
            }
            
        } catch (\Exception $e) {
            Log::error("Error recording view: " . $e->getMessage());
        }
    }

    /**
     * Record an activity (stores both global and user-specific)
     */
    public static function recordActivity($activity)
    {
        try {
            $userId = $activity['user_id'] ?? Auth::id();
            
            // Ensure timestamp is set
            if (!isset($activity['timestamp'])) {
                $activity['timestamp'] = time();
            }
            
            // Store global activities (for admin/system overview)
            $activities = Cache::get(self::ACTIVITIES_KEY, []);
            $activities[] = array_merge($activity, [
                'id' => uniqid(),
                'created_at' => now()->toISOString()
            ]);
            
            if (count($activities) > self::MAX_ACTIVITIES) {
                $activities = array_slice($activities, -self::MAX_ACTIVITIES);
            }
            Cache::put(self::ACTIVITIES_KEY, $activities, now()->addMinutes(self::CACHE_DURATION));
            
            // Store user-specific activities (this is what the dashboard uses)
            if ($userId) {
                $userActivitiesKey = self::USER_ACTIVITIES_KEY . $userId;
                $userActivities = Cache::get($userActivitiesKey, []);
                
                $userActivities[] = array_merge($activity, [
                    'id' => uniqid(),
                    'created_at' => now()->toISOString()
                ]);
                
                if (count($userActivities) > self::MAX_USER_ACTIVITIES) {
                    $userActivities = array_slice($userActivities, -self::MAX_USER_ACTIVITIES);
                }
                
                Cache::put($userActivitiesKey, $userActivities, now()->addMinutes(self::CACHE_DURATION));
                
                Log::info("User activity stored for data catalog", [
                    'user_id' => $userId,
                    'activity_type' => $activity['type'],
                    'cache_key' => $userActivitiesKey,
                    'total_activities' => count($userActivities)
                ]);
            }
            
        } catch (\Exception $e) {
            Log::error("Error recording activity: " . $e->getMessage());
            Log::error("Activity data: " . json_encode($activity));
        }
    }

    /**
     * Get recent activities for a specific user
     */
    public static function getUserActivities($userId = null, $limit = 10)
    {
        try {
            $userId = $userId ?? Auth::id();
            
            if (!$userId) {
                Log::warning('getUserActivities called without user ID');
                return [];
            }
            
            $userActivitiesKey = self::USER_ACTIVITIES_KEY . $userId;
            $activities = Cache::get($userActivitiesKey, []);
            
            Log::info("Getting user activities for data catalog", [
                'user_id' => $userId,
                'cache_key' => $userActivitiesKey,
                'found_activities' => count($activities)
            ]);
            
            if (empty($activities)) {
                return [];
            }
            
            // Sort by timestamp descending
            usort($activities, function($a, $b) {
                $timestampA = $a['timestamp'] ?? 0;
                $timestampB = $b['timestamp'] ?? 0;
                return $timestampB - $timestampA;
            });
            
            return array_slice($activities, 0, $limit);
            
        } catch (\Exception $e) {
            Log::error("Error getting user activities: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get user's total views (enhanced for data catalog)
     */
    public static function getUserTotalViews($userId = null, $days = 30)
    {
        try {
            $userId = $userId ?? Auth::id();
            
            if (!$userId) {
                return 0;
            }
            
            $allViews = Cache::get(self::CACHE_KEY, []);
            $totalViews = 0;
            $cutoffDate = Carbon::now()->subDays($days);
            
            foreach ($allViews as $itemKey => $views) {
                foreach ($views as $viewData) {
                    if (isset($viewData['user_id']) && 
                        $viewData['user_id'] == $userId && 
                        isset($viewData['timestamp']) && 
                        $viewData['timestamp'] >= $cutoffDate->timestamp) {
                        
                        $totalViews++;
                    }
                }
            }
            
            Log::info("Data catalog total views calculated", [
                'user_id' => $userId,
                'days' => $days,
                'total_views' => $totalViews
            ]);
            
            return $totalViews;
            
        } catch (\Exception $e) {
            Log::error("Error getting user total views: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get most viewed data catalog items for a specific user
     */
    public static function getUserMostViewedItems($userId = null, $limit = 10, $days = 30)
    {
        try {
            $userId = $userId ?? Auth::id();
            
            if (!$userId) {
                return [];
            }
            
            $allViews = Cache::get(self::CACHE_KEY, []);
            $itemStats = [];
            $cutoffDate = Carbon::now()->subDays($days);
            
            foreach ($allViews as $itemKey => $views) {
                $userViewCount = 0;
                $lastViewTime = 0;
                
                // Count views by this specific user
                foreach ($views as $viewKey => $viewData) {
                    if (isset($viewData['user_id']) && 
                        $viewData['user_id'] == $userId && 
                        isset($viewData['timestamp']) && 
                        $viewData['timestamp'] >= $cutoffDate->timestamp) {
                        
                        $userViewCount++;
                        if ($viewData['timestamp'] > $lastViewTime) {
                            $lastViewTime = $viewData['timestamp'];
                        }
                    }
                }
                
                if ($userViewCount > 0) {
                    [$modelType, $modelId] = explode(':', $itemKey);
                    
                    $itemStats[] = [
                        'item_key' => $itemKey,
                        'model_type' => $modelType,
                        'model_id' => $modelId,
                        'views' => $userViewCount,
                        'last_viewed' => $lastViewTime > 0 ? Carbon::createFromTimestamp($lastViewTime) : null
                    ];
                }
            }
            
            // Sort by views and limit
            usort($itemStats, function($a, $b) {
                return $b['views'] - $a['views'];
            });
            
            return array_slice($itemStats, 0, $limit);
            
        } catch (\Exception $e) {
            Log::error("Error getting user most viewed items: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Create comprehensive test data for data catalog (Policies, DataDetails, DatabaseConnections)
     */
    public static function createDataCatalogTestData($userId = null)
    {
        try {
            $userId = $userId ?? Auth::id();
            
            if (!$userId) {
                Log::warning('Cannot create test data without user ID');
                return false;
            }
            
            // Create comprehensive data catalog test activities
            $testActivities = [
                // Policy activities
                [
                    'type' => 'view',
                    'description' => 'Viewed Privacy Policy - Data handling and user privacy guidelines',
                    'model_type' => 'App\\Models\\Policy',
                    'model_id' => 1
                ],
                [
                    'type' => 'view',
                    'description' => 'Viewed Data Retention Policy - Guidelines for data storage and deletion',
                    'model_type' => 'App\\Models\\Policy',
                    'model_id' => 2
                ],
                [
                    'type' => 'view',
                    'description' => 'Viewed Security Policy - Access control and data protection measures',
                    'model_type' => 'App\\Models\\Policy',
                    'model_id' => 3
                ],
                
                // DataDetail activities
                [
                    'type' => 'view',
                    'description' => 'Viewed Customer Database - Contains customer information and transaction history',
                    'model_type' => 'App\\Models\\DataDetail',
                    'model_id' => 1
                ],
                [
                    'type' => 'view',
                    'description' => 'Viewed Sales Analytics Dataset - Monthly sales performance data',
                    'model_type' => 'App\\Models\\DataDetail',
                    'model_id' => 2
                ],
                [
                    'type' => 'view',
                    'description' => 'Viewed Inventory System - Product stock and warehouse management data',
                    'model_type' => 'App\\Models\\DataDetail',
                    'model_id' => 3
                ],
                [
                    'type' => 'view',
                    'description' => 'Viewed HR Database - Employee records and payroll information',
                    'model_type' => 'App\\Models\\DataDetail',
                    'model_id' => 4
                ],
                
                // DatabaseConnection activities
                [
                    'type' => 'view',
                    'description' => 'Viewed Production MySQL Database - Main production database connection',
                    'model_type' => 'App\\Models\\DatabaseConnection',
                    'model_id' => 1
                ],
                [
                    'type' => 'view',
                    'description' => 'Viewed Analytics PostgreSQL - Data warehouse connection for reporting',
                    'model_type' => 'App\\Models\\DatabaseConnection',
                    'model_id' => 2
                ],
                
                // Create/Update activities
                [
                    'type' => 'create',
                    'description' => 'Created new data source connection: Development MySQL Database',
                    'model_type' => 'App\\Models\\DataDetail',
                    'model_id' => 5
                ],
                [
                    'type' => 'update',
                    'description' => 'Updated data source metadata for Customer Database',
                    'model_type' => 'App\\Models\\DataDetail',
                    'model_id' => 1
                ],
                [
                    'type' => 'create',
                    'description' => 'Created new database connection: Staging Environment',
                    'model_type' => 'App\\Models\\DatabaseConnection',
                    'model_id' => 3
                ],
                [
                    'type' => 'update',
                    'description' => 'Updated Privacy Policy - Added GDPR compliance section',
                    'model_type' => 'App\\Models\\Policy',
                    'model_id' => 1
                ]
            ];
            
            foreach ($testActivities as $activity) {
                self::trackActivity(
                    $userId,
                    $activity['type'],
                    $activity['description'],
                    $activity['model_type'],
                    $activity['model_id']
                );
                
                // Add some delay to create different timestamps
                usleep(100000); // 0.1 second delay
            }
            
            Log::info("Comprehensive data catalog test data created for user ID: " . $userId);
            return true;
            
        } catch (\Exception $e) {
            Log::error("Error creating data catalog test data: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Clear user-specific data
     */
    public static function clearUserData($userId = null)
    {
        try {
            $userId = $userId ?? Auth::id();
            
            if ($userId) {
                $userActivitiesKey = self::USER_ACTIVITIES_KEY . $userId;
                Cache::forget($userActivitiesKey);
                Log::info("Cleared user data for user ID: " . $userId);
            }
        } catch (\Exception $e) {
            Log::error("Error clearing user data: " . $e->getMessage());
        }
    }

    // Other existing methods...
    public static function getRecentActivities($limit = 10)
    {
        try {
            $activities = Cache::get(self::ACTIVITIES_KEY, []);
            
            usort($activities, function($a, $b) {
                $timestampA = $a['timestamp'] ?? 0;
                $timestampB = $b['timestamp'] ?? 0;
                return $timestampB - $timestampA;
            });
            
            return array_slice($activities, 0, $limit);
            
        } catch (\Exception $e) {
            Log::error("Error getting recent activities: " . $e->getMessage());
            return [];
        }
    }

    public static function getItemViews($model, $days = 30)
    {
        try {
            $itemKey = self::getItemKey($model);
            $allViews = Cache::get(self::CACHE_KEY, []);
            
            if (!isset($allViews[$itemKey])) {
                return 0;
            }
            
            $cutoffDate = Carbon::now()->subDays($days);
            $viewCount = 0;
            
            foreach ($allViews[$itemKey] as $view) {
                if (isset($view['timestamp']) && $view['timestamp'] >= $cutoffDate->timestamp) {
                    $viewCount++;
                }
            }
            
            return $viewCount;
            
        } catch (\Exception $e) {
            Log::error("Error getting item views: " . $e->getMessage());
            return 0;
        }
    }

    public static function getMostViewedItems($limit = 10, $days = 30)
    {
        try {
            $allViews = Cache::get(self::CACHE_KEY, []);
            $itemStats = [];
            
            foreach ($allViews as $itemKey => $views) {
                $viewCount = self::getViewCountFromData($views, $days);
                
                if ($viewCount > 0) {
                    [$modelType, $modelId] = explode(':', $itemKey);
                    
                    $itemStats[] = [
                        'item_key' => $itemKey,
                        'model_type' => $modelType,
                        'model_id' => $modelId,
                        'views' => $viewCount,
                        'last_viewed' => self::getLastViewedFromData($views)
                    ];
                }
            }
            
            usort($itemStats, function($a, $b) {
                return $b['views'] - $a['views'];
            });
            
            return array_slice($itemStats, 0, $limit);
            
        } catch (\Exception $e) {
            Log::error("Error getting most viewed items: " . $e->getMessage());
            return [];
        }
    }

    public static function getDailyStats($days = 30)
    {
        try {
            $dailyViews = Cache::get(self::DAILY_VIEWS_KEY, []);
            $stats = [];
            
            for ($i = $days - 1; $i >= 0; $i--) {
                $date = Carbon::now()->subDays($i)->format('Y-m-d');
                $stats[$date] = $dailyViews[$date] ?? 0;
            }
            
            return $stats;
            
        } catch (\Exception $e) {
            Log::error("Error getting daily stats: " . $e->getMessage());
            return [];
        }
    }

    public static function clearAllData()
    {
        try {
            Cache::forget(self::CACHE_KEY);
            Cache::forget(self::ACTIVITIES_KEY);
            Cache::forget(self::DAILY_VIEWS_KEY);
            Log::info("Cleared all ViewTracker data");
        } catch (\Exception $e) {
            Log::error("Error clearing all data: " . $e->getMessage());
        }
    }

    // Private helper methods
    private static function getItemKey($model)
    {
        return get_class($model) . ':' . $model->id;
    }

    private static function getViewKey($userId)
    {
        return $userId ? "user_{$userId}" : "session_" . Session::getId();
    }

    private static function getViewDescription($model, $userId)
    {
        $userName = $userId ? (Auth::user()->name ?? 'User') : 'Anonymous';
        $itemType = class_basename($model);
        
        // Enhanced name detection for different model types
        $itemName = $model->name ?? 
                   $model->policy_name ?? 
                   $model->data_name ?? 
                   $model->connection_name ?? 
                   $model->database_name ?? 
                   $model->title ?? 
                   "#{$model->id}";
        
        return "{$userName} viewed {$itemType}: {$itemName}";
    }

    private static function updateDailyStats($modelOrType, $date)
    {
        try {
            $dailyViews = Cache::get(self::DAILY_VIEWS_KEY, []);
            
            if (!isset($dailyViews[$date])) {
                $dailyViews[$date] = 0;
            }
            
            $dailyViews[$date]++;
            
            Cache::put(self::DAILY_VIEWS_KEY, $dailyViews, now()->addMinutes(self::CACHE_DURATION));
        } catch (\Exception $e) {
            Log::error("Error updating daily stats: " . $e->getMessage());
        }
    }

    private static function getViewCountFromData($views, $days)
    {
        $cutoffDate = Carbon::now()->subDays($days);
        $count = 0;
        
        foreach ($views as $view) {
            if (isset($view['timestamp']) && $view['timestamp'] >= $cutoffDate->timestamp) {
                $count++;
            }
        }
        
        return $count;
    }

    private static function getLastViewedFromData($views)
    {
        $lastTimestamp = 0;
        
        foreach ($views as $view) {
            if (isset($view['timestamp']) && $view['timestamp'] > $lastTimestamp) {
                $lastTimestamp = $view['timestamp'];
            }
        }
        
        return $lastTimestamp > 0 ? Carbon::createFromTimestamp($lastTimestamp) : null;
    }
}