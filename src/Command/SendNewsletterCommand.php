<?php

namespace App\Command;

use App\Entity\Event;
use App\Repository\EventRepository;
use App\Repository\IngressEventRepository;
use App\Service\TelegramBotHelper;
use DateTime;
use DateTimeZone;
use Exception;
use IntlDateFormatter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use TelegramBot\Api\InvalidArgumentException;
use UnexpectedValueException;

#[AsCommand(
    name: 'app:send:newsletter',
    description: 'Send a newsletter'
)]
class SendNewsletterCommand extends Command
{
    public function __construct(
        private readonly TelegramBotHelper $telegramBotHelper,
        private readonly EventRepository $eventRepository,
        private readonly IngressEventRepository $ingressEventRepository,
        private readonly UrlGeneratorInterface $router,
        #[Autowire(env: 'PAGE_BASE_URL')]
        private readonly string $pageBaseUrl,
        #[Autowire(env: 'DEFAULT_TIMEZONE')]
        private readonly string $defaultTimeZone,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption(
                'group',
                null,
                InputOption::VALUE_OPTIONAL,
                'Group name'
            );
    }

    /**
     * @throws \TelegramBot\Api\Exception
     * @throws InvalidArgumentException
     * @throws Exception
     */
    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $io = new SymfonyStyle($input, $output);
        $groupId = $this->resolveGroupId($input, $io);

        $timeZone = new DateTimeZone($this->defaultTimeZone);
        $dateNow = new DateTime('now', $timeZone);

        $context = $this->router->getContext();
        $context->setHost(
            str_replace(['https://', 'http://'], '', $this->pageBaseUrl)
        );

        $formatterDate = new IntlDateFormatter(
            'es',
            IntlDateFormatter::FULL,
            IntlDateFormatter::FULL,
            $this->defaultTimeZone,
            IntlDateFormatter::GREGORIAN,
            "d 'de' MMMM 'de' y"
        );

        $formatterDateFull = new IntlDateFormatter(
            'es',
            IntlDateFormatter::FULL,
            IntlDateFormatter::FULL,
            $this->defaultTimeZone,
            IntlDateFormatter::GREGORIAN
        );

        $fsDate = $this->getNextFS($timeZone);
        $ingressFS = $this->ingressEventRepository->findFutureFS();
        $this->ingressEventRepository->findFutureMD();

        $fsStrings = [];

        foreach ($ingressFS as $fs) {
            $fsStrings[] = sprintf('[%s](%s)', $fs->getName(), $fs->getLink());
        }

        ['current' => $currentEvents, 'future' => $futureEvents] = $this->classifyEvents(
            $this->eventRepository->findAll(),
            $dateNow
        );

        $message = [];
        $message[] = '===========================';
        $message[] = '*Boletin 4E*';
        $message[] = $formatterDate->format($dateNow);
        $message[] = '===========================';
        $message[] = '';
        $message[] = 'Buenos dias agentes!';
        $message[] = '';
        $message[] = '(blabla...?)';
        $message[] = '';
        $message[] = '*Eventos Ingress*';
        $message[] = '';
        $message[] = sprintf(
            'Proximo FS: %s - Faltan %d dias!!!',
            $formatterDate->format($fsDate),
            $dateNow->diff($fsDate)->format('%a')
        );
        $message[] = '';
        $message[] = 'Lugares: '.implode(', ', $fsStrings);
        $message[] = '';
        $message[] = '*Eventos 4E*';

        array_push($message, ...$this->buildCurrentEventsLines($currentEvents, $formatterDateFull, $timeZone));
        array_push($message, ...$this->buildFutureEventsLines($futureEvents, $formatterDateFull, $timeZone));

        $statsImportPage = $this->router->generate(
            'stat_import',
            [],
            UrlGeneratorInterface::ABSOLUTE_URL
        );

        $message[] = '';
        $message[] = sprintf(
            '*No te olvides de* [subir tus estadisticas](%s)*!*',
            $statsImportPage
        );
        $message[] = '';
        $message[] = 'In Jarvis we trust!';
        $message[] = '';

        $this->telegramBotHelper->sendMessage(
            $groupId,
            implode("\n", $message)
        );

        $io->success('Finished!');

        return Command::SUCCESS;
    }

    private function resolveGroupId(InputInterface $input, SymfonyStyle $io): int
    {
        $groupId = $this->telegramBotHelper->getGroupId();

        $group = $input->getOption('group');
        if (null === $group || '' === $group) {
            return $groupId;
        }

        if ('test' === $group) {
            $groupId = $this->telegramBotHelper->getGroupId('test');
        } else {
            throw new UnexpectedValueException('Unknown group');
        }

        $io->writeln('group set to: '.$group);

        return $groupId;
    }

    /**
     * @param array<Event> $events
     *
     * @return array{current: array<Event>, future: array<Event>}
     */
    private function classifyEvents(array $events, DateTime $dateNow): array
    {
        $current = [];
        $future = [];

        foreach ($events as $event) {
            if ($event->getDateStart() > $dateNow) {
                $future[] = $event;
            } elseif ($event->getDateEnd() >= $dateNow) {
                $current[] = $event;
            }
        }

        return ['current' => $current, 'future' => $future];
    }

    /**
     * @param array<Event> $currentEvents
     *
     * @return array<string>
     */
    private function buildCurrentEventsLines(
        array $currentEvents,
        IntlDateFormatter $formatter,
        DateTimeZone $timeZone
    ): array {
        if ([] === $currentEvents) {
            return ['Actualmente no hay eventos :('];
        }

        $lines = ['', 'Eventos actuales:'];

        foreach ($currentEvents as $event) {
            $link = $this->router->generate(
                'event_show',
                ['id' => $event->getId()],
                UrlGeneratorInterface::ABSOLUTE_URL
            );

            /** @var DateTime $date */
            $date = $event->getDateEnd();

            $lines[] = sprintf(
                '- [%s](%s) (tipo: *%s*) termina el dia %s',
                $event->getName(),
                $link,
                $event->getEventType(),
                $formatter->format($date->setTimezone($timeZone))
            );
        }

        return $lines;
    }

    /**
     * @param array<Event> $futureEvents
     *
     * @return array<string>
     */
    private function buildFutureEventsLines(
        array $futureEvents,
        IntlDateFormatter $formatter,
        DateTimeZone $timeZone
    ): array {
        if ([] === $futureEvents) {
            return [];
        }

        $lines = ['', 'Eventos futuros:'];

        foreach ($futureEvents as $event) {
            $dateStart = $event->getDateStart();
            if (null === $dateStart) {
                continue;
            }

            $link = $this->router->generate(
                'event_show',
                ['id' => $event->getId()],
                UrlGeneratorInterface::ABSOLUTE_URL
            );
            $lll = new DateTime(
                $dateStart->format('Y-m-d H:i:s'),
                $timeZone
            );
            $lines[] = sprintf(
                '- [%s](%s) (tipo: *%s*) empieza el dia %s',
                $event->getName(),
                $link,
                $event->getEventType(),
                $formatter->format($lll)
            );
        }

        return $lines;
    }

    private function getNextFS(DateTimeZone $timeZone): DateTime
    {
        $dateNow = new DateTime('now');
        $fsThisMonth = new DateTime('first saturday of this month', $timeZone);
        $fsNextMonth = new DateTime('first saturday of next month', $timeZone);

        return ($dateNow > $fsThisMonth) ? $fsNextMonth : $fsThisMonth;
    }
}
