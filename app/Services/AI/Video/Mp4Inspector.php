<?php

namespace App\Services\AI\Video;

use Throwable;
use UnexpectedValueException;

/**
 * Reads plain MP4/MOV files (ISO base media format) without ffmpeg: the duration, the video size and
 * which tracks exist. It can also take the audio tracks out. VideoOutputVerifier uses it when ffprobe
 * or ffmpeg cannot run on the server.
 *
 * It measures, it never guesses: a fragmented MP4, another format or anything it cannot fully follow
 * gives null, and the caller reports that the video could not be checked.
 */
final class Mp4Inspector
{
    /**
     * The same shape as ffprobe's JSON (-show_streams -show_format), for the fields the verifier reads.
     *
     * @return array{format: array{duration: float}, streams: list<array<string, mixed>>}|null
     */
    public static function probe(string $bytes): ?array
    {
        try {
            $file = self::parse($bytes);
        } catch (Throwable) {
            return null;
        }
        $streams = [];
        foreach ($file['tracks'] as $track) {
            $streams[] = match ($track['handler']) {
                'vide' => ['codec_type' => 'video', 'codec_name' => $track['codec'], 'width' => $track['width'], 'height' => $track['height']],
                'soun' => ['codec_type' => 'audio', 'codec_name' => $track['codec']],
                default => ['codec_type' => 'data', 'codec_tag_string' => $track['handler']],
            };
        }

        return ['format' => ['duration' => $file['duration']], 'streams' => $streams];
    }

    /**
     * The same file without its audio tracks. The video samples stay byte for byte the same (checked
     * before returning) and the audio samples are overwritten with zeros, so no sound is left in the file.
     * Returns the bytes unchanged when there is no audio track, and null when this cannot be done safely.
     */
    public static function withoutAudio(string $bytes): ?string
    {
        try {
            $file = self::parse($bytes);
            $audio = array_values(array_filter($file['tracks'], fn ($t) => $t['handler'] === 'soun'));
            if ($audio === []) {
                return $bytes;
            }
            $kept = array_values(array_filter($file['tracks'], fn ($t) => $t['handler'] !== 'soun'));
            if (! in_array('vide', array_column($kept, 'handler'), true)) {
                return null;
            }
            $result = self::rebuild($bytes, $file, $audio, $kept);
            $after = self::parse($result);
        } catch (Throwable) {
            return null;
        }
        if (in_array('soun', array_column($after['tracks'], 'handler'), true)
            || self::videoHash($bytes, $kept) !== self::videoHash($result, $after['tracks'])) {
            return null;
        }

        return $result;
    }

    /** Removes the audio "trak" boxes, moves the chunk offsets after them and blanks the audio samples. */
    private static function rebuild(string $b, array $file, array $audio, array $kept): string
    {
        $moov = $file['moov'];
        $removed = array_sum(array_map(fn ($t) => $t['box']['end'] - $t['box']['start'], $audio));
        $edits = [];
        foreach ($audio as $track) {
            $edits[] = [$track['box']['start'], $track['box']['end'] - $track['box']['start'], ''];
        }

        // Chunk offsets are positions in the file: everything after the movie box moves back by $removed.
        $keptRanges = [];
        foreach ($kept as $track) {
            if ($track['offsets'] === null) {
                continue;
            }
            [$position, $wide, $values] = $track['offsets'];
            $patched = '';
            foreach ($values as $offset) {
                if ($offset >= $moov['start'] && $offset < $moov['end']) {
                    throw new UnexpectedValueException('A chunk points into the movie box.');
                }
                $patched .= pack($wide ? 'J' : 'N', $offset >= $moov['end'] ? $offset - $removed : $offset);
            }
            $edits[] = [$position, strlen($patched), $patched];
            array_push($keptRanges, ...$track['chunks']);
        }

        foreach ($audio as $track) {
            foreach ($track['chunks'] as [$offset, $length]) {
                if ($length === 0) {
                    continue;
                }
                if ($offset < $moov['end'] && $offset + $length > $moov['start']) {
                    throw new UnexpectedValueException('Audio samples overlap the movie box.');
                }
                foreach ($keptRanges as [$start, $size]) {
                    if ($offset < $start + $size && $start < $offset + $length) {
                        throw new UnexpectedValueException('Audio and video share bytes.');
                    }
                }
                $edits[] = [$offset, $length, str_repeat("\0", $length)];
            }
        }

        // The movie box is smaller now. A size of 0 means "to the end of the file" and stays.
        if (! $moov['open_ended']) {
            $edits[] = $moov['header'] === 16
                ? [$moov['start'] + 8, 8, pack('J', $moov['end'] - $moov['start'] - $removed)]
                : [$moov['start'], 4, pack('N', $moov['end'] - $moov['start'] - $removed)];
        }
        // Without a longer audio track, the movie lasts as long as its video.
        $longest = max(array_map(fn ($t) => $t['tkhd_duration'], $kept));
        if ($longest > 0 && $longest < $file['mvhd']['duration']) {
            [$position, $wide] = $file['mvhd']['duration_at'];
            $edits[] = [$position, $wide ? 8 : 4, pack($wide ? 'J' : 'N', $longest)];
        }

        usort($edits, fn ($x, $y) => $x[0] <=> $y[0]);
        $parts = [];
        $cursor = 0;
        foreach ($edits as [$position, $length, $replacement]) {
            if ($position < $cursor) {
                throw new UnexpectedValueException('Overlapping changes.');
            }
            $parts[] = substr($b, $cursor, $position - $cursor);
            $parts[] = $replacement;
            $cursor = $position + $length;
        }
        $parts[] = substr($b, $cursor);

        return implode('', $parts);
    }

