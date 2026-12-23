<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminNotification extends Model
{
    protected $fillable = [
        'title',
        'message',
        'type',
        'target_role',
        'sent_by',
        'is_read',
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];
}
