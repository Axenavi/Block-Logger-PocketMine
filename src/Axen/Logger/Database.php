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

use SQLite3;
use SQLite3Stmt;
use function is_int;
use function time;

/**
 * Stores the log in SQLite. Writes are grouped into one transaction and saved by
 * flush(), so that logging many blocks doesn't slow the server down.
 */
final class Database{

	private SQLite3 $db;
	private SQLite3Stmt $insert;
	private bool $dirty = false;

	public function __construct(string $file){
		$this->db = new SQLite3($file);
		$this->db->enableExceptions(true);
		$this->db->busyTimeout(2000);
		$this->db->exec("PRAGMA journal_mode = WAL");
		$this->db->exec("PRAGMA synchronous = NORMAL");
		$this->db->exec("CREATE TABLE IF NOT EXISTS log (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			time INTEGER NOT NULL,
			player TEXT NOT NULL,
			world TEXT NOT NULL,
			x INTEGER NOT NULL,
			y INTEGER NOT NULL,
			z INTEGER NOT NULL,
			action INTEGER NOT NULL,
			object TEXT NOT NULL,
			amount INTEGER NOT NULL,
			container TEXT
		)");
		$this->db->exec("CREATE INDEX IF NOT EXISTS log_position ON log (world, x, z, y)");
		$this->db->exec("CREATE TABLE IF NOT EXISTS players (
			name TEXT PRIMARY KEY,
			operator INTEGER NOT NULL,
			first_join INTEGER NOT NULL,
			last_join INTEGER NOT NULL,
			last_seen INTEGER NOT NULL
		)");
		$this->insert = $this->db->prepare("INSERT INTO log (time, player, world, x, y, z, action, object, amount, container)
			VALUES (:time, :player, :world, :x, :y, :z, :action, :object, :amount, :container)");
	}

	public function log(string $player, string $world, int $x, int $y, int $z, Action $action, string $object, int $amount = 1, ?string $container = null) : void{
		$this->begin();
		$this->run($this->insert, [
			"time" => time(), "player" => $player, "world" => $world, "x" => $x, "y" => $y, "z" => $z,
			"action" => $action->value, "object" => $object, "amount" => $amount, "container" => $container
		]);
	}

	public function playerJoined(string $name, bool $operator) : void{
		$this->begin();
		$this->run($this->db->prepare("INSERT INTO players (name, operator, first_join, last_join, last_seen)
			VALUES (:name, :operator, :now, :now, :now)
			ON CONFLICT (name) DO UPDATE SET operator = :operator, last_join = :now, last_seen = :now"),
			["name" => $name, "operator" => (int) $operator, "now" => time()]);
	}

	public function playerSeen(string $name) : void{
		$this->begin();
		$this->run($this->db->prepare("UPDATE players SET last_seen = :now WHERE name = :name"), ["name" => $name, "now" => time()]);
	}

	/** @return array<string, int|string>|null */
	public function getPlayer(string $name) : ?array{
		return $this->run($this->db->prepare("SELECT * FROM players WHERE name = :name"), ["name" => $name])[0] ?? null;
	}

	public function count(Area $area) : int{
		return (int) $this->run($this->db->prepare("SELECT COUNT(*) AS total FROM log WHERE " . self::IN_AREA), $area->toArray())[0]["total"];
	}

	/**
	 * Returns records newest first.
	 *
	 * @return list<array<string, int|string|null>>
	 */
	public function find(Area $area, int $limit) : array{
		return $this->run($this->db->prepare("SELECT * FROM log WHERE " . self::IN_AREA . " ORDER BY id DESC LIMIT :limit"), $area->toArray() + ["limit" => $limit]);
	}

	/** Deletes the block and container log. Player records are kept. */
	public function reset() : void{
		$this->begin();
		$this->db->exec("DELETE FROM log");
		$this->flush();
	}

	public function flush() : void{
		if($this->dirty){
			$this->db->exec("COMMIT");
			$this->dirty = false;
		}
	}

	public function close() : void{
		$this->flush();
		$this->insert->close();
		$this->db->close();
	}

	private const IN_AREA = "world = :world AND x BETWEEN :minX AND :maxX AND y BETWEEN :minY AND :maxY AND z BETWEEN :minZ AND :maxZ";

	private function begin() : void{
		if(!$this->dirty){
			$this->db->exec("BEGIN");
			$this->dirty = true;
		}
	}

	/**
	 * @param array<string, int|string|null> $values
	 * @return list<array<string, int|string|null>>
	 */
	private function run(SQLite3Stmt $statement, array $values) : array{
		foreach($values as $key => $value){
			$statement->bindValue(":" . $key, $value, $value === null ? SQLITE3_NULL : (is_int($value) ? SQLITE3_INTEGER : SQLITE3_TEXT));
		}
		$result = $statement->execute();
		$rows = [];
		if($result->numColumns() > 0){ //fetching from a statement that returns nothing would run it twice
			while(($row = $result->fetchArray(SQLITE3_ASSOC)) !== false){
				$rows[] = $row;
			}
		}
		$result->finalize();
		return $rows;
	}
}
