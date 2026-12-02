<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\LibraryEntry;
use App\Models\Review;
use App\Models\Track;
use App\Models\TrackReview;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /** Minhas avaliações (álbuns e músicas). */
    public function index(Request $request)
    {
        $user = $request->user();
        $order = $request->query('ordem', 'recentes');
        $reviews = $user->reviews()->with('album.artists')->withCount(['likes', 'comments'])
            ->when($order === 'nota', fn ($q) => $q->orderByDesc('rating'))->latest()->paginate(18, ['*'], 'albuns')->withQueryString();
        $trackReviews = $user->trackReviews()->with('track.artists', 'track.album')->latest()->paginate(12, ['*'], 'musicas')->withQueryString();
        return view('reviews.index', compact('reviews', 'trackReviews', 'order'));
    }

    /** Compatibilidade: antiga tela de "criar avaliação" agora é a busca unificada. */
    public function create()
    {
        return redirect()->route('search')->with('status', 'Pesquise o álbum ou a música que você quer avaliar.');
    }

    public function rate(Album $album)
    {
        return redirect()->to(route('albums.show', $album->slug).'#avaliar');
    }

    public function storeAlbum(Request $request, Album $album)
    {
        $data = $request->validate([
            'rating' => ['required', 'numeric', 'between:0.5,5', 'multiple_of:0.5'],
            'comentario' => ['nullable', 'string', 'max:5000'],
            'contains_spoilers' => ['nullable', 'boolean'],
        ], ['rating.required' => 'Escolha uma nota.', 'rating.between' => 'A nota vai de 0,5 a 5.', 'rating.multiple_of' => 'Use passos de 0,5.']);

        $user = $request->user();
        $review = Review::updateOrCreate(['user_id' => $user->id, 'album_id' => $album->id],
            ['rating' => $data['rating'], 'body' => $data['comentario'] ?? null, 'contains_spoilers' => $request->boolean('contains_spoilers')]);

        // Quem avalia já ouviu: marca como "ouvido", sem sobrescrever outro estado escolhido.
        LibraryEntry::firstOrCreate(['user_id' => $user->id, 'album_id' => $album->id], ['status' => 'listened']);
        if ($review->wasRecentlyCreated) ActivityLogger::record($user, 'review', 'review', $review->id);

        return redirect()->to(route('albums.show', $album->slug).'#avaliacoes')->with('status', $review->wasRecentlyCreated ? 'Avaliação publicada.' : 'Avaliação atualizada.');
    }

    public function destroyAlbum(Request $request, Review $review)
    {
        $this->authorize('delete', $review);
        $slug = $review->album->slug;
        ActivityLogger::forget('review', $review->id);
        $review->delete();
        return redirect()->route('albums.show', $slug)->with('status', 'Avaliação excluída.');
    }

    public function storeTrack(Request $request, Track $track)
    {
        $data = $request->validate([
            'rating' => ['required', 'numeric', 'between:0.5,5', 'multiple_of:0.5'],
            'comentario' => ['nullable', 'string', 'max:2000'],
        ], ['rating.required' => 'Escolha uma nota.', 'rating.between' => 'A nota vai de 0,5 a 5.', 'rating.multiple_of' => 'Use passos de 0,5.']);

        $user = $request->user();
        $review = TrackReview::updateOrCreate(['user_id' => $user->id, 'track_id' => $track->id], ['rating' => $data['rating'], 'body' => $data['comentario'] ?? null]);
        if ($review->wasRecentlyCreated) ActivityLogger::record($user, 'track_review', 'track_review', $review->id);

        return redirect()->to(route('tracks.show', $track->slug).'#avaliar')->with('status', $review->wasRecentlyCreated ? 'Avaliação da música publicada.' : 'Avaliação da música atualizada.');
    }

    public function destroyTrack(Request $request, TrackReview $review)
    {
        $this->authorize('delete', $review);
        $slug = $review->track->slug;
        ActivityLogger::forget('track_review', $review->id);
        $review->delete();
        return redirect()->route('tracks.show', $slug)->with('status', 'Avaliação da música excluída.');
    }
}
