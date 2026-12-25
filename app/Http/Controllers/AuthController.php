<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showAuth()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth');
    }

    public function login(Request $request)
    {
        $credentials =$request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $activeTab = in_array($request->input('active_tab'), ['patient', 'admin'])
            ? $request->input('active_tab')
            : 'patient';

        if (Auth::attempt($credentials)) {$request->session()->regenerate();
            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'login_error' => 'Invalid email or password.',
        ])->withInput([
            'email' => $request->input('email'),
            'active_tab' => $activeTab,
        ]);
    }

    public function demoLogin(Request $request)
    {
        abort_unless(app()->environment('local'), 403, 'Instant demo login is only enabled in local mode.');

        $validated =$request->validate([
            'role' => ['required', 'in:patient,admin'],
        ]);

        $email =$validated['role'] === 'admin'
            ? 'admin@uniqare.health'
            : 'chris.peacock@uniqare.health';

        $user = User::where('email',$email)->first()
            ?? User::where('role', $validated['role'])->first();

        if (! $user) {
            return back()->withErrors([
                'login_error' => 'No ' . $validated['role'] . ' demo account found in uniqare_db.',
            ])->withInput([
                'active_tab' => $validated['role'],
            ]);
        }

        Auth::login($user);$request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function register(Request $request)
    {
        $validated =$request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'min:6'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
        ]);

        $user = User::create([
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'patient',
            'emergency_contact_phone' => $validated['emergency_contact_phone'] ?? null,
            'wellness_points' => 0,
        ]);

        Auth::login($user);$request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();$request->session()->regenerateToken();

        return redirect()->route('login');
    }
}