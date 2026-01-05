<?php

namespace App\Http\Controllers;

use App\Models\Disposition;
use App\Models\IncomingMail;
use App\Models\User;
use App\Models\DispositionRecipient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DispositionController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        
        // Get dispositions received by user
        $myDispositions = DispositionRecipient::with([
                'disposition.incomingMail.mailType',
                'disposition.fromUser'
            ])
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        // Get dispositions created by user (if admin or kepala bagian)
        $sentDispositions = null;
        if ($user->canApprove()) {
            $sentDispositions = Disposition::with([
                    'incomingMail.mailType',
                    'recipients.user'
                ])
                ->where('from_user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->paginate(20);
        }

        return view('dispositions.index', compact('myDispositions', 'sentDispositions'));
    }

    public function create(Request $request)
    {
        $incomingMailId = $request->input('incoming_mail_id');
        $incomingMail = null;

        if ($incomingMailId) {
            $incomingMail = IncomingMail::with('mailType')->findOrFail($incomingMailId);
            
            if (!$incomingMail->canDispose()) {
                return redirect()->route('incoming-mails.show', $incomingMail)
                    ->with('error', 'Surat ini tidak dapat didisposisi!');
            }
        }

        $incomingMails = IncomingMail::with('mailType')
            ->whereIn('status', ['received', 'in_process'])
            ->orderBy('received_date', 'desc')
            ->get();

        $users = User::with('department')
            ->where('is_active', true)
            ->where('id', '!=', auth()->id())
            ->get();

        return view('dispositions.create', compact('incomingMails', 'users', 'incomingMail'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'incoming_mail_id' => 'required|exists:incoming_mails,id',
            'instruction' => 'required|string',
            'priority' => 'required|in:low,normal,high,urgent',
            'due_date' => 'nullable|date|after:today',
            'recipients' => 'required|array|min:1',
            'recipients.*' => 'exists:users,id',
            'cc_recipients' => 'nullable|array',
            'cc_recipients.*' => 'exists:users,id',
            'notes' => 'nullable|string',
            'attachments.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120',
        ]);

        DB::beginTransaction();
        try {
            // Generate disposition number
            $lastDisposition = Disposition::whereYear('created_at', now()->year)->latest()->first();
            $number = $lastDisposition ? (int)substr($lastDisposition->disposition_number, -4) + 1 : 1;
            $dispositionNumber = 'DISP/' . now()->format('Y') . '/' . str_pad($number, 4, '0', STR_PAD_LEFT);

            // Create disposition
            $disposition = Disposition::create([
                'disposition_number' => $dispositionNumber,
                'incoming_mail_id' => $validated['incoming_mail_id'],
                'from_user_id' => auth()->id(),
                'disposition_date' => now(),
                'instruction' => $validated['instruction'],
                'priority' => $validated['priority'],
                'due_date' => $validated['due_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'status' => 'pending',
            ]);

            // Add main recipients
            foreach ($validated['recipients'] as $userId) {
                DispositionRecipient::create([
                    'disposition_id' => $disposition->id,
                    'user_id' => $userId,
                    'action_type' => 'to',
                    'status' => 'pending',
                ]);
            }

            // Add CC recipients
            if (!empty($validated['cc_recipients'])) {
                foreach ($validated['cc_recipients'] as $userId) {
                    DispositionRecipient::create([
                        'disposition_id' => $disposition->id,
                        'user_id' => $userId,
                        'action_type' => 'cc',
                        'status' => 'pending',
                    ]);
                }
            }

            // Handle file uploads
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store('dispositions', 'public');
                    
                    $disposition->attachments()->create([
                        'file_name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'file_type' => $file->getClientMimeType(),
                        'file_size' => $file->getSize(),
                        'uploaded_by' => auth()->id(),
                    ]);
                }
            }

            // Update incoming mail status
            $incomingMail = IncomingMail::find($validated['incoming_mail_id']);
            $incomingMail->updateStatus('disposition', auth()->user(), 'Surat didisposisi');

            // Create tracking history
            $disposition->trackingHistories()->create([
                'user_id' => auth()->id(),
                'action' => 'created',
                'description' => 'Disposisi dibuat',
            ]);

            DB::commit();

            // TODO: Send email notification to recipients

            return redirect()->route('dispositions.show', $disposition)
                ->with('success', 'Disposisi berhasil dibuat!');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Gagal membuat disposisi: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function show(Disposition $disposition)
    {
        $disposition->load([
            'incomingMail.mailType',
            'incomingMail.attachments',
            'fromUser.department',
            'recipientsTo.user.department',
            'recipientsCc.user.department',
            'attachments',
            'trackingHistories.user'
        ]);

        // Check if current user is a recipient
        $myRecipient = $disposition->recipients()
            ->where('user_id', auth()->id())
            ->first();

        // Mark as read if user is recipient and hasn't read yet
        if ($myRecipient && !$myRecipient->isRead()) {
            $myRecipient->markAsRead();
        }

        return view('dispositions.show', compact('disposition', 'myRecipient'));
    }

    public function respond(Request $request, Disposition $disposition)
    {
        $validated = $request->validate([
            'response' => 'required|string',
        ]);

        $recipient = $disposition->recipients()
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $recipient->update([
            'response' => $validated['response'],
            'status' => 'in_progress',
        ]);

        if ($disposition->status === 'pending') {
            $disposition->updateStatus('in_progress', auth()->user(), 'Disposisi ditanggapi');
        }

        return redirect()->route('dispositions.show', $disposition)
            ->with('success', 'Tanggapan berhasil disimpan!');
    }

    public function complete(Request $request, Disposition $disposition)
    {
        $validated = $request->validate([
            'response' => 'required|string',
        ]);

        $recipient = $disposition->recipients()
            ->where('user_id', auth()->id())
            ->where('action_type', 'to')
            ->firstOrFail();

        $recipient->markAsCompleted($validated['response']);

        return redirect()->route('dispositions.show', $disposition)
            ->with('success', 'Disposisi berhasil diselesaikan!');
    }
}