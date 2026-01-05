<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MailType;
use Illuminate\Http\Request;

class MailTypeController extends Controller
{
    public function index(Request $request)
    {
        $query = MailType::query();

        // Filter by status
        if ($request->has('is_active') && $request->is_active != '') {
            $query->where('is_active', $request->is_active);
        }

        // Search
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $mailTypes = $query->orderBy('name')->paginate(20);

        return view('admin.mail-types.index', compact('mailTypes'));
    }

    public function create()
    {
        return view('admin.mail-types.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:20|unique:mail_types,code',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'required|boolean',
        ]);

        MailType::create($validated);

        return redirect()->route('admin.mail-types.index')
            ->with('success', 'Jenis surat berhasil ditambahkan!');
    }

    public function show(MailType $mailType)
    {
        $stats = [
            'incoming_mails' => $mailType->incomingMails()->count(),
            'outgoing_mails' => $mailType->outgoingMails()->count(),
        ];

        return view('admin.mail-types.show', compact('mailType', 'stats'));
    }

    public function edit(MailType $mailType)
    {
        return view('admin.mail-types.edit', compact('mailType'));
    }

    public function update(Request $request, MailType $mailType)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:20|unique:mail_types,code,' . $mailType->id,
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'required|boolean',
        ]);

        $mailType->update($validated);

        return redirect()->route('admin.mail-types.index')
            ->with('success', 'Jenis surat berhasil diperbarui!');
    }

    public function destroy(MailType $mailType)
    {
        // Check if mail type is being used
        if ($mailType->incomingMails()->count() > 0 || $mailType->outgoingMails()->count() > 0) {
            return redirect()->route('admin.mail-types.index')
                ->with('error', 'Jenis surat tidak dapat dihapus karena masih digunakan!');
        }

        $mailType->delete();

        return redirect()->route('admin.mail-types.index')
            ->with('success', 'Jenis surat berhasil dihapus!');
    }
}