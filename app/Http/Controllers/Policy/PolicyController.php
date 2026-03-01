<?php

namespace App\Http\Controllers\Policy;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Policy;
use Illuminate\Support\Facades\Auth;
use App\Models\Staff;
use Illuminate\Support\Facades\Log;
use App\Services\AuditService;
use App\Services\ViewTracker; 


class PolicyController extends Controller
{
    /**
     * Check if user can modify policies (admin and data_steward only)
     */
    private function canModifyPolicies()
    {
        $originalRole = Auth::user()->roles ?? 'data_analyst';
        $userRole = strtolower(str_replace(' ', '_', $originalRole));
        return in_array($userRole, ['admin', 'data_steward']);
    }

    /**
     * Display a listing of the policies for the logged-in user's company.
     */
    public function index()
    {
        try {
            if (!Auth::check()) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated',
                    'redirect' => route('login')
                ], 401);
            }

            $user = Auth::user();
            $userCompany = $user->company_name;

            // Get all policies from users in the same company
            $policies = Policy::whereHas('user', function($query) use ($userCompany) {
                $query->where('company_name', $userCompany);
            })->with('user')->get();

            // Calculate canModifyPolicies
            $canModifyPolicies = $this->canModifyPolicies();

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'policies' => $policies,
                    'canModifyPolicies' => $canModifyPolicies
                ]);
            }

            return view('policy_module.policy_list', compact('policies', 'canModifyPolicies'));
        } catch (\Exception $e) {
            Log::error('Error fetching policies: ' . $e->getMessage());

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error fetching policies',
                    'error' => $e->getMessage()
                ], 500);
            }

            return redirect()->back()->with('error', 'Error fetching policies. Please try again.');
        }
    }

    /**
     * Show the form for creating a new policy.
     */
    public function create()
    {
        try {
            if (!Auth::check()) {
                return redirect()->route('login');
            }

            // Check if user can modify policies
            if (!$this->canModifyPolicies()) {
                return redirect()->route('policy_module.policy_list')
                    ->with('error', 'Access Denied: You do not have permission to create policies. This feature is only available to Admins and Data Stewards.');
            }

            // Record activity for accessing create form
            ViewTracker::recordActivity([
                'description' => (Auth::user()->name ?? 'User') . ' accessed policy creation form',
                'type' => 'create',
                'timestamp' => time(),
                'user_id' => Auth::id(),
                'model_type' => 'Policy',
                'model_id' => null
            ]);

            return view('policy_module.add_policy_page');
        } catch (\Exception $e) {
            Log::error('Error displaying create policy form: ' . $e->getMessage());

            return redirect()->back()->with('error', 'Error loading form. Please try again.');
        }
    }

    /**
     * Store a newly created policy in storage for the logged-in user.
     */
    public function store(Request $request)
    {
        try {
            if (!Auth::check()) {
                return redirect()->route('login');
            }

            // Check if user can modify policies
            if (!$this->canModifyPolicies()) {
                return redirect()->route('policy_module.policy_list')
                    ->with('error', 'Access Denied: You do not have permission to create policies. This feature is only available to Admins and Data Stewards.');
            }

            $validatedData = $request->validate([
                'policy_name' => 'required|string|max:255',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'policy_type' => 'required|string',
                'policy_version' => 'required|string|max:255',
                'created_by' => 'required|string|max:255',
                'policy_description' => 'nullable|string',
            ]);

            $policy = new Policy([
                'policy_name' => $validatedData['policy_name'],
                'start_date' => $validatedData['start_date'],
                'end_date' => $validatedData['end_date'],
                'policy_type' => $validatedData['policy_type'],
                'policy_version' => $validatedData['policy_version'],
                'created_by' => $validatedData['created_by'],
                'policy_description' => $validatedData['policy_description'] ?? null,
                'user_id' => Auth::id(),
            ]);

            Auth::user()->policies()->save($policy);

            if ($request->has('staff_ids')) {
                $policy->staff()->attach($request->staff_ids);
            }
             
            // Record activity for creating policy
            ViewTracker::recordActivity([
                'description' => (Auth::user()->name ?? 'User') . ' created policy: ' . $policy->policy_name,
                'type' => 'create',
                'timestamp' => time(),
                'user_id' => Auth::id(),
                'model_type' => 'Policy',
                'model_id' => $policy->id
            ]);

            Log::info('Policy created successfully by user ID: ' . Auth::id());

            // Add audit log entry
            AuditService::log(
                "Created new policy: {$policy->policy_name}", 
                'Policy Management', 
                $policy->id, 
                [
                    'policy_type' => $policy->policy_type,
                    'policy_version' => $policy->policy_version,
                    'valid_period' => $policy->start_date . ' to ' . $policy->end_date,
                    'description' => $policy->policy_description,
                    'company' => Auth::user()->company_name
                ]
            );

            return redirect()->route('policy_module.policy_list')->with('success', 'Policy created successfully!');
        } catch (\Exception $e) {
            Log::error('Error creating policy: ' . $e->getMessage());

            return redirect()->back()->withInput()->with('error', 'Error creating policy. Please try again.');
        }
    }

    /**
     * Update the specified policy in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            if (!Auth::check()) {
                return redirect()->route('login');
            }

            // Check if user can modify policies
            if (!$this->canModifyPolicies()) {
                return redirect()->route('policy_module.view_policy_detail', $id)
                    ->with('error', 'Access Denied: You do not have permission to update policies. This feature is only available to Admins and Data Stewards.');
            }

            $validatedData = $request->validate([
                'policy_name' => 'required|string|max:255',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'policy_type' => 'required|string',
                'policy_version' => 'required|string|max:255',
                'created_by' => 'required|string|max:255',
                'policy_description' => 'nullable|string',
            ]);

            // Find policy by ID and check if it belongs to the same company
            $user = Auth::user();
            $policy = Policy::whereHas('user', function($query) use ($user) {
                $query->where('company_name', $user->company_name);
            })->findOrFail($id);

            // Store old values for audit log
            $oldValues = [
                'policy_name' => $policy->policy_name,
                'start_date' => $policy->start_date,
                'end_date' => $policy->end_date,
                'policy_type' => $policy->policy_type,
                'policy_version' => $policy->policy_version,
                'created_by' => $policy->created_by,
                'policy_description' => $policy->policy_description,
            ];

            $policy->update([
                'policy_name' => $validatedData['policy_name'],
                'start_date' => $validatedData['start_date'],
                'end_date' => $validatedData['end_date'],
                'policy_type' => $validatedData['policy_type'],
                'policy_version' => $validatedData['policy_version'],
                'created_by' => $validatedData['created_by'],
                'policy_description' => $validatedData['policy_description'],
            ]);


            // Record activity for updating policy
            ViewTracker::recordActivity([
                'description' => (Auth::user()->name ?? 'User') . ' updated policy: ' . $policy->policy_name,
                'type' => 'update',
                'timestamp' => time(),
                'user_id' => Auth::id(),
                'model_type' => 'Policy',
                'model_id' => $policy->id
            ]);

            // Prepare new values for audit log
            $newValues = [
                'policy_name' => $policy->policy_name,
                'start_date' => $policy->start_date,
                'end_date' => $policy->end_date,
                'policy_type' => $policy->policy_type,
                'policy_version' => $policy->policy_version,
                'created_by' => $policy->created_by,
                'policy_description' => $policy->policy_description,
            ];

            AuditService::log(
                "Updated policy: {$policy->policy_name}", 
                'Policy Management', 
                $policy->id, 
                [
                    'changes' => array_diff_assoc($newValues, $oldValues),
                    'policy_type' => $policy->policy_type,
                    'company' => $user->company_name
                ]
            );

            Log::info('Policy updated successfully by user ID: ' . Auth::id());

            return redirect()->route('policy_module.view_policy_detail', $id)->with('success', 'Policy updated successfully!');
        } catch (\Exception $e) {
            Log::error('Error updating policy: ' . $e->getMessage());

            return redirect()->back()->withInput()->with('error', 'Error updating policy. Please try again.');
        }
    }

    /**
     * Remove the specified policy from storage.
     */
    public function destroy($id)
    {
        try {
            if (!Auth::check()) {
                return redirect()->route('login')->with('error', 'You must be logged in to delete a policy');
            }

            // Check if user can modify policies
            if (!$this->canModifyPolicies()) {
                return redirect()->route('policy_module.policy_list')
                    ->with('error', 'Access Denied: You do not have permission to delete policies. This feature is only available to Admins and Data Stewards.');
            }

            // Find policy by ID and check if it belongs to the same company
            $user = Auth::user();
            $policy = Policy::whereHas('user', function($query) use ($user) {
                $query->where('company_name', $user->company_name);
            })->findOrFail($id);

            // Store policy details for audit log before deletion
            $policyDetails = [
                'policy_name' => $policy->policy_name,
                'policy_type' => $policy->policy_type,
                'policy_version' => $policy->policy_version,
                'created_by' => $policy->created_by,
                'company' => $user->company_name
            ];

            // Record activity for deleting policy
            ViewTracker::recordActivity([
                'description' => (Auth::user()->name ?? 'User') . ' deleted policy: ' . $policy->policy_name,
                'type' => 'delete',
                'timestamp' => time(),
                'user_id' => Auth::id(),
                'model_type' => 'Policy',
                'model_id' => $policy->id
            ]);

            $policy->delete();

            AuditService::log(
                "Deleted policy: {$policyDetails['policy_name']}", 
                'Policy Management', 
                $id, 
                $policyDetails
            );

            Log::info('Policy deleted successfully by user ID: ' . Auth::id());

            return redirect()->route('policy_module.policy_list')->with('success', 'Policy deleted successfully');
        } catch (\Exception $e) {
            Log::error('Error deleting policy: ' . $e->getMessage());

            return redirect()->route('policy_module.policy_list')->with('error', 'Error deleting policy. Please try again.');
        }
    }

    /**
     * Show the detailed view for a specific policy.
     */
    public function viewDetail($id)
    {
        try {
            if (!Auth::check()) {
                return redirect()->route('login')->with('error', 'You must be logged in to view policy details');
            }

            // Find policy by ID and check if it belongs to the same company
            $user = Auth::user();
            $policy = Policy::whereHas('user', function($query) use ($user) {
                $query->where('company_name', $user->company_name);
            })->findOrFail($id);

            // Record view for this specific policy
            // ViewTracker::recordView($policy);

            $owner = \App\Models\User::find($policy->user_id);
            $canModifyPolicies = $this->canModifyPolicies();

            if (method_exists($policy, 'staff')) {
                $policy->load('staff');
            }
            
            ViewTracker::recordView($policy);
            ViewTracker::recordActivity([
                'description' => (Auth::user()->name ?? 'User') . ' viewed policy: ' . $policy->policy_name,
                'type' => 'view',
                'timestamp' => time(),
                'user_id' => Auth::id(),
                'model_type' => 'Policy',
                'model_id' => $policy->id
            ]);

            return view('policy_module.view_policy_detail', compact('policy', 'owner', 'canModifyPolicies'));
        } catch (\Exception $e) {
            Log::error('Error viewing policy details: ' . $e->getMessage());

            return redirect()->route('policy_module.policy_list')->with('error', 'Error viewing policy details. Please try again.');
        }
    }
}