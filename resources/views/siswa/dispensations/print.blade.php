@php
    $pdfMode = $pdfMode ?? false;
    $student = $dispensation->recipients->first()?->student;
    $class = $student?->enrollments->first()?->class?->name ?? '-';
    $resolvedPicket = $picketAssignment ?? $dispensation->resolvedPicketAssignment();
    $picketApproval = $dispensation->approvals->first(fn ($approval) => $approval->stage === 'GURU_PIKET' && $approval->status === 'APPROVED');
    $picketTeacher = $resolvedPicket?->teacher?->user?->name
        ?: $picketApproval?->reviewer?->name;
    $securityName = $securitySignatory?->name;
    $securityPosition = $securitySignatory?->position;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Keterangan Izin - {{ $student?->user?->name ?? $dispensation->title }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #e8ebed; color: #24282b; font-family: Arial, Helvetica, sans-serif; }
        .toolbar { display: flex; align-items: center; justify-content: center; flex-wrap: wrap; gap: 12px; padding: 16px; }
        .toolbar a, .toolbar button { display: inline-flex; align-items: center; justify-content: center; min-height: 40px; border: 0; border-radius: 6px; color: white; cursor: pointer; font: 14px Arial, Helvetica, sans-serif; padding: 10px 18px; text-decoration: none; white-space: nowrap; }
        .toolbar a { background: #15803d; }
        .toolbar a:hover { background: #166534; }
        .toolbar button { background: #174a64; }
        .toolbar button:hover { background: #123a50; }
        .paper { width: 148mm; min-height: 210mm; margin: 0 auto 20px; padding: 10mm 11mm; background: white; box-shadow: 0 3px 18px #17212b24; }
        .paper-content { width: 100%; }
        .school-header { width: 100%; border-collapse: collapse; border-bottom: 2px solid #4b5357; text-align: center; }
        .school-header td { padding-bottom: 3mm; vertical-align: middle; }
        .school-header .logo-cell { width: 22mm; }
        .school-header img { display: block; width: 20mm; height: 20mm; margin: 0 auto; object-fit: contain; }
        .school-header p { margin: 0; font-size: 9pt; line-height: 1.35; }
        .school-header strong { display: block; margin: 1mm 0; font-size: 12pt; }
        .school-header .school-name { font-size: 10pt; font-weight: 700; }
        .address { padding: 2mm 0; border-bottom: 1px solid #8b9295; text-align: center; font-size: 8pt; }
        h1 { margin: 8mm 0 1mm; text-align: center; font-size: 13pt; }
        .subtitle { margin: 0 0 7mm; text-align: center; font-size: 10pt; }
        .selected { font-weight: 700; }
        .not-selected { text-decoration: line-through; }
        .intro, .closing { font-size: 9.5pt; line-height: 1.5; }
        .fields { width: 100%; margin: 3mm 0 12mm; border-collapse: separate; border-spacing: 0 3mm; font-size: 10pt; }
        .fields td { padding: 0; vertical-align: top; }
        .fields .label { width: 30mm; }
        .fields .separator { width: 4mm; }
        .value { min-height: 6mm; border-bottom: 1px dotted #73797c; font-weight: 600; overflow-wrap: anywhere; word-wrap: break-word; }
        .signature-row { width: 100%; margin-top: 9mm; border-collapse: collapse; table-layout: fixed; text-align: center; font-size: 9pt; }
        .signature-row td { width: 50%; padding: 0 9mm; vertical-align: top; }
        .signature { height: 34mm; }
        .signature-name { margin-top: 22mm; border-top: 1px solid #565b5e; padding-top: 1mm; }
        @page { size: A5 portrait; margin: 0; }
        @media print {
            body { background: white; }
            .toolbar { display: none; }
            .paper { width: 148mm; min-height: 210mm; margin: 0; box-shadow: none; }
        }
        @media screen and (max-width: 600px) {
            .paper { width: min(100%, 148mm); min-height: 0; padding: 7mm; }
            .school-header .logo-cell { width: 15mm; }
            .school-header img { width: 14mm; height: 14mm; }
            .school-header strong { font-size: 10pt; }
            .signature-row td { padding: 0 4mm; }
        }
        @if($pdfMode)
            body { background: white; }
            .paper { width: 148mm; min-height: 210mm; margin: 0; padding: 0; box-shadow: none; }
            .paper-content { width: 126mm; margin: 0 auto; padding: 10mm 0; }
        @endif
    </style>
</head>
<body>
    @unless($pdfMode)
        <div class="toolbar">
            <a href="{{ route('dispensations.download', $dispensation) }}" class="inline-block rounded bg-green-700 px-4 py-2 text-sm text-white">Unduh PDF</a>
            <button type="button" onclick="window.print()">Cetak Kartu Izin</button>
        </div>
    @endunless
    <main class="paper">
        <div class="paper-content">
            <header>
                <table class="school-header">
                    <tbody>
                        <tr>
                            <td class="logo-cell"><img src="{{ $pdfMode ? public_path('images/icon/icon.png') : asset('images/icon/icon.png') }}" alt="Logo sekolah"></td>
                            <td>
                                <p>YAYASAN PENDIDIKAN SUMEDANG</p>
                                <strong>SEKOLAH MENENGAH KEJURUAN</strong>
                                <p class="school-name">SMK INFORMATIKA SUMEDANG</p>
                            </td>
                            <td class="logo-cell"><img src="{{ $pdfMode ? public_path('images/icon/yayasan.png') : asset('images/icon/yayasan.png') }}" alt="Logo yayasan"></td>
                        </tr>
                    </tbody>
                </table>
            </header>
            <div class="address">Jalan Angkrek Situ No. 19 Sumedang 45323 · Telp. (0261) 202757</div>

            <h1>KETERANGAN IZIN</h1>
            <p class="subtitle"><span class="{{ $dispensation->permit_direction === 'KELUAR' ? 'selected' : 'not-selected' }}">KELUAR</span> / <span class="{{ $dispensation->permit_direction === 'MASUK' ? 'selected' : 'not-selected' }}">MASUK</span> KELAS</p>

            <p class="intro">Memberikan izin kepada:</p>
            <table class="fields">
                <tbody>
                    <tr><td class="label">Nama</td><td class="separator">:</td><td class="value">{{ $student?->user?->name ?? '-' }}</td></tr>
                    <tr><td class="label">Kelas</td><td class="separator">:</td><td class="value">{{ $class }}</td></tr>
                    <tr><td class="label">Hari, tanggal</td><td class="separator">:</td><td class="value">{{ ucfirst($dispensation->date_start->locale('id')->translatedFormat('l, d F Y')) }}</td></tr>
                    <tr><td class="label">Jam</td><td class="separator">:</td><td class="value">{{ $dispensation->time_start ? substr($dispensation->time_start, 0, 5) : '-' }}{{ $dispensation->time_end ? ' - '.substr($dispensation->time_end, 0, 5) : '' }}</td></tr>
                    <tr><td class="label">Judul / Keperluan</td><td class="separator">:</td><td class="value">{{ $dispensation->title }}</td></tr>
                    @if(filled($dispensation->reason))
                        <tr><td class="label">Alasan</td><td class="separator">:</td><td class="value">{{ $dispensation->reason }}</td></tr>
                    @endif
                </tbody>
            </table>

            <p class="closing">Demikian keterangan ini untuk digunakan sebagaimana mestinya.</p>
            <table class="signature-row">
                <tbody>
                    <tr>
                        <td>
                            <div class="signature">
                                <div>{{ $securityPosition ?: 'Security' }},</div>
                                <div class="signature-name">{{ $securityName ?: '( ................................ )' }}</div>
                            </div>
                        </td>
                        <td>
                            <div class="signature">
                                <div>Sumedang, {{ $dispensation->date_start->locale('id')->translatedFormat('d F Y') }}</div>
                                <div>Guru Piket,</div>
                                <div class="signature-name">{{ $picketTeacher ?? '( ................................ )' }}</div>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>