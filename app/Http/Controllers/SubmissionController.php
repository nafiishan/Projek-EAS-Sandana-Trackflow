<?php

namespace App\Http\Controllers;

use App\Models\Approval;
use App\Models\Document;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Project;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Fpdi;

class SubmissionController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if ($user->role === 'sales') {
            return view('submissions.brd', [
    'user' => $user,
    'previewBrd' => session('preview_brd'),
]);
        }

        if ($user->role === 'engineering') {
            $projects = $this->getApprovedBrdProjectsForBa();

            return view('submissions.ba', [
                'user' => $user,
                'projects' => $projects,
                'salesUser' => User::where('role', 'sales')->first(),
                'engineeringUser' => User::where('role', 'engineering')->first(),
                'exportedAt' => now(),
            ]);
        }

        if ($user->role === 'finance') {
    $projects = $this->getApprovedBaProjectsForInvoice();

    return view('submissions.invoice', [
        'user' => $user,
        'projects' => $projects,
        'exportedAt' => now(),
    ]);
}

        abort(403, 'Role tidak memiliki akses.');
    }

    public function storeBrd(Request $request)
    {
        $request->validate([
            'nama_proyek' => ['required'],
            'customer' => ['required'],
            'pic_customer' => ['required'],
            'alamat_customer' => ['required'],
            'email_customer' => ['required', 'email'],
            'deadline' => ['required', 'date'],
            'file_brd' => ['required', 'mimes:pdf', 'max:10240'],
        ], [
            'nama_proyek.required' => 'Nama proyek wajib diisi.',
            'customer.required' => 'Nama customer/instansi wajib diisi.',
            'pic_customer.required' => 'PIC customer wajib diisi.',
            'alamat_customer.required' => 'Alamat customer/instansi wajib diisi.',
            'email_customer.required' => 'Email customer/instansi wajib diisi.',
            'email_customer.email' => 'Format email customer tidak valid.',
            'deadline.required' => 'Tenggat TTD wajib diisi.',
            'deadline.date' => 'Format tenggat tidak valid.',
            'file_brd.required' => 'Dokumen BRD wajib diupload.',
            'file_brd.mimes' => 'Dokumen BRD harus berformat PDF.',
            'file_brd.max' => 'Ukuran dokumen maksimal 10MB.',
        ]);

        $file = $request->file('file_brd');
        $path = $file->store('documents/brd', 'public');

        $project = Project::create([
            'nama_proyek' => $request->nama_proyek,
            'customer' => $request->customer,
            'pic_customer' => $request->pic_customer,
            'alamat_customer' => $request->alamat_customer,
            'email_customer' => $request->email_customer,
            'deadline' => $request->deadline,
            'status_proyek' => 'on_progress',
            'created_by' => Auth::id(),
        ]);

        $document = Document::create([
            'project_id' => $project->id,
            'jenis_dokumen' => 'BRD',
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'status_dokumen' => 'pending',
            'created_by' => Auth::id(),
        ]);

        Approval::create([
            'document_id' => $document->id,
            'user_id' => null,
            'role_approver' => 'engineering',
            'status' => 'pending',
        ]);

        Approval::create([
            'document_id' => $document->id,
            'user_id' => null,
            'role_approver' => 'finance',
            'status' => 'pending',
        ]);

        return redirect()
            ->route('report.index')
            ->with('success', 'Pengajuan BRD berhasil ditambahkan.');
    }

    public function previewBrd(Request $request)
{
    $request->validate([
        'nama_proyek' => 'required',
        'customer' => 'required',
        'pic_customer' => 'required',
        'email_customer' => 'required|email',
        'alamat_customer' => 'required',
        'deadline' => 'required',
        'file_brd' => 'required|mimes:pdf|max:10240',
    ]);

    $file = $request->file('file_brd');

    $path = $file->store('temp-brd', 'public');

    session([
        'preview_brd' => [
            'nama_proyek' => $request->nama_proyek,
            'customer' => $request->customer,
            'pic_customer' => $request->pic_customer,
            'email_customer' => $request->email_customer,
            'alamat_customer' => $request->alamat_customer,
            'deadline' => $request->deadline,
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
        ]
    ]);

    return redirect()->route('submission.brd.previewExport');
}

    public function previewBrdExport()
{
    if (!session()->has('preview_brd')) {
        return redirect()->route('submission.index');
    }

    return view('submissions.brd-preview', [
        'data' => session('preview_brd'),
        'documentNumber' => 'BRD-SAMATOR/' . now()->year . '/PREVIEW',
        'exportedAt' => now(),
    ]);
}

