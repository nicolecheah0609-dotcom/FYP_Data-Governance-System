<!-- filepath: c:\Users\Cheah Nicole\FYP_Redo\resources\views\data_catalog\extract_data.blade.php -->
@extends('layouts.dash')

@section('content')
<div class="container mx-auto px-6 py-8">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold">Extract Data from "{{ $dataDetail->data_name }}"</h2>
        <a href="{{ route('data_catalog.data_overview', ['id' => $dataDetail->id]) }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left mr-2"></i> Back to Overview
        </a>
    </div>

    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <p class="text-gray-600 mb-4">
            Select the columns you want to extract to create a new data entry. The new data will contain only the selected columns.
        </p>
        
        @if (session('error'))
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
                <p>{{ session('error') }}</p>
            </div>
        @endif
        
        <form action="{{ route('data_catalog.extract_data', ['id' => $dataDetail->id]) }}" method="POST">
            @csrf
            
            <div class="mb-6">
                <h3 class="text-lg font-semibold mb-3">New Data Details</h3>
                <div class="grid grid-cols-1 gap-4">
                    <div class="col-span-1">
                        <label for="new_data_name" class="block text-sm font-medium text-gray-700 mb-1">New Data Name *</label>
                        <input type="text" id="new_data_name" name="new_data_name" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                               value="{{ old('new_data_name', $dataDetail->data_name . ' - Extract') }}">
                    </div>
                    <div class="col-span-1">
                        <label for="new_data_description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea id="new_data_description" name="new_data_description" rows="3"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">{{ old('new_data_description', 'Extracted from ' . $dataDetail->data_name) }}</textarea>
                    </div>
                </div>
            </div>
            
            <div class="mb-6">
                <h3 class="text-lg font-semibold mb-3">Select Columns to Extract</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white border border-gray-200 mb-4">
                        <thead>
                            <tr>
                                <th class="py-3 px-4 border-b border-gray-200 bg-gray-100 text-left text-sm font-semibold text-gray-700 w-16">
                                    <input type="checkbox" id="select-all-columns" class="form-checkbox h-4 w-4 text-blue-500">
                                </th>
                                <th class="py-3 px-4 border-b border-gray-200 bg-gray-100 text-left text-sm font-semibold text-gray-700 w-16">No.</th>
                                <th class="py-3 px-4 border-b border-gray-200 bg-gray-100 text-left text-sm font-semibold text-gray-700">Column Name</th>
                                <th class="py-3 px-4 border-b border-gray-200 bg-gray-100 text-left text-sm font-semibold text-gray-700">Description</th>
                                <th class="py-3 px-4 border-b border-gray-200 bg-gray-100 text-left text-sm font-semibold text-gray-700">Data Type</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($columnDetails as $column)
                                <tr class="{{ $loop->even ? 'bg-gray-50' : 'bg-white' }}">
                                    <td class="py-3 px-4 border-b border-gray-200 text-sm">
                                        <input type="checkbox" name="columns[]" value="{{ $column->id }}" id="column-{{ $column->id }}" 
                                               class="column-checkbox form-checkbox h-4 w-4 text-blue-500">
                                    </td>
                                    <td class="py-3 px-4 border-b border-gray-200 text-sm">{{ $column->col_num }}</td>
                                    <td class="py-3 px-4 border-b border-gray-200 text-sm font-medium">
                                        <label for="column-{{ $column->id }}">{{ $column->col_name }}</label>
                                    </td>
                                    <td class="py-3 px-4 border-b border-gray-200 text-sm">{{ $column->col_description }}</td>
                                    <td class="py-3 px-4 border-b border-gray-200 text-sm">{{ $column->col_data_type }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 px-4 border-b border-gray-200 text-center text-gray-500">
                                        No columns available for extraction.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                <div class="mt-2 text-right">
                    <span id="selected-count" class="text-sm text-gray-600">0 columns selected</span>
                </div>
                
                @error('columns')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>
            
            <div class="flex justify-end mt-6">
                <a href="{{ route('data_catalog.data_overview', ['id' => $dataDetail->id]) }}" class="btn bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded mr-2">
                    Cancel
                </a>
                <button type="submit" id="extract-btn" class="btn bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded" disabled>
                    <i class="fas fa-filter mr-2"></i> Extract Data
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const selectAllCheckbox = document.getElementById('select-all-columns');
        const columnCheckboxes = document.querySelectorAll('.column-checkbox');
        const selectedCountElement = document.getElementById('selected-count');
        const extractButton = document.getElementById('extract-btn');
        
        // Function to update the selected count and extract button state
        function updateSelectedCount() {
            const selectedCount = document.querySelectorAll('.column-checkbox:checked').length;
            selectedCountElement.textContent = `${selectedCount} ${selectedCount === 1 ? 'column' : 'columns'} selected`;
            
            // Enable extract button only if at least one column is selected
            extractButton.disabled = selectedCount === 0;
        }
        
        // Add event listener to the select all checkbox
        selectAllCheckbox.addEventListener('change', function() {
            const isChecked = this.checked;
            
            columnCheckboxes.forEach(checkbox => {
                checkbox.checked = isChecked;
            });
            
            updateSelectedCount();
        });
        
        // Add event listeners to all column checkboxes
        columnCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                // Update "select all" checkbox state
                selectAllCheckbox.checked = document.querySelectorAll('.column-checkbox:not(:checked)').length === 0;
                
                updateSelectedCount();
            });
        });
        
        // Initialize count
        updateSelectedCount();
    });
</script>
@endsection