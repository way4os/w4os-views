<?php

use W4OS\Views\ListDetailView;
use W4OS\Views\ListHtml;
use W4OS\Views\ListView;

/** A list of land for sale as a search shows it: its name, its type, its price, its area and its price per m². */
function land_list(): array
{
    return [
        'type' => 'land',
        'columns' => [
            ['name' => 'name', 'label' => 'column_name', 'type' => 'text', 'sort' => 'name'],
            ['name' => 'kind', 'label' => 'column_type', 'type' => 'text', 'priority' => 3, 'values' => [['value' => 'mainland', 'label' => 'land_mainland']]],
            ['name' => 'price', 'label' => 'column_price', 'type' => 'number', 'sort' => 'price'],
            ['name' => 'area', 'label' => 'column_area', 'type' => 'number'],
            ['name' => 'perMeter', 'label' => 'column_price_m2', 'type' => 'number', 'decimals' => 2],
        ],
        'sort' => ['default' => 'name', 'descending' => '-'],
    ];
}

/** The texts of a page: each key in brackets, its values after it. */
function bracketed(): Closure
{
    return fn (string $key, array $vars = []) => "[$key]".($vars === [] ? '' : ' '.implode(' ', $vars));
}

describe('the HTML of a list', function () {
    $lots = [
        ['uuid' => 'p1', 'name' => 'Sea view', 'kind' => 'mainland', 'price' => 1500, 'area' => 512, 'perMeter' => 2.9296875],
        ['uuid' => 'p2', 'name' => 'Hill <top>', 'kind' => 'island', 'price' => 800, 'area' => 1024, 'perMeter' => 0.78125],
    ];
    $query = ['q' => 'sea', 'category' => 'land', 'rating' => ['general', 'moderate'], 'page' => 2];

    test('is a table of its columns, its numbers with their decimals in the language of the page, its texts escaped', function () use ($lots, $query) {
        $html = ListHtml::table(ListView::of(land_list(), $lots, ['total' => 2], $query), ['t' => bracketed(), 'language' => 'fr']);

        expect($html)->toContain('<table class="w4os-list w4os-list-land">', '<th scope="col" class="w4os-col-number w4os-tier-md">[column_area]</th>', '<th scope="row" class="w4os-col-text">Sea view<div class="w4os-subtitle w4os-folded">')
            ->toContain('<td class="w4os-col-text w4os-tier-xl">[land_mainland]</td>', '<td class="w4os-col-text w4os-tier-xl">island</td>')
            ->toContain(">1\u{202F}500<", '>2,93<', '>0,78<')
            ->toContain('Hill &lt;top&gt;')->not->toContain('<top>')
            // A narrow list: the values of its hidden columns under the name, each until its column shows, after its label
            ->toContain('<div class="w4os-subtitle w4os-folded"><span class="w4os-fold-md">[column_price]: 1'."\u{202F}".'500</span> <span class="w4os-fold-md">[column_area]: 512</span> <span class="w4os-fold-md">[column_price_m2]: 2,93</span> <span class="w4os-fold-xl">[column_type]: [land_mainland]</span></div>')
            ->and(ListHtml::table(ListView::of(land_list(), $lots, [], []), ['t' => bracketed(), 'language' => 'en']))->toContain('>1,500<', '>2.93<');
    });

    test('writes no separator between the parts of a line: a space, the dot is the style, never read out', function () use ($lots) {
        $folded = preg_match('#<div class="w4os-subtitle w4os-folded">.*?</div>#', ListHtml::table(ListView::of(land_list(), $lots, [], []), ['t' => bracketed()]), $found) ? $found[0] : '';
        $css = (string) file_get_contents(dirname(__DIR__, 2).'/assets/css/list.css').file_get_contents(dirname(__DIR__, 2).'/assets/css/views.css');

        expect($folded)->toContain('</span> <span')->not->toMatch('/[·|›»•]|&(middot|raquo|rsaquo|bull);/')
            ->and($css)->toContain('.w4os-folded span + span::before { content: "· "; content: "· " / ""; }', '.w4os-dot::before { content: "· "; content: "· " / ""; }');
    });

    test('says a number with its unit when its column or its field has one: an event of 60 minutes, an area in m²', function () {
        $html = ListHtml::cell(['name' => 'duration', 'type' => 'number', 'unit' => 'min'], ['duration' => 60], ['language' => 'fr']);

        expect($html)->toBe("60\u{00A0}min")
            ->and(ListHtml::cell(['name' => 'area', 'type' => 'number', 'unit' => 'm²'], ['area' => 1024], ['language' => 'en']))->toBe("1,024\u{00A0}m²")
            ->and(ListHtml::cell(['name' => 'area', 'type' => 'number'], ['area' => 1024], ['language' => 'en']))->toBe('1,024');
    });

    test('says a duration in minutes under an hour, in hours from 60, with the units of the catalog', function () {
        $duration = static fn(int $minutes): string => ListHtml::cell(['name' => 'duration', 'type' => 'duration'], ['duration' => $minutes], ['t' => bracketed(), 'language' => 'fr']);

        expect($duration(45))->toBe('[unit_minutes] 45')
            ->and($duration(60))->toBe('[unit_hours] 1')
            ->and($duration(90))->toBe('[unit_hours_minutes] 1 30')
            ->and($duration(125))->toBe('[unit_hours_minutes] 2 05')
            ->and($duration(120))->toBe('[unit_hours] 2');
    });

    test('keeps the line breaks of a text, escaped: a description of several lines', function () {
        $html = ListHtml::cell(['name' => 'description', 'type' => 'text'], ['description' => "hop://grid:8002/Region\nsecondlife://grid:8002/Region\nCome <now>"], []);

        expect($html)->toBe("hop://grid:8002/Region<br />\nsecondlife://grid:8002/Region<br />\nCome &lt;now&gt;");
    });

    test('keeps the whole query of the page in its sorts and its pages (the criteria of a search), back to the first page on a new sort', function () use ($lots, $query) {
        $html = ListHtml::table(ListView::of(land_list(), $lots, ['total' => 120, 'page' => 2, 'perPage' => 50], $query), ['t' => bracketed()]);
        $criteria = 'q=sea&category=land&rating%5B0%5D=general&rating%5B1%5D=moderate';

        expect($html)->toContain('<th scope="col" class="w4os-col-text" aria-sort="ascending"><a href="?sort=-name&amp;'.str_replace('&', '&amp;', $criteria).'">[column_name]<span class="w4os-sort-mark" aria-hidden="true">▲</span></a></th>')
            ->toContain('<a href="?sort=price&amp;'.str_replace('&', '&amp;', $criteria).'">[column_price]</a>')
            ->toContain('<nav class="w4os-pages"><a class="w4os-page-prev" rel="prev" href="?page=1&amp;'.str_replace('&', '&amp;', $criteria).'">[web_search_previous]</a><a class="w4os-page-next" rel="next" href="?page=3&amp;')
            ->and(ListHtml::table(ListView::of(land_list(), $lots, ['total' => 2], []), ['t' => bracketed()]))->not->toContain('w4os-pages');
    });

    test('pages with the name the site gives its pages (a CMS that keeps page for its own), dropped on a new sort', function () use ($lots, $query) {
        $view = ListView::of(land_list(), $lots, ['total' => 120, 'page' => 2, 'perPage' => 50], $query + ['results' => 2], paging: 'results');
        $html = ListHtml::table($view, ['t' => bracketed()]);

        expect($view->paging)->toBe('results')
            ->and($view->clearQuery)->not->toHaveKey('results')
            ->and($html)->toContain('rel="prev" href="?results=1&amp;q=sea', 'rel="next" href="?results=3&amp;q=sea', '<a href="?sort=price&amp;q=sea')
            ->not->toContain('page=', 'sort=price&amp;results')
            ->and(ListView::of(land_list(), $lots, [], [])->paging)->toBe('page');
    });

    test('says there are no rows only when the page asks it (a search done), nothing otherwise', function () {
        $none = ListView::of(land_list(), [], ['total' => 0], []);

        expect(ListHtml::table($none, ['t' => bracketed()]))->toBe('')
            ->and(ListHtml::table($none, ['t' => bracketed(), 'empty' => 'web_search_none']))->toBe('<p class="w4os-list-empty">[web_search_none]</p>');
    });
});

