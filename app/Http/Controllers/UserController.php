<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * "User Mgmt" (every logged-in user): read-only list of login users. Super admins are never listed
 * here, whoever is viewing (they appear only on the super admins' Add User page).
 * "Add User" (super admins only, see the 'superadmin' gate): one page with the add form and the
 * list of all login users. Passwords are stored as bcrypt hashes, like Change Password does.
 */
class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()
            ->when(User::hasSuperadminColumn(), fn ($q) => $q->where('IsSuperadmin', 0))
            ->orderBy('username')
            ->get(['user_id', 'username', 'active', 'created_at', 'last_login']);

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        $users = User::query()->orderBy('username')
            ->get(['user_id', 'username', 'active', 'IsSuperadmin', 'created_at', 'last_login']);
        // (Only super admins get here, and nobody is one until users_is_superadmin.sql has run.)

        return view('users.create', compact('users'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        User::create([
            'username' => $data['username'],
            'password_hash' => password_hash($data['password'], PASSWORD_BCRYPT),
            'active' => $data['active'],
            'IsSuperadmin' => (bool) ($data['IsSuperadmin'] ?? false),
            'created_at' => DB::raw('GETDATE()'),
        ]);

        return redirect()->route('users.create')->with('success', "User '{$data['username']}' added successfully.");
    }
}
