<?php

// namespace App\Http\Controllers\DatabaseConnection;

// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\DB;
// use Illuminate\Support\Facades\Log;
// use Illuminate\Support\Facades\Storage;
// use Illuminate\Support\Facades\Auth;
// use App\Http\Controllers\Controller;
// use App\Services\ViewTracker;
// use PhpOffice\PhpSpreadsheet\IOFactory;


// class DatabaseConnectionController extends Controller
// {
//     private $connectionsFile = 'database_connections.json';

//     /**
//      * Show the database connection page
//      */
//     public function index()
//     {
//         try {
//             $connections = $this->getConnectionsFromFile();
            
//             // Fetch policies and catalog data from database
//             $policies = $this->getPoliciesFromDatabase();
//             $dataCatalog = $this->getDataCatalogFromDatabase();
//             $datasets = $this->getAvailableDatasets();

//             Log::info('Policies found: ' . json_encode($policies));
//             Log::info('Data catalog found: ' . json_encode($dataCatalog));
//             Log::info('Datasets found: ' . json_encode($datasets));
//             // Record activity for viewing database connections page
//             ViewTracker::recordActivity([
//                 'description' => (Auth::user()->name ?? 'User') . ' viewed database connections page',
//                 'type' => 'view',
//                 'timestamp' => time(),
//                 'user_id' => Auth::id(),
//                 'model_type' => 'DatabaseConnection',
//                 'model_id' => null // No specific connection ID for list view
//             ]);
            
//             return view('dataConnection', compact('connections', 'policies', 'dataCatalog', 'datasets'));
//         } catch (\Exception $e) {
//             Log::error('Error loading database connections: ' . $e->getMessage());
//             return redirect()->back()->with('error', 'Error loading database connections. Please try again.');
//         }
//     }
//       /**
//      * Get policies from database tables
//      */
//     private function getPoliciesFromDatabase()
//     {
//         try {
//             $policies = [];
            
//             // ✅ Updated to use your actual 'policies' table
//             if (DB::getSchemaBuilder()->hasTable('policies')) {
//                 $allPolicies = DB::table('policies')
//                     ->select('id', 'user_id','policy_name', 'start_date', 'end_date', 'policy_version', 'policy_type', 'policy_description', 'created_by', 'created_at', 'updated_at')
//                     ->get();
                
//                 if ($allPolicies->isNotEmpty()) {
//                     // Group by policy_type if it exists
//                     $groupedPolicies = $allPolicies->groupBy('policy_type');
                    
//                     foreach ($groupedPolicies as $type => $policyList) {
//                         $policies[$type ?: 'system_policies'] = $policyList->toArray();
//                     }
//                 }
//             }
            
//             return $policies;
//         } catch (\Exception $e) {
//             Log::error('Error fetching policies: ' . $e->getMessage());
//             return [];
//         }
//     }

//     /**
//      * Get data catalog from database tables
//      */
//     private function getDataCatalogFromDatabase()
//     {
//         try {
//             $catalog = [];
            
//             // Get table metadata
//             if (DB::getSchemaBuilder()->hasTable('data_detail')) {
//                 $tables = DB::table('data_detail')
//                     ->select('id', 'data_name', 'user_id','data_description', 'data_owner', 'data_subject_matter_expert', 'data_file','created_at', 'updated_at')
//                     ->get();
                
//                 $catalog['tables'] = $tables->toArray();
//             }
            
//             // Get column metadata
//             if (DB::getSchemaBuilder()->hasTable('column_details')) {
//                 $columns = DB::table('column_details')
//                     ->select('id', 'data_detail_id', 'col_num','col_name', 'col_description', 'col_data_type', 'col_restriction', 'created_at', 'updated_at')
//                     ->get();
                
//                 $catalog['columns'] = $columns->toArray();
//             }
            
//             // Get relationships/lineage
//             if (DB::getSchemaBuilder()->hasTable('data_lineage')) {
//                 $relationships = DB::table('data_lineage')
//                     ->select('id', 'source_dataset_id', 'target_dataset_id', 'lineage_type', 'column_mapping', 'transformation_logic','created_by', 'created_at', 'updated_at')
//                     ->get();
                
//                 $catalog['relationships'] = $relationships->toArray();
//             }
            
//             return $catalog;
//         } catch (\Exception $e) {
//             Log::error('Error fetching data catalog: ' . $e->getMessage());
//             return [];
//         }
//     }
//     /**
//      * Get available datasets
//      */
//     private function getAvailableDatasets()
//     {
        
//         try {
//             // Check for data_detail table (singular) first
//             if (DB::getSchemaBuilder()->hasTable('data_detail')) {
//                 return DB::table('data_detail')
//                     ->select('id', 'data_name', 'data_description', 'data_file', 'created_at')
//                     ->orderBy('created_at', 'desc')
//                     ->limit(10)
//                     ->get()
//                     ->toArray();
//             }
//             // Fallback to data_details (plural)
//             elseif (DB::getSchemaBuilder()->hasTable('data_details')) {
//                 return DB::table('data_details')
//                     ->select('id', 'data_name', 'data_description', 'data_file', 'created_at')
//                     ->orderBy('created_at', 'desc')
//                     ->limit(10)
//                     ->get()
//                     ->toArray();
//             }
            
//             return [];
//         } catch (\Exception $e) {
//             Log::error('Error fetching datasets: ' . $e->getMessage());
//             return [];
//         }
//     }
//     /**
//      * Get connections from JSON file
//      */
//     private function getConnectionsFromFile()
//     {
//         if (Storage::exists($this->connectionsFile)) {
//             $content = Storage::get($this->connectionsFile);
//             return json_decode($content, true) ?: [];
//         }
//         return [];
//     }

//     /**
//      * Save connections to JSON file
//      */
//     private function saveConnectionsToFile($connections)
//     {
//         Storage::put($this->connectionsFile, json_encode($connections, JSON_PRETTY_PRINT));
//     }

//     /**
//      * Delete connection
//      */
//     public function delete($id)
//     {
//         try {
//             $connections = $this->getConnectionsFromFile();
            
//             // Find the connection to get its name for activity logging
//             $connectionToDelete = null;
//             foreach ($connections as $conn) {
//                 if ($conn['id'] === $id) {
//                     $connectionToDelete = $conn;
//                     break;
//                 }
//             }
            
//             $connections = array_filter($connections, function($conn) use ($id) {
//                 return $conn['id'] !== $id;
//             });
            
//             $this->saveConnectionsToFile(array_values($connections));
            
//             // Record activity for deleting connection
//             if ($connectionToDelete) {
//                 ViewTracker::recordActivity([
//                     'description' => (Auth::user()->name ?? 'User') . ' deleted database connection: ' . $connectionToDelete['name'],
//                     'type' => 'delete',
//                     'timestamp' => time(),
//                     'user_id' => Auth::id(),
//                     'model_type' => 'DatabaseConnection',
//                     'model_id' => $id
//                 ]);
//             }
            
//             return response()->json(['success' => true, 'message' => 'Connection deleted successfully']);
//         } catch (\Exception $e) {
//             Log::error('Error deleting database connection: ' . $e->getMessage());
//             return response()->json(['success' => false, 'message' => $e->getMessage()]);
//         }
//     }

//     /**
//      * Test database connection
//      */
//     public function testConnection(Request $request)
//     {
//         $request->validate([
//             'db_type' => 'required|string',
//             'host' => 'required|string',
//             'port' => 'required|integer',
//             'database' => 'required|string',
//             'username' => 'required|string',
//             'password' => 'nullable|string'
//         ]);

//         try {
//             $config = $this->buildConnectionConfig($request);
            
//             // Create temporary connection
//             config(['database.connections.test_connection' => $config]);
            
//             // Test the connection
//             DB::connection('test_connection')->getPdo();
            
//              // Store connection details in session for backup use
//             session(['current_db_connection' => [
//                 'db_type' => $request->db_type,
//                 'host' => $request->host,
//                 'port' => $request->port,
//                 'database' => $request->database,
//                 'username' => $request->username,
//                 'password' => $request->password ?? '',
//                 'schema' => $request->schema
//             ]]);

