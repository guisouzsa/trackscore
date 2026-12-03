<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\TrackReview;
use App\Support\Music\Images;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Editor de Music Cards. A imagem é desenhada no navegador (canvas) — nada de imagem é gerado ou guardado no servidor.
 * Só o autor da avaliação abre o editor; o link público só é oferecido se o perfil realmente mostra avaliações a visitantes.
 */
class ShareCardController extends Controller
{
    public const TEMPLATES = ['cinematic', 'editorial', 'classic', 'minimal'];

    public function album(Request $request, Review $review)
    {
        abort_unless($review->user_id === $request->user()->id, 403);
        $review->load('album.artists');
        $a = $review->album;
        return $this->editor($request, 'album', $review, $a->title, $a->artistNames(), $a->cover_url, route('albums.show', $a->slug).'#avaliacao-'.$review->id, route('albums.show', $a->slug));
    }

    public function track(Request $request, TrackReview $review)
    {
        abort_unless($review->user_id === $request->user()->id, 403);
        $review->load('track.artists', 'track.album');
        $t = $review->track;
        return $this->editor($request, 'track', $review, $t->title, $t->artists->pluck('name')->join(', '), $t->cover_url ?: $t->album?->cover_url, route('tracks.show', $t->slug).'#avaliacao-'.$review->id, route('tracks.show', $t->slug));
    }

    private function editor(Request $request, string $kind, $review, string $title, string $artist, ?string $cover, string $reviewUrl, string $backUrl)
    {
        $user = $request->user();
        $publicLink = ! $user->is_private && $user->showsSection('reviews', null);
        $card = [
            'kind' => $kind, 'title' => $title, 'artist' => $artist,
            'rating' => (float) $review->rating, 'body' => (string) $review->body,
            'spoiler' => (bool) ($review->contains_spoilers ?? false),
            'date' => $review->created_at->translatedFormat('d \d\e M \d\e Y'),
            'name' => $user->shownName(), 'username' => '@'.$user->username,
            'cover' => $cover ? route('image.proxy', ['u' => Images::cover($cover, 1000)]) : null,
            'link' => $publicLink ? $reviewUrl : null,
            'prefs' => $user->card_prefs ?? new \stdClass,
            'saveUrl' => route('cards.prefs'),
        ];
        return view('cards.editor', ['card' => $card, 'backUrl' => $backUrl, 'reviewUrl' => $reviewUrl, 'publicLink' => $publicLink, 'kind' => $kind]);
    }

    /** Salva (a pedido do usuário) as preferências do editor. Só valores de uma lista fechada são aceitos. */
    public function savePrefs(Request $request)
    {
        $data = $request->validate([
            'template' => ['required', Rule::in(self::TEMPLATES)],
            'format' => ['required', Rule::in(['story', 'post', 'square'])],
            'bg' => ['required', Rule::in(['blur', 'derived', 'solid', 'dark', 'light', 'gradient'])],
            'solid' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'coverSize' => ['required', 'integer', 'between:40,100'],
            'coverAlign' => ['required', Rule::in(['left', 'center'])],
            'shadow' => ['required', 'boolean'],
            'radius' => ['required', Rule::in([0, 12, 32])],
            'font' => ['required', Rule::in(['sans', 'serif', 'neutral'])],
            'scale' => ['required', Rule::in([90, 100, 115])],
            'weight' => ['required', Rule::in(['regular', 'bold'])],
            'align' => ['required', Rule::in(['left', 'center'])],
            'ratingStyle' => ['required', Rule::in(['stars', 'number', 'both', 'none'])],
            'showBody' => ['required', 'boolean'], 'showDate' => ['required', 'boolean'],
            'showUser' => ['required', 'boolean'], 'showBrand' => ['required', 'boolean'],
        ]);
        $request->user()->update(['card_prefs' => $data]);
        return response()->json(['ok' => true]);
    }

    /** Volta às configurações originais dos modelos. */
    public function resetPrefs(Request $request)
    {
        $request->user()->update(['card_prefs' => null]);
        return response()->json(['ok' => true]);
    }
}
