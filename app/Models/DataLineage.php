<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DataLineage extends Model
{
    protected $table = 'data_lineage';
    
    protected $fillable = [
        'source_dataset_id',
        'target_dataset_id',
        'lineage_type',
        'column_mapping',
        'transformation_logic',
        'created_by'
    ];

    protected $casts = [
        'column_mapping' => 'array',
        'transformation_logic' => 'array'
    ];

    public function sourceDataset()
    {
        return $this->belongsTo(DataDetail::class, 'source_dataset_id');
    }

    public function targetDataset()
    {
        return $this->belongsTo(DataDetail::class, 'target_dataset_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // public function getColumnMappingAttribute($value)
    // {
    //     if (is_string($value)) {
    //         $decoded = json_decode($value, true);
    //         return json_last_error() === JSON_ERROR_NONE ? $decoded : [];
    //     }
        
    //     return is_array($value) ? $value : [];
    // }
}