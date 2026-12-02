<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Album;
use App\Models\LibraryEntry;
use App\Models\MusicList;
use App\Models\Review;
use App\Models\User;
use App\Services\Music\CatalogLookup;
use App\Services\Music\MusicManager;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __construct(private MusicManager $music, private CatalogLookup $lookup) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $chart = $this->music->chart(0);
        $data = [
            'trending' => $this->lookup->annotate(array_slice($chart['albums'], 0, 12), 'album'),
            'recent' => $this->lookup->annotate(array_slice($this->music->recentReleases(0), 0, 12), 'album'),
            'reviews' => Review::with(['user', 'album.artists'])->withCount(['likes', 'comments'])->whereNotNull('body')->latest()->limit(6)->get(),
            'lists' => MusicList::with(['user', 'albums' => fn ($a) => $a->limit(4)])->withCount(['likes', 'albums', 'tracks'])->where('is_public', true)->orderByDesc('likes_count')->latest()->limit(4)->get(),
            'stats' => ['albums' => Album::count(), 'reviews' => Review::count(), 'users' => User::count()],
        ];

        if ($user) {
            $followingIds = $user->following()->pluck('users.id');
            $feed = Activity::with('user')->whereIn('user_id', $followingIds->push($user->id))->latest('created_at')->paginate(12)->withQueryString();
            $feed->loadMorph('subject', [
                Review::class => ['album.artists'], \App\Models\TrackReview::class => ['track.artists', 'track.album'],
                MusicList::class => ['user', 'albums'], Album::class => ['artists'],
            ]);
            $data += [
                'feed' => $feed, 'followingCount' => $followingIds->count() - 1,
                'listening' => LibraryEntry::with('album.artists')->where(['user_id' => $user->id, 'status' => 'listening'])->latest('updated_at')->limit(6)->get(),
                'want' => LibraryEntry::with('album.artists')->where(['user_id' => $user->id, 'status' => 'want'])->latest('updated_at')->limit(6)->get(),
                'suggestedUsers' => User::where('id', '!=', $user->id)->where('is_private', false)->whereNotIn('id', $followingIds)
                    ->withCount('reviews')->orderByDesc('reviews_count')->limit(5)->get(),
            ];
        }
        return view('home', $data);
    }

    public function community(Request $request)
    {
        $reviews = Review::with(['user', 'album.artists'])->withCount(['likes', 'comments'])
            ->when($request->user(), fn ($q) => $q->with(['likes' => fn ($l) => $l->select('users.id')]))
            ->latest()->paginate(12)->withQueryString();
        $popular = Album::with('artists')->withAvg('reviews', 'rating')->withCount('reviews')->has('reviews')->orderByDesc('reviews_count')->limit(8)->get();
        $people = User::where('is_private', false)->withCount(['reviews', 'followers'])->orderByDesc('reviews_count')->limit(6)->get();
        return view('community.index', compact('reviews', 'popular', 'people'));
    }
}
