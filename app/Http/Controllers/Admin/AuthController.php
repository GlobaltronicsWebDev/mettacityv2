<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            // Regenerate session ID to prevent session fixation attacks
            $request->session()->regenerate();
            
            // Store login time for session rotation
            $request->session()->put('last_activity', now());
            $request->session()->put('login_time', now());
            
            if (Auth::user()->is_admin) {
                // Secure redirect - only allow admin routes
                $intended = $request->session()->get('url.intended');

                if (is_string($intended)) {
                    $appHost = parse_url(config('app.url'), PHP_URL_HOST);
                    $intendedHost = parse_url($intended, PHP_URL_HOST);
                    $intendedPath = parse_url($intended, PHP_URL_PATH) ?? '';

                    $sameHost = $intendedHost === null || ($appHost && strcasecmp($intendedHost, $appHost) === 0);
                    if ($sameHost && str_starts_with($intendedPath, '/admin')) {
                        return redirect()->to($intended);
                    }
                }
                
                return redirect()->route('admin.dashboard');
            }
            
            Auth::logout();
            return back()->withErrors([
                'email' => 'You do not have admin access.',
            ])->onlyInput('email');
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        $userId = auth()->id();
        
        Auth::logout();
        
        // Invalidate the session
        $request->session()->invalidate();
        
        // Regenerate CSRF token
        $request->session()->regenerateToken();
        
        // Clear all session data
        $request->session()->flush();
        
        \Log::info('User logged out', ['user_id' => $userId]);
        
        return redirect('/');
    }
}
