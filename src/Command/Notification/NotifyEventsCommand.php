<?php

namespace App\Command\Notification;

use App\Repository\AgentRepository;
use App\Service\TelegramBotHelper;
use App\Type\CustomMessage\NotifyEventsMessage;
use Exception;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'bot:notify:events',
    description: 'Send notifications of upcoming events'
)]
class NotifyEventsCommand extends Command
{
    public function __construct(
        private readonly NotifyEventsMessage $notifyEventsMessage,
        private readonly AgentRepository $agentRepository,
        private readonly TelegramBotHelper $telegramBotHelper
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption(
                'first-announce',
                null,
                InputOption::VALUE_NONE,
                'The first announcement'
            );
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $io = new SymfonyStyle($input, $output);
        $firstAnnounce = true === $input->getOption('first-announce');
        $message = $this->notifyEventsMessage
            ->setFirstAnnounce($firstAnnounce)
            ->getText();

        if ('' === $message || '0' === $message) {
            // No message - no events :(
            return Command::SUCCESS;
        }

        $agents = $this->agentRepository->findNotifyAgents();

        foreach ($agents as $agent) {
            $telegramId = $agent->getTelegramId();
            if (true === $agent->getHasNotifyEvents() && null !== $telegramId) {
                try {
                    $this->telegramBotHelper->sendMessage(
                        $telegramId,
                        $message
                    );
                } catch (Exception $exception) {
                    $io->warning(
                        $exception->getMessage().' - Agent: '
                        .$agent->getNickname()
                    );
                }
            }
        }

        $io->success(
            sprintf(
                'Notifications have been sent to %d agents!',
                count($agents)
            )
        );

        return Command::SUCCESS;
    }
}
