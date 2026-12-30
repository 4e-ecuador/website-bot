<?php

namespace App\Service;

use App\Entity\Agent;
use App\Entity\AgentStat;
use App\Entity\User;
use App\Exception\InvalidCsvException;
use App\Exception\StatsAlreadyAddedException;
use App\Exception\StatsNotAllException;
use App\Repository\AgentStatRepository;
use App\Type\ImportResult;
use DateTime;
use Exception;
use RuntimeException;
use Symfony\Contracts\Translation\TranslatorInterface;
use TelegramBot\Api\InvalidArgumentException;
use UnexpectedValueException;

class StatsImporter
{
    public function __construct(
        private readonly CsvParser $csvParser,
        private readonly TelegramAdminMessageHelper $telegramAdminMessageHelper,
        private readonly TelegramMessageHelper $telegramMessageHelper,
        private readonly MedalChecker $medalChecker,
        private readonly AgentStatRepository $agentStatRepository,
        private readonly TranslatorInterface $translator
    ) {
    }

    /**
     * @throws InvalidCsvException
     * @throws StatsAlreadyAddedException
     * @throws StatsNotAllException
     */
    public function createEntryFromCsv(Agent $agent, string $csv): AgentStat
    {
        return $this->updateEntryFromCsv(new AgentStat(), $agent, $csv);
    }

    /**
     * @throws StatsNotAllException
     * @throws StatsAlreadyAddedException
     * @throws Exception
     * @throws InvalidCsvException
     */
    public function updateEntryFromCsv(
        AgentStat $statEntry,
        Agent $agent,
        string $csv
    ): AgentStat {
        $parsed = $this->csvParser->parse($csv);

        if (1 !== count($parsed)) {
            throw new RuntimeException('CSV is BAD: '.count($parsed));
        }

        foreach ($parsed as $date => $values) {
            $statEntry
                ->setDatetime(new DateTime($date))
                ->setAgent($agent);

            if ([] !== $this->agentStatRepository->has($statEntry)) {
                throw new StatsAlreadyAddedException($this->translator->trans('Stat entry already added!'));
            }

            $this->applyValues($statEntry, $values);
        }

        return $statEntry;
    }

    public function getImportResult(
        AgentStat $statEntry,
        ?AgentStat $previousEntry = null
    ): ImportResult {
        $importResult = new ImportResult();
        $previousEntry ??= $this->agentStatRepository->getPrevious($statEntry);

        if (!$previousEntry instanceof AgentStat) {
            // First import
            $importResult->currents = $this->medalChecker
                ->checkLevels($statEntry);

            return $importResult;
        }

        $importResult->diff = $statEntry->computeDiff($previousEntry);

        $importResult->medalUps = $this->medalChecker
            ->getUpgrades($previousEntry, $statEntry);

        $importResult->medalDoubles = $this->medalChecker
            ->getDoubles($previousEntry, $statEntry);

        $previousLevel = $previousEntry->getLevel();
        if (null !== $previousLevel && 0 !== $previousLevel && $statEntry->getLevel() !== $previousLevel) {
            $importResult->newLevel = $statEntry->getLevel();
        }

        $this->checkRecursions($importResult, $statEntry, $previousEntry);
        $this->checkCoreSubscription($importResult, $statEntry, $previousEntry);

        return $importResult;
    }

    private function checkRecursions(
        ImportResult $importResult,
        AgentStat $statEntry,
        AgentStat $previousEntry
    ): void {
        $recursions = $statEntry->getRecursions();
        if (null === $recursions || 0 === $recursions) {
            return;
        }

        $previousRecursions = $previousEntry->getRecursions();
        if ((null === $previousRecursions || 0 === $previousRecursions) || $recursions > $previousRecursions) {
            $importResult->recursions = $recursions;
        }
    }

    private function checkCoreSubscription(
        ImportResult $importResult,
        AgentStat $statEntry,
        AgentStat $previousEntry
    ): void {
        $monthsSubscribed = $statEntry->getMonthsSubscribed();
        if (null === $monthsSubscribed || 0 === $monthsSubscribed) {
            return;
        }

        $previousMonthsSubscribed = $previousEntry->getMonthsSubscribed();

        if (null === $previousMonthsSubscribed || 0 === $previousMonthsSubscribed) {
            $importResult->coreSubscribed[] = 'core';
        }

        $coreLevels = [
            60 => 'penta_core',
            48 => 'quad_core',
            36 => 'core_year3',
            24 => 'dual_core',
        ];

        foreach ($coreLevels as $coreLevel => $levelName) {
            if ($monthsSubscribed >= $coreLevel
                && $previousMonthsSubscribed < $coreLevel
            ) {
                $importResult->coreSubscribed[] = $levelName;

                return;
            }
        }
    }

    /**
     * @throws \TelegramBot\Api\Exception
     * @throws InvalidArgumentException
     */
    public function sendResultMessages(
        ImportResult $result,
        AgentStat $statEntry,
        User $user
    ): void {
        $agent = $user->getAgent();
        if (!$agent instanceof Agent) {
            throw new UnexpectedValueException('Agent not found');
        }

        $this->sendAdminMessages($user, $agent, $statEntry);

        $groupName = in_array('ROLE_INTRO_AGENT', $user->getRoles(), true)
            ? 'intro'
            : 'default';

        $this->sendGroupMessages($result, $statEntry, $agent, $groupName);
    }

    private function sendAdminMessages(
        User $user,
        Agent $agent,
        AgentStat $statEntry
    ): void {
        if ('Enlightened' !== $statEntry->getFaction()) {
            // Smurf detected!!!
            $this->telegramAdminMessageHelper->sendSmurfAlertMessage(
                'admin',
                $user,
                $agent,
                $statEntry
            );
        }

        if ($agent->getNickname() !== $statEntry->getNickname()) {
            // Nickname mismatch
            $this->telegramAdminMessageHelper->sendNicknameMismatchMessage(
                'admin',
                $user,
                $agent,
                $statEntry
            );
        }
    }

    private function sendGroupMessages(
        ImportResult $result,
        AgentStat $statEntry,
        Agent $agent,
        string $groupName
    ): void {
        if (null !== $result->medalUps && [] !== $result->medalUps) {
            $this->telegramMessageHelper->sendNewMedalMessage(
                $groupName,
                $agent,
                $result->medalUps
            );
        }

        if (null !== $result->medalDoubles && [] !== $result->medalDoubles) {
            $this->telegramMessageHelper->sendMedalDoubleMessage(
                $groupName,
                $agent,
                $result->medalDoubles
            );
        }

        if (null !== $result->newLevel && 0 !== $result->newLevel) {
            $this->telegramMessageHelper->sendLevelUpMessage(
                $groupName,
                $agent,
                $result->newLevel,
                $statEntry->getRecursions() ?? 0
            );
        }

        if (null !== $result->recursions && 0 !== $result->recursions) {
            $this->telegramMessageHelper->sendRecursionMessage(
                $groupName,
                $agent,
                $result->recursions
            );
        }
    }

    /**
     * @param array<string, string> $values
     *
     * @throws UnexpectedValueException
     */
    private function applyValues(AgentStat $statEntry, array $values): void
    {
        foreach ($values as $vName => $value) {
            $methodName = $this->getMethodName($vName);
            if (method_exists($statEntry, $methodName)) {
                $statEntry->callSetter($methodName, $value);
            } else {
                throw new UnexpectedValueException('Method not found: '.$methodName);
            }
        }
    }

    private function getMethodName(string $vName): string
    {
        return 'set'.implode('', array_map(ucfirst(...), explode('-', $vName)));
    }
}
