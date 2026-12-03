<?php

namespace W4OS\Views;

/**
 * The contract of the engine (its OpenAPI document), as a bridge reads it to show the lists and the items of its models: what the
 * list operation of a model (`GET /grids/{grid}/<type>`) says in its parameters (search, sort, page, `filter[...]` and their
 * values) and in its `x-list` (the columns in their order with their display type and the catalog key of their label, the sorts,
 * the filters and the keys of their values, the fields the search looks in, the actions of a row: their operation and when they
 * apply); what the operation that reads an item says in its `x-form`; who may do each operation (`x-access`).
 */
final class Contract
{
    /** @param array<string,mixed> $document the document of the engine (`/openapi.json`, or `W4OS\Engine\Api\Contract::document()`) */
    public function __construct(private array $document) {}

    /**
     * The list of a type of the engine (avatars, regions...), null when the engine has no list of it. Its `x-list` as the engine
     * gives it, completed from the parameters of the operation when it has none: the filters with values (their enums), the sorts
     * (the enum of `sort`), the search (a `search` parameter); the filters shown as views above it (`views`, in their order); the
     * button above it that makes an item (`create`: its label, method, path and operation, the form creationOf()).
     *
     * @return ?array{type: string, columns: list<array<string,mixed>>, sort: array{default: string, values: list<string>,
     *     descending: string}, search: ?list<string>, filters: list<array<string,mixed>>, views: list<string>,
     *     actions: list<array<string,mixed>>, create: ?array<string,string>, pageSize: ?int}
     */
    public function listOf(string $type): ?array
    {
        $operation = $this->listOperation($type);
        if ($operation === null) {
            return null;
        }
        $parameters = [];
        foreach ((array) ($operation['parameters'] ?? []) as $parameter) {
            $parameter = $this->resolve((array) $parameter);
            isset($parameter['name']) && $parameters[(string) $parameter['name']] = $parameter;
        }
        $x = (array) ($operation['x-list'] ?? []);
        $columns = array_map(
            fn (array $column) => $column + ['label' => 'column_'.$column['name'], 'type' => 'text'],
            array_values(array_filter((array) ($x['columns'] ?? []), fn ($column) => isset($column['name']))),
        );
        $sorts = array_values(array_unique(array_map(fn ($sort) => ltrim((string) $sort, '-'), (array) ($parameters['sort']['schema']['enum'] ?? []))));
        $sort = (array) ($x['sort'] ?? []) + ['default' => '', 'values' => $sorts, 'descending' => '-'];

        return [
            'type' => $type,
            'columns' => $columns,
            'sort' => ['default' => (string) $sort['default'], 'values' => array_values(array_map('strval', (array) $sort['values'])), 'descending' => (string) $sort['descending']],
            'search' => isset($parameters['search']) ? array_values((array) ($x['search'] ?? [])) : null,
            'filters' => $filters = isset($x['filters']) ? $this->filtersOf((array) $x['filters']) : $this->filters($parameters),
            // The filters shown as the links above the list, in their order (the ones it has)
            'views' => array_values(array_intersect(array_map('strval', (array) ($x['views'] ?? [])), array_column($filters, 'name'))),
            'actions' => $this->withAccess((array) ($x['actions'] ?? [])),
            // The button above the list that makes an item (its form: creationOf())
            'create' => isset($x['create']['path']) ? array_map('strval', (array) $x['create']) : null,
            // The pages of one of its items (`edit`: a manager's, from its row; `mine`: one's own, from its profile), each with who
            // reaches it (the access of its operation)
            'pages' => array_map(fn (array $page) => $page + ['access' => $this->access((string) ($page['method'] ?? 'PATCH'), (string) ($page['path'] ?? ''))],
                array_filter((array) ($x['pages'] ?? []), 'is_array')),
            // Its texts, keys of the catalog: its title, its entry in a menu, its search, what it says without a row, its count,
            // the name of the page of one of its items
            'texts' => array_map('strval', array_intersect_key($x, array_flip(['title', 'menu', 'placeholder', 'empty', 'count', 'item']))),
            'read' => $this->access('GET', $this->listPath($type)),
            // A list of the grid (/grids/{grid}/...), else of the machine (its simulators)
            'scoped' => str_starts_with($this->listPath($type), '/grids/{grid}'),
            'pageSize' => isset($parameters['page[size]']['schema']['default']) ? (int) $parameters['page[size]']['schema']['default'] : null,
        ];
    }

