<?php

namespace App\Services\Authorization;

enum Allow: int
{
    case ADD = 1;
    case DELETE = 2;
    case EDIT = 4;
    case LIST = 8;
    case ADMIN = 16;
    case VIEW = 32;
    case SEARCH = 64;
    case IMPORT = 128;
    case LOOKUP = 256;
    case PUSH = 512;
    case EXPORT = 1024;
    case ALL = 2047;
    case DENY = 2048;

    /**
     * Convert a privilege name, enum case, or integer bitmask to its value.
     */
    public static function getPrivilege(string|self|int $privilege): int
    {
        if ($privilege instanceof self) {
            return $privilege->value;
        }

        if (is_int($privilege)) {
            return $privilege;
        }

        $name = strtoupper(trim($privilege));

        foreach (self::cases() as $case) {
            if ($case->name === $name) {
                return $case->value;
            }
        }

        return 0;
    }
}
