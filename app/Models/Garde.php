<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Garde extends Model
{
    protected $fillable = ['debut', 'fin', 'note'];

    protected $casts = ['debut' => 'date', 'fin' => 'date'];
}
