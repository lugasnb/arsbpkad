<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'nip',
        'name',
        'email',
        'password',
        'role_id',
        'department_id',
        'phone',
        'address',
        'avatar',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // Relationships
    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function incomingMailsReceived()
    {
        return $this->hasMany(IncomingMail::class, 'received_by');
    }

    public function outgoingMailsCreated()
    {
        return $this->hasMany(OutgoingMail::class, 'created_by');
    }

    public function outgoingMailsApproved()
    {
        return $this->hasMany(OutgoingMail::class, 'approved_by');
    }

    public function dispositionsSent()
    {
        return $this->hasMany(Disposition::class, 'from_user_id');
    }

    public function dispositionRecipients()
    {
        return $this->hasMany(DispositionRecipient::class);
    }

    public function uploadedAttachments()
    {
        return $this->hasMany(MailAttachment::class, 'uploaded_by');
    }

    public function trackingHistories()
    {
        return $this->hasMany(MailTrackingHistory::class);
    }

    // Helper methods
    public function isAdmin()
    {
        return $this->role->name === 'admin';
    }

    public function isKepala()
    {
        return $this->role->name === 'kepala_bagian';
    }

    public function isStaff()
    {
        return $this->role->name === 'staff';
    }

    public function hasRole($role)
    {
        return $this->role->name === $role;
    }

    public function canApprove()
    {
        return in_array($this->role->name, ['admin', 'kepala_bagian']);
    }
}