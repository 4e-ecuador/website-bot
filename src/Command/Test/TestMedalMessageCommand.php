<?php

declare(strict_types=1);

namespace App\Command\Test;

use App\Entity\Agent;
use App\Repository\AgentRepository;
use App\Service\TelegramMessageHelper;
use Exception;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use UnexpectedValueException;

#[AsCommand(name: 'bot:test:medalMessage', description: 'Send a bot message')]
class TestMedalMessageCommand extends Command
{
    public function __construct(
        private readonly TelegramMessageHelper $telegramMessageHelper,
        private readonly AgentRepository $agentRepository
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

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $io = new SymfonyStyle($input, $output);

        try {
            $group = $input->getOption('group');
            if (is_string($group) && '' !== $group) {
                $groupName = $group;

                $io->writeln('group set to: '.$group);
            } else {
                $groupName = 'test';
            }

            $agent = $this->agentRepository->findOneByNickName('nikp3h');
            if (!$agent instanceof Agent) {
                throw new UnexpectedValueException('Agent not found');
            }

            $medalUps = ['purifier' => 5];

            $this->telegramMessageHelper->sendNewMedalMessage(
                $groupName,
                $agent,
                $medalUps
            );

            $io->success('Finished!');
        } catch (Exception $exception) {
            $io->error($exception->getMessage());
        }

        return Command::SUCCESS;
    }
}
