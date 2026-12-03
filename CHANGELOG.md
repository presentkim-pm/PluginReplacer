# Changelog

## 2.2.0 (2026-12-03)

### ✨ Features
- `/pluginreplacer list` (alias `/prp`, permission `pluginreplacer.cmd`, default op) shows the phars waiting in
  `plugin_replace` before the restart: plugin name, installed version -> new version (or new install), and whether it
  is skipped (a downgrade while `allow-downgrade` is `false`, or an unreadable phar). `/pluginreplacer help` lists the
  subcommands. The list uses the same plan as the shutdown replacement.
- Messages are translated per player with libmultilingual (`eng`, `kor`).

### 🔄 Changes
- `PluginReplacer::plan()` returns what happens to each phar; `replaceAll()` follows it.
- Added `presentkim/libcommand` and `presentkim/libmultilingual` as dependencies.

## 2.1.0 (2026-12-01)

### ✨ Features
- A replacement with a lower version than the installed plugin is skipped with a warning. Set `allow-downgrade: true`
  in `config.yml` to install it anyway.

### 🐛 Fixes
- The installed plugin was deleted before the new one was in place, so a failed replacement left the server without
  the plugin. The new phar is now copied next to the plugins first and the old phar is moved to
  `plugin_replace/backup/`; it is moved back if the replacement fails.

## 2.0.0 (2026-11-27)

The Poggit plugin version for the original [pmmp/PocketMine-MP](https://github.com/pmmp/PocketMine-MP) 5.x is kept on the
[`legacy/pmmp-5.44`](https://github.com/presentkim-pm/PluginReplacer/tree/legacy/pmmp-5.44) branch.

### ⚠️ Breaking changes
- Targets [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` (BedrockProtocol 64,
  Bedrock `1.26.60`) and **PHP 8.4+**.
- Distributed as a phar from GitHub Releases instead of Poggit.
- Installed phars are now named with characters other than letters, digits, `_`, `.`, `+` and `-` replaced by `_`.

### 🔄 Changes
- `composer.json` added (Composer is only used for development and testing); `plugin.yml` has
  `src-namespace-prefix` and the sources are flattened into `src/`.
- The replacing logic moved from `Main` into the `PluginReplacer` class.
- PHPUnit tests for the replacing logic, and CI / release workflows.

### 🐛 Fixes
- A `plugin.yml` whose version YAML parses as a number (such as `version: 2.0`) caused a `TypeError`.
- A plugin name or version containing path separators could write outside of the plugins directory.
- A missing / unreadable plugins directory or a `plugin.yml` with invalid YAML raised errors during shutdown.
- A failure to create the `plugin_replace` directory is now logged.