describe('a list with the detail of the item it selects', function () {
    $lots = [['uuid' => 'p1', 'name' => 'Sea view', 'price' => 1500], ['uuid' => 'p2', 'name' => 'Hill', 'price' => 800]];
    $groups = [['label' => 'group_lot', 'fields' => [
        ['name' => 'price', 'label' => 'field_price', 'type' => 'number'],
        ['name' => 'description', 'label' => 'field_description', 'type' => 'text'],
        ['name' => 'when', 'label' => 'field_when', 'type' => 'datetime'],
    ]], ['label' => 'group_members', 'fields' => [
        ['name' => 'members', 'label' => 'field_members', 'type' => 'table', 'columns' => [
            ['name' => 'name', 'label' => 'column_name', 'type' => 'link', 'link' => 'profile'],
            ['name' => 'title', 'label' => 'column_title', 'type' => 'text'],
        ]],
    ]]];
    $item = ['uuid' => 'p2', 'name' => 'Hill', 'price' => 800, 'description' => 'Quiet', 'when' => '2026-11-21T20:00:00Z',
        'members' => [['name' => 'Ada Love', 'title' => 'Owner', 'profile' => '/profile/Ada.Love'], ['name' => 'Bob', 'title' => '']],
        'tpLinks' => ['browser' => [['action' => 'teleport', 'format' => 8, 'link' => 'hop://h:8002/Hill', 'label' => 'Teleport (hop://)'], ['action' => 'copy', 'format' => 1024, 'link' => 'h:8002:Hill', 'label' => 'Copy the address']]]];

    test('selects an item by a parameter of the page, kept with the rest of its query; each row the query that selects it', function () use ($lots, $item, $groups) {
        $view = ListDetailView::of(ListView::of(land_list(), $lots, [], ['q' => 'sea', 'id' => 'p2', 'page' => 2]), $item, $groups);

        expect($view->selected)->toBe('p2')->and($view->param)->toBe('id')->and($view->region)->toBe('w4os-detail')
            ->and($view->select)->toBe(['p1' => ['q' => 'sea', 'id' => 'p1', 'page' => 2], 'p2' => ['q' => 'sea', 'id' => 'p2', 'page' => 2]])
            ->and($view->detail?->name)->toBe('Hill')
            // An item off the page of the list: its detail still there
            ->and(ListDetailView::of(ListView::of(land_list(), [$lots[0]], [], ['id' => 'p2']), $item, $groups)->detail?->id)->toBe('p2')
            ->and(ListDetailView::of(ListView::of(land_list(), $lots, [], []), null)->selected)->toBeNull();
    });

    test('links each row to its detail, without a script too (the anchor of the detail), the selected one marked', function () use ($lots, $item, $groups) {
        $html = ListHtml::listDetail(ListDetailView::of(ListView::of(land_list(), $lots, [], ['q' => 'sea', 'id' => 'p2']), $item, $groups), ['t' => bracketed()]);

        expect($html)->toStartWith('<div class="w4os-list-detail" data-w4os-list-detail data-region="w4os-detail" data-param="id"><div class="w4os-ld has-detail"><div class="w4os-ld-list">')
            ->toContain('<a class="w4os-row-link" href="?q=sea&amp;id=p1#w4os-detail" data-w4os-select="p1" aria-controls="w4os-detail">Sea view</a>')
            ->toContain('<tr id="w4os-detail-row-p2" class="is-selected"><th scope="row" class="w4os-col-text"><a class="w4os-row-link" href="?q=sea&amp;id=p2#w4os-detail" data-w4os-select="p2" aria-controls="w4os-detail" aria-current="true">Hill</a>')
            ->toContain('<section id="w4os-detail" class="w4os-detail" aria-labelledby="w4os-detail-title"><header class="w4os-detail-header"><h2 id="w4os-detail-title" class="w4os-detail-title" tabindex="-1">Hill</h2></header>')
            ->and(substr_count($html, 'aria-controls="w4os-detail" aria-current="true"'))->toBe(1)
            // None selected: its element there, hidden, for the script to fill
            ->and(ListHtml::listDetail(ListDetailView::of(ListView::of(land_list(), $lots, [], []), null), ['t' => bracketed()]))
            ->toContain('<div class="w4os-ld"><div class="w4os-ld-list">', '<section id="w4os-detail" class="w4os-detail" hidden></section>')->not->toContain('aria-current');
    });

    test('ends the detail with a link back to its row, shown only where the detail is below the list', function () use ($lots, $item, $groups) {
        $html = ListHtml::listDetail(ListDetailView::of(ListView::of(land_list(), $lots, [], ['q' => 'sea', 'id' => 'p2']), $item, $groups), ['t' => bracketed()]);
        $css = (string) file_get_contents(dirname(__DIR__, 2).'/assets/'.ListDetailView::ASSETS['css'][0]);
        $js = (string) file_get_contents(dirname(__DIR__, 2).'/assets/'.ListDetailView::ASSETS['js'][0]);

        // Each row a place to go back to; the link the last thing of the detail, a small link as the others (Link, "more")
        expect($html)->toContain('<tr id="w4os-detail-row-p1">', '<tr id="w4os-detail-row-p2" class="is-selected">')
            ->toContain('<p class="w4os-detail-up"><a class="w4os-more" href="#w4os-detail-row-p2">[detail_up]</a></p></section>')
            // An item shown alone has no list to go back to
            ->and(ListHtml::item(W4OS\Views\ItemView::of(land_list(), $item, $groups), ['t' => bracketed()]))->not->toContain('w4os-detail-up')
            // Beside the list (a wide container) it is not shown
            ->and(preg_replace('/\s+/', ' ', $css))->toContain('@container w4os-list-detail (min-width: 48rem) {', '.w4os-detail-up { display: none; }')
            // With the script: the row brought into view, its link focused
            ->and($js)->toContain('.w4os-detail-up a', 'scrollIntoView');
    });

    test('shows a place with its picture in full under its name, its description a text of its own without its label', function () use ($item) {
        $groups = [['label' => 'group_lot', 'fields' => [
            ['name' => 'price', 'label' => 'field_price', 'type' => 'number'],
            ['name' => 'description', 'label' => 'field_description', 'type' => 'text', 'bare' => true],
        ]]];
        $list = ['type' => 'land', 'columns' => [['name' => 'name', 'label' => 'column_name', 'type' => 'text', 'picture' => 'picture', 'default' => 'place']]];
        $view = ListDetailView::of(ListView::of($list, [], [], ['id' => 'p2']), ['picture' => 'aaaa', 'description' => "Quiet\nand green"] + $item, $groups);
        $html = ListHtml::item($view->detail, ['t' => bracketed(), 'language' => 'en', 'picture' => fn (?string $picture, ?string $default, string $name) => '<img src="/'.$picture.'.jpg">']);

        expect($html)->toContain('<header class="w4os-detail-header"><h2 id="w4os-detail-title"', '<div class="w4os-detail-picture"><img src="/aaaa.jpg"></div>')
            ->toContain('<dl class="w4os-fields"><div class="w4os-field w4os-field-number"><dt>[field_price]</dt><dd>800</dd></div></dl><p class="w4os-detail-text">Quiet<br />'."\n".'and green</p>')
            ->not->toContain('[field_description]')
            // The picture once: in full, not in the header too
            ->and(substr_count($html, 'aaaa.jpg'))->toBe(1);
    });

    test('shows no picture of a place without one in its detail: never an empty frame', function () use ($item) {
        $list = ['type' => 'land', 'columns' => [['name' => 'name', 'label' => 'column_name', 'type' => 'text', 'picture' => 'picture', 'default' => 'place']]];
        $view = ListDetailView::of(ListView::of($list, [], [], ['id' => 'p2']), ['picture' => null] + $item, []);
        $html = ListHtml::item($view->detail, ['t' => bracketed(), 'picture' => fn (?string $picture, ?string $default, string $name) => '<img src="/'.($picture ?? 'none').'.jpg">']);

        expect($html)->not->toContain('w4os-detail-picture')->not->toContain('<img');
    });

    test('leaves the pictures out of the rows when the page asks it, the detail keeping its own, its height capped', function () use ($item) {
        $list = ['type' => 'land', 'columns' => [['name' => 'name', 'label' => 'column_name', 'type' => 'text', 'picture' => 'picture', 'default' => 'place']]];
        $rows = [['uuid' => 'p1', 'name' => 'Sea view', 'picture' => 'bbbb'], ['uuid' => 'p2', 'name' => 'Hill', 'picture' => 'aaaa']];
        $picture = fn (?string $picture, ?string $default, string $name) => '<img src="/'.$picture.'.jpg">';
        $view = ListDetailView::of(ListView::of($list, $rows, [], ['id' => 'p2']), ['picture' => 'aaaa'] + $item, []);
        $html = ListHtml::listDetail($view, ['t' => bracketed(), 'picture' => $picture, 'rowPictures' => false]);
        $css = (string) file_get_contents(dirname(__DIR__, 2).'/assets/'.ListDetailView::ASSETS['css'][0]);

        expect($html)->not->toContain('bbbb.jpg')
            ->and(substr_count($html, 'aaaa.jpg'))->toBe(1)
            ->and($html)->toContain('<div class="w4os-detail-picture"><img src="/aaaa.jpg"></div>')
            // By default a row shows its picture, as before
            ->and(ListHtml::listDetail($view, ['t' => bracketed(), 'picture' => $picture]))->toContain('bbbb.jpg')
            ->and($css)->toContain('max-height: 280px;');
    });

    test('shows the picture of a detail whole, never cropped: its height follows its ratio, within its maximum size', function () {
        $css = (string) file_get_contents(dirname(__DIR__, 2).'/assets/'.ListDetailView::ASSETS['css'][0]);
        preg_match_all('/[^{}]*w4os-detail-picture[^{]*\{[^}]*\}/', $css, $rules);
        $rules = implode("\n", $rules[0]);

        expect($rules)->toContain('object-fit: contain;', 'max-width: 100%;', 'max-height: 280px;', 'height: auto;')
            ->not->toContain('cover')
            ->not->toContain('aspect-ratio');
    });

    test('puts its teleport link on the field that names the place (`teleport`), never a second line of its name', function () use ($item) {
        $groups = [['label' => 'group_lot', 'fields' => [
            ['name' => 'price', 'label' => 'field_price', 'type' => 'number'],
            ['name' => 'location', 'label' => 'field_location', 'type' => 'text', 'teleport' => true],
        ]]];
        $view = ListDetailView::of(ListView::of(land_list(), [], [], ['id' => 'p2']), $item + ['location' => 'Hill Top'], $groups);
        $html = ListHtml::item($view->detail, ['t' => bracketed(), 'language' => 'en', 'texts' => ['more' => 'More']]);

        expect($html)->not->toContain('w4os-detail-go')
            ->toContain('<dt>[field_location]</dt><dd><span class="w4os-tp" data-w4os-tp data-client="browser"><a class="w4os-tp-main" href="hop://h:8002/Hill" data-browser="hop://h:8002/Hill">Hill Top')
            ->and(substr_count($html, '>Hill<'))->toBe(1);
    });

    test('shows the detail: its teleport link, its groups as terms and values, a small table of records, its actions', function () use ($lots, $item, $groups) {
        $view = ListDetailView::of(ListView::of(land_list(), $lots, [], ['id' => 'p2']), $item, $groups);
        $html = ListHtml::item($view->detail, ['t' => bracketed(), 'language' => 'en', 'texts' => ['more' => 'More'], 'go' => 'hg_visit_go', 'actions' => fn ($item) => '<button>Buy '.$item->name.'</button>']);

        expect($html)->toContain('<p class="w4os-detail-go"><span class="w4os-tp" data-w4os-tp data-client="browser"><a class="w4os-tp-main" href="hop://h:8002/Hill" data-browser="hop://h:8002/Hill">[hg_visit_go]')
            ->toContain('<h3 class="w4os-detail-group">[group_lot]</h3><dl class="w4os-fields"><div class="w4os-field w4os-field-number"><dt>[field_price]</dt><dd>800</dd></div><div class="w4os-field w4os-field-text"><dt>[field_description]</dt><dd>Quiet</dd></div>')
            ->toContain('<dt>[field_when]</dt><dd><time datetime="2026-11-21T20:00:00+00:00"')
            ->toContain('<table class="w4os-records"><thead><tr><th scope="col" class="w4os-col-link">[column_name]</th><th scope="col" class="w4os-col-text">[column_title]</th></tr></thead><tbody><tr><td class="w4os-col-link"><a href="/profile/Ada.Love">Ada Love</a></td><td class="w4os-col-text">Owner</td></tr><tr><td class="w4os-col-link">Bob</td><td class="w4os-col-text"></td></tr></tbody></table>')
            ->toContain('<div class="w4os-detail-actions"><button>Buy Hill</button></div>');
    });
});

