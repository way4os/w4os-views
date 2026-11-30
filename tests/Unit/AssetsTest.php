<?php

use W4OS\Views\Assets;
use W4OS\Views\TeleportLink;

/** The style of every page for a client, as one text. */
function page_css(string $client): string
{
    return implode("\n", array_map(fn (string $file) => (string) file_get_contents(dirname(__DIR__, 2).'/assets/'.$file), Assets::page($client)['css']));
}

describe('the files of every page', function () {
    test('are every file of the views: none forgotten (a new one is in page(), for a browser or a viewer, or says it is the admin\'s)', function () {
        $root = dirname(__DIR__, 2).'/assets/';
        $files = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
            in_array($file->getExtension(), ['css', 'js'], true) && $files[] = substr((string) $file, strlen($root));
        }
        $loaded = array_merge(...array_values(Assets::page('browser')), ...array_values(Assets::page('viewer')));

        expect(array_values(array_diff($files, $loaded, Assets::ADMIN)))->toBe([])
            // And nothing listed that is not there
            ->and(array_values(array_diff(array_unique($loaded), $files)))->toBe([]);
    });

    test('the teleport links, the lists with the detail of their item (a search\'s results), the common style of the views, then the one of the client alone', function () {
        expect(Assets::page('browser'))->toBe([
            'css' => [...TeleportLink::ASSETS['css'], 'css/list.css', 'css/views.css', 'css/views.web.css'],
            'js' => [...TeleportLink::ASSETS['js'], 'js/list-detail.js'],
        ])->and(Assets::page('viewer')['css'])->toBe([...TeleportLink::ASSETS['css'], 'css/list.css', 'css/views.css', 'css/views.viewer.css']);
    });

    test('a viewer never loads the style of a browser, a browser never the one of a viewer', function () {
        expect(implode(' ', Assets::page('viewer')['css']))->not->toContain('.web.')
            ->and(implode(' ', Assets::page('browser')['css']))->not->toContain('.viewer.')
            ->and(Assets::page('anything else'))->toBe(Assets::page('browser'));
    });

    test('every one of them is in the package', function () {
        foreach ([...Assets::page('browser')['css'], ...Assets::page('viewer')['css'], ...Assets::page('browser')['js']] as $file) {
            expect(dirname(__DIR__, 2).'/assets/'.$file)->toBeFile();
        }
    });
});

describe('the style of what the views draw', function () {
    test('the steps of a newcomer: numbered, the one to do now filled, framed on the web alone', function () {
        expect(page_css('viewer'))->toContain('.w4os-start-steps {', '.w4os-start-step::before { content: counter(w4os-step);', '.w4os-start-step.is-done::before { content: "\2713";')
            ->not->toContain('.w4os-start-step.is-next { border:')
            ->and(page_css('browser'))->toContain('.w4os-start-step.is-next { border: 2px solid var(--w4os-accent, currentColor); }')
            // The number of the step to do now seen without an accent too: on the colour of the text, never on its own colour
            ->and(page_css('browser'))->toContain('.w4os-start-step.is-next::before { background: var(--w4os-accent, CanvasText); border-color: var(--w4os-accent, CanvasText); color: Canvas; }');
    });

    test('the visit from another grid: a callout, its frame on the web alone', function () {
        expect(page_css('viewer'))->toContain('.w4os-callout { margin: 1.5rem 0; }')->not->toMatch('/\\.w4os-callout \\{[^}]*border-inline-start: 4px/')
            ->and(page_css('browser'))->toContain('.w4os-callout { padding: 1rem 1.25rem;');
    });

    test('a profile: its banner, smaller in a viewer, its details, its groups, its picks, its stream', function () {
        expect(page_css('browser'))->toContain('.profile-banner {', '.profile-details {', '.profile-group-list {', '.profile-items {', '.profile-post {')
            ->not->toContain('max-width: 6rem')
            ->and(page_css('viewer'))->toContain('.profile-banner .profile-photo { max-width: 6rem; max-height: 5rem; }');
    });

    test('the report of the diagnostics: its tags, its secondary lines, its files, in the colours of the text', function () {
        expect(page_css('browser'))->toContain('.w4os-health-tag {', '.w4os-health-secondary {', '.w4os-health-code {', '.w4os-usage meter {');
    });

    test('the headers of its tables aligned as their column, on every page, whatever a theme does with th', function () {
        expect(page_css('browser'))->toContain(':is(.w4os-list, .w4os-records, .block-table) th { text-align: start; }', ':is(.w4os-list, .w4os-records) th.w4os-col-number { text-align: end; }');
    });

    test('no colour of its own: the ones of the text, of the page and of the theme', function () {
        expect(page_css('browser').page_css('viewer'))->not->toMatch('/#[0-9a-f]{3,6}\b|rgb\(/i');
    });
});
