<?php

namespace App\Http\Controllers;

use App\Models\OutgoingMail;
use App\Models\MailType;
use App\Models\Department;
use Illuminate\Http\Request;

class OutgoingMailController extends Controller
{
    public function index(Request $request)
    {
        $query = OutgoingMail::with(['mailType', 'department', 'creator', 'approver']);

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
            $query->whereDate('mail_date', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to != '') {
            $query->whereDate('mail_date', '<=', $request->date_to);
        }

        // Search
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('mail_number', 'like', "%{$search}%")
                  ->orWhere('recipient', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%");
            });
        }

        $outgoingMails = $query->orderBy('mail_date', 'desc')->paginate(20);

        return view('outgoing-mails.index', compact('outgoingMails'));
    }

    public function create()
    {
        $mailTypes = MailType::active()->get();
        $departments = Department::active()->get();

        return view('outgoing-mails.create', compact('mailTypes', 'departments'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'mail_number' => 'required|unique:outgoing_mails,mail_number',
            'mail_date' => 'required|date',
            'recipient' => 'required|string|max:255',
            'recipient_address' => 'nullable|string',
            'subject' => 'required|string|max:255',
            'content' => 'nullable|string',
            'mail_type_id' => 'required|exists:mail_types,id',
            'department_id' => 'nullable|exists:departments,id',
            'priority' => 'required|in:low,normal,high,urgent',
            'notes' => 'nullable|string',
            'attachments.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120',
        ]);

        $validated['created_by'] = auth()->id();
        $validated['status'] = $request->input('action') === 'submit' ? 'pending_approval' : 'draft';

        $outgoingMail = OutgoingMail::create($validated);

        // Handle file uploads
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('outgoing-mails', 'public');
                
                $outgoingMail->attachments()->create([
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'file_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize(),
                    'uploaded_by' => auth()->id(),
                ]);
            }
        }

        // Create tracking history
        $outgoingMail->trackingHistories()->create([
            'user_id' => auth()->id(),
            'action' => 'created',
            'description' => $validated['status'] === 'draft' ? 'Draft surat keluar dibuat' : 'Surat keluar diajukan untuk persetujuan',
        ]);

        return redirect()->route('outgoing-mails.index')
            ->with('success', 'Surat keluar berhasil ditambahkan!');
    }

    public function show(OutgoingMail $outgoingMail)
    {
        $outgoingMail->load([
            'mailType',
            'department',
            'creator',
            'approver',
            'attachments',
            'trackingHistories.user'
        ]);

        return view('outgoing-mails.show', compact('outgoingMail'));
    }

    public function edit(OutgoingMail $outgoingMail)
    {
        // Only allow edit if status is draft
        if (!$outgoingMail->canEdit()) {
            return redirect()->route('outgoing-mails.show', $outgoingMail)
                ->with('error', 'Surat yang sudah diajukan tidak dapat diedit!');
        }

        $mailTypes = MailType::active()->get();
        $departments = Department::active()->get();

        return view('outgoing-mails.edit', compact('outgoingMail', 'mailTypes', 'departments'));
    }

    public function update(Request $request, OutgoingMail $outgoingMail)
    {
        if (!$outgoingMail->canEdit()) {
            return redirect()->route('outgoing-mails.show', $outgoingMail)
                ->with('error', 'Surat yang sudah diajukan tidak dapat diedit!');
        }

        $validated = $request->validate([
            'mail_number' => 'required|unique:outgoing_mails,mail_number,' . $outgoingMail->id,
            'mail_date' => 'required|date',
            'recipient' => 'required|string|max:255',
            'recipient_address' => 'nullable|string',
            'subject' => 'required|string|max:255',
            'content' => 'nullable|string',
            'mail_type_id' => 'required|exists:mail_types,id',
            'department_id' => 'nullable|exists:departments,id',
            'priority' => 'required|in:low,normal,high,urgent',
            'notes' => 'nullable|string',
            'attachments.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120',
        ]);

        $validated['status'] = $request->input('action') === 'submit' ? 'pending_approval' : 'draft';
        
        $outgoingMail->update($validated);

        // Handle new file uploads
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('outgoing-mails', 'public');
                
                $outgoingMail->attachments()->create([
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'file_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize(),
                    'uploaded_by' => auth()->id(),
                ]);
            }
        }

        $outgoingMail->trackingHistories()->create([
            'user_id' => auth()->id(),
            'action' => 'updated',
            'description' => 'Surat keluar diperbarui',
        ]);

        return redirect()->route('outgoing-mails.show', $outgoingMail)
            ->with('success', 'Surat keluar berhasil diperbarui!');
    }

    public function destroy(OutgoingMail $outgoingMail)
    {
        if (!$outgoingMail->canEdit()) {
            return redirect()->route('outgoing-mails.index')
                ->with('error', 'Surat yang sudah diajukan tidak dapat dihapus!');
        }

        $outgoingMail->delete();

        return redirect()->route('outgoing-mails.index')
            ->with('success', 'Surat keluar berhasil dihapus!');
    }
}