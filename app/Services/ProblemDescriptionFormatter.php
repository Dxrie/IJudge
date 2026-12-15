<?php

namespace App\Services;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class ProblemDescriptionFormatter
{
    /**
     * Format HTML from the rich-text editor or Markdown from an imported YAML file as safe HTML.
     */
    public function format(string $description): string
    {
        $html = $this->looksLikeHtml($description)
            ? $description
            : $this->markdownToHtml($description);

        return (new HtmlSanitizer($this->sanitizerConfig()))->sanitize($html);
    }

    private function looksLikeHtml(string $description): bool
    {
        return preg_match('/<\/?(?:p|h[1-6]|pre|code|ul|ol|li|blockquote|a|strong|em|div|span|table|thead|tbody|tr|th|td|br)\b[^>]*>/i', $description) === 1;
    }

    private function markdownToHtml(string $markdown): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $markdown);
        $codeBlocks = [];

        $text = preg_replace_callback('/```([a-zA-Z0-9_+-]*)\n(.*?)```/s', function (array $matches) use (&$codeBlocks): string {
            $language = trim($matches[1]);
            $code = rtrim($matches[2], "\n");
            $class = $language !== ''
                ? ' class="language-'.htmlspecialchars($language, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'"'
                : '';
            $token = '%%CODEBLOCK'.count($codeBlocks).'%%';
            $codeBlocks[$token] = '<pre><code'.$class.'>'.htmlspecialchars($code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</code></pre>';

            return "\n\n".$token."\n\n";
        }, $text) ?? $text;

        $lines = preg_split('/\n/', trim($text)) ?: [];
        $lineCount = count($lines);
        $htmlBlocks = [];

        for ($i = 0; $i < $lineCount; $i++) {
            $line = $lines[$i];
            if (trim($line) === '') {
                continue;
            }

            if (isset($codeBlocks[trim($line)])) {
                $htmlBlocks[] = $codeBlocks[trim($line)];

                continue;
            }

            if (preg_match('/^(#{1,6})\s+(.+)$/', trim($line), $matches) === 1) {
                $level = strlen($matches[1]);
                $heading = preg_replace('/\s+#+\s*$/', '', $matches[2]) ?? $matches[2];
                $htmlBlocks[] = sprintf('<h%d>%s</h%d>', $level, $this->inline($heading), $level);

                continue;
            }

            $ordered = preg_match('/^\s*\d+\.\s+/', $line) === 1;
            $unordered = preg_match('/^\s*[-*]\s+/', $line) === 1;
            if ($ordered || $unordered) {
                $pattern = $ordered ? '/^\s*\d+\.\s+/' : '/^\s*[-*]\s+/';
                $items = [];

                while ($i < $lineCount && preg_match($pattern, $lines[$i]) === 1) {
                    $items[] = '<li>'.$this->inline(preg_replace($pattern, '', $lines[$i]) ?? $line).'</li>';
                    $i++;
                }
                $i--;

                $htmlBlocks[] = ($ordered ? '<ol>' : '<ul>').implode('', $items).($ordered ? '</ol>' : '</ul>');

                continue;
            }

            if (preg_match('/^\s*>\s?/', $line) === 1) {
                $quoted = [];

                while ($i < $lineCount && preg_match('/^\s*>\s?/', $lines[$i]) === 1) {
                    $quoted[] = $this->inline(preg_replace('/^\s*>\s?/', '', $lines[$i]) ?? $line);
                    $i++;
                }
                $i--;

                $htmlBlocks[] = '<blockquote>'.implode('<br>', $quoted).'</blockquote>';

                continue;
            }

            $paragraph = [$this->inline($line)];

            while ($i + 1 < $lineCount && $this->continuesParagraph($lines[$i + 1], $codeBlocks)) {
                $i++;
                $paragraph[] = $this->inline($lines[$i]);
            }

            $htmlBlocks[] = '<p>'.implode('<br>', $paragraph).'</p>';
        }

        return implode("\n", $htmlBlocks);
    }

    /**
     * @param  array<string, string>  $codeBlocks
     */
    private function continuesParagraph(string $line, array $codeBlocks): bool
    {
        if (trim($line) === '') {
            return false;
        }

        return ! isset($codeBlocks[trim($line)])
            && preg_match('/^(#{1,6})\s+/', trim($line)) !== 1
            && preg_match('/^\s*(?:[-*]|\d+\.)\s+/', $line) !== 1
            && preg_match('/^\s*>\s?/', $line) !== 1;
    }

    private function inline(string $text): string
    {
        $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $codeSpans = [];

        $text = preg_replace_callback('/`([^`]+)`/', function (array $matches) use (&$codeSpans): string {
            $token = '%%CODESPAN'.count($codeSpans).'%%';
            $codeSpans[$token] = '<code>'.htmlspecialchars($matches[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</code>';

            return $token;
        }, $text) ?? $text;

        $text = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function (array $matches): string {
            $url = trim($matches[2]);
            if (preg_match('#^https?://#i', $url) !== 1) {
                return $matches[1];
            }

            return '<a href="'.htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'" target="_blank" rel="noopener noreferrer">'.$matches[1].'</a>';
        }, $text) ?? $text;

        $text = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $text) ?? $text;
        $text = preg_replace('/(?<!\*)\*([^*\n]+?)\*(?!\*)/s', '<em>$1</em>', $text) ?? $text;

        foreach ($codeSpans as $token => $html) {
            $text = str_replace($token, $html, $text);
        }

        return $text;
    }

    private function sanitizerConfig(): HtmlSanitizerConfig
    {
        return (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowElement('pre', ['class', 'spellcheck'])
            ->allowElement('code', ['class'])
            ->allowElement('div', ['class', 'data-language'])
            ->allowElement('span', ['class'])
            ->allowElement('a', ['href', 'target', 'rel'])
            ->allowElement('table')
            ->allowElement('thead')
            ->allowElement('tbody')
            ->allowElement('tr')
            ->allowElement('th')
            ->allowElement('td')
            ->allowRelativeLinks(false)
            ->allowLinkSchemes(['http', 'https']);
    }
}
