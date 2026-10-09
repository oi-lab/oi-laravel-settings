<?php

namespace OiLab\OiLaravelSettings\Facades;

use Illuminate\Support\Facades\Facade;
use OiLab\OiLaravelSettings\MailTemplateManager;

/**
 * @method static \OiLab\OiLaravelSettings\Support\MailTemplateRegistry registry()
 * @method static \OiLab\OiLaravelSettings\Data\MailContent content(string $key, string|int|null $scope = null)
 * @method static \OiLab\OiLaravelSettings\Enums\TemplateSource source(string $key, string|int|null $scope = null)
 * @method static \OiLab\OiLaravelSettings\Data\MailContent render(string $key, array $variables = [], string|int|null $scope = null)
 * @method static \OiLab\OiLaravelSettings\Data\MailContent preview(string $key, string|int|null $scope = null, ?\OiLab\OiLaravelSettings\Data\MailContent $content = null)
 * @method static void save(string $key, \OiLab\OiLaravelSettings\Data\MailContent $content, string|int|null $scope = null)
 * @method static void reset(string $key, string|int|null $scope = null)
 * @method static string type()
 *
 * @see MailTemplateManager
 */
class MailTemplates extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return MailTemplateManager::class;
    }
}
