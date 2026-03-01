<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class FileAnalysisService
{
    /**
     * Analyze a file to extract metadata
     *
     * @param string $filePath The storage path to the file
     * @return string Analysis summary
     */
    public function analyzeFile($filePath)
    {
        try {
            Log::info('Starting file analysis', ['filePath' => $filePath]);
            
            if (empty($filePath)) {
                Log::warning('Empty file path provided');
                return 'No file available for analysis.';
            }
            
            // Check if file exists in different storage locations
            $exists = Storage::exists($filePath);
            $existsPublic = Storage::disk('public')->exists($filePath);
            
            Log::info('File existence check', [
                'default_disk' => $exists, 
                'public_disk' => $existsPublic,
                'path' => $filePath
            ]);
            
            if (!$exists && !$existsPublic) {
                return 'File not found at the specified path.';
            }
            
            // Determine which disk to use
            $disk = $exists ? null : 'public';
            
            // Get the full path
            $fullPath = $disk ? Storage::disk($disk)->path($filePath) : Storage::path($filePath);
            
            Log::info('Using full path', ['fullPath' => $fullPath]);
            
            if (!file_exists($fullPath)) {
                Log::warning('File does not exist at full path', ['fullPath' => $fullPath]);
                return 'File not found at full path.';
            }
            
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            $fileSize = round(filesize($fullPath) / 1024, 2); // KB
            
            Log::info('File details', ['extension' => $extension, 'size' => $fileSize . 'KB']);
            
            switch ($extension) {
                case 'xlsx':
                case 'xls':
                    return $this->analyzeExcelFile($fullPath, $extension, $fileSize);
                case 'csv':
                    return $this->analyzeCsvFile($fullPath, $fileSize);
                case 'pdf':
                    return "This is a PDF document ({$fileSize}KB). The table type is PDF.";
                case 'doc':
                case 'docx':
                    return "This is a Word document ({$fileSize}KB). The table type is " . strtoupper($extension) . ".";
                default:
                    return "This file type ($extension) contains unstructured data. File size: {$fileSize}KB.";
            }
        } catch (\Exception $e) {
            Log::error('Error analyzing file', [
                'file' => $filePath, 
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 'Error analyzing file: ' . $e->getMessage();
        }
    }

    /**
     * Analyze Excel files
     */
    private function analyzeExcelFile($filePath, $extension, $fileSize)
    {
        try {
            Log::info('Analyzing Excel file', ['path' => $filePath]);
            
            // For Excel files without PhpSpreadsheet, use ZipArchive to extract and analyze the XML
            if ($extension == 'xlsx' && class_exists('ZipArchive')) {
                return $this->analyzeXlsxWithZip($filePath, $fileSize);
            }
            
            // Fallback for XLS files or if ZIP analysis fails
            return "This is an Excel file ({$fileSize}KB). The table type is " . strtoupper($extension) . ".";
        } catch (\Exception $e) {
            Log::error('Excel analysis error', ['error' => $e->getMessage()]);
            return "This is an Excel file ({$fileSize}KB). Unable to analyze structure: " . $e->getMessage();
        }
    }
    
    /**
     * Analyze XLSX files using ZipArchive
     */
    private function analyzeXlsxWithZip($filePath, $fileSize)
    {
        try {
            // Create a temporary directory
            $tempDir = sys_get_temp_dir() . '/excel_' . uniqid();
            mkdir($tempDir);
            
            Log::info('Created temp dir for XLSX extraction', ['dir' => $tempDir]);
            
            // Extract the XLSX file (it's a ZIP archive)
            $zip = new \ZipArchive();
            if ($zip->open($filePath) === true) {
                $zip->extractTo($tempDir);
                $zip->close();
                
                Log::info('Successfully extracted XLSX file');
                
                // Try to read the workbook.xml file
                $sheetData = $tempDir . '/xl/worksheets/sheet1.xml';
                if (file_exists($sheetData)) {
                    $xml = simplexml_load_file($sheetData);
                    
                    Log::info('Successfully loaded sheet1.xml');
                    
                    // Count rows (this is a simple approach)
                    $rows = $xml->sheetData->row;
                    $rowCount = count($rows);
                    
                    // Estimate columns by looking at the first few rows
                    $maxColumn = 0;
                    $rowsToCheck = min(10, $rowCount); // Check up to 10 rows
                    
                    for ($i = 0; $i < $rowsToCheck; $i++) {
                        if (isset($rows[$i])) {
                            $cellCount = count($rows[$i]->c);
                            if ($cellCount > $maxColumn) {
                                $maxColumn = $cellCount;
                            }
                        }
                    }
                    
                    Log::info('Analysis complete', ['columns' => $maxColumn, 'rows' => $rowCount]);
                    
                    // Clean up
                    $this->removeDirectory($tempDir);
                    
                    return "This table contains approximately {$maxColumn} columns with " . ($rowCount - 1) . " records. The table type is XLSX.";
                } else {
                    Log::warning('sheet1.xml not found', ['dir' => $tempDir]);
                }
            } else {
                Log::warning('Failed to open XLSX as zip', ['path' => $filePath]);
            }
            
            // Clean up
            $this->removeDirectory($tempDir);
            
            return "This is an Excel file ({$fileSize}KB). The table type is XLSX.";
        } catch (\Exception $e) {
            Log::error('XLSX analysis error', ['error' => $e->getMessage()]);
            return "This is an Excel file ({$fileSize}KB). Unable to analyze structure: " . $e->getMessage();
        }
    }

    /**
     * Analyze CSV files
     */
    private function analyzeCsvFile($filePath, $fileSize)
    {
        try {
            Log::info('Analyzing CSV file', ['path' => $filePath]);
            
            $file = fopen($filePath, 'r');
            if (!$file) {
                Log::warning('Failed to open CSV file');
                return "This is a CSV file ({$fileSize}KB). Unable to open for analysis.";
            }
            
            // Get headers
            $headers = fgetcsv($file);
            $columnCount = count($headers);
            
            // Count rows
            $rowCount = 0;
            while (fgetcsv($file) !== false) {
                $rowCount++;
            }
            
            fclose($file);
            
            Log::info('CSV analysis complete', ['columns' => $columnCount, 'rows' => $rowCount]);
            
            return "This table contains {$columnCount} columns with {$rowCount} records. The table type is CSV.";
        } catch (\Exception $e) {
            Log::error('CSV analysis error', ['error' => $e->getMessage()]);
            return "This is a CSV file ({$fileSize}KB). Unable to analyze structure: " . $e->getMessage();
        }
    }
    
    /**
     * Helper function to remove directory and its contents
     */
    private function removeDirectory($dir) {
        if (is_dir($dir)) {
            $objects = scandir($dir);
            foreach ($objects as $object) {
                if ($object != "." && $object != "..") {
                    if (is_dir($dir."/".$object)) {
                        $this->removeDirectory($dir."/".$object);
                    } else {
                        @unlink($dir."/".$object);
                    }
                }
            }
            @rmdir($dir);
        }
    }
}