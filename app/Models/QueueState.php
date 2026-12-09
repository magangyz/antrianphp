<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QueueState extends Model
{
    protected $table = 'queue_state';

    public $timestamps = false;

    protected $fillable = [
        'id',
        'current_queue',
        'next_number',
        'total_queue',
        'processed_queue',
        'remaining_queue',
        'queue_note',
    ];
}
