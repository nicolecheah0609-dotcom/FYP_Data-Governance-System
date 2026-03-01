<?php

namespace App\Http\Controllers\Policy;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Policy;
use App\Models\Staff;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class StaffController extends Controller
{
    /**
     * Show form to add staff to a policy
     */
    public function add($policyId)
    {
        try {
            // Check if user is authenticated
            if (!Auth::check()) {
                return redirect()->route('login')->with('error', 'You must be logged in to add staff to a policy');
            }
            
            // Find the policy
            $policy = Auth::user()->policies()->findOrFail($policyId);
            
            // Get all available staff
            $allStaff = Staff::all();
            
            // Get IDs of staff already assigned to the policy
            $assignedStaffIds = $policy->staff->pluck('id')->toArray();
            
            // Filter out already assigned staff
            $availableStaff = $allStaff->whereNotIn('id', $assignedStaffIds);
            
            return view('policy_module.add_staff_to_policy', compact('policy', 'availableStaff'));
            
        } catch (\Exception $e) {
            Log::error('Error displaying add staff form: ' . $e->getMessage());
            
            return redirect()->route('policy_module.view_policy_detail', $policyId)
                ->with('error', 'Error loading staff form: ' . $e->getMessage());
        }
    }


/**
 * Store staff assignments to a policy
 */

public function store(Request $request, $policyId)
{
    try {
        // Check if user is authenticated
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'You must be logged in to add staff to a policy');
        }
        
        // Validate the request
        $validatedData = $request->validate([
            'new_staff_emails' => 'required|array',
            'new_staff_emails.*' => 'required|email',
            'new_positions' => 'required|array',
            'new_positions.*' => 'required|string',
            'new_tasks' => 'required|array',
            'new_tasks.*' => 'nullable|string',
        ]);
        
        // Find the policy
        $policy = Auth::user()->policies()->findOrFail($policyId);
        
        // Process each staff email
        $addedCount = 0;
        $errors = [];
        
        foreach ($validatedData['new_staff_emails'] as $index => $email) {
            // Find or create the staff record
            $staff = Staff::firstOrCreate(
                ['email' => $email],
                [
                    'email' => $email,  
                    'position' => $validatedData['new_positions'][$index],
                    'task' => $validatedData['new_tasks'][$index] ?? null,
                ]
            );
            
            // Check if staff is already assigned to this policy
            if (!$policy->staff->contains($staff->id)) {
                // Attach staff to policy with task
                $policy->staff()->attach($staff->id, [
                    'task' => $validatedData['new_tasks'][$index] ?? null,
                    'position' => $validatedData['new_positions'][$index] ?? null,
                    'email' => $email
                ]);
                $addedCount++;
            } else {
                $errors[] = "Staff with email {$email} is already assigned to this policy.";
            }
        }
        
        // Log the successful staff assignment
        Log::info("Added {$addedCount} staff to policy ID: {$policyId} by user ID: " . Auth::id());
        
        // Return with appropriate message
        if (count($errors) > 0) {
            return redirect()->route('policy_module.view_policy_detail', $policyId)
                ->with('warning', "Added {$addedCount} staff members. " . implode(' ', $errors));
        }
        
        return redirect()->route('policy_module.view_policy_detail', $policyId)
            ->with('success', "Successfully added {$addedCount} staff members to policy.");
            
    } catch (\Exception $e) {
        Log::error('Error assigning staff to policy: ' . $e->getMessage());
        
        return redirect()->back()->withInput()
            ->with('error', 'Error assigning staff to policy: ' . $e->getMessage());
    }
}

    /**
     * Show form to edit staff assignments for a policy
     */
    public function edit($policyId)
    {
        try {
            // Check if user is authenticated
            if (!Auth::check()) {
                return redirect()->route('login')->with('error', 'You must be logged in to edit staff assignments');
            }
            
            // Find the policy with staff relationships
            $policy = Auth::user()->policies()->with('staff')->findOrFail($policyId);
            
            // Get all available staff for adding new ones
            $allStaff = Staff::all();
            $assignedStaffIds = $policy->staff->pluck('id')->toArray();
            $availableStaff = $allStaff->whereNotIn('id', $assignedStaffIds);
            
            return view('policy_module.edit_policy_staff', compact('policy', 'availableStaff'));
            
        } catch (\Exception $e) {
            Log::error('Error displaying edit staff form: ' . $e->getMessage());
            
            return redirect()->route('policy_module.view_policy_detail', $policyId)
                ->with('error', 'Error loading staff edit form: ' . $e->getMessage());
        }
    }

    /**
     * Update staff assignments for a policy
     */
    public function update(Request $request, $policyId)
    {
        try {
            // Check if user is authenticated
            if (!Auth::check()) {
                return redirect()->route('login')->with('error', 'You must be logged in to update staff assignments');
            }
            
            // Validate the request
            $validatedData = $request->validate([
                'staff_ids' => 'array',
                'staff_ids.*' => 'exists:staff,id',
                'positions' => 'array',
                'positions.*' => 'nullable|string',
                'tasks' => 'array',
                'tasks.*' => 'nullable|string',
            ]);
            if (isset($validatedData['staff_ids'])) {
                foreach ($validatedData['staff_ids'] as $index => $staffId) {
                    // Get the staff record to access their email
                    $staff = Staff::find($staffId);
                    
                    $staffData[$staffId] = [
                        'task' => $validatedData['tasks'][$index] ?? null,
                        'position' => $validatedData['positions'][$index] ?? null, // Add position
                        'staff_email' => $staff ? $staff->email : null // Add staff email
                    ];
                }
            }
            // Find the policy
            $policy = Auth::user()->policies()->findOrFail($policyId);
            
            // Sync staff with tasks
            $staffData = [];
            
            if (isset($validatedData['staff_ids'])) {
                foreach ($validatedData['staff_ids'] as $index => $staffId) {
                    $staffData[$staffId] = [
                        'task' => $validatedData['tasks'][$index] ?? null,
                        'position' => $validatedData['positions'][$index] ?? null, // Add position
                        'staff_email' => Staff::find($staffId)->email // Add staff email
                    ];
                }
            }
            
            $policy->staff()->sync($staffData);
            
            // Log the successful staff update
            Log::info('Staff assignments updated for policy ID: ' . $policyId . ' by user ID: ' . Auth::id());
            
            return redirect()->route('policy_module.view_policy_detail', $policyId)
                ->with('success', 'Staff assignments updated successfully');
                
        } catch (\Exception $e) {
            Log::error('Error updating staff assignments: ' . $e->getMessage());
            
            return redirect()->back()->withInput()
                ->with('error', 'Error updating staff assignments: ' . $e->getMessage());
        }
    }

    /**
     * Remove a staff member from a policy
     */
    public function remove($policyId, $staffId)
    {
        try {
            // Check if user is authenticated
            if (!Auth::check()) {
                return redirect()->route('login')->with('error', 'You must be logged in to remove staff from a policy');
            }
            
            // Find the policy
            $policy = Auth::user()->policies()->findOrFail($policyId);
            
            // Detach the staff from the policy
            $policy->staff()->detach($staffId);
            
            // Log the successful staff removal
            Log::info('Staff ID: ' . $staffId . ' removed from policy ID: ' . $policyId . ' by user ID: ' . Auth::id());
            
            return redirect()->route('policy_module.view_policy_detail', $policyId)
                ->with('success', 'Staff removed from policy successfully');
                
        } catch (\Exception $e) {
            Log::error('Error removing staff from policy: ' . $e->getMessage());
            
            return redirect()->route('policy_module.view_policy_detail', $policyId)
                ->with('error', 'Error removing staff from policy: ' . $e->getMessage());
        }
    }

    /**
     * Get staff data for AJAX requests
     */
    public function getStaffJson()
    {
        try {
            if (!Auth::check()) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }
            
            $staff = Staff::select('id', 'name', 'position', 'email')->get();
            
            return response()->json(['staff' => $staff]);
        } catch (\Exception $e) {
            Log::error('Error fetching staff data: ' . $e->getMessage());
            return response()->json(['error' => 'Error fetching staff data'], 500);
        }
    }
}