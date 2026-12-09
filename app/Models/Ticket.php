<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    protected $table = 'tickets';

    public $timestamps = false;

    protected $fillable = [
        'ticket_number',
        'status',
        'created_at',
        'called_at',
    ];
}