//             // Record activity for testing connection
//             ViewTracker::recordActivity([
//                 'description' => (Auth::user()->name ?? 'User') . ' tested database connection to ' . $request->host,
//                 'type' => 'test',
//                 'timestamp' => time(),
//                 'user_id' => Auth::id(),
//                 'model_type' => 'DatabaseConnection',
//                 'model_id' => null
//             ]);
            
//             return response()->json([
//                 'success' => true,
//                 'message' => 'Connection successful!'
//             ]);
            
//         } catch (\Exception $e) {
//             Log::error('Database connection test failed: ' . $e->getMessage());
            
//             // Record failed test activity
//             // ViewTracker::recordActivity([
//             //     'description' => (Auth::user()->name ?? 'User') . ' failed to connect to database: ' . $request->host,
//             //     'type' => 'error',
//             //     'timestamp' => time(),
//             //     'user_id' => Auth::id(),
//             //     'model_type' => 'DatabaseConnection',
//             //     'model_id' => null
//             // ]);
            
//             return response()->json([
//                 'success' => false,
//                 'message' => $e->getMessage()
//             ]);
//         }
//     }
//     /**
//      * Perform backup to connected database
//      */
//     public function backup(Request $request)
//     {
//         try {
//             $validated = $request->validate([
//                 'table_name' => 'required|string',
//                 'backup_type' => 'required|in:policies_only,catalog_only,policies_and_catalog',
//                 'description' => 'nullable|string',
//                 'create_indexes' => 'boolean',
//                 'dataset_id' => 'nullable|integer'
//             ]);

//             // Get connection from session
//             $connectionData = session('current_db_connection');
//             if (!$connectionData) {
//                 return response()->json([
//                     'success' => false,
//                     'message' => 'No database connection found. Please test connection first.'
//                 ]);
//             }

//             // Get policies and catalog data from database
//             $policies = $this->getPoliciesFromDatabase();
//             $dataCatalog = $this->getDataCatalogFromDatabase();
            
//             // Check if we have the required data types
//             $hasPolicies = !empty($policies);
//             $hasCatalog = !empty($dataCatalog);
            
//             if (!$hasPolicies && !$hasCatalog) {
//                 return response()->json([
//                     'success' => false,
//                     'message' => 'No policies or data catalog found in database to backup.'
//                 ]);
//             }


//             // Validate backup type against available data
//             if ($validated['backup_type'] === 'policies_only' && !$hasPolicies) {
//                 return response()->json([
//                     'success' => false,
//                     'message' => 'No policies found in database to backup.'
//                 ]);
//             }
            
//             if ($validated['backup_type'] === 'catalog_only' && !$hasCatalog) {
//                 return response()->json([
//                     'success' => false,
//                     'message' => 'No data catalog found in database to backup.'
//                 ]);
//             }

//             // Get dataset info if provided - FIX: Use correct table name
//             $datasetInfo = null;
//             if (!empty($validated['dataset_id'])) {
//                 // Try data_detail first (singular)
//                 if (DB::getSchemaBuilder()->hasTable('data_detail')) {
//                     $datasetInfo = DB::table('data_detail')
//                         ->where('id', $validated['dataset_id'])
//                         ->first();
//                 }
//                 elseif (DB::getSchemaBuilder()->hasTable('data_details')) {
//                     $datasetInfo = DB::table('data_details')
//                         ->where('id', $validated['dataset_id'])
//                         ->first();
//                 }
//             }

//             // Perform the backup
//             $backupResult = $this->performPoliciesAndCatalogBackup($connectionData, $validated, $policies, $dataCatalog, $datasetInfo);
        
//             ViewTracker::recordActivity([
//                 'description' => (Auth::user()->name ?? 'User') . ' performed policies/catalog backup to ' . $connectionData['database'],
//                 'type' => 'backup',
//                 'timestamp' => time(),
//                 'user_id' => Auth::id(),
//                 'model_type' => 'DatabaseConnection',
//                 'model_id' => null
//             ]);
        
            
//         } catch (\Exception $e) {
//             Log::error('Policies/Catalog backup failed: ' . $e->getMessage());
            
//             return response()->json([
//                 'success' => false,
//                 'message' => 'Backup failed: ' . $e->getMessage()
//             ]);
//         }
//     }
//     /**
//      * Perform the actual backup process for policies and data catalog
//      */
//     private function performPoliciesAndCatalogBackup($connectionData, $config, $policies, $dataCatalog, $datasetInfo = null)
//     {
//         try {
//             // Setup external database connection
//             $dbConfig = $this->buildConnectionConfigFromArray($connectionData);
//             config(['database.connections.backup_db' => $dbConfig]);
            
//             // Test connection before proceeding
//             DB::connection('backup_db')->getPdo();
            
//             $recordsCount = 0;
//             $tableName = $config['table_name'];

//             // Create and backup based on type
//             if ($config['backup_type'] === 'policies_only' || $config['backup_type'] === 'policies_and_catalog') {
//                 $recordsCount += $this->backupPoliciesFromDatabase($tableName, $policies, $datasetInfo);
//             }

//             if ($config['backup_type'] === 'catalog_only' || $config['backup_type'] === 'policies_and_catalog') {
//                 $recordsCount += $this->backupDataCatalogFromDatabase($tableName, $dataCatalog, $datasetInfo);
//             }

//             // Create indexes if requested
//             if ($config['create_indexes']) {
//                 $this->createPoliciesCatalogIndexes($tableName);
//             }

//             return [
//                 'success' => true,
//                 'message' => 'Policies and catalog backup completed successfully!',
//                 'records_count' => $recordsCount,
//                 'database' => $connectionData['database'],
//                 'table_name' => $tableName,
//                 'backup_type' => $config['backup_type']
//             ];
            
//         } catch (\Exception $e) {
//             Log::error('Policies/Catalog backup process failed: ' . $e->getMessage());
            
//             return [
//                 'success' => false,
//                 'error' => $e->getMessage(),
//                 'records_count' => 0
//             ];
//         }
//     }

//     /**
//      * Backup policies data from database
//      */
//     private function backupPoliciesFromDatabase($tableName, $policies, $datasetInfo = null)
//     {
//         try {
//             // Create table for policies
//             $policiesTableName = $tableName . '_policies';
//             $this->createPoliciesTable($policiesTableName);

//             $recordsCount = 0;
//             $datasetName = $datasetInfo ? $datasetInfo->data_name : 'System Policies';

//             // Backup data governance policies
//             foreach ($policies as $policyType => $policyList) {
//                 foreach ($policyList as $policy) {
//                     DB::connection('backup_db')->table($policiesTableName)->insert([
//                         'dataset_name' => $datasetName,
//                         'policy_type' => $policyType,
//                         'policy_id' => $policy['id'] ?? null,
//                         'policy_name' => $policy['policy_name'] ?? '',
//                         'policy_description' => $policy['policy_description'] ?? '',
//                         'policy_data' => json_encode($policy),
//                         'created_at' => now(),
//                         'updated_at' => now()
//                     ]);
//                     $recordsCount++;
//                 }
//             }

//             return $recordsCount;
            
//         } catch (\Exception $e) {
//             Log::error('Policies backup failed: ' . $e->getMessage());
//             return 0;
//         }
//     }

//     /**
//      * Backup data catalog from database
//      */
//     private function backupDataCatalogFromDatabase($tableName, $dataCatalog, $datasetInfo = null)
//     {
//         try {
//             // Create table for data catalog
//             $catalogTableName = $tableName . '_catalog';
//             $this->createDataCatalogTable($catalogTableName);

//             $recordsCount = 0;
//             $datasetName = $datasetInfo ? $datasetInfo->data_name : 'System Data Catalog';

//             // Backup tables metadata
//             if (isset($dataCatalog['tables'])) {
//                 foreach ($dataCatalog['tables'] as $table) {
//                     DB::connection('backup_db')->table($catalogTableName)->insert([
//                         'dataset_name' => $datasetName,
//                         'catalog_type' => 'table',
//                         'catalog_id' => $table['id'] ?? null,
//                         'catalog_name' => $table['data_name'] ?? '',
//                         'catalog_description' => $table['data_description'] ?? '',
//                         'catalog_data' => json_encode($table),
//                         'created_at' => now(),
//                         'updated_at' => now()
//                     ]);
//                     $recordsCount++;
//                 }
//             }


