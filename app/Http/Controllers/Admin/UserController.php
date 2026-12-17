<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        // Check authorization
        if (!auth()->user()->is_super_admin) {
            abort(403, 'Unauthorized action.');
        }
        
        $users = User::orderBy('created_at', 'desc')->get();
        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        // Check authorization
        if (!auth()->user()->is_super_admin) {
            abort(403, 'Unauthorized action.');
        }
        
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        // Check authorization
        if (!auth()->user()->is_super_admin) {
            abort(403, 'Unauthorized action.');
        }
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'is_admin' => 'boolean',
            'is_super_admin' => 'boolean',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'is_admin' => $request->boolean('is_admin'),
            'is_super_admin' => $request->boolean('is_super_admin'),
        ]);

        return redirect()->route('admin.users.index')->with('success', 'User created successfully!');
    }

    public function edit(User $user)
    {
        // Check authorization
        if (!auth()->user()->is_super_admin) {
            abort(403, 'Unauthorized action.');
        }
        
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        // Check authorization
        if (!auth()->user()->is_super_admin) {
            abort(403, 'Unauthorized action.');
        }
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'password' => ['nullable', 'string', 'confirmed', Password::defaults()],
            'is_admin' => 'boolean',
            'is_super_admin' => 'boolean',
        ]);

        $isAdmin = $request->boolean('is_admin');
        $isSuperAdmin = $request->boolean('is_super_admin');

        // Prevent accidental lockout of the currently logged-in super admin.
        if ($user->id === auth()->id()) {
            $isAdmin = true;
            $isSuperAdmin = true;
        }

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'is_admin' => $isAdmin,
            'is_super_admin' => $isSuperAdmin,
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully!');
    }

    public function destroy(User $user)
    {
        // Check authorization
        if (!auth()->user()->is_super_admin) {
            abort(403, 'Unauthorized action.');
        }
        
        // Prevent deleting yourself
        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users.index')->with('error', 'You cannot delete your own account!');
        }

        $user->delete();
        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully!');
    }
}