    /** A hash of every sample of the given tracks, in track and chunk order. */
    private static function videoHash(string $b, array $tracks): string
    {
        $hash = hash_init('sha256');
        foreach ($tracks as $track) {
            hash_update($hash, $track['handler'].'|');
            foreach ($track['chunks'] as [$offset, $length]) {
                hash_update($hash, substr($b, $offset, $length));
            }
        }

        return hash_final($hash);
    }

    private static function parse(string $b): array
    {
        $top = self::boxes($b, 0, strlen($b));
        $types = array_column($top, 'type');
        if (in_array('moof', $types, true) || count(array_keys($types, 'moov', true)) !== 1 || ! in_array('mdat', $types, true)) {
            throw new UnexpectedValueException('Not a plain MP4 file.');
        }
        $moov = $top[array_search('moov', $types, true)];

        $mvhd = self::need($b, $moov, 'mvhd');
        $c = $mvhd['start'] + $mvhd['header'];
        $v1 = self::byte($b, $c) === 1;
        $timescale = self::u32($b, $c + ($v1 ? 20 : 12));
        $duration = $v1 ? self::u64($b, $c + 24) : self::u32($b, $c + 16);
        if ($timescale < 1) {
            throw new UnexpectedValueException('Movie has no time scale.');
        }

        $tracks = [];
        foreach (self::boxes($b, $moov['start'] + $moov['header'], $moov['end']) as $box) {
            if ($box['type'] === 'trak') {
                $tracks[] = self::track($b, $box);
            }
        }
        if ($tracks === []) {
            throw new UnexpectedValueException('No tracks.');
        }
        $seconds = $duration / $timescale;
        if ($seconds <= 0) {
            $seconds = max(array_map(fn ($t) => $t['seconds'], $tracks));
        }

        return ['moov' => $moov, 'tracks' => $tracks, 'duration' => round($seconds, 6),
            'mvhd' => ['duration' => $duration, 'duration_at' => [$c + ($v1 ? 24 : 16), $v1]]];
    }

    private static function track(string $b, array $trak): array
    {
        $tkhd = self::need($b, $trak, 'tkhd');
        $c = $tkhd['start'] + $tkhd['header'];
        $v1 = self::byte($b, $c) === 1;
        $width = self::u32($b, $c + ($v1 ? 88 : 76)) >> 16;
        $height = self::u32($b, $c + ($v1 ? 92 : 80)) >> 16;
        $tkhdDuration = $v1 ? self::u64($b, $c + 28) : self::u32($b, $c + 20);

        $mdia = self::need($b, $trak, 'mdia');
        $hdlr = self::need($b, $mdia, 'hdlr');
        $handler = substr($b, $hdlr['start'] + $hdlr['header'] + 8, 4);
        $mdhd = self::need($b, $mdia, 'mdhd');
        $m = $mdhd['start'] + $mdhd['header'];
        $mv1 = self::byte($b, $m) === 1;
        $scale = self::u32($b, $m + ($mv1 ? 20 : 12));
        $length = $mv1 ? self::u64($b, $m + 24) : self::u32($b, $m + 16);

        $stbl = self::need($b, self::need($b, $mdia, 'minf'), 'stbl');
        $stsd = self::need($b, $stbl, 'stsd');
        $entries = self::boxes($b, $stsd['start'] + $stsd['header'] + 8, $stsd['end']);
        $codec = $entries[0]['type'] ?? '';
        if ($handler === 'vide' && isset($entries[0])) {
            // VisualSampleEntry: 8 bytes of SampleEntry, 16 reserved, then width and height (the coded size, as ffprobe reports it).
            $e = $entries[0]['start'] + $entries[0]['header'];
            $width = self::u16($b, $e + 24) ?: $width;
            $height = self::u16($b, $e + 26) ?: $height;
        }
        [$offsets, $chunks] = self::chunks($b, $stbl);

        return ['box' => $trak, 'handler' => $handler, 'codec' => $codec, 'width' => $width, 'height' => $height,
            'seconds' => $scale > 0 ? $length / $scale : 0, 'tkhd_duration' => $tkhdDuration, 'offsets' => $offsets, 'chunks' => $chunks];
    }

