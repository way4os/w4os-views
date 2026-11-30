<?php

namespace W4OS\Views;

/**
 * The HTML of a list of the engine (ListView), of an item (ItemView) and of a list with the detail of the item it selects
 * (ListDetailView), the same for every site that shows them: semantic, classes only, no colours (its style: ListDetailView::ASSETS,
 * the site's theme for the rest). An admin keeps its own (the plugin's Tabler templates).
 *
 * Its texts are the keys of the engine's catalog, said by the bridge (`t`). Options:
 * - `t` (required): Closure(string $key, list<scalar> $vars = []): string, the text of a key of the catalog;
 * - `language`: the language of the page, for its dates and numbers (`en`);
 * - `empty`: the key of the text of a list without rows; null shows nothing (a search not asked yet);
 * - `previous`, `next`: the keys of the links to the pages before and after (web_search_previous, web_search_next);
 * - `level`: the level of the title of a detail (`h2`);
 * - `picture`: Closure(?string $picture, ?string $default, string $name): string, the HTML of a picture at the site's addresses;
 * - `actions`: Closure(ItemView $item): string, the HTML of the actions of a detail;
 * - `client`, `pattern`, `texts`: the teleport link of an item that has links (`tpLinks`), as TeleportLink::html() takes them;
 *   `go`: the key of its text (its name without it);
 * - `map`: Closure(string $picture): string, the HTML of the map of a region (the picture closure without it);
 * - `avatar`: Closure(string $uuid): ?array, the avatar of a UUID (`name`, `profileImage`, `profilePage`), null when unknown;
 * - `time`: Closure(mixed $value, string $style, bool $zoned): string, the HTML of a time as the site tells it (its local time);
 * - `dates`: the style of the times of a cell (Dates: `list` by default); `zoned`: whether a time says its zone (a detail);
 * - `counted`: false shows a count as its number alone (a column whose header says what it counts);
 * - `client`: the client of the visitor (browser, viewer), for the teleport link of a destination.
 */
final class ListHtml
{
    /** The width of a list from which a column of each priority shows (1: at every width): the classes list.css hides. */
    private const TIERS = [2 => 'md', 3 => 'xl'];

    /**
     * A list: its table, then its links to the page before and after. Its sorts and its pages keep the whole query of the page (the
     * criteria of a search too). With a ListDetailView, the link of a row selects it.
     *
     * @param array<string,mixed> $options
     */
    public static function table(ListView $view, array $options, ?ListDetailView $detail = null): string
    {
        $t = self::texts($options);
        if ($view->rows === []) {
            $empty = $options['empty'] ?? null;

            return $empty === null || $empty === '' ? '' : '<p class="w4os-list-empty">'.self::e($t((string) $empty)).'</p>';
        }
        $head = '';
        foreach ($view->columns as $column) {
            $label = self::e($t($column->label));
            $sort = $column->sorted ? ' aria-sort="'.($column->descending ? 'descending' : 'ascending').'"' : '';
            $content = $column->sort === null ? $label
                : '<a href="'.self::e(self::href(['sort' => $column->next] + array_diff_key($view->query, ['sort' => 1, $view->paging => 1]))).'">'.$label
                    .($column->sorted ? '<span class="w4os-sort-mark" aria-hidden="true">'.($column->descending ? '▼' : '▲').'</span>' : '').'</a>';
            $head .= '<th scope="col" class="'.self::columnClass($column).'"'.$sort.'>'.$content.'</th>';
        }
        $body = '';
        foreach ($view->rows as $row) {
            $selected = $detail !== null && $detail->selected === $row->id;
            $cells = '';
            foreach ($view->columns as $i => $column) {
                $value = self::cell($column->definition, $row->item, $options);
                if ($i === 0) {
                    $link = $detail !== null ? self::href($detail->select[$row->id] ?? []).'#'.$detail->region : $row->link;
                    $more = $detail === null ? '' : ' data-w4os-select="'.self::e($row->id).'" aria-controls="'.self::e($detail->region).'"'.($selected ? ' aria-current="true"' : '');
                    $value = $link === null ? $value : '<a class="w4os-row-link" href="'.self::e($link).'"'.$more.'>'.$value.'</a>';
                    $row->subtitle === null || $value .= '<div class="w4os-subtitle">'.self::e($row->subtitle).'</div>';
                    $value .= self::folded($view, $row->item, $options);
                }
                $cells .= ($i === 0 ? '<th scope="row"' : '<td').' class="'.self::columnClass($column).'">'.$value.($i === 0 ? '</th>' : '</td>');
            }
            $classes = trim(($selected ? 'is-selected' : '').($row->status === null ? '' : ' w4os-'.$row->status));
            // The row of a list with a detail is a place its detail leads back to
            $body .= '<tr'.($detail === null ? '' : ' id="'.self::e(self::rowId($detail->region, $row->id)).'"').($classes === '' ? '' : ' class="'.self::e($classes).'"').'>'.$cells.'</tr>';
        }
        $type = (string) ($view->list['type'] ?? '');

        return '<div class="w4os-list-wrap"><table class="w4os-list'.($type === '' ? '' : ' w4os-list-'.self::e($type)).'"><thead><tr>'.$head.'</tr></thead><tbody>'.$body.'</tbody></table></div>'
            .self::pages($view, $options);
    }

