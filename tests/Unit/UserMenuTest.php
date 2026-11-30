<?php

use W4OS\Views\Contract;
use W4OS\Views\UserMenu;

/** The menu of the engine for a visitor, the pages of a site, the keys as their text. */
function user_menu(array $visitor, array $pages = []): array
{
    $pages += ['profile' => '/profile/Ada.Love', 'edit' => '/account', 'logout' => '/account/logout', 'login' => '/login', 'register' => '/register', 'forgot' => '/forgot_password'];

    return UserMenu::of((new Contract(contract()))->menuOf()['items'], $visitor, $pages, fn (string $key) => "[$key]");
}

/** @return list<string> label => url of a menu and its children, for an easy read */
function user_menu_lines(array $menu, string $indent = ''): array
{
    $lines = [];
    foreach ($menu as $item) {
        $lines = [...$lines, $indent.$item['label'].' '.($item['url'] ?? '-'), ...user_menu_lines($item['children'], "$indent  ")];
    }

    return $lines;
}

describe('the menu of the visitor', function () {
    test('not signed in: Log in to the sign-in page, Register and Forgotten password under it', function () {
        expect(user_menu_lines(user_menu(['signedIn' => false])))->toBe(['[log_in] /login', '  [register] /register', '  [forgot_title] /forgot_password']);
    });

    test('signed in: the name of the avatar to its profile, Edit profile and Logout under it', function () {
        expect(user_menu_lines(user_menu(['signedIn' => true, 'name' => 'Ada Love', 'avatar' => true])))
            ->toBe(['Ada Love /profile/Ada.Love', '  [edit_profile] /account', '  [logout] /account/logout']);
    });

    test('a page the site has none of gives no item; a parent without one keeps its label while an item under it is shown', function () {
        // Registration closed: no Register
        expect(user_menu_lines(user_menu(['signedIn' => false], ['register' => null])))->toBe(['[log_in] /login', '  [forgot_title] /forgot_password'])
            // An account without an avatar: its name, no profile to lead to, Logout under it, no Edit profile
            ->and(user_menu_lines(user_menu(['signedIn' => true, 'name' => 'ada', 'avatar' => false], ['profile' => null])))->toBe(['ada -', '  [register_title] /register', '  [logout] /account/logout'])
            // Registration closed: no avatar to make there
            ->and(user_menu_lines(user_menu(['signedIn' => true, 'name' => 'ada', 'avatar' => false], ['profile' => null, 'register' => null])))->toBe(['ada -', '  [logout] /account/logout'])
            // The conditions a site offers on its own items, as the engine lists them
            ->and(array_column((new Contract(contract()))->menuOf()['conditions'], 'name'))->toBe(['signedIn', 'avatar', 'level'])
            // No sign-in page and nothing under it: nothing
            ->and(user_menu(['signedIn' => false], ['login' => null, 'register' => null, 'forgot' => null]))->toBe([]);
    });

    test('takes the items of a site in the same shape: its own address, shown by its condition (a level)', function () {
        $items = [...(new Contract(contract()))->menuOf()['items'], ['name' => 'admin', 'text' => 'Our tools', 'url' => '/w4os', 'when' => ['level' => 200]]];
        $pages = ['profile' => '/p', 'edit' => '/e', 'logout' => '/o'];
        $names = static fn (int $level): array => array_column(UserMenu::of($items, ['signedIn' => true, 'name' => 'Ada', 'avatar' => true, 'level' => $level], $pages, fn ($key) => $key), 'name');

        // Its text as it was typed, never a key of the catalog
        expect(array_column(UserMenu::of($items, ['signedIn' => true, 'name' => 'Ada', 'avatar' => true, 'level' => 250], $pages, fn ($key) => "[$key]"), 'label', 'name')['admin'])->toBe('Our tools')
            ->and((new Contract(contract()))->menuOf()['title'])->toBe('account_menu')
            ->and($names(250))->toBe(['me', 'admin'])
            ->and($names(0))->toBe(['me']);
    });

    test('takes a page made for the request (a sign-out with its nonce), made only for an item shown', function () {
        $made = [];
        $pages = ['logout' => function () use (&$made) { $made[] = 'logout'; return '/logout?nonce=1'; }, 'login' => function () use (&$made) { $made[] = 'login'; return '/login'; }];
        $menu = user_menu(['signedIn' => true, 'name' => 'Ada', 'avatar' => true], $pages);

        expect(user_menu_lines($menu))->toBe(['Ada /profile/Ada.Love', '  [edit_profile] /account', '  [logout] /logout?nonce=1'])
            ->and($made)->toBe(['logout']);
    });
});
