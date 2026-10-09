<?php

use OiLab\OiLaravelSettings\Data\MailContent;
use OiLab\OiLaravelSettings\Data\MailTemplateDefinition;
use OiLab\OiLaravelSettings\Data\TemplateVariable;
use OiLab\OiLaravelSettings\Enums\TemplateSource;
use OiLab\OiLaravelSettings\Exceptions\UnknownMailTemplate;
use OiLab\OiLaravelSettings\Facades\MailTemplates;
use OiLab\OiLaravelSettings\Facades\Settings;
use OiLab\OiLaravelSettings\Support\MailTemplateRegistry;

beforeEach(function () {
    config(['app.name' => 'Desk']);

    app(MailTemplateRegistry::class)->define(
        new MailTemplateDefinition(
            key: 'MAILS.WELCOME',
            label: 'Bienvenue',
            default: new MailContent(subject: 'Bienvenue :firstname', body: 'Bonjour :firstname, voici :app_name.'),
            variables: [new TemplateVariable('firstname', 'Prénom', 'Camille')],
            group: 'Comptes',
        ),
        new MailTemplateDefinition(
            key: 'MAILS.GLOBAL_ONLY',
            label: 'Global seulement',
            default: new MailContent(subject: 'Défaut', body: 'Défaut'),
            scopeOverridable: false,
        ),
    );
});

it('renders the default content when nothing is stored', function () {
    $mail = MailTemplates::render('MAILS.WELCOME', ['firstname' => 'Lou'], scope: 7);

    expect($mail->subject)->toBe('Bienvenue Lou')
        ->and($mail->body)->toBe('Bonjour Lou, voici Desk.')
        ->and(MailTemplates::source('MAILS.WELCOME', 7))->toBe(TemplateSource::Default);
});

it('reads the scope override, then the global one, then the default', function () {
    MailTemplates::save('MAILS.WELCOME', new MailContent(subject: 'Global', body: 'G'));
    MailTemplates::save('MAILS.WELCOME', new MailContent(subject: 'Équipe 7', body: 'E'), scope: 7);

    expect(MailTemplates::content('MAILS.WELCOME', 7)->subject)->toBe('Équipe 7')
        ->and(MailTemplates::source('MAILS.WELCOME', 7))->toBe(TemplateSource::Scope)
        ->and(MailTemplates::content('MAILS.WELCOME', 8)->subject)->toBe('Global')
        ->and(MailTemplates::source('MAILS.WELCOME', 8))->toBe(TemplateSource::Global)
        ->and(MailTemplates::content('MAILS.WELCOME')->subject)->toBe('Global');
});

it('stores an override as a mail setting labelled after the definition', function () {
    MailTemplates::save('MAILS.WELCOME', new MailContent(subject: 'S', body: 'B'), scope: 7);

    expect(Settings::own('MAILS.WELCOME', scope: 7))->toBeInstanceOf(MailContent::class)
        ->and(Settings::own('MAILS.WELCOME', scope: null))->toBeNull();

    $this->assertDatabaseHas('settings', ['key' => 'MAILS.WELCOME', 'scope' => '7', 'type' => 'mail', 'label' => 'Bienvenue']);
});

it('falls back to the next layer once an override is reset', function () {
    MailTemplates::save('MAILS.WELCOME', new MailContent(subject: 'Global', body: 'G'));
    MailTemplates::save('MAILS.WELCOME', new MailContent(subject: 'Équipe', body: 'E'), scope: 7);

    MailTemplates::reset('MAILS.WELCOME', 7);
    expect(MailTemplates::content('MAILS.WELCOME', 7)->subject)->toBe('Global');

    MailTemplates::reset('MAILS.WELCOME');
    expect(MailTemplates::content('MAILS.WELCOME', 7)->subject)->toBe('Bienvenue :firstname');
});

it('ignores and refuses a scope version of a global-only template', function () {
    Settings::set('MAILS.GLOBAL_ONLY', new MailContent(subject: 'Équipe', body: 'E'), type: 'mail', scope: 7);

    expect(MailTemplates::content('MAILS.GLOBAL_ONLY', 7)->subject)->toBe('Défaut');

    MailTemplates::save('MAILS.GLOBAL_ONLY', new MailContent(subject: 'X', body: 'X'), scope: 7);
})->throws(LogicException::class);

it('previews a template with the example values', function () {
    expect(MailTemplates::preview('MAILS.WELCOME')->body)->toBe('Bonjour Camille, voici Desk.')
        ->and(MailTemplates::preview('MAILS.WELCOME', content: new MailContent(subject: ':firstname', body: ''))->subject)->toBe('Camille');
});

it('lets the given variables win over the globals', function () {
    expect(MailTemplates::render('MAILS.WELCOME', ['app_name' => 'Autre', 'firstname' => 'A'])->body)->toBe('Bonjour A, voici Autre.');
});

it('throws on an unknown key', function () {
    MailTemplates::render('MAILS.NOPE');
})->throws(UnknownMailTemplate::class);

it('turns a content into a notification mail with every value escaped', function () {
    $message = MailTemplates::render('MAILS.WELCOME', ['firstname' => '<script>x</script> **Lou**'])->toMailMessage();

    expect($message->subject)->toBe('Bienvenue <script>x</script> **Lou**')
        ->and((string) $message->introLines[0])->toContain('&lt;script&gt;')->toContain('<strong>Lou</strong>')->not->toContain('<script>');
});
