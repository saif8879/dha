<?php

namespace App\Services\AI;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class PublicWebsiteReader
{
    public function publicAddress(string $url): string
    {
        $p = parse_url($url);
        if (! $p || ! in_array($p['scheme'] ?? '', ['http', 'https'], true) || empty($p['host']) || isset($p['user']) || isset($p['pass']) || isset($p['port'])) {
            throw ValidationException::withMessages(['url' => 'Enter a public http/https website URL without credentials or a custom port.']);
        }
        $host = strtolower($p['host']);
        $addresses = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if (! $addresses) {
            throw ValidationException::withMessages(['url' => 'Website hostname could not be resolved.']);
        }
        foreach ($addresses as $address) {
            if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw ValidationException::withMessages(['url' => 'Private/local network websites cannot be imported.']);
            }
        }

        return $addresses[0];
    }

    public function read(string $url): array
    {
        // Pin the validated DNS result; redirects are never followed implicitly.
        $ip = $this->publicAddress($url);
        $p = parse_url($url);
        $port = $p['scheme'] === 'https' ? 443 : 80;
        $response = Http::connectTimeout(8)->timeout(25)->withHeaders(['User-Agent' => 'DhanodeKnowledgeImporter/1.0', 'Accept' => 'text/html,text/plain'])
            ->withOptions(['allow_redirects' => false, 'proxy' => '', 'curl' => [CURLOPT_RESOLVE => [$p['host'].':'.$port.':'.$ip]],
                'progress' => function ($total, $downloaded) {
                    if ($total > 2_000_000 || $downloaded > 2_000_000) {
                        throw new \RuntimeException('Website exceeds the 2 MB import limit.');
                    }
                }])->get($url);
        if ($response->redirect()) {
            throw new \RuntimeException('This URL redirects. Enter the final website address shown in your browser.');
        }
        $response->throw();
        if (strlen($response->body()) > 2_000_000) {
            throw new \RuntimeException('Website exceeds the 2 MB import limit.');
        }
        $type = strtolower($response->header('Content-Type'));
        if (! str_contains($type, 'text/html') && ! str_contains($type, 'text/plain')) {
            throw new \RuntimeException('Only readable HTML or plain-text pages can be imported.');
        }

        return $this->extract($response->body(), $url, str_contains($type, 'text/plain'));
    }

    public function extract(string $html, string $url, bool $plain = false): array
    {
        if ($plain) {
            $content = trim($html);
            if (mb_strlen($content) < 40) {
                throw new \RuntimeException('No readable business content found.');
            }

            return ['title' => parse_url($url, PHP_URL_HOST), 'content' => mb_substr($content, 0, 100000), 'url' => $url];
        }
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $xpath = new DOMXPath($document);
        $title = trim($xpath->evaluate('string(//title)')) ?: parse_url($url, PHP_URL_HOST);
        foreach ($xpath->query('//script|//style|//noscript|//nav|//footer|//header|//form|//iframe|//*[@hidden]|//*[@aria-hidden="true"]') as $node) {
            $node->parentNode?->removeChild($node);
        }
        $lines = [];
        foreach ($xpath->query('//h1|//h2|//h3|//p|//li|//tr') as $node) {
            $text = trim(preg_replace('/\s+/u', ' ', $node->textContent));
            if ($text !== '' && ! in_array($text, $lines, true)) {
                $lines[] = $text;
            }
        }
        $content = implode("\n\n", $lines);
        if ($content === '') {
            $content = trim(preg_replace('/\s+/u', ' ', $document->textContent));
        }
        if (mb_strlen($content) < 40) {
            throw new \RuntimeException('No readable business content found. For JavaScript-only sites, upload a document instead.');
        }

        return ['title' => mb_substr($title, 0, 255), 'content' => mb_substr($content, 0, 100000), 'url' => $url];
    }
}
