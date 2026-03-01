@extends('layouts.dash')

@section('content')
<style>
    .connection-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
    }

    .connection-header {
        margin-bottom: 30px;
    }

    .connection-title {
        font-size: 2rem;
        font-weight: 600;
        color: #1f2937;
        margin-bottom: 10px;
    }

    .backup-section {
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 30px;
        margin-bottom: 30px;
    }

    .backup-section.restricted {
        background: #f9fafb;
        border: 2px dashed #d1d5db;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-label {
        display: block;
        font-weight: 500;
        color: #374151;
        margin-bottom: 8px;
    }

    .form-input, .form-select {
        width: 100%;
        padding: 12px;
        border: 1px solid #d1d5db;
        border-radius: 6px;
        font-size: 14px;
    }

    .form-input:disabled, .form-select:disabled {
        background-color: #f3f4f6;
        color: #6b7280;
        cursor: not-allowed;
    }

    .form-input:focus, .form-select:focus {
        outline: none;
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .btn-primary {
        background-color: #3b82f6;
        color: white;
        padding: 12px 24px;
        border: none;
        border-radius: 6px;
        font-weight: 500;
        cursor: pointer;
        transition: background-color 0.2s;
        margin-right: 10px;
    }

    .btn-primary:hover:not(:disabled) {
        background-color: #2563eb;
    }

    .btn-primary:disabled {
        background-color: #9ca3af;
        cursor: not-allowed;
    }

    .btn-secondary {
        background-color: #6b7280;
        color: white;
        padding: 12px 24px;
        border: none;
        border-radius: 6px;
        font-weight: 500;
        cursor: pointer;
        margin-left: 10px;
    }

    .access-denied-banner {
        background: linear-gradient(135deg, #fef3c7, #fde68a);
        border: 1px solid #f59e0b;
        border-radius: 8px;
        padding: 16px;
        margin-bottom: 24px;
    }

    .progress-bar {
        width: 100%;
        height: 8px;
        background-color: #e5e7eb;
        border-radius: 4px;
        overflow: hidden;
        margin-top: 10px;
    }

    .progress-fill {
        height: 100%;
        background-color: #3b82f6;
        transition: width 0.3s ease;
    }

    .data-preview {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 16px;
        margin-bottom: 20px;
    }

    .data-item {
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        padding: 12px;
        margin-bottom: 8px;
    }

    .info-card {
        background: #f8fafc;
        border: 2px dashed #cbd5e1;
        border-radius: 8px;
        padding: 24px;
        text-align: center;
    }
</style>

<div class="connection-container">
    <!-- Header -->
    <div class="connection-header">
        <h1 class="connection-title">Database Connection & Policies/Catalog Backup</h1>
        <p class="text-gray-600">Connect to external databases and backup your data governance policies and data catalog from the system</p>
        
        <!-- Role Information -->
        <div class="mt-2 text-sm">
            <span class="text-gray-500">Current Role:</span> 
            <span class="font-medium text-blue-600">{{ ucwords(str_replace('_', ' ', $userRole)) }}</span>
        </div>
    </div>

    {{-- Access Denied Banner for Data Analysts --}}
    @if(!$canAccess)
        <div class="access-denied-banner">
            <div class="flex items-center">
                <svg class="h-6 w-6 text-amber-600 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z" />
                </svg>
                <div>
                    <h3 class="font-semibold text-amber-800">Access Restricted</h3>
                    <p class="text-amber-700 text-sm mt-1">
                        Database connection and backup features are restricted to <strong>Admin</strong> and <strong>Data Steward</strong> roles only. 
                        Your current role (<strong>{{ ucwords(str_replace('_', ' ', $userRole)) }}</strong>) does not have permission to access these features.
                    </p>
                </div>
            </div>
        </div>
    @endif

    {{-- Success Message --}}
    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            {{ session('success') }}
        </div>
    @endif

    {{-- Error Messages --}}
    @if($errors->any())
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Database Connection Form --}}
    <div class="backup-section {{ !$canAccess ? 'restricted' : '' }}">
        <h2 class="text-xl font-semibold mb-4">
            Connect to External Database
            @if(!$canAccess)
                <span class="text-sm font-normal text-gray-500 ml-2">(Access Restricted)</span>
            @endif
        </h2>
        
        <form id="connectionForm" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @csrf
            
            <div class="form-group">
                <label class="form-label">Database Type</label>
                <select name="db_type" class="form-select" {{ !$canAccess ? 'disabled' : '' }} required>
                    <option value="">Select Database Type</option>
                    <option value="mysql">MySQL</option>
                    <option value="postgresql">PostgreSQL</option>
                    <option value="sqlite">SQLite</option>
                    <option value="sqlserver">SQL Server</option>
                    <option value="mariadb">MariaDB</option>
                    <option value="xampp">XAMPP MySQL</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Host</label>
                <input type="text" name="host" class="form-input" placeholder="localhost" {{ !$canAccess ? 'disabled' : '' }} required>
            </div>

            <div class="form-group">
                <label class="form-label">Port</label>
                <input type="number" name="port" class="form-input" placeholder="3306" {{ !$canAccess ? 'disabled' : '' }} required>
            </div>

            <div class="form-group">
                <label class="form-label">Database Name</label>
                <input type="text" name="database" class="form-input" {{ !$canAccess ? 'disabled' : '' }} required>
            </div>

            <div class="form-group">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-input" {{ !$canAccess ? 'disabled' : '' }} required>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-input" {{ !$canAccess ? 'disabled' : '' }}>
            </div>

            <div class="md:col-span-2">
                <button type="button" 
                        onclick="testConnection()" 
                        class="btn-primary" 
                        {{ !$canAccess ? 'disabled' : '' }}
                        id="testConnectionBtn">
                    @if($canAccess)
                        Test Connection
                    @else
                        Test Connection (Access Denied)
                    @endif
                </button>
                
                @if(!$canAccess)
                    <div class="mt-2 text-sm text-gray-600">
                        <svg class="inline h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Contact your administrator to request Admin or Data Steward access.
                    </div>
                @endif
            </div>
        </form>
        
        <div id="connection-status" class="mt-4" style="display: none;"></div>
    </div>

    {{-- Available Data Preview --}}
    <div class="backup-section">
        <h2 class="text-xl font-semibold mb-4">Available Data in System</h2>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Policies Preview --}}
            <div class="data-preview">
                <h3 class="font-medium text-gray-900 mb-3">📋 Data Policies</h3>
                @if(isset($policies) && !empty($policies))
                    @foreach($policies as $policyType => $policyList)
                        @if(!empty($policyList))
                            <div class="data-item">
                                <strong>{{ ucwords(str_replace('_', ' ', $policyType)) }}:</strong>
                                <span class="text-blue-600">{{ count($policyList) }} policies</span>
                            </div>
                        @endif
                    @endforeach
                @else
                    <p class="text-gray-500 text-sm">No policies found in system database</p>
                @endif
            </div>

            {{-- Data Catalog Preview --}}
            <div class="data-preview">
                <h3 class="font-medium text-gray-900 mb-3">📊 Data Catalog</h3>
                @if(isset($dataCatalog) && !empty($dataCatalog))
                    @foreach($dataCatalog as $catalogType => $catalogList)
                        @if(!empty($catalogList))
                            <div class="data-item">
                                <strong>{{ ucwords(str_replace('_', ' ', $catalogType)) }}:</strong>
                                <span class="text-blue-600">{{ count($catalogList) }} items</span>
                            </div>
                        @endif
                    @endforeach
                @else
                    <p class="text-gray-500 text-sm">No data catalog found in system database</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Backup Section --}}
    <div id="backup-section" class="backup-section {{ !$canAccess ? 'restricted' : '' }}" style="display: none;">
        <h2 class="text-xl font-semibold mb-4">
            Backup Configuration
            @if(!$canAccess)
                <span class="text-sm font-normal text-gray-500 ml-2">(Access Restricted)</span>
            @endif
        </h2>
        
        @php
            $hasPolicies = isset($policies) && !empty($policies);
            $hasCatalog = isset($dataCatalog) && !empty($dataCatalog);
        @endphp

        @if($hasPolicies || $hasCatalog)
            <form id="backupForm" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @csrf
                
                <div class="form-group">
                    <label class="form-label">Table Name</label>
                    <input type="text" name="table_name" class="form-input" 
                           value="backup_system_data_{{ date('Y_m_d') }}" 
                           {{ !$canAccess ? 'disabled' : '' }} required>
                </div>

                <div class="form-group">
                    <label class="form-label">Backup Type</label>
                    <select name="backup_type" class="form-select" {{ !$canAccess ? 'disabled' : '' }} required>
                        @if($hasPolicies)
                            <option value="policies_only">Policies Only</option>
                        @endif
                        @if($hasCatalog)
                            <option value="catalog_only">Data Catalog Only</option>
                        @endif
                        @if($hasPolicies && $hasCatalog)
                            <option value="policies_and_catalog" selected>Policies + Data Catalog</option>
                        @endif
                    </select>
                </div>

                <div class="md:col-span-2">
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <input type="text" name="description" class="form-input" 
                               placeholder="System policies and data catalog backup from {{ now()->format('Y-m-d') }}"
                               {{ !$canAccess ? 'disabled' : '' }}>
                    </div>
                </div>

                <div class="md:col-span-2">
                    <div class="flex items-center">
                        <input type="checkbox" name="create_indexes" class="mr-2" {{ !$canAccess ? 'disabled' : 'checked' }}>
                        <label class="text-sm">Create database indexes for better performance</label>
                    </div>
                </div>

                <div class="md:col-span-2">
                    <button type="submit" 
                            class="btn-primary" 
                            {{ !$canAccess ? 'disabled' : '' }}
                            id="startBackupBtn">
                        @if($canAccess)
                            Start System Data Backup
                        @else
                            Start System Data Backup (Access Denied)
                        @endif
                    </button>
                    
                    @if(!$canAccess)
                        <div class="mt-2 text-sm text-gray-600">
                            <svg class="inline h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Backup functionality requires Admin or Data Steward permissions.
                        </div>
                    @endif
                </div>
            </form>

            <div id="backup-progress" class="mt-6" style="display: none;">
                <div class="bg-gray-50 p-4 rounded-lg">
                    <div class="flex justify-between items-center mb-2">
                        <span class="font-medium">Backup Progress</span>
                        <span id="progress-percent">0%</span>
                    </div>
                    <div class="progress-bar">
                        <div id="progress-bar" class="progress-fill" style="width: 0%"></div>
                    </div>
                    <div id="progress-status" class="mt-2 text-sm text-gray-600">
                        Ready to start backup...
                    </div>
                </div>
            </div>

        @else
            <div class="info-card">
                <div class="text-center">
                    <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2M4 13h2m13-8l-4 4m0 0l-4-4m4 4V3"></path>
                    </svg>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">No Data Available in System Database</h3>
                    <p class="text-gray-500 mb-4">
                        No policies or data catalog found in the system database. 
                        Please ensure your system has data in these tables:
                    </p>
                    <div class="text-left max-w-md mx-auto">
                        <ul class="text-sm text-gray-600 space-y-1">
                            <li>• policies</li>
                            <li>• data_detail</li>
                            <li>• column_details</li>
                            <li>• data_lineage</li>
                        </ul>
                    </div>
                    <div class="mt-6">
                        <p class="text-sm text-gray-500">
                            @if($canAccess)
                                You can still test database connections above. Once your system has policy or catalog data, 
                                the backup options will appear here automatically.
                            @else
                                Contact your administrator for access to database connection features.
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, initializing functions...');
    
    const backupForm = document.getElementById('backupForm');
    if (backupForm) {
        backupForm.addEventListener('submit', function(e) {
            e.preventDefault();
            startBackup();
        });
    }

    // Check if user has access
    const canAccess = {{ $canAccess ? 'true' : 'false' }};
    if (!canAccess) {
        console.log('User does not have access to database connection features');
    }
});

