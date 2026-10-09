<?php

namespace OiLab\OiLaravelSettings\Enums;

/**
 * Where the content of a template comes from, for a given scope.
 */
enum TemplateSource: string
{
    /** The content shipped with the definition. */
    case Default = 'default';

    /** The global override (scope = null). */
    case Global = 'global';

    /** The override owned by the requested scope. */
    case Scope = 'scope';
}