    /**
     * The page of an item of a type (avatars, regions...), as its `x-form` describes it: the groups of its fields, its fields in
     * their order (FieldSet entries: name, label, type, group, readOnly, options, condition, access...), its actions. Null when the
     * engine describes none.
     *
     * @return ?array{type: string, groups: list<array{name: string, label: string}>, fields: list<array<string,mixed>>, actions: list<array<string,mixed>>}
     */
    public function itemOf(string $type): ?array
    {
        $x = null;
        $path = '';
        foreach ((array) ($this->document['paths'] ?? []) as $candidate => $item) {
            if (preg_match('#^(/grids/\{grid\})?/'.preg_quote($type, '#').'/\{id\}$#', (string) $candidate) === 1 && isset($item['get']['x-form'])) {
                $x = (array) $item['get']['x-form'];
                $path = (string) $candidate;
            }
        }
        if ($x === null) {
            return null;
        }
        $groups = array_values(array_map(fn ($group) => ['name' => (string) $group['name'], 'label' => (string) ($group['label'] ?? 'group_'.$group['name'])], array_filter((array) ($x['groups'] ?? []), fn ($group) => isset($group['name']))));
        // Who changes the item (its PATCH), and each field: its own level, else the one of the change
        $change = isset($this->document['paths'][$path]['patch']) ? $this->access('PATCH', $path) : null;
        $fields = array_values(array_map(function ($field) use ($groups, $change) {
            $field += ['label' => 'field_'.$field['name'], 'type' => 'text', 'group' => $groups[0]['name'] ?? ''] + $this->valuesOf($field);
            empty($field['readOnly']) && $change !== null && ! isset($field['access']['level']) && $field['access']['level'] = $change['level'];

            return $field;
        }, array_filter((array) ($x['fields'] ?? []), fn ($field) => isset($field['name']))));

        return [
            'type' => $type,
            'groups' => $groups,
            'fields' => $fields,
            'actions' => $this->withAccess((array) ($x['actions'] ?? [])),
            'read' => $this->access('GET', $path),
            'change' => $change,
            'scoped' => str_starts_with($path, '/grids/{grid}'),
        ];
    }

    /**
     * The form that makes an item of a type (avatars...), as the `x-form` of the operation of the button of its list (`create`)
     * describes it: its title and the key of its button, the keys of the points of its help, its fields in their order as the ones of
     * an item (each changed from the level of the operation), the method and the path that make it, and who may (`make`). Null when
     * the list has no such button, or its operation no form.
     *
     * @return ?array{type: string, title: string, submit: string, description: list<string>, fields: list<array<string,mixed>>, method: string, path: string, make: array<string,mixed>, scoped: bool}
     */
    public function creationOf(string $type): ?array
    {
        $create = $this->listOf($type)['create'] ?? null;
        $method = strtolower((string) ($create['method'] ?? ''));
        $path = (string) ($create['path'] ?? '');
        $x = $create === null ? null : ($this->document['paths'][$path][$method]['x-form'] ?? null);
        if (! is_array($x)) {
            return null;
        }
        $make = $this->access(strtoupper($method), $path);
        $fields = array_values(array_map(function ($field) use ($make) {
            $field += ['label' => 'field_'.$field['name'], 'type' => 'text', 'group' => ''] + $this->valuesOf($field);
            isset($field['access']['level']) || $field['access']['level'] = $make['level'];

            return $field;
        }, array_filter((array) ($x['fields'] ?? []), fn ($field) => isset($field['name']))));

        return [
            'type' => $type,
            'title' => (string) ($x['title'] ?? 'action_new'),
            'submit' => (string) ($x['submit'] ?? 'action_save'),
            'description' => array_values(array_map('strval', (array) ($x['description'] ?? []))),
            'fields' => $fields,
            'method' => strtoupper($method),
            'path' => $path,
            'make' => $make,
            'scoped' => str_starts_with($path, '/grids/{grid}'),
        ];
    }

