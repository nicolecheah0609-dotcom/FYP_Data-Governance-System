<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DataExtraction extends Model
{
    protected $fillable = [
        'extraction_name',
        'source_dataset_ids',
        'target_dataset_id',
        'extracted_columns',
        'extraction_conditions',
        'combination_logic',
        'extraction_method',
        'schedule',
        'status',
        'created_by'
    ];
    
    protected $casts = [
        'source_dataset_ids' => 'array',
        'extracted_columns' => 'array',
        'extraction_conditions' => 'array'
    ];
    
    public function sourceDatasets()
    {
        return $this->belongsToMany(Dataset::class, 'data_extraction_sources', 'extraction_id', 'dataset_id');
    }
    
    public function targetDataset()
    {
        return $this->belongsTo(Dataset::class, 'target_dataset_id');
    }
    
    public function getExtractedColumnsForDataset($datasetId)
    {
        $columns = $this->extracted_columns ?? [];
        return $columns[$datasetId] ?? [];
    }
    
    public function getTransformationForDataset($datasetId)
    {
        $conditions = $this->extraction_conditions ?? [];
        return $conditions[$datasetId] ?? 'No transformation';
    }
}