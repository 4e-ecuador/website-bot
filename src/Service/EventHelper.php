<?php

namespace App\Service;

use App\Entity\AgentStat;
use App\Entity\Challenge;
use App\Entity\Event;
use App\Repository\ChallengeRepository;
use App\Repository\EventRepository;
use DateTime;
use DateTimeZone;
use Exception;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use UnexpectedValueException;

class EventHelper
{
    private readonly DateTimeZone $timezone;

    /**
     * @var array<string, array<Event>>|null
     */
    private ?array $eventsBySpan = null;

    /**
     * @var array<string, array<Challenge>>|null
     */
    private ?array $challengesBySpan = null;

    public function __construct(
        private readonly EventRepository $eventRepository,
        private readonly ChallengeRepository $challengeRepository,
        #[Autowire(env: 'DEFAULT_TIMEZONE')]
        string $defaultTimeZone
    ) {
        $this->timezone = new DateTimeZone($defaultTimeZone);
    }

    /**
     * @throws Exception
     */
    public function getNextFS(): DateTime
    {
        $dateNow = new DateTime('now', $this->timezone);
        $fsThisMonth = new DateTime(
            'first saturday of this month',
            $this->timezone
        );
        $fsNextMonth = new DateTime(
            'first saturday of next month',
            $this->timezone
        );

        return ($dateNow > $fsThisMonth) ? $fsNextMonth : $fsThisMonth;
    }

    /**
     * @param iterable<AgentStat> $entries
     *
     * @return array<string, float|int>
     */
    public function calculateResults(Event $event, iterable $entries): array
    {
        $previousEntries = [];
        $currentEntries = [];

        foreach ($entries as $entry) {
            $agentName = $entry->getAgent()?->getNickname();

            if (false === isset($previousEntries[$agentName])) {
                $previousEntries[$agentName] = $entry;
            } else {
                $currentEntries[$agentName] = $entry;
            }
        }

        $values = [];

        foreach (array_keys($currentEntries) as $agentName) {
            $values[$agentName] = $this->calculateAgentValue(
                $event,
                $currentEntries[$agentName],
                $previousEntries[$agentName]
            );
        }

        arsort($values);

        return $values;
    }

    private function calculateAgentValue(
        Event $event,
        AgentStat $current,
        AgentStat $previous
    ): float|int {
        if ('fieldslinks' === $event->getEventType()) {
            $fields = $current->getMindController() - $previous->getMindController();
            $links = $current->getConnector() - $previous->getConnector();

            return 0 !== $links ? $fields / $links : 0;
        }

        $methodName = 'get'.$event->getEventType();

        if (false === method_exists($current, $methodName)) {
            throw new UnexpectedValueException('Unknown event type: '.$event->getEventType());
        }

        return $current->{$methodName}() - $previous->{$methodName}();
    }

    /**
     * @return array<Event>
     *
     * @throws Exception
     */
    public function getEventsInSpan(string $span): ?array
    {
        $this->eventsBySpan ??= $this->groupEventsBySpan();

        return match ($span) {
            'past' => $this->eventsBySpan['past'],
            'present' => $this->eventsBySpan['present'],
            'future' => $this->eventsBySpan['future'],
            default => throw new UnexpectedValueException('Unknown span (must be: past, present or future)'),
        };
    }

    /**
     * Sorts all events into past, present and future, comparing their days at noon in the app's timezone.
     *
     * @return array<string, array<Event>>
     *
     * @throws Exception
     */
    private function groupEventsBySpan(): array
    {
        $eventsBySpan = ['past' => [], 'present' => [], 'future' => []];

        $now = new DateTime('now', $this->timezone)
            ->setTime(12, 0);

        foreach ($this->eventRepository->findAll() as $event) {
            $event->setDateStart(
                new DateTime(
                    $event->getDateStart()
                        ->format('Y-m-d H:i:s'),
                    $this->timezone
                )->setTime(12, 0)
            );
            $event->setDateEnd(
                new DateTime(
                    $event->getDateEnd()
                        ->format('Y-m-d H:i:s'),
                    $this->timezone
                )->setTime(12, 0)
            );

            if ($event->getDateStart() > $now) {
                $eventsBySpan['future'][] = $event;
            } elseif ($event->getDateEnd() < $now) {
                $eventsBySpan['past'][] = $event;
            } else {
                $eventsBySpan['present'][] = $event;
            }
        }

        return $eventsBySpan;
    }

    /**
     * @return array<Challenge>|null
     *
     * @throws Exception
     */
    public function getChallengesInSpan(string $span): ?array
    {
        $this->initChallengesBySpan();

        if (array_key_exists($span, $this->challengesBySpan)) {
            return $this->challengesBySpan[$span];
        }

        throw new UnexpectedValueException('Unknown span (must be: past, present or future): '.$span);
    }

    private function initChallengesBySpan(): void
    {
        if (null !== $this->challengesBySpan) {
            return;
        }

        $this->challengesBySpan = ['past' => [], 'present' => [], 'future' => []];

        $now = new DateTime('now', $this->timezone)
            ->setTime(12, 0);

        foreach ($this->challengeRepository->findAll() as $item) {
            $item->setDateStart(
                new DateTime(
                    $item->getDateStart()
                        ->format('Y-m-d H:i:s'),
                    $this->timezone
                )->setTime(12, 0)
            );
            $item->setDateEnd(
                new DateTime(
                    $item->getDateEnd()
                        ->format('Y-m-d H:i:s'),
                    $this->timezone
                )->setTime(12, 0)
            );

            if ($item->getDateStart() > $now) {
                $this->challengesBySpan['future'][] = $item;
            } elseif ($item->getDateEnd() < $now) {
                $this->challengesBySpan['past'][] = $item;
            } else {
                $this->challengesBySpan['present'][] = $item;
            }
        }
    }
}
