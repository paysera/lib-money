<?php

declare(strict_types=1);

namespace Evp\Component\Money\Internal;

/**
 * @internal
 */
final class InputGuard
{
    const INTEGER_PATTERN = '/^-?\d+\z/';

    const SIGNED_INTEGER_PATTERN = '/^[-+]?\d+\z/';

    const SIGNED_DECIMAL_PATTERN = '/^[-+]?\d+(\.\d+)?\z/';

    const DECIMAL_PATTERN = '/^-?\d+(\.\d+)?\z/';

    const OPERAND_PATTERN = '/^[-+]?(\d+(\.\d*)?|\.\d+)\z/';

    /**
     * @param mixed $value
     *
     * @return mixed
     */
    public static function castStringable($value)
    {
        return is_object($value) && method_exists($value, '__toString') ? (string)$value : $value;
    }

    /**
     * @param mixed $value
     *
     * @return string
     */
    public static function escapeForMessage($value)
    {
        return addcslashes((string)$value, "\0..\37\177\\");
    }
}
