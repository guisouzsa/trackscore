<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LibraryEntry extends Model
{
    public const STATUSES = [
        'listened' => 'Ouvido', 'listening' => 'Ouvindo agora', 'want' => 'Quero ouvir', 'dropped' => 'Abandonado',
    ];

    protected $guarded = [];

    public function user() { return $this->belongsTo(User::class); }
    public function album() { return $this->belongsTo(Album::class); }
}
