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

use pocketmine\math\Vector3;
use function max;
use function min;

/** A box of blocks in one world, including both corners. */
final class Area{

	public readonly Vector3 $min;
	public readonly Vector3 $max;

	public function __construct(public readonly string $world, Vector3 $a, Vector3 $b){
		$this->min = new Vector3(min($a->getFloorX(), $b->getFloorX()), min($a->getFloorY(), $b->getFloorY()), min($a->getFloorZ(), $b->getFloorZ()));
		$this->max = new Vector3(max($a->getFloorX(), $b->getFloorX()), max($a->getFloorY(), $b->getFloorY()), max($a->getFloorZ(), $b->getFloorZ()));
	}

	/** @return array<string, int|string> */
	public function toArray() : array{
		return [
			"world" => $this->world,
			"minX" => $this->min->getFloorX(), "maxX" => $this->max->getFloorX(),
			"minY" => $this->min->getFloorY(), "maxY" => $this->max->getFloorY(),
			"minZ" => $this->min->getFloorZ(), "maxZ" => $this->max->getFloorZ()
		];
	}
}
