<?php

namespace W4OS\Views;

use W4OS\Engine\Client\EngineException;

/**
 * What a site whose connection to its grid is not set says on the pages that need the grid, the same on every site: one plain
 * line to a visitor, no code nor status; to whoever administers the site, what to set and where, as a notice (Notice::html(): the
 * command that writes it as code).
 */
final class Unconnected
{
    /** The command that connects a site from its server, its values as examples. */
    public const COMMAND = 'w4os-site setup --api https://yourgrid.org/api --key <key>';

    /** Whether a failure is the one of a site that has no engine to ask (no address or no key): nothing was asked. */
    public static function is(\Throwable $e): bool
    {
        return $e instanceof EngineException && ! $e->connected;
    }

    /**
     * What it says: the line of a visitor; for whoever administers the site, where its connection is set ($where, the bridge's own
     * place: its settings file, its page) and the command that sets it from the server of the site.
     *
     * @param \Closure(string $key, list<scalar> $vars = []): string $t the text of a key of the catalog
     */
    public static function text(bool $admin, string $where, \Closure $t): string
    {
        return $admin ? $t('site_not_connected')."\n".$t('site_not_connected_where', [$where])."\n".self::COMMAND : $t('site_not_connected');
    }
}
