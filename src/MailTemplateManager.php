<?php

namespace OiLab\OiLaravelSettings;

use OiLab\OiLaravelSettings\Data\MailContent;
use OiLab\OiLaravelSettings\Data\MailTemplateDefinition;
use OiLab\OiLaravelSettings\Enums\TemplateSource;
use OiLab\OiLaravelSettings\Exceptions\UnknownMailTemplate;
use OiLab\OiLaravelSettings\Support\MailTemplateRegistry;

/**
 * Resolves, renders and edits the mail templates of the registry.
 *
 * The content of a template is read layer by layer: the scope's own override,
 * then the global override (scope = null), then the definition's default. An
 * override is a setting stored under the template key with the mail type.
 *
 * Every method takes its scope explicitly (null = global): a queued mail has no
 * authenticated user, so relying on the current scope would silently skip the
 * override of the recipient's scope.
 */
class MailTemplateManager
{
    public function __construct(
        protected SettingsManager $settings,
        protected MailTemplateRegistry $registry,
    ) {}

    public function registry(): MailTemplateRegistry
    {
        return $this->registry;
    }

    /**
     * The raw content of a template for a scope, placeholders left untouched.
     *
     * @throws UnknownMailTemplate
     */
    public function content(string $key, string|int|null $scope = null): MailContent
    {
        $definition = $this->registry->get($key);

        foreach ($this->layers($definition, $scope) as $layer) {
            $stored = $this->settings->own($key, scope: $layer);

            if ($stored instanceof MailContent) {
                return $stored;
            }
        }

        return $definition->default;
    }

    /**
     * Where the content of a template comes from for a scope.
     *
     * @throws UnknownMailTemplate
     */
    public function source(string $key, string|int|null $scope = null): TemplateSource
    {
        $definition = $this->registry->get($key);

        foreach ($this->layers($definition, $scope) as $layer) {
            if ($this->settings->own($key, scope: $layer) instanceof MailContent) {
                return $layer === null ? TemplateSource::Global : TemplateSource::Scope;
            }
        }

        return TemplateSource::Default;
    }

    /**
     * The content of a template for a scope with every placeholder replaced:
     * the global variables first, then the given ones (which win).
     *
     * @param  array<string, string|int|float|null>  $variables
     *
     * @throws UnknownMailTemplate
     */
    public function render(string $key, array $variables = [], string|int|null $scope = null): MailContent
    {
        return $this->content($key, $scope)->replaceVariables(
            array_map(fn ($value): string => (string) $value, [...$this->registry->globalValues(), ...$variables]),
        );
    }

    /**
     * The content of a template rendered with the example value of each of its
     * variables, for a preview.
     *
     * @throws UnknownMailTemplate
     */
    public function preview(string $key, string|int|null $scope = null, ?MailContent $content = null): MailContent
    {
        $definition = $this->registry->get($key);

        $examples = [];

        foreach ($definition->variables as $variable) {
            $examples[$variable->name] = $variable->example ?? ':'.$variable->name;
        }

        return ($content ?? $this->content($key, $scope))->replaceVariables([...$this->registry->globalValues(), ...$examples]);
    }

    /**
     * Store the override of a template for a scope.
     *
     * @throws UnknownMailTemplate
     */
    public function save(string $key, MailContent $content, string|int|null $scope = null): void
    {
        $definition = $this->assertWritable($key, $scope);

        $this->settings->set($key, $this->cast($content), type: $this->type(), label: $definition->label, scope: $scope);
    }

    /**
     * Remove the override of a template for a scope, so the next layer applies.
     *
     * @throws UnknownMailTemplate
     */
    public function reset(string $key, string|int|null $scope = null): void
    {
        $this->assertWritable($key, $scope);

        $this->settings->delete($key, scope: $scope);
    }

    /**
     * The setting type mail overrides are stored with.
     */
    public function type(): string
    {
        return (string) config('oi-laravel-settings.mail_templates.type', 'mail');
    }

    /**
     * The scopes to read, most specific first.
     *
     * @return array<int, string|int|null>
     */
    protected function layers(MailTemplateDefinition $definition, string|int|null $scope): array
    {
        return $scope === null || ! $definition->scopeOverridable ? [null] : [$scope, null];
    }

    /**
     * @throws UnknownMailTemplate
     */
    protected function assertWritable(string $key, string|int|null $scope): MailTemplateDefinition
    {
        $definition = $this->registry->get($key);

        if ($scope !== null && ! $definition->scopeOverridable) {
            throw new \LogicException("The mail template [{$key}] only has a global version.");
        }

        return $definition;
    }

    /**
     * The content as an instance of the value object registered for the mail
     * type, which the host may have replaced with its own subclass.
     */
    protected function cast(MailContent $content): MailContent
    {
        $class = OiLaravelSettings::types()[$this->type()] ?? MailContent::class;

        return $content instanceof $class ? $content : $class::from($content->toArray());
    }
}
