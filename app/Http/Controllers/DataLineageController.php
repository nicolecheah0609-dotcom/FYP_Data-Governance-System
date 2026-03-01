<?php

namespace App\Http\Controllers;

use App\Services\ViewTracker;
use Illuminate\Http\Request;
use App\Models\DataDetail;
use App\Models\ColumnDetail;
use App\Models\DataLineage;


class DataLineageController extends Controller
{
    public function index()
    {
        try {
            $datasets = DataDetail::all();
            $owners = DataDetail::whereNotNull('data_owner')
                ->distinct()
                ->pluck('data_owner')
                ->filter()
                ->values();
            
            $lineageData = $this->buildExtractionLineage();
            
            // Add debugging
            \Log::info('Controller data:', [
                'datasets_count' => $datasets->count(),
                'owners_count' => $owners->count(),
                'lineage_nodes' => count($lineageData['nodes'] ?? []),
                'lineage_connections' => count($lineageData['connections'] ?? [])
            ]);
            ViewTracker::recordActivity([
                'description' => (auth()->user()->name ?? 'User') . ' viewed data lineage dashboard',
                'type' => 'view',
                'timestamp' => time(),
                'user_id' => auth()->id(),
                'model_type' => 'DataLineage',
                'model_id' => null, // No specific model ID for dashboard view
                'metadata' => [
                    'datasets_count' => $datasets->count(),
                    'owners_count' => $owners->count(),
                    'lineage_nodes' => count($lineageData['nodes'] ?? []),
                    'lineage_connections' => count($lineageData['connections'] ?? [])
                ]
            ]);

            return view('data_lineage', compact('lineageData', 'datasets', 'owners'));
            
        } catch (\Exception $e) {
            \Log::error('Error in DataLineageController@index: ' . $e->getMessage());
            return view('data_lineage', [
                'lineageData' => ['nodes' => [], 'connections' => []],
                'datasets' => collect([]),
                'owners' => collect([])
            ]);
        }
    }
    public function viewDataset($id)
    {
        try {
            $dataset = DataDetail::findOrFail($id);
            
            // Record view for this specific dataset
            ViewTracker::recordView($dataset);
            
            return response()->json([
                'success' => true,
                'dataset' => $dataset
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Error viewing dataset: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error loading dataset'
            ], 500);
        }
    }

    
    // private function buildExtractionLineage()
    // {
    //     $nodes = [];
    //     $connections = [];
        
    //     // Get all data lineage records
    //     $lineages = DataLineage::with(['sourceDataset', 'targetDataset'])->get();
        
    //     if ($lineages->isEmpty()) {
    //         return [
    //             'nodes' => [],
    //             'connections' => []
    //         ];
    //     }
        
    //     foreach ($lineages as $lineage) {
    //         // Create source node
    //         $sourceDataset = $lineage->sourceDataset;
    //         if ($sourceDataset && !isset($nodes[$sourceDataset->id])) {
    //             $nodes[$sourceDataset->id] = [
    //                 'id' => $sourceDataset->id,
    //                 'name' => $sourceDataset->data_name,
    //                 'type' => 'source',
    //                 'owner' => $sourceDataset->data_owner,
    //                 'description' => $sourceDataset->data_description,
    //                 'datasetId' => $sourceDataset->id,
    //                 'lastUpdated' => $sourceDataset->updated_at->format('Y-m-d H:i:s'),
    //                 'tableName' => $sourceDataset->data_name,
    //                 'extractionInfo' => [
    //                     'extractedColumns' => $lineage->column_mapping ?? [],
    //                     'conditions' => $lineage->transformation_logic,
    //                     'extractionDate' => $lineage->created_at->format('Y-m-d H:i:s')
    //                 ]
    //             ];
    //         }
            
    //         // Create target node
    //         $targetDataset = $lineage->targetDataset;
    //         if ($targetDataset && !isset($nodes[$targetDataset->id])) {
    //             $nodes[$targetDataset->id] = [
    //                 'id' => $targetDataset->id,
    //                 'name' => $targetDataset->data_name,
    //                 'type' => 'target',
    //                 'owner' => $targetDataset->data_owner,
    //                 'description' => $targetDataset->data_description,
    //                 'datasetId' => $targetDataset->id,
    //                 'lastUpdated' => $targetDataset->updated_at->format('Y-m-d H:i:s'),
    //                 'tableName' => $targetDataset->data_name,
    //                 'isNewTable' => true
    //             ];
    //         }
            
    //         // Create extraction process node for visualization
    //         $extractionNodeId = 'extraction_' . $lineage->id;
    //         $nodes[$extractionNodeId] = [
    //             'id' => $extractionNodeId,
    //             'name' => 'Data ' . ucfirst($lineage->lineage_type),
    //             'type' => 'transform',
    //             'owner' => $lineage->creator->first_name ?? 'System',
    //             'description' => 'Data extraction and combination process',
    //             'lastUpdated' => $lineage->updated_at->format('Y-m-d H:i:s'),
    //             'extractionDetails' => [
    //                 'method' => $lineage->lineage_type,
    //                 'status' => 'Active',
    //                 'combinationLogic' => $lineage->transformation_logic
    //             ]
    //         ];
            
