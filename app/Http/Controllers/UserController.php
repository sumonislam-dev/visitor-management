<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Admin-only user accounts. Users are disabled rather than deleted, so their
 * activity log entries keep pointing at a real account.
 */
class UserController extends Controller
{
    public function index()
    {
        $users = User::with('role')->orderByDesc('is_active')->orderBy('name')->get();

        return view('backend.admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('backend.admin.users.form', ['user' => new User(), 'roles' => $this->roles()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        $user = new User();
        $user->fill($data);
        $user->password = Hash::make($data['password']);
        $user->image = User::DEFAULT_IMAGE;
        $user->is_active = true;
        $user->save();

        ActivityLog::record('user.created', "Created user {$user->name} ({$user->role?->name})", $user);
        Toastr::success("User {$user->name} created", 'Success');

        return redirect()->route('users.index');
    }

    public function edit(User $user)
    {
        return view('backend.admin.users.form', ['user' => $user, 'roles' => $this->roles()]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate($this->rules($user));

        if ($user->is($request->user()) && (int) $data['role_id'] !== (int) $user->role_id) {
            return back()->withInput()->withErrors(['role_id' => 'You cannot change your own role.']);
        }

        $user->fill(collect($data)->except('password')->all());
        $changes = ActivityLog::changes($user);
        $user->save();

        if ($changes) {
            ActivityLog::record('user.updated', "Updated user {$user->name}", $user, ['changes' => $changes]);
        }

        // Optional password reset. Their other sessions end automatically (AuthenticateSession).
        if (! empty($data['password'])) {
            $user->forceFill(['password' => Hash::make($data['password'])])->save();
            ActivityLog::record('user.password_reset', "Reset password for {$user->name}", $user);
        }

        Toastr::success("User {$user->name} saved", 'Success');

        return redirect()->route('users.index');
    }

    public function updateStatus(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            Toastr::error('You cannot disable your own account.', 'Error');

            return redirect()->route('users.index');
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        $verb = $user->is_active ? 'enabled' : 'disabled';
        ActivityLog::record("user.{$verb}", ucfirst($verb) . " user {$user->name}", $user);
        Toastr::success("{$user->name} has been {$verb}", 'Success');

        return redirect()->route('users.index');
    }

    private function rules(?User $user = null): array
    {
        return [
            'name'     => ['required', 'string', 'max:255'],
            'username' => ['required', 'regex:/^[A-Za-z0-9._-]+$/', 'max:50', Rule::unique('users', 'username')->ignore($user?->id)],
            'email'    => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone'    => ['required', 'string', 'max:30'],
            'role_id'  => ['required', 'integer', Rule::exists('roles', 'id')],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ];
    }

    private function roles()
    {
        return Role::orderBy('id')->get();
    }
}
