<?php

namespace W4OS\Views;

/**
 * The HTML of the page of a profile as the engine gives it (`GET /grids/{grid}/avatars/{id}/profile`): its banner, and what a
 * section holds (its fields, or the rows of a list of its own), the same for every site, with the classes of the profile of the
 * helpers (profile-banner, profile-details, profile-post, profile-item): semantic, no colours, no script. Its tabs a link for each
 * section (tabs(), the one open opened()), what section() gives under them:
 *
 *     $open = ProfileHtml::opened($page, $asked);
 *     $html = ProfileHtml::banner($page, $options).ProfileHtml::tabs($page, $open, $here, $options)
 *         .'<section class="profile-section profile-section-'.$open.'">'.ProfileHtml::section($sections[$open], $options).'</section>';
 *
 * Options:
 * - `t` (required): Closure(string $key, list<scalar> $vars = []): string, the text of a key of the catalog;
 * - `language`: the language of the page, for its dates (`en`);
 * - `picture`: Closure(?string $picture, ?string $default, string $name): string, the HTML of a picture at the site's addresses;
 * - `profile`: Closure(string $name): ?string, the address of the profile of another avatar on the site;
 * - `teleport`: Closure(string $link, string $label): string, the HTML of a teleport link (a plain link without it);
 * - `title`: false leaves the name out of the banner, for a page whose site shows it as its title (true by default).
 */
final class ProfileHtml
{
    /**
     * The section open: the one asked when the page has it, else the one the engine opens on (`open`), else the first; '' for a
     * page without sections.
     *
     * @param array<string,mixed> $page the page of the profile
     */
    public static function opened(array $page, string $asked = ''): string
    {
        $names = array_map(fn ($section) => (string) ($section['name'] ?? ''), (array) ($page['sections'] ?? []));
        foreach ([$asked, (string) ($page['open'] ?? '')] as $name) {
            if ($name !== '' && in_array($name, $names, true)) {
                return $name;
            }
        }

        return (string) ($names[0] ?? '');
    }

    /**
     * The tabs of the sections: a link for each one to the profile at $here (`?section=`), the open one current. A section with
     * nothing in it is no tab, unless it is the one open, or the stream its avatar writes in ($writes: the profile of one's own
     * avatar). '' for a page without sections.
     *
     * @param array<string,mixed> $page the page of the profile
     * @param array<string,mixed> $options
     */
    public static function tabs(array $page, string $open, string $here, array $options, bool $writes = false): string
    {
        $tabs = '';
        foreach ((array) ($page['sections'] ?? []) as $section) {
            $name = (string) ($section['name'] ?? '');
            if (! empty($section['empty']) && $name !== $open && ! ($writes && ($section['items'] ?? null) === 'posts')) {
                continue;
            }
            $href = $here.(str_contains($here, '?') ? '&' : '?').http_build_query(['section' => $name]);
            $tabs .= '<li><a href="'.htmlspecialchars($href).'"'.($name === $open ? ' aria-current="page"' : '').'>'
                .htmlspecialchars(self::t($options, (string) ($section['label'] ?? $name))).'</a></li>';
        }

        return $tabs === '' ? '' : '<nav class="w4os-profile-tabs"><ul>'.$tabs.'</ul></nav>';
    }

    /**
     * The banner, over every tab: its picture, its name, its title, the fields with a label (label left, value right), the
     * values that read alone by themselves.
     *
     * @param array<string,mixed> $page the page of the profile
     * @param array<string,mixed> $options
     */
    public static function banner(array $page, array $options): string
    {
        $banner = (array) ($page['banner'] ?? []);
        $name = (string) ($page['name'] ?? '');
        $labelled = '';
        $bare = '';
        foreach ((array) ($banner['fields'] ?? []) as $field) {
            $value = self::value((array) $field, $options);
            if (($field['label'] ?? null) === null) {
                $bare .= '<p class="profile-banner-bare">'.$value.'</p>';
            } else {
                $labelled .= '<dt>'.htmlspecialchars(self::t($options, (string) $field['label'])).'</dt><dd>'.$value.'</dd>';
            }
        }
        $title = trim((string) ($banner['title'] ?? ''));

        return '<header class="profile-banner">'
            .(isset($options['picture']) ? ($options['picture'])($banner['picture'] ?? null, 'person', $name) : '')
            .'<div class="profile-banner-text">'.(($options['title'] ?? true) === false ? '' : '<h1 class="block-title">'.htmlspecialchars($name).'</h1>')
            .($title === '' ? '' : '<p class="profile-meta"><span class="profile-title">'.htmlspecialchars($title).'</span></p>')
            .($labelled === '' ? '' : '<dl class="profile-details profile-banner-details">'.$labelled.'</dl>')
            .$bare.'</div></header>';
    }

    /**
     * What the page says instead of the sections of a profile its avatar did not publish (`published` false), the same on every
     * site.
     *
     * @param array<string,mixed> $options
     */
    public static function unpublished(array $options): string
    {
        return '<p class="profile-private">'.htmlspecialchars(self::t($options, 'profile_private')).'</p>';
    }

    /**
     * What the page says of an avatar that has no page (the engine answers 404: unknown, not active, the account of the
     * services), the same on every site.
     *
     * @param array<string,mixed> $options
     */
    public static function missing(array $options): string
    {
        return '<p class="profile-missing">'.htmlspecialchars(self::t($options, 'profile_not_found')).'</p>';
    }