    //         // Create connections from source to extraction process
    //         if ($sourceDataset) {
    //             $connections[] = [
    //                 'id' => 'conn_' . $sourceDataset->id . '_' . $extractionNodeId,
    //                 'source' => $sourceDataset->id,
    //                 'target' => $extractionNodeId,
    //                 'type' => 'extraction',
    //                 'label' => 'Extract Data',
    //                 'extractedColumns' => $lineage->column_mapping,
    //                 'transformation' => $lineage->transformation_logic,
    //                 'lastUpdated' => $lineage->updated_at->format('Y-m-d H:i:s')
    //             ];
    //         }
            
    //         // Create connection from extraction process to target
    //         if ($targetDataset) {
    //             $connections[] = [
    //                 'id' => 'conn_' . $extractionNodeId . '_' . $targetDataset->id,
    //                 'source' => $extractionNodeId,
    //                 'target' => $targetDataset->id,
    //                 'type' => 'creation',
    //                 'label' => 'Create New Table',
    //                 'transformation' => 'Data combination and storage',
    //                 'lastUpdated' => $lineage->updated_at->format('Y-m-d H:i:s')
    //             ];
    //         }
    //     }
        
    //     return [
    //         'nodes' => array_values($nodes),
    //         'connections' => $connections
    //     ];
    // }
    
    public function getSchema($datasetId)
    {
        // Get basic column information
        $columns = ColumnDetail::where('data_detail_id', $datasetId)
            ->orderBy('col_num')
            ->get(['id', 'col_name as name', 'col_data_type as type', 'col_num']);
    
        // Get lineage relationships to show column mappings
        $lineageInfo = $this->getColumnLineageInfo($datasetId);
        ViewTracker::recordActivity([
            'description' => (auth()->user()->name ?? 'User') . ' viewed schema for dataset ID: ' . $datasetId,
            'type' => 'view',
            'timestamp' => time(),
            'user_id' => auth()->id(),
            'model_type' => 'DataDetail',
            'model_id' => $datasetId
        ]);

        return response()->json([
            'columns' => $columns,
            'lineage_info' => $lineageInfo
        ]);
    }
    
    /**
     * Get column lineage information including matches and mappings
     */
    private function getColumnLineageInfo($datasetId)
    {
        $lineageInfo = [
            'source_mappings' => [], // When this dataset is a source
            'target_mappings' => []  // When this dataset is a target
        ];
    
        // Get lineages where this dataset is a source
        $sourceLineages = DataLineage::where('source_dataset_id', $datasetId)
            ->with(['targetDataset'])
            ->get();
    
        foreach ($sourceLineages as $lineage) {
            if ($lineage->column_mapping) {
                $columnMapping = $lineage->column_mapping;
                if (is_string($columnMapping)) {
                    $decoded = json_decode($columnMapping, true);
                    $columnMapping = is_array($decoded) ? $decoded : [];
                } elseif (!is_array($columnMapping)) {
                    $columnMapping = [];
                }
    
                if ($columnMapping) {
                    $lineageInfo['source_mappings'][] = [
                        'lineage_id' => $lineage->id,
                        'target_dataset' => $lineage->targetDataset->data_name,
                        'target_dataset_id' => $lineage->target_dataset_id,
                        'column_mapping' => $columnMapping,
                        'transformation_logic' => $lineage->transformation_logic,
                        'lineage_type' => $lineage->lineage_type
                    ];
                }
            }
        }
    
        // Get lineages where this dataset is a target
        $targetLineages = DataLineage::where('target_dataset_id', $datasetId)
            ->with(['sourceDataset'])
            ->get();
    
       foreach ($targetLineages as $lineage) {
            if ($lineage->column_mapping) {
                $columnMapping = $lineage->column_mapping;
                if (is_string($columnMapping)) {
                    $decoded = json_decode($columnMapping, true);
                    $columnMapping = is_array($decoded) ? $decoded : [];
                } elseif (!is_array($columnMapping)) {
                    $columnMapping = [];
                }

                if ($columnMapping) {
                    $lineageInfo['target_mappings'][] = [
                        'lineage_id' => $lineage->id,
                        'source_dataset' => $lineage->sourceDataset->data_name,
                        'source_dataset_id' => $lineage->source_dataset_id,
                        'column_mapping' => $columnMapping,
                        'transformation_logic' => $lineage->transformation_logic,
                        'lineage_type' => $lineage->lineage_type
                    ];
                }
            }
        }
    
        return $lineageInfo;
    }
    
