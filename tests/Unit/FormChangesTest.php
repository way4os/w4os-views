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

    test('offer the default way of an address the grid has none of: the form is filled with it, and saving it sets it', function () {
        $field = ['name' => 'welcomePage', 'type' => 'web-address', 'ways' => ['helpers' => 'web_address_helpers', 'page' => 'web_address_page', 'url' => 'web_address_url'],
            'helpersPath' => 'splash', 'default' => ['way' => 'helpers'], 'access' => ['edit' => ['manager'], 'level' => 200]];
        $unset = ['way' => '', 'url' => '', 'path' => 'splash', 'base' => 'https://example.org/helpers/'];
        $view = FormView::of(['fields' => [$field]], ['welcomePage' => $unset], null, true, 200);

        // The form shows the helpers chosen; the item keeps what the grid has: none
        expect($view->values['welcomePage'])->toBe(['way' => 'helpers'] + $unset)
            ->and($view->item['welcomePage'])->toBe($unset)
            // Saved as it is offered: the page of the helpers is set
            ->and($view->changes(['welcomePage' => ['way' => 'helpers', 'path' => '']]))->toBe(['welcomePage' => ['way' => 'helpers', 'path' => 'splash']])
            // A grid without helpers has no such way to offer; a field without a default offers none; an address set keeps its way
            ->and(FormView::of(['fields' => [$field]], ['welcomePage' => ['base' => ''] + $unset], null, true, 200)->values['welcomePage']['way'])->toBe('')
            ->and(FormView::of(['fields' => [array_diff_key($field, ['default' => 1])]], ['welcomePage' => $unset], null, true, 200)->values['welcomePage']['way'])->toBe('')
            ->and(FormView::of(['fields' => [$field]], ['welcomePage' => ['way' => 'url', 'url' => 'https://other.example.org/s'] + $unset], null, true, 200)->values['welcomePage']['way'])->toBe('url');
    });
});
