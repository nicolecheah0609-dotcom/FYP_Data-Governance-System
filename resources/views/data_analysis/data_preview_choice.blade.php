{{-- @extends('layouts.dash')

@section('content')
<style>
    /* Custom styling for checkboxes */
    .custom-checkbox {
        accent-color: #16a34a;
        border-radius: 3px;
        border: 1px solid #9ca3af;
        width: 1rem;
        height: 1rem;
    }
    
    /* Custom select arrow */
    select#table-select {
        appearance: none;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
        background-position: right 0.5rem center;
        background-repeat: no-repeat;
        background-size: 1.5em 1.5em;
        padding-right: 2.5rem;
        border: 1px solid #d1d5db;
        border-radius: 0.375rem;
        padding: 0.5rem 0.75rem;
        font-size: 0.875rem;
        line-height: 1.25;
        color: #111827;
        width: 100%;
    }
    
    /* Container styling */
    .data-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 1rem 1.5rem;
    }
    
    /* Header styling */
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #e5e7eb;
    }
    
    .page-header h1 {
        font-size: 1.5rem;
        font-weight: bold;
        color: #1f2937;
        margin: 0;
    }
    
    /* Steps navigation styling */
    .steps-nav {
        flex-shrink: 0;
        width: 250px;
        margin-right: 2rem;
    }
    
    /* Step items */
    .step-item {
        display: flex;
        align-items: center;
        padding: 0.75rem;
        margin-bottom: 1.5rem;
        border-radius: 0.375rem;
        border-left: 4px solid;
    }
    
    .step-complete {
        background-color: #ecfdf5;
        border-left-color: #10b981;
    }
    
    .step-active {
        background-color: #eff6ff;
        border-left-color: #3b82f6;
    }
    
    .step-number {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 2.5rem;
        height: 2.5rem;
        border-radius: 9999px;
        font-size: 1rem;
        font-weight: 600;
        color: white;
        margin-right: 0.75rem;
    }
    
    .step-complete .step-number {
        background-color: #10b981;
    }
    
    .step-active .step-number {
        background-color: #3b82f6;
    }
    
    .step-label {
        font-size: 0.875rem;
        font-weight: 500;
    }
    
    .step-complete .step-label {
        color: #047857;
    }
    
    .step-active .step-label {
        color: #1d4ed8;
    }
    
    .step-sublabel {
        display: block;
        font-size: 0.75rem;
        color: #6b7280;
        margin-top: 0.25rem;
    }
    
    /* Analysis panel section */
    .analysis-panel {
        margin-bottom: 2rem;
        padding: 1.5rem;
        background-color: #f9fafb;
        border-radius: 0.5rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        flex-grow: 2;
    }
    
    .analysis-panel h2 {
        font-size: 0.875rem;
        font-weight: 600;
        color: #6b7280;
        text-transform: uppercase;
        margin-bottom: 0.75rem;
        letter-spacing: 0.05em;
    }
    
    /* Table selection area */
    .table-select-area {
        flex-grow: 1;
        margin-bottom: 1.5rem;
    }
    
    .table-select-area label {
        display: block;
        font-size: 0.875rem;
        font-weight: 500;
        color: #374151;
        margin-bottom: 0.25rem;
    }
    
    .table-select-area select {
        min-width: 250px;
    }
    
    /* Proceed button styling */
    .proceed-btn {
        display: inline-block;
        background-color: #ec4899;
        color: white;
        font-weight: 600;
        font-size: 0.875rem;
        padding: 0.5rem 2rem;
        border-radius: 0.375rem;
        border: none;
        cursor: pointer;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        transition: all 150ms ease-in-out;
    }
    
    .proceed-btn:hover {
        background-color: #db2777;
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }
    
    /* Metrics panel styling - Updated for horizontal layout */
    .metrics-panel {
        background-color: #fdf2f8;
        border-radius: 0.5rem;
        padding: 1.5rem;
        margin-top: 1.5rem;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        clear: both;
    }
    
    /* Updated metrics grid for better layout */
    .metrics-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1.5rem;
    }
    
    /* Left column for availability and distribution */
    .metrics-left {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }
    
    /* Right column for completeness, conformity, and schema */
    .metrics-right {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }
    
    /* Button container styling */
    .button-container {
        display: flex;
        justify-content: center;
        margin-top: 2rem;
    }
    
    /* Metrics category styling - Updated for horizontal items */
    .metric-category {
        padding: 1rem;
        background-color: rgba(255, 255, 255, 0.7);
        border-radius: 0.375rem;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        border: 1px solid #fbcfe8;
    }
    
    .metric-category h3 {
        font-size: 0.9rem;
        text-transform: uppercase;
        font-weight: 600;
        color: #4b5563;
        letter-spacing: 0.05em;
        margin-bottom: 0.75rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid #fbcfe8;
    }
    
    /* Updated metric items for vertical layout */
    .metric-items {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
    
    .metric-item {
        display: flex;
        align-items: center;
    }
    
    .metric-label {
        margin-left: 0.5rem;
        font-size: 1rem;
        color: #4b5563;
        white-space: nowrap;
    }
    
    /* Responsive adjustments */
    @media (max-width: 1024px) {
        .steps-nav {
            width: 100%;
            margin-right: 0;
            margin-bottom: 1.5rem;
        }
        
        .table-select-area {
            width: 100%;
        }
        
        .table-select-area select {
            width: 100%;
        }
        
        .proceed-btn {
            width: 100%;
        }
        
        .metrics-grid {
            grid-template-columns: 1fr;
        }
        
        .metric-items {
            gap: 0.75rem;
        }
        
        .metric-item {
            min-width: auto;
        }
    }
    
    @media (max-width: 768px) {
        .metric-items {
            gap: 0.5rem;
        }
    }
</style>

<div class="data-container">
    <header class="page-header">
        <h1>Data Analysis & Quality</h1>
    </header>

    <form action="{{ route('data_analysis.preview') }}" method="POST" id="dataAnalysisForm">
        @csrf
        <input type="hidden" name="selected_table" id="selected-table-input">

        <section class="analysis-panel">
            <div class="flex flex-col lg:flex-row lg:items-start">
                <!-- Steps -->
                <div class="steps-nav">
                    <h2>Configuration Steps</h2>
                    
                    <!-- Step 1 -->
                    <div class="step-item step-complete">
                        <span class="step-number">1</span>
                        <div>
                            <span class="step-label">Select Columns</span>
                            <span class="step-sublabel">2 selected</span>
                        </div>
                    </div>
                    
                    <!-- Step 2 -->
                    <div class="step-item step-complete">
                        <span class="step-number">2</span>
                        <div>
                            <span class="step-label">Select Rows</span>
                            <span class="step-sublabel">All selected</span>
                        </div>
                    </div>
                    
                    <!-- Step 3 -->
                    <div class="step-item step-active">
                        <span class="step-number">3</span>
                        <div class="flex items-center">
                            <span class="step-label">Mapping</span>
                            <svg class="w-4 h-4 ml-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="flex-grow">
                    <!-- Table Selection -->
                    <div class="table-select-area">
                        <label for="table-select">SELECTED TABLE:</label>
                        <select id="table-select">
                            <option value="">Choose a table...</option>
                            @foreach($dataSources ?? [] as $source)
                                @if(is_object($source))
                                    <option value="{{ $source->id }}">{{ $source->data_name }}</option>
                                @elseif(is_array($source))
                                    <option value="{{ $source['id'] }}">{{ $source['data_name'] }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    
                    <!-- Quality Checks Panel - Updated layout -->
                    <section class="metrics-panel">
                        <div class="metrics-grid">
                            <!-- Left Column -->
                            <div class="metrics-left">
                                <!-- Availability Section -->
                                <div class="metric-category">
                                    <h3>AVAILABILITY</h3>
                                    <div class="metric-items">
                                        <div class="metric-item">
                                            <input id="row-count" name="metrics[]" value="row_count" type="checkbox" class="custom-checkbox" checked>
                                            <label for="row-count" class="metric-label">Row Count</label>
                                        </div>
                                        <div class="metric-item">
                                            <input id="execution-time" name="metrics[]" value="execution_time" type="checkbox" class="custom-checkbox">
                                            <label for="execution-time" class="metric-label">Execution Time</label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Distribution Section -->
                                <div class="metric-category">
                                    <h3>DISTRIBUTION</h3>
                                    <div class="metric-items">
                                        <div class="metric-item">
                                            <input id="uniqueness" name="metrics[]" value="uniqueness" type="checkbox" class="custom-checkbox">
                                            <label for="uniqueness" class="metric-label">Uniqueness</label>
                                        </div>
                                    </div>
                                </div>
                                 <!-- Completeness Section -->
                                 <div class="metric-category">
                                    <h3>COMPLETENESS</h3>
                                    <div class="metric-items">
                                        <div class="metric-item">
                                            <input id="null-values" name="metrics[]" value="null_values" type="checkbox" class="custom-checkbox">
                                            <label for="null-values" class="metric-label">Null Values</label>
                                        </div>
                                        <div class="metric-item">
                                            <input id="empty-fields" name="metrics[]" value="empty_fields" type="checkbox" class="custom-checkbox">
                                            <label for="empty-fields" class="metric-label">Empty Fields</label>
                                        </div>
                                    </div>
                                </div>

                            </div>

                            <!-- Right Column -->
                            <div class="metrics-right">
                               
                                <!-- Conformity Section -->
                                <div class="metric-category">
                                    <h3>CONFORMITY</h3>
                                    <div class="metric-items">
                                        <div class="metric-item">
                                            <input id="min" name="metrics[]" value="min" type="checkbox" class="custom-checkbox">
                                            <label for="min" class="metric-label">Min</label>
                                        </div>
                                        <div class="metric-item">
                                            <input id="mean" name="metrics[]" value="mean" type="checkbox" class="custom-checkbox">
                                            <label for="mean" class="metric-label">Mean</label>
                                        </div>
                                        <div class="metric-item">
                                            <input id="max" name="metrics[]" value="max" type="checkbox" class="custom-checkbox" checked>
                                            <label for="max" class="metric-label">Max</label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Schema Section -->
                                <div class="metric-category">
                                    <h3>SCHEMA</h3>
                                    <div class="metric-items">
                                        <div class="metric-item">
                                            <input id="data-type-check" name="metrics[]" value="data_type_check" type="checkbox" class="custom-checkbox" checked>
                                            <label for="data-type-check" class="metric-label">Data Type Check</label>
                                        </div>
                                        <div class="metric-item">
                                            <input id="schema-change" name="metrics[]" value="schema_change" type="checkbox" class="custom-checkbox">
                                            <label for="schema-change" class="metric-label">Schema Change</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                    
                    <!-- Proceed Button -->
                    <div class="button-container">
                        <button type="submit" class="proceed-btn">
                            Proceed
                        </button>
                    </div>
                </div>
            </div>
        </section>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tableSelect = document.getElementById('table-select');
    const hiddenInput = document.getElementById('selected-table-input');
    const dataAnalysisForm = document.getElementById('dataAnalysisForm');

    if (tableSelect && hiddenInput) {
        if (tableSelect.value) {
            hiddenInput.value = tableSelect.value;
        }
        tableSelect.addEventListener('change', function() {
            hiddenInput.value = this.value;
        });
    }

    if (dataAnalysisForm) {
        dataAnalysisForm.addEventListener('submit', function (e) {
            if (tableSelect && !tableSelect.value) {
                e.preventDefault();
                alert('Please select a table.');
                return;
            }

            const checkedMetrics = document.querySelectorAll('input[name="metrics[]"]:checked');
            if (!checkedMetrics.length) {
                e.preventDefault();
                alert('Please select at least one metric to analyze.');
            }
        });
    }
});
</script>
@endsection --}}

