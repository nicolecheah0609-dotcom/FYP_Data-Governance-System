<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\RegisteredUserController; 
use App\Models\User;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Policy\PolicyController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Policy\StaffController;
use App\Http\Controllers\Data_Catalog\DataCatalogController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Data_Analysis\DataAnalysisController;
use App\Http\Controllers\DataLineageController;
use App\Http\Controllers\DatabaseConnection\DatabaseConnectionController;

Route::get('/', function () {
    return view('auth.register');
});

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
    
    // Email check route
    Route::get('/check-email', [RegisteredUserController::class, 'checkEmail'])->name('check-email');
});

Route::get('/login', function () {
    return view('auth.login');
});

Route::post('/password/update-direct', [PasswordController::class, 'updateDirect'])->name('password.update.direct');

// Dashboard routes - use the controller instead of closure
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/data', [DashboardController::class, 'getData'])->name('dashboard.data');
});

/**
 * Routes for Policy Module
 */
Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    
    // Password management routes
    Route::get('/profile/password', [ProfileController::class, 'editPassword'])->name('profile.password.edit');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    
    // Account deletion route
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/policies/staff/{id}/store', [StaffController::class, 'store'])
        ->name('policies.staff.store');
    
    Route::put('/policies/staff/{id}', [StaffController::class, 'update'])
        ->name('policies.staff.update');
    Route::get('/policies/staff/{id}/delete', [StaffController::class, 'destroy'])->name('policies.staff.delete');
    // For updating staff (PUT request from form)
    Route::put('/policies/staff/{id}', [StaffController::class, 'update'])
        ->name('policies.staff.update');
    // For viewing the edit form (GET request)
    Route::get('/policies/staff/{id}/edit', [StaffController::class, 'edit'])
        ->name('policies.staff.edit');

    Route::get('/policies/detail/{id}', [PolicyController::class, 'viewDetail'])->name('policy_module.view_policy_detail');
    Route::get('/policies/view-detail/{id}', [PolicyController::class, 'viewDetail'])
    ->name('viewDetail');
    Route::get('/policies/view', [PolicyController::class, 'index'])->name('policy_module.policy_list');
    Route::post('/policies/add', [PolicyController::class, 'store'])->name('policies.store');
    Route::get('/policy/add', [PolicyController::class, 'create'])->name('policy_module.add_policy_page');
    Route::delete('/policies/{id}', [PolicyController::class, 'destroy'])->name('policies.destroy');
    Route::put('/policies/update/{id}', [PolicyController::class, 'update'])->name('policies.update');
    
});

/**
 * Routes for Data Catalog Module
 */
Route::middleware(['auth'])->group(function () {
    
    Route::get('/catalog/view', [DataCatalogController::class, 'index'])->name('data_catalog.data_list');
    Route::get('/catalog/create', [DataCatalogController::class, 'create'])->name('data_catalog.add_data');
    Route::post('/catalog/store', [DataCatalogController::class, 'store'])->name('data_catalog.store');
    Route::get('/catalog/{id}', [DataCatalogController::class, 'show'])->name('data_catalog.show');
    Route::put('/catalog/update/{id}', [DataCatalogController::class, 'update'])->name('data_catalog.update');
    Route::delete('/catalog/delete/{id}', [DataCatalogController::class, 'destroy'])->name('data_catalog.destroy');
    Route::get('/catalog/overview/{id}', [DataCatalogController::class, 'overview'])->name('data_catalog.data_overview');
    Route::put('/catalog/update/{id}', [DataCatalogController::class, 'update'])->name('data_catalog.update');
    // Column details routes
    Route::post('/data-catalog/update-columns/{id}', [DataCatalogController::class, 'updateColumnDetails'])
        ->name('data_catalog.update_columns');
    Route::post('/data-catalog/update-table-data/{id}', [DataCatalogController::class, 'updateTableData'])
        ->name('data_catalog.update_table_data');
    Route::get('/catalog/extract/{id}', [DataCatalogController::class, 'showExtractForm'])
        ->name('data_catalog.extract_form');
    Route::post('/catalog/extract/{id}', [DataCatalogController::class, 'extractData'])
        ->name('data_catalog.extract_data');
        // Use a more specific URL that won't be confused with IDs
    Route::get('/catalog-multi-extract', [DataCatalogController::class, 'showMultiExtractForm'])
        ->name('data_catalog.multi_extract_form');
    Route::post('/catalog-multi-extract', [DataCatalogController::class, 'extractMultiData'])
        ->name('data_catalog.extract_multi_data');
    
});

Route::middleware(['auth'])->group(function () {
    // Audit log routes
    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.log');
    Route::get('/audit-log/export', [AuditLogController::class, 'export'])->name('audit.export');
    Route::get('/audit-log/{id}', [AuditLogController::class, 'show'])->name('audit.show');
});

