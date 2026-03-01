<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules;
use Illuminate\Auth\Events\PasswordReset;

class PasswordResetController extends Controller
{
    /**
     * Display the password reset form.
     */
    public function showResetForm()
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle direct password reset (without token).
     */
    public function updatePasswordDirect(Request $request)
    {
        try {
            // Custom validation rules matching your frontend requirements
            $validator = Validator::make($request->all(), [
                'email' => [
                    'required',
                    'email',
                    'exists:users,email'
                ],
                'password' => [
                    'required',
                    'confirmed',
                    'min:9',
                    'regex:/^(?=.*[A-Z])(?=.*[!@#$%^&*(),.?":{}|<>])(?=.*\d.*\d).*$/'
                ],
            ], [
                'email.exists' => 'Email not found in our system',
                'password.regex' => 'Password must contain at least 1 uppercase letter, 1 special character, and 2 numbers',
                'password.min' => 'Password must be at least 9 characters long',
                'password.confirmed' => 'Passwords do not match'
            ]);

            if ($validator->fails()) {
                return redirect()->back()
                    ->withErrors($validator)
                    ->withInput($request->except('password', 'password_confirmation'));
            }

            // Find the user
            $user = User::where('email', $request->email)->first();

            if (!$user) {
                return redirect()->back()
                    ->withErrors(['email' => 'Email not found in our system'])
                    ->withInput($request->except('password', 'password_confirmation'));
            }

            // Update the password
            $user->update([
                'password' => Hash::make($request->password)
            ]);

            // Fire password reset event
            event(new PasswordReset($user));

            Log::info('Password reset successful for user: ' . $user->email);

            return redirect()->route('login')
                ->with('status', 'Password has been reset successfully! You can now login with your new password.');

        } catch (\Exception $e) {
            Log::error('Password reset error: ' . $e->getMessage());
            
            return redirect()->back()
                ->with('error', 'An error occurred while resetting your password. Please try again.')
                ->withInput($request->except('password', 'password_confirmation'));
        }
    }

    /**
     * Send password reset link via email (traditional method).
     */
    public function sendResetLinkEmail(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email|exists:users,email'
            ], [
                'email.exists' => 'Email not found in our system'
            ]);

            // Send the password reset link
            $status = Password::sendResetLink(
                $request->only('email')
            );

            if ($status === Password::RESET_LINK_SENT) {
                return redirect()->back()
                    ->with('status', 'Password reset link has been sent to your email address.');
            }

            return redirect()->back()
                ->withErrors(['email' => 'Unable to send password reset link. Please try again.']);

        } catch (\Exception $e) {
            Log::error('Password reset link error: ' . $e->getMessage());
            
            return redirect()->back()
                ->with('error', 'An error occurred while sending the reset link. Please try again.');
        }
    }

    /**
     * Handle password reset with token (traditional method).
     */
    public function resetWithToken(Request $request)
    {
        try {
            $request->validate([
                'token' => 'required',
                'email' => 'required|email',
                'password' => [
                    'required',
                    'confirmed',
                    'min:9',
                    'regex:/^(?=.*[A-Z])(?=.*[!@#$%^&*(),.?":{}|<>])(?=.*\d.*\d).*$/'
                ],
            ], [
                'password.regex' => 'Password must contain at least 1 uppercase letter, 1 special character, and 2 numbers',
                'password.min' => 'Password must be at least 9 characters long',
                'password.confirmed' => 'Passwords do not match'
            ]);

            // Attempt to reset the password
            $status = Password::reset(
                $request->only('email', 'password', 'password_confirmation', 'token'),
                function ($user, $password) {
                    $user->forceFill([
                        'password' => Hash::make($password)
                    ])->save();

                    event(new PasswordReset($user));
                }
            );

            if ($status === Password::PASSWORD_RESET) {
                return redirect()->route('login')
                    ->with('status', 'Password has been reset successfully!');
            }

            return redirect()->back()
                ->withErrors(['email' => __($status)]);

        } catch (\Exception $e) {
            Log::error('Token password reset error: ' . $e->getMessage());
            
            return redirect()->back()
                ->with('error', 'An error occurred while resetting your password. Please try again.');
        }
    }

    /**
     * Check if email exists (for AJAX validation).
     */
    public function checkEmail(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Invalid email format',
                    'details' => $validator->errors()
                ], 422);
            }

            $exists = User::where('email', $request->email)->exists();

            return response()->json([
                'exists' => $exists,
                'message' => $exists ? 'Email found - you can reset password' : 'Email not found in our system'
            ]);

        } catch (\Exception $e) {
            Log::error('Email check error: ' . $e->getMessage());
            
            return response()->json([
                'error' => 'Server error occurred',
                'message' => 'Unable to check email availability'
            ], 500);
        }
    }

    /**
     * Validate password strength (for AJAX validation).
     */
    public function validatePassword(Request $request)
    {
        try {
            $password = $request->input('password');
            
            $requirements = [
                'length' => strlen($password) >= 9,
                'uppercase' => preg_match('/[A-Z]/', $password),
                'special' => preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password),
                'numbers' => preg_match_all('/\d/', $password) >= 2
            ];

            $isValid = array_reduce($requirements, function($carry, $item) {
                return $carry && $item;
            }, true);

            return response()->json([
                'valid' => $isValid,
                'requirements' => $requirements,
                'message' => $isValid ? 'Password meets all requirements' : 'Password does not meet all requirements'
            ]);

        } catch (\Exception $e) {
            Log::error('Password validation error: ' . $e->getMessage());
            
            return response()->json([
                'error' => 'Server error occurred',
                'message' => 'Unable to validate password'
            ], 500);
        }
    }
}