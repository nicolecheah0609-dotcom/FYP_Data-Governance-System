<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ColumnClassificationService
{
    private const AI_CONFIDENCE_THRESHOLD = 0.75;
    private const MIN_SAMPLES_FOR_ANALYSIS = 5;
    private const MAX_SAMPLES_TO_ANALYZE = 100;

    /**
     * Main method to classify columns from headers and sample data
     */
    public function classifyColumns(array $columnHeaders, array $sampleData = []): array
    {
        try {
            Log::info('Starting column classification', [
                'total_columns' => count($columnHeaders),
                'has_sample_data' => !empty($sampleData)
            ]);

            $results = [];
            
            foreach ($columnHeaders as $index => $header) {
                // Get sample data for this column (if available)
                $columnSample = isset($sampleData[$index]) ? [$sampleData[$index]] : [];
                
                // Perform comprehensive analysis
                $analysis = $this->analyzeColumn($header, $columnSample);
                
                // Generate classification
                $classification = $this->classifyColumn($header, $analysis);
                
                $results[] = [
                    'col_num' => $index + 1,
                    'col_name' => $header,
                    'col_description' => $classification['description'],
                    'col_data_type' => $classification['data_type'],
                    'col_restriction' => $classification['restriction']
                ];
            }

            Log::info('Column classification completed', [
                'classified_columns' => count($results)
            ]);

            return $results;

        } catch (\Exception $e) {
            Log::error('Error in column classification', [
                'error' => $e->getMessage()
            ]);
            
            return $this->generateFallbackClassification($columnHeaders);
        }
    }

    /**
     * Analyze a single column comprehensively
     */
    private function analyzeColumn(string $header, array $sampleData): array
    {
        return [
            'header_analysis' => $this->analyzeHeader($header),
            'data_analysis' => $this->analyzeData($sampleData),
            'pattern_analysis' => $this->analyzePatterns($header, $sampleData),
            'semantic_analysis' => $this->analyzeSemantics($header),
            'privacy_analysis' => $this->analyzePrivacy($header, $sampleData)
        ];
    }

    /**
     * Analyze column header for naming patterns and keywords
     */
    private function analyzeHeader(string $header): array
    {
        $headerLower = strtolower($header);
        $headerWords = preg_split('/[_\-\s]+/', $headerLower);
        
        $analysis = [
            'original' => $header,
            'lowercase' => $headerLower,
            'words' => $headerWords,
            'length' => strlen($header),
            'has_id_pattern' => $this->hasIdPattern($headerLower),
            'has_name_pattern' => $this->hasNamePattern($headerLower),
            'has_date_pattern' => $this->hasDatePattern($headerLower),
            'has_number_pattern' => $this->hasNumberPattern($headerLower),
            'has_boolean_pattern' => $this->hasBooleanPattern($headerLower),
            'has_contact_pattern' => $this->hasContactPattern($headerLower),
            'naming_convention' => $this->detectNamingConvention($header)
        ];
        
        // // Get ML prediction if enabled
        // if (env('USE_ML_PREDICTION', false)) {
        //     $mlPrediction = $this->getMlPrediction($header);
        //     if ($mlPrediction) {
        //         $analysis['ml_prediction'] = $mlPrediction;
                
        //         // Optionally override pattern detection if ML confidence is high
        //         if ($mlPrediction['confidence'] > self::AI_CONFIDENCE_THRESHOLD) {
        //             switch ($mlPrediction['prediction']) {
        //                 case 'id':
        //                     $analysis['has_id_pattern'] = true;
        //                     break;
        //                 case 'name':
        //                     $analysis['has_name_pattern'] = true;
        //                     break;
        //                 case 'date':
        //                     $analysis['has_date_pattern'] = true;
        //                     break;
        //                 // Add other cases as needed
        //             }
        //         }
        //     }
        // }
        
        return $analysis;
    }

    /**
     * Analyze sample data for type and pattern detection
     */
    private function analyzeData(array $sampleData): array
    {
        if (empty($sampleData)) {
            return [
                'has_data' => false,
                'sample_count' => 0,
                'data_types' => [],
                'patterns' => []
            ];
        }

        $cleanData = array_filter($sampleData, function($value) {
            return $value !== null && $value !== '';
        });

        $analysis = [
            'has_data' => !empty($cleanData),
            'sample_count' => count($cleanData),
            'data_types' => [],
            'patterns' => [],
            'is_numeric' => false,
            'is_date' => false,
            'is_email' => false,
            'is_boolean' => false,
            'is_phone' => false,
            'is_url' => false,
            'unique_values' => array_unique($cleanData)
        ];

        foreach ($cleanData as $value) {
            $analysis['data_types'][] = $this->detectDataType($value);
            $analysis['patterns'] = array_merge($analysis['patterns'], $this->detectDataPatterns($value));
        }

        // Determine predominant patterns
        if (!empty($cleanData)) {
            $analysis['is_numeric'] = $this->isPredominantlyNumeric($cleanData);
            $analysis['is_date'] = $this->isPredominantlyDate($cleanData);
            $analysis['is_email'] = $this->isPredominantlyEmail($cleanData);
            $analysis['is_boolean'] = $this->isPredominantlyBoolean($cleanData);
            $analysis['is_phone'] = $this->isPredominantlyPhone($cleanData);
            $analysis['is_url'] = $this->isPredominantlyUrl($cleanData);
        }

        return $analysis;
    }

    /**
     * Classify column based on comprehensive analysis
     */
    private function classifyColumn(string $header, array $analysis): array
    {
        $headerAnalysis = $analysis['header_analysis'];
        $dataAnalysis = $analysis['data_analysis'];
        $patterns = $analysis['pattern_analysis'];
        $semantics = $analysis['semantic_analysis'];
        $privacy = $analysis['privacy_analysis'];

        // Initialize result
        $result = [
            'description' => $this->generateDescription($header, $analysis),
            'data_type' => 'String',
            'restriction' => 'Viewable',
            'confidence' => 0.5,
            'reasoning' => []
        ];

        if (isset($analysis['header_analysis']['ml_prediction'])) {
            $mlResult = $analysis['header_analysis']['ml_prediction'];

            if ($mlResult['confidence'] > self::AI_CONFIDENCE_THRESHOLD) {
                $result['data_type'] = $mlResult['data_type'];
                $result['confidence'] = $mlResult['confidence'];
                $result['reasoning'][] = 'ML model predicted with high confidence';
            }
        }

        // Determine restriction level with proper access control
        if ($privacy['is_sensitive']) {
            $result['restriction'] = 'Restricted';
            $result['reasoning'][] = 'Sensitive data detected - requires admin/data steward access';
        }
        elseif ($privacy['is_personal']) {
            $result['restriction'] = 'Restricted';
            $result['reasoning'][] = 'Personal information detected - requires admin/data steward access';
        }
        elseif ($headerAnalysis['has_id_pattern'] || $semantics['likely_identifier']) {
            $result['restriction'] = 'Viewable';
            $result['reasoning'][] = 'Identifier field - viewable only';
        }
        else {
            $result['restriction'] = 'Editable';
            $result['reasoning'][] = 'General business data - can be edited';
        }

        return $result;
    }
    
    /**
     * Generate human-readable description
     */
    private function generateDescription(string $header, array $analysis): string
    {
        $headerAnalysis = $analysis['header_analysis'];
        $dataAnalysis = $analysis['data_analysis'];
        
        // Start with header-based description
        $description = $this->generateHeaderBasedDescription($header);
        
        // Enhance with data pattern information
        if ($dataAnalysis['has_data']) {
            $dataInsights = $this->generateDataInsights($dataAnalysis);
            if (!empty($dataInsights)) {
                $description .= '. ' . $dataInsights;
            }
        }
        
        return $description;
    }

    /**
     * Generate description based on header analysis
     */
    private function generateHeaderBasedDescription(string $header): string
    {
        $headerLower = strtolower($header);
        
        // Common patterns and their descriptions
        $patterns = [
            'id' => 'Unique identifier',
            'name' => 'Name field',
            'email' => 'Email address',
            'phone' => 'Phone number',
            'address' => 'Address information',
            'date' => 'Date field',
            'time' => 'Time field',
            'created' => 'Creation timestamp',
            'updated' => 'Last update timestamp',
            'status' => 'Status indicator',
            'type' => 'Type classification',
            'category' => 'Category classification',
            'description' => 'Descriptive text',
            'amount' => 'Monetary amount',
            'price' => 'Price value',
            'quantity' => 'Quantity measurement',
            'count' => 'Count value',
            'number' => 'Numeric value',
            'code' => 'Code identifier',
            'reference' => 'Reference identifier'
        ];
        
        foreach ($patterns as $pattern => $desc) {
            if (strpos($headerLower, $pattern) !== false) {
                return $desc . " ({$header})";
            }
        }
        
        // Fallback to formatted header
        return $this->formatHeaderAsDescription($header);
    }

    /**
     * Format header as human-readable description
     */
    private function formatHeaderAsDescription(string $header): string
    {
        // Convert camelCase, snake_case, etc. to readable format
        $formatted = preg_replace('/([a-z])([A-Z])/', '$1 $2', $header);
        $formatted = str_replace(['_', '-'], ' ', $formatted);
        $formatted = ucwords(strtolower($formatted));
        
        return $formatted;
    }

    // Pattern detection methods
    private function hasIdPattern(string $header): bool
    {
        return preg_match('/\b(id|uuid|key|pk|primary|identifier)\b/i', $header) === 1;
    }

    private function hasNamePattern(string $header): bool
    {
        return preg_match('/\b(name|title|label|desc|description)\b/i', $header) === 1;
    }

    private function hasDatePattern(string $header): bool
    {
        return preg_match('/\b(date|time|created|updated|modified|timestamp|year|month|day)\b/i', $header) === 1;
    }

    private function hasNumberPattern(string $header): bool
    {
        return preg_match('/\b(number|num|count|quantity|amount|price|cost|value|total|sum)\b/i', $header) === 1;
    }

    private function hasBooleanPattern(string $header): bool
    {
        return preg_match('/\b(is|has|can|active|enabled|visible|published|confirmed|verified|flag)\b/i', $header) === 1;
    }

    private function hasContactPattern(string $header): bool
    {
        return preg_match('/\b(email|phone|mobile|telephone|contact|address)\b/i', $header) === 1;
    }

    // Data type detection methods
    private function detectDataType($value): string
    {
        if (is_null($value) || $value === '') return 'null';
        if (is_bool($value)) return 'boolean';
        if (is_int($value)) return 'integer';
        if (is_float($value)) return 'decimal';
        if ($this->looksLikeDate($value)) return 'date';
        if ($this->looksLikeEmail($value)) return 'email';
        if ($this->looksLikePhone($value)) return 'phone';
        if ($this->looksLikeUrl($value)) return 'url';
        if ($this->looksLikeBoolean($value)) return 'boolean';
        if (is_numeric($value)) return strpos((string)$value, '.') !== false ? 'decimal' : 'integer';
        
        return 'string';
    }

    private function looksLikeDate($value): bool
    {
        if (!is_string($value)) return false;
        try {
            Carbon::parse($value);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function looksLikeEmail($value): bool
    {
        return is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    private function looksLikePhone($value): bool
    {
        if (!is_string($value)) return false;
        // Basic phone pattern matching
        $cleaned = preg_replace('/[^\d]/', '', $value);
        return strlen($cleaned) >= 7 && strlen($cleaned) <= 15;
    }

    private function looksLikeUrl($value): bool
    {
        return is_string($value) && filter_var($value, FILTER_VALIDATE_URL) !== false;
    }

    private function looksLikeBoolean($value): bool
    {
        if (is_bool($value)) return true;
        if (!is_string($value)) return false;
        $lower = strtolower(trim($value));
        return in_array($lower, ['true', 'false', 'yes', 'no', 'y', 'n', '1', '0', 'on', 'off']);
    }

    // Predominance detection methods
    private function isPredominantlyNumeric(array $data): bool
    {
        $numericCount = 0;
        foreach ($data as $value) {
            if (is_numeric($value)) $numericCount++;
        }
        return $numericCount / count($data) > 0.8;
    }

    private function isPredominantlyDate(array $data): bool
    {
        $dateCount = 0;
        foreach ($data as $value) {
            if ($this->looksLikeDate($value)) $dateCount++;
        }
        return $dateCount / count($data) > 0.6;
    }

    private function isPredominantlyEmail(array $data): bool
    {
        $emailCount = 0;
        foreach ($data as $value) {
            if ($this->looksLikeEmail($value)) $emailCount++;
        }
        return $emailCount / count($data) > 0.5;
    }

    private function isPredominantlyBoolean(array $data): bool
    {
        $boolCount = 0;
        foreach ($data as $value) {
            if ($this->looksLikeBoolean($value)) $boolCount++;
        }
        return $boolCount / count($data) > 0.7;
    }

    private function isPredominantlyPhone(array $data): bool
    {
        $phoneCount = 0;
        foreach ($data as $value) {
            if ($this->looksLikePhone($value)) $phoneCount++;
        }
        return $phoneCount / count($data) > 0.5;
    }

    private function isPredominantlyUrl(array $data): bool
    {
        $urlCount = 0;
        foreach ($data as $value) {
            if ($this->looksLikeUrl($value)) $urlCount++;
        }
        return $urlCount / count($data) > 0.5;
    }

    private function hasDecimalValues(array $values): bool
    {
        foreach ($values as $value) {
            if (is_float($value) || (is_string($value) && strpos($value, '.') !== false)) {
                return true;
            }
        }
        return false;
    }

    // Analysis helper methods
    private function analyzePatterns(string $header, array $sampleData): array
    {
        return [
            'header_patterns' => $this->getHeaderPatterns($header),
            'data_patterns' => $this->getDataPatterns($sampleData)
        ];
    }

    private function analyzeSemantics(string $header): array
    {
        return [
            'likely_identifier' => $this->hasIdPattern($header),
            'likely_personal' => $this->hasContactPattern($header),
            'likely_temporal' => $this->hasDatePattern($header),
            'likely_quantitative' => $this->hasNumberPattern($header),
            'likely_categorical' => $this->isCategoricalHeader($header)
        ];
    }

       
    /**
     * Analyze privacy implications of column data
     */
    private function analyzePrivacy(string $header, array $sampleData): array
    {
        $headerLower = strtolower($header);
        
        // Highly sensitive keywords that should be restricted
        $sensitiveKeywords = ['password', 'secret', 'key', 'token', 'ssn', 'social', 'credit', 'bank', 'account_number', 'pin', 'cvv', 'security'];
        
        // Personal information keywords that should be restricted
        $personalKeywords = ['email', 'phone', 'mobile', 'telephone', 'address', 'personal', 'private', 'confidential', 'salary', 'income'];
        
        // Identifier keywords that should be viewable only
        $identifierKeywords = ['id', 'uuid', 'reference', 'ref', 'code', 'number'];
        
        $is_sensitive = false;
        $is_personal = false;
        $is_identifier = false;
        
        // Check for sensitive data
        foreach ($sensitiveKeywords as $keyword) {
            if (strpos($headerLower, $keyword) !== false) {
                $is_sensitive = true;
                break;
            }
        }
        
        // Check for personal data if not sensitive
        if (!$is_sensitive) {
            foreach ($personalKeywords as $keyword) {
                if (strpos($headerLower, $keyword) !== false) {
                    $is_personal = true;
                    break;
                }
            }
        }
        
        // Check for identifier patterns
        foreach ($identifierKeywords as $keyword) {
            if (strpos($headerLower, $keyword) !== false) {
                $is_identifier = true;
                break;
            }
        }
        
        return [
            'is_sensitive' => $is_sensitive,
            'is_personal' => $is_personal,
            'is_identifier' => $is_identifier,
            'privacy_score' => $is_sensitive ? 1.0 : ($is_personal ? 0.8 : ($is_identifier ? 0.3 : 0.1))
        ];
    }
    // Utility methods
    private function detectNamingConvention(string $header): string
    {
        if (preg_match('/^[a-z]+(_[a-z0-9]+)*$/', $header)) return 'snake_case';
        if (preg_match('/^[a-z]+([A-Z][a-z0-9]*)*$/', $header)) return 'camelCase';
        if (preg_match('/^[A-Z][a-z0-9]*([A-Z][a-z0-9]*)*$/', $header)) return 'PascalCase';
        if ($header === strtolower($header)) return 'lowercase';
        if ($header === strtoupper($header)) return 'UPPERCASE';
        return 'mixed';
    }

    private function isCategoricalHeader(string $header): bool
    {
        $categoricalKeywords = ['type', 'category', 'status', 'state', 'level', 'grade', 'class'];
        $headerLower = strtolower($header);
        
        foreach ($categoricalKeywords as $keyword) {
            if (strpos($headerLower, $keyword) !== false) {
                return true;
            }
        }
        return false;
    }

    private function getHeaderPatterns(string $header): array
    {
        return [
            'naming_convention' => $this->detectNamingConvention($header),
            'length' => strlen($header),
            'word_count' => count(preg_split('/[_\-\s]+/', $header))
        ];
    }

    private function getDataPatterns(array $data): array
    {
        if (empty($data)) return [];
        
        return [
            'sample_count' => count($data),
            'unique_count' => count(array_unique($data)),
            'null_count' => count(array_filter($data, function($v) { return $v === null; }))
        ];
    }

    private function detectDataPatterns($value): array
    {
        $patterns = [];
        
        if (is_numeric($value)) $patterns[] = 'numeric';
        if ($this->looksLikeDate($value)) $patterns[] = 'date';
        if ($this->looksLikeEmail($value)) $patterns[] = 'email';
        if ($this->looksLikePhone($value)) $patterns[] = 'phone';
        if ($this->looksLikeUrl($value)) $patterns[] = 'url';
        if ($this->looksLikeBoolean($value)) $patterns[] = 'boolean';
        
        return $patterns;
    }

    private function generateDataInsights(array $dataAnalysis): string
    {
        $insights = [];
        
        if ($dataAnalysis['is_numeric']) $insights[] = 'Contains numeric values';
        if ($dataAnalysis['is_date']) $insights[] = 'Contains date/time values';
        if ($dataAnalysis['is_email']) $insights[] = 'Contains email addresses';
        if ($dataAnalysis['is_phone']) $insights[] = 'Contains phone numbers';
        if ($dataAnalysis['is_boolean']) $insights[] = 'Contains boolean values';
        
        return implode(', ', $insights);
    }

    /**
     * Generate fallback classification when analysis fails
     */
    private function generateFallbackClassification(array $columnHeaders): array
    {
        $results = [];
        
        foreach ($columnHeaders as $index => $header) {
            $results[] = [
                'col_num' => $index + 1,
                'col_name' => $header,
                'col_description' => $this->formatHeaderAsDescription($header),
                'col_data_type' => 'String',
                'col_restriction' => 'Visible'
            ];
        }
        
        return $results;
    }
}