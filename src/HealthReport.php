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
