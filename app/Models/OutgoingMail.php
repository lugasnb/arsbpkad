<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OutgoingMail extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'mail_number',
        'mail_date',
        'recipient',
        'recipient_address',
        'subject',
        'content',
        'mail_type_id',
        'department_id',
        'created_by',
        'approved_by',
        'status',
        'priority',
        'sent_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'mail_date' => 'date',
            'sent_date' => 'date',
        ];
    }

    // Relationships
    public function mailType()
    {
        return $this->belongsTo(MailType::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function attachments()
    {
        return $this->morphMany(MailAttachment::class, 'attachable');
    }

    public function trackingHistories()
    {
        return $this->morphMany(MailTrackingHistory::class, 'trackable')->orderBy('created_at', 'desc');
    }

    // Scopes
    public function scopeStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopePriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopePendingApproval($query)
    {
        return $query->where('status', 'pending_approval');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeSent($query)
    {
        return $query->where('status', 'sent');
    }

    // Helper methods
    public function updateStatus($newStatus, $user, $description = null)
    {
        $oldStatus = $this->status;
        $this->status = $newStatus;
        
        if ($newStatus === 'sent' && !$this->sent_date) {
            $this->sent_date = now();
        }
        
        $this->save();

        // Create tracking history
        $this->trackingHistories()->create([
            'user_id' => $user->id,
            'action' => 'status_changed',
            'status_from' => $oldStatus,
            'status_to' => $newStatus,
            'description' => $description,
        ]);
    }

    public function approve($user)
    {
        $this->approved_by = $user->id;
        $this->updateStatus('approved', $user, 'Surat disetujui');
    }

    public function canEdit()
    {
        return $this->status === 'draft';
    }

    public function canApprove()
    {
        return $this->status === 'pending_approval';
    }
}