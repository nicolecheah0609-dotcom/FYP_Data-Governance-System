@extends('layouts.dash')

@section('content')
<style>
    .report-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
        background: white;
    }
    
    .report-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 2px solid #e5e7eb;
    }
    
    .report-title {
        font-size: 24px;
        font-weight: 600;
        color: #111827;
    }
    
    .report-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 30px;
        border: 1px solid #e5e7eb;
    }
    
    .report-table th {
        background-color: #f9fafb;
        padding: 12px 16px;
        text-align: center;
        font-weight: 600;
        border: 1px solid #e5e7eb;
    }
    
    .report-table td {
        padding: 12px 16px;
        text-align: center;
        border: 1px solid #e5e7eb;
    }
    
    .quality-good { color: #059669; font-weight: 600; }
    .quality-moderate { color: #d97706; font-weight: 600; }
    .quality-bad { color: #dc2626; font-weight: 600; }
    
    .sample-data-table {
        font-size: 0.9rem;
    }
    
    .sample-data-table td {
        padding: 8px 12px;
        max-width: 200px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    
    @media print {
        .no-print { display: none; }
        .report-container { 
            max-width: none; 
            margin: 0; 
            padding: 10px; 
        }
    }
</style>

<div class="report-container">
    <!-- Report Header -->
    <div class="report-header">
        <div>
            <h1 class="report-title">Data Quality Report</h1>
            <p class="text-gray-600">Table Name: <strong>{{ $dataDetail->data_name ?? 'Unknown Table' }}</strong></p>
            <p class="text-sm text-gray-500">Generated: {{ $generatedAt ?? now()->format('Y-m-d H:i:s') }}</p>
        </div>
        <div class="no-print">
            <button onclick="window.print()" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 mr-2">
                Print Report
            </button>
            <a href="{{ url()->previous() }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                Back to Analysis
            </a>
        </div>
    </div>

    @if(isset($qualityData) && $qualityData['status'] === 'success')
        <!-- Quality Metrics Overview - FIXED KEYS -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-gray-50 p-4 rounded text-center">
                <div class="text-2xl font-bold text-blue-600">{{ $qualityData['metrics']['overall_data_quality_score'] ?? 0 }}%</div>
                <div class="text-sm text-gray-600">Overall Quality</div>
            </div>
            <div class="bg-gray-50 p-4 rounded text-center">
                <div class="text-2xl font-bold text-green-600">{{ $qualityData['metrics']['average_completeness_score'] ?? 0 }}%</div>
                <div class="text-sm text-gray-600">Completeness</div>
            </div>
             <div class="bg-gray-50 p-4 rounded text-center">
                <div class="text-2xl font-bold text-yellow-600">{{ $qualityData['metrics']['average_uniqueness_score'] ?? 0 }}%</div>
                <div class="text-sm text-gray-600">Uniqueness</div>
            </div>
             <div class="bg-gray-50 p-4 rounded text-center">
                <div class="text-2xl font-bold text-purple-600">{{ $qualityData['metrics']['average_consistency_score'] ?? 0 }}%</div>
                <div class="text-sm text-gray-600">Consistency</div>
            </div>
            <!-- <div class="bg-gray-50 p-4 rounded text-center">
                <div class="text-2xl font-bold text-orange-600">{{ $qualityData['metrics']['average_accuracy_score'] ?? 0 }}%</div>
                <div class="text-sm text-gray-600">Accuracy</div>
            </div> -->
        </div>
    
        <!-- Summary Table - FIXED -->
        <div class="mb-8">
            <h3 class="text-lg font-medium mb-4">Quality Summary</h3>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>NAME</th>
                        <th>TESTS</th>
                        <th>SUCCESS %</th>
                        <th>OWNER</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>{{ $dataDetail->data_name ?? 'Data Table' }}</td>
                        <td>{{ $qualityData['summary']['total_tests'] ?? 0 }}</td>
                        <td>{{ round($qualityData['metrics']['overall_data_quality_score'] ?? 0, 1) }}%</td>
                        <td>{{ $dataDetail->data_owner ?? auth()->user()->name ?? 'System User' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    
        <!-- Additional Quality Breakdown -->
        <div class="mb-8">
            <h3 class="text-lg font-medium mb-4">Quality Breakdown</h3>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                <div class="bg-green-50 p-4 rounded text-center">
                    <div class="text-xl font-bold text-green-600">{{ $qualityData['metrics']['high_quality_columns'] ?? 0 }}</div>
                    <div class="text-sm text-gray-600">High Quality Columns</div>
                </div>
                <div class="bg-yellow-50 p-4 rounded text-center">
                    <div class="text-xl font-bold text-yellow-600">{{ $qualityData['metrics']['medium_quality_columns'] ?? 0 }}</div>
                    <div class="text-sm text-gray-600">Medium Quality Columns</div>
                </div>
                <div class="bg-red-50 p-4 rounded text-center">
                    <div class="text-xl font-bold text-red-600">{{ $qualityData['metrics']['low_quality_columns'] ?? 0 }}</div>
                    <div class="text-sm text-gray-600">Low Quality Columns</div>
                </div>
            </div>
        </div>
        <!-- Column Quality Analysis (Using Real Data) -->
        <div class="mb-8">
            <h3 class="text-lg font-medium mb-4">Column Quality Analysis</h3>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Column Name</th>
                        <th>Data Type</th>
                        <th>Total Rows</th>
                        <th>Valid Values</th>
                        <th>Completeness</th>
                        <th>Quality Score</th>
                        <th>Quality Level</th>
                    </tr>
                </thead>
                <tbody>
                    @if(isset($qualityData['columns']) && count($qualityData['columns']) > 0)
                        @foreach($qualityData['columns'] as $columnName => $columnQuality)
                            <tr>
                                <td><strong>{{ $columnName }}</strong></td>
                                <td>{{ $columnQuality['predominant_type'] ?? 'Unknown' }}</td>
                                <td>{{ $columnQuality['total_rows'] ?? 0 }}</td>
                                <td>{{ $columnQuality['valid_count'] ?? 0 }}</td>
                                <td>{{ $columnQuality['completeness'] ?? 0 }}%</td>
                                <td>{{ $columnQuality['quality_score'] ?? 0 }}%</td>
                                <td>
                                    <span class="quality-{{ strtolower($columnQuality['quality_level'] ?? 'bad') }}">
                                        {{ $columnQuality['quality_level'] ?? 'Unknown' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="7" class="text-center text-gray-500 py-8">
                                No column analysis data available. Please run data quality analysis first.
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        {{-- <!-- Sample Data from Actual File (if available) -->
        @if(isset($sampleData) && count($sampleData) > 0)
        <div class="mb-8">
            <h3 class="text-lg font-medium mb-4">Sample Data (First 5 rows)</h3>
            <div class="overflow-x-auto">
                <table class="report-table sample-data-table">
                    <thead>
                        <tr>
                            @foreach(array_keys($sampleData[0]) as $header)
                                <th>{{ $header }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(array_slice($sampleData, 0, 5) as $row)
                            <tr>
                                @foreach($row as $value)
                                    <td title="{{ $value }}">
                                        @if($value === null || $value === '')
                                            <span class="text-gray-400 italic">null</span>
                                        @else
                                            {{ strlen($value) > 30 ? substr($value, 0, 30) . '...' : $value }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif --}}

        <!-- Data Quality Issues (Real Data) -->
        <div class="mb-8">
            <h3 class="text-lg font-medium mb-4">Quality Assessment Details</h3>
            
            @if(isset($qualityData['columns']) && count($qualityData['columns']) > 0)
                @foreach($qualityData['columns'] as $columnName => $columnQuality)
                    <div class="mb-4 p-4 border rounded-lg">
                        <h4 class="font-medium mb-2">{{ $columnName }}</h4>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                            <div>
                                <span class="text-gray-600">Total Rows:</span>
                                <span class="font-medium">{{ $columnQuality['total_rows'] ?? 0 }}</span>
                            </div>
                            <div>
                                <span class="text-gray-600">Valid Values:</span>
                                <span class="font-medium">{{ $columnQuality['valid_count'] ?? 0 }}</span>
                            </div>
                            <div>
                                <span class="text-gray-600">Null Values:</span>
                                <span class="font-medium">{{ $columnQuality['null_count'] ?? 0 }}</span>
                            </div>
                            <div>
                                <span class="text-gray-600">Unique Values:</span>
                                <span class="font-medium">{{ $columnQuality['unique_count'] ?? 0 }}</span>
                            </div>
                        </div>
                        
                        @if(isset($columnQuality['sample_values']) && count($columnQuality['sample_values']) > 0)
                        <div class="mt-2">
                            <span class="text-gray-600 text-sm">Sample Values:</span>
                            <span class="text-sm">{{ implode(', ', array_slice($columnQuality['sample_values'], 0, 5)) }}</span>
                        </div>
                        @endif
                    </div>
                @endforeach
            @endif
        </div>

        <!-- Issues and Recommendations (Real Data) -->
        @if(isset($qualityData['summary']['critical_issues']) && !empty($qualityData['summary']['critical_issues']) || isset($qualityData['summary']['recommendations']) && !empty($qualityData['summary']['recommendations']))
        <div class="mb-8">
            <h3 class="text-lg font-medium mb-4">Analysis Results</h3>
            
            @if(isset($qualityData['summary']['critical_issues']) && !empty($qualityData['summary']['critical_issues']))
            <div class="mb-4 p-4 bg-red-50 rounded-lg">
                <h4 class="font-medium text-red-800 mb-2">Critical Issues Found:</h4>
                <ul class="list-disc pl-6 space-y-1">
                    @foreach($qualityData['summary']['critical_issues'] as $issue)
                        <li class="text-red-700">{{ $issue }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            @if(isset($qualityData['summary']['recommendations']) && !empty($qualityData['summary']['recommendations']))
            <div class="mb-4 p-4 bg-blue-50 rounded-lg">
                <h4 class="font-medium text-blue-800 mb-2">Recommendations:</h4>
                <ul class="list-disc pl-6 space-y-1">
                    @foreach($qualityData['summary']['recommendations'] as $recommendation)
                        <li class="text-blue-700">{{ $recommendation }}</li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>
        @endif

    @else
        <div class="text-center p-8">
            <div class="mb-4">
                <svg class="w-16 h-16 mx-auto text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <h3 class="text-lg font-medium text-gray-900 mb-2">Quality Report Not Available</h3>
            <p class="text-gray-500">{{ $qualityData['message'] ?? 'Unable to generate quality report. Please run data analysis first.' }}</p>
            <div class="mt-4">
                <a href="{{ url()->previous() }}" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    Return to Analysis
                </a>
            </div>
        </div>
    @endif

    <!-- Footer -->
    <div class="text-center text-sm text-gray-500 border-t pt-4 mt-8">
        <p>Data Quality Report generated by Data Analysis System</p>
        <p>{{ $generatedAt ?? now()->format('Y-m-d H:i:s') }}</p>
    </div>
</div>
@endsection