public function previewBrdDownload()
{
    if (!session()->has('preview_brd')) {
        return redirect()->route('submission.index');
    }

    $data = session('preview_brd');

    $coverPdf = Pdf::loadView('submissions.brd-preview-pdf', [
        'data' => $data,
        'documentNumber' => 'BRD-SAMATOR/' . now()->year . '/PREVIEW',
        'exportedAt' => now(),
    ])->setPaper('a4', 'portrait');

    $coverPath = storage_path('app/temp-cover-brd-' . time() . '.pdf');
    file_put_contents($coverPath, $coverPdf->output());

    $uploadedPath = storage_path('app/public/' . $data['file_path']);

    $pdf = new Fpdi();

    foreach ([$coverPath, $uploadedPath] as $filePath) {
        $pageCount = $pdf->setSourceFile($filePath);

        for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
            $templateId = $pdf->importPage($pageNo);
            $size = $pdf->getTemplateSize($templateId);

            $orientation = $size['width'] > $size['height'] ? 'L' : 'P';

            $pdf->AddPage($orientation, [$size['width'], $size['height']]);
            $pdf->useTemplate($templateId);
        }
    }

    if (file_exists($coverPath)) {
        unlink($coverPath);
    }

    return response($pdf->Output('S', 'preview-brd.pdf'), 200)
        ->header('Content-Type', 'application/pdf')
        ->header('Content-Disposition', 'attachment; filename="preview-brd-' . time() . '.pdf"');
}

    public function exportBrd(Project $project)
{
    $data = $this->getBrdData($project);

    return view('submissions.brd-export', $data);
}

public function downloadBrd(Project $project)
{
    $data = $this->getBrdData($project);

    $pdf = Pdf::loadView('submissions.brd-pdf', $data)
        ->setPaper('a4', 'portrait');

    return $pdf->download('brd-' . $project->id . '.pdf');
}

private function getBrdData(Project $project)
{
    $project->load(['documents.approvals']);

    return [
        'user' => Auth::user(),
        'project' => $project,
        'brdDocument' => $project->documents->where('jenis_dokumen', 'BRD')->first(),
        'documentNumber' => 'BRD-SAMATOR/' . now()->year . '/' . str_pad($project->id, 3, '0', STR_PAD_LEFT),
        'exportedAt' => now(),
        'pageTitle' => 'BRD',
        'pageUrl' => url('/pengajuan-brd/export/' . $project->id),
    ];
}

    public function exportBa(Project $project)
{
    $data = $this->getBaData($project);

    return view('submissions.ba-export', $data);
}

public function downloadBa(Project $project)
{
    $data = $this->getBaData($project);

    $pdf = Pdf::loadView('submissions.ba-pdf', $data)
        ->setPaper('a4', 'portrait');

    return $pdf->download('berita-acara-' . $project->id . '.pdf');
}

public function storeBa(Project $project)
{
    $project->load(['documents.approvals']);

    $existingBa = $project->documents->where('jenis_dokumen', 'BA')->first();

    if ($existingBa) {
        return redirect()
            ->route('report.index')
            ->with('success', 'Berita Acara untuk proyek ini sudah pernah dibuat.');
    }

    $data = $this->getBaData($project);

    $pdf = Pdf::loadView('submissions.ba-pdf', $data)
        ->setPaper('a4', 'portrait');

    $fileName = 'berita-acara-' . $project->id . '-' . time() . '.pdf';
    $filePath = 'documents/ba/' . $fileName;

    Storage::disk('public')->put($filePath, $pdf->output());

    $document = Document::create([
        'project_id' => $project->id,
        'jenis_dokumen' => 'BA',
        'file_path' => $filePath,
        'file_name' => $fileName,
        'status_dokumen' => 'pending',
        'created_by' => Auth::id(),
    ]);

    Approval::create([
        'document_id' => $document->id,
        'user_id' => null,
        'role_approver' => 'finance',
        'status' => 'pending',
    ]);

    return redirect()
        ->route('report.index')
        ->with('success', 'Pengajuan Berita Acara berhasil dikirim ke Finance.');
}

