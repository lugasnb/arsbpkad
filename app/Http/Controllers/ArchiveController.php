<?php

namespace App\Http\Controllers;

use App\Models\IncomingMail;
use App\Models\OutgoingMail;
use App\Models\Department;
use App\Models\MailType;
use Illuminate\Http\Request;

class ArchiveController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->input('type', 'all');
        
        $incomingMails = collect();
        $outgoingMails = collect();

        if ($type === 'all' || $type === 'incoming') {
            $incomingMails = IncomingMail::with(['mailType', 'department', 'receivedBy'])
                ->where('status', 'archived')
                ->orderBy('received_date', 'desc')
                ->get();
        }

        if ($type === 'all' || $type === 'outgoing') {
            $outgoingMails = OutgoingMail::with(['mailType', 'department', 'creator'])
                ->where('status', 'archived')
                ->orderBy('mail_date', 'desc')
                ->get();
        }

        $stats = [
            'incoming_total' => IncomingMail::where('status', 'archived')->count(),
            'outgoing_total' => OutgoingMail::where('status', 'archived')->count(),
        ];

        return view('archives.index', compact('incomingMails', 'outgoingMails', 'stats', 'type'));
    }

    public function search(Request $request)
    {
        $query = $request->input('query');
        $type = $request->input('type', 'all');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $departmentId = $request->input('department_id');
        $mailTypeId = $request->input('mail_type_id');

        $incomingMails = collect();
        $outgoingMails = collect();

        // Search Incoming Mails
        if ($type === 'all' || $type === 'incoming') {
            $incomingQuery = IncomingMail::with(['mailType', 'department', 'receivedBy']);

            if ($query) {
                $incomingQuery->where(function($q) use ($query) {
                    $q->where('mail_number', 'like', "%{$query}%")
                      ->orWhere('sender', 'like', "%{$query}%")
                      ->orWhere('subject', 'like', "%{$query}%")
                      ->orWhere('content', 'like', "%{$query}%");
                });
            }

            if ($dateFrom) {
                $incomingQuery->whereDate('received_date', '>=', $dateFrom);
            }

            if ($dateTo) {
                $incomingQuery->whereDate('received_date', '<=', $dateTo);
            }

            if ($departmentId) {
                $incomingQuery->where('department_id', $departmentId);
            }

            if ($mailTypeId) {
                $incomingQuery->where('mail_type_id', $mailTypeId);
            }

            $incomingMails = $incomingQuery->orderBy('received_date', 'desc')->get();
        }

        // Search Outgoing Mails
        if ($type === 'all' || $type === 'outgoing') {
            $outgoingQuery = OutgoingMail::with(['mailType', 'department', 'creator']);

            if ($query) {
                $outgoingQuery->where(function($q) use ($query) {
                    $q->where('mail_number', 'like', "%{$query}%")
                      ->orWhere('recipient', 'like', "%{$query}%")
                      ->orWhere('subject', 'like', "%{$query}%")
                      ->orWhere('content', 'like', "%{$query}%");
                });
            }

            if ($dateFrom) {
                $outgoingQuery->whereDate('mail_date', '>=', $dateFrom);
            }

            if ($dateTo) {
                $outgoingQuery->whereDate('mail_date', '<=', $dateTo);
            }

            if ($departmentId) {
                $outgoingQuery->where('department_id', $departmentId);
            }

            if ($mailTypeId) {
                $outgoingQuery->where('mail_type_id', $mailTypeId);
            }

            $outgoingMails = $outgoingQuery->orderBy('mail_date', 'desc')->get();
        }

        $departments = Department::active()->get();
        $mailTypes = MailType::active()->get();

        return view('archives.search', compact(
            'incomingMails',
            'outgoingMails',
            'departments',
            'mailTypes',
            'query',
            'type'
        ));
    }
}