//             // Backup columns metadata
//             if (isset($dataCatalog['columns'])) {
//                 foreach ($dataCatalog['columns'] as $column) {
//                     DB::connection('backup_db')->table($catalogTableName)->insert([
//                         'dataset_name' => $datasetName,
//                         'catalog_type' => 'column',
//                         'catalog_id' => $column['id'] ?? null,
//                         'catalog_name' => $column['col_name'] ?? '',
//                         'catalog_description' => $column['col_description'] ?? '',
//                         'catalog_data' => json_encode($column),
//                         'created_at' => now(),
//                         'updated_at' => now()
//                     ]);
//                     $recordsCount++;
//                 }
//             }

//             // Backup relationships metadata
//             if (isset($dataCatalog['relationships'])) {
//                 foreach ($dataCatalog['relationships'] as $relationship) {
//                     DB::connection('backup_db')->table($catalogTableName)->insert([
//                         'dataset_name' => $datasetName,
//                         'catalog_type' => 'relationship',
//                         'catalog_id' => $relationship->id ?? null,
//                         'catalog_name' => $relationship->relationship_type ?? '',
//                         'catalog_description' => $relationship->description ?? '',
//                         'catalog_data' => json_encode($relationship),
//                         'created_at' => now(),
//                         'updated_at' => now()
//                     ]);
//                     $recordsCount++;
//                 }
//             }

//             return $recordsCount;
            
//         } catch (\Exception $e) {
//             Log::error('Data catalog backup failed: ' . $e->getMessage());
//             return 0;
//         }
//     }

//     /**
//      * Create table for policies with enhanced fields
//      */
//     private function createPoliciesTable($tableName)
//     {
//         $sql = "CREATE TABLE IF NOT EXISTS `{$tableName}` (
//             id BIGINT AUTO_INCREMENT PRIMARY KEY,
//             dataset_name VARCHAR(255),
//             policy_type VARCHAR(100),
//             policy_id BIGINT NULL,
//             policy_name VARCHAR(255),
//             policy_description TEXT,
//             policy_data JSON,
//             created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
//             updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
//         )";
        
//         DB::connection('backup_db')->statement($sql);
//     }

//     /**
//      * Create table for data catalog with enhanced fields
//      */
//     private function createDataCatalogTable($tableName)
//     {
//         $sql = "CREATE TABLE IF NOT EXISTS `{$tableName}` (
//             id BIGINT AUTO_INCREMENT PRIMARY KEY,
//             dataset_name VARCHAR(255),
//             catalog_type VARCHAR(100),
//             catalog_id BIGINT NULL,
//             catalog_name VARCHAR(255),
//             catalog_description TEXT,
//             catalog_data JSON,
//             created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
//             updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
//         )";
        
//         DB::connection('backup_db')->statement($sql);
//     }

//     /**
//      * Create indexes for policies and catalog tables
//      */
//     private function createPoliciesCatalogIndexes($tableName)
//     {
//         try {
//             DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_policies_type ON `{$tableName}_policies` (policy_type)");
//             DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_policies_name ON `{$tableName}_policies` (policy_name)");
//             DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_policies_created ON `{$tableName}_policies` (created_at)");
//             DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_catalog_type ON `{$tableName}_catalog` (catalog_type)");
//             DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_catalog_name ON `{$tableName}_catalog` (catalog_name)");
//             DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_catalog_created ON `{$tableName}_catalog` (created_at)");
//         } catch (\Exception $e) {
//             Log::warning('Index creation failed: ' . $e->getMessage());
//         }
//     }
    
//     /**
//      * Perform the actual backup process
//      */
//     private function performBackup($connectionData, $config, $analysisResults, $currentDataDetail)
//     {
//         try {
//             // Setup external database connection
//             $dbConfig = $this->buildConnectionConfigFromArray($connectionData);
//             config(['database.connections.backup_db' => $dbConfig]);
            
//             // Test connection before proceeding
//             DB::connection('backup_db')->getPdo();
            
//             $recordsCount = 0;
//             $tableName = $config['table_name'];

//             // Create tables and backup data based on type
//             if ($config['backup_type'] === 'original_data' || $config['backup_type'] === 'both') {
//                 $recordsCount += $this->backupOriginalData($tableName, $currentDataDetail);
//             }

//             if ($config['backup_type'] === 'analysis_results' || $config['backup_type'] === 'both') {
//                 $recordsCount += $this->backupAnalysisResults($tableName, $analysisResults, $currentDataDetail);
//             }

//             // Create indexes if requested
//             if ($config['create_indexes']) {
//                 $this->createIndexes($tableName);
//             }

//             return [
//                 'success' => true,
//                 'message' => 'Backup completed successfully!',
//                 'records_count' => $recordsCount,
//                 'database' => $connectionData['database'],
//                 'table_name' => $tableName,
//                 'backup_type' => $config['backup_type']
//             ];
            
//         } catch (\Exception $e) {
//             Log::error('Backup process failed: ' . $e->getMessage());
            
//             return [
//                 'success' => false,
//                 'error' => $e->getMessage(),
//                 'records_count' => 0
//             ];
//         }
//     }

//     /**
//      * Backup original data from uploaded file
//      */
//     private function backupOriginalData($tableName, $currentDataDetail)
//     {
//         if (!$currentDataDetail) return 0;

//         try {
//             // Get data file path
//             $dataDetail = \App\Models\DataDetail::find($currentDataDetail['id']);
//             if (!$dataDetail || !$dataDetail->data_file) return 0;

//             $filePath = storage_path('app/public/' . $dataDetail->data_file);
//             if (!file_exists($filePath)) return 0;

//             $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            
//             // Create table for original data
//             $originalTableName = $tableName . '_original';
//             $this->createOriginalDataTable($originalTableName);

//             $recordsCount = 0;

//             if ($extension === 'xlsx') {
//                 $recordsCount = $this->importExcelData($filePath, $originalTableName);
//             } elseif ($extension === 'csv') {
//                 $recordsCount = $this->importCsvData($filePath, $originalTableName);
//             }

//             return $recordsCount;
            
//         } catch (\Exception $e) {
//             Log::error('Original data backup failed: ' . $e->getMessage());
//             return 0;
//         }
//     }

//     /**
//      * Backup analysis results
//      */
//     private function backupAnalysisResults($tableName, $analysisResults, $currentDataDetail)
//     {
//         try {
//             // Create table for analysis results
//             $analysisTableName = $tableName . '_analysis';
//             $this->createAnalysisResultsTable($analysisTableName);

//             $recordsCount = 0;

//             foreach ($analysisResults as $analysisType => $results) {
//                 if (is_array($results) && !empty($results)) {
//                     DB::connection('backup_db')->table($analysisTableName)->insert([
//                         'dataset_name' => $currentDataDetail['data_name'] ?? 'Unknown',
//                         'analysis_type' => $analysisType,
//                         'analysis_data' => json_encode($results),
//                         'created_at' => now(),
//                         'updated_at' => now()
//                     ]);
//                     $recordsCount++;
//                 }
//             }

//             return $recordsCount;
            
//         } catch (\Exception $e) {
//             Log::error('Analysis results backup failed: ' . $e->getMessage());
//             return 0;
//         }
//     }

//     /**
//      * Create table for original data
//      */
//     private function createOriginalDataTable($tableName)
//     {
//         $sql = "CREATE TABLE IF NOT EXISTS `{$tableName}` (
//             id BIGINT AUTO_INCREMENT PRIMARY KEY,
//             row_number INT,
//             column_data JSON,
//             created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
//             updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
//         )";
        
//         DB::connection('backup_db')->statement($sql);
//     }

//     /**
//      * Create table for analysis results
//      */
//     private function createAnalysisResultsTable($tableName)
//     {
//         $sql = "CREATE TABLE IF NOT EXISTS `{$tableName}` (
//             id BIGINT AUTO_INCREMENT PRIMARY KEY,
//             dataset_name VARCHAR(255),
//             analysis_type VARCHAR(100),
//             analysis_data JSON,
//             created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
//             updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
//         )";
        
