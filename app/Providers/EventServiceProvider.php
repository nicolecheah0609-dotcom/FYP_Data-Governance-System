<?php

namespace App\Providers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    public function boot()
    {
        // parent::boot(); // Removed because base ServiceProvider has no boot() method

        Model::created(function ($model) {
            // Only duplicate for MySQL connection (local)
            if ($model->getConnectionName() === null || $model->getConnectionName() === 'mysql' || $model->getConnectionName() === 'opengauss') {
                try {
                    DB::connection('opengauss')
                        ->table($model->getTable())
                        ->insert($model->getAttributes());
                } catch (\Exception $e) {
                    // Log error but continue
                    \Log::error('openGauss insert failed for model ' . get_class($model) . ': ' . $e->getMessage());
                }
            }
        });
    }
}
