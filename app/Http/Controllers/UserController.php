<?php

namespace App\Http\Controllers;

use App\Http\Services\UserService;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(protected UserService $userService) {}

    public function index(Request $request)
    {
        $users = $this->userService->getUsers($request->only('search', 'role_id', 'is_active', 'per_page'));

        return view('users.index', [
            'users' => $users,
            'roles' => Role::orderBy('display_name')->get(),
            'search' => (string) $request->query('search', ''),
            'roleId' => (string) $request->query('role_id', ''),
            'isActive' => (string) $request->query('is_active', ''),
        ]);
    }

    public function edit(User $user)
    {
        return view('users.edit', [
            'user' => $user->loadMissing('role'),
            'roles' => Role::orderBy('display_name')->get(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($user->id === auth()->id() && ! (bool) ($data['is_active'] ?? false)) {
            return back()->with('error', 'Tidak dapat menonaktifkan akun sendiri.');
        }

        $this->userService->updateAccess($user, $data);

        return redirect()->route('users.index')->with('success', 'Akses pengguna berhasil diperbarui.');
    }
}
