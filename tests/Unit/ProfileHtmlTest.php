<?php

use W4OS\Views\ProfileHtml;

describe('the page of a profile as the engine gives it', function () {
    $texts = ['born' => 'Born', 'role_resident' => 'Resident', 'partner' => 'Partner', 'about' => 'About', 'profile_groups' => 'Groups', 'profile_url' => 'Web page',
        'wants' => 'I want to', 'want_build' => 'Build', 'want_explore' => 'Explore', 'profile_none' => 'None.', 'profile_no_description' => 'No description given.',
        'profile_location' => 'Location', 'profile_until' => 'Until', 'profile_teleport' => 'Teleport'];
    $options = [
        't' => fn (string $key, array $vars = []) => isset($texts[$key]) ? vsprintf($texts[$key], $vars) : $key,
        'language' => 'en',
        'picture' => fn (?string $picture, ?string $default, string $name) => '<img src="/pictures/'.($picture ?? $default).'.jpg" alt="'.htmlspecialchars($name).'">',
        'profile' => fn (string $name) => '/profile/'.str_replace(' ', '.', $name),
        'teleport' => fn (string $link, string $label) => '<a class="tp" href="'.htmlspecialchars($link).'">'.htmlspecialchars($label).'</a>',
    ];
    $page = ['name' => 'Ada <Love>', 'published' => true, 'open' => 'about',
        'banner' => ['picture' => 'aaaa', 'title' => 'Mathematician', 'fields' => [
            ['name' => 'created', 'label' => 'born', 'type' => 'datetime', 'value' => 1_700_000_000],
            ['name' => 'role', 'label' => null, 'type' => 'select', 'value' => 'resident', 'text' => 'role_resident'],
        ]],
        'sections' => []];

    test('draws its banner: its picture, its name, its title, what has a label beside it, what reads alone by itself', function () use ($page, $options) {
        $html = ProfileHtml::banner($page, $options);

        expect($html)->toStartWith('<header class="profile-banner"><img src="/pictures/aaaa.jpg" alt="Ada &lt;Love&gt;">')
            ->and($html)->toContain('<h1 class="block-title">Ada &lt;Love&gt;</h1>', '<span class="profile-title">Mathematician</span>')
            ->and($html)->toMatch('~<dl class="profile-details profile-banner-details"><dt>Born</dt><dd>[^<]*2023[^<]*</dd></dl>~')
            ->and($html)->toContain('<p class="profile-banner-bare">Resident</p>')
            // A profile that is not published: its name alone, the silhouette of a person
            ->and(ProfileHtml::banner(['name' => 'Ada Love', 'published' => false, 'banner' => ['picture' => null, 'title' => '', 'fields' => []]], $options))
            ->toBe('<header class="profile-banner"><img src="/pictures/person.jpg" alt="Ada Love"><div class="profile-banner-text"><h1 class="block-title">Ada Love</h1></div></header>')
            // On a page the site titles by the name itself: no second title
            ->and(ProfileHtml::banner($page, ['title' => false] + $options))->not->toContain('<h1')->toContain('<span class="profile-title">Mathematician</span>');
    });

    test('draws the fields of a section, each by its type: a text with its lines, a link, another avatar, boxes checked, a list', function () use ($options) {
        $html = ProfileHtml::section(['name' => 'about', 'label' => 'about', 'empty' => false, 'fields' => [
            ['name' => 'partner', 'label' => 'partner', 'type' => 'avatar', 'value' => 'u2', 'text' => 'Bob Root'],
            ['name' => 'about', 'label' => 'about', 'type' => 'text', 'value' => "Hello\n<world>"],
            ['name' => 'groups', 'label' => 'profile_groups', 'type' => 'list', 'value' => [['text' => 'Builders'], ['text' => 'Friends', 'note' => 'Other Grid']]],
            ['name' => 'profileUrl', 'label' => 'profile_url', 'type' => 'url', 'value' => 'https://example.org/a?b=1&c=2'],
            ['name' => 'wantsList', 'label' => 'wants', 'type' => 'checkboxes', 'value' => ['build', 'explore'], 'texts' => ['build' => 'want_build', 'explore' => 'want_explore']],
        ]], $options);

        expect($html)->toStartWith('<dl class="profile-details">')
            ->and($html)->toContain('<dt>Partner</dt><dd><a href="/profile/Bob.Root">Bob Root</a></dd>')
            ->and($html)->toContain("<dt>About</dt><dd>Hello<br />\n&lt;world&gt;</dd>")
            ->and($html)->toContain('<dt>Groups</dt><dd><ul class="profile-group-list"><li>Builders</li><li>Friends <small class="profile-group-grid">Other Grid</small></li></ul></dd>')
            ->and($html)->toContain('<dd><a href="https://example.org/a?b=1&amp;c=2" rel="nofollow ugc">https://example.org/a?b=1&amp;c=2</a></dd>')
            ->and($html)->toContain('<dt>I want to</dt><dd>Build, Explore</dd>')
            // Nothing in it: said so
            ->and(ProfileHtml::section(['name' => 'web', 'label' => 'x', 'empty' => true, 'fields' => []], $options))->toBe('<p class="profile-none">None.</p>')
            // A profile that is not public, an avatar that has no page: said the same on every site
            ->and(ProfileHtml::unpublished(['t' => fn (string $key) => ['profile_private' => 'This profile is <not> public.'][$key] ?? $key]))->toBe('<p class="profile-private">This profile is &lt;not&gt; public.</p>')
            ->and(ProfileHtml::missing(['t' => fn (string $key) => ['profile_not_found' => 'This profile does not exist.'][$key] ?? $key]))->toBe('<p class="profile-missing">This profile does not exist.</p>');
    });

    test('draws the rows of a list of its own: the posts of its stream, the newest first as given; its picks and classifieds as the viewer shows them', function () use ($options) {
        $posts = ProfileHtml::section(['name' => 'feed', 'label' => 'x', 'items' => 'posts', 'empty' => false, 'rows' => [
            ['id' => 'p1', 'content' => "See https://example.org/x?a=1&b=2 <b>now</b>\nbye", 'created' => 1_700_000_050],
        ]], $options);
        $picks = ProfileHtml::section(['name' => 'picks', 'label' => 'x', 'items' => 'picks', 'empty' => false, 'rows' => [
            ['id' => 'k1', 'name' => 'My place', 'description' => '', 'parcel' => 'Plaza', 'region' => 'Welcome', 'position' => [1, 2, 3], 'teleport' => 'hop://play.example.org:8002/Welcome/1/2/3', 'picture' => 'bbbb'],
            ['id' => 'k2', 'name' => 'Ad', 'description' => 'Buy', 'parcel' => null, 'region' => null, 'position' => null, 'teleport' => null, 'picture' => null, 'expires' => 1_800_000_000],
        ]], $options);

        expect($posts)->toMatch('~^<article id="profile-post-p1" class="profile-post"><time class="profile-post-date" datetime="2023-11-14T22:14:10\+00:00">[^<]+</time><p class="profile-post-text">See <a href="https://example\.org/x\?a=1&amp;b=2" rel="nofollow ugc">https://example\.org/x\?a=1&amp;b=2</a> &lt;b&gt;now&lt;/b&gt;<br />\nbye</p></article>$~')
            ->and($picks)->toStartWith('<div class="profile-items profile-picks">')
            ->and($picks)->toContain('<article id="profile-picks-k1" class="profile-item"><img src="/pictures/bbbb.jpg" alt="My place">', '<h3>My place</h3>', '<p class="profile-item-description">No description given.</p>')
            ->and($picks)->toContain('<p class="profile-item-place"><span class="profile-item-label">Location</span> Plaza, Welcome (1, 2, 3)</p>', '<p><a class="tp" href="hop://play.example.org:8002/Welcome/1/2/3">Teleport</a></p>')
            // One without a place nor a picture; a classified ends on a date
            ->and($picks)->toMatch('~<article id="profile-picks-k2" class="profile-item"><div class="profile-item-text"><h3>Ad</h3><p class="profile-item-description">Buy</p><p class="profile-item-until"><span class="profile-item-label">Until</span> [^<]*2027[^<]*</p></div></article>~')
            ->and(ProfileHtml::section(['name' => 'picks', 'label' => 'x', 'items' => 'picks', 'empty' => true, 'rows' => []], $options))->toBe('<p class="profile-none">None.</p>');
    });
});

