<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ExternalIdentifier extends Model { public $timestamps = false; protected $guarded = [];

    public function album() { return $this->belongsTo(Album::class); } }
