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

use pocketmine\command\CommandSender;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
use pocketmine\utils\TextFormat as C;
use pocketmine\world\Position;
use function array_chunk;
use function count;
use function date;
use function implode;
use function strtolower;

final class Main extends PluginBase{

	public const PREFIX = C::YELLOW . "[Logger] " . C::RESET;

	/** Most records shown at once: a book holds 50 pages, with two records on each. */
	private const MAX_RESULTS = 100;
	private const MAX_CHAT_RESULTS = 8;

	private ?Database $database = null;
	/** @var array<string, true> */
	private array $inspecting = [];
	/** @var array<string, Position> */
	private array $firstPositions = [];

	protected function onEnable() : void{
		$this->database = new Database($this->getDataFolder() . "log.db");
		$this->getServer()->getPluginManager()->registerEvents(new EventListener($this), $this);
		$this->getServer()->getCommandMap()->register("logger", new LogCommand($this));
		$this->getScheduler()->scheduleRepeatingTask(new ClosureTask(fn() => $this->getDatabase()->flush()), 20);
	}

	protected function onDisable() : void{
		if($this->database === null){
			return;
		}
		//the server disables plugins before it disconnects players, so no quit event arrives for them
		foreach($this->getServer()->getOnlinePlayers() as $player){
			$this->database->playerSeen(strtolower($player->getName()));
		}
		$this->database->close();
		$this->database = null;
	}

	public function getDatabase() : Database{
		return $this->database ?? throw new \LogicException("The database is not open");
	}

	public function isInspecting(Player $player) : bool{
		return isset($this->inspecting[$player->getName()]);
	}

	/** @return bool whether inspect mode is now on */
	public function toggleInspecting(Player $player) : bool{
		if($this->isInspecting($player)){
			unset($this->inspecting[$player->getName()]);
			return false;
		}
		return $this->inspecting[$player->getName()] = true;
	}

	public function setFirstPosition(Player $player) : void{
		$this->firstPositions[$player->getName()] = $player->getPosition();
	}

	public function getFirstPosition(Player $player) : ?Position{
		$position = $this->firstPositions[$player->getName()] ?? null;
		return $position !== null && $position->isValid() ? $position : null;
	}

	public function forget(Player $player) : void{
		unset($this->inspecting[$player->getName()], $this->firstPositions[$player->getName()]);
	}

	/** Players get the results in a book if they have room for it, and the console gets them as text. */
	public function showResults(CommandSender $sender, Area $area) : void{
		$total = $this->getDatabase()->count($area);
		if($total === 0){
			$sender->sendMessage(self::PREFIX . C::RED . "Nothing has been logged there.");
			return;
		}
		if(!$sender instanceof Player){
			$this->showInChat($sender, $area, self::MAX_RESULTS);
			return;
		}

		$records = $this->getDatabase()->find($area, self::MAX_RESULTS);
		$book = VanillaItems::WRITTEN_BOOK()->setTitle("Block log")->setAuthor("Logger");
		foreach(array_chunk($records, 2) as $page => $pair){
			$lines = [];
			foreach($pair as $record){
				$lines[] = C::DARK_BLUE . self::formatTime($record["time"]) . "\n" . C::DARK_GREEN . $record["player"] . C::BLACK . " " . self::describe($record) .
					"\n" . C::DARK_GRAY . $record["x"] . " " . $record["y"] . " " . $record["z"] . C::RESET;
			}
			$book->setPageText($page, implode("\n\n", $lines));
		}
		if(!$sender->getInventory()->canAddItem($book)){
			$this->showInChat($sender, $area);
			$sender->sendMessage(self::PREFIX . "Free an inventory slot to get the results in a book.");
			return;
		}
		$sender->getInventory()->addItem($book);
		$sender->sendMessage(self::PREFIX . "Found $total records. " . ($total > self::MAX_RESULTS ? "The newest " . count($records) . " are" : "They're") . " in the book you've been given.");
	}

	public function showInChat(CommandSender $sender, Area $area, int $limit = self::MAX_CHAT_RESULTS) : void{
		$total = $this->getDatabase()->count($area);
		if($total === 0){
			$sender->sendMessage(self::PREFIX . C::RED . "Nothing has been logged there.");
			return;
		}
		$records = $this->getDatabase()->find($area, $limit);
		$sender->sendMessage(self::PREFIX . "Showing " . count($records) . " of $total records, newest first:");
		foreach($records as $record){
			$sender->sendMessage(C::AQUA . self::formatTime($record["time"]) . C::GOLD . " " . $record["player"] . C::RESET . " " . self::describe($record) .
				C::GREEN . " at " . $record["x"] . " " . $record["y"] . " " . $record["z"]);
		}
	}

	public static function formatTime(int $time) : string{
		return date("Y-m-d H:i:s", $time);
	}

	/** @param array<string, int|string|null> $record */
	private static function describe(array $record) : string{
		return match(Action::from($record["action"])){
			Action::Placed => "placed " . $record["object"],
			Action::Broke => "broke " . $record["object"],
			Action::Put => "put " . $record["amount"] . "x " . $record["object"] . " into " . $record["container"],
			Action::Took => "took " . $record["amount"] . "x " . $record["object"] . " from " . $record["container"]
		};
	}
}
