{{-- @extends('layouts.dash')

@section('content')
<style>
    textarea.form-control {
        min-height: 80px;
        resize: vertical;
    }
    
    .btn-submit:hover {
        background-color: #ffbbbb;
    }
    
    /* Date picker styling */
    input[type="date"] {
        position: relative;
        padding: 8px 12px;
        color: #444;
    }
    
    input[type="date"]::-webkit-calendar-picker-indicator {
        background: transparent;
        color: transparent;
        cursor: pointer;
        height: 100%;
        left: 0;
        position: absolute;
        right: 0;
        top: 0;
        width: 100%;
    }
</style>
    <div class="form-container" style=" background-color: white; border-radius: 8px; padding: 20px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); max-width: 800px; margin: 0 auto; width: 100%;">
        <div class="form-title" style="font-size: 20px; margin-bottom: 20px; color: #333; font-weight: bold;">Data Governance Policy</div>
        
        <div class="form-grid" style=" display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div>
                <div class="form-group" style= "margin-bottom: 15px;">
                    <label class="form-label" style="display: block; font-size: 12px; text-transform: uppercase; color: #777; margin-bottom: 5px;">Date Created</label>
                    <input type="date" class="form-control" id="dateCreated">
                </div>
                
                <div class="form-group" style= "margin-bottom: 15px;">
                    <label class="form-label" style="display: block; font-size: 12px; text-transform: uppercase; color: #777; margin-bottom: 5px;">Policy Due Date</label>
                    <input type="date" class="form-control" id="policyDueDate">
                </div>
                
                <div class="form-group" style= "margin-bottom: 15px;">
                    <label class="form-label" style="display: block; font-size: 12px; text-transform: uppercase; color: #777; margin-bottom: 5px;">Policy Name</label>
                    <input type="text" class="form-control" id="policyName">
                </div>
                
                <div class="form-group" style= "margin-bottom: 15px;">
                    <label class="form-label" style="display: block; font-size: 12px; text-transform: uppercase; color: #777; margin-bottom: 5px;">Created By</label>
                    <input type="text" class="form-control" id="createdBy">
                </div>
                
                <div class="form-group" style= "margin-bottom: 15px;">
                    <label class="form-label" style="display: block; font-size: 12px; text-transform: uppercase; color: #777; margin-bottom: 5px;">Staff Involved</label>
                    <textarea class="form-control"  style="width: 100%; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" id="staffInvolved"></textarea>
                </div>
            </div>
            
            <div>
                <div class="form-group" style= "margin-bottom: 15px;">
                    <label class="form-label" style="display: block; font-size: 12px; text-transform: uppercase; color: #777; margin-bottom: 5px;">Version</label>
                    <input type="text" class="form-control" style="width: 100%; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" id="version" value="Policy-001">
                </div>
                
                <div class="form-group" style= "margin-bottom: 15px;">
                    <label class="form-label" style="display: block; font-size: 12px; text-transform: uppercase; color: #777; margin-bottom: 5px;">Policy Type</label>
                    <input type="text" class="form-control" style="width: 100%; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" id="policyType" value="Policy Type">
                </div>
                
                <div class="form-group" style= "margin-bottom: 15px;">
                    <label class="form-label" style="display: block; font-size: 12px; text-transform: uppercase; color: #777; margin-bottom: 5px;">Policy Description</label>
                    <textarea class="form-control" style="width: 100%; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" id="policyDescription" rows="7"></textarea>
                </div>
            </div>
        </div>
        
        <div class="btn-container"  style= "text-align: center; margin-top: 20px;">
            <button type="button" class="btn-submit" style="background-color: #ffcccc; border: none; padding: 10px 30px; border-radius: 20px; color: #000; font-size: 14px; cursor: pointer; transition: background-color 0.3s;" id="submitBtn">Submit</button>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Set current date in the date created field
        const today = new Date();
        const formattedDate = `${today.getDate()} ${today.toLocaleString('default', { month: 'short' })} ${today.getFullYear()}`;
        document.getElementById('dateCreated').value = formattedDate;
        
        // Set default due date (9 days from today) for the date picker
        const dueDate = new Date(today);
        dueDate.setDate(today.getDate() + 9);
        
        // Format date as YYYY-MM-DD for the date input
        const yyyy = dueDate.getFullYear();
        const mm = String(dueDate.getMonth() + 1).padStart(2, '0');
        const dd = String(dueDate.getDate()).padStart(2, '0');
        const formattedDueDate = `${yyyy}-${mm}-${dd}`;
        
        document.getElementById('policyDueDate').value = formattedDueDate;
        
        // Handle form submission
        document.getElementById('submitBtn').addEventListener('click', function() {
            // Validate form
            const policyName = document.getElementById('policyName').value;
            const createdBy = document.getElementById('createdBy').value;
            const policyDescription = document.getElementById('policyDescription').value;
            const policyDueDate = document.getElementById('policyDueDate').value;
            
            if (!policyName || !createdBy || !policyDescription || !policyDueDate) {
                alert('Please fill out all required fields: Policy Name, Created By, Policy Due Date, and Policy Description.');
                return;
            }
            
            // Format the selected date for display in a more readable format
            const selectedDate = new Date(policyDueDate);
            const readableDueDate = `${selectedDate.getDate()} ${selectedDate.toLocaleString('default', { month: 'short' })} ${selectedDate.getFullYear()}`;
            
            // In a real application, you would send this data to a server
            alert('Policy submitted successfully! Due date set to: ' + readableDueDate);
            
            // For demo purposes, we'll log the collected data
            console.log({
                dateCreated: document.getElementById('dateCreated').value,
                version: document.getElementById('version').value,
                policyDueDate: readableDueDate,
                rawDueDate: policyDueDate,
                policyType: document.getElementById('policyType').value,
                policyName: policyName,
                createdBy: createdBy,
                staffInvolved: document.getElementById('staffInvolved').value,
                policyDescription: policyDescription
            });
        });
        
        // Navigation items click handling
        const menuItems = document.querySelectorAll('.menu-item');
        menuItems.forEach(item => {
            item.addEventListener('click', function() {
                menuItems.forEach(menu => menu.classList.remove('active-menu-item'));
                this.classList.add('active-menu-item');
                // In a real application, you would handle navigation here
            });
        });
    });
