<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Policy;
use App\Models\DataDetail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Services\ViewTracker;


class DashboardController extends Controller
{
    public function index()
    {
        $statisticsCards = [
            [
                'title' => 'Total Policies',
                'value' => $this->getTotalPolicies(),
                'icon' => 'fas fa-file-alt',
                'color' => 'primary'
            ],
            [
                'title' => 'Active Users',
                'value' => $this->getActiveUsers(),
                'icon' => 'fas fa-users',
                'color' => 'success'
            ],
            [
                'title' => 'Data Sources',
                'value' => $this->getDataSources(),
                'icon' => 'fas fa-database',
                'color' => 'info'
            ],
            // [
            //     'title' => 'My Total Views', // Changed to clarify it's user-specific
            //     'value' => $this->getTotalViews(),
            //     'icon' => 'fas fa-eye',
            //     'color' => 'warning'
            // ]
        ];

        $mostViewedItems = $this->getMostViewedItems();
        $recentActivities = $this->getRecentActivities();

        return view('dashboard', compact(
            'statisticsCards',
            'mostViewedItems',
            'recentActivities'
        ));
    }

    /**
     * Get total policies for the user's company
     */
    private function getTotalPolicies()
    {
        try {
            if (!Auth::check()) {
                return 0;
            }

            $userCompany = Auth::user()->company_name;
            
            return Policy::whereHas('user', function($query) use ($userCompany) {
                $query->where('company_name', $userCompany);
            })->count();
        } catch (\Exception $e) {
            Log::error('Error getting total policies: ' . $e->getMessage());
            return Policy::count(); // Fallback to all policies
        }
    }

    /**
     * Get active users in the same company
     */
    private function getActiveUsers()
    {
        try {
            if (!Auth::check()) {
                return User::where('last_login_at', '>=', Carbon::now()->subDays(30))->count();
            }

            $userCompany = Auth::user()->company_name;
            
            return User::where('company_name', $userCompany)
                ->where('last_login_at', '>=', Carbon::now()->subDays(30))
                ->count();
        } catch (\Exception $e) {
            Log::error('Error getting active users: ' . $e->getMessage());
            return User::count(); // Fallback to all users
        }
    }
       
    /**
     * Get most viewed items for the current user (instance method)
     */
    private function getMostViewedItems()
    {
        try {
            if (!Auth::check()) {
                return $this->getDefaultMostViewedItems();
            }
            
            $userId = Auth::id();
            
            // Get user-specific activities from ViewTracker
            $activities = ViewTracker::getUserActivities($userId, 1000);
            $itemStats = [];
            
            // Count views per item for this user
            foreach ($activities as $activity) {
                if ($activity['type'] === 'view' && isset($activity['model_type']) && isset($activity['model_id'])) {
                    $key = $activity['model_type'] . ':' . $activity['model_id'];
                    
                    if (!isset($itemStats[$key])) {
                        $itemStats[$key] = [
                            'model_type' => $activity['model_type'],
                            'model_id' => $activity['model_id'],
                            'views' => 0,
                            'last_viewed' => 0
                        ];
                    }
                    
                    $itemStats[$key]['views']++;
                    $itemStats[$key]['last_viewed'] = max($itemStats[$key]['last_viewed'], $activity['timestamp']);
                }
            }
            
            // Sort by view count
            uasort($itemStats, function($a, $b) {
                return $b['views'] - $a['views'];
            });
            
            // Convert to format expected by the view
            $mostViewedItems = [];
            $limit = 10;
            $count = 0;
            
            foreach ($itemStats as $key => $stats) {
                if ($count >= $limit) break;
                
                // Get the actual model instance
                $item = $this->getItemById($stats['model_type'], $stats['model_id']);
                
                if ($item) {
                    $mostViewedItems[] = [
                        'name' => $this->getModelName($item),
                        'description' => $this->getItemDescription($item, $stats['model_type']),
                        'views' => $stats['views'],
                        'icon' => $this->getIconForItem($stats['model_type']),
                        'last_viewed' => Carbon::createFromTimestamp($stats['last_viewed']),
                        'type' => $this->getDisplayType($stats['model_type'])
                    ];
                    $count++;
                }
            }
            
            return empty($mostViewedItems) ? $this->getDefaultMostViewedItems() : $mostViewedItems;
            
        } catch (\Exception $e) {
            Log::error("Error getting most viewed items: " . $e->getMessage());
            return $this->getDefaultMostViewedItems();
        }
    }

    /**
     * Get data sources for the user's company
     */
    private function getDataSources()
    {
        try {
            if (!Auth::check()) {
                return DataDetail::count();
            }

            $userCompany = Auth::user()->company_name;
            
            return DataDetail::whereHas('user', function($query) use ($userCompany) {
                $query->where('company_name', $userCompany);
            })->count();
        } catch (\Exception $e) {
            Log::error('Error getting data sources: ' . $e->getMessage());
            return DataDetail::count(); // Fallback to all data sources
        }
    }

    /**
     * Get total views by the current user (user-specific)
     */
    private function getTotalViews()
    {
        try {
            if (!Auth::check()) {
                return 0;
            }

            return ViewTracker::getUserTotalViews(Auth::id(), 30);
        } catch (\Exception $e) {
            Log::error('Error getting user total views: ' . $e->getMessage());
            // Fallback to old cache method
            $totalViews = 0;
            $allViews = Cache::get('all_item_views', []);
            
            foreach ($allViews as $itemViews) {
                $totalViews += count($itemViews);
            }
            
            return $totalViews;
        }
    }
    