    /**
     * Get detailed column mapping between two datasets
     */
    public function getColumnMapping(Request $request)
    {
        $sourceId = $request->get('source_dataset_id');
        $targetId = $request->get('target_dataset_id');
    
        // Get the lineage record between these datasets
        $lineage = DataLineage::where('source_dataset_id', $sourceId)
            ->where('target_dataset_id', $targetId)
            ->with(['sourceDataset', 'targetDataset'])
            ->first();
    
        if (!$lineage) {
            return response()->json(['error' => 'No lineage found between these datasets'], 404);
        }
        ViewTracker::recordActivity([
            'description' => (auth()->user()->name ?? 'User') . ' viewed column mapping between datasets',
            'type' => 'view',
            'timestamp' => time(),
            'user_id' => auth()->id(),
            'model_type' => 'DataLineage',
            'model_id' => $lineage->id
        ]);
        // Get source columns
        $sourceColumns = ColumnDetail::where('data_detail_id', $sourceId)
            ->orderBy('col_num')
            ->get(['id', 'col_name', 'col_data_type', 'col_num']);
    
        // Get target columns  
        $targetColumns = ColumnDetail::where('data_detail_id', $targetId)
            ->orderBy('col_num')
            ->get(['id', 'col_name', 'col_data_type', 'col_num']);
    
        // Parse column mapping
        $columnMapping = $lineage->column_mapping;
        if (is_string($columnMapping)) {
            $decoded = json_decode($columnMapping, true);
            $columnMapping = is_array($decoded) ? $decoded : [];
        } elseif (!is_array($columnMapping)) {
            $columnMapping = [];
        }
    
        return response()->json([
            'lineage' => [
                'id' => $lineage->id,
                'type' => $lineage->lineage_type,
                'transformation_logic' => $lineage->transformation_logic,
                'created_at' => $lineage->created_at->format('Y-m-d H:i:s')
            ],
            'source_dataset' => [
                'id' => $lineage->sourceDataset->id,
                'name' => $lineage->sourceDataset->data_name,
                'columns' => $sourceColumns
            ],
            'target_dataset' => [
                'id' => $lineage->targetDataset->id,
                'name' => $lineage->targetDataset->data_name,
                'columns' => $targetColumns
            ],
            'column_mapping' => $columnMapping,
            'mapped_columns' => $this->buildMappedColumnsView($sourceColumns, $targetColumns, $columnMapping)
        ]);
    }
    
    /**
     * Build a view of mapped columns for easier display
     */
    private function buildMappedColumnsView($sourceColumns, $targetColumns, $columnMapping)
    {
        $mappedView = [];
    
        foreach ($columnMapping as $mapping) {
            $sourceCol = $sourceColumns->where('col_name', $mapping['source_column'])->first();
            $targetCol = $targetColumns->where('col_name', $mapping['target_column'])->first();
    
            if ($sourceCol && $targetCol) {
                $mappedView[] = [
                    'source' => [
                        'id' => $sourceCol->id,
                        'name' => $sourceCol->col_name,
                        'type' => $sourceCol->col_data_type,
                        'position' => $sourceCol->col_num
                    ],
                    'target' => [
                        'id' => $targetCol->id,
                        'name' => $targetCol->col_name,
                        'type' => $targetCol->col_data_type,
                        'position' => $targetCol->col_num
                    ],
                    'transformation' => $mapping['transformation'] ?? null,
                    'match_type' => $this->determineMatchType($sourceCol, $targetCol, $mapping)
                ];
            }
        }
    
        return $mappedView;
    }
    
    /**
     * Determine the type of match between columns
     */
    private function determineMatchType($sourceCol, $targetCol, $mapping)
    {
        // Exact name match
        if ($sourceCol->col_name === $targetCol->col_name) {
            // Check if data types match too
            if ($sourceCol->col_data_type === $targetCol->col_data_type) {
                return 'exact_match';
            } else {
                return 'name_match_type_different';
            }
        }
    
        // Check if there's a transformation
        if (isset($mapping['transformation']) && !empty($mapping['transformation'])) {
            return 'transformed';
        }
    
        // Different names but mapped
        return 'manual_mapping';
    }
    
    /**
     * Build the extraction lineage data for visualization
     */
    // private function buildExtractionLineage()
    // {
    //     $nodes = [];
    //     $connections = [];
        
    //     // Get all data lineage records
    //     $lineages = DataLineage::with(['sourceDataset', 'targetDataset'])->get();
        
    //     \Log::info('=== DEBUGGING LINEAGE DATA ===');
    //     \Log::info('Total lineages found: ' . $lineages->count());
        
    //     if ($lineages->isEmpty()) {
    //         \Log::warning('No lineages found in database!');
    //         return [
    //             'nodes' => [],
    //             'connections' => []
    //         ];
    //     }
        
    //     foreach ($lineages as $lineage) {
    //         \Log::info("Processing lineage ID: {$lineage->id}");
    //         \Log::info("  - Type: " . ($lineage->lineage_type ?? 'NULL'));
    //         \Log::info("  - Source Dataset ID: " . ($lineage->source_dataset_id ?? 'NULL'));
    //         \Log::info("  - Target Dataset ID: " . ($lineage->target_dataset_id ?? 'NULL'));
            
