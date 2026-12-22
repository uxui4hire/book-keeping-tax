<?php
declare(strict_types=1);

/** HTML sanitising for displaying received mail and for mail we compose. */
final class MkHtml
{
    private const DROP = ['script', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'form', 'input', 'button', 'select', 'textarea', 'link', 'meta', 'base', 'svg', 'math', 'noscript', 'template', 'audio', 'video', 'source', 'track', 'portal'];

    /**
     * Clean an HTML email for display inside a sandboxed iframe.
     * @param array<string,string> $cidMap  content-id => URL for inline images
     * @return array{html:string, blocked:int}
     */
    public static function clean(string $html, bool $allowRemote = false, array $cidMap = [], bool $keepStyle = true): array
    {
        if (trim($html) === '') { return ['html' => '', 'blocked' => 0]; }
        $blocked = 0;
        $prev = libxml_use_internal_errors(true);
        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->loadHTML('<?xml encoding="UTF-8"><!DOCTYPE html><html><body>' . self::stripHeadNoise($html) . '</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT);
        libxml_clear_errors(); libxml_use_internal_errors($prev);
        $xp = new DOMXPath($doc);
        foreach (self::DROP as $tag) { foreach (iterator_to_array($doc->getElementsByTagName($tag)) as $n) { $n->parentNode?->removeChild($n); } }
        foreach (iterator_to_array($xp->query('//comment()')) as $n) { $n->parentNode?->removeChild($n); }
        if (!$keepStyle) { foreach (iterator_to_array($doc->getElementsByTagName('style')) as $n) { $n->parentNode?->removeChild($n); } }
        foreach (iterator_to_array($doc->getElementsByTagName('style')) as $st) {
            $css = self::cleanCss($st->textContent, $allowRemote, $blocked);
            while ($st->firstChild) { $st->removeChild($st->firstChild); }
            $st->appendChild($doc->createTextNode($css));
        }
        foreach (iterator_to_array($xp->query('//*')) as $el) {
            /** @var DOMElement $el */
            foreach (iterator_to_array($el->attributes) as $a) {
                $n = strtolower($a->name); $v = trim($a->value);
                if (str_starts_with($n, 'on') || in_array($n, ['srcdoc', 'formaction', 'action', 'ping', 'xmlns', 'contenteditable'], true)) { $el->removeAttribute($a->name); continue; }
                if (in_array($n, ['href', 'src', 'background', 'poster', 'lowsrc', 'dynsrc', 'xlink:href'], true)) {
                    $lv = strtolower(preg_replace('/[\x00-\x20]+/', '', $v));
                    if (str_starts_with($lv, 'javascript:') || str_starts_with($lv, 'vbscript:') || (str_starts_with($lv, 'data:') && !str_starts_with($lv, 'data:image/'))) { $el->removeAttribute($a->name); continue; }
                }
                if ($n === 'style') { $el->setAttribute('style', self::cleanCss($v, $allowRemote, $blocked)); }
            }
            $tag = strtolower($el->nodeName);
            if ($tag === 'a') {
                $href = $el->getAttribute('href');
                if ($href !== '' && !str_starts_with($href, '#')) { $el->setAttribute('target', '_blank'); $el->setAttribute('rel', 'noopener noreferrer'); }
            }
            if ($tag === 'img' || $el->hasAttribute('background')) {
                $attr = $tag === 'img' ? 'src' : 'background';
                $src = $el->getAttribute($attr);
                if (str_starts_with(strtolower($src), 'cid:')) {
                    $cid = trim(substr($src, 4), '<>');
                    if (isset($cidMap[$cid])) { $el->setAttribute($attr, $cidMap[$cid]); } else { $el->removeAttribute($attr); }
                } elseif (preg_match('#^(https?:)?//#i', $src)) {
                    if (!$allowRemote) {
                        $blocked++;
                        $el->setAttribute('data-blocked-src', $src);
                        $el->setAttribute($attr, 'data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==');
                        if ($tag === 'img' && !$el->getAttribute('alt')) { $el->setAttribute('alt', ''); }
                    }
                }
                if ($tag === 'img') { $el->removeAttribute('srcset'); }
            }
        }
        $body = $doc->getElementsByTagName('body')->item(0);
        $out = '';
        if ($body) { foreach ($body->childNodes as $c) { $out .= $doc->saveHTML($c); } }
        return ['html' => $out, 'blocked' => $blocked];
    }

    /** Sanitise HTML written in our own composer (no styles blocks, remote images allowed). */
    public static function composed(string $html): string
    {
        return self::clean($html, true, [], false)['html'];
    }

    private static function stripHeadNoise(string $html): string
    {
        // keep <style> from <head>, drop the rest of head
        $styles = '';
        if (preg_match_all('#<style\b[^>]*>.*?</style>#is', $html, $m)) { $styles = implode('', $m[0]); }
        $html = preg_replace('#<head\b.*?</head>#is', '', $html);
        $html = preg_replace('#</?(html|body)\b[^>]*>#i', '', (string)$html);
        return $styles . $html;
    }

    private static function cleanCss(string $css, bool $allowRemote, int &$blocked): string
    {
        $css = preg_replace('#/\*.*?\*/#s', '', $css);
        $css = preg_replace('/@import[^;]*;?/i', '', (string)$css);
        $css = preg_replace('/expression\s*\(|behavio(u)?r\s*:|-moz-binding\s*:|javascript:/i', '', (string)$css);
        $css = preg_replace('/position\s*:\s*fixed/i', 'position:static', (string)$css);
        if (!$allowRemote) {
            $css = preg_replace_callback('/url\(\s*([\'"]?)\s*(https?:)?\/\/[^)]*\)/i', function () use (&$blocked) { $blocked++; return 'none'; }, (string)$css);
        }
        return (string)$css;
    }

    public static function toText(string $html): string
    {
        $html = preg_replace('#<(style|script|head)\b.*?</\1>#is', '', $html);
        $html = preg_replace('#<br\s*/?>#i', "\n", (string)$html);
        $html = preg_replace('#</(p|div|h[1-6]|li|tr|table|blockquote)>#i', "\n", (string)$html);
        $html = preg_replace('#<li\b[^>]*>#i', '• ', (string)$html);
        $html = preg_replace_callback('#<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>#is', function ($m) {
            $t = trim(strip_tags($m[2])); $u = html_entity_decode($m[1]);
            return ($t === '' || $t === $u || str_starts_with($u, 'mailto:')) ? ($t ?: $u) : "$t ($u)";
        }, (string)$html);
        $t = html_entity_decode(strip_tags((string)$html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $t = preg_replace("/[ \t\x{00A0}]+/u", ' ', $t);
        $t = preg_replace("/\n\s*\n\s*\n+/", "\n\n", (string)$t);
        return trim((string)$t);
    }

    public static function snippet(string $text, int $len = 160): string
    {
        $t = preg_replace('/^>.*$/m', '', $text);
        $t = preg_replace('/\s+/u', ' ', (string)$t);
        return mb_substr(trim((string)$t), 0, $len);
    }

    /** Plain text (e.g. a text/plain email) to safe HTML with links. */
    public static function fromText(string $text): string
    {
        $h = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $h = preg_replace('#\bhttps?://[^\s<>"\']+#i', '<a href="$0" target="_blank" rel="noopener noreferrer">$0</a>', $h);
        $lines = explode("\n", (string)$h); $out = ''; $q = false;
        foreach ($lines as $l) {
            $isQ = str_starts_with(ltrim($l), '&gt;');
            if ($isQ && !$q) { $out .= '<blockquote>'; $q = true; }
            if (!$isQ && $q) { $out .= '</blockquote>'; $q = false; }
            $out .= ($isQ ? preg_replace('/^\s*(&gt;\s?)+/', '', $l) : $l) . "<br>\n";
        }
        if ($q) { $out .= '</blockquote>'; }
        return '<div style="white-space:normal;font-family:inherit">' . $out . '</div>';
    }
}
