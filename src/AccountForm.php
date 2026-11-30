<?php

namespace W4OS\Views;

/**
 * A form a visitor fills for their own account (`x-account` of the contract: register, forgot, reset, confirm and its resend),
 * read for whoever shows it and sends it: the form with the site's part done, what its page takes from its address, where its
 * operation is asked, what a posted form sends, and what to say once the operation answered. A bridge draws the form with its
 * own renderer (FormView), calls the engine with its own client, and shows the text its own way; it decides none of this.
 *
 *     $form = AccountForm::of($contract, 'register', ['terms']);
 *     $sent = AccountForm::sent($form, $posted, ['link' => fn (string $page) => $urlOf($page).'?token={token}', 'sends' => true]);
 *     $sent['refused'] === null || refuse($sent['refused']['key']);
 *     ['method' => $method, 'path' => $path, 'type' => $type] = AccountForm::request($form);
 *     $said = AccountForm::outcome($form, $engine->call($method, $path, ['type' => $type, 'attributes' => $sent['attributes']]), true);
 */
final class AccountForm
{
    /**
     * A form of the contract by its name (`resend` is the one the confirmation has to ask for another link), without the fields
     * about a page the site does not have (`site`: the terms of a site with no terms page). Null for a form the contract has not.
     *
     * @param list<string> $pages the pages of the site the fields may be about that it has (`terms`)
     * @return ?array<string,mixed>
     */
    public static function of(Contract $contract, string $name, array $pages = []): ?array
    {
        $form = $name === 'resend' ? ($contract->accountOf('confirm')['resend'] ?? null) : $contract->accountOf($name);
        if (! is_array($form)) {
            return null;
        }
        $form['fields'] = array_values(array_filter((array) $form['fields'], fn ($field) => ! isset($field['site']) || in_array((string) $field['site'], $pages, true)));

        return $form;
    }

    /**
     * The fields whose value comes with the address of the page (`from: query`: the token of a link), by name.
     *
     * @param array<string,mixed> $form
     * @return list<string>
     */
    public static function fromQuery(array $form): array
    {
        return array_values(array_column(array_filter((array) ($form['fields'] ?? []), fn ($field) => ($field['from'] ?? '') === 'query'), 'name'));
    }

    /**
     * What to say instead of the form when its page is opened without what its address gives (`missing` of the field, a key of
     * the catalog); null when nothing is missing, or the form says nothing for it.
     *
     * @param array<string,mixed> $form
     * @param array<string,mixed> $given what came with the address, by field
     */
    public static function missing(array $form, array $given): ?string
    {
        foreach ((array) ($form['fields'] ?? []) as $field) {
            if (($field['from'] ?? '') === 'query' && isset($field['missing']) && trim((string) ($given[$field['name']] ?? '')) === '') {
                return (string) $field['missing'];
            }
        }

        return null;
    }

    /**
     * Where the operation of a form is asked, as a client of the engine takes it: its method, its path under the grid (the client
     * adds the grid itself), the type of what is sent.
     *
     * @param array<string,mixed> $form
     * @return array{method: string, path: string, type: string}
     */
    public static function request(array $form): array
    {
        $path = (string) preg_replace('#^/grids/\{grid\}#', '', (string) ($form['path'] ?? ''));

        return ['method' => (string) ($form['method'] ?? 'POST'), 'path' => $path, 'type' => explode('/', ltrim($path, '/'))[0]];
    }

