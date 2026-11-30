<?php

use W4OS\Views\Contract;
use W4OS\Views\FormView;

describe('the conditions of a form', function () {
    $models = (new Contract(contract()))->settingsOf('models');
    $any = ['match' => 'any', 'pattern' => 'Default', 'list' => []];

    test('are met by the values of the other fields', function () use ($models) {
        $fields = array_column($models['fields'], null, 'name');

        expect(FormView::met($fields['list'], ['match' => 'uuid']))->toBeTrue()
            ->and(FormView::met($fields['list'], ['match' => 'any']))->toBeFalse()
            ->and(FormView::met($fields['list'], []))->toBeFalse()
            ->and(FormView::met($fields['match'], []))->toBeTrue()
            ->and(FormView::met($fields['list'], ['match' => ['any', 'uuid']]))->toBeTrue()
            ->and(FormView::met($fields['list'], ['match' => ['any']]))->toBeFalse();
    });

    test('keep in the form a field whose condition is on a field the viewer changes, whatever its value now', function () use ($models, $any) {
        $view = FormView::of($models, $any, null, true, 200);

        expect(array_column($view->fields, 'name'))->toBe(['match', 'pattern', 'list'])
            ->and($view->values)->toMatchArray(['match' => 'any', 'list' => []]);

        return $view;
    });

    test('are met by the values posted: a field shown by what is chosen changes with it, a field hidden does not', function (FormView $view) {
        expect($view->changes(['match' => 'uuid', 'pattern' => 'Other', 'list' => ['g1', 'a1']]))->toBe(['match' => 'uuid', 'list' => ['g1', 'a1']])
            ->and($view->changes(['match' => 'any', 'pattern' => 'Model', 'list' => ['g1']]))->toBe(['pattern' => 'Model'])
            ->and($view->changes(['match' => 'any', 'pattern' => 'Default']))->toBe([]);
    })->depends('keep in the form a field whose condition is on a field the viewer changes, whatever its value now');

    test('leave out a field whose condition is on what the viewer does not change, when the item does not meet it', function () {
        $form = ['fields' => [
            ['name' => 'kind', 'readOnly' => true],
            ['name' => 'note', 'condition' => ['kind' => ['local']], 'access' => ['edit' => ['manager'], 'level' => 200]],
        ]];

        expect(array_column(FormView::of($form, ['kind' => 'far'], null, true, 200)->fields, 'name'))->toBe([])
            ->and(array_column(FormView::of($form, ['kind' => 'local'], null, true, 200)->fields, 'name'))->toBe(['note']);
    });
});

test('a form saved twice around a condition never sends what it hides: the registration closed, then open again', function () {
    $avatars = (new Contract(contract()))->settingsOf('avatars');
    $none = ['way' => '', 'url' => '', 'path' => '', 'base' => ''];
    $read = ['registration' => 'open', 'registerPage' => $none, 'allowMultipleAvatars' => true, 'reservedNames' => []];
    // A form posts every field it has, the hidden ones with what they hold (a default, a page the browser filled)
    $posted = static fn(string $registration): array => ['registration' => $registration, 'registerPage' => ['way' => 'page', 'url' => 'https://example.org/register'],
        'allowMultipleAvatars' => '1', 'reservedNames' => ''];
    $closing = FormView::of($avatars, $read, null, true, 200)->changes(['registerPage' => $none] + $posted('closed'));
    $closed = ['registration' => 'closed'] + $read;
    $hidden = FormView::of($avatars, $closed, null, true, 200)->changes($posted('closed'));
    $opening = FormView::of($avatars, $closed, null, true, 200)->changes(['registerPage' => $none] + $posted('open'));

    expect($closing)->toBe(['registration' => 'closed'])
        // Closed, the page is hidden: what is posted for it is no change
        ->and($hidden)->toBe([])
        // Open again with the page left empty: only the registration, the page not set stays not set
        ->and($opening)->toBe(['registration' => 'open']);
});

test('a condition on a box is met by the box as a form sends it: checked, or left out', function () {
    $field = ['name' => 'path', 'condition' => ['provide' => [true]]];
    $off = ['name' => 'url', 'condition' => ['provide' => [false]]];

    expect([W4OS\Views\FormView::met($field, ['provide' => '1']), W4OS\Views\FormView::met($field, ['provide' => true]), W4OS\Views\FormView::met($field, ['provide' => '0']), W4OS\Views\FormView::met($field, [])])
        ->toBe([true, true, false, false])
        ->and([W4OS\Views\FormView::met($off, ['provide' => '0']), W4OS\Views\FormView::met($off, []), W4OS\Views\FormView::met($off, ['provide' => 'on'])])
        ->toBe([true, true, false]);
});

describe('a condition on a part of a field', function () {
    test('is met by that part of its value: the way an address is given in (welcomePage.way)', function () {
        $blocks = ['name' => 'splashBlocks', 'condition' => ['welcomePage.way' => ['helpers']]];

        expect(FormView::met($blocks, ['welcomePage' => ['way' => 'helpers', 'path' => 'splash']]))->toBeTrue()
            ->and(FormView::met($blocks, ['welcomePage' => ['way' => 'url', 'url' => 'https://example.org/splash']]))->toBeFalse()
            // An address the grid has none of, a field that is no object, a field that is not there: not met
            ->and(FormView::met($blocks, ['welcomePage' => ['way' => '']]))->toBeFalse()
            ->and(FormView::met($blocks, ['welcomePage' => 'https://example.org/splash']))->toBeFalse()
            ->and(FormView::met($blocks, []))->toBeFalse()
            // A field whose own name has a dot is read first
            ->and(FormView::met(['condition' => ['a.b' => ['x']]], ['a.b' => 'x', 'a' => ['b' => 'y']]))->toBeTrue();
    });

    test('is on a field of the form when the field it is a part of is one: shown or hidden as the form is changed', function () {
        $blocks = ['name' => 'splashBlocks', 'condition' => ['welcomePage.way' => ['helpers']]];

        expect(FormView::live($blocks, ['welcomePage', 'splashBlocks']))->toBeTrue()
            ->and(FormView::live($blocks, ['splashBlocks']))->toBeFalse()
            ->and(FormView::live(['condition' => ['match' => ['uuid']]], ['match']))->toBeTrue();
    });
});