    //         // Check if relationships exist
    //         if (!$lineage->sourceDataset) {
    //             \Log::error("  - ❌ Source dataset missing for lineage {$lineage->id}");
    //             continue;
    //         }
            
    //         if (!$lineage->targetDataset) {
    //             \Log::error("  - ❌ Target dataset missing for lineage {$lineage->id}");
    //             \Log::error("  - Target ID from lineage: " . $lineage->target_dataset_id);
                
    //             // Check if target dataset exists in DataDetail table
    //             $targetExists = DataDetail::find($lineage->target_dataset_id);
    //             if (!$targetExists) {
    //                 \Log::error("  - Target dataset ID {$lineage->target_dataset_id} does not exist in data_details table!");
    //             } else {
    //                 \Log::error("  - Target dataset exists but relationship failed. Dataset name: " . $targetExists->data_name);
    //             }
    //             continue;
    //         }
            
    //         \Log::info("  - ✓ Source: " . $lineage->sourceDataset->data_name);
    //         \Log::info("  - ✓ Target: " . $lineage->targetDataset->data_name);
            
    //         // Get column mapping
    //         $columnMapping = $lineage->column_mapping;
            
    //         if (!is_array($columnMapping)) {
    //             if (is_string($columnMapping)) {
    //                 $columnMapping = json_decode($columnMapping, true) ?: [];
    //             } else {
    //                 $columnMapping = [];
    //             }
    //         }
            
    //         // Normalize column mapping structure
    //         $normalizedColumnMapping = [];
    //         foreach ($columnMapping as $mapping) {
    //             if (is_array($mapping)) {
    //                 $sourceColumn = $mapping['source_column'] ?? $mapping['source_column_name'] ?? $mapping['sourceColumn'] ?? $mapping['source'] ?? 'Unknown';
    //                 $targetColumn = $mapping['target_column'] ?? $mapping['target_column_name'] ?? $mapping['targetColumn'] ?? $mapping['target'] ?? 'Unknown';
                    
    //                 $normalizedColumnMapping[] = [
    //                     'source_column' => $sourceColumn,
    //                     'target_column' => $targetColumn,
    //                     'transformation' => $mapping['transformation'] ?? 'direct',
    //                     'source_dataset_id' => $mapping['source_dataset_id'] ?? $lineage->source_dataset_id,
    //                     'target_dataset_id' => $mapping['target_dataset_id'] ?? $lineage->target_dataset_id
    //                 ];
    //             }
    //         }
            
    //         \Log::info("  - Column mappings: " . count($normalizedColumnMapping));
    
    //         // Create source node
    //         $sourceDataset = $lineage->sourceDataset;
    //         if ($sourceDataset && !isset($nodes[$sourceDataset->id])) {
    //             $sourceColumns = ColumnDetail::where('data_detail_id', $sourceDataset->id)
    //                 ->orderBy('col_num')
    //                 ->get(['col_name', 'col_data_type', 'col_num']);
    
    //             $mappedColumnNames = collect($normalizedColumnMapping)->pluck('source_column')->filter()->toArray();
    //             $sourceColumnsWithMapping = $sourceColumns->map(function($column) use ($mappedColumnNames) {
    //                 return [
    //                     'name' => $column->col_name,
    //                     'dataType' => $column->col_data_type,
    //                     'position' => $column->col_num,
    //                     'isMapped' => in_array($column->col_name, $mappedColumnNames),
    //                     'isSelected' => in_array($column->col_name, $mappedColumnNames)
    //                 ];
    //             });
    
    //             $nodes[$sourceDataset->id] = [
    //                 'id' => $sourceDataset->id,
    //                 'name' => $sourceDataset->data_name,
    //                 'type' => 'source',
    //                 'owner' => $sourceDataset->data_owner ?? 'Unknown',
    //                 'description' => $sourceDataset->data_description ?? '',
    //                 'datasetId' => $sourceDataset->id,
    //                 'lastUpdated' => $sourceDataset->updated_at->format('Y-m-d H:i:s'),
    //                 'tableName' => $sourceDataset->data_name,
    //                 'columns' => $sourceColumnsWithMapping
    //             ];
                
    //             \Log::info("  - ✓ Added source node: {$sourceDataset->data_name} (ID: {$sourceDataset->id})");
    //         }
            
    //         // Create target node - THIS IS THE CRITICAL PART
    //         $targetDataset = $lineage->targetDataset;
    //         if ($targetDataset && !isset($nodes[$targetDataset->id])) {
    //             $targetColumns = ColumnDetail::where('data_detail_id', $targetDataset->id)
    //                 ->orderBy('col_num')
    //                 ->get(['col_name', 'col_data_type', 'col_num']);
    
