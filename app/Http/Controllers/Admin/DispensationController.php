<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreActivityDispensationRequest;
use App\Http\Requests\StoreStudentActivityDispensationRequest;
use App\Http\Requests\StoreTeacherPermitRequest;
use App\Models\Dispensation;
use App\Models\DispensationType;
use App\Models\SchoolSignatory;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Services\ApprovalService;
use App\Services\DispensationService;
use App\Services\DocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DispensationController extends Controller
{
    public function index(Request $request): View
    {
        $kind = $request->string('kind')->trim()->toString();
        $dispensations = Dispensation::query()
            ->with(['applicant', 'type', 'recipients.student.user', 'responsibles.teacher.user'])
            ->when($kind !== '', fn ($query) => $query->where('letter_kind', $kind))
            ->when($request->filled('q'), function ($query) use ($request): void {
                $search = $request->string('q')->trim()->toString();
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', '%'.$search.'%')
                        ->orWhere('status', 'like', '%'.$search.'%')
                        ->orWhere('document_number', 'like', '%'.$search.'%')
                        ->orWhereHas('applicant', fn ($user) => $user->where('name', 'like', '%'.$search.'%'))
                        ->orWhereHas('type', fn ($type) => $type->where('name', 'like', '%'.$search.'%'))
                        ->orWhereHas('recipients.student.user', fn ($user) => $user->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.dispensations.index', [
            'dispensations' => $dispensations,
        ]);
    }

    public function create(): View
    {
        return view('admin.dispensations.create', [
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

    public function store(StoreStudentActivityDispensationRequest $request, DispensationService $service): RedirectResponse
    {
        $dispensation = $service->createStudentDispensation(
            $request->user(),
            $request->validated(),
            $request->file('file'),
        );

        return redirect()->route('admin.dispensations.show', $dispensation)
            ->with('status', 'Dispensasi siswa dibuat dan disetujui.');
    }

    public function createTeacherPermit(): View
    {
        return view('admin.dispensations.create-teacher', [
            'types' => DispensationType::query()
                ->where('category', DispensationType::CATEGORY_TEACHER)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'teachers' => Teacher::query()->with('user')->where('is_active', true)->get(),
            'schoolSignatories' => SchoolSignatory::query()->where('is_active', true)->orderBy('position')->orderBy('name')->get(),
            'signatoryAssignments' => TeacherAssignment::activeSignatoryAssignments(),
        ]);
    }

    public function storeTeacherPermit(StoreTeacherPermitRequest $request, DispensationService $service): RedirectResponse
    {
        $data = $request->validated();
        $teacher = Teacher::with('user')->findOrFail((int) $data['teacher_id']);
        $data['teacher_user_id'] = $teacher->user_id;

        $dispensation = $service->createTeacherPermit(
            $request->user(),
            $data,
            $request->file('file'),
        );

        return redirect()->route('admin.dispensations.show', $dispensation)
            ->with('status', 'Dispensasi guru dibuat dan disetujui.');
    }

    public function createActivity(): View
    {
        return view('admin.dispensations.create-activity', [
            'types' => DispensationType::query()
                ->where('category', DispensationType::CATEGORY_ACTIVITY)
                ->whereNull('parent_id')
                ->where('is_active', true)
                ->with(['children' => fn ($query) => $query->where('is_active', true)])
                ->orderBy('name')
                ->get(),
            'students' => Student::query()->with(['user', 'enrollments.class'])->where('is_active', true)->orderBy('nis')->get(),
            'teachers' => Teacher::query()->with('user')->where('is_active', true)->get(),
            'schoolSignatories' => SchoolSignatory::query()->where('is_active', true)->orderBy('position')->orderBy('name')->get(),
            'signatoryAssignments' => TeacherAssignment::activeSignatoryAssignments(),
        ]);
    }

    public function storeActivity(StoreActivityDispensationRequest $request, DispensationService $service): RedirectResponse
    {
        $dispensation = $service->createActivity(
            $request->user(),
            $request->validated(),
            $request->file('file'),
        );

        return redirect()->route('admin.dispensations.show', $dispensation)
            ->with('status', 'Surat tugas dan dispensasi kegiatan dibuat dan disetujui.');
    }

    public function show(Dispensation $dispensation): View
    {
        return view('admin.dispensations.show', [
            'dispensation' => $dispensation->load([
                'applicant',
                'type',
                'picketAssignment.teacher.user',
                'recipients.student.user',
                'recipients.student.enrollments.class',
                'responsibles.teacher.user',
                'attachments',
                'approvals.reviewer',
                'document.endorsements',
                'logs.user',
            ]),
        ]);
    }

    public function approve(Request $request, Dispensation $dispensation, ApprovalService $approvals): RedirectResponse
    {
        $this->authorize('review', $dispensation);

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $approvals->adminReview($dispensation, $request->user(), true, $data['notes'] ?? null);

        return back()->with('status', 'Pengajuan disetujui Tata Usaha.');
    }

    public function reject(Request $request, Dispensation $dispensation, ApprovalService $approvals): RedirectResponse
    {
        $this->authorize('review', $dispensation);

        $request->validate(['notes' => ['required', 'string']]);

        $approvals->adminReview($dispensation, $request->user(), false, $request->notes);

        return back()->with('status', 'Pengajuan ditolak Tata Usaha.');
    }

    public function generateDocument(Request $request, Dispensation $dispensation, DocumentService $documents, ApprovalService $approvals): RedirectResponse
    {
        $this->authorize('review', $dispensation);

        $document = $documents->generate($dispensation);
        $approvals->markDocumentGenerated($dispensation, $request->user(), $document->document_number);

        return back()->with('status', 'Dokumen dibuat: '.$document->document_number);
    }
}
