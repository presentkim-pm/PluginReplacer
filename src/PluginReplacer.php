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

/**
 * Replaces the plugin phars in the plugins directory with the ones in the replacements directory
 */
final class PluginReplacer{

    /** The directory in the replacements directory where the replaced plugins are kept */
    public const string BACKUP_DIR = "backup";

    public function __construct(
        /** The directory where the replacement plugins are stored */
        private readonly string $replacementsDir,
        /** The directory where the plugins are installed */
        private readonly string $pluginsDir,
        private readonly \Logger $logger,
        /** Whether a replacement with a lower version than the installed plugin is installed */
        private readonly bool $allowDowngrade = false
    ){}

    /**
     * Reads the replacements directory and decides what happens to each phar in it.
     * {@link replaceAll()} follows this plan, so it is what will be installed on shutdown.
     *
     * @param bool $warnUnreadable whether to log the installed phars whose plugin.yml could not be read
     *
     * @return ReplacementEntry[] in the order of the file names
     */
    public function plan(bool $warnUnreadable = false) : array{
        // Pass if the replacement directory does not exist
        if(!is_dir($this->replacementsDir)){
            return [];
        }

        $replacementFiles = @scandir($this->replacementsDir);
        $pluginFiles = @scandir($this->pluginsDir);
        if($replacementFiles === false || $pluginFiles === false){
            return [];
        }

        $oldPluginMap = [];
        foreach($pluginFiles as $file){
            if(!str_ends_with($file, ".phar")){
                continue;
            }

            // Get plugin info of existing plugin
            $path = Path::join($this->pluginsDir, $file);
            try{
                [$pluginName, $pluginVersion] = self::readPluginInfo($path);
            }catch(\Exception){
                if($warnUnreadable){
                    $this->logger->warning("Failed to get plugin info from $path");
                }
                continue;
            }

            // Store plugin info
            $oldPluginMap[strtolower($pluginName)] = [$path, $pluginVersion];
        }

        $entries = [];
        foreach($replacementFiles as $file){
            if(!str_ends_with($file, ".phar")){
                continue;
            }

            // Get plugin info of replacement plugin
            $path = Path::join($this->replacementsDir, $file);
            try{
                [$pluginName, $pluginVersion] = self::readPluginInfo($path);
            }catch(\Exception){
                $entries[] = new ReplacementEntry($path, ReplacementStatus::SkipUnreadable);
                continue;
            }

            [$oldPluginPath, $oldPluginVersion] = $oldPluginMap[strtolower($pluginName)] ?? [null, null];
            $status = match(true){
                $oldPluginVersion === null => ReplacementStatus::Install,
                !$this->allowDowngrade && self::isDowngrade($oldPluginVersion, $pluginVersion)
                => ReplacementStatus::SkipDowngrade,
                default => ReplacementStatus::Replace
            };
            $entries[] = new ReplacementEntry(
                $path,
                $status,
                $pluginName,
                $pluginVersion,
                $oldPluginPath,
                $oldPluginVersion
            );
        }
        return $entries;
    }

    public function replaceAll() : void{
        foreach($this->plan(warnUnreadable: true) as $entry){
            $path = $entry->path;
            $pluginName = $entry->pluginName;
            $pluginVersion = $entry->newVersion;
            if($pluginName === null || $pluginVersion === null){
                $this->logger->error("Failed to get plugin info from $path");
                continue;
            }

            if($entry->status === ReplacementStatus::SkipDowngrade){
                $this->logger->warning(
                    "Skipped replacing $pluginName v{$entry->installedVersion} with the lower version v$pluginVersion, "
                    . "set allow-downgrade to true to install it"
                );
                continue;
            }
            $newPluginPath = Path::join($this->pluginsDir, self::getPluginFileName($pluginName, $pluginVersion));
            if(!$this->replace($path, $newPluginPath, $entry->installedPath)){
                $this->logger->error("Failed to replace plugin $pluginName, the installed plugin is kept");
                continue;
            }

            $this->logger->info("Replaced plugin $pluginName");
        }
    }

    /**
     * Installs the replacement phar without losing the installed plugin on failure :
     * the new phar is copied next to the plugins first, the old phar is moved to the backup directory,
     * then the copy is renamed into place. The old phar is restored if the last step fails.
     *
     * @return bool whether the new phar is installed
     */
    private function replace(string $replacementPath, string $newPluginPath, ?string $oldPluginPath) : bool{
        // Copy into the plugins directory first, so the final rename stays on the same file system
        $tempPath = Path::join($this->pluginsDir, "." . basename($newPluginPath) . ".tmp");
        if(!@copy($replacementPath, $tempPath)){
            return false;
        }

        $backupPath = null;
        if($oldPluginPath !== null && file_exists($oldPluginPath)){
            $backupPath = $this->backup($oldPluginPath);
            if($backupPath === null){
                @unlink($tempPath);
                return false;
            }
        }

        if(file_exists($newPluginPath)){
            @unlink($newPluginPath); // rename() does not overwrite on Windows
        }
        if(!@rename($tempPath, $newPluginPath)){
            @unlink($tempPath);
            if($backupPath !== null && !@rename($backupPath, $oldPluginPath)){
                $this->logger->critical("Failed to restore $oldPluginPath, a copy is kept in $backupPath");
            }
            return false;
        }

        if(!@unlink($replacementPath)){
            $this->logger->warning("Failed to remove $replacementPath after it was installed");
        }
        return true;
    }

    /**
     * Moves the installed phar into the backup directory, the previous backup of the same file is overwritten.
     *
     * @return string|null the backup path, null if the phar could not be moved
     */
    private function backup(string $pluginPath) : ?string{
        $backupDir = Path::join($this->replacementsDir, self::BACKUP_DIR);
        if(!is_dir($backupDir) && !@mkdir($backupDir) && !is_dir($backupDir)){
            $this->logger->error("Failed to create the backup directory $backupDir");
            return null;
        }

        $backupPath = Path::join($backupDir, basename($pluginPath));
        if(file_exists($backupPath)){
            @unlink($backupPath);
        }
        return @rename($pluginPath, $backupPath) ? $backupPath : null;
    }

    /**
     * Returns whether the new version is lower than the installed version, compared with {@link version_compare()}.
     */
    public static function isDowngrade(string $installedVersion, string $newVersion) : bool{
        return version_compare($newVersion, $installedVersion, "<");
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