    /**
     * What a section holds: its fields as a list of labels and values, or the rows of its list (posts, picks, classifieds); that
     * there is none for an empty one.
     *
     * @param array<string,mixed> $section a section of the page
     * @param array<string,mixed> $options
     */
    public static function section(array $section, array $options): string
    {
        $rows = (array) ($section['rows'] ?? []);
        $fields = (array) ($section['fields'] ?? []);
        if (($section['empty'] ?? false) || ($rows === [] && $fields === [])) {
            return '<p class="profile-none">'.htmlspecialchars(self::t($options, 'profile_none')).'</p>';
        }
        if (isset($section['items'])) {
            $kind = (string) $section['items'];

            return $kind === 'posts'
                ? implode('', array_map(fn ($row) => self::post((array) $row, $options), $rows))
                : '<div class="profile-items profile-'.htmlspecialchars($kind).'">'.implode('', array_map(fn ($row) => self::item($kind, (array) $row, $options), $rows)).'</div>';
        }
        $html = '';
        foreach ($fields as $field) {
            $html .= '<dt>'.htmlspecialchars(self::t($options, (string) ($field['label'] ?? ''))).'</dt><dd>'.self::value((array) $field, $options).'</dd>';
        }

        return '<dl class="profile-details">'.$html.'</dl>';
    }

    /**
     * The value of a field, by its type.
     *
     * @param array<string,mixed> $field
     * @param array<string,mixed> $options
     */
    public static function value(array $field, array $options): string
    {
        $value = $field['value'] ?? null;
        $text = fn (mixed $said): string => htmlspecialchars((string) $said);

        return match ((string) ($field['type'] ?? '')) {
            'datetime' => $text(Dates::format((int) $value, (string) ($options['language'] ?? 'en'))),
            'url' => '<a href="'.$text($value).'" rel="nofollow ugc">'.$text($value).'</a>',
            // Another avatar, linked to its profile where the site has one
            'avatar' => isset($options['profile']) && ($url = ($options['profile'])((string) ($field['text'] ?? ''))) !== null
                ? '<a href="'.$text($url).'">'.$text($field['text'] ?? '').'</a>'
                : $text($field['text'] ?? $value),
            'select' => $text(isset($field['text']) ? self::t($options, (string) $field['text']) : $value),
            'checkboxes' => $text(implode(', ', array_map(fn ($name) => self::t($options, (string) (($field['texts'] ?? [])[$name] ?? $name)), (array) $value))),
            'list' => '<ul class="profile-group-list">'.implode('', array_map(
                fn ($item) => '<li>'.$text($item['text'] ?? '').(isset($item['note']) ? ' <small class="profile-group-grid">'.$text($item['note']).'</small>' : '').'</li>',
                (array) $value
            )).'</ul>',
            'picture' => isset($options['picture']) ? ($options['picture'])(is_string($value) ? $value : null, null, '') : '',
            'boolean' => $text(self::t($options, $value ? 'yes' : 'no')),
            default => nl2br($text($value)),
        };
    }

    /** A post of the stream: its date first, then its text, its lines kept and its addresses links. */
    private static function post(array $post, array $options): string
    {
        $created = (int) ($post['created'] ?? 0);
        $html = preg_replace_callback(
            '#\bhttps?://[^\s<>"]+#i',
            fn (array $m) => '<a href="'.$m[0].'" rel="nofollow ugc">'.$m[0].'</a>',
            htmlspecialchars((string) ($post['content'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        );

        return '<article id="profile-post-'.htmlspecialchars((string) ($post['id'] ?? '')).'" class="profile-post">'
            .'<time class="profile-post-date" datetime="'.gmdate('c', $created).'">'.htmlspecialchars(Dates::format($created, (string) ($options['language'] ?? 'en'), 'list')).'</time>'
            .'<p class="profile-post-text">'.nl2br((string) $html).'</p></article>';
    }

    /** A pick or a classified as the viewer shows it: its picture, its name, its description, its place, its end, its teleport. */
    private static function item(string $kind, array $item, array $options): string
    {
        $name = (string) ($item['name'] ?? '');
        $description = trim((string) ($item['description'] ?? ''));
        $place = implode(', ', array_filter([$item['parcel'] ?? null, $item['region'] ?? null]))
            .(($item['region'] ?? null) !== null && is_array($item['position'] ?? null) ? ' ('.implode(', ', $item['position']).')' : '');
        $until = (int) ($item['expires'] ?? 0);
        $teleport = (string) ($item['teleport'] ?? '');
        $label = fn (string $key) => '<span class="profile-item-label">'.htmlspecialchars(self::t($options, $key)).'</span> ';

        return '<article id="profile-'.htmlspecialchars($kind).'-'.htmlspecialchars((string) ($item['id'] ?? '')).'" class="profile-item">'
            .(isset($options['picture']) && ($item['picture'] ?? null) ? ($options['picture'])((string) $item['picture'], null, $name) : '')
            .'<div class="profile-item-text"><h3>'.htmlspecialchars($name).'</h3>'
            .'<p class="profile-item-description">'.($description === '' ? htmlspecialchars(self::t($options, 'profile_no_description')) : nl2br(htmlspecialchars($description))).'</p>'
            .($place === '' ? '' : '<p class="profile-item-place">'.$label('profile_location').htmlspecialchars($place).'</p>')
            .($until > 0 ? '<p class="profile-item-until">'.$label('profile_until').htmlspecialchars(Dates::format($until, (string) ($options['language'] ?? 'en'))).'</p>' : '')
            .($teleport === '' ? '' : '<p>'.(isset($options['teleport'])
                ? ($options['teleport'])($teleport, self::t($options, 'profile_teleport'))
                : '<a class="profile-item-teleport" href="'.htmlspecialchars($teleport).'">'.htmlspecialchars(self::t($options, 'profile_teleport')).'</a>').'</p>')
            .'</div></article>';
    }

    /** The text of a key of the catalog, as the bridge says it. */
    private static function t(array $options, string $key): string
    {
        return (string) ($options['t'])($key, []);
    }
}