//         DB::connection('backup_db')->statement($sql);
//     }
//     /**
//      * Import Excel data
//      */
//     private function importExcelData($filePath, $tableName)
//     {
//         try {
//             $spreadsheet = IOFactory::load($filePath);
//             $worksheet = $spreadsheet->getActiveSheet();
//             $highestRow = $worksheet->getHighestRow();
//             $highestColumn = $worksheet->getHighestColumn();

//             $recordsCount = 0;
            
//             for ($row = 2; $row <= $highestRow; $row++) {
//                 $rowData = [];
//                 for ($col = 'A'; $col <= $highestColumn; $col++) {
//                     $cellValue = $worksheet->getCell($col . $row)->getCalculatedValue();
//                     $rowData[$col] = $cellValue;
//                 }

//                 DB::connection('backup_db')->table($tableName)->insert([
//                     'row_number' => $row - 1,
//                     'column_data' => json_encode($rowData),
//                     'created_at' => now(),
//                     'updated_at' => now()
//                 ]);
                
//                 $recordsCount++;
//             }

//             return $recordsCount;
            
//         } catch (\Exception $e) {
//             Log::error('Excel import failed: ' . $e->getMessage());
//             return 0;
//         }
//     }

//     /**
//      * Import CSV data
//      */
//     private function importCsvData($filePath, $tableName)
//     {
//         try {
//             $file = fopen($filePath, 'r');
//             $headers = fgetcsv($file);
//             $recordsCount = 0;
//             $rowNumber = 1;

//             while (($data = fgetcsv($file)) !== FALSE) {
//                 $rowData = array_combine($headers, $data);
                
//                 DB::connection('backup_db')->table($tableName)->insert([
//                     'row_number' => $rowNumber,
//                     'column_data' => json_encode($rowData),
//                     'created_at' => now(),
//                     'updated_at' => now()
//                 ]);
                
//                 $recordsCount++;
//                 $rowNumber++;
//             }

//             fclose($file);
//             return $recordsCount;
            
//         } catch (\Exception $e) {
//             Log::error('CSV import failed: ' . $e->getMessage());
//             return 0;
//         }
//     }

//     /**
//      * Create database indexes
//      */
//     private function createIndexes($tableName)
//     {
//         try {
//             DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_original_created ON `{$tableName}_original` (created_at)");
//             DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_analysis_type ON `{$tableName}_analysis` (analysis_type)");
//             DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_analysis_created ON `{$tableName}_analysis` (created_at)");
//         } catch (\Exception $e) {
//             Log::warning('Index creation failed: ' . $e->getMessage());
//         }
//     }

//     /**
//      * Build connection config from array
//      */
//     private function buildConnectionConfigFromArray($connectionData)
//     {
//         $request = (object) $connectionData;
//         return $this->buildConnectionConfig($request);
//     }

//     /**
//      * Store database connection
//      */
//     public function store(Request $request)
//     {
//         $request->validate([
//             'db_type' => 'required|string',
//             'host' => 'required|string',
//             'port' => 'required|integer',
//             'database' => 'required|string',
//             'username' => 'required|string',
//             'password' => 'nullable|string',
//             'connection_name' => 'required|string'
//         ]);

//         try {
//             // Test connection first
//             $config = $this->buildConnectionConfig($request);
//             config(['database.connections.test_connection' => $config]);
//             DB::connection('test_connection')->getPdo();

//             // Get existing connections
//             $connections = $this->getConnectionsFromFile();

//             // Check if connection name already exists
//             foreach ($connections as $conn) {
//                 if ($conn['name'] === $request->connection_name) {
//                     return back()->withErrors(['connection_name' => 'Connection name already exists']);
//                 }
//             }

//             // Add new connection
//             $newConnection = [
//                 'id' => uniqid(),
//                 'name' => $request->connection_name,
//                 'type' => $request->db_type,
//                 'host' => $request->host,
//                 'port' => $request->port,
//                 'database' => $request->database,
//                 'username' => $request->username,
//                 'password' => $request->password ? encrypt($request->password) : '',
//                 'schema' => $request->schema,
//                 'created_at' => now()->toISOString()
//             ];

//             $connections[] = $newConnection;
//             $this->saveConnectionsToFile($connections);

//             // Record activity for creating connection
//             ViewTracker::recordActivity([
//                 'description' => (Auth::user()->name ?? 'User') . ' created database connection: ' . $request->connection_name,
//                 'type' => 'create',
//                 'timestamp' => time(),
//                 'user_id' => Auth::id(),
//                 'model_type' => 'DatabaseConnection',
//                 'model_id' => $newConnection['id']
//             ]);

//             return redirect()->route('database.connection')
//                 ->with('success', 'Database connection saved successfully!');

//         } catch (\Exception $e) {
//             Log::error('Failed to save database connection: ' . $e->getMessage());
            
//             // Record failed creation activity
//             ViewTracker::recordActivity([
//                 'description' => (Auth::user()->name ?? 'User') . ' failed to create database connection: ' . $request->connection_name,
//                 'type' => 'error',
//                 'timestamp' => time(),
//                 'user_id' => Auth::id(),
//                 'model_type' => 'DatabaseConnection',
//                 'model_id' => null
//             ]);
            
//             return back()->withErrors([
//                 'connection' => 'Failed to save connection: ' . $e->getMessage()
//             ])->withInput();
//         }
//     }

//     /**
//      * Show specific connection details
//      */
//     public function show($id)
//     {
//         try {
//             $connections = $this->getConnectionsFromFile();
//             $connection = null;
            
//             foreach ($connections as $conn) {
//                 if ($conn['id'] === $id) {
//                     $connection = $conn;
//                     break;
//                 }
//             }
            
//             if (!$connection) {
//                 return redirect()->route('database.connection')
//                     ->with('error', 'Connection not found.');
//             }
            
//             // Record activity for viewing specific connection
//             ViewTracker::recordActivity([
//                 'description' => (Auth::user()->name ?? 'User') . ' viewed database connection: ' . $connection['name'],
//                 'type' => 'view',
//                 'timestamp' => time(),
//                 'user_id' => Auth::id(),
//                 'model_type' => 'DatabaseConnection',
//                 'model_id' => $id
//             ]);
            
//             return view('database_connection.show', compact('connection'));
            
//         } catch (\Exception $e) {
//             Log::error('Error viewing database connection: ' . $e->getMessage());
//             return redirect()->route('database.connection')
//                 ->with('error', 'Error viewing connection details.');
//         }
//     }

//     /**
//      * Update existing connection
//      */
//     public function update(Request $request, $id)
//     {
//         $request->validate([
//             'db_type' => 'required|string',
//             'host' => 'required|string',
//             'port' => 'required|integer',
//             'database' => 'required|string',
//             'username' => 'required|string',
//             'password' => 'nullable|string',
//             'connection_name' => 'required|string'
//         ]);

//         try {
//             // Test connection first
//             $config = $this->buildConnectionConfig($request);
//             config(['database.connections.test_connection' => $config]);
//             DB::connection('test_connection')->getPdo();

//             // Get existing connections
//             $connections = $this->getConnectionsFromFile();
//             $connectionIndex = -1;
            
//             // Find the connection to update
//             foreach ($connections as $index => $conn) {
//                 if ($conn['id'] === $id) {
//                     $connectionIndex = $index;
//                     break;
//                 }
//             }
            
//             if ($connectionIndex === -1) {
//                 return back()->withErrors(['connection' => 'Connection not found']);
//             }

//             // Check if new connection name conflicts with existing ones (excluding current)
//             foreach ($connections as $index => $conn) {
//                 if ($index !== $connectionIndex && $conn['name'] === $request->connection_name) {
//                     return back()->withErrors(['connection_name' => 'Connection name already exists']);
//                 }
//             }

//             // Update connection
//             $connections[$connectionIndex] = array_merge($connections[$connectionIndex], [
//                 'name' => $request->connection_name,
//                 'type' => $request->db_type,
//                 'host' => $request->host,
//                 'port' => $request->port,
//                 'database' => $request->database,
//                 'username' => $request->username,
//                 'password' => $request->password ? encrypt($request->password) : $connections[$connectionIndex]['password'],
//                 'schema' => $request->schema,
//                 'updated_at' => now()->toISOString()
//             ]);

