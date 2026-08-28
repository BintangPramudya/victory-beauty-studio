<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $users = User::with('userRole')->orderBy('name', 'asc')->get();
        $roles = Role::orderBy('name')->get();
        return view('users.index', compact('users', 'roles'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => 'required|string|exists:roles,name',
            'role_id' => 'nullable|exists:roles,id',
            'phone' => 'nullable|string|max:20',
        ], [
            'name.required' => 'Nama staf wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal terdiri dari 6 karakter.',
            'role.required' => 'Hak akses wajib dipilih.',
            'role.exists' => 'Hak akses yang dipilih tidak valid.',
        ]);

        // Resolve role from the roles table (name or slug)
        $role = Role::where('name', $request->role)
            ->orWhere('slug', strtolower($request->role))
            ->first();

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $role?->name ?? $request->role,
            'role_id' => $role?->id ?? $request->role_id,
            'phone' => $request->phone,
        ]);

        return redirect()->route('users.index')->with('success', 'Staf baru berhasil ditambahkan!');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:6',
            'role' => 'required|string|exists:roles,name',
            'role_id' => 'nullable|exists:roles,id',
            'phone' => 'nullable|string|max:20',
        ], [
            'name.required' => 'Nama staf wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'password.min' => 'Password minimal terdiri dari 6 karakter.',
            'role.required' => 'Hak akses wajib dipilih.',
            'role.exists' => 'Hak akses yang dipilih tidak valid.',
        ]);

        // Find role_id from role name (or explicit role_id)
        $role = Role::where('name', $request->role)
            ->orWhere('slug', strtolower($request->role))
            ->first();

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'role' => $role?->name ?? $request->role,
            'role_id' => $role?->id ?? $request->role_id,
            'phone' => $request->phone,
        ];

        // Only update password if provided
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return redirect()->route('users.index')->with('success', 'Data staf berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            return redirect()->route('users.index')->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'Akun staf berhasil dihapus!');
    }
}