    /** Where each chunk of a track starts and how many bytes its samples take. */
    private static function chunks(string $b, array $stbl): array
    {
        $co = self::child($b, $stbl, 'stco');
        $wide = $co === null;
        $co ??= self::child($b, $stbl, 'co64');
        $stsz = self::child($b, $stbl, 'stsz');
        $stsc = self::child($b, $stbl, 'stsc');
        if ($co === null && $stsz === null) {
            return [null, []];
        }
        if ($co === null || $stsz === null || $stsc === null) {
            throw new UnexpectedValueException('Sample tables are incomplete.');
        }

        $c = $co['start'] + $co['header'];
        $count = self::u32($b, $c + 4);
        $values = $count ? array_values(unpack($wide ? 'J*' : 'N*', self::slice($b, $c + 8, $count * ($wide ? 8 : 4), $co['end']))) : [];

        $z = $stsz['start'] + $stsz['header'];
        $fixed = self::u32($b, $z + 4);
        $samples = self::u32($b, $z + 8);
        $sizes = $fixed === 0 && $samples ? array_values(unpack('N*', self::slice($b, $z + 12, $samples * 4, $stsz['end']))) : [];

        $s = $stsc['start'] + $stsc['header'];
        $rows = self::u32($b, $s + 4);
        $table = $rows ? array_values(unpack('N*', self::slice($b, $s + 8, $rows * 12, $stsc['end']))) : [];

        $chunks = [];
        $sample = 0;
        $row = 0;
        foreach ($values as $index => $offset) {
            while ($row + 1 < $rows && $table[($row + 1) * 3] <= $index + 1) {
                $row++;
            }
            $perChunk = $rows ? $table[$row * 3 + 1] : 0;
            if ($sample + $perChunk > $samples) {
                throw new UnexpectedValueException('More samples in chunks than in the size table.');
            }
            $bytes = $fixed ? $fixed * $perChunk : array_sum(array_slice($sizes, $sample, $perChunk));
            if ($offset + $bytes > strlen($b)) {
                throw new UnexpectedValueException('A chunk ends after the file.');
            }
            $chunks[] = [$offset, $bytes];
            $sample += $perChunk;
        }
        if ($sample !== $samples) {
            throw new UnexpectedValueException('Samples without a chunk.');
        }

        return [[$c + 8, $wide, $values], $chunks];
    }

    /** @return list<array{type: string, start: int, header: int, end: int, open_ended: bool}> */
    private static function boxes(string $b, int $start, int $end): array
    {
        $boxes = [];
        for ($position = $start; $position < $end;) {
            if ($end - $position < 8) {
                throw new UnexpectedValueException('Truncated box.');
            }
            $size = self::u32($b, $position);
            $header = 8;
            if ($size === 1) {
                $size = self::u64($b, $position + 8);
                $header = 16;
            }
            $open = $size === 0;
            $size = $open ? $end - $position : $size;
            if ($size < $header || $position + $size > $end) {
                throw new UnexpectedValueException('Box size is outside its parent.');
            }
            $boxes[] = ['type' => substr($b, $position + 4, 4), 'start' => $position, 'header' => $header, 'end' => $position + $size, 'open_ended' => $open];
            $position += $size;
        }

        return $boxes;
    }

    private static function child(string $b, array $parent, string $type): ?array
    {
        foreach (self::boxes($b, $parent['start'] + $parent['header'], $parent['end']) as $box) {
            if ($box['type'] === $type) {
                return $box;
            }
        }

        return null;
    }

    private static function need(string $b, array $parent, string $type): array
    {
        return self::child($b, $parent, $type) ?? throw new UnexpectedValueException("Missing $type box.");
    }

    private static function slice(string $b, int $position, int $length, int $limit): string
    {
        if ($position + $length > $limit) {
            throw new UnexpectedValueException('Table is longer than its box.');
        }

        return substr($b, $position, $length);
    }

    private static function byte(string $b, int $position): int
    {
        return ord(self::slice($b, $position, 1, strlen($b)));
    }

    private static function u16(string $b, int $position): int
    {
        return unpack('n', self::slice($b, $position, 2, strlen($b)))[1];
    }

    private static function u32(string $b, int $position): int
    {
        return unpack('N', self::slice($b, $position, 4, strlen($b)))[1];
    }

    private static function u64(string $b, int $position): int
    {
        $value = unpack('J', self::slice($b, $position, 8, strlen($b)))[1];
        if ($value < 0) {
            throw new UnexpectedValueException('Value too large.');
        }

        return $value;
    }
}
