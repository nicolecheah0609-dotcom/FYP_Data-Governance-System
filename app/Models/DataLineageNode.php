<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DataLineageNode extends Model
{
    protected $fillable = [
        'data_detail_id', 'name', 'type', 'description', 'owner'
    ];

    public function dataDetail()
    {
        return $this->belongsTo(DataDetail::class);
    }

    public function sourceConnections()
    {
        return $this->hasMany(DataLineageConnection::class, 'source_node_id');
    }

    public function targetConnections()
    {
        return $this->hasMany(DataLineageConnection::class, 'target_node_id');
    }
}