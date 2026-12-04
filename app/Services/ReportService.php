<?php

namespace App\Services;

use App\Models\Dispensation;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportService
{
    public const TAB_TRAFFIC = 'traffic';

    public const TAB_STUDENT_PERMIT = 'student-permit';

    public const TAB_STUDENT_DISPENSATION = 'student-dispensation';

    public const TAB_TEACHER_PERMIT = 'teacher-permit';

    public const TAB_TEACHER_DUTY = 'teacher-duty';

    /**
     * @return array<string, array{label: string, kind: ?string, description: string}>
     */
    public function reportTabs(): array
    {
        return [
            self::TAB_TRAFFIC => [
                'label' => 'Trafik Gabungan',
                'kind' => null,
                'description' => 'Grafik trafik dan ringkasan gabungan seluruh jenis surat izin & dispensasi.',
            ],
            self::TAB_STUDENT_PERMIT => [
                'label' => 'Laporan Izin Siswa',
                'kind' => Dispensation::KIND_STUDENT_PERMIT,
                'description' => 'Laporan khusus surat izin pribadi siswa (keluar/masuk kelas oleh Guru Piket).',
            ],
            self::TAB_STUDENT_DISPENSATION => [
                'label' => 'Laporan Dispensasi Siswa',
                'kind' => Dispensation::KIND_STUDENT_DISPENSATION,
                'description' => 'Laporan khusus surat dispensasi kegiatan, lomba, acara, dan pengayaan siswa.',
            ],
            self::TAB_TEACHER_PERMIT => [
                'label' => 'Laporan Dispensasi Guru',
                'kind' => Dispensation::KIND_TEACHER_PERMIT,
                'description' => 'Laporan khusus surat izin / dispensasi dinas guru (menjenguk, keluarga, dinas).',
            ],
            self::TAB_TEACHER_DUTY => [
                'label' => 'Laporan Surat Tugas',
                'kind' => Dispensation::KIND_TEACHER_DUTY,
                'description' => 'Laporan khusus surat tugas guru mengantar/mendampingi siswa lomba atau acara.',
            ],
        ];
    }

    public function letterKindForTab(string $tab): ?string
    {
        return $this->reportTabs()[$tab]['kind'] ?? null;
    }

    /**
     * @return array{
     *     period: string,
     *     periodLabel: string,
     *     selectedDate: string,
     *     start: CarbonImmutable,
     *     end: CarbonImmutable,
     *     total: int,
     *     trend: Collection<int, array{
     *         label: string,
     *         total: int,
     *         percentage: int,
     *         student_permit: int,
     *         student_dispensation: int,
     *         teacher_permit: int,
     *         teacher_duty: int
     *     }>,
     *     kindTotals: array<string, int>
     * }
     */
    public function buildContext(Request $request, ?string $letterKind = null): array
    {
        $validated = $request->validate([
            'period' => ['nullable', 'in:day,week,month,year'],
            'date' => ['nullable', 'date'],
        ]);

        $period = $validated['period'] ?? 'day';
        $selectedDate = CarbonImmutable::parse($validated['date'] ?? today()->toDateString());

        $start = match ($period) {
            'day' => $selectedDate->startOfDay()->subDays(13),
            'week' => $selectedDate->startOfWeek()->subWeeks(11),
            'month' => $selectedDate->startOfMonth()->subMonths(11),
            'year' => $selectedDate->startOfYear()->subYears(4),
        };
        $end = match ($period) {
            'day' => $selectedDate->endOfDay(),
            'week' => $selectedDate->endOfWeek(),
            'month' => $selectedDate->endOfMonth(),
            'year' => $selectedDate->endOfYear(),
        };

        $step = match ($period) {
            'day' => '1 day',
            'week' => '1 week',
            'month' => '1 month',
            'year' => '1 year',
        };
        $cursor = match ($period) {
            'day' => $start->startOfDay(),
            'week' => $start->startOfWeek(),
            'month' => $start->startOfMonth(),
            'year' => $start->startOfYear(),
        };
        $lastBucket = match ($period) {
            'day' => $end->startOfDay(),
            'week' => $end->startOfWeek(),
            'month' => $end->startOfMonth(),
            'year' => $end->startOfYear(),
        };

        $buckets = [];
        foreach (CarbonPeriod::create($cursor, $step, $lastBucket) as $bucketDate) {
            $key = match ($period) {
                'day', 'week' => $bucketDate->format('Y-m-d'),
                'month' => $bucketDate->format('Y-m'),
                'year' => $bucketDate->format('Y'),
            };
            $buckets[$key] = [
                'label' => match ($period) {
                    'day', 'week' => $bucketDate->locale('id')->translatedFormat('d M'),
                    'month' => $bucketDate->locale('id')->translatedFormat('M Y'),
                    'year' => $bucketDate->format('Y'),
                },
                'total' => 0,
                'student_permit' => 0,
                'student_dispensation' => 0,
                'teacher_permit' => 0,
                'teacher_duty' => 0,
            ];
        }

        $rows = $this->queryByPeriod($start, $end, $letterKind)
            ->selectRaw('DATE(date_start) as period_date, letter_kind, COUNT(*) as total')
            ->groupBy('period_date', 'letter_kind')
            ->get();

        $kindTotals = [
            Dispensation::KIND_STUDENT_PERMIT => 0,
            Dispensation::KIND_STUDENT_DISPENSATION => 0,
            Dispensation::KIND_TEACHER_PERMIT => 0,
            Dispensation::KIND_TEACHER_DUTY => 0,
        ];

        foreach ($rows as $row) {
            $date = CarbonImmutable::parse($row->period_date);
            $key = match ($period) {
                'day' => $date->format('Y-m-d'),
                'week' => $date->startOfWeek()->format('Y-m-d'),
                'month' => $date->format('Y-m'),
                'year' => $date->format('Y'),
            };

            $count = (int) $row->total;
            $kind = $row->letter_kind ?: Dispensation::KIND_STUDENT_PERMIT;

            if (array_key_exists($kind, $kindTotals)) {
                $kindTotals[$kind] += $count;
            }

            if (array_key_exists($key, $buckets)) {
                $buckets[$key]['total'] += $count;
                match ($kind) {
                    Dispensation::KIND_STUDENT_PERMIT => $buckets[$key]['student_permit'] += $count,
                    Dispensation::KIND_STUDENT_DISPENSATION => $buckets[$key]['student_dispensation'] += $count,
                    Dispensation::KIND_TEACHER_PERMIT => $buckets[$key]['teacher_permit'] += $count,
                    Dispensation::KIND_TEACHER_DUTY => $buckets[$key]['teacher_duty'] += $count,
                    default => null,
                };
            }
        }

        $maximum = max(1, ...array_column($buckets, 'total'));
        $trend = collect($buckets)->map(fn (array $bucket): array => [
            ...$bucket,
            'percentage' => (int) round(($bucket['total'] / $maximum) * 100),
        ])->values();

        $periodName = [
            'day' => 'Harian',
            'week' => 'Mingguan',
            'month' => 'Bulanan',
            'year' => 'Tahunan',
        ][$period];

        $range = match ($period) {
            'day' => '14 hari',
            'week' => '12 minggu',
            'month' => '12 bulan',
            'year' => '5 tahun',
        };

        return [
            'period' => $period,
            'periodLabel' => $periodName.' · '.$range.' terakhir',
            'selectedDate' => $selectedDate->toDateString(),
            'start' => $start,
            'end' => $end,
            'total' => array_sum(array_column($buckets, 'total')),
            'trend' => $trend,
            'kindTotals' => $kindTotals,
        ];
    }

    public function queryByPeriod(CarbonImmutable $start, CarbonImmutable $end, ?string $letterKind = null, ?string $search = null): Builder
    {
        return Dispensation::query()
            ->where('date_start', '>=', $start->toDateString())
            ->where('date_start', '<', $end->addDay()->toDateString())
            ->when($letterKind !== null && $letterKind !== '', fn ($query) => $query->where('letter_kind', $letterKind))
            ->when($search !== null && $search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', '%'.$search.'%')
                        ->orWhere('status', 'like', '%'.$search.'%')
                        ->orWhere('document_number', 'like', '%'.$search.'%')
                        ->orWhereHas('applicant', fn ($user) => $user->where('name', 'like', '%'.$search.'%'))
                        ->orWhereHas('type', fn ($type) => $type->where('name', 'like', '%'.$search.'%'))
                        ->orWhereHas('recipients.student.user', fn ($user) => $user->where('name', 'like', '%'.$search.'%'));
                });
            });
    }

    public function streamExcelExport(Builder $query, string $filename, string $sheetTitle = 'Laporan'): StreamedResponse
    {
        $rowsQuery = (clone $query)
            ->with(['applicant.teacher', 'type', 'recipients.student.user'])
            ->orderBy('date_start')
            ->orderBy('id');

        return response()->streamDownload(function () use ($rowsQuery, $sheetTitle): void {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle(mb_substr($sheetTitle, 0, 31));
            $headings = ['Tanggal Mulai', 'Tanggal Selesai', 'Kategori Surat', 'Judul', 'Jenis', 'Nama Siswa / Guru', 'NIS / NIP', 'Pengaju', 'Tujuan', 'Status'];
            $sheet->fromArray($headings, null, 'A1');
            $sheet->getStyle('A1:J1')->getFont()->setBold(true);
            $sheet->freezePane('A2');

            $row = 2;
            foreach ($rowsQuery->lazy(250) as $dispensation) {
                $recipients = $dispensation->recipients;
                $studentNames = $recipients->map(fn ($recipient) => $recipient->student?->user?->name)->filter()->implode(', ');
                $studentNumbers = $recipients->map(fn ($recipient) => $recipient->student?->nis)->filter()->implode(', ');

                if ($studentNames === '' && in_array($dispensation->letter_kind, [Dispensation::KIND_TEACHER_PERMIT, Dispensation::KIND_TEACHER_DUTY], true)) {
                    $studentNames = $dispensation->applicant?->name ?? '';
                    $studentNumbers = $dispensation->applicant?->teacher?->nip ?? '';
                }

                $values = [
                    $dispensation->date_start?->format('Y-m-d') ?? '',
                    $dispensation->date_end?->format('Y-m-d') ?? '',
                    $dispensation->letterKindLabel(),
                    $dispensation->title,
                    $dispensation->other_type ?: $dispensation->type?->name,
                    $studentNames,
                    $studentNumbers,
                    $dispensation->applicant?->name,
                    $dispensation->destination ?: $dispensation->address,
                    $dispensation->status,
                ];

                foreach ($values as $column => $value) {
                    $sheet->setCellValueExplicit(
                        chr(65 + $column).$row,
                        (string) ($value ?? ''),
                        DataType::TYPE_STRING,
                    );
                }

                $row++;
            }

            foreach (range('A', 'J') as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @param  array{
     *     periodLabel: string,
     *     start: CarbonImmutable,
     *     end: CarbonImmutable,
     *     total: int,
     *     trend: Collection<int, array<string, int|string>>,
     *     kindTotals: array<string, int>
     * }  $context
     */
    public function streamDashboardExport(
        Builder $query,
        string $filename,
        array $context,
        int $pending,
        int $approved,
        int $students,
    ): StreamedResponse {
        $rowsQuery = (clone $query)
            ->with(['applicant.teacher', 'type', 'recipients.student.user'])
            ->orderBy('date_start')
            ->orderBy('id');

        return response()->streamDownload(function () use ($rowsQuery, $context, $pending, $approved, $students): void {
            $spreadsheet = new Spreadsheet;
            $summary = $spreadsheet->getActiveSheet();
            $summary->setTitle('Ringkasan Analitik');
            $summary->fromArray([
                ['Analitik Dashboard Tata Usaha'],
                ['Periode', $context['periodLabel']],
                ['Rentang tanggal', $context['start']->toDateString().' s.d. '.$context['end']->toDateString()],
                [],
                ['Metrik', 'Jumlah'],
                ['Pengajuan menunggu', $pending],
                ['Pengajuan disetujui', $approved],
                ['Total siswa', $students],
                ['Pengajuan dalam periode', $context['total']],
                [],
                ['Jenis Surat', 'Jumlah'],
                ['Surat Izin Siswa', $context['kindTotals'][Dispensation::KIND_STUDENT_PERMIT]],
                ['Dispensasi Siswa', $context['kindTotals'][Dispensation::KIND_STUDENT_DISPENSATION]],
                ['Dispensasi Guru', $context['kindTotals'][Dispensation::KIND_TEACHER_PERMIT]],
                ['Surat Tugas', $context['kindTotals'][Dispensation::KIND_TEACHER_DUTY]],
                [],
                ['Tren Periode', 'Total', 'Surat Izin Siswa', 'Dispensasi Siswa', 'Dispensasi Guru', 'Surat Tugas'],
            ], null, 'A1');

            $summary->getStyle('A1:B1')->getFont()->setBold(true);
            $summary->getStyle('A5:B5')->getFont()->setBold(true);
            $summary->getStyle('A11:B11')->getFont()->setBold(true);
            $summary->getStyle('A17:F17')->getFont()->setBold(true);

            $trendRow = 18;
            foreach ($context['trend'] as $point) {
                $summary->fromArray([[
                    $point['label'],
                    $point['total'],
                    $point['student_permit'],
                    $point['student_dispensation'],
                    $point['teacher_permit'],
                    $point['teacher_duty'],
                ]], null, 'A'.$trendRow);
                $trendRow++;
            }

            $details = $spreadsheet->createSheet();
            $details->setTitle('Rincian Dispensasi');
            $this->populateDispensationSheet($details, $rowsQuery);

            foreach ($spreadsheet->getAllSheets() as $sheet) {
                foreach (range('A', $sheet === $details ? 'J' : 'F') as $column) {
                    $sheet->getColumnDimension($column)->setAutoSize(true);
                }
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function populateDispensationSheet(Worksheet $sheet, Builder $rowsQuery): void
    {
        $headings = ['Tanggal Mulai', 'Tanggal Selesai', 'Kategori Surat', 'Judul', 'Jenis', 'Nama Siswa / Guru', 'NIS / NIP', 'Pengaju', 'Tujuan', 'Status'];
        $sheet->fromArray($headings, null, 'A1');
        $sheet->getStyle('A1:J1')->getFont()->setBold(true);
        $sheet->freezePane('A2');

        $row = 2;
        foreach ($rowsQuery->lazy(250) as $dispensation) {
            $recipients = $dispensation->recipients;
            $studentNames = $recipients->map(fn ($recipient) => $recipient->student?->user?->name)->filter()->implode(', ');
            $studentNumbers = $recipients->map(fn ($recipient) => $recipient->student?->nis)->filter()->implode(', ');

            if ($studentNames === '' && in_array($dispensation->letter_kind, [Dispensation::KIND_TEACHER_PERMIT, Dispensation::KIND_TEACHER_DUTY], true)) {
                $studentNames = $dispensation->applicant?->name ?? '';
                $studentNumbers = $dispensation->applicant?->teacher?->nip ?? '';
            }

            $values = [
                $dispensation->date_start?->format('Y-m-d') ?? '',
                $dispensation->date_end?->format('Y-m-d') ?? '',
                $dispensation->letterKindLabel(),
                $dispensation->title,
                $dispensation->other_type ?: $dispensation->type?->name,
                $studentNames,
                $studentNumbers,
                $dispensation->applicant?->name,
                $dispensation->destination ?: $dispensation->address,
                $dispensation->status,
            ];

            foreach ($values as $column => $value) {
                $sheet->setCellValueExplicit(
                    chr(65 + $column).$row,
                    (string) ($value ?? ''),
                    DataType::TYPE_STRING,
                );
            }

            $row++;
        }
    }
}
