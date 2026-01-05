<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MailTrackingHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'trackable_type',
        'trackable_id',
        'user_id',
        'action',
        'status_from',
        'status_to',
        'description',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    // Relationships
    public function trackable()
    {
        return $this->morphTo();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeByAction($query, $action)
    {
        return $query->where('action', $action);
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeRecent($query, $limit = 10)
    {
        return $query->orderBy('created_at', 'desc')->limit($limit);
    }

    // Helper methods
    public function getActionLabel()
    {
        $labels = [
            'created' => 'Dibuat',
            'updated' => 'Diperbarui',
            'status_changed' => 'Status Berubah',
            'disposition_created' => 'Disposisi Dibuat',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'sent' => 'Dikirim',
            'archived' => 'Diarsipkan',
        ];

        return $labels[$this->action] ?? $this->action;
    }

    public function getStatusLabel($status)
    {
        $labels = [
            // Incoming Mail
            'received' => 'Diterima',
            'in_process' => 'Diproses',
            'disposition' => 'Disposisi',
            'completed' => 'Selesai',
            'archived' => 'Diarsipkan',
            
            // Outgoing Mail
            'draft' => 'Draft',
            'pending_approval' => 'Menunggu Persetujuan',
            'approved' => 'Disetujui',
            'sent' => 'Terkirim',
            
            // Disposition
            'pending' => 'Menunggu',
            'in_progress' => 'Dalam Proses',
            'cancelled' => 'Dibatalkan',
            
            // Disposition Recipient
            'read' => 'Dibaca',
        ];

        return $labels[$status] ?? $status;
    }
}