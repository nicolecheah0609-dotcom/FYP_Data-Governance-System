<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class DataQualityAnalyzer
{
    /**
     * Analyzes the quality of a single data column.
     *
     * @param string $columnName The name of the column being analyzed.
     * @param array  $columnData An array of values for the column.
     * @return array An associative array containing quality metrics.
     */
    public function analyzeColumnQuality(string $columnName, array $columnData): array
    {
        // Early exit for empty or invalid data
        if (empty($columnData)) {
            Log::info("No data found for column: {$columnName}. Returning default quality metrics.");
            return $this->getDefaultColumnQualityMetrics($columnName);
        }

        $totalRows = count($columnData);
        $nullCount = 0;
        $emptyCount = 0;
        $validCount = 0;
        $uniqueValues = [];
        $dataTypeCounts = []; // To store counts for different detected types
        $sampleValues = []; // To store a few unique values for inspection

        // --- Data Traversal and Basic Counts ---
        foreach ($columnData as $value) {
            // Handle true nulls and string 'NULL'
            if ($value === null || (is_string($value) && strtoupper(trim($value)) === 'NULL')) {
                $nullCount++;
            }
            // Handle empty strings after trimming whitespace
            elseif (is_string($value) && trim($value) === '') {
                $emptyCount++;
            }
            // Valid value
            else {
                $validCount++;
                $uniqueValues[(string)$value] = true; // Use string conversion for array key safety

                // --- Improved Type Detection ---
                if (is_numeric($value)) {
                    // Differentiate between integers and floats
                    if (is_int($value) || (is_string($value) && preg_match('/^-?\d+$/', $value))) {
                        $detectedType = 'integer';
                    } elseif (is_float($value) || (is_string($value) && preg_match('/^-?\d+\.\d+$/', $value))) {
                        $detectedType = 'float';
                    } else {
                        $detectedType = 'numeric_string'; // e.g., "1.23e4"
                    }
                } elseif (is_bool($value) || (is_string($value) && in_array(strtolower($value), ['true', 'false', '1', '0']))) {
                    $detectedType = 'boolean';
                } elseif ($this->isValidDate($value)) { // Custom helper for date detection
                    $detectedType = 'date_time';
                } elseif (is_string($value)) {
                    $detectedType = 'string';
                } else {
                    $detectedType = gettype($value); // Catch-all for other types (array, object, resource, etc.)
                }
                $dataTypeCounts[$detectedType] = ($dataTypeCounts[$detectedType] ?? 0) + 1;
            }
        }

        // Populate sample values (take up to 5 unique values)
        $sampleValues = array_slice(array_keys($uniqueValues), 0, 5);

        // --- Calculate Core Metrics ---
        $uniqueCount = count($uniqueValues);
        $duplicateCount = $totalRows - $uniqueCount;

        // Completeness: (Valid values) / Total Rows
        $completeness = $totalRows > 0 ? round(($validCount / $totalRows) * 100, 1) : 0;

        // Uniqueness: (Unique values) / Total Valid Values (more accurate for uniqueness percentage)
        // If 0 valid, uniqueness is 0.
        $uniqueness = $validCount > 0 ? round(($uniqueCount / $validCount) * 100, 1) : 0;
        
        // --- Type Consistency ---
        $predominantType = 'unknown';
        $predominantTypeCount = 0;
        if (!empty($dataTypeCounts)) {
            arsort($dataTypeCounts); // Sort types by count in descending order
            $predominantType = array_key_first($dataTypeCounts);
            $predominantTypeCount = $dataTypeCounts[$predominantType];
        }
        // Type consistency is predominant type count / total valid values
        $typeConsistency = $validCount > 0 ? round(($predominantTypeCount / $validCount) * 100, 1) : 0;

        // --- Simple Overall Quality Score (Can be customized) ---
        // Weights can be adjusted based on business importance
        $completenessWeight = 0.4;
        $uniquenessWeight = 0.3;
        $typeConsistencyWeight = 0.3;

        $qualityScore = ($completeness * $completenessWeight) +
                        ($uniqueness * $uniquenessWeight) +
                        ($typeConsistency * $typeConsistencyWeight);

        // --- Determine Quality Level ---
        $qualityLevel = 'Bad';
        $qualityColor = 'danger'; // For UI purposes
        if ($qualityScore >= 80) { // Higher threshold for 'Good'
            $qualityLevel = 'Good';
            $qualityColor = 'success';
        } elseif ($qualityScore >= 60) { // Adjusted 'Moderate' range
            $qualityLevel = 'Moderate';
            $qualityColor = 'warning';
        }

        // --- Identify Potential Issues ---
        $issues = $this->identifyQualityIssues($completeness, $uniqueness, $typeConsistency);

        return [
            'total_rows' => $totalRows,
            'valid_count' => $validCount,
            'null_count' => $nullCount,
            'empty_count' => $emptyCount,
            'duplicate_count' => $duplicateCount,
            'unique_count' => $uniqueCount,
            'completeness' => $completeness,
            'uniqueness' => $uniqueness,
            'type_consistency' => $typeConsistency,
            'quality_score' => round($qualityScore, 1),
            'quality_level' => $qualityLevel,
            'quality_color' => $qualityColor,
            'predominant_type' => $predominantType,
            'type_distribution' => $dataTypeCounts, // Add full type distribution
            'sample_values' => $sampleValues,
            'issues' => $issues,
        ];
    }

    /**
     * Calculates overall quality metrics from a collection of column quality reports.
     *
     * @param array $columnQuality An array of column quality metric arrays.
     * @return array Overall quality metrics.
     */
    public function calculateOverallQualityMetrics($columnQuality)
    {
        if (empty($columnQuality)) {
            return [
                'total_columns' => 0,
                'high_quality_columns' => 0,
                'medium_quality_columns' => 0,
                'low_quality_columns' => 0,
                'overall_data_quality_score' => 0,
                'average_completeness_score' => 0,
                'average_consistency_score' => 0,
                'average_accuracy_score' => 0,
                'average_uniqueness_score' => 0  // ✅ Add this
            ];
        }
        
        $totalColumns = count($columnQuality);
        $highQualityColumns = 0;
        $mediumQualityColumns = 0;
        $lowQualityColumns = 0;
        $totalQualityScore = 0;
        $totalCompletenessScore = 0;
        $totalConsistencyScore = 0;
        $totalUniquenessScore = 0;  // ✅ Add this
        
        foreach ($columnQuality as $quality) {
            $qualityScore = $quality['quality_score'] ?? 0;
            $totalQualityScore += $qualityScore;
            $totalCompletenessScore += $quality['completeness'] ?? 0;
            $totalConsistencyScore += $quality['type_consistency'] ?? 0;
            $totalUniquenessScore += $quality['uniqueness'] ?? 0;  // ✅ Add this
            
            if ($qualityScore >= 80) {
                $highQualityColumns++;
            } elseif ($qualityScore >= 60) {
                $mediumQualityColumns++;
            } else {
                $lowQualityColumns++;
            }
        }
        
        // Calculate accuracy score
        $accuracyScore = $this->calculateAccuracyScore($columnQuality);
        
        return [
            'total_columns' => $totalColumns,
            'high_quality_columns' => $highQualityColumns,
            'medium_quality_columns' => $mediumQualityColumns,
            'low_quality_columns' => $lowQualityColumns,
            'overall_data_quality_score' => $totalColumns > 0 ? round($totalQualityScore / $totalColumns, 2) : 0,
            'average_completeness_score' => $totalColumns > 0 ? round($totalCompletenessScore / $totalColumns, 2) : 0,
            'average_consistency_score' => $totalColumns > 0 ? round($totalConsistencyScore / $totalColumns, 2) : 0,
            'average_accuracy_score' => $accuracyScore,
            'average_uniqueness_score' => $totalColumns > 0 ? round($totalUniquenessScore / $totalColumns, 2) : 0  // ✅ Add this
        ];
    }
    /**
     * Helper to identify high-level quality issues based on thresholds.
     * This can be expanded with more specific rules.
     *
     * @param float $completeness
     * @param float $uniqueness
     * @param float $typeConsistency
     * @return array A list of identified issues.
     */
    private function identifyQualityIssues(float $completeness, float $uniqueness, float $typeConsistency): array
    {
        $issues = [];
        if ($completeness < 70) { // Example threshold
            $issues[] = 'Low completeness: Many missing or empty values.';
        }
        if ($uniqueness < 70 && $uniqueness > 1) { // Example threshold, avoid flagging unique columns as issue
            $issues[] = 'Significant duplicate values detected.';
        }
        if ($typeConsistency < 80) { // Example threshold
            $issues[] = 'Low type consistency: Mixed data types in column.';
        }
        // Add more issue detection logic here (e.g., specific value ranges, invalid formats)

        return $issues;
    }

    /**
     * Helper function to determine if a value is a valid date string.
     * This can be made more robust for different date formats.
     * @param mixed $value
     * @return bool
     */
    private function isValidDate($value): bool
    {
        if (!is_string($value)) {
            return false;
        }
        // Try common date formats. Add more as needed.
        $formats = [
            'Y-m-d H:i:s', // '2023-10-27 10:30:00'
            'Y-m-d',       // '2023-10-27'
            'm/d/Y',       // '10/27/2023'
            'd-M-Y',       // '27-Oct-2023'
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
     * Provides default metrics for an empty or invalid column.
     * @param string $columnName
     * @return array
     */
    private function getDefaultColumnQualityMetrics(string $columnName): array
    {
        return [
            'total_rows' => 0,
            'valid_count' => 0,
            'null_count' => 0,
            'empty_count' => 0,
            'duplicate_count' => 0,
            'unique_count' => 0,
            'completeness' => 0,
            'uniqueness' => 0,
            'type_consistency' => 0,
            'quality_score' => 0,
            'quality_level' => 'Bad',
            'quality_color' => 'danger',
            'predominant_type' => 'unknown',
            'type_distribution' => [],
            'sample_values' => [],
            'issues' => ['No data to analyze.']
        ];
    }

    /**
     * Provides default metrics for an empty overall report.
     * @return array
     */
    private function getDefaultOverallQualityMetrics(): array
    {
        return [
            'total_columns' => 0,
            'high_quality_columns' => 0,
            'medium_quality_columns' => 0,
            'low_quality_columns' => 0,
            'average_completeness_score' => 0,
            'average_uniqueness_score' => 0,
            'average_consistency_score' => 0,
            'overall_data_quality_score' => 0
        ];
    }
        
    
    // /**
    //  * Provides default metrics for an empty overall report.
    //  * @return array
    //  */
    // private function getDefaultOverallQualityMetrics(): array
    // {
    //     return [
    //         'total_columns' => 0,
    //         'high_quality_columns' => 0,
    //         'medium_quality_columns' => 0,
    //         'low_quality_columns' => 0,
    //         'average_completeness_score' => 0,
    //         'average_uniqueness_score' => 0,
    //         'average_consistency_score' => 0,
    //         'overall_data_quality_score' => 0
    //     ];
    // }

    /**
     * Calculate accuracy score (data validity/correctness)
     */
    private function calculateAccuracyScore($columnQuality)
    {
        if (empty($columnQuality)) {
            return 0;
        }
        
        $totalAccuracyScore = 0;
        $validColumns = 0;
        
        foreach ($columnQuality as $quality) {
            // Accuracy can be measured by:
            // 1. Type consistency (if data matches expected type)
            // 2. Value validation (format correctness)
            // 3. Data integrity (reasonable values)
            
            $accuracyScore = 0;
            
            // Factor 1: Type consistency (40% weight)
            $typeConsistency = $quality['type_consistency'] ?? 0;
            
            // Factor 2: Value validation (30% weight)
            $valueValidation = $this->validateColumnValues($quality);
            
            // Factor 3: Format consistency (30% weight)
            $formatConsistency = $this->checkFormatConsistency($quality);
            
            // Calculate weighted accuracy score
            $accuracyScore = ($typeConsistency * 0.4) + ($valueValidation * 0.3) + ($formatConsistency * 0.3);
            
            $totalAccuracyScore += $accuracyScore;
            $validColumns++;
        }
        
        return $validColumns > 0 ? round($totalAccuracyScore / $validColumns, 2) : 0;
    }

    /**
     * Validate column values for accuracy
     */
    private function validateColumnValues($quality)
    {
        $predominantType = $quality['predominant_type'] ?? 'unknown';
        $validCount = $quality['valid_count'] ?? 0;
        $totalRows = $quality['total_rows'] ?? 1;
        $nullCount = $quality['null_count'] ?? 0;
        $emptyCount = $quality['empty_count'] ?? 0;
        
        // Basic validation score based on data quality
        $validDataRatio = $totalRows > 0 ? ($validCount / $totalRows) * 100 : 0;
        
        // Additional validation based on data type
        switch ($predominantType) {
            case 'integer':
            case 'float':
            case 'numeric_string':
                // For numbers, penalize if there are many non-numeric values
                $typeConsistency = $quality['type_consistency'] ?? 0;
                return min(100, ($validDataRatio + $typeConsistency) / 2);
                
            case 'date_time':
                // For dates, high type consistency means valid dates
                $typeConsistency = $quality['type_consistency'] ?? 0;
                return min(100, $typeConsistency);
                
            case 'boolean':
                // For booleans, check consistency
                $typeConsistency = $quality['type_consistency'] ?? 0;
                return min(100, $typeConsistency);
                
            case 'string':
                // For strings, check if they're meaningful (not just empty/whitespace)
                $meaningfulRatio = ($totalRows - $nullCount - $emptyCount) / max(1, $totalRows);
                return min(100, $meaningfulRatio * 100);
                
            default:
                // Default case: base on valid data ratio
                return min(100, $validDataRatio);
        }
    }

    /**
     * Check format consistency for accuracy
     */
    private function checkFormatConsistency($quality)
    {
        // Format consistency is largely captured by type consistency
        $typeConsistency = $quality['type_consistency'] ?? 0;
        $completeness = $quality['completeness'] ?? 0;
        
        // Combine type consistency with completeness for format score
        // High completeness + high type consistency = good format consistency
        return min(100, ($typeConsistency * 0.7) + ($completeness * 0.3));
    }
}
