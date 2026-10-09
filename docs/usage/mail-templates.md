---
title: Mail templates
description: Editable mail templates with defaults, scoped overrides and variables
section: usage
order: 6
---

# Mail templates

The application and its packages declare their editable mails in the
`MailTemplateRegistry`. Each definition ships a default `MailContent`; an admin
screen stores overrides as `mail` settings, globally or for one scope.

```mermaid
flowchart LR
    A[render key, scope] --> B{scope owns an override?}
    B -- yes --> R[content]
    B -- no --> C{global override?}
    C -- yes --> R
    C -- no --> D[definition default] --> R
    R --> S[":variables replaced"]
```

## Defining templates

Define them in a service provider's `boot()` method:

```php
use OiLab\OiLaravelSettings\Data\MailContent;
use OiLab\OiLaravelSettings\Data\MailTemplateDefinition;
use OiLab\OiLaravelSettings\Data\TemplateVariable;
use OiLab\OiLaravelSettings\Support\MailTemplateRegistry;

$this->app->make(MailTemplateRegistry::class)->define(new MailTemplateDefinition(
    key: 'MAILS.WELCOME',
    label: 'Bienvenue',
    default: new MailContent(
        subject: 'Bienvenue sur :app_name',
        body: "Bonjour :firstname,\n\nVotre compte est prêt.",
        actionLabel: 'Se connecter',
        actionUrl: ':login_url',
    ),
    variables: [
        new TemplateVariable('firstname', 'Prénom', 'Camille'),
        new TemplateVariable('login_url', 'Lien de connexion', 'https://example.com/login'),
    ],
    group: 'Comptes',
));
```

Set `scopeOverridable: false` for a template that must have a single, global
version: a scope never reads nor writes its own.

## Rendering

```php
use OiLab\OiLaravelSettings\Facades\MailTemplates;

$mail = MailTemplates::render('MAILS.WELCOME', [
    'firstname' => $user->first_name,
    'login_url' => route('login'),
], scope: $user->team_id);

$mail->subject; // placeholders replaced
```

Pass the scope explicitly. A queued mail has no authenticated user, so the
current scope would miss the recipient's override.

Substitution is a single `strtr` pass. A value containing `:something` is never
expanded again, and the longest placeholder wins (`:ticket_url` before
`:ticket`). `:app_name` and `:app_url` are always available. Declare more
globals with `MailTemplateRegistry::global(TemplateVariable, Closure)`.

## Editing

| Method | Purpose |
| --- | --- |
| `content($key, $scope)` | Raw content for a scope, placeholders untouched |
| `source($key, $scope)` | `TemplateSource::Scope`, `Global` or `Default` |
| `save($key, $content, $scope)` | Store the override of a scope (`null` = global) |
| `reset($key, $scope)` | Remove that override so the next layer applies |
| `preview($key, $scope, $content)` | Render with each variable's example value |

Overrides are stored under the template key with the `mail` type
(`config('oi-laravel-settings.mail_templates.type')`). That type must map to
`MailContent` or a subclass in the type registry.
