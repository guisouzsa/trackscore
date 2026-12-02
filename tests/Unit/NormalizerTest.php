<?php

namespace Tests\Unit;

use App\Support\Music\Images;
use App\Support\Music\Normalizer;
use PHPUnit\Framework\TestCase;

class NormalizerTest extends TestCase
{
    public function test_editions_are_kept_distinct(): void
    {
        $original = Normalizer::albumKey('Born To Die', 'Lana Del Rey');
        $this->assertNotSame($original, Normalizer::albumKey('Born To Die (Deluxe Version)', 'Lana Del Rey'));
        $this->assertNotSame($original, Normalizer::albumKey('Born To Die - Single', 'Lana Del Rey'));
        $this->assertNotSame(Normalizer::albumKey('Abbey Road', 'The Beatles'), Normalizer::albumKey('Abbey Road (Remastered 2009)', 'The Beatles'));
        $this->assertNotSame($original, Normalizer::albumKey('Born To Die (Live)', 'Lana Del Rey'));
    }

    public function test_same_release_from_different_sources_matches(): void
    {
        $this->assertSame(
            Normalizer::albumKey('Clube da Esquina', 'Milton Nascimento', 'Album'),
            Normalizer::albumKey('clube da esquina', 'MILTON NASCIMENTO', 'album'),
        );
        $this->assertSame(Normalizer::albumKey('Lust For Life', 'Lana Del Rey'), Normalizer::albumKey('Lust for Life', 'Lana Del Rey'));
        // acentos não importam
        $this->assertSame(Normalizer::albumKey('Tropicália', 'Caetano Veloso'), Normalizer::albumKey('Tropicalia', 'Caetano Veloso'));
    }

    public function test_release_types(): void
    {
        $this->assertSame('single', Normalizer::releaseType('Album', 'Hino - Single'));
        $this->assertSame('ep', Normalizer::releaseType('album', 'Pequeno - EP'));
        $this->assertSame('live', Normalizer::releaseType('album', 'Rock in Rio - Ao Vivo'));
        $this->assertSame('compilation', Normalizer::releaseType('compile'));
        $this->assertSame('soundtrack', Normalizer::releaseType('Soundtrack'));
        $this->assertSame('album', Normalizer::releaseType(null, 'Discovery'));
    }

    public function test_split_keeps_non_edition_parentheses(): void
    {
        $this->assertSame('Blonde (feat. X)', Normalizer::split('Blonde (feat. X)')['base']);
        $this->assertSame('deluxe', Normalizer::split('Álbum (Deluxe Version)')['edition']);
    }

    public function test_cover_size_rewriting(): void
    {
        $this->assertStringContainsString('250x250', Images::cover('https://cdn-images.dzcdn.net/images/cover/x/1000x1000-000000-80-0-0.jpg', 200));
        $this->assertStringContainsString('600x600bb', Images::cover('https://is1-ssl.mzstatic.com/a/b/c/1000x1000bb.jpg', 500));
        $this->assertStringEndsWith('front-250', Images::cover('https://coverartarchive.org/release-group/abc/front-500', 200));
        $this->assertNull(Images::cover(null));
    }

    public function test_duration_format(): void
    {
        $this->assertSame('3:05', Normalizer::duration(185000));
        $this->assertSame('1 h 01 min', Normalizer::duration(3661000));
        $this->assertNull(Normalizer::duration(null));
    }
}
