<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A public URL that returned a 404. Repeat requests for the same path
 * increment `hits` instead of adding rows, so the admin list reads like a
 * report of missing pages ordered by traffic.
 */
class NotFoundLog extends Model
{
    protected $table = 'not_found_logs';

    protected $guarded = [];

    protected $casts = [
        'hits' => 'integer',
        'first_seen_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];
}