public function previewInvoice(Request $request, Project $project)
{
    $request->validate([
        'payment_method' => ['required'],
        'bank_name' => ['required'],
        'account_number' => ['required'],
        'account_holder' => ['required'],

        'description' => ['required', 'array', 'min:1'],
        'description.*' => ['required'],

        'quantity' => ['required', 'array', 'min:1'],
        'quantity.*' => ['required', 'numeric', 'min:1'],

        'price' => ['required', 'array', 'min:1'],
        'price.*' => ['required', 'numeric', 'min:0'],
    ], [
        'payment_method.required' => 'Payment method wajib diisi.',
        'bank_name.required' => 'Nama bank wajib diisi.',
        'account_number.required' => 'Nomor rekening wajib diisi.',
        'account_holder.required' => 'Atas nama rekening wajib diisi.',
        'description.*.required' => 'Description item wajib diisi.',
        'quantity.*.required' => 'Quantity wajib diisi.',
        'quantity.*.numeric' => 'Quantity harus berupa angka.',
        'price.*.required' => 'Price wajib diisi.',
        'price.*.numeric' => 'Price harus berupa angka.',
    ]);

    $items = [];
    $subtotalAmount = 0;

    foreach ($request->description as $index => $description) {
        $quantity = (float) $request->quantity[$index];
        $price = (float) $request->price[$index];
        $subtotal = $quantity * $price;

        $items[] = [
            'description' => $description,
            'quantity' => $quantity,
            'price' => $price,
            'subtotal' => $subtotal,
        ];

        $subtotalAmount += $subtotal;
    }

    $taxAmount = $subtotalAmount * 0.11;
    $grandTotal = $subtotalAmount + $taxAmount;

    session([
        'preview_invoice_' . $project->id => [
            'payment_method' => $request->payment_method,
            'bank_name' => $request->bank_name,
            'account_number' => $request->account_number,
            'account_holder' => $request->account_holder,
            'items' => $items,
            'subtotal_amount' => $subtotalAmount,
            'tax_amount' => $taxAmount,
            'grand_total' => $grandTotal,
        ],
    ]);

    return redirect()->route('submission.invoice.previewExport', $project->id);
}

public function previewInvoiceExport(Project $project)
{
    $previewInvoice = session('preview_invoice_' . $project->id);

    if (!$previewInvoice) {
        return redirect()->route('submission.index')
            ->withErrors(['invoice' => 'Data invoice belum tersedia untuk preview.']);
    }

    return view('submissions.invoice-export', $this->getInvoicePreviewData($project, $previewInvoice));
}

public function previewInvoiceDownload(Project $project)
{
    $previewInvoice = session('preview_invoice_' . $project->id);

    if (!$previewInvoice) {
        return redirect()->route('submission.index')
            ->withErrors(['invoice' => 'Data invoice belum tersedia untuk download.']);
    }

    $pdf = Pdf::loadView('submissions.invoice-pdf', $this->getInvoicePreviewData($project, $previewInvoice))
        ->setPaper('a4', 'portrait');

    return $pdf->download('preview-invoice-' . $project->id . '.pdf');
}

public function previewInvoicePrint(Project $project)
{
    $previewInvoice = session('preview_invoice_' . $project->id);

    if (!$previewInvoice) {
        return redirect()->route('submission.index')
            ->withErrors(['invoice' => 'Data invoice belum tersedia untuk print.']);
    }

    $pdf = Pdf::loadView('submissions.invoice-pdf', $this->getInvoicePreviewData($project, $previewInvoice))
        ->setPaper('a4', 'portrait');

    return response($pdf->output(), 200)
        ->header('Content-Type', 'application/pdf')
        ->header('Content-Disposition', 'inline; filename="preview-invoice-' . $project->id . '.pdf"');
}

public function exportInvoice(Project $project)
{
    $invoice = $project->invoice?->load('items');

    if (!$invoice) {
        return redirect()->route('submission.index')
            ->withErrors(['invoice' => 'Invoice belum tersedia.']);
    }

    return view('submissions.invoice-export', $this->getInvoiceSavedData($project, $invoice));
}

