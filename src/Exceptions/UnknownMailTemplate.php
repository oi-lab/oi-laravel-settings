<?php

namespace OiLab\OiLaravelSettings\Exceptions;

use InvalidArgumentException;

class UnknownMailTemplate extends InvalidArgumentException
{
    public static function key(string $key): self
    {
        return new self("No mail template is defined under the key [{$key}].");
    }
}
