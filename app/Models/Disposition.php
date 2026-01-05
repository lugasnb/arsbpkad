<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Disposition extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'disposition_number',
        'incoming_mail_id',
        'from_user_id',
        'disposition_date',
        'instruction',
        'priority',
        'due_date',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'disposition_date' => 'date',
            'due_date' => 'date',
        ];
    }

    // Relationships
    public function incomingMail()
    {
        return $this->belongsTo(IncomingMail::class);
    }

    public function fromUser()
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function recipients()
    {
        return $this->hasMany(DispositionRecipient::class);
    }

    public function recipientsTo()
    {
        return $this->hasMany(DispositionRecipient::class)->where('action_type', 'to');
    }

    public function recipientsCc()
    {
        return $this->hasMany(DispositionRecipient::class)->where('action_type', 'cc');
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

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeOverdue($query)
    {
        return $query->where('due_date', '<', now())
                    ->whereNotIn('status', ['completed', 'cancelled']);
    }

    // Helper methods
    public function updateStatus($newStatus, $user, $description = null)
    {
        $oldStatus = $this->status;
        $this->status = $newStatus;
        $this->save();

        // Create tracking history
        $this->trackingHistories()->create([
            'user_id' => $user->id,
            'action' => 'status_changed',
            'status_from' => $oldStatus,
            'status_to' => $newStatus,
            'description' => $description,
        ]);

        // Update incoming mail status
        if ($newStatus === 'completed') {
            $this->incomingMail->updateStatus('completed', $user, 'Disposisi selesai');
        }
    }

    public function isOverdue()
    {
        return $this->due_date && 
               $this->due_date->isPast() && 
               !in_array($this->status, ['completed', 'cancelled']);
    }

    public function canComplete()
    {
        return $this->status === 'in_progress';
    }
}