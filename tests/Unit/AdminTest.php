<?php

use W4OS\Views\AdminMenu;
use W4OS\Views\Contract;

describe('the forms of an account', function () {
    test('are read from the contract, each as a form to draw: its fields, its button, the operation it is for, what the site adds and says after', function () {
        $contract = new Contract(contract());
        $register = $contract->accountOf('register');
        $fields = array_column($register['fields'], null, 'name');

        expect($register)->toMatchArray(['group' => 'register', 'operation' => 'createAvatar', 'method' => 'POST', 'path' => '/grids/{grid}/avatars', 'title' => 'register_title', 'submit' => 'register_button'])
            ->and(array_keys($fields))->toBe(['firstName', 'lastName', 'email', 'password', 'passwordConfirm', 'model', 'terms'])
            // The site's part, said on the field
            ->and($fields['passwordConfirm']['confirms'])->toBe('password')
            ->and($fields['terms']['site'])->toBe('terms')
            ->and($register['sends'])->toBe(['confirmEmail' => true, 'link' => ['form' => 'confirm'], 'held' => true])
            ->and($register['done']['confirm'])->toBe('registered_confirm')
            ->and(array_column($contract->accountOf('reset')['fields'], 'from', 'name'))->toBe(['token' => 'query'])
            ->and($contract->accountOf('signIn')['failed'])->toBe('sign_in_failed')
            // The confirmation has the way to another link, a form too
            ->and($contract->accountOf('confirm')['resend'])->toMatchArray(['operation' => 'requestEmailConfirmation', 'submit' => 'resend_button'])
            ->and($contract->accountOf('nothing'))->toBeNull()
            // A view draws it as any form
            ->and(W4OS\Views\FormView::of($register, [], null, false, 0)->changeable)->toBeBool();

        // A form its visitor fills: every field theirs, whoever they are; what the page was given is its values, never a password
        $filled = W4OS\Views\FormView::filled($register);
        $reset = W4OS\Views\FormView::filled($contract->accountOf('reset'), ['token' => 't']);

        expect(array_column($filled->fields, 'name'))->toBe(['firstName', 'lastName', 'email', 'password', 'passwordConfirm', 'model', 'terms'])
            ->and($filled->changeable)->toBeTrue()
            ->and($filled->values)->toBe(['id' => '', 'firstName' => '', 'lastName' => '', 'email' => '', 'model' => '', 'terms' => false])
            ->and($reset->values)->toBe(['id' => '', 'token' => 't'])
            ->and(array_column($reset->fields, 'name'))->toBe(['token', 'password', 'passwordConfirm']);
    });
});

describe('the shortcodes of a site', function () {
    test('are read from the contract: each its name, its block or its value, its parameters and its other names', function () {
        $shortcodes = (new Contract(contract()))->shortcodesOf();
        $byName = array_column($shortcodes, null, 'name');

        expect(array_column($shortcodes, 'name'))->toContain('grid-info', 'avatar-profile', 'popular-places', 'login-uri')
            ->and($byName['avatar-profile'])->toMatchArray(['block' => 'profile', 'aliases' => ['w4os_profile', 'gridprofile'], 'description' => 'block_profile_help'])
            // Every one has the same keys, whatever it says
            ->and($byName['grid-name'])->toMatchArray(['value' => 'gridName', 'aliases' => [], 'parameters' => [], 'preview' => null])
            ->and(array_column($byName['popular-places']['parameters'], 'argument', 'name'))->toBe(['max' => 'count', 'include-hypergrid' => 'include_hypergrid', 'include-landsales' => 'include_landsales'])
            // What is not a shortcode is left out
            ->and((new Contract(['x-shortcodes' => [['name' => 'x'], 'y', ['name' => 'z', 'block' => 'b']]]))->shortcodesOf())->toHaveCount(1)
            // A part of the site (the steps of a newcomer, a teleport link, the visit from another grid)
            ->and(array_column((new Contract(['x-shortcodes' => [['name' => 'tp-link', 'part' => 'teleport']]]))->shortcodesOf(), 'part', 'name'))->toBe(['tp-link' => 'teleport']);
    });
});

