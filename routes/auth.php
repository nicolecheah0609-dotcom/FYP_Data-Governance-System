<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request; 
use App\Services\AuditService;

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');

    Route::post('register', [RegisteredUserController::class, 'register']);

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

        // Fix the login route audit logging:
    
    Route::post('/login', function (Request $request) {
        try {
            $credentials = $request->validate([
                'email' => 'required|email',
                'password' => 'required',
            ]);
    
            if (Auth::attempt($credentials, $request->boolean('remember'))) {
                $request->session()->regenerate();
                $user = Auth::user();
    
                // FIXED: Add proper module name
                AuditService::log(
                    "User logged in: " . ($user->first_name . ' ' . $user->last_name) . " ({$user->email})",
                    'Authentication', // This is the module - make sure it's not empty
                    $user->id,
                    [
                        'login_time' => now()->format('Y-m-d H:i:s'),
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                        'company' => $user->company_name ?? 'Unknown',
                        'user_role' => $user->roles ?? 'Unknown'
                    ]
                );
    
                return redirect()->intended('dashboard');
            }
    
            // FIXED: Failed login attempt
            AuditService::log(
                "Failed login attempt for email: {$request->email}",
                'Authentication', // Make sure module is specified
                null,
                [
                    'attempted_email' => $request->email,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'timestamp' => now()->format('Y-m-d H:i:s'),
                    'failure_reason' => 'Invalid credentials'
                ]
            );
    
            return back()->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ])->onlyInput('email');
    
        } catch (\Exception $e) {
            Log::error('Login error: ' . $e->getMessage());
            
            // FIXED: Error audit log
            // AuditService::log(
            //     "Login system error for email: " . ($request->email ?? 'unknown'),
            //     'Authentication', // Make sure module is specified
            //     null,
            //     [
            //         'error' => $e->getMessage(),
            //         'ip_address' => $request->ip(),
            //         'timestamp' => now()->format('Y-m-d H:i:s')
            //     ]
            // );
            
            return back()->with('error', 'Login failed. Please try again.');
        }
    });
    
    Route::get('/forgot-password', [PasswordResetController::class, 'showResetForm'])->name('password.request');
    Route::post('/password/update-direct', [PasswordResetController::class, 'updatePasswordDirect'])->name('password.update.direct');
    Route::post('/password/email', [PasswordResetController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::post('/password/reset', [PasswordResetController::class, 'resetWithToken'])->name('password.update');

    // AJAX validation routes
    Route::get('/check-email', [PasswordResetController::class, 'checkEmail'])->name('check.email');
    Route::post('/validate-password', [PasswordResetController::class, 'validatePassword'])->name('validate.password');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});