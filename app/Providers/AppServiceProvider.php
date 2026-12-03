<?php

namespace App\Providers;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Comment;
use App\Models\MusicList;
use App\Models\Review;
use App\Models\Track;
use App\Models\TrackReview;
use App\Policies\CommentPolicy;
use App\Policies\MusicListPolicy;
use App\Policies\ReviewPolicy;
use App\Policies\TrackReviewPolicy;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(\App\Services\Music\MusicManager::class);
    }

    public function boot(): void
    {
        // Em produção (Render) todos os links/assets saem em https.
        if ($this->app->environment('production')) \Illuminate\Support\Facades\URL::forceScheme('https');

        Relation::enforceMorphMap([
            'review' => Review::class, 'track_review' => TrackReview::class, 'list' => MusicList::class,
            'album' => Album::class, 'track' => Track::class, 'artist' => Artist::class, 'comment' => Comment::class,
            'user' => \App\Models\User::class,
        ]);

        \Illuminate\Pagination\Paginator::defaultView('vendor.pagination.trackscore');

        Gate::policy(Review::class, ReviewPolicy::class);
        Gate::policy(TrackReview::class, TrackReviewPolicy::class);
        Gate::policy(MusicList::class, MusicListPolicy::class);
        Gate::policy(Comment::class, CommentPolicy::class);

        // Tentativas de login: por e-mail+IP (abuso/força bruta).
        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(6)->by(mb_strtolower((string) $r->input('email')).'|'.$r->ip()));
        RateLimiter::for('register', fn (Request $r) => Limit::perMinute(5)->by($r->ip()));
        RateLimiter::for('notifications', fn (Request $r) => Limit::perMinute(90)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('social', fn (Request $r) => Limit::perMinute(60)->by($r->user()?->id ?: $r->ip()));
    }
}
