<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;

class UserImage extends Model
{
    protected $fillable = ['user_id', 'kind', 'mime', 'checksum', 'data'];
    public const KINDS = ['avatar', 'banner'];

    public function user() { return $this->belongsTo(User::class); }

    public static function urlFor(int $userId, string $kind, string $checksum): string
    {
        return '/midia/'.$kind.'/'.$userId.'/'.$checksum;
    }

    /** Grava (ou troca) a imagem do usuário e devolve a URL pública versionada. */
    public static function store(int $userId, string $kind, string $bytes, string $mime): string
    {
        $checksum = substr(hash('sha256', $bytes), 0, 12);
        static::updateOrCreate(['user_id' => $userId, 'kind' => $kind], ['mime' => $mime, 'checksum' => $checksum, 'data' => base64_encode($bytes)]);
        return static::urlFor($userId, $kind, $checksum);
    }

    public static function storeUpload(int $userId, string $kind, UploadedFile $file): string
    {
        return static::store($userId, $kind, (string) file_get_contents($file->getRealPath()), $file->getMimeType() ?: 'image/jpeg');
    }
}
