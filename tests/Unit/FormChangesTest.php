<?php

use W4OS\Views\FormView;

describe('the changes of a posted form', function () {
    $form = ['fields' => [['name' => 'list', 'label' => 'models_list', 'type' => 'avatar', 'multiple' => true, 'access' => ['edit' => ['manager'], 'level' => 200]]]];

    test('take a field of several values as a list: changed, unchanged in another order, emptied', function () use ($form) {
        $view = FormView::of($form, ['list' => ['a1', 'b2']], null, true, 200);

        expect($view->changes(['list' => ['b2', 'c3']]))->toBe(['list' => ['b2', 'c3']])
            ->and($view->changes(['list' => ['b2', 'a1']]))->toBe([])
            ->and($view->changes(['list' => []]))->toBe(['list' => []])
            ->and($view->changes([]))->toBe(['list' => []])
            ->and($view->changes(['list' => ['a1', '', 'b2']]))->toBe([]);
    });

    test('take a field the browser posts as several values even without its multiple (an array posted)', function () {
        $view = FormView::of(['fields' => [['name' => 'tags', 'type' => 'text', 'access' => ['edit' => ['manager'], 'level' => 200]]]], ['tags' => 'x'], null, true, 200);

        expect($view->changes(['tags' => ['x', 'y']]))->toBe(['tags' => ['x', 'y']]);
    });

    test('take the address of a page for people by the way chosen: a page of the site, the helpers and a path, a custom URL; the same way and address is no change', function () {
        $field = ['name' => 'webProfileUrl', 'type' => 'web-address', 'ways' => ['page' => 'web_address_page', 'helpers' => 'web_address_helpers', 'url' => 'web_address_url'],
            'helpersPath' => 'profile', 'suffix' => '[AGENT_NAME]', 'access' => ['edit' => ['manager'], 'level' => 200]];
        $view = FormView::of(['fields' => [$field]], ['webProfileUrl' => ['way' => 'helpers', 'url' => 'https://example.org/helpers/profile', 'path' => 'profile']], null, true, 200);
        $none = FormView::of(['fields' => [$field]], ['webProfileUrl' => ['way' => '', 'url' => '', 'path' => 'profile']], null, true, 200);

        // What the form is filled with: the value as the engine gives it
        expect($view->values['webProfileUrl'])->toBe(['way' => 'helpers', 'url' => 'https://example.org/helpers/profile', 'path' => 'profile'])
            // The form posts every input of the field: the ones of the way chosen count
            ->and($view->changes(['webProfileUrl' => ['way' => 'helpers', 'path' => 'profile', 'url' => 'https://other.example.org/x', 'page' => 'https://example.org/people']]))->toBe([])
            ->and($view->changes(['webProfileUrl' => ['way' => 'helpers', 'path' => '/who/']]))->toBe(['webProfileUrl' => ['way' => 'helpers', 'path' => 'who']])
            // Its path left empty: the one the helpers have for the page
            ->and($view->changes(['webProfileUrl' => ['way' => 'helpers', 'path' => '']]))->toBe([])
            // A page of the site: the address of the one chosen
            ->and($view->changes(['webProfileUrl' => ['way' => 'page', 'page' => 'https://example.org/people', 'url' => 'https://other.example.org/x', 'path' => 'profile']]))
                ->toBe(['webProfileUrl' => ['way' => 'page', 'url' => 'https://example.org/people']])
            ->and($view->changes(['webProfileUrl' => ['way' => 'url', 'url' => ' https://other.example.org/profile.php?avatar= ']]))->toBe(['webProfileUrl' => ['way' => 'url', 'url' => 'https://other.example.org/profile.php?avatar=']])
            // No way chosen, or a custom URL left empty: no address
            ->and($view->changes(['webProfileUrl' => ['way' => 'url', 'url' => '']]))->toBe(['webProfileUrl' => ['way' => 'url', 'url' => '']])
            ->and($none->changes(['webProfileUrl' => ['way' => '', 'path' => 'profile']]))->toBe([])
            ->and($none->changes(['webProfileUrl' => ['way' => 'url', 'url' => '']]))->toBe([])
            ->and($none->changes([]))->toBe([])
            ->and($none->changes(['webProfileUrl' => ['way' => 'helpers', 'path' => 'profile']]))->toBe(['webProfileUrl' => ['way' => 'helpers', 'path' => 'profile']]);
    });

    test('offer the default way of an address the grid has none of: the form is filled with it, saved untouched it stays not set', function () {
        $field = ['name' => 'welcomePage', 'type' => 'web-address', 'ways' => ['helpers' => 'web_address_helpers', 'page' => 'web_address_page', 'url' => 'web_address_url'],
            'helpersPath' => 'splash', 'defaultWay' => 'helpers', 'access' => ['edit' => ['manager'], 'level' => 200]];
        $unset = ['way' => '', 'url' => '', 'path' => 'splash', 'base' => 'https://example.org/helpers/'];
        $view = FormView::of(['fields' => [$field]], ['welcomePage' => $unset], null, true, 200);

        // The form shows the helpers chosen; the item keeps what the grid has: none
        expect($view->values['welcomePage'])->toBe(['way' => 'helpers'] + $unset)
            ->and($view->item['welcomePage'])->toBe($unset)
            // Saved as it is offered: nothing set, the way only pre-selected; another path, or another way, is a change
            ->and($view->changes(['welcomePage' => ['way' => 'helpers', 'path' => '']]))->toBe([])
            ->and($view->changes(['welcomePage' => ['way' => 'helpers', 'path' => 'welcome']]))->toBe(['welcomePage' => ['way' => 'helpers', 'path' => 'welcome']])
            // A grid without helpers has no such way to offer; a field without a default offers none; an address set keeps its way
            ->and(FormView::of(['fields' => [$field]], ['welcomePage' => ['base' => ''] + $unset], null, true, 200)->values['welcomePage']['way'])->toBe('')
            ->and(FormView::of(['fields' => [array_diff_key($field, ['defaultWay' => 1])]], ['welcomePage' => $unset], null, true, 200)->values['welcomePage']['way'])->toBe('')
            ->and(FormView::of(['fields' => [$field]], ['welcomePage' => ['way' => 'url', 'url' => 'https://other.example.org/s'] + $unset], null, true, 200)->values['welcomePage']['way'])->toBe('url');
    });
});

