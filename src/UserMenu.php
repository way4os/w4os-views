<?php

namespace W4OS\Views;

/**
 * The menu of the visitor as the engine says it (`x-menu`, Contract::menuOf()), for the visitor of a page: the items shown to them
 * (their `when` met), each its label in the language of the page and the address of its page on the site, the same on every site
 * whatever draws it (a block of a navigation, a classic menu, the top bar of a theme).
 *
 *     UserMenu::of($contract->menuOf()['items'], ['signedIn' => true, 'name' => 'Ada Love', 'avatar' => true, 'level' => 0],
 *         ['profile' => '/profile/Ada.Love', 'edit' => '/account', 'logout' => '/logout'], $t);
 *     // [['name' => 'me', 'label' => 'Ada Love', 'url' => '/profile/Ada.Love', 'children' => [...]]]
 */
final class UserMenu
{
    /**
     * The items shown to a visitor: the ones whose `when` they meet, each with its page on the site (`page`, else its own `url`). An
     * item whose page the site has none of is left out; one with items under it stays, its label without a link, while one of
     * them is shown (the sign-out of an account without an avatar).
     *
     * @param list<array<string,mixed>> $items the items of the engine (x-menu), then the site's own in the same shape (their `text` as
     *     typed in place of a `label`, a `url` in place of a `page`)
     * @param array{signedIn?: bool, name?: ?string, avatar?: bool, level?: int} $visitor who looks: signed in, their name (their
     *     avatar's, else their account's), whether they have an avatar, their user level
     * @param array<string, string|\Closure|null> $pages the address of each page of the site (x-menu `pages`), null for one it has
     *     none of; a Closure for one made for the request, called only for an item shown (nothing kept between calls)
     * @param \Closure(string): string $t the text of a key of the catalog
     * @return list<array{name: string, label: string, url: ?string, children: list<array<string,mixed>>}>
     */
    public static function of(array $items, array $visitor, array $pages, \Closure $t): array
    {
        $shown = [];
        foreach ($items as $item) {
            if (! is_array($item) || ! self::meets((array) ($item['when'] ?? []), $visitor)) {
                continue;
            }
            $url = isset($item['page']) ? ($pages[(string) $item['page']] ?? null) : (isset($item['url']) ? (string) $item['url'] : null);
            // A page the site makes for the request (a sign-out with its nonce, a sign-in with the way back): made when it is shown
            $url instanceof \Closure && ($url = $url());
            $url = $url === null || trim($url) === '' ? null : $url;
            $children = self::of((array) ($item['children'] ?? []), $visitor, $pages, $t);
            // Its label: the name of the visitor, a text of the catalog, or a site's own as it was typed (`text`)
            $label = match (true) {
                isset($item['text']) => trim((string) $item['text']),
                (string) ($item['label'] ?? '') === '@avatar' => trim((string) ($visitor['name'] ?? '')),
                isset($item['label']) => $t((string) $item['label']),
                default => '',
            };
            if (($url === null && $children === []) || $label === '') {
                continue;
            }
            $shown[] = ['name' => (string) ($item['name'] ?? ''), 'label' => $label, 'url' => $url, 'children' => $children];
        }

        return $shown;
    }

    /** Whether a visitor meets all of a `when`: signed in or not, with an avatar or not, at least a user level. */
    private static function meets(array $when, array $visitor): bool
    {
        return (! array_key_exists('signedIn', $when) || (bool) $when['signedIn'] === (bool) ($visitor['signedIn'] ?? false))
            && (! array_key_exists('avatar', $when) || (bool) $when['avatar'] === (bool) ($visitor['avatar'] ?? false))
            && (! isset($when['level']) || (int) ($visitor['level'] ?? -1) >= (int) $when['level']);
    }
}
