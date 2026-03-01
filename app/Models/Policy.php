<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Policy extends Model
{
    
    use HasFactory;

    protected $fillable = ['user_id', 'policy_name','start_date', 'end_date', 'policy_type', 'policy_version', 'created_by','policy_description'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
    public function staff()
    {
        return $this->belongsToMany(Staff::class, 'policy_staff')
                    ->withPivot('task', 'position')  // 'position' must be here
                    ->withTimestamps();
    }

}