    /**
     * A form of settings of a grid (`/grids/{grid}/settings/{group}`, read with GET, changed with PATCH), as its `x-form` describes
     * it: its title, its entry in a menu (`menu`), the key of its button, what it says once saved (`saved`), the keys of the points of its help (`description`), the list of what it picks
     * (`preview`: its label, what it says when empty, its path, the fields given as its filters), its fields as the ones of an item
     * (values, conditions, who changes each), their groups (`groups`, shown as tabs), who reads and who changes it. Null when the engine describes none.
     *
     * @return ?array{group: string, title: string, submit: string, menu: string, saved: string, description: list<string>, preview: ?array{label: string, empty: string, path: string, filters: list<string>}, fields: list<array<string,mixed>>, groups: list<array{name: string, label: string}>, read: array<string,mixed>, change: ?array<string,mixed>, scoped: bool}
     */
    public function settingsOf(string $group): ?array
    {
        $x = null;
        $path = '';
        foreach ((array) ($this->document['paths'] ?? []) as $candidate => $item) {
            if (preg_match('#^(/grids/\{grid\})?/settings/'.preg_quote($group, '#').'$#', (string) $candidate) === 1 && isset($item['get']['x-form'])) {
                $x = (array) $item['get']['x-form'];
                $path = (string) $candidate;
            }
        }
        if ($x === null) {
            return null;
        }
        $change = isset($this->document['paths'][$path]['patch']) ? $this->access('PATCH', $path) : null;
        $fields = array_values(array_map(function ($field) use ($change) {
            $field += ['label' => 'field_'.$field['name'], 'type' => 'text', 'group' => ''] + $this->valuesOf($field);
            $change !== null && ! isset($field['access']['level']) && $field['access']['level'] = $change['level'];

            return $field;
        }, array_filter((array) ($x['fields'] ?? []), fn ($field) => isset($field['name']))));

        return [
            'group' => $group,
            'title' => (string) ($x['title'] ?? 'settings_'.$group),
            'submit' => (string) ($x['submit'] ?? 'action_save'),
            // Its entry in a menu, and what it says once saved
            'menu' => (string) ($x['menu'] ?? $x['title'] ?? 'settings_'.$group),
            'saved' => (string) ($x['saved'] ?? 'settings_saved'),
            // What the page is in one sentence, for its top (null when it says none); the points of its help, for its side
            'intro' => isset($x['intro']) ? (string) $x['intro'] : null,
            'description' => array_values(array_map('strval', (array) ($x['description'] ?? []))),
            'preview' => isset($x['preview']['path']) ? (array) $x['preview'] + ['label' => '', 'empty' => '', 'filters' => []] : null,
            'fields' => $fields,
            // Its groups (name, label) in their order, the `group` of each field: none, one form
            'groups' => array_values(array_filter((array) ($x['groups'] ?? []), fn ($group) => isset($group['name'], $group['label']))),
            'read' => $this->access('GET', $path),
            'change' => $change,
            'scoped' => str_starts_with($path, '/grids/{grid}'),
        ];
    }

    /**
     * The stream of an avatar, as the operation that writes a post describes it (`x-form`): its fields, the key of its button, the
     * actions of a post with who may do each, who may write one (`write`). Null when the engine describes none.
     *
     * @return ?array{fields: list<array<string,mixed>>, submit: string, actions: list<array<string,mixed>>, write: array<string,mixed>, path: string, scoped: bool}
     */
    public function postsOf(): ?array
    {
        foreach ((array) ($this->document['paths'] ?? []) as $path => $item) {
            if (preg_match('#^(/grids/\{grid\})?/avatars/\{id\}/posts$#', (string) $path) === 1 && isset($item['post']['x-form'])) {
                $x = (array) $item['post']['x-form'];
                $fields = array_values(array_map(fn ($field) => $field + ['label' => 'field_'.$field['name'], 'type' => 'text'], array_filter((array) ($x['fields'] ?? []), fn ($field) => isset($field['name']))));

                return [
                    'fields' => $fields,
                    'submit' => (string) ($x['submit'] ?? 'action_post'),
                    'actions' => $this->withAccess((array) ($x['actions'] ?? [])),
                    'write' => $this->access('POST', (string) $path),
                    'path' => (string) $path,
                    'scoped' => str_starts_with((string) $path, '/grids/{grid}'),
                ];
            }
        }

        return null;
    }

