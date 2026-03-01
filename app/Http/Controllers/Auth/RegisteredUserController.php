<?php

// namespace App\Http\Controllers\Auth;

// use App\Http\Controllers\Controller;
// use App\Models\User;
// use Illuminate\Auth\Events\Registered;
// use Illuminate\Http\RedirectResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Auth;
// use Illuminate\Support\Facades\Hash;
// use Illuminate\Validation\Rules;
// use Illuminate\View\View;
// use Illuminate\Support\Facades\Log;

// class RegisteredUserController extends Controller
// {
//     /**
//      * Display the registration view.
//      */
//     public function create(): View
//     {
//         return view('auth.register');
//     }

//     public function register(Request $request)
//     {
//         $request->validate([
//             'email' => 'required|email|unique:users,email',
//             'password' => 'required|min:8|confirmed',
//             'first_name' => 'required|string|max:255',
//             'last_name' => 'required|string|max:255',
//             'phone_number' => 'required|string|max:15',
//             'company_name' => 'required|string|max:255',
//             'role' => 'required|string!max:255',
//         ]);
//         $fullPhoneNumber = $request->country_code . $request->phone_number;
//         User::create([
//             'email' => $request->email,
//             'password' => bcrypt($request->password),
//             'first_name' => $request->first_name,
//             'last_name' => $request->last_name,
//             'phone_number' => $request->phone_number,
//             'company_name' => $request->company_name,
//         ]);

//         return redirect()->route('profile.profileform')->with('success', 'Registration successful!');
//     }
//     public function checkEmail(Request $request)
//     {
//         $request->validate([
//             'email' => 'required|email'
//         ]);
    
//         $exists = User::where('email', $request->email)->exists();
    
//         return response()->json(['exists' => $exists]);
//     }

//     /**
//      * Handle an incoming registration request.
//      *
//      * @throws \Illuminate\Validation\ValidationException
//      */
//     public function store(Request $request): RedirectResponse
//     {
//         try{
//             $request->validate([
//                 'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
//                 'password' => ['required', 'confirmed', Rules\Password::defaults()],
//             ]);

//             $user = User::create([
//                 'email' => $request->email,
//                 'password' => Hash::make($request->password),
//             ]);

//             event(new Registered($user));

//             Auth::login($user);

//             return redirect(route('profile.profileform', absolute: false))-> with('status', 'Registration successful! ');
//         }catch(\Exception $e){
//             Log::error('Registration error: ' . $e->getMessage());
//             return redirect()->back()->withErrors([
//                 'email' => 'Registration failed. Please try again.',
//             ]);
//         }
//     }

// }


namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Illuminate\Support\Facades\Log;
use App\Services\AuditService;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle the registration request.
     */
    public function register(Request $request)
    {
        $request->validate([
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'phone_number' => 'required|string|max:15',
            'company_name' => 'required|string|max:255',
            'roles' => 'required|string|max:255',
            'country_code' => 'required|string|max:5',
        ]);

        // Combine country code and phone number
        $fullPhoneNumber = $request->country_code . $request->phone_number;

        // Create the user
        $user = User::create([
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'phone_number' => $fullPhoneNumber,
            'company_name' => $request->company_name,
            'roles' => $request->roles,
        ]);

        // Trigger the registered event
        event(new Registered($user));
        AuditService::log(
            "New user registered: " . ($user->first_name . ' ' . $user->last_name) . " ({$user->email})",
            'User Management', // Module will now show up!
            $user->id,
            [
                'registration_time' => now()->format('Y-m-d H:i:s'),
                'company_name' => $user->company_name,
                'role' => $user->roles,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'phone_number' => $user->phone_number
            ]
        );
        // Log the user in
        Auth::login($user);

        return redirect()->route('dashboard')->with('success', 'Registration successful!');
    }

    /**
     * Check if an email is already registered.
     */
    public function checkEmail(Request $request)
    {
        try {
            // Validate the request
            $validated = $request->validate([
                'email' => 'required|email'
            ]);

            // Check if email exists
            $exists = User::where('email', $validated['email'])->exists();

            return response()->json([
                'exists' => $exists,
                'message' => $exists ? 'Email already registered' : 'Email available'
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'error' => 'Invalid email format',
                'details' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            Log::error('Email check error: ' . $e->getMessage());
            
            return response()->json([
                'error' => 'Server error occurred',
                'message' => 'Unable to check email availability'
            ], 500);
        }
    }
}