public function downloadInvoice(Project $project)
{
    $invoice = $project->invoice?->load('items');

    if (!$invoice) {
        return redirect()->route('submission.index')
            ->withErrors(['invoice' => 'Invoice belum tersedia untuk download.']);
    }

    $pdf = Pdf::loadView('submissions.invoice-pdf', $this->getInvoiceSavedData($project, $invoice))
        ->setPaper('a4', 'portrait');

    return $pdf->download('invoice-' . $project->id . '.pdf');
}

public function storeInvoice(Request $request, Project $project)
{
    $previewInvoice = session('preview_invoice_' . $project->id);

    if (!$previewInvoice) {
        return redirect()
            ->route('submission.index')
            ->withErrors(['invoice' => 'Silakan klik Export PDF terlebih dahulu sebelum mengirim pengajuan invoice.']);
    }

    $project->load(['documents.approvals']);

    $existingInvoice = $project->documents->where('jenis_dokumen', 'INVOICE')->first();

    if ($existingInvoice) {
        return redirect()
            ->route('report.index')
            ->with('success', 'Invoice untuk proyek ini sudah pernah dibuat.');
    }

    $invoice = Invoice::create([
        'project_id' => $project->id,
        'invoice_number' => $this->generateInvoiceNumber($project),
        'payment_method' => $previewInvoice['payment_method'],
        'bank_name' => $previewInvoice['bank_name'],
        'account_number' => $previewInvoice['account_number'],
        'account_holder' => $previewInvoice['account_holder'],
        'subtotal_amount' => $previewInvoice['subtotal_amount'],
        'tax_amount' => $previewInvoice['tax_amount'],
        'grand_total' => $previewInvoice['grand_total'],
        'created_by' => Auth::id(),
    ]);

    foreach ($previewInvoice['items'] as $item) {
        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => $item['description'],
            'quantity' => $item['quantity'],
            'price' => $item['price'],
            'subtotal' => $item['subtotal'],
        ]);
    }

    $invoice->load('items');

    $pdf = Pdf::loadView('submissions.invoice-pdf', $this->getInvoiceSavedData($project, $invoice))
        ->setPaper('a4', 'portrait');

    $fileName = 'invoice-' . $project->id . '-' . time() . '.pdf';
    $filePath = 'documents/invoice/' . $fileName;

    Storage::disk('public')->put($filePath, $pdf->output());

    $document = Document::create([
        'project_id' => $project->id,
        'jenis_dokumen' => 'INVOICE',
        'file_path' => $filePath,
        'file_name' => $fileName,
        'status_dokumen' => 'pending',
        'created_by' => Auth::id(),
    ]);

    Approval::create([
        'document_id' => $document->id,
        'user_id' => null,
        'role_approver' => 'sales',
        'status' => 'pending',
    ]);

    session()->forget('preview_invoice_' . $project->id);

    return redirect()
        ->route('report.index')
        ->with('success', 'Pengajuan Invoice berhasil dikirim ke Sales.');
}

    private function getApprovedBrdProjectsForBa()
{
    return Project::with(['documents.approvals'])
        ->whereDoesntHave('documents', function ($query) {
            $query->where('jenis_dokumen', 'BA');
        })
        ->whereHas('documents', function ($query) {
            $query->where('jenis_dokumen', 'BRD')
                ->whereHas('approvals', function ($approvalQuery) {
                    $approvalQuery->where('role_approver', 'engineering')
                        ->where('status', 'approved');
                })
                ->whereHas('approvals', function ($approvalQuery) {
                    $approvalQuery->where('role_approver', 'finance')
                        ->where('status', 'approved');
                });
        })
        ->latest()
        ->get();
}

private function getApprovedBaProjectsForInvoice()
{
    return Project::with(['documents.approvals', 'invoice.items'])
        ->whereDoesntHave('documents', function ($query) {
            $query->where('jenis_dokumen', 'INVOICE');
        })
        ->whereHas('documents', function ($query) {
            $query->where('jenis_dokumen', 'BA')
                ->whereHas('approvals', function ($approvalQuery) {
                    $approvalQuery->where('role_approver', 'finance')
                        ->where('status', 'approved');
                });
        })
        ->latest()
        ->get();
}

