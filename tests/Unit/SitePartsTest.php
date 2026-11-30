<?php

use W4OS\Views\HypergridVisit;
use W4OS\Views\StartSteps;

describe('the steps of a newcomer', function () {
    test('are the avatar, the viewer, the login: the next one to do after the ones done, none to create where registration is closed', function () {
        expect(array_column(StartSteps::of(false, null), 'state'))->toBe(['next', 'todo', 'todo'])
            ->and(array_column(StartSteps::of(true, false), 'state'))->toBe(['done', 'next', 'todo'])
            ->and(array_column(StartSteps::of(true, null), 'state'))->toBe(['done', 'next', 'todo'])
            ->and(array_column(StartSteps::of(true, true), 'state'))->toBe(['done', 'done', 'done'])
            ->and(array_column(StartSteps::of(true, true), 'step'))->toBe(['avatar', 'viewer', 'login'])
            ->and(StartSteps::of(false, null, false))->toBe([['step' => 'viewer', 'state' => 'next'], ['step' => 'login', 'state' => 'todo']])
            ->and(array_column(StartSteps::of(true, false, false), 'step'))->toBe(['avatar', 'viewer', 'login']);
    });
});

describe('the visit from another grid', function () {
    $grids = ['Alpha', 'Beta', 'Gamma', 'Delta', 'Epsilon'];

    test('is the address of the gatekeeper and a few grids named, the same all day, others the next day', function () use ($grids) {
        $today = HypergridVisit::of('http://yourgrid.org:8002/', $grids, 3, '2026-11-30', '%1$s or %2$s');

        expect($today['address'])->toBe('yourgrid.org:8002')
            ->and(substr_count($today['examples'], ','))->toBe(1)->and($today['examples'])->toContain(' or ')
            ->and(HypergridVisit::of('yourgrid.org:8002', $grids, 3, '2026-11-30', '%1$s or %2$s'))->toBe($today)
            ->and(HypergridVisit::ofDay($grids, 3, '2026-11-30'))->not->toBe(HypergridVisit::ofDay($grids, 3, '2026-12-01'))
            // 0: all of them; none: no names
            ->and(HypergridVisit::ofDay($grids, 0, '2026-11-30'))->toHaveCount(5)
            ->and(HypergridVisit::of('yourgrid.org:8002', [], 3, '2026-11-30', '%1$s or %2$s')['examples'])->toBe('')
            ->and(HypergridVisit::joined(['Alpha'], '%1$s or %2$s'))->toBe('Alpha')
            // A grid not reachable by hypergrid: no visit
            ->and(HypergridVisit::of('', $grids, 3, '2026-11-30', '%1$s or %2$s'))->toBeNull();
    });
});

