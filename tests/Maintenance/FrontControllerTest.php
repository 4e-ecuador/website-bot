<?php

declare(strict_types=1);

namespace App\Tests\Maintenance;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Checks that public/index.php requires bin/maintenance.php (from elkuku/symfony-utils),
 * which runs before Symfony boots, so it needs the real front controller.
 */
final class FrontControllerTest extends TestCase
{
    private const string PROJECT_DIR = __DIR__.'/../..';

    protected function tearDown(): void
    {
        new Process(['bin/maintenance', 'off'], self::PROJECT_DIR)->mustRun();
    }

    public function testFrontControllerServesMaintenancePage(): void
    {
        new Process(['bin/maintenance', 'on'], self::PROJECT_DIR)->mustRun();

        $output = $this->runFrontController('203.0.113.7');

        self::assertStringContainsString('<h1 lang="es">En mantenimiento</h1>', $output);
    }

    public function testFrontControllerLetsAllowedIpsThrough(): void
    {
        new Process(['bin/maintenance', 'on', '203.0.113.0/24'], self::PROJECT_DIR)->mustRun();

        $output = $this->runFrontController('203.0.113.7');

        self::assertStringNotContainsString('En mantenimiento', $output);
    }

    private function runFrontController(string $clientIp): string
    {
        $php = new PhpExecutableFinder()->find();
        self::assertIsString($php);

        // Only the maintenance check: without it, the script just returns the kernel closure.
        $process = new Process([$php, 'public/index.php'], self::PROJECT_DIR, ['REMOTE_ADDR' => $clientIp]);
        $process->mustRun();

        return $process->getOutput();
    }
}
