<?php

namespace W4OS\Views;

/**
 * The visit of the grid from another one (the shortcode hypergrid-visit, `part: hypergrid` of x-shortcodes), the same on every
 * site: the address to enter in a viewer (the grid's gatekeeper, host:port) and the grids a visitor may come from, a few named
 * each day (hypergridExamples and hypergridCount of x-admin.site). A bridge draws it its own way.
 */
final class HypergridVisit
{
    /**
     * The visit: its address and the grids it names, joined as the language lists choices (A, B or C); null when the grid is not
     * reachable by hypergrid (no gatekeeper).
     *
     * @param list<string> $examples the grids to name (hypergridExamples)
     * @param int $count how many at a time, others each day; 0: all of them (hypergridCount)
     * @param string $or the pattern of the last two of a list (list_or of the catalog: "%1$s or %2$s")
     * @return array{address: string, examples: string}|null
     */
    public static function of(string $gatekeeper, array $examples, int $count, string $day, string $or): ?array
    {
        $gatekeeper = trim($gatekeeper);
        $address = $gatekeeper === '' ? null : (class_exists(\W4OS\Engine\Hypergrid\Destination::class) ? \W4OS\Engine\Hypergrid\Destination::loginUri($gatekeeper) : preg_replace('#^\w+://#', '', rtrim($gatekeeper, '/')));

        return $address === null || $address === '' ? null : ['address' => $address, 'examples' => self::joined(self::ofDay($examples, $count, $day), $or)];
    }

    /**
     * A few names of a list, others each day and the same all day: shuffled by a hash of the day and the name (no storage, the
     * same on every request and every server of that day, a page kept in a cache stays right); $count 0 or more than the list: all
     * of them, in the order of the day.
     *
     * @param list<mixed> $names
     * @return list<string>
     */
    public static function ofDay(array $names, int $count, string $day): array
    {
        $names = array_values(array_unique(array_filter(array_map(fn ($name) => trim((string) $name), $names), fn (string $name) => $name !== '')));
        usort($names, fn (string $a, string $b) => strcmp(hash('sha256', "$day|$a"), hash('sha256', "$day|$b")));

        return $count > 0 ? array_slice($names, 0, $count) : $names;
    }

    /** Names joined as a language lists choices (A, B or C): the others by a comma, the last two by its pattern; '' for none. */
    public static function joined(array $names, string $or): string
    {
        $names = array_values(array_filter(array_map(fn ($name) => trim((string) $name), $names), fn (string $name) => $name !== ''));
        $last = array_pop($names);

        return $last === null ? '' : ($names === [] ? $last : sprintf($or, implode(', ', $names), $last));
    }

    /**
     * The visit as a callout, the same on every site: what to do (the grids named, when the site names some), the address to enter
     * in the map or the search of a viewer (to copy, nothing else: it is pasted in a map), the link that takes a viewer there (its
     * teleports and its map: a visitor comes by hypergrid, the grid is not theirs to add); nothing without a visit.
     *
     * @param ?array{address: string, examples: string} $visit of()
     * @param array<string,mixed> $place the place the engine gives for its address (TeleportLink::of())
     * @param \Closure(string $key, list<scalar> $vars = []): string $t the text of a key of the catalog
     * @param ?string $title its title: the catalog's when none is given (a page of the site), none when it is empty (a block whose title
     *     was emptied, a shortcode written without one: Shortcodes::arguments()); $level the level of its title (h2 to h6)
     */
    public static function html(?array $visit, array $place, string $client, \Closure $t, ?string $title = null, string $level = 'h2'): string
    {
        if ($visit === null) {
            return '';
        }
        $level = preg_match('/^h[1-6]$/', $level) === 1 ? $level : 'h2';
        $e = fn (string $text) => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $text = $visit['examples'] !== '' ? $t('hg_visit_text_examples', [$visit['examples']]) : $t('hg_visit_text');

        return '<aside class="w4os-callout w4os-hypergrid-visit">'
            .(($title = $title === null ? $t('hg_visit_title') : trim($title)) === '' ? '' : "<$level class=\"w4os-callout-title\">".$e($title)."</$level>")
            .'<p>'.$e($text).'</p>'
            .'<p class="w4os-hypergrid-address">'.TeleportLink::address($place, $visit['address'], $client, $t, 'addgrid', ['copy']).'</p>'
            .'<p class="w4os-hypergrid-go">'.TeleportLink::of($place, $visit['address'], $t('hg_visit_go'), $client, $t, null, 'teleport', ['teleport', 'map']).'</p>'
            .'</aside>';
    }
}
