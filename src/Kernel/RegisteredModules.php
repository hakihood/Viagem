<?php

declare(strict_types=1);

namespace Viagem\Kernel;

use LogicException;

/**
 * Reads the module registration list in config/modules.php.
 */
final class RegisteredModules
{
    private const string FILE = __DIR__ . '/../../config/modules.php';

    /**
     * @return list<Module>
     */
    public static function load(): array
    {
        $modules = require self::FILE;
        if (!is_array($modules)) {
            throw new LogicException('config/modules.php must return a list of modules.');
        }

        $registered = [];
        foreach ($modules as $module) {
            if (!$module instanceof Module) {
                throw new LogicException('config/modules.php must return a list of modules.');
            }

            $registered[] = $module;
        }

        return $registered;
    }
}
