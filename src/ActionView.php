<?php

namespace W4OS\Views;

/**
 * An action a viewer may do on a row or an item: its name, the catalog key of its text, the key of the question to ask before
 * (`ask`), whether it is to be marked (it is asked), the ways it is done the viewer chooses among with that question (`choices`:
 * name, label, attributes, the default one), and its description in the contract (for its request, Rows::request()).
 */
final readonly class ActionView
{
    /** @param array<string,mixed> $definition the action as the contract gives it */
    public function __construct(
        public string $name,
        public string $label,
        public ?string $ask,
        public bool $danger,
        public array $definition,
        public array $choices = [],
    ) {}

    /** @param array<string,mixed> $action an action of the contract */
    public static function of(array $action): self
    {
        $ask = isset($action['ask']) ? (string) $action['ask'] : null;

        return new self((string) $action['name'], (string) ($action['label'] ?? 'action_'.$action['name']), $ask, $ask !== null, $action, array_values((array) ($action['choices'] ?? [])));
    }

    /**
     * What the way chosen adds to the body of an action (`choices`): the one named when the action offers it, else its default;
     * nothing for an action that offers none.
     *
     * @param array<string,mixed> $action
     * @return array<string,mixed>
     */
    public static function chosen(array $action, ?string $name = null): array
    {
        $choices = array_values(array_filter((array) ($action['choices'] ?? []), 'is_array'));
        $named = array_values(array_filter($choices, fn (array $choice) => ($choice['name'] ?? null) === $name));
        $default = array_values(array_filter($choices, fn (array $choice) => ! empty($choice['default'])));

        return (array) (($named[0] ?? $default[0] ?? $choices[0] ?? [])['attributes'] ?? []);
    }
}
