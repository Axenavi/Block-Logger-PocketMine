<?php

/*
 * Logger - records who placed, broke and moved what on a PocketMine-MP server.
 *
 * Based on WhatTheServer by XdmingXD (https://github.com/PatheticMing/WhatTheServer).
 * Modified by Axenavi: updated for PocketMine-MP 5 in December 2026.
 *
 * This program is free software: you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, version 3. See the LICENSE file.
 */

declare(strict_types=1);
namespace Axen\Logger;

/** What a player did. The numbers are stored in the database, so don't change them. */
enum Action : int{
	case Placed = 1;
	case Broke = 2;
	case Put = 3;
	case Took = 4;
}
