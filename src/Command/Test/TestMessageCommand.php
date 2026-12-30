<?php

declare(strict_types=1);

namespace App\Command\Test;

use App\Service\TelegramBotHelper;
use Exception;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use UnexpectedValueException;

#[AsCommand(name: 'bot:test:message', description: 'Send a bot message')]
class TestMessageCommand extends Command
{
    public function __construct(
        private readonly TelegramBotHelper $telegramBotHelper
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
            if (null !== $group && '' !== $group) {
                if ('test' === $group) {
                    $groupId = $this->telegramBotHelper->getGroupId('test');
                } else {
                    throw new UnexpectedValueException('Unknown group');
                }

                $io->writeln('group set to: '.$group);
            } else {
                $groupId = $this->telegramBotHelper->getGroupId();
            }

            $text = '`test '.date('Y-m-d H:i:s').' '.date_default_timezone_get()
                .'`';
            $io->writeln($text);
            $this->telegramBotHelper->sendMessage($groupId, $text);
            $io->success('Message has been sent!');
        } catch (Exception $exception) {
            $io->error($exception->getMessage());
        }

        return Command::SUCCESS;
    }
}
