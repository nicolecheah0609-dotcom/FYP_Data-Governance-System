@extends('layouts.dash')

@section('content')

<!-- Add debug section temporarily -->
{{-- <div style="background: yellow; padding: 10px; margin: 10px; border: 1px solid red;">
    <strong>POLICY DEBUG INFO:</strong><br>
    User Role: {{ Auth::user()->roles ?? 'NOT SET' }}<br>
    User Company: {{ Auth::user()->company_name ?? 'NOT SET' }}<br>
    User ID: {{ Auth::id() }}<br>
    @php
        $originalRole = Auth::user()->roles ?? 'data_analyst';
        $userRole = strtolower(str_replace(' ', '_', $originalRole));
        $calculatedCanModify = in_array($userRole, ['admin', 'data_steward']);
    @endphp
    Normalized Role: "{{ $userRole }}"<br>
    Passed canModifyPolicies: {{ isset($canModifyPolicies) ? ($canModifyPolicies ? 'TRUE' : 'FALSE') : 'NOT PASSED' }}<br>
    Calculated canModify: {{ $calculatedCanModify ? 'TRUE' : 'FALSE' }}<br>
    Total Policies: {{ count($policies) }}
</div> --}}

<style>
    .main-content {
        flex-grow: 1;
        padding: 20px 30px;
    }

    .header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 1px solid #ddd;
    }

    .page-title {
        font-size: 18px;
        font-weight: bold;
        color: #333;
    }

    .policy-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 30px;
    }

    .policy-table th, .policy-table td {
        padding: 12px 15px;
        text-align: left;
        vertical-align: middle;
    }

    .policy-table thead th {
        background-color: #f5f5f5;
        font-weight: bold;
    }

    .policy-table tr {
        border-bottom: 1px solid #eee;
    }

    .policy-table tr:hover {
        background-color: #f9f9f9;
    }

    .policy-name {
        color: #282727;
        font-weight: normal;
        font-size: 16px;
        font-family: 'Arial', sans-serif;
        width: 50%;
    }

    .policy-creator {
        color: #666;
        font-size: 14px;
        width: 25%;
    }

    .action-icons {
        display: flex;
        justify-content: flex-start;
        gap: 15px;
        width: 120px;
    }

    .action-icon {
        color: #777;
        cursor: pointer;
        padding: 5px;
        border-radius: 4px;
        transition: all 0.2s;
    }

    .action-icon:hover {
        color: #333;
        background-color: #f0f0f0;
    }

    .view-icon {
        color: #3498db;
    }

    .delete-icon {
        color: #e74c3c;
    }

    .create-policy-btn {
        background-color: #ffcccb;
        color: #333;
        padding: 10px 20px;
        border: none;
        border-radius: 20px;
        cursor: pointer;
        width: 200px;
        display: block;
        margin: 30px auto;
        font-weight: bold;
        transition: background-color 0.3s;
        text-align: center;
        position: fixed;
        bottom: 30px;
        right: 30px;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.2);
        z-index: 100;
        text-decoration: none;
    }
      
    .create-policy-btn:hover {
        background-color: #ffb6b6;
    }

    .create-policy-btn.disabled {
        background-color: #ccc;
        color: #666;
        cursor: not-allowed;
        opacity: 0.6;
        pointer-events: none;
    }

    .create-policy-btn.disabled:hover {
        background-color: #ccc;
    }

    .index-column {
        width: 40px;
        color: #888;
        text-align: center;
    }
    
    .empty-message {
        text-align: center;
        padding: 30px;
        color: #777;
        font-style: italic;
    }

    .restricted-message {
        font-size: 12px;
        color: #999;
        margin-top: 5px;
    }
</style>

<div class="main-content">
    {{-- <div class="header">
        <div class="page-title">COMPANY POLICIES</div>
        <div style="color: #666; font-size: 14px;">
            Company: {{ Auth::user()->company_name ?? 'Not Set' }}
        </div>
    </div> --}}
    
    <table class="policy-table">
        <thead>
            <tr>
                <th class="index-column">#</th>
                <th>Policy Name</th>
                <th>Created By</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @if(count($policies) > 0)
                @foreach ($policies as $index => $policy)
                    <tr>
                        <td class="index-column">{{ $index + 1 }}</td>
                        <td class="policy-name">{{ $policy->policy_name }}</td>
                        <td class="policy-creator">{{ $policy->created_by ?? $policy->user->first_name . ' ' . $policy->user->last_name }}</td>
                        <td>
                            <div class="action-icons">
                                <form action="{{ route('policy_module.view_policy_detail', ['id' => $policy->id]) }}" method="GET" style="display: inline;">
                                    @csrf
                                    <button type="submit" class="action-icon view-icon" style="background: none; border: none; cursor: pointer; padding: 5px;" 
                                            title="View Policy">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </form>
                                @php
                                    $finalCanModify = $canModifyPolicies ??  
                                                    (isset(Auth::user()->roles) && in_array(strtolower(Auth::user()->roles), ['admin', 'data_steward']));
                                @endphp
                                @if($finalCanModify)
                                    <form action="{{ route('policies.destroy', $policy->id) }}" method="POST" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="action-icon delete-icon" style="background: none; border: none; cursor: pointer; padding: 5px;" 
                                                onclick="return confirm('Are you sure you want to delete this policy?')"
                                                title="Delete Policy">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="4" class="empty-message">No policies found for your company. 
                        @php
                            $finalCanModify = $canModifyPolicies ?? (isset(Auth::user()->roles) && in_array(strtolower(Auth::user()->roles), ['admin', 'data_steward']));;
                        @endphp
                        @if($finalCanModify)
                            Create a new one!
                        @endif
                    </td>
                </tr>
            @endif
        </tbody>
    </table>
    
    @php
        $finalCanModify = $canModifyPolicies ?? (isset(Auth::user()->roles) && in_array(strtolower(Auth::user()->roles), ['admin', 'data_steward']));;
    @endphp
    @if(!$finalCanModify)
        <div class="create-policy-btn disabled" title="You don't have permission to create policies" onclick="event.preventDefault(); alert('Access Restricted: You do not have permission to create policies.');">
            Create new policy
            <div class="restricted-message">Access Restricted</div>
        </div>
    @else
        <a href="{{ route('policy_module.add_policy_page') }}" class="create-policy-btn">Create new policy</a>
    @endif
</div>
@endsection