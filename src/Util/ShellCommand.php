<?php

declare(strict_types=1);

namespace App\Util;

use RuntimeException;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Process\Process;

/**
 * Runs a shell command and captures its output instead of printing it.
 */
class ShellCommand
{
    /**
     * @param OutputInterface|null $output receives the command's output in verbose mode
     *
     * @return string the last line of the command's output
     *
     * @throws RuntimeException when the command fails, with the last line of its error output
     */
    public function run(string $command, ?OutputInterface $output = null): string
    {
        $process = Process::fromShellCommandline($command);
        $process->setTimeout(null);
        $process->run();

        $stdout = trim($process->getOutput());
        $stderr = trim($process->getErrorOutput());

        $output?->writeln(array_filter([$stdout, $stderr], static fn (string $text): bool => '' !== $text), OutputInterface::VERBOSITY_VERBOSE);

        if (!$process->isSuccessful()) {
            $message = '' !== $stderr ? $this->lastLine($stderr) : $this->lastLine($stdout);

            throw new RuntimeException('' !== $message ? $message : 'An unknown error occurred');
        }

        return $this->lastLine($stdout);
    }

    private function lastLine(string $text): string
    {
        $lines = explode("\n", $text);

        return trim(end($lines));
    }
}
