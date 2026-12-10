<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()
            ->when($request->filled('role'), fn ($query) => $query->where('role', $request->string('role')->toString()))
            ->when($request->filled('q'), function ($query) use ($request): void {
                $search = $request->string('q')->trim()->toString();
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('username', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function staffIndex(Request $request): View
    {
        $staff = User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_GURU_PIKET])
            ->when($request->filled('role') && in_array($request->string('role')->toString(), [User::ROLE_ADMIN, User::ROLE_GURU_PIKET], true), fn ($query) => $query->where('role', $request->string('role')->toString()))
            ->when($request->filled('q'), function ($query) use ($request): void {
                $search = $request->string('q')->trim()->toString();
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('username', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.staff.index', compact('staff'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        User::create([
            'name' => $request->name,
            'username' => Str::lower($request->username),
            'email' => $request->email,
            'password' => $request->password,
            'role' => $request->role,
            'security_name' => $request->role === User::ROLE_GURU_PIKET ? $request->security_name : null,
            'is_active' => true,
        ]);

        return back()->with('status', 'Akun berhasil dibuat.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username,'.$user->id],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'role' => ['required', 'in:admin,guru,guru_piket,siswa'],
            'security_name' => ['nullable', 'string', 'max:255', 'required_if:role,guru_piket'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $updates = [
            'name' => $request->name,
            'username' => Str::lower($request->username),
            'email' => $request->email ?: null,
            'role' => $request->role,
            'security_name' => $request->role === User::ROLE_GURU_PIKET ? $request->security_name : null,
        ];

        if ($request->filled('password')) {
            $updates['password'] = Hash::make($request->password);
        }

        $user->update($updates);

        return back()->with('status', 'Akun diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Akun yang sedang digunakan tidak dapat dihapus.']);
        }

        $user->delete();

        return back()->with('status', 'Akun dihapus.');
    }

    public function toggleActive(User $user): RedirectResponse
    {
        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('status', 'Status aktif diperbarui.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string', 'min:8']]);

        $user->update(['password' => Hash::make($request->password)]);

        return back()->with('status', 'Password direset.');
    }
}
