<?php

namespace W4OS\Views;

/**
 * The admin of a site as the engine says it (`x-admin` of its contract, Contract::adminOf()), for whoever looks at it: the
 * pages of its menu in their order, each showing parts, or having tabs that do, or being a heading over pages.
 *
 *     $menu = AdminMenu::of($contract->adminOf()['pages'], fn (array $part) => $site->maySee($part));
 *
 * The bridge says who may see a part (the access of the operation it shows, the one of the settings of the site); what is left
 * with nothing to show is not in the menu.
 */
final class AdminMenu
{
    /**
     * The pages someone sees: a part refused is left out, then a tab without a part, then a page with nothing left.
     *
     * @param list<array<string,mixed>> $pages
     * @param \Closure(array<string,mixed> $part): bool $shows
     * @return list<array<string,mixed>>
     */
    public static function of(array $pages, \Closure $shows): array
    {
        $menu = [];
        foreach ($pages as $page) {
            if (isset($page['parts'])) {
                $page['parts'] = array_values(array_filter((array) $page['parts'], $shows));
                $page['parts'] === [] || $menu[] = $page;
            } elseif (isset($page['tabs'])) {
                $tabs = [];
                foreach ((array) $page['tabs'] as $tab) {
                    $tab['parts'] = array_values(array_filter((array) ($tab['parts'] ?? []), $shows));
                    $tab['parts'] === [] || $tabs[] = $tab;
                }
                $page['tabs'] = $tabs;
                $tabs === [] || $menu[] = $page;
            } elseif (isset($page['pages'])) {
                $page['pages'] = self::of((array) $page['pages'], $shows);
                $page['pages'] === [] || $menu[] = $page;
            }
        }

        return $menu;
    }

    /**
     * Where a part is shown: the name of its page, and of its tab when the page has tabs. A part of settings is found by its group,
     * and by one of its sections when some are given; null when no page shows it.
     *
     * @param list<array<string,mixed>> $pages
     * @param array<string,mixed> $part
     * @return ?array{page: string, tab: ?string}
     */
    public static function where(array $pages, array $part): ?array
    {
        $same = static function (array $shown) use ($part): bool {
            foreach (['kind', 'type', 'group', 'section'] as $key) {
                if (($shown[$key] ?? null) !== ($part[$key] ?? null)) {
                    return false;
                }
            }

            return ! isset($part['sections']) || array_intersect((array) $part['sections'], (array) ($shown['sections'] ?? [])) !== [];
        };
        foreach ($pages as $page) {
            if (array_filter((array) ($page['parts'] ?? []), $same) !== []) {
                return ['page' => (string) $page['name'], 'tab' => null];
            }
            foreach ((array) ($page['tabs'] ?? []) as $tab) {
                if (array_filter((array) ($tab['parts'] ?? []), $same) !== []) {
                    return ['page' => (string) $page['name'], 'tab' => (string) $tab['name']];
                }
            }
            if (($found = self::where((array) ($page['pages'] ?? []), $part)) !== null) {
                return $found;
            }
        }

        return null;
    }
}
