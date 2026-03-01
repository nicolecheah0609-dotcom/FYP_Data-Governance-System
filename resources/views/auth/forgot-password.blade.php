@extends('layouts.guest')

@section('content')
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
            background-color: #5d6b8a;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px 0;
        }

        .form-container {
            background-color: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 500px;
            text-align: center;
        }

        .form-title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 20px;
            color: #333;
        }

        .form-description {
            font-size: 14px;
            color: #666;
            margin-bottom: 25px;
            line-height: 1.5;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
            position: relative;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: bold;
            color: #333;
        }

        .required {
            color: #dc3545;
            margin-left: 4px;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            box-sizing: border-box;
            background-color: #f8ecf0;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        input:focus {
            outline: none;
            border-color: #ffb6b6;
            box-shadow: 0 0 0 3px rgba(255, 182, 182, 0.2);
            background-color: #fff;
        }

        /* Error state styling */
        input.error {
            border-color: #dc3545;
            background-color: #fff5f5;
        }

        input.error:focus {
            border-color: #dc3545;
            box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
        }

        /* Success state styling */
        input.success {
            border-color: #28a745;
            background-color: #f8fff8;
        }

        /* Password toggle button */
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #666;
            font-size: 14px;
            padding: 0;
        }

        .password-toggle:hover {
            color: #333;
        }

        /* Error message styling */
        .error-message {
            color: #ff3860;
            font-size: 12px;
            margin-top: 5px;
            font-weight: 500;
            display: flex;
            align-items: center;
            animation: fadeIn 0.3s ease-in;
            height: 20px;
        }

        .error-message::before {
            content: "⚠️";
            margin-right: 6px;
            font-size: 10px;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-5px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Password requirements styling */
        .password-requirements {
            background-color: #f7f7f7;
            border-radius: 6px;
            padding: 10px;
            margin-top: 5px;
            font-size: 12px;
            text-align: left;
        }

        .requirement {
            margin-bottom: 5px;
            transition: color 0.3s ease;
        }

        .requirement.valid {
            color: #4BB543;
        }

        .requirement.invalid {
            color: #ff3860;
        }

        .btn-submit {
            background-color: #e6e6e6;
            color: #999;
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: bold;
            cursor: not-allowed;
            transition: all 0.3s;
            box-shadow: 0 2px 8px rgba(230, 230, 230, 0.5);
            margin-top: 10px;
            min-width: 180px;
        }

        .btn-submit.valid {
            background-color: #661414;
            color: white;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(102, 20, 20, 0.5);
        }

        .btn-submit.valid:hover {
            background-color: #4a0f0f;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(102, 20, 20, 0.7);
        }

        .btn-submit:disabled {
            background-color: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .alert {
            padding: 12px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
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
            margin-right: 8px;
            font-size: 14px;
        }

        .alert-success::before {
            content: "✅";
        }

        .alert-error::before {
            content: "❌";
        }

        .back-link {
            margin-top: 20px;
        }

        .back-link a {
            color: #666;
            text-decoration: none;
            font-size: 14px;
            transition: color 0.3s;
        }

        .back-link a:hover {
            color: #333;
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            .form-container {
                padding: 25px 20px;
                margin: 10px;
            }
        }
    </style>

    <div class="form-container">
        <h1 class="form-title">Reset Password</h1>
        <p class="form-description">
            Enter your email address and create a new password that meets the security requirements below.
        </p>

        <!-- Session Status -->
        @if (session('status'))
            <div class="alert alert-success">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-error">
                {{ session('error') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.update.direct') }}" id="resetPasswordForm" novalidate>
            @csrf

            <!-- Email Address -->
            <div class="form-group">
                <label for="email">Email Address <span class="required">*</span></label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" 
                       placeholder="Enter your email address" required autofocus>
                @error('email')
                    <div class="error-message">{{ $message }}</div>
                @else
                    <div class="error-message" id="email_error"></div>
                @enderror
            </div>

            <!-- New Password -->
            <div class="form-group">
                <label for="password">New Password <span class="required">*</span></label>
                <div style="position: relative;">
                    <input id="password" type="password" name="password" 
                           placeholder="Enter new password" required>
                    {{-- <button type="button" class="password-toggle" id="togglePassword">
                        👁️
                    </button> --}}
                </div>
                
                <!-- Password Requirements -->
                <div class="password-requirements" id="password-requirements">
                    <div id="length" class="requirement">● Minimum 9 characters</div>
                    <div id="uppercase" class="requirement">● At least 1 uppercase letter</div>
                    <div id="special" class="requirement">● At least 1 special character (@, #, $, !, %, etc)</div>
                    <div id="numbers" class="requirement">● At least 2 numbers</div>
                </div>
                
                @error('password')
                    <div class="error-message">{{ $message }}</div>
                @else
                    <div class="error-message" id="password_error"></div>
                @enderror
            </div>

            <!-- Confirm Password -->
            <div class="form-group">
                <label for="password_confirmation">Confirm New Password <span class="required">*</span></label>
                <div style="position: relative;">
                    <input id="password_confirmation" type="password" name="password_confirmation" 
                           placeholder="Confirm your new password" required>
                    {{-- <button type="button" class="password-toggle" id="togglePasswordConfirm">
                        👁️
                    </button> --}}
                </div>
                @error('password_confirmation')
                    <div class="error-message">{{ $message }}</div>
                @else
                    <div class="error-message" id="password_confirmation_error"></div>
                @enderror
            </div>

            <button type="submit" class="btn-submit" id="submitBtn">
                <span id="buttonText">Update Password</span>
                <span id="buttonLoader" style="display: none;">Updating...</span>
            </button>
        </form>

        <div class="back-link">
            <a href="{{ route('login') }}">← Back to Login</a>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('resetPasswordForm');
    const submitBtn = document.getElementById('submitBtn');
    const passwordInput = document.getElementById('password');
    const passwordConfirmInput = document.getElementById('password_confirmation');
    const emailInput = document.getElementById('email');
    
    // Error elements
    const emailError = document.getElementById('email_error');
    const passwordError = document.getElementById('password_error');
    const confirmPasswordError = document.getElementById('password_confirmation_error');
    
    // Password requirement elements
    const requirements = {
        length: document.getElementById('length'),
        uppercase: document.getElementById('uppercase'),
        special: document.getElementById('special'),
        numbers: document.getElementById('numbers')
    };

    // Regex patterns
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const uppercaseRegex = /[A-Z]/;
    const specialCharRegex = /[!@#$%^&*(),.?":{}|<>]/;
    const numbersRegex = /\d/g;

    // Remove password toggle functionality since buttons are commented out
    // const togglePassword = document.getElementById('togglePassword');
    // const togglePasswordConfirm = document.getElementById('togglePasswordConfirm');

    // Email validation
    function validateEmail() {
        const email = emailInput.value.trim();
        
        if (!email) {
            emailError.textContent = "Email is required";
            emailInput.classList.add('error');
            emailInput.classList.remove('success');
            return false;
        }
        
        if (!emailRegex.test(email)) {
            emailError.textContent = "Please enter a valid email address";
            emailInput.classList.add('error');
            emailInput.classList.remove('success');
            return false;
        }
        
        emailError.textContent = "";
        emailInput.classList.remove('error');
        emailInput.classList.add('success');
        return true;
    }

    // Password validation
    function validatePassword() {
        const password = passwordInput.value;
        let isValid = true;

        function checkRequirement(condition, element) {
            if (condition) {
                element.style.color = "#4BB543";
                element.classList.add('valid');
                element.classList.remove('invalid');
            } else {
                element.style.color = "#ff3860";
                element.classList.add('invalid');
                element.classList.remove('valid');
                isValid = false;
            }
        }

        checkRequirement(password.length >= 9, requirements.length);
        checkRequirement(uppercaseRegex.test(password), requirements.uppercase);
        checkRequirement(specialCharRegex.test(password), requirements.special);
        checkRequirement((password.match(numbersRegex) || []).length >= 2, requirements.numbers);

        if (isValid) {
            passwordError.textContent = "";
            passwordInput.classList.remove('error');
            passwordInput.classList.add('success');
        } else {
            passwordError.textContent = "Password does not meet all requirements";
            passwordInput.classList.add('error');
            passwordInput.classList.remove('success');
        }

        return isValid;
    }

    // Confirm password validation
    function validateConfirmPassword() {
        const password = passwordInput.value;
        const confirmPassword = passwordConfirmInput.value;
        
        if (!confirmPassword) {
            confirmPasswordError.textContent = "Please confirm your password";
            passwordConfirmInput.classList.add('error');
            passwordConfirmInput.classList.remove('success');
            return false;
        }
        
        const isValid = confirmPassword === password;
        
        if (isValid) {
            confirmPasswordError.textContent = "";
            passwordConfirmInput.classList.remove('error');
            passwordConfirmInput.classList.add('success');
        } else {
            confirmPasswordError.textContent = "Passwords do not match";
            passwordConfirmInput.classList.add('error');
            passwordConfirmInput.classList.remove('success');
        }
        
        return isValid;
    }

    // Check overall form validity and update button state
    function checkFormValidity() {
        const isEmailValid = validateEmail();
        const isPasswordValid = validatePassword();
        const isConfirmPasswordValid = validateConfirmPassword();
        const isValid = isEmailValid && isPasswordValid && isConfirmPasswordValid;
        
        if (isValid) {
            submitBtn.classList.add('valid');
            submitBtn.style.backgroundColor = "#661414";
            submitBtn.style.color = "white";
            submitBtn.style.cursor = "pointer";
            submitBtn.disabled = false;
        } else {
            submitBtn.classList.remove('valid');
            submitBtn.style.backgroundColor = "#e6e6e6";
            submitBtn.style.color = "#999";
            submitBtn.style.cursor = "not-allowed";
            submitBtn.disabled = true;
        }
        
        return isValid;
    }

    // Email checking functionality - Fixed CSRF token handling
    let emailCheckTimeout;
    
    function checkEmailExists() {
        const email = emailInput.value.trim();
        
        if (!validateEmail() || !email) return;
        
        clearTimeout(emailCheckTimeout);
        emailCheckTimeout = setTimeout(async () => {
            try {
                emailError.textContent = "Checking email...";
                emailError.style.color = "#666";
                
                // Get CSRF token from meta tag
                const csrfToken = document.querySelector('meta[name="csrf-token"]');
                if (!csrfToken) {
                    console.error("CSRF token not found");
                    emailError.textContent = "";
                    return;
                }

                const response = await fetch(`/check-email?email=${encodeURIComponent(email)}`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken.getAttribute('content')
                    }
                });

                if (response.ok) {
                    const data = await response.json();
                    
                    if (data.exists) {
                        emailError.textContent = "Email found - you can reset password";
                        emailError.style.color = "#4BB543";
                        emailInput.classList.remove('error');
                        emailInput.classList.add('success');
                    } else {
                        emailError.textContent = "Email not found in our system";
                        emailError.style.color = "#ff3860";
                        emailInput.classList.add('error');
                        emailInput.classList.remove('success');
                    }
                } else {
                    console.error("Server responded with error:", response.status);
                    emailError.textContent = "";
                }
            } catch (error) {
                console.error("Error checking email:", error);
                emailError.textContent = "";
            }
        }, 500);
    }

    // Event listeners
    emailInput.addEventListener('input', function() {
        validateEmail();
        checkFormValidity();
    });
    
    emailInput.addEventListener('blur', function() {
        if (this.value.trim()) {
            checkEmailExists();
        }
    });
    
    passwordInput.addEventListener('input', function() {
        validatePassword();
        if (passwordConfirmInput.value) {
            validateConfirmPassword();
        }
        checkFormValidity();
    });
    
    passwordConfirmInput.addEventListener('input', function() {
        validateConfirmPassword();
        checkFormValidity();
    });

    // Form submission
    form.addEventListener('submit', function(e) {
        console.log("Form submitted"); // Debug log
        
        if (!checkFormValidity()) {
            e.preventDefault();
            console.log("Form validation failed"); // Debug log
            
            const firstErrorField = document.querySelector('.error');
            if (firstErrorField) {
                firstErrorField.scrollIntoView({ 
                    behavior: 'smooth', 
                    block: 'center' 
                });
                firstErrorField.focus();
            }
            
            return false;
        } else {
            console.log("Form validation passed"); // Debug log
            
            // Loading state
            submitBtn.disabled = true;
            document.getElementById('buttonText').style.display = 'none';
            document.getElementById('buttonLoader').style.display = 'inline-block';
            
            // Don't reset the button state too quickly - let the form submit
            // The page will redirect anyway if successful
        }
    });

    // Initialize form state
    checkFormValidity();
});
</script>



@endsection