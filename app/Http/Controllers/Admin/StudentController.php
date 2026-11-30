<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStudentRequest;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $students = Student::query()
            ->with(['user', 'enrollments.class'])
            ->when($request->filled('q'), function ($query) use ($request): void {
                $search = $request->string('q')->trim()->toString();
                $query->where(function ($query) use ($search): void {
                    $query->where('nis', 'like', '%'.$search.'%')
                        ->orWhere('nisn', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', '%'.$search.'%')->orWhere('username', 'like', '%'.$search.'%'))
                        ->orWhereHas('enrollments.class', fn ($class) => $class->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $classes = SchoolClass::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.students.index', compact('students', 'classes'));
    }

    public function store(StoreStudentRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            $user = User::create([
                'name' => $data['name'],
                'username' => Str::lower($data['username']),
                'email' => $data['email'] ?? null,
                'password' => $data['password'],
                'role' => 'siswa',
                'is_active' => true,
            ]);

            $student = Student::create([
                'user_id' => $user->id,
                'nis' => $data['nis'],
                'nisn' => $data['nisn'] ?? null,
                'gender' => $data['gender'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'is_active' => true,
            ]);

            if (! empty($data['class_id'])) {
                StudentEnrollment::create([
                    'student_id' => $student->id,
                    'class_id' => $data['class_id'],
                    'academic_year' => $data['academic_year'] ?? date('Y').'/'.(date('Y') + 1),
                    'start_date' => now()->toDateString(),
                    'is_active' => true,
                ]);
            }
        });

        return back()->with('status', 'Akun siswa dibuat.');
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($student->user_id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($student->user_id)],
            'password' => ['nullable', 'string', 'min:8'],
            'nis' => ['required', 'string', 'max:50', Rule::unique('students', 'nis')->ignore($student->id)],
            'nisn' => ['nullable', 'string', 'max:50'],
            'gender' => ['nullable', 'string', 'max:20'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'class_id' => ['nullable', 'exists:classes,id'],
            'academic_year' => ['nullable', 'string', 'max:20'],
        ]);

        DB::transaction(function () use ($data, $student): void {
            $userUpdates = [
                'name' => $data['name'],
                'username' => Str::lower($data['username']),
                'email' => $data['email'] ?: null,
            ];

            if (! empty($data['password'])) {
                $userUpdates['password'] = Hash::make($data['password']);
            }

            $student->user->update($userUpdates);

            $student->update([
                'nis' => $data['nis'],
                'nisn' => $data['nisn'] ?? null,
                'gender' => $data['gender'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
            ]);

            if (! empty($data['class_id'])) {
                $activeEnrollment = $student->enrollments()->where('is_active', true)->first();
                $academicYear = $data['academic_year'] ?? $activeEnrollment?->academic_year ?? date('Y').'/'.(date('Y') + 1);

                if ($activeEnrollment && (int) $activeEnrollment->class_id === (int) $data['class_id']) {
                    $activeEnrollment->update(['academic_year' => $academicYear]);
                } else {
                    $student->enrollments()->where('is_active', true)->update(['is_active' => false]);
                    StudentEnrollment::create([
                        'student_id' => $student->id,
                        'class_id' => $data['class_id'],
                        'academic_year' => $academicYear,
                        'start_date' => now()->toDateString(),
                        'is_active' => true,
                    ]);
                }
            } else {
                $student->enrollments()->where('is_active', true)->update(['is_active' => false]);
            }
        });

        return back()->with('status', 'Data siswa diperbarui.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $student->user->delete();

        return back()->with('status', 'Data dan akun siswa dihapus.');
    }

    public function toggleActive(Student $student): RedirectResponse
    {
        $student->update(['is_active' => ! $student->is_active]);
        $student->user->update(['is_active' => $student->is_active]);

        return back()->with('status', 'Status siswa diperbarui.');
    }
}
