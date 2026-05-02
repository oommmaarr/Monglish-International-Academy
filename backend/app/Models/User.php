<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = ['name', 'email', 'password', 'status'];
    protected $hidden   = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
    ];

    // ── JWT ─────────────────────────────────────────────
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [
            'role'  => $this->getRoleNames()->first() ?? 'employee',
            'name'  => $this->name,
            'email' => $this->email,
        ];
    }

    // ── Relationships ────────────────────────────────────
    public function requests()
    {
        return $this->hasMany(WorkflowRequest::class, 'employee_id');
    }

    public function approvals()
    {
        return $this->hasMany(StepApproval::class, 'approver_id');
    }

    // ── Helpers ─────────────────────────────────────────
    public function isActive(): bool
    {
        return ($this->status ?? 'active') === 'active';
    }

    public function getInitials(): string
    {
        return collect(explode(' ', $this->name))
            ->map(fn($n) => strtoupper($n[0]))
            ->take(2)
            ->implode('');
    }
}