private function getInvoiceData(Project $project)
{
    $project->load(['documents.approvals']);

    return [
        'user' => Auth::user(),
        'project' => $project,
        'baDocument' => $project->documents->where('jenis_dokumen', 'BA')->first(),
        'invoiceDocument' => $project->documents->where('jenis_dokumen', 'INVOICE')->first(),
        'invoiceNumber' => 'INV-' . str_pad($project->id, 3, '0', STR_PAD_LEFT) . '/2026/SAM',
        'exportedAt' => now(),
        'pageTitle' => 'Invoice',
        'pageUrl' => url('/pengajuan-invoice/export/' . $project->id),
    ];
}

private function generateInvoiceNumber(Project $project): string
{
    return 'INV/' .
        now()->year . '/' .
        str_pad($project->id, 4, '0', STR_PAD_LEFT);
}

private function getInvoicePreviewData(Project $project, array $previewInvoice): array
{
    return [
        'user' => Auth::user(),
        'project' => $project,

        'invoiceNumber' => $this->generateInvoiceNumber($project),

        'invoice' => $previewInvoice,

        'exportedAt' => now(),

        'pageTitle' => 'Preview Invoice',

        'pageUrl' => url('/pengajuan-invoice/preview-export/' . $project->id),
    ];
}

private function getInvoiceSavedData(Project $project, Invoice $invoice): array
{
    return [
        'user' => Auth::user(),

        'project' => $project,

        'invoiceNumber' => $invoice->invoice_number,

        'invoice' => [
            'payment_method' => $invoice->payment_method,
            'bank_name' => $invoice->bank_name,
            'account_number' => $invoice->account_number,
            'account_holder' => $invoice->account_holder,

            'subtotal_amount' => $invoice->subtotal_amount,
            'tax_amount' => $invoice->tax_amount,
            'grand_total' => $invoice->grand_total,

            'items' => $invoice->items->map(function ($item) {
                return [
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'price' => $item->price,
                    'subtotal' => $item->subtotal,
                ];
            })->toArray(),
        ],

        'exportedAt' => now(),

        'pageTitle' => 'Invoice',

        'pageUrl' => url('/pengajuan-invoice/export/' . $project->id),
    ];
}

    private function getBaData(Project $project)
    {
        $project->load(['documents.approvals']);

        return [
            'user' => Auth::user(),
            'project' => $project,
            'brdDocument' => $project->documents->where('jenis_dokumen', 'BRD')->first(),
            'salesUser' => User::where('role', 'sales')->first(),
            'engineeringUser' => User::where('role', 'engineering')->first(),
            'documentNumber' => 'BA-SAMATOR/2026/' . str_pad($project->id, 3, '0', STR_PAD_LEFT),
            'exportedAt' => now(),
            'pageTitle' => 'Berita Acara',
            'pageUrl' => url('/pengajuan-berita-acara/export/' . $project->id),
        ];
    }

    public function previewBrdPrint()
{
    if (!session()->has('preview_brd')) {
        return redirect()->route('submission.index');
    }

    $data = session('preview_brd');

    $coverPdf = Pdf::loadView('submissions.brd-preview-pdf', [
        'data' => $data,
        'documentNumber' => 'BRD-SAMATOR/' . now()->year . '/PREVIEW',
        'exportedAt' => now(),
    ])->setPaper('a4', 'portrait');

    $coverPath = storage_path('app/temp-cover-brd-print-' . time() . '.pdf');
    file_put_contents($coverPath, $coverPdf->output());

    $uploadedPath = storage_path('app/public/' . $data['file_path']);

    $pdf = new \setasign\Fpdi\Fpdi();

    foreach ([$coverPath, $uploadedPath] as $filePath) {
        $pageCount = $pdf->setSourceFile($filePath);

        for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
            $templateId = $pdf->importPage($pageNo);
            $size = $pdf->getTemplateSize($templateId);

            $orientation = $size['width'] > $size['height'] ? 'L' : 'P';

            $pdf->AddPage($orientation, [$size['width'], $size['height']]);
            $pdf->useTemplate($templateId);
        }
    }

    if (file_exists($coverPath)) {
        unlink($coverPath);
    }

    return response($pdf->Output('S', 'preview-brd-print.pdf'), 200)
        ->header('Content-Type', 'application/pdf')
        ->header('Content-Disposition', 'inline; filename="preview-brd-print.pdf"');
}
}