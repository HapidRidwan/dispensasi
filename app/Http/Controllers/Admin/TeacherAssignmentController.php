<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TeacherAssignmentController extends Controller
{
    public function index(Request $request)
    {
        $assignments = TeacherAssignment::query()
            ->with(['teacher.user', 'class'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $search = $request->string('q')->trim()->toString();
                $query->where(function ($query) use ($search): void {
                    $query->where('assignment_type', 'like', '%'.$search.'%')
                        ->orWhere('activity_name', 'like', '%'.$search.'%')
                        ->orWhere('security_name', 'like', '%'.$search.'%')
                        ->orWhereHas('teacher.user', fn ($user) => $user->where('name', 'like', '%'.$search.'%'))
                        ->orWhereHas('class', fn ($class) => $class
                            ->where('name', 'like', '%'.$search.'%')
                            ->orWhere('academic_year', 'like', '%'.$search.'%'));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.teacher-assignments.index', [
            'assignments' => $assignments,
            'teachers' => Teacher::query()->with('user')->where('is_active', true)->orderBy('id')->get(),
            'classes' => SchoolClass::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, NotificationService $notifications): RedirectResponse
    {
        $data = $request->validate([
            'teacher_id' => ['required_unless:assignment_type,DUTY', 'nullable', Rule::exists('teachers', 'id')->where('is_active', true)],
            'teacher_ids' => ['required_if:assignment_type,DUTY', 'array', 'min:1'],
            'teacher_ids.*' => ['required', 'distinct', Rule::exists('teachers', 'id')->where('is_active', true)],
            'class_id' => ['required_if:assignment_type,HOMEROOM', 'nullable', 'exists:classes,id'],
            'assignment_type' => ['required', Rule::in([TeacherAssignment::TYPE_HOMEROOM, TeacherAssignment::TYPE_DUTY, TeacherAssignment::TYPE_EXTRACURRICULAR, TeacherAssignment::TYPE_OTHER])],
            'activity_name' => ['required_if:assignment_type,EXTRACURRICULAR', 'nullable', 'string', 'max:100'],
            'security_name' => ['nullable', 'string', 'max:255'],
            'day_of_week' => ['required_if:assignment_type,DUTY', 'nullable', Rule::in(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'])],
            'start_time' => ['required_if:assignment_type,DUTY', 'nullable', 'date_format:H:i'],
            'end_time' => ['required_if:assignment_type,DUTY', 'nullable', 'date_format:H:i', 'after:start_time'],
        ]);

        if ($data['assignment_type'] === TeacherAssignment::TYPE_HOMEROOM) {
            $schoolClass = SchoolClass::findOrFail((int) $data['class_id']);
            preg_match('/^(\d{4})\s*[\/-]\s*(\d{4})$/', $schoolClass->academic_year, $years);

            if (count($years) !== 3 || (int) $years[2] !== (int) $years[1] + 1) {
                return back()->withErrors(['class_id' => 'Tahun ajaran kelas harus berformat YYYY/YYYY, misalnya 2026/2027.'])->withInput();
            }

            $data['start_date'] = $years[1].'-07-01';
            $data['end_date'] = $years[2].'-06-30';
        }

        $teacherIds = $data['assignment_type'] === TeacherAssignment::TYPE_DUTY
            ? $data['teacher_ids']
            : [$data['teacher_id']];
        $assignments = DB::transaction(function () use ($data, $teacherIds): Collection {
            return collect($teacherIds)->map(fn (int|string $teacherId): TeacherAssignment => TeacherAssignment::create([
                'teacher_id' => $teacherId,
                'assignment_type' => $data['assignment_type'],
                'activity_name' => $data['assignment_type'] === TeacherAssignment::TYPE_EXTRACURRICULAR ? $data['activity_name'] : null,
                'security_name' => $data['assignment_type'] === TeacherAssignment::TYPE_DUTY ? ($data['security_name'] ?? null) : null,
                'class_id' => $data['assignment_type'] === TeacherAssignment::TYPE_HOMEROOM ? $data['class_id'] : null,
                'day_of_week' => $data['assignment_type'] === TeacherAssignment::TYPE_DUTY ? $data['day_of_week'] : null,
                'start_time' => $data['assignment_type'] === TeacherAssignment::TYPE_DUTY ? $data['start_time'] : null,
                'end_time' => $data['assignment_type'] === TeacherAssignment::TYPE_DUTY ? $data['end_time'] : null,
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'is_active' => true,
            ]));
        });

        foreach ($assignments as $assignment) {
            if ($assignment->assignment_type === TeacherAssignment::TYPE_DUTY) {
                $notifications->notifyPicketScheduleAssigned($assignment);
            } else {
                $notifications->notifyTeacherAssignmentChanged($assignment, 'assigned');
            }
        }

        return back()->with('status', 'Penugasan guru dibuat.');
    }

    public function update(Request $request, TeacherAssignment $teacherAssignment): RedirectResponse
    {
        abort_unless($teacherAssignment->assignment_type === TeacherAssignment::TYPE_DUTY, 404);

        $data = $request->validate([
            'security_name' => ['nullable', 'string', 'max:255'],
            'day_of_week' => ['required', Rule::in(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'])],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        $teacherAssignment->update($data);

        return back()->with('status', 'Penugasan Guru Piket diperbarui.');
    }

    public function notifyPicket(TeacherAssignment $teacherAssignment, NotificationService $notifications): RedirectResponse
    {
        if ($teacherAssignment->assignment_type !== TeacherAssignment::TYPE_DUTY || ! $teacherAssignment->is_active) {
            return back()->withErrors(['assignment' => 'Penugasan ini bukan jadwal piket aktif.']);
        }

        $notifications->notifyPicketScheduleAssigned($teacherAssignment);

        return back()->with('status', 'Notifikasi jadwal piket dikirim secara real-time ke akun guru.');
    }

    public function destroy(TeacherAssignment $teacherAssignment, NotificationService $notifications): RedirectResponse
    {
        $teacherAssignment->update(['is_active' => false]);

        $notifications->notifyTeacherAssignmentChanged($teacherAssignment, 'removed');

        return back()->with('status', 'Penugasan dinonaktifkan.');
    }
}
