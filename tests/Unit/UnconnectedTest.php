<?php

use W4OS\Engine\Client\EngineException;
use W4OS\Views\Notice;
use W4OS\Views\Unconnected;

describe('a site not connected to its grid', function () {
    $t = fn (string $key, array $vars = []) => "[$key]".($vars === [] ? '' : '('.implode(',', $vars).')');

    test('says so in one plain line to a visitor; what to set and where to whoever administers it, the command as code', function () use ($t) {
        $admin = Unconnected::text(true, 'user/config/plugins/w4os.yaml', $t);

        expect(Unconnected::text(false, 'anywhere', $t))->toBe('[site_not_connected]')
            ->and($admin)->toBe("[site_not_connected]\n[site_not_connected_where](user/config/plugins/w4os.yaml)\nw4os-site setup --api https://yourgrid.org/api --key <key>")
            ->and(Notice::html($admin))->toContain('<code class="w4os-command">w4os-site setup --api https://yourgrid.org/api --key &lt;key&gt;</code>')
            ->and(Unconnected::is(new EngineException(503, 'no engine', connected: false)))->toBeTrue()
            ->and(Unconnected::is(new EngineException(503, 'down')))->toBeFalse()
            ->and(Unconnected::is(new RuntimeException('x')))->toBeFalse();
    });
});
