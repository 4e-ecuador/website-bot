<?php

namespace App\Controller;

use App\Entity\Agent;
use App\Entity\AgentStat;
use App\Entity\User;
use App\Exception\InvalidCsvException;
use App\Exception\StatsAlreadyAddedException;
use App\Exception\StatsNotAllException;
use App\Repository\AgentStatRepository;
use App\Repository\UserRepository;
use App\Service\LeaderBoardService;
use App\Service\MedalChecker;
use App\Service\MedalGainsCalculator;
use App\Service\StatsImporter;
use App\Type\BoardEntry;
use App\Type\ImportResult;
use DateInterval;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\NonUniqueResultException;
use Exception;
use JsonException;
use Psr\Log\LoggerInterface;
use stdClass;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use UnexpectedValueException;

class StatsController extends BaseController
{
    public function __construct(
        private readonly AgentStatRepository $statRepository,
        private readonly UserRepository $userRepository,
        private readonly MedalChecker $medalChecker,
        private readonly LeaderBoardService $leaderBoardService,
        private readonly AgentStatRepository $repository,
        private readonly StatsImporter $statsImporter,
        private readonly TranslatorInterface $translator,
        private readonly LoggerInterface $logger,
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    /**
     * @throws NonUniqueResultException
     */
    #[Route(path: '/stats/agent/{id}', name: 'agent_stats', methods: ['GET'])]
    #[IsGranted('ROLE_AGENT')]
    public function agentStats(
        Agent $agent
    ): Response {
        $medalGroups = [];
        $latest = $this->statRepository->getAgentLatest($agent);
        if ($latest instanceof AgentStat) {
            $medals = $this->medalChecker->checkLevels($latest);
            arsort($medals);
            $medalGroups = $medals;
        }

        $dateEnd = new DateTime();
        $dateStart = new DateTime()->sub(new DateInterval('P30D'));
        $customMedals = $this->decodeCustomMedals($agent);

        return $this->render(
            'stats/agent-stats.html.twig',
            [
                'agent' => $agent,
                'user' => $this->userRepository->findByAgent($agent),
                'medalGroups' => $medalGroups,
                'latest' => $latest,
                'dateStart' => $dateStart,
                'dateEnd' => $dateEnd,
                'first' => $this->statRepository->getAgentLatest(
                    $agent,
                    true
                ),

                // The anomaly seasons apart from the anomalies
                'agentCustomMedals' => null !== $customMedals
                    ? $this->medalChecker->sectionCustomMedals($customMedals)
                    : '',
            ]
        );
    }

    /**
     * The agent's custom medals without invalid entries, or null if none are stored.
     *
     * @return array<string, array<string, int|string>>|null
     */
    private function decodeCustomMedals(Agent $agent): ?array
    {
        try {
            $customMedals = json_decode(
                (string) $agent->getCustomMedals(),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException) {
            return null;
        }

        return is_array($customMedals) ? $this->removeInvalidCustomMedals($customMedals) : null;
    }

    /**
     * Drops custom medals for which no badge data exists, so the template
     * never has to render a broken lookup, and warns the user about it.
     *
     * @param array<mixed> $customMedals
     *
     * @return array<string, array<string, int|string>>
     */
    private function removeInvalidCustomMedals(array $customMedals): array
    {
        $badgeErrors = [];
        $validMedals = [];

        foreach ($customMedals as $group => $medals) {
            if (!is_array($medals)) {
                continue;
            }

            $group = (string) $group;
            $validMedals[$group] = [];

            foreach ($medals as $medal => $value) {
                $medal = (string) $medal;
                if (!is_int($value) && !is_string($value)) {
                    $badgeErrors[] = $group.'_'.$medal;

                    continue;
                }

                $error = $this->findCustomMedalError($group, $medal, $value);

                if (null !== $error) {
                    $badgeErrors[] = $error;

                    continue;
                }

                $validMedals[$group][$medal] = $value;
            }
        }

        $this->warnAboutSkippedBadges($badgeErrors);

        return $validMedals;
    }

    /**
     * @param list<string> $badgeCodes
     */
    private function warnAboutSkippedBadges(array $badgeCodes): void
    {
        if ([] === $badgeCodes) {
            return;
        }

        $this->addFlash(
            'warning',
            $this->translator->trans(
                'Some badge data could not be found and has been skipped: {codes}',
                ['codes' => implode(', ', $badgeCodes)]
            )
        );
    }

    /**
     * Returns the badge code (or "group_medal" if even that is unknown) when no
     * badge data exists for the medal, or null when it is valid.
     */
    private function findCustomMedalError(string $group, string $medal, int|string $value): ?string
    {
        $code = null;

        try {
            $code = $this->medalChecker->getBadgeName($group, $medal, $value);
            $this->medalChecker->getBadgeData($code);

            return null;
        } catch (UnexpectedValueException $unexpectedValueException) {
            $this->logger->error(
                'Invalid custom medal: '.$unexpectedValueException->getMessage(),
                ['exception' => $unexpectedValueException]
            );

            return $code ?? $group.'_'.$medal;
        }
    }

    /**
     * @throws Exception
     */
    #[Route(path: '/stats/agent/data/{id}/{startDate}/{endDate}', name: 'agent_stats_data', methods: ['GET'])]
    #[IsGranted('ROLE_INTRO_AGENT')]
    public function agentStatsJson(
        Agent $agent,
        string $startDate,
        string $endDate
    ): JsonResponse {
        $data = new stdClass();
        $data->ap = [];
        $data->hacker = [];

        $entries = $this->statRepository->findByDateAndAgent(
            new DateTime($startDate),
            new DateTime($endDate),
            $agent
        );
        foreach ($entries as $entry) {
            // Get the correct datetime format for highcharts
            // See: https://stackoverflow.com/a/29234143/1906767
            $date = (int) $entry->getDatetime()?->format('U') * 1000;
            $data->ap[] = [$date, $entry->getAp()];
            $data->hacker[] = [$date, $entry->getHacker()];
        }

        return new JsonResponse($data);
    }

    #[Route(path: '/stats/leaderboard', name: 'stats_leaderboard', methods: ['GET'])]
    #[IsGranted('ROLE_AGENT')]
    public function leaderBoard(): Response
    {
        return $this->render(
            'stats/leaderboard.html.twig',
            [
                'board' => $this->getBoardEntries(
                    $this->userRepository,
                    $this->leaderBoardService,
                ),
                'cssClass' => 'col-sm-3 ',
            ]
        );
    }

    #[Route(path: '/stats/leaderboard-detail', name: 'stats_leaderboard_detail', methods: ['POST'])]
    #[IsGranted('ROLE_AGENT')]
    public function leaderBoardDetail(
        Request $request
    ): Response {
        $item = (string) $request->request->get('item', 'ap');
        $entries = $this->getBoardEntries(
            $this->userRepository,
            $this->leaderBoardService,
            $item
        );

        return $this->render(
            'stats/_stat_entry.html.twig',
            [
                'type' => $item,
                'entries' => $entries,
                'maxCount' => 999999,
                'cssClass' => '',
            ]
        );
    }

    /**
     * @return array<string, array<int, BoardEntry>>|array<int, BoardEntry>
     */
    private function getBoardEntries(
        UserRepository $userRepository,
        LeaderBoardService $leaderBoardService,
        string $typeOnly = 'all'
    ): array {
        $users = $userRepository->findAll();

        return $leaderBoardService->getBoard($users, $typeOnly);
    }

    /**
     * @throws Exception
     */
    #[Route(path: '/stats/by-date', name: 'stats_by_date', methods: ['GET'])]
    #[IsGranted('ROLE_AGENT')]
    public function byDate(
        Request $request,
        MedalGainsCalculator $medalGainsCalculator,
    ): Response {
        $startDate = $request->query->get('start_date');
        $endDate = $request->query->get('end_date');
        $stats = [];
        $medalsGained = [];
        $medalsGained1 = [];
        if (null !== $startDate && '' !== $startDate && null !== $endDate && '' !== $endDate) {
            $entries = $this->statRepository->findByDate(
                new DateTime($startDate),
                new DateTime($endDate.' 23:59:59')
            );

            $result = $medalGainsCalculator->getMedalsGained($entries, $this->statRepository);
            $medalsGained = $result['byDate'];
            $medalsGained1 = $result['byMedal'];
        }

        return $this->render(
            'stats/by_date.html.twig',
            [
                'startDate' => new DateTime($startDate ?? 'now'),
                'endDate' => new DateTime($endDate ?? 'now'),
                'stats' => $stats,
                'medalsGained' => $medalsGained,
                'medalsGained1' => $medalsGained1,
            ]
        );
    }

    #[Route(path: '/stats/in-between', name: 'stats_in_between', methods: ['GET'])]
    #[IsGranted('ROLE_AGENT')]
    public function inBetween(): Response
    {
        $agent = $this->getUser()?->getAgent();
        if (null === $agent) {
            throw $this->createAccessDeniedException('Not an agent...');
        }

        $stats = $this->statRepository->getAgentStats($agent);
        $dates = [];
        foreach ($stats as $stat) {
            $dateString = $stat->getDatetime()?->format('Y n j H:i:s');
            [$year, $month, $day, $time] = explode(' ', (string) $dateString);
            $dates[$year][$month][$day][] = $time;
        }

        return $this->render('stats/in-between.html.twig', [
            'dates' => $dates,
            'firstDate' => $stats[count($stats) - 1]->getDatetime()?->format(
                'Y-n-j H:i:s'
            ),
            'lastDate' => $stats[0]->getDatetime()?->format('Y-n-j H:i:s'),
        ]);
    }

    #[Route(path: '/stats/in-between-result', name: 'stats_in_between_result', methods: [
        'POST',
        'GET',
    ])]
    #[IsGranted('ROLE_AGENT')]
    public function inBetweenResult(
        Request $request,
    ): Response {
        $dateStart = $request->query->get('dateStart');
        $dateEnd = $request->query->get('dateEnd');

        $startEntry = $this->repository->findOneBy([
            'datetime' => new DateTime((string) $dateStart),
        ]);
        $endEntry = $this->repository->findOneBy([
            'datetime' => new DateTime((string) $dateEnd),
        ]);

        if (null === $startEntry || null === $endEntry) {
            $error = 'Invalid entries';
            $result = new ImportResult();
        } else {
            $error = '';
            $result = $this->statsImporter->getImportResult(
                $endEntry,
                $startEntry
            );
        }

        return $this->render('import/_result.html.twig', [
            'statEntry' => $endEntry,
            'result' => $result,
            'error' => $error,
        ]);
    }

    /**
     * @throws Exception
     */
    #[Route(path: '/stats/stat-import', name: 'stat_import', methods: [
        'POST',
        'GET',
    ])]
    #[IsGranted('ROLE_INTRO_AGENT')]
    public function statImport(
        Request $request,
        #[Autowire('%env(APP_ENV)%')]
        string $appEnv
    ): Response {
        /** @var User|null $user */
        $user = $this->getUser();
        if (null === $user) {
            throw new UnexpectedValueException('User not found');
        }

        $agent = $user->getAgent();
        if (null === $agent) {
            throw $this->createAccessDeniedException($this->translator->trans('user.not.verified.2'));
        }

        $csv = $request->request->getString('csv');
        if ('' !== $csv && !$this->isSubmitTokenValid($request)) {
            $this->addFlash('danger', $this->translator->trans('The page has expired. Reload it and try again.'));
        } elseif ('' !== $csv) {
            $result = $this->handleCsvImport(
                $csv,
                $agent,
                $user,
                $this->entityManager,
                $appEnv,
                $request
            );
            if ($result instanceof Response) {
                return $result;
            }
        }

        return $this->render('import/agent_stats.html.twig');
    }

    private function handleCsvImport(
        string $csv,
        Agent $agent,
        User $user,
        EntityManagerInterface $entityManager,
        string $appEnv,
        Request $request
    ): ?Response {
        try {
            $statEntry = $this->statsImporter->createEntryFromCsv($agent, $csv);

            $entityManager->persist($statEntry);
            $entityManager->flush();

            $this->addFlash(
                'success',
                $this->translator->trans('Stats upload successful!')
            );

            $result = $this->statsImporter->getImportResult($statEntry);

            try {
                $this->statsImporter->sendResultMessages($result, $statEntry, $user);
            } catch (Exception $exception) {
                $this->logger->error(
                    'Failed to send result messages: '.$exception->getMessage(),
                    ['exception' => $exception]
                );
                if ('test' !== $appEnv) {
                    $this->addFlash(
                        'warning',
                        $this->translator->trans(
                            'Sorry but the message has not been sent :('
                        )
                    );
                }

                if ('dev' === $appEnv) {
                    throw $exception;
                }
            }

            // @TODO temporal FireBase token store
            $fireBaseToken = $request->request->getString('fire_base_token');
            if ('' !== $fireBaseToken && (null === $user->getFireBaseToken() || '' === $user->getFireBaseToken())) {
                $user->setFireBaseToken($fireBaseToken);
                $entityManager->persist($user);
                $entityManager->flush();
            }

            return $this->render(
                'import/result.html.twig',
                [
                    'statEntry' => $statEntry,
                    'result' => $result,
                    'error' => '',
                ]
            );
        } catch (
            InvalidCsvException
            |StatsNotAllException
            |StatsAlreadyAddedException
            |UnexpectedValueException
            $exception) {
                $this->addFlash('danger', $exception->getMessage());
            }

        return null;
    }
}
