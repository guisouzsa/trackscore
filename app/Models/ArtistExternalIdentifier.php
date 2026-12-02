<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArtistExternalIdentifier extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    public function artist() { return $this->belongsTo(Artist::class); }
}
