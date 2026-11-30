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
}
