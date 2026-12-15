<?php

namespace Tests\Unit;

use App\Services\AI\Video\Mp4Inspector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class Mp4InspectorTest extends TestCase
{
    public function test_reads_duration_video_size_and_tracks(): void
    {
        $file = self::mp4(['width' => 1280, 'height' => 720, 'seconds' => 8]);
        $probe = Mp4Inspector::probe($file['bytes']);

        $this->assertEqualsWithDelta(8.0, $probe['format']['duration'], 0.001);
        $this->assertSame(['codec_type' => 'video', 'codec_name' => 'avc1', 'width' => 1280, 'height' => 720], $probe['streams'][0]);
        $this->assertSame(['codec_type' => 'audio', 'codec_name' => 'mp4a'], $probe['streams'][1]);
    }

    public static function layouts(): array
    {
        return ['movie box first, 32-bit offsets' => [false, false], 'movie box first, 64-bit offsets' => [false, true],
            'movie box last, 32-bit offsets' => [true, false], 'movie box last, 64-bit offsets' => [true, true]];
    }

    #[DataProvider('layouts')]
    public function test_removing_audio_keeps_every_video_byte_and_leaves_no_sound(bool $moovLast, bool $wide): void
    {
        $file = self::mp4(['moov_last' => $moovLast, 'co64' => $wide]);
        $silent = Mp4Inspector::withoutAudio($file['bytes']);

        $this->assertNotNull($silent);
        $this->assertSame(['video'], array_column(Mp4Inspector::probe($silent)['streams'], 'codec_type'));
        $this->assertStringNotContainsString('AUDIO', $silent);
        $this->assertLessThan(strlen($file['bytes']), strlen($silent));
        // The sound samples are zeros now, where they were (moved back by the removed track when the movie box comes first).
        $shift = $moovLast ? 0 : strlen($file['bytes']) - strlen($silent);
        foreach ($file['audio_offsets'] as $offset) {
            $this->assertSame(str_repeat("\0", 100), substr($silent, $offset - $shift, 100));
        }
        // The offsets saved in the new file still point at the same video samples.
        $offsets = self::chunkOffsets($silent, $wide);
        $this->assertCount(count($file['video']), $offsets);
        foreach ($file['video'] as $index => $samples) {
            $this->assertSame(implode('', $samples), substr($silent, $offsets[$index], strlen(implode('', $samples))));
        }
    }

    public function test_movie_length_follows_the_video_once_a_longer_sound_track_is_gone(): void
    {
        $file = self::mp4(['seconds' => 2, 'audio_seconds' => 3]);
        $this->assertEqualsWithDelta(3.0, Mp4Inspector::probe($file['bytes'])['format']['duration'], 0.001);
        $this->assertEqualsWithDelta(2.0, Mp4Inspector::probe(Mp4Inspector::withoutAudio($file['bytes']))['format']['duration'], 0.001);
    }

    public function test_a_video_without_sound_is_returned_unchanged(): void
    {
        $file = self::mp4(['audio' => false]);
        $this->assertSame($file['bytes'], Mp4Inspector::withoutAudio($file['bytes']));
        $this->assertSame(['video'], array_column(Mp4Inspector::probe($file['bytes'])['streams'], 'codec_type'));
    }

    public function test_sound_that_shares_bytes_with_the_video_is_not_touched(): void
    {
        $file = self::mp4(['overlap' => true]);
        $this->assertNotNull(Mp4Inspector::probe($file['bytes']));
        $this->assertNull(Mp4Inspector::withoutAudio($file['bytes']));
    }

    public function test_files_it_cannot_fully_read_give_null_not_a_guess(): void
    {
        $file = self::mp4()['bytes'];
        $fragmented = self::box('ftyp', 'iso6'.pack('N', 0)).self::box('moov', '').self::box('moof', '').self::box('mdat', 'x');
        foreach (['fragmented' => $fragmented, 'not a video' => 'Not a video at all', 'cut short' => substr($file, 0, -40),
            'webm' => "\x1A\x45\xDF\xA3".str_repeat("\0", 60), 'empty' => ''] as $label => $bytes) {
            $this->assertNull(Mp4Inspector::probe($bytes), $label);
            $this->assertNull(Mp4Inspector::withoutAudio($bytes), $label);
        }
    }

    public function test_damaged_files_never_throw(): void
    {
        mt_srand(20261216);
        $sources = [self::mp4()['bytes'], self::mp4(['moov_last' => true, 'co64' => true])['bytes']];
        for ($round = 0; $round < 400; $round++) {
            $bytes = $sources[$round % 2];
            if ($round % 5 === 0) {
                $bytes = substr($bytes, 0, mt_rand(0, strlen($bytes) - 1));
            } else {
                for ($flips = mt_rand(1, 6); $flips > 0; $flips--) {
                    $bytes[mt_rand(0, strlen($bytes) - 1)] = chr(mt_rand(0, 255));
                }
            }
            $probe = Mp4Inspector::probe($bytes);
            $silent = Mp4Inspector::withoutAudio($bytes);
            $this->assertTrue($probe === null || is_array($probe));
            $this->assertTrue($silent === null || is_string($silent));
        }
    }

    /** The chunk offsets of the only track left in a file. */
    private static function chunkOffsets(string $bytes, bool $wide): array
    {
        $at = strpos($bytes, $wide ? 'co64' : 'stco');
        $count = unpack('N', substr($bytes, $at + 8, 4))[1];

        return array_values(unpack($wide ? 'J*' : 'N*', substr($bytes, $at + 12, $count * ($wide ? 8 : 4))));
    }

    /**
     * A small, well-formed MP4: one video track (two samples per chunk, one in the last chunk) and one sound track.
     * The sample bytes are markers, not real video, which is all the reader looks at.
     *
     * @return array{bytes: string, video: list<list<string>>, audio_offsets: list<int>}
     */
    public static function mp4(array $o = []): array
    {
        $width = $o['width'] ?? 128;
        $height = $o['height'] ?? 128;
        $seconds = $o['seconds'] ?? 2.0;
        $audioSeconds = $o['audio_seconds'] ?? $seconds;
        $withAudio = $o['audio'] ?? true;
        $wide = $o['co64'] ?? false;
        $video = $audio = [];
        for ($i = 0; $i < 4; $i++) {
            $video[] = $i === 3 ? [str_repeat(chr(0x10 + $i), 300)] : [str_repeat(chr(0x10 + $i), 300 + $i), str_repeat(chr(0x40 + $i), 200)];
            $audio[] = ['AUDIO'.str_repeat(chr(0x70 + $i), 95)];
        }
        $layout = function (int $mdat) use ($video, $audio, $withAudio, $o): array {
            $payload = '';
            $videoOffsets = $audioOffsets = [];
            $position = $mdat + 8;
            foreach ($video as $i => $samples) {
                $videoOffsets[] = $position;
                $payload .= implode('', $samples);
                $position += strlen(implode('', $samples));
                if ($withAudio) {
                    $audioOffsets[] = ($o['overlap'] ?? false) ? $videoOffsets[$i] : $position;
                    $payload .= implode('', $audio[$i]);
                    $position += strlen(implode('', $audio[$i]));
                }
            }

            return [self::box('mdat', $payload), $videoOffsets, $audioOffsets];
        };
        $moov = function (array $videoOffsets, array $audioOffsets) use ($width, $height, $seconds, $audioSeconds, $withAudio, $video, $audio, $wide): string {
            $tracks = self::trak(1, 'vide', $width, $height, $seconds, $video, $videoOffsets, $wide);
            if ($withAudio) {
                $tracks .= self::trak(2, 'soun', 0, 0, $audioSeconds, $audio, $audioOffsets, $wide);
            }

            return self::box('moov', self::mvhd(max($seconds, $withAudio ? $audioSeconds : 0)).$tracks);
        };
        $ftyp = self::box('ftyp', 'isom'.pack('N', 512).'isomiso2avc1mp41');
        if ($o['moov_last'] ?? false) {
            [$mdat, $videoOffsets, $audioOffsets] = $layout(strlen($ftyp));
            $bytes = $ftyp.$mdat.$moov($videoOffsets, $audioOffsets);
        } else {
            $size = strlen($moov(array_fill(0, 4, 0), $withAudio ? array_fill(0, 4, 0) : []));
            [$mdat, $videoOffsets, $audioOffsets] = $layout(strlen($ftyp) + $size);
            $bytes = $ftyp.$moov($videoOffsets, $audioOffsets).$mdat;
        }

        return ['bytes' => $bytes, 'video' => $video, 'audio_offsets' => $audioOffsets];
    }

    private static function trak(int $id, string $handler, int $width, int $height, float $seconds, array $chunks, array $offsets, bool $wide): string
    {
        $units = (int) round($seconds * 1000);
        $matrix = pack('N9', 0x10000, 0, 0, 0, 0x10000, 0, 0, 0, 0x40000000);
        $tkhd = self::full('tkhd', 3, pack('N5', 0, 0, $id, 0, $units).str_repeat("\0", 8).pack('n4', 0, 0, $handler === 'soun' ? 0x100 : 0, 0).$matrix.pack('N2', $width << 16, $height << 16));
        $entry = $handler === 'vide'
            ? self::box('avc1', str_repeat("\0", 6).pack('n', 1).str_repeat("\0", 16).pack('n2', $width, $height).pack('N3', 0x480000, 0x480000, 0).pack('n', 1).str_repeat("\0", 32).pack('n2', 0x18, 0xFFFF))
            : self::box('mp4a', str_repeat("\0", 6).pack('n', 1).str_repeat("\0", 8).pack('n4', 2, 16, 0, 0).pack('N', 44100 << 16));
        $sizes = array_merge(...array_map(fn ($chunk) => array_map('strlen', $chunk), $chunks));
        // One row per change in samples per chunk, as encoders write it.
        $rows = '';
        $previous = null;
        foreach ($chunks as $index => $chunk) {
            if (count($chunk) !== $previous) {
                $rows .= pack('N3', $index + 1, count($chunk), 1);
                $previous = count($chunk);
            }
        }
        $stbl = self::box('stbl', self::full('stsd', 0, pack('N', 1).$entry)
            .self::full('stts', 0, pack('N3', 1, count($sizes), 40))
            .self::full('stsc', 0, pack('N', strlen($rows) / 12).$rows)
            .self::full('stsz', 0, pack('N2', 0, count($sizes)).pack('N*', ...$sizes))
            .self::full($wide ? 'co64' : 'stco', 0, pack('N', count($offsets)).($offsets ? pack($wide ? 'J*' : 'N*', ...$offsets) : '')));
        $header = $handler === 'vide' ? self::full('vmhd', 1, pack('n4', 0, 0, 0, 0)) : self::full('smhd', 0, pack('n2', 0, 0));
        $minf = self::box('minf', $header.self::box('dinf', self::full('dref', 0, pack('N', 1).self::full('url ', 1, ''))).$stbl);
        $mdia = self::box('mdia', self::full('mdhd', 0, pack('N4', 0, 0, 1000, $units).pack('n2', 0x55C4, 0))
            .self::full('hdlr', 0, pack('N', 0).$handler.str_repeat("\0", 12)."Handler\0").$minf);

        return self::box('trak', $tkhd.$mdia);
    }

    private static function mvhd(float $seconds): string
    {
        return self::full('mvhd', 0, pack('N4', 0, 0, 1000, (int) round($seconds * 1000)).pack('N', 0x10000).pack('n', 0x100).str_repeat("\0", 10)
            .pack('N9', 0x10000, 0, 0, 0, 0x10000, 0, 0, 0, 0x40000000).str_repeat("\0", 24).pack('N', 3));
    }

    private static function full(string $type, int $flags, string $payload): string
    {
        return self::box($type, pack('N', $flags & 0xFFFFFF).$payload);
    }

    private static function box(string $type, string $payload): string
    {
        return pack('N', 8 + strlen($payload)).$type.$payload;
    }
}
