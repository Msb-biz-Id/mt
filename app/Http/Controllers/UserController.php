<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('user.manage'), 403);

        return Inertia::render('Users/Index', [
            'projects' => Project::query()->orderBy('title')->get(['id', 'code', 'title']),
            'users' => User::query()->with(['roles:id,name', 'client:id,name', 'projects:id'])->orderBy('name')->paginate(20),
            'roles' => Role::query()->pluck('name'),
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('user.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in(['direktur', 'manajer', 'akuntan', 'spv', 'admin', 'customer'])],
            'client_id' => ['nullable', 'exists:clients,id'],
        ]);

        $allowedRoles = $request->user()->hasRole('admin') ? ['admin', 'spv', 'akuntan', 'customer'] : ['admin', 'manajer', 'akuntan', 'spv', 'customer'];
        abort_unless(in_array($data['role'], $allowedRoles, true), 403, 'Role tidak diizinkan untuk Anda.');

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'client_id' => $data['client_id'] ?? null,
            'is_active' => true,
        ]);
        $user->syncRoles([$data['role']]);

        return back()->with('success', 'User ditambahkan.');
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->can('user.manage'), 403);
        $request->validate(['role' => ['required', Rule::in(['direktur', 'manajer', 'akuntan', 'spv', 'admin', 'customer'])]]);
        $allowedRoles = $request->user()->hasRole('admin') ? ['admin', 'spv', 'akuntan', 'customer'] : ['admin', 'manajer', 'akuntan', 'spv', 'customer'];
        abort_unless(in_array($request->string('role')->toString(), $allowedRoles, true), 403, 'Role tidak diizinkan untuk Anda.');
        $user->syncRoles([$request->string('role')]);

        return back()->with('success', 'Role diperbarui.');
    }

    public function assignProjects(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->can('user.manage'), 403);
        $data = $request->validate([
            'project_ids' => ['array'],
            'project_ids.*' => ['exists:projects,id'],
        ]);
        $user->projects()->sync($data['project_ids'] ?? []);

        return back()->with('success', 'Penugasan proyek diperbarui.');
    }
}
