<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStudentActivityDispensationRequest;
use App\Http\Requests\StoreStudentDispensationRequest;
use App\Models\Dispensation;
use App\Models\DispensationType;
use App\Models\SchoolSignatory;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Services\DispensationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DispensationController extends Controller
{
    public function index(Request $request): View
    {
        $studentId = $request->user()->student?->id;
        $search = $request->string('q')->trim()->toString();
        $kind = $request->string('kind')->trim()->toString();

        return view('siswa.dispensations.index', [
            'dispensations' => Dispensation::query()
                ->where(function ($query) use ($request, $studentId): void {
                    $query->where('applicant_user_id', $request->user()->id)
                        ->orWhereHas('recipients', fn ($recipients) => $recipients->where('student_id', $studentId));
                })
                ->when($kind !== '', fn ($query) => $query->where('letter_kind', $kind))
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($query) use ($search): void {
                        $query->where('title', 'like', '%'.$search.'%')
                            ->orWhere('status', 'like', '%'.$search.'%')
                            ->orWhereHas('type', fn ($type) => $type->where('name', 'like', '%'.$search.'%'));
                    });
                })
                ->with(['type', 'recipients.student.user', 'document'])
                ->latest()
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('siswa.dispensations.create', [
            'schoolSignatories' => SchoolSignatory::query()->where('is_active', true)->orderBy('position')->orderBy('name')->get(),
        ]);
    }

    public function createActivityDispensation(): View
    {
        return view('siswa.dispensations.create-activity', [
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

    public function show(Dispensation $dispensation): View
    {
        $this->authorize('view', $dispensation);

        return view('siswa.dispensations.show', [
            'dispensation' => $dispensation->load([
                'type',
                'picketAssignment.teacher.user',
                'recipients.student.user',
                'recipients.student.enrollments.class',
                'responsibles.teacher.user',
                'attachments',
                'approvals.reviewer',
                'document',
                'logs.user',
            ]),
        ]);
    }

    public function print(Request $request, Dispensation $dispensation): View
    {
        $this->authorize('view', $dispensation);
        abort_unless(in_array($dispensation->status, [
            Dispensation::STATUS_APPROVED,
            Dispensation::STATUS_PDF_GENERATED,
            Dispensation::STATUS_WAITING_ENDORSEMENT,
            Dispensation::STATUS_FINALIZED,
            Dispensation::STATUS_COMPLETED,
        ], true), 404);

        $dispensation->load([
            'applicant.teacher',
            'type',
            'picketAssignment.teacher.user',
            'recipients.student.user',
            'recipients.student.enrollments.class',
            'responsibles.teacher.user',
            'document',
            'approvals.reviewer',
        ]);

        if ($dispensation->isStudentPermit()) {
            return view('siswa.dispensations.print', [
                'dispensation' => $dispensation,
                'picketAssignment' => $dispensation->resolvedPicketAssignment(),
                'securitySignatory' => SchoolSignatory::query()
                    ->where('is_active', true)
                    ->whereRaw('LOWER(TRIM(position)) = ?', ['security'])
                    ->orderBy('id')
                    ->first(),
            ]);
        }

        // Jika siswa mencetak Surat Tugas / Kegiatan di akunnya, jadikan Surat Dispensasi Perorangan.
        $forStudent = $request->user()->isSiswa() ? $request->user()->student : null;

        return view('prints.official-letter', [
            'dispensation' => $dispensation,
            'document' => $dispensation->document,
            'forStudent' => $forStudent,
            'backUrl' => match (true) {
                $request->user()->isAdmin() => route('admin.dispensations.show', $dispensation),
                $request->user()->isGuru() => $dispensation->letter_kind === Dispensation::KIND_TEACHER_PERMIT
                    ? route('guru.teacher-permits.show', $dispensation)
                    : ($dispensation->letter_kind === Dispensation::KIND_TEACHER_DUTY
                        ? route('guru.activities.show', $dispensation)
                        : route('guru.dispensations.show', $dispensation)),
                default => route('siswa.dispensations.show', $dispensation),
            },
        ]);
    }

    public function download(Request $request, Dispensation $dispensation): Response
    {
        $printView = $this->print($request, $dispensation);
        $isStudentPermit = $dispensation->isStudentPermit();
        $filename = Str::slug($dispensation->document_number ?: $dispensation->title).'.pdf';

        if ($request->isMethod('post')) {
            abort_unless(! $isStudentPermit, 405);

            $data = $request->validate([
                'left_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
                'right_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
                'letterhead_name' => ['required', 'string', 'max:255'],
                'letterhead_school' => ['required', 'string', 'max:255'],
                'letterhead_address' => ['required', 'string', 'max:500'],
            ]);

            $printView->with([
                'letterheadName' => $data['letterhead_name'],
                'letterheadSchool' => $data['letterhead_school'],
                'letterheadAddress' => $data['letterhead_address'],
                'leftLogo' => $this->logoSource($request->file('left_logo'), public_path('images/icon/icon.png')),
                'rightLogo' => $this->logoSource($request->file('right_logo'), public_path('images/icon/yayasan.png')),
            ]);
        }

        return Pdf::loadHTML($printView->with('pdfMode', true)->render())
            ->setOption('chroot', public_path())
            ->setPaper($isStudentPermit ? 'a5' : 'a4')
            ->download($filename);
    }

    private function logoSource(?UploadedFile $file, string $fallback): string
    {
        if ($file === null) {
            return $fallback;
        }

        return 'data:'.$file->getMimeType().';base64,'.base64_encode($file->getContent());
    }

    public function store(StoreStudentDispensationRequest $request, DispensationService $service): RedirectResponse
    {
        $data = $request->validated();
        $data['student_ids'] = [$request->user()->student?->id];

        if (empty($data['student_ids'][0])) {
            return back()->withErrors(['student' => 'Profil siswa tidak ditemukan.']);
        }

        $service->createStudentPermit($request->user(), $data, $request->file('file'));

        return back()->with('status', 'Surat izin pribadi terkirim ke Wali Kelas.');
    }

    public function storeActivityDispensation(StoreStudentActivityDispensationRequest $request, DispensationService $service): RedirectResponse
    {
        if (! $request->user()->student) {
            return back()->withErrors(['student' => 'Profil siswa tidak ditemukan.']);
        }

        $dispensation = $service->createStudentDispensation(
            $request->user(),
            $request->validated(),
            $request->file('file'),
        );

        return redirect()->route('siswa.dispensations.show', $dispensation)
            ->with('status', 'Pengajuan dispensasi kegiatan berhasil dikirim ke Pembina / Guru Pembimbing terkait.');
    }
}
