<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Artist;
use App\Models\LibraryEntry;
use App\Models\MusicList;
use App\Models\Review;
use App\Models\TrackReview;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Music\CatalogImporter;
use App\Services\Music\ProviderUnavailable;
use App\Support\Username;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Popula o perfil de demonstração "gui" com conteúdo real do catálogo (Deezer) — veja data/gui_population.php.
 *
 *  php artisan db:seed --class=GuiPopulationSeeder
 *
 * - Só roda em local, testing ou demo. Não cria conta, não troca UUID/e-mail/senha/username, não mexe em avatar/banner.
 * - Idempotente: cada tabela tem chave única (usuário+álbum, usuário+faixa, usuário+slug…); o que já existe é pulado, nunca sobrescrito.
 * - Cada id é importado da fonte real e o artista é conferido; falhas são listadas, nunca substituídas por dado inventado.
 * - Funciona em SQLite e em Postgres (Supabase): basta apontar DB_CONNECTION/variáveis no .env e rodar.
 */
class GuiPopulationSeeder extends Seeder
{
    public array $report = ['created' => [], 'skipped' => [], 'failed' => []];
    private CatalogImporter $importer;
    private User $user;

    public function run(): void
    {
        if (! app()->environment(['local', 'testing', 'demo'])) { $this->say('GuiPopulationSeeder só roda em ambiente local, testing ou demo.'); return; }
        $username = Username::normalize(env('DEMO_PROFILE_USERNAME', 'gui'));
        $user = User::whereRaw('lower(username) = ?', [$username])->first();
        if (! $user) { $this->say("Usuário @{$username} não encontrado; nada foi alterado."); return; }
        $this->user = $user;
        $this->importer = app(CatalogImporter::class);
        $data = require __DIR__.'/data/gui_population.php';

        $this->profile($data['profile']);
        foreach ($data['reviews'] as $r) $this->review(...$r);
        foreach ($data['track_reviews'] as $r) $this->trackReview(...$r);
        foreach ($data['library_extra'] as [$id, $status]) $this->libraryExtra($id, $status);
        foreach ($data['favorite_albums'] as $id) $this->favoriteAlbum($id);
        $this->highlights($data['highlights']);
        foreach ($data['favorite_artists'] as [$name, $id]) $this->favoriteArtist($name, $id);
        foreach ($data['favorite_tracks'] as $id) $this->favoriteTrack($id);
        foreach ($data['lists'] as $slug => $l) $this->list($slug, ...$l);

        foreach (['created', 'skipped'] as $k) $this->say(strtoupper($k).': '.json_encode($this->report[$k]));
        foreach ($this->report['failed'] as $why) $this->say('FALHOU: '.$why);
    }

    private function profile(array $p): void
    {
        $u = $this->user; $changes = [];
        if (trim((string) $u->display_name) === '' || $u->display_name === 'gui') $changes['display_name'] = $p['display_name'];
        if (trim((string) $u->bio) === '' || mb_strtolower(trim($u->bio)) === 'music') $changes['bio'] = $p['bio'];
        if ($changes) { $u->forceFill($changes)->save(); $this->count('created', 'profile_fields', count($changes)); } else $this->count('skipped', 'profile_fields');
    }

    private function album(int $id, ?string $expected = null)
    {
        try { $album = $this->importer->album('deezer', (string) $id); }
        catch (ProviderUnavailable $e) { $this->fail("álbum {$id}: fonte indisponível"); return null; }
        if (! $album) { $this->fail("álbum {$id}: não encontrado no Deezer"); return null; }
        if ($expected && ! $album->artists->contains(fn ($a) => mb_strtolower($a->name) === mb_strtolower($expected))) { $this->fail("álbum {$id}: artista diferente do esperado ({$album->artistNames()})"); return null; }
        return $album;
    }

    private function at(int $id, int $from = 18, int $span = 14): Carbon
    {
        $h = crc32((string) $id);
        return Carbon::create(2026, 11, $from, 0, 0, 0)->addDays($h % $span)->setTime(8 + intdiv($h, 14) % 15, intdiv($h, 210) % 60);
    }

    private function review(int $id, string $artist, float $rating, ?string $body, string $status = 'listened'): void
    {
        if (! ($album = $this->album($id, $artist))) return;
        if (Review::where(['user_id' => $this->user->id, 'album_id' => $album->id])->exists()) { $this->count('skipped', 'reviews'); return; }
        DB::transaction(function () use ($album, $rating, $body, $status, $id) {
            $at = $this->at($id);
            $review = Review::create(['user_id' => $this->user->id, 'album_id' => $album->id, 'rating' => $rating, 'body' => $body, 'is_demo' => true, 'created_at' => $at, 'updated_at' => $at]);
            LibraryEntry::firstOrCreate(['user_id' => $this->user->id, 'album_id' => $album->id], ['status' => $status]);
            ActivityLogger::record($this->user, 'review', 'review', $review->id);
            Activity::where(['user_id' => $this->user->id, 'subject_type' => 'review', 'subject_id' => $review->id])->update(['created_at' => $at]);
        });
        $this->count('created', 'reviews');
    }

