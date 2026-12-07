<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTeacherRequest;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function index(Request $request): View
    {
        $teachers = Teacher::query()
            ->with([
                'user',
                'assignments' => fn ($query) => $query->where('is_active', true)->with('class'),
            ])
            ->when($request->filled('q'), function ($query) use ($request): void {
                $search = $request->string('q')->trim()->toString();
                $query->where(function ($query) use ($search): void {
                    $query->where('nip', 'like', '%'.$search.'%')
                        ->orWhere('position', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', '%'.$search.'%')->orWhere('username', 'like', '%'.$search.'%'));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.teachers.index', compact('teachers'));
    }

    public function store(StoreTeacherRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            $user = User::create([
                'name' => $data['name'],
                'username' => Str::lower($data['username']),
                'email' => $data['email'] ?? null,
                'password' => $data['password'],
                'role' => 'guru',
                'is_active' => true,
            ]);

            Teacher::create([
                'user_id' => $user->id,
                'nip' => $data['nip'] ?? null,
                'phone' => $data['phone'] ?? null,
                'position' => $data['position'] ?? null,
                'is_active' => true,
            ]);
        });

        return back()->with('status', 'Akun guru dibuat.');
    }

    public function update(Request $request, Teacher $teacher): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($teacher->user_id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($teacher->user_id)],
            'password' => ['nullable', 'string', 'min:8'],
            'nip' => ['nullable', 'string', 'max:50', Rule::unique('teachers', 'nip')->ignore($teacher->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'position' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($data, $teacher): void {
            $userUpdates = [
                'name' => $data['name'],
                'username' => Str::lower($data['username']),
                'email' => $data['email'] ?: null,
            ];

            if (! empty($data['password'])) {
                $userUpdates['password'] = Hash::make($data['password']);
            }

            $teacher->user->update($userUpdates);

            $teacher->update([
                'nip' => $data['nip'] ?? null,
                'phone' => $data['phone'] ?? null,
                'position' => $data['position'] ?? null,
            ]);
        });

        return back()->with('status', 'Data guru diperbarui.');
    }

    public function destroy(Teacher $teacher): RedirectResponse
    {
        $teacher->user->delete();

        return back()->with('status', 'Data dan akun guru dihapus.');
    }

    public function toggleActive(Teacher $teacher): RedirectResponse
    {
        $teacher->update(['is_active' => ! $teacher->is_active]);
        $teacher->user->update(['is_active' => $teacher->is_active]);

        return back()->with('status', 'Status guru diperbarui.');
    }
}
