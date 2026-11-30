<?php

use W4OS\Views\Notice;

describe('a notice of the engine', function () {
    test('of one line is its text, escaped', function () {
        expect(Notice::html('The grid <demo> & its "site" are saved.'))->toBe('The grid &lt;demo&gt; &amp; its &quot;site&quot; are saved.')
            ->and(Notice::html(''))->toBe('');
    });

    test('has each line after the first on a line of its own, a command as code', function () {
        expect(Notice::html("The module gloebit is not enabled.\nsudo opensim module enable gloebit\nOr leave the setting out"))
            ->toBe('The module gloebit is not enabled.<br><code class="w4os-command">sudo opensim module enable gloebit</code><br>Or leave the setting out')
            ->and(Notice::html("Set it by hand.\r\nopensim settings demo grid --set gridName=\"A & B\"\n\n"))
            ->toBe('Set it by hand.<br><code class="w4os-command">opensim settings demo grid --set gridName=&quot;A &amp; B&quot;</code>');
    });

    test('takes for a command a line that starts with the name of one, never its first line nor a step by hand', function () {
        expect(Notice::isCommand('opensim restart demo'))->toBeTrue()
            ->and(Notice::isCommand('kickstart.sh --new'))->toBeTrue()
            ->and(Notice::isCommand('estate link region'))->toBeTrue()
            ->and(Notice::isCommand('Or give the regions in one file'))->toBeFalse()
            ->and(Notice::isCommand('Écrivez-le à la main'))->toBeFalse()
            ->and(Notice::isCommand('{command}'))->toBeFalse()
            ->and(Notice::html("opensim restart is needed.\nRestart it"))->toBe('opensim restart is needed.<br>Restart it');
    });

    test('shown after its first line said elsewhere has every line as a line after the first', function () {
        expect(Notice::html("opensim api-key create <label>\nThen give it to the site", continued: true))
            ->toBe('<code class="w4os-command">opensim api-key create &lt;label&gt;</code><br>Then give it to the site');
    });
});

describe('the notices of every page of an admin', function () {
    test('are read from the answer of the operation the admin names: each its level, its kind, and the notice to say', function () {
        $notice = ['kind' => 'restart', 'level' => 'warning', 'code' => 'grid-info-differs', 'params' => ['settings' => 'gridname', 'restart' => 'opensim restart demo'],
            'detail' => "The grid does not say what its config says: gridname.\nRestart it to apply the config.\nopensim restart demo"];
        $document = ['data' => [['type' => 'notices', 'id' => 'grid-info-differs', 'attributes' => $notice], ['type' => 'notices', 'id' => 'x', 'attributes' => ['code' => 'other', 'level' => 'loud']], ['type' => 'notices', 'id' => 'y']]];

        expect(W4OS\Views\Notice::listed($document))->toBe([
            ['level' => 'warning', 'kind' => 'restart', 'code' => 'grid-info-differs', 'params' => $notice['params'], 'detail' => $notice['detail']],
            // A level that is none: a warning; nothing to say: left out
            ['level' => 'warning', 'kind' => '', 'code' => 'other', 'params' => [], 'detail' => ''],
        ])
            ->and(W4OS\Views\Notice::listed([]))->toBe([])
            // Its command is shown as one
            ->and(W4OS\Views\Notice::html($notice['detail']))->toContain('<code class="w4os-command">opensim restart demo</code>');
    });

    test('are asked where the admin says: an operation of the grid, as a client of the engine takes its path', function () {
        $with = new W4OS\Views\Contract(['x-admin' => ['pages' => [], 'notices' => ['operation' => 'listNotices', 'method' => 'GET', 'path' => '/grids/{grid}/notices']]]);
        $without = new W4OS\Views\Contract(['x-admin' => ['pages' => []]]);

        expect($with->adminOf()['notices'])->toBe(['operation' => 'listNotices', 'method' => 'GET', 'path' => '/notices'])
            ->and($without->adminOf()['notices'])->toBeNull();
    });
});

describe('a notice of a restart', function () {
    $action = ['label' => 'action_restart_now', 'method' => 'POST', 'path' => '/instances/{name}/restart', 'operation' => 'restartInstance',
        'name' => 'demo', 'attributes' => ['simulators' => true, 'robust' => false], 'ask' => 'ask_restart_simulators', 'access' => ['level' => 200, 'self' => false]];
    $document = ['data' => [['type' => 'notices', 'id' => 'restart-simulators', 'attributes' => ['kind' => 'restart', 'level' => 'warning', 'code' => 'restart-simulators',
        'params' => ['settings' => 'x', 'restart' => 'opensim restart demo --simulators'], 'detail' => "simulators need to be restarted…\nopensim restart demo --simulators", 'action' => $action]]]];

    test('keeps the operation that does it, when the engine gives one; none otherwise', function () use ($document, $action) {
        $listed = Notice::listed($document);
        unset($document['data'][0]['attributes']['action']);

        expect($listed[0]['action'])->toBe($action)
            ->and(Notice::listed($document)[0])->not->toHaveKey('action');
    });

    test('is done by its request: the path with the name of the instance, the body the engine says, for who may', function () use ($action) {
        expect(Notice::request($action))->toBe(['method' => 'POST', 'path' => '/instances/demo/restart', 'data' => ['type' => 'operations', 'attributes' => ['simulators' => true, 'robust' => false]]])
            ->and(Notice::allows($action, 200))->toBeTrue()
            ->and(Notice::allows($action, 100))->toBeFalse()
            ->and(Notice::request(['path' => '/x'] + $action))->toBeNull();
    });

    test('is done the way chosen among the ones it offers: when the avatars have left by default, at once when asked', function () use ($action) {
        $choices = [['name' => 'wait', 'label' => 'restart_choice_wait', 'attributes' => ['now' => false], 'default' => true], ['name' => 'now', 'label' => 'restart_choice_now', 'attributes' => ['now' => true]]];
        $offered = ['choices' => $choices] + $action;

        expect(Notice::request($offered, 'now')['data']['attributes'])->toBe(['simulators' => true, 'robust' => false, 'now' => true])
            ->and(Notice::request($offered)['data']['attributes'])->toBe(['simulators' => true, 'robust' => false, 'now' => false])
            // A way it does not offer: its default, never what is posted
            ->and(Notice::request($offered, 'later')['data']['attributes'])->toBe(['simulators' => true, 'robust' => false, 'now' => false])
            ->and(W4OS\Views\ActionView::chosen($action, 'now'))->toBe([])
            ->and(W4OS\Views\ActionView::of(['name' => 'restart', 'ask' => 'ask_restart_instance', 'choices' => $choices])->choices)->toBe($choices);
    });
});

describe('what a change leaves to do', function () {
    test('is said once: a reminder the notices of every page say already (its code) is left to them', function () {
        $reminders = [['code' => 'restart-robust', 'detail' => 'Robust'], ['code' => 'restart-simulators', 'detail' => 'Simulators']];
        $notices = [['level' => 'warning', 'kind' => 'restart', 'code' => 'restart-robust', 'params' => [], 'detail' => 'Robust']];

        expect(Notice::unsaid($reminders, $notices))->toBe([['code' => 'restart-simulators', 'detail' => 'Simulators']])
            ->and(Notice::unsaid($reminders, []))->toBe($reminders);
    });
});
