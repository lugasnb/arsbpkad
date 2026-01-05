<?php

namespace App\Http\Controllers;

use App\Models\IncomingMail;
use App\Models\MailType;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class IncomingMailController extends Controller
{
    public function index(Request $request)
    {
        $query = IncomingMail::with(['mailType', 'department', 'receivedBy']);

        // Filter by status
        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }

        // Filter by priority
        if ($request->has('priority') && $request->priority != '') {
            $query->where('priority', $request->priority);
        }

        // Filter by date range
        if ($request->has('date_from') && $request->date_from != '') {
            $query->whereDate('received_date', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to != '') {
            $query->whereDate('received_date', '<=', $request->date_to);
        }

        // Search
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('mail_number', 'like', "%{$search}%")
                  ->orWhere('sender', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%");
            });
        }

        $incomingMails = $query->orderBy('received_date', 'desc')->paginate(20);

        return view('incoming-mails.index', compact('incomingMails'));
    }

    public function create()
    {
        $mailTypes = MailType::active()->get();
        $departments = Department::active()->get();

        return view('incoming-mails.create', compact('mailTypes', 'departments'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'mail_number' => 'required|unique:incoming_mails,mail_number',
            'mail_date' => 'required|date',
            'received_date' => 'required|date',
            'sender' => 'required|string|max:255',
            'sender_address' => 'nullable|string',
            'subject' => 'required|string|max:255',
            'content' => 'nullable|string',
            'mail_type_id' => 'required|exists:mail_types,id',
            'department_id' => 'nullable|exists:departments,id',
            'priority' => 'required|in:low,normal,high,urgent',
            'notes' => 'nullable|string',
            'attachments.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120',
        ]);

        $validated['received_by'] = auth()->id();
        $validated['status'] = 'received';

        $incomingMail = IncomingMail::create($validated);

        // Handle file uploads
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('incoming-mails', 'public');
                
                $incomingMail->attachments()->create([
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'file_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize(),
                    'uploaded_by' => auth()->id(),
                ]);
            }
        }

        // Create tracking history
        $incomingMail->trackingHistories()->create([
            'user_id' => auth()->id(),
            'action' => 'created',
            'description' => 'Surat masuk dibuat',
        ]);

        return redirect()->route('incoming-mails.index')
            ->with('success', 'Surat masuk berhasil ditambahkan!');
    }

    public function show(IncomingMail $incomingMail)
    {
        $incomingMail->load([
            'mailType',
            'department',
            'receivedBy',
            'dispositions.recipients.user',
            'attachments',
            'trackingHistories.user'
        ]);

        return view('incoming-mails.show', compact('incomingMail'));
    }

    public function edit(IncomingMail $incomingMail)
    {
        $mailTypes = MailType::active()->get();
        $departments = Department::active()->get();

        return view('incoming-mails.edit', compact('incomingMail', 'mailTypes', 'departments'));
    }

    public function update(Request $request, IncomingMail $incomingMail)
    {
        $validated = $request->validate([
            'mail_number' => 'required|unique:incoming_mails,mail_number,' . $incomingMail->id,
            'mail_date' => 'required|date',
            'received_date' => 'required|date',
            'sender' => 'required|string|max:255',
            'sender_address' => 'nullable|string',
            'subject' => 'required|string|max:255',
            'content' => 'nullable|string',
            'mail_type_id' => 'required|exists:mail_types,id',
            'department_id' => 'nullable|exists:departments,id',
            'priority' => 'required|in:low,normal,high,urgent',
            'status' => 'required|in:received,in_process,disposition,completed,archived',
            'notes' => 'nullable|string',
            'attachments.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120',
        ]);

        $oldStatus = $incomingMail->status;
        $incomingMail->update($validated);

        // Handle new file uploads
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('incoming-mails', 'public');
                
                $incomingMail->attachments()->create([
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'file_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize(),
                    'uploaded_by' => auth()->id(),
                ]);
            }
        }

        // Track status change
        if ($oldStatus != $incomingMail->status) {
            $incomingMail->trackingHistories()->create([
                'user_id' => auth()->id(),
                'action' => 'status_changed',
                'status_from' => $oldStatus,
                'status_to' => $incomingMail->status,
                'description' => 'Status surat diubah',
            ]);
        } else {
            $incomingMail->trackingHistories()->create([
                'user_id' => auth()->id(),
                'action' => 'updated',
                'description' => 'Surat masuk diperbarui',
            ]);
        }

        return redirect()->route('incoming-mails.show', $incomingMail)
            ->with('success', 'Surat masuk berhasil diperbarui!');
    }

    public function destroy(IncomingMail $incomingMail)
    {
        $incomingMail->delete();

        return redirect()->route('incoming-mails.index')
            ->with('success', 'Surat masuk berhasil dihapus!');
    }
}