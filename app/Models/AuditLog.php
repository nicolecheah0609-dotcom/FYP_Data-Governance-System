<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasFactory;

    protected $table = 'activity_history';

    protected $fillable = [
        'user_id',
        'datetime',
        'action_description',
        'module',
        'record_id',
        'old_values',
        'new_values',
    ];

    protected $casts = [
        'datetime' => 'datetime',
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    /**
     * Get the user who performed this activity
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the related record if it exists
     */
    public function subject()
    {
        if (!$this->record_type || !$this->record_id) {
            return null;
        }

        $modelClass = $this->record_type;
        if (class_exists($modelClass)) {
            return $modelClass::find($this->record_id);
        }

        return null;
    }
}