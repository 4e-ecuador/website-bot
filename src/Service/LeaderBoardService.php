<?php

namespace App\Service;

use App\Entity\Agent;
use App\Entity\AgentStat;
use App\Entity\User;
use App\Repository\AgentStatRepository;
use App\Type\BoardEntry;
use UnexpectedValueException;

class LeaderBoardService
{
    public function __construct(
        private readonly AgentStatRepository $statRepository,
    ) {
    }

    /**
     * @param array<User> $users
     *
     * @return array<string, array<int, BoardEntry>>|array<int, BoardEntry>
     */
    public function getBoard(
        array $users,
        string $typeOnly = 'all'
    ): array {
        $boardEntries = [];

        foreach ($users as $user) {
            $this->processUserForBoard($user, $boardEntries);
        }

        foreach (array_keys($boardEntries) as $type) {
            usort(
                $boardEntries[$type],
                static fn ($a, $b): int => $b->getValue() <=> $a->getValue()
            );
        }

        if ('' !== $typeOnly && 'all' !== $typeOnly) {
            if (array_key_exists($typeOnly, $boardEntries)) {
                return $boardEntries[$typeOnly];
            }

            throw new UnexpectedValueException('Unknown type'.$typeOnly);
        }

        return $boardEntries;
    }

    /**
     * @param array<string, array<int, BoardEntry>> $boardEntries
     */
    private function processUserForBoard(User $user, array &$boardEntries): void
    {
        $agent = $user->getAgent();
        if (!$agent instanceof Agent) {
            return;
        }

        $agentEntry = $this->statRepository->getAgentLatest($agent);
        if (!$agentEntry instanceof AgentStat) {
            return;
        }

        foreach ($agentEntry->findProperties() as $property) {
            if (in_array(
                $property,
                ['current_challenge', 'level', 'faction', 'nickname', 'csv'],
                true
            )) {
                continue;
            }

            $methodName = 'get'.str_replace('_', '', $property);
            $value = $agentEntry->callGetter($methodName);
            if (null !== $value && 0 !== $value) {
                $boardEntries[$property][] = new BoardEntry(
                    $agent,
                    $user,
                    $value
                );
            }
        }

        $connector = $agentEntry->getConnector();
        if (null !== $connector && 0 !== $connector) {
            $boardEntries['Fields/Links'][] = new BoardEntry(
                $agent,
                $user,
                ($agentEntry->getMindController() ?? 0) / $connector
            );
        }
    }
}
