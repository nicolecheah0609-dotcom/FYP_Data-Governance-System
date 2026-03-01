@extends('layouts.dash')

@section('content')
<style>
    .audit-detail-container {
        padding: 20px;
        background-color: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }
    
    .audit-detail-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 1px solid #eee;
    }
    
    .audit-detail-title {
        font-size: 22px;
        font-weight: bold;
    }
    
    .back-link {
        padding: 8px 15px;
        background-color: #f0f0f0;
        border-radius: 4px;
        text-decoration: none;
        color: #333;
    }
    
    .audit-info {
        margin-bottom: 30px;
    }
    
    .audit-info-row {
        display: flex;
        margin-bottom: 10px;
    }
    
    .audit-info-label {
        font-weight: bold;
        width: 150px;
        padding-right: 20px;
    }
    
    .audit-info-value {
        flex: 1;
    }
    
    .module-badge {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 500;
    }
    
    .module-data {
        background-color: #e1f5fe;
        color: #0277bd;
    }
    
    .module-policy {
        background-color: #e8f5e9;
        color: #2e7d32;
    }
    
    .module-user {
        background-color: #fff3e0;
        color: #e65100;
    }
    
    .module-system {
        background-color: #f3e5f5;
        color: #7b1fa2;
    }
    
    .details-section {
        margin-top: 20px;
    }
    
    .details-section h3 {
        font-size: 18px;
        margin-bottom: 15px;
        padding-bottom: 5px;
        border-bottom: 1px solid #eee;
    }
    
    .details-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .details-table th, .details-table td {
        padding: 10px;
        text-align: left;
        border-bottom: 1px solid #eee;
    }
    
    .details-table th {
        background-color: #f9f9f9;
        font-weight: bold;
    }
    
    .json-container {
        background-color: #f8f8f8;
        padding: 15px;
        border-radius: 4px;
        font-family: monospace;
        white-space: pre-wrap;
        overflow-x: auto;
    }
</style>

<div class="audit-detail-container">
    <div class="audit-detail-header">
        <div class="audit-detail-title">Audit Log Detail</div>
        <a href="{{ url()->previous() }}" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Audit Logs
        </a>
    </div>
    
    <div class="audit-info">
        <div class="audit-info-row">
            <div class="audit-info-label">Date & Time:</div>
            <div class="audit-info-value">{{ \Carbon\Carbon::parse($log->datetime)->format('d/m/Y H:i:s') }}</div>
        </div>
        
        <div class="audit-info-row">
            <div class="audit-info-label">User:</div>
            <div class="audit-info-value">{{ $log->user ? $log->user->name : 'System' }}</div>
        </div>
        
        <div class="audit-info-row">
            <div class="audit-info-label">Module:</div>
            <div class="audit-info-value">
                @if($log->module == 'Data Catalog')
                    <span class="module-badge module-data">{{ $log->module }}</span>
                @elseif($log->module == 'Policy Management')
                    <span class="module-badge module-policy">{{ $log->module }}</span>
                @elseif($log->module == 'User Management')
                    <span class="module-badge module-user">{{ $log->module }}</span>
                @else
                    <span class="module-badge module-system">{{ $log->module }}</span>
                @endif
            </div>
        </div>
        
        <div class="audit-info-row">
            <div class="audit-info-label">Action:</div>
            <div class="audit-info-value">{{ $log->action_description }}</div>
        </div>
        
        @if($log->record_id)
        <div class="audit-info-row">
            <div class="audit-info-label">Record ID:</div>
            <div class="audit-info-value">{{ $log->record_id }}</div>
        </div>
        @endif
        
        <div class="audit-info-row">
            <div class="audit-info-label">IP Address:</div>
            <div class="audit-info-value">{{ $log->ip_address ?? 'Not recorded' }}</div>
        </div>
    </div>
    
    @if(!empty($details))
    <div class="details-section">
        <h3>Additional Details</h3>
        
        @if(isset($details['changes']) && is_array($details['changes']))
            <table class="details-table">
                <thead>
                    <tr>
                        <th>Field</th>
                        <th>Old Value</th>
                        <th>New Value</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($details['changes'] as $field => $value)
                        <tr>
                            <td>{{ ucfirst(str_replace('_', ' ', $field)) }}</td>
                            <td>{{ $details['old_values'][$field] ?? 'N/A' }}</td>
                            <td>{{ $value }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="json-container">{{ json_encode($details, JSON_PRETTY_PRINT) }}</div>
        @endif
    </div>
    @endif
</div>
@endsection