<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class IncomingMail extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'mail_number',
        'mail_date',
        'received_date',
        'sender',
        'sender_address',
        'subject',
        'content',
        'mail_type_id',
        'department_id',
        'received_by',
        'status',
        'priority',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'mail_date' => 'date',
            'received_date' => 'date',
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

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function dispositions()
    {
        return $this->hasMany(Disposition::class);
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

    public function scopeReceived($query)
    {
        return $query->where('status', 'received');
    }

    public function scopeInProcess($query)
    {
        return $query->where('status', 'in_process');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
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
    }

    public function canDispose()
    {
        return in_array($this->status, ['received', 'in_process']);
    }
}