    //             $mappedTargetColumnNames = collect($normalizedColumnMapping)->pluck('target_column')->filter()->toArray();
    //             $targetColumnsWithMapping = $targetColumns->map(function($column) use ($mappedTargetColumnNames) {
    //                 return [
    //                     'name' => $column->col_name,
    //                     'dataType' => $column->col_data_type,
    //                     'position' => $column->col_num,
    //                     'isMapped' => in_array($column->col_name, $mappedTargetColumnNames),
    //                     'isSelected' => in_array($column->col_name, $mappedTargetColumnNames)
    //                 ];
    //             });
    
    //             $nodes[$targetDataset->id] = [
    //                 'id' => $targetDataset->id,
    //                 'name' => $targetDataset->data_name,
    //                 'type' => 'target',
    //                 'owner' => $targetDataset->data_owner ?? 'Unknown',
    //                 'description' => $targetDataset->data_description ?? '',
    //                 'datasetId' => $targetDataset->id,
    //                 'lastUpdated' => $targetDataset->updated_at->format('Y-m-d H:i:s'),
    //                 'tableName' => $targetDataset->data_name,
    //                 'columns' => $targetColumnsWithMapping,
    //                 'isNewTable' => true
    //             ];
                
    //             \Log::info("  - ✓ Added target node: {$targetDataset->data_name} (ID: {$targetDataset->id})");
    //         }
            
    //         // Create transformation process node
    //         $extractionNodeId = 'extraction_' . $lineage->id;
    //         $transformationName = 'Data ' . ucfirst($lineage->lineage_type ?? 'Transform');
            
    //         $nodes[$extractionNodeId] = [
    //             'id' => $extractionNodeId,
    //             'name' => $transformationName,
    //             'type' => 'transform',
    //             'owner' => 'System',
    //             'description' => 'Data transformation process',
    //             'lastUpdated' => $lineage->updated_at->format('Y-m-d H:i:s'),
    //             'columnMappings' => $normalizedColumnMapping,
    //             'extractionDetails' => [
    //                 'method' => $lineage->lineage_type ?? 'unknown',
    //                 'status' => 'Active',
    //                 'combinationLogic' => $lineage->transformation_logic ?? '',
    //                 'columnMapping' => $normalizedColumnMapping
    //             ]
    //         ];
            
    //         \Log::info("  - ✓ Added transform node: {$transformationName}");
            
    //         // Create connections
    //         if ($sourceDataset) {
    //             $connections[] = [
    //                 'id' => 'conn_' . $sourceDataset->id . '_' . $extractionNodeId,
    //                 'source' => $sourceDataset->id,
    //                 'target' => $extractionNodeId,
    //                 'type' => 'extraction',
    //                 'label' => 'Extract Data',
    //                 'columnMappings' => $normalizedColumnMapping,
    //                 'lastUpdated' => $lineage->updated_at->format('Y-m-d H:i:s')
    //             ];
    //             \Log::info("  - ✓ Added connection: {$sourceDataset->id} -> {$extractionNodeId}");
    //         }
            
    //         if ($targetDataset) {
    //             $connections[] = [
    //                 'id' => 'conn_' . $extractionNodeId . '_' . $targetDataset->id,
    //                 'source' => $extractionNodeId,
    //                 'target' => $targetDataset->id,
    //                 'type' => 'creation',
    //                 'label' => 'Create Dataset',
    //                 'columnMappings' => $normalizedColumnMapping,
    //                 'lastUpdated' => $lineage->updated_at->format('Y-m-d H:i:s')
    //             ];
    //             \Log::info("  - ✓ Added connection: {$extractionNodeId} -> {$targetDataset->id}");
    //         } else {
    //             \Log::error("  - ❌ Cannot create connection to target - target dataset missing");
    //         }
    //     }
        
    //     $result = [
    //         'nodes' => array_values($nodes),
    //         'connections' => $connections
    //     ];
        
    //     \Log::info('=== FINAL RESULT ===');
    //     \Log::info('Total nodes: ' . count($result['nodes']));
    //     \Log::info('Total connections: ' . count($result['connections']));
        
    //     // Log each node type
    //     $nodeTypes = collect($result['nodes'])->groupBy('type');
    //     foreach ($nodeTypes as $type => $typeNodes) {
    //         \Log::info($type . ' nodes: ' . $typeNodes->count());
    //         foreach ($typeNodes as $node) {
    //             \Log::info("  - {$node['name']} (ID: {$node['id']})");
    //         }
    //     }
        
    //     \Log::info('=== END DEBUG ===');
        
    //     return $result;
    // }
    private function buildExtractionLineage()
    {
        $nodes = [];
        $connections = [];
        
        $lineages = $this->getDataLineages();
        
        if ($lineages->isEmpty()) {
            \Log::warning('No lineages found in database!');
            return ['nodes' => [], 'connections' => []];
        }
        
        foreach ($lineages as $lineage) {
            $this->logLineageInfo($lineage);
            
            if (!$this->validateLineageRelationships($lineage)) {
                continue;
            }
            
            $columnMapping = $this->normalizeColumnMapping($lineage);
            $this->processLineageNodes($lineage, $columnMapping, $nodes);
            $this->processLineageConnections($lineage, $columnMapping, $connections);
        }
        
        return $this->buildFinalResult($nodes, $connections);
    }