    /**
     * What a posted form sends to its operation: its fields as typed (a password untouched, the rest trimmed, an empty one left
     * out), the ones of who is signed in as the site gives them (`from: account`: their email, never what is posted), never the
     * ones the site checks itself (`confirms`, typed to check another field; `site`, about a page of the site);
     * then what the form says the site adds (`sends`): the address a mail links to, no mail on a test site, and an avatar active
     * at once where the site has no email confirmed. `refused` instead when the site refuses it: the key of the text the form
     * gives (`missing`, `mismatch`, `refused`; error_required without one), its field, and the page of the site it is about.
     *
     * @param array<string,mixed> $form
     * @param array<string,mixed> $posted
     * @param array{link?: \Closure(string): string, sends?: bool, confirm?: bool, account?: array<string,string>, held?: \Closure(string): ?string} $site
     *     the address of the page of a form with `{token}` in it, whether the site mails (false: a test site), whether it has the
     *     emails confirmed, the values of who is signed in (`account`: their `email`), the email of the account of the site that
     *     holds a name (`held`, for a site that keeps its accounts and avatars linked: by its display name or its login, compared
     *     without case and with its spaces as one; null when none does)
     * @return array{attributes: array<string,mixed>, refused: ?array{key: string, field: string, site?: string}}
     */
    public static function sent(array $form, array $posted, array $site = []): array
    {
        $refuse = fn (string $key, string $field, array $more = []) => ['attributes' => [], 'refused' => ['key' => $key, 'field' => $field] + $more];
        $attributes = [];
        foreach ((array) ($form['fields'] ?? []) as $field) {
            $name = (string) $field['name'];
            $value = ($field['from'] ?? '') === 'account' ? ($site['account'][$name] ?? '') : ($posted[$name] ?? '');
            $value = is_bool($value) ? ($value ? '1' : '') : (is_scalar($value) ? (string) $value : '');
            if (isset($field['confirms'])) {
                $checked = $posted[(string) $field['confirms']] ?? '';
                if ($value !== (is_scalar($checked) ? (string) $checked : '')) {
                    return $refuse((string) ($field['mismatch'] ?? 'error_required'), $name);
                }
                continue;
            }
            if (isset($field['site'])) {
                if (in_array(trim($value), ['', '0', 'false'], true)) {
                    return $refuse((string) ($field['refused'] ?? 'error_required'), $name, ['site' => (string) $field['site']]);
                }
                continue;
            }
            ($field['type'] ?? '') === 'secret' || $value = trim($value);
            if ($value === '') {
                if (! empty($field['required'])) {
                    return $refuse((string) ($field['missing'] ?? 'error_required'), $name);
                }
                continue;
            }
            $attributes[$name] = $value;
        }
        $adds = (array) ($form['sends'] ?? []);
        // The account of the site that holds the name asked: the engine gives it to that account's email alone (name-held)
        if (! empty($adds['held']) && isset($site['held'])) {
            $name = trim(($attributes['firstName'] ?? '').' '.($attributes['lastName'] ?? '')) ?: (string) ($attributes['name'] ?? '');
            ($email = $name === '' ? null : ($site['held'])((string) preg_replace('/\s+/', ' ', $name))) === null || $attributes['held'] = ['email' => $email];
        }
        if (! empty($adds['confirmEmail']) && ! ($site['confirm'] ?? true)) {
            return ['attributes' => $attributes + ['active' => true], 'refused' => null];
        }
        empty($adds['confirmEmail']) || $attributes += ['confirmEmail' => true];
        if (isset($adds['link']['form'], $site['link'])) {
            $attributes += ['link' => $site['link']((string) $adds['link']['form'])] + (($site['sends'] ?? true) ? [] : ['send' => false]);
        }

        return ['attributes' => $attributes, 'refused' => null];
    }

    /**
     * What a site adds to the changes of the page of an item it posts (x-list `pages`, its `sends`): a new email waits for its
     * confirmation by the link mailed to it (`confirmEmail`, the address of the page of the form it names, no mail on a test site)
     * where the site confirms emails; the changes as they are otherwise.
     *
     * @param array<string,mixed> $page the page of the item (listOf()['pages'][...])
     * @param array<string,mixed> $changes what the form changes
     * @param array{link?: \Closure(string): string, sends?: bool, confirm?: bool} $site as sent() takes it
     * @return array<string,mixed>
     */
    public static function itemSends(array $page, array $changes, array $site = []): array
    {
        $adds = (array) ($page['sends'] ?? []);
        if (! array_key_exists('email', $changes) || empty($adds['confirmEmail']) || ! ($site['confirm'] ?? true)) {
            return $changes;
        }
        $changes += ['confirmEmail' => true];
        if (isset($adds['link']['form'], $site['link'])) {
            $changes += ['link' => $site['link']((string) $adds['link']['form'])] + (($site['sends'] ?? true) ? [] : ['send' => false]);
        }

        return $changes;
    }

    /**
     * The other forms the page of a form leads to (`links` of the form), the ones to show now: one marked `guest` only when
     * nobody is signed in, one marked `open` only while the grid takes new avatars. Each its `form` (the bridge puts the
     * address of the page that shows it), the key of its `label`, and of what is said before it (`intro`, null for none). A
     * page shows one form, never two: the others are these links.
     *
     * @param array<string,mixed> $form
     * @param array{guest?: bool, open?: bool} $now whether nobody is signed in, whether the registration is open (true without)
     * @return list<array{form: string, label: string, intro: ?string}>
     */
    public static function links(array $form, array $now = []): array
    {
        $links = [];
        foreach ((array) ($form['links'] ?? []) as $link) {
            if ((! empty($link['guest']) && ! ($now['guest'] ?? true)) || (! empty($link['open']) && ! ($now['open'] ?? true))) {
                continue;
            }
            $links[] = ['form' => (string) $link['form'], 'label' => (string) $link['label'], 'intro' => isset($link['intro']) ? (string) $link['intro'] : null];
        }

        return $links;
    }

