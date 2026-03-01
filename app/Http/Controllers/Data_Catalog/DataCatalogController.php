<?php

namespace App\Http\Controllers\Data_Catalog;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\DataDetail; // Assuming you have a model for the data list
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use App\Services\FileAnalysisService;
use App\Services\ColumnClassificationService;
use Illuminate\Support\Facades\Storage; 
use App\Models\ColumnDetail;
use App\Services\AuditService; 
use App\Models\DataLineage;
use Illuminate\Support\Facades\Auth;
use App\Services\ViewTracker; 
use App\Services\DataEncryptionService; 
use App\Models\User; // Assuming you have a User model for user details

class DataCatalogController extends Controller
{
    protected $fileAnalysisService;
    protected $columnClassificationService; 
    protected $dataEncryptionService;
    /**
     * Create a new controller instance with dependencies
     */
    public function __construct()
    {
        $this->fileAnalysisService = new FileAnalysisService();
        $this->columnClassificationService = new ColumnClassificationService(); 
        $this->dataEncryptionService = new DataEncryptionService();
    }

    /**
     * Check if user can add/modify data
     */
    private function canModifyData()
    {
        $originalRole = Auth::user()->roles ?? 'data_analyst';
        $userRole = strtolower(str_replace(' ', '_', $originalRole));
        return in_array($userRole, ['admin', 'data_steward']);
    }

    /**
     * Check if user is admin
     */
    private function isAdmin()
    {
        $originalRole = Auth::user()->roles ?? 'data_analyst';
        $userRole = strtolower(str_replace(' ', '_', $originalRole));
        return $userRole === 'admin';
    }