    /**
     * The filters of an x-list: a choice among values (several when `multiple`; the useful ones, when `dynamic`, in the meta of
     * the list: `available`), or a free value (`format`).
     *
     * @param array<int,mixed> $filters
     * @return list<array{name: string, label: string, values: list<array{value: string, label: string}>, format?: string}>
     */
    private function filtersOf(array $filters): array
    {
        $all = [];
        foreach ($filters as $filter) {
            if (! isset($filter['name'])) {
                continue;
            }
            $values = array_map(fn ($value) => ['value' => (string) ($value['value'] ?? ''), 'label' => (string) ($value['label'] ?? '')]
                + (isset($value['description']) ? ['description' => (string) $value['description']] : []), (array) ($filter['values'] ?? []));
            $all[] = ['name' => (string) $filter['name'], 'label' => (string) ($filter['label'] ?? 'filter_'.$filter['name']), 'values' => $values]
                + (isset($filter['format']) ? ['format' => (string) $filter['format']] : [])
                + (! empty($filter['multiple']) ? ['multiple' => true] : [])
                + (! empty($filter['dynamic']) ? ['dynamic' => true] : []);
        }

        return $all;
    }

    /**
     * The filters of a list without an x-list: every `filter[...]` parameter with values (its enum).
     *
     * @param array<string,array<string,mixed>> $parameters
     * @return list<array{name: string, label: string, values: list<array{value: string, label: string}>}>
     */
    private function filters(array $parameters): array
    {
        $filters = [];
        foreach ($parameters as $name => $parameter) {
            $values = (array) ($parameter['schema']['enum'] ?? []);
            if (preg_match('/^filter\[(.+)\]$/', $name, $m) === 1 && $values !== []) {
                $filters[] = ['name' => $m[1], 'label' => 'filter_'.$m[1], 'values' => array_map(fn ($value) => ['value' => (string) $value, 'label' => ''], array_values($values))];
            }
        }

        return $filters;
    }

    /**
     * The labels of the values of a field with choices (`options`: value => key) as the values of a column (value, label), so its
     * value is shown by its label too.
     *
     * @param array<string,mixed> $field
     * @return array{values?: list<array{value: string, label: string}>}
     */
    private function valuesOf(array $field): array
    {
        return isset($field['values']) || ! isset($field['options'])
            ? []
            : ['values' => array_map(fn ($value, $label) => ['value' => (string) $value, 'label' => (string) $label], array_keys((array) $field['options']), array_values((array) $field['options']))];
    }

    /**
     * A form a visitor fills for their own account, as the contract says it (`x-account`): `register`, `signIn`, `forgot`,
     * `reset`, `confirm`; in the shape of a form of settings (settingsOf(): its fields with their values, FormView draws it), with
     * the operation it is for (`operation`, `method`, `path`), what the site adds to what it sends (`sends`), the texts it says
     * after (`done`) and, for `confirm`, the way to another link (`resend`, a form too). An engine that does not say them yet: its
     * own (Api\Account::document()). Null for a form it has not.
     *
     * The site's part is on the fields: `confirms` (typed to check another one, never sent), `site` (about a page of the site,
     * shown when it has it, never sent), `from` (`query`: its value comes with the address of the page).
     *
     * @return ?array<string,mixed>
     */
    public function accountOf(string $name): ?array
    {
        $said = $this->document['x-account'] ?? (class_exists(\W4OS\Engine\Api\Account::class) ? \W4OS\Engine\Api\Account::document() : []);

        return is_array($said[$name] ?? null) ? self::accountForm($name, $said[$name]) : null;
    }

    /**
     * The menu of the visitor (`x-menu`: its `title`, its `pages`, the `conditions` an item may have, its `items`), to draw with UserMenu::of();
     * the engine's own when the contract is of an engine of before that says none.
     *
     * @return array{title: string, pages: array<string,string>, conditions: list<array<string,mixed>>, items: list<array<string,mixed>>}
     */
    public function menuOf(): array
    {
        $said = $this->document['x-menu'] ?? (class_exists(\W4OS\Engine\Api\UserMenu::class) ? \W4OS\Engine\Api\UserMenu::document() : []);

        return ['title' => (string) ($said['title'] ?? 'account_menu'), 'pages' => (array) ($said['pages'] ?? []), 'conditions' => array_values(array_filter((array) ($said['conditions'] ?? []), 'is_array')),
            'items' => array_values(array_filter((array) ($said['items'] ?? []), 'is_array'))];
    }

