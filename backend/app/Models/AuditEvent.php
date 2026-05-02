<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditEvent extends Model
{
    protected $table = 'audit_events';
    public $timestamps = false;

    protected $fillable = [
        'action', 'actor', 'actor_id',
        'resource', 'resource_type', 'resource_id', 'meta',
    ];

    protected $casts = [
        'meta'       => 'array',
        'created_at' => 'datetime',
    ];

    // Append-only — never update
    public static function log(string $action, string $resource, array $meta = [], ?int $actorId = null, string $actor = 'System'): void
    {
        static::create([
            'action'      => $action,
            'actor'       => $actor,
            'actor_id'    => $actorId,
            'resource'    => $resource,
            'meta'        => $meta,
            'created_at'  => now(),
        ]);
    }
}
