<?php

/*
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
 */

declare(strict_types=1);

namespace ChernegaSergiy\XAuthScope\RankSystem;

use ChernegaSergiy\XAuth\Domain\Event\FetchScopesEvent;
use Closure;
use IvanCraft623\RankSystem\RankSystem;
use IvanCraft623\RankSystem\session\Session;
use pocketmine\event\Listener;

use function array_unique;
use function array_values;

final class ScopeListener implements Listener {

    public function __construct(
        private readonly ScopeConfig $config,
    ) {}

    public function onFetchScopes(FetchScopesEvent $event): void {
        /** @var array<string, "ranks"|"rank"|"permissions"> $requestedScopes */
        $requestedScopes = [];
        if ($this->config->ranksEnabled && $event->hasRequestedScope($this->config->ranksScope)) {
            $requestedScopes[$this->config->ranksScope] = "ranks";
        }
        if ($this->config->rankEnabled && $event->hasRequestedScope($this->config->rankScope)) {
            $requestedScopes[$this->config->rankScope] = "rank";
        }
        if ($this->config->permissionsEnabled && $event->hasRequestedScope($this->config->permissionsScope)) {
            $requestedScopes[$this->config->permissionsScope] = "permissions";
        }

        if ($requestedScopes === []) {
            return;
        }

        $session = RankSystem::getInstance()->getSessionManager()->get($event->getPlayer() ?? $event->getUsername());

        if ($session->isInitialized()) {
            $values = $this->buildValues($session);
            foreach ($requestedScopes as $scopeName => $kind) {
                $event->setScopeValue($scopeName, $values[$kind]);
            }
            return;
        }

        foreach ($requestedScopes as $scopeName => $kind) {
            $event->resolveScopeAsync($scopeName, function (Closure $resolve) use ($session, $kind): void {
                $session->onInitialize(function () use ($session, $resolve, $kind): void {
                    $resolve($this->buildValues($session)[$kind]);
                });
            });
        }
    }

    /**
     * @return array{
     *     ranks: array{
     *         highest_rank: string,
     *         ranks: list<array{name: string, temporary: bool, expires_at: ?int}>
     *     },
     *     rank: string,
     *     permissions: list<string>
     * }
     */
    private function buildValues(Session $session): array {
        $ranks = [];
        foreach ($session->getRanks() as $rank) {
            $ranks[] = [
                "name" => $rank->getName(),
                "temporary" => $session->isTempRank($rank),
                "expires_at" => $session->getRankExpTime($rank),
            ];
        }

        return [
            "ranks" => [
                "highest_rank" => $session->getHighestRank()->getName(),
                "ranks" => $ranks,
            ],
            "rank" => $session->getHighestRank()->getName(),
            "permissions" => array_values(array_unique($session->getPermissions())),
        ];
    }
}
