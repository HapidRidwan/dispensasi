<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dispensation;
use App\Models\Student;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DashboardController extends Controller
{
    public function __construct(protected ReportService $reports) {}

    public function index(Request $request): View
    {
        $context = $this->reports->buildContext($request);
        $dispensations = $this->reports->queryByPeriod($context['start'], $context['end'])
            ->with(['applicant', 'type', 'recipients.student.user'])
            ->orderByDesc('date_start')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.dashboard.index', [
            ...$context,
            'dispensations' => $dispensations,
            'pending' => Dispensation::whereIn('status', ['SUBMITTED', 'TEACHER_VERIFIED', 'ADMIN_REVIEW'])->count(),
            'approved' => Dispensation::whereIn('status', ['APPROVED', 'PDF_GENERATED', 'WAITING_ENDORSEMENT', 'FINALIZED', 'COMPLETED'])->count(),
            'students' => Student::count(),
        ]);
    }

    public function print(Request $request): View
    {
        $context = $this->reports->buildContext($request);
        $dispensations = $this->reports->queryByPeriod($context['start'], $context['end'])
            ->with(['applicant', 'type', 'recipients.student.user'])
            ->orderBy('date_start')
            ->orderBy('id')
            ->get();

        return view('admin.dashboard.print', [
            ...$context,
            'dispensations' => $dispensations,
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $context = $this->reports->buildContext($request);
        $query = $this->reports->queryByPeriod($context['start'], $context['end']);
        $filename = 'laporan-dispensasi-'.$context['period'].'-'.$context['start']->toDateString().'-'.$context['end']->toDateString().'.xlsx';

        return $this->reports->streamDashboardExport(
            $query,
            $filename,
            $context,
            Dispensation::whereIn('status', ['SUBMITTED', 'TEACHER_VERIFIED', 'ADMIN_REVIEW'])->count(),
            Dispensation::whereIn('status', ['APPROVED', 'PDF_GENERATED', 'WAITING_ENDORSEMENT', 'FINALIZED', 'COMPLETED'])->count(),
            Student::count(),
        );
    }
}
