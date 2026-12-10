<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DispensationLog;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(protected ReportService $reports) {}

    public function index(Request $request): View
    {
        $tabs = $this->reports->reportTabs();
        $tab = array_key_exists($request->string('tab')->toString(), $tabs)
            ? $request->string('tab')->toString()
            : ReportService::TAB_TRAFFIC;
        $letterKind = $this->reports->letterKindForTab($tab);
        $search = $request->string('q')->trim()->toString();

        $context = $this->reports->buildContext($request, $letterKind);
        $baseQuery = $this->reports->queryByPeriod($context['start'], $context['end'], $letterKind, $search);

        $items = (clone $baseQuery)
            ->with(['applicant.teacher', 'type', 'picketAssignment.teacher.user', 'recipients.student.user', 'responsibles.teacher.user'])
            ->orderByDesc('date_start')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $byStatus = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $logs = DispensationLog::query()
            ->with(['user', 'dispensation'])
            ->when($letterKind !== null, fn ($query) => $query->whereHas('dispensation', fn ($q) => $q->where('letter_kind', $letterKind)))
            ->latest('created_at')
            ->limit(30)
            ->get();

        return view('admin.reports.index', [
            ...$context,
            'tabs' => $tabs,
            'activeTab' => $tab,
            'activeMeta' => $tabs[$tab],
            'letterKind' => $letterKind,
            'items' => $items,
            'byStatus' => $byStatus,
            'logs' => $logs,
            'search' => $search,
        ]);
    }

    public function print(Request $request): View
    {
        $tabs = $this->reports->reportTabs();
        $tab = array_key_exists($request->string('tab')->toString(), $tabs)
            ? $request->string('tab')->toString()
            : ReportService::TAB_TRAFFIC;
        $letterKind = $this->reports->letterKindForTab($tab);
        $search = $request->string('q')->trim()->toString();

        $context = $this->reports->buildContext($request, $letterKind);
        $items = $this->reports->queryByPeriod($context['start'], $context['end'], $letterKind, $search)
            ->with(['applicant.teacher', 'type', 'picketAssignment.teacher.user', 'recipients.student.user', 'responsibles.teacher.user'])
            ->orderBy('date_start')
            ->orderBy('id')
            ->get();

        return view('admin.reports.print', [
            ...$context,
            'activeTab' => $tab,
            'activeMeta' => $tabs[$tab],
            'items' => $items,
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $tabs = $this->reports->reportTabs();
        $tab = array_key_exists($request->string('tab')->toString(), $tabs)
            ? $request->string('tab')->toString()
            : ReportService::TAB_TRAFFIC;
        $letterKind = $this->reports->letterKindForTab($tab);
        $search = $request->string('q')->trim()->toString();

        $context = $this->reports->buildContext($request, $letterKind);
        $query = $this->reports->queryByPeriod($context['start'], $context['end'], $letterKind, $search);
        $filename = 'laporan-'.$tab.'-'.$context['period'].'-'.$context['start']->toDateString().'-'.$context['end']->toDateString().'.xlsx';

        return $this->reports->streamExcelExport($query, $filename, $tabs[$tab]['label']);
    }
}
