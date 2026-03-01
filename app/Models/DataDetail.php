<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class DataDetail extends Model
{

    // Define the table name if it doesn't follow Laravel's naming convention
    protected $table = 'data_detail';

    // Specify the attributes that are mass assignable
    protected $fillable = [
            'user_id',
            'data_name' ,
            'data_description',
            'data_owner',
            'data_subject_matter_expert',
            'data_file' ,
    ];

    // Define any relationships if necessary
    // public function relatedModel()
    // {
    //     return $this->belongsTo(RelatedModel::class);
    // }

     /**
     * Get the column details for this data detail.
     */
    public function columnDetails()
    {
        return $this->hasMany(ColumnDetail::class)
                    ->orderBy('col_num');
    }
    /**
     * Get the user who owns this data detail.
     */
    public function sourceLineages()
    {
        return $this->hasMany(DataLineage::class, 'source_dataset_id');
    }
    
    public function targetLineages()
    {
        return $this->hasMany(DataLineage::class, 'target_dataset_id');
    }
    
    public function allLineages()
    {
        return DataLineage::where('source_dataset_id', $this->id)
                         ->orWhere('target_dataset_id', $this->id);
    }
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }
}