@extends('layouts.dash')

@section('content')
<style>
    /* Custom styling for checkboxes */
    .custom-checkbox {
        accent-color: #16a34a;
        border-radius: 3px;
        border: 1px solid #9ca3af;
        width: 1rem;
        height: 1rem;
    }
    
    /* Custom select arrow */
    select#table-select {
        appearance: none;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
        background-position: right 0.5rem center;
        background-repeat: no-repeat;
        background-size: 1.5em 1.5em;
        padding-right: 2.5rem;
        border: 1px solid #d1d5db;
        border-radius: 0.375rem;
        padding: 0.5rem 0.75rem;
        font-size: 0.875rem;
        line-height: 1.25;
        color: #111827;
        width: 100%;
    }
    
    /* Container styling */
    .data-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 1rem 1.5rem;
    }
    
    /* Header styling */
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #e5e7eb;
    }
    
    .page-header h1 {
        font-size: 1.5rem;
        font-weight: bold;
        color: #1f2937;
        margin: 0;
    }
    
    /* Steps navigation styling */
    .steps-nav {
        flex-shrink: 0;
        width: 250px;
        margin-right: 2rem;
    }
    
    /* Step items */
    .step-item {
        display: flex;
        align-items: center;
        padding: 0.75rem;
        margin-bottom: 1.5rem;
        border-radius: 0.375rem;
        border-left: 4px solid;
    }
    
    .step-complete {
        background-color: #ecfdf5;
        border-left-color: #10b981;
    }
    
    .step-active {
        background-color: #eff6ff;
        border-left-color: #3b82f6;
    }

    .step-incomplete {
        background-color: #f3f4f6;
        border-left-color: #9ca3af;
    }
    
    .step-number {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 2.5rem;
        height: 2.5rem;
        border-radius: 9999px;
        font-size: 1rem;
        font-weight: 600;
        color: white;
        margin-right: 0.75rem;
    }
    
    .step-complete .step-number {
        background-color: #10b981;
    }
    
    .step-active .step-number {
        background-color: #3b82f6;
    }

    .step-incomplete .step-number {
        background-color: #9ca3af;
    }
    
    .step-label {
        font-size: 0.875rem;
        font-weight: 500;
    }
    
    .step-complete .step-label {
        color: #047857;
    }
    
    .step-active .step-label {
        color: #1d4ed8;
    }

    .step-incomplete .step-label {
        color: #4b5563;
    }
    
    .step-sublabel {
        display: block;
        font-size: 0.75rem;
        color: #6b7280;
        margin-top: 0.25rem;
    }
    
    /* Analysis panel section */
    .analysis-panel {
        margin-bottom: 2rem;
        padding: 1.5rem;
        background-color: #f9fafb;
        border-radius: 0.5rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        flex-grow: 2;
    }
    
    .analysis-panel h2 {
        font-size: 0.875rem;
        font-weight: 600;
        color: #6b7280;
        text-transform: uppercase;
        margin-bottom: 0.75rem;
        letter-spacing: 0.05em;
    }
    
    /* Table selection area */
    .table-select-area {
        flex-grow: 1;
        margin-bottom: 1.5rem;
    }
    
    .table-select-area label {
        display: block;
        font-size: 0.875rem;
        font-weight: 500;
        color: #374151;
        margin-bottom: 0.25rem;
    }
    
    .table-select-area select {
        min-width: 250px;
    }
    
    /* Proceed button styling */
    .proceed-btn {
        display: inline-block;
        background-color: #ec4899;
        color: white;
        font-weight: 600;
        font-size: 0.875rem;
        padding: 0.5rem 2rem;
        border-radius: 0.375rem;
        border: none;
        cursor: pointer;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        transition: all 150ms ease-in-out;
    }
    
    .proceed-btn:hover {
        background-color: #db2777;
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }
    
    .proceed-btn:disabled {
        background-color: #f3f4f6;
        color: #9ca3af;
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
    }
    
    /* Metrics panel styling - Updated for horizontal layout */
    .metrics-panel {
        background-color: #fdf2f8;
        border-radius: 0.5rem;
        padding: 1.5rem;
        margin-top: 1.5rem;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        clear: both;
    }
    
    /* Updated metrics grid for better layout */
    .metrics-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1.5rem;
    }
    
    /* Left column for availability and distribution */
    .metrics-left {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }
    
    /* Right column for completeness, conformity, and schema */
    .metrics-right {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }
    
    /* Button container styling */
    .button-container {
        display: flex;
        justify-content: center;
        margin-top: 2rem;
    }
    
    /* Metrics category styling - Updated for horizontal items */
    .metric-category {
        padding: 1rem;
        background-color: rgba(255, 255, 255, 0.7);
        border-radius: 0.375rem;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        border: 1px solid #fbcfe8;
    }
    
    .metric-category h3 {
        font-size: 0.9rem;
        text-transform: uppercase;
        font-weight: 600;
        color: #4b5563;
        letter-spacing: 0.05em;
        margin-bottom: 0.75rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid #fbcfe8;
    }
    
    /* Updated metric items for vertical layout */
    .metric-items {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
    
    .metric-item {
        display: flex;
        align-items: center;
    }
    
    .metric-label {
        margin-left: 0.5rem;
        font-size: 1rem;
        color: #4b5563;
        white-space: nowrap;
    }
    
    /* Step content panels */
    .step-content {
        display: none;
        margin-bottom: 2rem;
        width: 100%;
        max-width: 100%;
        overflow: hidden; /* IMPORTANT: Prevents content overflow */
    }
    
    .step-content.active {
        display: block;
    }
    
    /* Column selection styling */
    .column-selection-wrapper {
        /* background-color: white;
        border: 1px solid #e5e7eb; */
        border-radius: 0.5rem;
        padding: 1rem;
        margin-bottom: 1.5rem;
        max-height: 400px;
        overflow-y: auto;
    }
    .column-list {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1rem;
        margin-top: 1rem;
    }
    
    .column-item {
        display: flex;
        align-items: center;
        padding: 0.75rem;
        background-color: #f9fafb;
        border-radius: 0.375rem;
        border: 1px solid #e5e7eb;
        transition: all 150ms ease-in-out;
        min-width: 0; /* IMPORTANT: Prevents text overflow */
    }

    .column-item:hover {
        border-color: #d1d5db;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        background-color: #f3f4f6;
    }

    .column-item input[type="checkbox"] {
        margin-right: 0.75rem;
        flex-shrink: 0; /* Prevents checkbox from shrinking */
    }

    .column-item label {
        font-size: 0.875rem;
        font-weight: 500;
        color: #374151;
        cursor: pointer;
        word-break: break-word; /* IMPORTANT: Handles long column names */
        line-height: 1.4;
        margin: 0;
    }

    
    /* Row filter styling */
    .row-filters {
        margin-top: 1rem;
    }
    
    .filter-row {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 0.5rem;
    }
    
    .filter-input {
        padding: 0.375rem 0.75rem;
        border: 1px solid #d1d5db;
        border-radius: 0.25rem;
        font-size: 0.875rem;
    }
    
    .add-filter-btn {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.5rem;
        background-color: #f3f4f6;
        border: 1px solid #d1d5db;
        border-radius: 0.25rem;
        font-size: 0.75rem;
        margin-top: 0.5rem;
        cursor: pointer;
    }
    
    .add-filter-btn svg {
        width: 0.75rem;
        height: 0.75rem;
        margin-right: 0.25rem;
    }
    
    /* Mapping results */
    .mapping-results {
        margin-top: 1.5rem;
    }
    
    .mapping-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .mapping-table th,
    .mapping-table td {
        padding: 0.5rem;
        border: 1px solid #e5e7eb;
        text-align: left;
        font-size: 0.875rem;
    }
    
    .mapping-table th {
        background-color: #f9fafb;
        font-weight: 500;
    }
    
    .mapping-status {
        display: inline-flex;
        align-items: center;
        padding: 0.125rem 0.5rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 500;
    }
    
    .status-success {
        background-color: #d1fae5;
        color: #065f46;
    }
    
    .status-error {
        background-color: #fee2e2;
        color: #b91c1c;
    }
    
    /* Step navigation buttons */
    .step-navigation {
        display: flex;
        justify-content: space-between;
        margin-top: 2rem;
    }
    
    .step-btn {
        display: inline-flex;
        align-items: center;
        padding: 0.5rem 1rem;
        background-color: #f3f4f6;
        border: 1px solid #d1d5db;
        border-radius: 0.25rem;
        font-size: 0.875rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 150ms ease-in-out;
    }
    
    .step-btn:hover {
        background-color: #e5e7eb;
    }
    
    .step-btn.next {
        background-color: #3b82f6;
        color: white;
        border-color: #3b82f6;
    }
    
    .step-btn.next:hover {
        background-color: #2563eb;
        border-color: #2563eb;
    }
    
    .step-btn.next:disabled {
        background-color: #e5e7eb;
        border-color: #d1d5db;
        color: #9ca3af;
        cursor: not-allowed;
    }
    
    /* Responsive adjustments */
    @media (max-width: 1024px) {
        .steps-nav {
            width: 100%;
            margin-right: 0;
            margin-bottom: 1.5rem;
        }
        
        .table-select-area {
            width: 100%;
        }
        
        .table-select-area select {
            width: 100%;
        }
        
        .proceed-btn {
            width: 100%;
        }
        
        .metrics-grid {
            grid-template-columns: 1fr;
        }
        
        .metric-items {
            gap: 0.75rem;
        }
        
        .metric-item {
            min-width: auto;
        }
        
        .column-list {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    
    @media (max-width: 768px) {
        .metric-items {
            gap: 0.5rem;
        }
        
        .column-list {
            grid-template-columns: 1fr;
        }
        
        .filter-row {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .filter-input {
            width: 100%;
        }
    }
</style>

<div class="data-container">
    <header class="page-header">
        <h1>Data Analysis & Quality</h1>
    </header>

    <form action="{{ route('data_analysis.preview') }}" method="POST" id="dataAnalysisForm">
        @csrf
        <input type="hidden" name="selected_table" id="selected-table-input">
        <input type="hidden" name="selected_columns" id="selected-columns-input">
        <input type="hidden" name="row_filter" id="row-filter-input">
        <input type="hidden" name="mapping_valid" id="mapping-valid-input" value="false">
        

        <section class="analysis-panel">
            <div class="flex flex-col lg:flex-row lg:items-start">
                <!-- Steps -->
                <div class="steps-nav">
                    <h2>Configuration Steps</h2>
                    
                    <!-- Step 1 - Should start as active -->
                    <div id="step1-indicator" class="step-item step-active">
                        <span class="step-number">1</span>
                        <div>
                            <span class="step-label">Select Table</span>
                            <span id="step1-sublabel" class="step-sublabel">Choose a table</span>
                        </div>
                    </div>
                    
                    <!-- Step 2 - Should start as incomplete -->
                    <div id="step2-indicator" class="step-item step-incomplete">
                        <span class="step-number">2</span>
                        <div>
                            <span class="step-label">Select Columns</span>
                            <span id="step2-sublabel" class="step-sublabel">No columns selected</span>
                        </div>
                    </div>
                    
                    <!-- Step 3 - Should start as incomplete (CHANGED FROM step-active) -->
                    <div id="step3-indicator" class="step-item step-incomplete">
                        <span class="step-number">3</span>
                        <div>
                            <span class="step-label">Select Rows</span>
                            <span id="step3-sublabel" class="step-sublabel">No filter applied</span>
                        </div>
                    </div>
                    
                    <!-- Step 4 - Should start as incomplete -->
                    <div id="step4-indicator" class="step-item step-incomplete">
                        <span class="step-number">4</span>
                        <div class="flex items-center">
                            <span class="step-label">Mapping</span>
                            <span id="step4-status" class="invisible ml-2">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                </svg>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex-grow">
                    <!-- Step 1: Table Selection -->
                    <div id="step1-content" class="step-content active">
                        <div class="table-select-area">
                            <label for="table-select">SELECT A TABLE:</label>
                            <select id="table-select">
                                <option value="">Choose a table...</option>
                                @foreach($dataSources ?? [] as $source)
                                    @if(is_object($source))
                                        <option value="{{ $source->id }}">{{ $source->data_name }}</option>
                                    @elseif(is_array($source))
                                        <option value="{{ $source['id'] }}">{{ $source['data_name'] }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="step-navigation">
                            <div></div> <!-- Empty div for spacing -->
                            <button type="button" id="step1-next" class="step-btn next" disabled>
                                Next: Select Columns
                            </button>
                        </div>
                    </div>
                
                    <!-- Step 2: Column Selection -->
                    <div id="step2-content" class="step-content">
                        <h3 class="font-medium mb-2">Select Columns to Analyze</h3>
                        <p class="text-sm text-gray-500 mb-3">Choose the columns you want to include in the analysis.</p>
                        
                        <!-- FIXED: Added proper container wrapper -->
                        <div class="column-selection-wrapper">
                            <div class="column-list" id="column-selection">
                                @if(session('columns'))
                                    @foreach(session('columns') as $column)
                                    <div class="column-item">
                                        <input type="checkbox" 
                                            class="column-checkbox" 
                                            id="column-{{ $column['id'] }}" 
                                            value="{{ $column['name'] }}" 
                                            @if(session('form_state.selectedColumns') && in_array($column['name'], session('form_state.selectedColumns'))) checked @endif>
                                        <label for="column-{{ $column['id'] }}">{{ $column['name'] }}</label>
                                    </div>
                                    @endforeach
                                @else
                                    <div class="text-center text-gray-500 p-4 col-span-3">
                                        Select a table to view columns
                                    </div>
                                @endif
                            </div>
                        </div>
                    
                        <div class="step-navigation">
                            <button type="button" class="step-btn back-to-step-1">
                                Back: Select Table
                            </button>
                            <button type="button" id="step2-next" class="step-btn next" disabled>
                                Next: Select Rows
                            </button>
                        </div>
                    </div>
                    
                    <!-- Step 3: Row Selection -->
                    <div id="step3-content" class="step-content">
                        <h3 class="font-medium mb-2">Filter Rows</h3>
                        <p class="text-sm text-gray-500 mb-3">Apply filters or select all rows.</p>
                        
                        <div class="flex items-center mb-4">
                            <input type="checkbox" id="select-all-rows" name="include_all_rows" value="1" class="custom-checkbox">
                            <label for="select-all-rows" class="ml-2">Include all rows</label>
                        </div>
                        
                        <div class="flex items-center mb-4" id="row-limit-container" style="display: none;">
                            <label for="row-limit" class="mr-2">Limit to</label>
                            <input type="number" id="row-limit" name="row_limit" class="filter-input" min="1" placeholder="Number of rows" style="width: 120px;">
                            <span class="ml-2">rows</span>
                        </div>
                        
                        <div id="row-filters" class="row-filters" style="display: none;">
                            <div class="filter-row" id="filter-row-template">
                                <select class="filter-input filter-column"></select>
                                <select class="filter-input filter-operator">
                                    <option value="eq">equals</option>
                                    <option value="neq">not equals</option>
                                    <option value="gt">greater than</option>
                                    <option value="lt">less than</option>
                                    <option value="contains">contains</option>
                                </select>
                                <input type="text" class="filter-input filter-value" placeholder="Value">
                                <button type="button" class="remove-filter">
                                    <!-- SVG icon -->
                                </button>
                            </div>
                        </div> 
                        
                        <button type="button" id="add-filter-btn" class="add-filter-btn" style="display: none;">
                            <!-- SVG icon -->
                            Add Filter
                        </button>
                        
                        <div class="step-navigation">
                            <button type="button" class="step-btn back-to-step-2">
                                Back: Select Columns
                            </button>
                            <button type="button" id="step3-next" class="step-btn next">
                                Next: Validate Mapping
                            </button>
                        </div>
                    </div>
                    
                    <!-- Step 4: Mapping Validation -->
                    <div id="step4-content" class="step-content {{ session('validation_results') ? 'active' : '' }}">
                        <h3 class="font-medium mb-2">Data Mapping Validation</h3>
                        <p class="text-sm text-gray-500 mb-3">Verify data types and make sure the mapping is valid.</p>
                        
                        <div class="mapping-results">
                            <table class="mapping-table">
                                <thead>
                                    <tr>
                                        <th>Column</th>
                                        <th>Data Type</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody id="mapping-tbody">
                                    @if(session('validation_results') && isset(session('validation_results')['columns']))
                                        @foreach(session('validation_results')['columns'] as $result)
                                            <tr>
                                                <td>{{ $result['name'] }}</td>
                                                <td>{{ $result['type'] }}</td>
                                                <td>
                                                    <span class="mapping-status {{ $result['valid'] ? 'status-success' : 'status-error' }}">
                                                        {{ $result['message'] }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endif
                                </tbody>
                            </table>
                        </div>
            
                        
                        <div id="mapping-message" class="mt-4 p-4 {{ session('validation_results') ? '' : 'hidden' }} rounded-md">
                            @if(session('validation_results'))
                                @if(session('validation_results')['all_valid'])
                                    <div class="bg-green-50 text-green-700 p-4 rounded-md">
                                        All data validated successfully! You can proceed with the analysis.
                                    </div>
                                @else
                                    <div class="bg-yellow-50 text-yellow-700 p-4 rounded-md">
                                        Some columns have data quality issues. You may still proceed, but results might be affected.
                                    </div>
                                @endif
                            @endif
                        </div>
    
                        
                        <!-- Quality Checks Panel -->
                        <section class="metrics-panel mt-8">
                            <h3 class="font-medium mb-2">Select Analysis Metrics</h3>
                            <div class="metrics-grid">
                                <!-- Left Column -->
                                <div class="metrics-left">
                                    <!-- Availability Section -->
                                    <div class="metric-category">
                                        <h3>AVAILABILITY</h3>
                                        <div class="metric-items">
                                            <div class="metric-item">
                                                <input id="row-count" name="metrics[]" value="row_count" type="checkbox" class="custom-checkbox" checked>
                                                <label for="row-count" class="metric-label">Row Count</label>
                                            </div>
                                            <div class="metric-item">
                                                <input id="execution-time" name="metrics[]" value="execution_time" type="checkbox" class="custom-checkbox">
                                                <label for="execution-time" class="metric-label">Execution Time</label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Distribution Section -->
                                    <div class="metric-category">
                                        <h3>DISTRIBUTION</h3>
                                        <div class="metric-items">
                                            <div class="metric-item">
                                                <input id="uniqueness" name="metrics[]" value="uniqueness" type="checkbox" class="custom-checkbox">
                                                <label for="uniqueness" class="metric-label">Uniqueness</label>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Completeness Section -->
                                    <div class="metric-category">
                                        <h3>COMPLETENESS</h3>
                                        <div class="metric-items">
                                            <div class="metric-item">
                                                <input id="null-values" name="metrics[]" value="null_values" type="checkbox" class="custom-checkbox">
                                                <label for="null-values" class="metric-label">Null Values</label>
                                            </div>
                                            <div class="metric-item">
                                                <input id="empty-fields" name="metrics[]" value="empty_fields" type="checkbox" class="custom-checkbox">
                                                <label for="empty-fields" class="metric-label">Empty Fields</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Right Column -->
                                <div class="metrics-right">
                                    <!-- Conformity Section -->
                                    <div class="metric-category">
                                        <h3>CONFORMITY</h3>
                                        <div class="metric-items">
                                            <div class="metric-item">
                                                <input id="min" name="metrics[]" value="min" type="checkbox" class="custom-checkbox">
                                                <label for="min" class="metric-label">Min</label>
                                            </div>
                                            <div class="metric-item">
                                                <input id="mean" name="metrics[]" value="mean" type="checkbox" class="custom-checkbox">
                                                <label for="mean" class="metric-label">Mean</label>
                                            </div>
                                            <div class="metric-item">
                                                <input id="max" name="metrics[]" value="max" type="checkbox" class="custom-checkbox" checked>
                                                <label for="max" class="metric-label">Max</label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Schema Section -->
                                    <div class="metric-category">
                                        <h3>SCHEMA</h3>
                                        <div class="metric-items">
                                            <div class="metric-item">
                                                <input id="data-type-check" name="metrics[]" value="data_type_check" type="checkbox" class="custom-checkbox" checked>
                                                <label for="data-type-check" class="metric-label">Data Type Check</label>
                                            </div>
                                            <!-- <div class="metric-item">
                                                <input id="schema-change" name="metrics[]" value="schema_change" type="checkbox" class="custom-checkbox">
                                                <label for="schema-change" class="metric-label">Schema Change</label>
                                            </div> -->
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>
                        
                        <div class="step-navigation">
                            <button type="button" class="step-btn back-to-step-3">
                                Back: Select Rows
                            </button>
                            <button type="submit" id="proceed-button" class="proceed-btn" disabled>
                                Proceed with Analysis
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Elements
        const tableSelect = document.getElementById('table-select');
        const hiddenTableInput = document.getElementById('selected-table-input');
        const hiddenColumnsInput = document.getElementById('selected-columns-input');
        const hiddenFilterInput = document.getElementById('row-filter-input');
        const hiddenMappingInput = document.getElementById('mapping-valid-input');
        const dataAnalysisForm = document.getElementById('dataAnalysisForm');
        
        // Step elements
        const step1Content = document.getElementById('step1-content');
        const step2Content = document.getElementById('step2-content');
        const step3Content = document.getElementById('step3-content');
        const step4Content = document.getElementById('step4-content');
        
        // Step indicators
        const step1Indicator = document.getElementById('step1-indicator');
        const step2Indicator = document.getElementById('step2-indicator');
        const step3Indicator = document.getElementById('step3-indicator');
        const step4Indicator = document.getElementById('step4-indicator');
        
        // Navigation buttons
        const step1Next = document.getElementById('step1-next');
        const step2Next = document.getElementById('step2-next');
        const step3Next = document.getElementById('step3-next');
        const proceedButton = document.getElementById('proceed-button');
        
        // Other elements
        const columnSelection = document.getElementById('column-selection');
        const selectAllRows = document.getElementById('select-all-rows');
        const rowFilters = document.getElementById('row-filters');
        const addFilterBtn = document.getElementById('add-filter-btn');
        const filterRowTemplate = document.getElementById('filter-row-template');
        const mappingTbody = document.getElementById('mapping-tbody');
        const mappingMessage = document.getElementById('mapping-message');
        const step4Status = document.getElementById('step4-status');
        
        
        // Store state
        const state = {
            selectedTable: null,
            selectedColumns: [],
            filterAllRows: true,
            rowFilters: [],
            rowLimit: [],
            mappingValid: false,
            columnTypes: {},
            columnsLoaded: false
        };

        
        // Helper functions
        function showStep(step) {
            // Hide all steps
            step1Content.classList.remove('active');
            step2Content.classList.remove('active');
            step3Content.classList.remove('active');
            step4Content.classList.remove('active');
            
            // Show requested step
            document.getElementById(`step${step}-content`).classList.add('active');
            
            // Update indicators
            updateStepIndicators();
        }
        
        document.getElementById('select-all-rows').addEventListener('change', function() {
            const rowLimitContainer = document.getElementById('row-limit-container');
            const rowLimitInput = document.getElementById('row-limit');
            
            if (this.checked) {
                // Include all rows - hide limit input
                rowLimitContainer.style.display = 'none';
                rowLimitInput.disabled = true;
                rowLimitInput.value = ''; // Clear the value
                state.filterAllRows = true;
                state.rowLimit = null;
                console.log('Set to include ALL rows');
            } else {
                // Limit rows - show limit input and enable it
                rowLimitContainer.style.display = 'flex';
                rowLimitInput.disabled = false;
                rowLimitInput.value = rowLimitInput.value; // Set default if empty
                state.filterAllRows = false;
                state.rowLimit = parseInt(rowLimitInput.value);
                console.log('Set to limit rows to:', state.rowLimit);
            }
            
            updateRowFilters();
        });
        
        // Update the row limit input handler:
        // document.getElementById('row-limit').addEventListener('input', function() {
        //     if (!document.getElementById('select-all-rows').checked) {
        //         state.rowLimit = parseInt(this.value) || 1000;
        //         console.log('Row limit changed to:', state.rowLimit);
        //         updateRowFilters();
        //     }
        // });
        
        function updateStepIndicators() {
            // Step 1
            if (state.selectedTable) {
                step1Indicator.classList.remove('step-active', 'step-incomplete');
                step1Indicator.classList.add('step-complete');
                document.getElementById('step1-sublabel').textContent = 'Table selected';
            } else {
                step1Indicator.classList.remove('step-complete', 'step-incomplete');
                step1Indicator.classList.add('step-active');
                document.getElementById('step1-sublabel').textContent = 'Choose a table';
            }
            
            // Step 2
            if (state.selectedColumns.length > 0) {
                step2Indicator.classList.remove('step-active', 'step-incomplete');
                step2Indicator.classList.add('step-complete');
                document.getElementById('step2-sublabel').textContent = `${state.selectedColumns.length} selected`;
            } else {
                if (step2Content.classList.contains('active')) {
                    step2Indicator.classList.remove('step-complete', 'step-incomplete');
                    step2Indicator.classList.add('step-active');
                } else {
                    step2Indicator.classList.remove('step-complete', 'step-active');
                    step2Indicator.classList.add('step-incomplete');
                }
                document.getElementById('step2-sublabel').textContent = 'No columns selected';
            }
            
            // Step 3
            if (step3Content.classList.contains('active')) {
                step3Indicator.classList.remove('step-complete', 'step-incomplete');
                step3Indicator.classList.add('step-active');
                if (state.filterAllRows) {
                    document.getElementById('step3-sublabel').textContent = 'All rows selected';
                } else {
                    document.getElementById('step3-sublabel').textContent = `${state.rowFilters.length} filters`;
                }
            } else if (step4Content.classList.contains('active')) {
                step3Indicator.classList.remove('step-active', 'step-incomplete');
                step3Indicator.classList.add('step-complete');
                if (state.filterAllRows) {
                    document.getElementById('step3-sublabel').textContent = 'All rows selected';
                } else {
                    document.getElementById('step3-sublabel').textContent = `${state.rowFilters.length} filters`;
                }
            } else {
                step3Indicator.classList.remove('step-complete', 'step-active');
                step3Indicator.classList.add('step-incomplete');
                document.getElementById('step3-sublabel').textContent = 'No filter applied';
            }
            
            // Step 4
            if (step4Content.classList.contains('active')) {
                step4Indicator.classList.remove('step-complete', 'step-incomplete');
                step4Indicator.classList.add('step-active');
                
                if (state.mappingValid) {
                    step4Status.classList.remove('invisible');
                    proceedButton.disabled = false;
                } else {
                    step4Status.classList.add('invisible');
                    proceedButton.disabled = true;
                }
            } else {
                step4Indicator.classList.remove('step-complete', 'step-active');
                step4Indicator.classList.add('step-incomplete');
                step4Status.classList.add('invisible');
            }
        }
        
        // Load columns using your FileAnalysis Service
        function loadColumns(tableId) {
            // Show loading message
            columnSelection.innerHTML = '<div class="text-center text-gray-500 p-4 col-span-3">Loading columns...</div>';
            
            // Create a form to submit to your FileAnalysis Service
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("data_analysis.get_columns") }}';
            form.style.display = 'none';
            
            // Add CSRF token
            const csrfToken = document.createElement('input');
            csrfToken.type = 'hidden';
            csrfToken.name = '_token';
            csrfToken.value = '{{ csrf_token() }}';
            form.appendChild(csrfToken);
            
            // Add table ID
            const tableInput = document.createElement('input');
            tableInput.type = 'hidden';
            tableInput.name = 'table_id';
            tableInput.value = tableId;
            form.appendChild(tableInput);
            
            // Add current step info to maintain state
            const stepInput = document.createElement('input');
            stepInput.type = 'hidden';
            stepInput.name = 'current_step';
            stepInput.value = '2';
            form.appendChild(stepInput);
            
            // Add current state data to preserve it
            const stateInput = document.createElement('input');
            stateInput.type = 'hidden';
            stateInput.name = 'form_state';
            stateInput.value = JSON.stringify({
                selectedTable: tableId,
                step: 2
            });
            form.appendChild(stateInput);
            
            // Add to document and submit
            document.body.appendChild(form);
            form.submit();
        }
        
        // Update selected columns
        function updateSelectedColumns() {
            state.selectedColumns = [];
            document.querySelectorAll('.column-checkbox:checked').forEach(checkbox => {
                state.selectedColumns.push(checkbox.value);
            });
            
            // Update hidden input
            hiddenColumnsInput.value = JSON.stringify(state.selectedColumns);
            
            // Enable/disable next button
            step2Next.disabled = state.selectedColumns.length === 0;
            
            // Update step indicators
            updateStepIndicators();
            
            // Also update filter dropdowns
            updateFilterColumnOptions();
        }
        
        // Update filter column options
        function updateFilterColumnOptions() {
            const filterColumns = document.querySelectorAll('.filter-column');
            
            filterColumns.forEach(select => {
                const currentValue = select.value;
                select.innerHTML = '';
                
                state.selectedColumns.forEach(column => {
                    const option = document.createElement('option');
                    option.value = column;
                    option.textContent = column;
                    select.appendChild(option);
                });
                
                if (state.selectedColumns.includes(currentValue)) {
                    select.value = currentValue;
                }
            });
        }
        
        // Show/hide filter UI based on "Include all rows"
        selectAllRows.addEventListener('change', updateRowFilters);

        // Add filter row
        addFilterBtn.addEventListener('click', addFilterRow);

        // Update row filters state
        function updateRowFilters() {
            const rowLimitContainer = document.getElementById('row-limit-container');
            const rowLimitInput = document.getElementById('row-limit');
            const selectAllRows = document.getElementById('select-all-rows');
        
            if (selectAllRows.checked) {
                // Include all rows mode
                state.filterAllRows = true;
                state.rowLimit = null;
                
                // Hide filter controls
                rowFilters.style.display = 'none';
                addFilterBtn.style.display = 'none';
                rowLimitContainer.style.display = 'none';
                
                // Update hidden input for form submission
                hiddenFilterInput.value = JSON.stringify({ 
                    include_all_rows: true,
                    row_limit: null 
                });
                
                return;
            }
        
            // Limit rows mode
            state.filterAllRows = false;
            
            // Show filter controls
            rowFilters.style.display = 'block';
            addFilterBtn.style.display = 'inline-flex';
            rowLimitContainer.style.display = 'flex';
        
            // Get row limit value
            state.rowLimit = parseInt(rowLimitInput.value);
            if (!rowLimitInput.value) {
                rowLimitInput.value = state.rowLimit;
            }
        
            // Gather filter data
            state.rowFilters = [];
            document.querySelectorAll('.filter-row:not(#filter-row-template)').forEach(row => {
                const column = row.querySelector('.filter-column').value;
                const operator = row.querySelector('.filter-operator').value;
                const value = row.querySelector('.filter-value').value;
        
                if (column && value) {
                    state.rowFilters.push({ column, operator, value });
                }
            });
        
            // Update hidden input for form submission
            hiddenFilterInput.value = JSON.stringify({
                include_all_rows: false,
                row_limit: state.rowLimit,
                filters: state.rowFilters
            });
        
            updateStepIndicators();
        }
        // Add a new filter row
        function addFilterRow() {
            const newRow = filterRowTemplate.cloneNode(true);
            newRow.id = '';
            newRow.style.display = 'flex';

            newRow.querySelector('.filter-value').value = '';

            newRow.querySelector('.remove-filter').addEventListener('click', function() {
                newRow.remove();
                updateRowFilters();
            });

            // Populate columns
            const columnSelect = newRow.querySelector('.filter-column');
            columnSelect.innerHTML = '';
            state.selectedColumns.forEach(column => {
                const option = document.createElement('option');
                option.value = column;
                option.textContent = column;
                columnSelect.appendChild(option);
            });

            newRow.querySelectorAll('select, input').forEach(el => {
                el.addEventListener('change', updateRowFilters);
            });

            rowFilters.appendChild(newRow);
            updateRowFilters();
        }
        // Validate mapping using your FileAnalysis Service
        function validateMapping() {
            mappingTbody.innerHTML = '<tr><td colspan="3" class="text-center">Validating mapping...</td></tr>';
            mappingMessage.classList.add('hidden');
            
            // Create form to validate with your service
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("data_analysis.validate_mapping") }}';
            form.style.display = 'none';
            
            // Add CSRF token
            const csrfToken = document.createElement('input');
            csrfToken.type = 'hidden';
            csrfToken.name = '_token';
            csrfToken.value = '{{ csrf_token() }}';
            form.appendChild(csrfToken);
            
            // Add form data
            const tableInput = document.createElement('input');
            tableInput.type = 'hidden';
            tableInput.name = 'selected_table';
            tableInput.value = state.selectedTable;
            form.appendChild(tableInput);
            
            const columnsInput = document.createElement('input');
            columnsInput.type = 'hidden';
            columnsInput.name = 'selected_columns';
            columnsInput.value = JSON.stringify(state.selectedColumns);
            form.appendChild(columnsInput);
            
            const filterInput = document.createElement('input');
            filterInput.type = 'hidden';
            filterInput.name = 'row_filter';
            filterInput.value = hiddenFilterInput.value;
            form.appendChild(filterInput);
            
            // Add current step info
            const stepInput = document.createElement('input');
            stepInput.type = 'hidden';
            stepInput.name = 'current_step';
            stepInput.value = '4';
            form.appendChild(stepInput);
            
            // IMPORTANT: Preserve the column data that was loaded
            const columnsDataInput = document.createElement('input');
            columnsDataInput.type = 'hidden';
            columnsDataInput.name = 'preserve_columns';
            columnsDataInput.value = JSON.stringify({
                columns: @json(session('columns') ?? []),
                columnTypes: state.columnTypes
            });
            form.appendChild(columnsDataInput);
            
            // Preserve form state including selected columns
            const preserveStateInput = document.createElement('input');
            preserveStateInput.type = 'hidden';
            preserveStateInput.name = 'preserve_form_state';
            preserveStateInput.value = JSON.stringify({
                selectedTable: state.selectedTable,
                selectedColumns: state.selectedColumns,
                filterAllRows: state.filterAllRows,
                rowFilters: state.rowFilters,
                step: 4
            });
            form.appendChild(preserveStateInput);
            
            document.body.appendChild(form);
            form.submit();
        }

        // Event Listeners
        
        // Step 1: Table Selection
        tableSelect.addEventListener('change', function() {
            const selectedId = this.value;
            hiddenTableInput.value = selectedId;
            
            if (selectedId) {
                state.selectedTable = selectedId;
                step1Next.disabled = false;
            } else {
                state.selectedTable = null;
                step1Next.disabled = true;
                state.columnsLoaded = false;
            }
            
            updateStepIndicators();
        });
        
        // Step navigation
        step1Next.addEventListener('click', function() {
            if (state.selectedTable) {
                loadColumns(state.selectedTable);
            }
        });
        
        step2Next.addEventListener('click', function() {
            showStep(3);
        });
        
        step3Next.addEventListener('click', function() {
            showStep(4);
            validateMapping();
        });
        
        // Back buttons
        document.querySelectorAll('.back-to-step-1').forEach(btn => {
            btn.addEventListener('click', function() {
                showStep(1);
            });
        });
        
        document.querySelectorAll('.back-to-step-2').forEach(btn => {
            btn.addEventListener('click', function() {
                showStep(2);
            });
        });
        
        document.querySelectorAll('.back-to-step-3').forEach(btn => {
            btn.addEventListener('click', function() {
                showStep(3);
            });
        });
        
        // Row filter controls
        selectAllRows.addEventListener('change', updateRowFilters);
        addFilterBtn.addEventListener('click', addFilterRow);
        
        // Initialize filter row template
        if (filterRowTemplate) {
            filterRowTemplate.querySelector('.remove-filter').addEventListener('click', function() {
                filterRowTemplate.remove();
                updateRowFilters();
            });
            filterRowTemplate.style.display = 'none';
        }
        
        // Initialize existing column checkboxes if they exist
        document.querySelectorAll('.column-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', updateSelectedColumns);
        });
        
        @if(session('columns'))
            state.columnsLoaded = true;
            // Update column types from session data
            @foreach(session('columns') as $column)
                state.columnTypes['{{ $column["name"] }}'] = '{{ $column["type"] }}';
            @endforeach
        @endif
        
        // FIXED: Handle session state initialization properly
        @if(session('form_state'))
            const sessionState = @json(session('form_state'));
            
            // Restore table selection
            if (sessionState.selectedTable) {
                state.selectedTable = sessionState.selectedTable;
                tableSelect.value = sessionState.selectedTable;
                hiddenTableInput.value = sessionState.selectedTable;
                step1Next.disabled = false;
            }
            
            // Restore selected columns
            if (sessionState.selectedColumns && sessionState.selectedColumns.length > 0) {
                state.selectedColumns = sessionState.selectedColumns;
                hiddenColumnsInput.value = JSON.stringify(sessionState.selectedColumns);
                
                setTimeout(() => {
                    document.querySelectorAll('.column-checkbox').forEach(checkbox => {
                        if (state.selectedColumns.includes(checkbox.value)) {
                            checkbox.checked = true;
                        }
                    });
                    updateStepIndicators();
                }, 100);
                
                step2Next.disabled = false;
            }
            
            // Restore row filter state
            if (sessionState.rowFilter) {
                hiddenFilterInput.value = sessionState.rowFilter;
            }
            
            // Restore mapping valid state
            if (sessionState.mappingValid !== undefined) {
                state.mappingValid = sessionState.mappingValid;
            }
            
            // CRITICAL FIX: Only show the session step if it's valid, otherwise start at step 1
            if (sessionState.step && sessionState.step > 1 && state.selectedTable) {
                showStep(sessionState.step);
            } else {
                // Force start at step 1 if no valid table is selected
                showStep(1);
            }
        @else
            // No session state - always start at step 1
            showStep(1);
        @endif
        
      
        // Form submission
        if (dataAnalysisForm) {
            dataAnalysisForm.addEventListener('submit', function (e) {
                // Validation checks...
                if (!state.selectedTable) {
                    e.preventDefault();
                    alert('Please select a table.');
                    showStep(1);
                    return;
                }
                
                if (state.selectedColumns.length === 0) {
                    e.preventDefault();
                    alert('Please select columns.');
                    showStep(2);
                    return;
                }
                
                const checkedMetrics = document.querySelectorAll('input[name="metrics[]"]:checked');
                if (!checkedMetrics.length) {
                    e.preventDefault();
                    alert('Please select at least one metric to analyze.');
                    return;
                }
                
                // CRITICAL FIX: Clean up all existing row-related inputs first
                const existingIncludeInputs = document.querySelectorAll('input[name="include_all_rows"]');
                existingIncludeInputs.forEach(input => {
                    if (input !== selectAllRows) {
                        input.remove();
                    }
                });
                
                // Remove any existing hidden row_limit inputs
                const existingRowLimitInputs = document.querySelectorAll('input[name="row_limit"]:not(#row-limit)');
                existingRowLimitInputs.forEach(input => input.remove());
                
                const selectAllRows = document.getElementById('select-all-rows');
                const rowLimitInput = document.getElementById('row-limit');
                
                // FIXED: Always create a clean hidden input for include_all_rows
                const includeAllRowsInput = document.createElement('input');
                includeAllRowsInput.type = 'hidden';
                includeAllRowsInput.name = 'include_all_rows';
                includeAllRowsInput.value = selectAllRows.checked ? '1' : '0';
                dataAnalysisForm.appendChild(includeAllRowsInput);
                
                // CRITICAL FIX: Handle row_limit properly
                if (selectAllRows.checked) {
                    // User wants ALL rows - completely disable row_limit submission
                    rowLimitInput.removeAttribute('name');
                    rowLimitInput.disabled = true;
                    
                    // Also create a hidden input to explicitly set row_limit to null
                    const noLimitInput = document.createElement('input');
                    noLimitInput.type = 'hidden';
                    noLimitInput.name = 'row_limit';
                    noLimitInput.value = '';  // Empty value means no limit
                    dataAnalysisForm.appendChild(noLimitInput);
                } else {
                    // User wants to limit rows
                    rowLimitInput.disabled = false;
                    rowLimitInput.name = 'row_limit';
                    
                    if (!rowLimitInput.value || parseInt(rowLimitInput.value) < 1) {
                        rowLimitInput.value = '100'; // Default fallback
                    }
                }
                
                // Update the hidden filter input to match
                const filterData = {
                    include_all_rows: selectAllRows.checked,
                    row_limit: selectAllRows.checked ? null : parseInt(rowLimitInput.value),
                    filters: state.rowFilters
                };

                document.getElementById('row-filter-input').value = JSON.stringify(filterData);

                // Debug logging
                console.log('Form submission with:', {
                    include_all_rows: includeAllRowsInput.value,
                    row_limit_value: selectAllRows.checked ? 'null/empty' : rowLimitInput.value,
                    row_limit_disabled: rowLimitInput.disabled,
                    row_limit_has_name: rowLimitInput.hasAttribute('name'),
                    filter_data: filterData
                });
            });
        }
        
    });
</script>
@endsection