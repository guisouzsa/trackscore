<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SearchHistory extends Model
{
    public $timestamps = false;
    protected $table = 'search_history';
    protected $guarded = [];
    protected $casts = ['searched_at' => 'datetime'];
}