    private function getDataLineages()
    {
        $lineages = DataLineage::with(['sourceDataset', 'targetDataset'])->get();
        
        \Log::info('=== DEBUGGING LINEAGE DATA ===');
        \Log::info('Total lineages found: ' . $lineages->count());
        
        return $lineages;
    }

    private function logLineageInfo($lineage)
    {
        \Log::info("Processing lineage ID: {$lineage->id}");
        \Log::info("  - Type: " . ($lineage->lineage_type ?? 'NULL'));
        \Log::info("  - Source Dataset ID: " . ($lineage->source_dataset_id ?? 'NULL'));
        \Log::info("  - Target Dataset ID: " . ($lineage->target_dataset_id ?? 'NULL'));
    }

    private function validateLineageRelationships($lineage): bool
    {
        if (!$lineage->sourceDataset) {
            \Log::error("  - ❌ Source dataset missing for lineage {$lineage->id}");
            return false;
        }
        
        if (!$lineage->targetDataset) {
            \Log::error("  - ❌ Target dataset missing for lineage {$lineage->id}");
            \Log::error("  - Target ID from lineage: " . $lineage->target_dataset_id);
            
            $this->checkTargetDatasetExists($lineage->target_dataset_id);
            return false;
        }
        
        \Log::info("  - ✓ Source: " . $lineage->sourceDataset->data_name);
        \Log::info("  - ✓ Target: " . $lineage->targetDataset->data_name);
        
        return true;
    }

    private function checkTargetDatasetExists($targetDatasetId)
    {
        $targetExists = DataDetail::find($targetDatasetId);
        if (!$targetExists) {
            \Log::error("  - Target dataset ID {$targetDatasetId} does not exist in data_details table!");
        } else {
            \Log::error("  - Target dataset exists but relationship failed. Dataset name: " . $targetExists->data_name);
        }
    }

    private function normalizeColumnMapping($lineage): array
    {
        $columnMapping = $lineage->column_mapping;
        
        if (!is_array($columnMapping)) {
            $columnMapping = is_string($columnMapping) 
                ? json_decode($columnMapping, true) ?: []
                : [];
        }
        
        $normalizedColumnMapping = [];
        foreach ($columnMapping as $mapping) {
            if (is_array($mapping)) {
                $normalizedColumnMapping[] = $this->buildNormalizedMapping($mapping, $lineage);
            }
        }
        
        \Log::info("  - Column mappings: " . count($normalizedColumnMapping));
        return $normalizedColumnMapping;
    }

    private function buildNormalizedMapping(array $mapping, $lineage): array
    {
        $sourceColumn = $mapping['source_column'] 
            ?? $mapping['source_column_name'] 
            ?? $mapping['sourceColumn'] 
            ?? $mapping['source'] 
            ?? 'Unknown';
        
        $targetColumn = $mapping['target_column'] 
            ?? $mapping['target_column_name'] 
            ?? $mapping['targetColumn'] 
            ?? $mapping['target'] 
            ?? 'Unknown';
        
        return [
            'source_column' => $sourceColumn,
            'target_column' => $targetColumn,
            'transformation' => $mapping['transformation'] ?? 'direct',
            'source_dataset_id' => $mapping['source_dataset_id'] ?? $lineage->source_dataset_id,
            'target_dataset_id' => $mapping['target_dataset_id'] ?? $lineage->target_dataset_id
        ];
    }

    private function processLineageNodes($lineage, array $columnMapping, array &$nodes)
    {
        $this->createSourceNode($lineage->sourceDataset, $columnMapping, $nodes);
        $this->createTargetNode($lineage->targetDataset, $columnMapping, $nodes);
        $this->createTransformationNode($lineage, $columnMapping, $nodes);
    }

    private function createSourceNode($sourceDataset, array $columnMapping, array &$nodes)
    {
        if (!$sourceDataset || isset($nodes[$sourceDataset->id])) {
            return;
        }
        
        $sourceColumns = $this->getDatasetColumns($sourceDataset->id);
        $mappedColumnNames = collect($columnMapping)->pluck('source_column')->filter()->toArray();
        $columnsWithMapping = $this->mapColumnsWithSelection($sourceColumns, $mappedColumnNames);
        
        $nodes[$sourceDataset->id] = [
            'id' => $sourceDataset->id,
            'name' => $sourceDataset->data_name,
            'type' => 'source',
            'owner' => $sourceDataset->data_owner ?? 'Unknown',
            'description' => $sourceDataset->data_description ?? '',
            'datasetId' => $sourceDataset->id,
            'lastUpdated' => $sourceDataset->updated_at->format('Y-m-d H:i:s'),
            'tableName' => $sourceDataset->data_name,
            'columns' => $columnsWithMapping
        ];
        
        \Log::info("  - ✓ Added source node: {$sourceDataset->data_name} (ID: {$sourceDataset->id})");
    }

