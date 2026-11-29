<?php

namespace W4OS\Views;

/**
 * The report of the health of a grid as the engine gives it (`GET /grids/{grid}/health`), read for whoever shows it: how many
 * errors and warnings it has and each of its groups has, said in a few words; the title of a group; its first problems. No HTML:
 * a bridge draws the report its own way (its sections folded under their title and its counts, a table in each).
 *
 *     [$errors, $warnings] = HealthReport::counts($group);
 *     $title = HealthReport::title($group, $t).' — '.HealthReport::summary($errors, $warnings, $t);
 *
 * `$t` is the text of a key of the engine's catalog: Closure(string $key, list<scalar> $vars = []): string, the key itself for
 * one the site has not.
 */
final class HealthReport
{
    /** The levels of a row that are a warning: not as it should be, but answering (slow among them). */
    public const WARNINGS = ['warning', 'slow'];

    /**
     * How many errors and how many warnings a report or one of its groups has: as the engine counts them (`errors`,
     * `warnings`), else counted from its rows (an engine that does not say them).
     *
     * @param array<string,mixed> $of a report, or a group of it
     * @return array{int, int}
     */
    public static function counts(array $of): array
    {
        if (isset($of['errors'], $of['warnings'])) {
            return [(int) $of['errors'], (int) $of['warnings']];
        }
        $counts = [0, 0];
        foreach (isset($of['groups']) ? (array) $of['groups'] : [$of] as $group) {
            foreach ((array) ($group['rows'] ?? []) as $row) {
                $level = (string) ($row['level'] ?? '');
                $counts[0] += $level === 'error' ? 1 : 0;
                $counts[1] += in_array($level, self::WARNINGS, true) ? 1 : 0;
            }
        }

        return $counts;
    }

    /**
     * How many of each type, one text a type (the plural of each language): "2 errors", "1 warning"; none of a type without one.
     * What a notice lists: the number by type, never each problem.
     *
     * @param \Closure(string $key, list<scalar> $vars=): string $t
     * @return list<string>
     */
    public static function byType(int $errors, int $warnings, \Closure $t): array
    {
        $parts = [];
        $errors > 0 && $parts[] = $t($errors === 1 ? 'admin_health_errors_one' : 'admin_health_errors_other', [$errors]);
        $warnings > 0 && $parts[] = $t($warnings === 1 ? 'admin_health_warnings_one' : 'admin_health_warnings_other', [$warnings]);

        return $parts;
    }

    /**
     * "2 errors, 1 warning" (byType(), on a line), or that there is no problem.
     *
     * @param \Closure(string $key, list<scalar> $vars=): string $t
     */
    public static function summary(int $errors, int $warnings, \Closure $t): string
    {
        $parts = self::byType($errors, $warnings, $t);

        return $parts === [] ? $t('admin_health_none', []) : implode(', ', $parts);
    }

    /**
     * A line of a cell of a row (`cells` of a row of the report, as the engine says what it shows) as text: its text of the
     * catalog with its values, else its text as it is (the English it came with, for a text the site has not); what it is
     * about before it ("Set: Yes"). The one rule every client says a line by.
     *
     * @param array<string,mixed> $line
     * @param \Closure(string $key, list<scalar> $vars=): string $t
     */
    public static function lineText(array $line, \Closure $t): string
    {
        $text = (string) ($line['text'] ?? '');
        if (isset($line['key'])) {
            $said = $t((string) $line['key'], array_values((array) ($line['params'] ?? [])));
            $text = $said === (string) $line['key'] && isset($line['text']) ? $text : $said;
        }

        return isset($line['label']) ? $t((string) $line['label'], []).': '.$text : $text;
    }

    /**
     * The same line as HTML: a link (`url`, an address broken after its / and its . only), what is written as it is (`code`:
     * lines of a file kept as lines), a mark beside a name (`tag`), what says more on the line before (`secondary`). Classes
     * only, no colours: the bridge styles them.
     *
     * @param array<string,mixed> $line
     * @param \Closure(string $key, list<scalar> $vars=): string $t
     */
    public static function lineHtml(array $line, \Closure $t): string
    {
        $text = htmlspecialchars(self::lineText($line, $t));
        if (isset($line['url'])) {
            $text = '<a href="'.htmlspecialchars((string) $line['url']).'" target="_blank" rel="noopener">'.str_replace(['/', '.'], ['/<wbr>', '.<wbr>'], $text).'</a>';
        } elseif ($line['code'] ?? false) {
            $text = str_contains($text, "\n") ? '<pre class="w4os-health-code"><code>'.$text.'</code></pre>' : '<code>'.$text.'</code>';
        }
        ($line['tag'] ?? false) && $text = '<span class="w4os-health-tag">'.$text.'</span>';

        return ($line['secondary'] ?? false) ? '<span class="w4os-health-secondary">'.$text.'</span>' : $text;
    }