describe('a field shown disabled', function () {
    // An item with a value in every field, as the engine reads it
    $item = static function (array $form): array {
        $values = [];
        foreach ($form['fields'] as $field) {
            $values[$field['name']] = match ($field['type'] ?? '') {
                'boolean' => true,
                'integer', 'number' => 3,
                'web-address', 'value' => ['way' => 'url', 'url' => 'https://other.example.org/page', 'path' => '', 'base' => ''],
                'connection-string' => ['host' => 'db.example.org', 'port' => 3306, 'database' => 'grid', 'user' => 'opensim'],
                'checkboxes' => ['a'],
                default => ! empty($field['multiple']) ? ['a'] : 'set',
            };
        }

        return $values;
    };

    test('is never changed by a form posted without it, on every form of settings: read only, locked, or forced on', function () use ($item) {
        $changed = [];
        foreach (W4OS\Engine\Models\GridSettings::groups() as $group) {
            $form = (new W4OS\Views\Contract(contract()))->settingsOf($group);
            $view = FormView::of($form, $item($form), null, true, 250);
            // Every field it changes locked, none posted: nothing changes
            $locked = array_fill_keys(array_column($view->fields, 'name'), ['reason' => ['code' => 'locked-setting']]);
            $view->changes([], $locked) === [] || $changed[$group] = $view->changes([], $locked);
            // What it shows read only is never among its changes
            array_intersect_key($view->changes([]), array_flip(array_column($view->shown, 'name'))) === [] || $changed["$group shown"] = true;
        }

        expect($changed)->toBe([]);
    });

    test('locked, is changed only when posted (its padlock opened it), with its unlock', function () {
        $view = FormView::of(['fields' => [['name' => 'gridName', 'type' => 'string', 'access' => ['edit' => ['manager'], 'level' => 200]], ['name' => 'welcomeMessage', 'type' => 'text', 'access' => ['edit' => ['manager'], 'level' => 200]]]], ['gridName' => 'Play Grid', 'welcomeMessage' => 'Hi'], null, true, 250);
        $locked = ['gridName' => ['reason' => ['code' => 'locked-setting']]];

        expect($view->changes(['welcomeMessage' => 'Hello'], $locked))->toBe(['welcomeMessage' => 'Hello'])
            ->and($view->changes(['gridName' => null, 'welcomeMessage' => 'Hi'], $locked))->toBe([])
            ->and($view->changes(['gridName' => 'Other Grid', 'welcomeMessage' => 'Hi'], $locked))->toBe(['gridName' => 'Other Grid', 'unlock' => ['gridName']])
            ->and($view->changes(['gridName' => 'Play Grid', 'welcomeMessage' => 'Hi'], $locked))->toBe([]);
    });

    test('forced on (the search engine for the web search page of the helpers), is never sent off', function () {
        $form = ['fields' => [
            ['name' => 'provide', 'type' => 'boolean', 'access' => ['edit' => ['manager'], 'level' => 200], 'forcedOn' => ['condition' => ['webSearchUrl.way' => ['helpers']], 'reason' => 'search_engine_required']],
            ['name' => 'webSearchUrl', 'type' => 'value', 'readOnly' => true],
        ]];
        $helpers = FormView::of($form, ['provide' => true, 'webSearchUrl' => ['way' => 'helpers']], null, true, 250);
        $elsewhere = FormView::of($form, ['provide' => true, 'webSearchUrl' => ['way' => 'url', 'url' => 'https://search.example.org/']], null, true, 250);

        expect(FormView::forced($form['fields'][0], $helpers->item))->toBeTrue()
            ->and($helpers->changes([]))->toBe([])
            ->and($elsewhere->changes([]))->toBe(['provide' => false]);
    });
});

