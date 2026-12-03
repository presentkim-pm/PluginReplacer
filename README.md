<!-- PROJECT BADGES -->
<div align="center">

![Version][version-badge]
[![Stars][stars-badge]][stars-url]
[![License][license-badge]][license-url]

</div>


<!-- PROJECT LOGO -->
<br />
<div align="center">
  <img src="https://raw.githubusercontent.com/presentkim-pm/PluginReplacer/main/assets/icon.png" alt="Logo" width="80" height="80">
  <h3>PluginReplacer</h3>
  <p align="center">
    A plugin that replaces plugin files when the server stops!

[Contact to me][author-discord] · [Report a bug][issues-url] · [Request a feature][issues-url]

  </p>
</div>


<!-- ABOUT THE PROJECT -->

### Overview

- **What it does**
  - Replaces plugin files when the server stops: put the new plugin phar into the `plugin_replace` directory of the
    server and the old version in `plugins` is swapped for it on shutdown.
  - Works well together with [HotPluginReload](https://github.com/presentkim-pm/HotPluginReload).
- **Why it exists**
  - A running server keeps its plugin phars open (and on some systems locked), so the file cannot be overwritten safely
    while it runs. Replacing them as the server shuts down avoids that.

---

### Installation & Requirements

- **Server**
  - [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` or higher (`plugin.yml` `api: [5.51.0]`),
    which uses BedrockProtocol 64 (Bedrock `1.26.60`).
  - PHP `8.4` or higher.
- **Installation**
  - Download `PluginReplacer.phar` from [GitHub Releases][releases-url] and place it into your server's `plugins` directory.
  - Restart the server; the plugin will load automatically according to `plugin.yml`.
- **Old versions**
  - The version for the original [pmmp/PocketMine-MP](https://github.com/pmmp/PocketMine-MP) `5.x` (PHP 8.x) is kept on
    the [`legacy/pmmp-5.44`](https://github.com/presentkim-pm/PluginReplacer/tree/legacy/pmmp-5.44) branch.
- **Development**
  - `composer install` then `composer test` runs the PHPUnit tests.

---

### How To Use

1. Put the new plugin `.phar` into the `plugin_replace` directory next to the server's `plugins` directory
   (created automatically).
2. Stop the server.
3. On shutdown, every phar in `plugin_replace` replaces the installed phar with the same plugin name
   (case-insensitive) and is installed as `{PluginName}_v{version}.phar`.

- The new phar is copied next to the plugins first, then the old phar is moved to `plugin_replace/backup/`.
  If the replacement fails, the old phar is moved back, so a plugin is never lost.
- A replacement with a lower version than the installed plugin is skipped and stays in `plugin_replace`
  (see `allow-downgrade` below).
- A phar without a valid `plugin.yml` (`name` and `version`) is left in `plugin_replace` and an error is logged.
- A plugin that is not installed yet is installed as is.
- Check the result in advance with `/pluginreplacer list`.

---

### Commands

| Command | Permission | Description |
|---|---|---|
| `/pluginreplacer list` (alias `/prp list`) | `pluginreplacer.cmd.list` (default: op) | Shows the phars waiting in `plugin_replace` before you restart |
| `/pluginreplacer help` | `pluginreplacer.cmd.help` (default: op) | Shows the subcommands |

`/pluginreplacer list` shows, for each phar in `plugin_replace`, the plugin name and `installed version -> new version`
(`new install` if it is not installed yet). A phar that will be skipped is marked: a lower version while
`allow-downgrade` is `false`, or a phar whose `plugin.yml` cannot be read. It uses the same check as the shutdown
replacement, so the list is what will actually happen. An empty folder shows a message instead.

Messages follow the language of each player (`eng`, `kor`). `pluginreplacer.cmd` is the permission of the whole command.

---

### Configuration

`plugin_data/PluginReplacer/config.yml`

```yaml
# [bool] Whether a replacement with a lower version than the installed plugin is installed.
allow-downgrade: false
```

---

### License

Distributed under the **LGPL 3.0**. See [LICENSE][license-url] for more information.

-----

[author-discord]: https://discordapp.com/users/345772340279508993

[version-badge]: https://img.shields.io/github/v/release/presentkim-pm/PluginReplacer?display_name=tag&style=for-the-badge&label=VERSION

[release-badge]: https://img.shields.io/github/downloads/presentkim-pm/PluginReplacer/total?style=for-the-badge&label=GITHUB%20

[stars-badge]: https://img.shields.io/github/stars/presentkim-pm/PluginReplacer.svg?style=for-the-badge

[license-badge]: https://img.shields.io/github/license/presentkim-pm/PluginReplacer.svg?style=for-the-badge

[stars-url]: https://github.com/presentkim-pm/PluginReplacer/stargazers

[releases-url]: https://github.com/presentkim-pm/PluginReplacer/releases

[issues-url]: https://github.com/presentkim-pm/PluginReplacer/issues

[license-url]: https://github.com/presentkim-pm/PluginReplacer/blob/main/LICENSE

[project-icon]: https://raw.githubusercontent.com/presentkim-pm/PluginReplacer/main/assets/icon.png
