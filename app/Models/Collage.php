<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Composição visual de capas. Guarda apenas ids de álbuns + configuração (veja a migration). */
class Collage extends Model
{
    protected $guarded = [];
    protected $casts = ['is_public' => 'boolean', 'config' => 'array', 'items' => 'array'];

    public const LAYOUTS = ['grid', 'mosaic', 'stack', 'overlap', 'editorial', 'asym', 'list', 'split', 'freeform'];
    /** Fundos: pintados no navegador (veja collage.js); aqui só a lista permitida. */
    public const BACKGROUNDS = [
        'white', 'mist', 'dark', 'ink',                                                    // legados
        'black', 'graphite', 'navy', 'paleblue', 'sand',                                   // minimalistas
        'stars', 'stars-sparse', 'constellation', 'moon', 'nightglow',                     // céu
        'g-blue-white', 'g-navy', 'g-gray-blue', 'g-cover',                                // gradientes
        'paper', 'grain', 'editorial', 'matte', 'print',                                   // texturas
        'lq-glass', 'lq-reflect', 'lq-liquid', 'lq-glow',                                  // liquid glass
        'custom-solid', 'custom-gradient',                                                 // personalizados
    ];
    /** story 1080×1920 (principal), portrait 1080×1350, square 1080×1080. vertical = story e horizontal = paisagem, mantidos só para colagens antigas. */
    public const ASPECTS = ['story', 'portrait', 'square', 'vertical', 'horizontal'];
    public const SOURCES = ['ts', 'sp'];
    public const KINDS = ['album', 'artist', 'track'];
    public const MAX_ITEMS = 40;

    public const DEFAULT_CONFIG = ['layout' => 'grid', 'bg' => 'white', 'aspect' => 'square', 'gap' => 16, 'size' => 100, 'rotation' => 6, 'align' => 'center',
        'show' => ['title' => true, 'description' => false, 'user' => true, 'count' => false, 'date' => false, 'brand' => true,
            'names' => false, 'artists' => false, 'pos' => false, 'rating' => false, 'stars' => false, 'origin' => false, 'period' => false],
        'c1' => '#0f1722', 'c2' => '#344c65', 'intensity' => 60, 'meta' => ['period' => null]];

    protected static function booted(): void
    {
        static::creating(fn (self $c) => $c->slug ??= (string) Str::uuid());
    }

    public function getRouteKeyName(): string { return 'slug'; }
    public function user() { return $this->belongsTo(User::class); }
    public function settings(): array { return array_replace_recursive(self::DEFAULT_CONFIG, $this->config ?? []); }
}
