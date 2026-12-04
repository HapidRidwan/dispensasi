<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Services\NotificationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $documents = Document::query()
            ->with('dispensation')
            ->when($request->filled('q'), function ($query) use ($request) {
                $search = $request->string('q')->trim()->toString();
                $query->where('document_number', 'like', '%'.$search.'%')
                    ->orWhere('document_status', 'like', '%'.$search.'%')
                    ->orWhereHas('dispensation', fn ($dispensation) => $dispensation->where('title', 'like', '%'.$search.'%'));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.documents.index', compact('documents'));
    }

    public function show(Document $document)
    {
        return view('admin.documents.show', [
            'document' => $document->load(['dispensation', 'endorsements.user']),
        ]);
    }

    public function print(Document $document): View
    {
        $document->load([
            'dispensation.type',
            'dispensation.applicant.teacher',
            'dispensation.responsibles.teacher.user',
            'dispensation.recipients.student.user',
            'dispensation.recipients.student.enrollments.class',
        ]);

        return view('prints.official-letter', [
            'document' => $document,
            'dispensation' => $document->dispensation,
            'forStudent' => null,
            'backUrl' => route('admin.documents.show', $document),
        ]);
    }

    public function download(Document $document): Response
    {
        $document->load([
            'dispensation.type',
            'dispensation.applicant.teacher',
            'dispensation.responsibles.teacher.user',
            'dispensation.recipients.student.user',
            'dispensation.recipients.student.enrollments.class',
        ]);

        return Pdf::loadView('prints.official-letter', [
            'document' => $document,
            'dispensation' => $document->dispensation,
            'forStudent' => null,
            'backUrl' => route('admin.documents.show', $document),
            'pdfMode' => true,
        ])
            ->setOption('chroot', public_path())
            ->setPaper('a4')
            ->download(Str::slug($document->document_number).'.pdf');
    }

    public function sign(Request $request, Document $document, NotificationService $notifications): RedirectResponse
    {
        $document->update(['signed_at' => now(), 'document_status' => Document::STATUS_SIGNED]);
        $notifications->broadcastDispensationChange($document->dispensation, 'document_signed');

        return back()->with('status', 'Dokumen ditandatangani.');
    }

    public function stamp(Request $request, Document $document, NotificationService $notifications): RedirectResponse
    {
        $document->update(['stamped_at' => now(), 'document_status' => Document::STATUS_STAMPED]);
        $notifications->broadcastDispensationChange($document->dispensation, 'document_stamped');

        return back()->with('status', 'Dokumen distempel.');
    }

    public function finalize(Request $request, Document $document, NotificationService $notifications): RedirectResponse
    {
        $document->update(['finalized_at' => now(), 'document_status' => Document::STATUS_FINAL]);
        $document->dispensation->update(['status' => 'FINALIZED']);
        $notifications->broadcastDispensationChange($document->dispensation, 'document_finalized');

        return back()->with('status', 'Dokumen difinalisasi.');
    }
}
