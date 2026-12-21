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

use pocketmine\block\inventory\BlockInventory;
use pocketmine\block\inventory\EnderChestInventory;
use pocketmine\block\tile\Chest as ChestTile;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\event\inventory\InventoryTransactionEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\inventory\Inventory;
use pocketmine\inventory\TemporaryInventory;
use pocketmine\inventory\transaction\action\SlotChangeAction;
use pocketmine\item\Item;
use function abs;
use function spl_object_id;
use function strtolower;

final class EventListener implements Listener{

	public function __construct(private readonly Main $plugin){}

	/** @priority MONITOR */
	public function onJoin(PlayerJoinEvent $event) : void{
		$player = $event->getPlayer();
		$this->plugin->getDatabase()->playerJoined(strtolower($player->getName()), $player->getServer()->isOp($player->getName()));
	}

	/** @priority MONITOR */
	public function onQuit(PlayerQuitEvent $event) : void{
		$this->plugin->getDatabase()->playerSeen(strtolower($event->getPlayer()->getName()));
		$this->plugin->forget($event->getPlayer());
	}

	/** @priority MONITOR */
	public function onBreak(BlockBreakEvent $event) : void{
		$block = $event->getBlock();
		$pos = $block->getPosition();
		$this->plugin->getDatabase()->log(strtolower($event->getPlayer()->getName()), $pos->getWorld()->getFolderName(),
			$pos->getFloorX(), $pos->getFloorY(), $pos->getFloorZ(), Action::Broke, $block->getName());
	}

	/** @priority MONITOR */
	public function onPlace(BlockPlaceEvent $event) : void{
		$player = $event->getPlayer();
		foreach($event->getTransaction()->getBlocks() as [$x, $y, $z, $block]){
			$this->plugin->getDatabase()->log(strtolower($player->getName()), $player->getWorld()->getFolderName(), $x, $y, $z, Action::Placed, $block->getName());
		}
	}

	/** @priority LOWEST */
	public function onInteract(PlayerInteractEvent $event) : void{
		$player = $event->getPlayer();
		if($event->getAction() !== PlayerInteractEvent::RIGHT_CLICK_BLOCK || !$this->plugin->isInspecting($player)){
			return;
		}
		$event->cancel();

		$pos = $event->getBlock()->getPosition();
		$other = $pos;
		$tile = $pos->getWorld()->getTile($pos);
		if($tile instanceof ChestTile && ($pair = $tile->getPair()) !== null){
			$other = $pair->getPosition();
		}
		$this->plugin->showInChat($player, new Area($pos->getWorld()->getFolderName(), $pos, $other));
	}

	/** @priority MONITOR */
	public function onTransaction(InventoryTransactionEvent $event) : void{
		$transaction = $event->getTransaction();

		//add up the changes for each container, so moving items around inside one isn't logged
		$changes = [];
		foreach($transaction->getActions() as $action){
			if(!$action instanceof SlotChangeAction || !self::isContainer($inventory = $action->getInventory())){
				continue;
			}
			$id = spl_object_id($inventory);
			$changes[$id] ??= ["inventory" => $inventory, "items" => []];
			self::add($changes[$id]["items"], $action->getSourceItem(), -$action->getSourceItem()->getCount());
			self::add($changes[$id]["items"], $action->getTargetItem(), $action->getTargetItem()->getCount());
		}

		$player = strtolower($transaction->getSource()->getName());
		foreach($changes as ["inventory" => $inventory, "items" => $items]){
			$pos = $inventory->getHolder();
			$container = $pos->getWorld()->getBlock($pos)->getName();
			foreach($items as [$item, $amount]){
				if($amount !== 0){
					$this->plugin->getDatabase()->log($player, $pos->getWorld()->getFolderName(), $pos->getFloorX(), $pos->getFloorY(), $pos->getFloorZ(),
						$amount > 0 ? Action::Put : Action::Took, $item->getVanillaName(), abs($amount), $container);
				}
			}
		}
	}

	/** Ender chests are personal, and crafting tables, anvils and so on don't keep their items. */
	private static function isContainer(Inventory $inventory) : bool{
		return $inventory instanceof BlockInventory && !$inventory instanceof EnderChestInventory && !$inventory instanceof TemporaryInventory;
	}

	/** @param list<array{Item, int}> $items */
	private static function add(array &$items, Item $item, int $amount) : void{
		if($item->isNull()){
			return;
		}
		foreach($items as $key => [$known, $total]){
			if($known->canStackWith($item)){
				$items[$key][1] = $total + $amount;
				return;
			}
		}
		$items[] = [$item, $amount];
	}
}
