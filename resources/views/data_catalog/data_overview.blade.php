@extends('layouts.dash')

@section('content')

<!-- Add debug section temporarily -->
<!-- <div style="background: yellow; padding: 10px; margin: 10px; border: 1px solid red;">
    <strong>DATA OVERVIEW DEBUG INFO:</strong><br>
    User Role: {{ Auth::user()->roles ?? 'NOT SET' }}<br>
    User ID: {{ Auth::id() }}<br>
    User Email: {{ Auth::user()->email ?? 'NOT SET' }}
    @php
        $originalRole = Auth::user()->roles ?? 'data_analyst';
        $userRole = strtolower(str_replace(' ', '_', $originalRole));
        $canModifyData = in_array($userRole, ['admin', 'data_steward']);
        $canViewRestricted = $canViewRestricted ?? $canModifyData;
    @endphp
    Normalized Role: "{{ $userRole }}"<br>
    Can Modify Data: {{ $canModifyData ? 'TRUE' : 'FALSE' }}<br>
    Can View Restricted: {{ $canViewRestricted ? 'TRUE' : 'FALSE' }}
</div> -->

<style>
    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
        background-color: #f9fafb;
    }
    
    .header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 20px;
    }
    
    .header h1 {
        font-size: 24px;
        font-weight: bold;
        margin: 0;
        color: #333;
    }
    
    .edit-icon {
        color: #666;
        cursor: pointer;
        transition: color 0.3s;
        margin-left: 10px;
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
    }

    .edit-icon.disabled {
        color: #ccc;
        cursor: not-allowed;
        opacity: 0.5;
    }
    
    .edit-icon:hover:not(.disabled) {
        color: #000;
        background-color: #f0f0f0;
    }
    
    .tabs {
        margin-bottom: 20px;
        border-bottom: 1px solid #e5e7eb;
    }
    
    .tabs ul {
        display: flex;
        list-style: none;
        padding: 0;
        margin: 0;
    }
    
    .tabs li {
        margin-right: 10px;
    }
    
    .tabs a {
        display: inline-block;
        padding: 8px 16px;
        text-decoration: none;
        border-bottom: 2px solid transparent;
    }
    
    .tabs a.active {
        border-bottom: 2px solid #3b82f6;
        color: #3b82f6;
    }
    
    .tab-content {
        background-color: white;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 30px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }
    
    .field-row {
        margin-bottom: 25px;
    }
    
    .field-label {
        display: block;
        font-weight: bold;
        margin-bottom: 8px;
        color: #333;
    }
    
    .field-input {
        width: 100%;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 4px;
        background-color: #fff;
    }
    
    textarea.field-input {
        min-height: 120px;
        resize: vertical;
    }
    
    .two-column {
        display: flex;
        gap: 20px;
    }
    
    .two-column > div {
        flex: 1;
    }
    
    .edit-mode .field-input {
        background-color: #fff;
        border: 1px solid #3b82f6;
    }
    
    .edit-mode .field-input:focus {
        outline: none;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.3);
    }
    
    .buttons-container {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 20px;
    }
    
    .save-button {
        background-color: #4CAF50;
        color: white;
        border: none;
        padding: 8px 16px;
        border-radius: 4px;
        cursor: pointer;
        display: none;
    }
    
    .cancel-button {
        background-color: #f3f4f6;
        color: #4b5563;
        border: 1px solid #d1d5db;
        padding: 8px 16px;
        border-radius: 4px;
        cursor: pointer;
        display: none;
    }
    
    .edit-mode .save-button,
    .edit-mode .cancel-button {
        display: inline-block;
    }
    
    .back-button {
        background-color: #f8d7d7;
        color: #333;
        border: none;
        padding: 10px 20px;
        border-radius: 20px;
        cursor: pointer;
        width: 150px;
        position: fixed;
        bottom: 30px;
        right: 30px;
        z-index: 100;
        text-align: center;
        text-decoration: none;
        font-weight: normal;
    }
    
    .back-button:hover {
        background-color: #ffb6b6;
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
    }
    
    .alert {
        padding: 10px 15px;
        margin-bottom: 20px;
        border-radius: 4px;
    }

    .alert-success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .alert-danger {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .alert-warning {
        background-color: #fff3cd;
        color: #856404;
        border: 1px solid #ffeaa7;
    }

    .alert-info {
        background-color: #d1ecf1;
        color: #0c5460;
        border: 1px solid #bee5eb;
    }

    .access-denied-message {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
        padding: 10px 15px;
        border-radius: 4px;
        margin: 10px 0;
        display: none;
    }
    
    .description-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
    }
    
    .description-header h3 {
        margin: 0;
        font-size: 1.2rem;
        font-weight: bold;
        color: #333;
    }

    .description-header i {
        color: #666;
        cursor: pointer;
        padding: 5px;
        border-radius: 50%;
    }

    .description-header i.disabled {
        color: #ccc;
        cursor: not-allowed;
        opacity: 0.5;
    }
    
    .description-header i:hover:not(.disabled) {
        background-color: #f0f0f0;
        color: #000;
    }
    
    #column-details table {
        font-size: 0.9rem;
    }
    
    #column-details th {
        background-color: #f2f2f2;
        font-weight: bold;
    }
    #column-details-edit .buttons-container .save-button,
    #column-details-edit .buttons-container .cancel-button {
        display: inline-block !important;
    }
    .table-container {
        max-height: 500px;
        overflow-x: auto;
        overflow-y: auto;
        margin-bottom: 20px;
        border-radius: 4px;
        border: 1px solid #e5e7eb;
    }

    .table-container table {
        min-width: 100%;
    }

    .table-container th {
        position: sticky;
        top: 0;
        background-color: #f2f2f2;
        z-index: 10;
        box-shadow: 0 1px 2px rgba(0,0,0,0.1);
    }

    .table-container tr:nth-child(even) {
        background-color: #f9f9f9;
    }

    .table-container tr:hover {
        background-color: #f0f4f8;
    }
    #table-edit .field-input {
        border: 1px solid #ccc;
        padding: 4px 6px;
        width: 100%;
        box-sizing: border-box;
    }

    .disabled-btn {
        background-color: #ccc !important;
        color: #666 !important;
        cursor: not-allowed !important;
        opacity: 0.6;
    }

    #table-edit .field-input:focus {
        border-color: #3b82f6;
        outline: none;
    }

    #table-edit .buttons-container .save-button,
    #table-edit .buttons-container .cancel-button {
        display: inline-block !important;
    }

    /* NEW STYLES FOR RESTRICTED ACCESS */
    .table-warning {
        background-color: rgba(255, 193, 7, 0.1) !important;
    }

    .bg-warning {
        background-color: rgba(255, 193, 7, 0.3) !important;
    }

    .bg-light {
        background-color: #f8f9fa !important;
    }

    .text-muted {
        color: #6c757d !important;
    }

    .text-danger {
        color: #dc3545 !important;
    }

    .badge {
        display: inline-block;
        padding: 0.25em 0.4em;
        font-size: 0.75em;
        font-weight: 700;
        line-height: 1;
        text-align: center;
        white-space: nowrap;
        vertical-align: baseline;
        border-radius: 0.25rem;
    }

    .badge-danger {
        color: #fff;
        background-color: #dc3545;
    }

    .badge-success {
        color: #fff;
        background-color: #28a745;
    }

    .badge-info {
        color: #fff;
        background-color: #17a2b8;
    }

    .fas.fa-lock {
        font-size: 0.8em;
        margin-left: 5px;
    }

    .table-responsive {
        display: block;
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .table {
        width: 100%;
        margin-bottom: 1rem;
        color: #212529;
        border-collapse: collapse;
    }

    .table th,
    .table td {
        padding: 0.75rem;
        vertical-align: top;
        border-top: 1px solidrgb(13, 14, 14);
        border: 1px solidrgb(10, 10, 10);
    }

    .table thead th {
        vertical-align: bottom;
        border-bottom: 2px solid #dee2e6;
        background-color: #f8f9fa;
    }

    .table-striped tbody tr:nth-of-type(odd) {
        background-color: rgba(0, 0, 0, 0.05);
    }

    .table-bordered {
        border: 1px solid #dee2e6;
    }

    .table-hover tbody tr:hover {
        color: #212529;
        background-color: rgba(0, 0, 0, 0.075);
    }

    .thead-dark th {
        color: #000;
        background-color: #343a40;
        border-color: #454d55;
    }

    .btn {
        display: inline-block;
        font-weight: 400;
        color: #212529;
        text-align: center;
        vertical-align: middle;
        cursor: pointer;
        background-color: transparent;
        border: 1px solid transparent;
        padding: 0.375rem 0.75rem;
        font-size: 1rem;
        line-height: 1.5;
        border-radius: 0.25rem;
        text-decoration: none;
    }

    .btn-sm {
        padding: 0.25rem 0.5rem;
        font-size: 0.875rem;
        line-height: 1.5;
        border-radius: 0.2rem;
    }

    .btn-outline-primary {
        color: #007bff;
        border-color: #007bff;
    }

    .btn-outline-primary:hover {
        color: #fff;
        background-color: #007bff;
        border-color: #007bff;
    }
</style>

<!-- Success/Error Messages -->
<!-- @if(session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger">
        {{ session('error') }}
    </div>
@endif -->

<!-- Access denied message container -->
<!-- <div id="access-denied-message" class="access-denied-message">
    <strong>Access Denied:</strong> <span id="access-denied-text"></span>
</div>

@php
    // Determine user permissions
    $originalRole = Auth::user()->roles ?? 'data_analyst';
    $userRole = strtolower(str_replace(' ', '_', $originalRole));
    $canModifyData = in_array($userRole, ['admin', 'data_steward']);
    $canViewRestricted = $canViewRestricted ?? $canModifyData;
@endphp -->

<div class="container">
    <div class="header">
        <div style="flex:1;">
            <!-- View mode - always show by default -->
            <h1 id="view-data-name" style="margin-bottom:0;">{{ $dataDetail->data_name ?? 'Employee' }}</h1>
            
            <!-- Edit mode - only render if user can modify, hidden by default -->
            @if($canModifyData)
                <div id="edit-data-name" style="display:none;">
                    <input type="text" id="data-name-input" class="field-input" value="{{ $dataDetail->data_name ?? 'Employee' }}" style="font-size:24px;font-weight:bold;width:100%;padding:5px;">
                </div>
            @endif
        </div>
        <div style="display: flex; gap: 10px; align-items: center;">
            @if($canModifyData)
                <a href="{{ route('data_catalog.extract_form', ['id' => $dataDetail->id]) }}" class="btn btn-secondary" style="padding: 8px 12px; background-color: #4a5568; color: white; text-decoration: none; border-radius: 4px; font-size: 14px; display: flex; align-items: center;">
                    <i class="fas fa-filter" style="margin-right: 5px;"></i> Extract Columns
                </a>
                <a href="{{ route('data_catalog.multi_extract_form') }}" class="btn btn-secondary" style="padding: 8px 12px; background-color: #6b46c1; color: white; text-decoration: none; border-radius: 4px; font-size: 14px; display: flex; align-items: center;">
                    <i class="fas fa-object-group" style="margin-right: 5px;"></i> Combine Data
                </a>
                <div class="edit-icon" id="editToggle" action="{{ route('data_catalog.update', ['id' => $dataDetail->id]) }}">
                    <i class="fas fa-edit"></i>
                </div>
            @else
                <button class="btn btn-secondary disabled-btn" onclick="showAccessDeniedMessage('extract')" style="padding: 8px 12px; background-color: #ccc; color: #666; border: none; border-radius: 4px; font-size: 14px; display: flex; align-items: center; cursor: not-allowed;">
                    <i class="fas fa-filter" style="margin-right: 5px;"></i> Extract Columns
                </button>
                <button class="btn btn-secondary disabled-btn" onclick="showAccessDeniedMessage('combine')" style="padding: 8px 12px; background-color: #ccc; color: #666; border: none; border-radius: 4px; font-size: 14px; display: flex; align-items: center; cursor: not-allowed;">
                    <i class="fas fa-object-group" style="margin-right: 5px;"></i> Combine Data
                </button>
                <div class="edit-icon disabled" onclick="showAccessDeniedMessage('edit_overview')" title="You don't have permission to edit data">
                    <i class="fas fa-edit"></i>
                </div>
            @endif
        </div>
    </div>

    <!-- Tabs -->
    <div class="tabs">
        <ul>
            <li><a href="#overview" class="active">Overview</a></li>
            <li><a href="#column-details">Column Details</a></li>
            <li><a href="#table">Table</a></li>
        </ul>
    </div>

    <!-- Overview Section -->
    <div id="overview" class="tab-content">
        @if($canModifyData)
            <form id="editForm" action="{{ route('data_catalog.update', ['id' => $dataDetail->id]) }}" method="POST">
                @csrf
                @method('PUT')
                
                <input type="hidden" id="data_name_hidden" name="data_name" value="{{ $dataDetail->data_name ?? 'Employee' }}">
                <!-- Description (full width) -->
                <div class="field-row">
                    <label class="field-label">Description</label>
                    <textarea class="field-input" name="data_description" readonly>{{ $dataDetail->data_description ?? 'No record' }}</textarea>
                </div>
                
                <!-- Owner and Subject Matter Expert (side by side) -->
                <div class="two-column">
                    <div class="field-row">
                        <label class="field-label">Owner</label>
                        <input type="text" class="field-input" name="data_owner" value="{{ $dataDetail->data_owner ?? 'No record' }}" readonly>
                    </div>
                    
                    <div class="field-row">
                        <label class="field-label">Subject Matter Expert</label>
                        <input type="text" class="field-input" name="data_subject_matter_expert" value="{{ $dataDetail->data_subject_matter_expert ?? 'No record' }}" readonly>
                    </div>
                </div>
                
                <!-- Abstract (full width, below the two fields above) -->
                <div class="field-row">
                    <label class="field-label">Abstract</label>
                    <textarea class="field-input" readonly>{{ $fileAnalysis ?? 'No file analysis available' }}</textarea>
                </div>
                
                <div class="buttons-container">
                    <button type="button" class="cancel-button" id="cancelEdit">Cancel</button>
                    <button type="submit" class="save-button">Save Changes</button>
                </div>
            </form>
        @else
            <!-- Read-only view for data analysts -->
            <div class="field-row">
                <label class="field-label">Description</label>
                <textarea class="field-input" readonly>{{ $dataDetail->data_description ?? 'No record' }}</textarea>
            </div>
            
            <div class="two-column">
                <div class="field-row">
                    <label class="field-label">Owner</label>
                    <input type="text" class="field-input" value="{{ $dataDetail->data_owner ?? 'No record' }}" readonly>
                </div>
                
                <div class="field-row">
                    <label class="field-label">Subject Matter Expert</label>
                    <input type="text" class="field-input" value="{{ $dataDetail->data_subject_matter_expert ?? 'No record' }}" readonly>
                </div>
            </div>
            
            <div class="field-row">
                <label class="field-label">Abstract</label>
                <textarea class="field-input" readonly>{{ $fileAnalysis ?? 'No file analysis available' }}</textarea>
            </div>
        @endif
    </div>

    <!-- Column Details Section (Hidden initially) -->
    <div id="column-details" class="tab-content" style="display: none;">
        <div class="description-header">
            <h3>Column Details</h3>
            @if($canModifyData)
                <i class="fas fa-edit" id="columnEditToggle"></i>
            @else
                <i class="fas fa-edit disabled" onclick="showAccessDeniedMessage('edit_columns')" title="You don't have permission to edit column details"></i>
            @endif
        </div>

        <div id="column-details-view">
            @if(!empty($columnDetails))
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Column #</th>
                                <th>Column Name</th>
                                <th>Description</th>
                                <th>Data Type</th>
                                <th>Access Level</th>
                                <!-- @if($canViewRestricted)
                                    <th>Actions</th>
                                @endif -->
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($columnDetails as $column)
                                <tr class="{{ ($column['is_restricted'] ?? ($column['col_restriction'] === 'Restricted')) && !$canViewRestricted ? 'table-warning' : '' }}">
                                    <td>{{ $column['col_num'] }}</td>
                                    <td>
                                        {{ $column['col_name'] }}
                                        @if(($column['is_restricted'] ?? ($column['col_restriction'] === 'Restricted')))
                                            <i class="fas fa-lock text-danger" title="Restricted Access"></i>
                                        @endif
                                    </td>
                                    <td>
                                        @if(($column['is_restricted'] ?? ($column['col_restriction'] === 'Restricted')) && !$canViewRestricted)
                                            <span class="text-muted">Restricted - Contact admin for access</span>
                                        @else
                                            {{ $column['col_description'] }}
                                        @endif
                                    </td>
                                    <td>{{ $column['col_data_type'] }}</td>
                                    <td>
                                        @if($column['col_restriction'] === 'Restricted')
                                            <span class="badge badge-danger">
                                                <i class="fas fa-shield-alt"></i> Restricted
                                            </span>
                                        @elseif($column['col_restriction'] === 'Editable')
                                            <span class="badge badge-success">
                                                <i class="fas fa-edit"></i> Editable
                                            </span>
                                        @else
                                            <span class="badge badge-info">
                                                <i class="fas fa-eye"></i> Viewable
                                            </span>
                                        @endif
                                    </td>
                                    <!-- @if($canViewRestricted)
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" onclick="editColumn({{ $column['id'] ?? $column['col_num'] }})">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                        </td>
                                    @endif -->
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> No column details available.
                </div>
            @endif
        </div>

        @if($canModifyData)
            <!-- Column details edit mode (hidden by default, only shown if user can modify) -->
            <div id="column-details-edit" style="display: none;">
                <form action="{{ route('data_catalog.update_columns', ['id' => $dataDetail->id]) }}" method="POST">
                    @csrf
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Col Num</th>
                                    <th>Col Name</th>
                                    <th>Col Description</th>
                                    <th>Col Data Type</th>
                                    <th>Col Restriction</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($columnDetails as $index => $column)
                                    <tr>
                                        <input type="hidden" name="columns[{{ $index }}][id]" value="{{ $column['id'] ?? '' }}">
                                        <td>
                                            {{ $column['col_num'] }}
                                            <input type="hidden" name="columns[{{ $index }}][col_num]" value="{{ $column['col_num'] }}">
                                        </td>
                                        <td>
                                            {{ $column['col_name'] }}
                                            <input type="hidden" name="columns[{{ $index }}][col_name]" value="{{ $column['col_name'] }}">
                                        </td>
                                        <td>
                                            <input type="text" class="field-input" name="columns[{{ $index }}][col_description]" 
                                                value="{{ $column['col_description'] }}" style="width: 100%;">
                                        </td>
                                        <td>
                                            <select name="columns[{{ $index }}][col_data_type]" class="field-input" style="width: 100%;">
                                                <option value="String" {{ $column['col_data_type'] == 'String' ? 'selected' : '' }}>String</option>
                                                <option value="Integer" {{ $column['col_data_type'] == 'Integer' ? 'selected' : '' }}>Integer</option>
                                                <option value="Decimal" {{ $column['col_data_type'] == 'Decimal' ? 'selected' : '' }}>Decimal</option>
                                                <option value="Boolean" {{ $column['col_data_type'] == 'Boolean' ? 'selected' : '' }}>Boolean</option>
                                                <option value="Date/Time" {{ $column['col_data_type'] == 'Date/Time' ? 'selected' : '' }}>Date/Time</option>
                                            </select>
                                        </td>
                                        <td>
                                            <select name="columns[{{ $index }}][col_restriction]" class="field-input" style="width: 100%;">
                                                <option value="Viewable" {{ $column['col_restriction'] == 'Viewable' ? 'selected' : '' }}>Viewable</option>
                                                <option value="Editable" {{ $column['col_restriction'] == 'Editable' ? 'selected' : '' }}>Editable</option>
                                                <option value="Restricted" {{ $column['col_restriction'] == 'Restricted' ? 'selected' : '' }}>Restricted</option>
                                            </select>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" style="text-align: center;">No column information available</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="buttons-container">
                        <button type="button" class="cancel-button" id="cancelColumnEdit">Cancel</button>
                        <button type="submit" class="save-button">Save Changes</button>
                    </div>
                </form>
            </div>
        @endif
    </div>

    <!-- Table Section (Hidden initially) -->
    <div id="table" class="tab-content" style="display: none;">
        <div class="description-header">
            <h3>Data Preview</h3>
            @if($canModifyData)
                <i class="fas fa-edit" id="tableEditToggle"></i>
            @else
                <i class="fas fa-edit disabled" onclick="showAccessDeniedMessage('edit_table')" title="You don't have permission to edit table data"></i>
            @endif
        </div>
        
        <!-- View mode for table -->
        <div id="table-view">
            @if(!empty($tableData))
                @if(!$canViewRestricted)
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Note:</strong> Some data may be masked or encrypted due to access restrictions. 
                        Contact your administrator for full access to restricted columns.
                    </div>
                @endif
                
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="thead-dark">
                            <tr>
                                @foreach($columnDetails as $column)
                                    <th class="{{ (($column['is_restricted'] ?? ($column['col_restriction'] === 'Restricted')) && !$canViewRestricted) ? 'bg-warning' : '' }}">
                                        {{ $column['col_name'] }}
                                        @if(($column['is_restricted'] ?? ($column['col_restriction'] === 'Restricted')))
                                            <i class="fas fa-lock text-danger" title="Restricted Column"></i>
                                        @endif
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($tableData as $rowIndex => $row)
                                <tr>
                                    @foreach($row as $cellIndex => $cell)
                                        @php
                                            $isRestricted = isset($columnDetails[$cellIndex]) && 
                                                           (($columnDetails[$cellIndex]['is_restricted'] ?? ($columnDetails[$cellIndex]['col_restriction'] === 'Restricted')) && 
                                                           !$canViewRestricted);
                                        @endphp
                                        <td class="{{ $isRestricted ? 'bg-light text-muted' : '' }}">
                                            @if($isRestricted)
                                                <span title="Restricted data - masked for security">
                                                    {{ $cell }}
                                                </span>
                                            @else
                                                {{ $cell }}
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                
                @if($hasMoreRows ?? false)
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        Showing first 100 rows. Download the full file to see all data.
                    </div>
                @endif
            @else
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> No preview data available.
                </div>
            @endif
        </div>
        
        @if($canModifyData)
            <!-- Table edit mode (hidden by default, only shown if user can modify) -->
            <div id="table-edit" style="display: none;">
                <form action="{{ route('data_catalog.update_table_data', ['id' => $dataDetail->id]) }}" method="POST">
                    @csrf
                    <div class="table-container" style="max-height: 500px; overflow-x: auto; overflow-y: auto;">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    @if(!empty($columnDetails))
                                        @foreach($columnDetails as $column)
                                            @if($column['col_restriction'] == 'Editable' || $column['col_restriction'] == 'Viewable')
                                                <th style="position: sticky; top: 0; background-color: #f8f9fa;">
                                                    {{ $column['col_name'] }}
                                                    <input type="hidden" name="columns[]" value="{{ $column['id'] ?? $column['col_num'] }}">
                                                </th>
                                            @endif
                                        @endforeach
                                    @else
                                        <th>No columns available</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @if(!empty($tableData) && count($tableData) > 0)
                                    @foreach($tableData as $rowIndex => $row)
                                        <tr>
                                            @foreach($columnDetails as $colIndex => $column)
                                                @if($column['col_restriction'] == 'Editable')
                                                    <td>
                                                        <input type="text" class="field-input" 
                                                            name="data[{{ $rowIndex }}][{{ $column['id'] ?? $column['col_num'] }}]" 
                                                            value="{{ $row[$colIndex] ?? '' }}" 
                                                            style="width: 100%; padding: 4px;">
                                                    </td>
                                                @elseif($column['col_restriction'] == 'Viewable')
                                                    <td>
                                                        {{ $row[$colIndex] ?? 'N/A' }}
                                                        <input type="hidden" name="data[{{ $rowIndex }}][{{ $column['id'] ?? $column['col_num'] }}]" 
                                                            value="{{ $row[$colIndex] ?? '' }}">
                                                    </td>
                                                @endif
                                            @endforeach
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="{{ count($columnDetails ?? []) }}" style="text-align: center;">
                                            No data available to edit
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="buttons-container">
                        <button type="button" class="cancel-button" id="cancelTableEdit">Cancel</button>
                        <button type="submit" class="save-button">Save Changes</button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</div>

<a href="{{ route('data_catalog.data_list') }}" class="back-button">Back</a>

<script>
    // Function to show access denied messages
    function showAccessDeniedMessage(action) {
        const messageContainer = document.getElementById('access-denied-message');
        const messageText = document.getElementById('access-denied-text');
        
        let message = '';
        switch(action) {
            case 'extract':
                message = 'You do not have permission to extract columns from data. This feature is only available to Admins and Data Stewards.';
                break;
            case 'combine':
                message = 'You do not have permission to combine data. This feature is only available to Admins and Data Stewards.';
                break;
            case 'edit_overview':
                message = 'You do not have permission to edit data overview. This feature is only available to Admins and Data Stewards.';
                break;
            case 'edit_columns':
                message = 'You do not have permission to edit column details. This feature is only available to Admins and Data Stewards.';
                break;
            case 'edit_table':
                message = 'You do not have permission to edit table data. This feature is only available to Admins and Data Stewards.';
                break;
            default:
                message = 'You do not have permission to perform this action. This feature is only available to Admins and Data Stewards.';
        }
        
        messageText.textContent = message;
        messageContainer.style.display = 'block';
        
        // Auto-hide the message after 5 seconds
        setTimeout(function() {
            messageContainer.style.display = 'none';
        }, 5000);
        
        // Scroll to top to ensure user sees the message
        window.scrollTo(0, 0);
    }

    // Function to edit individual column (placeholder)
    function editColumn(columnId) {
        console.log('Edit column:', columnId);
        // Implement individual column edit functionality if needed
    }

    document.addEventListener('DOMContentLoaded', function() {
        console.log('DOMContentLoaded fired');
        
        // Tab switching functionality
        const tabs = document.querySelectorAll('.tabs a');
        const tabContents = document.querySelectorAll('.tab-content');
        const backButton = document.querySelector('.back-button');
        
        console.log(`Found ${tabs.length} tabs and ${tabContents.length} tab contents`);
        
        if (tabs && tabs.length > 0) {
            tabs.forEach(tab => {
                if (tab) {
                    tab.addEventListener('click', function(e) {
                        e.preventDefault();
                        
                        // Remove active class from all tabs
                        tabs.forEach(t => t.classList.remove('active'));
                        
                        // Add active class to clicked tab
                        this.classList.add('active');
                        
                        // Hide all tab contents
                        tabContents.forEach(content => {
                            if (content) content.style.display = 'none';
                        });
                        
                        // Show the selected tab content
                        const targetId = this.getAttribute('href').substring(1);
                        const targetElement = document.getElementById(targetId);
                        if (targetElement) {
                            targetElement.style.display = 'block';
                            
                            // Handle data name edit visibility based on active tab
                            const viewDataName = document.getElementById('view-data-name');
                            const editDataName = document.getElementById('edit-data-name');
                            const overview = document.getElementById('overview');
                            
                            if (targetId === 'overview') {
                                // In overview tab, show edit field only if in edit mode
                                if (overview && overview.classList.contains('edit-mode')) {
                                    if (viewDataName) viewDataName.style.display = 'none';
                                    if (editDataName) editDataName.style.display = 'block';
                                } else {
                                    // Not in edit mode, show view mode
                                    if (viewDataName) viewDataName.style.display = 'block';
                                    if (editDataName) editDataName.style.display = 'none';
                                }
                            } else {
                                // In other tabs, ALWAYS show view mode and hide edit
                                if (viewDataName) viewDataName.style.display = 'block';
                                if (editDataName) editDataName.style.display = 'none';
                            }
                        } else {
                            console.error(`Tab content #${targetId} not found`);
                        }
                    });
                }
            });
        }
        
        @if($canModifyData)
            // Edit mode functionality (only if user can modify data)
            const editToggle = document.getElementById('editToggle');
            const cancelEdit = document.getElementById('cancelEdit');
            const editForm = document.getElementById('editForm');
            const overview = document.getElementById('overview');
            
            const viewDataName = document.getElementById('view-data-name');
            const editDataName = document.getElementById('edit-data-name');
            const dataNameInput = document.getElementById('data-name-input');
            const dataNameHidden = document.getElementById('data_name_hidden');
            
            // Store initial data name to restore on cancel
            let initialDataName = '';
            if (dataNameInput) {
                initialDataName = dataNameInput.value;
            }
            
            // Initial form values to restore on cancel
            const initialValues = {};
            if (editForm) {
                const inputs = editForm.querySelectorAll('.field-input');
                if (inputs && inputs.length > 0) {
                    inputs.forEach(input => {
                        initialValues[input.name] = input.value;
                    });
                    
                    // Toggle edit mode when clicking edit icon
                    if (editToggle) {
                        editToggle.addEventListener('click', function() {
                            // Only show data name edit if we're in overview tab
                            const overviewTab = document.querySelector('.tabs a[href="#overview"]');
                            if (overviewTab && overviewTab.classList.contains('active')) {
                                if (viewDataName) viewDataName.style.display = 'none';
                                if (editDataName) editDataName.style.display = 'block';
                            }
                            
                            if (overview) overview.classList.add('edit-mode');
                            inputs.forEach(input => {
                                if (input.name !== '') {
                                    input.removeAttribute('readonly');
                                    input.style.backgroundColor = '#ffffff';
                                }
                            });
                            if (backButton) backButton.style.display = 'none';
                        });
                    }
                    
                    // Cancel edit mode
                    if (cancelEdit) {
                        cancelEdit.addEventListener('click', function() {
                            if (viewDataName) viewDataName.style.display = 'block';
                            if (editDataName) editDataName.style.display = 'none';
                            if (dataNameInput) dataNameInput.value = initialDataName;
                            
                            if (overview) overview.classList.remove('edit-mode');
                            inputs.forEach(input => {
                                input.setAttribute('readonly', true);
                                input.style.backgroundColor = '';
                                input.value = initialValues[input.name];
                            });
                            if (backButton) backButton.style.display = 'block';
                        });
                    }
                }
            }
            
            // Update hidden field when data name changes
            if (dataNameInput && dataNameHidden) {
                dataNameInput.addEventListener('input', function() {
                    dataNameHidden.value = this.value;
                });
            }
            
            // Column edit functionality
            const columnEditToggle = document.getElementById('columnEditToggle');
            const columnDetailsView = document.getElementById('column-details-view');
            const columnDetailsEdit = document.getElementById('column-details-edit');
            const columnDetailsContainer = document.getElementById('column-details');

            if (columnDetailsContainer) {
                columnDetailsContainer.addEventListener('click', function(e) {
                    if (e.target && e.target.id === 'cancelColumnEdit') {
                        if (columnDetailsEdit) columnDetailsEdit.style.display = 'none';
                        if (columnDetailsView) columnDetailsView.style.display = 'block';
                        if (backButton) backButton.style.display = 'block';
                        columnDetailsContainer.classList.remove('edit-mode');
                    }
                });
            }

            if (columnEditToggle && columnDetailsView && columnDetailsEdit && columnDetailsContainer) {
                columnEditToggle.addEventListener('click', function() {
                    columnDetailsView.style.display = 'none';
                    columnDetailsEdit.style.display = 'block';
                    if (backButton) backButton.style.display = 'none';
                    columnDetailsContainer.classList.add('edit-mode');
                });
            }
            
            // Table edit functionality
            const tableEditToggle = document.getElementById('tableEditToggle');
            const tableView = document.getElementById('table-view');
            const tableEdit = document.getElementById('table-edit');
            const tableContainer = document.getElementById('table');

            if (tableContainer) {
                tableContainer.addEventListener('click', function(e) {
                    if (e.target && e.target.id === 'cancelTableEdit') {
                        if (tableEdit) tableEdit.style.display = 'none';
                        if (tableView) tableView.style.display = 'block';
                        if (backButton) backButton.style.display = 'block';
                    }
                });
            }

            if (tableEditToggle && tableView && tableEdit) {
                tableEditToggle.addEventListener('click', function() {
                    tableView.style.display = 'none';
                    tableEdit.style.display = 'block';
                    if (backButton) backButton.style.display = 'none';
                });
            }
        @endif
        
        // Make first tab active by default
        if (tabs && tabs.length > 0) {
            tabs[0].classList.add('active');
            if (tabContents && tabContents.length > 0) {
                tabContents[0].style.display = 'block';
            }
        }
    });
</script>
@endsection