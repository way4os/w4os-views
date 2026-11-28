<?php

use W4OS\Views\AdminMenu;
use W4OS\Views\Contract;

describe('the admin of a site', function () {
    test('is read from the contract: its pages in their order, each with what it shows', function () {
        $admin = (new Contract(contract()))->adminOf();

        expect(array_column($admin['pages'], 'name'))->toBe(['dashboard', 'settings', 'avatars', 'regions', 'simulators', 'services', 'shortcodes', 'health'])
            ->and($admin['pages'][0])->toBe(['name' => 'dashboard', 'label' => 'dashboard_title', 'parts' => [['kind' => 'dashboard']]])
            // A contract that says none (an engine of before): no page, the bridge has nothing to draw from it
            ->and((new Contract(['paths' => []] + ['x-admin' => ['pages' => 'x']]))->adminOf()['pages'])->toBe([]);
    });

    test('has the form of the settings of the site, as any form of settings: its fields with their values, who changes it', function () {
        $contract = new Contract(contract());
        $form = $contract->siteFormOf();
        $fields = array_column($form['fields'], null, 'name');

        expect($form)->toMatchArray(['group' => 'site', 'submit' => 'action_save_changes', 'saved' => 'settings_saved'])
            ->and(array_column($form['groups'], 'name'))->toBe(['connection', 'helpers', 'avatars'])
            ->and($fields['engine']['values'])->toBe([['value' => 'bundled', 'label' => 'site_engine_bundled'], ['value' => 'remote', 'label' => 'site_engine_remote']])
            ->and($fields['engine']['optionDescriptions'])->toBe(['bundled' => 'site_engine_bundled_help', 'remote' => 'site_engine_remote_help'])
            ->and($fields['apiKey'])->toMatchArray(['type' => 'secret', 'group' => 'connection', 'condition' => ['engine' => ['remote']]])
            ->and($form['change'])->toBe($contract->siteAccess('settings'))
            ->and((new Contract(['paths' => []]))->siteFormOf() === null || class_exists(W4OS\Engine\Api\Admin::class))->toBeTrue();
    });

    test('keeps of a form the sections a part names, in the order it names them', function () {
        $contract = new Contract(contract());
        $grid = $contract->settingsOf('grid');
        $part = Contract::sections($grid, ['links', 'grid']);
        $site = Contract::sections($contract->siteFormOf(), ['helpers']);

        expect(array_column($part['groups'], 'name'))->toBe(['links', 'grid'])
            ->and(array_values(array_unique(array_column($part['fields'], 'group'))))->toBe(['links', 'grid'])
            ->and(array_column($site['fields'], 'name'))->toBe(['helpersUrl'])
            // None named: the whole form
            ->and(Contract::sections($grid, []))->toBe($grid);
    });

    test('is the menu of whoever looks: a part they may not see is left out, a tab or a page with nothing left too', function () {
        $pages = (new Contract(contract()))->adminOf()['pages'];
        // Someone who sees the lists and the health, no settings at all
        $menu = AdminMenu::of($pages, static fn (array $part): bool => in_array($part['kind'], ['dashboard', 'list', 'health'], true));
        $tabs = static fn (string $name): array => array_column(array_values(array_filter($menu, static fn (array $page): bool => $page['name'] === $name))[0]['tabs'] ?? [], 'name');

        expect(array_column($menu, 'name'))->toBe(['dashboard', 'avatars', 'regions', 'simulators', 'health'])
            ->and($tabs('avatars'))->toBe(['list', 'posts'])
            ->and($tabs('regions'))->toBe(['list'])
            // Everything seen: the tree as it is
            ->and(AdminMenu::of($pages, static fn (array $part): bool => true))->toBe($pages)
            // A tab that keeps a part of several keeps only that one
            ->and(AdminMenu::of($pages, static fn (array $part): bool => $part['kind'] === 'site')[0]['tabs'][0])
            ->toBe(['name' => 'connection', 'label' => 'admin_connection', 'parts' => [['kind' => 'site', 'section' => 'connection']]]);
    });

    test('finds the page and the tab a part is shown on', function () {
        $pages = (new Contract(contract()))->adminOf()['pages'];

        expect(AdminMenu::where($pages, ['kind' => 'settings', 'group' => 'map']))->toBe(['page' => 'regions', 'tab' => 'map'])
            ->and(AdminMenu::where($pages, ['kind' => 'list', 'type' => 'simulators']))->toBe(['page' => 'simulators', 'tab' => null])
            ->and(AdminMenu::where($pages, ['kind' => 'settings', 'group' => 'search']))->toBe(['page' => 'search', 'tab' => null])
            ->and(AdminMenu::where($pages, ['kind' => 'settings', 'group' => 'grid', 'sections' => ['robust']]))->toBe(['page' => 'settings', 'tab' => 'connection'])
            ->and(AdminMenu::where($pages, ['kind' => 'list', 'type' => 'nothing']))->toBeNull();
    });
});
