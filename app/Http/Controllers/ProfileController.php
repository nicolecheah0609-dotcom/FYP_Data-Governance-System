<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;

use App\Services\AuditService; // Add this if you want audit logging

class ProfileController extends Controller
{
    /**
     * Display the user's profile.
     */
    public function show()
    {
        return view('profile.profileform');
    }

    /**
     * Show the form for editing the profile.
     */
    public function edit()
    {
        return view('profile.edit');
    }

    /**
     * Update the user's profile information.
     */
    public function update(Request $request)
    {
        try {
            $user = Auth::user();
            
            // Store original values for audit logging
            $originalValues = [
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'phone_number' => $user->phone_number,
                'company_name' => $user->company_name,
                'roles' => $user->roles,
            ];

            // Validate the request
            $validated = $request->validate([
                'first_name' => ['required', 'string', 'max:255'],
                'last_name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
                'phone_number' => ['required', 'string', 'max:15'],
                'country_code' => ['required', 'string', 'max:5'],
                'company_name' => ['required', 'string', 'max:255'],
                'roles' => ['required', 'string', 'max:255'],
            ]);

            // Combine country code and phone number (matching your registration logic)
            $fullPhoneNumber = $validated['country_code'] . $validated['phone_number'];

            // Track what fields are being changed for audit logging
            $changedFields = [];
            
            if ($user->first_name !== $validated['first_name']) {
                $changedFields['first_name'] = [
                    'old' => $user->first_name,
                    'new' => $validated['first_name']
                ];
            }
            
            if ($user->last_name !== $validated['last_name']) {
                $changedFields['last_name'] = [
                    'old' => $user->last_name,
                    'new' => $validated['last_name']
                ];
            }
            
            if ($user->email !== $validated['email']) {
                $changedFields['email'] = [
                    'old' => $user->email,
                    'new' => $validated['email']
                ];
            }
            
            if ($user->phone_number !== $fullPhoneNumber) {
                $changedFields['phone_number'] = [
                    'old' => $user->phone_number,
                    'new' => $fullPhoneNumber
                ];
            }
            
            if ($user->company_name !== $validated['company_name']) {
                $changedFields['company_name'] = [
                    'old' => $user->company_name,
                    'new' => $validated['company_name']
                ];
            }
            
            if ($user->roles !== $validated['roles']) {
                $changedFields['roles'] = [
                    'old' => $user->roles,
                    'new' => $validated['roles']
                ];
            }

            // Update the user record
            $user->update([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $validated['email'],
                'phone_number' => $fullPhoneNumber,
                'company_name' => $validated['company_name'],
                'roles' => $validated['roles'],
            ]);

            Log::info('User profile updated successfully', [
                'user_id' => $user->id,
                'changed_fields' => array_keys($changedFields)
            ]);

            // Audit logging (optional - uncomment if you have AuditService)
            /*
            AuditService::log(
                "Updated profile information", 
                'User Profile', 
                $user->id, 
                [
                    'user_id' => $user->id,
                    'user_name' => $user->first_name . ' ' . $user->last_name,
                    'user_email' => $user->email,
                    'changed_fields' => $changedFields,
                    'fields_modified_count' => count($changedFields),
                    'original_values' => $originalValues,
                    'updated_at' => now(),
                    'has_changes' => !empty($changedFields)
                ]
            );
            */

            return redirect()->route('profile.show')->with('success', 'Profile updated successfully!');
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::warning('Profile update validation failed', [
                'user_id' => Auth::id(),
                'errors' => $e->errors()
            ]);
            
            return back()->withInput()->withErrors($e->errors());
            
        } catch (\Exception $e) {
            Log::error('Error updating user profile', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return back()->withInput()->with('error', 'Error updating profile: ' . $e->getMessage());
        }
    }

    /**
     * Show the form for changing password.
     */
    public function editPassword()
    {
        return view('profile.change-password');
    }

    /**
     * Update the user's password.
     */
    public function updatePassword(Request $request)
    {
        try {
            $validated = $request->validate([
                'current_password' => ['required'],
                'password' => ['required', 'min:9', 'confirmed'],
            ]);

            $user = Auth::user();

            // Check if current password is correct
            if (!Hash::check($validated['current_password'], (string) $user->password)) {
                return back()->withErrors([
                    'current_password' => 'The current password is incorrect.'
                ]);
            }

            // Update password
            $user->update([
                'password' => Hash::make($validated['password'])
            ]);

            Log::info('User password updated successfully', [
                'user_id' => $user->id,
                'user_email' => $user->email
            ]);

            // Audit logging for password change (optional)
            /*
            AuditService::log(
                "Changed password", 
                'User Security', 
                $user->id, 
                [
                    'user_id' => $user->id,
                    'user_email' => $user->email,
                    'action' => 'password_change',
                    'changed_at' => now()
                ]
            );
            */

            return redirect()->route('profile.show')->with('success', 'Password updated successfully!');
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
            
        } catch (\Exception $e) {
            Log::error('Error updating user password', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            
            return back()->with('error', 'Error updating password. Please try again.');
        }
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request)
    {
        try {
            $request->validate([
                'password' => ['required'],
            ]);

            $user = Auth::user();

            if (!Hash::check($request->password, (string) $user->password)) {
                return back()->withErrors([
                    'password' => 'The password is incorrect.'
                ]);
            }

            // Store user info for audit log before deletion
            $userInfo = [
                'user_id' => $user->id,
                'name' => $user->first_name . ' ' . $user->last_name,
                'email' => $user->email,
                'company' => $user->company_name,
                'role' => $user->roles,
                'deleted_at' => now()
            ];

            Log::info('User account deleted', $userInfo);

            // Audit logging for account deletion (optional)
            /*
            AuditService::log(
                "Account deleted", 
                'User Account', 
                $user->id, 
                $userInfo
            );
            */

            Auth::logout();

            $user->delete();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/')->with('success', 'Your account has been deleted successfully.');
            
        } catch (\Exception $e) {
            Log::error('Error deleting user account', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            
            return back()->with('error', 'Error deleting account. Please try again.');
        }
    }
}