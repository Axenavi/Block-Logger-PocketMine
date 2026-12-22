<img src="assets/icon.png" width="128" alt="">

# Block Logger

[![Build](https://github.com/Axenavi/Block-Logger-PocketMine/actions/workflows/build.yml/badge.svg)](https://github.com/Axenavi/Block-Logger-PocketMine/actions/workflows/build.yml)

A PocketMine-MP 5 plugin that records who placed and broke blocks, and who moved items in and out of containers. Use it to find out who griefed a build or emptied a chest.

## What it logs

- Blocks placed and broken by players
- Items put into or taken from chests, trapped chests, barrels, furnaces, hoppers, brewing stands and shulker boxes
- When each player first joined, last joined and was last seen

It doesn't log explosions, fire, or items moved by hoppers, and it can't undo changes.

## Install

1. Download `Logger.phar` from the [latest release](https://github.com/Axenavi/Block-Logger-PocketMine/releases/latest).
2. Copy it into your server's `plugins` folder.
3. Restart the server.

It needs PocketMine-MP 5 and was tested on 5.44.3.

## Commands

All commands need the `logger.command.log` permission, which operators have by default. `/wts` works as well as `/log`.

| Command | What it does |
| --- | --- |
| `/log inspect` | Turns inspect mode on or off. While it's on, tap a block or container to see its history. |
| `/log pos1` and `/log pos2` | Mark two opposite corners and search everything between them. |
| `/log query <x> <y> <z> <x2> <y2> <z2> [world]` | Searches the area between two positions. |
| `/log player <name>` | Shows when a player first joined and was last seen. |
| `/log reset` | Deletes the block and container log. Console only, and it asks you to confirm. |

Area searches give players a book with the newest 100 records. The console gets them as text.

## Data

Records are kept in `plugin_data/Logger/log.db`, an SQLite database. Times use the server's time zone, which you can set with `date.timezone` in `php.ini`.

## Credits and license

Based on [WhatTheServer](https://github.com/PatheticMing/WhatTheServer) by XdmingXD, and updated for PocketMine-MP 5 by [Axenavi](https://github.com/Axenavi).

Licensed under the GNU General Public License v3.0, the same as the original. See [LICENSE](LICENSE).

## Build it yourself

With PHP 8, run `php -d phar.readonly=0 build.php Logger.phar` in this folder.
