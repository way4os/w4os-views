<?php

use W4OS\Views\FormView;

describe('the addresses of a form as the site that shows it reads them', function () {
    $form = ['fields' => [
        ['name' => 'aboutPage', 'type' => 'web-address', 'ways' => ['page' => 'web_address_page', 'url' => 'web_address_url']],
        ['name' => 'helpPage', 'type' => 'web-address', 'ways' => ['helpers' => 'web_address_helpers', 'page' => 'web_address_page', 'url' => 'web_address_url']],
        ['name' => 'searchUrl', 'type' => 'web-address', 'ways' => ['helpers' => 'web_address_helpers', 'url' => 'web_address_url']],
        ['name' => 'gridName', 'type' => 'text'],
    ]];

    test('are pages of the site when they are under its address, whatever site the grid knows', function () use ($form) {
        $values = [
            // The engine knows the site of the grid only: a page of another site is an address to it
            'aboutPage' => ['way' => 'url', 'url' => 'https://staging.example.org/what/'],
            'helpPage' => ['way' => 'page', 'url' => 'https://example.org/help/'],
            'searchUrl' => ['way' => 'url', 'url' => 'https://staging.example.org/search/'],
            'gridName' => 'Example',
        ];

        expect(FormView::onSite($form, $values, 'https://staging.example.org/'))->toBe([
            'aboutPage' => ['way' => 'page', 'url' => 'https://staging.example.org/what/'],
            // Under the site of the grid, not under this one: an address of another server here
            'helpPage' => ['way' => 'url', 'url' => 'https://example.org/help/'],
            // No page among its ways: as it is
            'searchUrl' => ['way' => 'url', 'url' => 'https://staging.example.org/search/'],
            'gridName' => 'Example',
        ]);
    });

    test('compare the host and the path of the site, never the scheme nor the letter case', function () use ($form) {
        $read = fn (string $url, string $site) => FormView::onSite($form, ['aboutPage' => ['way' => 'url', 'url' => $url]], $site)['aboutPage']['way'];

        expect($read('http://Staging.Example.org/what/', 'https://staging.example.org'))->toBe('page')
            ->and($read('https://example.org/blog/what/', 'https://example.org/blog/'))->toBe('page')
            ->and($read('https://example.org/what/', 'https://example.org/blog/'))->toBe('url')
            ->and($read('https://example.org.evil.net/what/', 'https://example.org/'))->toBe('url');
    });

    test('leave the helpers, an address not set and a site not said as they are', function () use ($form) {
        $values = ['helpPage' => ['way' => 'helpers', 'url' => 'https://staging.example.org/helpers/help', 'path' => 'help'], 'aboutPage' => ['way' => '', 'url' => '']];

        expect(FormView::onSite($form, $values, 'https://staging.example.org/'))->toBe($values)
            ->and(FormView::onSite($form, ['aboutPage' => ['way' => 'url', 'url' => 'https://staging.example.org/what/']], ''))->toBe(['aboutPage' => ['way' => 'url', 'url' => 'https://staging.example.org/what/']]);
    });
});
