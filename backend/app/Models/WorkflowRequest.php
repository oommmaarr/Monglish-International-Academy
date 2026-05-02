<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkflowRequest extends Model
{
    protected $table = 'requests';

    protected $fillable = [
        'workflow_id', 'employee_id', 'title',
        'payload', 'status', 'current_step', 'total_steps',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function workflow()
    {
        return $this->belongsTo(Workflow::class);
    }

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function stepInstances()
    {
        return $this->hasMany(RequestStepInstance::class, 'request_id')->orderBy('order');
    }

    public function approvals()
    {
        return $this->hasMany(StepApproval::class, 'request_id');
    }

    public function currentStepInstance()
    {
        return $this->stepInstances()->where('status', 'pending')->first();
    }
}
