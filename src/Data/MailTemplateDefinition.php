<?php

namespace OiLab\OiLaravelSettings\Data;

/**
 * An editable mail template declared by the application or a package: the
 * setting key its overrides are stored under, the content shipped by default
 * and the variables it may use.
 *
 * A template that is not scope-overridable only has a global layer: a scope
 * never reads nor writes its own version.
 */
readonly class MailTemplateDefinition
{
    /**
     * @param  array<int, TemplateVariable>  $variables
     */
    public function __construct(
        public string $key,
        public string $label,
        public MailContent $default,
        public array $variables = [],
        public ?string $group = null,
        public ?string $description = null,
        public bool $scopeOverridable = true,
    ) {}

    /**
     * @return array{key: string, label: string, group: ?string, description: ?string, scope_overridable: bool, variables: array<int, array{name: string, description: string, example: ?string}>}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'group' => $this->group,
            'description' => $this->description,
            'scope_overridable' => $this->scopeOverridable,
            'variables' => array_map(fn (TemplateVariable $variable): array => $variable->toArray(), $this->variables),
        ];
    }
}
