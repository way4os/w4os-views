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
