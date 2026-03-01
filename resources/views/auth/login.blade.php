@extends('layouts.guest')

@section('content')
<div ids="container" style=" background-color: white;border-radius: 24px;padding: 40px;width: 500px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); text-align: center;">
    <div class="title">Login Page</div>
    <div class="icon" 
        style="width: 100px;             
            height: 100px;             
            background-color: transparent;             
            border-radius: 8px;             
            margin: 0 auto 20px;             
            display: flex;             
            align-items: center;             
            justify-content: center;">
        <img src="{{ asset('images/logo.png') }}" alt="Company Logo" 
            style="max-width: 100%; max-height: 100%; object-fit: contain;">
    </div> 

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Error messages section at the top of the form -->
        @if ($errors->any())
            <div class="error-container" style="background-color: #ffebee; border: 1px solid #f44336; border-radius: 4px; padding: 10px; margin-bottom: 20px; text-align: left;">
                @foreach ($errors->all() as $error)
                    <div class="text-danger" style="color: #f44336; font-size: 14px;">{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="example@gmail.com" required value="{{ old('email') }}">
        </div>
        
        <div class="form-group">
            <label for="password">Password</label>
            <div class="password-container">
                <input type="password" id="password" name="password" placeholder="Password" required>
            </div>
        </div>


        <button type="submit" id="login-btn" style="background-color: #e6e6e6;color: #333;border: none;border-radius: 20px;padding: 12px;width: 100%;font-size: 16px;cursor: pointer;margin-top: 10px;margin-bottom: 10px;">Login</button>
        {{-- <button type="button" id="register-btn" style=" background-color: #e6e6e6;color: #661414;border: none;border-radius: 20px;padding: 12px;width: 100%;font-size: 16px;cursor: pointer;"
                onclick="location.href='{{ route('register') }}'">Register account</button> --}}
        <div class="sign up">
            <a href="{{ route('register') }}"
               style="text-decoration: underline; 
                    color: #050404; 
                    transition: color 0.3s ease, text-decoration 0.3s ease;
                    display: inline-block;
                    padding: 4px 8px;
                    border-radius: 4px;"
            onmouseover="this.style.color='#661414'; this.style.backgroundColor='#f8f8f8';" 
            onmouseout="this.style.color='#050404'; this.style.backgroundColor='transparent';">Don't have an account? Sign Up here.</a>
        </div>         
        <div class="forgot-password">
            <a href="{{ route('password.request') }}"
                style="text-decoration: underline; 
                    color: #050404; 
                    transition: color 0.3s ease, text-decoration 0.3s ease;
                    display: inline-block;
                    padding: 4px 8px;
                    border-radius: 4px;"
                onmouseover="this.style.color='#661414'; this.style.backgroundColor='#f8f8f8';" 
                onmouseout="this.style.color='#050404'; this.style.backgroundColor='transparent';">Forgot password?</a>
        </div> 
    </form>
</div>

<script>
     // On page load, set email input from localStorage if available
    document.addEventListener('DOMContentLoaded', function() {
        const emailInput = document.getElementById('email');
        if (localStorage.getItem('savedEmail')) {
            emailInput.value = localStorage.getItem('savedEmail');
        }

        // Save email to localStorage on form submit
        const form = emailInput.closest('form');
        form.addEventListener('submit', function() {
            localStorage.setItem('savedEmail', emailInput.value);
        });
});
</script>
@endsection