    /**
     * Get recent activities for the current user (CHANGED: Now user-specific)
     */
    private function getRecentActivities()
    {
        try {
            if (!Auth::check()) {
                return $this->getDefaultRecentActivities();
            }

            // Use ViewTracker to get user-specific activities instead of global activities
            $activities = ViewTracker::getUserActivities(Auth::id(), 10);
            
            if (empty($activities)) {
                return $this->getDefaultRecentActivities();
            }
            
            return array_map(function($activity) {
                return [
                    'description' => $activity['description'],
                    'type' => $this->mapActivityType($activity['type']),
                    'icon' => $this->getIconForActivity($activity['type']),
                    'created_at' => Carbon::createFromTimestamp($activity['timestamp'])
                ];
            }, $activities);

        } catch (\Exception $e) {
            Log::error('Error getting user recent activities: ' . $e->getMessage());
            return $this->getDefaultRecentActivities();
        }
    }

    /**
     * Default most viewed items when no data available
     */
    private function getDefaultMostViewedItems()
    {
        return [
            [
                'name' => 'No items viewed yet',
                'description' => 'Start exploring policies and data sources to see your most viewed items here',
                'views' => 0,
                'icon' => 'fas fa-info-circle',
                'last_viewed' => Carbon::now(),
                'type' => 'System'
            ]
        ];
    }

    /**
     * Default recent activities when no user data available
     */
    private function getDefaultRecentActivities()
    {
        return [
            [
                'description' => 'Welcome to your dashboard! Your activities will appear here as you use the system.',
                'type' => 'info',
                'icon' => 'fas fa-info-circle',
                'created_at' => Carbon::now()
            ]
        ];
    }

    /**
     * Get model name safely
     */
    private function getModelName($model)
    {
        return $model->name ?? 
               $model->policy_name ?? 
               $model->data_name ?? 
               $model->connection_name ?? 
               'Unknown Item';
    }

    /**
     * Map activity type to display type
     */
    private function mapActivityType($type)
    {
        $typeMap = [
            'view' => 'info',
            'create' => 'success',
            'update' => 'warning',
            'edit' => 'warning',
            'delete' => 'danger',
            'login' => 'success',
            'logout' => 'secondary',
            'error' => 'danger',
            'test' => 'primary'
        ];
        
        return $typeMap[strtolower($type)] ?? 'info';
    }

    // Helper methods
    private function getItemById($modelType, $id)
    {
        try {
            // Handle both full namespace and simple class names
            $cleanModelType = class_basename($modelType);
            
            switch ($cleanModelType) {
                case 'Policy':
                    return Policy::find($id);
                case 'DataDetail':
                    return DataDetail::find($id);
                default:
                    return null;
            }
        } catch (\Exception $e) {
            Log::error('Error getting item by ID: ' . $e->getMessage());
            return null;
        }
    }

    private function getItemDescription($item, $modelType)
    {
        // Try multiple description fields
        $description = $item->description ?? 
                      $item->policy_description ?? 
                      $item->data_description ?? 
                      null;

        if ($description) {
            return strlen($description) > 100 ? 
                   substr($description, 0, 100) . '...' : 
                   $description;
        }
        
        $cleanModelType = class_basename($modelType);
        
        switch ($cleanModelType) {
            case 'Policy':
                return 'Policy document - ' . ($item->policy_type ?? 'General Policy');
            case 'DataDetail':
                return 'Data source - ' . ($item->data_type ?? 'Data Information');
            default:
                return 'System item';
        }
    }

    private function getIconForItem($modelType)
    {
        $cleanModelType = class_basename($modelType);
        
        switch ($cleanModelType) {
            case 'Policy':
                return 'fas fa-file-alt';
            case 'DataDetail':
                return 'fas fa-database';
            case 'DatabaseConnection':
                return 'fas fa-plug';
            case 'DataLineage':
                return 'fas fa-project-diagram';
            default:
                return 'fas fa-file';
        }
    }

    private function getDisplayType($modelType)
    {
        $cleanModelType = class_basename($modelType);
        
        switch ($cleanModelType) {
            case 'Policy':
                return 'Policy';
            case 'DataDetail':
                return 'Data Source';
            case 'DatabaseConnection':
                return 'Database Connection';
            case 'DataLineage':
                return 'Data Lineage';
            default:
                return 'Item';
        }
    }

    private function getIconForActivity($type)
    {
        switch (strtolower($type)) {
            case 'view':
                return 'fas fa-eye';
            case 'create':
                return 'fas fa-plus-circle';
            case 'success':
                return 'fas fa-check-circle';
            case 'update':
            case 'edit':
                return 'fas fa-edit';
            case 'delete':
            case 'danger':
                return 'fas fa-trash-alt';
            case 'login':
                return 'fas fa-sign-in-alt';
            case 'logout':
                return 'fas fa-sign-out-alt';
            case 'test':
                return 'fas fa-flask';
            case 'error':
                return 'fas fa-exclamation-triangle';
            case 'info':
                return 'fas fa-info-circle';
            case 'warning':
                return 'fas fa-exclamation-circle';
            default:
                return 'fas fa-circle';
        }
    }
}