    /**
     * Whether a form is shown to its visitor: the registration never to someone who has an avatar (`for: no-avatar`), another
     * avatar only to someone who has one (`for: avatar`); a form with a `condition` on the settings of a group (`settings`: the
     * avatars) while they meet it (FormView::met()), never when they are not given.
     *
     * @param array<string,mixed> $form
     * @param ?array<string,mixed> $settings the values of the settings the form names (`settings`), null when not read
     */
    public static function shows(array $form, bool $hasAvatar, ?array $settings = null): bool
    {
        $for = $form['for'] ?? null;
        if (($for === 'no-avatar' && $hasAvatar) || ($for === 'avatar' && ! $hasAvatar)) {
            return false;
        }

        return ! isset($form['condition']) || ($settings !== null && FormView::met($form, $settings));
    }

    /**
     * Whether a problem of the operation of a form is one its visitor is never told (`quiet` of the form, the codes: a forgotten
     * password asked for a name nobody has): the site then says what the form says when the operation is done, outcome() of no
     * answer.
     *
     * @param array<string,mixed> $form
     */
    public static function quiet(array $form, string $code): bool
    {
        return in_array($code, (array) ($form['quiet'] ?? []), true);
    }

    /**
     * What a form says once its operation answered: which of its outcomes it is (`done` of the form: `made`, `confirm`,
     * `notSent`, `test`, `sent`, `done`), the key of its text, what the text names (`params`: the name of the avatar first for a
     * form that makes one, the link on a test site), which of them is a link to show as one (`link`, its place), how it went
     * (`level`: success, info, warning), the avatar answered, and what the engine says it did (`notice`), which is shown instead
     * of the text of the key but on a test site, where the text has the link.
     *
     * @param array<string,mixed> $form
     * @param array<string,mixed> $document the answer of the engine
     * @param bool $sends whether the site mails (false: a test site, the link is shown instead)
     * @return array{outcome: string, key: string, params: list<string>, link: ?int, level: string, avatar: array<string,mixed>, notice: ?array<string,mixed>}
     */
    public static function outcome(array $form, array $document, bool $sends = true): array
    {
        $done = (array) ($form['done'] ?? []);
        $data = (array) ($document['data'] ?? []);
        $avatar = (array) ($data['attributes'] ?? $data[0]['attributes'] ?? []);
        $meta = (array) ($document['meta'] ?? []);
        $name = (string) ($avatar['name'] ?? '');
        $link = (string) ($meta['confirmation']['link'] ?? $avatar['link'] ?? '');
        $mailed = ($meta['emailConfirmation'] ?? '') === 'sent';
        $outcome = match (true) {
            // The new email of an avatar confirmed by its link, no avatar made
            isset($done['changed']) && ! empty($meta['emailChanged']) => 'changed',
            // An avatar made with no email to confirm
            isset($done['made']) && ! isset($meta['emailConfirmation']) => 'made',
            ! $sends && isset($done['test']) => 'test',
            isset($done['confirm']) => $mailed || ! isset($done['notSent']) ? 'confirm' : 'notSent',
            isset($done['sent']) => 'sent',
            default => 'done',
        };
        $params = match (true) {
            $outcome === 'changed' => [(string) ($avatar['email'] ?? '')],
            isset($done['made']) => [$name, $link],
            default => [$outcome === 'test' ? $link : $name],
        };
        $notice = $meta['notice'] ?? null;

        return [
            'outcome' => $outcome,
            'key' => (string) ($done[$outcome] ?? 'settings_saved'),
            'params' => $params,
            'link' => $link === '' ? null : (($at = array_search($link, $params, true)) === false ? null : $at),
            'level' => match ($outcome) {
                'made', 'done', 'changed' => 'success',
                'notSent' => 'warning',
                default => 'info',
            },
            'avatar' => $avatar,
            'notice' => $outcome !== 'test' && is_array($notice) && isset($notice['code']) ? $notice : null,
        ];
    }
}