</script>
@endsection --}}
@extends('layouts.dash')

@section('content')
    <style>
        /* General form styling */
        .form-container {
            background-color: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.1);
            max-width: 900px;
            margin: 40px auto;
            width: 100%;
            margin-bottom: 80px;
        }

        .form-title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 25px;
            color: #333;
            text-align: center;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-size: 14px;
            text-transform: uppercase;
            color: #666;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .form-label .required {
            color: #dc3545;
            margin-left: 4px;
        }

        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            background-color: #f9f9f9;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: #bbd6e5;
            box-shadow: 0 0 0 3px rgba(66, 153, 225, 0.1);
            outline: none;
            background-color: #fff;
        }

        /* Error state styling */
        .form-control.error {
            border-color: #dc3545;
            background-color: #fff5f5;
        }

        .form-control.error:focus {
            border-color: #dc3545;
            box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
        }

        /* Success state styling */
        .form-control.success {
            border-color: #28a745;
            background-color: #f8fff8;
        }

        .form-group.has-error .form-label {
            color: #dc3545;
        }

        .form-group.has-success .form-label {
            color: #28a745;
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
            font-family: inherit;
        }

        /* Error message styling */
        .error-message {
            color: #dc3545;
            font-size: 13px;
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
            font-size: 13px;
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

        .btn-container {
            text-align: center;
            margin-top: 30px;
        }

        .btn-submit {
            background-color: #ffcccc;
            border: none;
            padding: 12px 40px;
            border-radius: 25px;
            color: #000;
            font-size: 16px;
            font-weight: normal;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 2px 8px rgba(255, 204, 204, 0.5);
            min-width: 120px;
        }

        .btn-submit:hover {
            background-color: #ffb6b6;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(255, 182, 182, 0.7);
        }

        .btn-submit:disabled {
            background-color: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* Back button styling */
        .back-button {
            background-color: #f8d7d7;
            color: #333;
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
            background-color: #ffb6b6;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
            color: #333;
            text-decoration: none;
        }

        /* Character counter */
        .char-counter {
            font-size: 12px;
            color: #6c757d;
            text-align: right;
            margin-top: 4px;
        }

        .char-counter.over-limit {
            color: #dc3545;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-container {
                padding: 20px;
                margin: 20px 10px 80px 10px;
            }
        }
    </style>

    <div class="form-container">
        <h2 class="form-title">Data Governance Policy</h2>
        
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
        
        <form action="{{ route('policies.store') }}" method="POST" id="policyForm" novalidate>
            @csrf
            <div class="form-grid">
                <!-- Left Column -->
                <div>
                    <div class="form-group">
                        <label class="form-label" for="start_date">Date Created: <span class="required">*</span></label>
                        <input type="date" class="form-control" id="start_date" name="start_date" required>
                        @error('start_date')
                            <div class="error-message">{{ $message }}</div>
                        @else
                            <div class="error-message" id="start_date_error" style="display: none;"></div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="end_date">Policy Due Date: <span class="required">*</span></label>
                        <input type="date" class="form-control" id="end_date" name="end_date" required>
                        @error('end_date')
                            <div class="error-message">{{ $message }}</div>
                        @else
                            <div class="error-message" id="end_date_error" style="display: none;"></div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="policy_name">Policy Name: <span class="required">*</span></label>
                        <input type="text" class="form-control" id="policy_name" name="policy_name" placeholder="Enter policy name" 
                               maxlength="100" required>
                        <div class="char-counter" id="policyNameCounter">0/100</div>
                        @error('policy_name')
                            <div class="error-message">{{ $message }}</div>
                        @else
                            <div class="error-message" id="policy_name_error" style="display: none;"></div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="created_by">Created By: <span class="required">*</span></label>
                        <input type="text" class="form-control" id="created_by" name="created_by" placeholder="Enter creator name" maxlength="50" required>
                        <div class="char-counter" id="createdByCounter">0/50</div>
                        @error('created_by')
                            <div class="error-message">{{ $message }}</div>
                        @else
                            <div class="error-message" id="created_by_error" style="display: none;"></div>
                        @enderror
                    </div>
                </div>

                <!-- Right Column -->
                <div>
                    <div class="form-group">
                        <label class="form-label" for="policy_version">Version: <span class="required">*</span></label>
                        <input type="text" class="form-control" id="policy_version" name="policy_version"  placeholder="e.g., 1.0" 
                               maxlength="20" required>
                        <div class="char-counter" id="policyVersionCounter">0/20</div>
                        @error('policy_version')
                            <div class="error-message">{{ $message }}</div>
                        @else
                            <div class="error-message" id="policy_version_error" style="display: none;"></div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="policy_type">Policy Type: <span class="required">*</span></label>
                        <input type="text" class="form-control" id="policy_type" name="policy_type"  placeholder="Enter policy type" required>
                        <div class="char-counter" id="policyVersionCounter">0/20</div>
                        {{-- <select class="form-control" id="policy_type" name="policy_type" required>
                            <option value="">Select policy type</option>
                            <option value="Data Governance" {{ old('policy_type') == 'Data Governance' ? 'selected' : '' }}>Data Governance</option>
                            <option value="Data Security" {{ old('policy_type') == 'Data Security' ? 'selected' : '' }}>Data Security</option>
                            <option value="Data Privacy" {{ old('policy_type') == 'Data Privacy' ? 'selected' : '' }}>Data Privacy</option>
                            <option value="Data Quality" {{ old('policy_type') == 'Data Quality' ? 'selected' : '' }}>Data Quality</option>
                            <option value="Data Retention" {{ old('policy_type') == 'Data Retention' ? 'selected' : '' }}>Data Retention</option>
                            <option value="Data Access" {{ old('policy_type') == 'Data Access' ? 'selected' : '' }}>Data Access</option>
                            <option value="Other" {{ old('policy_type') == 'Other' ? 'selected' : '' }}>Other</option>
                        </select> --}}

                        @error('policy_type')
                            <div class="error-message">{{ $message }}</div>
                        @else
                            <div class="error-message" id="policy_type_error" style="display: none;"></div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="policy_description">Policy Description: <span class="required">*</span></label>
                        <textarea class="form-control" id="policy_description" name="policy_description" 
                                  rows="8" placeholder="Enter detailed policy description" 
                                  maxlength="1000" required></textarea>
                        <div class="char-counter" id="policyDescCounter">0/1000</div>
                        @error('policy_description')
                            <div class="error-message">{{ $message }}</div>
                        @else
                            <div class="error-message" id="policy_description_error" style="display: none;"></div>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="btn-container">
                <button type="submit" class="btn-submit" id="submitBtn">
                    <span id="buttonText">Submit</span>
                    <span id="buttonLoader" style="display: none;">
                        Submitting...
                    </span>
                </button>
            </div>
        </form>
    </div>
    
    <!-- Back Button -->
    <a href="{{ route('policy_module.policy_list') }}" class="back-button">
        Back
    </a>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('policyForm');
    const submitBtn = document.getElementById('submitBtn');

    // All required form fields
    const formFields = {
        'start_date': {
            element: document.getElementById('start_date'),
            errorElement: document.getElementById('start_date_error'),
            name: 'Date Created',
            isDate: true
        },
        'end_date': {
            element: document.getElementById('end_date'),
            errorElement: document.getElementById('end_date_error'),
            name: 'Policy Due Date',
            isDate: true
        },
        'policy_name': {
            element: document.getElementById('policy_name'),
            errorElement: document.getElementById('policy_name_error'),
            counterElement: document.getElementById('policyNameCounter'),
            name: 'Policy Name',
            minLength: 3,
            maxLength: 100
        },
        'created_by': {
            element: document.getElementById('created_by'),
            errorElement: document.getElementById('created_by_error'),
            counterElement: document.getElementById('createdByCounter'),
            name: 'Created By',
            minLength: 2,
            maxLength: 50
        },
        'policy_version': {
            element: document.getElementById('policy_version'),
            errorElement: document.getElementById('policy_version_error'),
            counterElement: document.getElementById('policyVersionCounter'),
            name: 'Version',
            minLength: 1,
            maxLength: 20
        },
        'policy_type': {
            element: document.getElementById('policy_type'),
            errorElement: document.getElementById('policy_type_error'),
            name: 'Policy Type',
            isSelect: true
        },
        'policy_description': {
            element: document.getElementById('policy_description'),
            errorElement: document.getElementById('policy_description_error'),
            counterElement: document.getElementById('policyDescCounter'),
            name: 'Policy Description',
            minLength: 10,
            maxLength: 1000
        }
    };

    // Character counter function
    function updateCounter(fieldName) {
        const field = formFields[fieldName];
        if (field && field.counterElement) {
            const currentLength = field.element.value.length;
            const maxLength = field.maxLength;
            field.counterElement.textContent = `${currentLength}/${maxLength}`;
            if (currentLength > maxLength * 0.8) {
                field.counterElement.classList.add('over-limit');
            } else {
                field.counterElement.classList.remove('over-limit');
            }
        }
    }

    // Validation functions
    function showError(fieldName, message) {
        const field = formFields[fieldName];
        if (field && field.errorElement) {
            field.element.classList.add('error');
            field.element.classList.remove('success');
            field.element.closest('.form-group').classList.add('has-error');
            field.element.closest('.form-group').classList.remove('has-success');
            field.errorElement.textContent = message;
            field.errorElement.style.display = 'block';
        }
    }

    function showSuccess(fieldName) {
        const field = formFields[fieldName];
        if (field && field.errorElement) {
            field.element.classList.remove('error');
            field.element.classList.add('success');
            field.element.closest('.form-group').classList.remove('has-error');
            field.element.closest('.form-group').classList.add('has-success');
            field.errorElement.style.display = 'none';
        }
    }

    function validateField(fieldName) {
        const field = formFields[fieldName];
        if (!field) return true;

        const value = field.element.value.trim();

        // Required field validation
        if (field.element.hasAttribute('required') && value === '') {
            showError(fieldName, `${field.name} is required.`);
            return false;
        }

        // Date validation
        if (field.isDate && value) {
            const selectedDate = new Date(value);
            const today = new Date();
            today.setHours(0, 0, 0, 0);

            if (fieldName === 'start_date') {
                // Uncomment below if you want to restrict future dates
                // if (selectedDate > today) {
                //     showError(fieldName, 'Date Created cannot be in the future.');
                //     return false;
                // }
            } else if (fieldName === 'end_date') {
                // Uncomment below if you want to restrict past dates
                // if (selectedDate <= today) {
                //     showError(fieldName, 'Policy Due Date must be in the future.');
                //     return false;
                // }
                // Due date should be after start date
                const startDate = new Date(formFields['start_date'].element.value);
                if (selectedDate <= startDate) {
                    showError(fieldName, 'Policy Due Date must be after Date Created.');
                    return false;
                }
            }
        }

        // Select validation
        if (field.isSelect && value === '') {
            showError(fieldName, `Please select a ${field.name}.`);
            return false;
        }

        // Length validation for text fields
        if (value !== '' && !field.isDate && !field.isSelect) {
            if (field.minLength && value.length < field.minLength) {
                showError(fieldName, `${field.name} must be at least ${field.minLength} characters.`);
                return false;
            }
            if (field.maxLength && value.length > field.maxLength) {
                showError(fieldName, `${field.name} cannot exceed ${field.maxLength} characters.`);
                return false;
            }
        }

        showSuccess(fieldName);
        return true;
    }

    function validateForm() {
        let isValid = true;
        Object.keys(formFields).forEach(fieldName => {
            if (!validateField(fieldName)) {
                isValid = false;
            }
        });
        return isValid;
    }

    // Event listeners
    Object.keys(formFields).forEach(fieldName => {
        const field = formFields[fieldName];
        if (field.element) {
            // Character counter for text inputs
            if (!field.isDate && !field.isSelect && field.counterElement) {
                updateCounter(fieldName);
                field.element.addEventListener('input', function() {
                    updateCounter(fieldName);
                    if (this.classList.contains('error')) {
                        this.classList.remove('error');
                        this.closest('.form-group').classList.remove('has-error');
                        if (field.errorElement) {
                            field.errorElement.style.display = 'none';
                        }
                    }
                });
            }
            // Validation events
            field.element.addEventListener('blur', function() {
                validateField(fieldName);
            });
            field.element.addEventListener('change', function() {
                if (this.classList.contains('error')) {
                    this.classList.remove('error');
                    this.closest('.form-group').classList.remove('has-error');
                    if (field.errorElement) {
                        field.errorElement.style.display = 'none';
                    }
                }
                // Validate immediately for dates and selects
                if (field.isDate || field.isSelect) {
                    setTimeout(() => validateField(fieldName), 100);
                }
            });
            // Real-time validation for text fields
            if (!field.isDate && !field.isSelect) {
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

    // Form submission
    form.addEventListener('submit', function(e) {
        if (!validateForm()) {
            e.preventDefault();
            const firstErrorField = document.querySelector('.error');
            if (firstErrorField) {
                firstErrorField.scrollIntoView({ 
                    behavior: 'smooth', 
                    block: 'center' 
                });
                firstErrorField.focus();
            }
            // Show error alert
            const existingAlert = document.querySelector('.alert-error');
            if (!existingAlert) {
                const alertDiv = document.createElement('div');
                alertDiv.className = 'alert alert-error';
                alertDiv.innerHTML = 'Please fill in all required fields correctly before submitting.';
                const formContainer = document.querySelector('.form-container');
                const h2 = formContainer.querySelector('h2');
                h2.insertAdjacentElement('afterend', alertDiv);
                setTimeout(() => {
                    if (alertDiv.parentNode) {
                        alertDiv.remove();
                    }
                }, 5000);
            }
            return false;
        } else {
            // Loading state
            submitBtn.disabled = true;
            document.getElementById('buttonText').style.display = 'none';
            document.getElementById('buttonLoader').style.display = 'inline-block';
            setTimeout(() => {
                submitBtn.disabled = false;
                document.getElementById('buttonText').style.display = 'inline-block';
                document.getElementById('buttonLoader').style.display = 'none';
            }, 5000);
        }
    });

    // Initialize character counters
    Object.keys(formFields).forEach(fieldName => {
        if (formFields[fieldName].counterElement) {
            updateCounter(fieldName);
        }
    });
});
</script>

@endsection