<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrackReview extends Model
{
    protected $guarded = [];
    protected $casts = ['rating' => 'float'];

    public function user() { return $this->belongsTo(User::class); }
    public function track() { return $this->belongsTo(Track::class); }
}
