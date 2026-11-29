<?php

use W4OS\Views\HealthReport;

describe('the report of the health of a grid', function () {
    $health = ['level' => 'error', 'errors' => 2, 'warnings' => 2, 'groups' => [
        ['file' => 'Robust.HG.ini', 'title' => '[LoginService]', 'label' => 'health_group_settings', 'params' => ['file' => 'Robust.HG.ini', 'section' => 'LoginService'], 'errors' => 1, 'warnings' => 1, 'rows' => [
            ['label' => 'DestinationGuide', 'name' => 'setting_guide', 'level' => 'slow', 'status' => '200'],
            ['label' => 'SearchURL', 'level' => 'error', 'status' => '404 Not Found'],
            ['label' => 'MessageUrl', 'level' => 'ok', 'status' => '200'],
        ]],
        ['file' => 'PHP', 'title' => '', 'label' => 'health_group_php', 'params' => [], 'errors' => 1, 'warnings' => 1, 'rows' => [
            ['label' => 'intl', 'level' => 'warning', 'status' => ''],
            ['label' => 'imagick JPEG 2000', 'level' => 'error'],
        ]],
        ['file' => 'pages', 'title' => '', 'rows' => [['label' => 'welcome', 'level' => 'ok']]],
    ]];
    $texts = ['health_group_settings' => '{section} settings, {file}', 'health_group_php' => 'PHP', 'admin_health_errors_one' => '%d error', 'admin_health_errors_other' => '%d errors',
        'admin_health_warnings_one' => '%d warning', 'admin_health_warnings_other' => '%d warnings', 'admin_health_none' => 'No problem'];
    $t = fn (string $key, array $vars = []) => isset($texts[$key]) ? vsprintf($texts[$key], $vars) : $key;

    test('counts its errors and its warnings as the engine says them, of all of it and of a group; counted from the rows for an engine that does not', function () use ($health) {
        expect(HealthReport::counts($health))->toBe([2, 2])
            ->and(HealthReport::counts($health['groups'][0]))->toBe([1, 1])
            // No count said: the rows of the group, of the groups of a report; a slow answer is a warning
            ->and(HealthReport::counts($health['groups'][2]))->toBe([0, 0])
            ->and(HealthReport::counts(['rows' => [['level' => 'error'], ['level' => 'slow'], ['level' => 'warning'], ['level' => 'ok']]]))->toBe([1, 2])
            ->and(HealthReport::counts(['groups' => [['rows' => [['level' => 'error']]], ['rows' => [['level' => 'error'], ['level' => 'slow']]]]]))->toBe([2, 1])
            ->and(HealthReport::counts([]))->toBe([0, 0]);
    });

    test('says them in a few words, the plural of each, or that there is none; red with an error, orange with warnings only', function () use ($t) {
        expect(HealthReport::summary(2, 1, $t))->toBe('2 errors, 1 warning')
            ->and(HealthReport::summary(1, 0, $t))->toBe('1 error')
            ->and(HealthReport::summary(0, 3, $t))->toBe('3 warnings')
            ->and(HealthReport::summary(0, 0, $t))->toBe('No problem')
            // The number by type, a text each, for a notice that lists them
            ->and(HealthReport::byType(2, 1, $t))->toBe(['2 errors', '1 warning'])
            ->and(HealthReport::byType(0, 1, $t))->toBe(['1 warning'])
            ->and(HealthReport::byType(0, 0, $t))->toBe([])
            ->and([HealthReport::tone(1, 4), HealthReport::tone(0, 4), HealthReport::tone(0, 0)])->toBe(['failed', 'warning', 'ok']);
    });

    test('says its issues in one sentence for a notice: how many, errors and warnings together, with the link to their page inside it', function () {
        $texts = ['admin_health_issues_one' => '%1$d configuration issue detected, see %2$s.', 'admin_health_issues_other' => '%1$d configuration issues detected, see %2$s.', 'admin_health_link' => 'Diagnostics <page>'];
        $t = fn (string $key, array $vars = []) => isset($texts[$key]) ? vsprintf($texts[$key], $vars) : $key;

        expect(HealthReport::issues(4, 2, $t))->toBe('6 configuration issues detected, see Diagnostics <page>.')
            ->and(HealthReport::issues(1, 0, $t))->toBe('1 configuration issue detected, see Diagnostics <page>.')
            ->and(HealthReport::issues(0, 1, $t))->toBe('1 configuration issue detected, see Diagnostics <page>.')
            // Nothing to say without one
            ->and(HealthReport::issues(0, 0, $t))->toBe('')
            // As HTML: the sentence as text, its link a link, with the class a bridge gives it
            ->and(HealthReport::issuesHtml(4, 2, $t, '/w4os/health?a=1&b=2', 'alert-link'))
            ->toBe('6 configuration issues detected, see <a class="alert-link" href="/w4os/health?a=1&amp;b=2">Diagnostics &lt;page&gt;</a>.')
            ->and(HealthReport::issuesHtml(1, 0, $t, '/health'))->toBe('1 configuration issue detected, see <a href="/health">Diagnostics &lt;page&gt;</a>.')
            ->and(HealthReport::issuesHtml(0, 0, $t, '/health'))->toBe('');
    });

    test('says a line of a cell by one rule, the engine\'s: its text of the catalog with its values, else its text; what it is about before it', function () {
        $texts = ['yes' => 'Oui', 'admin_health_set' => 'Défini', 'health_not_found' => 'Introuvable (%d)', 'health_unset' => 'Non défini'];
        $t = fn (string $key, array $vars = []) => isset($texts[$key]) ? vsprintf($texts[$key], $vars) : $key;

        expect(HealthReport::lineText(['text' => '404 Not Found'], $t))->toBe('404 Not Found')
            ->and(HealthReport::lineText(['text' => '404 Not Found', 'key' => 'health_not_found', 'params' => [404]], $t))->toBe('Introuvable (404)')
            // A text the site has not: the English it came with
            ->and(HealthReport::lineText(['text' => 'as the grid says', 'key' => 'health_unknown_here', 'params' => []], $t))->toBe('as the grid says')
            ->and(HealthReport::lineText(['label' => 'admin_health_set', 'key' => 'yes'], $t))->toBe('Défini: Oui')
            ->and(HealthReport::lineText([], $t))->toBe('');
    });

    test('draws a line and a cell as HTML, the same marks for every bridge: a link, what is written as it is, a mark, what says more', function () use ($t) {
        $say = fn (string $key, array $vars = []) => $key === 'health_unset' ? 'Not <set>' : $t($key, $vars);

        expect(HealthReport::lineHtml(['text' => 'https://example.org/a.b?x=1&y=2', 'url' => 'https://example.org/a?x=1&y=2'], $say))
            ->toBe('<a href="https://example.org/a?x=1&amp;y=2" target="_blank" rel="noopener">https:/<wbr>/<wbr>example.<wbr>org/<wbr>a.<wbr>b?x=1&amp;y=2</a>')
            ->and(HealthReport::lineHtml(['text' => 'DestinationGuide', 'code' => true], $say))->toBe('<code>DestinationGuide</code>')
            // Lines of a file: kept as lines
            ->and(HealthReport::lineHtml(['text' => "[A]\n  b = <c>", 'code' => true], $say))->toBe('<pre class="w4os-health-code"><code>[A]'."\n".'  b = &lt;c&gt;</code></pre>')
            ->and(HealthReport::lineHtml(['text' => 'Web search', 'tag' => true], $say))->toBe('<span class="w4os-health-tag">Web search</span>')
            ->and(HealthReport::lineHtml(['key' => 'health_unset', 'secondary' => true], $say))->toBe('<span class="w4os-health-secondary">Not &lt;set&gt;</span>')
            // A cell: a line each, the marks beside the line before them
            ->and(HealthReport::cellHtml([['text' => 'welcome', 'code' => true], ['text' => 'Web search', 'tag' => true], ['key' => 'health_unset', 'secondary' => true]], $say))
            ->toBe('<div class="w4os-health-line"><code>welcome</code> <span class="w4os-health-tag">Web search</span></div><div class="w4os-health-line"><span class="w4os-health-secondary">Not &lt;set&gt;</span></div>')
            ->and(HealthReport::cellHtml([], $say))->toBe('');
    });

    test('titles a group as the engine names it, its values put in; what the group had for an engine of before or a text the site has not', function () use ($health, $t) {
        expect(HealthReport::title($health['groups'][0], $t))->toBe('LoginService settings, Robust.HG.ini')
            ->and(HealthReport::title($health['groups'][1], $t))->toBe('PHP')
            ->and(HealthReport::title($health['groups'][2], $t))->toBe('pages')
            ->and(HealthReport::title(['file' => 'Robust.ini', 'title' => '[Const]'], $t))->toBe('Robust.ini [Const]')
            ->and(HealthReport::title(['file' => 'x', 'title' => '', 'label' => 'health_group_unknown'], $t))->toBe('x');
    });

    test('lists its first problems, the errors first, then the warnings: what each is, what it answered', function () use ($health) {
        expect(HealthReport::problems($health))->toBe([
            ['label' => 'SearchURL', 'name' => null, 'status' => '404 Not Found', 'level' => 'error'],
            ['label' => 'imagick JPEG 2000', 'name' => null, 'status' => '', 'level' => 'error'],
            ['label' => 'DestinationGuide', 'name' => 'setting_guide', 'status' => '200', 'level' => 'warning'],
            ['label' => 'intl', 'name' => null, 'status' => '', 'level' => 'warning'],
        ])->and(array_column(HealthReport::problems($health, 3), 'label'))->toBe(['SearchURL', 'imagick JPEG 2000', 'DestinationGuide'])
            ->and(HealthReport::problems(['groups' => []]))->toBe([]);
    });
});