    private function createTargetNode($targetDataset, array $columnMapping, array &$nodes)
    {
        if (!$targetDataset || isset($nodes[$targetDataset->id])) {
            return;
        }
        
        $targetColumns = $this->getDatasetColumns($targetDataset->id);
        $mappedColumnNames = collect($columnMapping)->pluck('target_column')->filter()->toArray();
        $columnsWithMapping = $this->mapColumnsWithSelection($targetColumns, $mappedColumnNames);
        
        $nodes[$targetDataset->id] = [
            'id' => $targetDataset->id,
            'name' => $targetDataset->data_name,
            'type' => 'target',
            'owner' => $targetDataset->data_owner ?? 'Unknown',
            'description' => $targetDataset->data_description ?? '',
            'datasetId' => $targetDataset->id,
            'lastUpdated' => $targetDataset->updated_at->format('Y-m-d H:i:s'),
            'tableName' => $targetDataset->data_name,
            'columns' => $columnsWithMapping,
            'isNewTable' => true
        ];
        
        \Log::info("  - ✓ Added target node: {$targetDataset->data_name} (ID: {$targetDataset->id})");
    }

    private function createTransformationNode($lineage, array $columnMapping, array &$nodes)
    {
        $extractionNodeId = 'extraction_' . $lineage->id;
        $transformationName = 'Data ' . ucfirst($lineage->lineage_type ?? 'Transform');
        
        $nodes[$extractionNodeId] = [
            'id' => $extractionNodeId,
            'name' => $transformationName,
            'type' => 'transform',
            'owner' => 'System',
            'description' => 'Data transformation process',
            'lastUpdated' => $lineage->updated_at->format('Y-m-d H:i:s'),
            'columnMappings' => $columnMapping,
            'extractionDetails' => [
                'method' => $lineage->lineage_type ?? 'unknown',
                'status' => 'Active',
                'combinationLogic' => $lineage->transformation_logic ?? '',
                'columnMapping' => $columnMapping
            ]
        ];
        
        \Log::info("  - ✓ Added transform node: {$transformationName}");
    }

    private function getDatasetColumns($datasetId)
    {
        return ColumnDetail::where('data_detail_id', $datasetId)
            ->orderBy('col_num')
            ->get(['col_name', 'col_data_type', 'col_num']);
    }

    private function mapColumnsWithSelection($columns, array $mappedColumnNames)
    {
        return $columns->map(function($column) use ($mappedColumnNames) {
            return [
                'name' => $column->col_name,
                'dataType' => $column->col_data_type,
                'position' => $column->col_num,
                'isMapped' => in_array($column->col_name, $mappedColumnNames),
                'isSelected' => in_array($column->col_name, $mappedColumnNames)
            ];
        });
    }

    private function processLineageConnections($lineage, array $columnMapping, array &$connections)
    {
        $extractionNodeId = 'extraction_' . $lineage->id;
        
        if ($lineage->sourceDataset) {
            $connections[] = [
                'id' => 'conn_' . $lineage->sourceDataset->id . '_' . $extractionNodeId,
                'source' => $lineage->sourceDataset->id,
                'target' => $extractionNodeId,
                'type' => 'extraction',
                'label' => 'Extract Data',
                'columnMappings' => $columnMapping,
                'lastUpdated' => $lineage->updated_at->format('Y-m-d H:i:s')
            ];
            \Log::info("  - ✓ Added connection: {$lineage->sourceDataset->id} -> {$extractionNodeId}");
        }
        
        if ($lineage->targetDataset) {
            $connections[] = [
                'id' => 'conn_' . $extractionNodeId . '_' . $lineage->targetDataset->id,
                'source' => $extractionNodeId,
                'target' => $lineage->targetDataset->id,
                'type' => 'creation',
                'label' => 'Create Dataset',
                'columnMappings' => $columnMapping,
                'lastUpdated' => $lineage->updated_at->format('Y-m-d H:i:s')
            ];
            \Log::info("  - ✓ Added connection: {$extractionNodeId} -> {$lineage->targetDataset->id}");
        } else {
            \Log::error("  - ❌ Cannot create connection to target - target dataset missing");
        }
    }

    private function buildFinalResult(array $nodes, array $connections): array
    {
        $result = [
            'nodes' => array_values($nodes),
            'connections' => $connections
        ];
        
        \Log::info('=== FINAL RESULT ===');
        \Log::info('Total nodes: ' . count($result['nodes']));
        \Log::info('Total connections: ' . count($result['connections']));
        
        $this->logNodeTypes($result['nodes']);
        
        \Log::info('=== END DEBUG ===');
        
        return $result;
    }

    private function logNodeTypes(array $nodes)
    {
        $nodeTypes = collect($nodes)->groupBy('type');
        foreach ($nodeTypes as $type => $typeNodes) {
            \Log::info($type . ' nodes: ' . $typeNodes->count());
            foreach ($typeNodes as $node) {
                \Log::info("  - {$node['name']} (ID: {$node['id']})");
            }
        }
    }
    // public function getDatasetColumns(Request $request)
    // {
    //     $datasetId = $request->get('dataset_id');
        
