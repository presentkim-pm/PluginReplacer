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

/** One phar waiting in the replacements directory and what will happen to it */
final readonly class ReplacementEntry{

    public function __construct(
        /** The phar path in the replacements directory */
        public string $path,
        public ReplacementStatus $status,
        /** The plugin name, null if the phar is unreadable */
        public ?string $pluginName = null,
        /** The version of the phar, null if the phar is unreadable */
        public ?string $newVersion = null,
        /** The path of the installed phar, null if the plugin is not installed */
        public ?string $installedPath = null,
        /** The version of the installed plugin, null if the plugin is not installed */
        public ?string $installedVersion = null
    ){}
}
