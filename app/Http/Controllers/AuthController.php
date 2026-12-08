<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use App\Models\User;
use App\Models\ActivityLog;

class AuthController extends Controller
{
    // ======================================================
    // LOGIN
    // ======================================================

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|max:255',
            'password' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $loginId = trim($request->email);

        // First check email (Leader/Admin)
        $user = User::where('email', $loginId)->first();

        // If no email match, check employee code
        if (!$user) {
            $user = User::whereHas('employee', function ($query) use ($loginId) {
                $query->where('employee_code', $loginId);
            })->first();
        }

        // Verify credentials
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email / employee code or password',
            ], 401);
        }

        // Allow only supported roles
        $allowedRoles = ['leader', 'admin', 'employee', 'boss']; // <-- ADDED 'boss'

        if (!in_array($user->role, $allowedRoles, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Your account does not have access.',
            ], 403);
        }

        // Generate Sanctum token
        $token = $user->createToken('auth-token')->plainTextToken;

        // Get employee code when applicable
        $employeeCode = null;

        if ($user->role === 'employee') {
            $employeeCode = $user->employee?->employee_code;
        }

        // Log the activity
        ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'Logged In',
            'description' => ucfirst($user->role) . ' logged into the portal.',
            'ip_address' => $request->ip(),
        ]);

        // Login successful
        return response()->json([
            'success' => true,
            'message' => 'Login successful',

            'token' => $token,

            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'employee_code' => $employeeCode,
                'phone' => $user->phone,
                'address' => $user->address,
                'profile' => $user->profile
                    ? url('storage/' . $user->profile)
                    : null,
                'role' => $user->role,
                'preferences' => $user->preferences,
            ],
        ], 200);
    }


    // ======================================================
    // LOGOUT
    // ======================================================

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout successful',
        ], 200);
    }

    // ======================================================
    // UPDATE PROFILE (ADMIN)
    // ======================================================

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => 'sometimes|nullable|string|min:8',
        ]);

        if (isset($validated['name'])) {
            $user->name = $validated['name'];
        }
        if (isset($validated['email'])) {
            $user->email = $validated['email'];
        }

        if (!empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();

        $actionText = "Updated Admin Profile";
        if (!empty($validated['password'])) {
            $actionText = "Changed Password";
        }

        ActivityLog::create([
            'user_id' => $user->id,
            'action' => $actionText,
            'description' => "Admin updated their account credentials.",
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'data' => $user
        ]);
    }

    // ======================================================
    // UPDATE PREFERENCES (NEW)
    // ======================================================

    public function updatePreferences(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'emailNotifications' => 'required|boolean',
            'systemAlerts' => 'required|boolean',
            'theme' => 'required|string|in:light,dark',
        ]);

        // Save the JSON preferences
        $user->preferences = $validated;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Settings saved successfully.',
            'data' => $user->preferences
        ]);
    }
}
