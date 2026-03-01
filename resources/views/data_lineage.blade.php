@extends('layouts.dash')

@section('content')
<style>
    /* Enhanced styles for data extraction lineage with column details */
    .lineage-container {
        display: flex;
        flex-direction: column;
        height: 100vh;
        padding: 20px;
        overflow: hidden; 
    }

    .extraction-toolbar {
        background: white;
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
    }

    .controls-section {
        background: white;
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
    }

    .filter-section {
        display: flex;
        gap: 10px;
        align-items: center;
    }

    .filter-dropdown {
        padding: 8px 12px;
        border: 1px solid #d1d5db;
        border-radius: 6px;
        background: white;
        min-width: 150px;
    }

    .action-buttons {
        display: flex;
        gap: 10px;
    }

    .schema-node {
        background: white;
        border: 2px solid #ddd;
        border-radius: 12px;
        min-width: 280px;
        max-width: 320px;
        box-shadow: 0 6px 12px rgba(0,0,0,0.15);
        position: absolute;
        cursor: move;
        transition: box-shadow 0.3s ease;
        user-select: none; /* Prevent text selection during drag */
        z-index: 10;
    }

    .schema-node:hover {
        box-shadow: 0 8px 16px rgba(0,0,0,0.2);
    }

    .schema-node.dragging {
        box-shadow: 0 12px 24px rgba(0,0,0,0.3);
        transform: scale(1.02);
        z-index: 100;
        opacity: 0.9;
    }

    .schema-node.source { 
        border-color: #10b981; 
        background: linear-gradient(135deg, #ecfdf5 0%, #f0fdf4 100%);
    }
    
    .schema-node.transform { 
        border-color: #8b5cf6; 
        background: linear-gradient(135deg, #f3e8ff 0%, #faf5ff 100%);
    }
    
    .schema-node.target { 
        border-color: #3b82f6; 
        background: linear-gradient(135deg, #dbeafe 0%, #eff6ff 100%);
    }

    /* Drag handle for better UX */
    .schema-header {
        background: rgba(255,255,255,0.9);
        padding: 15px;
        border-bottom: 1px solid #e2e8f0;
        border-radius: 10px 10px 0 0;
        position: relative;
        cursor: move;
    }

    .schema-header::after {
        content: "⋮⋮";
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: #9ca3af;
        font-size: 14px;
        line-height: 0.8;
        letter-spacing: 2px;
    }

    .schema-title {
        font-weight: bold;
        color: #1f2937;
        margin: 0;
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .schema-type {
        font-size: 11px;
        text-transform: uppercase;
        color: #6b7280;
        margin: 4px 0 0 0;
        font-weight: 600;
    }

    .node-icon {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        color: white;
        font-weight: bold;
    }

    .source .node-icon { background: #10b981; }
    .transform .node-icon { background: #8b5cf6; }
    .target .node-icon { background: #3b82f6; }

    .schema-details {
        padding: 12px;
        font-size: 12px;
        max-height: 300px;
        overflow-y: auto;
        cursor: default; /* Don't allow dragging from details section */
    }

    .extraction-info {
        background: #f8fafc;
        padding: 8px;
        border-radius: 6px;
        margin-top: 8px;
        border-left: 3px solid #8b5cf6;
    }

    .extraction-info-item {
        margin: 4px 0;
        display: flex;
        justify-content: space-between;
    }

    .extraction-info-label {
        font-weight: 500;
        color: #4b5563;
    }

    .extraction-info-value {
        color: #6b7280;
    }

    /* Column display styles */
    .columns-section {
        margin-top: 10px;
        border-top: 1px solid #e5e7eb;
        padding-top: 8px;
    }

    .columns-header {
        font-weight: 600;
        color: #374151;
        margin-bottom: 6px;
        font-size: 11px;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .columns-list {
        max-height: 120px;
        overflow-y: auto;
    }

    .column-item {
        padding: 4px 8px;
        background: #f3f4f6;
        border-radius: 4px;
        margin: 2px 0;
        font-size: 10px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-left: 3px solid transparent;
    }

    .column-item.selected {
        background: #dbeafe;
        border-left-color: #3b82f6;
    }

    .column-item.source-column {
        background: #ecfdf5;
        border-left-color: #10b981;
    }

    .column-item.target-column {
        background: #fef3c7;
        border-left-color: #f59e0b;
    }

    .column-name {
        font-weight: 500;
        color: #374151;
    }

    .column-type {
        color: #6b7280;
        font-size: 9px;
    }

    .column-mapping {
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        padding: 6px;
        margin: 4px 0;
        font-size: 10px;
    }

    .mapping-arrow {
        color: #8b5cf6;
        font-weight: bold;
        margin: 0 4px;
    }

    .source-column-ref {
        color: #10b981;
        font-weight: 500;
    }

    .target-column-ref {
        color: #3b82f6;
        font-weight: 500;
    }

    .connection-line {
        position: absolute;
        pointer-events: none;
        z-index: 1;
    }

    .connection-path {
        stroke: #6b7280;
        stroke-width: 3;
        fill: none;
        marker-end: url(#arrowhead);
        transition: all 0.3s ease;
    }

    .connection-path.extraction {
        stroke: #10b981;
        stroke-dasharray: 5,5;
        animation: flow 2s linear infinite;
    }

    .connection-path.creation {
        stroke: #3b82f6;
        stroke-width: 4;
    }

    .connection-path.column-mapping {
        stroke: #f59e0b;
        stroke-width: 2;
        stroke-dasharray: 3,3;
    }

    @keyframes flow {
        0% { stroke-dashoffset: 10; }
        100% { stroke-dashoffset: 0; }
    }

    .connection-label {
        background: white;
        padding: 6px 10px;
        border-radius: 12px;
        font-size: 11px;
        border: 2px solid #e5e7eb;
        position: absolute;
        transform: translate(-50%, -50%);
        white-space: nowrap;
        z-index: 5;
        font-weight: 600;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        max-width: 200px;
        text-align: center;
        pointer-events: none; /* Don't interfere with dragging */
    }

    .connection-label.detailed {
        background: #fef3c7;
        border-color: #f59e0b;
        color: #92400e;
    }

    .diagram-canvas {
        flex: 1;
        position: relative;
        overflow: auto;
        background: linear-gradient(45deg, #f8fafc 25%, transparent 25%, transparent 75%, #f8fafc 75%, #f8fafc), 
                    linear-gradient(45deg, #f8fafc 25%, transparent 25%, transparent 75%, #f8fafc 75%, #f8fafc);
        background-size: 20px 20px;
        background-position: 0 0, 10px 10px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        min-height: 600px; /* Minimum height */
        max-height: none; /* Allow unlimited height */
        
        /* Enable smooth scrolling */
        scroll-behavior: smooth;
        
        /* Custom scrollbar styling */
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 #f1f5f9;
    }

    /* Pan mode cursor */
    .diagram-canvas.pan-mode {
        cursor: grab;
    }

    .diagram-canvas.pan-mode:active {
        cursor: grabbing;
    }
    .diagram-canvas::-webkit-scrollbar {
        width: 12px;
        height: 12px;
    }

    .diagram-canvas::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 6px;
    }

    .diagram-canvas::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 6px;
        border: 2px solid #f1f5f9;
    }

    .diagram-canvas::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }

    .diagram-canvas::-webkit-scrollbar-corner {
        background: #f1f5f9;
    }

    .diagram-empty-state {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        text-align: center;
        color: #6b7280;
        flex-direction: column;
        align-items: center;
        gap: 20px;
        pointer-events: none;
    }

    .empty-icon {
        font-size: 64px;
        opacity: 0.5;
    }

    .zoom-controls {
        position: fixed;
        top: 120px;
        right: 20px;
        display: flex;
        flex-direction: column;
        gap: 5px;
        z-index: 100;
    }

    .zoom-btn {
        width: 45px;
        height: 45px;
        border: none;
        background: white;
        border-radius: 50%;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 18px;
        transition: all 0.2s;
    }

    .zoom-btn:hover {
        background: #f3f4f6;
        transform: scale(1.1);
    }

    /* Layout controls */
    .layout-controls {
        position: fixed;
        top: 120px;
        left: 20px;
        display: flex;
        flex-direction: column;
        gap: 5px;
        z-index: 100;
    }

    .layout-btn {
        width: 45px;
        height: 45px;
        border: none;
        background: white;
        border-radius: 50%;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 14px;
        transition: all 0.2s;
        color: #374151;
    }

    .layout-btn:hover {
        background: #f3f4f6;
        transform: scale(1.1);
    }

    .layout-btn.active {
        background: #3b82f6;
        color: white;
    }

    /* Grid snap indicators */
    .grid-indicators {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
        opacity: 0;
        transition: opacity 0.2s;
        z-index: 1;
    }

    .grid-indicators.visible {
        opacity: 0.3;
    }

    .grid-dot {
        position: absolute;
        width: 2px;
        height: 2px;
        background: #6b7280;
        border-radius: 50%;
    }

    /* Positioning info */
    .position-info {
        position: fixed;
        bottom: 20px;
        left: 20px;
        background: rgba(0,0,0,0.8);
        color: white;
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 12px;
        font-family: monospace;
        z-index: 100;
        opacity: 0;
        transition: opacity 0.2s;
    }

    .position-info.visible {
        opacity: 1;
    }

    /* Rest of your existing styles... */
    .extraction-modal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 1000;
    }

    .extraction-modal-content {
        background: white;
        padding: 30px;
        border-radius: 12px;
        width: 90%;
        max-width: 800px;
        max-height: 80vh;
        overflow-y: auto;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 5px;
        font-weight: 600;
        color: #374151;
    }

    .form-control {
        width: 100%;
        padding: 10px;
        border: 1px solid #d1d5db;
        border-radius: 6px;
        font-size: 14px;
    }

    .btn {
        padding: 10px 20px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.2s;
    }

    .btn-primary {
        background: #3b82f6;
        color: white;
    }

    .btn-secondary {
        background: #6b7280;
        color: white;
    }

    .btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.15);
    }

    /* Column selection in modal */
    .column-selection-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-top: 15px;
    }

    .dataset-columns {
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        padding: 15px;
    }

    .dataset-title {
        font-weight: 600;
        margin-bottom: 10px;
        color: #374151;
    }

    .column-checkbox-item {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 5px 0;
        padding: 5px;
        border-radius: 4px;
        transition: background 0.2s;
    }

    .column-checkbox-item:hover {
        background: #f3f4f6;
    }

    .column-checkbox-item input[type="checkbox"] {
        margin: 0;
    }

    .column-checkbox-label {
        font-size: 12px;
        color: #374151;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .column-data-type {
        color: #6b7280;
        font-size: 10px;
    }
        .mapping-indicator {
        font-size: 10px;
        color: #6b7280;
        font-weight: normal;
    }
    
    .mapped-column {
        background: #ecfdf5;
        border-left-color: #10b981;
    }
    
    .unmapped-column {
        background: #f9fafb;
        border-left-color: #d1d5db;
    }
    
    .mapping-icon {
        margin-right: 6px;
        font-size: 12px;
    }
    
    .mapped-indicator {
        color: #10b981;
        font-weight: bold;
    }
    
    .column-info {
        display: flex;
        align-items: center;
        gap: 4px;
    }
    
    .transformation-note {
        font-size: 9px;
        color: #8b5cf6;
        font-style: italic;
        margin-top: 2px;
    }
    .schema-node {
        position: absolute;
        background: white;
        border: 2px solid #ddd;
        border-radius: 12px;
        min-width: 280px;
        max-width: 320px;
        max-height: 500px; /* Limit individual node height */
        box-shadow: 0 6px 12px rgba(0,0,0,0.15);
        cursor: move;
        transition: box-shadow 0.3s ease, transform 0.1s ease;
        user-select: none;
        z-index: 10;
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }
    
    .schema-node:hover {
        transform: translateY(-2px);
    }
    
    .schema-node.dragging {
        transform: scale(1.05);
        box-shadow: 0 15px 30px rgba(0,0,0,0.3);
        cursor: grabbing !important;
        z-index: 1000;
    }
    
    .schema-header[data-drag-handle] {
        cursor: grab;
    }
    
    .schema-header[data-drag-handle]:active {
        cursor: grabbing;
    }
</style>

<div class="lineage-container">
    <!-- Extraction Toolbar -->
    <div class="extraction-toolbar">
        <div>
            <h3>📊 Interactive Data Lineage with Column Mapping</h3>
            <p class="text-muted">Drag nodes to arrange the layout. Visualize how specific columns flow from source tables through extraction processes.</p>
        </div>
        
        <div class="action-buttons">
            <!-- <button class="btn btn-primary" onclick="openExtractionModal()">
                🔗 Create Data Extraction
            </button> -->
            <button class="btn btn-secondary" onclick="refreshLineage()">
                🔄 Refresh View
            </button>
        </div>
    </div>

    <!-- Controls Section -->
    <div class="controls-section">
        <div class="filter-section">
            <select class="filter-dropdown" id="searchLineage">
                <option value="">🔍 All Datasets</option>
                @foreach($datasets as $dataset)
                    <option value="{{ $dataset->id }}">{{ $dataset->data_name }}</option>
                @endforeach
            </select>
            
            <select class="filter-dropdown" id="ownerFilter">
                <option value="">👤 All Owners</option>
                @foreach($owners as $owner)
                    <option value="{{ $owner }}">{{ $owner }}</option>
                @endforeach
            </select>
            
            {{-- <select class="filter-dropdown" id="columnFilter">
                <option value="">📋 Show All Details</option>
                <option value="columns-only">Show Columns Only</option>
                <option value="mappings-only">Show Mappings Only</option>
            </select> --}}
        </div>
        
        <div class="action-buttons">
            <button class="btn btn-secondary" onclick="resetFilters()">🔄 Reset Filters</button>
            <button class="btn btn-secondary" onclick="autoArrange()">🎯 Auto Arrange</button>
            <button class="btn btn-secondary" onclick="saveLayout()">💾 Save Layout</button>
            <button class="btn btn-primary" onclick="exportLineage()">📁 Export Lineage</button>
        </div>
    </div>

    {{-- <!-- Layout Controls -->
    <div class="layout-controls">
        <button class="layout-btn" id="gridSnapBtn" onclick="toggleGridSnap()" title="Toggle Grid Snap">
            📐
        </button>
        <button class="layout-btn" id="panModeBtn" onclick="togglePanMode()" title="Toggle Pan Mode">
            ✋
        </button>
        <button class="layout-btn" onclick="alignNodes('horizontal')" title="Align Horizontally">
            ⬌
        </button>
        <button class="layout-btn" onclick="alignNodes('vertical')" title="Align Vertically">
            ⬍
        </button>
    </div> --}}

    <!-- Diagram Canvas -->
    <div class="diagram-canvas" id="diagramCanvas">
        <svg id="connectionSvg" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; z-index: 1;">
            <defs>
                <marker id="arrowhead" markerWidth="12" markerHeight="8" refX="11" refY="4" orient="auto">
                    <polygon points="0 0, 12 4, 0 8" fill="#6b7280" />
                </marker>
                <marker id="columnArrow" markerWidth="10" markerHeight="6" refX="9" refY="3" orient="auto">
                    <polygon points="0 0, 10 3, 0 6" fill="#f59e0b" />
                </marker>
            </defs>
        </svg>
        
        <!-- Grid indicators for snapping -->
        <div class="grid-indicators" id="gridIndicators"></div>
        
        <div id="dataFlowDiagram" class="data-flow-diagram"></div>
        
        <div class="diagram-empty-state" id="emptyState" style="display: none;">
            <div class="empty-icon">🔗</div>
            <h4>No Data Extractions Found</h4>
            <p>Create your first data extraction to see the lineage visualization with column mappings</p>
            <button class="btn btn-primary" onclick="openExtractionModal()">Create Data Extraction</button>
        </div>
    </div>

    <!-- Zoom Controls -->
    <div class="zoom-controls">
        <button class="zoom-btn" onclick="zoomIn()">+</button>
        <button class="zoom-btn" onclick="zoomOut()">−</button>
        <button class="zoom-btn" onclick="resetZoom()">⌂</button>
        <button class="zoom-btn" onclick="fitToScreen()">⊞</button>
    </div>

    <!-- Position Info -->
    <div class="position-info" id="positionInfo">
        X: 0, Y: 0
    </div>
</div>

<!-- Enhanced Data Extraction Modal with Column Selection -->
<div id="extractionModal" class="extraction-modal" style="display: none;">
    <div class="extraction-modal-content">
        <h3>🔗 Create Data Extraction with Column Mapping</h3>
        <form id="extractionForm">
            <div class="form-group">
                <label>Extraction Name</label>
                <input type="text" name="extraction_name" class="form-control" placeholder="e.g., Customer Sales Analysis" required>
            </div>
            
            <div class="form-group">
                <label>Source Datasets</label>
                <select name="source_dataset_ids[]" id="sourceDatasets" class="form-control" multiple required>
                    @foreach($datasets as $dataset)
                        <option value="{{ $dataset->id }}" data-columns='@json($dataset->columnDetails ?? [])'>
                            {{ $dataset->data_name }}
                        </option>
                    @endforeach
                </select>
                <small>Hold Ctrl/Cmd to select multiple datasets</small>
            </div>

            <div class="form-group" id="columnSelectionSection" style="display: none;">
                <label>Select Columns to Extract and Combine</label>
                <div class="column-selection-grid" id="columnSelectionGrid">
                    <!-- Dynamic column selection will be populated here -->
                </div>
            </div>
            
            <div class="form-group">
                <label>Target Dataset Name</label>
                <input type="text" name="target_dataset_name" class="form-control" placeholder="Name for the new combined dataset" required>
            </div>
            
            <div class="form-group">
                <label>Join Method</label>
                <select name="join_method" class="form-control" required>
                    <option value="inner">Inner Join</option>
                    <option value="left">Left Join</option>
                    <option value="right">Right Join</option>
                    <option value="full">Full Outer Join</option>
                    <option value="union">Union (Combine All)</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Extraction Description</label>
                <textarea name="description" class="form-control" rows="3" placeholder="Describe what this extraction does and how columns are combined"></textarea>
            </div>
            
            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 30px;">
                <button type="button" class="btn btn-secondary" onclick="closeExtractionModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Extraction</button>
            </div>
        </form>
    </div>
</div>

{{-- <script>
document.addEventListener('DOMContentLoaded', function() {
    let lineageData = @json($lineageData ?? []);
    let currentZoom = 1;
    let isDragging = false;
    let dragElement = null;
    let dragOffset = { x: 0, y: 0 };
    let gridSnapEnabled = false;
    let panModeEnabled = false;
    let gridSize = 20;
    let nodePositions = new Map(); // Store node positions
    
    const canvas = document.getElementById('diagramCanvas');
    const diagram = document.getElementById('dataFlowDiagram');
    const connectionSvg = document.getElementById('connectionSvg');
    const emptyState = document.getElementById('emptyState');
    const positionInfo = document.getElementById('positionInfo');
    const gridIndicators = document.getElementById('gridIndicators');
    
    // Initialize the diagram
    renderExtractionLineage(lineageData);
    setupDragAndDrop();
    setupGridIndicators();
    
    function renderExtractionLineage(data) {
        console.log('Rendering interactive extraction lineage:', data);
        
        if (!data || !data.nodes || data.nodes.length === 0) {
            showEmptyState();
            return;
        }
        
        hideEmptyState();
        
        // Clear previous content
        if (diagram) diagram.innerHTML = '';
        if (connectionSvg) {
            connectionSvg.innerHTML = `
                <defs>
                    <marker id="arrowhead" markerWidth="12" markerHeight="8" refX="11" refY="4" orient="auto">
                        <polygon points="0 0, 12 4, 0 8" fill="#6b7280" />
                    </marker>
                    <marker id="columnArrow" markerWidth="10" markerHeight="6" refX="9" refY="3" orient="auto">
                        <polygon points="0 0, 10 3, 0 6" fill="#f59e0b" />
                    </marker>
                </defs>
            `;
        }
        
        // Calculate initial positions or use saved positions
        const positions = calculateExtractionLayout(data.nodes);
        
        // Create nodes with column details
        data.nodes.forEach(node => {
            createExtractionNodeWithColumns(node, positions[node.id]);
        });
        
        // Create connections with column mappings
        setTimeout(() => {
            if (data.connections) {
                renderExtractionConnectionsWithColumns(data.connections);
            }
        }, 200);
    }
    
    function calculateExtractionLayout(nodes) {
        const positions = {};
        const canvasRect = canvas ? canvas.getBoundingClientRect() : { width: 1200, height: 700 };
        const width = canvasRect.width - 100;
        const height = canvasRect.height - 100;
        
        // Load saved positions from localStorage if available
        const savedPositions = localStorage.getItem('lineage-node-positions');
        if (savedPositions) {
            const parsed = JSON.parse(savedPositions);
            for (const [nodeId, position] of Object.entries(parsed)) {
                if (nodes.find(n => n.id === nodeId)) {
                    positions[nodeId] = position;
                    nodePositions.set(nodeId, position);
                }
            }
        }
        
        // Group nodes by type
        const sources = nodes.filter(n => n.type === 'source');
        const transforms = nodes.filter(n => n.type === 'transform');
        const targets = nodes.filter(n => n.type === 'target');
        
        // Layout: Sources (left) -> Transforms (center) -> Targets (right)
        const columnWidth = width / 3;
        
        // Position nodes that don't have saved positions
        sources.forEach((node, index) => {
            if (!positions[node.id]) {
                positions[node.id] = {
                    x: 50,
                    y: 50 + (index * 300)
                };
                nodePositions.set(node.id, positions[node.id]);
            }
        });
        
        transforms.forEach((node, index) => {
            if (!positions[node.id]) {
                positions[node.id] = {
                    x: 50 + columnWidth,
                    y: 100 + (index * 350)
                };
                nodePositions.set(node.id, positions[node.id]);
            }
        });
        
        targets.forEach((node, index) => {
            if (!positions[node.id]) {
                positions[node.id] = {
                    x: 50 + (columnWidth * 2),
                    y: 50 + (index * 300)
                };
                nodePositions.set(node.id, positions[node.id]);
            }
        });
        
        return positions;
    }
    
    function createExtractionNodeWithColumns(node, position) {
        if (!diagram) return;
        
        const nodeElement = document.createElement('div');
        nodeElement.className = `schema-node ${node.type}`;
        nodeElement.dataset.id = node.id;
        nodeElement.style.position = 'absolute';
        nodeElement.style.left = `${position.x}px`;
        nodeElement.style.top = `${position.y}px`;
        
        let iconText = '📊';
        if (node.type === 'source') iconText = '🗃️';
        if (node.type === 'transform') iconText = '⚙️';
        if (node.type === 'target') iconText = '🎯';
        
        let nodeContent = `
            <div class="schema-header" data-drag-handle>
                <div class="schema-title">
                    <span class="node-icon">${iconText}</span>
                    ${node.name || 'Unnamed Node'}
                </div>
                <div class="schema-type">${(node.type || 'unknown').toUpperCase()}</div>
            </div>
            <div class="schema-details">
                <div><strong>Owner:</strong> ${node.owner || 'Not specified'}</div>
                <div><strong>Updated:</strong> ${node.lastUpdated || 'Unknown'}</div>
        `;
        
        // Add columns section with mapping indicators
        if (node.columns && node.columns.length > 0) {
            const mappedCount = node.columns.filter(col => col.isMapped).length;
            const totalCount = node.columns.length;
            
            nodeContent += `
                <div class="columns-section">
                    <div class="columns-header">
                        📋 ${node.type === 'source' ? 'Source' : node.type === 'target' ? 'Target' : 'Processing'} Columns 
                        <span class="mapping-indicator">(${mappedCount}/${totalCount} mapped)</span>
                    </div>
                    <div class="columns-list">
            `;
            
            node.columns.forEach(column => {
                const columnClass = column.isMapped ? 'mapped-column' : 'unmapped-column';
                const mappingIcon = column.isMapped ? '🔗' : '○';
                
                nodeContent += `
                    <div class="column-item ${columnClass}" data-column-name="${column.name}">
                        <div class="column-info">
                            <span class="mapping-icon">${mappingIcon}</span>
                            <span class="column-name">${column.name}</span>
                            <div class="column-type">${column.dataType || 'unknown'}</div>
                        </div>
                        ${column.isMapped ? '<span class="mapped-indicator">✓</span>' : ''}
                    </div>
                `;
            });
            
            nodeContent += `</div></div>`;
        }
        
        // Add column mappings for transform nodes
        if (node.type === 'transform' && node.columnMappings && node.columnMappings.length > 0) {
            nodeContent += `
                <div class="columns-section">
                    <div class="columns-header">� Column Mappings (${node.columnMappings.length})</div>
                    <div class="columns-list">
            `;
            
            node.columnMappings.forEach(mapping => {
                nodeContent += `
                    <div class="column-mapping" data-mapping-id="${mapping.source_column}_${mapping.target_column}">
                        <span class="source-column-ref">${mapping.source_column}</span>
                        <span class="mapping-arrow">→</span>
                        <span class="target-column-ref">${mapping.target_column}</span>
                        ${mapping.transformation ? `<div class="transformation-note">${mapping.transformation}</div>` : ''}
                    </div>
                `;
            });
            
            nodeContent += `</div></div>`;
        }
        
        nodeContent += '</div>';
        nodeElement.innerHTML = nodeContent;
        
        // Add click handler for column details
        const columnItems = nodeElement.querySelectorAll('.column-item');
        columnItems.forEach(item => {
            item.addEventListener('click', (e) => {
                e.stopPropagation();
                const columnName = item.dataset.columnName;
                showColumnDetails(node, columnName);
            });
        });
        
        diagram.appendChild(nodeElement);
        nodePositions.set(node.id, position);
    }
    
    function showColumnDetails(node, columnName) {
        const column = node.columns.find(col => col.name === columnName);
        if (!column) return;
        
        let details = `Column: ${column.name}\n`;
        details += `Type: ${column.dataType || 'unknown'}\n`;
        details += `Position: ${column.position}\n`;
        details += `Mapped: ${column.isMapped ? 'Yes' : 'No'}\n`;
        
        if (column.isMapped && node.columnMappings) {
            const mappings = node.columnMappings.filter(mapping => 
                mapping.source_column === columnName || mapping.target_column === columnName
            );
            
            if (mappings.length > 0) {
                details += '\nMappings:\n';
                mappings.forEach(mapping => {
                    details += `${mapping.source_column} → ${mapping.target_column}\n`;
                    if (mapping.transformation) {
                        details += `  Transform: ${mapping.transformation}\n`;
                    }
                });
            }
        }
        
        alert(details);
    }
        
        nodeContent += '</div>';
        nodeElement.innerHTML = nodeContent;
        
        // Add click handler for details (only on non-draggable areas)
        const detailsSection = nodeElement.querySelector('.schema-details');
        if (detailsSection) {
            detailsSection.addEventListener('click', (e) => {
                e.stopPropagation();
                showExtractionDetailsWithColumns(node);
            });
        }
        
        diagram.appendChild(nodeElement);
        
        // Store initial position
        nodePositions.set(node.id, position);
    }
    
    function setupDragAndDrop() {
        if (!diagram) return;
        
        // Mouse events for desktop
        diagram.addEventListener('mousedown', handleMouseDown);
        document.addEventListener('mousemove', handleMouseMove);
        document.addEventListener('mouseup', handleMouseUp);
        
        // Touch events for mobile
        diagram.addEventListener('touchstart', handleTouchStart, { passive: false });
        document.addEventListener('touchmove', handleTouchMove, { passive: false });
        document.addEventListener('touchend', handleTouchEnd);
    }
    
    function handleMouseDown(e) {
        if (panModeEnabled) return;
        
        const node = e.target.closest('.schema-node');
        const dragHandle = e.target.closest('[data-drag-handle]');
        
        if (node && dragHandle) {
            e.preventDefault();
            startDrag(node, e.clientX, e.clientY);
        }
    }
    
    function handleTouchStart(e) {
        if (panModeEnabled) return;
        
        const touch = e.touches[0];
        const node = e.target.closest('.schema-node');
        const dragHandle = e.target.closest('[data-drag-handle]');
        
        if (node && dragHandle) {
            e.preventDefault();
            startDrag(node, touch.clientX, touch.clientY);
        }
    }
    
    function startDrag(node, clientX, clientY) {
        isDragging = true;
        dragElement = node;
        
        const rect = node.getBoundingClientRect();
        const canvasRect = canvas.getBoundingClientRect();
        
        dragOffset.x = clientX - rect.left;
        dragOffset.y = clientY - rect.top;
        
        node.classList.add('dragging');
        
        // Show position info
        positionInfo.classList.add('visible');
        
        // Show grid if snap is enabled
        if (gridSnapEnabled) {
            gridIndicators.classList.add('visible');
        }
        
        updatePositionInfo(rect.left - canvasRect.left, rect.top - canvasRect.top);
    }
    
    function handleMouseMove(e) {
        if (!isDragging || !dragElement) return;
        
        e.preventDefault();
        updateDragPosition(e.clientX, e.clientY);
    }
    
    function handleTouchMove(e) {
        if (!isDragging || !dragElement) return;
        
        e.preventDefault();
        const touch = e.touches[0];
        updateDragPosition(touch.clientX, touch.clientY);
    }
    
    function updateDragPosition(clientX, clientY) {
        const canvasRect = canvas.getBoundingClientRect();
        
        let newX = clientX - canvasRect.left - dragOffset.x;
        let newY = clientY - canvasRect.top - dragOffset.y;
        
        // Apply grid snapping
        if (gridSnapEnabled) {
            newX = Math.round(newX / gridSize) * gridSize;
            newY = Math.round(newY / gridSize) * gridSize;
        }
        
        // Keep within canvas bounds
        const nodeRect = dragElement.getBoundingClientRect();
        const maxX = canvasRect.width - nodeRect.width;
        const maxY = canvasRect.height - nodeRect.height;
        
        newX = Math.max(0, Math.min(newX, maxX));
        newY = Math.max(0, Math.min(newY, maxY));
        
        dragElement.style.left = `${newX}px`;
        dragElement.style.top = `${newY}px`;
        
        // Store position
        const nodeId = dragElement.dataset.id;
        nodePositions.set(nodeId, { x: newX, y: newY });
        
        updatePositionInfo(newX, newY);
        
        // Update connections in real-time
        updateConnectionsForNode(nodeId);
    }
    
    function handleMouseUp(e) {
        endDrag();
    }
    
    function handleTouchEnd(e) {
        endDrag();
    }
    
    function endDrag() {
        if (!isDragging) return;
        
        isDragging = false;
        
        if (dragElement) {
            dragElement.classList.remove('dragging');
            dragElement = null;
        }
        
        dragOffset = { x: 0, y: 0 };
        
        // Hide position info and grid
        positionInfo.classList.remove('visible');
        gridIndicators.classList.remove('visible');
        
        // Save positions to localStorage
        saveNodePositions();
        
        // Update all connections
        setTimeout(() => {
            renderExtractionConnectionsWithColumns(lineageData.connections || []);
        }, 100);
    }
    
    function setupGridIndicators() {
        if (!gridIndicators || !canvas) return;
        
        const canvasRect = canvas.getBoundingClientRect();
        const cols = Math.floor(canvasRect.width / gridSize);
        const rows = Math.floor(canvasRect.height / gridSize);
        
        gridIndicators.innerHTML = '';
        
        for (let row = 0; row < rows; row++) {
            for (let col = 0; col < cols; col++) {
                const dot = document.createElement('div');
                dot.className = 'grid-dot';
                dot.style.left = `${col * gridSize}px`;
                dot.style.top = `${row * gridSize}px`;
                gridIndicators.appendChild(dot);
            }
        }
    }
    
    function updatePositionInfo(x, y) {
        if (positionInfo) {
            positionInfo.textContent = `X: ${Math.round(x)}, Y: ${Math.round(y)}`;
        }
    }
    
    function saveNodePositions() {
        const positions = Object.fromEntries(nodePositions);
        localStorage.setItem('lineage-node-positions', JSON.stringify(positions));
    }
    
    function updateConnectionsForNode(nodeId) {
        // This function updates connections in real-time during dragging
        // Implementation depends on your connection rendering logic
        if (lineageData && lineageData.connections) {
            const relevantConnections = lineageData.connections.filter(
                conn => conn.source === nodeId || conn.target === nodeId
            );
            
            // You could implement partial connection updates here for better performance
            // For now, we'll update all connections after drag ends
        }
    }
    
    function renderExtractionConnectionsWithColumns(connections) {
        if (!connectionSvg || !canvas) return;
        
        // Clear existing paths and labels
        const existingPaths = connectionSvg.querySelectorAll('.connection-path');
        const existingLabels = canvas.querySelectorAll('.connection-label');
        
        existingPaths.forEach(path => path.remove());
        existingLabels.forEach(label => label.remove());
        
        connections.forEach(connection => {
            const sourceNode = document.querySelector(`.schema-node[data-id="${connection.source}"]`);
            const targetNode = document.querySelector(`.schema-node[data-id="${connection.target}"]`);
            
            if (!sourceNode || !targetNode) return;
            
            const sourceRect = sourceNode.getBoundingClientRect();
            const targetRect = targetNode.getBoundingClientRect();
            const canvasRect = canvas.getBoundingClientRect();
            
            const startX = sourceRect.right - canvasRect.left;
            const startY = sourceRect.top + (sourceRect.height / 2) - canvasRect.top;
            const endX = targetRect.left - canvasRect.left;
            const endY = targetRect.top + (targetRect.height / 2) - canvasRect.top;
            
            const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            
            // Create curved path for better visualization
            const midX = (startX + endX) / 2;
            const d = `M ${startX} ${startY} Q ${midX} ${startY} ${midX} ${(startY + endY) / 2} Q ${midX} ${endY} ${endX} ${endY}`;
            path.setAttribute('d', d);
            
            path.classList.add('connection-path');
            path.classList.add(connection.type);
            if (connection.columnMappings && connection.columnMappings.length > 0) {
                path.classList.add('column-mapping');
                path.setAttribute('marker-end', 'url(#columnArrow)');
            }
            path.dataset.connectionId = connection.id;
            
            // Add detailed connection label with column information
            const labelX = midX;
            const labelY = (startY + endY) / 2;
            
            const label = document.createElement('div');
            label.className = 'connection-label';
            if (connection.columnMappings && connection.columnMappings.length > 0) {
                label.classList.add('detailed');
            }
            
            // Create detailed label text
            let labelText = connection.label || connection.type;
            if (connection.columnMappings && connection.columnMappings.length > 0) {
                const mappingCount = connection.columnMappings.length;
                labelText = `${labelText}<br>${mappingCount} column${mappingCount > 1 ? 's' : ''} mapped`;
            }
            
            label.innerHTML = labelText;
            label.style.position = 'absolute';
            label.style.left = `${labelX}px`;
            label.style.top = `${labelY}px`;
            label.style.zIndex = '5';
            
            path.addEventListener('click', () => showConnectionDetailsWithColumns(connection));
            label.addEventListener('click', () => showConnectionDetailsWithColumns(connection));
            
            connectionSvg.appendChild(path);
            canvas.appendChild(label);
        });
    }
    
    function showExtractionDetailsWithColumns(node) {
        let details = `Node Details:\nName: ${node.name}\nType: ${node.type}\nOwner: ${node.owner}`;
        
        if (node.columns && node.columns.length > 0) {
            details += `\n\nColumns (${node.columns.length}):`;
            node.columns.forEach(col => {
                details += `\n• ${col.name} (${col.dataType || 'unknown'})`;
                if (col.isSelected) details += ' ✓ Selected';
            });
        }
        
        if (node.columnMappings && node.columnMappings.length > 0) {
            details += `\n\nColumn Mappings:`;
            node.columnMappings.forEach(mapping => {
                details += `\n${mapping.sourceColumn} → ${mapping.targetColumn}`;
            });
        }
        
        alert(details);
    }
    
    function showConnectionDetailsWithColumns(connection) {
        let details = `Connection Details:\nType: ${connection.type}\nLabel: ${connection.label}`;
        
        if (connection.columnMappings && connection.columnMappings.length > 0) {
            details += `\n\nColumn Mappings (${connection.columnMappings.length}):`;
            connection.columnMappings.forEach(mapping => {
                details += `\n${mapping.sourceDataset}.${mapping.sourceColumn} → ${mapping.targetDataset}.${mapping.targetColumn}`;
                if (mapping.transformation) {
                    details += ` (${mapping.transformation})`;
                }
            });
        }
        
        alert(details);
    }
    
    // Handle source dataset selection change
    document.getElementById('sourceDatasets').addEventListener('change', function() {
        const selectedOptions = Array.from(this.selectedOptions);
        const columnSelectionSection = document.getElementById('columnSelectionSection');
        const columnSelectionGrid = document.getElementById('columnSelectionGrid');
        
        if (selectedOptions.length > 0) {
            columnSelectionSection.style.display = 'block';
            columnSelectionGrid.innerHTML = '';
            
            selectedOptions.forEach(option => {
                const datasetId = option.value;
                const datasetName = option.text;
                const columns = JSON.parse(option.dataset.columns || '[]');
                
                const datasetDiv = document.createElement('div');
                datasetDiv.className = 'dataset-columns';
                datasetDiv.innerHTML = `
                    <div class="dataset-title">${datasetName}</div>
                    <div class="columns-list">
                        ${columns.map(col => `
                            <div class="column-checkbox-item">
                                <input type="checkbox" id="col_${datasetId}_${col.id}" 
                                       name="selected_columns[]" 
                                       value="${datasetId}_${col.id}">
                                <label for="col_${datasetId}_${col.id}" class="column-checkbox-label">
                                    <span>${col.col_name}</span>
                                    <span class="column-data-type">${col.col_data_type || 'unknown'}</span>
                                </label>
                            </div>
                        `).join('')}
                    </div>
                `;
                
                columnSelectionGrid.appendChild(datasetDiv);
            });
        } else {
            columnSelectionSection.style.display = 'none';
        }
    });
    
    function showEmptyState() {
        if (emptyState) emptyState.style.display = 'flex';
    }
    
    function hideEmptyState() {
        if (emptyState) emptyState.style.display = 'none';
    }
    
    // Global functions
    window.openExtractionModal = function() {
        document.getElementById('extractionModal').style.display = 'flex';
    };
    
    window.closeExtractionModal = function() {
        document.getElementById('extractionModal').style.display = 'none';
    };
    
    window.refreshLineage = function() {
        location.reload();
    };
    
    window.resetFilters = function() {
        document.getElementById('searchLineage').value = '';
        document.getElementById('ownerFilter').value = '';
        document.getElementById('columnFilter').value = '';
        renderExtractionLineage(lineageData);
    };
    
    window.autoArrange = function() {
        // Reset positions and auto-arrange nodes
        nodePositions.clear();
        localStorage.removeItem('lineage-node-positions');
        renderExtractionLineage(lineageData);
    };
    
    window.saveLayout = function() {
        saveNodePositions();
        alert('Layout saved successfully!');
    };
    
    window.toggleGridSnap = function() {
        gridSnapEnabled = !gridSnapEnabled;
        const btn = document.getElementById('gridSnapBtn');
        if (btn) {
            btn.classList.toggle('active', gridSnapEnabled);
        }
        
        if (gridSnapEnabled) {
            setupGridIndicators();
        }
    };
    
    window.togglePanMode = function() {
        panModeEnabled = !panModeEnabled;
        const btn = document.getElementById('panModeBtn');
        if (btn) {
            btn.classList.toggle('active', panModeEnabled);
        }
        
        canvas.classList.toggle('pan-mode', panModeEnabled);
    };
    
    window.alignNodes = function(direction) {
        const nodes = document.querySelectorAll('.schema-node');
        if (nodes.length < 2) return;
        
        const nodePositionsArray = Array.from(nodes).map(node => {
            const rect = node.getBoundingClientRect();
            const canvasRect = canvas.getBoundingClientRect();
            return {
                element: node,
                x: rect.left - canvasRect.left,
                y: rect.top - canvasRect.top,
                id: node.dataset.id
            };
        });
        
        if (direction === 'horizontal') {
            // Align to the top-most node
            const topY = Math.min(...nodePositionsArray.map(n => n.y));
            nodePositionsArray.forEach(nodePos => {
                nodePos.element.style.top = `${topY}px`;
                nodePositions.set(nodePos.id, { 
                    x: nodePos.x, 
                    y: topY 
                });
            });
        } else if (direction === 'vertical') {
            // Align to the left-most node
            const leftX = Math.min(...nodePositionsArray.map(n => n.x));
            nodePositionsArray.forEach(nodePos => {
                nodePos.element.style.left = `${leftX}px`;
                nodePositions.set(nodePos.id, { 
                    x: leftX, 
                    y: nodePos.y 
                });
            });
        }
        
        saveNodePositions();
        setTimeout(() => {
            renderExtractionConnectionsWithColumns(lineageData.connections || []);
        }, 100);
    };
    
    window.exportLineage = function() {
        // Enhanced export with column mappings and layout
        const exportData = {
            timestamp: new Date().toISOString(),
            lineage: lineageData,
            layout: Object.fromEntries(nodePositions),
            columnMappings: extractColumnMappings()
        };
        
        const dataStr = JSON.stringify(exportData, null, 2);
        const dataBlob = new Blob([dataStr], {type: 'application/json'});
        const url = URL.createObjectURL(dataBlob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `data_lineage_with_layout_${Date.now()}.json`;
        link.click();
    };
    
    function extractColumnMappings() {
        const mappings = [];
        if (lineageData && lineageData.connections) {
            lineageData.connections.forEach(conn => {
                if (conn.columnMappings) {
                    mappings.push(...conn.columnMappings);
                }
            });
        }
        return mappings;
    }
    
    window.zoomIn = function() {
        currentZoom *= 1.2;
        if (diagram) diagram.style.transform = `scale(${currentZoom})`;
        if (connectionSvg) connectionSvg.style.transform = `scale(${currentZoom})`;
    };
    
    window.zoomOut = function() {
        currentZoom /= 1.2;
        if (diagram) diagram.style.transform = `scale(${currentZoom})`;
        if (connectionSvg) connectionSvg.style.transform = `scale(${currentZoom})`;
    };
    
    window.resetZoom = function() {
        currentZoom = 1;
        if (diagram) diagram.style.transform = `scale(${currentZoom})`;
        if (connectionSvg) connectionSvg.style.transform = `scale(${currentZoom})`;
    };
    
    window.fitToScreen = function() {
        const nodes = document.querySelectorAll('.schema-node');
        if (nodes.length === 0) return;
        
        const canvasRect = canvas.getBoundingClientRect();
        let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
        
        nodes.forEach(node => {
            const rect = node.getBoundingClientRect();
            const relativeRect = {
                left: rect.left - canvasRect.left,
                top: rect.top - canvasRect.top,
                right: rect.right - canvasRect.left,
                bottom: rect.bottom - canvasRect.top
            };
            
            minX = Math.min(minX, relativeRect.left);
            minY = Math.min(minY, relativeRect.top);
            maxX = Math.max(maxX, relativeRect.right);
            maxY = Math.max(maxY, relativeRect.bottom);
        });
        
        const contentWidth = maxX - minX;
        const contentHeight = maxY - minY;
        const scaleX = (canvasRect.width - 100) / contentWidth;
        const scaleY = (canvasRect.height - 100) / contentHeight;
        
        currentZoom = Math.min(scaleX, scaleY, 1);
        if (diagram) diagram.style.transform = `scale(${currentZoom})`;
        if (connectionSvg) connectionSvg.style.transform = `scale(${currentZoom})`;
    };
    
    // Enhanced extraction form submission
    document.getElementById('extractionForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const selectedColumns = formData.getAll('selected_columns[]');
        
        const data = {
            extraction_name: formData.get('extraction_name'),
            source_dataset_ids: formData.getAll('source_dataset_ids[]'),
            selected_columns: selectedColumns,
            target_dataset_name: formData.get('target_dataset_name'),
            join_method: formData.get('join_method'),
            description: formData.get('description')
        };
        
        console.log('Submitting extraction with column selection:', data);
        
        fetch('/data-lineage/create-extraction', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                alert('Data extraction with column mappings created successfully!');
                closeExtractionModal();
                location.reload();
            } else {
                alert('Error creating extraction: ' + (result.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error creating extraction');
        });
    });
    
    // Window resize handler to update grid and connections
    window.addEventListener('resize', function() {
        if (gridSnapEnabled) {
            setupGridIndicators();
        }
        setTimeout(() => {
            renderExtractionConnectionsWithColumns(lineageData.connections || []);
        }, 200);
    });
});
</script> --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    let lineageData = @json($lineageData ?? ['nodes' => [], 'connections' => []]);
     // Declare originalLineageData at the top level
     let originalLineageData = null;
    
    
    // Add debugging
    console.log('Lineage data received:', lineageData);
    console.log('Nodes count:', lineageData.nodes ? lineageData.nodes.length : 0);
    console.log('Connections count:', lineageData.connections ? lineageData.connections.length : 0);
    
    let currentZoom = 1;
    let isDragging = false;
    let dragElement = null;
    let dragOffset = { x: 0, y: 0 };
    let gridSnapEnabled = false;
    let panModeEnabled = false;
    let gridSize = 20;
    let nodePositions = new Map();
    let isDrawingConnections = false; // Prevent infinite loops
    
    const canvas = document.getElementById('diagramCanvas');
    const diagram = document.getElementById('dataFlowDiagram');
    const connectionSvg = document.getElementById('connectionSvg');
    const emptyState = document.getElementById('emptyState');
    const positionInfo = document.getElementById('positionInfo');
    const gridIndicators = document.getElementById('gridIndicators');
    
    // Check if we have valid data
    if (!lineageData || !lineageData.nodes || lineageData.nodes.length === 0) {
        console.warn('No lineage data available');
        showEmptyState();
        return;
    }
    originalLineageData = JSON.parse(JSON.stringify(lineageData));
    
    // Initialize the diagram
    renderExtractionLineage(lineageData);
    setupDragAndDrop();
    setupGridIndicators();

    initializeFilters();
    
    function showEmptyState() {
        if (canvas) {
            canvas.innerHTML = `
                <div class="diagram-empty-state">
                    <div class="empty-icon">📊</div>
                    <h3>No Data Lineage Found</h3>
                    <p>No data lineage relationships have been created yet.</p>
                    <p>Create some data extractions or transformations to see the lineage visualization.</p>
                </div>
            `;
        }
    }
    
    function renderExtractionLineage(data) {
        console.log('=== RENDERING LINEAGE ===');
        console.log('Input data:', data);
        console.log('Nodes to render:', data.nodes?.length || 0);
        console.log('Connections to render:', data.connections?.length || 0);
        
        // Debug: Check node types in the data being rendered
        if (data.nodes) {
            const nodesByType = {
                source: data.nodes.filter(n => n.type === 'source'),
                transform: data.nodes.filter(n => n.type === 'transform'),
                target: data.nodes.filter(n => n.type === 'target')
            };
            
            console.log('Nodes by type:');
            console.log('- Source:', nodesByType.source.map(n => `${n.name} (ID: ${n.id})`));
            console.log('- Transform:', nodesByType.transform.map(n => `${n.name} (ID: ${n.id})`));
            console.log('- Target:', nodesByType.target.map(n => `${n.name} (ID: ${n.id})`));
            
            if (nodesByType.target.length === 0) {
                console.error('❌ NO TARGET NODES FOUND IN RENDER DATA!');
            } else {
                console.log('✅ Target nodes found:', nodesByType.target.length);
            }
        }
        
        if (!data || !data.nodes || data.nodes.length === 0) {
            console.warn('No data to render, showing empty state');
            showEmptyState();
            return;
        }
        
        // Clear existing content
        if (canvas) {
            canvas.innerHTML = '';
        }
        
        // Create diagram container
        const diagramDiv = document.createElement('div');
        diagramDiv.id = 'dataFlowDiagram';
        diagramDiv.style.position = 'relative';
        diagramDiv.style.width = '100%';
        diagramDiv.style.height = '100%';
        
        // Create SVG for connections
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.id = 'connectionSvg';
        svg.style.position = 'absolute';
        svg.style.top = '0';
        svg.style.left = '0';
        svg.style.width = '100%';
        svg.style.height = '100%';
        svg.style.pointerEvents = 'none';
        svg.style.zIndex = '1';
        
        diagramDiv.appendChild(svg);
        canvas.appendChild(diagramDiv);
        
        // Store references globally
        window.diagram = diagramDiv;
        window.connectionSvg = svg;
        
        // Calculate layout
        const positions = calculateExtractionLayout(data.nodes);
        
        // Create nodes with detailed logging
        data.nodes.forEach((node, index) => {
            console.log(`Creating node ${index}: ${node.name} (Type: ${node.type}, ID: ${node.id})`);
            const position = positions[index] || { x: 100 + (index * 300), y: 100 };
            createExtractionNodeWithColumns(node, position);
        });
        
        console.log('All nodes created, now drawing connections...');
        
        // Draw connections once
        setTimeout(() => {
            console.log('Drawing connections for filtered data:', data.connections);
            drawConnections(data.connections);
        }, 100);
        
        console.log('=== RENDER COMPLETE ===');
    }
    
    function calculateExtractionLayout(nodes) {
        const positions = [];
        const nodeWidth = 280;
        const nodeHeight = 200;
        const horizontalSpacing = 350;
        const verticalSpacing = 250;
        
        let sourceNodes = nodes.filter(n => n.type === 'source');
        let transformNodes = nodes.filter(n => n.type === 'transform');
        let targetNodes = nodes.filter(n => n.type === 'target');
        
        // Position source nodes on the left
        sourceNodes.forEach((node, index) => {
            positions[nodes.indexOf(node)] = {
                x: 50,
                y: 50 + (index * verticalSpacing)
            };
        });
        
        // Position transform nodes in the middle
        transformNodes.forEach((node, index) => {
            positions[nodes.indexOf(node)] = {
                x: 50 + horizontalSpacing,
                y: 50 + (index * verticalSpacing)
            };
        });
        
        // Position target nodes on the right
        targetNodes.forEach((node, index) => {
            positions[nodes.indexOf(node)] = {
                x: 50 + (horizontalSpacing * 2),
                y: 50 + (index * verticalSpacing)
            };
        });
        
        return positions;
    }
    
    function createExtractionNodeWithColumns(node, position) {
        console.log('Creating node:', node.name, 'Type:', node.type);
        console.log('Node data:', node);
        
        if (!window.diagram) return;
        
        const nodeElement = document.createElement('div');
        nodeElement.className = `schema-node ${node.type}`;
        nodeElement.dataset.id = node.id;
        nodeElement.style.position = 'absolute';
        nodeElement.style.left = `${position.x}px`;
        nodeElement.style.top = `${position.y}px`;
        nodeElement.style.zIndex = '2';
        
        let iconText = '📊';
        if (node.type === 'source') iconText = '🗃️';
        if (node.type === 'transform') iconText = '⚙️';
        if (node.type === 'target') iconText = '🎯';
        
        let nodeContent = `
            <div class="schema-header" data-drag-handle>
                <div class="schema-title">
                    <span class="node-icon">${iconText}</span>
                    ${node.name || 'Unnamed Node'}
                </div>
                <div class="schema-type">${(node.type || 'unknown').toUpperCase()}</div>
            </div>
            <div class="schema-details">
                <div><strong>Owner:</strong> ${node.owner || 'Not specified'}</div>
                <div><strong>Updated:</strong> ${node.lastUpdated || 'Unknown'}</div>
        `;
        
        // Add column mappings for transform nodes
        if (node.type === 'transform' && node.columnMappings && Array.isArray(node.columnMappings) && node.columnMappings.length > 0) {
            console.log('Processing column mappings for transform node:', node.columnMappings);
            
            nodeContent += `
                <div class="columns-section">
                    <div class="columns-header">🔄 Column Mappings (${node.columnMappings.length})</div>
                    <div class="columns-list">
            `;
            
            node.columnMappings.forEach((mapping, index) => {
                console.log(`Mapping ${index}:`, mapping);
                
                const sourceColumn = mapping.source_column || 'Unknown Source';
                const targetColumn = mapping.target_column || 'Unknown Target';
                const transformation = mapping.transformation || '';
                
                nodeContent += `
                    <div class="column-mapping" data-mapping-id="${sourceColumn}_${targetColumn}">
                        <span class="source-column-ref">${sourceColumn}</span>
                        <span class="mapping-arrow">→</span>
                        <span class="target-column-ref">${targetColumn}</span>
                        ${transformation ? `<div class="transformation-note">${transformation}</div>` : ''}
                    </div>
                `;
            });
            
            nodeContent += `</div></div>`;
        } else {
            console.log('No column mappings found for node:', node.name, 'Type:', node.type);
            if (node.columnMappings) {
                console.log('Column mappings data:', node.columnMappings);
            }
        }
        
        // Add columns section for source/target nodes
        if ((node.type === 'source' || node.type === 'target') && node.columns && node.columns.length > 0) {
            const mappedCount = node.columns.filter(col => col.isMapped).length;
            const totalCount = node.columns.length;
            
            nodeContent += `
                <div class="columns-section">
                    <div class="columns-header">
                        📋 ${node.type === 'source' ? 'Source' : 'Target'} Columns 
                        <span class="mapping-indicator">(${mappedCount}/${totalCount} mapped)</span>
                    </div>
                    <div class="columns-list">
            `;
            
            node.columns.forEach(column => {
                const columnClass = column.isMapped ? 'mapped-column' : 'unmapped-column';
                const mappingIcon = column.isMapped ? '🔗' : '○';
                
                nodeContent += `
                    <div class="column-item ${columnClass}" data-column-name="${column.name}">
                        <div class="column-info">
                            <span class="mapping-icon">${mappingIcon}</span>
                            <span class="column-name">${column.name}</span>
                            <div class="column-type">${column.dataType || 'unknown'}</div>
                        </div>
                        ${column.isMapped ? '<span class="mapped-indicator">✓</span>' : ''}
                    </div>
                `;
            });
            
            nodeContent += `</div></div>`;
        }
        
        nodeContent += '</div>';
        nodeElement.innerHTML = nodeContent;
        
        window.diagram.appendChild(nodeElement);
        nodePositions.set(node.id, position);
    }

        function drawConnections(connections) {
        if (!window.connectionSvg) {
            console.log('No connection SVG element found');
            return;
        }
        
        if (isDrawingConnections) {
            console.log('Already drawing connections, skipping...');
            return;
        }
        
        isDrawingConnections = true;
        
        // Clear existing connections
        window.connectionSvg.innerHTML = '';
        
        // Add arrowhead marker even if no connections
        const defs = document.createElementNS('http://www.w3.org/2000/svg', 'defs');
        const marker = document.createElementNS('http://www.w3.org/2000/svg', 'marker');
        marker.setAttribute('id', 'arrowhead');
        marker.setAttribute('markerWidth', '10');
        marker.setAttribute('markerHeight', '7');
        marker.setAttribute('refX', '9');
        marker.setAttribute('refY', '3.5');
        marker.setAttribute('orient', 'auto');
        
        const polygon = document.createElementNS('http://www.w3.org/2000/svg', 'polygon');
        polygon.setAttribute('points', '0 0, 10 3.5, 0 7');
        polygon.setAttribute('fill', '#3b82f6');
        
        marker.appendChild(polygon);
        defs.appendChild(marker);
        window.connectionSvg.appendChild(defs);
        
        if (!connections || connections.length === 0) {
            console.log('No connections to draw - this is normal for single nodes or filtered views');
            isDrawingConnections = false;
            return;
        }
        
        console.log('Drawing connections:', connections);
        
        connections.forEach(connection => {
            // Find source and target elements
            const sourceElement = document.querySelector(`[data-id="${connection.source}"]`);
            const targetElement = document.querySelector(`[data-id="${connection.target}"]`);
            
            if (sourceElement && targetElement) {
                drawConnection(sourceElement, targetElement, connection);
            } else {
                console.log(`Could not find elements for connection: ${connection.source} -> ${connection.target}`);
            }
        });
        
        isDrawingConnections = false;
    }
    
    function drawConnection(sourceElement, targetElement, connectionData) {
        const sourceRect = sourceElement.getBoundingClientRect();
        const targetRect = targetElement.getBoundingClientRect();
        const svgRect = window.connectionSvg.getBoundingClientRect();
        
        const startX = sourceRect.right - svgRect.left;
        const startY = sourceRect.top + sourceRect.height / 2 - svgRect.top;
        const endX = targetRect.left - svgRect.left;
        const endY = targetRect.top + targetRect.height / 2 - svgRect.top;
        
        // Create path element
        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        const midX = (startX + endX) / 2;
        
        const pathData = `M ${startX} ${startY} C ${midX} ${startY}, ${midX} ${endY}, ${endX} ${endY}`;
        
        path.setAttribute('d', pathData);
        path.setAttribute('stroke', connectionData.type === 'extraction' ? '#3b82f6' : '#10b981');
        path.setAttribute('stroke-width', '2');
        path.setAttribute('fill', 'none');
        path.setAttribute('marker-end', 'url(#arrowhead)');
        
        window.connectionSvg.appendChild(path);
    }
    
    function setupDragAndDrop() {
        if (!window.diagram) return;
        
        console.log('Setting up drag and drop functionality...');
        
        // Mouse events for desktop
        window.diagram.addEventListener('mousedown', handleMouseDown);
        document.addEventListener('mousemove', handleMouseMove);
        document.addEventListener('mouseup', handleMouseUp);
        
        // Touch events for mobile
        window.diagram.addEventListener('touchstart', handleTouchStart, { passive: false });
        document.addEventListener('touchmove', handleTouchMove, { passive: false });
        document.addEventListener('touchend', handleTouchEnd);
    }
    
    function handleMouseDown(e) {
        if (panModeEnabled) return;
        
        const node = e.target.closest('.schema-node');
        const dragHandle = e.target.closest('[data-drag-handle]');
        
        if (node && dragHandle) {
            e.preventDefault();
            startDrag(node, e.clientX, e.clientY);
        }
    }
    
    function handleTouchStart(e) {
        if (panModeEnabled) return;
        
        const touch = e.touches[0];
        const node = e.target.closest('.schema-node');
        const dragHandle = e.target.closest('[data-drag-handle]');
        
        if (node && dragHandle) {
            e.preventDefault();
            startDrag(node, touch.clientX, touch.clientY);
        }
    }
    
    function startDrag(node, clientX, clientY) {
        isDragging = true;
        dragElement = node;
        
        const rect = node.getBoundingClientRect();
        const canvasRect = canvas.getBoundingClientRect();
        
        dragOffset.x = clientX - rect.left;
        dragOffset.y = clientY - rect.top;
        
        node.classList.add('dragging');
        node.style.cursor = 'grabbing';
        
        console.log('Started dragging node:', node.dataset.id);
    }
    
    function handleMouseMove(e) {
        if (!isDragging || !dragElement) return;
        
        e.preventDefault();
        updateDragPosition(e.clientX, e.clientY);
    }
    
    function handleTouchMove(e) {
        if (!isDragging || !dragElement) return;
        
        e.preventDefault();
        const touch = e.touches[0];
        updateDragPosition(touch.clientX, touch.clientY);
    }
    
    function updateDragPosition(clientX, clientY) {
        const canvasRect = canvas.getBoundingClientRect();
        
        let newX = clientX - canvasRect.left - dragOffset.x;
        let newY = clientY - canvasRect.top - dragOffset.y;
        
        // Apply grid snapping if enabled
        if (gridSnapEnabled) {
            newX = Math.round(newX / gridSize) * gridSize;
            newY = Math.round(newY / gridSize) * gridSize;
        }
        
        // Keep within canvas bounds
        const nodeRect = dragElement.getBoundingClientRect();
        const maxX = canvasRect.width - 320; // node width
        const maxY = canvasRect.height - 250; // node height
        
        newX = Math.max(10, Math.min(newX, maxX));
        newY = Math.max(10, Math.min(newY, maxY));
        
        dragElement.style.left = `${newX}px`;
        dragElement.style.top = `${newY}px`;
        
        // Store position
        const nodeId = dragElement.dataset.id;
        nodePositions.set(nodeId, { x: newX, y: newY });
    }
    
    function handleMouseUp(e) {
        endDrag();
    }
    
    function handleTouchEnd(e) {
        endDrag();
    }
    
    function endDrag() {
        if (!isDragging) return;
        
        isDragging = false;
        
        if (dragElement) {
            dragElement.classList.remove('dragging');
            dragElement.style.cursor = 'move';
            dragElement = null;
        }
        
        dragOffset = { x: 0, y: 0 };
        
        console.log('Drag ended, updating connections...');
        
        // Update all connections after drag with delay to prevent infinite loop
        setTimeout(() => {
            if (!isDrawingConnections) {
                drawConnections(lineageData.connections);
            }
        }, 100);
    }
    
    function setupGridIndicators() {
        console.log('Setting up grid indicators...');
    }
    
    // Global functions that were missing
    window.openExtractionModal = function() {
        document.getElementById('extractionModal').style.display = 'flex';
    };
    
    window.closeExtractionModal = function() {
        document.getElementById('extractionModal').style.display = 'none';
    };
    
    window.refreshLineage = function() {
        location.reload();
    };
    
    window.resetFilters = function() {
        document.getElementById('searchLineage').value = '';
        document.getElementById('ownerFilter').value = '';
        document.getElementById('columnFilter').value = '';
        renderExtractionLineage(lineageData);
    };
    
    window.autoArrange = function() {
        // Reset positions and auto-arrange nodes
        nodePositions.clear();
        renderExtractionLineage(lineageData);
        alert('Nodes have been auto-arranged!');
    };

    window.saveLayout = function() {
        if (nodePositions.size === 0) {
            alert('No layout to save. Please arrange some nodes first.');
            return;
        }
        
        // Save current positions to localStorage
        const positions = Object.fromEntries(nodePositions);
        localStorage.setItem('lineage-node-positions', JSON.stringify(positions));
        
        // Also save to server (optional)
        const layoutData = {
            positions: positions,
            zoom: currentZoom,
            timestamp: new Date().toISOString()
        };
        
        console.log('Saving layout:', layoutData);
        alert('Layout saved successfully!');
    };
    
    // Function to load saved layout
    function loadSavedLayout() {
        const savedPositions = localStorage.getItem('lineage-node-positions');
        if (savedPositions) {
            try {
                const positions = JSON.parse(savedPositions);
                console.log('Loading saved positions:', positions);
                
                // Apply saved positions to existing nodes
                Object.entries(positions).forEach(([nodeId, position]) => {
                    const nodeElement = document.querySelector(`[data-id="${nodeId}"]`);
                    if (nodeElement && position.x !== undefined && position.y !== undefined) {
                        nodeElement.style.left = `${position.x}px`;
                        nodeElement.style.top = `${position.y}px`;
                        nodePositions.set(nodeId, position);
                    }
                });
                
                // Redraw connections after positioning
                setTimeout(() => {
                    if (!isDrawingConnections) {
                        drawConnections(lineageData.connections);
                    }
                }, 200);
                
                return true;
            } catch (e) {
                console.error('Error loading saved layout:', e);
                return false;
            }
        }
        return false;
    }
    
    // Update the calculateExtractionLayout function to use saved positions
    function calculateExtractionLayout(nodes) {
        const positions = [];
        const nodeWidth = 280;
        const nodeHeight = 200;
        const horizontalSpacing = 350;
        const verticalSpacing = 250;
        
        // Try to load saved positions first
        const savedPositions = localStorage.getItem('lineage-node-positions');
        let savedLayout = {};
        if (savedPositions) {
            try {
                savedLayout = JSON.parse(savedPositions);
            } catch (e) {
                console.error('Error parsing saved positions:', e);
            }
        }
        
        let sourceNodes = nodes.filter(n => n.type === 'source');
        let transformNodes = nodes.filter(n => n.type === 'transform');
        let targetNodes = nodes.filter(n => n.type === 'target');
        
        // Position source nodes on the left
        sourceNodes.forEach((node, index) => {
            const nodeIndex = nodes.indexOf(node);
            if (savedLayout[node.id]) {
                positions[nodeIndex] = savedLayout[node.id];
            } else {
                positions[nodeIndex] = {
                    x: 50,
                    y: 50 + (index * verticalSpacing)
                };
            }
        });
        
        // Position transform nodes in the middle
        transformNodes.forEach((node, index) => {
            const nodeIndex = nodes.indexOf(node);
            if (savedLayout[node.id]) {
                positions[nodeIndex] = savedLayout[node.id];
            } else {
                positions[nodeIndex] = {
                    x: 50 + horizontalSpacing,
                    y: 50 + (index * verticalSpacing)
                };
            }
        });
        
        // Position target nodes on the right
        targetNodes.forEach((node, index) => {
            const nodeIndex = nodes.indexOf(node);
            if (savedLayout[node.id]) {
                positions[nodeIndex] = savedLayout[node.id];
            } else {
                positions[nodeIndex] = {
                    x: 50 + (horizontalSpacing * 2),
                    y: 50 + (index * verticalSpacing)
                };
            }
        });
        
        return positions;
    }
    
    window.exportLineage = function() {
        // Enhanced export with column mappings and layout
        const exportData = {
            timestamp: new Date().toISOString(),
            lineage: lineageData,
            layout: Object.fromEntries(nodePositions),
            version: "1.0"
        };
        
        const dataStr = JSON.stringify(exportData, null, 2);
        const dataBlob = new Blob([dataStr], {type: 'application/json'});
        const url = URL.createObjectURL(dataBlob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `data_lineage_export_${Date.now()}.json`;
        link.click();
        URL.revokeObjectURL(url);
    };
    
    window.zoomIn = function() {
        currentZoom *= 1.2;
        if (window.diagram) window.diagram.style.transform = `scale(${currentZoom})`;
        if (window.connectionSvg) window.connectionSvg.style.transform = `scale(${currentZoom})`;
    };
    
    window.zoomOut = function() {
        currentZoom /= 1.2;
        if (window.diagram) window.diagram.style.transform = `scale(${currentZoom})`;
        if (window.connectionSvg) window.connectionSvg.style.transform = `scale(${currentZoom})`;
    };
    
    window.resetZoom = function() {
        currentZoom = 1;
        if (window.diagram) window.diagram.style.transform = `scale(${currentZoom})`;
        if (window.connectionSvg) window.connectionSvg.style.transform = `scale(${currentZoom})`;
    };
    
    window.fitToScreen = function() {
        const nodes = document.querySelectorAll('.schema-node');
        if (nodes.length === 0) return;
        
        const canvasRect = canvas.getBoundingClientRect();
        let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
        
        nodes.forEach(node => {
            const rect = node.getBoundingClientRect();
            const relativeRect = {
                left: rect.left - canvasRect.left,
                top: rect.top - canvasRect.top,
                right: rect.right - canvasRect.left,
                bottom: rect.bottom - canvasRect.top
            };
            
            minX = Math.min(minX, relativeRect.left);
            minY = Math.min(minY, relativeRect.top);
            maxX = Math.max(maxX, relativeRect.right);
            maxY = Math.max(maxY, relativeRect.bottom);
        });
        
        const contentWidth = maxX - minX;
        const contentHeight = maxY - minY;
        const scaleX = (canvasRect.width - 100) / contentWidth;
        const scaleY = (canvasRect.height - 100) / contentHeight;
        
        currentZoom = Math.min(scaleX, scaleY, 1);
        if (window.diagram) window.diagram.style.transform = `scale(${currentZoom})`;
        if (window.connectionSvg) window.connectionSvg.style.transform = `scale(${currentZoom})`;
    };
    
    // Enhanced extraction form submission (if form exists)
    const extractionForm = document.getElementById('extractionForm');
    if (extractionForm) {
        extractionForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const selectedColumns = formData.getAll('selected_columns[]');
            
            const data = {
                extraction_name: formData.get('extraction_name'),
                source_dataset_ids: formData.getAll('source_dataset_ids[]'),
                selected_columns: selectedColumns,
                target_dataset_name: formData.get('target_dataset_name'),
                join_method: formData.get('join_method'),
                description: formData.get('description')
            };
            
            console.log('Submitting extraction with column selection:', data);
            
            fetch('/data-lineage/create-extraction', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Data extraction with column mappings created successfully!');
                    window.closeExtractionModal();
                    location.reload();
                } else {
                    alert('Error creating extraction: ' + (result.message || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error creating extraction');
            });
        });
    }
    
    // Handle source dataset selection change
    const sourceDatasets = document.getElementById('sourceDatasets');
    if (sourceDatasets) {
        sourceDatasets.addEventListener('change', function() {
            const selectedOptions = Array.from(this.selectedOptions);
            const columnSelectionSection = document.getElementById('columnSelectionSection');
            const columnSelectionGrid = document.getElementById('columnSelectionGrid');
            
            if (selectedOptions.length > 0) {
                columnSelectionSection.style.display = 'block';
                columnSelectionGrid.innerHTML = '';
                
                selectedOptions.forEach(option => {
                    const datasetId = option.value;
                    const datasetName = option.text;
                    const columns = JSON.parse(option.dataset.columns || '[]');
                    
                    const datasetDiv = document.createElement('div');
                    datasetDiv.className = 'dataset-columns';
                    datasetDiv.innerHTML = `
                        <div class="dataset-title">${datasetName}</div>
                        <div class="columns-list">
                            ${columns.map(col => `
                                <div class="column-checkbox-item">
                                    <input type="checkbox" id="col_${datasetId}_${col.id}" 
                                           name="selected_columns[]" 
                                           value="${datasetId}_${col.id}">
                                    <label for="col_${datasetId}_${col.id}" class="column-checkbox-label">
                                        <span>${col.col_name}</span>
                                        <span class="column-data-type">${col.col_data_type || 'unknown'}</span>
                                    </label>
                                </div>
                            `).join('')}
                        </div>
                    `;
                    
                    columnSelectionGrid.appendChild(datasetDiv);
                });
            } else {
                columnSelectionSection.style.display = 'none';
            }
        });
    }
    
    
    
    // Initialize filters
    function initializeFilters() {
        if (!originalLineageData) {
            console.warn('originalLineageData not yet initialized');
            return;
        }
        // originalLineageData = JSON.parse(JSON.stringify(lineageData)); // Deep copy
        
        // Add event listeners to filter controls
        const searchFilter = document.getElementById('searchLineage');
        const ownerFilter = document.getElementById('ownerFilter');
        const columnFilter = document.getElementById('columnFilter');
        
        if (searchFilter) {
            searchFilter.addEventListener('change', applyFilters);
        }
        
        if (ownerFilter) {
            ownerFilter.addEventListener('change', applyFilters);
        }
        
        if (columnFilter) {
            columnFilter.addEventListener('change', applyFilters);
        }
    }
    
    // Apply all active filters
    function applyFilters() {
        const searchValue = document.getElementById('searchLineage')?.value || '';
        const ownerValue = document.getElementById('ownerFilter')?.value || '';
        const columnValue = document.getElementById('columnFilter')?.value || '';
        
        console.log('Applying filters:', { searchValue, ownerValue, columnValue });
        
        if (!originalLineageData) {
            console.error('Original lineage data not available for filtering');
            return;
        }
        
        let filteredData = {
            nodes: [...originalLineageData.nodes],
            connections: [...originalLineageData.connections]
        };
        
        // Debug: Check original data before filtering
        console.log('Original data before filtering:');
        console.log('Nodes:', filteredData.nodes.map(n => ({ id: n.id, name: n.name, type: n.type })));
        console.log('Connections:', filteredData.connections);
        
        // If no filters are applied, show all data
        if (!searchValue && !ownerValue && !columnValue) {
            console.log('No filters applied, showing all data');
            renderExtractionLineage(originalLineageData);
            return;
        }
        
        // Apply dataset filter
        if (searchValue) {
            console.log('Applying search filter for:', searchValue);
            
            // Find the selected node
            const selectedNode = filteredData.nodes.find(node => 
                node.id.toString() === searchValue
            );
            
            if (selectedNode) {
                console.log('Found selected node:', selectedNode);
                
                // Get all connected nodes through the ENTIRE lineage chain
                const connectedNodeIds = new Set();
                connectedNodeIds.add(selectedNode.id.toString());
                
                // Function to recursively find all connected nodes
                function findAllConnectedNodes(nodeId, visited = new Set()) {
                    if (visited.has(nodeId)) return;
                    visited.add(nodeId);
                    connectedNodeIds.add(nodeId.toString());
                    
                    // Find all connections where this node is source or target
                    const relatedConnections = originalLineageData.connections.filter(conn => 
                        conn.source.toString() === nodeId.toString() || conn.target.toString() === nodeId.toString()
                    );
                    
                    console.log(`Found ${relatedConnections.length} connections for node ${nodeId}:`, relatedConnections);
                    
                    // Recursively add connected nodes
                    relatedConnections.forEach(conn => {
                        if (conn.source.toString() !== nodeId.toString()) {
                            findAllConnectedNodes(conn.source, visited);
                        }
                        if (conn.target.toString() !== nodeId.toString()) {
                            findAllConnectedNodes(conn.target, visited);
                        }
                    });
                }
                
                // Start the recursive search
                findAllConnectedNodes(selectedNode.id);
                
                console.log('All connected node IDs:', Array.from(connectedNodeIds));
                
                // Filter nodes to include ALL connected nodes in the lineage chain
                filteredData.nodes = originalLineageData.nodes.filter(node => 
                    connectedNodeIds.has(node.id.toString())
                );
                
                // Filter connections to include all connections between the connected nodes
                filteredData.connections = originalLineageData.connections.filter(conn => 
                    connectedNodeIds.has(conn.source.toString()) && connectedNodeIds.has(conn.target.toString())
                );
                
                console.log('Filtered nodes after lineage tracing:', filteredData.nodes.map(n => ({ id: n.id, name: n.name, type: n.type })));
                console.log('Filtered connections after lineage tracing:', filteredData.connections);
                
            } else {
                console.log('Selected node not found, trying partial name matching');
                // If specific node not found, try partial name matching
                filteredData.nodes = filteredData.nodes.filter(node => 
                    node.name.toLowerCase().includes(searchValue.toLowerCase())
                );
                
                // Filter connections to only include nodes that are still present
                const nodeIds = filteredData.nodes.map(n => n.id.toString());
                filteredData.connections = filteredData.connections.filter(conn => 
                    nodeIds.includes(conn.source.toString()) && nodeIds.includes(conn.target.toString())
                );
            }
        }
        
        // Apply owner filter
        if (ownerValue) {
            console.log('Applying owner filter for:', ownerValue);
            const beforeOwnerFilter = filteredData.nodes.length;
            
            filteredData.nodes = filteredData.nodes.filter(node => 
                node.owner && node.owner.toLowerCase().includes(ownerValue.toLowerCase())
            );
            
            console.log(`Owner filter: ${beforeOwnerFilter} -> ${filteredData.nodes.length} nodes`);
            
            // Update connections again
            const nodeIds = filteredData.nodes.map(n => n.id.toString());
            filteredData.connections = filteredData.connections.filter(conn => 
                nodeIds.includes(conn.source.toString()) && nodeIds.includes(conn.target.toString())
            );
        }
        
        console.log('Final filtered data:');
        console.log('Nodes:', filteredData.nodes.map(n => ({ id: n.id, name: n.name, type: n.type })));
        console.log('Connections:', filteredData.connections);
        console.log('Target nodes in filtered data:', filteredData.nodes.filter(n => n.type === 'target'));
        
        // Re-render with filtered data
        renderExtractionLineage(filteredData);
    }
    
    // Reset all filters
    window.resetFilters = function() {
        console.log('Resetting filters');
        
        // Clear filter controls
        const searchFilter = document.getElementById('searchLineage');
        const ownerFilter = document.getElementById('ownerFilter');
        const columnFilter = document.getElementById('columnFilter');
        
        if (searchFilter) searchFilter.value = '';
        if (ownerFilter) ownerFilter.value = '';
        if (columnFilter) columnFilter.value = '';
        
        // Re-render with original data
        if (originalLineageData) {
            renderExtractionLineage(originalLineageData);
        } else {
            renderExtractionLineage(lineageData);
        }
        
        alert('Filters reset successfully!');
    };
});
</script>
@endsection 