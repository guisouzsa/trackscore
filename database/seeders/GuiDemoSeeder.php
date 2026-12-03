<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\LibraryEntry;
use App\Models\Review;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Music\CatalogImporter;
use App\Services\Music\ProviderUnavailable;
use App\Support\Username;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * 50 avaliações de DEMONSTRAÇÃO para o perfil "gui" (veja data/gui_demo_reviews.php).
 *
 *  php artisan db:seed --class=GuiDemoSeeder
 *
 * - Só roda em ambiente local, testing ou demo.
 * - Idempotente: quem já avaliou o álbum (demo ou não) é pulado, nunca sobrescrito; rodar de novo não duplica nada.
 * - Não cria nem altera a conta: se o usuário não existir, avisa e termina.
 * - Os lançamentos são importados das fontes musicais reais (Deezer) e o artista é conferido antes de gravar.
 * - Marca as avaliações com is_demo = true. Nada disso é dado de reprodução do Spotify.
 */
class GuiDemoSeeder extends Seeder
{
    /** @var array{created:int,skipped:int,failed:array<int,string>} */
    public array $report = ['created' => 0, 'skipped' => 0, 'failed' => []];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing', 'demo'])) {
            $this->say('GuiDemoSeeder só roda em ambiente local, testing ou demo.');
            return;
        }
        $username = Username::normalize(env('DEMO_PROFILE_USERNAME', 'gui'));
        $user = User::whereRaw('lower(username) = ?', [$username])->first();
        if (! $user) {
            $this->say("Usuário @{$username} não encontrado. Crie a conta normalmente (cadastro) e rode o seeder de novo; nada foi alterado.");
            return;
        }

        $importer = app(CatalogImporter::class);
        foreach (require __DIR__.'/data/gui_demo_reviews.php' as [$deezerId, $expectedArtist, $rating, $comment]) {
            try {
                $album = $importer->album('deezer', (string) $deezerId);
            } catch (ProviderUnavailable $e) {
                $this->report['failed'][$deezerId] = 'fonte indisponível: '.$e->getMessage();
                continue;
            }
            if (! $album) { $this->report['failed'][$deezerId] = 'álbum não encontrado no Deezer'; continue; }
            if (! $album->artists->contains(fn ($a) => mb_strtolower($a->name) === mb_strtolower($expectedArtist))) {
                $this->report['failed'][$deezerId] = "artista diferente do esperado ({$album->artistNames()})";
                continue;
            }
            if (Review::where(['user_id' => $user->id, 'album_id' => $album->id])->exists()) { $this->report['skipped']++; continue; }

            $at = $this->dateFor($deezerId);
            $review = Review::create(['user_id' => $user->id, 'album_id' => $album->id, 'rating' => $rating, 'body' => $comment, 'is_demo' => true, 'created_at' => $at, 'updated_at' => $at]);
            LibraryEntry::firstOrCreate(['user_id' => $user->id, 'album_id' => $album->id], ['status' => 'listened']);
            ActivityLogger::record($user, 'review', 'review', $review->id);
            Activity::where(['user_id' => $user->id, 'subject_type' => 'review', 'subject_id' => $review->id])->update(['created_at' => $at]);
            $this->report['created']++;
        }

        $this->say(sprintf('Demo @%s: %d criadas, %d já existiam, %d falhas.', $username, $this->report['created'], $this->report['skipped'], count($this->report['failed'])));
        foreach ($this->report['failed'] as $id => $why) $this->say("  falhou {$id}: {$why}");
    }

    /** Data determinística (igual a cada execução), de 18/11 a 01/12 de 2026, depois da criação da conta. */
    private function dateFor(int $deezerId): Carbon
    {
        $h = crc32((string) $deezerId);
        return Carbon::create(2026, 11, 18, 0, 0, 0)->addDays($h % 14)->setTime(8 + intdiv($h, 14) % 15, intdiv($h, 210) % 60);
    }

    private function say(string $message): void
    {
        if (isset($this->command)) $this->command->line($message);
    }
}
