<?php

/**
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author       PresentKim (debe3721@gmail.com)
 * @link         https://github.com/PresentKim
 * @license      https://www.gnu.org/licenses/lgpl-3.0 LGPL-3.0 License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 *
 * @noinspection PhpUnused
 */

declare(strict_types=1);


namespace kim\present\pluginreplacer;

/** What happens to a phar waiting in the replacements directory */
enum ReplacementStatus{
    /** The plugin is not installed yet, it is installed as is */
    case Install;
    /** The installed plugin is replaced */
    case Replace;
    /** The phar has a lower version than the installed plugin and downgrades are not allowed */
    case SkipDowngrade;
    /** The plugin.yml of the phar could not be read */
    case SkipUnreadable;

    public function isSkipped() : bool{
        return $this === self::SkipDowngrade || $this === self::SkipUnreadable;
    }
}
