<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreActivityDispensationRequest;
use App\Http\Requests\StoreStudentActivityDispensationRequest;
use App\Http\Requests\StoreStudentDispensationRequest;
use App\Http\Requests\StoreTeacherPermitRequest;
use App\Http\Requests\VerifyDispensationRequest;
use App\Models\Dispensation;
use App\Models\DispensationType;
use App\Models\SchoolSignatory;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Services\ApprovalService;
use App\Services\DispensationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DispensationController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = $request->user()->teacher;
        $homeroomClassIds = $teacher?->assignments()
            ->where('assignment_type', TeacherAssignment::TYPE_HOMEROOM)
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('start_date')->orWhereDate('start_date', '<=', today()))
            ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', today()))
            ->select('class_id');

        return view('guru.dispensations.index', [
            'dispensations' => Dispensation::query()
                ->with(['applicant', 'type', 'recipients.student.user', 'recipients.student.enrollments.class', 'responsibles.teacher.user', 'document'])
                ->whereIn('letter_kind', [
                    Dispensation::KIND_STUDENT_PERMIT,
                    Dispensation::KIND_STUDENT_DISPENSATION,
                    Dispensation::KIND_TEACHER_DUTY,
                ])
                ->where(function ($query) use ($request, $teacher, $homeroomClassIds): void {
                    $query->where('applicant_user_id', $request->user()->id);

                    if ($teacher) {
                        $query->orWhereHas('recipients.student.enrollments', fn ($enrollments) => $enrollments
                            ->where('is_active', true)
                            ->whereIn('class_id', $homeroomClassIds))
                            ->orWhereHas('responsibles', fn ($responsibles) => $responsibles
                                ->where('teacher_id', $teacher->id));
                    }
                })
                ->when($request->filled('q'), function ($query) use ($request): void {
                    $search = $request->string('q')->trim()->toString();
                    $query->where(function ($query) use ($search): void {
                        $query->where('title', 'like', '%'.$search.'%')
                            ->orWhere('status', 'like', '%'.$search.'%')
                            ->orWhereHas('type', fn ($type) => $type->where('name', 'like', '%'.$search.'%'))
                            ->orWhereHas('recipients.student.user', fn ($user) => $user->where('name', 'like', '%'.$search.'%'));
                    });
                })
                ->latest()
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function assignments(Request $request): View
    {
        $teacherId = $request->user()->teacher?->id;

        return view('guru.assignments.index', [
            'assignments' => TeacherAssignment::query()
                ->with('class')
                ->where('teacher_id', $teacherId ?? 0)
                ->where('is_active', true)
                ->where(fn ($query) => $query->whereNull('start_date')->orWhereDate('start_date', '<=', today()))
                ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', today()))
                ->orderBy('assignment_type')
                ->orderBy('activity_name')
                ->orderBy('day_of_week')
                ->paginate(20),
        ]);
    }

    public function indexTeacherPermits(Request $request): View
    {
        $teacherId = $request->user()->teacher?->id;

        $permits = Dispensation::query()
            ->with(['type', 'document', 'approvals.reviewer'])
            ->where('letter_kind', Dispensation::KIND_TEACHER_PERMIT)
            ->where(function ($query) use ($request, $teacherId): void {
                $query->where('applicant_user_id', $request->user()->id);

                if ($teacherId) {
                    $query->orWhereHas('responsibles', fn ($responsibles) => $responsibles->where('teacher_id', $teacherId));
                }
            })
            ->when($request->filled('q'), function ($query) use ($request): void {
                $search = $request->string('q')->trim()->toString();
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', '%'.$search.'%')
                        ->orWhere('status', 'like', '%'.$search.'%')
                        ->orWhereHas('type', fn ($type) => $type->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('guru.teacher-permits.index', compact('permits'));
    }

    public function createTeacherPermit(): View
    {
        return view('guru.teacher-permits.create', [
            'schoolSignatories' => SchoolSignatory::query()->where('is_active', true)->orderBy('position')->orderBy('name')->get(),
            'signatoryAssignments' => TeacherAssignment::activeSignatoryAssignments(),
        ]);
    }

    public function storeTeacherPermit(StoreTeacherPermitRequest $request, DispensationService $service): RedirectResponse
    {
        $dispensation = $service->createTeacherPermit(
            $request->user(),
            $request->validated(),
            $request->file('file'),
        );

        return redirect()->route('guru.teacher-permits.show', $dispensation)
            ->with('status', 'Dispensasi guru berhasil diajukan ke Tata Usaha.');
    }

    public function showTeacherPermit(Dispensation $dispensation): View
    {
        $this->authorize('view', $dispensation);

        return view('guru.teacher-permits.show', [
            'permit' => $dispensation->load(['applicant.teacher', 'type', 'attachments', 'approvals.reviewer', 'document', 'logs.user']),
        ]);
    }

    public function indexActivities(Request $request): View
    {
        $teacherId = $request->user()->teacher?->id;

        return view('guru.activities.index', [
            'activities' => Dispensation::query()
                ->with(['type', 'recipients', 'document'])
                ->withCount('recipients')
                ->where('letter_kind', Dispensation::KIND_TEACHER_DUTY)
                ->where(function ($query) use ($request, $teacherId): void {
                    $query->where('applicant_user_id', $request->user()->id);

                    if ($teacherId) {
                        $query->orWhereHas('responsibles', fn ($responsibles) => $responsibles->where('teacher_id', $teacherId));
                    }
                })
                ->when($request->filled('q'), function ($query) use ($request): void {
                    $search = $request->string('q')->trim()->toString();
                    $query->where(function ($query) use ($search): void {
                        $query->where('title', 'like', '%'.$search.'%')
                            ->orWhere('status', 'like', '%'.$search.'%')
                            ->orWhereHas('type', fn ($type) => $type->where('name', 'like', '%'.$search.'%'));
                    });
                })
                ->latest()
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function createStudentDispensation(): View
    {
        return view('guru.dispensations.create-activity', [
            'types' => DispensationType::query()
                ->where('category', DispensationType::CATEGORY_ACTIVITY)
                ->whereNull('parent_id')
                ->where('is_active', true)
                ->with(['children' => fn ($query) => $query->where('is_active', true)])
                ->orderBy('name')
                ->get(),
            'students' => Student::query()->with(['user', 'enrollments.class'])->where('is_active', true)->orderBy('nis')->get(),
            'extracurricularAssignments' => TeacherAssignment::activeExtracurricularAssignments(),
            'teachers' => Teacher::query()->with('user')->where('is_active', true)->orderBy('id')->get(),
            'schoolSignatories' => SchoolSignatory::query()->where('is_active', true)->orderBy('position')->orderBy('name')->get(),
            'signatoryAssignments' => TeacherAssignment::activeSignatoryAssignments(),
        ]);
    }

    public function storeStudentDispensation(StoreStudentActivityDispensationRequest $request, DispensationService $service): RedirectResponse
    {
        $dispensation = $service->createStudentDispensation(
            $request->user(),
            $request->validated(),
            $request->file('file'),
        );

        $statusMessage = $dispensation->status === Dispensation::STATUS_ADMIN_REVIEW
            ? 'Dispensasi kegiatan berhasil diajukan langsung ke Tata Usaha.'
            : 'Dispensasi kegiatan dikirim ke Pembina Ekstrakurikuler / Guru Pembimbing untuk diverifikasi.';

        return redirect()->route('guru.dispensations.show', $dispensation)
            ->with('status', $statusMessage);
    }

    public function show(Dispensation $dispensation): View
    {
        $this->authorize('view', $dispensation);

        return view('guru.dispensations.show', [
            'dispensation' => $dispensation->load(['applicant', 'type', 'picketAssignment.teacher.user', 'recipients.student.user', 'recipients.student.enrollments.class', 'responsibles.teacher.user', 'attachments', 'approvals.reviewer', 'document', 'logs.user']),
        ]);
    }

    public function store(StoreStudentDispensationRequest $request, DispensationService $service): RedirectResponse
    {
        $service->createStudentPermit($request->user(), $request->validated(), $request->file('file'));

        return back()->with('status', 'Surat izin siswa dibuat dan langsung diteruskan ke Guru Piket.');
    }

    public function showActivity(Dispensation $dispensation): View
    {
        $this->authorize('view', $dispensation);

        return view('guru.activities.show', [
            'activity' => $dispensation->load(['type', 'recipients.student.user', 'recipients.student.enrollments.class', 'responsibles.teacher.user', 'approvals.reviewer', 'document']),
        ]);
    }

    public function createActivity(): View
    {
        return view('guru.activities.create', [
            'types' => DispensationType::query()
                ->where('category', DispensationType::CATEGORY_ACTIVITY)
                ->whereNull('parent_id')
                ->where('is_active', true)
                ->with(['children' => fn ($query) => $query->where('is_active', true)])
                ->orderBy('name')
                ->get(),
            'teachers' => Teacher::query()->with('user')->where('is_active', true)->orderBy('id')->get(),
            'schoolSignatories' => SchoolSignatory::query()->where('is_active', true)->orderBy('position')->orderBy('name')->get(),
            'signatoryAssignments' => TeacherAssignment::activeSignatoryAssignments(),
            'students' => Student::query()->with(['user', 'enrollments.class'])->where('is_active', true)->orderBy('nis')->get(),
        ]);
    }

    public function storeActivity(StoreActivityDispensationRequest $request, DispensationService $service): RedirectResponse
    {
        $dispensation = $service->createActivity(
            $request->user(),
            $request->validated(),
            $request->file('file'),
        );

        return redirect()->route('guru.activities.show', $dispensation)
            ->with('status', 'Pengajuan Surat Tugas berhasil dikirim ke Tata Usaha.');
    }

    public function verify(VerifyDispensationRequest $request, Dispensation $dispensation, ApprovalService $approvals): RedirectResponse
    {
        $this->authorize('verify', $dispensation);

        $approvals->teacherVerify($dispensation, $request->user(), (bool) $request->approved, $request->notes);

        $message = $dispensation->isStudentDispensation()
            ? ($request->boolean('approved') ? 'Dispensasi kegiatan diverifikasi dan diteruskan ke Tata Usaha.' : 'Dispensasi kegiatan ditolak.')
            : ($request->boolean('approved') ? 'Surat izin dikonfirmasi dan diteruskan ke Guru Piket.' : 'Surat izin ditolak.');

        return back()->with('status', $message);
    }
}