    /**
     * The links to the page before and after, the query of the page kept; none on a list of one page.
     *
     * @param array<string,mixed> $options
     */
    public static function pages(ListView $view, array $options): string
    {
        if ($view->pages < 2) {
            return '';
        }
        $t = self::texts($options);
        $link = fn (int $page, string $rel, string $key) => '<a class="w4os-page-'.$rel.'" rel="'.$rel.'" href="'.self::e(self::href([$view->paging => $page] + $view->query)).'">'.self::e($t($key)).'</a>';

        return '<nav class="w4os-pages">'
            .($view->page > 1 ? $link($view->page - 1, 'prev', (string) ($options['previous'] ?? 'web_search_previous')) : '<span class="w4os-page-prev"></span>')
            .($view->page < $view->pages ? $link($view->page + 1, 'next', (string) ($options['next'] ?? 'web_search_next')) : '<span class="w4os-page-next"></span>')
            .'</nav>';
    }

    /**
     * An item: its picture and its name, its teleport link when it has links (`tpLinks`: on the value of the field that names the
     * place, `teleport`, else a line of its own), its groups of fields, its actions; as the detail of a list, a last link back to
     * its row ($up, its anchor: `detail_up`), shown where the detail is below the list.
     *
     * @param array<string,mixed> $options
     */
    public static function item(ItemView $item, array $options, string $region = 'w4os-detail', ?string $up = null): string
    {
        $t = self::texts($options);
        $level = in_array($options['level'] ?? 'h2', ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true) ? (string) ($options['level'] ?? 'h2') : 'h2';
        $sub = 'h'.min(6, (int) substr($level, 1) + 1);
        // A place without a picture shows none (never an empty frame); a person the silhouette (Picture)
        $picture = $item->pictured && isset($options['picture']) && $options['picture'] instanceof \Closure && ($item->picture !== null || $item->pictureDefault === 'person')
            ? (string) ($options['picture'])($item->picture, $item->pictureDefault, $item->name) : '';
        // A person in the header beside the name; a place in full under it, as the search of the viewers shows it
        $person = $item->pictureDefault === 'person';
        $html = '<header class="w4os-detail-header">'.($person ? $picture : '').'<'.$level.' id="'.self::e($region).'-title" class="w4os-detail-title" tabindex="-1">'.self::e($item->name).'</'.$level.'></header>'
            .($person || $picture === '' ? '' : '<div class="w4os-detail-picture">'.$picture.'</div>');
        $links = $item->item['tpLinks'] ?? null;
        $links = is_array($links) && $links !== [] ? $links : null;
        $teleport = fn (string $label): string => TeleportLink::html((array) $links, $label, (string) ($options['client'] ?? 'browser'), (array) ($options['texts'] ?? []), (string) ($options['pattern'] ?? ''));
        // Its teleport link on the field that names the place (`teleport`), else a line of its own under its name
        $placed = null;
        foreach ($item->groups as $group) {
            foreach ($group['fields'] as $field) {
                $placed ??= !empty($field['teleport']) && trim((string) Rows::value($item->item, (string) ($field['name'] ?? ''))) !== '' ? (string) $field['name'] : null;
            }
        }
        if ($links !== null && $placed === null) {
            $label = isset($options['go']) && $options['go'] !== '' ? $t((string) $options['go']) : $item->name;
            $html .= '<p class="w4os-detail-go">'.$teleport($label).'</p>';
        }
        foreach ($item->groups as $group) {
            $fields = '';
            // A text that reads without its label (its description): a text of its own after the fields
            $texts = '';
            foreach ($group['fields'] as $field) {
                if (!empty($field['bare']) && ($field['type'] ?? 'text') === 'text') {
                    $text = self::cell($field, $item->item, $options);
                    $text === '' || $texts .= '<p class="w4os-detail-text">'.$text.'</p>';
                    continue;
                }
                $value = $links !== null && ($field['name'] ?? null) === $placed
                    ? $teleport((string) Rows::value($item->item, (string) $field['name']))
                    : self::cell($field, $item->item, $options + ['dates' => 'long']);
                $value === '' || $fields .= '<div class="w4os-field w4os-field-'.self::e((string) ($field['type'] ?? 'text')).'"><dt>'.self::e($t((string) ($field['label'] ?? ''))).'</dt><dd>'.$value.'</dd></div>';
            }
            if ($fields !== '' || $texts !== '') {
                $html .= (count($item->groups) > 1 && $group['label'] !== '' ? '<'.$sub.' class="w4os-detail-group">'.self::e($t($group['label'])).'</'.$sub.'>' : '')
                    .($fields === '' ? '' : '<dl class="w4os-fields">'.$fields.'</dl>').$texts;
            }
        }
        if (isset($options['actions']) && $options['actions'] instanceof \Closure) {
            $actions = (string) ($options['actions'])($item);
            $actions === '' || $html .= '<div class="w4os-detail-actions">'.$actions.'</div>';
        }
        // Under a list (a narrow screen), the way back to the row it was opened from, a small link as the others
        $up === null || $html .= '<p class="w4os-detail-up">'.Link::html($up, $t('detail_up'), 'more').'</p>';

        return $html;
    }

