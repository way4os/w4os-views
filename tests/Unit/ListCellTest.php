<?php

use W4OS\Views\ListHtml;

describe('a cell of a list or of an item', function () {
    // Each key in brackets, its values after it
    $options = ['t' => fn (string $key, array $vars = []) => "[$key]".($vars === [] ? '' : ' '.implode(' ', $vars)), 'language' => 'en'];

    test('says a role or a status by its label, else by the words of the catalog; a role off the levels with its level', function () use ($options) {
        expect(ListHtml::cell(['name' => 'role', 'type' => 'role'], ['role' => 'customer-service'], $options))->toBe('[role_customer_service]')
            ->and(ListHtml::cell(['name' => 'role', 'type' => 'role', 'values' => [['value' => 'god', 'label' => 'role_god_custom']]], ['role' => 'god'], $options))->toBe('[role_god_custom]')
            ->and(ListHtml::cell(['name' => 'role', 'type' => 'role'], ['role' => 'god', 'level' => 210, 'standardLevel' => false], $options))->toBe('[role_god] (210)')
            ->and(ListHtml::cell(['name' => 'role', 'type' => 'role'], ['role' => '', 'level' => 42], $options))->toBe('42')
            ->and(ListHtml::cell(['name' => 'status', 'type' => 'status'], ['status' => 'online'], $options))->toBe('<span class="w4os-status">[status_online]</span>');
    });

    test('counts in the plural of the language, its number said as the others', function () {
        expect(ListHtml::cell(['name' => 'prims', 'type' => 'number', 'count' => 'count_prims'], ['prims' => 2150], ['language' => 'en']))->toBe('2,150 prims')
            ->and(ListHtml::cell(['name' => 'prims', 'type' => 'number', 'count' => 'count_prims'], ['prims' => 1], ['language' => 'en']))->toBe('1 prim')
            // Alone in its column, its header saying what it counts: its number
            ->and(ListHtml::cell(['name' => 'prims', 'type' => 'number', 'count' => 'count_prims'], ['prims' => 2150], ['language' => 'en', 'counted' => false]))->toBe('2,150')
            // A count the engine has no plural for: the site's text, its number in it
            ->and(ListHtml::cell(['name' => 'n', 'type' => 'number', 'count' => 'count_things'], ['n' => 3], ['t' => fn (string $key) => '%d things', 'language' => 'en']))->toBe('3 things');
    });

    test('says an area in the unit of the engine, a size in MB, the dimensions of a region', function () use ($options) {
        expect(ListHtml::cell(['name' => 'area', 'type' => 'area'], ['area' => 65536], $options))->toBe('[unit_km2] 0.07')
            ->and(ListHtml::cell(['name' => 'size', 'type' => 'size'], ['size' => 3 * 1048576 + 524288], $options))->toBe('[unit_mb] 3.5')
            ->and(ListHtml::cell(['name' => 'size', 'type' => 'size'], ['size' => 52428800], $options))->toBe('[unit_mb] 50')
            ->and(ListHtml::cell(['name' => 'size', 'type' => 'dimensions'], ['size' => '512 x 512', 'width' => 512, 'height' => 256], $options))->toBe('[unit_dimensions] 512 256')
            ->and(ListHtml::cell(['name' => 'width', 'type' => 'dimensions'], ['width' => 256], $options))->toBe('[unit_dimensions] 256 256');
    });

    test('shows a usage as a meter in the tone of its thresholds, what it uses of its total', function () use ($options) {
        $usage = ['used' => 'memoryUsed', 'total' => 'memoryTotal', 'warning' => 70, 'critical' => 90, 'unit' => 'unit_mb'];
        $html = ListHtml::cell(['name' => 'memory', 'type' => 'usage', 'usage' => $usage], ['memory' => 75.5, 'memoryUsed' => 755, 'memoryTotal' => 1000], $options);

        expect($html)->toContain('<span class="w4os-usage w4os-tone-warning" title="75.5 %">')
            ->toContain('<meter min="0" max="100" low="70" high="90" optimum="0" value="75.5"></meter>')
            ->toContain('[usage_of] [unit_mb] 755 [unit_mb] 1,000')
            ->and(ListHtml::cell(['name' => 'cpu', 'type' => 'usage'], ['cpu' => 95], $options))->toContain('w4os-tone-danger')->toContain('95 %')
            ->and(ListHtml::cell(['name' => 'cpu', 'type' => 'usage'], ['cpu' => 5], $options))->toContain('w4os-tone-success');
    });

    test('links an email, a hop address by the label of its column', function () use ($options) {
        expect(ListHtml::cell(['name' => 'email', 'type' => 'email'], ['email' => 'ada@example.org'], $options))->toBe('<a href="mailto:ada@example.org">ada@example.org</a>')
            ->and(ListHtml::cell(['name' => 'hop', 'type' => 'hop', 'label' => 'column_teleport'], ['hop' => 'hop://yourgrid.org:8002/Welcome'], $options))->toBe('<a href="hop://yourgrid.org:8002/Welcome" title="hop://yourgrid.org:8002/Welcome">[column_teleport]</a>');
    });

    test('says a database by its parts, never its password; without one what it falls back on', function () use ($options) {
        $column = ['name' => 'database', 'type' => 'connection-string', 'fallback' => 'db_use_robust'];

        expect(ListHtml::cell($column, ['database' => ['host' => 'localhost', 'port' => 3306, 'database' => 'robust', 'user' => 'opensim', 'password' => 'secret']], $options))->toBe('opensim@localhost:3306/robust')
            ->and(ListHtml::cell($column, ['database' => ['host' => '']], $options))->toBe('[db_use_robust]')
            ->and(ListHtml::cell($column + ['description' => ['db_use_robust', 'db_use_robust_help']], ['database' => []], $options))->toBe('[db_use_robust] [db_use_robust_help]');
    });

    test('shows the parts of a group each on its line, the empty ones left out', function () use ($options) {
        $column = ['name' => 'place', 'type' => 'group', 'parts' => [['name' => 'regionName', 'type' => 'text'], ['name' => 'parcel', 'type' => 'text'], ['name' => 'area', 'type' => 'area']]];

        expect(ListHtml::cell($column, ['regionName' => 'Welcome', 'area' => 65536], $options))->toBe('<span class="w4os-group"><span>Welcome</span><span>[unit_km2] 0.07</span></span>')
            ->and(ListHtml::cell($column, [], $options))->toBe('');
    });

    test('shows a picture, a map and an avatar as the site draws them; a tag after a value', function () use ($options) {
        $more = $options + [
            'picture' => fn (?string $picture, ?string $none, string $name) => "<img:$picture:$none:$name>",
            'map' => fn (string $picture) => "<map:$picture>",
            'avatar' => fn (string $uuid) => $uuid === 'u1' ? ['name' => 'Ada Lovelace', 'profileImage' => 'p1', 'profilePage' => 'https://example.org/profile/Ada.Lovelace'] : null,
        ];

        expect(ListHtml::cell(['name' => 'snapshot', 'type' => 'picture', 'default' => 'place'], ['snapshot' => 's1', 'name' => 'Welcome'], $more))->toBe('<img:s1:place:Welcome>')
            ->and(ListHtml::cell(['name' => 'snapshot', 'type' => 'picture', 'default' => 'place'], ['name' => 'Welcome'], $more))->toBe('<img::place:Welcome>')
            ->and(ListHtml::cell(['name' => 'mapImage', 'type' => 'map'], ['mapImage' => 'm1'], $more))->toBe('<map:m1>')
            ->and(ListHtml::cell(['name' => 'owner', 'type' => 'avatar'], ['owner' => 'u1'], $more))->toBe('<span class="w4os-who"><img:p1:person:Ada Lovelace><span><a href="https://example.org/profile/Ada.Lovelace">Ada Lovelace</a></span></span>')
            // An avatar the site does not know: its UUID
            ->and(ListHtml::cell(['name' => 'owner', 'type' => 'avatar'], ['owner' => 'u2'], $more))->toBe('u2')
            ->and(ListHtml::cell(['name' => 'name', 'type' => 'text', 'tag' => 'isModel', 'tagLabel' => 'label_model'], ['name' => 'Ada', 'isModel' => true], $options))->toBe('Ada <span class="w4os-tag">[label_model]</span>')
            ->and(ListHtml::cell(['name' => 'name', 'type' => 'text', 'tag' => 'isModel'], ['name' => 'Ada', 'isModel' => false], $options))->toBe('Ada');
    });

    test('draws a destination as its teleport link, in a cell and under the name of a row, from the links of the item', function () use ($options) {
        $links = ['browser' => [['format' => 8, 'link' => 'hop://yourgrid.org:8002/Welcome', 'label' => 'tp_hop', 'action' => 'teleport']], 'viewer' => [['format' => 2, 'link' => 'secondlife://yourgrid.org:8002/Welcome', 'label' => 'tp_sl', 'action' => 'teleport']]];
        $region = ['name' => 'Welcome', 'uri' => 'yourgrid.org:8002/Welcome', 'teleport' => 'hop://yourgrid.org:8002/Welcome', 'links' => $links];
        $cell = ListHtml::cell(['name' => 'uri', 'type' => 'link', 'link' => 'teleport'], $region, $options);
        $row = new W4OS\Views\RowView('r1', $region, null, [], 'yourgrid.org:8002/Welcome', 'hop://yourgrid.org:8002/Welcome', null, [], []);

        expect($cell)->toContain('data-w4os-tp', 'href="hop://yourgrid.org:8002/Welcome"', 'yourgrid.org:8002/Welcome')
            ->and(ListHtml::subtitle($row, $options))->toContain('data-w4os-tp', 'w4os-tp-main')
            // An item without links: a plain link, as before
            ->and(ListHtml::cell(['name' => 'uri', 'type' => 'link', 'link' => 'teleport'], array_diff_key($region, ['links' => 1]), $options))->toBe('<a href="hop://yourgrid.org:8002/Welcome">yourgrid.org:8002/Welcome</a>');
    });

    test('tells a time as the site does when it says how (its local time, its zone)', function () use ($options) {
        $more = $options + ['time' => fn (mixed $value, string $style, bool $zoned) => "<time:$value:$style:".($zoned ? 'zoned' : 'list').'>', 'dates' => 'long', 'zoned' => true];

        expect(ListHtml::cell(['name' => 'created', 'type' => 'datetime'], ['created' => 1700000000], $more))->toBe('<time:1700000000:long:zoned>')
            ->and(ListHtml::cell(['name' => 'born', 'type' => 'date'], ['born' => 1700000000], $more))->toBe('<time:1700000000:date:zoned>')
            ->and(ListHtml::cell(['name' => 'created', 'type' => 'datetime'], ['created' => 1700000000], $options))->toStartWith('<time datetime="2023-11-14T22:13:20+00:00"');
    });
});