    /**
     * A cell as HTML: each of its lines on a line of its own, a mark beside the line before it.
     *
     * @param list<array<string,mixed>> $lines
     * @param \Closure(string $key, list<scalar> $vars=): string $t
     */
    public static function cellHtml(array $lines, \Closure $t): string
    {
        $html = [];
        foreach ($lines as $line) {
            $said = self::lineHtml((array) $line, $t);
            if (($line['tag'] ?? false) && $html !== []) {
                $html[count($html) - 1] .= ' '.$said;
            } else {
                $html[] = $said;
            }
        }

        return implode('', array_map(fn (string $line) => '<div class="w4os-health-line">'.$line.'</div>', $html));
    }

    /**
     * The notice of a dashboard, one sentence: how many issues the report has, its errors and its warnings together, and the
     * name of the page that has each of them ("6 configuration issues detected, see Diagnostics page."); nothing without one.
     *
     * @param \Closure(string $key, list<scalar> $vars=): string $t
     * @param ?string $page what the sentence names the page by, the text of its link when not given
     */
    public static function issues(int $errors, int $warnings, \Closure $t, ?string $page = null): string
    {
        $count = $errors + $warnings;

        return $count < 1 ? '' : $t($count === 1 ? 'admin_health_issues_one' : 'admin_health_issues_other', [$count, $page ?? $t('admin_health_link', [])]);
    }

    /**
     * The same sentence as HTML, the name of the page a link to it.
     *
     * @param \Closure(string $key, list<scalar> $vars=): string $t
     * @param string $url the address of the page of the health
     * @param string $class the class of the link, when the bridge has one for a link in a notice
     */
    public static function issuesHtml(int $errors, int $warnings, \Closure $t, string $url, string $class = ''): string
    {
        // Where the link goes, kept through the escaping of the sentence
        $mark = "\x00link\x00";
        $link = '<a'.($class === '' ? '' : ' class="'.htmlspecialchars($class).'"').' href="'.htmlspecialchars($url).'">'.htmlspecialchars($t('admin_health_link', [])).'</a>';

        return str_replace($mark, $link, htmlspecialchars(self::issues($errors, $warnings, $t, $mark)));
    }

    /** The tone of what a report or a group counts: failed with an error, warning with warnings only, ok without a problem. */
    public static function tone(int $errors, int $warnings): string
    {
        return $errors > 0 ? 'failed' : ($warnings > 0 ? 'warning' : 'ok');
    }

    /**
     * The title of a group, as the engine names it (its `label`, a key of the catalog, and its `params`); its file and its
     * section for a report without titles, or a title the site has no text for.
     *
     * @param array<string,mixed> $group
     * @param \Closure(string $key, list<scalar> $vars=): string $t
     */
    public static function title(array $group, \Closure $t): string
    {
        $key = (string) ($group['label'] ?? '');
        $text = $key === '' ? '' : $t($key, []);
        if ($text === '' || $text === $key) {
            return trim(($group['file'] ?? '').' '.($group['title'] ?? ''));
        }
        $params = [];
        foreach ((array) ($group['params'] ?? []) as $name => $value) {
            $params['{'.$name.'}'] = (string) $value;
        }

        return strtr($text, $params);
    }

    /**
     * The first problems of a report, the errors first, then the warnings: the key of each row (`label`), the key of the
     * catalog of its setting when it has one (`name`), what it answered (`status`), and `level`, error or warning.
     *
     * @param array<string,mixed> $health
     * @return list<array{label: string, name: ?string, status: string, level: string}>
     */
    public static function problems(array $health, int $shown = 5): array
    {
        $found = ['error' => [], 'warning' => []];
        foreach ((array) ($health['groups'] ?? []) as $group) {
            foreach ((array) ($group['rows'] ?? []) as $row) {
                $level = (string) ($row['level'] ?? '');
                $kind = $level === 'error' ? 'error' : (in_array($level, self::WARNINGS, true) ? 'warning' : null);
                $kind === null || $found[$kind][] = ['label' => (string) ($row['label'] ?? ''), 'name' => isset($row['name']) ? (string) $row['name'] : null,
                    'status' => (string) ($row['status'] ?? ''), 'level' => $kind];
            }
        }

        return array_slice([...$found['error'], ...$found['warning']], 0, max(0, $shown));
    }
}
