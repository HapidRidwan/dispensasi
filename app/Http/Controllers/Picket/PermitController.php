<?php

namespace App\Http\Controllers\Picket;

use App\Http\Controllers\Controller;
use App\Http\Requests\ConfirmPicketPermitRequest;
use App\Http\Requests\StoreStudentDispensationRequest;
use App\Models\Dispensation;
use App\Models\DispensationType;
use App\Models\Notification;
use App\Models\Student;
use App\Models\TeacherAssignment;
use App\Services\ApprovalService;
use App\Services\DispensationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PermitController extends Controller
{
    public function dashboard(): View
    {
        $baseQuery = fn () => Dispensation::query()->where('letter_kind', Dispensation::KIND_STUDENT_PERMIT);

        return view('piket.dashboard.index', [
            'needConfirmation' => $baseQuery()->where('status', Dispensation::STATUS_TEACHER_VERIFIED)->count(),
            'approvedToday' => $baseQuery()->where('status', Dispensation::STATUS_APPROVED)->whereDate('date_start', today())->count(),
            'waitingHomeroom' => $baseQuery()->where('status', Dispensation::STATUS_SUBMITTED)->count(),
            'totalPermits' => $baseQuery()->count(),
            'todayPickets' => TeacherAssignment::activePicketsForDate(today()),
            'latest' => $baseQuery()
                ->with(['applicant', 'type', 'picketAssignment.teacher.user', 'recipients.student.user', 'recipients.student.enrollments.class'])
                ->orderByRaw("CASE WHEN status = 'TEACHER_VERIFIED' THEN 0 ELSE 1 END")
                ->latest()
                ->limit(10)
                ->get(),
        ]);
    }

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->string('status')->trim()->toString();

        $permits = Dispensation::query()
            ->where('letter_kind', Dispensation::KIND_STUDENT_PERMIT)
            ->with(['applicant', 'type', 'picketAssignment.teacher.user', 'recipients.student.user', 'recipients.student.enrollments.class'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', '%'.$search.'%')
                        ->orWhere('reason', 'like', '%'.$search.'%')
                        ->orWhereHas('recipients.student.user', fn ($user) => $user->where('name', 'like', '%'.$search.'%'))
                        ->orWhereHas('type', fn ($type) => $type->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->orderByRaw("CASE WHEN status = 'TEACHER_VERIFIED' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('piket.permits.index', [
            'permits' => $permits,
            'todayPickets' => TeacherAssignment::activePicketsForDate(today()),
        ]);
    }

    public function create(): View
    {
        return view('piket.permits.create', [
            'types' => DispensationType::query()
                ->where('category', DispensationType::CATEGORY_STUDENT)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'students' => Student::query()
                ->with(['user', 'enrollments.class'])
                ->where('is_active', true)
                ->orderBy('nis')
                ->get(),
            'todayPickets' => TeacherAssignment::activePicketsForDate(today()),
        ]);
    }

    public function store(StoreStudentDispensationRequest $request, DispensationService $service): RedirectResponse
    {
        $dispensation = $service->createStudentPermit(
            $request->user(),
            $request->validated(),
            $request->file('file'),
        );

        return redirect()->route('piket.permits.show', $dispensation)
            ->with('status', 'Surat izin siswa dibuat, disetujui, dan siap dicetak.');
    }

    public function show(Dispensation $dispensation): View
    {
        $this->authorize('view', $dispensation);

        $dispensation->load([
            'applicant',
            'type',
            'picketAssignment.teacher.user',
            'recipients.student.user',
            'recipients.student.enrollments.class',
            'attachments',
            'approvals.reviewer',
            'logs.user',
        ]);

        return view('piket.permits.show', [
            'dispensation' => $dispensation,
            'scheduledPicket' => $dispensation->resolvedPicketAssignment(),
        ]);
    }

    public function confirm(ConfirmPicketPermitRequest $request, Dispensation $dispensation, ApprovalService $approvals): RedirectResponse
    {
        $this->authorize('confirmPicket', $dispensation);

        $approvals->picketConfirm(
            $dispensation,
            $request->user(),
            (bool) $request->validated('approved'),
            $request->validated('notes'),
            $request->validated('security_name'),
        );

        return back()->with('status', $request->boolean('approved') ? 'Surat izin disetujui dan siap dicetak.' : 'Surat izin ditolak.');
    }

    public function notifications(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        return view('shared.notifications', [
            'notifications' => Notification::with('dispensation')->where('user_id', $request->user()->id)
                ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', '%'.$search.'%')
                        ->orWhere('message', 'like', '%'.$search.'%')
                        ->orWhere('notification_type', 'like', '%'.$search.'%');
                }))
                ->latest()
                ->paginate(15)
                ->withQueryString(),
        ]);
    }
}