describe('the whole address of a web address', function () {
    test('none chosen, is the one used all the same (its default)', function () {
        $field = ['name' => 'aboutPage', 'type' => 'web-address'];

        expect(FormView::finalUrl($field, ['way' => '', 'url' => '', 'default' => 'https://play.example.org']))->toBe('https://play.example.org')
            ->and(FormView::finalUrl($field, ['way' => '', 'url' => '']))->toBe('')
            ->and(FormView::finalUrl($field, ['way' => 'url', 'url' => 'https://other.example.org/about', 'default' => 'https://play.example.org']))->toBe('https://other.example.org/about');
    });
});

describe('a web address posted back as the platform writes it', function () {
    $field = ['name' => 'welcomePage', 'type' => 'web-address', 'ways' => ['helpers' => 'web_address_helpers', 'page' => 'web_address_page', 'url' => 'web_address_url'],
        'helpersPath' => 'splash', 'defaultWay' => 'helpers', 'access' => ['edit' => ['manager'], 'level' => 200]];

    test('not set, posted with a way chosen but no address (a page, none chosen): no change', function () use ($field) {
        $register = ['name' => 'registerPage', 'type' => 'web-address', 'ways' => ['page' => 'web_address_page', 'url' => 'web_address_url'], 'access' => ['edit' => ['manager'], 'level' => 200]];
        $view = FormView::of(['fields' => [$register]], ['registerPage' => ['way' => '', 'url' => '', 'path' => '', 'base' => '']], null, true, 200);

        expect($view->changes(['registerPage' => ['way' => 'page', 'page' => '']]))->toBe([])
            ->and($view->changes(['registerPage' => ['way' => 'url', 'url' => '']]))->toBe([])
            ->and($view->changes(['registerPage' => ['way' => 'page', 'page' => 'https://grid.example.org/join']]))->toBe(['registerPage' => ['way' => 'page', 'url' => 'https://grid.example.org/join']]);
    });

    test('the same page but for its last slash: no change', function () use ($field) {
        $view = FormView::of(['fields' => [$field]], ['welcomePage' => ['way' => 'page', 'url' => 'https://grid.example.org/guide', 'path' => 'splash', 'base' => '']], null, true, 200);

        expect($view->changes(['welcomePage' => ['way' => 'page', 'page' => 'https://grid.example.org/guide/']]))->toBe([])
            ->and($view->changes(['welcomePage' => ['way' => 'page', 'page' => 'https://grid.example.org/other/']]))->not->toBe([]);
    });
});
