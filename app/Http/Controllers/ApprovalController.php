<?php

namespace App\Http\Controllers;

use App\Models\Approval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ApprovalController extends Controller
{
    public function index(Request $request)
{
    $user = Auth::user();

    $search = $request->search;
    $sort = $request->sort ?? 'newest';

    $approvalsQuery = Approval::with([
        'document',
        'document.project'
    ])
    ->where('role_approver', $user->role);

    if ($search) {
        $approvalsQuery->whereHas('document.project', function ($query) use ($search) {
            $query->where('nama_proyek', 'like', '%' . $search . '%')
                ->orWhere('customer', 'like', '%' . $search . '%')
                ->orWhere('deadline', 'like', '%' . $search . '%');
        });
    }

    if ($sort === 'oldest') {
        $approvalsQuery->oldest();
    } elseif ($sort === 'az') {
        $approvalsQuery->whereHas('document.project')
            ->join('documents', 'approvals.document_id', '=', 'documents.id')
            ->join('projects', 'documents.project_id', '=', 'projects.id')
            ->orderBy('projects.nama_proyek', 'asc')
            ->select('approvals.*');
    } elseif ($sort === 'za') {
        $approvalsQuery->whereHas('document.project')
            ->join('documents', 'approvals.document_id', '=', 'documents.id')
            ->join('projects', 'documents.project_id', '=', 'projects.id')
            ->orderBy('projects.nama_proyek', 'desc')
            ->select('approvals.*');
    } else {
        $approvalsQuery->latest();
    }

    $approvals = $approvalsQuery->get();

    return view('approval.index', [
        'user' => $user,
        'approvals' => $approvals,
        'totalPending' => $approvals->where('status', 'pending')->count(),
        'totalApproved' => $approvals->where('status', 'approved')->count(),
        'totalRejected' => $approvals->where('status', 'rejected')->count(),
        'search' => $search,
        'sort' => $sort,
    ]);
}

    public function approve(Approval $approval)
    {
        $approval->update([
            'status' => 'approved',
            'user_id' => Auth::id(),
            'approved_at' => now(),
        ]);

        return redirect()
            ->route('approval.index')
            ->with('success', 'Dokumen berhasil disetujui.');
    }

    public function reject(Request $request, Approval $approval)
    {
        $approval->update([
            'status' => 'rejected',
            'user_id' => Auth::id(),
            'approved_at' => now(),
            'catatan' => $request->catatan,
        ]);

        if ($approval->document) {
            $approval->document->update([
                'status_dokumen' => 'rejected',
            ]);

            if ($approval->document->project) {
                $approval->document->project->update([
                    'status_proyek' => 'rejected',
                ]);
            }
        }

        return redirect()
            ->route('approval.index')
            ->with('success', 'Dokumen berhasil ditolak.');
    }
}