    /** The id of a row of a list with a detail: where the detail of that row leads back to. */
    private static function rowId(string $region, string $id): string
    {
        return $region.'-row-'.$id;
    }

    /**
     * A list and the detail of the item it selects, beside it on a wide screen, below it otherwise; the element of the detail there
     * even when none is selected (hidden), for the script to fill.
     *
     * @param array<string,mixed> $options
     */
    public static function listDetail(ListDetailView $view, array $options): string
    {
        $region = self::e($view->region);
        $detail = $view->detail === null
            ? '<section id="'.$region.'" class="w4os-detail" hidden></section>'
            : '<section id="'.$region.'" class="w4os-detail" aria-labelledby="'.$region.'-title">'.self::item($view->detail, $options, $view->region, '#'.self::rowId($view->region, $view->detail->id)).'</section>';

        return '<div class="w4os-list-detail" data-w4os-list-detail data-region="'.$region.'" data-param="'.self::e($view->param).'">'
            // The rows without their pictures when the page asks it (a search: the name and the time, the picture in the detail)
            .'<div class="w4os-ld'.($view->detail === null ? '' : ' has-detail').'"><div class="w4os-ld-list">'.self::table($view->list, ($options['rowPictures'] ?? true) === false ? array_diff_key($options, ['picture' => 1]) : $options, $view).'</div>'.$detail.'</div></div>';
    }

