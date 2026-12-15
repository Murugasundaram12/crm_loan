<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Services\AuditLogger;

class AuthController extends Controller
{
    public function login(Request $request){
        if ($request->isMethod('get')) {
            return view('auth_login');
        }

        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|min:8',
        ]);

        if ($validator->fails()) {
            return redirect('/')->withErrors($validator)->withInput();
        }

        $user = User::where('email', $request->email)->first();

        if ($user && Hash::check($request->password, $user->password)) {
            Auth::login($user);

            AuditLogger::log(
                event: 'login',
                module: 'Authentication',
                description: "User '{$user->name}' logged in successfully.",
                auditable: $user,
                userId: $user->id
            );

            return redirect('admin/dashboard')->with('success', 'Signed in successfully');
        }

        return redirect('/')->with('error', 'Invalid username and password')->withInput();
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            $logoutCheck = $user->canLogout();
            if (!$logoutCheck['allowed']) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'status'          => false,
                        'message'         => $logoutCheck['message'],
                        'completed_calls' => $logoutCheck['completed'],
                        'required_calls'  => $logoutCheck['required'],
                        'remaining_calls' => $logoutCheck['remaining'],
                    ], 422);
                }

                session()->flash('error', $logoutCheck['message']);
                return redirect()->back();
            }

            AuditLogger::log(
                event: 'logout',
                module: 'Authentication',
                description: "User '{$user->name}' logged out.",
                auditable: $user,
                userId: $user->id
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
