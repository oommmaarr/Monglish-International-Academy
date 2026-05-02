<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Workflow extends Model
{
    protected $fillable = ['name', 'description', 'steps', 'status'];

    protected $casts = [
        'steps' => 'array',
    ];

    public function requests()
    {
        return $this->hasMany(WorkflowRequest::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