    /**
     * A value of a row or of an item, as its column or its field says: its labels (`values`), a count, a number (`decimals`, `unit`), a
     * duration (minutes), a text with its line breaks, a date,
     * a link (`link`: the attribute that gives its address), a small table of records (`table`: its `columns`), a mark; else its text.
     *
     * @param array<string,mixed> $column
     * @param array<string,mixed> $item
     * @param array<string,mixed> $options
     */
    public static function cell(array $column, array $item, array $options): string
    {
        $t = self::texts($options);
        $language = (string) ($options['language'] ?? 'en');
        $type = (string) ($column['type'] ?? 'text');
        $value = Rows::value($item, (string) ($column['name'] ?? ''));
        $empty = $value === null || $value === '' || $value === [];
        $html = match (true) {
            // A group shows its parts, a role its level, a database what it falls back on, a picture the one of nothing: even empty
            $type === 'group' => self::group((array) ($column['parts'] ?? []), $item, $options),
            $type === 'role' => self::role($column, $value, $item, $t),
            $type === 'connection-string' => self::database($column, $value, $t),
            $type === 'picture' && isset($options['picture']) && $options['picture'] instanceof \Closure => ($options['picture'])(is_scalar($value) && $value !== '' ? (string) $value : null, isset($column['default']) ? (string) $column['default'] : null, (string) ($item['name'] ?? '')),
            $type === 'dimensions' && (isset($item['width']) || is_numeric($value)) => self::e($t('unit_dimensions', [self::number($item['width'] ?? $value, $language, 0), self::number($item['height'] ?? $item['width'] ?? $value, $language, 0)])),
            $empty => '',
            $type === 'table' => self::records((array) $value, (array) ($column['columns'] ?? []), $options),
            isset($column['count']) && is_numeric($value) => self::e(($options['counted'] ?? true) ? self::counted((string) $column['count'], (int) $value, $language, $t) : self::number($value, $language, 0)),
            // With its unit when it has one (60 min, 1,024 m²), not cut from it
            $type === 'number' && is_numeric($value) => self::e(self::number($value, $language, (int) ($column['decimals'] ?? 0)).(isset($column['unit']) && $column['unit'] !== '' ? "\u{00A0}".$column['unit'] : '')),
            $type === 'duration' && is_numeric($value) => self::e(self::duration((int) $value, $t)),
            $type === 'area' && is_numeric($value) => self::e(self::area((float) $value, $language, $t)),
            $type === 'size' && is_numeric($value) => self::e($t('unit_mb', [self::upTo((float) $value / 1048576, $language, (float) $value < 10 * 1048576 ? 1 : 0)])),
            $type === 'usage' && is_numeric($value) => self::usage($column, (float) $value, $item, $language, $t),
            $type === 'status' => '<span class="w4os-status">'.self::e(self::word($column, $value, 'status_'.(is_scalar($value) ? (string) $value : ''), $t)).'</span>',
            $type === 'email' && is_string($value) => '<a href="mailto:'.self::e($value).'">'.self::e($value).'</a>',
            $type === 'hop' && is_string($value) => '<a href="'.self::e($value).'" title="'.self::e($value).'">'.self::e($t((string) ($column['label'] ?? ''))).'</a>',
            $type === 'map' && is_string($value) => isset($options['map']) && $options['map'] instanceof \Closure ? ($options['map'])($value)
                : (isset($options['picture']) && $options['picture'] instanceof \Closure ? ($options['picture'])($value, null, (string) ($item['name'] ?? '')) : ''),
            $type === 'avatar' && is_string($value) => self::avatar($value, $options),
            // A text of several lines keeps them (a description: its addresses, its paragraphs)
            $type === 'text' && is_string($value) && !isset($column['values']) => nl2br(self::e($value)),
            // A date: its column's format (`short`: an event's time), else the style the page asks for its dates
            in_array($type, ['date', 'datetime'], true) && isset($options['time']) && $options['time'] instanceof \Closure => ($options['time'])($value, $type === 'date' ? 'date' : (string) ($column['format'] ?? $options['dates'] ?? 'list'), (bool) ($options['zoned'] ?? false)),
            in_array($type, ['date', 'datetime'], true) => '<time datetime="'.self::e(self::iso($value)).'" title="'.self::e(Dates::format(is_scalar($value) ? $value : null, $language, 'full')).'">'
                .self::e(Dates::format(is_scalar($value) ? $value : null, $language, $type === 'date' ? 'date' : (string) ($column['format'] ?? $options['dates'] ?? 'list'))).'</time>',
            $type === 'boolean' => $value ? '✓' : '',
            default => self::labeled($column, $value, $t),
        };
        if ($html !== '' && $type === 'link' && isset($column['link']) && is_string($url = $item[$column['link']] ?? null) && $url !== '') {
            // A destination (its teleport, and the links of the item for both clients): its teleport link, the same everywhere
            $html = $column['link'] === 'teleport' && self::linked($item) ? self::teleport($item, strip_tags($html), $options) : '<a href="'.self::e($url).'">'.$html.'</a>';
        }
        if ($html !== '' && isset($column['tag']) && !empty($item[$column['tag']])) {
            $html .= ' <span class="w4os-tag">'.self::e($t((string) ($column['tagLabel'] ?? $column['tag']))).'</span>';
        }
        if (isset($column['picture'], $options['picture']) && $options['picture'] instanceof \Closure) {
            $picture = $item[$column['picture']] ?? null;
            $html = '<span class="w4os-who">'.($options['picture'])(is_scalar($picture) && $picture !== '' ? (string) $picture : null, isset($column['default']) ? (string) $column['default'] : null, (string) ($item['name'] ?? '')).'<span>'.$html.'</span></span>';
        }

        return $html;
    }

