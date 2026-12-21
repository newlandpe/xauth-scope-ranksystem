<?php

/*
 *
 * __  __    _         _   _       ____
 * \ \/ /   / \  _   _| |_| |__   / ___|  ___ ___  _ __   ___
 *  \  /   / _ \| | | | __| '_ \  \___ \ / __/ _ \| '_ \ / _ \
 *  /  \  / ___ \ |_| | |_| | | |  ___) | (_| (_) | |_) |  __/
 * /_/\_\/_/   \_\__,_|\__|_| |_| |____/ \___\___/| .__/ \___|
 *                                                |_|
 *
 * This program is free software: you can redistribute and/or modify
 * it under the terms of the CSSM Unlimited License v2.0.
 *
 * This license permits unlimited use, modification, and distribution
 * for any purpose while maintaining authorship attribution.
 *
 * The software is provided "as is" without warranty of any kind.
 *
 * @author Serhii Cherneha
 * @link https://chernega.eu.org/
 *
 *
 */

declare(strict_types=1);

namespace ChernegaSergiy\XAuthScope\RankSystem;

use ChernegaSergiy\XAuth\Presentation\Scope\ScopePlugin;
use ChernegaSergiy\XAuth\Domain\Event\FetchScopesEvent;
use Closure;
use IvanCraft623\RankSystem\RankSystem;
use IvanCraft623\RankSystem\session\Session;

use function array_unique;
use function array_values;

final class Main extends ScopePlugin {

    protected function getDefaultScopes(): array {
        return [
            "ranks" => "ranks",
            "rank" => "rank",
            "permissions" => "permissions",
        ];
    }

    protected function resolveScopes(FetchScopesEvent $event): void {
        $session = RankSystem::getInstance()->getSessionManager()->get($event->getPlayer() ?? $event->getUsername());

        if ($session->isInitialized()) {
            $this->populate($event, $session);
            return;
        }

        $event->defer(function (Closure $finish) use ($event, $session): void {
            $session->onInitialize(function () use ($event, $session, $finish): void {
                $this->populate($event, $session);
                $finish();
            });
        });
    }

    private function populate(FetchScopesEvent $event, Session $session): void {
        if ($this->scopes->isRequested($event, "ranks")) {
            $ranks = [];
            foreach ($session->getRanks() as $rank) {
                $ranks[] = [
                    "name" => $rank->getName(),
                    "temporary" => $session->isTempRank($rank),
                    "expires_at" => $session->getRankExpTime($rank),
                ];
            }

            $this->scopes->set($event, "ranks", [
                "highest_rank" => $session->getHighestRank()->getName(),
                "ranks" => $ranks,
            ]);
        }

        if ($this->scopes->isRequested($event, "rank")) {
            $this->scopes->set($event, "rank", $session->getHighestRank()->getName());
        }

        if ($this->scopes->isRequested($event, "permissions")) {
            $this->scopes->set($event, "permissions", array_values(array_unique($session->getPermissions())));
        }
    }
}