    //     $columns = ColumnDetail::where('data_detail_id', $datasetId)
    //         ->orderBy('col_num')
    //         ->get(['id', 'col_name', 'col_data_type']);

    //     return response()->json($columns);
    // }

    public function filter(Request $request)
    {
        $query = DataLineage::with(['sourceDataset', 'targetDataset', 'creator']);

        if ($request->datasetId) {
            $query->where(function($q) use ($request) {
                $q->where('source_dataset_id', $request->datasetId)
                  ->orWhere('target_dataset_id', $request->datasetId);
            });
        }

        if ($request->owner) {
            $query->whereHas('sourceDataset', function($q) use ($request) {
                $q->where('data_owner', $request->owner);
            })->orWhereHas('targetDataset', function($q) use ($request) {
                $q->where('data_owner', $request->owner);
            });
        }

        $lineages = $query->get();
        $lineageData = $this->buildFilteredLineageData($lineages);
        
        return response()->json($lineageData);
    }

    private function buildFilteredLineageData($lineages)
    {
        $nodes = [];
        $connections = [];
        
        foreach ($lineages as $lineage) {
            // Similar logic to buildExtractionLineage but for filtered data
            $sourceDataset = $lineage->sourceDataset;
            $targetDataset = $lineage->targetDataset;
            
            if ($sourceDataset && !isset($nodes[$sourceDataset->id])) {
                $nodes[$sourceDataset->id] = [
                    'id' => $sourceDataset->id,
                    'name' => $sourceDataset->data_name,
                    'type' => 'source',
                    'owner' => $sourceDataset->data_owner,
                    'description' => $sourceDataset->data_description,
                    'lastUpdated' => $sourceDataset->updated_at->format('Y-m-d H:i:s')
                ];
            }
            
            if ($targetDataset && !isset($nodes[$targetDataset->id])) {
                $nodes[$targetDataset->id] = [
                    'id' => $targetDataset->id,
                    'name' => $targetDataset->data_name,
                    'type' => 'target',
                    'owner' => $targetDataset->data_owner,
                    'description' => $targetDataset->data_description,
                    'lastUpdated' => $targetDataset->updated_at->format('Y-m-d H:i:s')
                ];
            }
            
            $connections[] = [
                'id' => $lineage->id,
                'source' => $lineage->source_dataset_id,
                'target' => $lineage->target_dataset_id,
                'type' => $lineage->lineage_type,
                'label' => ucfirst($lineage->lineage_type),
                'transformation' => $lineage->transformation_logic,
                'lastUpdated' => $lineage->updated_at->format('Y-m-d H:i:s')
            ];
        }
        
        return [
            'nodes' => array_values($nodes),
            'connections' => $connections
        ];
    }

    public function savePreferences(Request $request)
    {
        // Save user preferences for lineage view
        session(['lineage_preferences' => $request->all()]);
        return response()->json(['success' => true]);
    }

    public function saveLayout(Request $request)
    {
        // Save layout positions for nodes
        session(['lineage_layout' => $request->all()]);
        return response()->json(['success' => true]);
    }
    // Add this debug method to check your database
    public function debugLineageData()
    {
        \Log::info('=== DATABASE DEBUG ===');
        
        // Check all lineages
        $allLineages = DataLineage::with(['sourceDataset', 'targetDataset'])->get();
        \Log::info('Total lineages in database: ' . $allLineages->count());
        
        foreach ($allLineages as $lineage) {
            \Log::info("Lineage {$lineage->id}:");
            \Log::info("  - Type: " . ($lineage->lineage_type ?? 'NULL'));
            \Log::info("  - Source ID: " . ($lineage->source_dataset_id ?? 'NULL'));
            \Log::info("  - Target ID: " . ($lineage->target_dataset_id ?? 'NULL'));
            \Log::info("  - Source exists: " . ($lineage->sourceDataset ? 'YES' : 'NO'));
            \Log::info("  - Target exists: " . ($lineage->targetDataset ? 'NO' : 'YES'));
            
            if ($lineage->sourceDataset) {
                \Log::info("  - Source name: " . $lineage->sourceDataset->data_name);
            }
            if ($lineage->targetDataset) {
                \Log::info("  - Target name: " . $lineage->targetDataset->data_name);
            } else {
                \Log::error("  - TARGET DATASET IS MISSING!");
            }
        }
        
        // Check all datasets
        $allDatasets = DataDetail::all();
        \Log::info('Total datasets in database: ' . $allDatasets->count());
        
        foreach ($allDatasets as $dataset) {
            \Log::info("Dataset {$dataset->id}: {$dataset->data_name}");
        }
        
        return response()->json([
            'lineages' => $allLineages->count(),
            'datasets' => $allDatasets->count(),
            'details' => 'Check Laravel logs for detailed output'
        ]);
    }
}