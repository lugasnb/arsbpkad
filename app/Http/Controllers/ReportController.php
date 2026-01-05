<?php

namespace App\Http\Controllers;

use App\Models\IncomingMail;
use App\Models\OutgoingMail;
use App\Models\Disposition;
use App\Models\Department;
use App\Models\MailType;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function incomingMails(Request $request)
    {
        $query = IncomingMail::with(['mailType', 'department', 'receivedBy']);

        // Filter by date range
        $dateFrom = $request->input('date_from', now()->startOfMonth());
        $dateTo = $request->input('date_to', now()->endOfMonth());

        $query->whereBetween('received_date', [$dateFrom, $dateTo]);

        // Filter by department
        if ($request->has('department_id') && $request->department_id != '') {
            $query->where('department_id', $request->department_id);
        }

        // Filter by mail type
        if ($request->has('mail_type_id') && $request->mail_type_id != '') {
            $query->where('mail_type_id', $request->mail_type_id);
        }

        // Filter by status
        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }

        $incomingMails = $query->orderBy('received_date', 'desc')->get();

        // Statistics
        $stats = [
            'total' => $incomingMails->count(),
            'received' => $incomingMails->where('status', 'received')->count(),
            'in_process' => $incomingMails->where('status', 'in_process')->count(),
            'completed' => $incomingMails->where('status', 'completed')->count(),
            'by_priority' => [
                'urgent' => $incomingMails->where('priority', 'urgent')->count(),
                'high' => $incomingMails->where('priority', 'high')->count(),
                'normal' => $incomingMails->where('priority', 'normal')->count(),
                'low' => $incomingMails->where('priority', 'low')->count(),
            ],
        ];

        $departments = Department::active()->get();
        $mailTypes = MailType::active()->get();

        return view('reports.incoming-mails', compact(
            'incomingMails',
            'stats',
            'departments',
            'mailTypes',
            'dateFrom',
            'dateTo'
        ));
    }

    public function outgoingMails(Request $request)
    {
        $query = OutgoingMail::with(['mailType', 'department', 'creator', 'approver']);

        // Filter by date range
        $dateFrom = $request->input('date_from', now()->startOfMonth());
        $dateTo = $request->input('date_to', now()->endOfMonth());

        $query->whereBetween('mail_date', [$dateFrom, $dateTo]);

        // Filter by department
        if ($request->has('department_id') && $request->department_id != '') {
            $query->where('department_id', $request->department_id);
        }

        // Filter by mail type
        if ($request->has('mail_type_id') && $request->mail_type_id != '') {
            $query->where('mail_type_id', $request->mail_type_id);
        }

        // Filter by status
        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }

        $outgoingMails = $query->orderBy('mail_date', 'desc')->get();

        // Statistics
        $stats = [
            'total' => $outgoingMails->count(),
            'draft' => $outgoingMails->where('status', 'draft')->count(),
            'pending_approval' => $outgoingMails->where('status', 'pending_approval')->count(),
            'approved' => $outgoingMails->where('status', 'approved')->count(),
            'sent' => $outgoingMails->where('status', 'sent')->count(),
            'by_priority' => [
                'urgent' => $outgoingMails->where('priority', 'urgent')->count(),
                'high' => $outgoingMails->where('priority', 'high')->count(),
                'normal' => $outgoingMails->where('priority', 'normal')->count(),
                'low' => $outgoingMails->where('priority', 'low')->count(),
            ],
        ];

        $departments = Department::active()->get();
        $mailTypes = MailType::active()->get();

        return view('reports.outgoing-mails', compact(
            'outgoingMails',
            'stats',
            'departments',
            'mailTypes',
            'dateFrom',
            'dateTo'
        ));
    }

    public function dispositions(Request $request)
    {
        $query = Disposition::with(['incomingMail.mailType', 'fromUser', 'recipients.user']);

        // Filter by date range
        $dateFrom = $request->input('date_from', now()->startOfMonth());
        $dateTo = $request->input('date_to', now()->endOfMonth());

        $query->whereBetween('disposition_date', [$dateFrom, $dateTo]);

        // Filter by status
        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }

        $dispositions = $query->orderBy('disposition_date', 'desc')->get();

        // Statistics
        $stats = [
            'total' => $dispositions->count(),
            'pending' => $dispositions->where('status', 'pending')->count(),
            'in_progress' => $dispositions->where('status', 'in_progress')->count(),
            'completed' => $dispositions->where('status', 'completed')->count(),
            'overdue' => $dispositions->filter(fn($d) => $d->isOverdue())->count(),
            'by_priority' => [
                'urgent' => $dispositions->where('priority', 'urgent')->count(),
                'high' => $dispositions->where('priority', 'high')->count(),
                'normal' => $dispositions->where('priority', 'normal')->count(),
                'low' => $dispositions->where('priority', 'low')->count(),
            ],
        ];

        return view('reports.dispositions', compact(
            'dispositions',
            'stats',
            'dateFrom',
            'dateTo'
        ));
    }

    public function exportPdf(Request $request)
    {
        // TODO: Implement PDF export using DomPDF or similar
        return back()->with('info', 'Fitur export PDF akan segera tersedia!');
    }

    public function exportExcel(Request $request)
    {
        // TODO: Implement Excel export using Laravel Excel
        return back()->with('info', 'Fitur export Excel akan segera tersedia!');
    }
}