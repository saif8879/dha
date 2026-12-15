<?php

namespace App\Services\LinkedIn;

use App\Models\LinkedInPost;

/** Builds the Posts API request and creates the post. Only a 201 answer with a post id counts as published. */
class LinkedInPublisher
{
    public function __construct(private readonly LinkedInClient $client) {}

    /**
     * LinkedIn "little text format": reserved characters must be escaped, hashtags become hashtag templates.
     * Line breaks, emoji, Hindi and other scripts pass through unchanged.
     */
    public static function commentary(string $text): string
    {
        $text = str_replace("\r\n", "\n", $text);
        $parts = preg_split('/(?<=^|[\s(])#([\p{L}\p{M}\p{N}_]{1,100})/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];
        $out = '';
        foreach ($parts as $i => $part) {
            $out .= $i % 2 === 0 ? self::escape($part) : '{hashtag|\\#|'.self::escape($part).'}';
        }

        return $out;
    }

    public static function escape(string $text): string
    {
        return preg_replace('/([\\\\|{}@\[\]()<>#*_~])/u', '\\\\$1', $text) ?? $text;
    }

    /** Adds campaign tracking to a shared link so visits from LinkedIn are visible in website analytics. */
    public static function trackedUrl(string $url, string $campaign): string
    {
        $parts = parse_url($url);
        parse_str($parts['query'] ?? '', $query);
        $query += ['utm_source' => 'linkedin', 'utm_medium' => 'social', 'utm_campaign' => $campaign];
        $base = ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '').(isset($parts['port']) ? ':'.$parts['port'] : '').($parts['path'] ?? '');

        return $base.'?'.http_build_query($query).(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }

    /** @param array<int, array{kind: string, urn: string, title?: string|null, alt?: string|null}> $media */
    public function body(LinkedInPost $post, string $author, array $media, ?string $campaign = null): array
    {
        $body = [
            'author' => $author,
            'commentary' => self::commentary($post->commentary),
            'visibility' => 'PUBLIC',
            'distribution' => ['feedDistribution' => 'MAIN_FEED', 'targetEntities' => [], 'thirdPartyDistributionChannels' => []],
            'lifecycleState' => 'PUBLISHED',
            'isReshareDisabledByAuthor' => false,
        ];
        $images = array_values(array_filter($media, fn ($m) => $m['kind'] === 'image'));
        $content = match ($post->post_type) {
            'image' => $images ? ['media' => array_filter(['id' => $images[0]['urn'], 'altText' => $images[0]['alt'] ?? null])] : null,
            'multi_image' => ['multiImage' => ['images' => array_map(fn ($m) => array_filter(['id' => $m['urn'], 'altText' => $m['alt'] ?? null]), $images)]],
            'video' => ($m = collect($media)->firstWhere('kind', 'video')) ? ['media' => ['id' => $m['urn'], 'title' => $m['title'] ?: ($post->title ?: 'Video')]] : null,
            'document' => ($m = collect($media)->firstWhere('kind', 'document')) ? ['media' => ['id' => $m['urn'], 'title' => $m['title'] ?: ($post->title ?: 'Document')]] : null,
            'article' => ['article' => array_filter([
                'source' => $post->utm_tracking && $campaign ? self::trackedUrl((string) $post->article_url, $campaign) : $post->article_url,
                'title' => $post->article_title ?: $post->article_url, 'description' => $post->article_description,
                'thumbnail' => $images[0]['urn'] ?? null,
            ])],
            default => null,
        };
        if ($content) {
            $body['content'] = $content;
        }

        return $body;
    }

    /** @return array{urn: ?string, url: ?string} */
    public function create(array $body, string $token): array
    {
        $response = $this->client->send(fn () => $this->client->rest($token)->post($this->client->url('/rest/posts'), $body), creates: true, action: 'the post');
        $urn = $response->header('x-restli-id') ?: $response->header('X-RestLi-Id') ?: null;
        if ($urn && ! preg_match('/^urn:li:(share|ugcPost):[A-Za-z0-9_-]+$/', $urn)) {
            $urn = null;
        }

        return ['urn' => $urn, 'url' => $urn ? self::postUrl($urn) : null];
    }

    public static function postUrl(string $urn): string
    {
        return 'https://www.linkedin.com/feed/update/'.$urn.'/';
    }
}