    /**
     * The line under the name of a row (RowView: its subtitle, linked): a destination as its teleport link (the item has links for
     * both clients, the link is its teleport), else a link, else its text; nothing without one.
     *
     * @param array<string,mixed> $options as cell() takes them (`client`, `t`)
     */
    public static function subtitle(RowView $row, array $options): string
    {
        if ($row->subtitle === null || $row->subtitle === '') {
            return '';
        }
        if ($row->subtitleLink !== null && $row->subtitleLink === ($row->item['teleport'] ?? null) && self::linked($row->item)) {
            return self::teleport($row->item, $row->subtitle, $options);
        }

        return $row->subtitleLink === null ? self::e($row->subtitle) : '<a href="'.self::e($row->subtitleLink).'">'.self::e($row->subtitle).'</a>';
    }

    /** Whether an item gives its links for both clients (a region, a parcel: `links`), as a teleport link is drawn from. */
    private static function linked(array $item): bool
    {
        return is_array($item['links'] ?? null) && array_filter((array) $item['links'], 'is_array') !== [];
    }

    /** The teleport link of an item (TeleportLink::of(): its links, its address), its text the one given. */
    private static function teleport(array $item, string $label, array $options): string
    {
        $place = (array) $item['links'] + ['tpUri' => (string) ($item['uri'] ?? '')];

        return TeleportLink::of($place, (string) ($item['uri'] ?? ''), $label, (string) ($options['client'] ?? 'browser'), self::texts($options));
    }

    /** The parts of a group (the place of an event: its region, its parcel), each on its line, the empty ones left out. */
    private static function group(array $parts, array $item, array $options): string
    {
        $shown = '';
        foreach ($parts as $part) {
            is_array($part) && trim($text = self::cell($part, $item, $options)) !== '' && $shown .= '<span>'.$text.'</span>';
        }

        return $shown === '' ? '' : '<span class="w4os-group">'.$shown.'</span>';
    }

    /** A role by its label, else the words of the catalog for it; its level when it is none of the levels, or when it has no name. */
    private static function role(array $column, mixed $value, array $item, \Closure $t): string
    {
        $level = isset($item['level']) && is_scalar($item['level']) ? (string) $item['level'] : '';
        if (!is_string($value) || $value === '') {
            return self::e($level);
        }

        return self::e(self::word($column, $value, 'role_'.str_replace('-', '_', $value), $t).(($item['standardLevel'] ?? true) === false && $level !== '' ? " ($level)" : ''));
    }

    /** A value by the label its column has for it, else by the key of the catalog given. */
    private static function word(array $column, mixed $value, string $key, \Closure $t): string
    {
        foreach ((array) ($column['values'] ?? []) as $known) {
            if (is_array($known) && isset($known['value'], $known['label']) && (string) $known['value'] === (string) $value) {
                return $t((string) $known['label']);
            }
        }

        return $t($key);
    }

    /** A database by its parts (user@host:port/database), never its password; without a host what it falls back on. */
    private static function database(array $column, mixed $value, \Closure $t): string
    {
        if (is_array($value) && (string) ($value['host'] ?? '') !== '') {
            return self::e(((string) ($value['user'] ?? '') !== '' ? $value['user'].'@' : '').$value['host'].((string) ($value['port'] ?? '') !== '' ? ':'.$value['port'] : '').((string) ($value['database'] ?? '') !== '' ? '/'.$value['database'] : ''));
        }
        if (!isset($column['fallback'])) {
            return '';
        }
        $said = $column['description'] ?? $column['fallback'];

        return self::e(implode(' ', array_map(fn ($key) => $t((string) $key), is_array($said) ? $said : [$said])));
    }