describe('the tabs of a profile', function () {
    $options = ['t' => fn (string $key, array $vars = []) => ['profile_feed' => 'Feed', 'about' => 'About', 'profile_picks' => 'Picks'][$key] ?? $key];
    $page = ['open' => 'about', 'sections' => [
        ['name' => 'feed', 'label' => 'profile_feed', 'items' => 'posts', 'empty' => true],
        ['name' => 'about', 'label' => 'about', 'fields' => []],
        ['name' => 'picks', 'label' => 'profile_picks', 'items' => 'picks', 'empty' => false],
    ]];

    test('opens the section asked, else the one the engine opens on, else the first', function () use ($page) {
        expect(ProfileHtml::opened($page, 'picks'))->toBe('picks')
            ->and(ProfileHtml::opened($page, 'nope'))->toBe('about')
            ->and(ProfileHtml::opened(['sections' => $page['sections']]))->toBe('feed')
            ->and(ProfileHtml::opened(['sections' => []]))->toBe('');
    });

    test('a link for each section, the open one current; an empty one is no tab, unless open or the stream its avatar writes in', function () use ($page, $options) {
        expect(ProfileHtml::tabs($page, 'about', '/profile/Ada.Love', $options))
            ->toBe('<nav class="w4os-profile-tabs"><ul><li><a href="/profile/Ada.Love?section=about" aria-current="page">About</a></li><li><a href="/profile/Ada.Love?section=picks">Picks</a></li></ul></nav>')
            ->and(ProfileHtml::tabs($page, 'about', '/profile/Ada.Love', $options, true))->toContain('<li><a href="/profile/Ada.Love?section=feed">Feed</a></li>')
            ->and(ProfileHtml::tabs($page, 'feed', '/?p=12', $options))->toContain('<a href="/?p=12&amp;section=feed" aria-current="page">Feed</a>')
            ->and(ProfileHtml::tabs(['sections' => []], '', '/x', $options))->toBe('');
    });

    test('its tabs across the whole profile whatever a theme does with a nav; its picks the whole width without a list beside them', function () {
        $css = (string) file_get_contents(dirname(__DIR__, 2).'/assets/css/views.css');

        expect($css)->toContain('.w4os-profile-tabs { display: block; }', 'nav.w4os-profile-tabs > ul { list-style: none; display: flex;', '.w4os-profile-tabs a[aria-current="page"]',
            '.profile-items:has(> .profile-items-list) { grid-template-columns: minmax(8rem, 14rem) minmax(0, 1fr); }', '.profile-item > .profile-item-text:first-child { grid-column: 1 / -1; }')
            ->not->toContain('.profile-items { display: grid; grid-template-columns:');
    });
});