describe('the admin of a site', function () {
    test('is read from the contract: its pages in their order, each with what it shows', function () {
        $admin = (new Contract(contract()))->adminOf();

        expect(array_column($admin['pages'], 'name'))->toBe(['dashboard', 'grid', 'simulators', 'regions', 'avatars', 'services', 'site', 'health'])
            ->and(array_diff_key($admin['pages'][0], ['parts' => 1]))->toBe(['name' => 'dashboard', 'icon' => 'layout-dashboard', 'label' => 'dashboard_title'])
            // The dashboard with what it shows, as the engine says it: its notices, its cards
            ->and(array_keys($admin['pages'][0]['parts'][0]))->toBe(['kind', 'notices', 'cards'])
            ->and(array_column($admin['pages'][0]['parts'][0]['cards'], 'kind'))->toBe(['block', 'block', 'count', 'count', 'counts', 'rows'])
            // Page › sections (its tabs) › headings: inside a tab, plain titles; an engine of before that said tabs: tabs, none said: titles
            ->and($admin['headings'])->toBe('titles')
            ->and((new Contract(['paths' => []] + ['x-admin' => ['pages' => [], 'sections' => 'tabs']]))->adminOf()['headings'])->toBe('tabs')
            ->and((new Contract(['paths' => []] + ['x-admin' => ['pages' => []]]))->adminOf()['headings'])->toBe('titles')
            // The icons every page shares, as the engine names them (Tabler Icons); an engine that names none: the ones of the engine library
            ->and($admin['icons']['health']['error'])->toBe('circle-x')
            ->and($admin['icons']['actions']['more'])->toBe('dots-vertical')
            ->and((new Contract(['paths' => []] + ['x-admin' => ['pages' => [], 'icons' => ['actions' => ['view' => 'eye-check']]]]))->adminOf()['icons'])->toBe(['actions' => ['view' => 'eye-check']])
            ->and((new Contract(['paths' => []] + ['x-admin' => ['pages' => []]]))->adminOf()['icons'])->toBe(W4OS\Engine\Api\Admin::ICONS)
            // A contract that says none (an engine of before): no page, the bridge has nothing to draw from it
            ->and((new Contract(['paths' => []] + ['x-admin' => ['pages' => 'x']]))->adminOf()['pages'])->toBe([]);
    });

    test('has the form of the settings of the site, as any form of settings: its fields with their values, who changes it', function () {
        $contract = new Contract(contract());
        $form = $contract->siteFormOf();
        $fields = array_column($form['fields'], null, 'name');

        expect($form)->toMatchArray(['group' => 'site', 'submit' => 'action_save_changes', 'saved' => 'settings_saved'])
            ->and(array_column($form['groups'], 'name'))->toBe(['connection', 'helpers', 'avatars', 'shortcodes'])
            ->and($fields['engine']['values'])->toBe([['value' => 'bundled', 'label' => 'site_engine_bundled'], ['value' => 'remote', 'label' => 'site_engine_remote']])
            ->and($fields['engine']['optionDescriptions'])->toBe(['bundled' => 'site_engine_bundled_help', 'remote' => 'site_engine_remote_help'])
            ->and($fields['apiKey'])->toMatchArray(['type' => 'secret', 'group' => 'connection', 'condition' => ['engine' => ['remote']]])
            ->and($form['change'])->toBe($contract->siteAccess('settings'))
            ->and((new Contract(['paths' => []]))->siteFormOf() === null || class_exists(W4OS\Engine\Api\Admin::class))->toBeTrue();
    });

    test('keeps of a form the sections a part names, in the order it names them', function () {
        $contract = new Contract(contract());
        $grid = $contract->settingsOf('grid');
        $part = Contract::sections($grid, ['links', 'robust']);
        $site = Contract::sections($contract->siteFormOf(), ['helpers']);

        expect(array_column($part['groups'], 'name'))->toBe(['links', 'robust'])
            ->and(array_values(array_unique(array_column($part['fields'], 'group'))))->toBe(['links', 'robust'])
            ->and(array_column($site['fields'], 'name'))->toBe(['helpersUrl'])
            // None named: the whole form
            ->and(Contract::sections($grid, []))->toBe($grid);
    });

    test('the form of a part has its sections only, its one section named as the part says on that page', function () {
        $contract = new Contract(contract());
        $grid = $contract->settingsOf('grid');
        $named = Contract::partForm($grid, ['kind' => 'settings', 'group' => 'grid', 'sections' => ['services'], 'label' => 'settings_menu_grid']);
        $site = Contract::partForm($contract->siteFormOf(), ['kind' => 'site', 'section' => 'avatars', 'label' => 'admin_site']);

        expect($named['groups'])->toBe([['name' => 'services', 'label' => 'settings_menu_grid']])
            ->and(array_unique(array_column($named['fields'], 'group')))->toBe(['services'])
            ->and($site['groups'])->toBe([['name' => 'avatars', 'label' => 'admin_site']])
            // No name of its own: the one of its form; several sections: each keeps its own
            ->and(Contract::partForm($grid, ['kind' => 'settings', 'group' => 'grid', 'sections' => ['services']]))->toBe(Contract::sections($grid, ['services']))
            ->and(array_column(Contract::partForm($grid, ['kind' => 'settings', 'group' => 'grid', 'sections' => ['links', 'robust'], 'label' => 'admin_site'])['groups'], 'label'))
                ->toBe(array_column(Contract::sections($grid, ['links', 'robust'])['groups'], 'label'))
            ->and(Contract::partForm($grid, ['kind' => 'settings', 'group' => 'grid']))->toBe($grid);
    });

    test('is the menu of whoever looks: a part they may not see is left out, a page with no part and no child left too', function () {
        $pages = (new Contract(contract()))->adminOf()['pages'];
        // Someone who sees the lists and the health, no settings at all
        $menu = array_column(AdminMenu::of($pages, static fn (array $part): bool => in_array($part['kind'], ['dashboard', 'list', 'health'], true)), null, 'name');
        // Someone who sees the settings alone
        $settings = array_column(AdminMenu::of($pages, static fn (array $part): bool => $part['kind'] === 'settings'), null, 'name');

        expect(array_keys($menu))->toBe(['dashboard', 'simulators', 'regions', 'avatars', 'health'])
            ->and(array_column($menu['avatars']['children'], 'name'))->toBe(['posts'])
            ->and($menu['regions'])->toBe(['name' => 'regions', 'icon' => 'map', 'label' => 'regions_title', 'parts' => [['kind' => 'list', 'type' => 'regions']]])
            // Everything seen: the tree as it is
            ->and(AdminMenu::of($pages, static fn (array $part): bool => true))->toBe($pages)
            // A page that keeps a part of several keeps only that one
            ->and($settings['grid']['children'])->toBe([['name' => 'connection', 'icon' => 'plug-connected', 'label' => 'admin_connection', 'parts' => [['kind' => 'settings', 'group' => 'grid', 'sections' => ['robust', 'services']]]], ['name' => 'login-service', 'icon' => 'login', 'label' => 'group_login_service', 'parts' => [['kind' => 'settings', 'group' => 'grid', 'sections' => ['login']]]]])
            // A page with nothing of its own left keeps its children: a heading over them
            ->and($settings['regions'])->toBe(['name' => 'regions', 'icon' => 'map', 'label' => 'regions_title', 'children' => [['name' => 'map', 'icon' => 'map-2', 'label' => 'settings_menu_map', 'parts' => [['kind' => 'settings', 'group' => 'map']]]]])
            // The site keeps what it has of settings: how the teleport links are written
            ->and(array_keys($settings))->toBe(['grid', 'regions', 'avatars', 'services', 'site'])
            ->and(array_column($settings['site']['children'], 'name'))->toBe(['links']);
    });

    test('finds the page a part is shown on, by its path, and the parts of a path', function () {
        $pages = (new Contract(contract()))->adminOf()['pages'];

        expect(AdminMenu::where($pages, ['kind' => 'settings', 'group' => 'map']))->toBe('regions/map')
            ->and(AdminMenu::where($pages, ['kind' => 'list', 'type' => 'simulators']))->toBe('simulators')
            ->and(AdminMenu::where($pages, ['kind' => 'settings', 'group' => 'search']))->toBe('services/search')
            ->and(AdminMenu::where($pages, ['kind' => 'settings', 'group' => 'grid', 'sections' => ['robust']]))->toBe('grid/connection')
            ->and(AdminMenu::where($pages, ['kind' => 'settings', 'group' => 'gridinfo']))->toBe('grid')
            ->and(AdminMenu::where($pages, ['kind' => 'site', 'section' => 'helpers']))->toBe('services/helpers')
            ->and(AdminMenu::where($pages, ['kind' => 'list', 'type' => 'nothing']))->toBeNull()
            ->and(AdminMenu::at($pages, 'regions'))->toBe([['kind' => 'list', 'type' => 'regions']])
            ->and(AdminMenu::at($pages, 'avatars/settings'))->toBe([['kind' => 'settings', 'group' => 'avatars']])
            ->and(AdminMenu::at($pages, 'site'))->toBe([['kind' => 'site', 'section' => 'avatars', 'label' => 'admin_settings']])
            ->and(AdminMenu::at($pages, 'site/platform'))->toBe([['kind' => 'bridge']])
            ->and(AdminMenu::at($pages, 'services'))->toBe([])
            ->and(AdminMenu::at($pages, 'services/nothing'))->toBe([]);
    });
});
