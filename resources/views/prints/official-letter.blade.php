@php
    $pdfMode = $pdfMode ?? false;
    $letterheadName = $letterheadName ?? 'YAYASAN PENDIDIKAN SUMEDANG (YPS)';
    $letterheadSchool = $letterheadSchool ?? 'SMK INFORMATIKA SUMEDANG';
    $letterheadAddress = $letterheadAddress ?? 'Jalan Angkrek Situ No. 19 Sumedang 45323 · Telp. (0261) 202757';
    $leftLogo = $leftLogo ?? ($pdfMode ? public_path('images/icon/icon.png') : asset('images/icon/icon.png'));
    $rightLogo = $rightLogo ?? ($pdfMode ? public_path('images/icon/yayasan.png') : asset('images/icon/yayasan.png'));
    $isTeacherPermit = $dispensation->letter_kind === \App\Models\Dispensation::KIND_TEACHER_PERMIT;
    $isTeacherDuty = $dispensation->letter_kind === \App\Models\Dispensation::KIND_TEACHER_DUTY && ! $forStudent;
    $responsibles = $dispensation->responsibles ?? collect();
    $signatureDetails = collect($dispensation->signature_details ?? []);
    if ($isTeacherDuty) {
        $responsibilityLabels = [
            'PENANGGUNG_JAWAB' => 'Penanggung Jawab',
            'PEMBIMBING' => 'Pembimbing',
            'PENDAMPING' => 'Pendamping',
        ];
        $responsibleSignatures = $responsibles
            ->map(fn ($responsible) => [
                'position' => $responsibilityLabels[$responsible->responsibility_type]
                    ?? ucwords(str_replace('_', ' ', mb_strtolower($responsible->responsibility_type))),
                'name' => $responsible->teacher?->user?->name,
            ])
            ->filter(fn (array $signatory) => filled($signatory['name']));

        if ($responsibleSignatures->isEmpty() && filled($dispensation->applicant?->name)) {
            $responsibleSignatures->push([
                'position' => 'Pendamping',
                'name' => $dispensation->applicant->name,
            ]);
        }

        $signatureDetails = $signatureDetails->concat($responsibleSignatures);
    }
    $signatureDetails = $signatureDetails
        ->unique(fn (array $signatory) => mb_strtolower($signatory['position'].'|'.$signatory['name']))
        ->values();
    if ($signatureDetails->isEmpty()) {
        $signatureDetails = collect([[
            'position' => 'Kepala Sekolah / Tata Usaha',
            'name' => '( ...................................... )',
        ]]);
    }
    $signatureColumns = $signatureDetails->count() === 3 ? 3 : 2;
    $signatureRows = $signatureDetails->chunk($signatureColumns);
    $recipients = $dispensation->recipients ?? collect();
    $docNumber = $document?->document_number ?? $dispensation->document_number ?? 'Belum Bernomor (Draft)';
    $docDate = ($document?->generated_at ?? $dispensation->updated_at ?? now())->locale('id')->translatedFormat('d F Y');
    $hasStudentAppendix = ! $isTeacherPermit && ! $isTeacherDuty && ! $forStudent && $recipients->isNotEmpty();
    $teacherProfile = $dispensation->applicant?->teacher;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $docNumber }} — {{ $dispensation->title }}</title>
    <style>
        * { box-sizing: border-box; }
        @page { size: A4 portrait; margin: 16mm 18mm; }
        body { background: #e5e7eb; color: #111827; font: 13.5px "Times New Roman", serif; margin: 0; }
        h1, h2, p { margin: 0; }
        .toolbar { background: #fff; border-bottom: 1px solid #d1d5db; display: grid; gap: 14px; margin: 0 auto 24px; max-width: 900px; padding: 16px 20px; }
        .toolbar-heading { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
        .toolbar-title { font: 600 16px Arial, sans-serif; }
        .toolbar-description, .field-label, .field-help { font: 12px Arial, sans-serif; color: #4b5563; }
        .toolbar-fields { display: grid; gap: 12px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .field { display: grid; gap: 5px; }
        .field-label { font-weight: 600; color: #111827; }
        .field input[type="text"], .field input[type="file"] { border: 1px solid #9ca3af; border-radius: 4px; font: 13px Arial, sans-serif; min-width: 0; padding: 7px 9px; width: 100%; }
        .field-error { color: #b91c1c; min-height: 14px; font: 12px Arial, sans-serif; }
        .toolbar-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .toolbar a, .toolbar button { background: #1d4ed8; border: 0; border-radius: 4px; color: #fff; cursor: pointer; font: 13px Arial, sans-serif; padding: 9px 14px; text-decoration: none; }
        .toolbar a { background: #4b5563; }
        .paper { background: #fff; margin: 0 auto 24px; max-width: 210mm; min-height: 297mm; padding: 16mm 18mm; box-shadow: 0 3px 16px rgba(0, 0, 0, .08); }
        .page-break { page-break-before: always; break-before: page; }
        .letterhead { border-collapse: collapse; margin-bottom: 10px; table-layout: fixed; width: 100%; text-align: center; }
        .letterhead td { vertical-align: middle; }
        .letterhead-logo-cell { width: 14%; }
        .letterhead-copy { padding: 0 5px; width: 72%; }
        .letterhead-logo { display: block; height: 62px; margin: 0 auto; object-fit: contain; width: 62px; }
        .letterhead-name { font-size: 13px; font-weight: 700; line-height: 1.2; text-transform: uppercase; }
        .letterhead-school { font-size: 16px; font-weight: 700; line-height: 1.2; text-transform: uppercase; }
        .letterhead-address { font-size: 9.5px; line-height: 1.25; margin-top: 3px; }
        .letterhead-rule { border-bottom: 3px double #111827; height: 5px; margin-bottom: 18px; }
        .doc-title { text-align: center; margin: 12px 0 18px; }
        .doc-title h2 { font-size: 15.5px; font-weight: 700; text-decoration: underline; text-transform: uppercase; letter-spacing: .5px; }
        .doc-title p { font-size: 13px; margin-top: 3px; }
        .letter-date { margin: 12px 0 14px; text-align: right; }
        .metadata { border-collapse: collapse; margin-bottom: 16px; }
        .metadata td { padding: 2px 6px 2px 0; vertical-align: top; }
        .metadata td:first-child { min-width: 90px; }
        .metadata td:nth-child(2) { padding-right: 8px; }
        .recipient { line-height: 1.5; margin-bottom: 16px; }
        .subject { font-weight: 700; text-decoration: underline; }
        .body-copy { line-height: 1.6; margin: 0 0 12px; text-align: justify; }
        .indent { text-indent: 34px; }
        .details-table { border-collapse: collapse; margin: 8px 0 16px 24px; width: calc(100% - 24px); }
        .details-table td { padding: 3px 8px 3px 0; vertical-align: top; }
        .details-table td:first-child { width: 175px; }
        .details-table td:nth-child(2) { width: 14px; }
        .data-grid { border-collapse: collapse; margin: 10px 0 18px; width: 100%; font-size: 12.5px; }
        .data-grid thead { display: table-header-group; }
        .data-grid tr { page-break-inside: avoid; }
        .data-grid th, .data-grid td { border: 1px solid #374151; padding: 6px 8px; text-align: left; vertical-align: top; }
        .data-grid th { background: #f3f4f6; font-weight: 700; }
        .signatures { border-collapse: collapse; break-inside: avoid; margin-top: 32px; table-layout: fixed; width: 100%; }
        .signatures td { padding: 0 8px; vertical-align: top; }
        .signatures.columns-2 td { width: 50%; }
        .signatures.columns-3 td { width: 33.333%; }
        .signatures td.signature-full-width { width: 100%; }
        .signatures.columns-3 .signature { font-size: 12px; }
        .signature { break-inside: avoid; line-height: 1.35; min-height: 110px; text-align: center; }
        .signature-single { margin: 0 auto; width: 220px; }
        .signature-space { height: 62px; }
        .signature-name { font-weight: 700; text-decoration: underline; }
        @media (max-width: 700px) {
            .toolbar-fields { grid-template-columns: 1fr; }
            .paper { min-height: 0; padding: 20px 16px; }
            .letterhead-logo { height: 46px; width: 46px; }
        }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .paper { margin: 0; max-width: none; min-height: 0; padding: 0; box-shadow: none; }
        }
        @if($pdfMode)
            body { background: #fff; }
            .paper { margin: 0; max-width: none; min-height: 0; padding: 0; box-shadow: none; }
        @endif
    </style>
</head>
<body>
    @unless($pdfMode)
    <form class="toolbar" aria-label="Pengaturan cetak surat" method="POST" action="{{ route('dispensations.download', $dispensation) }}" enctype="multipart/form-data">
        @csrf
        <div class="toolbar-heading">
            <div>
                <h1 class="toolbar-title">Pratinjau &amp; Cetak {{ $forStudent ? 'Surat Dispensasi Siswa' : $dispensation->letterKindLabel() }}</h1>
                <p class="toolbar-description">Kop surat resmi sekolah otomatis menyesuaikan jenis surat.</p>
            </div>
            <div class="toolbar-actions">
                <a href="{{ $backUrl }}">Kembali</a>
                <button type="submit">Unduh PDF</button>
                <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
            </div>
        </div>
        <div class="toolbar-fields">
            <label class="field">
                <span class="field-label">Logo kiri (default icon.png)</span>
                <input type="file" name="left_logo" accept="image/png,image/jpeg,image/webp" data-logo-input="left-logo">
                <span class="field-error" data-logo-error="left-logo" role="status"></span>
            </label>
            <label class="field">
                <span class="field-label">Logo kanan (default yayasan.png)</span>
                <input type="file" name="right_logo" accept="image/png,image/jpeg,image/webp" data-logo-input="right-logo">
                <span class="field-error" data-logo-error="right-logo" role="status"></span>
            </label>
            <label class="field">
                <span class="field-label">Nama Yayasan</span>
                <input type="text" name="letterhead_name" value="{{ $letterheadName }}" maxlength="255" data-letterhead-input="letterhead-name">
            </label>
            <label class="field">
                <span class="field-label">Nama Sekolah</span>
                <input type="text" name="letterhead_school" value="{{ $letterheadSchool }}" maxlength="255" data-letterhead-input="letterhead-school">
            </label>
            <label class="field" style="grid-column: 1 / -1;">
                <span class="field-label">Alamat &amp; Kontak Sekolah</span>
                <input type="text" name="letterhead_address" value="{{ $letterheadAddress }}" maxlength="500" data-letterhead-input="letterhead-address">
            </label>
        </div>
    </form>
    @endunless

    <main class="paper">
        <table class="letterhead">
            <colgroup><col style="width: 14%;"><col style="width: 72%;"><col style="width: 14%;"></colgroup>
            <tbody>
                <tr>
                    <td class="letterhead-logo-cell"><img class="letterhead-logo" id="left-logo" data-letterhead-logo="left-logo" src="{{ $leftLogo }}" alt="Logo sekolah"></td>
                    <td class="letterhead-copy">
                        <p class="letterhead-name" id="letterhead-name" data-letterhead-field="letterhead-name">{{ $letterheadName }}</p>
                        <p class="letterhead-school" id="letterhead-school" data-letterhead-field="letterhead-school">{{ $letterheadSchool }}</p>
                        <p class="letterhead-address" id="letterhead-address" data-letterhead-field="letterhead-address">{{ $letterheadAddress }}</p>
                    </td>
                    <td class="letterhead-logo-cell"><img class="letterhead-logo" id="right-logo" data-letterhead-logo="right-logo" src="{{ $rightLogo }}" alt="Logo yayasan"></td>
                </tr>
            </tbody>
        </table>
        <div class="letterhead-rule"></div>

        @if($isTeacherPermit)
            <p class="letter-date">Sumedang, {{ $docDate }}</p>
            <table class="metadata">
                <tbody>
                    <tr><td>Nomor</td><td>:</td><td>{{ $docNumber }}</td></tr>
                    <tr><td>Lampiran</td><td>:</td><td>-</td></tr>
                    <tr><td>Perihal</td><td>:</td><td class="subject">Surat Izin / Dispensasi Guru ({{ $dispensation->other_type ?: $dispensation->type?->name }}) — {{ $dispensation->title }}</td></tr>
                </tbody>
            </table>

            <div class="recipient">
                <p>Yth. Bapak/Ibu Wakil Kepala Sekolah / Guru Piket / Pihak Terkait</p>
                <p>di SMK Informatika Sumedang</p>
            </div>

            <p class="body-copy indent">Dengan hormat,</p>
            <p class="body-copy indent">
                Yang bertanda tangan / menerangkan di bawah ini menerangkan bahwa Guru SMK Informatika Sumedang berikut ini diberikan izin / dispensasi dinas untuk keperluan <strong>{{ $dispensation->title }}</strong>:
            </p>

            <table class="details-table">
                <tbody>
                    <tr><td>Nama Guru</td><td>:</td><td><strong>{{ $dispensation->applicant?->name ?? '-' }}</strong></td></tr>
                    <tr><td>NIP / NUPTK</td><td>:</td><td>{{ $teacherProfile?->nip ?: '-' }}</td></tr>
                    <tr><td>Jabatan</td><td>:</td><td>{{ $teacherProfile?->position ?: 'Guru' }}</td></tr>
                    <tr><td>Jenis Keperluan</td><td>:</td><td>{{ $dispensation->other_type ?: $dispensation->type?->name ?? '-' }}</td></tr>
                    <tr>
                        <td>Hari / Tanggal</td><td>:</td>
                        <td>{{ $dispensation->date_start?->locale('id')->translatedFormat('l, d F Y') }}{{ $dispensation->date_end ? ' s.d. '.$dispensation->date_end->locale('id')->translatedFormat('l, d F Y') : '' }}</td>
                    </tr>
                    <tr><td>Waktu</td><td>:</td><td>{{ $dispensation->time_start ? substr($dispensation->time_start, 0, 5) : '-' }}{{ $dispensation->time_end ? ' – '.substr($dispensation->time_end, 0, 5) : '' }}</td></tr>
                    <tr><td>Alamat / Tujuan</td><td>:</td><td>{{ $dispensation->address ?: $dispensation->destination ?: $dispensation->location ?: '-' }}</td></tr>
                    <tr><td>Kelas / Jam Mengajar yang Ditinggalkan</td><td>:</td><td>{{ $dispensation->missed_classes ?: '-' }}</td></tr>
                    @if(filled($dispensation->reason))
                        <tr><td>Keterangan / Alasan</td><td>:</td><td>{{ $dispensation->reason }}</td></tr>
                    @endif
                </tbody>
            </table>

            <p class="body-copy indent">
                Demikian surat dinas izin/dispensasi guru ini dibuat untuk dipergunakan sebagaimana mestinya. Atas perhatian dan kerja samanya kami ucapkan terima kasih.
            </p>

        @elseif($isTeacherDuty)
            <div class="doc-title">
                <h2>SURAT TUGAS</h2>
                <p>Nomor: {{ $docNumber }}</p>
                <p>{{ $dispensation->title }}</p>
            </div>

            <p class="body-copy indent">
                Kepala SMK Informatika Sumedang dengan ini menugaskan kepada Bapak/Ibu Guru berikut untuk melaksanakan pendampingan / pengantaran peserta didik pada kegiatan <strong>{{ $dispensation->title }}</strong> ({{ $dispensation->other_type ?: $dispensation->type?->name }}):
            </p>

            <table class="details-table">
                <tbody>
                    <tr>
                        <td>Hari / Tanggal</td><td>:</td>
                        <td>{{ $dispensation->date_start?->locale('id')->translatedFormat('l, d F Y') }}{{ $dispensation->date_end ? ' s.d. '.$dispensation->date_end->locale('id')->translatedFormat('l, d F Y') : '' }}</td>
                    </tr>
                    <tr><td>Waktu</td><td>:</td><td>{{ $dispensation->time_start ? substr($dispensation->time_start, 0, 5) : '-' }}{{ $dispensation->time_end ? ' – '.substr($dispensation->time_end, 0, 5) : '' }}</td></tr>
                    <tr><td>Tempat / Lokasi</td><td>:</td><td>{{ $dispensation->location ?: $dispensation->destination ?: '-' }}</td></tr>
                    @if($dispensation->address)
                        <tr><td>Alamat</td><td>:</td><td>{{ $dispensation->address }}</td></tr>
                    @endif
                    @if(filled($dispensation->reason))
                        <tr><td>Keperluan / Uraian</td><td>:</td><td>{{ $dispensation->reason }}</td></tr>
                    @endif
                    @if($recipients->isNotEmpty())
                        <tr><td>Peserta Didik</td><td>:</td><td>Daftar {{ $recipients->count() }} siswa tercantum pada lampiran lembar terpisah.</td></tr>
                    @endif
                </tbody>
            </table>

            <p class="body-copy indent">
                Demikian Surat Tugas ini dibuat agar dilaksanakan dengan penuh tanggung jawab serta melaporkan hasil pelaksanaan tugas kepada Kepala Sekolah / Tata Usaha.
            </p>
        @else
            <p class="letter-date">Sumedang, {{ $docDate }}</p>
            <table class="metadata">
                <tbody>
                    <tr><td>Nomor</td><td>:</td><td>{{ $docNumber }}</td></tr>
                    <tr><td>Lampiran</td><td>:</td><td>-</td></tr>
                    <tr><td>Perihal</td><td>:</td><td class="subject">Dispensasi Kegiatan Siswa ({{ $dispensation->other_type ?: $dispensation->type?->name }}) — {{ $dispensation->title }}</td></tr>
                </tbody>
            </table>

            <div class="recipient">
                <p>Yth. Bapak/Ibu Guru Pengajar / Wali Kelas</p>
                <p>di SMK Informatika Sumedang</p>
            </div>

            <p class="body-copy indent">Dengan hormat,</p>
            <p class="body-copy indent">
                Sehubungan dengan pelaksanaan kegiatan / perlombaan <strong>{{ $dispensation->title }}</strong>, bersama ini kami mohon izin dispensasi meninggalkan pembelajaran di kelas bagi peserta didik{{ $hasStudentAppendix ? ' yang tercantum pada lampiran surat ini' : ' berikut' }}:
            </p>

            @if($forStudent)
                @php
                    $studentClass = $forStudent->enrollments->firstWhere('is_active', true)?->class?->name ?? '-';
                @endphp
                <table class="data-grid">
                    <thead>
                        <tr>
                            <th style="width: 40px;">No</th>
                            <th>Nama Lengkap</th>
                            <th style="width: 120px;">NIS</th>
                            <th style="width: 140px;">Kelas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>1</td>
                            <td>{{ $forStudent->user?->name ?? '-' }}</td>
                            <td>{{ $forStudent->nis }}</td>
                            <td>{{ $studentClass }}</td>
                        </tr>
                    </tbody>
                </table>
            @elseif(! $hasStudentAppendix)
                <table class="data-grid">
                    <thead>
                        <tr>
                            <th style="width: 40px;">No</th>
                            <th>Nama Lengkap</th>
                            <th style="width: 120px;">NIS</th>
                            <th style="width: 140px;">Kelas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recipients as $index => $recipient)
                            @php
                                $recipientClass = $recipient->student?->enrollments->firstWhere('is_active', true)?->class?->name ?? '-';
                            @endphp
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $recipient->student?->user?->name ?? '-' }}</td>
                                <td>{{ $recipient->student?->nis ?? '-' }}</td>
                                <td>{{ $recipientClass }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td>1</td>
                                <td>{{ $dispensation->applicant?->name ?? '-' }}</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif

            <table class="details-table">
                <tbody>
                    <tr><td>Jenis Kegiatan</td><td>:</td><td>{{ $dispensation->other_type ?: $dispensation->type?->name ?? '-' }}</td></tr>
                    <tr>
                        <td>Hari / Tanggal</td><td>:</td>
                        <td>{{ $dispensation->date_start?->locale('id')->translatedFormat('l, d F Y') }}{{ $dispensation->date_end ? ' s.d. '.$dispensation->date_end->locale('id')->translatedFormat('l, d F Y') : '' }}</td>
                    </tr>
                    <tr><td>Waktu</td><td>:</td><td>{{ $dispensation->time_start ? substr($dispensation->time_start, 0, 5) : '-' }}{{ $dispensation->time_end ? ' – '.substr($dispensation->time_end, 0, 5) : '' }}</td></tr>
                    <tr><td>Tempat / Tujuan</td><td>:</td><td>{{ $dispensation->destination ?: $dispensation->location ?: '-' }}</td></tr>
                    @if($dispensation->address)
                        <tr><td>Alamat</td><td>:</td><td>{{ $dispensation->address }}</td></tr>
                    @endif
                    @if(filled($dispensation->reason))
                        <tr><td>Keperluan</td><td>:</td><td>{{ $dispensation->reason }}</td></tr>
                    @endif
                </tbody>
            </table>

            <p class="body-copy indent">
                Demikian surat dispensasi ini kami sampaikan. Atas perhatian dan kerja sama Bapak/Ibu, kami ucapkan terima kasih.
            </p>
        @endif

        <table class="signatures columns-{{ $signatureColumns }}" aria-label="Tanda tangan">
            <tbody>
                @foreach($signatureRows as $signatureRow)
                    <tr>
                        @foreach($signatureRow as $signatory)
                            <td @if($signatureRow->count() === 1) class="signature-full-width" colspan="{{ $signatureColumns }}" @endif>
                                <div class="signature {{ $signatureRow->count() === 1 ? 'signature-single' : '' }}">
                                    <p>Sumedang, {{ $docDate }}</p>
                                    <p>{{ $signatory['position'] }}</p>
                                    <div class="signature-space"></div>
                                    <p class="signature-name">{{ $signatory['name'] }}</p>
                                </div>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </main>

    @if($hasStudentAppendix)
        <main class="paper page-break">
            <table class="letterhead">
                <colgroup><col style="width: 14%;"><col style="width: 72%;"><col style="width: 14%;"></colgroup>
                <tbody>
                    <tr>
                        <td class="letterhead-logo-cell"><img class="letterhead-logo" data-letterhead-logo="left-logo" src="{{ $leftLogo }}" alt="Logo sekolah"></td>
                        <td class="letterhead-copy">
                            <p class="letterhead-name" data-letterhead-field="letterhead-name">{{ $letterheadName }}</p>
                            <p class="letterhead-school" data-letterhead-field="letterhead-school">{{ $letterheadSchool }}</p>
                            <p class="letterhead-address" data-letterhead-field="letterhead-address">{{ $letterheadAddress }}</p>
                        </td>
                        <td class="letterhead-logo-cell"><img class="letterhead-logo" data-letterhead-logo="right-logo" src="{{ $rightLogo }}" alt="Logo yayasan"></td>
                    </tr>
                </tbody>
            </table>
            <div class="letterhead-rule"></div>

            <div class="doc-title">
                <h2>LAMPIRAN DAFTAR SISWA PESERTA</h2>
                <p>Nomor surat: {{ $docNumber }}</p>
                <p>{{ $dispensation->title }}</p>
            </div>

            <table class="data-grid">
                <thead>
                    <tr>
                        <th style="width: 45px;">No</th>
                        <th>Nama Lengkap</th>
                        <th style="width: 120px;">NIS</th>
                        <th style="width: 140px;">Kelas</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recipients as $index => $recipient)
                        @php
                            $recipientClass = $recipient->student?->enrollments->firstWhere('is_active', true)?->class?->name ?? '-';
                        @endphp
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $recipient->student?->user?->name ?? '-' }}</td>
                            <td>{{ $recipient->student?->nis ?? '-' }}</td>
                            <td>{{ $recipientClass }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </main>
    @endif

    @if($isTeacherDuty && $recipients->isNotEmpty())
        <main class="paper page-break">
            <table class="letterhead">
                <colgroup><col style="width: 14%;"><col style="width: 72%;"><col style="width: 14%;"></colgroup>
                <tbody>
                    <tr>
                        <td class="letterhead-logo-cell"><img class="letterhead-logo" data-letterhead-logo="left-logo" src="{{ $leftLogo }}" alt="Logo sekolah"></td>
                        <td class="letterhead-copy">
                            <p class="letterhead-name" data-letterhead-field="letterhead-name">{{ $letterheadName }}</p>
                            <p class="letterhead-school" data-letterhead-field="letterhead-school">{{ $letterheadSchool }}</p>
                            <p class="letterhead-address" data-letterhead-field="letterhead-address">{{ $letterheadAddress }}</p>
                        </td>
                        <td class="letterhead-logo-cell"><img class="letterhead-logo" data-letterhead-logo="right-logo" src="{{ $rightLogo }}" alt="Logo yayasan"></td>
                    </tr>
                </tbody>
            </table>
            <div class="letterhead-rule"></div>

            <div class="doc-title">
                <h2>LAMPIRAN DAFTAR SISWA PESERTA</h2>
            </div>

            <table class="details-table" style="margin-left: 0; width: 100%;">
                <tbody>
                    <tr><td>Nomor Surat Tugas</td><td>:</td><td><strong>{{ $docNumber }}</strong></td></tr>
                    <tr><td>Kegiatan / Lomba</td><td>:</td><td><strong>{{ $dispensation->title }}</strong></td></tr>
                    <tr>
                        <td>Tanggal Pelaksanaan</td><td>:</td>
                        <td>{{ $dispensation->date_start?->locale('id')->translatedFormat('l, d F Y') }}{{ $dispensation->date_end ? ' s.d. '.$dispensation->date_end->locale('id')->translatedFormat('l, d F Y') : '' }}</td>
                    </tr>
                    <tr><td>Tempat / Tujuan</td><td>:</td><td>{{ $dispensation->destination ?: $dispensation->location ?: '-' }}</td></tr>
                </tbody>
            </table>

            <table class="data-grid">
                <thead>
                    <tr>
                        <th style="width: 45px;">No</th>
                        <th>Nama Siswa</th>
                        <th style="width: 120px;">NIS</th>
                        <th style="width: 140px;">Kelas</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recipients as $index => $recipient)
                        @php
                            $recipientClass = $recipient->student?->enrollments->firstWhere('is_active', true)?->class?->name ?? '-';
                        @endphp
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $recipient->student?->user?->name ?? '-' }}</td>
                            <td>{{ $recipient->student?->nis ?? '-' }}</td>
                            <td>{{ $recipientClass }}</td>
                            <td>Peserta / Utusan Sekolah</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

        </main>
    @endif

    <script>
        document.querySelectorAll('[data-letterhead-input]').forEach((input) => {
            input.addEventListener('input', () => {
                document.querySelectorAll(`[data-letterhead-field="${input.dataset.letterheadInput}"]`)
                    .forEach((field) => {
                        field.textContent = input.value.trim();
                    });
            });
        });

        document.querySelectorAll('[data-logo-input]').forEach((input) => {
            input.addEventListener('change', () => {
                const targetId = input.dataset.logoInput;
                const error = document.querySelector(`[data-logo-error="${targetId}"]`);
                const file = input.files[0];

                if (error) {
                    error.textContent = '';
                }

                if (!file) {
                    const defaultLogo = targetId === 'right-logo'
                        ? @json(asset('images/icon/yayasan.png'))
                        : @json(asset('images/icon/icon.png'));
                    document.querySelectorAll(`[data-letterhead-logo="${targetId}"]`)
                        .forEach((logo) => {
                            logo.src = defaultLogo;
                        });
                    return;
                }

                if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024) {
                    input.value = '';
                    if (error) {
                        error.textContent = 'Pilih gambar PNG, JPG, atau WEBP berukuran maksimal 2 MB.';
                    }
                    return;
                }

                const reader = new FileReader();
                reader.addEventListener('load', () => {
                    document.querySelectorAll(`[data-letterhead-logo="${targetId}"]`)
                        .forEach((logo) => {
                            logo.src = reader.result;
                        });
                });
                reader.readAsDataURL(file);
            });
        });
    </script>
</body>
</html>
