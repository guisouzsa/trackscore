<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrackExternalIdentifier extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    public function track() { return $this->belongsTo(Track::class); }
}