    /** @param array<string,mixed> $x a form of `x-account` */
    private function accountForm(string $name, array $x): array
    {
        $fields = array_values(array_map(
            fn ($field) => $field + ['label' => 'field_'.$field['name'], 'type' => 'text', 'group' => ''] + $this->valuesOf($field),
            array_filter((array) ($x['fields'] ?? []), fn ($field) => is_array($field) && isset($field['name']))
        ));

        return [
            'group' => $name,
            'operation' => (string) ($x['operation'] ?? ''),
            'method' => (string) ($x['method'] ?? 'POST'),
            'path' => (string) ($x['path'] ?? ''),
            'title' => (string) ($x['title'] ?? ''),
            'intro' => null,
            'description' => array_values(array_map('strval', (array) ($x['description'] ?? []))),
            'fields' => $fields,
            'groups' => [],
            'submit' => (string) ($x['submit'] ?? 'action_save'),
            'sends' => (array) ($x['sends'] ?? []),
            'done' => (array) ($x['done'] ?? []),
            'failed' => isset($x['failed']) ? (string) $x['failed'] : null,
            'quiet' => array_values(array_map('strval', (array) ($x['quiet'] ?? []))),
            // The other forms its page leads to, and whom it is for (AccountForm::links(), shows())
            'links' => array_values(array_filter((array) ($x['links'] ?? []), fn ($link) => is_array($link) && isset($link['form'], $link['label']))),
            'for' => isset($x['for']) ? (string) $x['for'] : null,
            'resend' => is_array($x['resend'] ?? null) ? $this->accountForm($name.'.resend', $x['resend']) : null,
            // A visitor fills it for themselves: nothing to read, no level to change it
            'read' => null,
            'change' => null,
        ];
    }

    /**
     * The shortcodes a site offers, as the contract says them (`x-shortcodes`): each its `name`, the `block` of the helpers, the
     * `value` or the `part` of the site it shows (start: StartSteps, teleport: TeleportLink, hypergrid: HypergridVisit), its `title` and `description` (keys of the catalog), its `parameters` and its `aliases`. An engine that
     * does not say them yet: its own (Api\Shortcodes::document()); none: no shortcode. A bridge registers each one, and its
     * aliases, its own way; what is written in one becomes the arguments of its block by
     * `\W4OS\Engine\Api\Shortcodes::argumentsOf($shortcode, $written)`.
     *
     * @return list<array<string,mixed>>
     */
    public function shortcodesOf(): array
    {
        $said = $this->document['x-shortcodes'] ?? (class_exists(\W4OS\Engine\Api\Shortcodes::class) ? \W4OS\Engine\Api\Shortcodes::document() : []);

        return array_values(array_map(
            fn (array $shortcode) => $shortcode + ['aliases' => [], 'parameters' => [], 'title' => '', 'description' => '', 'preview' => null],
            array_filter(is_array($said) ? $said : [], fn ($shortcode) => is_array($shortcode) && isset($shortcode['name']) && (isset($shortcode['block']) || isset($shortcode['value']) || isset($shortcode['part'])))
        ));
    }

