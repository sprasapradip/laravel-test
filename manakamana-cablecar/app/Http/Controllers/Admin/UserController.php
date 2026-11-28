<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Enums\Station;
use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class UserController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): View
    {
        $this->authorize('manage-settings');

        return view('admin.users.index', ['users' => User::query()->orderBy('name')->paginate(30)]);
    }

    public function create(): View
    {
        $this->authorize('manage-settings');

        return view('admin.users.form', ['user' => new User(['is_active' => true]), 'roles' => Role::options(), 'stations' => Station::options()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = User::create($request->validated());
        $this->audit->log('user.created', $user, ['username' => $user->username, 'role' => $user->role->value]);

        return redirect()->route('admin.users.index')->with('status', "User {$user->username} created.");
    }

    public function edit(User $user): View
    {
        $this->authorize('manage-settings');

        return view('admin.users.form', ['user' => $user, 'roles' => Role::options(), 'stations' => Station::options()]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        // Prevent locking everyone out: the last active admin cannot be demoted or deactivated.
        $demotingSelfOrLastAdmin = $user->isAdmin()
            && (($data['role'] ?? null) !== Role::Admin->value || ! ($data['is_active'] ?? true))
            && User::query()->where('role', Role::Admin->value)->where('is_active', true)->count() <= 1;

        if ($demotingSelfOrLastAdmin) {
            return back()->withInput()->withErrors(['role' => 'At least one active administrator is required.']);
        }

        DB::transaction(function () use ($user, $data): void {
            $passwordChanged = isset($data['password']);
            $user->update($data);

            // Kill other sessions when credentials or access change.
            if ($passwordChanged || ! $user->is_active) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
                $user->forceFill(['remember_token' => null])->save();
            }
        });

        $this->audit->log('user.updated', $user, [
            'role' => $user->role->value, 'active' => $user->is_active, 'password_changed' => isset($data['password']),
        ]);

        return redirect()->route('admin.users.index')->with('status', "User {$user->username} updated.");
    }
}
