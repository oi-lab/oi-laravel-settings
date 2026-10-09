<?php

namespace OiLab\OiLaravelSettings\Data;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Example typed setting value: the content of a transactional email.
 *
 * Demonstrates how a Spatie laravel-data object becomes a first-class setting
 * type. Register it (or your own value object) under a type key in
 * config('oi-laravel-settings.types') and the package casts the JSON column to
 * and from this object automatically. Property names map to snake_case keys in
 * the stored JSON.
 */
#[MapInputName(SnakeCaseMapper::class)]
#[MapOutputName(SnakeCaseMapper::class)]
class MailContent extends Data
{
    /**
     * @param  array<int, string>  $attachments
     */
    public function __construct(
        public string $subject = '',
        public string $summary = '',
        public string $body = '',
        public ?string $actionLabel = null,
        public ?string $actionUrl = null,
        public ?string $footer = null,
        public ?string $replyTo = null,
        public array $attachments = [],
    ) {}

    /**
     * Replace :placeholders across the textual fields, returning a new instance.
     *
     * @param  array<string, string>  $variables
     */
    public function replaceVariables(array $variables): self
    {
        $replace = [];

        foreach ($variables as $key => $value) {
            $replace[':'.$key] = (string) $value;
        }

        return new self(
            subject: strtr($this->subject, $replace),
            summary: strtr($this->summary, $replace),
            body: strtr($this->body, $replace),
            actionLabel: $this->actionLabel !== null ? strtr($this->actionLabel, $replace) : null,
            actionUrl: $this->actionUrl !== null ? strtr($this->actionUrl, $replace) : null,
            footer: $this->footer !== null ? strtr($this->footer, $replace) : null,
            replyTo: $this->replyTo !== null ? strtr($this->replyTo, $replace) : null,
            attachments: $this->attachments,
        );
    }

    /**
     * The content as a notification mail. Each paragraph of the body and the
     * footer are escaped, then rendered from Markdown: a value filled into a
     * placeholder can hold neither HTML nor a script.
     */
    public function toMailMessage(): MailMessage
    {
        $message = (new MailMessage)->subject($this->subject);

        if ($this->replyTo !== null && $this->replyTo !== '') {
            $message->replyTo($this->replyTo);
        }

        foreach (preg_split('/\R{2,}/', trim($this->body)) ?: [] as $paragraph) {
            if (trim($paragraph) !== '') {
                $message->line(self::markdown($paragraph));
            }
        }

        if ($this->actionLabel !== null && $this->actionLabel !== '' && $this->actionUrl !== null && $this->actionUrl !== '') {
            $message->action($this->actionLabel, $this->actionUrl);
        }

        if ($this->footer !== null && trim($this->footer) !== '') {
            $message->salutation(self::markdown($this->footer));
        }

        return $message;
    }

    private static function markdown(string $text): HtmlString
    {
        return new HtmlString(trim(Str::markdown(e($text), ['html_input' => 'strip', 'allow_unsafe_links' => false])));
    }
}