    /**
     * The admin of a site, as the contract says it (`x-admin`): `pages`, the pages of its menu in their order (AdminMenu), and
     * `site`, the form of the settings the site has of its own (siteFormOf()), and `notices`, the operation that gives what every
     * page of the admin shows in the place the site has for its notices (its `method`, its `path` under the grid, as a client of
     * the engine takes it; Notice::listed() reads its answer), null for an engine that has none; `icons`, the icons every page shares
     * (`health`, `actions`: their names in Tabler Icons); `sections`, how every page of
     * settings shows its sections (`tabs`: each a tab under its title), null when it does not say. An engine that does not say
     * the admin yet: its own (Api\Admin::document()); none: no page.
     *
     * @return array{pages: list<array<string,mixed>>, site: ?array<string,mixed>, notices: ?array{operation: string, method: string, path: string}, headings: string, icons: array<string,array<string,string>>}
     */
    public function adminOf(): array
    {
        $admin = $this->document['x-admin'] ?? (class_exists(\W4OS\Engine\Api\Admin::class) ? \W4OS\Engine\Api\Admin::document() : []);
        $pages = is_array($admin['pages'] ?? null) ? array_values(array_filter($admin['pages'], fn ($page) => is_array($page) && isset($page['name'], $page['label']))) : [];

        $notices = is_array($admin['notices'] ?? null) && isset($admin['notices']['path']) ? [
            'operation' => (string) ($admin['notices']['operation'] ?? ''),
            'method' => (string) ($admin['notices']['method'] ?? 'GET'),
            'path' => (string) preg_replace('#^/grids/\{grid\}#', '', (string) $admin['notices']['path']),
        ] : null;

        return ['pages' => $pages, 'site' => is_array($admin['site'] ?? null) ? $admin['site'] : null, 'notices' => $notices,
            // How a tab shows the groups of its parts (page › sections, its tabs › headings): titles, or links; tabs for an engine of before
            'headings' => is_string($admin['headings'] ?? null) ? $admin['headings'] : (($admin['sections'] ?? null) === 'tabs' ? 'tabs' : 'titles'),
            // The icons every page shares, by their names in Tabler Icons (health levels, actions); an engine that names none: the library's
            'icons' => is_array($admin['icons'] ?? null) ? $admin['icons'] : (defined(\W4OS\Engine\Api\Admin::class.'::ICONS') ? \W4OS\Engine\Api\Admin::ICONS : [])];
    }

    /**
     * The form of the settings a site has of its own (its connection to the grid, the address of its helpers, who manages), in
     * the shape of a form of settings (settingsOf()): the bridge stores the values. Null when the contract describes none.
     *
     * @return ?array<string,mixed>
     */
    public function siteFormOf(): ?array
    {
        $x = $this->adminOf()['site'];
        if ($x === null) {
            return null;
        }
        $change = $this->siteAccess('settings');
        $fields = array_values(array_map(function ($field) use ($change) {
            $field += ['label' => 'field_'.$field['name'], 'type' => 'text', 'group' => ''] + $this->valuesOf($field);
            isset($field['access']['level']) || $field['access']['level'] = $change['level'];

            return $field;
        }, array_filter((array) ($x['fields'] ?? []), fn ($field) => isset($field['name']))));

        return [
            'group' => 'site',
            'title' => (string) ($x['title'] ?? 'admin_settings'),
            'submit' => (string) ($x['submit'] ?? 'action_save'),
            'menu' => (string) ($x['menu'] ?? $x['title'] ?? 'admin_settings'),
            'saved' => (string) ($x['saved'] ?? 'settings_saved'),
            'description' => [],
            'preview' => null,
            'fields' => $fields,
            'groups' => array_values(array_filter((array) ($x['groups'] ?? []), fn ($group) => isset($group['name'], $group['label']))),
            'read' => $change,
            'change' => $change,
            'scoped' => false,
        ];
    }

    /**
     * A form with the sections a part of the admin names only (`sections` of a part of settings, `section` of a part of the
     * site): their groups and their fields, in the order named. None named: the form as it is.
     *
     * @param array<string,mixed> $form a form of settings (settingsOf(), siteFormOf())
     * @param list<string> $names
     * @return array<string,mixed>
     */
    public static function sections(array $form, array $names): array
    {
        if ($names === []) {
            return $form;
        }
        $groups = array_column((array) ($form['groups'] ?? []), null, 'name');
        $form['groups'] = array_values(array_filter(array_map(fn ($name) => $groups[$name] ?? null, $names)));
        $fields = [];
        foreach ($names as $name) {
            array_push($fields, ...array_values(array_filter((array) ($form['fields'] ?? []), fn ($field) => ($field['group'] ?? '') === $name)));
        }
        $form['fields'] = $fields;

        return $form;
    }