describe('the parts of a site as HTML', function () {
    $t = fn (string $key, array $vars = []) => "[$key]".($vars === [] ? '' : '('.implode(',', $vars).')');
    $place = [
        'tpUri' => 'yourgrid.org:8002/Welcome',
        'browser' => [['action' => 'teleport', 'format' => 8, 'link' => 'hop://yourgrid.org:8002/Welcome', 'label' => 'tp_hop'], ['action' => 'copy', 'format' => 1024, 'link' => 'yourgrid.org:8002/Welcome', 'label' => 'tp_copy']],
        'viewer' => [['action' => 'teleport', 'format' => 2, 'link' => 'secondlife://yourgrid.org:8002/Welcome', 'label' => 'tp_secondlife']],
    ];

    test('a teleport link of a place: its links named in the language of the page, the name of the place as its text', function () use ($t, $place) {
        $html = W4OS\Views\TeleportLink::of($place, 'yourgrid.org:8002/Welcome', null, 'browser', $t);

        expect($html)->toContain('data-w4os-tp', 'w4os-tp-main', 'href="hop://yourgrid.org:8002/Welcome"', '[tp_hop]', 'Welcome')
            ->and(W4OS\Views\TeleportLink::of($place, 'x', 'Come in', 'browser', $t))->toContain('Come in')
            ->and(W4OS\Views\TeleportLink::placeName('http://yourgrid.org:8002/Welcome/128/128/25'))->toBe('Welcome')
            ->and(W4OS\Views\TeleportLink::placeName('yourgrid.org:8002:Plaza Two'))->toBe('Plaza Two')
            ->and(W4OS\Views\TeleportLink::placeName('yourgrid.org:8002'))->toBe('yourgrid.org:8002')
            ->and(W4OS\Views\TeleportLink::address($place, 'yourgrid.org:8002', 'browser', $t, 'addgrid', ['copy']))->toStartWith('<span class="w4os-uri-field">')->toContain('<code class="w4os-login-uri">yourgrid.org:8002</code>')
            ->and(W4OS\Views\TeleportLink::address($place, '', 'browser', $t))->toBe('');
    });

    test('the visit from another grid: a callout, what to do with the grids named, the address to copy, the link to come', function () use ($t, $place) {
        $html = HypergridVisit::html(['address' => 'yourgrid.org:8002', 'examples' => 'Alpha or Beta'], $place, 'browser', $t);

        expect($html)->toStartWith('<aside class="w4os-callout w4os-hypergrid-visit"><h2 class="w4os-callout-title">[hg_visit_title]</h2><p>[hg_visit_text_examples](Alpha or Beta)</p>')
            ->toContain('<p class="w4os-hypergrid-address"><span class="w4os-uri-field">', '<p class="w4os-hypergrid-go">', '[hg_visit_go]')
            ->and(HypergridVisit::html(['address' => 'a.org:8002', 'examples' => ''], [], 'browser', $t, 'Hypergrid', 'h3'))->toContain('<h3 class="w4os-callout-title">Hypergrid</h3><p>[hg_visit_text]</p>')
            ->and(HypergridVisit::html(null, $place, 'browser', $t))->toBe('')
            // A title emptied (a block, a shortcode written without one): no heading at all, never the default
            ->and(HypergridVisit::html(['address' => 'a.org:8002', 'examples' => ''], [], 'browser', $t, ''))->not->toContain('w4os-callout-title')
            ->and(StartSteps::html([['step' => 'avatar', 'state' => 'next']], ['signIn' => '/login', 'title' => ''], $t))->not->toContain('w4os-start-title')
            // None given (a page of the site): its title of the catalog
            ->and(StartSteps::html([['step' => 'avatar', 'state' => 'next']], ['signIn' => '/login'], $t))->toContain('w4os-start-title');
    });

    test('the steps of a newcomer: each its link, the one to do now standing out, the ones done marked, the texts of the site around', function () use ($t, $place) {
        $html = StartSteps::html(StartSteps::of(false, null), ['register' => '/register', 'signIn' => '/login', 'uri' => 'yourgrid.org:8002', 'place' => $place, 'addGrid' => 'hop://yourgrid.org:8002/', 'content' => '<p>Hi</p>'], $t);
        $done = StartSteps::html(StartSteps::of(true, true), ['avatar' => 'Ada Love', 'profile' => '/profile/Ada.Love', 'uri' => 'yourgrid.org:8002', 'addGrid' => 'hop://yourgrid.org:8002/', 'title' => 'Come in', 'level' => 'h3'], $t);

        expect($html)->toStartWith('<section class="w4os-start"><h2 class="w4os-start-title">[start_title]</h2><div class="w4os-start-content"><p>Hi</p></div><ol class="w4os-start-steps">')
            ->toContain('<li class="w4os-start-step w4os-start-avatar is-next" aria-current="step">', 'href="/register"', '[start_avatar]', 'w4os-add-grid-button', '<p class="w4os-start-uri">', 'secondlife:///app/login?grid=yourgrid.org%3A8002', '[start_login]')
            ->and($done)->toContain('<h3 class="w4os-start-title">Come in</h3>', '<span class="visually-hidden">[start_done]</span>', '<a href="/profile/Ada.Love">[start_avatar_done](Ada Love)</a>', '[start_login_done]')
            // The grid in its viewer already: no button to add it
            ->not->toContain('w4os-add-grid-button')
            // Registration closed: the sign-in instead
            ->and(StartSteps::html([['step' => 'avatar', 'state' => 'next']], ['signIn' => '/login'], $t))->toContain('href="/login"', '[log_in]')
            // Its buttons the views' own, with the classes of the theme of the site
            ->and($html)->toContain('<a class="w4os-button w4os-button-primary" href="/register">')
            ->and(StartSteps::html(StartSteps::of(false, null), ['register' => '/register', 'uri' => 'yourgrid.org:8002', 'buttons' => ['primary' => 'wp-element-button', 'button' => 'is-style-outline']], $t))
            ->toContain('<a class="w4os-button w4os-button-primary wp-element-button" href="/register">', 'class="w4os-button is-style-outline w4os-login-button"');
    });
});
