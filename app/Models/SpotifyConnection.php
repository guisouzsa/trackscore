<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpotifyConnection extends Model
{
    protected $guarded = [];
    protected $hidden = ['access_token', 'refresh_token'];
    protected $casts = ['access_token' => 'encrypted', 'refresh_token' => 'encrypted', 'expires_at' => 'datetime', 'last_synced_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }
}
