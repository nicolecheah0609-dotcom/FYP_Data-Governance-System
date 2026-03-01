@extends('layouts.dash')

@section('content')
<!-- Add at the top of your file -->
@if(isset($dataSources))
    <div class="p-4 bg-yellow-100 mb-4">
        <p>Data sources available: {{ $dataSources->count() }}</p>
        <p>Selected sources: {{ count($selectedSourceIds ?? []) }}</p>
        <p>Selected sources data: {{ count($selectedSources ?? []) }}</p>
    </div>
@else
    <div class="p-4 bg-red-100 mb-4">
        <p>No data sources variable available</p>
    </div>
@endif
<div class="container mx-auto px-6 py-8">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold">Combine Data from Multiple Sources</h2>
        <a href="{{ route('data_catalog.data_list') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left mr-2"></i> Back to Data List
        </a>
    </div>

    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        @if (session('error'))
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
                <p>{{ session('error') }}</p>
            </div>
        @endif
        
        <!-- Step 1: Choose Data Sources -->
        <form action="{{ route('data_catalog.multi_extract_form') }}" method="GET" id="selectSourcesForm" class="mb-8 {{ !empty($selectedSourceIds) ? 'hidden' : '' }}">
            <h3 class="text-lg font-semibold mb-4">Step 1: Choose Data Sources</h3>
            <p class="text-gray-600 mb-4">
                Select the data sources you want to combine.
            </p>
            
            <div class="overflow-y-auto max-h-80 border rounded-md p-4 mb-4">
                @forelse ($dataSources as $source)
                    <div class="mb-2 flex items-center">
                        <input type="checkbox" name="sources[]" value="{{ $source->id }}" id="source-{{ $source->id }}" 
                               class="mr-2 form-checkbox h-5 w-5 text-blue-500" 
                               {{ in_array($source->id, $selectedSourceIds) ? 'checked' : '' }}>
                        <label for="source-{{ $source->id }}" class="cursor-pointer">
                            <span class="font-medium">{{ $source->data_name }}</span>
                            <span class="text-sm text-gray-500 ml-2">({{ $source->columnDetails->count() }} columns)</span>
                        </label>
                    </div>
                @empty
                    <p class="text-gray-500">No data sources available</p>
                @endforelse
            </div>
            
            <div class="flex justify-end">
                <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded">
                    <i class="fas fa-arrow-right mr-2"></i> Next Step
                </button>
            </div>
        </form>
        
        <!-- Step 2: Select Columns and Join Configuration -->
        @if(!empty($selectedSourceIds))
        <form action="{{ route('data_catalog.extract_multi_data') }}" method="POST" id="extractDataForm">
            @csrf
            
            <!-- Hidden sources -->
            @foreach($selectedSourceIds as $sourceId)
                <input type="hidden" name="sources[]" value="{{ $sourceId }}">
            @endforeach
            
            <h3 class="text-lg font-semibold mb-4">Step 2: Configure Data Combination</h3>
            
            <!-- New data details -->
            <div class="grid grid-cols-1 gap-4 mb-6 bg-gray-50 p-4 rounded">
                <h4 class="font-medium text-gray-700">New Data Details</h4>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="new_data_name" class="block text-sm font-medium text-gray-700 mb-1">New Data Name *</label>
                        <input type="text" id="new_data_name" name="new_data_name" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                               placeholder="Enter name for combined data">
                    </div>
                    
                    <div>
                        <label for="new_data_description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <input type="text" id="new_data_description" name="new_data_description"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                               placeholder="Enter description (optional)">
                    </div>
                </div>
            </div>
            
            <!-- Join configuration -->
            <div class="mb-6 bg-gray-50 p-4 rounded">
                <h4 class="font-medium text-gray-700 mb-3">Join Configuration</h4>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label for="join_method" class="block text-sm font-medium text-gray-700 mb-1">Join Method *</label>
                        <select id="join_method" name="join_method" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            <option value="inner">Inner Join (only matching records)</option>
                            <option value="left">Left Join (all records from first table)</option>
                            <option value="right">Right Join (all records from second table)</option>
                            <option value="full">Full Join (all records from both tables)</option>
                        </select>
                        <p class="text-xs text-gray-500 mt-1">How to combine records from different sources</p>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Join Columns *</label>
                    <p class="text-xs text-gray-500 mb-2">Choose the column to use for matching records between sources</p>
                    
                    @foreach($selectedSources as $index => $sourceData)
                        <div class="flex items-center mb-2">
                            <span class="inline-block w-32 text-sm font-medium">{{ $sourceData['source']->data_name }}:</span>
                            <select name="join_column[{{ $sourceData['source']->id }}]" required
                                   class="join-column-select flex-grow px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                <option value="">-- Select Column --</option>
                                @foreach($sourceData['columns'] as $column)
                                    <option value="{{ $sourceData['source']->id }}_{{ $column->id }}">
                                        {{ $column->col_name }} ({{ $column->col_data_type }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                </div>
            </div>
            
            <!-- Column selection tabs -->
            <div class="mb-6">
                <h4 class="font-medium text-gray-700 mb-3">Select Columns to Include</h4>
                
                <div class="border rounded overflow-hidden">
                    <!-- Tab headers -->
                    <div class="bg-gray-100 flex border-b">
                        @foreach($selectedSources as $index => $sourceData)
                            <button type="button" 
                                    class="source-tab px-4 py-2 text-sm font-medium {{ $index === 0 ? 'bg-white border-b-2 border-blue-500' : 'hover:bg-gray-200' }}"
                                    data-source-id="{{ $sourceData['source']->id }}">
                                {{ $sourceData['source']->data_name }}
                                <span class="ml-1 text-xs text-gray-500">({{ count($sourceData['columns']) }} cols)</span>
                            </button>
                        @endforeach
                    </div>
                    
                    <!-- Tab contents -->
                    @foreach($selectedSources as $index => $sourceData)
                        <div id="source-content-{{ $sourceData['source']->id }}" 
                             class="source-content p-4 {{ $index !== 0 ? 'hidden' : '' }}">
                            
                            <div class="mb-2">
                                <button type="button" class="select-all-btn text-sm text-blue-600 hover:underline"
                                        data-source-id="{{ $sourceData['source']->id }}">
                                    Select All
                                </button>
                                <button type="button" class="ml-4 deselect-all-btn text-sm text-blue-600 hover:underline"
                                        data-source-id="{{ $sourceData['source']->id }}">
                                    Deselect All
                                </button>
                                <span class="ml-4 text-sm">
                                    <span id="selected-count-{{ $sourceData['source']->id }}">0</span> columns selected
                                </span>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                                @foreach($sourceData['columns'] as $column)
                                    <div class="border rounded p-3 hover:bg-gray-50">
                                        <div class="flex items-start">
                                            <input type="checkbox" 
                                                   id="column-{{ $sourceData['source']->id }}-{{ $column->id }}" 
                                                   name="columns[]" 
                                                   value="{{ $sourceData['source']->id }}_{{ $column->id }}"
                                                   class="column-checkbox mt-1 h-4 w-4 text-blue-500"
                                                   data-source-id="{{ $sourceData['source']->id }}">
                                            <div class="ml-2">
                                                <label for="column-{{ $sourceData['source']->id }}-{{ $column->id }}" class="block font-medium text-sm">
                                                    {{ $column->col_name }}
                                                </label>
                                                <div class="text-xs text-gray-500">
                                                    <span class="inline-block px-2 py-1 rounded bg-gray-200 text-gray-700 mr-1">
                                                        {{ $column->col_data_type }}
                                                    </span>
                                                    @if($column->col_description)
                                                        <span class="block mt-1">{{ Str::limit($column->col_description, 80) }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            
            <div class="flex justify-between">
                <button type="button" id="back-to-sources" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Sources
                </button>
                
                <button type="submit" id="combine-data-btn" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded" disabled>
                    <i class="fas fa-object-group mr-2"></i> Combine Data
                </button>
            </div>
        </form>
        @endif
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Source tab switching
        const sourceTabs = document.querySelectorAll('.source-tab');
        const sourceContents = document.querySelectorAll('.source-content');
        
        sourceTabs.forEach(tab => {
            tab.addEventListener('click', function() {
                const sourceId = this.dataset.sourceId;
                
                // Hide all content areas and remove active class from tabs
                sourceContents.forEach(content => content.classList.add('hidden'));
                sourceTabs.forEach(tab => {
                    tab.classList.remove('bg-white', 'border-b-2', 'border-blue-500');
                    tab.classList.add('hover:bg-gray-200');
                });
                
                // Show selected content and mark tab as active
                document.getElementById(`source-content-${sourceId}`).classList.remove('hidden');
                this.classList.add('bg-white', 'border-b-2', 'border-blue-500');
                this.classList.remove('hover:bg-gray-200');
            });
        });
        
        // Select/Deselect all buttons
        const selectAllBtns = document.querySelectorAll('.select-all-btn');
        const deselectAllBtns = document.querySelectorAll('.deselect-all-btn');
        
        selectAllBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const sourceId = this.dataset.sourceId;
                const checkboxes = document.querySelectorAll(`.column-checkbox[data-source-id="${sourceId}"]`);
                
                checkboxes.forEach(checkbox => {
                    checkbox.checked = true;
                });
                
                updateSelectedCount(sourceId);
                validateForm();
            });
        });
        
        deselectAllBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const sourceId = this.dataset.sourceId;
                const checkboxes = document.querySelectorAll(`.column-checkbox[data-source-id="${sourceId}"]`);
                
                checkboxes.forEach(checkbox => {
                    checkbox.checked = false;
                });
                
                updateSelectedCount(sourceId);
                validateForm();
            });
        });
        
        // Handle checkbox changes for counters
        const columnCheckboxes = document.querySelectorAll('.column-checkbox');
        columnCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                updateSelectedCount(this.dataset.sourceId);
                validateForm();
            });
        });
        
        // Back button functionality
        const backToSourcesBtn = document.getElementById('back-to-sources');
        if (backToSourcesBtn) {
            backToSourcesBtn.addEventListener('click', function() {
                document.getElementById('extractDataForm').classList.add('hidden');
                document.getElementById('selectSourcesForm').classList.remove('hidden');
            });
        }
        
        // Join column selection validation
        const joinColumnSelects = document.querySelectorAll('.join-column-select');
        joinColumnSelects.forEach(select => {
            select.addEventListener('change', validateForm);
        });
        
        // New data name validation
        const newDataNameInput = document.getElementById('new_data_name');
        if (newDataNameInput) {
            newDataNameInput.addEventListener('input', validateForm);
        }
        
        // Function to update selected column counts
        function updateSelectedCount(sourceId) {
            const checkboxes = document.querySelectorAll(`.column-checkbox[data-source-id="${sourceId}"]`);
            const checkedCount = Array.from(checkboxes).filter(cb => cb.checked).length;
            const countElement = document.getElementById(`selected-count-${sourceId}`);
            
            if (countElement) {
                countElement.textContent = checkedCount;
            }
        }
        
        // Initialize selected counts
        const allSourceIds = Array.from(sourceTabs).map(tab => tab.dataset.sourceId);
        allSourceIds.forEach(sourceId => {
            updateSelectedCount(sourceId);
        });
        
        // Form validation
        function validateForm() {
            const combineBtn = document.getElementById('combine-data-btn');
            if (!combineBtn) return;
            
            // Check if at least one column is selected
            const hasSelectedColumns = document.querySelectorAll('.column-checkbox:checked').length > 0;
            
            // Check if all join columns are selected
            const joinSelects = document.querySelectorAll('.join-column-select');
            const allJoinColumnsSelected = Array.from(joinSelects).every(select => select.value);
            
            // Check if new data name is provided
            const hasDataName = newDataNameInput && newDataNameInput.value.trim().length > 0;
            
            // Enable button only if all conditions are met
            combineBtn.disabled = !(hasSelectedColumns && allJoinColumnsSelected && hasDataName);
        }
        
        // Initial form validation
        validateForm();
    });
</script>
@endsection