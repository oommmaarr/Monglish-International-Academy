<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequestStepInstance extends Model
{
    protected $table = 'request_step_instances';

    protected $fillable = [
        'request_id', 'step_id', 'name', 'role',
        'snapshot_members', 'type', 'approval_mode',
        'group', 'order', 'sla_hours', 'status',
        'approved_count', 'version',
    ];

    protected $casts = [
        'snapshot_members' => 'array',
    ];

    public function request()
    {
        return $this->belongsTo(WorkflowRequest::class, 'request_id');
    }

    public function approvals()
    {
        return $this->hasMany(StepApproval::class, 'step_instance_id');
    }

    public function isPending(): bool   { return $this->status === 'pending'; }
    public function isApproved(): bool  { return $this->status === 'approved'; }
    public function isRejected(): bool  { return $this->status === 'rejected'; }
    public function isWaiting(): bool   { return $this->status === 'waiting'; }
}
