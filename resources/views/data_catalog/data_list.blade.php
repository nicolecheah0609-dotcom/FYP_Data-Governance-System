@extends('layouts.dash')

@section('content')
{{-- <div style="background: yellow; padding: 10px; margin: 10px; border: 1px solid red;">
    <strong>DEBUG INFO:</strong><br>
    Session user_role: {{ session('user_role', 'NOT SET') }}<br>
    Auth user role: {{ Auth::user()->roles ?? 'NOT SET' }}<br>
    Auth user ID: {{ Auth::id() }}<br>
    Auth user email: {{ Auth::user()->email ?? 'NOT SET' }}
    @php
        // Always use the fresh database value and normalize it
        $originalRole = Auth::user()->roles ?? 'data_analyst';
        $userRole = strtolower(str_replace(' ', '_', $originalRole));
        $canModifyData = in_array($userRole, ['admin', 'data_steward']);
    @endphp
    <br>Original role: "{{ $originalRole }}"
    <br>Normalized userRole: "{{ $userRole }}"
    <br>canModifyData: {{ $canModifyData ? 'TRUE' : 'FALSE' }}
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

    .data-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 30px;
    }

    .data-table th, .data-table td {
        padding: 12px 15px;
        text-align: left;
        vertical-align: middle;
    }

    .data-table thead th {
        background-color: #f5f5f5;
        font-weight: bold;
    }

    .data-table tr {
        border-bottom: 1px solid #eee;
    }

    .data-table tr:hover {
        background-color: #f9f9f9;
    }

    .data-name {
        color: #282727;
        font-weight: normal;
        width: 60%;
        font-size: 16px;
        font-family: 'Arial', sans-serif;
    }

    .action-icons {
        display: flex;
        justify-content: space-around;
        gap: 20px;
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
    
    .index-column {
        width: 40px;
        color: #888;
        text-align: center;
    }

    .add-data-btn {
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
    }
      
    .add-data-btn:hover {
        background-color: #ffb6b6;
    }

    .add-data-btn.disabled {
        background-color: #ccc;
        color: #666;
        cursor: not-allowed;
        opacity: 0.6;
    }

    .add-data-btn.disabled:hover {
        background-color: #ccc;
    }

    .filter-icon {
        color: #555;
        cursor: pointer;
        font-size: 18px;
        transition: color 0.2s;
        position: relative;
        margin-left: 15px; 
    }
    
    .filter-icon:hover {
        color: #000;
    }
    
    .filter-dropdown {
        display: none;
        position: absolute;
        top: 100%;
        right: 0;
        background-color: white;
        border-radius: 8px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.2);
        padding: 10px 0;
        width: 200px;
        z-index: 100;
    }
    .filter-dropdown.show {
        display: block;
    }
    
    .filter-option {
        padding: 8px 15px;
        cursor: pointer;
        transition: background-color 0.2s;
    }
    
    .filter-option:hover {
        background-color: #f5f5f5;
    }
    
    .filter-option.active {
        background-color: #ffecec;
        font-weight: bold;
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
    <div class="header">
        <div class="page-title">DATA LIST</div>
        <div style="display: flex; align-items: center; gap: 15px;">
            {{-- Use the passed variable if available, otherwise calculate it --}}
            @php
                $finalCanModifyData = $canModifyData ?? (Auth::check() && in_array(Auth::user()->roles, ['admin', 'data_steward']));
            @endphp
            
            @if($finalCanModifyData)
                <a href="{{ route('data_catalog.multi_extract_form') }}" class="btn btn-primary" style="padding: 8px 12px; background-color: #6b46c1; color: white; text-decoration: none; border-radius: 4px; font-size: 14px; display: flex; align-items: center; gap: 5px;">
                    <i class="fas fa-object-group"></i> Combine Data
                </a>
            @endif
            <!-- <i class="fas fa-filter filter-icon" id="filterIcon"></i>
            <div class="filter-dropdown" id="filterDropdown">
                <div class="filter-option" data-sort="latest">Newest to Oldest</div>
                <div class="filter-option" data-sort="oldest">Oldest to Newest</div>
            </div> -->
        </div>
    </div>
    
    <table class="data-table">
        <thead>
            <tr>
                <th class="index-column">#</th>
                <th>Data Name</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @if(count($dataDetails) > 0)
                @foreach ($dataDetails as $index => $data)
                    <tr>
                        <td class="index-column">{{ $index + 1 }}</td>
                        <td class="data-name">{{ $data->data_name }}</td>
                        <td>
                            <div class="action-icons">
                                <form action="{{ route('data_catalog.data_overview', ['id' => $data->id]) }}" method="GET" style="display: inline;">
                                    @csrf
                                    <button type="submit" class="action-icon view-icon" style="background: none; border: none; cursor: pointer; padding: 5px;" 
                                            title="View Data">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </form>
                                @if($finalCanModifyData)
                                    <form action="{{ route('data_catalog.destroy', ['id' => $data->id]) }}" method="POST" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="action-icon delete-icon" style="background: none; border: none; cursor: pointer; padding: 5px;" 
                                                onclick="return confirm('Are you sure you want to delete this data?')">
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
                    <td colspan="3" class="empty-message">No data descriptions found. 
                        @if($finalCanModifyData)
                            Add a new one!
                        @endif
                    </td>
                </tr>
            @endif
        </tbody>
    </table>
    
    @if(!$finalCanModifyData)
        <div class="add-data-btn disabled" title="You don't have permission to add data" onclick="event.preventDefault(); alert('Access Restricted: You do not have permission to add data.');">
            Add Data
            <div class="restricted-message">Access Restricted</div>
        </div>
    @else
        <a href="{{ route('data_catalog.add_data') }}" class="add-data-btn">Add Data</a>
    @endif
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const filterIcon = document.getElementById('filterIcon');
        const filterDropdown = document.getElementById('filterDropdown');
        const filterOptions = document.querySelectorAll('.filter-option');
        let currentSort = 'latest';
        
        if (filterIcon) {
            filterIcon.addEventListener('click', function(e) {
                if (e.target.closest('.filter-dropdown')) return;
                filterDropdown.classList.toggle('show');
                e.stopPropagation();
            });
        }
        
        document.addEventListener('click', function(e) {
            if (filterIcon && !filterIcon.contains(e.target)) {
                filterDropdown.classList.remove('show');
            }
        });
         
         filterOptions.forEach(option => {
            option.addEventListener('click', function() {
                const sortBy = this.getAttribute('data-sort');
                
                filterOptions.forEach(opt => opt.classList.remove('active'));
                this.classList.add('active');
                filterDropdown.classList.remove('show');
                
                if (sortBy !== currentSort) {
                    currentSort = sortBy;
                    applySorting(sortBy);
                }
            });
        });
        
        function applySorting(sortBy) {
            window.location.href = '{{ route("data_catalog.data_list") }}?sort=' + sortBy;
        }
        
        const urlParams = new URLSearchParams(window.location.search);
        const currentSortParam = urlParams.get('sort') || 'latest';
        document.querySelector(`.filter-option[data-sort="${currentSortParam}"]`)?.classList.add('active');
    });
</script>
@endsection