async function testConnection() {
    // Check access permission first
    const canAccess = {{ $canAccess ? 'true' : 'false' }};
    if (!canAccess) {
        const statusDiv = document.getElementById('connection-status');
        if (statusDiv) {
            statusDiv.style.display = 'block';
            statusDiv.innerHTML = '<div style="color: #dc2626; padding: 10px;">❌ Access denied. Only Admin and Data Steward roles can test database connections.</div>';
        }
        return;
    }

    console.log('Testing connection...');
    
    const form = document.getElementById('connectionForm');
    if (!form) {
        console.error('Connection form not found!');
        return;
    }
    
    const formData = new FormData();
    const inputs = form.querySelectorAll('input, select');
    
    inputs.forEach(input => {
        if (input.name) {
            formData.append(input.name, input.value);
        }
    });
    
    const csrfToken = document.querySelector('meta[name="csrf-token"]');
    if (csrfToken) {
        formData.append('_token', csrfToken.getAttribute('content'));
    }
    
    const statusDiv = document.getElementById('connection-status');
    const backupSection = document.getElementById('backup-section');
    
    if (!statusDiv) {
        console.error('Status div not found!');
        return;
    }
    
    statusDiv.style.display = 'block';
    statusDiv.innerHTML = '<div style="color: #2563eb; padding: 10px;">🔄 Testing connection...</div>';
    
    try {
        const response = await fetch('{{ route("database.test") }}', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        console.log('Test result:', result);
        
        if (result.success) {
            statusDiv.innerHTML = '<div style="color: #059669; padding: 10px;">✅ ' + result.message + '</div>';
            if (backupSection && canAccess) {
                backupSection.style.display = 'block';
            }
        } else {
            statusDiv.innerHTML = '<div style="color: #dc2626; padding: 10px;">❌ ' + result.message + '</div>';
            if (backupSection) {
                backupSection.style.display = 'none';
            }
        }
        
    } catch (error) {
        console.error('Connection test error:', error);
        statusDiv.innerHTML = '<div style="color: #dc2626; padding: 10px;">❌ Connection test failed: ' + error.message + '</div>';
        if (backupSection) {
            backupSection.style.display = 'none';
        }
    }
}

async function startBackup() {
    // Check access permission first
    const canAccess = {{ $canAccess ? 'true' : 'false' }};
    if (!canAccess) {
        alert('Access denied. Only Admin and Data Steward roles can perform database backups.');
        return;
    }

    console.log('Starting backup...');
    
    const form = document.getElementById('backupForm');
    if (!form) {
        console.error('Backup form not found!');
        return;
    }
    
    const formData = new FormData();
    const inputs = form.querySelectorAll('input, select, textarea');
    
    inputs.forEach(input => {
        if (input.name) {
            if (input.type === 'checkbox') {
                formData.append(input.name, input.checked ? '1' : '0');
            } else {
                formData.append(input.name, input.value);
            }
        }
    });
    
    const csrfToken = document.querySelector('meta[name="csrf-token"]');
    if (csrfToken) {
        formData.append('_token', csrfToken.getAttribute('content'));
    }
    
    const progressDiv = document.getElementById('backup-progress');
    const progressBar = document.getElementById('progress-bar');
    const progressPercent = document.getElementById('progress-percent');
    const progressStatus = document.getElementById('progress-status');
    
    if (!progressDiv || !progressBar || !progressPercent || !progressStatus) {
        console.error('Progress elements not found!');
        return;
    }
    
    progressDiv.style.display = 'block';
    progressStatus.textContent = 'Starting system data backup...';
    
    try {
        const response = await fetch('{{ route("database.backup") }}', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        console.log('Backup result:', result);
        
        if (result.success) {
            let progress = 0;
            const interval = setInterval(() => {
                progress += Math.random() * 15;
                if (progress >= 100) {
                    progress = 100;
                    clearInterval(interval);
                    progressStatus.textContent = `✅ Backup completed! ${result.records_count} records saved to ${result.database} (Table: ${result.table_name})`;
                }
                progressBar.style.width = progress + '%';
                progressPercent.textContent = Math.round(progress) + '%';
            }, 300);
        } else {
            progressStatus.textContent = '❌ Backup failed: ' + result.message;
            progressBar.style.backgroundColor = '#ef4444';
        }
        
    } catch (error) {
        console.error('Backup error:', error);
        progressStatus.textContent = '❌ Backup failed: ' + error.message;
        progressBar.style.backgroundColor = '#ef4444';
    }
}
</script>
@endsection