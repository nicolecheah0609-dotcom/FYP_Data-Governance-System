@extends('layouts.dash')

@section('content')
<style>
    .main-content {
        flex: 1;
        padding: 20px;
        background-color: #f9f9f9;
        position: relative;
    }
    
    .header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 1px solid #ddd;
    }
    
    /* List styles */
    .data-list-container {
        margin-top: 20px;
    }
    
    .data-list-header {
        display: flex;
        align-items: center;
        margin-bottom: 15px;
    }
    
    .data-list-title {
        font-weight: bold;
        margin-right: 10px;
    }
    
    .list-view-icon {
        cursor: pointer;
    }
    
    .data-item {
        display: flex;
        align-items: center;
        padding: 15px 10px;
        margin-bottom: 10px;
        background-color: white;
        border-radius: 5px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }
    
    .item-number {
        width: 20px;
        margin-right: 10px;
    }
    
    .item-title {
        flex: 1;
    }
    
    .item-icons {
        display: flex;
        gap: 10px;
    }
    
    .item-icon {
        cursor: pointer;
        width: 20px;
        height: 20px;
    }
    
    .add-button {
        position: absolute;
        bottom: 20px;
        right: 20px;
        background-color: #f1f1f1;
        color: #333;
        border: none;
        padding: 10px 15px;
        border-radius: 5px;
        cursor: pointer;
    }
    
    /* Form styles */
    .form-container {
        margin-top: 20px;
        background-color: white;
        border-radius: 20px;
        padding: 30px;
        box-shadow: 0 3px 15px rgba(0, 0, 0, 0.1);
        max-width: 900px;
        margin: 40px auto;
        width: 100%;
    }
    
    .form-container h2 {
        font-size: 24px;
        font-weight: bold;
        margin-bottom: 25px;
        color: #333;
        text-align: center;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-label {
        display: block;
        margin-bottom: 8px;
        color: #555;
        font-weight: bold;
        font-size: 1rem;
    }
    
    .form-label .required {
        color: #dc3545;
        margin-left: 4px;
    }
    
    .form-input {
        width: 100%;
        padding: 12px;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 14px;
        transition: all 0.3s ease;
        background-color: #fff;
    }
    
    .form-input:focus {
        outline: none;
        border-color: #007bff;
        box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
    }
    
    /* Error state styling */
    .form-input.error {
        border-color: #dc3545;
        background-color: #fff5f5;
    }
    
    .form-input.error:focus {
        border-color: #dc3545;
        box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
    }
    
    /* Success state styling */
    .form-input.success {
        border-color: #28a745;
        background-color: #f8fff8;
    }
    
    /* File upload input styling */
    input[type="file"].form-input {
        padding: 8px;
    }
    
    .form-text {
        display: block;
        margin-top: 5px;
        font-size: 0.875rem;
        color: #6c757d;
    }
    
    /* Error message styling */
    .error-message {
        color: #dc3545;
        font-size: 14px;
        margin-top: 6px;
        font-weight: 500;
        display: flex;
        align-items: center;
        animation: fadeIn 0.3s ease-in;
    }
    
    .error-message::before {
        content: "⚠️";
        margin-right: 6px;
        font-size: 12px;
    }
    
    .success-message {
        color: #28a745;
        font-size: 14px;
        margin-top: 6px;
        font-weight: 500;
        display: flex;
        align-items: center;
        animation: fadeIn 0.3s ease-in;
    }
    
    .success-message::before {
        content: "✓";
        margin-right: 6px;
        font-size: 12px;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-5px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    /* Alert messages */
    .alert {
        padding: 15px 20px;
        border-radius: 8px;
        margin-bottom: 25px;
        font-size: 14px;
        font-weight: 500;
        display: flex;
        align-items: center;
    }
    
    .alert-success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    
    .alert-error {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    
    .alert::before {
        margin-right: 10px;
        font-size: 16px;
    }
    
    .alert-success::before {
        content: "✅";
    }
    
    .alert-error::before {
        content: "❌";
    }
    
    .save-button {
        background-color: #007bff;
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 6px;
        cursor: pointer;
        margin-top: 20px;
        font-size: 16px;
        font-weight: 600;
        transition: all 0.3s ease;
        min-width: 120px;
    }
    
    .save-button:hover {
        background-color: #0056b3;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
    }
    
    .save-button:disabled {
        background-color: #ccc;
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
    }
    
    .edit-icon {
        color: #666;
        margin-left: 10px;
        cursor: pointer;
    }
    
    .back-button {
        background-color: #6c757d;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 25px;
        width: 100px;
        cursor: pointer;
        text-align: center;
        font-weight: normal;
        text-decoration: none;
        display: inline-block;
        transition: all 0.3s;
        position: fixed;
        bottom: 30px;
        right: 30px;
        z-index: 100;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }
    
    .back-button:hover {
        background-color: #5a6268;
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
        color: white;
        text-decoration: none;
    }
</style>

<div class="main-content" id="page2">
    <div class="form-container">
        <h2>Add Data Detail</h2>
        
        <!-- Show any session messages -->
        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-error">
                {{ session('error') }}
            </div>
        @endif
        
        <form action="{{ route('data_catalog.store') }}" method="POST" enctype="multipart/form-data" id="addDataForm" novalidate>
            @csrf
            
            <div class="form-group">
                <label class="form-label">Data Name: <span class="required">*</span></label>
                <input type="text" name="data_name" class="form-input" id="dataName" 
                       value="{{ old('data_name') }}" placeholder="Enter data name" required>
                @error('data_name')
                    <div class="error-message">{{ $message }}</div>
                @else
                    <div class="error-message" id="data_name_error" style="display: none;"></div>
                @enderror
            </div>
            
            <div class="form-group">
                <label class="form-label">Data Description: <span class="required">*</span></label>
                <textarea name="data_description" class="form-input" id="dataDescription" 
                          placeholder="Enter data description" rows="3" required>{{ old('data_description') }}</textarea>
                @error('data_description')
                    <div class="error-message">{{ $message }}</div>
                @else
                    <div class="error-message" id="data_description_error" style="display: none;"></div>
                @enderror
            </div>
            
            <div class="form-group">
                <label class="form-label">Data Owner: <span class="required">*</span></label>
                <input type="text" name="data_owner" class="form-input" id="dataOwner" 
                       value="{{ old('data_owner') }}" placeholder="Enter data owner name" required>
                @error('data_owner')
                    <div class="error-message">{{ $message }}</div>
                @else
                    <div class="error-message" id="data_owner_error" style="display: none;"></div>
                @enderror
            </div>
            
            <div class="form-group">
                <label class="form-label">Subject Matter Expert: <span class="required">*</span></label>
                <input type="text" name="data_subject_matter_expert" class="form-input" id="dataSME" 
                       value="{{ old('data_subject_matter_expert') }}" placeholder="Enter subject matter expert name" required>
                @error('data_subject_matter_expert')
                    <div class="error-message">{{ $message }}</div>
                @else
                    <div class="error-message" id="data_subject_matter_expert_error" style="display: none;"></div>
                @enderror
            </div>
            
            <!-- File Upload Form Group -->
            <div class="form-group">
                <label class="form-label">Upload File: <span class="required">*</span></label>
                <input type="file" name="data_file" class="form-input" id="dataFile" 
                    accept=".csv,.xlsx" required>
                <small class="form-text">Supported formats: CSV, Excel (.xlsx) only (max. 10MB) - Required</small>
                @error('data_file')
                    <div class="error-message">{{ $message }}</div>
                @else
                    <div class="error-message" id="data_file_error" style="display: none;"></div>
                @enderror
            </div>
            
            <button type="submit" class="save-button" id="saveDataBtn">Save Data</button>
        </form>
    </div>
    
    <a href="{{ route('data_catalog.data_list') }}" class="back-button">
        Back
    </a>
</div>

<script>
// Comprehensive form validation
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('addDataForm');
    const submitBtn = document.getElementById('saveDataBtn');
    
    // All required form fields
    const formFields = {
        'data_name': {
            element: document.getElementById('dataName'),
            errorElement: document.getElementById('data_name_error'),
            name: 'Data Name',
            minLength: 2
        },
        'data_description': {
            element: document.getElementById('dataDescription'),
            errorElement: document.getElementById('data_description_error'),
            name: 'Data Description',
            minLength: 10
        },
        'data_owner': {
            element: document.getElementById('dataOwner'),
            errorElement: document.getElementById('data_owner_error'),
            name: 'Data Owner',
            minLength: 2
        },
        'data_subject_matter_expert': {
            element: document.getElementById('dataSME'),
            errorElement: document.getElementById('data_subject_matter_expert_error'),
            name: 'Subject Matter Expert',
            minLength: 2
        },
        'data_file': {
            element: document.getElementById('dataFile'),
            errorElement: document.getElementById('data_file_error'),
            name: 'Data File',
            isFile: true,
            required: true
        }
    };

    // Validation functions
    function showError(fieldName, message) {
        const field = formFields[fieldName];
        if (field && field.errorElement) {
            field.element.classList.add('error');
            field.element.classList.remove('success');
            field.errorElement.textContent = message;
            field.errorElement.style.display = 'block';
        }
    }

    function showSuccess(fieldName) {
        const field = formFields[fieldName];
        if (field && field.errorElement) {
            field.element.classList.remove('error');
            field.element.classList.add('success');
            field.errorElement.style.display = 'none';
        }
    }

    function validateField(fieldName) {
        const field = formFields[fieldName];
        if (!field) return true;

        const value = field.element.value.trim();
        
        // For file field, check if it's required and if file is selected
        if (field.isFile) {
            const files = field.element.files;
            
            // Check if file is required and no file is selected
            if (field.element.hasAttribute('required') && (!files || files.length === 0)) {
                showError(fieldName, 'Please select a file to upload.');
                return false;
            }
            
            if (files && files.length > 0) {
                const file = files[0];
                const maxSize = 10 * 1024 * 1024; // 10MB
                
                // Only allow CSV and XLSX files
                const allowedTypes = [
                    'text/csv',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                ];
                
                if (file.size > maxSize) {
                    showError(fieldName, 'File size must be less than 10MB.');
                    return false;
                }
                
                // Check file type by extension as primary method
                const fileName = file.name.toLowerCase();
                const validExtensions = ['.csv', '.xlsx'];
                const hasValidExtension = validExtensions.some(ext => fileName.endsWith(ext));
                
                // Check MIME type as secondary validation
                const hasValidMimeType = allowedTypes.includes(file.type);
                
                if (!hasValidExtension) {
                    showError(fieldName, 'Please upload only CSV or Excel (.xlsx) files.');
                    return false;
                }
                
                // Additional check for MIME type (some browsers may not set it correctly)
                if (!hasValidMimeType && file.type !== '' && file.type !== 'application/octet-stream') {
                    showError(fieldName, 'Invalid file type. Please upload only CSV or Excel (.xlsx) files.');
                    return false;
                }
            }
            
            showSuccess(fieldName);
            return true;
        }
        
        // Check if required field is empty
        if (field.element.hasAttribute('required') && value === '') {
            showError(fieldName, `${field.name} is required.`);
            return false;
        }

        // Check minimum length for non-empty fields
        if (value !== '' && field.minLength && value.length < field.minLength) {
            showError(fieldName, `${field.name} must be at least ${field.minLength} characters long.`);
            return false;
        }

        showSuccess(fieldName);
        return true;
    }


    function validateForm() {
        let isValid = true;
        
        // Validate all fields
        Object.keys(formFields).forEach(fieldName => {
            if (!validateField(fieldName)) {
                isValid = false;
            }
        });

        return isValid;
    }

    // Real-time validation on input
    Object.keys(formFields).forEach(fieldName => {
        const field = formFields[fieldName];
        if (field.element) {
            // Validate on blur (when user leaves the field)
            field.element.addEventListener('blur', function() {
                validateField(fieldName);
            });

            // Clear error state on input
            field.element.addEventListener('input', function() {
                if (this.classList.contains('error')) {
                    this.classList.remove('error');
                    if (field.errorElement) {
                        field.errorElement.style.display = 'none';
                    }
                }
            });

            // For file input, validate on change
            if (field.isFile) {
                field.element.addEventListener('change', function() {
                    validateField(fieldName);
                });
            } else {
                // Validate on keyup for immediate feedback (with debounce)
                let timeout;
                field.element.addEventListener('keyup', function() {
                    clearTimeout(timeout);
                    if (this.value.trim() !== '') {
                        timeout = setTimeout(() => validateField(fieldName), 500);
                    }
                });
            }
        }
    });

    // Form submission validation
    form.addEventListener('submit', function(e) {
        if (!validateForm()) {
            e.preventDefault();
            
            // Scroll to first error field
            const firstErrorField = document.querySelector('.error');
            if (firstErrorField) {
                firstErrorField.scrollIntoView({ 
                    behavior: 'smooth', 
                    block: 'center' 
                });
                firstErrorField.focus();
            }
            
            // Show general error message
            const existingAlert = document.querySelector('.alert-error');
            if (!existingAlert) {
                const alertDiv = document.createElement('div');
                alertDiv.className = 'alert alert-error';
                alertDiv.innerHTML = 'Please correct the errors below before submitting.';
                
                const formContainer = document.querySelector('.form-container');
                const h2 = formContainer.querySelector('h2');
                h2.insertAdjacentElement('afterend', alertDiv);
                
                // Remove alert after 5 seconds
                setTimeout(() => {
                    if (alertDiv.parentNode) {
                        alertDiv.remove();
                    }
                }, 5000);
            }
            
            return false;
        } else {
            // Show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Saving...';
            
            // Re-enable button after 5 seconds in case of issues
            setTimeout(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Save Data';
            }, 5000);
        }
    });
});
</script>

@endsection