    // Display a listing of the data
    public function index()
    {
        // Check if user is authenticated
        if (!auth()->check()) {
            return redirect()->route('login');
        }
        
        // Get the authenticated user
        $user = auth()->user();
        $userCompany = $user->company_name;
        // Removed invalid $id usage; if needed, filter $dataDetails by company_name instead
        $dataDetails = DataDetail::whereHas('user', function($query) use ($user) {
            $query->where('company_name', $user->company_name);
        })->get();
        // Make sure this variable is named $dataDetails (with an "s")
        // $dataDetails = DataDetail::all();
        // Calculate canModifyData using the same logic as the private method
        $originalRole = Auth::user()->roles ?? 'data_analyst';
        $userRole = strtolower(str_replace(' ', '_', $originalRole));
        $canModifyData = in_array($userRole, ['admin', 'data_steward']);

        // Pass dataDetails and canModifyData to the view
        return view('data_catalog.data_list', compact('dataDetails', 'canModifyData'));
    }

     
    /**
     * Store method - modified to save column details
     */
    public function store(Request $request)
    {
        if (!$this->canModifyData()) {
            return redirect()->back()->with('error', 'You do not have permission to add data.');
        }
        try {
            // Validate the request data
            $validated = $request->validate([
                'data_name' => 'required|string|max:255',
                'data_description' => 'nullable|string',
                'data_owner' => 'nullable|string|max:255',
                'data_subject_matter_expert' => 'nullable|string|max:255',
                'data_file' => 'nullable|file|max:10240|mimes:xlsx,xls,csv,doc,docx,pdf',
            ]);
    
            // Check if dataset with same name already exists for this user
            $existingDataset = DataDetail::where('data_name', $request->data_name)
                ->where('user_id', auth()->id())
                ->first();
            
            if ($existingDataset) {
                // Audit log for attempted duplicate creation
                AuditService::log(
                    "Attempted to create duplicate dataset: {$request->data_name}", 
                    'Data Catalog', 
                    null, 
                    [
                        'attempted_name' => $request->data_name,
                        'existing_dataset_id' => $existingDataset->id,
                        'user_id' => auth()->id(),
                        'user_email' => auth()->user()->email
                    ]
                );
                return back()->withInput()
                    ->with('error', 'A dataset with this name already exists. Please choose a different name.');
            }
    
            // Create data detail instance
            $dataDetail = new DataDetail();
            $dataDetail->data_name = $request->data_name;
            $dataDetail->user_id = auth()->id();
            $dataDetail->data_description = $request->data_description;
            $dataDetail->data_owner = $request->data_owner;
            $dataDetail->data_subject_matter_expert = $request->data_subject_matter_expert;
            
            // Initialize file info and column count variables
            $fileInfo = null;
            $columnCount = 0;
            
            // Handle file upload
            if ($request->hasFile('data_file')) {
                $file = $request->file('data_file');
                $fileName = time() . '_' . $file->getClientOriginalName();
                
                // Store the file in public storage for easier access
                $filePath = $file->storeAs('files', $fileName, 'public');
                $dataDetail->data_file = $filePath;
    
                // Collect file information for audit log
                $fileInfo = [
                    'original_name' => $file->getClientOriginalName(),
                    'file_name' => $fileName,
                    'file_path' => $filePath,
                    'file_size' => $file->getSize(),
                    'file_extension' => $file->getClientOriginalExtension(),
                    'mime_type' => $file->getMimeType()
                ];
                
                Log::info('File stored successfully', ['path' => $filePath]);
            }
    
            $dataDetail->save();
            
            // If file was uploaded, analyze it and store column details
            if ($request->hasFile('data_file')) {
                $this->analyzeAndStoreColumnDetails($dataDetail);
                // Get the actual column count after analysis
                $columnCount = $dataDetail->columnDetails()->count();
            }
        
            Log::info('Data detail created successfully', [
                'id' => $dataDetail->id,
                'data_name' => $dataDetail->data_name,
                'data_file' => $dataDetail->data_file ?? 'No file'
            ]);
    
            // Comprehensive audit log for successful data creation
            AuditService::log(
                "Created new dataset: {$dataDetail->data_name}", 
                'Data Catalog', 
                $dataDetail->id, 
                [
                    'dataset_id' => $dataDetail->id,
                    'dataset_name' => $dataDetail->data_name,
                    'data_description' => $dataDetail->data_description,
                    'data_owner' => $dataDetail->data_owner,
                    'data_subject_matter_expert' => $dataDetail->data_subject_matter_expert,
                    'file_info' => $fileInfo,
                    'column_count' => $columnCount,
                    'has_file' => !empty($dataDetail->data_file),
                    'creator_user_id' => auth()->id(),
                    'creator_name' => auth()->user()->first_name . ' ' . auth()->user()->last_name,
                    'creator_email' => auth()->user()->email,
                    'created_at' => $dataDetail->created_at->format('Y-m-d H:i:s'),
                    'auto_analysis_performed' => $columnCount > 0
                ]
            );
    
            return redirect()->route('data_catalog.data_list')
                ->with('success', 'Data detail created successfully');
    
        } catch (\Exception $e) {
            Log::error('Error creating data detail', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // Audit log for failed creation
            AuditService::log(
                "Failed to create dataset: " . ($request->data_name ?? 'Unknown'),
                'Data Catalog',
                null,
                [
                    'attempted_name' => $request->data_name ?? 'Unknown',
                    'error' => $e->getMessage(),
                    'user_id' => auth()->id(),
                    'user_email' => auth()->user()->email
                ]
            );
            
            return back()->withInput()
                ->with('error', 'Error creating data detail: ' . $e->getMessage());
        }
    }
    // Show the form for creating a new data
    public function create()
    {
        if (!$this->canModifyData()) {
            abort(403, 'You do not have permission to add data.');
        }

        return view('data_catalog.add_data');
    }
       

    // Display the specified data
        // ...existing code...
    
    // Display the specified data
    public function show($id)
    {
        try {
            $user = auth()->user();
            $dataDetail = DataDetail::where('id', $id)
                ->where('company_name', $user->company_name)
                ->firstOrFail();
    
            // Record view activity
            // AuditService::log(
            //     "Viewed dataset: {$dataDetail->data_name}",
            //     'Data Catalog',
            //     $dataDetail->id,
            //     [
            //         'dataset_id' => $dataDetail->id,
            //         'dataset_name' => $dataDetail->data_name,
            //         'viewer_id' => auth()->id(),
            //         'viewer_email' => auth()->user()->email ?? 'Guest'
            //     ]
            // );
            
    
            return response()->json($dataDetail);
    
        } catch (\Exception $e) {
            Log::error('Error showing data detail', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);
    
            return response()->json(['message' => 'Data not found'], 404);
        }
    }
   /**
     * Update the data detail.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $id)
    {
        // Check permissions
        if (!$this->canModifyData()) {
            return redirect()->back()->with('error', 'You do not have permission to update data.');
        }
        try {
            // Validate the incoming request
            $request->validate([
                'data_name' => 'required|string|max:255',
                'data_description' => 'nullable|string',
                'data_owner' => 'nullable|string|max:255',
                'data_subject_matter_expert' => 'nullable|string|max:255',
                'abstract' => 'nullable|string',
            ]);
            
            // Find the data detail record
            $dataDetail = DataDetail::findOrFail($id);
            
            // Update the record with form data
            $dataDetail->data_name = $request->data_name;
            $dataDetail->data_description = $request->data_description;
            $dataDetail->data_owner = $request->data_owner;
            $dataDetail->data_subject_matter_expert = $request->data_subject_matter_expert;
            
            
            // // Update abstract if the column exists and was sent in the request
            // if (Schema::hasColumn('data_detail', 'abstract') && $request->has('abstract')) {
            //     $dataDetail->abstract = $request->abstract;
            // }
            
            // Save the changes
            $dataDetail->save();
            
            Log::info('Data detail updated successfully', [
                'id' => $dataDetail->id,
                'data_name' => $dataDetail->data_name
            ]);

            //         // After successful update
            AuditService::log(
                "Updated data catalog entry: {$dataDetail->data_name}", 
                'Data Catalog', 
                $dataDetail->id, 
                ['updated_fields' => $request->only(['data_name', 'data_description', 'data_owner', 'data_subject_matter_expert'])]
            );
            
            return redirect()->route('data_catalog.data_overview', ['id' => $dataDetail->id])
                ->with('success', 'Data detail updated successfully');
                
        } catch (\Exception $e) {
            Log::error('Error updating data detail', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);
            
            return back()->with('error', 'An error occurred while updating the data: ' . $e->getMessage());
        }
    }

    
    /**
     * Remove the specified data from storage with comprehensive audit logging
     */
    public function destroy($id)
    {
        try {
            if (!auth()->check()) {
                return redirect()->route('login')->with('error', 'You must be logged in to delete data');
            }

            // Check permissions
            if (!$this->canModifyData()) {
                return redirect()->route('data_catalog.data_list')
                    ->with('error', 'You do not have permission to delete data');
            }

            $dataDetail = DataDetail::findOrFail($id);
            
            // Check if user has permission to delete this data
            if ($dataDetail->user_id !== auth()->id()) {
                // Audit log for unauthorized deletion attempt
                AuditService::log(
                    "Unauthorized attempt to delete dataset: {$dataDetail->data_name}", 
                    'Data Catalog', 
                    $id, 
                    [
                        'dataset_id' => $dataDetail->id,
                        'dataset_name' => $dataDetail->data_name,
                        'dataset_owner_id' => $dataDetail->user_id,
                        'attempted_by_user_id' => auth()->id(),
                        'attempted_by_email' => auth()->user()->email,
                        'access_denied' => true
                    ]
                );
                
                return redirect()->route('data_catalog.data_list')
                    ->with('error', 'You do not have permission to delete this data');
            }
    
            // Store comprehensive details before deletion for audit log
            $deletionDetails = [
                'dataset_id' => $dataDetail->id,
                'dataset_name' => $dataDetail->data_name,
                'data_description' => $dataDetail->data_description,
                'data_owner' => $dataDetail->data_owner,
                'data_subject_matter_expert' => $dataDetail->data_subject_matter_expert,
                'original_user_id' => $dataDetail->user_id,
                'file_path' => $dataDetail->data_file,
                'created_at' => $dataDetail->created_at,
                'updated_at' => $dataDetail->updated_at,
                'deleted_by_user_id' => auth()->id(),
                'deleted_by_name' => auth()->user()->first_name . ' ' . auth()->user()->last_name,
                'deleted_by_email' => auth()->user()->email,
                'deleted_at' => now()
            ];
    
            // Get column details count before deletion
            $columnDetails = $dataDetail->columnDetails()->get();
            $deletionDetails['column_count'] = $columnDetails->count();
            $deletionDetails['column_details'] = $columnDetails->map(function($col) {
                return [
                    'col_num' => $col->col_num,
                    'col_name' => $col->col_name,
                    'col_description' => $col->col_description,
                    'col_data_type' => $col->col_data_type,
                    'col_restriction' => $col->col_restriction
                ];
            })->toArray();
    
            // Check for related data lineage records
            $relatedLineage = DataLineage::where('source_dataset_id', $id)
                ->orWhere('target_dataset_id', $id)
                ->get();
                
            if ($relatedLineage->isNotEmpty()) {
                $deletionDetails['affected_lineage_count'] = $relatedLineage->count();
                $deletionDetails['affected_lineage_ids'] = $relatedLineage->pluck('id')->toArray();
            }
    
            // Check if file exists and get file info
            $fileInfo = null;
            if (!empty($dataDetail->data_file) && Storage::disk('public')->exists($dataDetail->data_file)) {
                $fullPath = Storage::disk('public')->path($dataDetail->data_file);
                $fileInfo = [
                    'file_path' => $dataDetail->data_file,
                    'file_size' => filesize($fullPath),
                    'file_exists' => true,
                    'file_deleted' => false
                ];
    
                // Delete the physical file
                try {
                    Storage::disk('public')->delete($dataDetail->data_file);
                    $fileInfo['file_deleted'] = true;
                    Log::info('Associated file deleted successfully', ['path' => $dataDetail->data_file]);
                } catch (\Exception $fileError) {
                    $fileInfo['file_deletion_error'] = $fileError->getMessage();
                    Log::error('Error deleting associated file', [
                        'path' => $dataDetail->data_file,
                        'error' => $fileError->getMessage()
                    ]);
                }
            } else {
                $fileInfo = [
                    'file_path' => $dataDetail->data_file ?? 'No file',
                    'file_exists' => false,
                    'file_deleted' => false
                ];
            }
    
            $deletionDetails['file_info'] = $fileInfo;
    
            // Delete related column details first (cascade)
            $dataDetail->columnDetails()->delete();
    
            // Delete the main data detail record
            $dataDetail->delete();
    
            // Comprehensive audit log for successful deletion
            AuditService::log(
                "Deleted dataset: {$deletionDetails['dataset_name']}", 
                'Data Catalog', 
                $id, 
                $deletionDetails
            );
    
            Log::info('Data detail deleted successfully', [
                'id' => $id,
                'name' => $deletionDetails['dataset_name'],
                'deleted_by' => auth()->id()
            ]);
    
            return redirect()->route('data_catalog.data_list')
                ->with('success', 'Data detail deleted successfully');
    
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {

            return redirect()->route('data_catalog.data_list')
                ->with('error', 'Data not found');
    
        } catch (\Exception $e) {
            Log::error('Error deleting data detail', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->route('data_catalog.data_list')
                ->with('error', 'Error deleting data detail. Please try again.');
        }
    }
     // Add download method here
     public function download($id)
     {
        $user = auth()->user();
        $dataDetail = DataDetail::findOrFail($id); 

         if ($dataDetail->data_file) {
             return response()->download(storage_path('app/public/' . $dataDetail->data_file));
         }
         
         return back()->with('error', 'File not found');
     }
        
    /**
     * Overview method - modified to handle restricted data access
     */
    public function overview($id)
    {
        try {
            $user = auth()->user();
            $dataDetail = DataDetail::findOrFail($id); 
            
            // Record view activity
            AuditService::log(
                "Viewed dataset overview: {$dataDetail->data_name}",
                'Data Catalog',
                $dataDetail->id,
                [
                    'dataset_id' => $dataDetail->id,
                    'dataset_name' => $dataDetail->data_name,
                    'viewer_id' => auth()->id(),
                    'viewer_email' => auth()->user()->email ?? 'Guest',
                    'viewer_role' => auth()->user()->roles ?? 'Guest',
                    'can_view_restricted' => $this->dataEncryptionService->canViewRestrictedData()
                ]
            );
            
            ViewTracker::recordView($dataDetail, auth()->id());
            
            // Generate file analysis if a file exists
            $fileAnalysis = 'No file analysis available';
            
            if (!empty($dataDetail->data_file)) {
                Log::info('Analyzing file for data overview', [
                    'id' => $id, 
                    'file_path' => $dataDetail->data_file
                ]);
                
                if (!$this->fileAnalysisService) {
                    $this->fileAnalysisService = new FileAnalysisService();
                }
                
                $fileAnalysis = $this->fileAnalysisService->analyzeFile($dataDetail->data_file);
            }
            
            // Check if column details exist in database
            $columnDetailsCount = $dataDetail->columnDetails()->count();
            
            // If no column details exist, but a file does, analyze and store them
            if ($columnDetailsCount === 0 && !empty($dataDetail->data_file) && Storage::disk('public')->exists($dataDetail->data_file)) {
                $this->analyzeAndStoreColumnDetails($dataDetail);
            }

            // Get column details from database with access control
            $columnDetails = $dataDetail->columnDetails()
                ->orderBy('col_num')
                ->get()
                ->map(function ($column) {
                    return [
                        'id' => $column->id,
                        'col_num' => $column->col_num,
                        'col_name' => $column->col_name,
                        'col_description' => $column->col_description, // Keep description visible
                        'col_data_type' => $column->col_data_type,
                        'col_restriction' => $column->col_restriction,
                        'is_restricted' => $column->col_restriction === 'Restricted',
                        'user_can_view' => $column->col_restriction !== 'Restricted' || $this->dataEncryptionService->canViewRestrictedData()
                    ];
                })
                ->toArray();

            // Get file data for the table view (limited for performance)
            // Get file data for the table view (limited for performance)
            $maxRows = 1000000000;
            $tableData = [];
            $hasMoreRows = false;

            if (!empty($dataDetail->data_file) && Storage::disk('public')->exists($dataDetail->data_file)) {
                list($tableData, $hasMoreRows) = $this->getTableData($dataDetail->data_file, $maxRows);
                
                
                // Apply data masking to restricted columns if user cannot view restricted data
                if (!empty($tableData) && !$this->dataEncryptionService->canViewRestrictedData()) {
                    // Get restricted column names from database
                    $restrictedColumns = $dataDetail->columnDetails()
                        ->where('col_restriction', 'Restricted')
                        ->pluck('col_name')
                        ->toArray();
                    
                    
                    // DEBUG: Log sample data before masking
                    if (!empty($tableData)) {
                        Log::info('Before Masking', [
                            'first_row' => $tableData[0] ?? null,
                            'column_names_in_data' => !empty($tableData) ? array_keys($tableData[0]) : []
                        ]);
                    }
                    
                    // Mask restricted column data values in the table
                    foreach ($tableData as &$row) {
                        foreach ($restrictedColumns as $restrictedCol) {
                            if (isset($row[$restrictedCol])) {
                                $originalValue = $row[$restrictedCol];
                                $row[$restrictedCol] = $this->dataEncryptionService->encryptValue($row[$restrictedCol]);
                                
                                // DEBUG: Log each masking operation
                                Log::info('Masking Column', [
                                    'column' => $restrictedCol,
                                    'original' => $originalValue,
                                    'masked' => $row[$restrictedCol]
                                ]);
                            }
                        }
                    }
                    
                    // DEBUG: Log sample data after masking
                    if (!empty($tableData)) {
                        Log::info('After Masking', [
                            'first_row' => $tableData[0] ?? null
                        ]);
                    }
                } else {
                    Log::info('Masking Skipped', [
                        'reason' => empty($tableData) ? 'No table data' : 'User can view restricted data'
                    ]);
                }
            }
            
            return view('data_catalog.data_overview', [    
                'dataDetail' => $dataDetail,
                'fileAnalysis' => $fileAnalysis,
                'columnDetails' => $columnDetails,
                'tableData' => $tableData,
                'hasMoreRows' => $hasMoreRows,
                'userRole' => auth()->user()->roles ?? 'guest',
                'canViewRestricted' => $this->dataEncryptionService->canViewRestrictedData()
            ]);

        } catch (\Exception $e) {
            Log::error('Error viewing data detail', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);
            
            return redirect()->route('data_catalog.data_list')
                ->with('error', 'Error viewing data detail: ' . $e->getMessage());
        }
    }
    // /**
    //  * Get column details from file or provide defaults
    //  *
    //  * @param DataDetail $dataDetail
    //  * @return array
    //  */
    private function getColumnDetails($dataDetail)
    {
        $columnDetails = [];
        
        try {
            $filePath = $dataDetail->data_file;
            $extension = pathinfo($filePath, PATHINFO_EXTENSION);
            
            // Based on file type, generate appropriate column details
            switch (strtolower($extension)) {
                case 'csv':
                    $columnDetails = $this->getColumnDetailsFromCsv($filePath);
                    break;
                    
                case 'xlsx':
                case 'xls':
                    $columnDetails = $this->getColumnDetailsFromExcel($filePath);
                    break;
                    
                default:
                    // Default placeholder columns
                    $columnDetails = $this->getDefaultColumnDetails();
                    break;
            }
        } catch (\Exception $e) {
            Log::error('Error getting column details', [
                'error' => $e->getMessage()
            ]);
            
            // Return empty array on error
            $columnDetails = [];
        }
        
        return $columnDetails;
    }

    /**
     * Generate column details from a CSV file
     */
    private function getColumnDetailsFromCsv($filePath)
{
    try {
        $fullPath = Storage::disk('public')->path($filePath);
        $file = fopen($fullPath, 'r');
        
        if (!$file) {
            Log::error('Failed to open CSV file', ['path' => $filePath]);
            return $this->getDefaultColumnDetails();
        }
        
        // Read header row
        $headers = fgetcsv($file);
        
        // Read first data row for samples
        $sampleData = fgetcsv($file);
        
        fclose($file);
        
        if (!$headers || !is_array($headers)) {
            Log::error('Invalid CSV format - no headers found', ['path' => $filePath]);
            return $this->getDefaultColumnDetails();
        }
        
        // Use our classification service to generate AI-powered column details
        return $this->columnClassificationService->classifyColumns($headers, $sampleData);
        
    } catch (\Exception $e) {
        Log::error('Error parsing CSV file for column details', [
            'error' => $e->getMessage()
        ]);
        return $this->getDefaultColumnDetails();
    }
}
     /**
     * Analyze file and store column details in database
     */
    private function analyzeAndStoreColumnDetails(DataDetail $dataDetail)
    {
        try {
            if (empty($dataDetail->data_file)) {
                return;
            }
            
            // Get column details from file
            $columnDetails = $this->getColumnDetails($dataDetail);
            
            if (empty($columnDetails)) {
                return;
            }
            
            // Clear existing column details if any
            $dataDetail->columnDetails()->delete();
            
            // Store new column details in database
            foreach ($columnDetails as $column) {
                $dataDetail->columnDetails()->create([
                    'col_num' => $column['col_num'],
                    'col_name' => $column['col_name'],
                    'col_description' => $column['col_description'],
                    'col_data_type' => $column['col_data_type'],
                    'col_restriction' => $column['col_restriction']
                ]);
            }
            
            Log::info('Column details stored for data detail', [
                'data_detail_id' => $dataDetail->id,
                'columns_count' => count($columnDetails)
            ]);
        } catch (\Exception $e) {
            Log::error('Error storing column details', [
                'data_detail_id' => $dataDetail->id,
                'error' => $e->getMessage()
            ]);
        }
    }
    /**
     * Update column details for a data detail
     */
    public function updateColumnDetails(Request $request, $id)
    {
        try {
            $dataDetail = DataDetail::findOrFail($id);
            
            $validated = $request->validate([
                'columns.*.id' => 'nullable|integer',
                'columns.*.col_num' => 'required|integer',
                'columns.*.col_name' => 'required|string',
                'columns.*.col_description' => 'required|string',
                'columns.*.col_data_type' => 'required|string|in:String,Integer,Decimal,Boolean,Date/Time,Email,Unknown',
                'columns.*.col_restriction' => 'required|string|in:Viewable,Editable,Restricted'
            ]);
            
            $updatedCount = 0;
            $createdCount = 0;
            
            foreach ($validated['columns'] as $columnData) {
                if (!empty($columnData['id'])) {
                    // Update existing column
                    $column = ColumnDetail::findOrFail($columnData['id']);
                    $column->update([
                        'col_description' => $columnData['col_description'],
                        'col_data_type' => $columnData['col_data_type'],
                        'col_restriction' => $columnData['col_restriction']
                    ]);
                    $updatedCount++;
                    
                    Log::info('Column updated', [
                        'column_id' => $column->id,
                        'data_detail_id' => $dataDetail->id
                    ]);
                } else {
                    // Create new column
                    ColumnDetail::create([
                        'data_detail_id' => $dataDetail->id,
                        'col_num' => $columnData['col_num'],
                        'col_name' => $columnData['col_name'],
                        'col_description' => $columnData['col_description'],
                        'col_data_type' => $columnData['col_data_type'],
                        'col_restriction' => $columnData['col_restriction']
                    ]);
                    $createdCount++;
                }
            }
            
            Log::info('Column details processed', [
                'data_detail_id' => $dataDetail->id,
                'total_columns' => count($validated['columns']),
                'updated' => $updatedCount,
                'created' => $createdCount
            ]);
    
            // Enhanced audit log
            AuditService::log(
                "Updated column details for dataset: {$dataDetail->data_name}", 
                'Data Catalog', 
                $dataDetail->id, 
                [
                    'dataset_name' => $dataDetail->data_name,
                    'total_columns' => count($validated['columns']),
                    'columns_updated' => $updatedCount,
                    'columns_created' => $createdCount,
                    'updated_by' => auth()->user()->first_name . ' ' . auth()->user()->last_name
                ]
            );
            
            return redirect()->route('data_catalog.data_overview', ['id' => $id])
                ->with('success', 'Column details updated successfully');
    
        } catch (\Exception $e) {
            Log::error('Error updating column details', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // Audit log for failed update
            AuditService::log(
                "Failed to update column details for dataset ID: {$id}",
                'Data Catalog',
                $id,
                [
                    'error' => $e->getMessage(),
                    'updated_by' => auth()->user()->first_name . ' ' . auth()->user()->last_name
                ]
            );
            
            return back()->with('error', 'Error updating column details: ' . $e->getMessage());
        }
    }
    /**
     * Generate column details from Excel files
     */
    private function getColumnDetailsFromExcel($filePath)
    {
        try {
            // Check if PhpSpreadsheet is available
            if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
                Log::warning('PhpSpreadsheet not available. Using default Excel analysis.');
                return $this->getDefaultColumnDetails();
            }
            
            $fullPath = Storage::disk('public')->path($filePath);
            
            if (!file_exists($fullPath)) {
                Log::error('Excel file does not exist', ['path' => $fullPath]);
                return $this->getDefaultColumnDetails();
            }
            
            try {
                // Load the spreadsheet
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($fullPath);
                $worksheet = $spreadsheet->getActiveSheet();
                
                // Get highest column and row
                $highestColumn = $worksheet->getHighestColumn();
                $highestRow = $worksheet->getHighestRow();
                
                if ($highestRow < 1) {
                    Log::error('Excel file has no data rows');
                    return $this->getDefaultColumnDetails();
                }
                
                // Convert column letter to number for proper iteration
                $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
                
                // Get header row (row 1)
                $headers = [];
                for ($col = 1; $col <= $highestColumnIndex; $col++) {
                    $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
                    $headerValue = $worksheet->getCell($columnLetter . '1')->getCalculatedValue();
                    $headers[] = ($headerValue === null) ? "Column{$col}" : (string)$headerValue;
                }
                
                // Get sample data from row 2 (if available)
                $sampleData = [];
                if ($highestRow >= 2) {
                    for ($col = 1; $col <= $highestColumnIndex; $col++) {
                        $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
                        $sampleValue = $worksheet->getCell($columnLetter . '2')->getCalculatedValue();
                        $sampleData[] = ($sampleValue === null) ? '' : (string)$sampleValue;
                    }
                } else {
                    // No sample data available, fill with empty strings
                    $sampleData = array_fill(0, count($headers), '');
                }
                
                Log::info('Excel file processed for column analysis', [
                    'headers_count' => count($headers),
                    'sample_data_count' => count($sampleData),
                    'headers' => array_slice($headers, 0, 5) // Log first 5 headers for debugging
                ]);
                
                // Use our AI classification on the real data from Excel
                return $this->columnClassificationService->classifyColumns($headers, $sampleData);
                
            } catch (\PhpOffice\PhpSpreadsheet\Exception $e) {
                Log::error('PhpSpreadsheet error processing Excel file', [
                    'error' => $e->getMessage(),
                    'file_path' => $filePath
                ]);
                return $this->getDefaultColumnDetails();
            }
            
        } catch (\Exception $e) {
            Log::error('Error processing Excel file for column details', [
                'error' => $e->getMessage(),
                'file_path' => $filePath,
                'trace' => $e->getTraceAsString()
            ]);
            return $this->getDefaultColumnDetails();
        }
    }
    public function reanalyzeColumns(Request $request, $id)
    {
        try {
            $dataDetail = DataDetail::findOrFail($id);
            
            // Force reanalysis
            $dataDetail->columnDetails()->delete();
            $this->analyzeAndStoreColumnDetails($dataDetail);
            
            return redirect()->route('data_catalog.data_overview', ['id' => $id])
                ->with('success', 'Columns analyzed successfully');
        } catch (\Exception $e) {
            Log::error('Error analyzing columns', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);
            
            return back()->with('error', 'Error analyzing columns: ' . $e->getMessage());
        }
    }
    /**
     * Generate default column details
     */
    private function getDefaultColumnDetails()
    {
        return [
            [
                'col_num' => 1,
                'col_name' => 'Column1',
                'col_description' => 'First column',
                'col_data_type' => 'String',
                'col_restriction' => 'Visible'
            ],
            [
                'col_num' => 2,
                'col_name' => 'Column2',
                'col_description' => 'Second column',
                'col_data_type' => 'String',
                'col_restriction' => 'Editable'
            ]
        ];
    }
    /**
     * Get sample rows of data from the uploaded file
     * 
     * @param string $filePath Path to the file in storage
     * @param int $maxRows Maximum number of rows to return
     * @return array Array containing [tableData, hasMoreRows]
     */
    // private function getTableData($filePath, $maxRows = 10)
    // {
    //     set_time_limit(120);
    //     $tableData = [];
    //     $hasMoreRows = false;

    //     try {
    //         $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    //         $fullPath = Storage::disk('public')->path($filePath);

    //         if (!file_exists($fullPath)) {
    //             Log::error('File does not exist at path: ' . $fullPath);
    //             return [[], false];
    //         }

    //         if ($extension === 'csv') {
    //             // --- CSV SUPPORT ---
    //             if (($handle = fopen($fullPath, 'r')) !== false) {
    //                 $header = fgetcsv($handle); // skip header
    //                 $rowCount = 0;
    //                 while (($row = fgetcsv($handle)) !== false && $rowCount < $maxRows) {
    //                     $tableData[] = $row;
    //                     $rowCount++;
    //                 }
    //                 // Check if there are more rows
    //                 if (fgetcsv($handle) !== false) {
    //                     $hasMoreRows = true;
    //                 }
    //                 fclose($handle);
    //             }
    //         } elseif (in_array($extension, ['xlsx', 'xls'])) {
    //             // --- Excel SUPPORT ---
    //             if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
    //                 Log::warning('PhpSpreadsheet not available');
    //                 return [[], false];
    //             }

    //             try {
    //                 $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($fullPath);
    //                 $worksheet = $spreadsheet->getActiveSheet();
    //                 $highestColumn = $worksheet->getHighestColumn();
    //                 $highestRow = $worksheet->getHighestRow();
                    
    //                 // Convert column letter to number for iteration
    //                 $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
                    
    //                 // Check if there are more rows than we want to display
    //                 $hasMoreRows = $highestRow > ($maxRows + 1); // +1 for header row
                    
    //                 // Determine the last row to read (don't exceed maxRows + header)
    //                 $lastRow = min($highestRow, $maxRows + 1);
                    
    //                 // Read data rows (starting from row 2, skipping header)
    //                 for ($row = 2; $row <= $lastRow; $row++) {
    //                     $rowData = [];
                        
    //                     // Read each column in this row
    //                     for ($col = 1; $col <= $highestColumnIndex; $col++) {
    //                         $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
    //                         $cellValue = $worksheet->getCell($columnLetter . $row)->getCalculatedValue();
                            
    //                         // Handle null values and convert to string
    //                         $rowData[] = ($cellValue === null) ? '' : (string)$cellValue;
    //                     }
                        
    //                     $tableData[] = $rowData;
    //                 }
                    
    //                 // Additional check: if we read exactly maxRows, check if there's one more
    //                 if (!$hasMoreRows && $lastRow == ($maxRows + 1) && $highestRow > $lastRow) {
    //                     $hasMoreRows = true;
    //                 }
                    
    //             } catch (\PhpOffice\PhpSpreadsheet\Exception $e) {
    //                 Log::error('PhpSpreadsheet error reading Excel file', [
    //                     'file_path' => $filePath,
    //                     'error' => $e->getMessage()
    //                 ]);
    //                 return [[], false];
    //             }
    //         } else {
    //             Log::warning('Unsupported file extension', ['extension' => $extension]);
    //             return [[], false];
    //         }

    //         Log::info('Table data loaded successfully', [
    //             'file_path' => $filePath,
    //             'extension' => $extension,
    //             'rows_loaded' => count($tableData),
    //             'has_more_rows' => $hasMoreRows
    //         ]);

    //         return [$tableData, $hasMoreRows];

    //     } catch (\Exception $e) {
    //         Log::error('Error reading file data for table view', [
    //             'file_path' => $filePath,
    //             'error' => $e->getMessage(),
    //             'trace' => $e->getTraceAsString()
    //         ]);
    //         return [[], false];
    //     }
    // }
    // Replace current file processing with these optimized methods:

    private function getTableData($filePath, $maxRows = 10)
    {
        set_time_limit(60);
        ini_set('memory_limit', '512M');
        
        try {
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            $fullPath = Storage::disk('public')->path($filePath);
            
            if (!file_exists($fullPath)) {
                Log::error('File does not exist at path: ' . $fullPath);
                return [[], false];
            }
            
            // Get column restrictions once at the beginning
            $dataDetail = DataDetail::where('data_file', $filePath)->first();
            $columnRestrictions = [];
            
            if ($dataDetail) {
                $columns = $dataDetail->columnDetails()->get();
                foreach ($columns as $column) {
                    $columnRestrictions[$column->col_num] = $column->col_restriction;
                }
            }
            
            $canViewRestricted = $this->dataEncryptionService->canViewRestrictedData();
            
            // For CSV files - much faster than PhpSpreadsheet
            if ($extension === 'csv') {
                $tableData = [];
                $hasMoreRows = false;
                $rowCount = 0;
                
                if (($handle = fopen($fullPath, 'r')) !== false) {
                    // Skip header
                    fgetcsv($handle);
                    
                    while (($row = fgetcsv($handle)) !== false && $rowCount < $maxRows) {
                        // Apply encryption to restricted columns
                        $processedRow = [];
                        foreach ($row as $colIndex => $cellValue) {
                            $colNum = $colIndex + 1; // Convert 0-based to 1-based
                            $restriction = $columnRestrictions[$colNum] ?? 'Viewable';
                            
                            if ($restriction === 'Restricted' && !$canViewRestricted) {
                                $cellValue = $this->dataEncryptionService->encryptValue($cellValue);
                            }
                            
                            $processedRow[] = $cellValue;
                        }
                        
                        $tableData[] = $processedRow;
                        $rowCount++;
                    }
                    
                    // Check if there are more rows without loading them
                    $hasMoreRows = (fgetcsv($handle) !== false);
                    fclose($handle);
                }
                
                return [$tableData, $hasMoreRows];
            }
            // For Excel files - optimized PhpSpreadsheet usage
            elseif (in_array($extension, ['xlsx', 'xls'])) {
                if (!class_exists('\PhpOffice\PhpSpreadsheet\Reader\Xlsx')) {
                    Log::warning('PhpSpreadsheet not available');
                    return [[], false];
                }
                
                $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
                $reader->setReadDataOnly(true); // Critical for performance
                $reader->setReadEmptyCells(false);
                
                // Only read the first sheet and limited rows
                $spreadsheet = $reader->load($fullPath);
                $worksheet = $spreadsheet->getActiveSheet();
                
                $tableData = [];
                $highestRow = $worksheet->getHighestRow();
                
                // Check if we have any data
                if ($highestRow <= 1) {
                    Log::warning('No data rows found in file - only header or empty file');
                    unset($spreadsheet, $worksheet, $reader);
                    return [[], false];
                }
                
                $lastRow = min($highestRow, $maxRows + 1); // +1 for header
                $hasMoreRows = ($highestRow > $lastRow);
                
                // Get highest column once
                $highestColumn = $worksheet->getHighestColumn();
                $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
                
                // Read data rows (starting from row 2)
                for ($row = 2; $row <= $lastRow; $row++) {
                    $rowData = [];
                    for ($col = 1; $col <= $highestColumnIndex; $col++) {
                        $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
                        $cell = $worksheet->getCell($columnLetter . $row);
                        $cellValue = $cell->getCalculatedValue();
                        $cellValue = $cellValue === null ? '' : $cellValue;
                        
                        // Apply access control based on column restriction
                        $restriction = $columnRestrictions[$col] ?? 'Viewable';
                        
                        if ($restriction === 'Restricted' && !$canViewRestricted) {
                            $cellValue = $this->dataEncryptionService->encryptValue($cellValue);
                        }
                        
                        $rowData[] = $cellValue;
                    }
                    $tableData[] = $rowData;
                }
                
                // Explicitly unset to free memory
                unset($spreadsheet, $worksheet, $reader);
                
                Log::info('Optimized table data extracted with access control', [
                    'rows_extracted' => count($tableData),
                    'user_can_view_restricted' => $canViewRestricted,
                    'total_data_rows' => $highestRow - 1,
                    'restrictions_applied' => array_filter($columnRestrictions, function($r) { return $r === 'Restricted'; })
                ]);
                
                return [$tableData, $hasMoreRows];
            }
            
            return [[], false];
            
        } catch (\Exception $e) {
            Log::error('Optimized file reading with encryption failed', [
                'file_path' => $filePath,
                'error' => $e->getMessage()
            ]);
            return [[], false];
        }
    }
        /**
         * Update table data
         */
    public function updateTableData(Request $request, $id)
    {
        try {
            $dataDetail = DataDetail::findOrFail($id);
            
            // Log the request data for debugging
            Log::info('Table data update request', [
                'data_detail_id' => $id,
                'columns' => $request->input('columns'),
                'data_count' => count($request->input('data', []))
            ]);
            
            // Get file path
            $filePath = $dataDetail->data_file;
            if (empty($filePath) || !Storage::disk('public')->exists($filePath)) {
                return back()->with('error', 'File not found');
            }
            
            // Load the spreadsheet
            $fullPath = Storage::disk('public')->path($filePath);
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($fullPath);
            $worksheet = $spreadsheet->getActiveSheet();
            
            // Update cells based on submitted data
            foreach ($request->input('data', []) as $rowIndex => $rowData) {
                $excelRowIndex = $rowIndex + 2; // +2 because row 1 is header and we're 0-indexed in PHP
                
                foreach ($rowData as $columnId => $cellValue) {
                    // Find the column detail to get the column number
                    $columnDetail = ColumnDetail::find($columnId);
                    if ($columnDetail && $columnDetail->col_restriction == 'Editable') {
                        // Convert to Excel column letter (A, B, C, etc.)
                        $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnDetail->col_num);
                        $cellCoordinate = $columnLetter . $excelRowIndex;
                        
                        // Update the cell value
                        Log::info("Updating cell {$cellCoordinate}", ['value' => $cellValue]);
                        $worksheet->setCellValue($cellCoordinate, $cellValue);
                    }
                }
            }
            
            // Save the updated spreadsheet
            $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
            $writer->save($fullPath);
            
            // // Log to audit trail
            AuditService::log(
                "Updated table data for: {$dataDetail->data_name}", 
                'Data Catalog', 
                $dataDetail->id, 
                ['rows_modified' => count($request->input('data', []))]
            );
            
            return redirect()->route('data_catalog.data_overview', ['id' => $id])
                ->with('success', 'Table data updated successfully');
                
        } catch (\Exception $e) {
            Log::error('Error updating table data', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return back()->with('error', 'Error updating table data: ' . $e->getMessage());
        }
    }
    /**
     * Show form for extracting columns from existing data
     */
    public function showExtractForm($id)
    {
        // Check permissions
        if (!$this->canModifyData()) {
            return redirect()->route('data_catalog.data_list')
                ->with('error', 'You do not have permission to delete data');
        }
        try {
            $dataDetail = DataDetail::findOrFail($id);
            
            // Get column details
            $columnDetails = $dataDetail->columnDetails()
                ->orderBy('col_num')
                ->get();
                
            return view('data_catalog.extract_data', [
                'dataDetail' => $dataDetail,
                'columnDetails' => $columnDetails
            ]);
        } catch (\Exception $e) {
            Log::error('Error showing extract form', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);
            
            return redirect()->route('data_catalog.data_list')
                ->with('error', 'Error preparing extraction form: ' . $e->getMessage());
        }
    }
    
     /**
     * Extract selected columns and create new data
     */
     public function extractData(Request $request, $id)
    {
        // Check permissions
        if (!$this->canModifyData()) {
            return redirect()->route('data_catalog.data_list')
                ->with('error', 'You do not have permission to delete data');
        }

        try {
            $validated = $this->validateExtractionRequest($request);
            $sourceData = $this->getSourceData($id);
            $selectedColumns = $this->getSelectedColumns($validated['columns']);
            
            $extractionResult = $this->performDataExtraction($sourceData, $selectedColumns, $validated);
            
            $this->recordDataLineage($sourceData, $extractionResult, $selectedColumns);
            $this->logAuditTrail($sourceData, $extractionResult, $selectedColumns);
            
            return redirect()->route('data_catalog.data_overview', ['id' => $extractionResult->id])
                ->with('success', 'Data extracted successfully. New data entry created.');
                
        } catch (\Exception $e) {
            Log::error('Error extracting data', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return back()->with('error', 'Error extracting data: ' . $e->getMessage());
        }
    }

    /**
     * Validate the extraction request
     */
    private function validateExtractionRequest(Request $request): array
    {
        return $request->validate([
            'columns' => 'required|array',
            'columns.*' => 'required|integer|exists:column_details,id',
            'new_data_name' => 'required|string|max:255',
            'new_data_description' => 'nullable|string',
        ]);
    }

    /**
     * Get source data and validate file exists
     */
    private function getSourceData(int $id): DataDetail
    {
        $sourceData = DataDetail::findOrFail($id);
        
        if (empty($sourceData->data_file) || !Storage::disk('public')->exists($sourceData->data_file)) {
            throw new \Exception('Source file not found');
        }
        
        return $sourceData;
    }

    /**
     * Get selected columns ordered by column number
     */
    private function getSelectedColumns(array $columnIds): \Illuminate\Database\Eloquent\Collection
    {
        return ColumnDetail::whereIn('id', $columnIds)
            ->orderBy('col_num')
            ->get();
    }

    /**
     * Perform the actual data extraction
     */
    private function performDataExtraction(DataDetail $sourceData, $selectedColumns, array $validated): DataDetail
    {
        // Check if target dataset already exists
        $existingDataset = DataDetail::where('data_name', $validated['new_data_name'])
            ->where('user_id', auth()->id())
            ->first();
            
        if ($existingDataset) {
            throw new \Exception('A dataset with this name already exists. Please choose a different name.');
        }

        $extractedFile = $this->createExtractedFile($sourceData, $selectedColumns);
        $newDataDetail = $this->createNewDataDetail($sourceData, $validated, $extractedFile);
        $this->createColumnDetails($newDataDetail, $selectedColumns);
        
        return $newDataDetail;
    }

    /**
     * Create the extracted Excel file
     */
    private function createExtractedFile(DataDetail $sourceData, $selectedColumns): string
    {
        $sourceFilePath = Storage::disk('public')->path($sourceData->data_file);
        $sourceSpreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($sourceFilePath);
        $sourceWorksheet = $sourceSpreadsheet->getActiveSheet();
        
        $newSpreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $newWorksheet = $newSpreadsheet->getActiveSheet();
        
        $this->copySelectedColumnsData($sourceWorksheet, $newWorksheet, $selectedColumns);
        $this->formatNewWorksheet($newWorksheet, count($selectedColumns));
        
        return $this->saveExtractedFile($newSpreadsheet, $sourceData);
    }

    /**
     * Copy data from selected columns to new worksheet
     */
    private function copySelectedColumnsData($sourceWorksheet, $newWorksheet, $selectedColumns): void
    {
        $highestRow = $sourceWorksheet->getHighestRow();
        $newCol = 1;

        // Assign canViewRestricted before using it
        $canViewRestricted = $this->dataEncryptionService->canViewRestrictedData();
        
        foreach ($selectedColumns as $column) {
            $sourceLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column->col_num);
            $targetLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($newCol);
            
            // Copy header
            $headerValue = $sourceWorksheet->getCell($sourceLetter . '1')->getValue();
            $newWorksheet->setCellValue($targetLetter . '1', $headerValue);
            $newWorksheet->getStyle($targetLetter . '1')->getFont()->setBold(true);
            
            // Copy data
            for ($row = 2; $row <= $highestRow; $row++) {
                $value = $sourceWorksheet->getCell($sourceLetter . $row)->getValue();
                if ($column->col_restriction === 'Restricted' && !$canViewRestricted) {
                    $value = $this->dataEncryptionService->encryptValue($value);
                }
                $newWorksheet->setCellValue($targetLetter . $row, $value);
            }
            
            $newCol++;
        }
    }

    /**
     * Format the new worksheet
     */
    private function formatNewWorksheet($newWorksheet, int $columnCount): void
    {
        foreach (range(1, $columnCount) as $col) {
            $letter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
            $newWorksheet->getColumnDimension($letter)->setAutoSize(true);
        }
    }

    /**
     * Save the extracted file
     */
    private function saveExtractedFile(\PhpOffice\PhpSpreadsheet\Spreadsheet $spreadsheet, DataDetail $sourceData): string
    {
        $newFileName = time() . '_extracted_' . pathinfo($sourceData->data_file, PATHINFO_FILENAME) . '.xlsx';
        $newFilePath = 'files/' . $newFileName;
        $fullNewPath = Storage::disk('public')->path($newFilePath);
        
        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save($fullNewPath);
        
        return $newFilePath;
    }

    /**
     * Create new data detail record
     */
    private function createNewDataDetail(DataDetail $sourceData, array $validated, string $filePath): DataDetail
    {
        $newDataDetail = new DataDetail();
        $newDataDetail->data_name = $validated['new_data_name'];
        $newDataDetail->data_description = $validated['new_data_description'] ?? 'Extracted from ' . $sourceData->data_name;
        $newDataDetail->user_id = auth()->id();
        $newDataDetail->data_owner = auth()->user()->first_name . ' ' . auth()->user()->last_name;
        $newDataDetail->data_subject_matter_expert = $sourceData->data_subject_matter_expert;
        $newDataDetail->data_file = $filePath;
        $newDataDetail->save();
        
        return $newDataDetail;
    }

    /**
     * Create column details for the new dataset
     */
    private function createColumnDetails(DataDetail $newDataDetail, $selectedColumns): array
    {
        // Clear any existing column details
        ColumnDetail::where('data_detail_id', $newDataDetail->id)->delete();
        
        $columnMappings = [];
        $newColNum = 1;
        
        foreach ($selectedColumns as $column) {
            $newColumnDetail = ColumnDetail::create([
                'data_detail_id' => $newDataDetail->id,
                'col_num' => $newColNum,
                'col_name' => $column->col_name,
                'col_description' => $column->col_description,
                'col_data_type' => $column->col_data_type,
                'col_restriction' => $column->col_restriction
            ]);
            
            $columnMappings[] = [
                'source_dataset_id' => $column->data_detail_id,
                'source_column_id' => $column->id,
                'source_column_name' => $column->col_name,
                'source_column' => $column->col_name,
                'target_dataset_id' => $newDataDetail->id,
                'target_column_id' => $newColumnDetail->id,
                'target_column_name' => $newColumnDetail->col_name,
                'target_column' => $newColumnDetail->col_name,
                'transformation' => 'extract'
            ];
            
            $newColNum++;
        }
        
        return $columnMappings;
    }

    /**
     * Record data lineage
     */
    private function recordDataLineage(DataDetail $sourceData, DataDetail $newDataDetail, $selectedColumns): void
    {
        $columnMappings = $this->createColumnDetails($newDataDetail, $selectedColumns);
        
        // Get row count from source
        $sourceFilePath = Storage::disk('public')->path($sourceData->data_file);
        $sourceSpreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($sourceFilePath);
        $rowCount = $sourceSpreadsheet->getActiveSheet()->getHighestRow() - 1; // Subtract header row
        
        DataLineage::create([
            'source_dataset_id' => $sourceData->id,
            'target_dataset_id' => $newDataDetail->id,
            'lineage_type' => 'extract',
            'column_mapping' => $columnMappings,
            'transformation_logic' => [
                'operation' => 'column_extraction',
                'source_dataset' => $sourceData->data_name,
                'extracted_columns' => $selectedColumns->pluck('col_name')->toArray(),
                'row_count' => $rowCount
            ],
            'created_by' => auth()->id()
        ]);
    }

    /**
     * Log audit trail
     */
    private function logAuditTrail(DataDetail $sourceData, DataDetail $newDataDetail, $selectedColumns): void
    {
        // Get row count
        $sourceFilePath = Storage::disk('public')->path($sourceData->data_file);
        $sourceSpreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($sourceFilePath);
        $rowCount = $sourceSpreadsheet->getActiveSheet()->getHighestRow() - 1;
        
        AuditService::log(
            "Extracted data from '{$sourceData->data_name}' to create new data '{$newDataDetail->data_name}'",
            'Data Catalog',
            $newDataDetail->id,
            [
                'source_id' => $sourceData->id,
                'source_name' => $sourceData->data_name,
                'extraction_type' => 'single_source_extract',
                'column_count' => count($selectedColumns),
                'row_count' => $rowCount
            ]
        );
    }
    /**
     * Show form for extracting columns from multiple data sources
     */
    public function showMultiExtractForm(Request $request)
    {
        // Check permissions
        if (!$this->canModifyData()) {
            return redirect()->route('data_catalog.data_list')
                ->with('error', 'You do not have permission to delete data');
        }
        try {
            // Get all available data sources
            $dataSources = DataDetail::orderBy('data_name')->get();
            
            // If specific sources were selected via query parameters, pre-select them
            $selectedSourceIds = $request->input('sources', []);
            
            // Make sure selectedSourceIds is always an array, even if single value was passed
            if (!is_array($selectedSourceIds)) {
                $selectedSourceIds = [$selectedSourceIds];
            }
            
            // Convert string IDs to integers to ensure correct comparisons
            $selectedSourceIds = array_map('intval', $selectedSourceIds);
            
            // Get column details for each selected source
            $selectedSources = [];
            
            if (!empty($selectedSourceIds)) {
                foreach ($selectedSourceIds as $sourceId) {
                    $source = DataDetail::find($sourceId);
                    
                    if (!$source) {
                        continue; // Skip if source not found
                    }
                    
                    $columnDetails = $source->columnDetails()->orderBy('col_num')->get();
                    
                    $selectedSources[] = [
                        'source' => $source,
                        'columns' => $columnDetails
                    ];
                }
            }
            
            // Debug information to help troubleshoot
            Log::info('Multi-extract form data', [
                'dataSources_count' => $dataSources->count(),
                'selectedSourceIds' => $selectedSourceIds,
                'selectedSources_count' => count($selectedSources)
            ]);
            
            return view('data_catalog.extract_multiple_data', [
                'dataSources' => $dataSources,
                'selectedSources' => $selectedSources,
                'selectedSourceIds' => $selectedSourceIds
            ]);
        } catch (\Exception $e) {
            Log::error('Error showing multi-extract form', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return redirect()->route('data_catalog.data_list')
                ->with('error', 'Error preparing extraction form: ' . $e->getMessage());
        }
    }
    
    /**
     * Extract selected columns from multiple tables and create new merged data
     */
        
    public function extractMultiData(Request $request)
    {
        // Check permissions
        if (!$this->canModifyData()) {
            return redirect()->route('data_catalog.data_list')
                ->with('error', 'You do not have permission to delete data');
        }

        set_time_limit(300); // 5 minutes

        try {
            $validated = $this->validateMultiExtractionRequest($request);
            $extractionConfig = $this->parseExtractionConfiguration($validated);
            
            $this->validateTargetDatasetName($validated['new_data_name']);
            
            $sources = $this->getSourceDatasets($validated['sources']);
            $allSourceData = $this->loadSourceData($sources, $extractionConfig['sourceToColumns']);
            
            $combinedData = $this->combineSelectedData($allSourceData, $validated['join_method'], $extractionConfig['joinColumns']);
            
            $newDataDetail = $this->createMergedDataset($validated, $sources, $extractionConfig, $combinedData);
            
            $this->recordMultiSourceLineage($sources, $newDataDetail, $extractionConfig, $validated, count($combinedData));
            $this->logMultiSourceAuditTrail($sources, $newDataDetail, $validated, $extractionConfig, count($combinedData));
            
            return redirect()->route('data_catalog.data_overview', ['id' => $newDataDetail->id])
                ->with('success', "Data successfully extracted and merged with lineage tracking. " . count($combinedData) . " rows processed.");
                
        } catch (\Exception $e) {
            Log::error('Error extracting/merging data', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return back()->withInput()->with('error', 'Error extracting data: ' . $e->getMessage());
        }
    }

    /**
     * Validate the multi-source extraction request
     */
    private function validateMultiExtractionRequest(Request $request): array
    {
        return $request->validate([
            'sources' => 'required|array',
            'sources.*' => 'required|integer|exists:data_detail,id',
            'columns' => 'required|array',
            'columns.*' => 'required|string', // Format: {source_id}_{column_id}
            'new_data_name' => 'required|string|max:255',
            'new_data_description' => 'nullable|string',
            'join_method' => 'required|in:inner,left,right,full',
            'join_column' => 'required|array',
            'join_column.*' => 'required|string', // Format: {source_id}_{column_id}
        ]);
    }

    /**
     * Parse and organize the extraction configuration
     */
    private function parseExtractionConfiguration(array $validated): array
    {
        $sourceToColumns = [];
        $columnMapping = [];
        $joinColumns = [];

        // Parse column selections
        foreach ($validated['columns'] as $combinedId) {
            [$sourceId, $columnId] = explode('_', $combinedId);
            
            if (!isset($sourceToColumns[$sourceId])) {
                $sourceToColumns[$sourceId] = [];
            }
            
            $sourceToColumns[$sourceId][] = $columnId;
            $columnMapping[$combinedId] = [
                'source_id' => $sourceId,
                'column_id' => $columnId
            ];
        }

        // Parse join columns
        foreach ($validated['join_column'] as $sourceId => $combinedId) {
            [$sourceId, $columnId] = explode('_', $combinedId);
            $joinColumns[$sourceId] = $columnId;
        }

        return [
            'sourceToColumns' => $sourceToColumns,
            'columnMapping' => $columnMapping,
            'joinColumns' => $joinColumns
        ];
    }

    /**
     * Validate that the target dataset name doesn't already exist
     */
    private function validateTargetDatasetName(string $datasetName): void
    {
        $existingDataset = DataDetail::where('data_name', $datasetName)
            ->where('user_id', auth()->id())
            ->first();
            
        if ($existingDataset) {
            throw new \Exception('A dataset with this name already exists. Please choose a different name.');
        }
    }

    /**
     * Get source datasets
     */
    private function getSourceDatasets(array $sourceIds): \Illuminate\Database\Eloquent\Collection
    {
        return DataDetail::whereIn('id', $sourceIds)->get()->keyBy('id');
    }

    /**
     * Load data from all source files
     */
    private function loadSourceData($sources, array $sourceToColumns): array
    {
        $allSourceData = [];

        foreach ($sources as $sourceId => $source) {
            $this->validateSourceFile($source);
            $sourceData = $this->extractDataFromSource($source, $sourceToColumns[$sourceId] ?? []);
            $allSourceData[$sourceId] = $sourceData;
            
            Log::info("Data loaded from source", [
                'source_id' => $sourceId,
                'rows_loaded' => count($sourceData),
                'sample_row' => !empty($sourceData) ? array_slice($sourceData[0], 0, 3) : []
            ]);
        }

        return $allSourceData;
    }

    /**
     * Validate that source file exists
     */
    private function validateSourceFile(DataDetail $source): void
    {
        if (empty($source->data_file) || !Storage::disk('public')->exists($source->data_file)) {
            throw new \Exception("Source file not found for: {$source->data_name}");
        }
    }

    /**
     * Extract data from a single source file
     */
    private function extractDataFromSource(DataDetail $source, array $selectedColumnIds): array
    {
        $sourceFilePath = Storage::disk('public')->path($source->data_file);
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($sourceFilePath);
        $worksheet = $spreadsheet->getActiveSheet();
        
        $highestRow = $worksheet->getHighestRow();
        $sourceColumns = $this->getSourceColumns($source->id, $selectedColumnIds);
        
        Log::info("Loading data from source", [
            'source_id' => $source->id,
            'source_name' => $source->data_name,
            'selected_columns' => $selectedColumnIds,
            'total_rows' => $highestRow
        ]);

        return $this->extractRowsFromWorksheet($worksheet, $sourceColumns, $highestRow);
    }

    /**
     * Get source columns for a specific source
     */
    private function getSourceColumns(int $sourceId, array $columnIds): \Illuminate\Database\Eloquent\Collection
    {
        return ColumnDetail::whereIn('id', $columnIds)
            ->where('data_detail_id', $sourceId)
            ->orderBy('col_num')
            ->get();
    }

    /**
     * Extract rows from worksheet
     */
    private function extractRowsFromWorksheet($worksheet, $sourceColumns, int $highestRow): array
    {
        $sourceData = [];
        
        // Extract data rows (skip header row 1)
        for ($row = 2; $row <= $highestRow; $row++) {
            $rowData = [];
            
            foreach ($sourceColumns as $column) {
                $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column->col_num);
                $value = $worksheet->getCell($columnLetter . $row)->getCalculatedValue();
                $rowData[$column->id] = $value ?? '';
            }
            
            $sourceData[] = $rowData;
        }

        return $sourceData;
    }

    /**
     * Create the merged dataset
     */
    private function createMergedDataset(array $validated, $sources, array $extractionConfig, array $combinedData): DataDetail
    {
        $columnOrder = $this->buildColumnOrder($validated['sources'], $extractionConfig['sourceToColumns']);
        $filePath = $this->createMergedExcelFile($combinedData, $columnOrder, $sources);
        
        return $this->createDataDetailRecord($validated, $filePath, $columnOrder);
    }

    /**
     * Build column order for the merged dataset
     */
    private function buildColumnOrder(array $sourceIds, array $sourceToColumns): array
    {
        $columnOrder = [];
        
        foreach ($sourceIds as $sourceId) {
            if (!isset($sourceToColumns[$sourceId])) {
                continue;
            }
            
            $sourceColumns = ColumnDetail::whereIn('id', $sourceToColumns[$sourceId])->get();
            foreach ($sourceColumns as $column) {
                $columnOrder[] = [
                    'source_id' => $sourceId,
                    'column_id' => $column->id,
                    'column' => $column
                ];
            }
        }
        
        Log::info('Column order built', [
            'column_count' => count($columnOrder),
            'sources_count' => count($sourceIds)
        ]);

        return $columnOrder;
    }

    /**
     * Create the merged Excel file
     */
    private function createMergedExcelFile(array $combinedData, array $columnOrder, $sources): string
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $worksheet = $spreadsheet->getActiveSheet();
        
        $this->writeHeaderRow($worksheet, $columnOrder, $sources);
        $totalRowsWritten = $this->writeDataRows($worksheet, $combinedData, $columnOrder);
        $this->autoSizeColumns($worksheet, count($columnOrder));
        
        $filePath = $this->saveSpreadsheet($spreadsheet);
        $this->verifyExcelFile(Storage::disk('public')->path($filePath), $totalRowsWritten);
        
        return $filePath;
    }

    /**
     * Write header row to worksheet
     */
    private function writeHeaderRow($worksheet, array $columnOrder, $sources): void
    {
        $headerCol = 1;
        foreach ($columnOrder as $colInfo) {
            $column = $colInfo['column'];
            $sourceName = $sources[$colInfo['source_id']]->data_name;
            $targetLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($headerCol);
            
            $headerValue = "{$sourceName}_{$column->col_name}";
            $worksheet->setCellValue($targetLetter . '1', $headerValue);
            $worksheet->getStyle($targetLetter . '1')->getFont()->setBold(true);
            
            $headerCol++;
        }
        
        Log::info('Header row written', ['total_columns' => $headerCol - 1]);
    }

    /**
     * Write data rows to worksheet
     */
    private function writeDataRows($worksheet, array $combinedData, array $columnOrder): int
    {
        $dataRow = 2;
        $totalRowsWritten = 0;
        $canViewRestricted = $this->dataEncryptionService->canViewRestrictedData();

        foreach ($combinedData as $rowIndex => $combinedRow) {
            $dataCol = 1;
            
            foreach ($columnOrder as $colInfo) {
                $columnId = $colInfo['column_id'];
                $targetLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($dataCol);
                
                $value = $combinedRow[$columnId] ?? '';
                if ($colInfo['column']->col_restriction === 'Restricted' && !$canViewRestricted) {
                    $value = $this->dataEncryptionService->encryptValue($value);
                }
                $worksheet->setCellValue($targetLetter . $dataRow, $value);
                
                if ($totalRowsWritten < 3) {
                    Log::info("Writing cell", [
                        'cell' => $targetLetter . $dataRow,
                        'column_id' => $columnId,
                        'value' => $value
                    ]);
                }
                
                $dataCol++;
            }
            
            $totalRowsWritten++;
            $dataRow++;
        }
        
        Log::info('Data writing completed', [
            'total_rows_written' => $totalRowsWritten,
            'final_row_number' => $dataRow - 1,
            'expected_rows' => count($combinedData)
        ]);
        
        return $totalRowsWritten;
    }

    /**
     * Auto-size columns in worksheet
     */
    private function autoSizeColumns($worksheet, int $columnCount): void
    {
        foreach (range(1, $columnCount) as $col) {
            $letter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
            $worksheet->getColumnDimension($letter)->setAutoSize(true);
        }
    }

    /**
     * Save spreadsheet to file
     */
    private function saveSpreadsheet(\PhpOffice\PhpSpreadsheet\Spreadsheet $spreadsheet): string
    {
        $newFileName = time() . '_merged_extract.xlsx';
        $newFilePath = 'files/' . $newFileName;
        $fullNewPath = Storage::disk('public')->path($newFilePath);
        
        $directory = dirname($fullNewPath);
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        
        try {
            $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
            $writer->save($fullNewPath);
            
            Log::info('File saved successfully', [
                'path' => $fullNewPath,
                'size' => filesize($fullNewPath)
            ]);
        } catch (\Exception $e) {
            Log::error('Error saving Excel file', [
                'error' => $e->getMessage(),
                'path' => $fullNewPath
            ]);
            throw $e;
        }
        
        return $newFilePath;
    }

    /**
     * Create DataDetail record for the new dataset
     */
    private function createDataDetailRecord(array $validated, string $filePath, array $columnOrder): DataDetail
    {
        $newDataDetail = new DataDetail();
        $newDataDetail->data_name = $validated['new_data_name'];
        $newDataDetail->data_description = $validated['new_data_description'] ?? 'Merged extract from multiple sources';
        $newDataDetail->user_id = auth()->id();
        $newDataDetail->data_owner = auth()->user()->first_name . ' ' . auth()->user()->last_name;
        $newDataDetail->data_subject_matter_expert = auth()->user()->first_name . ' ' . auth()->user()->last_name;
        $newDataDetail->data_file = $filePath;
        $newDataDetail->save();

        $this->createColumnDetailsForMergedDataset($newDataDetail, $columnOrder);
        
        return $newDataDetail;
    }

    /**
     * Create column details for merged dataset
     */
    private function createColumnDetailsForMergedDataset(DataDetail $newDataDetail, array $columnOrder): array
    {
        ColumnDetail::where('data_detail_id', $newDataDetail->id)->delete();
        
        $allColumnMappings = [];
        $newColNum = 1;
        
        foreach ($columnOrder as $colInfo) {
            $column = $colInfo['column'];
            
            try {
                $newColumnDetail = ColumnDetail::create([
                    'data_detail_id' => $newDataDetail->id,
                    'col_num' => $newColNum,
                    'col_name' => $column->col_name,
                    'col_description' => "Merged column: " . $column->col_description,
                    'col_data_type' => $column->col_data_type,
                    'col_restriction' =>  $column->col_restriction
                ]);

                $allColumnMappings[] = [
                    'source_dataset_id' => $colInfo['source_id'],
                    'source_column_id' => $column->id,
                    'source_column_name' => $column->col_name,
                    'target_column_id' => $newColumnDetail->id,
                    'target_column_name' => $newColumnDetail->col_name,
                    'transformation' => 'join_merge'
                ];
                
                $newColNum++;
                
            } catch (\Exception $e) {
                Log::error("Error creating column detail: " . $e->getMessage());
                continue;
            }
        }
        
        return $allColumnMappings;
    }

    /**
     * Record lineage for all source datasets
     */
    private function recordMultiSourceLineage($sources, DataDetail $newDataDetail, array $extractionConfig, array $validated, int $totalRows): void
    {
        $allColumnMappings = $this->createColumnDetailsForMergedDataset($newDataDetail, $this->buildColumnOrder($validated['sources'], $extractionConfig['sourceToColumns']));
        
        foreach ($validated['sources'] as $sourceId) {
            try {
                $sourceColumnMappings = array_filter($allColumnMappings, function($mapping) use ($sourceId) {
                    return $mapping['source_dataset_id'] == $sourceId;
                });

                DataLineage::create([
                    'source_dataset_id' => $sourceId,
                    'target_dataset_id' => $newDataDetail->id,
                    'lineage_type' => 'join',
                    'column_mapping' => array_values($sourceColumnMappings),
                    'transformation_logic' => [
                        'operation' => 'multi_source_join',
                        'join_method' => $validated['join_method'],
                        'join_columns' => $extractionConfig['joinColumns'],
                        'all_sources' => $validated['sources'],
                        'rows_processed' => $totalRows
                    ],
                    'created_by' => auth()->id()
                ]);
            } catch (\Exception $e) {
                Log::error("Error creating lineage for source {$sourceId}: " . $e->getMessage());
            }
        }
    }

    /**
     * Log audit trail for multi-source operation
     */
    private function logMultiSourceAuditTrail($sources, DataDetail $newDataDetail, array $validated, array $extractionConfig, int $totalRows): void
    {
        $sourceNames = $sources->pluck('data_name')->implode(', ');
        
        AuditService::log(
            "Created new merged data '{$newDataDetail->data_name}' from sources: {$sourceNames}",
            'Data Catalog',
            $newDataDetail->id,
            [
                'source_ids' => $validated['sources'],
                'source_names' => $sourceNames,
                'join_method' => $validated['join_method'],
                'column_count' => count($extractionConfig['sourceToColumns']),
                'row_count' => $totalRows
            ]
        );
    }

    /**
     * Verify Excel file was created correctly
     */
    private function verifyExcelFile(string $filePath, int $expectedRows): void
    {
        if (!file_exists($filePath)) {
            throw new \Exception('Generated file does not exist');
        }
        
        try {
            $verifySpreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
            $verifyWorksheet = $verifySpreadsheet->getActiveSheet();
            $actualRows = $verifyWorksheet->getHighestRow() - 1; // Subtract header
            
            Log::info('File verification completed', [
                'expected_rows' => $expectedRows,
                'actual_rows' => $actualRows,
                'file_size' => filesize($filePath)
            ]);
            
            if ($actualRows != $expectedRows) {
                Log::warning('Row count mismatch in generated file', [
                    'expected' => $expectedRows,
                    'actual' => $actualRows
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Error verifying generated file', [
                'error' => $e->getMessage(),
                'file' => $filePath
            ]);
            throw new \Exception('Generated file is corrupted or unreadable');
        }
    }
        
    
    private function combineSelectedData($allSourceData, $joinMethod, $joinColumns = [])
    {
        $combinedData = [];
        
        try {
            if (empty($allSourceData)) {
                Log::warning('No source data provided for combination');
                return [];
            }
            
            // Get the primary source (first source in the list)
            $primarySourceId = array_keys($allSourceData)[0];
            $primaryData = $allSourceData[$primarySourceId];
            
            Log::info('Starting data combination', [
                'primary_source_id' => $primarySourceId,
                'primary_rows' => count($primaryData),
                'join_method' => $joinMethod,
                'total_sources' => count($allSourceData)
            ]);
            
            // For each row in primary data
            foreach ($primaryData as $rowIndex => $primaryRow) {
                $combinedRow = $primaryRow; // Start with primary row data
                
                // Add data from secondary sources
                foreach ($allSourceData as $sourceId => $sourceData) {
                    if ($sourceId == $primarySourceId) continue; // Skip primary source
                    
                    // For simple combination, use same row index
                    if (isset($sourceData[$rowIndex])) {
                        $secondaryRow = $sourceData[$rowIndex];
                        
                        // Merge the row data (avoid column ID conflicts)
                        foreach ($secondaryRow as $columnId => $value) {
                            $combinedRow[$columnId] = $value;
                        }
                    }
                }
                
                // Add the combined row directly (not wrapped in array)
                $combinedData[] = $combinedRow;
            }
            
            Log::info('Data combination result', [
                'input_rows' => count($primaryData),
                'output_rows' => count($combinedData),
                'sample_combined_keys' => !empty($combinedData) ? array_keys($combinedData[0]) : []
            ]);
            
            return $combinedData;
            
        } catch (\Exception $e) {
            Log::error('Error combining data', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
        
    public function debugTableData($id)
    {
        try {
            $dataDetail = DataDetail::findOrFail($id);
            
            if (empty($dataDetail->data_file) || !Storage::disk('public')->exists($dataDetail->data_file)) {
                return response()->json(['error' => 'File not found']);
            }
            
            $fullPath = Storage::disk('public')->path($dataDetail->data_file);
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($fullPath);
            $worksheet = $spreadsheet->getActiveSheet();
            
            $highestColumn = $worksheet->getHighestColumn();
            $highestRow = $worksheet->getHighestRow();
            
            // Get first 5 rows of data
            $debugData = [];
            for ($row = 1; $row <= min(5, $highestRow); $row++) {
                $rowData = [];
                for ($col = 'A'; $col <= $highestColumn; $col++) {
                    $rowData[$col] = $worksheet->getCell($col . $row)->getValue();
                }
                $debugData["Row $row"] = $rowData;
            }
            
            return response()->json([
                'file_path' => $dataDetail->data_file,
                'highest_row' => $highestRow,
                'highest_column' => $highestColumn,
                'sample_data' => $debugData
            ]);
            
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()]);
        }
    }
}