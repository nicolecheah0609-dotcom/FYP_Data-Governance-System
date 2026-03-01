@extends('layouts.dash')

@section('content')

<!-- Add debug section temporarily -->
{{-- <div style="background: yellow; padding: 10px; margin: 10px; border: 1px solid red;">
    <strong>POLICY DETAIL DEBUG INFO:</strong><br>
    User Role: {{ Auth::user()->roles ?? 'NOT SET' }}<br>
    User ID: {{ Auth::id() }}<br>
    User Email: {{ Auth::user()->email ?? 'NOT SET' }}
    @php
        $originalRole = Auth::user()->roles ?? 'data_analyst';
        $userRole = strtolower(str_replace(' ', '_', $originalRole));
        $calculatedCanModify = in_array($userRole, ['admin', 'data_steward']);
    @endphp
    Normalized Role: "{{ $userRole }}"<br>
    Passed canModifyPolicies: {{ isset($canModifyPolicies) ? ($canModifyPolicies ? 'TRUE' : 'FALSE') : 'NOT PASSED' }}<br>
    Calculated canModify: {{ $calculatedCanModify ? 'TRUE' : 'FALSE' }}
</div> --}}

<style>
    .main-content {
        flex: 1;
        padding: 20px 30px;
    }
    
    .header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }
    
    .header h1 {
        color: #666;
        font-weight: normal;
    }
    
    .edit-icon {
        color: #666;
        margin-left: 10px;
        cursor: pointer;
    }

    .edit-icon.disabled {
        color: #ccc;
        cursor: not-allowed;
        opacity: 0.5;
    }
    
    .policy-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 30px;
    }
    
    .policy-table th, .policy-table td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid #eee;
    }
    
    .policy-table th {
        color: #666;
        font-weight: normal;
        font-size: 0.9em;
    }
    
    .section-header {
        display: flex;
        align-items: center;
        color: #666;
        margin: 20px 0 15px 0;
    }
    
    .section-header h2 {
        font-size: 1.1em;
        font-weight: normal;
    }

    .back-button {
        background-color: #f8d7d7;
        color: #333;
        border: none;
        padding: 10px 20px;
        border-radius: 20px;
        cursor: pointer;
        margin-top: 20px;
        width: 150px;
        position: fixed;
        bottom: 30px;
        right: 30px;
        z-index: 100;
        text-decoration: none;
        text-align: center;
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

    .edit-mode {
        background-color: #f9f9f9;
        padding: 5px;
        border-radius: 4px;
    }

    .edit-mode input, .edit-mode textarea, .edit-mode select {
        width: 100%;
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
    }

    .action-buttons {
        display: flex;
        justify-content: flex-end;
        margin-top: 20px;
        gap: 10px;
    }

    .save-button {
        background-color: #4CAF50;
        color: white;
        border: none;
        padding: 8px 20px;
        border-radius: 5px;
        cursor: pointer;
    }

    #edit-policy-name {
        font-size: 18px;
        font-weight: bold;
        color: #333;
        width: 80%;
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
    }

    .cancel-button {
        background-color: #f44336;
        color: white;
        border: none;
        padding: 8px 20px;
        border-radius: 5px;
        cursor: pointer;
    }

    .hidden {
        display: none;
    }

    .error {
        border: 1px solid #f44336 !important;
        background-color: #ffebee !important;
    }

    .staff-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 30px;
    }

    .staff-table th, .staff-table td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid #eee;
    }

    .staff-table th {
        color: #666;
        font-weight: normal;
        font-size: 0.9em;
    }

    .staff-table th:first-child, .staff-table td:first-child {
        width: 40%;
    }

    .staff-table th:nth-child(2), .staff-table td:nth-child(2) {
        width: 20%;
    }

    .staff-table th:nth-child(3), .staff-table td:nth-child(3) {
        width: 30%;
    }

    .staff-table th:nth-child(4), .staff-table td:nth-child(4) {
        width: 10%;
        text-align: center;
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

    .add-icon.disabled, .edit-icon.disabled {
        color: #ccc;
        cursor: not-allowed;
        opacity: 0.5;
    }
</style>

<div class="main-content">
    <!-- Display success/error messages -->
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    <!-- Access denied message container -->
    <div id="access-denied-message" class="access-denied-message">
        <strong>Access Denied:</strong> <span id="access-denied-text"></span>
    </div>

    @php
        // Determine user permissions - use passed variable or calculate
        $finalCanModify = $canModifyPolicies ?? (isset(Auth::user()->roles) && in_array(strtolower(Auth::user()->roles), ['admin', 'data_steward']));
    @endphp

    <div class="header">
        <!-- Display the policy name in view mode -->
        <h1 id="view-policy-name">{{ $policy->policy_name }}</h1>

        <!-- Add an input field for editing the policy name (only if can modify) -->
        @if($finalCanModify)
            <input type="text" id="edit-policy-name" name="policy_name" class="hidden edit-mode" value="{{ $policy->policy_name ?? ''}}">
            <button type="button" id="edit-policy-btn" class="edit-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168l10-10zM11.207 2.5 13.5 4.793 14.793 3.5 12.5 1.207 11.207 2.5zm1.586 3L10.5 3.207 4 9.707V10h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.293l6.5-6.5zm-9.761 5.175-.106.106-1.528 3.821 3.821-1.528.106-.106A.5.5 0 0 1 5 12.5V12h-.5a.5.5 0 0 1-.5-.5V11h-.5a.5.5 0 0 1-.468-.325z"/>
                </svg>
            </button>
        @else
            <button type="button" class="edit-icon disabled" onclick="showAccessDeniedMessage('edit_policy')" title="You don't have permission to edit policies">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168l10-10zM11.207 2.5 13.5 4.793 14.793 3.5 12.5 1.207 11.207 2.5zm1.586 3L10.5 3.207 4 9.707V10h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.293l6.5-6.5zm-9.761 5.175-.106.106-1.528 3.821 3.821-1.528.106-.106A.5.5 0 0 1 5 12.5V12h-.5a.5.5 0 0 1-.5-.5V11h-.5a.5.5 0 0 1-.468-.325z"/>
                </svg>
            </button>
        @endif
    </div>
    
    <table id="view-policy-table" class="policy-table">
        <tr>
            <th>Date Created</th>
            <th>Version</th>
            <th>Owner</th>
            <th>Start Date</th>
            <th>Due Date</th>
            <th>Policy Type</th>
            <th>Description</th>
        </tr>
        <tr>
            <td>{{ $policy->created_at->format('Y-m-d') }}</td>
            <td>{{ $policy->policy_version }}</td>
            <td>{{ $policy->created_by}}</td>
            <td>{{ \Carbon\Carbon::parse($policy->start_date)->format('Y-m-d') }}</td>
            <td>{{ \Carbon\Carbon::parse($policy->end_date)->format('Y-m-d') }}</td>
            <td>{{ $policy->policy_type }}</td>
            <td>{{ $policy->policy_description ?? 'No description available' }}</td>
        </tr>
    </table>

    @if($finalCanModify)
        <!-- Edit Mode Form (only show if user can modify) -->
        <form id="edit-policy-form" action="{{ route('policies.update', $policy->id) }}" method="POST" class="hidden">
            @csrf
            @method('PUT')
            
            <!-- Hidden field to include the policy name from the header -->
            <input type="hidden" name="policy_name" id="policy-name-field" value="{{ $policy->policy_name ?? '' }}">
            <table class="policy-table edit-mode">
                <tr>
                    <th>Date Created</th>
                    <th>Version</th>
                    <th>Owner</th>
                    <th>Start Date</th>
                    <th>Due Date</th>
                    <th>Policy Type</th>
                    <th>Description</th>
                </tr>
                <tr>
                    <td>{{ optional($policy->created_at)->format('Y-m-d') ?? 'N/A' }}</td>
                    <td>
                        <input type="text" name="policy_version" value="{{ $policy->policy_version ?? '' }}">
                    </td>
                    <td>
                        <input type="text" name="created_by" value="{{ $policy->created_by ?? '' }}">
                    </td>
                    <td>
                        <input type="date" name="start_date" value="{{ $policy->start_date ? \Carbon\Carbon::parse($policy->start_date)->format('Y-m-d') : '' }}">
                    </td>
                    <td>
                        <input type="date" name="end_date" value="{{ $policy->end_date ? \Carbon\Carbon::parse($policy->end_date)->format('Y-m-d') : '' }}">
                    </td>
                    <td>
                        <input type="text" name="policy_type" value="{{ $policy->policy_type ?? '' }}">
                    </td>
                    <td>
                        <textarea name="policy_description" rows="3">{{ $policy->policy_description ?? '' }}</textarea>
                    </td>
                </tr>
            </table>
            <div class="action-buttons">
                <button type="button" id="cancel-edit-btn" class="cancel-button">Cancel</button>
                <button type="submit" class="save-button">Save Changes</button>
            </div>
        </form>
    @endif

    <div class="section-header">
        <h2>Staff Involved</h2>
        @if($finalCanModify)
            <button type="button" id="add-staff-btn" class="add-icon" style="margin-left: 10px; border: none; background: none; cursor: pointer;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4z"/>
                </svg>
            </button>
            <button type="button" id="edit-staff-btn" class="edit-icon" style="border: none; background: none; cursor: pointer;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168l10-10zM11.207 2.5 13.5 4.793 14.793 3.5 12.5 1.207 11.207 2.5zm1.586 3L10.5 3.207 4 9.707V10h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.293l6.5-6.5zm-9.761 5.175-.106.106-1.528 3.821 3.821-1.528.106-.106A.5.5 0 0 1 5 12.5V12h-.5a.5.5 0 0 1-.5-.5V11h-.5a.5.5 0 0 1-.468-.325z"/>
                </svg>
            </button>
        @else
            <button type="button" class="add-icon disabled" onclick="showAccessDeniedMessage('add_staff')" style="margin-left: 10px; border: none; background: none; cursor: not-allowed;" title="You don't have permission to add staff">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4z"/>
                </svg>
            </button>
            <button type="button" class="edit-icon disabled" onclick="showAccessDeniedMessage('edit_staff')" style="border: none; background: none; cursor: not-allowed;" title="You don't have permission to edit staff">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168l10-10zM11.207 2.5 13.5 4.793 14.793 3.5 12.5 1.207 11.207 2.5zm1.586 3L10.5 3.207 4 9.707V10h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.293l6.5-6.5zm-9.761 5.175-.106.106-1.528 3.821 3.821-1.528.106-.106A.5.5 0 0 1 5 12.5V12h-.5a.5.5 0 0 1-.5-.5V11h-.5a.5.5 0 0 1-.468-.325z"/>
                </svg>
            </button>
        @endif
    </div>
    
    <!-- View Mode Staff Table -->
    <table id="view-staff-table" class="staff-table">
        <thead>
            <tr>
                <th>Staff</th>
                <th>Position</th>
                <th>Task</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($policy->staff as $staff)
                <tr>
                    <td>{{ $staff->email }}</td>
                    <td>{{ $staff->pivot->position ?? 'No position assigned' }}</td>
                    <td>{{ $staff->pivot->task ?? 'No task assigned' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" style="text-align: center; color: #777; font-style: italic;">No staff assigned to this policy</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    
    @if($finalCanModify)
        <!-- Edit Mode Staff Table Form (only show if user can modify) -->
        <form id="edit-staff-form" action="{{ route('policies.staff.update', $policy->id) }}" method="POST" class="hidden">
            @csrf
            @method('PUT')
            
            <table class="staff-table edit-mode">
                <thead>
                    <tr>
                        <th>Staff</th>
                        <th>Position</th>
                        <th>Task</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="staff-table-body">
                    @forelse ($policy->staff as $index => $staff)
                        <tr>
                            <td>
                                <input type="hidden" name="staff_ids[]" value="{{ $staff->id }}">
                                <input type="text" name="staff_email[]" value="{{ $staff->email }}" readonly>
                            </td>
                            <td>
                                <input type="text" name="positions[]" value="{{ $staff->pivot->position ?? ''}}">
                            </td>
                            <td>
                                <input type="text" name="tasks[]" value="{{ $staff->pivot->task ?? '' }}">
                            </td>
                            <td>
                                <button type="button" class="remove-staff-btn btn-danger" style="background: #f44336; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer;">
                                    Remove
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr id="no-staff-row">
                            <td colspan="4" style="text-align: center; color: #777; font-style: italic;">No staff assigned to this policy</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            
            <div class="action-buttons">
                <button type="button" id="cancel-staff-edit-btn" class="cancel-button">Cancel</button>
                <button type="submit" class="save-button">Save Changes</button>
            </div>
        </form>
        
        <!-- Add Staff Form (only show if user can modify) -->
        <form id="add-staff-form" action="/policies/staff/{{ $policy->id }}/store" method="POST" class="hidden">
            @csrf
            
            <table class="staff-table edit-mode">
                <thead>
                    <tr>
                        <th>Staff</th>
                        <th>Position</th>
                        <th>Task</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="add-staff-table-body">
                    <!-- Template row without required attribute -->
                    <tr id="new-staff-template" class="hidden">
                        <td>
                            <input type="email" name="dummy_email" class="staff-email" placeholder="Enter staff email">
                        </td>
                        <td>
                            <input type="text" name="dummy_position" class="position-input">
                        </td>
                        <td>
                            <input type="text" name="dummy_task" placeholder="Assign a task...">
                        </td>
                        <td>
                            <button type="button" class="remove-new-staff-btn btn-danger" style="background: #f44336; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer;">
                                Remove
                            </button>
                        </td>
                    </tr>
                    <!-- First actual row -->
                    <tr id="new-staff-row-1">
                        <td>
                            <input type="email" name="new_staff_emails[]" class="staff-email" placeholder="Enter staff email">
                        </td>
                        <td>
                            <input type="text" name="new_positions[]" class="position-input">
                        </td>
                        <td>
                            <input type="text" name="new_tasks[]" placeholder="Assign a task...">
                        </td>
                        <td>
                            <button type="button" class="remove-new-staff-btn btn-danger" style="background: #f44336; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer;">
                                Remove
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
            
            <div class="action-buttons" style="margin-top: 10px;">
                <button type="button" id="add-more-staff-btn" class="btn-primary" style="background: #2196F3; color: white; border: none; padding: 8px 15px; border-radius: 4px; cursor: pointer; margin-right: auto;">
                    Add More Staff
                </button>
                <button type="button" id="cancel-add-staff-btn" class="cancel-button">Cancel</button>
                <button type="submit" id="save-staff-btn" class="save-button">Save Staff</button>
            </div>
        </form>
    @endif

    <a href="{{ route('policy_module.policy_list') }}" id="back-button" class="back-button">Back</a>
    
    <script>
        // Function to show access denied messages
        function showAccessDeniedMessage(action) {
            const messageContainer = document.getElementById('access-denied-message');
            const messageText = document.getElementById('access-denied-text');
            
            let message = '';
            switch(action) {
                case 'edit_policy':
                    message = 'You do not have permission to edit policies. This feature is only available to Admins and Data Stewards.';
                    break;
                case 'add_staff':
                    message = 'You do not have permission to add staff to policies. This feature is only available to Admins and Data Stewards.';
                    break;
                case 'edit_staff':
                    message = 'You do not have permission to edit staff assignments. This feature is only available to Admins and Data Stewards.';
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
    
        document.addEventListener('DOMContentLoaded', function() {
            @if($finalCanModify)
                // Policy edit functionality (only if user can modify)
                const viewPolicyName = document.getElementById('view-policy-name');
                const editPolicyName = document.getElementById('edit-policy-name');
                const editPolicyBtn = document.getElementById('edit-policy-btn');
                const cancelPolicyBtn = document.getElementById('cancel-edit-btn');
                const viewPolicyTable = document.getElementById('view-policy-table');
                const editPolicyForm = document.getElementById('edit-policy-form');
                const backButton = document.getElementById('back-button');
                
                if (editPolicyBtn) {
                    editPolicyBtn.addEventListener('click', function() {
                        viewPolicyTable.classList.add('hidden');
                        editPolicyForm.classList.remove('hidden');
                        editPolicyBtn.classList.add('hidden');
                        backButton.classList.add('hidden');
                        viewPolicyName.classList.add('hidden');
                        editPolicyName.classList.remove('hidden');
                    });
                }
                
                if (cancelPolicyBtn) {
                    cancelPolicyBtn.addEventListener('click', function() {
                        viewPolicyTable.classList.remove('hidden');
                        editPolicyForm.classList.add('hidden');
                        editPolicyBtn.classList.remove('hidden');
                        backButton.classList.remove('hidden');
                        viewPolicyName.classList.remove('hidden');
                        editPolicyName.classList.add('hidden');
                    });
                }
                
                // Staff table functionality (only if user can modify)
                const editStaffBtn = document.getElementById('edit-staff-btn');
                const addStaffBtn = document.getElementById('add-staff-btn');
                const viewStaffTable = document.getElementById('view-staff-table');
                const editStaffForm = document.getElementById('edit-staff-form');
                const staffAddForm = document.getElementById('add-staff-form'); // Changed variable name to avoid conflict
                const cancelStaffEditBtn = document.getElementById('cancel-staff-edit-btn');
                const cancelAddStaffBtn = document.getElementById('cancel-add-staff-btn');
                const addMoreStaffBtn = document.getElementById('add-more-staff-btn');
                
                // Edit staff functionality
                if (editStaffBtn) {
                    editStaffBtn.addEventListener('click', function() {
                        viewStaffTable.classList.add('hidden');
                        editStaffForm.classList.remove('hidden');
                        staffAddForm.classList.add('hidden');
                        editStaffBtn.classList.add('hidden');
                        addStaffBtn.classList.add('hidden');
                        backButton.classList.add('hidden');
                    });
                }
                
                if (cancelStaffEditBtn) {
                    cancelStaffEditBtn.addEventListener('click', function() {
                        viewStaffTable.classList.remove('hidden');
                        editStaffForm.classList.add('hidden');
                        editStaffBtn.classList.remove('hidden');
                        addStaffBtn.classList.remove('hidden');
                        backButton.classList.remove('hidden');
                    });
                }
                
                // Add staff functionality
                if (addStaffBtn) {
                    addStaffBtn.addEventListener('click', function() {
                        viewStaffTable.classList.add('hidden');
                        staffAddForm.classList.remove('hidden');
                        editStaffForm.classList.add('hidden');
                        editStaffBtn.classList.add('hidden');
                        addStaffBtn.classList.add('hidden');
                        backButton.classList.add('hidden');
                    });
                }
                
                if (cancelAddStaffBtn) {
                    cancelAddStaffBtn.addEventListener('click', function() {
                        viewStaffTable.classList.remove('hidden');
                        staffAddForm.classList.add('hidden');
                        editStaffBtn.classList.remove('hidden');
                        addStaffBtn.classList.remove('hidden');
                        backButton.classList.remove('hidden');
                    });
                }
                
                // Add more staff rows
                let staffRowCounter = 2;
    
                if (addMoreStaffBtn) {
                    addMoreStaffBtn.addEventListener('click', function() {
                        const template = document.getElementById('new-staff-template');
                        const newRow = template.cloneNode(true);
                        newRow.id = 'new-staff-row-' + staffRowCounter++;
                        newRow.classList.remove('hidden');
                        
                        // Fix input names for proper form submission
                        const emailInput = newRow.querySelector('.staff-email');
                        const positionInput = newRow.querySelector('.position-input');
                        const taskInput = newRow.querySelector('input[placeholder="Assign a task..."]');
                        
                        emailInput.name = 'new_staff_emails[]';
                        positionInput.name = 'new_positions[]';
                        taskInput.name = 'new_tasks[]';
                        
                        const addStaffTableBody = document.getElementById('add-staff-table-body');
                        addStaffTableBody.appendChild(newRow);
                    });
                }
    
                // Form submission validation
                if (staffAddForm) { // Changed from addStaffForm to staffAddForm
                    staffAddForm.addEventListener('submit', function(e) {
                        const visibleEmailInputs = Array.from(
                            this.querySelectorAll('tr:not(.hidden) .staff-email')
                        );
                        
                        let isValid = true;
                        
                        visibleEmailInputs.forEach(input => {
                            if (!input.value.trim()) {
                                isValid = false;
                                input.classList.add('error');
                            } else {
                                input.classList.remove('error');
                            }
                        });
                        
                        if (!isValid) {
                            e.preventDefault();
                            alert('Please fill in all required email fields');
                        }
                    });
                }
    
                // Sync the header input with the hidden field when the form is submitted
                if (editPolicyForm) {
                    editPolicyForm.addEventListener('submit', function() {
                        document.getElementById('policy-name-field').value = editPolicyName.value;
                    });
                }
                
                // Remove staff row buttons
                document.addEventListener('click', function(e) {
                    if (e.target && e.target.classList.contains('remove-staff-btn')) {
                        e.preventDefault();
                        const row = e.target.closest('tr');
                        row.remove();
                        
                        const staffTableBody = document.getElementById('staff-table-body');
                        if (staffTableBody.children.length === 0) {
                            const noStaffRow = document.createElement('tr');
                            noStaffRow.id = 'no-staff-row';
                            noStaffRow.innerHTML = '<td colspan="4" style="text-align: center; color: #777; font-style: italic;">No staff assigned to this policy</td>';
                            staffTableBody.appendChild(noStaffRow);
                        }
                    }
                    
                    if (e.target && e.target.classList.contains('remove-new-staff-btn')) {
                        e.preventDefault();
                        const row = e.target.closest('tr');
                        
                        const addStaffTableBody = document.getElementById('add-staff-table-body');
                        if (addStaffTableBody.querySelectorAll('tr:not(.hidden)').length > 1) {
                            row.remove();
                        }
                    }
                });
            @endif
        });
    </script>
   
@endsection