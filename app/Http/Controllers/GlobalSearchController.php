<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class GlobalSearchController extends Controller
{
    /**
     * Perform global search
     */
    public function search(Request $request)
    {
        $query = $request->input('query', '');
        
        // Validate input
        if (strlen(trim($query)) < 2) {
            return response()->json([
                'success' => false,
                'message' => 'Query must be at least 2 characters long',
                'data' => [],
                'count' => 0
            ]);
        }

        if (strlen($query) > 100) {
            return response()->json([
                'success' => false,
                'message' => 'Query too long',
                'data' => [],
                'count' => 0
            ]);
        }

        try {
            $results = [];
            
            // Search in different modules
            $results = array_merge($results, $this->searchDatabaseConnections($query));
            $results = array_merge($results, $this->searchNavigation($query));
            $results = array_merge($results, $this->searchPolicies($query));
            $results = array_merge($results, $this->searchDataCatalog($query));
            
            // Remove duplicates
            $results = $this->removeDuplicates($results);
            
            // Sort by relevance score (highest first)
            usort($results, function($a, $b) {
                return $b['score'] <=> $a['score'];
            });
            
            // Limit results to top 10
            $limitedResults = array_slice($results, 0, 10);
            
            return response()->json([
                'success' => true,
                'data' => $limitedResults,
                'count' => count($results),
                'query' => $query
            ]);
            
        } catch (\Exception $e) {
            Log::error('Global search error: ' . $e->getMessage(), [
                'query' => $query,
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Search temporarily unavailable. Please try again.',
                'data' => [],
                'count' => 0
            ], 500);
        }
    }

    /**
     * Get search suggestions
     */
    public function getSearchIndex()
    {
        try {
            return response()->json([
                'success' => true,
                'data' => []
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'data' => []
            ]);
        }
    }

    /**
     * Search in database connections
     */
    private function searchDatabaseConnections($query)
    {
        $results = [];
        $connectionsFile = 'database_connections.json';
        
        try {
            if (Storage::exists($connectionsFile)) {
                $connections = json_decode(Storage::get($connectionsFile), true) ?: [];
                
                foreach ($connections as $connection) {
                    $searchFields = [
                        $connection['name'] ?? '',
                        $connection['type'] ?? '',
                        $connection['host'] ?? '',
                        $connection['database'] ?? ''
                    ];
                    
                    $score = $this->calculateScore($query, $searchFields);
                    
                    if ($score > 0) {
                        $results[] = [
                            'id' => 'db_' . ($connection['id'] ?? uniqid()),
                            'title' => $connection['name'] ?? 'Unnamed Connection',
                            'description' => $this->buildConnectionDescription($connection),
                            'category' => 'Database Connections',
                            'url' => route('database.connection'),
                            'score' => $score,
                            'meta' => "Type: " . ($connection['type'] ?? 'Unknown'),
                            'icon' => 'fas fa-database'
                        ];
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('Error searching database connections: ' . $e->getMessage());
        }
        
        return $results;
    }

    /**
     * Search in navigation items
     */
    private function searchNavigation($query)
    {
        $navigation = [
            [
                'title' => 'Dashboard',
                'description' => 'Main dashboard with system overview and key metrics',
                'url' => route('dashboard'),
                'keywords' => ['home', 'main', 'overview', 'dashboard', 'metrics', 'summary'],
                'icon' => 'fas fa-tachometer-alt'
            ],
            [
                'title' => 'Add Policy',
                'description' => 'Create and manage data governance policies',
                'url' => route('policy_module.policy_list'),
                'keywords' => ['policy', 'add', 'create', 'manage', 'governance', 'rules'],
                'icon' => 'fas fa-shield-alt'
            ],
            [
                'title' => 'Data Catalog',
                'description' => 'Browse and manage your data catalog and assets',
                'url' => route('data_catalog.data_list'),
                'keywords' => ['catalog', 'data', 'browse', 'manage', 'assets', 'inventory'],
                'icon' => 'fas fa-list'
            ],
            [
                'title' => 'Data Lineage',
                'description' => 'View data lineage, flow, and relationships between datasets',
                'url' => route('data_lineage.index'),
                'keywords' => ['lineage', 'relationships', 'flow', 'dependencies', 'tracking'],
                'icon' => 'fas fa-project-diagram'
            ],
            [
                'title' => 'Data Analysis & Quality',
                'description' => 'Analyze data quality, generate reports and insights',
                'url' => route('data_analysis.data_preview_choice'),
                'keywords' => ['analysis', 'quality', 'report', 'data', 'insights', 'metrics'],
                'icon' => 'fas fa-chart-bar'
            ],
            [
                'title' => 'Database Connections',
                'description' => 'Manage database connections and configurations',
                'url' => route('database.connection'),
                'keywords' => ['database', 'connection', 'db', 'mysql', 'postgresql', 'config'],
                'icon' => 'fas fa-database'
            ],
            [
                'title' => 'Audit Log',
                'description' => 'View system audit logs and user activity history',
                'url' => route('audit.log'),
                'keywords' => ['audit', 'log', 'history', 'activity', 'tracking', 'security'],
                'icon' => 'fas fa-file-alt'
            ]
        ];

        $results = [];
        foreach ($navigation as $item) {
            $searchFields = array_merge(
                [$item['title'], $item['description']],
                $item['keywords']
            );
            
            $score = $this->calculateScore($query, $searchFields);
            
            if ($score > 0) {
                $results[] = [
                    'id' => 'nav_' . str_replace(' ', '_', strtolower($item['title'])),
                    'title' => $item['title'],
                    'description' => $item['description'],
                    'category' => 'Navigation',
                    'url' => $item['url'],
                    'score' => $score,
                    'icon' => $item['icon']
                ];
            }
        }

        return $results;
    }

    /**
     * Search in policies
     */
    private function searchPolicies($query)
    {
        $results = [];
        
        $policies = [
            [
                'title' => 'Data Privacy Policy',
                'description' => 'Guidelines for handling personal data and privacy compliance',
                'url' => route('policy_module.policy_list'),
                'keywords' => ['privacy', 'personal', 'gdpr', 'data protection', 'compliance'],
                'status' => 'Active'
            ],
            [
                'title' => 'Data Retention Policy',
                'description' => 'Rules for data storage lifecycle and deletion procedures',
                'url' => route('policy_module.policy_list'),
                'keywords' => ['retention', 'storage', 'deletion', 'lifecycle', 'archival'],
                'status' => 'Active'
            ],
            [
                'title' => 'Data Quality Standards',
                'description' => 'Standards and requirements for maintaining data quality',
                'url' => route('policy_module.policy_list'),
                'keywords' => ['quality', 'standards', 'validation', 'accuracy', 'completeness'],
                'status' => 'Draft'
            ],
            [
                'title' => 'Access Control Policy',
                'description' => 'User access rights and data security protocols',
                'url' => route('policy_module.policy_list'),
                'keywords' => ['access', 'control', 'security', 'permissions', 'authorization'],
                'status' => 'Active'
            ]
        ];

        foreach ($policies as $policy) {
            $searchFields = array_merge(
                [$policy['title'], $policy['description']],
                $policy['keywords']
            );
            
            $score = $this->calculateScore($query, $searchFields);
            
            if ($score > 0) {
                $results[] = [
                    'id' => 'policy_' . str_replace(' ', '_', strtolower($policy['title'])),
                    'title' => $policy['title'],
                    'description' => $policy['description'],
                    'category' => 'Policies',
                    'url' => $policy['url'],
                    'score' => $score,
                    'meta' => "Status: " . $policy['status'],
                    'icon' => 'fas fa-shield-alt'
                ];
            }
        }

        return $results;
    }

    /**
     * Search in data catalog
     */
    private function searchDataCatalog($query)
    {
        $results = [];
        
        $catalogItems = [
            [
                'title' => 'Customer Data',
                'description' => 'Customer information including contact details and preferences',
                'url' => route('data_catalog.data_list'),
                'keywords' => ['customer', 'contact', 'personal', 'information', 'CRM'],
                'type' => 'Table',
                'source' => 'MySQL'
            ],
            [
                'title' => 'Transaction Records',
                'description' => 'Financial transaction data and payment history',
                'url' => route('data_catalog.data_list'),
                'keywords' => ['transaction', 'financial', 'money', 'payment', 'billing'],
                'type' => 'Table',
                'source' => 'PostgreSQL'
            ],
            [
                'title' => 'Employee Salary Data',
                'description' => 'Employee compensation and payroll information',
                'url' => route('data_catalog.data_list'),
                'keywords' => ['salary', 'compensation', 'employee', 'payroll', 'HR'],
                'type' => 'View',
                'source' => 'Oracle'
            ],
            [
                'title' => 'Product Inventory',
                'description' => 'Product catalog and inventory management data',
                'url' => route('data_catalog.data_list'),
                'keywords' => ['product', 'inventory', 'catalog', 'stock', 'warehouse'],
                'type' => 'Table',
                'source' => 'MySQL'
            ],
            [
                'title' => 'Sales Analytics',
                'description' => 'Sales performance metrics and analytics data',
                'url' => route('data_catalog.data_list'),
                'keywords' => ['sales', 'analytics', 'performance', 'metrics', 'revenue'],
                'type' => 'Dataset',
                'source' => 'Data Warehouse'
            ]
        ];

        foreach ($catalogItems as $item) {
            $searchFields = array_merge(
                [$item['title'], $item['description']],
                $item['keywords']
            );
            
            $score = $this->calculateScore($query, $searchFields);
            
            if ($score > 0) {
                $results[] = [
                    'id' => 'catalog_' . str_replace(' ', '_', strtolower($item['title'])),
                    'title' => $item['title'],
                    'description' => $item['description'],
                    'category' => 'Data Catalog',
                    'url' => $item['url'],
                    'score' => $score,
                    'meta' => "{$item['type']} • {$item['source']}",
                    'icon' => 'fas fa-table'
                ];
            }
        }

        return $results;
    }

    /**
     * Calculate relevance score for search results
     */
    private function calculateScore($query, $fields)
    {
        $query = strtolower(trim($query));
        if (empty($query)) return 0;
        
        $score = 0;
        $queryWords = array_filter(explode(' ', $query));
        
        foreach ($fields as $field) {
            if (empty($field) || !is_string($field)) continue;
            
            $field = strtolower(trim($field));
            if (empty($field)) continue;
            
            // Exact match gets highest score
            if ($field === $query) {
                $score += 100;
                continue;
            }
            
            // Starts with query gets high score
            if (strpos($field, $query) === 0) {
                $score += 80;
            }
            // Contains query gets medium score
            elseif (strpos($field, $query) !== false) {
                $score += 50;
            }
            
            // Word-by-word matching
            $fieldWords = array_filter(explode(' ', $field));
            
            foreach ($queryWords as $queryWord) {
                if (strlen($queryWord) < 2) continue;
                
                foreach ($fieldWords as $fieldWord) {
                    if (strlen($fieldWord) < 2) continue;
                    
                    // Exact word match
                    if ($queryWord === $fieldWord) {
                        $score += 30;
                    }
                    // Word starts with query word
                    elseif (strpos($fieldWord, $queryWord) === 0) {
                        $score += 20;
                    }
                    // Word contains query word
                    elseif (strpos($fieldWord, $queryWord) !== false) {
                        $score += 10;
                    }
                }
            }
        }
        
        return $score;
    }

    /**
     * Remove duplicate results
     */
    private function removeDuplicates($results)
    {
        $seen = [];
        $unique = [];
        
        foreach ($results as $result) {
            $key = $result['url'] . '|' . $result['title'];
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $unique[] = $result;
            }
        }
        
        return $unique;
    }

    /**
     * Build connection description
     */
    private function buildConnectionDescription($connection)
    {
        $parts = [];
        
        if (!empty($connection['type'])) {
            $parts[] = $connection['type'];
        }
        
        if (!empty($connection['host'])) {
            $parts[] = "at {$connection['host']}";
        }
        
        if (!empty($connection['database'])) {
            $parts[] = "database: {$connection['database']}";
        }
        
        return !empty($parts) ? implode(' ', $parts) : 'Database connection';
    }
}