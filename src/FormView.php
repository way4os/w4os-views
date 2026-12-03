<?php

namespace W4OS\Views;

/**
 * The form of an item of the engine for a viewer, from its description (Contract::itemOf()): who the viewer is to it (its roles:
 * manager of the grid, self when the item is its avatar, owner), its groups with the fields the viewer sees (their condition and
 * access), the fields it changes and their values, the ones it may not change (`locked`), and what a posted form changes. Each
 * bridge draws its own inputs from the fields.
 */
final readonly class FormView
{
    /**
     * @param list<string> $roles
     * @param list<array<string,mixed>> $groups each group with the fields the viewer sees (`fields`)
     * @param list<array<string,mixed>> $fields the fields the viewer sees and changes, in their order
     * @param list<string> $locked the names of the fields the viewer may not change
     * @param array<string,mixed> $values the id of the item and the values of the fields the viewer changes
     * @param array<string,mixed> $form the description of the item
     * @param array<string,mixed> $item
     * @param list<array<string,mixed>> $shown the fields the viewer sees and no one changes here (`readOnly`: what the options of the grid set)
     */
    public function __construct(
        public array $roles,
        public array $groups,
        public array $fields,
        public array $locked,
        public bool $changeable,
        public array $values,
        public array $form,
        public array $item,
        public int $level,
        public array $shown = [],
    ) {}

    /**
     * The form of an item for a viewer.
     *
     * @param array<string,mixed> $form the item's description (Contract::itemOf())
     * @param array<string,mixed> $item
     * @param ?string $self the UUID of the avatar of the viewer
     * @param bool $manager whether the viewer manages the grid
     * @param int $level the user level of the viewer
     */
    public static function of(array $form, array $item, ?string $self, bool $manager, int $level = 0): self
    {
        $form += ['groups' => [], 'fields' => []];
        $roles = self::roles($item, $self, $manager);
        $groups = [];
        foreach ($form['groups'] as $group) {
            $fields = array_values(array_filter($form['fields'], fn ($field) => ($field['group'] ?? null) === $group['name'] && self::visible($field, $item, $roles)));
            $fields === [] || $groups[] = $group + ['fields' => $fields];
        }
        // A field whose condition is on the fields the viewer changes is in the form whatever their values now: what is chosen shows it;
        // so is one whose condition is also on what the options set (shown with them), when the item meets that part now (Provide,
        // and the module of the economy)
        $editable = array_column(array_filter($form['fields'], fn ($field) => self::editable($field, $roles, $level)), 'name');
        $fixed = array_column(array_filter($form['fields'], fn ($field) => ! empty($field['readOnly'])), 'name');
        $reachable = fn (array $field) => self::live($field, $editable) || (self::live($field, [...$editable, ...$fixed])
            && array_intersect(self::on($field), $editable) !== []
            && self::met(['condition' => array_filter((array) $field['condition'], fn ($attribute) => in_array(self::fieldOf((string) $attribute), $fixed, true), ARRAY_FILTER_USE_KEY)], $item));
        $changed = array_values(array_filter($form['fields'], fn ($field) => self::editable($field, $roles, $level)
            && (self::visible($field, $item, $roles) || ($reachable($field) && self::visible(['condition' => []] + $field, $item, $roles)))));
        $values = ['id' => Rows::id($item)];
        foreach ($form['fields'] as $field) {
            if (self::editable($field, $roles, $level) && ($field['type'] ?? '') !== 'secret' && empty($field['writeOnly'])) {
                $value = $item[$field['name']] ?? null;
                $values[$field['name']] = match ($field['type'] ?? '') {
                    'boolean' => (bool) $value,
                    'checkboxes' => self::checked($value ?? []),
                    // Its default (a database the grid has without it): no value of its own
                    'connection-string' => self::parts($field, $value) + (isset($field['fallback']) ? ['useDefault' => $value === null] : []),
                    // The address of a page the grid has none of: the way the field offers for it, chosen in the form
                    'web-address' => self::offered($field, $value),
                    // Another field with a default the grid takes without it (an address): its value under it
                    default => isset($field['fallback']) ? ['useDefault' => $value === null, 'value' => (string) ($value ?? '')] : ($value === null ? '' : $value),
                };
            }
        }

        // What the options set, shown; with a condition on the fields the viewer changes, whatever their values now
        $shown = array_values(array_filter($form['fields'], fn ($field) => ! empty($field['readOnly'])
            && (self::visible($field, $item, $roles) || ($reachable($field) && self::visible(['condition' => []] + $field, $item, $roles)))));

        return new self($roles, $groups, $changed, self::locked($form, $roles, $level), $changed !== [], $values, $form, $item, $level, $shown);
    }

    /**
     * A form its visitor fills for themselves (a form of an account, AccountForm::of()): every field theirs to fill, whoever they
     * are, nothing read from an item; what its page was given (the token of a link) is its values.
     *
     *     FormView::filled(AccountForm::of($contract, 'reset'), ['token' => $token]);
     *
     * @param array<string,mixed> $form
     * @param array<string,mixed> $given what comes with the page, by field
     */
    public static function filled(array $form, array $given = []): self
    {
        $form += ['groups' => [], 'fields' => []];
        $fields = array_values(array_filter($form['fields'], fn ($field) => empty($field['readOnly'])));
        $values = ['id' => ''];
        foreach ($fields as $field) {
            if (($field['type'] ?? '') !== 'secret') {
                $values[$field['name']] = ($field['type'] ?? '') === 'boolean' ? (bool) ($given[$field['name']] ?? false) : (string) ($given[$field['name']] ?? '');
            }
        }

        return new self([], [], $fields, [], $fields !== [], $values, $form, $given, 0);
    }

    /**
     * What a posted form changes: the fields the viewer changes whose value is not the item's (a password only when one is typed, a
     * box left unchecked when the engine does not know the value), the ones whose condition the values posted do not meet left out.
     * A field a form shows disabled is never posted, so never changed: one locked (`$locked`, meta.locked of the engine) is a change
     * only when it is posted (its padlock opened it), sent with its `unlock`; one that must stay on now (forced()) never is.
     *
     * @param array<string,mixed> $posted the data posted
     * @param array<string,mixed> $locked the fields locked now, by name (meta.locked)
     * @return array<string,mixed>
     */
    public function changes(array $posted, array $locked = []): array
    {
        $changes = [];
        // The conditions met by the values posted, the item's for what is not posted
        $values = array_intersect_key($posted, array_flip(array_column($this->fields, 'name'))) + $this->item;
        foreach ($this->fields as $field) {
            $name = $field['name'];
            if (! self::met($field, $values) || self::forced($field, $this->item) || (isset($locked[$name]) && ($posted[$name] ?? null) === null)) {
                continue;
            }
            $before = $this->item[$name] ?? null;
            // A database: its parts, its password only when one is typed
            if (($field['type'] ?? '') === 'connection-string') {
                // Its default chosen: no parts of its own
                if (isset($field['fallback']) && self::met(['condition' => ['useDefault' => [true]]], (array) ($posted[$name] ?? []))) {
                    $before === null || $changes[$name] = ['useDefault' => true];
                    continue;
                }
                $value = self::parts($field, (array) ($posted[$name] ?? []), true);
                if ($before === null && isset($field['fallback'])) {
                    $changes[$name] = $value;
                    continue;
                }
                $value === self::parts($field, $before) && ! isset($value['password']) || $changes[$name] = $value;
                continue;
            }
            // Another field with a default (an address): its default chosen, no value of its own; else its value
            if (isset($field['fallback'])) {
                $given = (array) ($posted[$name] ?? []);
                if (self::met(['condition' => ['useDefault' => [true]]], $given)) {
                    $before === null || $changes[$name] = ['useDefault' => true];
                    continue;
                }
                $value = trim((string) ($given['value'] ?? ''));
                $value === (string) ($before ?? '') || ($value === '' && $before === null) || $changes[$name] = $value;
                continue;
            }
            // The address of a page for people: the way chosen and what it takes; the same way and address is no change, nor the
            // same address but for its last slash (a chooser posts its page as the platform writes it), nor no address in another way
            // (a form shows a way chosen for an address not set: a page, none of them chosen), nor the way it offers posted untouched
            if (($field['type'] ?? '') === 'web-address') {
                $value = self::webAddress($field, $posted[$name] ?? null);
                $was = self::webAddress($field, $before);
                $slash = static fn(array $address): array => isset($address['url']) ? ['url' => rtrim($address['url'], '/')] + $address : $address;
                $none = static fn(array $address): bool => $address['way'] !== 'helpers' && trim((string) ($address['url'] ?? '')) === '';
                // Not set, posted back as the form offered it (its `defaultWay`, only pre-selected): it stays not set
                $offered = is_array($before) && (string) ($before['way'] ?? '') === '' && $value === self::webAddress($field, self::offered($field, $before));
                $slash($value) === $slash($was) || ($none($value) && $none($was)) || $offered || $changes[$name] = $value;
                continue;
            }
            // A field of several values (the avatars of a list): a list of strings, the same in any order; addresses in the order given
            if (! in_array($field['type'] ?? '', ['checkboxes', 'boolean'], true) && (! empty($field['multiple']) || is_array($posted[$name] ?? null))) {
                $value = self::listOf($posted[$name] ?? []);
                $sorted = $value;
                $was = self::listOf($before ?? []);
                if (($field['type'] ?? '') !== 'url') {
                    sort($sorted);
                    sort($was);
                }
                $sorted === $was || $changes[$name] = $value;
                continue;
            }
            $value = match ($field['type'] ?? '') {
                'boolean' => (bool) ($posted[$name] ?? false),
                'checkboxes' => self::checked($posted[$name] ?? []),
                'integer' => ($posted[$name] ?? '') === '' ? null : (int) $posted[$name],
                default => trim((string) ($posted[$name] ?? '')),
            };
            $same = match ($field['type'] ?? '') {
                'boolean' => $before === null ? $value === false : $value === (bool) $before,
                'checkboxes' => $value === self::checked($before ?? []),
                'secret' => $value === '',
                default => (string) $value === (string) ($before ?? ''),
            };
            $same || $changes[$name] = $value;
        }
        $opened = array_keys(array_intersect_key($changes, $locked));

        return $opened === [] ? $changes : $changes + ['unlock' => $opened];
    }

    /**
     * Whether a field must stay on now (`forcedOn`: its condition met by the item, the search engine while the web search page is
     * the helpers'): shown on and disabled, its `reason` said under it.
     *
     * @param array<string,mixed> $field
     * @param array<string,mixed> $item
     */
    public static function forced(array $field, array $item): bool
    {
        return isset($field['forcedOn']['condition']) && self::met(['condition' => (array) $field['forcedOn']['condition']], $item);
    }

    /**
     * The parts of a database (a field `connection-string`, its `fields`) as a form has them: each as its type, its password left
     * out, or the one typed when it is asked (`$typed`) and one is.
     *
     * @param array<string,mixed> $field
     * @return array<string,mixed>
     */
    private static function parts(array $field, mixed $value, bool $typed = false): array
    {
        $value = is_array($value) ? $value : [];
        $parts = [];
        foreach ((array) ($field['fields'] ?? []) as $part) {
            $name = (string) ($part['name'] ?? '');
            $given = $value[$name] ?? null;
            if (($part['type'] ?? '') === 'secret') {
                $typed && trim((string) $given) !== '' && $parts[$name] = trim((string) $given);
                continue;
            }
            $parts[$name] = match ($part['type'] ?? '') {
                'integer' => $given === null || $given === '' ? null : (int) $given,
                default => trim((string) ($given ?? '')),
            };
        }

        return $parts;
    }

    /**
     * The value a form shows for the address of a page (a field `web-address`): the one the grid has; for an address it has none
     * of, the way the field offers (`defaultWay`: the helpers, where the grid has helpers), which saving the form sets.
     *
     * @param array<string,mixed> $field
     */
    private static function offered(array $field, mixed $value): mixed
    {
        $way = (string) ($field['defaultWay'] ?? '');
        if (! is_array($value) || ($value['way'] ?? '') !== '' || $way === '' || ! isset($field['ways'][$way])
            || ($way === 'helpers' && (string) ($value['base'] ?? '') === '')) {
            return $value ?? '';
        }

        return ['way' => $way] + $value;
    }

    /**
     * The address of a page for people (a field `web-address`) as its way gives it: the helpers and a `path` under their base
     * (theirs for the page when it is left empty), a page of the site or another server and its `url` (the address of the page
     * chosen, posted as `page`); no way, or a plain address, is the address of another server, empty for none.
     *
     * @param array<string,mixed> $field
     * @return array{way: string, url?: string, path?: string}
     */
    /**
     * The whole address a web address gives (a field `web-address`), as a form shows it under the field while its way is chosen:
     * the base of the helpers and the path under it (theirs for the page without one), the page of the site or the address of
     * another server as they are; none chosen, the one used all the same (`default`), else empty. `base` is the one the engine reads
     * with the value.
     *
     * @param array<string,mixed> $field
     * @param array<string,mixed> $value the value as read (way, url, path, base) or as posted (way, page, path, url)
     */
    public static function finalUrl(array $field, array $value): string
    {
        // None chosen: the address used all the same (`default`: the site's registration, the site as the grid's web site)
        if (in_array((string) ($value['way'] ?? ''), [''], true) && trim((string) ($value['url'] ?? '')) === '' && is_string($value['default'] ?? null)) {
            return $value['default'];
        }
        $chosen = self::webAddress($field, $value);
        if ($chosen['way'] === 'helpers') {
            $base = (string) ($value['base'] ?? '');

            return $base === '' ? '' : rtrim($base, '/').'/'.ltrim($chosen['path'], '/');
        }

        return (string) ($chosen['url'] ?? '');
    }

    private static function webAddress(array $field, mixed $given): array
    {
        $given = is_array($given) ? $given : ['way' => 'url', 'url' => (string) ($given ?? '')];
        $way = (string) ($given['way'] ?? '');
        if ($way === 'helpers') {
            return ['way' => 'helpers', 'path' => trim((string) ($given['path'] ?? ''), "/ \t") ?: (string) ($field['helpersPath'] ?? '')];
        }
        if ($way === 'page') {
            return ['way' => 'page', 'url' => trim((string) ($given['page'] ?? $given['url'] ?? ''))];
        }

        return ['way' => 'url', 'url' => $way === 'url' ? trim((string) ($given['url'] ?? '')) : ''];
    }

    /**
     * The values of a field of several: its strings, the empty ones left out (one value alone counts as a list of one).
     *
     * @return list<string>
     */
    private static function listOf(mixed $values): array
    {
        $values = is_array($values) ? $values : ($values === null || $values === '' ? [] : [$values]);

        return array_values(array_filter(array_map(fn ($value) => trim((string) $value), $values), fn (string $value) => $value !== ''));
    }

    /**
     * The roles of a viewer for an item: manager (of the grid), self (the item is its avatar), owner (the item is its).
     *
     * @param array<string,mixed> $item
     * @return list<string>
     */
    public static function roles(array $item, ?string $self, bool $manager): array
    {
        return array_values(array_filter([
            $manager ? 'manager' : null,
            $self !== null && Rows::id($item) === $self ? 'self' : null,
            $self !== null && ($item['owner'] ?? null) === $self ? 'owner' : null,
        ]));
    }

    /**
     * Whether a field shows for an item: its condition met (each attribute has one of the values), and seen by one of the roles
     * (`access.view`; whoever sees the item without it).
     *
     * @param array<string,mixed> $field
     * @param array<string,mixed> $item
     * @param list<string> $roles
     */
    public static function visible(array $field, array $item, array $roles): bool
    {
        return self::met($field, $item) && (! isset($field['access']['view']) || array_intersect((array) $field['access']['view'], $roles) !== []);
    }

    /**
     * Whether the condition of a field is met by values (an item's, or a form's): each attribute has one of its values.
     *
     * @param array<string,mixed> $field
     * @param array<string,mixed> $values
     */
    public static function met(array $field, array $values): bool
    {
        foreach ((array) ($field['condition'] ?? []) as $attribute => $expected) {
            // The value of a field, or a part of it (`welcomePage.way`: the way an address is given in)
            $value = $values[$attribute] ?? null;
            if ($value === null && str_contains((string) $attribute, '.')) {
                [$name, $part] = explode('.', (string) $attribute, 2);
                $value = is_array($values[$name] ?? null) ? ($values[$name][$part] ?? null) : null;
            }
            // A value of several (a list) meets it with one of them
            $value = is_array($value) ? (array_values(array_intersect(array_map('strval', array_filter($value, 'is_scalar')), array_map('strval', (array) $expected)))[0] ?? null) : $value;
            // A box: checked as a form sends it ('1', 'on', 'true'), else unchecked, left out included
            $checked = $value === true || in_array(is_scalar($value) ? strtolower((string) $value) : '', ['1', 'on', 'true'], true);
            if (array_filter((array) $expected, fn ($one) => is_bool($one) ? $checked === $one : $value !== null && (string) $value === (string) $one) === []) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the condition of a field is on fields of the form alone (the ones the viewer changes): a site shows or hides it as
     * they are changed.
     *
     * @param array<string,mixed> $field
     * @param list<string> $names the fields the viewer changes
     */
    public static function live(array $field, array $names): bool
    {
        $on = self::on($field);

        return $on !== [] && array_diff($on, $names) === [];
    }

    /**
     * The fields the condition of a field is on, by name: a condition on a part of a field (`welcomePage.way`) is on that field.
     *
     * @param array<string,mixed> $field
     * @return list<string>
     */
    public static function on(array $field): array
    {
        return array_values(array_unique(array_map(fn ($attribute) => self::fieldOf((string) $attribute), array_keys((array) ($field['condition'] ?? [])))));
    }

    /** The field an attribute of a condition is of: itself, or the field it is a part of (the name before its dot). */
    private static function fieldOf(string $attribute): string
    {
        return explode('.', $attribute, 2)[0];
    }

    /**
     * Whether a field is changed by the viewer: not read only, and one of its roles is in `access.edit` (the managers without it); a
     * manager from the level of the field (`access.level`, the contract's), the item's own viewer or owner without one.
     *
     * @param array<string,mixed> $field
     * @param list<string> $roles
     */
    public static function editable(array $field, array $roles, int $level = 0): bool
    {
        $by = array_intersect((array) ($field['access']['edit'] ?? ['manager']), $roles);
        if (! empty($field['readOnly']) || $by === []) {
            return false;
        }

        return array_diff($by, ['manager']) !== [] || $level >= (int) ($field['access']['level'] ?? PHP_INT_MAX);
    }

    /**
     * The fields of an item a viewer of these roles may not change (editable()), whatever they see: what a form leaves out, and what
     * it never sends for them.
     *
     * @param array<string,mixed> $form the item's description (Contract::itemOf())
     * @param list<string> $roles
     * @return list<string>
     */
    public static function locked(array $form, array $roles, int $level): array
    {
        return array_values(array_map(fn ($field) => (string) $field['name'], array_filter((array) ($form['fields'] ?? []), fn ($field) => ! self::editable($field, $roles, $level))));
    }

    /**
     * The names of the choices a form posts: unique, sorted, none empty.
     *
     * @return list<string>
     */
    public static function checked(mixed $list): array
    {
        $names = array_values(array_unique(array_filter(array_map('strval', (array) $list), fn (string $name) => $name !== '')));
        sort($names);

        return $names;
    }

    /**
     * The values of a form as the site that shows it reads them: the address of a `web-address` field that may be a page of the
     * site is one of its pages (`page`) when it is under the address of the site, of another server (`url`) else. The engine
     * knows the site of the grid only, which may be another one (a staging site of the same grid).
     *
     * @param array<string,mixed> $form
     * @param array<string,mixed> $values
     * @param string $site the address of the site, its home
     * @return array<string,mixed>
     */
    public static function onSite(array $form, array $values, string $site): array
    {
        $home = parse_url(trim($site));
        if (! is_array($home) || empty($home['host'])) {
            return $values;
        }
        $host = strtolower($home['host']).(isset($home['port']) ? ':'.$home['port'] : '');
        $path = rtrim($home['path'] ?? '', '/').'/';
        foreach ((array) ($form['fields'] ?? []) as $field) {
            $value = $values[$field['name'] ?? ''] ?? null;
            if (($field['type'] ?? '') !== 'web-address' || ! isset($field['ways']['page']) || ! is_array($value)
                || ! in_array($value['way'] ?? '', ['page', 'url'], true) || trim((string) ($value['url'] ?? '')) === '') {
                continue;
            }
            $url = parse_url(trim((string) $value['url']));
            $under = is_array($url) && ! empty($url['host'])
                && strtolower($url['host']).(isset($url['port']) ? ':'.$url['port'] : '') === $host
                && str_starts_with(rtrim($url['path'] ?? '', '/').'/', $path);
            $values[$field['name']]['way'] = $under ? 'page' : 'url';
        }

        return $values;
    }

    /**
     * What the site cannot write of this form, to set by hand in the files of the grid (meta.fixed of the engine): each reason once
     * (`reasons`, notices of the engine), then one block for each file (`files`: its name and its lines, each section once), for the
     * fields of the form shown now, in their order.
     *
     * @param array<string,array{reason?:mixed,file?:?string,text?:string}> $fixed by field
     * @return array{reasons:list<mixed>,files:list<array{file:string,text:string}>}
     */
    public function byHand(array $fixed): array
    {
        $reasons = [];
        $blocks = [];
        foreach ((array) ($this->form['fields'] ?? []) as $field) {
            $line = $fixed[$field['name'] ?? ''] ?? null;
            if (! is_array($line) || ! self::met($field, $this->item)) {
                continue;
            }
            isset($line['reason']) && ! in_array($line['reason'], $reasons, true) && $reasons[] = $line['reason'];
            $file = (string) ($line['file'] ?? '');
            $section = '';
            foreach (preg_split('/\R/', (string) ($line['text'] ?? '')) ?: [] as $text) {
                $text = trim($text);
                if ($text === '') {
                    continue;
                }
                if (preg_match('/^\[(.+)\]$/', $text, $m) === 1) {
                    $section = $m[1];
                    $blocks[$file][$section] ??= [];

                    continue;
                }
                $blocks[$file][$section][$text] = true;
            }
        }
        $files = [];
        foreach ($blocks as $file => $sections) {
            $text = [];
            foreach ($sections as $section => $lines) {
                $section === '' || $text[] = "[$section]";
                foreach (array_keys($lines) as $one) {
                    $text[] = ($section === '' ? '' : '    ').$one;
                }
            }
            $files[] = ['file' => (string) $file, 'text' => implode("\n", $text)];
        }

        return ['reasons' => $reasons, 'files' => $files];
    }
}