    /**
     * The form a part of the admin shows: the sections it names only (sections(): `sections` of a part of settings, `section` of
     * a part of the site), its one section named as the part says (`label`) when the page gives it a name of its own: two forms
     * may each have a section Avatars on one page.
     *
     * @param array<string,mixed> $form a form of settings (settingsOf(), siteFormOf())
     * @param array<string,mixed> $part a part of a page of the admin (adminOf())
     * @return array<string,mixed>
     */
    public static function partForm(array $form, array $part): array
    {
        $form = self::sections($form, array_map('strval', (array) ($part['sections'] ?? (isset($part['section']) ? [$part['section']] : []))));
        if (isset($part['label']) && count((array) ($form['groups'] ?? [])) === 1) {
            $form['groups'][0]['label'] = (string) $part['label'];
        }

        return $form;
    }

    /**
     * Who may do an operation, as the contract says (`x-access`: the lowest level on what is not one's own, whether one may on
     * one's own account); an engine that does not say it yet: its rule (Api\Access::of()).
     *
     * @return array{level: ?int, self: bool, operation: string}
     */
    public function access(string $method, string $path): array
    {
        $operation = (array) ($this->document['paths'][$path][strtolower($method)] ?? []);
        $id = ['operation' => (string) ($operation['operationId'] ?? '')];
        if (isset($operation['x-access']) && is_array($operation['x-access'])) {
            $level = $operation['x-access']['level'] ?? null;

            return ['level' => $level === null ? null : (int) $level, 'self' => (bool) ($operation['x-access']['self'] ?? false)] + $id;
        }

        return (class_exists(\W4OS\Engine\Api\Access::class)
            ? \W4OS\Engine\Api\Access::of($method, $path, $id['operation'])
            : ['level' => PHP_INT_MAX, 'self' => false]) + $id;
    }

    /**
     * Who may change what belongs to the site, not to the engine (`settings`: its own settings, its theme...), as the contract says
     * it (`x-site`); an engine that does not say it yet: its rule (Api\Access::site()); nobody else.
     *
     * @return array{level: ?int, self: bool}
     */
    public function siteAccess(string $name): array
    {
        $site = $this->document['x-site'] ?? (class_exists(\W4OS\Engine\Api\Access::class) && method_exists(\W4OS\Engine\Api\Access::class, 'site') ? \W4OS\Engine\Api\Access::site() : []);
        $access = (array) ($site[$name] ?? []);

        return isset($access['level']) || array_key_exists('level', $access)
            ? ['level' => $access['level'] === null ? null : (int) $access['level'], 'self' => (bool) ($access['self'] ?? false)]
            : ['level' => PHP_INT_MAX, 'self' => false];
    }

    /**
     * The actions of a list or an item, each with who may do it (`access`).
     *
     * @param array<mixed> $actions
     * @return list<array<string,mixed>>
     */
    private function withAccess(array $actions): array
    {
        $actions = array_values(array_filter($actions, fn ($action) => isset($action['name'], $action['method'], $action['path'])));

        return array_map(fn ($action) => $action + ['access' => $this->access((string) $action['method'], (string) $action['path'])], $actions);
    }

    /** The path of the list of a type in the document. */
    private function listPath(string $type): string
    {
        foreach (array_keys((array) ($this->document['paths'] ?? [])) as $path) {
            if (preg_match('#^(/grids/\{grid\})?/'.preg_quote($type, '#').'$#', (string) $path) === 1) {
                return (string) $path;
            }
        }

        return '';
    }

    /** @return ?array<string,mixed> the list operation of a type: `GET` on `/grids/{grid}/<type>` or `/<type>` */
    private function listOperation(string $type): ?array
    {
        foreach ((array) ($this->document['paths'] ?? []) as $path => $item) {
            if (preg_match('#^(/grids/\{grid\})?/'.preg_quote($type, '#').'$#', (string) $path) === 1 && isset($item['get'])) {
                return (array) $item['get'];
            }
        }

        return null;
    }

    /**
     * @param array<string,mixed> $object
     * @return array<string,mixed> a part of the document, its `$ref` followed (`#/components/...`)
     */
    private function resolve(array $object): array
    {
        $ref = (string) ($object['$ref'] ?? '');
        if (! str_starts_with($ref, '#/')) {
            return $object;
        }
        $node = $this->document;
        foreach (explode('/', substr($ref, 2)) as $part) {
            $node = (array) ($node[$part] ?? []);
        }

        return $node;
    }
}
