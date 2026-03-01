@extends('layouts.dash')

@section('content')
<style>
    .table-responsive {
        overflow-x: auto;
        margin-bottom: 30px;
    }
    
    .audit-log-table {
        width: 100%;
        border-collapse: collapse;
        background-color: #ffffff;
        margin-top: 20px;
        font-size: 14px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }

    .audit-log-table th, .audit-log-table td {
        padding: 18px 18px; /* Increased padding */
        text-align: left;
        border-bottom: 1px solid #eaeaea;
    }
    
    .audit-log-table th {
        background-color: #f5f7f9;
        font-weight: 600;
        color: #444;
        text-transform: uppercase;
        font-size: 12px;
        letter-spacing: 0.5px;
    }
    .audit-log-title {
        font-size: 22px;
        font-weight: bold;
        margin-bottom: 20px;
    }
    
    .filter-container {
        background-color: #f9f9f9;
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 20px;
        display: none; /* Hide filters by default */
        transition: all 0.3s ease;
    }
    
    .filter-container.show {
        display: block;
    }
    
    .filter-toggle-btn {
        padding: 8px 12px;
        background-color: #007bff;
        color: white;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        font-size: 14px;
    }
    .filter-toggle-btn i {
        margin-right: 5px;
    }
    
    .filter-toggle-btn:hover {
        background-color: #0069d9;
    }
    
    .header-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }
    
    .active-filters {
        background-color: #e9f7fe;
        padding: 10px;
        border-radius: 8px;
        margin-bottom: 15px;
        font-size: 14px;
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
    }
    .audit-log-table tbody tr:hover {
        background-color: #f9f9f9;
    }
    
    /* Make action description column wider */
    .audit-log-table th:nth-child(4),
    .audit-log-table td:nth-child(4) {
        min-width: 300px;
        max-width: 400px;
    }
    
    .filter-badge {
        background-color: #fff;
        border: 1px solid #ccc;
        border-radius: 30px;
        padding: 4px 10px;
        font-size: 12px;
        color: #555;
        display: flex;
        align-items: center;
    }
    
    .filter-badge i {
        color: #999;
        margin-left: 5px;
        cursor: pointer;
    }
    
    .filter-badge i:hover {
        color: #d9534f;
    }
    .filter-row {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 15px;
    }
    
    .filter-group {
        display: flex;
        flex-direction: column;
        min-width: 200px;
    }
    
    .filter-group label {
        margin-bottom: 5px;
        font-weight: 500;
        font-size: 14px;
    }
    
    .filter-select, .filter-input {
        padding: 8px;
        border-radius: 4px;
        border: 1px solid #ccc;
        width: 100%;
    }
    
    .filter-buttons {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 15px;
        padding-top: 15px;
        border-top: 1px solid #eaeaea;
    }
    
    .filter-buttons > div {
        display: flex;
        gap: 10px;
        align-items: center;
    }
    
    .module-badge {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 15px;
        font-size: 13px;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    /* Existing module colors */
    .module-data {
        background-color: #e1f5fe;
        color: #0277bd;
        border: 1px solid #81d4fa;
    }
    
    .module-policy {
        background-color: #e8f5e9;
        color: #2e7d32;
        border: 1px solid #a5d6a7;
    }
    
    .module-user {
        background-color: #fff3e0;
        color: #e65100;
        border: 1px solid #ffcc02;
    }
    
    .module-system {
        background-color: #f3e5f5;
        color: #7b1fa2;
        border: 1px solid #ce93d8;
    }
    
    .module-auth {
        background-color: #fff3cd;
        color: #856404;
        border: 1px solid #ffeaa7;
    }

    /* NEW: Database Connection module color - Blue theme */
    .module-database-connection {
        background-color: #dbeafe;
        color: #1e40af;
        border: 1px solid #93c5fd;
    }

    /* NEW: Database Backup module color - Green theme */
    .module-database-backup {
        background-color: #d1fae5;
        color: #065f46;
        border: 1px solid #6ee7b7;
    }

    .module-default {
        background-color: #f8f9fa;
        color: #6c757d;
        border: 1px solid #dee2e6;
    }
    
    .actions-cell {
        text-align: center;
    }
    .btn-primary {
        padding: 10px 16px;
        background-color: #007bff;
        color: white;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 500;
        transition: background-color 0.2s ease;
        display: inline-block;
        text-decoration: none;
    }
    
    .btn-primary:hover {
        background-color: #0069d9;
    }
    
    .view-details-btn {
        padding: 8px 14px;
        background-color: #f0f0f0;
        border: 1px solid #ddd;
        border-radius: 4px;
        color: #333;
        text-decoration: none;
        font-size: 13px;
        font-weight: 500;
        transition: all 0.2s ease;
        display: inline-block;
        text-align: center;
        min-width: 100px;
    }
    
    .view-details-btn:hover {
        background-color: #e0e0e0;
        border-color: #ccc;
        color: #007bff;
    }
    /* Make the table container take up more space */
    .main-content {
        padding: 25px;
        max-width: 1200px; /* Increased from any smaller value */
        margin: 0 auto;
    }
    
    /* Improve spacing around pagination */
    .pagination-container {
        margin-top: 25px;
        display: flex;
        justify-content: center;
    }
    
    .reset-btn:hover {
        background-color: #e2e6ea;
        border-color: #dde2e6;
    }
    
</style>

<div class="main-content">
    <div class="header-actions">
        <div class="audit-log-title">Audit Log</div>
        <button id="filterToggleBtn" class="filter-toggle-btn">
            <i class="fas fa-filter"></i> Show Filters
        </button>
    </div>
    
    <!-- Active filters display (shown only when filters are applied) -->
    @if(request()->anyFilled(['module', 'user_id', 'action_type', 'start_date', 'end_date']))
    <div class="active-filters">
        <strong>Active Filters:</strong>
        
        @if(request('module'))
        <div class="filter-badge">
            Module: {{ request('module') }}
            <a href="{{ route('audit.log', request()->except('module')) }}"><i class="fas fa-times"></i></a>
        </div>
        @endif
        
        @if(request('user_id'))
        <div class="filter-badge">
            User: {{ $users->firstWhere('id', request('user_id'))->name ?? 'Unknown' }}
            <a href="{{ route('audit.log', request()->except('user_id')) }}"><i class="fas fa-times"></i></a>
        </div>
        @endif
        
        @if(request('action_type'))
        <div class="filter-badge">
            Action: {{ request('action_type') }}
            <a href="{{ route('audit.log', request()->except('action_type')) }}"><i class="fas fa-times"></i></a>
        </div>
        @endif
        
        @if(request('start_date') || request('end_date'))
        <div class="filter-badge">
            Date: {{ request('start_date') ?? 'Any' }} to {{ request('end_date') ?? 'Any' }}
            <a href="{{ route('audit.log', request()->except(['start_date', 'end_date'])) }}"><i class="fas fa-times"></i></a>
        </div>
        @endif
        
        <a href="{{ route('audit.log') }}" class="filter-badge">
            Clear All <i class="fas fa-times"></i>
        </a>
    </div>
    @endif
    
    <div id="filterContainer" class="filter-container {{ request()->anyFilled(['module', 'user_id', 'action_type', 'start_date', 'end_date']) ? 'show' : '' }}">
        <form action="{{ route('audit.log') }}" method="GET">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="module">Module:</label>
                    <select id="module" name="module" class="filter-select">
                        <option value="">All Modules</option>
                        <option value="Data Catalog" {{ request('module') == 'Data Catalog' ? 'selected' : '' }}>Data Catalog</option>
                        <option value="Policy Management" {{ request('module') == 'Policy Management' ? 'selected' : '' }}>Policy Management</option>
                        <option value="Database Connection" {{ request('module') == 'Database Connection' ? 'selected' : '' }}>Database Connection</option>
                        <option value="Database Backup" {{ request('module') == 'Database Backup' ? 'selected' : '' }}>Database Backup</option>
                        <option value="Authentication" {{ request('module') == 'Authentication' ? 'selected' : '' }}>Authentication</option>
                        <option value="User Management" {{ request('module') == 'User Management' ? 'selected' : '' }}>User Management</option>
                        <option value="System" {{ request('module') == 'System' ? 'selected' : '' }}>System</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="user_id">User:</label>
                    <select id="user_id" name="user_id" class="filter-select">
                        <option value="">All Users</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                {{ $user->first_name }} {{ $user->last_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="action_type">Action Type:</label>
                    <select id="action_type" name="action_type" class="filter-select">
                        <option value="">All Actions</option>
                        @foreach ($actionTypes as $action)
                            <option value="{{ $action }}" {{ request('action_type') == $action ? 'selected' : '' }}>{{ ucfirst($action) }}</option>
                        @endforeach
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="start_date">From Date:</label>
                    <input 
                        type="date" 
                        id="start_date" 
                        name="start_date" 
                        class="filter-input" 
                        value="{{ request('start_date') }}"
                        min="{{ $dateRange['min'] ?? '' }}" 
                        max="{{ $dateRange['max'] ?? '' }}"
                    >
                </div>
                
                <div class="filter-group">
                    <label for="end_date">To Date:</label>
                    <input 
                        type="date" 
                        id="end_date" 
                        name="end_date" 
                        class="filter-input" 
                        value="{{ request('end_date') }}"
                        min="{{ $dateRange['min'] ?? '' }}" 
                        max="{{ $dateRange['max'] ?? '' }}"
                    >
                </div>
            </div>
            
            <div class="filter-buttons">
                <div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-check"></i> Apply Filters
                    </button>
                    <a href="{{ route('audit.log') }}" class="reset-btn">
                        <i class="fas fa-undo"></i> Reset All
                    </a>
                </div>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="audit-log-table">
            <thead>
                <tr>
                    <th width="15%">Date & Time</th>
                    <th width="15%">User</th>
                    <th width="15%">Module</th>
                    <th width="35%">Action Description</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($auditLogs as $log)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($log->datetime)->format('d/m/Y H:i:s') }}</td>
                    <td>{{ $log->user ? ($log->user->first_name . ' ' . $log->user->last_name) : 'System' }}</td>
                    <td>
                        @if($log->module == 'Data Catalog')
                            <span class="module-badge module-data">{{ $log->module }}</span>
                        @elseif($log->module == 'Policy Management')
                            <span class="module-badge module-policy">{{ $log->module }}</span>
                        @elseif($log->module == 'Database Connection')
                            <span class="module-badge module-database-connection">{{ $log->module }}</span>
                        @elseif($log->module == 'Database Backup')
                            <span class="module-badge module-database-backup">{{ $log->module }}</span>
                        @elseif($log->module == 'Authentication')
                            <span class="module-badge module-auth">{{ $log->module }}</span>
                        @elseif($log->module == 'User Management' || $log->module == 'User Registration')
                            <span class="module-badge module-user">{{ $log->module }}</span>
                        @elseif($log->module == 'System')
                            <span class="module-badge module-system">{{ $log->module }}</span>
                        @else
                            <span class="module-badge module-default">{{ $log->module ?? 'Unknown' }}</span>
                        @endif
                    </td>
                    <td>{{ $log->action_description }}</td>
                </tr>
            @endforeach
                
            @if($auditLogs->isEmpty())
                <tr>
                    <td colspan="4" style="text-align: center; padding: 30px;">No audit logs found matching your criteria.</td>
                </tr>
            @endif
            </tbody>
        </table>
    </div>
    
    <div class="pagination-container">
        {{ $auditLogs->links() }}
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle filter visibility
    const filterToggleBtn = document.getElementById('filterToggleBtn');
    const filterContainer = document.getElementById('filterContainer');
    
    filterToggleBtn.addEventListener('click', function() {
        filterContainer.classList.toggle('show');
        
        if (filterContainer.classList.contains('show')) {
            filterToggleBtn.innerHTML = '<i class="fas fa-times"></i> Hide Filters';
        } else {
            filterToggleBtn.innerHTML = '<i class="fas fa-filter"></i> Show Filters';
        }
    });
    
    // Auto-submit form when certain filters change
    const autoSubmitFilters = ['module', 'user_id', 'action_type'];
    
    autoSubmitFilters.forEach(filter => {
        const element = document.getElementById(filter);
        if (element) {
            element.addEventListener('change', function() {
                this.form.submit();
            });
        }
    });
    
    // Validate date range
    const startDate = document.getElementById('start_date');
    const endDate = document.getElementById('end_date');
    
    if (startDate && endDate) {
        startDate.addEventListener('change', function() {
            if (endDate.value && this.value > endDate.value) {
                endDate.value = this.value;
            }
        });
        
        endDate.addEventListener('change', function() {
            if (startDate.value && this.value < startDate.value) {
                startDate.value = this.value;
            }
        });
    }
});
</script>
@endsection