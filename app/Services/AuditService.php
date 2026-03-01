<?php

namespace App\Services;

use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;

class AuditService
{
    /**
     * Simple log method for basic audit logging
     * This is the main method that should be used in most cases
     *
     * @param string $actionDescription Description of the action
     * @param string $module The module where the action occurred
     * @param string|int|null $recordId The record ID (optional)
     * @param array $additionalDetails Additional information (optional)
     * @return AuditLog|null
     */
    public static function log(
        string $actionDescription,
        string $module = 'System',
        $recordId = null,
        array $additionalDetails = []
    ): ?AuditLog {
        try {
            // Get the local timezone
            $timezone = Config::get('app.timezone', 'Asia/Kuala_Lumpur');
            
            // Create a Carbon instance with the current time in local timezone
            $now = Carbon::now()->setTimezone($timezone);
            
            // Ensure module is not empty
            if (empty($module)) {
                $module = 'System';
            }
            
            // Convert record ID to string if it's numeric
            // if (is_numeric($recordId)) {
            //     $recordId = (string) $recordId;
            // }
            
            // Debug logging
            Log::info('AuditService::log called', [
                'action' => $actionDescription,
                'module' => $module,
                'record_id' => $recordId,
                'user_id' => Auth::id(),
                'additional_details_count' => count($additionalDetails)
            ]);
            
            $auditLog = AuditLog::create([
                'user_id' => Auth::id(),
                'datetime' => $now,
                'action_description' => $actionDescription,
                'module' => $module,
                'record_id' => $recordId,
                'details' => !empty($additionalDetails) ? json_encode($additionalDetails) : null,
            ]);
            
            Log::info('Audit log created successfully', [
                'audit_log_id' => $auditLog->id,
                'module_saved' => $auditLog->module
            ]);
            
            return $auditLog;
            
        } catch (\Exception $e) {
            Log::error('Failed to create audit log: ' . $e->getMessage(), [
                'action' => $actionDescription,
                'module' => $module,
                'record_id' => $recordId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return null;
        }
    }

    /**
     * Advanced log method for complex audit logging with old/new values
     *
     * @param string $actionDescription Description of the action
     * @param string $module The module where the action occurred
     * @param Model|string|int|null $modelOrId The affected model or record ID
     * @param array $oldValues Previous values before changes
     * @param array $newValues New values after changes
     * @param array $additionalDetails Additional information
     * @return AuditLog|null
     */
    public static function logAdvanced(
        string $actionDescription,
        string $module = 'System',
        $modelOrId = null,
        array $oldValues = [],
        array $newValues = [],
        array $additionalDetails = []
    ): ?AuditLog {
        try {
            // Get the local timezone
            $timezone = Config::get('app.timezone', 'Asia/Kuala_Lumpur');
            
            // Create a Carbon instance with the current time in local timezone
            $now = Carbon::now()->setTimezone($timezone);
            
            $recordId = null;
            $recordType = null;
            
            // Handle different types for the model/ID parameter
            if ($modelOrId instanceof Model) {
                $recordId = $modelOrId->getKey();
                $recordType = get_class($modelOrId);
            } elseif (is_string($modelOrId) || is_numeric($modelOrId)) {
                $recordId = (string) $modelOrId;
            }
            
            // Prepare details array
            $details = [];
            if (!empty($oldValues)) {
                $details['old_values'] = $oldValues;
            }
            if (!empty($newValues)) {
                $details['new_values'] = $newValues;
            }
            if (!empty($additionalDetails)) {
                $details['additional_details'] = $additionalDetails;
            }
            if (!empty($recordType)) {
                $details['record_type'] = $recordType;
            }
            
            return AuditLog::create([
                'user_id' => Auth::id(),
                'datetime' => $now,
                'action_description' => $actionDescription,
                'module' => $module,
                'record_id' => $recordId,
                'details' => !empty($details) ? json_encode($details) : null,
            ]);
            
        } catch (\Exception $e) {
            Log::error('Failed to create advanced audit log: ' . $e->getMessage(), [
                'action' => $actionDescription,
                'module' => $module,
                'error' => $e->getMessage()
            ]);
            
            return null;
        }
    }

    /**
     * Log a model change
     *
     * @param string $action The action description
     * @param Model $model The model being changed
     * @param array $changedAttributes The attributes that changed
     * @return AuditLog|null
     */
    public static function logModelChange(
        string $action,
        Model $model,
        array $changedAttributes = []
    ): ?AuditLog {
        $modelName = class_basename($model);
        $module = self::guessModuleFromModel($modelName);
        
        $oldValues = [];
        $newValues = [];
        
        // If no specific attributes are provided, use dirty attributes
        if (empty($changedAttributes) && method_exists($model, 'getDirty')) {
            $changedAttributes = array_keys($model->getDirty());
        }
        
        // Collect old and new values
        foreach ($changedAttributes as $attribute) {
            if (isset($model->getAttributes()[$attribute])) {
                $newValues[$attribute] = $model->getAttributes()[$attribute];
                
                // Get original value if available
                if (method_exists($model, 'getOriginal')) {
                    $oldValues[$attribute] = $model->getOriginal($attribute);
                }
            }
        }
        
        return self::logAdvanced(
            $action,
            $module,
            $model,
            $oldValues,
            $newValues
        );
    }
    
    /**
     * Try to guess the module name from the model name
     *
     * @param string $modelName
     * @return string
     */
    private static function guessModuleFromModel(string $modelName): string
    {
        $moduleMap = [
            'User' => 'User Management',
            'Role' => 'User Management', 
            'Permission' => 'Admin',
            'DataDetail' => 'Data Catalog',
            'ColumnDetail' => 'Data Catalog',
            'Policy' => 'Policy Management',
            'AuditLog' => 'Audit Log',
        ];
        
        return $moduleMap[$modelName] ?? $modelName;
    }

    /**
     * Helper method to log authentication events
     */
    public static function logAuth(string $action, $userId = null, array $details = []): ?AuditLog
    {
        return self::log($action, 'Authentication', $userId, $details);
    }

    /**
     * Helper method to log user management events
     */
    public static function logUserManagement(string $action, $userId = null, array $details = []): ?AuditLog
    {
        return self::log($action, 'User Management', $userId, $details);
    }

    /**
     * Helper method to log policy management events
     */
    public static function logPolicy(string $action, $policyId = null, array $details = []): ?AuditLog
    {
        return self::log($action, 'Policy Management', $policyId, $details);
    }

    /**
     * Helper method to log data catalog events
     */
    public static function logDataCatalog(string $action, $dataId = null, array $details = []): ?AuditLog
    {
        return self::log($action, 'Data Catalog', $dataId, $details);
    }

    /**
     * Helper method to log data analysis events
     */
    public static function logDataAnalysis(string $action, $dataId = null, array $details = []): ?AuditLog
    {
        return self::log($action, 'Data Analysis', $dataId, $details);
    }
}