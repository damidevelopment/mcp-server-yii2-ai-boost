<?php

declare(strict_types=1);

namespace codechap\yii2boost\Helpers;

use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Reads YAML frontmatter from markdown files such as SKILL.md.
 *
 * Values are parsed with a real YAML parser, so every multi-line form works:
 * folded (`>`, `>-`) and literal (`|`) block scalars, plain scalars continued
 * on indented lines, and quoted scalars with escapes.
 */
final class Frontmatter
{
    /**
     * Extract the YAML between the opening and the closing `---` line.
     *
     * Accepts CRLF line endings, a UTF-8 BOM and a closing `---` at the end of
     * the file without a trailing newline.
     *
     * @param string $content Markdown content
     * @return string|null YAML source, or null when the content has no frontmatter
     */
    public static function extract(string $content): ?string
    {
        if (strncmp($content, "\xEF\xBB\xBF", 3) === 0) {
            $content = substr($content, 3);
        }
        $content = str_replace("\r\n", "\n", $content);

        if (!preg_match('/\A---[ \t]*\n(.*?)^---[ \t]*$/ms', $content, $matches)) {
            return null;
        }

        return $matches[1];
    }

    /**
     * Parse the frontmatter of a markdown document.
     *
     * When the YAML is invalid, a line-based reader takes over, so a broken
     * file still yields its simple `key: value` pairs.
     *
     * @param string $content Markdown content
     * @return array<mixed> Top-level frontmatter keys, or an empty array
     */
    public static function parse(string $content): array
    {
        $yaml = self::extract($content);
        if ($yaml === null || trim($yaml) === '') {
            return [];
        }

        try {
            $data = Yaml::parse($yaml);
        } catch (ParseException $e) {
            return self::parseLines($yaml);
        }

        return is_array($data) ? $data : [];
    }

    /**
     * Turn a frontmatter value into one line of text, e.g. for a markdown list item.
     *
     * Line breaks kept by literal (`|`) or folded (`>`) blocks become single spaces.
     *
     * @param mixed $value Value from parse()
     * @return string The text, or an empty string for a missing or non-scalar value
     */
    public static function toSingleLine($value): string
    {
        if (!is_scalar($value)) {
            return '';
        }

        return trim((string) preg_replace('/[ \t\r\n]+/', ' ', (string) $value));
    }

    /**
     * Lenient fallback for frontmatter that is not valid YAML.
     *
     * Reads top-level `key: value` lines; indented lines that follow a key are
     * appended to its value, and a bare block indicator (`>`, `|-`, ...) is dropped.
     *
     * @param string $yaml Frontmatter source
     * @return array<string, string>
     */
    private static function parseLines(string $yaml): array
    {
        $data = [];
        $key = null;

        foreach (explode("\n", $yaml) as $line) {
            if (preg_match('/^([A-Za-z0-9_-]+):(?:[ \t]+(.*))?$/', $line, $matches)) {
                $key = $matches[1];
                $value = trim($matches[2] ?? '');
                $data[$key] = preg_match('/^[|>][-+0-9]*$/', $value) ? '' : $value;
                continue;
            }

            if ($key !== null && preg_match('/^[ \t]+\S/', $line)) {
                $data[$key] = ltrim($data[$key] . ' ' . trim($line));
                continue;
            }

            if (trim($line) !== '') {
                $key = null;
            }
        }

        foreach ($data as $name => $value) {
            $data[$name] = trim($value, '"\'');
        }

        return $data;
    }
}
