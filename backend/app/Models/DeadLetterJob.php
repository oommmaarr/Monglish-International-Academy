<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeadLetterJob extends Model
{
    protected $table = 'dead_letter_jobs';

    protected $fillable = [
        'job_class', 'queue', 'payload', 'error',
        'attempts', 'status', 'failed_at', 'resolved_at',
    ];

    protected $casts = [
        'failed_at'   => 'datetime',
        'resolved_at' => 'datetime',
    ];
}