// Data Analysis routes
Route::middleware(['auth'])->group(function () {
    Route::get('/data-analysis/preview-choice', [App\Http\Controllers\Data_Analysis\DataAnalysisController::class, 'showAnalysisOptions'])
        ->name('data_analysis.data_preview_choice');
        
    Route::post('/data-analysis/preview', [App\Http\Controllers\Data_Analysis\DataAnalysisController::class, 'previewAnalysis'])
        ->name('data_analysis.preview');
        
    Route::get('/data-analysis/results', [DataAnalysisController::class, 'showResults'])
        ->name('data_analysis.results');
    
    // Add this new route
    Route::post('/data-analysis/get-columns', [App\Http\Controllers\Data_Analysis\DataAnalysisController::class, 'getColumns'])
        ->name('data_analysis.get_columns');
    
    Route::get('/data-analysis/{tableId}', [DataAnalysisController::class, 'analysis'])
        ->name('data_analysis.data_analysis');
    Route::get('/data-analysis/visualization', [DataAnalysisController::class, 'show']);
    
    Route::post('/data-analysis/validate-mapping', [DataAnalysisController::class, 'validateMapping'])
        ->name('data_analysis.validate_mapping');
    Route::get('/profile/{tableId}', [DataAnalysisController::class, 'analyzeProfile'])
        ->name('data_analysis.profile');
               
    Route::post('/data-analysis/quality-report', [DataAnalysisController::class, 'generateDataQualityReport'])
        ->name('data_analysis.quality_report');
    
    Route::get('/database-connection', [DatabaseConnectionController::class, 'index'])->name('database.connection');
    Route::post('/database-connection/test', [DatabaseConnectionController::class, 'testConnection'])->name('database.test');
    Route::post('/database-connection/store', [DatabaseConnectionController::class, 'store'])->name('database.store');
    Route::delete('/database-connection/{id}', [DatabaseConnectionController::class, 'delete'])->name('database.delete');
    Route::post('/database/test', [DatabaseConnectionController::class, 'testConnection'])->name('database.test');
    Route::post('/database/backup', [DatabaseConnectionController::class, 'backup'])->name('database.backup');
    Route::post('/database/store', [DatabaseConnectionController::class, 'store'])->name('database.store');
    Route::get('/database/connections', [DatabaseConnectionController::class, 'index'])->name('database.connection');
    Route::delete('/database/connections/{id}', [DatabaseConnectionController::class, 'delete'])->name('database.connection.delete');

    Route::get('/data-lineage', [DataLineageController::class, 'index'])->name('data_lineage.index');
    Route::get('/data-lineage/schema/{datasetId}', [DataLineageController::class, 'getSchema']);
    Route::get('/data-lineage/filter', [DataLineageController::class, 'filter']);
    Route::post('/data-lineage/preferences', [DataLineageController::class, 'savePreferences']);
    Route::post('/data-lineage/layout', [DataLineageController::class, 'saveLayout']);
    Route::get('/data-lineage/column-mapping', [DataLineageController::class, 'getColumnMapping'])->name('data-lineage.column-mapping');
    Route::post('/data-lineage/filter', [DataLineageController::class, 'filter'])->name('data-lineage.filter');
    // Global Search Routes
    Route::post('/global-search', [App\Http\Controllers\GlobalSearchController::class, 'search'])->name('global.search');
    Route::get('/global-search/index', [App\Http\Controllers\GlobalSearchController::class, 'getSearchIndex'])->name('global.search.index');
    Route::get('/api/data-lineage/columns', [DataLineageController::class, 'getDatasetColumns'])->name('data_lineage.columns');
// Add this route temporarily for debugging

    Route::get('/debug-table/{id}', [DataCatalogController::class, 'debugTableData'])->name('debug.table');  
    
});

Route::get('/debug-raw-lineage', function() {
    $lineages = DB::table('data_lineage')->get();
    
    $result = [];
    foreach ($lineages as $lineage) {
        $result[] = [
            'id' => $lineage->id,
            'source_dataset_id' => $lineage->source_dataset_id,
            'target_dataset_id' => $lineage->target_dataset_id,
            'lineage_type' => $lineage->lineage_type,
            'column_mapping_raw' => $lineage->column_mapping,
            'column_mapping_type' => gettype($lineage->column_mapping),
            'transformation_logic' => $lineage->transformation_logic
        ];
    }
    
    return response()->json($result);
});

Route::get('/debug-lineage-data', [DataLineageController::class, 'debugLineageData']);

// Route::post('/logout', [App\Http\Controllers\Auth\LoginController::class, 'logout'])->name('logout');

require __DIR__.'/auth.php';