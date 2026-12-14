<?php

namespace App\Support;

class HtmlSanitizer
{
    private const ALLOWED_TAGS = '<p><br><b><strong><i><em><u><s><ul><ol><li><blockquote><h3><h4><h5><a>';

    /**
     * Bersihkan HTML dari tag/atribut berbahaya (XSS) untuk tampilan aman hasil Rich Text Editor.
     */
    public static function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        // Hapus isi script/style beserta tag-nya terlebih dahulu
        $cleaned = preg_replace('#<(script|style|iframe|object|embed)\b[^>]*>.*?</\1>#is', '', $html) ?? $html;
        $cleaned = strip_tags($cleaned, self::ALLOWED_TAGS);

        // Hapus seluruh event handler (onclick, onerror, onload, dll.) dan protokol javascript:
        $cleaned = preg_replace('/\s+on[a-z]+\s*=\s*(["\']).*?\1/is', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/\s+on[a-z]+\s*=\s*[^\s>]+/is', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/href\s*=\s*(["\'])\s*javascript:.*?\1/is', 'href="#"', $cleaned) ?? $cleaned;

        // Jika input lama berupa plain text tanpa tag blok HTML, pertahankan baris baru
        if (! preg_match('/<(p|ul|ol|li|br|blockquote|h[3-5])\b/i', $cleaned)) {
            return nl2br($cleaned);
        }

        return $cleaned;
    }
}
