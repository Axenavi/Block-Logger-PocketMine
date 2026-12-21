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

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\command\utils\InvalidCommandSyntaxException;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\plugin\PluginOwned;
use pocketmine\plugin\PluginOwnedTrait;
use pocketmine\utils\TextFormat as C;
use function array_slice;
use function count;
use function floor;
use function implode;
use function is_numeric;
use function strtolower;
use function time;

final class LogCommand extends Command implements PluginOwned{
	use PluginOwnedTrait;

	private const CONFIRM_SECONDS = 30;

	private int $resetAskedAt = 0;

	public function __construct(private readonly Main $plugin){
		parent::__construct("log", "Look up who changed blocks and containers",
			"/log inspect | pos1 | pos2 | query <x> <y> <z> <x2> <y2> <z2> [world] | player <name> | reset", ["wts"]);
		$this->setPermission("logger.command.log");
		$this->owningPlugin = $plugin;
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) : void{
		match(strtolower($args[0] ?? "")){
			"inspect" => $this->inspect($sender),
			"pos1" => $this->position($sender, true),
			"pos2" => $this->position($sender, false),
			"query" => count($args) === 1 ? $this->inspect($sender) : $this->query($sender, array_slice($args, 1)),
			"player" => $this->player($sender, implode(" ", array_slice($args, 1))),
			"reset" => $this->reset($sender),
			default => throw new InvalidCommandSyntaxException()
		};
	}

	private function inspect(CommandSender $sender) : void{
		if(!$sender instanceof Player){
			$sender->sendMessage(Main::PREFIX . C::RED . "Only players can tap blocks. Use /log query instead.");
			return;
		}
		$sender->sendMessage(Main::PREFIX . ($this->plugin->toggleInspecting($sender) ?
			"Inspect mode is on. Tap a block or container to see its history." :
			"Inspect mode is off."));
	}

	private function position(CommandSender $sender, bool $first) : void{
		if(!$sender instanceof Player){
			$sender->sendMessage(Main::PREFIX . C::RED . "Only players can set positions. Use /log query instead.");
			return;
		}
		if($first){
			$this->plugin->setFirstPosition($sender);
			$sender->sendMessage(Main::PREFIX . "Position one set. Go to the opposite corner and use /log pos2.");
			return;
		}
		$start = $this->plugin->getFirstPosition($sender);
		if($start === null){
			$sender->sendMessage(Main::PREFIX . C::RED . "Set the first position with /log pos1.");
		}elseif($start->getWorld() !== $sender->getWorld()){
			$sender->sendMessage(Main::PREFIX . C::RED . "Position one is in another world. Set it again with /log pos1.");
		}else{
			$this->plugin->showResults($sender, new Area($sender->getWorld()->getFolderName(), $start, $sender->getPosition()));
		}
	}

	/** @param list<string> $args */
	private function query(CommandSender $sender, array $args) : void{
		if(count($args) < 6){
			throw new InvalidCommandSyntaxException();
		}
		$numbers = [];
		foreach(array_slice($args, 0, 6) as $value){
			if(!is_numeric($value)){
				throw new InvalidCommandSyntaxException();
			}
			$numbers[] = (int) floor((float) $value);
		}
		$world = implode(" ", array_slice($args, 6));
		if($world === ""){
			$world = $sender instanceof Player ? $sender->getWorld()->getFolderName() : ($sender->getServer()->getWorldManager()->getDefaultWorld()?->getFolderName() ?? "");
		}
		$this->plugin->showResults($sender, new Area($world, new Vector3($numbers[0], $numbers[1], $numbers[2]), new Vector3($numbers[3], $numbers[4], $numbers[5])));
	}

	private function player(CommandSender $sender, string $name) : void{
		if($name === ""){
			throw new InvalidCommandSyntaxException();
		}
		$data = $this->plugin->getDatabase()->getPlayer(strtolower($name));
		if($data === null){
			$sender->sendMessage(Main::PREFIX . C::RED . "No record of a player called '$name'.");
			return;
		}
		$online = $sender->getServer()->getPlayerExact($name) !== null;
		$sender->sendMessage(Main::PREFIX . C::GREEN . $data["name"] . ($online ? " (online)" : C::RED . " (offline)") . C::LIGHT_PURPLE . ($data["operator"] === 1 ? " Operator" : " Player"));
		$sender->sendMessage(C::AQUA . "First joined: " . Main::formatTime($data["first_join"]));
		$sender->sendMessage(C::AQUA . "Last joined: " . Main::formatTime($data["last_join"]));
		$sender->sendMessage(C::GOLD . "Last seen: " . ($online ? "now" : Main::formatTime($data["last_seen"])));
	}

	private function reset(CommandSender $sender) : void{
		if($sender instanceof Player){
			$sender->sendMessage(Main::PREFIX . C::RED . "The log can only be reset from the console.");
			return;
		}
		if(time() - $this->resetAskedAt > self::CONFIRM_SECONDS){
			$this->resetAskedAt = time();
			$sender->sendMessage(Main::PREFIX . C::YELLOW . "This deletes every logged block and container change. Run the command again within " . self::CONFIRM_SECONDS . " seconds to confirm.");
			return;
		}
		$this->resetAskedAt = 0;
		$this->plugin->getDatabase()->reset();
		$sender->sendMessage(Main::PREFIX . "The log has been cleared.");
	}
}
