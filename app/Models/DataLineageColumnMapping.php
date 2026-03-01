<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DataLineageColumnMapping extends Model
{
    protected $fillable = [
        'connection_id', 'source_column', 'target_column', 'transformation'
    ];

    public function connection()
    {
        return $this->belongsTo(DataLineageConnection::class);
    }
}