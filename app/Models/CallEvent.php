<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CallEvent extends Model
{
    protected $table = 'call_events';

    public $timestamps = false;

    protected $fillable = [
        'queue_number',
        'created_at',
    ];
}