describe('the assets of a list with its detail', function () {
    test('lay it out side by side when wide, below otherwise, without colours of their own', function () {
        $css = (string) file_get_contents(dirname(__DIR__, 2).'/assets/'.ListDetailView::ASSETS['css'][0]);

        expect($css)->toContain('@container w4os-list-detail (min-width: 48rem)', '@container w4os-list (min-width: 36rem) { .w4os-fold-md { display: none; } }', '.w4os-ld.has-detail { grid-template-columns:', 'position: sticky;', '.w4os-detail[hidden] { display: none; }', 'font-variant-numeric: tabular-nums;', '.w4os-list tr.is-selected')
            ->and($css)->not->toMatch('/#[0-9a-f]{3,8}\b|rgba?\(|--pico-|--q2-/i');
    });

    test('have the script: the detail fetched and swapped, its teleport links set up, the history kept, a new tab left alone', function () {
        $js = (string) file_get_contents(dirname(__DIR__, 2).'/assets/'.ListDetailView::ASSETS['js'][0]);
        $tp = (string) file_get_contents(dirname(__DIR__, 2).'/assets/js/tp-link.js');

        expect($js)->toContain('a[data-w4os-select]', 'event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0', 'getElementById(region)', 'replaceWith(next)', 'window.W4OSTeleportLinks?.setup(next)', 'history.pushState', "addEventListener('popstate'", "setAttribute('aria-current', 'true')")
            ->and($tp)->toContain('window.W4OSTeleportLinks = { setup };');
    });

    test('make the whole row the target of a list with its detail, as tabs: no link look, a hover, the selected row marked', function () {
        $css = (string) file_get_contents(dirname(__DIR__, 2).'/assets/'.ListDetailView::ASSETS['css'][0]);

        // Its link stays (the address of the result, Back, a shared link), stretched over the row and plain text
        expect($css)->toContain('.w4os-list-detail .w4os-list tbody tr { position: relative; cursor: pointer; }',
            '.w4os-list-detail .w4os-row-link { color: inherit; text-decoration: none; }',
            '.w4os-list-detail .w4os-row-link::after { content: ""; position: absolute; inset: 0; }',
            '.w4os-list-detail .w4os-list tbody tr:hover', '.w4os-list-detail .w4os-list tbody tr:has(.w4os-row-link:focus-visible)')
            ->and($css)->not->toMatch('/#[0-9a-f]{3,8}\b|rgba?\(/i');
    });

    test('read as tabs in any theme: the table transparent, the selected row tinted with the accent and its bar, a visible hover', function () {
        $css = (string) file_get_contents(dirname(__DIR__, 2).'/assets/'.ListDetailView::ASSETS['css'][0]);

        expect($css)->toContain(
            '.w4os-list-detail .w4os-list, .w4os-list-detail .w4os-list :is(th, td) { background-color: transparent; }',
            '.w4os-list-detail .w4os-list tbody tr:hover { background: color-mix(in srgb, currentColor 10%, transparent); }',
            '.w4os-list-detail .w4os-list tbody tr.is-selected { background: color-mix(in srgb, var(--w4os-accent, currentColor) 22%, transparent); box-shadow: inset 4px 0 0 var(--w4os-accent, currentColor); }',
            '.w4os-ld.has-detail .w4os-detail { border-inline-start: 4px solid var(--w4os-accent, currentColor);',
        )->and($css)->not->toMatch('/#[0-9a-f]{3,8}\b|rgba?\(|--pico-|--q2-/i');
    });

    test('move the selection with the arrows, as a list of tabs: the next or the previous result, its detail shown', function () {
        $js = (string) file_get_contents(dirname(__DIR__, 2).'/assets/'.ListDetailView::ASSETS['js'][0]);

        expect($js)->toContain("event.key === 'ArrowDown'", "event.key === 'ArrowUp'", '.focus()', 'swap(box, next.href, true)');
    });
});
