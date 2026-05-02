<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StepApproval extends Model
{
    protected $table = 'step_approvals';

    protected $fillable = [
        'step_instance_id', 'request_id', 'approver_id',
        'decision', 'comment', 'idempotency_key',
    ];

    public function stepInstance()
    {
        return $this->belongsTo(RequestStepInstance::class, 'step_instance_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function request()
    {
        return $this->belongsTo(WorkflowRequest::class, 'request_id');
    }
}