    private function trackReview(int $id, string $artist, float $rating, ?string $body): void
    {
        try { $track = $this->importer->track('deezer', (string) $id); } catch (ProviderUnavailable $e) { $this->fail("faixa {$id}: fonte indisponível"); return; }
        if (! $track) { $this->fail("faixa {$id}: não encontrada"); return; }
        if (! $track->artists->contains(fn ($a) => mb_strtolower($a->name) === mb_strtolower($artist))) { $this->fail("faixa {$id}: artista diferente ({$track->artists->pluck('name')->implode(', ')})"); return; }
        if (TrackReview::where(['user_id' => $this->user->id, 'track_id' => $track->id])->exists()) { $this->count('skipped', 'track_reviews'); return; }
        DB::transaction(function () use ($track, $rating, $body, $id) {
            $at = $this->at($id, 19, 12);
            $tr = TrackReview::create(['user_id' => $this->user->id, 'track_id' => $track->id, 'rating' => $rating, 'body' => $body, 'created_at' => $at, 'updated_at' => $at]);
            ActivityLogger::record($this->user, 'track_review', 'track_review', $tr->id);
            Activity::where(['user_id' => $this->user->id, 'subject_type' => 'track_review', 'subject_id' => $tr->id])->update(['created_at' => $at]);
        });
        $this->count('created', 'track_reviews');
    }

    private function libraryExtra(int $id, string $status): void
    {
        if (! ($album = $this->album($id))) return;
        $row = LibraryEntry::firstOrCreate(['user_id' => $this->user->id, 'album_id' => $album->id], ['status' => $status]);
        $this->count($row->wasRecentlyCreated ? 'created' : 'skipped', 'library_entries');
    }

    private function favoriteAlbum(int $id): void
    {
        if (! ($album = $this->album($id))) return;
        $new = DB::table('favorites')->insertOrIgnore(['user_id' => $this->user->id, 'album_id' => $album->id, 'created_at' => $this->at($id, 20, 10), 'updated_at' => $this->at($id, 20, 10)]);
        if ($new) { ActivityLogger::record($this->user, 'favorite', 'album', $album->id); Activity::where(['user_id' => $this->user->id, 'type' => 'favorite', 'subject_id' => $album->id])->update(['created_at' => $this->at($id, 20, 10)]); }
        $this->count($new ? 'created' : 'skipped', 'favorites');
    }

    /** Destaques (até 4): só ocupa vagas livres e nunca troca o que o dono já escolheu. */
    private function highlights(array $ids): void
    {
        foreach ($ids as $id) {
            $album = $this->importer->findAlbumByExternal('deezer', (string) $id);
            if (! $album) continue;
            $fav = DB::table('favorites')->where(['user_id' => $this->user->id, 'album_id' => $album->id]);
            if (! $fav->exists() || $fav->value('highlight_position')) continue;
            $taken = DB::table('favorites')->where('user_id', $this->user->id)->whereNotNull('highlight_position')->pluck('highlight_position')->all();
            $slot = collect([1, 2, 3, 4])->first(fn ($s) => ! in_array($s, $taken));
            if (! $slot) return;
            DB::table('favorites')->where(['user_id' => $this->user->id, 'album_id' => $album->id])->update(['highlight_position' => $slot]);
            $this->count('created', 'highlights');
        }
    }

    private function favoriteArtist(string $name, ?int $id): void
    {
        $artist = $id ? $this->importer->artist('deezer', (string) $id) : Artist::where('name', $name)->first();
        if (! $artist) { $this->fail("artista {$name}: não encontrado"); return; }
        if (mb_strtolower($artist->name) !== mb_strtolower($name)) { $this->fail("artista {$name}: a fonte devolveu {$artist->name}"); return; }
        $new = DB::table('favorite_artists')->insertOrIgnore(['user_id' => $this->user->id, 'artist_id' => $artist->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->count($new ? 'created' : 'skipped', 'favorite_artists');
    }

    private function favoriteTrack(int $id): void
    {
        $track = $this->importer->track('deezer', (string) $id);
        if (! $track) { $this->fail("faixa favorita {$id}: não encontrada"); return; }
        $new = DB::table('favorite_tracks')->insertOrIgnore(['user_id' => $this->user->id, 'track_id' => $track->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->count($new ? 'created' : 'skipped', 'favorite_tracks');
    }

    private function list(string $slug, string $title, string $description, bool $public, array $ids): void
    {
        $albums = [];
        foreach ($ids as $id) if ($a = $this->album($id)) $albums[] = $a;
        if (! $albums) return;
        $list = MusicList::where(['user_id' => $this->user->id, 'slug' => $slug])->first();
        $isNew = ! $list;
        DB::transaction(function () use (&$list, $slug, $title, $description, $public, $albums, $isNew) {
            $at = $this->at(crc32($slug) % 100000, 21, 9);
            if ($isNew) $list = MusicList::create(['user_id' => $this->user->id, 'slug' => $slug, 'title' => $title, 'description' => $description, 'is_public' => $public, 'cover_url' => $albums[0]->cover_url, 'created_at' => $at, 'updated_at' => $at]);
            foreach ($albums as $i => $a) $list->albums()->syncWithoutDetaching([$a->id => ['position' => $i + 1]]);
            if ($isNew && $public) { ActivityLogger::record($this->user, 'list', 'list', $list->id); Activity::where(['user_id' => $this->user->id, 'type' => 'list', 'subject_id' => $list->id])->update(['created_at' => $at]); }
        });
        $this->count($isNew ? 'created' : 'skipped', 'lists');
        $this->count('created', 'list_items', 0);
    }

    private function count(string $bucket, string $key, int $n = 1): void { $this->report[$bucket][$key] = ($this->report[$bucket][$key] ?? 0) + $n; }
    private function fail(string $why): void { $this->report['failed'][] = $why; }
    private function say(string $m): void { if (isset($this->command)) $this->command->line($m); }
}
