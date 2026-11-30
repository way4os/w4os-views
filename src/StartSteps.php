<?php

namespace W4OS\Views;

/**
 * The steps of a newcomer (the shortcode getting-started, `part: start` of x-shortcodes), the same on every site: create the
 * avatar, add the grid to the viewer, log in; each done, the next one to do, or still to do. A bridge draws them its own way.
 */
final class StartSteps
{
    /**
     * The steps and their state: done, next (the one to do now) or todo. The avatar is done once signed in; adding the grid to the
     * viewer and logging in are done once the avatar has logged in-world (a viewer that logs in has the grid). Registration
     * closed ($open false), a visitor has no avatar to create: no such step (the managers create the avatars).
     *
     * @param ?bool $visited whether the avatar has logged in-world, null when the engine does not say
     * @return list<array{step: string, state: string}>
     */
    public static function of(bool $signedIn, ?bool $visited, bool $open = true): array
    {
        $done = ['avatar' => $signedIn, 'viewer' => $signedIn && $visited === true, 'login' => $signedIn && $visited === true];
        ! $open && ! $signedIn && $done = array_diff_key($done, ['avatar' => true]);
        $steps = [];
        $next = false;
        foreach ($done as $step => $isDone) {
            $steps[] = ['step' => $step, 'state' => $isDone ? 'done' : ($next ? 'todo' : 'next')];
            $isDone || $next = true;
        }

        return $steps;
    }

    /**
     * The steps as a section, the same on every site: its title, the site's text above them and under them, each step with the
     * link that does it, the one to do now standing out, the ones done marked.
     *
     * @param list<array{step: string, state: string}> $steps of()
     * @param array{avatar?: ?string, profile?: ?string, register?: ?string, signIn?: string, uri?: string, place?: array<string,mixed>, addGrid?: ?string, client?: string, title?: string, level?: string, content?: string, footer?: string, buttons?: array<string,string>} $site
     *     what the site knows: the name of the avatar signed in and its profile page, the pages of the registration and of the
     *     sign-in, the login URI of the grid and its place (TeleportLink::of()), the link that adds the grid to a viewer, the
     *     client; the title and the level of the section, the HTML of its texts above and under the steps; the classes its theme
     *     gives its buttons (Link: `primary`, `button`)
     * @param \Closure(string $key, list<scalar> $vars = []): string $t the text of a key of the catalog
     */
    public static function html(array $steps, array $site, \Closure $t): string
    {
        $e = fn (string $text) => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $level = preg_match('/^h[1-6]$/', (string) ($site['level'] ?? '')) === 1 ? (string) $site['level'] : 'h2';
        $uri = (string) ($site['uri'] ?? '');
        $theme = array_map('strval', (array) ($site['buttons'] ?? []));
        $link = fn (string $href, string $text, string $kind, string $class = '') => Link::html($href, $text, $kind, $class, $theme);
        $items = '';
        foreach ($steps as $item) {
            $kind = $item['state'] === 'next' ? 'primary' : 'button';
            $html = $item['state'] === 'done' ? '<span class="visually-hidden">'.$e($t('start_done')).'</span>' : '';
            if ($item['step'] === 'avatar') {
                $html .= ($site['avatar'] ?? null) !== null
                    ? '<p><a href="'.$e((string) ($site['profile'] ?? '')).'">'.$e($t('start_avatar_done', [(string) $site['avatar']])).'</a></p>'
                    : (($site['register'] ?? null) !== null ? $link((string) $site['register'], $t('start_avatar'), $kind) : $link((string) ($site['signIn'] ?? '/login'), $t('log_in'), $kind));
            } elseif ($item['step'] === 'viewer') {
                // Once the avatar has been in the world, the grid is in its viewer: its login URI alone
                ($site['addGrid'] ?? null) !== null && $item['state'] !== 'done' && $html .= $link((string) $site['addGrid'], $t('start_add_grid'), $kind, 'w4os-add-grid-button');
                $uri === '' || $html .= '<p class="w4os-start-uri">'.TeleportLink::address((array) ($site['place'] ?? []), $uri, (string) ($site['client'] ?? 'browser'), $t, 'addgrid', ['copy']).'</p>';
            } elseif ($item['step'] === 'login' && $uri !== '') {
                $html .= $link('secondlife:///app/login?grid='.rawurlencode($uri), $t($item['state'] === 'done' ? 'start_login_done' : 'start_login'), $kind, 'w4os-login-button');
            }
            $items .= '<li class="w4os-start-step w4os-start-'.$e($item['step']).' is-'.$e($item['state']).'"'.($item['state'] === 'next' ? ' aria-current="step"' : '').'>'.$html.'</li>';
        }
        $content = trim((string) ($site['content'] ?? ''));
        $footer = trim((string) ($site['footer'] ?? ''));

        return '<section class="w4os-start">'
            // Its title: the catalog's when none is given (a page of the site), none when it is empty (a block, a shortcode)
            .(($title = array_key_exists('title', $site) && $site['title'] !== null ? trim((string) $site['title']) : $t('start_title')) === '' ? '' : "<$level class=\"w4os-start-title\">".$e($title)."</$level>")
            .($content === '' ? '' : '<div class="w4os-start-content">'.$content.'</div>')
            .'<ol class="w4os-start-steps">'.$items.'</ol>'
            .($footer === '' ? '' : '<div class="w4os-start-footer">'.$footer.'</div>')
            .'</section>';
    }
}