    /** A usage in percent as a meter, in the tone of its thresholds (`warning`, `critical`), what it uses of its total when it has them. */
    private static function usage(array $column, float $value, array $item, string $language, \Closure $t): string
    {
        $usage = (array) ($column['usage'] ?? []);
        $warning = (float) ($usage['warning'] ?? 70);
        $critical = (float) ($usage['critical'] ?? 90);
        $tone = $value >= $critical ? 'danger' : ($value >= $warning ? 'warning' : 'success');
        $used = isset($usage['used']) ? $item[$usage['used']] ?? null : null;
        $total = isset($usage['total']) ? $item[$usage['total']] ?? null : null;
        $unit = (string) ($usage['unit'] ?? 'unit_mb');
        $percent = self::upTo($value, $language, 1).' %';
        $text = is_numeric($used) && is_numeric($total) ? $t('usage_of', [$t($unit, [self::number($used, $language, 0)]), $t($unit, [self::number($total, $language, 0)])]) : $percent;
        $e = fn (float $n) => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');

        return '<span class="w4os-usage w4os-tone-'.$tone.'" title="'.self::e($percent).'"><meter min="0" max="100" low="'.$e($warning).'" high="'.$e($critical).'" optimum="0" value="'.$e($value).'"></meter>'
            .'<span class="w4os-usage-text">'.self::e($text).'</span></span>';
    }

    /** An avatar by its name, with its picture and a link to its profile, as the site knows it (`avatar`); its UUID otherwise. */
    private static function avatar(string $uuid, array $options): string
    {
        $avatar = isset($options['avatar']) && $options['avatar'] instanceof \Closure ? ($options['avatar'])($uuid) : null;
        if (!is_array($avatar) || (string) ($avatar['name'] ?? '') === '') {
            return self::e($uuid);
        }
        $name = self::e((string) $avatar['name']);
        $page = (string) ($avatar['profilePage'] ?? '');
        $picture = isset($options['picture']) && $options['picture'] instanceof \Closure ? ($options['picture'])(is_scalar($avatar['profileImage'] ?? null) && $avatar['profileImage'] !== '' ? (string) $avatar['profileImage'] : null, 'person', (string) $avatar['name']) : '';

        return '<span class="w4os-who">'.$picture.'<span>'.($page === '' ? $name : '<a href="'.self::e($page).'">'.$name.'</a>').'</span></span>';
    }

    /** A text that counts, in the plural of the language when the engine has one (%d prims), its number said as the others (2,150 prims). */
    private static function counted(string $key, int $n, string $language, \Closure $t): string
    {
        $text = class_exists(\W4OS\Engine\I18n\Catalog::class) && isset(\W4OS\Engine\I18n\Catalog::SINGULARS[$key]) ? \W4OS\Engine\I18n\Catalog::plural($language, $key, $n) : $t($key);

        return str_contains($text, '%d') ? sprintf(str_replace('%d', '%s', $text), self::number($n, $language, 0)) : $t($key, [self::number($n, $language, 0)]);
    }

    /** An area (m²) in the unit the engine says it in (km²), else in m². */
    private static function area(float $m2, string $language, \Closure $t): string
    {
        if (!class_exists(\W4OS\Engine\Text\Units::class)) {
            return self::number($m2, $language, 0)."\u{00A0}m²";
        }
        [$value, $unit, $decimals] = \W4OS\Engine\Text\Units::area($m2);

        return $t($unit, [self::upTo($value, $language, $decimals)]);
    }

    /** A number in the language of the page with at most these decimals (95, 75.5). */
    private static function upTo(float $value, string $language, int $decimals): string
    {
        $format = new \NumberFormatter(str_replace('-', '_', $language), \NumberFormatter::DECIMAL);
        $format->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, max(0, $decimals));

