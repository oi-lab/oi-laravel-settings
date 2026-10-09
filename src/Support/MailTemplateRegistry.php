<?php

namespace OiLab\OiLaravelSettings\Support;

use Closure;
use OiLab\OiLaravelSettings\Data\MailTemplateDefinition;
use OiLab\OiLaravelSettings\Data\TemplateVariable;
use OiLab\OiLaravelSettings\Exceptions\UnknownMailTemplate;

/**
 * The catalogue of editable mail templates. The application and its packages
 * define theirs while booting; nothing is persisted here.
 *
 * Definitions are static, so the registry is safe to keep as a singleton under
 * a long-running server: it is filled at boot and only read afterwards.
 */
class MailTemplateRegistry
{
    /**
     * @var array<string, MailTemplateDefinition>
     */
    protected array $definitions = [];

    /**
     * @var array<string, array{variable: TemplateVariable, value: Closure(): ?string}>
     */
    protected array $globals = [];

    public function __construct()
    {
        $this->global(
            new TemplateVariable('app_name', "Nom de l'application", 'Laravel'),
            fn (): string => (string) config('app.name'),
        );

        $this->global(
            new TemplateVariable('app_url', "URL publique de l'application", 'https://example.com'),
            fn (): string => (string) config('app.url'),
        );
    }

    /**
     * Define (or redefine) one or more templates.
     */
    public function define(MailTemplateDefinition ...$definitions): static
    {
        foreach ($definitions as $definition) {
            $this->definitions[$definition->key] = $definition;
        }

        return $this;
    }

    /**
     * Declare a variable available to every template, with the closure that
     * computes its value at render time.
     *
     * @param  Closure(): ?string  $value
     */
    public function global(TemplateVariable $variable, Closure $value): static
    {
        $this->globals[$variable->name] = ['variable' => $variable, 'value' => $value];

        return $this;
    }

    public function has(string $key): bool
    {
        return isset($this->definitions[$key]);
    }

    /**
     * @throws UnknownMailTemplate
     */
    public function get(string $key): MailTemplateDefinition
    {
        return $this->definitions[$key] ?? throw UnknownMailTemplate::key($key);
    }

    /**
     * Every definition, keyed by setting key, in definition order.
     *
     * @return array<string, MailTemplateDefinition>
     */
    public function all(): array
    {
        return $this->definitions;
    }

    /**
     * @return array<int, string>
     */
    public function keys(): array
    {
        return array_keys($this->definitions);
    }

    /**
     * @return array<int, TemplateVariable>
     */
    public function globals(): array
    {
        return array_values(array_map(fn (array $global): TemplateVariable => $global['variable'], $this->globals));
    }

    /**
     * @return array<string, string>
     */
    public function globalValues(): array
    {
        return array_map(fn (array $global): string => (string) ($global['value'])(), $this->globals);
    }
}
