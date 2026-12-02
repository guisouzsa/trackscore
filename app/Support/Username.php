<?php

namespace App\Support;

use App\Models\User;
use App\Models\UsernameRedirect;
use Illuminate\Support\Str;

/**
 * Regras do username público (@gui). O username NUNCA é chave de relacionamento: o vínculo é sempre o id interno,
 * e cada conta tem também um UUID permanente. Toda comparação é feita sobre a forma normalizada (minúscula).
 */
class Username
{
    public const MIN = 3;
    public const MAX = 30;
    public const PATTERN = '/^[a-z0-9][a-z0-9_]{2,29}$/';
    /** Dias mínimos entre duas trocas de username. */
    public const COOLDOWN_DAYS = 14;

    /** Nomes que colidiriam com rotas, marca ou papéis do sistema. */
    public const RESERVED = [
        'admin', 'administrador', 'administrator', 'root', 'system', 'sistema', 'staff', 'moderator', 'moderador', 'mod', 'support', 'suporte',
        'trackscore', 'track_score', 'track', 'score', 'oficial', 'official', 'equipe', 'team', 'help', 'ajuda', 'contato', 'contact',
        'api', 'app', 'www', 'mail', 'email', 'null', 'undefined', 'anonymous', 'anonimo', 'me', 'eu', 'u', 'user', 'users', 'usuario', 'usuarios',
        'login', 'logout', 'entrar', 'sair', 'cadastro', 'register', 'signup', 'perfil', 'profile', 'configuracoes', 'settings', 'conta', 'account',
        'buscar', 'busca', 'search', 'descobrir', 'discover', 'explorar', 'listas', 'lists', 'albuns', 'albums', 'musicas', 'tracks', 'artistas', 'artists',
        'comunidade', 'community', 'biblioteca', 'library', 'favoritos', 'favorites', 'avaliacoes', 'reviews', 'estatisticas', 'stats', 'notificacoes',
        'notifications', 'spotify', 'sobre', 'about', 'termos', 'terms', 'privacidade', 'privacy', 'seguidores', 'seguindo', 'followers', 'following',
        'build', 'assets', 'uploads', 'storage', 'vendor', 'public', 'static', 'robots', 'manifest', 'favicon', 'sitemap',
    ];

    public static function normalize(?string $value): string
    {
        return mb_strtolower(ltrim(trim((string) $value), '@'));
    }

    /** @return string|null mensagem de erro, ou null se for válido e estiver livre */
    public static function problem(?string $value, ?User $except = null): ?string
    {
        $name = self::normalize($value);
        if ($name === '') return 'Escolha um nome de usuário.';
        if (mb_strlen($name) < self::MIN) return 'Use pelo menos '.self::MIN.' caracteres.';
        if (mb_strlen($name) > self::MAX) return 'Use no máximo '.self::MAX.' caracteres.';
        if (! preg_match(self::PATTERN, $name)) return 'Use apenas letras minúsculas, números e _, começando por letra ou número.';
        if (str_contains($name, '__')) return 'Não use dois _ seguidos.';
        if (in_array($name, self::RESERVED, true)) return 'Este nome é reservado.';

        $taken = User::whereRaw('lower(username) = ?', [$name])->when($except, fn ($q) => $q->whereKeyNot($except->id))->exists();
        if ($taken) return 'Este nome de usuário já está em uso.';
        // Nomes abandonados continuam protegidos para o antigo dono (evita sequestro de links antigos).
        $held = UsernameRedirect::where('username', $name)->when($except, fn ($q) => $q->where('user_id', '!=', $except->id))->exists();
        if ($held) return 'Este nome de usuário já está em uso.';
        return null;
    }

    public static function available(?string $value, ?User $except = null): bool
    {
        return self::problem($value, $except) === null;
    }

    /** Gera um username livre a partir de um nome/e-mail. */
    public static function suggest(string $seed): string
    {
        $base = Str::of(Str::ascii($seed))->lower()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->limit(self::MAX - 5, '')->toString();
        if (mb_strlen($base) < self::MIN) $base = 'user'.$base;
        $candidate = $base;
        for ($i = 2; ! self::available($candidate); $i++) $candidate = $base.$i;
        return $candidate;
    }
}