//             $this->saveConnectionsToFile($connections);

//             // Record activity for updating connection
//             ViewTracker::recordActivity([
//                 'description' => (Auth::user()->name ?? 'User') . ' updated database connection: ' . $request->connection_name,
//                 'type' => 'update',
//                 'timestamp' => time(),
//                 'user_id' => Auth::id(),
//                 'model_type' => 'DatabaseConnection',
//                 'model_id' => $id
//             ]);

//             return redirect()->route('database.connection')
//                 ->with('success', 'Database connection updated successfully!');

//         } catch (\Exception $e) {
//             Log::error('Failed to update database connection: ' . $e->getMessage());
            
//             return back()->withErrors([
//                 'connection' => 'Failed to update connection: ' . $e->getMessage()
//             ])->withInput();
//         }
//     }
    
//     /**
//      * Build database connection configuration
//      */
//     private function buildConnectionConfig(Request $request)
//     {
//         $baseConfig = [
//             'host' => $request->host,
//             'port' => $request->port,
//             'database' => $request->database,
//             'username' => $request->username,
//             'password' => $request->password ?? '',
//         ];

//         switch ($request->db_type) {
//             case 'postgresql':
//                 return array_merge($baseConfig, [
//                     'driver' => 'pgsql',
//                     'charset' => 'utf8',
//                     'prefix' => '',
//                     'prefix_indexes' => true,
//                     'schema' => $request->schema ?: 'public',
//                     'sslmode' => 'prefer',
//                 ]);

//             case 'xampp':
//             case 'mysql':
//             case 'mariadb':
//                 return array_merge($baseConfig, [
//                     'driver' => 'mysql',
//                     'charset' => 'utf8mb4',
//                     'collation' => 'utf8mb4_unicode_ci',
//                     'prefix' => '',
//                     'prefix_indexes' => true,
//                     'strict' => true,
//                     'engine' => null,
//                 ]);

//             case 'sqlserver':
//                 return array_merge($baseConfig, [
//                     'driver' => 'sqlsrv',
//                     'charset' => 'utf8',
//                     'prefix' => '',
//                     'prefix_indexes' => true,
//                 ]);

//             case 'sqlite':
//                 return [
//                     'driver' => 'sqlite',
//                     'database' => $request->database,
//                     'prefix' => '',
//                 ];

//             default:
//                 throw new \Exception('Unsupported database type: ' . $request->db_type);
//         }
//     }
// }
namespace App\Http\Controllers\DatabaseConnection;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;
use App\Services\ViewTracker;
use PhpOffice\PhpSpreadsheet\IOFactory;
use App\Services\AuditService;

class DatabaseConnectionController extends Controller
{
    private $connectionsFile = 'database_connections.json';

    private function canModifyPolicies()
    {
        $originalRole = Auth::user()->roles ?? 'data_analyst';
        $userRole = strtolower(str_replace(' ', '_', $originalRole));
        return in_array($userRole, ['admin', 'data_steward']);
    }
    
    private function canAccessDatabaseConnection()
    {
        $originalRole = Auth::user()->roles ?? 'data_analyst';
        $userRole = strtolower(str_replace(' ', '_', $originalRole));
        return in_array($userRole, ['admin', 'data_steward']);
    }
    /**
     * Show the database connection page
     */
    public function index()
    {
        try {
            $connections = $this->getConnectionsFromFile();
            
            // Fetch policies and catalog data from database
            $policies = $this->getPoliciesFromDatabase();
            $dataCatalog = $this->getDataCatalogFromDatabase();
            $datasets = $this->getAvailableDatasets();

            Log::info('Policies found: ' . json_encode($policies));
            Log::info('Data catalog found: ' . json_encode($dataCatalog));
            Log::info('Datasets found: ' . json_encode($datasets));
            
            // Record activity for viewing database connections page
            ViewTracker::recordActivity([
                'description' => (Auth::user()->name ?? 'User') . ' viewed database connections page',
                'type' => 'view',
                'timestamp' => time(),
                'user_id' => Auth::id(),
                'model_type' => 'DatabaseConnection',
                'model_id' => null
            ]);

            $canAccess = $this->canAccessDatabaseConnection();
            $userRole = Auth::user()->roles ?? 'data_analyst';
            
            return view('dataConnection', compact('connections', 'policies', 'dataCatalog', 'datasets', 'canAccess', 'userRole'));
        } catch (\Exception $e) {
            Log::error('Error loading database connections: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error loading database connections. Please try again.');
        }
    }

