<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\AuditService;
use Carbon\Carbon;

class AuditLogController extends Controller
{
    /**
     * Display audit logs with filtering options
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // Start query builder with needed relationships
        $query = AuditLog::with('user');
    
    // Only filter out the meta-logging (viewing audit logs themselves)
    // but allow all other modules including Authentication and User Management
        $query->where('action_description', 'not like', '%Viewed audit log%')
            ->where('action_description', 'not like', '%viewed audit log%')
            ->where('action_description', 'not like', '%Exported audit logs%');
    
        // Apply filters
        // 1. Module filter
        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }
        
        // 2. Date range filter
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween(DB::raw('DATE(datetime)'), [
                $request->start_date,
                $request->end_date
            ]);
        } elseif ($request->filled('start_date')) {
            $query->whereDate('datetime', '>=', $request->start_date);
        } elseif ($request->filled('end_date')) {
            $query->whereDate('datetime', '<=', $request->end_date);
        } elseif ($request->filled('date')) {
            $query->whereDate('datetime', $request->date);
        }
        
        // 3. User filter
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        
        // 4. Action type filter
        if ($request->filled('action_type')) {
            $query->where('action_description', 'LIKE', "%{$request->action_type}%");
        }
        
        // 5. Record ID filter
        if ($request->filled('record_id')) {
            $query->where('record_id', $request->record_id);
        }
        
        // Set default sort by newest first
        $query->latest('datetime');
        
        // Paginate results
        $auditLogs = $query->paginate(15)->appends($request->all());
        
        // Get data for filter dropdowns - include ALL modules
        $modules = AuditLog::select('module')
            ->distinct()
            ->whereNotNull('module')
            ->where('action_description', 'not like', '%viewed audit log%')
            ->where('action_description', 'not like', '%Viewed audit log%')
            ->where('action_description', 'not like', '%Exported audit logs%')
            ->orderBy('module')
            ->pluck('module');

        $users = User::select(
            'id',
            DB::raw("CONCAT(first_name, ' ', last_name) as display_name")
        )
        ->orderBy('first_name')
        ->orderBy('last_name')
        ->get();
    
        
        // Get date range for the datepicker
        $dateRange = [
            'min' => AuditLog::min('datetime') ? Carbon::parse(AuditLog::min('datetime'))->format('Y-m-d') : now()->subYears(1)->format('Y-m-d'),
            'max' => AuditLog::max('datetime') ? Carbon::parse(AuditLog::max('datetime'))->format('Y-m-d') : now()->format('Y-m-d'),
        ];
        
        // Get common action types from the logs (useful for dropdown filters)
        $actionTypes = $this->getCommonActionTypes();
        
        // Log this access to audit logs (meta-logging)
        // AuditService::log(
        //     "Viewed audit logs", 
        //     'System', 
        //     null,
        //     [
        //         'filters' => $request->only(['module', 'date', 'start_date', 'end_date', 'user_id', 'action_type', 'record_id']),
        //         'results_count' => $auditLogs->total()
        //     ]
        // );
        
        return view('audit_log.audit_log', compact(
            'auditLogs', 
            'modules', 
            'users', 
            'dateRange', 
            'actionTypes'
        ));
    }
    
    /**
     * Export audit logs to CSV
     * 
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function export(Request $request)
    {
        // Apply the same filters as the index method
        $query = AuditLog::with('user');
        
        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }
        
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween(DB::raw('DATE(datetime)'), [
                $request->start_date,
                $request->end_date
            ]);
        } elseif ($request->filled('date')) {
            $query->whereDate('datetime', $request->date);
        }
        
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        
        $logs = $query->latest('datetime')->get();
        
        // Create CSV content
        $csvContent = "Date,Time,User,Module,Action Description,Record ID\n";
        
        foreach ($logs as $log) {
            $datetime = Carbon::parse($log->datetime);
            $date = $datetime->format('Y-m-d');
            $time = $datetime->format('H:i:s');
            $user = $log->user ? $log->user->name : 'System';
            $module = $log->module ?? 'System';
            $action = str_replace('"', '""', $log->action_description); // Escape quotes for CSV
            $recordId = $log->record_id ?? 'N/A';
            
            $csvContent .= "\"{$date}\",\"{$time}\",\"{$user}\",\"{$module}\",\"{$action}\",\"{$recordId}\"\n";
        }
        
        // Generate a filename with current date
        $filename = 'audit_logs_' . now()->format('Y-m-d') . '.csv';
        
        // Log this export to audit trail
        AuditService::log(
            "Exported audit logs to CSV", 
            'System', 
            null,
            [
                'filters' => $request->all(),
                'record_count' => $logs->count(),
                'filename' => $filename
            ]
        );
        
        // Create and return the CSV file
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];
        
        return response()->streamDownload(function () use ($csvContent) {
            echo $csvContent;
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
    
    /**
     * Show details for a specific audit log entry
     * 
     * @param int $id
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function show($id, Request $request)
    {
        $log = AuditLog::with('user')->findOrFail($id);
        
        // Parse the details JSON for better display
        $details = json_decode($log->details, true) ?? [];
        
        // Log this access
        // AuditService::log(
        //     "Viewed detailed audit log entry #{$id}", 
        //     'System', 
        //     null,
        //     [
        //         'log_id' => $id,
        //         'datetime' => $log->datetime,
        //         'action' => $log->action_description
        //     ]
        // );
        
        return view('audit_log.audit_log_detail', compact('log', 'details'));
    }
    
    /**
     * Get the most common action types from the logs
     * 
     * @return \Illuminate\Support\Collection
     */
    private function getCommonActionTypes()
    {
        // Extract action types by looking at the first word of action descriptions
        return AuditLog::select(DB::raw('SUBSTRING_INDEX(action_description, " ", 1) as action_type'))
            ->groupBy('action_type')
            ->orderByRaw('COUNT(*) DESC')
            ->limit(10)
            ->pluck('action_type');
    }
}