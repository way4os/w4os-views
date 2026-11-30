<?php

namespace W4OS\Views;

/**
 * The files every page of a site loads, whatever it shows, under assets/ of this package: the teleport links' (TeleportLink::ASSETS),
 * then the style of what the views draw (the steps of a newcomer, the visit from another grid, a profile, the report of the
 * diagnostics), common, then the one of the client alone: `web` for a browser, `viewer` for a viewer, never the other's.
 *
 *     foreach (Assets::page($client)['css'] as $file) { $site->addCss($viewsUrl.'/assets/'.$file); }
 *
 * The style of a block is its own look alone (its layout, the colours of the text and of the page); a theme dresses it over it.
 */
final class Assets
{
    /**
     * The files of the views only an admin's page loads (its own look), never a public page; none today. Every other file of
     * assets/ is in page(), for a browser or a viewer: a new one left out of both fails AssetsTest.
     */
    public const ADMIN = [];

    /** The style of what the views draw: the common files, then the ones of each client. */
    public const PAGE = [
        'css' => ['css/views.css'],
        'web' => ['css' => ['css/views.web.css']],
        'viewer' => ['css' => ['css/views.viewer.css']],
    ];

    /**
     * The files of a page for a client (`browser` or `viewer`; any other one is a browser).
     *
     * @return array{css: list<string>, js: list<string>}
     */
    public static function page(string $client): array
    {
        $layer = $client === 'viewer' ? 'viewer' : 'web';

        // The teleport links and the lists with the detail of their item (a search's results) can be on any page: theirs always
        return [
            'css' => [...TeleportLink::ASSETS['css'], ...ListDetailView::ASSETS['css'], ...self::PAGE['css'], ...self::PAGE[$layer]['css']],
            'js' => [...TeleportLink::ASSETS['js'], ...ListDetailView::ASSETS['js']],
        ];
    }
}
