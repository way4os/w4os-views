<?php

namespace W4OS\Views;

/**
 * The admin of a site as the engine says it (`x-admin` of its contract, Contract::adminOf()), for whoever looks at it: the
 * pages of its menu in their order, each showing parts, having children that are pages too, or both; one with children and no
 * part is a heading.
 *
 *     $menu = AdminMenu::of($contract->adminOf()['pages'], fn (array $part) => $site->maySee($part));
 *
 * The bridge says who may see a part (the access of the operation it shows, the one of the settings of the site); what is left
 * with nothing to show is not in the menu. How the children of a page show (a submenu, tabs, a list to choose from) is the
 * bridge's own.
 */
final class AdminMenu
{
    /**
     * The pages someone sees: a part refused is left out, then a page with no part and no child left.
     *
     * @param list<array<string,mixed>> $pages
     * @param \Closure(array<string,mixed> $part): bool $shows
     * @return list<array<string,mixed>>
     */
    public static function of(array $pages, \Closure $shows): array
    {
        $menu = [];
        foreach ($pages as $page) {
            $parts = array_values(array_filter((array) ($page['parts'] ?? []), $shows));
            $children = self::of((array) ($page['children'] ?? []), $shows);
            if ($parts === [] && $children === []) {
                continue;
            }
            unset($page['parts'], $page['children']);
            $menu[] = $page + ($parts === [] ? [] : ['parts' => $parts]) + ($children === [] ? [] : ['children' => $children]);
        }

        return $menu;
    }

    /**
     * Where a part is shown: the path of its page, the names from the top of the menu joined by a slash (`regions/map`). A part
     * of settings is found by its group, and by one of its sections when some are given; null when no page shows it.
     *
     * @param list<array<string,mixed>> $pages
     * @param array<string,mixed> $part
     */
    public static function where(array $pages, array $part): ?string
    {
        foreach ($pages as $page) {
            foreach ((array) ($page['parts'] ?? []) as $shown) {
                if (self::same((array) $shown, $part)) {
                    return (string) $page['name'];
                }
            }
            if (($found = self::where((array) ($page['children'] ?? []), $part)) !== null) {
                return $page['name'] . '/' . $found;
            }
        }

        return null;
    }

    /**
     * The parts a page shows, by its path; none for a path the menu has not.
     *
     * @param list<array<string,mixed>> $pages
     * @return list<array<string,mixed>>
     */
    public static function at(array $pages, string $path): array
    {
        [$name, $rest] = explode('/', $path, 2) + [1 => null];
        foreach ($pages as $page) {
            if (($page['name'] ?? null) === $name) {
                return $rest === null ? array_values((array) ($page['parts'] ?? [])) : self::at((array) ($page['children'] ?? []), $rest);
            }
        }

        return [];
    }

    /**
     * @param array<string,mixed> $shown
     * @param array<string,mixed> $part
     */
    private static function same(array $shown, array $part): bool
    {
        foreach (['kind', 'type', 'group', 'section'] as $key) {
            if (($shown[$key] ?? null) !== ($part[$key] ?? null)) {
                return false;
            }
        }

        return ! isset($part['sections']) || array_intersect((array) $part['sections'], (array) ($shown['sections'] ?? [])) !== [];
    }
}
