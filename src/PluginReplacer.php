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

use Symfony\Component\Filesystem\Exception\FileNotFoundException;
use Symfony\Component\Filesystem\Path;

use function copy;
use function file_exists;
use function is_array;
use function is_dir;
use function is_file;
use function is_scalar;
use function preg_replace;
use function rename;
use function scandir;
use function str_ends_with;
use function strtolower;
use function unlink;
use function yaml_parse;

/**
 * Replaces the plugin phars in the plugins directory with the ones in the replacements directory
 */
final class PluginReplacer{

    public function __construct(
        /** The directory where the replacement plugins are stored */
        private readonly string $replacementsDir,
        /** The directory where the plugins are installed */
        private readonly string $pluginsDir,
        private readonly \Logger $logger
    ){}

    public function replaceAll() : void{
        // Pass if the replacement directory does not exist
        if(!is_dir($this->replacementsDir)){
            return;
        }

        $replacementFiles = @scandir($this->replacementsDir);
        $pluginFiles = @scandir($this->pluginsDir);
        if($replacementFiles === false || $pluginFiles === false){
            return;
        }

        $oldPluginMap = [];
        foreach($pluginFiles as $file){
            if(!str_ends_with($file, ".phar")){
                continue;
            }

            // Get plugin info of existing plugin
            $path = Path::join($this->pluginsDir, $file);
            try{
                [$pluginName] = self::readPluginInfo($path);
            }catch(\Exception){
                $this->logger->warning("Failed to get plugin info from $path");
                continue;
            }

            // Store plugin info
            $oldPluginMap[strtolower($pluginName)] = $path;
        }

        foreach($replacementFiles as $file){
            if(!str_ends_with($file, ".phar")){
                continue;
            }

            // Get plugin info of replacement plugin
            $path = Path::join($this->replacementsDir, $file);
            try{
                [$pluginName, $pluginVersion] = self::readPluginInfo($path);
            }catch(\Exception){
                $this->logger->error("Failed to get plugin info from $path");
                continue;
            }

            // Delete old plugins
            $oldPluginPath = $oldPluginMap[strtolower($pluginName)] ?? null;
            if($oldPluginPath !== null && file_exists($oldPluginPath) && !unlink($oldPluginPath)){
                $this->logger->error("Failed to delete old plugin $pluginName");
                continue;
            }

            // Replace new plugins
            $newPluginPath = Path::join($this->pluginsDir, self::getPluginFileName($pluginName, $pluginVersion));
            if(!rename($path, $newPluginPath)){
                if(!copy($path, $newPluginPath)){
                    $this->logger->error("Failed to replace plugin $pluginName");
                    continue;
                }

                $this->logger->warning("Failed to replace plugin $pluginName, copied instead");
            }
            $this->logger->info("Replaced plugin $pluginName");
        }
    }

    /**
     * Returns the file name of the installed plugin phar. Characters that are not safe in a file name are replaced.
     */
    public static function getPluginFileName(string $pluginName, string $pluginVersion) : string{
        $name = preg_replace("/[^A-Za-z0-9_.+-]/", "_", "{$pluginName}_v$pluginVersion");
        return "$name.phar";
    }

    /**
     * Get plugin name and version from phar file
     *
     * @return string[] Returns [plugin name, plugin version] when successfully parse the plugin.yml
     * @phpstan-return array{string, string}
     *
     * @throws FileNotFoundException if the phar or its plugin.yml does not exist
     * @throws \InvalidArgumentException if the plugin.yml has no name or version
     */
    public static function readPluginInfo(string $pharPath) : array{
        if(!is_file($pharPath)){
            throw new FileNotFoundException("Not found file in $pharPath");
        }
        $phar = new \Phar($pharPath);

        if(!$phar->offsetExists("plugin.yml")){
            throw new FileNotFoundException("Not found plugin.yml in $pharPath/plugin.yml");
        }

        $pluginYml = @yaml_parse($phar->offsetGet("plugin.yml")->getContent());
        if(
            !is_array($pluginYml) ||
            !isset($pluginYml["name"], $pluginYml["version"]) ||
            !is_scalar($pluginYml["name"]) ||
            !is_scalar($pluginYml["version"])
        ){
            throw new \InvalidArgumentException("Invalid plugin.yml in $pharPath/plugin.yml");
        }
        // The version may be parsed as a number by YAML, like "1.0"
        return [(string) $pluginYml["name"], (string) $pluginYml["version"]];
    }
}
