<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DataLineageConnection extends Model
{
    protected $fillable = [
        'source_node_id', 'target_node_id', 'relationship_type', 
        'transformation_logic', 'last_updated_at'
    ];

    protected $casts = [
        'last_updated_at' => 'datetime',
    ];

    public function sourceNode()
    {
        return $this->belongsTo(DataLineageNode::class, 'source_node_id');
    }

    public function targetNode()
    {
        return $this->belongsTo(DataLineageNode::class, 'target_node_id');
    }

    public function columnMappings()
    {
        return $this->hasMany(DataLineageColumnMapping::class, 'connection_id');
    }
}