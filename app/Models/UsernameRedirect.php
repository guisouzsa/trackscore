<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsernameRedirect extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    public function user() { return $this->belongsTo(User::class); }
}
