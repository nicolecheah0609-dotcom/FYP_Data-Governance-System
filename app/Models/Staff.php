<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Staff extends Model
{
    use HasFactory;

    protected $fillable = [
        'policy_id',
        'staff_id',
        'email', // Add this field
        'task',
        'position'
    ];

    public function policies()
    {
        return $this->belongsToMany(Policy::class, 'policy_staff')
                    ->withPivot('task', 'position')  // 'position' must be here
                    ->withTimestamps();
    }
    public function create()
    {
        $staff = Staff::all(); // Fetch all staff members
        return view('policy_module.add_policy_page', compact('staff'));
    }
}