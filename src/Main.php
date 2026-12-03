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

use kim\present\lib\command\BaseCommand;
use kim\present\lib\command\completion\CompletionRegistry;
use kim\present\lib\command\config\CommandConfigData;
use kim\present\lib\command\overload\NamedOverload;
use kim\present\lib\command\overload\Overload;
use kim\present\lib\command\translator\ClosureMessageTranslator;
use kim\present\libmultilingual\traits\MultilingualPluginTrait;
use pocketmine\command\CommandSender;
use pocketmine\plugin\PluginBase;
use Symfony\Component\Filesystem\Path;

final class Main extends PluginBase{
    use MultilingualPluginTrait;

    private PluginReplacer $replacer;

    protected function onLoad() : void{
        $this->saveDefaultConfig();

        $replacementsDir = Path::join($this->getServer()->getDataPath(), "plugin_replace");
        if(!is_dir($replacementsDir) && !@mkdir($replacementsDir) && !is_dir($replacementsDir)){
            $this->getLogger()->warning("Failed to create the replacement directory $replacementsDir");
        }
    }

    protected function onEnable() : void{
        // Resolve everything now, the server is already shutting down when the shutdown function is called
        $this->replacer = new PluginReplacer(
            Path::join($this->getServer()->getDataPath(), "plugin_replace"),
            $this->getServer()->getPluginPath(),
            $this->getLogger(),
            allowDowngrade: (bool) $this->getConfig()->get("allow-downgrade", false)
        );

        register_shutdown_function($this->replacer->replaceAll(...));

        CompletionRegistry::getInstance()->activate($this);

        $command = new BaseCommand(
            "pluginreplacer",
            $this,
            new CommandConfigData("pluginreplacer", [
                "name" => "pluginreplacer",
                "permission" => "op",
                "aliases" => ["prp"]
            ]),
            new ClosureMessageTranslator(
                function(string $id, array $params, ?CommandSender $sender) : ?string{
                    $translated = $this->translate($id, $params, $sender);
                    return $translated === $id ? null : $translated; // null falls back to the English default
                }
            )
        );
        // /pluginreplacer list
        $command->addOverload((new NamedOverload($command, "list"))->setHandler($this->handleList(...)));
        $command->enableHelp();
        $this->getServer()->getCommandMap()->register($this->getName(), $command);
    }

    /**
     * Shows what will happen to each phar in the replacements directory on shutdown
     *
     * @param array<int|string, mixed> $args
     */
    private function handleList(CommandSender $sender, array $args, Overload $overload) : bool{
        $entries = $this->replacer->plan();
        if(count($entries) === 0){
            $sender->sendMessage($this->translate("pluginreplacer.list.empty", [], $sender));
            return true;
        }

        $sender->sendMessage($this->translate("pluginreplacer.list.header", [count($entries)], $sender));
        foreach($entries as $entry){
            $sender->sendMessage($this->translate(
                "pluginreplacer.list.entry." . lcfirst($entry->status->name),
                [
                    $entry->pluginName ?? basename($entry->path),
                    $entry->installedVersion ?? "",
                    $entry->newVersion ?? ""
                ],
                $sender
            ));
        }
        return true;
    }
}
