<?php

namespace W4OS\Views;

/**
 * A notice of the engine as HTML, the same in every bridge: what it says on its first line, then one line a choice or a command,
 * a command as code, so that it is copied as it is.
 *
 *     Notice::html("The module gloebit is not enabled.\nsudo opensim module enable gloebit\nOr leave the setting out");
 *     // The module gloebit is not enabled.<br><code class="w4os-command">sudo opensim module enable gloebit</code><br>Or leave the setting out
 *
 * A line after the first is a command when it starts with the name of one (small letters: opensim, sudo); a choice or a step by
 * hand starts with a capital, in every language. The text is the one shown: translated, its values put in. Everything is escaped;
 * the result goes inside the element of the bridge (a paragraph, an alert).
 */
final class Notice
{
    /**
     * The notice as HTML: its lines, each on its own, the commands as code.
     *
     * @param bool $continued the lines that follow a first line shown elsewhere: each may be a command
     */
    public static function html(string $text, bool $continued = false): string
    {
        $lines = array_values(array_filter(array_map('trim', explode("\n", $text)), static fn (string $line): bool => $line !== ''));
        $html = [];
        foreach ($lines as $position => $line) {
            $html[] = ($continued || $position > 0) && self::isCommand($line) ? '<code class="w4os-command">'.self::escape($line).'</code>' : self::escape($line);
        }

        return implode('<br>', $html);
    }

    /** Whether a line after the first one is a command: it starts with the name of one, in small letters. */
    public static function isCommand(string $line): bool
    {
        return preg_match('/^[a-z][a-z0-9._-]*(\s|$)/', $line) === 1;
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
