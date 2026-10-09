<?php

namespace OiLab\OiLaravelSettings\Data;

/**
 * A `:placeholder` a template may use: its name (without the colon), what it
 * holds, and an example value used by previews.
 */
readonly class TemplateVariable
{
    public function __construct(
        public string $name,
        public string $description,
        public ?string $example = null,
    ) {}

    /**
     * @return array{name: string, description: string, example: ?string}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'example' => $this->example,
        ];
    }
}
