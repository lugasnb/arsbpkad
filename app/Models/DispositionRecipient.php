<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DispositionRecipient extends Model
{
    use HasFactory;

    protected $fillable = [
        'disposition_id',
        'user_id',
        'action_type',
        'status',
        'read_at',
        'completed_at',
        'response',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    // Relationships
    public function disposition()
    {
        return $this->belongsTo(Disposition::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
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

    public function scopeRead($query)
    {
        return $query->where('status', 'read');
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeTo($query)
    {
        return $query->where('action_type', 'to');
    }

    public function scopeCc($query)
    {
        return $query->where('action_type', 'cc');
    }

    // Helper methods
    public function markAsRead()
    {
        if (!$this->read_at) {
            $this->read_at = now();
            $this->status = 'read';
            $this->save();

            // Update disposition status
            if ($this->disposition->status === 'pending') {
                $this->disposition->updateStatus('in_progress', $this->user);
            }
        }
    }

    public function markAsCompleted($response = null)
    {
        $this->status = 'completed';
        $this->completed_at = now();
        if ($response) {
            $this->response = $response;
        }
        $this->save();

        // Check if all recipients are completed
        $allCompleted = $this->disposition->recipientsTo()
            ->where('status', '!=', 'completed')
            ->count() === 0;

        if ($allCompleted) {
            $this->disposition->updateStatus('completed', $this->user, 'Semua penerima telah menyelesaikan disposisi');
        }
    }

    public function isRead()
    {
        return $this->read_at !== null;
    }

    public function isCompleted()
    {
        return $this->status === 'completed';
    }
}