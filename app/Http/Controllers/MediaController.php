<?php

namespace App\Http\Controllers;

use App\Models\UserImage;

/** Serve foto de perfil/banner guardados no banco. A URL leva o checksum, então o cache pode ser imutável. */
class MediaController extends Controller
{
    public function show(string $kind, int $user, string $v)
    {
        abort_unless(in_array($kind, UserImage::KINDS, true), 404);
        $img = UserImage::where('user_id', $user)->where('kind', $kind)->first(['mime', 'checksum', 'data']);
        abort_unless($img, 404);
        $bytes = base64_decode($img->data, true);
        abort_if($bytes === false, 404);
        return response($bytes, 200, [
            'Content-Type' => $img->mime,
            'Content-Length' => strlen($bytes),
            'X-Content-Type-Options' => 'nosniff',
            'ETag' => '"'.$img->checksum.'"',
            // versão antiga na URL continua servindo a imagem atual: nunca 404 por cache desatualizado
            'Cache-Control' => $v === $img->checksum ? 'public, max-age=31536000, immutable' : 'public, max-age=60',
        ]);
    }
}