        return (string) $format->format($value);
    }

    /**
     * A small table of records in a field (the members of a group): its columns as a list's, a link of its first column too.
     *
     * @param list<mixed> $records
     * @param list<array<string,mixed>> $columns
     * @param array<string,mixed> $options
     */
    private static function records(array $records, array $columns, array $options): string
    {
        $t = self::texts($options);
        $records = array_values(array_filter($records, 'is_array'));
        if ($records === [] || $columns === []) {
            return '';
        }
        $head = implode('', array_map(fn (array $column) => '<th scope="col" class="w4os-col-'.self::e((string) ($column['type'] ?? 'text')).'">'.self::e($t((string) ($column['label'] ?? ''))).'</th>', $columns));
        $rows = '';
        foreach ($records as $record) {
            $cells = '';
            foreach ($columns as $column) {
                $cells .= '<td class="w4os-col-'.self::e((string) ($column['type'] ?? 'text')).'">'.self::cell($column, $record, $options).'</td>';
            }
            $rows .= '<tr>'.$cells.'</tr>';
        }

        return '<table class="w4os-records"><thead><tr>'.$head.'</tr></thead><tbody>'.$rows.'</tbody></table>';
    }

    /** A value or a list of them, each with its label when the column names it (`values`), separated by commas. */
    private static function labeled(array $column, mixed $value, \Closure $t): string
    {
        $labels = [];
        foreach ((array) ($column['values'] ?? []) as $known) {
            is_array($known) && isset($known['value'], $known['label']) && $labels[(string) $known['value']] = (string) $known['label'];
        }
        $texts = [];
        foreach (is_array($value) ? $value : [$value] as $one) {
            is_scalar($one) && $texts[] = isset($labels[(string) $one]) ? $t($labels[(string) $one]) : (string) $one;
        }

        return self::e(implode(', ', $texts));
    }

    /**
     * The values of the columns a narrow list hides, in a line under the name, each until its column shows (the ones shown first
     * first); a value that does not say what it is after the label of its column.
     *
     * @param array<string,mixed> $item
     * @param array<string,mixed> $options
     */
    private static function folded(ListView $view, array $item, array $options): string
    {
        $t = self::texts($options);
        $parts = [];
        foreach ($view->secondary as $column) {
            $value = strip_tags(self::cell($column->definition, $item, $options));
            if (trim($value) !== '') {
                $parts[] = '<span class="w4os-fold-'.(self::TIERS[$column->priority] ?? 'xxl').'">'.($column->bare ? $value : self::e($t($column->label)).': '.$value).'</span>';
            }
        }

        // Apart by a space; the dot between them is the stylesheet's (list.css), so they read apart without it
        return $parts === [] ? '' : '<div class="w4os-subtitle w4os-folded">'.implode(' ', $parts).'</div>';
    }

    /** The classes of a column: its type, and the width from which it shows. */
    private static function columnClass(ColumnView $column): string
    {
        return 'w4os-col-'.self::e($column->type).($column->primary ? '' : ' w4os-tier-'.(self::TIERS[$column->priority] ?? 'xxl'));
    }

    /** A duration in minutes, in the units of the catalog: minutes under an hour (45 min), hours from 60 (1 h, 1 h 30). */
    private static function duration(int $minutes, \Closure $t): string
    {
        if ($minutes < 60) {
            return $t('unit_minutes', [(string) $minutes]);
        }
        $rest = $minutes % 60;

        return $rest === 0 ? $t('unit_hours', [(string) intdiv($minutes, 60)]) : $t('unit_hours_minutes', [(string) intdiv($minutes, 60), sprintf('%02d', $rest)]);
    }

    /** A number in the language of the page, with its decimals. */
    private static function number(mixed $value, string $language, int $decimals): string
    {
        $format = new \NumberFormatter(str_replace('-', '_', $language), \NumberFormatter::DECIMAL);
        $format->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, max(0, $decimals));
        $format->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, max(0, $decimals));

        return (string) $format->format((float) $value);
    }

    /** A date as a machine reads it (the attribute of a time). */
    private static function iso(mixed $value): string
    {
        try {
            return is_numeric($value) ? gmdate('c', (int) $value) : (new \DateTimeImmutable((string) $value))->format('c');
        } catch (\Exception) {
            return '';
        }
    }

    /** The address of the page with a query. @param array<string,mixed> $query */
    private static function href(array $query): string
    {
        return '?'.http_build_query($query);
    }

    /** @param array<string,mixed> $options */
    private static function texts(array $options): \Closure
    {
        $t = $options['t'] ?? null;

        return $t instanceof \Closure ? $t : fn (string $key, array $vars = []) => $key;
    }

    private static function e(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
