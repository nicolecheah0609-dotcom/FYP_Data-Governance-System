<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ColumnAnalysisService
{
    // Sensitivity patterns to check in column names
    private $sensitivityPatterns = [
        'high' => [
            'ssn', 'social_security', 'password', 'credit_card', 'card_number',
            'account_number', 'passport', 'secret', 'token', 'key', 'salary',
            'income', 'medical', 'health', 'insurance_id', 'bank', 'birth', 'dob',
            'address', 'phone', 'mobile', 'email', 'crypto', 'private_key', 'wallet'
        ],
        'medium' => [
            'name', 'first_name', 'last_name', 'gender', 'age', 'zip', 'postal',
            'country', 'city', 'state', 'ip_address', 'device', 'browser', 'username',
            'user_id', 'customer_id', 'order_id', 'transaction_id' 
        ],
        'low' => [
            'id', 'date', 'created_at', 'updated_at', 'status', 'type', 'category',
            'description', 'comment', 'title', 'color', 'size', 'count', 'total',
            'quantity', 'price', 'amount', 'currency'
        ]
    ];

    // Regular expressions for more precise data type and class detection
    private $regexPatterns = [
        'email' => '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/',
        'url' => '/^(https?:\/\/(?:www\.|(?!www))[a-zA-Z0-9][a-zA-Z0-9-]+[a-zA-Z0-9]\.[^\s]{2,}|www\.[a-zA-Z0-9][a-zA-Z0-9-]+[a-zA-Z0-9]\.[^\s]{2,}|https?:\/\/[a-zA-Z0-9]+\.[^\s]{2,}|[a-zA-Z0-9]+\.[^\s]{2,})$/i',
        'phone' => '/^\+?\d{1,4}?[-.\s]?\(?\d{1,4}?\)?[-.\s]?\d{1,4}[-.\s]?\d{1,9}$/', // Basic international phone
        'uuid' => '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
        'ip_v4' => '/^((25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)$/',
        'ip_v6' => '/^(([0-9a-fA-F]{1,4}:){7,7}[0-9a-fA-F]{1,4}|([0-9a-fA-F]{1,4}:){1,7}:|([0-9a-fA-F]{1,4}:){1,6}:[0-9a-fA-F]{1,4}|([0-9a-fA-F]{1,4}:){1,5}(:[0-9a-fA-F]{1,4}){1,2}|([0-9a-fA-F]{1,4}:){1,4}(:[0-9a-fA-F]{1,4}){1,3}|([0-9a-fA-F]{1,4}:){1,3}(:[0-9a-fA-F]{1,4}){1,4}|([0-9a-fA-F]{1,4}:){1,2}(:[0-9a-fA-F]{1,4}){1,5}|[0-9a-fA-F]{1,4}:((:[0-9a-fA-F]{1,4}){1,6})|:((:[0-9a-fA-F]{1,4}){1,7}|:)|fe80:(:[0-9a-fA-F]{0,4}){0,4}%[0-9a-zA-F]{1,}|::(ffff(:0{1,4}){0,1}:){0,1}((25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)|([0-9a-fA-F]{1,4}:){1,4}:((25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?))$/i',
        'json_start' => '/^\s*\{/',
        'xml_start' => '/^\s*</',
    ];

    /**
     * Analyze column data to determine appropriate classifications
     *
     * @param string $columnName The name of the column
     * @param array $sampleValues Array of sample data values from the column
     * @param int $totalRows Total number of rows in the dataset (or sample size if full count is unknown)
     * @return object Column analysis results
     */
    public function analyzeColumn($columnName, array $sampleValues, $totalRows)
    {
        try {
            // Detect data type
            $dataType = $this->detectDataType($sampleValues);

            // Filter out null and empty values for more accurate statistics and profiling
            $filteredValues = array_filter($sampleValues, function ($value) {
                return $value !== null && $value !== '';
            });

            // Determine data class
            $dataClass = $this->determineDataClass($dataType, $filteredValues, $columnName);

            // Detect sensitivity level based on column name and data type, and potentially data class
            $sensitivityLevel = $this->detectSensitivityLevel($columnName, $dataType, $dataClass);

            // Determine profile type based on distribution and patterns in data
            $profile = $this->determineProfile($filteredValues, $dataType, $dataClass);

            // Null and empty analysis
            $nullCount = count(array_filter($sampleValues, function ($value) {
                return $value === null;
            }));

            $emptyCount = count(array_filter($sampleValues, function ($value) {
                return $value === '';
            }));

            $uniqueValuesCount = count(array_unique($filteredValues));
            $nonNullEmptyCount = count($filteredValues); // Number of values that are not null or empty

            // Calculate additional statistics
            $min = null;
            $max = null;
            $average = null;
            $median = null;
            $min_length = null;
            $max_length = null;
            $avg_length = null;

            if (in_array($dataType, ['integer', 'float']) && $nonNullEmptyCount > 0) {
                $numericValues = array_map('floatval', $filteredValues);
                $min = min($numericValues);
                $max = max($numericValues);
                $average = array_sum($numericValues) / $nonNullEmptyCount;

                // Simple median for small samples
                sort($numericValues);
                $mid = floor($nonNullEmptyCount / 2);
                $median = ($nonNullEmptyCount % 2 === 0) ? 
                    ($numericValues[$mid - 1] + $numericValues[$mid]) / 2 : 
                    $numericValues[$mid];
            } elseif ($dataType === 'string' && $nonNullEmptyCount > 0) {
                $stringLengths = array_map('mb_strlen', $filteredValues);
                $min_length = min($stringLengths);
                $max_length = max($stringLengths);
                $avg_length = array_sum($stringLengths) / $nonNullEmptyCount;
            }

            return (object)[
                'name' => $columnName,
                'data_type' => $dataType, // Raw PHP type
                'defined_type' => $this->getPrettyTypeName($dataType), // User-friendly type
                'data_class' => $dataClass, // More specific semantic type
                'sensitivity_level' => $sensitivityLevel,
                'profile' => $profile,
                'stats' => [
                    'sample_size' => count($sampleValues),
                    'total_rows_estimated' => $totalRows,
                    'null_count' => $nullCount,
                    'empty_count' => $emptyCount,
                    'null_percentage' => (count($sampleValues) > 0) ? ($nullCount / count($sampleValues)) * 100 : 0,
                    'empty_percentage' => (count($sampleValues) > 0) ? ($emptyCount / count($sampleValues)) * 100 : 0,
                    'unique_count' => $uniqueValuesCount,
                    'uniqueness_ratio' => ($nonNullEmptyCount > 0) ? $uniqueValuesCount / $nonNullEmptyCount : 0,
                    'min' => $min,
                    'max' => $max,
                    'average' => $average,
                    'median' => $median,
                    'min_length' => $min_length,
                    'max_length' => $max_length,
                    'avg_length' => $avg_length,
                    'most_frequent_values' => $this->getMostFrequentValues($filteredValues),
                ]
            ];
        } catch (\Exception $e) {
            Log::error("Error analyzing column '{$columnName}': " . $e->getMessage());
            
            // Return default analysis on error
            return (object)[
                'name' => $columnName,
                'data_type' => 'string',
                'defined_type' => 'String',
                'data_class' => 'Unknown',
                'sensitivity_level' => 'low',
                'profile' => 'Unknown',
                'stats' => [
                    'sample_size' => count($sampleValues),
                    'total_rows_estimated' => $totalRows,
                    'null_count' => 0,
                    'empty_count' => 0,
                    'null_percentage' => 0,
                    'empty_percentage' => 0,
                    'unique_count' => 0,
                    'uniqueness_ratio' => 0,
                    'min' => null,
                    'max' => null,
                    'average' => null,
                    'median' => null,
                    'min_length' => null,
                    'max_length' => null,
                    'avg_length' => null,
                    'most_frequent_values' => [],
                ]
            ];
        }
    }

    /**
     * Detect the predominant data type from sample values.
     * Improved to handle more robust numeric and datetime detection.
     */
    private function detectDataType(array $values): string
    {
        $typeCount = [
            'integer' => 0,
            'float' => 0,
            'datetime' => 0,
            'boolean' => 0,
            'string' => 0,
            'null' => 0
        ];

        foreach ($values as $value) {
            if ($value === null) {
                $typeCount['null']++;
                continue;
            }
            if ($value === '') {
                $typeCount['string']++;
                continue;
            }

            // Numeric check (more careful with locale)
            if (is_numeric($value)) {
                if (filter_var($value, FILTER_VALIDATE_INT) !== false) {
                    $typeCount['integer']++;
                } elseif (filter_var($value, FILTER_VALIDATE_FLOAT) !== false) {
                    $typeCount['float']++;
                } else {
                    $typeCount['string']++;
                }
            } elseif (is_bool($value) || preg_match('/^(true|false|yes|no|t|f|y|n|0|1)$/i', $value)) {
                $typeCount['boolean']++;
            } elseif ($this->isDatetime($value)) {
                $typeCount['datetime']++;
            } else {
                $typeCount['string']++;
            }
        }

        // Remove 'null' from consideration for predominant type
        unset($typeCount['null']);

        // Find the predominant type based on non-null/empty counts
        arsort($typeCount);

        // If all are null/empty, default to string
        if (array_sum($typeCount) === 0) {
            return 'string';
        }

        return key($typeCount);
    }

    /**
     * Check if a value appears to be a datetime more robustly.
     * Uses DateTime::createFromFormat for better validation.
     */
    private function isDatetime($value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        // Common date formats (extend as needed)
        $formats = [
            'Y-m-d H:i:s', // 2023-01-15 14:30:00
            'Y-m-d',       // 2023-01-15
            'm/d/Y H:i:s', // 01/15/2023 14:30:00
            'm/d/Y',       // 01/15/2023
            'd-m-Y H:i:s', // 15-01-2023 14:30:00
            'd-m-Y',       // 15-01-2023
            DATE_ISO8601,  // ISO 8601
            'c',           // ISO 8601 with timezone
            'Y-m-d\TH:i:sP', // Timezone-aware dates
        ];

        foreach ($formats as $format) {
            $d = \DateTime::createFromFormat($format, $value);
            if ($d && $d->format($format) === $value) {
                return true;
            }
        }
        return false;
    }

    /**
     * Determine the sensitivity level of the column.
     * Considers data class in addition to column name.
     */
    private function detectSensitivityLevel($columnName, $dataType, $dataClass): string
    {
        $cleanColumnName = strtolower(str_replace(['_', '-'], '', $columnName));

        // Check for high sensitivity patterns in column name
        foreach ($this->sensitivityPatterns['high'] as $pattern) {
            if (strpos($cleanColumnName, $pattern) !== false) {
                return 'high';
            }
        }
        
        // Check for high sensitivity based on detected data class
        if (in_array($dataClass, ['Email', 'PassportNumber', 'SSN', 'CreditCardNumber', 'PhoneNumber', 'BankAccountNumber'])) {
            return 'high';
        }

        // Check for medium sensitivity patterns in column name
        foreach ($this->sensitivityPatterns['medium'] as $pattern) {
            if (strpos($cleanColumnName, $pattern) !== false) {
                return 'medium';
            }
        }
        
        // Check for medium sensitivity based on detected data class
        if (in_array($dataClass, ['Name', 'Address', 'IPAddress', 'Geolocation', 'BirthDate', 'Gender'])) {
            return 'medium';
        }

        // For numerical data, be more nuanced
        if (in_array($dataType, ['integer', 'float'])) {
            if (!in_array($cleanColumnName, ['id', 'count', 'total', 'qty', 'quantity', 'price', 'amount', 'ratio', 'value'])) {
                if (strpos($cleanColumnName, 'id') !== false || strpos($cleanColumnName, 'num') !== false) {
                     return 'medium';
                }
            }
        }

        // Default to low sensitivity
        return 'low';
    }

    /**
     * Determine the profile type based on data patterns.
     * Incorporates data class for more granular profiling.
     */
    private function determineProfile(array $filteredValues, $dataType, $dataClass): string
    {
        if (empty($filteredValues)) {
            return 'Empty';
        }

        $uniqueCount = count(array_unique($filteredValues));
        $totalCount = count($filteredValues);
        $uniquenessRatio = $uniqueCount / $totalCount;

        // More refined profiling based on data type and class
        switch ($dataType) {
            case 'integer':
            case 'float':
                if ($uniquenessRatio >= 0.95 && $uniqueCount > 100) {
                    return 'Continuous';
                } elseif ($uniquenessRatio >= 0.5 || $uniqueCount > 50) {
                    return 'Discrete Numeric';
                } else {
                    return 'Categorical Numeric';
                }
            case 'datetime':
                return 'Temporal';
            case 'boolean':
                return 'Binary/Boolean';
            case 'string':
                // Use data class to refine string profiles
                if (in_array($dataClass, ['Email', 'URL', 'PhoneNumber', 'UUID', 'IPAddress'])) {
                    return 'Identifier/Specific Format';
                } elseif ($dataClass === 'Structured Text') {
                    return 'Structured Text';
                } elseif ($uniquenessRatio >= 0.95 && $uniqueCount > 100) {
                    return 'Free Text/Unique Identifier';
                } elseif ($uniquenessRatio >= 0.5) {
                    return 'Descriptive/Semi-Categorical';
                } else {
                    return 'Categorical String';
                }
            default:
                return 'Unknown/Other';
        }
    }

    /**
     * Determine the data class more precisely using regex and validation.
     */
    private function determineDataClass($dataType, array $values, $columnName): string
    {
        if (empty($values)) {
            return 'Unknown';
        }

        // Prioritize specific classifications for strings
        if ($dataType === 'string') {
            $stringClass = $this->classifyStringType($values, $columnName);
            if ($stringClass !== 'String') {
                return $stringClass;
            }
        }

        // General data class based on detected type
        switch ($dataType) {
            case 'integer':
                $uniqueValues = count(array_unique($values));
                if ($uniqueValues <= 50 && $uniqueValues > 1 && $uniqueValues / count($values) < 0.5) {
                    return 'CategoryID/DiscreteInteger';
                }
                return 'Integer';

            case 'float':
                return 'Float';

            case 'datetime':
                return 'DateTime';

            case 'boolean':
                return 'Boolean';

            case 'string':
                return 'String';

            default:
                return ucfirst($dataType);
        }
    }

    /**
     * Classify the string type more precisely based on patterns and validation.
     * Uses a majority rule for classification confidence.
     */
    private function classifyStringType(array $values, $columnName): string
    {
        $sampleSize = count($values);
        if ($sampleSize === 0) {
            return 'String';
        }

        $threshold = 0.8; // 80% confidence for classification

        $counts = [
            'Email' => 0,
            'URL' => 0,
            'PhoneNumber' => 0,
            'UUID' => 0,
            'IPAddress' => 0,
            'Structured Text' => 0,
            'Text' => 0
        ];

        foreach ($values as $value) {
            if (!is_string($value)) {
                continue;
            }

            if (preg_match($this->regexPatterns['email'], $value)) {
                $counts['Email']++;
            }
            if (preg_match($this->regexPatterns['url'], $value)) {
                $counts['URL']++;
            }
            if (preg_match($this->regexPatterns['phone'], $value)) {
                $counts['PhoneNumber']++;
            }
            if (preg_match($this->regexPatterns['uuid'], $value)) {
                $counts['UUID']++;
            }
            if (preg_match($this->regexPatterns['ip_v4'], $value) || preg_match($this->regexPatterns['ip_v6'], $value)) {
                $counts['IPAddress']++;
            }
            
            // Check for structured text (JSON/XML)
            if ((preg_match($this->regexPatterns['json_start'], $value) && json_decode($value) !== null) ||
                (preg_match($this->regexPatterns['xml_start'], $value) && @simplexml_load_string($value) !== false)) {
                $counts['Structured Text']++;
            }

            $counts['Text']++;
        }

        // Determine the best fit based on counts and threshold
        foreach ($counts as $class => $count) {
            if ($class === 'Text') continue;

            if ($count / $sampleSize >= $threshold) {
                return $class;
            }
        }

        // Fallback based on column name or content
        if (strpos(strtolower($columnName), 'description') !== false || 
            strpos(strtolower($columnName), 'comment') !== false || 
            $counts['Text'] > ($sampleSize * 0.5)) {
            return 'Long Text/Description';
        }

        return 'String';
    }

    /**
     * Gets the most frequent values for a column.
     */
    private function getMostFrequentValues(array $values, $limit = 5): array
    {
        if (empty($values)) {
            return [];
        }

        $valueCounts = array_count_values(array_map('strval', $values)); // Convert to string for counting
        arsort($valueCounts);

        $mostFrequent = [];
        $i = 0;
        foreach ($valueCounts as $value => $count) {
            $mostFrequent[] = ['value' => $value, 'count' => $count];
            $i++;
            if ($i >= $limit) {
                break;
            }
        }
        return $mostFrequent;
    }

    /**
     * Get a user-friendly type name
     */
    private function getPrettyTypeName($type): string
    {
        $typeNames = [
            'integer' => 'Integer Number',
            'float' => 'Decimal Number',
            'datetime' => 'Date & Time',
            'boolean' => 'Boolean (True/False)',
            'string' => 'Text String'
        ];

        return $typeNames[$type] ?? ucfirst($type);
    }

    /**
     * Analyze a data detail model (main entry point for file analysis)
     * @param $dataDetail - The data detail model
     * @param array|null $selectedColumns - Array of column names to analyze (if null, analyze all)
     */
    public function analyzeDataDetail($dataDetail, $selectedColumns = null)
    {
        try {
            $filePath = Storage::disk('public')->path($dataDetail->data_file);
    
            if (!file_exists($filePath)) {
                Log::error("File not found: " . $filePath);
                throw new \Exception("Data file not found");
            }
    
            $columns = [];
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    
            if ($extension == 'csv') {
                $columns = $this->analyzeCSV($filePath, $selectedColumns);
            } elseif (in_array($extension, ['xlsx', 'xls', 'ods'])) {
                $columns = $this->analyzeExcel($filePath, $selectedColumns);
            } else {
                throw new \Exception("Unsupported file type: " . $extension);
            }
    
            return $columns;
        } catch (\Exception $e) {
            Log::error("Error in column analysis: " . $e->getMessage());
            return [];
        }
    }

        /**
     * Analyze CSV file with enhanced sampling
     * @param string $filePath
     * @param array|null $selectedColumns - Array of column names to analyze
     */
    private function analyzeCSV($filePath, $selectedColumns = null): array
    {
        $columnsData = [];
        
        try {
            $handle = fopen($filePath, 'r');
            if (!$handle) {
                throw new \Exception("Cannot open CSV file: " . $filePath);
            }
    
            $headerRow = fgetcsv($handle);
            if ($headerRow === false) {
                fclose($handle);
                return [];
            }
    
            // CRITICAL FIX: Filter headers to only selected columns
            $columnsToAnalyze = [];
            if ($selectedColumns === null) {
                // If no selection specified, analyze all columns
                $columnsToAnalyze = $headerRow;
            } else {
                // Only analyze selected columns
                foreach ($headerRow as $index => $columnName) {
                    if (in_array($columnName, $selectedColumns)) {
                        $columnsToAnalyze[$index] = $columnName;
                    }
                }
            }
    
            Log::info('CSV Analysis - Columns to analyze:', [
                'all_columns' => $headerRow,
                'selected_columns' => $selectedColumns,
                'analyzing_columns' => $columnsToAnalyze
            ]);
    
            $sampleRows = [];
            $rowCount = 0;
            $sampleLimit = 500; // Increased sample size for better accuracy
    
            while (($row = fgetcsv($handle)) !== false && $rowCount < $sampleLimit) {
                $sampleRows[] = $row;
                $rowCount++;
            }
            fclose($handle);
    
            // Use sample size as proxy for total rows
            $totalRowsForAnalysis = $rowCount;
    
            // CRITICAL FIX: Only analyze selected columns
            foreach ($columnsToAnalyze as $index => $name) {
                $columnValues = array_map(function ($row) use ($index) {
                    return isset($row[$index]) ? $row[$index] : null;
                }, $sampleRows);
    
                $columnsData[] = $this->analyzeColumn($name, $columnValues, $totalRowsForAnalysis);
            }
    
        } catch (\Exception $e) {
            Log::error("Error analyzing CSV: " . $e->getMessage());
        }
    
        return $columnsData;
    }

        /**
     * Analyze Excel file using PhpSpreadsheet
     * @param string $filePath
     * @param array|null $selectedColumns - Array of column names to analyze
     */
    private function analyzeExcel($filePath, $selectedColumns = null): array
    {
        $columnsData = [];
        
        try {
            // Check if PhpSpreadsheet is available
            if (!class_exists('PhpOffice\PhpSpreadsheet\IOFactory')) {
                Log::warning("PhpSpreadsheet not available, falling back to basic analysis");
                return $this->analyzeExcelBasic($filePath);
            }
    
            $spreadsheet = IOFactory::load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestRow();
            $highestColumn = $sheet->getHighestColumn();
    
            $headerRow = $sheet->rangeToArray('A1:' . $highestColumn . '1', null, true, true, true)[1];
    
            // CRITICAL FIX: Filter headers to only selected columns
            $columnsToAnalyze = [];
            if ($selectedColumns === null) {
                // If no selection specified, analyze all columns
                $columnsToAnalyze = $headerRow;
            } else {
                // Only analyze selected columns
                foreach ($headerRow as $colLetter => $columnName) {
                    if (in_array($columnName, $selectedColumns)) {
                        $columnsToAnalyze[$colLetter] = $columnName;
                    }
                }
            }
    
            Log::info('Excel Analysis - Columns to analyze:', [
                'all_columns' => $headerRow,
                'selected_columns' => $selectedColumns,
                'analyzing_columns' => $columnsToAnalyze
            ]);
    
            $sampleRowsData = [];
            $sampleLimit = min($highestRow, 500);
            
            for ($row = 2; $row <= $sampleLimit; ++$row) {
                $rowData = $sheet->rangeToArray('A' . $row . ':' . $highestColumn . $row, null, true, true, true);
                $sampleRowsData[] = reset($rowData);
            }
    
            $totalRowsForAnalysis = $highestRow - 1;
    
            // CRITICAL FIX: Only analyze selected columns
            foreach ($columnsToAnalyze as $colLetter => $colName) {
                $columnValues = [];
                foreach ($sampleRowsData as $sampleRow) {
                    $columnValues[] = $sampleRow[$colLetter] ?? null;
                }
    
                $columnsData[] = $this->analyzeColumn($colName, $columnValues, $totalRowsForAnalysis);
            }
    
        } catch (\Exception $e) {
            Log::error("Error reading Excel file: " . $e->getMessage());
            throw new \Exception("Could not read Excel file: " . $e->getMessage());
        }
    
        return $columnsData;
    }
    /**
     * Fallback Excel analysis if PhpSpreadsheet is not available
     */
    private function analyzeExcelBasic($filePath): array
    {
        Log::warning("Using basic Excel analysis fallback");
        // Return empty array or implement a basic reader
        return [];
    }
}