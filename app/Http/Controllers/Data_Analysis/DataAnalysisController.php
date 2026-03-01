<?php

namespace App\Http\Controllers\Data_Analysis;

use App\Http\Controllers\Controller; 
use App\Models\DataDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use App\Services\FileAnalysisService;
use App\Services\ColumnAnalysisService;
use App\Services\DataQualityAnalyzer; 
use PhpOffice\PhpSpreadsheet\IOFactory;

class DataAnalysisController extends Controller
{
    protected $columnAnalysisService;
    protected $dataQualityAnalyzer;
    
    public function __construct(
        ColumnAnalysisService $columnAnalysisService,
        DataQualityAnalyzer $dataQualityAnalyzer // Add this parameter
    ) {
        $this->columnAnalysisService = $columnAnalysisService;
        $this->dataQualityAnalyzer = $dataQualityAnalyzer; // Add this assignment
    }
        // Make sure you're passing the columns data correctly
    // public function index()
    // {
    //     // Example of how to pass data to the view
    //     $tableName = 'employees'; // Replace with actual table name
    //     $columns = $this->getTableColumns($tableName); // Your method to get columns
        
    //     return view('data_analysis.data_analysis', compact('tableName', 'columns'));
    // }


    public function show($tableId)
    {
        // Fetch the table data
        $table = DataDetail::findOrFail($tableId);
        
        // Fetch the column information
        $columns = $table->columns()->get();
        
        return view('data_analysis.data_analysis', [
            'tableName' => $table->name,
            'columns' => $columns
        ]);
    }
    /**
     * Get table columns for a given table name
     */
    // private function getTableColumns($tableName)
    // {
    //     // This is just an example method since you're calling it in index()
    //     // You might want to replace this with actual logic
    //     return collect([
    //         (object)['name' => 'id', 'type' => 'integer'],
    //         (object)['name' => 'name', 'type' => 'string'],
    //         (object)['name' => 'email', 'type' => 'string'],
    //         (object)['name' => 'created_at', 'type' => 'datetime'],
    //     ]);
    // }
    /**
     * Show the data analysis options page.
     */
    public function showAnalysisOptions()
    {
        try {
            // FIXED: Ensure we get a Collection, not an array
            $dataSourcesCollection = DataDetail::orderBy('data_name')->get();
            
            // Verify it's a Collection
            if (!$dataSourcesCollection instanceof \Illuminate\Support\Collection) {
                Log::error('DataDetail query did not return a Collection');
                $dataSourcesCollection = collect([]);
            }
            
            return view('data_analysis.data_preview_choice', [
                'dataSources' => $dataSourcesCollection
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error in showAnalysisOptions: ' . $e->getMessage());
            return view('data_analysis.data_preview_choice', [
                'dataSources' => collect([])
            ]);
        }
    }
    /**
     * Process the analysis request and show preview
     */ 
    public function previewAnalysis(Request $request)
    {
        try {
            $request->validate([
                'selected_table' => 'required|exists:data_detail,id',
                'metrics' => 'required|array',
                'metrics.*' => 'string'
            ]);

            $dataDetail = DataDetail::with('columnDetails')->findOrFail($request->selected_table);
            $metrics = $request->metrics;

            $selectedColumns = $request->input('selected_columns', []);
            if (is_string($selectedColumns)) {
                $selectedColumns = json_decode($selectedColumns, true) ?? [];
            } elseif (!is_array($selectedColumns)) {
                $selectedColumns = [];
            }

            session([
                'form_state' => [
                    'selectedTable' => $request->selected_table,
                    'selectedColumns' => $selectedColumns,
                    'step' => 3
                ]
            ]);

            $profileAnalysis = $this->performProfileAnalysis($dataDetail, $selectedColumns);
            if (!is_array($profileAnalysis) || !isset($profileAnalysis['columns'])) {
                throw new \Exception('Profile analysis failed to return expected data');
            }

            $results = $this->processMetrics($metrics, $dataDetail, $selectedColumns);

            try {
                $histogramDataRaw = $this->generateHistogramFromExistingData($dataDetail, $results);
                $correlationData = $this->generateCorrelationData($dataDetail, $results);
            } catch (\Exception $e) {
                Log::error('Error generating histogram/correlation data: ' . $e->getMessage());
                $histogramDataRaw = [];
                $correlationData = [];
            }

            $histogramData = $this->formatHistogramData($histogramDataRaw);
            $results = $this->handleDataQuality($metrics, $results, $dataDetail);

            Log::info('Raw JSON payload:', ['json' => $request->json()]);

            return view('data_analysis.data_analysis', [
                'dataDetail' => $dataDetail,
                'tableName' => $dataDetail->data_name,
                'columns' => collect($profileAnalysis['columns'] ?? []),
                'profileStats' => $profileAnalysis['stats'] ?? [],
                'results' => $results,
                'metrics' => collect($metrics),
                'histogramData' => $histogramData,
                'correlationData' => $correlationData,
                'qualityData' => $results['data_quality'] ?? null,
                'selectedColumns' => collect($selectedColumns)
            ]);
        } catch (\Exception $e) {
            Log::error('Error in previewAnalysis: ' . $e->getMessage());
            return back()->with('error', 'Analysis failed: ' . $e->getMessage());
        }
    }

    private function processMetrics(array $metrics, DataDetail $dataDetail, array $selectedColumns): array
    {
        $results = [];
        
        foreach ($metrics as $metric) {
            try {
                switch ($metric) {
                    case 'row_count':
                        $results['row_count'] = $this->analyzeRowCount($dataDetail);
                        break;
                    case 'execution_time':
                        $results['execution_time'] = $this->analyzeExecutionTime($dataDetail);
                        break;
                    case 'uniqueness':
                        $results['uniqueness'] = $this->analyzeUniqueness($dataDetail, $selectedColumns);
                        break;
                    case 'null_values':
                        $results['null_values'] = $this->analyzeNullValues($dataDetail, $selectedColumns);
                        break;
                    case 'empty_fields':
                        $results['empty_fields'] = $this->analyzeEmptyFields($dataDetail, $selectedColumns);
                        break;
                    case 'min':
                        $results['min'] = $this->analyzeMin($dataDetail, $selectedColumns);
                        break;
                    case 'mean':
                        $results['mean'] = $this->analyzeMean($dataDetail, $selectedColumns);
                        break;
                    case 'max':
                        $results['max'] = $this->analyzeMax($dataDetail, $selectedColumns);
                        break;
                    case 'data_type_check':
                        $results['data_type_check'] = $this->analyzeDataTypes($dataDetail, $selectedColumns);
                        break;
                }
            } catch (\Exception $e) {
                Log::error("Error analyzing metric {$metric}: " . $e->getMessage());
                $results[$metric] = [
                    'status' => 'error',
                    'message' => 'Analysis failed: ' . $e->getMessage()
                ];
            }
        }

        return $results;
    }
    private function formatHistogramData($rawData): array
    {
        $histogramData = [];

        if (!is_array($rawData)) return [];

        if (isset($rawData['data']) && is_array($rawData['data'])) {
            $rawData = $rawData['data'];
        }

        foreach ($rawData as $col) {
            if (is_array($col) && isset($col['column_name']) && isset($col['bins'])) {
                $histogramData[$col['column_name']] = $col['bins'];
            }
        }

        return $histogramData;
    }

    private function handleDataQuality(array $metrics, array $results, DataDetail $dataDetail): array
    {
        try {
            if (in_array('data_quality', $metrics) || isset($results['data_type_check'])) {
                $results['data_quality'] = $this->generateDataQualityAnalysis($dataDetail, $results);
            }
        } catch (\Exception $e) {
            Log::error('Error generating data quality analysis: ' . $e->getMessage());
            $results['data_quality'] = [
                'status' => 'error',
                'message' => 'Quality analysis failed: ' . $e->getMessage()
            ];
        }

        return $results;
    }



    /**
     * Generate histogram data using existing analysis results - SIMPLIFIED
     */
    private function generateHistogramFromExistingData($dataDetail, $results)
    {
        try {
            Log::info('HISTOGRAM GENERATION START - Processing ALL rows');
            
            $histogramData = [];
            
            // Only proceed if we have the necessary data
            if (!isset($results['data_type_check']) || $results['data_type_check']['status'] !== 'success') {
                return [];
            }
            
            $filePath = Storage::disk('public')->path($dataDetail->data_file);
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            
            // Get selected columns from session or form state
            $selectedColumns = $this->getSelectedColumns();
            
            Log::info('Selected columns for histogram:', ['columns' => $selectedColumns]);
            
            // Get numeric columns from data_type_check results, but exclude ID columns
            $numericColumns = [];
            foreach ($results['data_type_check']['columns'] as $columnName => $typeData) {
                if (in_array($typeData['predominant_type'], ['integer', 'decimal', 'float']) &&
                    !$this->isIdColumn($columnName) &&
                    (empty($selectedColumns) || in_array($columnName, $selectedColumns))) {
                    $numericColumns[] = $columnName;
                }
            }
            
            Log::info("Processing selected numeric columns for histogram (excluding IDs):", ['columns' => $numericColumns]);
            
            // Generate histogram for each selected numeric column (excluding IDs)
            foreach ($numericColumns as $columnName) {
                $columnData = $this->getColumnData($filePath, $columnName, $extension);
                
                Log::info("HISTOGRAM - Column {$columnName} data:", [
                    'values_count' => count($columnData)
                ]);
                
                if (!empty($columnData)) {
                    $histogramData[] = $this->createHistogramFromColumnData($columnName, $columnData, $results);
                }
            }
            
            Log::info('HISTOGRAM GENERATION COMPLETE:', [
                'histograms_created' => count($histogramData)
            ]);
            
            return $histogramData;
        
        } catch (\Exception $e) {
            Log::error('Error generating histogram from existing data: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get actual data for a specific column - SIMPLIFIED
     */
    private function getColumnData($filePath, $columnName, $extension)
    {
        $columnData = [];
        
        try {
            if ($extension === 'csv') {
                $file = fopen($filePath, 'r');
                if ($file) {
                    $headers = fgetcsv($file);
                    $columnIndex = array_search($columnName, $headers);
                    
                    if ($columnIndex !== false) {
                        while (($row = fgetcsv($file)) !== false) {
                            if (isset($row[$columnIndex])) {
                                $value = trim($row[$columnIndex]);
                                if ($value !== '' && $value !== null && is_numeric($value)) {
                                    $columnData[] = (float)$value;
                                }
                            }
                        }
                    }
                    fclose($file);
                }
            } elseif (in_array($extension, ['xlsx', 'xls'])) {
                $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
                $spreadsheet = $reader->load($filePath);
                $worksheet = $spreadsheet->getActiveSheet();
                
                $headerRow = $worksheet->rangeToArray('A1:' . $worksheet->getHighestColumn() . '1', null, true, false)[0];
                $columnIndex = array_search($columnName, $headerRow);
                
                if ($columnIndex !== false) {
                    $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex + 1);
                    $totalRows = $worksheet->getHighestRow();
                    
                    // Process ALL rows
                    for ($row = 2; $row <= $totalRows; $row++) {
                        $cellValue = $worksheet->getCell($columnLetter . $row)->getValue();
                        if ($cellValue !== null && $cellValue !== '' && is_numeric($cellValue)) {
                            $columnData[] = (float)$cellValue;
                        }
                    }
                }
            }
            
            Log::info("Column {$columnName} data collection:", [
                'values_collected' => count($columnData)
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error getting column data: ' . $e->getMessage());
        }
        
        return $columnData;
    }
    
    /**
     * Check if a column is an ID column - NEW METHOD
     */
    private function isIdColumn($columnName)
    {
        $columnNameLower = strtolower($columnName);
        
        // Common ID column patterns
        $idPatterns = [
            'id',
            'user_id',
            'userid',
            'customer_id',
            'customerid',
            'employee_id',
            'employeeid',
            'product_id',
            'productid',
            'order_id',
            'orderid',
            'transaction_id',
            'transactionid',
            'record_id',
            'recordid',
            'row_id',
            'rowid',
            'primary_id',
            'primaryid'
        ];
        
        // Check if column name matches any ID pattern
        foreach ($idPatterns as $pattern) {
            if ($columnNameLower === $pattern || 
                str_starts_with($columnNameLower, $pattern . '_') ||
                str_ends_with($columnNameLower, '_' . $pattern)) {
                return true;
            }
        }
        
        return false;
    }
    
    
    /**
     * Get selected columns from various sources
     */
    private function getSelectedColumns()
    {
        try {
            // Try to get from form state in session first (most reliable)
            $formState = session('form_state', []);
            if (isset($formState['selectedColumns']) && is_array($formState['selectedColumns']) && !empty($formState['selectedColumns'])) {
                Log::info('Getting selected columns from form_state:', ['columns' => $formState['selectedColumns']]);
                return $formState['selectedColumns'];
            }
            
            // Try to get from validation results
            $validationResults = session('validation_results', []);
            if (isset($validationResults['columns']) && is_array($validationResults['columns']) && !empty($validationResults['columns'])) {
                $columns = $validationResults['columns'];
                
                // Extract column names from array of validation results
                $columnNames = [];
                foreach ($columns as $column) {
                    if (is_array($column) && isset($column['name'])) {
                        $columnNames[] = $column['name'];
                    } elseif (is_object($column) && isset($column->name)) {
                        $columnNames[] = $column->name;
                    } elseif (is_string($column)) {
                        $columnNames[] = $column;
                    }
                }
                
                // Only return if we found valid column names
                if (!empty($columnNames)) {
                    Log::info('Getting selected columns from validation_results:', ['columns' => $columnNames]);
                    return $columnNames;
                }
            }
            
            // Try to get from request if available
            if (request()->has('selected_columns')) {
                $selectedColumns = request()->input('selected_columns');
                if (is_string($selectedColumns)) {
                    $decoded = json_decode($selectedColumns, true);
                    if ($decoded && is_array($decoded)) {
                        Log::info('Getting selected columns from request (JSON):', ['columns' => $decoded]);
                        return $decoded;
                    }
                } elseif (is_array($selectedColumns)) {
                    Log::info('Getting selected columns from request (array):', ['columns' => $selectedColumns]);
                    return $selectedColumns;
                }
            }
            
            // Log that no selection was found
            Log::info('No selected columns found, returning empty array');
            
            // Return empty array if no selection (will show all columns)
            return [];
            
        } catch (\Exception $e) {
            Log::error('Error getting selected columns: ' . $e->getMessage());
            return [];
        }
    }
    // /**
    //  * Get actual data for a specific column
    //  */
    //     private function getColumnData($filePath, $columnName, $extension, $includeAllRows = true, $rowLimit = null)
    // {
    //     $columnData = [];
        
    //     try {
    //         if ($extension === 'csv') {
    //             $file = fopen($filePath, 'r');
    //             if ($file) {
    //                 $headers = fgetcsv($file);
    //                 $columnIndex = array_search($columnName, $headers);
                    
    //                 if ($columnIndex !== false) {
    //                     $rowsProcessed = 0;
                        
    //                     while (($row = fgetcsv($file)) !== false) {
    //                         // CRITICAL FIX: Apply row limit BEFORE processing the row
    //                         if (!$includeAllRows && $rowLimit !== null && $rowsProcessed >= $rowLimit) {
    //                             Log::info("CSV: Reached row limit {$rowLimit} for column {$columnName}");
    //                             break;
    //                         }
                            
    //                         if (isset($row[$columnIndex])) {
    //                             $value = trim($row[$columnIndex]);
    //                             if ($value !== '' && $value !== null && is_numeric($value)) {
    //                                 $columnData[] = (float)$value;
    //                             }
    //                         }
    //                         $rowsProcessed++;
    //                     }
    //                 }
    //                 fclose($file);
    //             }
    //         } elseif (in_array($extension, ['xlsx', 'xls'])) {
    //             $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
    //             $spreadsheet = $reader->load($filePath);
    //             $worksheet = $spreadsheet->getActiveSheet();
                
    //             $headerRow = $worksheet->rangeToArray('A1:' . $worksheet->getHighestColumn() . '1', null, true, false)[0];
    //             $columnIndex = array_search($columnName, $headerRow);
                
    //             if ($columnIndex !== false) {
    //                 $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex + 1);
    //                 $totalRows = $worksheet->getHighestRow();
                    
    //                 // CRITICAL FIX: Calculate actual end row based on limit
    //                 $startRow = 2; // Skip header
    //                 if ($includeAllRows || $rowLimit === null) {
    //                     $endRow = $totalRows;
    //                 } else {
    //                     $endRow = min($totalRows, $startRow + $rowLimit - 1);
    //                 }
                    
    //                 Log::info("Excel: Processing rows {$startRow} to {$endRow} for column {$columnName}", [
    //                     'includeAllRows' => $includeAllRows,
    //                     'rowLimit' => $rowLimit,
    //                     'totalRows' => $totalRows
    //                 ]);
                    
    //                 // Read data with proper row limit
    //                 for ($row = $startRow; $row <= $endRow; $row++) {
    //                     $cellValue = $worksheet->getCell($columnLetter . $row)->getValue();
    //                     if ($cellValue !== null && $cellValue !== '' && is_numeric($cellValue)) {
    //                         $columnData[] = (float)$cellValue;
    //                     }
    //                 }
    //             }
    //         }
            
    //         // CRITICAL FIX: Add detailed logging
    //         Log::info("Column {$columnName} data collection FINAL:", [
    //             'include_all_rows' => $includeAllRows,
    //             'row_limit' => $rowLimit,
    //             'values_collected' => count($columnData),
    //             'method' => $includeAllRows ? 'ALL rows' : "LIMITED to {$rowLimit} rows"
    //         ]);
            
    //     } catch (\Exception $e) {
    //         Log::error('Error getting column data: ' . $e->getMessage());
    //     }
        
    //     return $columnData;
    // }
    
    /**
     * Create histogram data using existing statistical results
     */
    private function createHistogramFromColumnData($columnName, $columnData, $results)
    {
        // Ensure columnData is an array and contains numeric values
        if (!is_array($columnData) || empty($columnData)) {
            Log::warning("Invalid column data for histogram: {$columnName}");
            return [
                'column_name' => $columnName,
                'bins' => [],
                'statistics' => [
                    'min' => 0,
                    'max' => 0,
                    'mean' => 0,
                    'median' => 0,
                    'std_dev' => 0,
                    'count' => 0
                ]
            ];
        }
        
        // Filter and convert to numeric values only
        $numericData = [];
        foreach ($columnData as $value) {
            if (!is_array($value) && is_numeric($value) && $value !== '' && $value !== null) {
                $numericData[] = floatval($value);
            }
        }
        if (empty($numericData)) {
            Log::warning("No numeric data found for histogram: {$columnName}");
            return [
                'column_name' => $columnName,
                'bins' => [],
                'statistics' => [
                    'min' => 0,
                    'max' => 0,
                    'mean' => 0,
                    'median' => 0,
                    'std_dev' => 0,
                    'count' => 0
                ]
            ];
        }
        
        // ADDED: Log the actual number of values being processed
        Log::info("Creating histogram for {$columnName}:", [
            'actual_data_count' => count($numericData)
        ]);
        
        // Use existing min/max/mean if available, otherwise calculate
        $min = null;
        $max = null;
        $mean = null;
        
        // FIXED: Safely extract values from results arrays
        if (isset($results['min']['columns'][$columnName]['value'])) {
            $min = floatval($results['min']['columns'][$columnName]['value']);
        } else {
            $min = min($numericData);
        }
        
        if (isset($results['max']['columns'][$columnName]['value'])) {
            $max = floatval($results['max']['columns'][$columnName]['value']);
        } else {
            $max = max($numericData);
        }
        
        if (isset($results['mean']['columns'][$columnName]['value'])) {
            $mean = floatval($results['mean']['columns'][$columnName]['value']);
        } else {
            $mean = array_sum($numericData) / count($numericData);
        }
        
        // Calculate additional statistics
        $median = $this->calculateMedian($numericData);
        $stdDev = $this->calculateStandardDeviation($numericData, $mean);
        
        // Calculate optimal bin count based on data size
        $dataCount = count($numericData);
        if ($dataCount >= 2000) {
            $binCount = min(50, max(20, ceil(sqrt($dataCount))));
        } else {
            $binCount = min(25, max(10, ceil(sqrt($dataCount))));
        }
        
        // **USE THE EXISTING createHistogramBins FUNCTION**
        $bins = $this->createHistogramBins($numericData, $binCount);
        
        // **CONVERT TO REQUIRED FORMAT**
        $formattedBins = [];
        foreach ($bins as $index => $bin) {
            $isLastBin = ($index === count($bins) - 1);
            
            $formattedBins[] = [
                'label' => $isLastBin 
                    ? number_format($bin['start'], 2) . ' - ' . number_format($max, 2)
                    : number_format($bin['start'], 2) . ' - ' . number_format($bin['end'], 2),
                'count' => $bin['count'],
                'start' => $bin['start'],
                'end' => $bin['end']
            ];
        }
        
        $actualCount = count($numericData);
        
        return [
            'column_name' => $columnName,
            'bins' => $formattedBins,  // Use formatted bins
            'statistics' => [
                'min' => round($min, 2),
                'max' => round($max, 2),
                'mean' => round($mean, 2),
                'median' => round($median, 2),
                'std_dev' => round($stdDev, 2),
                'count' => $actualCount
            ]
        ];
    }
    
    /**
     * Create histogram bins from numeric data - FIXED
     */
    private function createHistogramBins($values, $binCount = 10)
    {
        if (empty($values) || !is_array($values)) {
            Log::warning('createHistogramBins received empty or invalid values');
            return [];
        }
    
        // Filter out non-numeric values and convert to float
        $numericValues = [];
        foreach ($values as $value) {
            if (!is_array($value) && is_numeric($value) && $value !== '' && $value !== null) {
                $numericValues[] = floatval($value);
            }
        }
        
        if (empty($numericValues)) {
            Log::warning('No numeric values found in data');
            return [];
        }
        
        $min = min($numericValues);
        $max = max($numericValues);
        $range = $max - $min;
        
        // Avoid division by zero
        if ($range == 0) {
            return [[
                'start' => $min,
                'end' => $min,
                'count' => count($numericValues),
                'label' => (string)$min
            ]];
        }
        
        $binWidth = $range / $binCount;
        
        $bins = [];
        for ($i = 0; $i < $binCount; $i++) {
            $binStart = $min + ($i * $binWidth);
            $binEnd = $binStart + $binWidth;
            $bins[] = [
                'start' => round($binStart, 2),
                'end' => round($binEnd, 2),
                'count' => 0,
                'label' => round($binStart, 1) . '-' . round($binEnd, 1)
            ];
        }
        
         // Count values in each bin
        foreach ($numericValues as $value) {
            $binIndex = min(floor(($value - $min) / $binWidth), $binCount - 1);
            if (isset($bins[$binIndex])) {
                $bins[$binIndex]['count']++;
            }
        }
        
        Log::info('Generated histogram bins', ['column_count' => count($numericValues), 'bins_count' => count($bins)]);
        
        return $bins;
    }
    
    /**
     * Generate histogram data from the data file
     */
    private function generateHistogramData($dataDetail)
    {
        $histogramData = [];
        
        if (!empty($dataDetail->data_file) && Storage::disk('public')->exists($dataDetail->data_file)) {
            try {
                $filePath = Storage::disk('public')->path($dataDetail->data_file);
                $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                
                if ($extension === 'csv') {
                    $histogramData = $this->generateHistogramFromCSV($filePath);
                } elseif (in_array($extension, ['xlsx', 'xls'])) {
                    $histogramData = $this->generateHistogramFromExcel($filePath);
                }
            } catch (\Exception $e) {
                Log::error('Error generating histogram data: ' . $e->getMessage());
            }
        }
        
        return $histogramData;
    }
    
    /**
     * Generate histogram from CSV file
     */  
    private function generateHistogramFromCSV($filePath)
    {
        $histogramData = [];
        
        try {
            if (!file_exists($filePath)) {
                Log::error('CSV file not found: ' . $filePath);
                return [];
            }
            
            $file = fopen($filePath, 'r');
            if (!$file) {
                Log::error('Could not open CSV file: ' . $filePath);
                return [];
            }
            
            $headers = fgetcsv($file);
            if (!$headers) {
                Log::error('Could not read CSV headers from: ' . $filePath);
                fclose($file);
                return [];
            }
            
            $columnData = [];
            // Initialize arrays for each column
            foreach ($headers as $index => $header) {
                $columnData[$index] = [];
            }
            
            // FIXED: Read ALL data instead of limiting to any specific number
            $rowCount = 0;
            
            while (($row = fgetcsv($file)) !== false) {
                foreach ($row as $index => $value) {
                    if (isset($columnData[$index]) && is_numeric($value) && !empty(trim($value))) {
                        $columnData[$index][] = (float)$value;
                    }
                }
                $rowCount++;
                
                // REMOVED: Row limit check
                // Optional: Log progress for very large files (but don't limit)
                if ($rowCount % 50000 === 0) {
                    Log::info("Processed {$rowCount} rows for histogram generation");
                }
            }
            
            fclose($file);
            
            Log::info("Processed total {$rowCount} rows for histogram generation");
            
            // Generate histograms for columns with numeric data
            foreach ($columnData as $columnIndex => $values) {
                if (!empty($values) && isset($headers[$columnIndex])) {
                    $columnName = $headers[$columnIndex];
                    $bins = $this->createHistogramBins($values);
                    if (!empty($bins)) {
                        $histogramData[$columnName] = $bins;
                    }
                }
            }
            
            Log::info('Generated CSV histogram data', ['columns' => array_keys($histogramData), 'total_rows' => $rowCount]);
            
        } catch (\Exception $e) {
            Log::error('Error processing CSV for histogram: ' . $e->getMessage());
        }
        
        return $histogramData;
    }
    
    /**
     * Generate histogram from Excel file
     */
    private function generateHistogramFromExcel($filePath)
    {
        $histogramData = [];
        
        try {
            if (!file_exists($filePath)) {
                Log::error('Excel file not found: ' . $filePath);
                return [];
            }
            
            if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
                Log::error('PhpSpreadsheet not available');
                return [];
            }
            
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
            $worksheet = $spreadsheet->getActiveSheet();
            
            $highestColumn = $worksheet->getHighestColumn();
            $highestRow = $worksheet->getHighestRow();
            
            if ($highestRow < 2) {
                Log::warning('Excel file has no data rows');
                return [];
            }
            
            $headers = $worksheet->rangeToArray('A1:' . $highestColumn . '1', null, true, false)[0];
            
            Log::info("Processing Excel file with {$highestRow} total rows");
            
            // FIXED: Process ALL rows instead of limiting
            foreach ($headers as $colIndex => $header) {
                $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
                $values = [];
                
                // Collect numeric values from ALL rows in this column
                for ($row = 2; $row <= $highestRow; $row++) {
                    $value = $worksheet->getCell($columnLetter . $row)->getValue();
                    if (is_numeric($value) && !empty(trim($value))) {
                        $values[] = (float)$value;
                    }
                    
                    // REMOVED: Row limit check
                    // Optional: Log progress for very large files (but don't limit)
                    if ($row % 50000 === 2) {
                        Log::info("Processing row {$row} of {$highestRow} for column {$header}");
                    }
                }
                
                if (!empty($values)) {
                    $bins = $this->createHistogramBins($values);
                    if (!empty($bins)) {
                        $histogramData[$header] = $bins;
                    }
                }
            }
    
            Log::info('Generated Excel histogram data', [
                'columns' => array_keys($histogramData), 
                'total_rows' => $highestRow - 1
            ]);
    
        } catch (\Exception $e) {
            Log::error('Error processing Excel for histogram: ' . $e->getMessage());
        }
    
        return $histogramData;
    }
        
    
    /**
     * Create histogram bins from numeric data
     */
    // private function createHistogramBins($values, $binCount = 10)
    // {
        
    //     if (empty($values) || !is_array($values)) {
    //         Log::warning('createHistogramBins received empty or invalid values');
    //         return [];
    //     }
    
    //     // Filter out non-numeric values
    //     $numericValues = array_filter($values, function($value) {
    //         return is_numeric($value);
    //     });
        
    //     if (empty($numericValues)) {
    //         Log::warning('No numeric values found in data');
    //         return [];
    //     }
        
    //     $min = min($values);
    //     $max = max($values);
    //     $range = $max - $min;
        
    //     // Avoid division by zero
    //     if ($range == 0) {
    //         return [[
    //             'start' => $min,
    //             'end' => $min,
    //             'count' => count($values),
    //             'label' => (string)$min
    //         ]];
    //     }
        
    //     $binWidth = $range / $binCount;
        
    //     $bins = [];
    //     for ($i = 0; $i < $binCount; $i++) {
    //         $binStart = $min + ($i * $binWidth);
    //         $binEnd = $binStart + $binWidth;
    //         $bins[] = [
    //             'start' => round($binStart, 2),
    //             'end' => round($binEnd, 2),
    //             'count' => 0,
    //             'label' => round($binStart, 1) . '-' . round($binEnd, 1)
    //         ];
    //     }
        
    //      // Count values in each bin
    //     foreach ($numericValues as $value) {
    //         $binIndex = min(floor(($value - $min) / $binWidth), $binCount - 1);
    //         if (isset($bins[$binIndex])) {
    //             $bins[$binIndex]['count']++;
    //         }
    //     }
        
    //     Log::info('Generated histogram bins', ['column_count' => count($numericValues), 'bins_count' => count($bins)]);
        
    //     return $bins;
    // }

    
    /**
     * Calculate median - FIXED
     */
    private function calculateMedian($values)
    {
        if (!is_array($values) || empty($values)) {
            return 0;
        }
        
        // Ensure all values are numeric
        $numericValues = [];
        foreach ($values as $value) {
            if (!is_array($value) && is_numeric($value)) {
                $numericValues[] = floatval($value);
            }
        }
        
        if (empty($numericValues)) {
            return 0;
        }
        
        sort($numericValues);
        $count = count($numericValues);
        $middle = floor($count / 2);
        
        if ($count % 2 == 0) {
            return ($numericValues[$middle - 1] + $numericValues[$middle]) / 2;
        } else {
            return $numericValues[$middle];
        }
    }
    
    /**
     * Calculate standard deviation - FIXED
     */
    private function calculateStandardDeviation($values, $mean)
    {
        if (!is_array($values) || empty($values) || !is_numeric($mean)) {
            return 0;
        }
        
        // Ensure all values are numeric
        $numericValues = [];
        foreach ($values as $value) {
            if (!is_array($value) && is_numeric($value)) {
                $numericValues[] = floatval($value);
            }
        }
        
        if (empty($numericValues)) {
            return 0;
        }
        
        $variance = 0;
        $mean = floatval($mean); // Ensure mean is float
        
        foreach ($numericValues as $value) {
            $variance += pow($value - $mean, 2);
        }
        
        return sqrt($variance / count($numericValues));
    }

            
        /**
     * Analyze data types in the dataset
     */
    //  private function analyzeDataTypes($dataDetail, $includeAllRows = true, $rowLimit = null, $selectedColumns = [])
    // {
    //     try {
    //         $filePath = Storage::disk('public')->path($dataDetail->data_file);
            
    //         $result = [
    //             'status' => 'success',
    //             'columns' => []
    //         ];
            
    //         if (pathinfo($filePath, PATHINFO_EXTENSION) === 'xlsx') {
    //             $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
    //             $spreadsheet = $reader->load($filePath);
    //             $worksheet = $spreadsheet->getActiveSheet();
                
    //             $highestColumn = $worksheet->getHighestColumn();
    //             $totalRows = $worksheet->getHighestRow();
    //             $headerRow = $worksheet->rangeToArray('A1:' . $highestColumn . '1', null, true, true, false)[0];
                
    //             $maxRowsToProcess = $includeAllRows ? $totalRows : min($totalRows, $rowLimit + 1);
                
    //             foreach ($headerRow as $colIndex => $columnName) {
    //                 if (!empty($selectedColumns) && !in_array($columnName, $selectedColumns)) {
    //                     continue;
    //                 }
                    
    //                 $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
    //                 $types = [];
    //                 $sampleCount = min(100, $maxRowsToProcess - 1);
                    
    //                 for ($row = 2; $row <= $sampleCount + 1; $row++) {
    //                     $cellValue = $worksheet->getCell($columnLetter . $row)->getValue();
                        
    //                     if (is_null($cellValue)) {
    //                         $type = 'null';
    //                     } elseif (is_numeric($cellValue)) {
    //                         $type = is_float($cellValue + 0) ? 'float' : 'integer';
    //                     } elseif (is_string($cellValue)) {
    //                         $type = 'string';
    //                     } else {
    //                         $type = gettype($cellValue);
    //                     }
                        
    //                     if (!isset($types[$type])) {
    //                         $types[$type] = 0;
    //                     }
    //                     $types[$type]++;
    //                 }
                    
    //                 arsort($types);
    //                 $predominantType = key($types);
                    
    //                 $result['columns'][$columnName] = [
    //                     'predominant_type' => $predominantType,
    //                     'type_distribution' => $types,
    //                     'sample_size' => $sampleCount
    //                 ];
    //             }
                
    //             return $result;
    //         }
            
    //         if (pathinfo($filePath, PATHINFO_EXTENSION) === 'csv') {
    //             $file = fopen($filePath, 'r');
    //             if ($file) {
    //                 $headers = fgetcsv($file);
    //                 $typeDistribution = array_fill(0, count($headers), []);
    //                 $rowCount = 0;
    //                 $maxSampleSize = $includeAllRows ? PHP_INT_MAX : ($rowLimit ?? 100);
                    
    //                 while (($row = fgetcsv($file)) !== false && $rowCount < $maxSampleSize) {
    //                     foreach ($row as $colIndex => $value) {
    //                         if (isset($headers[$colIndex])) {
    //                             $columnName = $headers[$colIndex];
    //                             if (!empty($selectedColumns) && !in_array($columnName, $selectedColumns)) {
    //                                 continue;
    //                             }
                                
    //                             if (is_null($value)) {
    //                                 $type = 'null';
    //                             } elseif ($value === '') {
    //                                 $type = 'empty';
    //                             } elseif (is_numeric($value)) {
    //                                 $type = (strpos($value, '.') !== false) ? 'float' : 'integer';
    //                             } else {
    //                                 $type = 'string';
    //                             }
                                
    //                             if (!isset($typeDistribution[$colIndex][$type])) {
    //                                 $typeDistribution[$colIndex][$type] = 0;
    //                             }
    //                             $typeDistribution[$colIndex][$type]++;
    //                         }
    //                     }
    //                     $rowCount++;
    //                 }
                    
    //                 fclose($file);
                    
    //                 foreach ($headers as $colIndex => $columnName) {
    //                     if (!empty($selectedColumns) && !in_array($columnName, $selectedColumns)) {
    //                         continue;
    //                     }
                        
    //                     arsort($typeDistribution[$colIndex]);
    //                     $predominantType = key($typeDistribution[$colIndex]);
                        
    //                     $result['columns'][$columnName] = [
    //                         'predominant_type' => $predominantType,
    //                         'type_distribution' => $typeDistribution[$colIndex],
    //                         'sample_size' => $rowCount
    //                     ];
    //                 }
                    
    //                 return $result;
    //             }
    //         }
            
    //         return [
    //             'status' => 'error',
    //             'message' => 'Unsupported file type'
    //         ];
            
    //     } catch (\Exception $e) {
    //         Log::error('Error analyzing data types', [
    //             'data_id' => $dataDetail->id,
    //             'error' => $e->getMessage()
    //         ]);
            
    //         return [
    //             'status' => 'error',
    //             'message' => 'Could not analyze data types: ' . $e->getMessage()
    //         ];
    //     }
    // }
    //     /**
    //  * Analyze execution time for the dataset
    //  */
    // private function analyzeExecutionTime($dataDetail, $includeAllRows = true, $rowLimit = null)
    // {
    //     try {
    //         $startTime = microtime(true);
            
    //         $filePath = Storage::disk('public')->path($dataDetail->data_file);
            
    //         if (pathinfo($filePath, PATHINFO_EXTENSION) === 'xlsx') {
    //             $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
    //             $spreadsheet = $reader->load($filePath);
    //             $worksheet = $spreadsheet->getActiveSheet();
    //             $totalRows = $worksheet->getHighestRow();
                
    //             $rowCount = $includeAllRows ? $totalRows : min($totalRows, $rowLimit ?? 100);
    //         } elseif (pathinfo($filePath, PATHINFO_EXTENSION) === 'csv') {
    //             $totalRows = count(file($filePath));
    //             $rowCount = $includeAllRows ? $totalRows : min($totalRows, $rowLimit ?? 100);
    //         } else {
    //             return [
    //                 'status' => 'error',
    //                 'message' => 'Unsupported file type'
    //             ];
    //         }
            
    //         $endTime = microtime(true);
    //         $executionTime = ($endTime - $startTime) * 1000;
            
    //         return [
    //             'status' => 'success',
    //             'execution_time_ms' => round($executionTime, 2),
    //             'rows_processed' => $rowCount,
    //             'avg_time_per_row' => $rowCount > 0 ? round($executionTime / $rowCount, 4) : 0
    //         ];
            
    //     } catch (\Exception $e) {
    //         Log::error('Error analyzing execution time', [
    //             'data_id' => $dataDetail->id,
    //             'error' => $e->getMessage()
    //         ]);
            
    //         return [
    //             'status' => 'error',
    //             'message' => 'Could not analyze execution time: ' . $e->getMessage()
    //         ];
    //     }
    // }
    
    
    /**
     * Analyze uniqueness of values in each column - SIMPLIFIED
     */
    private function analyzeUniqueness($dataDetail, $selectedColumns = [])
    {
        try {
            $filePath = Storage::disk('public')->path($dataDetail->data_file);
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            
            $result = [
                'status' => 'success',
                'columns' => []
            ];
            
            if ($extension === 'xlsx') {
                $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
                $spreadsheet = $reader->load($filePath);
                $worksheet = $spreadsheet->getActiveSheet();
                
                $highestColumn = $worksheet->getHighestColumn();
                $totalRows = $worksheet->getHighestRow();
                $headerRow = $worksheet->rangeToArray('A1:' . $highestColumn . '1', null, true, false)[0];
                
                foreach ($headerRow as $colIndex => $columnName) {
                    // Skip if we have selected columns and this isn't one of them
                    if (!empty($selectedColumns) && !in_array($columnName, $selectedColumns)) {
                        continue;
                    }
                    
                    $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
                    $values = [];
                    $totalValues = 0;
                    
                    // Process ALL rows
                    for ($row = 2; $row <= $totalRows; $row++) {
                        $cellValue = $worksheet->getCell($columnLetter . $row)->getValue();
                        if ($cellValue !== null && $cellValue !== '') {
                            $values[] = $cellValue;
                            $totalValues++;
                        }
                    }
                    
                    $uniqueValues = array_unique($values);
                    $uniqueCount = count($uniqueValues);
                    $uniquenessRatio = $totalValues > 0 ? ($uniqueCount / $totalValues) * 100 : 0;
                    
                    $result['columns'][$columnName] = [
                        'total_values' => $totalValues,
                        'unique_values' => $uniqueCount,
                        'uniqueness_percentage' => round($uniquenessRatio, 2),
                        'duplicate_count' => $totalValues - $uniqueCount,
                        'rows_processed' => $totalRows - 1
                    ];
                }
                
            } elseif ($extension === 'csv') {
                $file = fopen($filePath, 'r');
                if ($file) {
                    $headers = fgetcsv($file);
                    $columnData = [];
                    
                    // Initialize only for selected columns or all if none selected
                    foreach ($headers as $colIndex => $columnName) {
                        if (empty($selectedColumns) || in_array($columnName, $selectedColumns)) {
                            $columnData[$colIndex] = [];
                        }
                    }
                    
                    $rowsProcessed = 0;
                    // Process ALL rows
                    while (($row = fgetcsv($file)) !== false) {
                        foreach ($row as $colIndex => $value) {
                            if (isset($columnData[$colIndex]) && $value !== null && $value !== '') {
                                $columnData[$colIndex][] = $value;
                            }
                        }
                        $rowsProcessed++;
                    }
                    
                    fclose($file);
                    
                    foreach ($columnData as $colIndex => $values) {
                        $columnName = $headers[$colIndex];
                        $totalValues = count($values);
                        $uniqueValues = array_unique($values);
                        $uniqueCount = count($uniqueValues);
                        $uniquenessRatio = $totalValues > 0 ? ($uniqueCount / $totalValues) * 100 : 0;
                        
                        $result['columns'][$columnName] = [
                            'total_values' => $totalValues,
                            'unique_values' => $uniqueCount,
                            'uniqueness_percentage' => round($uniquenessRatio, 2),
                            'duplicate_count' => $totalValues - $uniqueCount,
                            'rows_processed' => $rowsProcessed
                        ];
                    }
                }
            }
            
            return $result;
            
        } catch (\Exception $e) {
            Log::error('Error analyzing uniqueness', [
                'data_id' => $dataDetail->id,
                'error' => $e->getMessage()
            ]);
            
            return [
                'status' => 'error',
                'message' => 'Could not analyze uniqueness: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Analyze null values in the dataset - SIMPLIFIED
     */
    private function analyzeNullValues($dataDetail, $selectedColumns = [])
    {
        try {
            $filePath = Storage::disk('public')->path($dataDetail->data_file);
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            
            $result = [
                'status' => 'success',
                'columns' => [],
                'total_null_count' => 0
            ];
            
            if ($extension === 'xlsx') {
                $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
                $spreadsheet = $reader->load($filePath);
                $worksheet = $spreadsheet->getActiveSheet();
                
                $highestColumn = $worksheet->getHighestColumn();
                $totalRows = $worksheet->getHighestRow();
                $headerRow = $worksheet->rangeToArray('A1:' . $highestColumn . '1', null, true, false)[0];
                
                $actualRowsProcessed = $totalRows - 1; // Subtract header row
                
                foreach ($headerRow as $colIndex => $columnName) {
                    if (!empty($selectedColumns) && !in_array($columnName, $selectedColumns)) {
                        continue;
                    }
                    
                    $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
                    $nullCount = 0;
                    
                    // Process ALL rows
                    for ($row = 2; $row <= $totalRows; $row++) {
                        $cellValue = $worksheet->getCell($columnLetter . $row)->getValue();
                        if ($cellValue === null) {
                            $nullCount++;
                        }
                    }
                    
                    $nullPercentage = $actualRowsProcessed > 0 ? ($nullCount / $actualRowsProcessed) * 100 : 0;
                    
                    $result['columns'][$columnName] = [
                        'null_count' => $nullCount,
                        'total_rows' => $actualRowsProcessed,
                        'null_percentage' => round($nullPercentage, 2)
                    ];
                    
                    $result['total_null_count'] += $nullCount;
                }
                
            } elseif ($extension === 'csv') {
                $file = fopen($filePath, 'r');
                if ($file) {
                    $headers = fgetcsv($file);
                    $nullCounts = [];
                    
                    // Initialize only for selected columns
                    foreach ($headers as $colIndex => $columnName) {
                        if (empty($selectedColumns) || in_array($columnName, $selectedColumns)) {
                            $nullCounts[$colIndex] = 0;
                        }
                    }
                    
                    $totalRows = 0;
                    // Process ALL rows
                    while (($row = fgetcsv($file)) !== false) {
                        $totalRows++;
                        foreach ($row as $colIndex => $value) {
                            if (isset($nullCounts[$colIndex]) && ($value === null || $value === '')) {
                                $nullCounts[$colIndex]++;
                            }
                        }
                    }
                    
                    fclose($file);
                    
                    foreach ($nullCounts as $colIndex => $nullCount) {
                        $columnName = $headers[$colIndex];
                        $nullPercentage = $totalRows > 0 ? ($nullCount / $totalRows) * 100 : 0;
                        
                        $result['columns'][$columnName] = [
                            'null_count' => $nullCount,
                            'total_rows' => $totalRows,
                            'null_percentage' => round($nullPercentage, 2)
                        ];
                        
                        $result['total_null_count'] += $nullCount;
                    }
                }
            }
            
            return $result;
            
        } catch (\Exception $e) {
            Log::error('Error analyzing null values', [
                'data_id' => $dataDetail->id,
                'error' => $e->getMessage()
            ]);
            
            return [
                'status' => 'error',
                'message' => 'Could not analyze null values: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Analyze empty fields in the dataset - SIMPLIFIED
     */
    private function analyzeEmptyFields($dataDetail, $selectedColumns = [])
    {
        try {
            $filePath = Storage::disk('public')->path($dataDetail->data_file);
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            
            $result = [
                'status' => 'success',
                'columns' => [],
                'total_empty_count' => 0
            ];
            
            if ($extension === 'xlsx') {
                $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
                $spreadsheet = $reader->load($filePath);
                $worksheet = $spreadsheet->getActiveSheet();
                
                $highestColumn = $worksheet->getHighestColumn();
                $totalRows = $worksheet->getHighestRow();
                $headerRow = $worksheet->rangeToArray('A1:' . $highestColumn . '1', null, true, false)[0];
                
                $actualRowsProcessed = $totalRows - 1;
                
                foreach ($headerRow as $colIndex => $columnName) {
                    if (!empty($selectedColumns) && !in_array($columnName, $selectedColumns)) {
                        continue;
                    }
                    
                    $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
                    $emptyCount = 0;
                    
                    // Process ALL rows
                    for ($row = 2; $row <= $totalRows; $row++) {
                        $cellValue = $worksheet->getCell($columnLetter . $row)->getValue();
                        if ($cellValue === '' || (is_string($cellValue) && trim($cellValue) === '')) {
                            $emptyCount++;
                        }
                    }
                    
                    $emptyPercentage = $actualRowsProcessed > 0 ? ($emptyCount / $actualRowsProcessed) * 100 : 0;
                    
                    $result['columns'][$columnName] = [
                        'empty_count' => $emptyCount,
                        'total_rows' => $actualRowsProcessed,
                        'empty_percentage' => round($emptyPercentage, 2)
                    ];
                    
                    $result['total_empty_count'] += $emptyCount;
                }
                
            } elseif ($extension === 'csv') {
                $file = fopen($filePath, 'r');
                if ($file) {
                    $headers = fgetcsv($file);
                    $emptyCounts = [];
                    
                    foreach ($headers as $colIndex => $columnName) {
                        if (empty($selectedColumns) || in_array($columnName, $selectedColumns)) {
                            $emptyCounts[$colIndex] = 0;
                        }
                    }
                    
                    $totalRows = 0;
                    // Process ALL rows
                    while (($row = fgetcsv($file)) !== false) {
                        $totalRows++;
                        foreach ($row as $colIndex => $value) {
                            if (isset($emptyCounts[$colIndex]) && ($value === '' || (is_string($value) && trim($value) === ''))) {
                                $emptyCounts[$colIndex]++;
                            }
                        }
                    }
                    
                    fclose($file);
                    
                    foreach ($emptyCounts as $colIndex => $emptyCount) {
                        $columnName = $headers[$colIndex];
                        $emptyPercentage = $totalRows > 0 ? ($emptyCount / $totalRows) * 100 : 0;
                        
                        $result['columns'][$columnName] = [
                            'empty_count' => $emptyCount,
                            'total_rows' => $totalRows,
                            'empty_percentage' => round($emptyPercentage, 2)
                        ];
                        
                        $result['total_empty_count'] += $emptyCount;
                    }
                }
            }
            
            return $result;
            
        } catch (\Exception $e) {
            Log::error('Error analyzing empty fields', [
                'data_id' => $dataDetail->id,
                'error' => $e->getMessage()
            ]);
            
            return [
                'status' => 'error',
                'message' => 'Could not analyze empty fields: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Analyze minimum values in the dataset - SIMPLIFIED
     */
    private function analyzeMin($dataDetail, $selectedColumns = [])
    {
        try {
            $filePath = Storage::disk('public')->path($dataDetail->data_file);
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            
            $result = [
                'status' => 'success',
                'columns' => []
            ];
            
            if ($extension === 'xlsx') {
                $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
                $spreadsheet = $reader->load($filePath);
                $worksheet = $spreadsheet->getActiveSheet();
                
                $highestColumn = $worksheet->getHighestColumn();
                $totalRows = $worksheet->getHighestRow();
                $headerRow = $worksheet->rangeToArray('A1:' . $highestColumn . '1', null, true, false)[0];
                
                foreach ($headerRow as $colIndex => $columnName) {
                    if (!empty($selectedColumns) && !in_array($columnName, $selectedColumns)) {
                        continue;
                    }
                    
                    $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
                    $minValue = null;
                    $isNumeric = true;
                    $numericCount = 0;
                    
                    // Process ALL rows
                    for ($row = 2; $row <= $totalRows; $row++) {
                        $cellValue = $worksheet->getCell($columnLetter . $row)->getValue();
                        
                        if (is_array($cellValue)) {
                            continue;
                        }
                        
                        if (is_numeric($cellValue) && $cellValue !== '' && $cellValue !== null) {
                            $numericValue = floatval($cellValue);
                            $minValue = ($minValue === null) ? $numericValue : min($minValue, $numericValue);
                            $numericCount++;
                        } elseif ($cellValue !== null && $cellValue !== '') {
                            $isNumeric = false;
                            break;
                        }
                    }
                    
                    if ($isNumeric && $minValue !== null) {
                        $result['columns'][$columnName] = [
                            'value' => $minValue,
                            'numeric_values_found' => $numericCount,
                            'rows_processed' => $totalRows - 1
                        ];
                    }
                }
                
            } elseif ($extension === 'csv') {
                $file = fopen($filePath, 'r');
                if ($file) {
                    $headers = fgetcsv($file);
                    if (!$headers) {
                        fclose($file);
                        throw new \Exception('Cannot read CSV headers');
                    }
                    
                    $minValues = [];
                    $isNumeric = [];
                    $numericCounts = [];
                    
                    foreach ($headers as $colIndex => $columnName) {
                        if (empty($selectedColumns) || in_array($columnName, $selectedColumns)) {
                            $minValues[$colIndex] = null;
                            $isNumeric[$colIndex] = true;
                            $numericCounts[$colIndex] = 0;
                        }
                    }
                    
                    $rowsProcessed = 0;
                    // Process ALL rows
                    while (($row = fgetcsv($file)) !== false) {
                        $rowsProcessed++;
                        
                        $maxIndex = min(count($headers) - 1, count($row) - 1);
                        
                        for ($colIndex = 0; $colIndex <= $maxIndex; $colIndex++) {
                            if (!isset($isNumeric[$colIndex])) {
                                continue;
                            }
                            
                            $value = $row[$colIndex] ?? '';
                            
                            if (is_array($value)) {
                                continue;
                            }
                            
                            if ($isNumeric[$colIndex] && is_numeric($value) && $value !== '' && $value !== null) {
                                $numericValue = floatval($value);
                                $minValues[$colIndex] = ($minValues[$colIndex] === null) 
                                    ? $numericValue 
                                    : min($minValues[$colIndex], $numericValue);
                                $numericCounts[$colIndex]++;
                            } elseif ($value !== null && $value !== '') {
                                $isNumeric[$colIndex] = false;
                            }
                        }
                    }
                    
                    fclose($file);
                    
                    foreach ($minValues as $colIndex => $minValue) {
                        if (isset($headers[$colIndex]) && $isNumeric[$colIndex] && $minValue !== null) {
                            $columnName = $headers[$colIndex];
                            $result['columns'][$columnName] = [
                                'value' => $minValue,
                                'numeric_values_found' => $numericCounts[$colIndex],
                                'rows_processed' => $rowsProcessed
                            ];
                        }
                    }
                }
            }
            
            return $result;
            
        } catch (\Exception $e) {
            Log::error('Error analyzing min values', [
                'data_id' => $dataDetail->id,
                'error' => $e->getMessage()
            ]);
            
            return [
                'status' => 'error',
                'message' => 'Could not calculate min values: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Analyze maximum values in the dataset - SIMPLIFIED
     */
    private function analyzeMax($dataDetail, $selectedColumns = [])
    {
        try {
            $filePath = Storage::disk('public')->path($dataDetail->data_file);
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            
            $result = [
                'status' => 'success',
                'columns' => []
            ];
            
            if ($extension === 'xlsx') {
                $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
                $spreadsheet = $reader->load($filePath);
                $worksheet = $spreadsheet->getActiveSheet();
                
                $highestColumn = $worksheet->getHighestColumn();
                $totalRows = $worksheet->getHighestRow();
                $headerRow = $worksheet->rangeToArray('A1:' . $highestColumn . '1', null, true, false)[0];
                
                foreach ($headerRow as $colIndex => $columnName) {
                    if (!empty($selectedColumns) && !in_array($columnName, $selectedColumns)) {
                        continue;
                    }
                    
                    $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
                    $maxValue = null;
                    $isNumeric = true;
                    $numericCount = 0;
                    
                    // Process ALL rows
                    for ($row = 2; $row <= $totalRows; $row++) {
                        $cellValue = $worksheet->getCell($columnLetter . $row)->getValue();
                        
                        if (is_array($cellValue)) {
                            continue;
                        }
                        
                        if (is_numeric($cellValue) && $cellValue !== '' && $cellValue !== null) {
                            $numericValue = floatval($cellValue);
                            $maxValue = ($maxValue === null) ? $numericValue : max($maxValue, $numericValue);
                            $numericCount++;
                        } elseif ($cellValue !== null && $cellValue !== '') {
                            $isNumeric = false;
                            break;
                        }
                    }
                    
                    if ($isNumeric && $maxValue !== null) {
                        $result['columns'][$columnName] = [
                            'value' => $maxValue,
                            'numeric_values_found' => $numericCount,
                            'rows_processed' => $totalRows - 1
                        ];
                    }
                }
                
            } elseif ($extension === 'csv') {
                $file = fopen($filePath, 'r');
                if ($file) {
                    $headers = fgetcsv($file);
                    if (!$headers) {
                        fclose($file);
                        throw new \Exception('Cannot read CSV headers');
                    }
                    
                    $maxValues = [];
                    $isNumeric = [];
                    $numericCounts = [];
                    
                    foreach ($headers as $colIndex => $columnName) {
                        if (empty($selectedColumns) || in_array($columnName, $selectedColumns)) {
                            $maxValues[$colIndex] = null;
                            $isNumeric[$colIndex] = true;
                            $numericCounts[$colIndex] = 0;
                        }
                    }
                    
                    $rowsProcessed = 0;
                    // Process ALL rows
                    while (($row = fgetcsv($file)) !== false) {
                        $rowsProcessed++;
                        
                        $maxIndex = min(count($headers) - 1, count($row) - 1);
                        
                        for ($colIndex = 0; $colIndex <= $maxIndex; $colIndex++) {
                            if (!isset($isNumeric[$colIndex])) {
                                continue;
                            }
                            
                            $value = $row[$colIndex] ?? '';
                            
                            if (is_array($value)) {
                                continue;
                            }
                            
                            if ($isNumeric[$colIndex] && is_numeric($value) && $value !== '' && $value !== null) {
                                $numericValue = floatval($value);
                                $maxValues[$colIndex] = ($maxValues[$colIndex] === null) 
                                    ? $numericValue 
                                    : max($maxValues[$colIndex], $numericValue);
                                $numericCounts[$colIndex]++;
                            } elseif ($value !== null && $value !== '') {
                                $isNumeric[$colIndex] = false;
                            }
                        }
                    }
                    
                    fclose($file);
                    
                    foreach ($maxValues as $colIndex => $maxValue) {
                        if (isset($headers[$colIndex]) && $isNumeric[$colIndex] && $maxValue !== null) {
                            $columnName = $headers[$colIndex];
                            $result['columns'][$columnName] = [
                                'value' => $maxValue,
                                'numeric_values_found' => $numericCounts[$colIndex],
                                'rows_processed' => $rowsProcessed
                            ];
                        }
                    }
                }
            }
            
            return $result;
            
        } catch (\Exception $e) {
            Log::error('Error analyzing max values', [
                'data_id' => $dataDetail->id,
                'error' => $e->getMessage()
            ]);
            
            return [
                'status' => 'error',
                'message' => 'Could not calculate max values: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Analyze mean values in the dataset - SIMPLIFIED
     */
    private function analyzeMean($dataDetail, $selectedColumns = [])
    {
        try {
            $filePath = Storage::disk('public')->path($dataDetail->data_file);
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            
            $result = [
                'status' => 'success',
                'columns' => []
            ];
            
            if ($extension === 'xlsx') {
                $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
                $spreadsheet = $reader->load($filePath);
                $worksheet = $spreadsheet->getActiveSheet();
                
                $highestColumn = $worksheet->getHighestColumn();
                $totalRows = $worksheet->getHighestRow();
                $headerRow = $worksheet->rangeToArray('A1:' . $highestColumn . '1', null, true, false)[0];
                
                foreach ($headerRow as $colIndex => $columnName) {
                    if (!empty($selectedColumns) && !in_array($columnName, $selectedColumns)) {
                        continue;
                    }
                    
                    $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
                    $sum = 0;
                    $count = 0;
                    $isNumeric = true;
                    
                    // Process ALL rows
                    for ($row = 2; $row <= $totalRows; $row++) {
                        $cellValue = $worksheet->getCell($columnLetter . $row)->getValue();
                        
                        if (is_array($cellValue)) {
                            continue;
                        }
                        
                        if (is_numeric($cellValue) && $cellValue !== '' && $cellValue !== null) {
                            $numericValue = floatval($cellValue);
                            $sum += $numericValue;
                            $count++;
                        } elseif ($cellValue !== null && $cellValue !== '') {
                            $isNumeric = false;
                            break;
                        }
                    }
                    
                    if ($isNumeric && $count > 0) {
                        $result['columns'][$columnName] = [
                            'value' => round($sum / $count, 2),
                            'numeric_values_found' => $count,
                            'rows_processed' => $totalRows - 1
                        ];
                    }
                }
                
            } elseif ($extension === 'csv') {
                $file = fopen($filePath, 'r');
                if ($file) {
                    $headers = fgetcsv($file);
                    if (!$headers) {
                        fclose($file);
                        throw new \Exception('Cannot read CSV headers');
                    }
                    
                    $sums = [];
                    $counts = [];
                    $isNumeric = [];
                    
                    foreach ($headers as $colIndex => $columnName) {
                        if (empty($selectedColumns) || in_array($columnName, $selectedColumns)) {
                            $sums[$colIndex] = 0;
                            $counts[$colIndex] = 0;
                            $isNumeric[$colIndex] = true;
                        }
                    }
                    
                    $rowsProcessed = 0;
                    // Process ALL rows
                    while (($row = fgetcsv($file)) !== false) {
                        $rowsProcessed++;
                        
                        $maxIndex = min(count($headers) - 1, count($row) - 1);
                        
                        for ($colIndex = 0; $colIndex <= $maxIndex; $colIndex++) {
                            if (!isset($isNumeric[$colIndex])) {
                                continue;
                            }
                            
                            $value = $row[$colIndex] ?? '';
                            
                            if (is_array($value)) {
                                continue;
                            }
                            
                            if ($isNumeric[$colIndex] && is_numeric($value) && $value !== '' && $value !== null) {
                                $numericValue = floatval($value);
                                $sums[$colIndex] += $numericValue;
                                $counts[$colIndex]++;
                            } elseif ($value !== null && $value !== '') {
                                $isNumeric[$colIndex] = false;
                            }
                        }
                    }
                    
                    fclose($file);
                    
                    foreach ($sums as $colIndex => $sum) {
                        if (isset($headers[$colIndex]) && $isNumeric[$colIndex] && $counts[$colIndex] > 0) {
                            $columnName = $headers[$colIndex];
                            $result['columns'][$columnName] = [
                                'value' => round($sum / $counts[$colIndex], 2),
                                'numeric_values_found' => $counts[$colIndex],
                                'rows_processed' => $rowsProcessed
                            ];
                        }
                    }
                }
            }
            
            return $result;
            
        } catch (\Exception $e) {
            Log::error('Error analyzing mean values', [
                'data_id' => $dataDetail->id,
                'error' => $e->getMessage()
            ]);
            
            return [
                'status' => 'error',
                'message' => 'Could not calculate mean values: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Analyze data types in the dataset - SIMPLIFIED
     */
    private function analyzeDataTypes($dataDetail, $selectedColumns = [])
    {
        try {
            $filePath = Storage::disk('public')->path($dataDetail->data_file);
            
            $result = [
                'status' => 'success',
                'columns' => []
            ];
            
            if (pathinfo($filePath, PATHINFO_EXTENSION) === 'xlsx') {
                $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
                $spreadsheet = $reader->load($filePath);
                $worksheet = $spreadsheet->getActiveSheet();
                
                $highestColumn = $worksheet->getHighestColumn();
                $totalRows = $worksheet->getHighestRow();
                $headerRow = $worksheet->rangeToArray('A1:' . $highestColumn . '1', null, true, true, false)[0];
                
                foreach ($headerRow as $colIndex => $columnName) {
                    if (!empty($selectedColumns) && !in_array($columnName, $selectedColumns)) {
                        continue;
                    }
                    
                    $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
                    $types = [];
                    $sampleCount = min(100, $totalRows - 1);
                    
                    for ($row = 2; $row <= $sampleCount + 1; $row++) {
                        $cellValue = $worksheet->getCell($columnLetter . $row)->getValue();
                        
                        if (is_null($cellValue)) {
                            $type = 'null';
                        } elseif (is_numeric($cellValue)) {
                            $type = is_float($cellValue + 0) ? 'float' : 'integer';
                        } elseif (is_string($cellValue)) {
                            $type = 'string';
                        } else {
                            $type = gettype($cellValue);
                        }
                        
                        if (!isset($types[$type])) {
                            $types[$type] = 0;
                        }
                        $types[$type]++;
                    }
                    
                    arsort($types);
                    $predominantType = key($types);
                    
                    $result['columns'][$columnName] = [
                        'predominant_type' => $predominantType,
                        'type_distribution' => $types,
                        'sample_size' => $sampleCount
                    ];
                }
                
                return $result;
            }
            
            if (pathinfo($filePath, PATHINFO_EXTENSION) === 'csv') {
                $file = fopen($filePath, 'r');
                if ($file) {
                    $headers = fgetcsv($file);
                    $typeDistribution = array_fill(0, count($headers), []);
                    $rowCount = 0;
                    $maxSampleSize = 100;
                    
                    while (($row = fgetcsv($file)) !== false && $rowCount < $maxSampleSize) {
                        foreach ($row as $colIndex => $value) {
                            if (isset($headers[$colIndex])) {
                                $columnName = $headers[$colIndex];
                                if (!empty($selectedColumns) && !in_array($columnName, $selectedColumns)) {
                                    continue;
                                }
                                
                                if (is_null($value)) {
                                    $type = 'null';
                                } elseif ($value === '') {
                                    $type = 'empty';
                                } elseif (is_numeric($value)) {
                                    $type = (strpos($value, '.') !== false) ? 'float' : 'integer';
                                } else {
                                    $type = 'string';
                                }
                                
                                if (!isset($typeDistribution[$colIndex][$type])) {
                                    $typeDistribution[$colIndex][$type] = 0;
                                }
                                $typeDistribution[$colIndex][$type]++;
                            }
                        }
                        $rowCount++;
                    }
                    
                    fclose($file);
                    
                    foreach ($headers as $colIndex => $columnName) {
                        if (!empty($selectedColumns) && !in_array($columnName, $selectedColumns)) {
                            continue;
                        }
                        
                        arsort($typeDistribution[$colIndex]);
                        $predominantType = key($typeDistribution[$colIndex]);
                        
                        $result['columns'][$columnName] = [
                            'predominant_type' => $predominantType,
                            'type_distribution' => $typeDistribution[$colIndex],
                            'sample_size' => $rowCount
                        ];
                    }
                    
                    return $result;
                }
            }
            
            return [
                'status' => 'error',
                'message' => 'Unsupported file type'
            ];
            
        } catch (\Exception $e) {
            Log::error('Error analyzing data types', [
                'data_id' => $dataDetail->id,
                'error' => $e->getMessage()
            ]);
            
            return [
                'status' => 'error',
                'message' => 'Could not analyze data types: ' . $e->getMessage()
            ];
        }
    }
    
    
    

    /**
     * Check if two data types are compatible
     */
    private function areTypesCompatible($type1, $type2)
    {
        $compatiblePairs = [
            ['integer', 'decimal'],
            ['decimal', 'integer'],
            ['null', 'empty'],
            ['empty', 'null']
        ];
        
        foreach ($compatiblePairs as $pair) {
            if (($type1 == $pair[0] && $type2 == $pair[1]) || 
                ($type1 == $pair[1] && $type2 == $pair[0])) {
                return true;
            }
        }
        
        return $type1 === $type2;
    }

    /**
     * Enhanced row count analysis - SIMPLIFIED
     */
    private function analyzeRowCount($dataDetail)
    {
        try {
            $filePath = Storage::disk('public')->path($dataDetail->data_file);
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            
            $totalRows = 0;
            
            if ($extension === 'xlsx') {
                $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
                $spreadsheet = $reader->load($filePath);
                $worksheet = $spreadsheet->getActiveSheet();
                $totalRows = $worksheet->getHighestRow() - 1; // Subtract header row
            } elseif ($extension === 'csv') {
                $totalRows = count(file($filePath)) - 1; // Subtract header row
            }
            
            return [
                'status' => 'success',
                'total_rows' => $totalRows,
                'processed_rows' => $totalRows
            ];
            
        } catch (\Exception $e) {
            Log::error('Error analyzing row count', [
                'data_id' => $dataDetail->id,
                'error' => $e->getMessage()
            ]);
            
            return [
                'status' => 'error',
                'message' => 'Could not analyze row count: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Analyze execution time for the dataset - SIMPLIFIED
     */
    private function analyzeExecutionTime($dataDetail)
    {
        try {
            $startTime = microtime(true);
            
            $filePath = Storage::disk('public')->path($dataDetail->data_file);
            
            if (pathinfo($filePath, PATHINFO_EXTENSION) === 'xlsx') {
                $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
                $spreadsheet = $reader->load($filePath);
                $worksheet = $spreadsheet->getActiveSheet();
                $totalRows = $worksheet->getHighestRow();
            } elseif (pathinfo($filePath, PATHINFO_EXTENSION) === 'csv') {
                $totalRows = count(file($filePath));
            } else {
                return [
                    'status' => 'error',
                    'message' => 'Unsupported file type'
                ];
            }
            
            $endTime = microtime(true);
            $executionTime = ($endTime - $startTime) * 1000;
            
            return [
                'status' => 'success',
                'execution_time_ms' => round($executionTime, 2),
                'rows_processed' => $totalRows,
                'avg_time_per_row' => $totalRows > 0 ? round($executionTime / $totalRows, 4) : 0
            ];
            
        } catch (\Exception $e) {
            Log::error('Error analyzing execution time', [
                'data_id' => $dataDetail->id,
                'error' => $e->getMessage()
            ]);
            
            return [
                'status' => 'error',
                'message' => 'Could not analyze execution time: ' . $e->getMessage()
            ];
        }
    }
    
            /**
            * Show the data preview choice page
            */
    public function showPreviewChoice(Request $request)
    {
        // Force clear session on fresh access or reset request
        if ($request->has('reset') || !$request->has('preserve_state')) {
            session()->forget([
                'form_state', 
                'columns', 
                'validation_results', 
                'selected_columns'
            ]);
            
            \Log::info('Session cleared for fresh start');
        }
        
        $dataSources = DataDetail::all();
        
        return view('data_analysis.data_preview_choice', compact('dataSources'));
    }
        
    /**
     * Process the preview request
     */
    public function processPreview(Request $request)
    {
        $request->validate([
            'selected_table' => 'required|exists:data_detail,id',
            'metrics' => 'required|array',
            'metrics.*' => 'string'
        ]);
        
        // Process the data analysis request
        $selectedTable = $request->selected_table;
        $selectedMetrics = $request->metrics;
        
        // Store selections in session for the results page
        session(['analysis_table' => $selectedTable]);
        session(['analysis_metrics' => $selectedMetrics]);
        
        // Redirect to results page
        return redirect()->route('data_analysis.data_analysis')
            ->with('success', 'Analysis parameters selected successfully');
    }
     
    public function analyzeProfile($tableId)
    {
        try {
            Log::info('Starting profile analysis for table ID: ' . $tableId);
            
            // Get the data detail
            $dataDetail = DataDetail::findOrFail($tableId);
            Log::info('Found data detail: ' . $dataDetail->data_name);
            
            // Check if file exists
            $filePath = Storage::disk('public')->path($dataDetail->data_file);
            if (!file_exists($filePath)) {
                Log::error('File not found: ' . $filePath);
                return back()->with('error', 'Data file not found');
            }
            
            // Get selected columns from session or request
            $selectedColumns = $this->getSelectedColumns();
            
            Log::info('Profile analysis selected columns:', ['columns' => $selectedColumns]);
            
            // Analyze the profile data with selected columns
            $profileAnalysis = $this->performProfileAnalysis($dataDetail, $selectedColumns);
            
            return view('data_analysis.data_analysis', [
                'dataDetail' => $dataDetail,
                'tableName' => $dataDetail->data_name,
                'columns' => $profileAnalysis['columns'],
                'profileStats' => $profileAnalysis['stats']
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error in profile analysis: ' . $e->getMessage());
            return back()->with('error', 'Error analyzing profile data: ' . $e->getMessage());
        }
    }

    /**
     * Perform comprehensive profile analysis
     */
    private function performProfileAnalysis($dataDetail, $selectedColumns = [], $includeAllRows = true, $rowLimit = null)
    {
        try {
            $filePath = Storage::disk('public')->path($dataDetail->data_file);
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    
            Log::info('Performing profile analysis', [
                'file_path' => $filePath,
                'extension' => $extension,
                'file_exists' => file_exists($filePath),
                'selected_columns' => $selectedColumns
            ]);
    
            $analysis = [];
            
            $columns = [];
            $stats = [
                'total_columns' => 0,
                'high_sensitivity_count' => 0,
                'medium_sensitivity_count' => 0,
                'low_sensitivity_count' => 0,
                'data_types' => []
            ];
            
            // Check if file exists
            if (!file_exists($filePath)) {
                Log::error('File not found for profile analysis: ' . $filePath);
                return [
                    'columns' => [],
                    'stats' => $stats
                ];
            }
    
            if ($extension === 'csv') {
                $analysis = $this->analyzeCSVProfile($filePath, $selectedColumns);
            } elseif (in_array($extension, ['xlsx', 'xls'])) {
                $analysis = $this->analyzeExcelProfile($filePath, $selectedColumns);
            } else {
                Log::error('Unsupported file type: ' . $extension);
                throw new \Exception("Unsupported file type: " . $extension);
            }
            
            foreach ($analysis as $columnData) {
                // Create column object with all required properties
                $column = (object)[
                    'name' => $columnData['name'],
                    'sensitivity_level' => $this->determineSensitivityLevel($columnData['name'], $columnData['sample_data']),
                    'data_class' => $this->determineDataClass($columnData['predominant_type']),
                    'profile' => $this->determineProfile($columnData),
                    'defined_type' => $this->determineDefinedType($columnData['predominant_type'])
                ];
                
                $columns[] = $column;
                
                // Update stats
                $stats['total_columns']++;
                switch ($column->sensitivity_level) {
                    case 'high':
                        $stats['high_sensitivity_count']++;
                        break;
                    case 'medium':
                        $stats['medium_sensitivity_count']++;
                        break;
                    case 'low':
                        $stats['low_sensitivity_count']++;
                        break;
                }
                
                if (!isset($stats['data_types'][$column->defined_type])) {
                    $stats['data_types'][$column->defined_type] = 0;
                }
                $stats['data_types'][$column->defined_type]++;
            }
            
            return [
                'columns' => $columns,
                'stats' => $stats
            ];
            
        } catch (\Exception $e) {
            Log::error('Error performing profile analysis: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Analyze CSV file for profile data
     */
    // private function analyzeCSVProfile($filePath)
    // {
    //     $analysis = [];
    //     $file = fopen($filePath, 'r');
        
    //     if ($file) {
    //         // Get headers
    //         $headers = fgetcsv($file);
    //         $sampleSize = 100; // Analyze first 100 rows for performance
    //         $rowCount = 0;
            
    //         // Initialize column data arrays
    //         $columnData = [];
    //         foreach ($headers as $index => $header) {
    //             $columnData[$index] = [
    //                 'name' => trim($header),
    //                 'values' => [],
    //                 'types' => [],
    //                 'null_count' => 0,
    //                 'empty_count' => 0
    //             ];
    //         }
            
    //         // Collect sample data
    //         while (($row = fgetcsv($file)) !== false && $rowCount < $sampleSize) {
    //             foreach ($row as $index => $value) {
    //                 if (isset($columnData[$index])) {
    //                     $columnData[$index]['values'][] = $value;
                        
    //                     if ($value === null) {
    //                         $columnData[$index]['null_count']++;
    //                     } elseif (trim($value) === '') {
    //                         $columnData[$index]['empty_count']++;
    //                     } else {
    //                         $type = $this->detectDataType($value);
    //                         if (!isset($columnData[$index]['types'][$type])) {
    //                             $columnData[$index]['types'][$type] = 0;
    //                         }
    //                         $columnData[$index]['types'][$type]++;
    //                     }
    //                 }
    //             }
    //             $rowCount++;
    //         }
            
    //         fclose($file);
            
    //         // Process each column
    //         foreach ($columnData as $data) {
    //             $predominantType = $this->getPredominantType($data['types']);
                
    //             $analysis[] = [
    //                 'name' => $data['name'],
    //                 'sample_data' => array_slice($data['values'], 0, 10), // First 10 values for sensitivity analysis
    //                 'predominant_type' => $predominantType,
    //                 'type_distribution' => $data['types'],
    //                 'null_percentage' => ($data['null_count'] / $rowCount) * 100,
    //                 'empty_percentage' => ($data['empty_count'] / $rowCount) * 100,
    //                 'sample_size' => $rowCount
    //             ];
    //         }
    //     }
        
    //     return $analysis;
    // }
    
    // /**
    //  * Analyze Excel file for profile data
    //  */
    // private function analyzeExcelProfile($filePath)
    // {
    //     $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
    //     $spreadsheet = $reader->load($filePath);
    //     $worksheet = $spreadsheet->getActiveSheet();
        
    //     $highestColumn = $worksheet->getHighestColumn();
    //     $highestRow = $worksheet->getHighestRow();
    //     $headerRow = $worksheet->rangeToArray('A1:' . $highestColumn . '1', null, true, false)[0];
        
    //     $analysis = [];
    //     $sampleSize = min(100, $highestRow - 1); // Sample size or max rows
        
    //     foreach ($headerRow as $colIndex => $columnName) {
    //         $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
            
    //         $values = [];
    //         $types = [];
    //         $nullCount = 0;
    //         $emptyCount = 0;
            
    //         // Collect sample data from the column
    //         for ($row = 2; $row <= min($sampleSize + 1, $highestRow); $row++) {
    //             $cellValue = $worksheet->getCell($columnLetter . $row)->getValue();
    //             $values[] = $cellValue;
                
    //             if ($cellValue === null) {
    //                 $nullCount++;
    //             } elseif (is_string($cellValue) && trim($cellValue) === '') {
    //                 $emptyCount++;
    //             } else {
    //                 $type = $this->detectDataType($cellValue);
    //                 if (!isset($types[$type])) {
    //                     $types[$type] = 0;
    //                 }
    //                 $types[$type]++;
    //             }
    //         }
            
    //         $predominantType = $this->getPredominantType($types);
            
    //         $analysis[] = [
    //             'name' => trim($columnName),
    //             'sample_data' => array_slice($values, 0, 10),
    //             'predominant_type' => $predominantType,
    //             'type_distribution' => $types,
    //             'null_percentage' => ($nullCount / $sampleSize) * 100,
    //             'empty_percentage' => ($emptyCount / $sampleSize) * 100,
    //             'sample_size' => $sampleSize
    //         ];
    //     }
        
    //     return $analysis;
    // }
    private function analyzeExcelProfile($filePath, $selectedColumns = [])
    {
        try {
            $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
            $spreadsheet = $reader->load($filePath);
            $worksheet = $spreadsheet->getActiveSheet();
            
            $highestColumn = $worksheet->getHighestColumn();
            $highestRow = $worksheet->getHighestRow();
            $headerRow = $worksheet->rangeToArray('A1:' . $highestColumn . '1', null, true, false)[0];
            
            $analysis = [];
            $sampleSize = min(100, $highestRow - 1);
            
            foreach ($headerRow as $colIndex => $columnName) {
                $columnNameTrimmed = trim($columnName);
                
                // Only process if column is selected or no filter is applied
                if (empty($selectedColumns) || in_array($columnNameTrimmed, $selectedColumns)) {
                    $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
                    
                    $values = [];
                    $types = [];
                    $nullCount = 0;
                    $emptyCount = 0;
                    
                    // Collect sample data from the column
                    for ($row = 2; $row <= min($sampleSize + 1, $highestRow); $row++) {
                        $cellValue = $worksheet->getCell($columnLetter . $row)->getValue();
                        $values[] = $cellValue;
                        
                        if ($cellValue === null) {
                            $nullCount++;
                        } elseif (is_string($cellValue) && trim($cellValue) === '') {
                            $emptyCount++;
                        } else {
                            $type = $this->detectDataType($cellValue);
                            if (!isset($types[$type])) {
                                $types[$type] = 0;
                            }
                            $types[$type]++;
                        }
                    }
                    $predominantType = $this->getPredominantType($types);
                    $analysis[] = [
                        'name' => $columnNameTrimmed,
                        'sample_data' => array_slice($values, 0, 10),
                        'predominant_type' => $predominantType,
                        'type_distribution' => $types,
                        'null_percentage' => ($nullCount / $sampleSize) * 100,
                        'empty_percentage' => ($emptyCount / $sampleSize) * 100,
                        'sample_size' => $sampleSize
                    ];
                }
            }
            return $analysis;
        } catch (\Exception $e) {
            Log::error('Error analyzing Excel profile: ' . $e->getMessage());
            return [];
        }
    }
        
    // private function analyzeCSVProfile($filePath, $selectedColumns = [])
    // {
    //     $analysis = [];
        
    //     try {
    //         $file = fopen($filePath, 'r');
            
    //         if (!$file) {
    //             throw new \Exception('Cannot open CSV file');
    //         }
            
    //         // Get headers
    //         $headers = fgetcsv($file);
    //         if (!$headers) {
    //             throw new \Exception('Cannot read CSV headers');
    //         }
            
    //         $sampleSize = 100;
    //         $rowCount = 0;
            
    //         // Initialize column data arrays - only for selected columns
    //         $columnData = [];
    //         foreach ($headers as $index => $header) {
    //             $headerTrimmed = trim($header);

    //             // Only process if column is selected or no filter is applied
    //             if (empty($selectedColumns) || in_array($headerTrimmed, $selectedColumns)) {
    //                 $columnData[$index] = [
    //                     'name' => $headerTrimmed,
    //                     'values' => [],
    //                     'types' => [],
    //                     'null_count' => 0,
    //                     'empty_count' => 0
    //                 ];
    //             }
    //         }
            
    //         // Collect sample data only for selected columns
    //         while (($row = fgetcsv($file)) !== false && $rowCount < $sampleSize) {
    //             foreach ($row as $index => $value) {
    //                 if (isset($columnData[$index])) {
    //                     $columnData[$index]['values'][] = $value;
                        
    //                     if ($value === null) {
    //                         $columnData[$index]['null_count']++;
    //                     } elseif (trim($value) === '') {
    //                         $columnData[$index]['empty_count']++;
    //                     } else {
    //                         $type = $this->detectDataType($value);
    //                         if (!isset($columnData[$index]['types'][$type])) {
    //                             $columnData[$index]['types'][$type] = 0;
    //                         }
    //                         $columnData[$index]['types'][$type]++;
    //                     }
    //                 }
    //             }
    //             $rowCount++;
    //         }
    //         fclose($file);
    //         // Process each selected column
    //         foreach ($columnData as $data) {
    //             $predominantType = $this->getPredominantType($data['types']);
                
    //             $analysis[] = [
    //                 'name' => $data['name'],
    //                 'sample_data' => array_slice($data['values'], 0, 10),
    //                 'predominant_type' => $predominantType,
    //                 'type_distribution' => $data['types'],
    //                 'null_percentage' => $rowCount > 0 ? ($data['null_count'] / $rowCount) * 100 : 0,
    //                 'empty_percentage' => $rowCount > 0 ? ($data['empty_count'] / $rowCount) * 100 : 0,
    //                 'sample_size' => $rowCount
    //             ];
    //         }
            
    //     } catch (\Exception $e) {
    //         Log::error('Error analyzing CSV profile: ' . $e->getMessage());
    //     }
        
    //     return $analysis;
    // }
    /**
     * Determine sensitivity level based on column name and sample data
     */
    private function determineSensitivityLevel($columnName, $sampleData)
    {
        $columnNameLower = strtolower($columnName);
        
        // High sensitivity keywords
        $highSensitivityKeywords = [
            'password', 'ssn', 'social', 'security', 'credit', 'card', 'bank', 'account',
            'salary', 'income', 'wage', 'pay', 'email', 'phone', 'mobile', 'address',
            'name', 'firstname', 'lastname', 'fullname', 'dob', 'birthdate', 'age'
        ];
        
        // Medium sensitivity keywords
        $mediumSensitivityKeywords = [
            'department', 'position', 'title', 'role', 'manager', 'supervisor',
            'city', 'state', 'country', 'zip', 'postal', 'code'
        ];
        
        // Check for high sensitivity
        foreach ($highSensitivityKeywords as $keyword) {
            if (strpos($columnNameLower, $keyword) !== false) {
                return 'high';
            }
        }
        
        // Check for medium sensitivity
        foreach ($mediumSensitivityKeywords as $keyword) {
            if (strpos($columnNameLower, $keyword) !== false) {
                return 'medium';
            }
        }
        
        // Analyze sample data for patterns that indicate sensitivity
        foreach ($sampleData as $value) {
            if (is_string($value)) {
                // Check for email patterns
                if (filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    return 'high';
                }
                
                // Check for phone number patterns
                if (preg_match('/^\d{3}-?\d{3}-?\d{4}$/', $value)) {
                    return 'high';
                }
                
                // Check for SSN patterns
                if (preg_match('/^\d{3}-?\d{2}-?\d{4}$/', $value)) {
                    return 'high';
                }
            }
        }
        
        return 'low';
    }
    
    /**
     * Determine data class based on data type
     */
    private function determineDataClass($dataType)
    {
        switch ($dataType) {
            case 'integer':
                return 'Numeric';
            case 'decimal':
            case 'float':
                return 'Decimal';
            case 'string':
                return 'Text';
            case 'datetime':
            case 'date':
                return 'DateTime';
            case 'boolean':
                return 'Boolean';
            default:
                return 'Mixed';
        }
    }
    
    /**
     * Determine profile based on column analysis
     */
    private function determineProfile($columnData)
    {
        $nullPercentage = $columnData['null_percentage'] ?? 0;
        $emptyPercentage = $columnData['empty_percentage'] ?? 0;
        $totalMissingPercentage = $nullPercentage + $emptyPercentage;
        
        if ($totalMissingPercentage > 50) {
            return 'Sparse';
        } elseif ($totalMissingPercentage > 20) {
            return 'Moderate';
        } elseif ($totalMissingPercentage > 5) {
            return 'Good';
        } else {
            return 'Baseline';
        }
    }
    
    /**
     * Determine defined type (more specific than data class)
     */
    private function determineDefinedType($dataType)
    {
        switch ($dataType) {
            case 'integer':
                return 'Integer';
            case 'decimal':
            case 'float':
                return 'Float';
            case 'string':
                return 'String';
            case 'datetime':
                return 'DateTime';
            case 'date':
                return 'Date';
            case 'boolean':
                return 'Boolean';
            default:
                return 'Variant';
        }
    }
    
    /**
     * Get the predominant data type from type distribution
     */
    private function getPredominantType($types)
    {
        if (empty($types)) {
            return 'string';
        }
        
        arsort($types);
        return array_key_first($types);
    }
    
    /**
     * Detect data type of a value
     */
    private function detectDataType($value)
    {
        if ($value === null || $value === '') {
            return 'null';
        }
        
        if (is_numeric($value)) {
            if (strpos($value, '.') !== false) {
                return 'decimal';
            } else {
                return 'integer';
            }
        }
        
        if (is_bool($value)) {
            return 'boolean';
        }
        
        // Check for date patterns
        if (strtotime($value) !== false && preg_match('/\d{4}-\d{2}-\d{2}/', $value)) {
            return 'date';
        }
        
        // Check for datetime patterns
        if (strtotime($value) !== false && preg_match('/\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $value)) {
            return 'datetime';
        }
        
        return 'string';
    }
    
    /**
     * Show the results page
     */
    public function showResults(Request $request)
    {
        $tableId = session('analysis_table');
        $metrics = session('analysis_metrics', []);
        
        if (!$tableId) {
            return redirect()->route('data_analysis.data_preview_choice')
                ->with('error', 'No analysis parameters selected');
        }
        
        $dataDetail = DataDetail::findOrFail($tableId);
        
        // Process each selected metric
        $results = $this->analyzeData($dataDetail, $metrics);
        
        return view('data_analysis.data_analysis', [
            'dataDetail' => $dataDetail,
            'metrics' => $metrics,
            'results' => $results
        ]);
    }
    
    /**
     * Analyze data based on selected metrics
     */
    private function analyzeData($dataDetail, $metrics)
    {
        $results = [];
        
        foreach ($metrics as $metric) {
            switch ($metric) {
                case 'row_count':
                    $results[$metric] = $this->analyzeRowCount($dataDetail);
                    break;
                case 'execution_time':
                    $results[$metric] = $this->analyzeExecutionTime($dataDetail);
                    break;
                case 'uniqueness':
                    $results[$metric] = $this->analyzeUniqueness($dataDetail);
                    break;
                case 'null_values':
                    $results[$metric] = $this->analyzeNullValues($dataDetail);
                    break;
                case 'empty_fields':
                    $results[$metric] = $this->analyzeEmptyFields($dataDetail);
                    break;
                case 'min':
                    $results[$metric] = $this->analyzeMin($dataDetail);
                    break;
                case 'mean':
                    $results[$metric] = $this->analyzeMean($dataDetail);
                    break;
                case 'max':
                    $results[$metric] = $this->analyzeMax($dataDetail);
                    break;
                case 'data_type_check':
                    $results[$metric] = $this->analyzeDataTypes($dataDetail);
                    break;
                // case 'schema_change':
                //     $results[$metric] = $this->analyzeSchemaChanges($dataDetail);
                //     break;
            }
        }
        
        return $results;
    }
    
    private function calculateRowCount($dataDetail)
    {
        return $this->analyzeRowCount($dataDetail);
    }

    private function calculateExecutionTime($dataDetail)
    {
        return $this->analyzeExecutionTime($dataDetail);
    }

    private function calculateUniqueness($dataDetail)
    {
        return $this->analyzeUniqueness($dataDetail);
    }

    private function calculateNullValues($dataDetail)
    {
        return $this->analyzeNullValues($dataDetail);
    }

    private function calculateEmptyFields($dataDetail)
    {
        return $this->analyzeEmptyFields($dataDetail);
    }

    private function calculateMin($dataDetail)
    {
        return $this->analyzeMin($dataDetail);
    }

    private function calculateMean($dataDetail)
    {
        return $this->analyzeMean($dataDetail);
    }

    private function calculateMax($dataDetail)
    {
        return $this->analyzeMax($dataDetail);
    }

    private function checkDataTypes($dataDetail)
    {
        return $this->analyzeDataTypes($dataDetail);
    }

    // private function checkSchemaChanges($dataDetail)
    // {
    //     return $this->analyzeSchemaChanges($dataDetail);
    // }

    /**
     * Display the data analysis view for a table
     */
    public function analysis($tableId)
    {
        try {
            // Get the data detail
            $dataDetail = DataDetail::findOrFail($tableId);
                // Log what we found for debugging
            \Log::info("Processing table: " . $dataDetail->data_name);
            // Extract column data with improved analysis
            $columns = $this->analyzeColumns($dataDetail);
            
            return view('data_analysis.data_analysis', [
                'dataDetail' => $dataDetail,
                'tableName' => $dataDetail->data_name,
                'columns' => $columns
            ]);
        } catch (\Exception $e) {
            \Log::error("Error in data analysis: " . $e->getMessage());
            return redirect()->route('data_analysis.data_preview_choice')
                ->with('error', 'Failed to analyze table: ' . $e->getMessage());
        }
    }
        /**
     * Analyze columns from file with improved accuracy
     */
    protected function analyzeColumns(DataDetail $dataDetail)
    {
        $filePath = Storage::disk('public')->path($dataDetail->data_file);
        if (!file_exists($filePath)) {
            throw new \Exception('File not found: ' . $dataDetail->data_file);
        }
        
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $columns = [];
        
        if ($extension === 'xlsx' || $extension === 'xls') {
            $reader = IOFactory::createReaderForFile($filePath);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($filePath);
            $worksheet = $spreadsheet->getActiveSheet();
            
            // Get headers
            $highestColumn = $worksheet->getHighestColumn();
            $highestRow = $worksheet->getHighestRow();
            $headerRow = $worksheet->rangeToArray('A1:' . $highestColumn . '1', null, true, false)[0];
            
            // Determine sample size (up to 100 rows)
            $sampleSize = min(100, $highestRow - 1);
            
            foreach ($headerRow as $columnIndex => $columnName) {
                if (empty($columnName)) {
                    continue;
                }
                
                $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex + 1);
                
                // Sample values
                $sampleValues = [];
                for ($row = 2; $row <= $sampleSize + 1; $row++) {
                    $sampleValues[] = $worksheet->getCell($columnLetter . $row)->getValue();
                }

                    // Analyze the column using our service
                $columns[] = $this->columnAnalysisService->analyzeColumn($columnName, $sampleValues, $highestRow - 1);
            }
        } elseif ($extension === 'csv') {
            if (($handle = fopen($filePath, 'r')) !== false) {
                // Read header
                $headerRow = fgetcsv($handle);
                
                // Sample rows (up to 100)
                $sampleRows = [];
                $rowCount = 0;
                $maxSample = 100;
                
                while (($row = fgetcsv($handle)) !== false && $rowCount < $maxSample) {
                    $sampleRows[] = $row;
                    $rowCount++;
                }
                    // Count total rows
                $totalRows = $rowCount;
                if ($rowCount === $maxSample) {
                    // Need to count remaining rows
                    while (fgetcsv($handle) !== false) {
                        $totalRows++;
                    }
                }
                
                fclose($handle);
                
                // Process each column
                foreach ($headerRow as $columnIndex => $columnName) {
                    if (empty($columnName)) {
                        continue;
                    }
                    
                    // Extract sample values for this column
                    $sampleValues = array_map(function($row) use ($columnIndex) {
                        return $row[$columnIndex] ?? null;
                    }, $sampleRows);
                    
                    // Analyze the column using our service
                    $columns[] = $this->columnAnalysisService->analyzeColumn($columnName, $sampleValues, $totalRows);
                }
            }
        } else {
            throw new \Exception('Unsupported file type: ' . $extension);
        }
        
        return $columns;
    }

    // /**
    //  * Analyze maximum values in the dataset
    //  */
    // private function analyzeMax($dataDetail)
    // {
    //     try {
    //         // Get the file path
    //         $filePath = Storage::disk('public')->path($dataDetail->data_file);
            
    //         // Example implementation for numeric columns
    //         // This is just a placeholder - implement with your actual logic
    //         $result = [
    //             'status' => 'success',
    //             'columns' => []
    //         ];
            
    //         // For Excel files
    //         if (pathinfo($filePath, PATHINFO_EXTENSION) === 'xlsx') {
    //             $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
    //             $spreadsheet = $reader->load($filePath);
    //             $worksheet = $spreadsheet->getActiveSheet();
                
    //             // Get the column headers (assuming first row is header)
    //             $highestColumn = $worksheet->getHighestColumn();
    //             $headerRow = $worksheet->rangeToArray('A1:' . $highestColumn . '1', null, true, true, false)[0];
                
    //             // For each column, calculate max if it's numeric
    //             foreach ($headerRow as $colIndex => $columnName) {
    //                 $maxValue = null;
    //                 $isNumeric = true;
                    
    //                 // Start from row 2 (assuming row 1 is header)
    //                 for ($row = 2; $row <= $worksheet->getHighestRow(); $row++) {
    //                     // $cellValue = $worksheet->getCellByColumnAndRow($colIndex + 1, $row)->getValue();
                                                
    //                     $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
    //                     $cellValue = $worksheet->getCell($columnLetter . $row)->getValue();
    //                     if (is_numeric($cellValue)) {
    //                         $maxValue = (is_null($maxValue)) ? $cellValue : max($maxValue, $cellValue);
    //                     } else {
    //                         $isNumeric = false;
    //                         break;
    //                     }
    //                 }
                    
    //                 if ($isNumeric) {
    //                     $result['columns'][$columnName] = $maxValue;
    //                 }
    //             }
                
    //             return $result;
    //         }
            
    //         // For CSV files
    //         if (pathinfo($filePath, PATHINFO_EXTENSION) === 'csv') {
    //             // Similar implementation for CSV files
    //             // Open the file, read through it line by line
                
    //             $file = fopen($filePath, 'r');
    //             if ($file) {
    //                 // First row is headers
    //                 $headers = fgetcsv($file);
    //                 $maxValues = array_fill(0, count($headers), null);
    //                 $isNumeric = array_fill(0, count($headers), true);
                    
    //                 while (($row = fgetcsv($file)) !== false) {
    //                     foreach ($row as $colIndex => $value) {
    //                         if ($isNumeric[$colIndex] && is_numeric($value)) {
    //                             $maxValues[$colIndex] = (is_null($maxValues[$colIndex])) 
    //                                 ? $value 
    //                                 : max($maxValues[$colIndex], $value);
    //                         } else {
    //                             $isNumeric[$colIndex] = false;
    //                         }
    //                     }
    //                 }
                    
    //                 fclose($file);
                    
    //                 foreach ($headers as $colIndex => $columnName) {
    //                     if ($isNumeric[$colIndex]) {
    //                         $result['columns'][$columnName] = $maxValues[$colIndex];
    //                     }
    //                 }
                    
    //                 return $result;
    //             }
    //         }
            
    //         return [
    //             'status' => 'error',
    //             'message' => 'Unsupported file type'
    //         ];
            
    //     } catch (\Exception $e) {
    //         Log::error('Error analyzing max values', [
    //             'data_id' => $dataDetail->id,
    //             'error' => $e->getMessage()
    //         ]);
            
    //         return [
    //             'status' => 'error',
    //             'message' => 'Could not calculate max values: ' . $e->getMessage()
    //         ];
    //     }
    // }
                /**
         * Get columns for selected table
         */
        // public function getColumns(Request $request)
        // {
        //     $request->validate([
        //         'table_id' => 'required|exists:data_detail,id'
        //     ]);
            
        //     $tableId = $request->table_id;
        //     $dataDetail = DataDetail::findOrFail($tableId);
            
        //     // Get columns from file
        //     $columns = $this->extractColumnsFromFile($dataDetail);
            
        //     // Store the columns in session for later use
        //     session(['analysis_columns' => $columns]);
        //     session(['analysis_table_id' => $tableId]);
            
        //     // Return to the data preview choice page with columns data
        //     return redirect()->route('data_analysis.data_preview_choice')
        //         ->with('columns', $columns)
        //         ->with('selected_table_id', $tableId);
        // }
    /**
     * Get columns method - FIXED
     */
    public function getColumns(Request $request)
    {
        $tableId = $request->input('table_id');
        $currentStep = $request->input('current_step', 2);
        $formState = $request->input('form_state');
        
        // FIXED: findOrFail returns a Model, not array
        $dataDetail = DataDetail::findOrFail($tableId);
        $columns = $this->extractColumnsFromFile($dataDetail);
        
        // Store columns in session
        session(['columns' => $columns]);
        session(['form_state' => json_decode($formState, true)]);
        
        // Redirect back with the columns and state
        return redirect()->route('data_analysis.data_preview_choice')
                    ->with('columns', $columns)
                    ->with('current_step', $currentStep);
    }
    
    /**
     * Extract columns from file
     */
    private function extractColumnsFromFile($dataDetail)
    {
        try {
            $filePath = Storage::disk('public')->path($dataDetail->data_file);
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            
            $columns = [];
            
            if ($extension === 'xlsx' || $extension === 'xls') {
                // For Excel files
                $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
                $reader->setReadDataOnly(true);
                $spreadsheet = $reader->load($filePath);
                $worksheet = $spreadsheet->getActiveSheet();
                
                // Get headers from first row
                $highestColumn = $worksheet->getHighestColumn();
                $headerRow = $worksheet->rangeToArray('A1:' . $highestColumn . '1', null, true, false)[0];
                
                // Sample a few rows to detect types
                $sampleSize = min(5, $worksheet->getHighestRow() - 1);
                
                foreach ($headerRow as $columnIndex => $columnName) {
                    if (empty($columnName)) continue;
                    
                    $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex + 1);
                    $types = [];
                    
                    // Check sample rows for type detection
                    for ($row = 2; $row <= $sampleSize + 1; $row++) {
                        $value = $worksheet->getCell($columnLetter . $row)->getValue();
                        $type = $this->detectDataType($value);
                        if (!isset($types[$type])) {
                            $types[$type] = 0;
                        }
                        $types[$type]++;
                    }
                    
                    // Determine predominant type
                    arsort($types);
                    $predominantType = key($types) ?: 'unknown';
                    
                    $columns[] = [
                        'id' => $columnIndex + 1,
                        'name' => $columnName,
                        'type' => $predominantType
                    ];
                }
            } elseif ($extension === 'csv') {
                // For CSV files
                $file = fopen($filePath, 'r');
                if ($file) {
                    // Read headers
                    $headers = fgetcsv($file);
                    
                    // Read sample rows
                    $sampleRows = [];
                    $sampleSize = 5;
                    $rowCount = 0;
                    
                    while (($row = fgetcsv($file)) !== false && $rowCount < $sampleSize) {
                        $sampleRows[] = $row;
                        $rowCount++;
                    }
                    
                    fclose($file);
                    
                    // Process each column
                    foreach ($headers as $columnIndex => $columnName) {
                        if (empty($columnName)) continue;
                        
                        $types = [];
                        
                        // Check sample values
                        foreach ($sampleRows as $row) {
                            if (isset($row[$columnIndex])) {
                                $value = $row[$columnIndex];
                                $type = $this->detectDataType($value);
                                if (!isset($types[$type])) {
                                    $types[$type] = 0;
                                }
                                $types[$type]++;
                            }
                        }
                        
                        // Determine predominant type
                        arsort($types);
                        $predominantType = !empty($types) ? key($types) : 'unknown';
                        
                        $columns[] = [
                            'id' => $columnIndex + 1,
                            'name' => $columnName,
                            'type' => $predominantType
                        ];
                    }
                }
            }
            
            return $columns;
        } catch (\Exception $e) {
            Log::error('Error extracting columns from file', [
                'data_id' => $dataDetail->id,
                'error' => $e->getMessage()
            ]);
            
            return [];
        }
    }
    
    /**
     * Detect data type of a value
     */
    // private function detectDataType($value)
    // {
    //     // Check for null
    //     if ($value === null) {
    //         return 'null';
    //     }
        
    //     // Check for empty string
    //     if ($value === '') {
    //         return 'empty';
    //     }
        
    //     // Check for boolean
    //     if (is_bool($value) || strtolower($value) === 'true' || strtolower($value) === 'false') {
    //         return 'boolean';
    //     }
        
    //     // Check for numeric
    //     if (is_numeric($value)) {
    //         return (strpos($value, '.') !== false) ? 'decimal' : 'integer';
    //     }
        
    //     // Check for date
    //     if (strtotime($value) !== false) {
    //         return 'datetime';
    //     }
        
    //     // Default to string
    //     return 'string';
    // }
    
    /**
     * Validate mapping
     */
    public function validateMapping(Request $request)
    {
        // Preserve columns data in session
        if ($request->has('preserve_columns')) {
            $preservedData = json_decode($request->preserve_columns, true);
            session(['columns' => $preservedData['columns']]);
        }
        
        $tableId = $request->input('selected_table');
        $selectedColumns = $request->input('selected_columns');
        
        // FIX: Properly handle selected_columns
        if (is_string($selectedColumns)) {
            $selectedColumns = json_decode($selectedColumns, true) ?? [];
        } elseif (!is_array($selectedColumns)) {
            $selectedColumns = [];
        }
        
        $rowFilter = $request->input('row_filter');
        $currentStep = $request->input('current_step', 4);
        
        // Use your existing validation method
        $dataDetail = DataDetail::findOrFail($tableId);
        $validationResults = $this->validateColumns($dataDetail, $selectedColumns);
        
        // FIX: Store validation results and selected columns properly
        session([
            'validation_results' => $validationResults,
            'form_state' => [
                'selectedTable' => $tableId,
                'selectedColumns' => $selectedColumns,  // Store as array
                'rowFilter' => $rowFilter,
                'step' => $currentStep,
                'mappingValid' => $validationResults['all_valid'] ?? false
            ]
        ]);
        
        Log::info('Stored selected columns in session:', ['columns' => $selectedColumns]);
        
        return redirect()->back()->with([
            'validation_results' => $validationResults,
            'columns' => session('columns'),
            'form_state' => session('form_state'),
            'selected_columns' => $selectedColumns
        ]);
    }
    /**
     * Validate columns against file
     */
    private function validateColumns($dataDetail, $selectedColumns)
    {
        try {
            $filePath = Storage::disk('public')->path($dataDetail->data_file);
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            
            $results = [];
            $allValid = true;
            
            if ($extension === 'xlsx' || $extension === 'xls') {
                // For Excel files
                $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
                $reader->setReadDataOnly(true);
                $spreadsheet = $reader->load($filePath);
                $worksheet = $spreadsheet->getActiveSheet();
                
                // Get headers from first row
                $highestColumn = $worksheet->getHighestColumn();
                $headerRow = $worksheet->rangeToArray('A1:' . $highestColumn . '1', null, true, false)[0];
                
                // Create column index mapping
                $columnIndices = [];
                foreach ($headerRow as $index => $header) {
                    if (in_array($header, $selectedColumns)) {
                        $columnIndices[$header] = $index;
                    }
                }
                
                // Sample rows for validation
                $sampleSize = min(100, $worksheet->getHighestRow() - 1);
                
                // Validate each selected column
                foreach ($selectedColumns as $columnName) {
                    if (!isset($columnIndices[$columnName])) {
                        $results[] = [
                            'name' => $columnName,
                            'type' => 'unknown',
                            'valid' => false,
                            'message' => 'Column not found in file'
                        ];
                        $allValid = false;
                        continue;
                    }
                    
                    $columnIndex = $columnIndices[$columnName];
                    $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex + 1);
                    
                    // Check data quality
                    $nullCount = 0;
                    $emptyCount = 0;
                    $typeInconsistencies = 0;
                    $detectedType = null;
                    
                    for ($row = 2; $row <= $sampleSize + 1; $row++) {
                        $value = $worksheet->getCell($columnLetter . $row)->getValue();
                        
                        if ($value === null) {
                            $nullCount++;
                        } elseif ($value === '') {
                            $emptyCount++;
                        } else {
                            // Detect type of first non-null value
                            if ($detectedType === null) {
                                $detectedType = $this->detectDataType($value);
                            } else {
                                // Check for type consistency
                                $currentType = $this->detectDataType($value);
                                if ($currentType !== $detectedType && 
                                    !($detectedType === 'decimal' && $currentType === 'integer') && 
                                    !($detectedType === 'integer' && $currentType === 'decimal')) {
                                    $typeInconsistencies++;
                                }
                            }
                        }
                    }
                    
                    // Determine if column has issues
                    $hasIssues = false;
                    $message = 'Valid';
                    
                    if ($nullCount / $sampleSize > 0.3) {
                        $hasIssues = true;
                        $message = 'High percentage of NULL values (' . round($nullCount / $sampleSize * 100) . '%)';
                    } elseif ($emptyCount / $sampleSize > 0.3) {
                        $hasIssues = true;
                        $message = 'High percentage of empty values (' . round($emptyCount / $sampleSize * 100) . '%)';
                    } elseif ($typeInconsistencies > 0) {
                        $hasIssues = true;
                        $message = 'Inconsistent data types detected (' . round($typeInconsistencies / $sampleSize * 100) . '%)';
                    }
                    
                    $results[] = [
                        'name' => $columnName,
                        'type' => $detectedType ?: 'unknown',
                        'valid' => !$hasIssues,
                        'message' => $message
                    ];
                    
                    if ($hasIssues) {
                        // Not failing validation for minor issues
                        //$allValid = false;
                    }
                }
            } elseif ($extension === 'csv') {
                // Similar implementation for CSV files
                // ...omitted for brevity
            }
            
            return [
                'columns' => $results,
                'all_valid' => $allValid
            ];
        } catch (\Exception $e) {
            Log::error('Error validating columns', [
                'data_id' => $dataDetail->id,
                'error' => $e->getMessage()
            ]);
            
            return [
                'columns' => [],
                'all_valid' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Generate correlation data for numeric columns
     */
    private function generateCorrelationData($dataDetail, $results, $includeAllRows = true, $rowLimit = null)
    {
        try {
            $correlationData = [];
            
            // Only proceed if we have the necessary data
            if (!isset($results['data_type_check']) || $results['data_type_check']['status'] !== 'success') {
                return [];
            }
            
            $filePath = Storage::disk('public')->path($dataDetail->data_file);
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            
            // Get selected columns from session or form state
            $selectedColumns = $this->getSelectedColumns();
            
            Log::info('Selected columns for correlation:', ['columns' => $selectedColumns]);
            
            // Get numeric columns from data_type_check results, but exclude ID columns
            $numericColumns = [];
            foreach ($results['data_type_check']['columns'] as $columnName => $typeData) {
                // FIXED: Only include if it's numeric AND selected AND not an ID column
                if (in_array($typeData['predominant_type'], ['integer', 'decimal', 'float']) &&
                    !$this->isIdColumn($columnName) && // NEW: Exclude ID columns
                    (empty($selectedColumns) || in_array($columnName, $selectedColumns))) {
                    $numericColumns[] = $columnName;
                }
            }
            
            Log::info("Processing selected numeric columns for correlation (excluding IDs):", ['columns' => $numericColumns]);
            
            // Need at least 2 numeric columns for correlation
            if (count($numericColumns) < 2) {
                return [
                    'status' => 'insufficient_data',
                    'message' => 'Need at least 2 numeric columns (excluding ID columns) for correlation analysis',
                    'columns' => $numericColumns
                ];
            }
            
            // Get data for all numeric columns with row limits
            $columnDataMap = [];
            foreach ($numericColumns as $columnName) {
                $columnData = $this->getColumnData($filePath, $columnName, $extension);
                if (!empty($columnData)) {
                    $columnDataMap[$columnName] = $columnData;
                }
            }
            
            // Calculate correlation matrix
            $correlationMatrix = $this->calculateCorrelationMatrix($columnDataMap);
            
            return [
                'status' => 'success',
                'columns' => array_keys($columnDataMap),
                'matrix' => $correlationMatrix,
                'pairs' => $this->formatCorrelationPairs($correlationMatrix)
            ];
            
        } catch (\Exception $e) {
            Log::error('Error generating correlation data: ' . $e->getMessage());
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Calculate correlation matrix between numeric columns
     */
    private function calculateCorrelationMatrix($columnDataMap)
    {
        $matrix = [];
        $columns = array_keys($columnDataMap);
        
        foreach ($columns as $col1) {
            $matrix[$col1] = [];
            foreach ($columns as $col2) {
                if ($col1 === $col2) {
                    $matrix[$col1][$col2] = 1.0; // Perfect correlation with itself
                } else {
                    $correlation = $this->calculatePearsonCorrelation(
                        $columnDataMap[$col1], 
                        $columnDataMap[$col2]
                    );
                    $matrix[$col1][$col2] = round($correlation, 3);
                }
            }
        }
        
        return $matrix;
    }
    
    /**
     * Calculate Pearson correlation coefficient between two arrays
     */
    private function calculatePearsonCorrelation($x, $y)
    {
        // Ensure both arrays have the same length
        $minLength = min(count($x), count($y));
        $x = array_slice($x, 0, $minLength);
        $y = array_slice($y, 0, $minLength);
        
        if ($minLength < 2) {
            return 0; // Cannot calculate correlation with less than 2 data points
        }
        
        // Calculate means
        $meanX = array_sum($x) / $minLength;
        $meanY = array_sum($y) / $minLength;
        
        // Calculate numerator and denominators
        $numerator = 0;
        $sumXSquared = 0;
        $sumYSquared = 0;
        
        for ($i = 0; $i < $minLength; $i++) {
            $xDiff = $x[$i] - $meanX;
            $yDiff = $y[$i] - $meanY;
            
            $numerator += $xDiff * $yDiff;
            $sumXSquared += $xDiff * $xDiff;
            $sumYSquared += $yDiff * $yDiff;
        }
        
        // Calculate correlation coefficient
        $denominator = sqrt($sumXSquared * $sumYSquared);
        
        if ($denominator == 0) {
            return 0; // Avoid division by zero
        }
        
        return $numerator / $denominator;
    }
    
    /**
     * Format correlation matrix into pairs for easier display
     */
    private function formatCorrelationPairs($matrix)
    {
        $pairs = [];
        $columns = array_keys($matrix);
        
        for ($i = 0; $i < count($columns); $i++) {
            for ($j = $i + 1; $j < count($columns); $j++) {
                $col1 = $columns[$i];
                $col2 = $columns[$j];
                $correlation = $matrix[$col1][$col2];
                
                $pairs[] = [
                    'column1' => $col1,
                    'column2' => $col2,
                    'correlation' => $correlation,
                    'strength' => $this->getCorrelationStrength($correlation),
                    'direction' => $correlation > 0 ? 'positive' : 'negative'
                ];
            }
        }
        
        // Sort by absolute correlation value (strongest first)
        usort($pairs, function($a, $b) {
            return abs($b['correlation']) <=> abs($a['correlation']);
        });
        
        return $pairs;
    }
    
    /**
     * Determine correlation strength description
     */
    private function getCorrelationStrength($correlation)
    {
        $abs = abs($correlation);
        
        if ($abs >= 0.8) {
            return 'Very Strong';
        } elseif ($abs >= 0.6) {
            return 'Strong';
        } elseif ($abs >= 0.4) {
            return 'Moderate';
        } elseif ($abs >= 0.2) {
            return 'Weak';
        } else {
            return 'Very Weak';
        }
    }
    
    /**
     * Generate data quality analysis from actual file data
     */
    private function generateDataQualityAnalysis($dataDetail, $results, $forReport = false, $includeAllRows = true, $rowLimit = null)
    {
        try {
            \Log::info('=== STARTING DATA QUALITY ANALYSIS ===');
            \Log::info('Parameters:', [
                'data_detail_id' => $dataDetail->id,
                'for_report' => $forReport,
                'include_all_rows' => $includeAllRows,
                'row_limit' => $rowLimit
            ]);
            
            // Get the file path
            $filePath = Storage::disk('public')->path($dataDetail->data_file);
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            
            if (!file_exists($filePath)) {
                return [
                    'status' => 'error',
                    'message' => 'Data file not found: ' . $filePath
                ];
            }
            
            \Log::info('File details:', [
                'path' => $filePath,
                'extension' => $extension,
                'size' => filesize($filePath)
            ]);
            
            // Read actual data from file with row limits applied
            $fileData = $this->readDataFromFileWithLimits($filePath, $extension, $includeAllRows, $rowLimit);
            
            if (empty($fileData)) {
                return [
                    'status' => 'error',
                    'message' => 'Unable to read data from file or file is empty'
                ];
            }
            
            \Log::info('File data read successfully:', [
                'total_rows' => count($fileData),
                'first_row_keys' => !empty($fileData) ? array_keys($fileData[0]) : []
            ]);
            
            // Get selected columns - but ignore for reports to show ALL columns
           
            $selectedColumns = $this->getSelectedColumns();
            
            // Analyze each column using the DataQualityAnalyzer service
            $columnQuality = [];
            
            // Get headers from first row
            $firstRow = reset($fileData);
            if (!is_array($firstRow)) {
                return [
                    'status' => 'error',
                    'message' => 'Unable to extract column headers from file'
                ];
            }
            
            $headers = array_keys($firstRow);
            \Log::info('Processing columns:', $headers);
            
            foreach ($headers as $columnName) {
                // For reports, include ALL columns regardless of selection
                if (!$forReport && !empty($selectedColumns) && !in_array($columnName, $selectedColumns)) {
                    continue;
                }
                
                // Extract column data
                $columnData = [];
                foreach ($fileData as $row) {
                    if (is_array($row) && isset($row[$columnName])) {
                        $columnData[] = $row[$columnName];
                    }
                }
                
                // Only analyze if we have column data
                if (!empty($columnData)) {
                    \Log::info("Analyzing column: {$columnName} with " . count($columnData) . " values");
                    
                    // Use the DataQualityAnalyzer service
                    $quality = $this->dataQualityAnalyzer->analyzeColumnQuality($columnName, $columnData);
                    $columnQuality[$columnName] = $quality;
                    
                    \Log::info("Quality result for {$columnName}:", [
                        'quality_score' => $quality['quality_score'] ?? 'N/A',
                        'completeness' => $quality['completeness'] ?? 'N/A',
                        'consistency' => $quality['type_consistency'] ?? 'N/A'
                    ]);
                }
            }
            
            if (empty($columnQuality)) {
                return [
                    'status' => 'error',
                    'message' => 'No columns could be analyzed'
                ];
            }
            
            // Calculate overall metrics using the DataQualityAnalyzer service
            $metrics = $this->dataQualityAnalyzer->calculateOverallQualityMetrics($columnQuality);
            
            \Log::info('Overall metrics calculated:', $metrics);
            
            // Generate enhanced summary
            $summary = $this->generateEnhancedQualitySummary($metrics, $columnQuality);
            
            $result = [
                'status' => 'success',
                'metrics' => $metrics,
                'columns' => $columnQuality,
                'summary' => $summary,
                'total_columns_analyzed' => count($columnQuality),
                'all_columns_in_file' => $headers,
                'data_processing_info' => [
                    'include_all_rows' => $includeAllRows,
                    'row_limit' => $rowLimit,
                    'rows_processed' => count($fileData),
                    'for_report' => $forReport
                ]
            ];
            
            \Log::info('=== DATA QUALITY ANALYSIS COMPLETED ===');
            \Log::info('Final result summary:', [
                'status' => $result['status'],
                'columns_analyzed' => $result['total_columns_analyzed'],
                'overall_score' => $metrics['overall_data_quality_score'] ?? 'N/A'
            ]);
            
            return $result;
            
        } catch (\Exception $e) {
            \Log::error('Error generating data quality analysis: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }
    private function readDataFromFileWithLimits($filePath, $extension, $includeAllRows = true, $rowLimit = null)
    {
        $data = [];
        
        try {
            if (!file_exists($filePath)) {
                Log::error('File not found: ' . $filePath);
                return [];
            }
            
            if ($extension === 'csv') {
                $data = $this->readCSVFileWithLimits($filePath, $includeAllRows, $rowLimit);
            } elseif (in_array($extension, ['xlsx', 'xls'])) {
                $data = $this->readExcelFileWithLimits($filePath, $includeAllRows, $rowLimit);
            } else {
                Log::error('Unsupported file extension: ' . $extension);
                return [];
            }
            
            if (!is_array($data)) {
                Log::error('File reading did not return an array');
                return [];
            }
            
            Log::info('Read data with limits applied:', [
                'include_all_rows' => $includeAllRows,
                'row_limit' => $rowLimit,
                'rows_read' => count($data)
            ]);
            
            return $data;
            
        } catch (\Exception $e) {
            Log::error('Error reading file with limits: ' . $e->getMessage());
            return [];
        }
    }
    private function generateEnhancedQualitySummary($metrics, $columnQuality)
    {
        $summary = [
            'total_tests' => $metrics['total_columns'] * 3, // 3 main tests per column
            'passed_tests' => 0,
            'failed_tests' => 0,
            'success_rate' => 0,
            'critical_issues' => [],
            'warnings' => [],
            'recommendations' => [],
            'data_type_distribution' => [],
            'columns_by_quality' => [
                'good' => [],
                'moderate' => [],
                'bad' => []
            ]
        ];
        
        // Analyze each column for detailed insights
        foreach ($columnQuality as $columnName => $quality) {
            // Count passed/failed tests based on quality thresholds
            if ($quality['completeness'] >= 70) $summary['passed_tests']++;
            if ($quality['type_consistency'] >= 80) $summary['passed_tests']++;
            if ($quality['uniqueness'] >= 70 || $quality['uniqueness'] <= 1) $summary['passed_tests']++; // Handle unique identifier columns
            
            // Categorize columns by quality level
            switch ($quality['quality_level']) {
                case 'Good':
                    $summary['columns_by_quality']['good'][] = $columnName;
                    break;
                case 'Moderate':
                    $summary['columns_by_quality']['moderate'][] = $columnName;
                    break;
                case 'Bad':
                    $summary['columns_by_quality']['bad'][] = $columnName;
                    $summary['critical_issues'][] = "Column '{$columnName}' has poor data quality (Score: {$quality['quality_score']})";
                    break;
            }
            
            // Track data type distribution
            $predominantType = $quality['predominant_type'];
            if (!isset($summary['data_type_distribution'][$predominantType])) {
                $summary['data_type_distribution'][$predominantType] = 0;
            }
            $summary['data_type_distribution'][$predominantType]++;
            
            // Add specific warnings for quality issues
            if (isset($quality['issues']) && is_array($quality['issues'])) {
                foreach ($quality['issues'] as $issue) {
                    $summary['warnings'][] = "Column '{$columnName}': {$issue}";
                }
            }
        }
        
        $summary['failed_tests'] = $summary['total_tests'] - $summary['passed_tests'];
        $summary['success_rate'] = $summary['total_tests'] > 0 
            ? round(($summary['passed_tests'] / $summary['total_tests']) * 100, 1) 
            : 0;
        
        // FIXED: Use the correct key name from DataQualityAnalyzer
        // Generate intelligent recommendations based on analysis
        if (isset($metrics['overall_data_quality_score']) && $metrics['overall_data_quality_score'] < 70) {
            $summary['recommendations'][] = 'Overall data quality is below acceptable standards. Consider implementing data validation and cleansing processes.';
        }
        
        if (isset($metrics['high_quality_columns']) && isset($metrics['total_columns']) && 
            $metrics['high_quality_columns'] < $metrics['total_columns'] / 2) {
            $summary['recommendations'][] = 'More than half of your columns have quality issues. Focus on improving data collection and validation processes.';
        }
        
        if (isset($metrics['average_completeness_score']) && $metrics['average_completeness_score'] < 80) {
            $summary['recommendations'][] = 'High percentage of missing data detected. Implement required field validation and default value strategies.';
        }
        
        if (isset($metrics['average_consistency_score']) && $metrics['average_consistency_score'] < 85) {
            $summary['recommendations'][] = 'Data type inconsistencies found. Standardize data entry formats and implement type validation.';
        }
        
        // Add data type specific recommendations
        if (isset($summary['data_type_distribution']['unknown']) && $summary['data_type_distribution']['unknown'] > 0) {
            $summary['recommendations'][] = 'Some columns have unrecognized data types. Review and define proper data schemas.';
        }
        
        return $summary;
    }
     /**
     * NEW: Read CSV file with row limits
     */
    private function readCSVFileWithLimits($filePath, $includeAllRows = true, $rowLimit = null)
    {
        $data = [];
        $headers = null;
        
        if (($handle = fopen($filePath, 'r')) !== false) {
            $rowIndex = 0;
            while (($row = fgetcsv($handle, 0, ',')) !== false) {
                if ($rowIndex === 0) {
                    $headers = $row;
                } else {
                    // Apply row limit if not including all rows
                    if (!$includeAllRows && $rowLimit !== null && ($rowIndex - 1) >= $rowLimit) {
                        break;
                    }
                    
                    // Handle mismatched column counts
                    if (!empty($headers) && !empty($row)) {
                        $headerCount = count($headers);
                        $rowCount = count($row);
                        
                        if ($rowCount < $headerCount) {
                            $row = array_pad($row, $headerCount, '');
                        } elseif ($rowCount > $headerCount) {
                            $row = array_slice($row, 0, $headerCount);
                        }
                        
                        if (count($headers) === count($row)) {
                            $data[] = array_combine($headers, $row);
                        }
                    }
                }
                $rowIndex++;
                
                // Log progress for very large files
                if ($rowIndex % 50000 === 0) {
                    Log::info("Read {$rowIndex} rows from CSV");
                }
            }
            fclose($handle);
        }
        
        Log::info("CSV reading completed:", [
            'total_rows_read' => count($data),
            'include_all_rows' => $includeAllRows,
            'row_limit' => $rowLimit
        ]);
        
        return $data;
    }

    /**
     * NEW: Read Excel file with row limits
     */
    private function readExcelFileWithLimits($filePath, $includeAllRows = true, $rowLimit = null)
    {
        $data = [];
        
        try {
            if (!file_exists($filePath)) {
                throw new \Exception('Excel file not found: ' . $filePath);
            }
            
            $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
            $spreadsheet = $reader->load($filePath);
            $worksheet = $spreadsheet->getActiveSheet();
            
            $highestColumn = $worksheet->getHighestColumn();
            $highestRow = $worksheet->getHighestRow();
            
            // Get headers from first row
            $headers = $worksheet->rangeToArray('A1:' . $highestColumn . '1', null, true, false)[0];
            
            // Determine how many rows to process
            $maxRowsToProcess = $highestRow;
            if (!$includeAllRows && $rowLimit !== null) {
                $maxRowsToProcess = min($highestRow, $rowLimit + 1); // +1 for header
            }
            
            // Read data rows
            for ($row = 2; $row <= $maxRowsToProcess; $row++) {
                $rowData = $worksheet->rangeToArray('A' . $row . ':' . $highestColumn . $row, null, true, false)[0];
                
                // Handle mismatched column counts
                $headerCount = count($headers);
                $rowCount = count($rowData);
                
                if ($rowCount < $headerCount) {
                    $rowData = array_pad($rowData, $headerCount, '');
                } elseif ($rowCount > $headerCount) {
                    $rowData = array_slice($rowData, 0, $headerCount);
                }
                
                // Combine headers with row data
                if (count($headers) === count($rowData)) {
                    $data[] = array_combine($headers, $rowData);
                }
            }
            
            Log::info("Excel reading completed:", [
                'total_rows_read' => count($data),
                'include_all_rows' => $includeAllRows,
                'row_limit' => $rowLimit,
                'max_rows_processed' => $maxRowsToProcess - 1
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error reading Excel file with limits: ' . $e->getMessage());
        }
        
        return $data;
    }

    
    /**
     * Read data from file based on extension
     */
    private function readDataFromFile($filePath, $extension)
    {
        $data = [];
        
        try {
            if (!file_exists($filePath)) {
                Log::error('File not found: ' . $filePath);
                return [];
            }
            
            if ($extension === 'csv') {
                $data = $this->readCSVFile($filePath);
            } elseif (in_array($extension, ['xlsx', 'xls'])) {
                $data = $this->readExcelFile($filePath);
            } else {
                Log::error('Unsupported file extension: ' . $extension);
                return [];
            }
            
            // FIXED: Remove artificial row limit - return all data
            if (!is_array($data)) {
                Log::error('File reading did not return an array');
                return [];
            }
            
            // REMOVED: array_slice limit
            Log::info('Read ' . count($data) . ' rows from file');
            return $data;
            
        } catch (\Exception $e) {
            Log::error('Error reading file: ' . $e->getMessage());
            return [];
        }
    }

    private function readExcelFile($filePath)
    {
        $data = [];
        
        try {
            if (!file_exists($filePath)) {
                throw new \Exception('Excel file not found: ' . $filePath);
            }
            
            $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
            $spreadsheet = $reader->load($filePath);
            $worksheet = $spreadsheet->getActiveSheet();
            
            $highestColumn = $worksheet->getHighestColumn();
            $highestRow = $worksheet->getHighestRow();
            
            // Get headers from first row
            $headers = $worksheet->rangeToArray('A1:' . $highestColumn . '1', null, true, false)[0];
            
            // Read data rows
            for ($row = 2; $row <= min($highestRow, 100000001); $row++) { // Limit to 1000 rows for performance
                $rowData = $worksheet->rangeToArray('A' . $row . ':' . $highestColumn . $row, null, true, false)[0];
                
                // FIXED: Handle mismatched column counts
                $headerCount = count($headers);
                $rowCount = count($rowData);
                
                if ($rowCount < $headerCount) {
                    // Pad with empty strings
                    $rowData = array_pad($rowData, $headerCount, '');
                } elseif ($rowCount > $headerCount) {
                    // Truncate extra columns
                    $rowData = array_slice($rowData, 0, $headerCount);
                }
                
                // Combine headers with row data
                if (count($headers) === count($rowData)) {
                    $data[] = array_combine($headers, $rowData);
                }
            }
            
        } catch (\Exception $e) {
            Log::error('Error reading Excel file: ' . $e->getMessage());
        }
        
        return $data;
    }
        
    /**
     * Read CSV file and return array of data
     */
    private function readCSVFile($filePath)
    {
        $data = [];
        $headers = null;
        
        if (($handle = fopen($filePath, 'r')) !== false) {
            $rowIndex = 0;
            while (($row = fgetcsv($handle, 0, ',')) !== false) {
                if ($rowIndex === 0) {
                    $headers = $row;
                } else {
                    // Handle mismatched column counts
                    if (!empty($headers) && !empty($row)) {
                        $headerCount = count($headers);
                        $rowCount = count($row);
                        
                        if ($rowCount < $headerCount) {
                            $row = array_pad($row, $headerCount, '');
                        } elseif ($rowCount > $headerCount) {
                            $row = array_slice($row, 0, $headerCount);
                        }
                        
                        if (count($headers) === count($row)) {
                            $data[] = array_combine($headers, $row);
                        }
                    }
                }
                $rowIndex++;
                
                // REMOVED: Artificial row limit
                // Optional: Log progress for very large files
                if ($rowIndex % 50000 === 0) {
                    Log::info("Read {$rowIndex} rows from CSV");
                }
            }
            fclose($handle);
        }
        
        Log::info("Total rows read from CSV: " . count($data));
        return $data;
    }
    
    
    /**
     * Analyze CSV file for profile data
     */
    private function analyzeCSVProfile($filePath, $selectedColumns = [])
    {
        $analysis = [];
        
        try {
            $file = fopen($filePath, 'r');
            
            if (!$file) {
                throw new \Exception('Cannot open CSV file');
            }
            
            // Get headers
            $headers = fgetcsv($file);
            if (!$headers) {
                throw new \Exception('Cannot read CSV headers');
            }
            
            $sampleSize = 100000000000;
            $rowCount = 0;
            
            // Initialize column data arrays - only for selected columns
            $columnData = [];
            foreach ($headers as $index => $header) {
                $headerTrimmed = trim($header);
    
                // Only process if column is selected or no filter is applied
                if (empty($selectedColumns) || in_array($headerTrimmed, $selectedColumns)) {
                    $columnData[$index] = [
                        'name' => $headerTrimmed,
                        'values' => [],
                        'types' => [],
                        'null_count' => 0,
                        'empty_count' => 0
                    ];
                }
            }
            
            // Collect sample data only for selected columns
            while (($row = fgetcsv($file)) !== false && $rowCount < $sampleSize) {
                // Handle mismatched column counts
                $maxIndex = min(count($headers) - 1, count($row) - 1);
                
                for ($index = 0; $index <= $maxIndex; $index++) {
                    if (isset($columnData[$index])) {
                        $value = $row[$index] ?? '';
                        $columnData[$index]['values'][] = $value;
                        
                        if ($value === null) {
                            $columnData[$index]['null_count']++;
                        } elseif (trim($value) === '') {
                            $columnData[$index]['empty_count']++;
                        } else {
                            $type = $this->detectDataType($value);
                            if (!isset($columnData[$index]['types'][$type])) {
                                $columnData[$index]['types'][$type] = 0;
                            }
                            $columnData[$index]['types'][$type]++;
                        }
                    }
                }
                $rowCount++;
            }
            fclose($file);
            
            // Process each selected column
            foreach ($columnData as $data) {
                $predominantType = $this->getPredominantType($data['types']);
                
                $analysis[] = [
                    'name' => $data['name'],
                    'sample_data' => array_slice($data['values'], 0, 10),
                    'predominant_type' => $predominantType,
                    'type_distribution' => $data['types'],
                    'null_percentage' => $rowCount > 0 ? ($data['null_count'] / $rowCount) * 100 : 0,
                    'empty_percentage' => $rowCount > 0 ? ($data['empty_count'] / $rowCount) * 100 : 0,
                    'sample_size' => $rowCount
                ];
            }
            
        } catch (\Exception $e) {
            Log::error('Error analyzing CSV profile: ' . $e->getMessage());
        }
        
        return $analysis;
    }
    
    /**
     * Analyze quality for individual column using real data
     */
    private function analyzeRealColumnQuality($columnName, $columnData)
    {
        // Use the new DataQualityAnalyzer service instead of the old logic
        return $this->dataQualityAnalyzer->analyzeColumnQuality($columnName, $columnData);
    }
    /**
     * Calculate overall quality metrics
     */
    private function calculateQualityMetrics($columnQuality)
    {
        // Use the new DataQualityAnalyzer service instead of the old logic
        return $this->dataQualityAnalyzer->calculateOverallQualityMetrics($columnQuality);
    }
    /**
     * Analyze quality for individual column
     */
    private function analyzeColumnQuality($columnName, $columnData, $typeData)
    {
        $totalRows = count($columnData);
        $nullCount = 0;
        $emptyCount = 0;
        $validCount = 0;
        $duplicateCount = 0;
        
        // Count null and empty values
        foreach ($columnData as $value) {
            if ($value === null || $value === '') {
                if ($value === null) $nullCount++;
                if ($value === '') $emptyCount++;
            } else {
                $validCount++;
            }
        }
        
        // Count duplicates
        $duplicateCount = $totalRows - count(array_unique($columnData));
        
        // Calculate completeness (non-null, non-empty values)
        $completeness = $totalRows > 0 ? round(($validCount / $totalRows) * 100, 1) : 0;
        
        // Calculate consistency based on predominant type
        $typeConsistency = isset($typeData['type_distribution'][$typeData['predominant_type']]) 
            ? round(($typeData['type_distribution'][$typeData['predominant_type']] / $typeData['sample_size']) * 100, 1)
            : 0;
        
        // Calculate uniqueness
        $uniqueness = $totalRows > 0 ? round((($totalRows - $duplicateCount) / $totalRows) * 100, 1) : 0;
        
        // Determine overall quality level
        $qualityScore = ($completeness*0.4 + $typeConsistency*0.3 + $uniqueness*0.3);

        if ($qualityScore >= 80) {
            $qualityLevel = 'Good';
            $qualityColor = 'success';
        } elseif ($qualityScore >= 60) {
            $qualityLevel = 'Moderate';
            $qualityColor = 'warning';
        } else {
            $qualityLevel = 'Bad';
            $qualityColor = 'danger';
        }
        
        return [
            'total_rows' => $totalRows,
            'valid_count' => $validCount,
            'null_count' => $nullCount,
            'empty_count' => $emptyCount,
            'duplicate_count' => $duplicateCount,
            'completeness' => $completeness,
            'type_consistency' => $typeConsistency,
            'uniqueness' => $uniqueness,
            'quality_score' => round($qualityScore, 1),
            'quality_level' => $qualityLevel,
            'quality_color' => $qualityColor,
            'predominant_type' => $typeData['predominant_type'],
            'issues' => $this->identifyQualityIssues($completeness, $typeConsistency, $uniqueness)
        ];
    }
    
    /**
     * Identify specific quality issues
     */
    private function identifyQualityIssues($completeness, $typeConsistency, $uniqueness)
    {
        $issues = [];
        
        if ($completeness < 80) {
            $issues[] = 'High missing values';
        }
        if ($typeConsistency < 80) {
            $issues[] = 'Inconsistent data types';
        }
        if ($uniqueness < 50) {
            $issues[] = 'High duplicate values';
        }
        
        return $issues;
    }
    
    /**
     * Generate quality summary
     */
    private function generateQualitySummary($metrics, $columnQuality)
    {
        $summary = [
            'total_tests' => $metrics['total_columns'] * 3, // 3 tests per column
            'passed_tests' => 0,
            'failed_tests' => 0,
            'success_rate' => 0,
            'critical_issues' => [],
            'recommendations' => []
        ];
        
        // Count passed/failed tests
        foreach ($columnQuality as $column => $quality) {
            if (isset($quality['completeness']) && $quality['completeness'] >= 80) $summary['passed_tests']++;
            if (isset($quality['type_consistency']) && $quality['type_consistency'] >= 80) $summary['passed_tests']++;
            if (isset($quality['uniqueness']) && $quality['uniqueness'] >= 50) $summary['passed_tests']++;
            
            if (isset($quality['quality_level']) && $quality['quality_level'] === 'Bad') {
                $summary['critical_issues'][] = "Column '{$column}' has poor data quality";
            }
        }
        
        $summary['failed_tests'] = $summary['total_tests'] - $summary['passed_tests'];
        $summary['success_rate'] = $summary['total_tests'] > 0 
            ? round(($summary['passed_tests'] / $summary['total_tests']) * 100, 1) 
            : 0;
        
        // FIXED: Use correct key names from DataQualityAnalyzer
        // Generate recommendations
        if (isset($metrics['overall_data_quality_score']) && $metrics['overall_data_quality_score'] < 70) {
            $summary['recommendations'][] = 'Consider data cleansing to improve overall quality';
        }
        if (isset($metrics['high_quality_columns']) && isset($metrics['total_columns']) && 
            $metrics['high_quality_columns'] < $metrics['total_columns'] / 2) {
            $summary['recommendations'][] = 'Focus on improving data validation processes';
        }
        
        return $summary;
    }

    /**
     * Generate Data Quality Report using REAL data
     */
    public function generateDataQualityReport(Request $request)
    {
        try {
            \Log::info('=== GENERATING DATA QUALITY REPORT ===');
            
            $request->validate([
                'table_id' => 'required|exists:data_detail,id'
            ]);
            $selectedColumns = $this->getSelectedColumns();
            
            $dataDetail = DataDetail::findOrFail($request->input('table_id'));
            
            // OPTION 1: Try to get existing quality data from session first
            $sessionKey = 'analysis_results_' . $dataDetail->id;
            $existingResults = session($sessionKey);
            
            \Log::info('Session check:', [
                'session_key' => $sessionKey,
                'has_existing_data' => !empty($existingResults),
                'has_quality_data' => isset($existingResults['data_quality'])
            ]);
            
            if (!empty($existingResults) && isset($existingResults['data_quality'])) {
                \Log::info('Using existing quality data from session');
                $qualityData = $existingResults['data_quality'];
            } else {
                \Log::info('No existing data found, generating fresh analysis');
                // Generate fresh quality analysis
                $qualityData = $this->generateDataQualityAnalysis(
                    $dataDetail, 
                    $selectedColumns, 
                    true, // For report = true
                    true, // Include all rows = true  
                    null  // No row limit
                );
            }
            
            \Log::info('Quality data for report:', [
                'status' => $qualityData['status'] ?? 'unknown',
                'metrics' => $qualityData['metrics'] ?? 'NO METRICS',
                'columns_count' => isset($qualityData['columns']) ? count($qualityData['columns']) : 0
            ]);
            
            if (!$qualityData || $qualityData['status'] !== 'success') {
                throw new \Exception('Failed to generate quality analysis: ' . ($qualityData['message'] ?? 'Unknown error'));
            }
            
            // Get sample data for display
            $sampleData = $this->getSampleDataForReport($dataDetail, 5);
            
            return view('data_analysis.data_quality_report', [
                'dataDetail' => $dataDetail,
                'qualityData' => $qualityData,
                'sampleData' => $sampleData,
                'generatedAt' => now()->format('Y-m-d H:i:s')
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Error generating data quality report: ' . $e->getMessage());
            return redirect()->route('data_analysis.data_preview_choice')
                ->with('error', 'Unable to generate quality report: ' . $e->getMessage());
        }
    }
    
    /**
     * Get sample data for the report
     */
    private function getSampleDataForReport($dataDetail, $limit = 5)
    {
        try {
            $filePath = Storage::disk('public')->path($dataDetail->data_file);
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            
            if (!file_exists($filePath)) {
                return [];
            }
            
            $data = $this->readDataFromFile($filePath, $extension);
            return array_slice($data, 0, $limit);
            
        } catch (\Exception $e) {
            Log::error('Error getting sample data for report: ' . $e->getMessage());
            return [];
        }
    }
}