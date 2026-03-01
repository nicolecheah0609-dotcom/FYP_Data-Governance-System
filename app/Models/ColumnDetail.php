<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ColumnDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'data_detail_id',
        'col_num',
        'col_name',
        'col_description',
        'col_data_type',
        'col_restriction'
    ];

    /**
     * Get the data detail that owns this column.
     */
    public function dataDetail()
    {
        return $this->belongsTo(DataDetail::class);
    }
}