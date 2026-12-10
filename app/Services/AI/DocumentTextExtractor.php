<?php

namespace App\Services\AI;

use Smalot\PdfParser\Parser as PdfParser;
use ZipArchive;

class DocumentTextExtractor
{
    public function extract(string $path, ?string $mime = null, ?string $filename = null, int $limit = 12000): string
    {
        $extension = strtolower(pathinfo($filename ?: $path, PATHINFO_EXTENSION));
        try {
            $text = match (true) {
                in_array($extension, ['txt', 'md', 'csv', 'json'], true), $mime === 'text/plain' => (string) file_get_contents($path),
                $extension === 'pdf', $mime === 'application/pdf' => (new PdfParser)->parseFile($path)->getText(),
                $extension === 'docx', $mime === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => $this->docx($path),
                default => '',
            };
        } catch (\Throwable) {
            return '';
        }

        return mb_substr(preg_replace('/\s+/u', ' ', trim($text)) ?: trim($text), 0, $limit);
    }

    private function docx(string $path): string
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return '';
        }
        $xml = $zip->getFromName('word/document.xml') ?: '';
        $zip->close();

        return html_entity_decode(strip_tags(str_replace(['</w:p>', '</w:tr>'], ["\n", "\n"], $xml)), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
