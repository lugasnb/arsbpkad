<?php

namespace App\Http\Controllers;

use App\Models\IncomingMail;
use App\Models\OutgoingMail;
use App\Models\Disposition;
use App\Models\DispositionRecipient;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // Statistics
        $stats = [
            // Surat Masuk
            'incoming_total' => IncomingMail::count(),
            'incoming_today' => IncomingMail::whereDate('received_date', today())->count(),
            'incoming_pending' => IncomingMail::where('status', 'received')->count(),
            'incoming_process' => IncomingMail::where('status', 'in_process')->count(),
            
            // Surat Keluar
            'outgoing_total' => OutgoingMail::count(),
            'outgoing_today' => OutgoingMail::whereDate('mail_date', today())->count(),
            'outgoing_draft' => OutgoingMail::where('status', 'draft')->count(),
            'outgoing_pending' => OutgoingMail::where('status', 'pending_approval')->count(),
            
            // Disposisi
            'disposition_total' => Disposition::count(),
            'disposition_pending' => Disposition::where('status', 'pending')->count(),
            'disposition_progress' => Disposition::where('status', 'in_progress')->count(),
            'disposition_overdue' => Disposition::overdue()->count(),
        ];

        // My Dispositions (disposisi yang diterima user)
        $myDispositions = DispositionRecipient::with([
                'disposition.incomingMail.mailType',
                'disposition.fromUser'
            ])
            ->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'read', 'in_progress'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        // Recent Incoming Mails
        $recentIncoming = IncomingMail::with(['mailType', 'receivedBy', 'department'])
            ->orderBy('received_date', 'desc')
            ->limit(5)
            ->get();

        // Recent Outgoing Mails
        $recentOutgoing = OutgoingMail::with(['mailType', 'creator', 'department'])
            ->orderBy('mail_date', 'desc')
            ->limit(5)
            ->get();

        // Chart Data - Mail Statistics per Month (Last 6 months)
        $chartData = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $chartData[] = [
                'month' => $month->format('M Y'),
                'incoming' => IncomingMail::whereYear('received_date', $month->year)
                    ->whereMonth('received_date', $month->month)
                    ->count(),
                'outgoing' => OutgoingMail::whereYear('mail_date', $month->year)
                    ->whereMonth('mail_date', $month->month)
                    ->count(),
            ];
        }

        return view('dashboard', compact(
            'user',
            'stats',
            'myDispositions',
            'recentIncoming',
            'recentOutgoing',
            'chartData'
        ));
    }
}