    /**
     * Get policies from database tables
     */
    private function getPoliciesFromDatabase()
    {
        try {
            $policies = [];
            
            if (DB::getSchemaBuilder()->hasTable('policies')) {
                $allPolicies = DB::table('policies')
                    ->select('id', 'user_id','policy_name', 'start_date', 'end_date', 'policy_version', 'policy_type', 'policy_description', 'created_by', 'created_at', 'updated_at')
                    ->get();
                
                if ($allPolicies->isNotEmpty()) {
                    $groupedPolicies = $allPolicies->groupBy('policy_type');
                    
                    foreach ($groupedPolicies as $type => $policyList) {
                        $policies[$type ?: 'system_policies'] = $policyList->toArray();
                    }
                }
            }
            
            return $policies;
        } catch (\Exception $e) {
            Log::error('Error fetching policies: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get data catalog from database tables
     */
    private function getDataCatalogFromDatabase()
    {
        try {
            $catalog = [];
            
            // Get table metadata
            if (DB::getSchemaBuilder()->hasTable('data_detail')) {
                $tables = DB::table('data_detail')
                    ->select('id', 'data_name', 'user_id','data_description', 'data_owner', 'data_subject_matter_expert', 'data_file','created_at', 'updated_at')
                    ->get();
                
                $catalog['tables'] = $tables->toArray();
            }
            
            // Get column metadata
            if (DB::getSchemaBuilder()->hasTable('column_details')) {
                $columns = DB::table('column_details')
                    ->select('id', 'data_detail_id', 'col_num','col_name', 'col_description', 'col_data_type', 'col_restriction', 'created_at', 'updated_at')
                    ->get();
                
                $catalog['columns'] = $columns->toArray();
            }
            
            // Get relationships/lineage
            if (DB::getSchemaBuilder()->hasTable('data_lineage')) {
                $relationships = DB::table('data_lineage')
                    ->select('id', 'source_dataset_id', 'target_dataset_id', 'lineage_type', 'column_mapping', 'transformation_logic','created_by', 'created_at', 'updated_at')
                    ->get();
                
                $catalog['relationships'] = $relationships->toArray();
            }
            
            return $catalog;
        } catch (\Exception $e) {
            Log::error('Error fetching data catalog: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get available datasets
     */
    private function getAvailableDatasets()
    {
        try {
            // Check for data_detail table (singular) first
            if (DB::getSchemaBuilder()->hasTable('data_detail')) {
                return DB::table('data_detail')
                    ->select('id', 'data_name', 'data_description', 'data_file', 'created_at')
                    ->orderBy('created_at', 'desc')
                    ->limit(10)
                    ->get()
                    ->toArray();
            }
            // Fallback to data_details (plural)
            elseif (DB::getSchemaBuilder()->hasTable('data_details')) {
                return DB::table('data_details')
                    ->select('id', 'data_name', 'data_description', 'data_file', 'created_at')
                    ->orderBy('created_at', 'desc')
                    ->limit(10)
                    ->get()
                    ->toArray();
            }
            
            return [];
        } catch (\Exception $e) {
            Log::error('Error fetching datasets: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Test database connection
     */
    public function testConnection(Request $request)
    {
        if (!$this->canAccessDatabaseConnection()) {
            AuditService::log(
                'Unauthorized database connection test attempt',
                'Database Connection',
                null,
                [
                    'user_role' => Auth::user()->roles ?? 'unknown',
                    'requested_host' => $request->host ?? 'unknown',
                    'requested_database' => $request->database ?? 'unknown',
                    'reason' => 'insufficient_permissions'
                ]
            );
            return response()->json([
                'success' => false,
                'message' => 'Access denied. Only Admin and Data Steward roles can test database connections.'
            ], 403);
        }
        $request->validate([
            'db_type' => 'required|string',
            'host' => 'required|string',
            'port' => 'required|integer',
            'database' => 'required|string',
            'username' => 'required|string',
            'password' => 'nullable|string'
        ]);
        
        try {
            $config = $this->buildConnectionConfig($request);
            
            // Create temporary connection
            config(['database.connections.test_connection' => $config]);
            
            // Test the connection
            DB::connection('test_connection')->getPdo();
            
            // Store connection details in session for backup use
            session(['current_db_connection' => [
                'db_type' => $request->db_type,
                'host' => $request->host,
                'port' => $request->port,
                'database' => $request->database,
                'username' => $request->username,
                'password' => $request->password ?? '',
                'schema' => $request->schema
            ]]);
            AuditService::log(
                'Database connection test initiated',
                'Database Connection',
                null,
                [
                    'db_type' => $request->db_type,
                    'host' => $request->host,
                    'port' => $request->port,
                    'database' => $request->database,
                    'username' => $request->username,
                    'schema' => $request->schema ?? null,
                    'user_id' => Auth::id(),
                    'user_name' => Auth::user()->name ?? 'Unknown'
                ]
            );
            // Record activity for testing connection
            ViewTracker::recordActivity([
                'description' => (Auth::user()->name ?? 'User') . ' tested database connection to ' . $request->host,
                'type' => 'test',
                'timestamp' => time(),
                'user_id' => Auth::id(),
                'model_type' => 'DatabaseConnection',
                'model_id' => null
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Connection successful!'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Database connection test failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Perform backup to connected database - FIXED VERSION
     */
    public function backup(Request $request)
    {
         if (!$this->canAccessDatabaseConnection()) {
            AuditService::log(
                'Unauthorized database backup attempt',
                'Database Backup',
                null,
                [
                    'user_role' => Auth::user()->roles ?? 'unknown',
                    'requested_table' => $request->table_name ?? 'unknown',
                    'backup_type' => $request->backup_type ?? 'unknown',
                    'reason' => 'insufficient_permissions'
                ]
            );

            return response()->json([
                'success' => false,
                'message' => 'Access denied. Only Admin and Data Steward roles can perform database backups.'
            ], 403);
        }
        try {
            // Validate request
            $validated = $request->validate([
                'table_name' => 'required|string',
                'backup_type' => 'required|in:policies_only,catalog_only,policies_and_catalog',
                'description' => 'nullable|string',
                'create_indexes' => 'boolean',
                'dataset_id' => 'nullable|integer'
            ]);

            
            
            // Get connection from session
            $connectionData = session('current_db_connection');
            if (!$connectionData) {
                return response()->json([
                    'success' => false,
                    'message' => 'No database connection found. Please test connection first.'
                ]);
            }

            // Get policies and catalog data from database
            $policies = $this->getPoliciesFromDatabase();
            $dataCatalog = $this->getDataCatalogFromDatabase();
            
            // Check if we have the required data types
            $hasPolicies = !empty($policies);
            $hasCatalog = !empty($dataCatalog);
            
            if (!$hasPolicies && !$hasCatalog) {
                return response()->json([
                    'success' => false,
                    'message' => 'No policies or data catalog found in database to backup.'
                ]);
            }

            // Validate backup type against available data
            if ($validated['backup_type'] === 'policies_only' && !$hasPolicies) {
                return response()->json([
                    'success' => false,
                    'message' => 'No policies found in database to backup.'
                ]);
            }
            
            if ($validated['backup_type'] === 'catalog_only' && !$hasCatalog) {
                return response()->json([
                    'success' => false,
                    'message' => 'No data catalog found in database to backup.'
                ]);
            }

            // Get dataset info if provided
            $datasetInfo = null;
            if (!empty($validated['dataset_id'])) {
                // Try data_detail first (singular)
                if (DB::getSchemaBuilder()->hasTable('data_detail')) {
                    $datasetInfo = DB::table('data_detail')
                        ->where('id', $validated['dataset_id'])
                        ->first();
                }
                elseif (DB::getSchemaBuilder()->hasTable('data_details')) {
                    $datasetInfo = DB::table('data_details')
                        ->where('id', $validated['dataset_id'])
                        ->first();
                }
            }

            // Perform the backup
            $backupResult = $this->performPoliciesAndCatalogBackup($connectionData, $validated, $policies, $dataCatalog, $datasetInfo);
        
            // Record activity for successful backup
            if ($backupResult['success']) {
                AuditService::log(
                    'Database backup completed successfully',
                    'Database Backup',
                    null,
                    [
                        'table_name' => $validated['table_name'],
                        'backup_type' => $validated['backup_type'],
                        'target_database' => $connectionData['database'],
                        'target_host' => $connectionData['host'],
                        'records_count' => $backupResult['records_count'] ?? 0,
                        'tables_created' => $backupResult['tables_created'] ?? [],
                        'completion_time' => now()->toISOString(),
                        'result' => 'success'
                    ]
                );
                ViewTracker::recordActivity([
                    'description' => (Auth::user()->name ?? 'User') . ' performed policies/catalog backup to ' . $connectionData['database'],
                    'type' => 'backup',
                    'timestamp' => time(),
                    'user_id' => Auth::id(),
                    'model_type' => 'DatabaseConnection',
                    'model_id' => null
                ]);
            }

            // FIXED: Return the backup result
            return response()->json($backupResult);
            
        } catch (\Exception $e) {
            Log::error('Policies/Catalog backup failed: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Backup failed: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Perform the actual backup process for policies and data catalog - FIXED VERSION
     */
    private function performPoliciesAndCatalogBackup($connectionData, $config, $policies, $dataCatalog, $datasetInfo = null)
    {
        
        try {
            // Setup external database connection
            $dbConfig = $this->buildConnectionConfigFromArray($connectionData);
            config(['database.connections.backup_db' => $dbConfig]);
            
            // Test connection before proceeding
            DB::connection('backup_db')->getPdo();
            
            $recordsCount = 0;
            $tableName = $config['table_name'];
            $tablesCreated = [];

            // Create and backup based on type
            if ($config['backup_type'] === 'policies_only' || $config['backup_type'] === 'policies_and_catalog') {
                $recordsCount += $this->backupPoliciesFromDatabase($tableName, $policies, $datasetInfo);
                $tablesCreated[] = $tableName . '_policies';
            }

            if ($config['backup_type'] === 'catalog_only' || $config['backup_type'] === 'policies_and_catalog') {
                $recordsCount += $this->backupDataCatalogFromDatabase($tableName, $dataCatalog, $datasetInfo);
                $tablesCreated[] = $tableName . '_tables';
                $tablesCreated[] = $tableName . '_columns';
                $tablesCreated[] = $tableName . '_relationships';
            }

            // Create indexes if requested
            if (!empty($config['create_indexes'])) {
                $this->createPoliciesCatalogIndexes($tableName);
            }
            ViewTracker::recordActivity([
                'description' => (Auth::user()->name ?? 'User') . ' starting data catalog backup to 3 separate tables',
                'type' => 'backup_detail',
                'timestamp' => time(),
                'user_id' => Auth::id(),
                'model_type' => 'DatabaseConnection',
                'model_id' => null,
                'metadata' => json_encode([
                    'backup_component' => 'data_catalog',
                    'tables_count' => isset($dataCatalog['tables']) ? count($dataCatalog['tables']) : 0,
                    'columns_count' => isset($dataCatalog['columns']) ? count($dataCatalog['columns']) : 0,
                    'relationships_count' => isset($dataCatalog['relationships']) ? count($dataCatalog['relationships']) : 0,
                    'target_tables' => [
                        $tableName . '_tables',
                        $tableName . '_columns', 
                        $tableName . '_relationships'
                    ]
                ])
            ]);

            return [
                'success' => true,
                'message' => 'Backup completed successfully! Created ' . count($tablesCreated) . ' tables.',
                'records_count' => $recordsCount,
                'database' => $connectionData['database'],
                'table_name' => $tableName,
                'tables_created' => $tablesCreated,
                'backup_type' => $config['backup_type']
            ];
            
        } catch (\Exception $e) {
            Log::error('Policies/Catalog backup process failed: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return [
                'success' => false,
                'message' => 'Backup process failed: ' . $e->getMessage(),
                'records_count' => 0
            ];
        }
    }

    /**
     * Backup policies data from database - FIXED VERSION
     */
    private function backupPoliciesFromDatabase($tableName, $policies, $datasetInfo = null)
    {
        try {
            ViewTracker::recordActivity([
                'description' => (Auth::user()->name ?? 'User') . ' starting policies backup to table: ' . $tableName . '_policies',
                'type' => 'backup_detail',
                'timestamp' => time(),
                'user_id' => Auth::id(),
                'model_type' => 'DatabaseConnection',
                'model_id' => null,
                'metadata' => json_encode([
                    'backup_component' => 'policies',
                    'table_name' => $tableName . '_policies',
                    'policy_types' => array_keys($policies),
                    'total_policies' => array_sum(array_map('count', $policies))
                ])
            ]);

            // Create table for policies
            $policiesTableName = $tableName . '_policies';
            $this->createPoliciesTable($policiesTableName);

            $recordsCount = 0;
            $datasetName = $datasetInfo ? $datasetInfo->data_name : 'System Policies';

            // Backup data governance policies
            foreach ($policies as $policyType => $policyList) {
                foreach ($policyList as $policy) {
                    // FIXED: Handle both array and object access
                    $policyArray = is_object($policy) ? (array) $policy : $policy;
                    
                    DB::connection('backup_db')->table($policiesTableName)->insert([
                        'dataset_name' => $datasetName,
                        'policy_type' => $policyType,
                        'policy_id' => $policyArray['id'] ?? null,
                        'policy_name' => $policyArray['policy_name'] ?? '',
                        'policy_description' => $policyArray['policy_description'] ?? '',
                        'policy_data' => json_encode($policyArray),
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                    $recordsCount++;
                }
            }

            return $recordsCount;
            
        } catch (\Exception $e) {
            Log::error('Policies backup failed: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return 0;
        }
    }

    /**
     * Backup data catalog from database - FIXED VERSION
     */
    private function backupDataCatalogFromDatabase($tableName, $dataCatalog, $datasetInfo = null)
    {
        try {
            ViewTracker::recordActivity([
                'description' => (Auth::user()->name ?? 'User') . ' starting data catalog backup to 3 separate tables',
                'type' => 'backup_detail',
                'timestamp' => time(),
                'user_id' => Auth::id(),
                'model_type' => 'DatabaseConnection',
                'model_id' => null,
                'metadata' => json_encode([
                    'backup_component' => 'data_catalog',
                    'tables_count' => isset($dataCatalog['tables']) ? count($dataCatalog['tables']) : 0,
                    'columns_count' => isset($dataCatalog['columns']) ? count($dataCatalog['columns']) : 0,
                    'relationships_count' => isset($dataCatalog['relationships']) ? count($dataCatalog['relationships']) : 0,
                    'target_tables' => [
                        $tableName . '_tables',
                        $tableName . '_columns', 
                        $tableName . '_relationships'
                    ]
                ])
            ]);

            $recordsCount = 0;
            $datasetName = $datasetInfo ? $datasetInfo->data_name : 'System Data Catalog';

            // Create separate tables for each catalog type
            $tablesTableName = $tableName . '_tables';
            $columnsTableName = $tableName . '_columns';
            $relationshipsTableName = $tableName . '_relationships';

            // Create the 3 separate tables
            $this->createDataTablesTable($tablesTableName);
            $this->createDataColumnsTable($columnsTableName);
            $this->createDataRelationshipsTable($relationshipsTableName);

            // Backup tables metadata to separate table
            if (isset($dataCatalog['tables']) && is_array($dataCatalog['tables'])) {
                foreach ($dataCatalog['tables'] as $table) {
                    $tableArray = is_object($table) ? (array) $table : $table;
                    
                    DB::connection('backup_db')->table($tablesTableName)->insert([
                        'dataset_name' => $datasetName,
                        'table_id' => $tableArray['id'] ?? null,
                        'table_name' => $tableArray['data_name'] ?? '',
                        'table_description' => $tableArray['data_description'] ?? '',
                        'data_owner' => $tableArray['data_owner'] ?? '',
                        'subject_matter_expert' => $tableArray['data_subject_matter_expert'] ?? '',
                        'data_file' => $tableArray['data_file'] ?? '',
                        'user_id' => $tableArray['user_id'] ?? null,
                        'table_data' => json_encode($tableArray),
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                    $recordsCount++;
                }
            }

            // Backup columns metadata to separate table
            if (isset($dataCatalog['columns']) && is_array($dataCatalog['columns'])) {
                foreach ($dataCatalog['columns'] as $column) {
                    $columnArray = is_object($column) ? (array) $column : $column;
                    
                    DB::connection('backup_db')->table($columnsTableName)->insert([
                        'dataset_name' => $datasetName,
                        'column_id' => $columnArray['id'] ?? null,
                        'data_detail_id' => $columnArray['data_detail_id'] ?? null,
                        'column_number' => $columnArray['col_num'] ?? null,
                        'column_name' => $columnArray['col_name'] ?? '',
                        'column_description' => $columnArray['col_description'] ?? '',
                        'data_type' => $columnArray['col_data_type'] ?? '',
                        'restrictions' => $columnArray['col_restriction'] ?? '',
                        'column_data' => json_encode($columnArray),
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                    $recordsCount++;
                }
            }

            // Backup relationships metadata to separate table
            if (isset($dataCatalog['relationships']) && is_array($dataCatalog['relationships'])) {
                foreach ($dataCatalog['relationships'] as $relationship) {
                    $relationshipArray = is_object($relationship) ? (array) $relationship : $relationship;
                    
                    DB::connection('backup_db')->table($relationshipsTableName)->insert([
                        'dataset_name' => $datasetName,
                        'relationship_id' => $relationshipArray['id'] ?? null,
                        'source_dataset_id' => $relationshipArray['source_dataset_id'] ?? null,
                        'target_dataset_id' => $relationshipArray['target_dataset_id'] ?? null,
                        'lineage_type' => $relationshipArray['lineage_type'] ?? '',
                        'column_mapping' => $relationshipArray['column_mapping'] ?? '',
                        'transformation_logic' => $relationshipArray['transformation_logic'] ?? '',
                        'created_by' => $relationshipArray['created_by'] ?? null,
                        'relationship_data' => json_encode($relationshipArray),
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                    $recordsCount++;
                }
            }

            return $recordsCount;
            
        } catch (\Exception $e) {
            Log::error('Data catalog backup failed: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return 0;
        }
    }

    /**
     * Create table for policies with enhanced fields
     */
    private function createPoliciesTable($tableName)
    {
        $sql = "CREATE TABLE IF NOT EXISTS `{$tableName}` (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            dataset_name VARCHAR(255),
            policy_type VARCHAR(100),
            policy_id BIGINT NULL,
            policy_name VARCHAR(255),
            policy_description TEXT,
            policy_data JSON,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        
        DB::connection('backup_db')->statement($sql);
    }
    /**
     * Create table for data tables metadata
     */
    private function createDataTablesTable($tableName)
    {
        $sql = "CREATE TABLE IF NOT EXISTS `{$tableName}` (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            dataset_name VARCHAR(255),
            table_id BIGINT NULL,
            table_name VARCHAR(255),
            table_description TEXT,
            data_owner VARCHAR(255),
            subject_matter_expert VARCHAR(255),
            data_file VARCHAR(500),
            user_id BIGINT NULL,
            table_data JSON,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        
        DB::connection('backup_db')->statement($sql);
    }

    /**
     * Create table for data columns metadata
     */
    private function createDataColumnsTable($tableName)
    {
        $sql = "CREATE TABLE IF NOT EXISTS `{$tableName}` (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            dataset_name VARCHAR(255),
            column_id BIGINT NULL,
            data_detail_id BIGINT NULL,
            column_number INT NULL,
            column_name VARCHAR(255),
            column_description TEXT,
            data_type VARCHAR(100),
            restrictions TEXT,
            column_data JSON,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        
        DB::connection('backup_db')->statement($sql);
    }

    /**
     * Create table for data relationships metadata
     */
    private function createDataRelationshipsTable($tableName)
    {
        $sql = "CREATE TABLE IF NOT EXISTS `{$tableName}` (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            dataset_name VARCHAR(255),
            relationship_id BIGINT NULL,
            source_dataset_id BIGINT NULL,
            target_dataset_id BIGINT NULL,
            lineage_type VARCHAR(100),
            column_mapping TEXT,
            transformation_logic TEXT,
            created_by BIGINT NULL,
            relationship_data JSON,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        
        DB::connection('backup_db')->statement($sql);
    }

    /**
     * Create table for data catalog with enhanced fields
     */
    private function createDataCatalogTable($tableName)
    {
        $sql = "CREATE TABLE IF NOT EXISTS `{$tableName}` (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            dataset_name VARCHAR(255),
            catalog_type VARCHAR(100),
            catalog_id BIGINT NULL,
            catalog_name VARCHAR(255),
            catalog_description TEXT,
            catalog_data JSON,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        
        DB::connection('backup_db')->statement($sql);
    }

    /**
     * Create indexes for policies and catalog tables
     */
    private function createPoliciesCatalogIndexes($tableName)
    {
        try {
            // Policy table indexes
            DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_policies_type ON `{$tableName}_policies` (policy_type)");
            DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_policies_name ON `{$tableName}_policies` (policy_name)");
            DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_policies_created ON `{$tableName}_policies` (created_at)");
            
            // Tables indexes
            DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_tables_name ON `{$tableName}_tables` (table_name)");
            DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_tables_owner ON `{$tableName}_tables` (data_owner)");
            DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_tables_created ON `{$tableName}_tables` (created_at)");
            
            // Columns indexes
            DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_columns_name ON `{$tableName}_columns` (column_name)");
            DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_columns_data_detail ON `{$tableName}_columns` (data_detail_id)");
            DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_columns_type ON `{$tableName}_columns` (data_type)");
            DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_columns_created ON `{$tableName}_columns` (created_at)");
            
            // Relationships indexes
            DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_relationships_type ON `{$tableName}_relationships` (lineage_type)");
            DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_relationships_source ON `{$tableName}_relationships` (source_dataset_id)");
            DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_relationships_target ON `{$tableName}_relationships` (target_dataset_id)");
            DB::connection('backup_db')->statement("CREATE INDEX IF NOT EXISTS idx_{$tableName}_relationships_created ON `{$tableName}_relationships` (created_at)");
            
        } catch (\Exception $e) {
            Log::warning('Index creation failed: ' . $e->getMessage());
        }
    }

    /**
     * Build connection config from array
     */
    private function buildConnectionConfigFromArray($connectionData)
    {
        $request = (object) $connectionData;
        return $this->buildConnectionConfig($request);
    }

    /**
     * Build database connection configuration
     */
    private function buildConnectionConfig($request)
    {
        $baseConfig = [
            'host' => $request->host,
            'port' => $request->port,
            'database' => $request->database,
            'username' => $request->username,
            'password' => $request->password ?? '',
        ];

        switch ($request->db_type) {
            case 'postgresql':
                return array_merge($baseConfig, [
                    'driver' => 'pgsql',
                    'charset' => 'utf8',
                    'prefix' => '',
                    'prefix_indexes' => true,
                    'schema' => $request->schema ?: 'public',
                    'sslmode' => 'prefer',
                ]);

            case 'xampp':
            case 'mysql':
            case 'mariadb':
                return array_merge($baseConfig, [
                    'driver' => 'mysql',
                    'charset' => 'utf8mb4',
                    'collation' => 'utf8mb4_unicode_ci',
                    'prefix' => '',
                    'prefix_indexes' => true,
                    'strict' => true,
                    'engine' => null,
                ]);

            case 'sqlserver':
                return array_merge($baseConfig, [
                    'driver' => 'sqlsrv',
                    'charset' => 'utf8',
                    'prefix' => '',
                    'prefix_indexes' => true,
                ]);

            case 'sqlite':
                return [
                    'driver' => 'sqlite',
                    'database' => $request->database,
                    'prefix' => '',
                ];

            default:
                throw new \Exception('Unsupported database type: ' . $request->db_type);
        }
    }


    
    /**
     * Get connections from JSON file
     */
    private function getConnectionsFromFile()
    {
        if (Storage::exists($this->connectionsFile)) {
            $content = Storage::get($this->connectionsFile);
            return json_decode($content, true) ?: [];
        }
        return [];
    }

    /**
     * Save connections to JSON file
     */
    private function saveConnectionsToFile($connections)
    {
        Storage::put($this->connectionsFile, json_encode($connections, JSON_PRETTY_PRINT));
    }

    /**
     * Delete connection
     */
    public function delete($id)
    {
        try {
            $connections = $this->getConnectionsFromFile();
            
            // Find the connection to get its name for activity logging
            $connectionToDelete = null;
            foreach ($connections as $conn) {
                if ($conn['id'] === $id) {
                    $connectionToDelete = $conn;
                    break;
                }
            }
            
            $connections = array_filter($connections, function($conn) use ($id) {
                return $conn['id'] !== $id;
            });
            
            $this->saveConnectionsToFile(array_values($connections));
            
            // Record activity for deleting connection
            if ($connectionToDelete) {
                ViewTracker::recordActivity([
                    'description' => (Auth::user()->name ?? 'User') . ' deleted database connection: ' . $connectionToDelete['name'],
                    'type' => 'delete',
                    'timestamp' => time(),
                    'user_id' => Auth::id(),
                    'model_type' => 'DatabaseConnection',
                    'model_id' => $id
                ]);
            }
            
            return response()->json(['success' => true, 'message' => 'Connection deleted successfully']);
        } catch (\Exception $e) {
            Log::error('Error deleting database connection: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Store database connection
     */
    public function store(Request $request)
    {
        $request->validate([
            'db_type' => 'required|string',
            'host' => 'required|string',
            'port' => 'required|integer',
            'database' => 'required|string',
            'username' => 'required|string',
            'password' => 'nullable|string',
            'connection_name' => 'required|string'
        ]);

        try {
            // Test connection first
            $config = $this->buildConnectionConfig($request);
            config(['database.connections.test_connection' => $config]);
            DB::connection('test_connection')->getPdo();

            // Get existing connections
            $connections = $this->getConnectionsFromFile();

            // Check if connection name already exists
            foreach ($connections as $conn) {
                if ($conn['name'] === $request->connection_name) {
                    return back()->withErrors(['connection_name' => 'Connection name already exists']);
                }
            }

            // Add new connection
            $newConnection = [
                'id' => uniqid(),
                'name' => $request->connection_name,
                'type' => $request->db_type,
                'host' => $request->host,
                'port' => $request->port,
                'database' => $request->database,
                'username' => $request->username,
                'password' => $request->password ? encrypt($request->password) : '',
                'schema' => $request->schema,
                'created_at' => now()->toISOString()
            ];

            $connections[] = $newConnection;
            $this->saveConnectionsToFile($connections);

            // Record activity for creating connection
            ViewTracker::recordActivity([
                'description' => (Auth::user()->name ?? 'User') . ' created database connection: ' . $request->connection_name,
                'type' => 'create',
                'timestamp' => time(),
                'user_id' => Auth::id(),
                'model_type' => 'DatabaseConnection',
                'model_id' => $newConnection['id']
            ]);

            return redirect()->route('database.connection')
                ->with('success', 'Database connection saved successfully!');

        } catch (\Exception $e) {
            Log::error('Failed to save database connection: ' . $e->getMessage());
            
            // Record failed creation activity
            ViewTracker::recordActivity([
                'description' => (Auth::user()->name ?? 'User') . ' failed to create database connection: ' . $request->connection_name,
                'type' => 'error',
                'timestamp' => time(),
                'user_id' => Auth::id(),
                'model_type' => 'DatabaseConnection',
                'model_id' => null
            ]);
            
            return back()->withErrors([
                'connection' => 'Failed to save connection: ' . $e->getMessage()
            ])->withInput();
        }
    }
}