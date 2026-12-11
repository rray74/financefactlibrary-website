<?php
/**
 * Markdown for AI agents: when a request says it prefers text/markdown (Accept header), a page is sent as Markdown
 * instead of HTML. It costs an agent far fewer tokens than the full page. Everyone else gets the normal HTML.
 *
 * How it works: includes/header.php calls startMarkdownNegotiation() before any output. For a Markdown request it
 * buffers the page and, at the end, converts the content inside <main> (so no menu, footer or scripts) to Markdown.
 * Pages are never changed for normal visitors; the only effect on them is the "Vary: Accept" header, which tells
 * caches the page can differ by Accept.
 */

/** True if the request asks for Markdown ahead of HTML (text/markdown listed with a higher q than text/html). */
function requestPrefersMarkdown(): bool
{
    $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
    if (!str_contains($accept, 'text/markdown')) {
        return false;
    }
    $q = ['text/markdown' => 0.0, 'text/html' => -1.0];
    foreach (explode(',', $accept) as $part) {
        $bits = array_map('trim', explode(';', $part));
        if (!isset($q[$bits[0]])) {
            continue;
        }
        $weight = 1.0;
        foreach (array_slice($bits, 1) as $param) {
            if (str_starts_with($param, 'q=')) {
                $weight = (float) substr($param, 2);
            }
        }
        $q[$bits[0]] = $weight;
    }
    return $q['text/markdown'] > 0 && $q['text/markdown'] >= $q['text/html'];
}

function startMarkdownNegotiation(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    header('Vary: Accept', false);
    if (!requestPrefersMarkdown()) {
        return;
    }
    header('Content-Type: text/markdown; charset=UTF-8');
    ob_start('htmlToMarkdownOutput');
}

/** Output-buffer callback: the page's <main> as Markdown. Falls back to the HTML if it can't be read. */
function htmlToMarkdownOutput(string $html): string
{
    $doc = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $loaded = $doc->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if (!$loaded) {
        return $html;
    }
    $main = $doc->getElementById('main');
    if (!$main) {
        return $html;
    }
    $title = trim($doc->getElementsByTagName('title')->item(0)->textContent ?? '');
    $md = ($title !== '' ? "<!-- $title -->\n\n" : '') . mdBlock($main);
    return trim(preg_replace("/\n{3,}/", "\n\n", $md)) . "\n";
}

/** Inline text of a node: links, bold, italic and code kept, everything else flattened to its text. */
function mdInline(DOMNode $node): string
{
    $out = '';
    foreach ($node->childNodes as $child) {
        if ($child instanceof DOMText) {
            $out .= preg_replace('/\s+/', ' ', $child->textContent);
        } elseif ($child instanceof DOMElement) {
            $tag = strtolower($child->tagName);
            if (in_array($tag, ['script', 'style', 'svg', 'button', 'form', 'input', 'select', 'textarea', 'template', 'noscript'], true)
                || $child->hasAttribute('hidden') || str_contains(' ' . $child->getAttribute('class') . ' ', ' sr-only ')) {
                continue;
            }
            $inner = mdInline($child);
            if ($tag === 'a' && $child->getAttribute('href') !== '' && trim($inner) !== '') {
                $out .= '[' . trim($inner) . '](' . mdAbsoluteUrl($child->getAttribute('href')) . ')';
            } elseif ($tag === 'strong' || $tag === 'b') {
                $out .= trim($inner) !== '' ? '**' . trim($inner) . '**' : '';
            } elseif ($tag === 'em' || $tag === 'i') {
                $out .= trim($inner) !== '' ? '*' . trim($inner) . '*' : '';
            } elseif ($tag === 'code') {
                $out .= '`' . trim($inner) . '`';
            } elseif ($tag === 'br') {
                $out .= "\n";
            } else {
                $out .= $inner;
            }
        }
    }
    return $out;
}

/** Relative links become full addresses, so a lone Markdown file still makes sense. */
function mdAbsoluteUrl(string $href): string
{
    return str_starts_with($href, '/') && !str_starts_with($href, '//') ? absoluteUrl($href) : $href;
}

/** Block-level conversion: headings, paragraphs, lists, tables; other containers are walked through. */
function mdBlock(DOMNode $node, int $listDepth = 0): string
{
    $out = '';
    foreach ($node->childNodes as $child) {
        if ($child instanceof DOMText) {
            $text = trim(preg_replace('/\s+/', ' ', $child->textContent));
            $out .= $text !== '' ? $text . "\n\n" : '';
            continue;
        }
        if (!($child instanceof DOMElement)) {
            continue;
        }
        $tag = strtolower($child->tagName);
        if (in_array($tag, ['script', 'style', 'svg', 'button', 'form', 'nav', 'template', 'noscript'], true)
            || $child->hasAttribute('hidden') || str_contains(' ' . $child->getAttribute('class') . ' ', ' print:hidden ')
            && $tag !== 'div') {
            continue;
        }
        if (preg_match('/^h([1-6])$/', $tag, $m)) {
            $text = trim(mdInline($child));
            $out .= $text !== '' ? str_repeat('#', (int) $m[1]) . ' ' . $text . "\n\n" : '';
        } elseif ($tag === 'p') {
            $text = trim(mdInline($child));
            $out .= $text !== '' ? $text . "\n\n" : '';
        } elseif ($tag === 'ul' || $tag === 'ol') {
            $i = 1;
            foreach ($child->childNodes as $li) {
                if (!($li instanceof DOMElement) || strtolower($li->tagName) !== 'li') {
                    continue;
                }
                $text = trim(mdInline($li));
                if ($text !== '') {
                    $out .= str_repeat('  ', $listDepth) . ($tag === 'ol' ? ($i++) . '. ' : '- ') . preg_replace('/\s*\n\s*/', ' ', $text) . "\n";
                }
            }
            $out .= "\n";
        } elseif ($tag === 'table') {
            $out .= mdTable($child);
        } elseif ($tag === 'pre') {
            $out .= "```\n" . trim($child->textContent) . "\n```\n\n";
        } elseif ($tag === 'a' || $tag === 'span' || $tag === 'strong' || $tag === 'em') {
            $text = trim(mdInline($child));
            $out .= $text !== '' ? $text . "\n\n" : '';
        } else {
            $out .= mdBlock($child, $listDepth); // div, section, article, details and so on: walk through.
        }
    }
    return $out;
}

function mdTable(DOMElement $table): string
{
    $rows = [];
    foreach ($table->getElementsByTagName('tr') as $tr) {
        $cells = [];
        foreach ($tr->childNodes as $cell) {
            if ($cell instanceof DOMElement && in_array(strtolower($cell->tagName), ['th', 'td'], true)) {
                $cells[] = str_replace('|', '\|', trim(preg_replace('/\s+/', ' ', mdInline($cell))));
            }
        }
        if ($cells) {
            $rows[] = $cells;
        }
    }
    if (!$rows) {
        return '';
    }
    $width = max(array_map('count', $rows));
    $out = '';
    foreach ($rows as $n => $cells) {
        $out .= '| ' . implode(' | ', array_pad($cells, $width, '')) . " |\n";
        if ($n === 0) {
            $out .= '|' . str_repeat(' --- |', $width) . "\n";
        }
    }
    return $out . "\n";
}
