<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $activeMeta['label'] }} - {{ $periodLabel }}</title>
    <style>
        body { color: #172033; font-family: Arial, sans-serif; margin: 24px; }
        h1 { font-size: 20px; margin-bottom: 4px; }
        p { color: #475569; font-size: 12px; margin-top: 0; }
        button { margin-bottom: 16px; padding: 8px 14px; cursor: pointer; }
        table { border-collapse: collapse; font-size: 11px; width: 100%; }
        th, td { border: 1px solid #cbd5e1; padding: 7px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; }
        @media print {
            body { margin: 0; }
            button { display: none; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <button type="button" onclick="window.print()">Cetak</button>
    <h1>{{ $activeMeta['label'] }}</h1>
    <p>{{ $periodLabel }}: {{ $start->locale('id')->translatedFormat('d M Y') }} – {{ $end->locale('id')->translatedFormat('d M Y') }}</p>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Kategori Surat</th>
                <th>Judul / Keperluan</th>
                <th>Jenis</th>
                <th>Siswa / Guru Terkait</th>
                <th>Pengaju</th>
                <th>No. Surat</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $item)
                <tr>
                    <td>{{ $item->date_start->format('d-m-Y') }}{{ $item->date_end ? ' – '.$item->date_end->format('d-m-Y') : '' }}</td>
                    <td>{{ $item->letterKindLabel() }}</td>
                    <td>{{ $item->title }}</td>
                    <td>{{ $item->other_type ?: $item->type?->name }}</td>
                    <td>
                        @if($item->recipients->isNotEmpty())
                            @foreach($item->recipients as $recipient)
                                {{ $recipient->student?->user?->name }} ({{ $recipient->student?->nis }})@if(! $loop->last), @endif
                            @endforeach
                        @elseif($item->responsibles->isNotEmpty())
                            @foreach($item->responsibles as $responsible)
                                {{ $responsible->teacher?->user?->name }}@if(! $loop->last), @endif
                            @endforeach
                        @else
                            {{ $item->applicant?->name }}
                        @endif
                    </td>
                    <td>{{ $item->applicant?->name }}</td>
                    <td>{{ $item->document_number ?? '-' }}</td>
                    <td>{{ $item->status }}</td>
                </tr>
            @empty
                <tr><td colspan="8">Tidak ada data pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
