<?php

declare(strict_types=1);

/*
 * Maintenance mode check for the front controller.
 *
 * Installed by the elkuku/symfony-utils Flex recipe. Require it in public/index.php,
 * before the autoloader, so the page also shows while bin/deploy replaces vendor/:
 *
 *   require dirname(__DIR__).'/bin/maintenance.php';
 *
 * While var/maintenance.lock exists, every request gets status 503 and the page
 * templates/maintenance.html (or a built-in page if the project has none).
 * Lines of the lock file that hold an IP address or a CIDR range (e.g. 203.0.113.7,
 * 192.168.0.0/16, 2001:db8::/32) are let through to the application. Only REMOTE_ADDR
 * is checked: X-Forwarded-For can be set by anyone.
 * bin/maintenance and bin/deploy write the lock file.
 *
 * Plain PHP without dependencies on purpose: vendor/ may be missing or broken.
 *
 * License: WTFPL
 * Author: Nikolai Plath
 */

(static function (string $projectDir): void {
    $lockFile = $projectDir.'/var/maintenance.lock';

    if (!\is_file($lockFile)) {
        return;
    }

    $ipMatches = static function (string $ip, string $rule): bool {
        $parts = \explode('/', $rule, 2);
        $subnet = $parts[0];

        if (false === \filter_var($ip, \FILTER_VALIDATE_IP) || false === \filter_var($subnet, \FILTER_VALIDATE_IP)) {
            return false;
        }

        $ipBytes = (string) \inet_pton($ip);
        $subnetBytes = (string) \inet_pton($subnet);

        if (\strlen($ipBytes) !== \strlen($subnetBytes)) {
            return false;
        }

        $maxBits = \strlen($ipBytes) * 8;

        if (!isset($parts[1])) {
            $bits = $maxBits;
        } elseif (\ctype_digit($parts[1]) && (int) $parts[1] <= $maxBits) {
            $bits = (int) $parts[1];
        } else {
            return false;
        }

        $fullBytes = \intdiv($bits, 8);

        if (\substr($ipBytes, 0, $fullBytes) !== \substr($subnetBytes, 0, $fullBytes)) {
            return false;
        }

        $restBits = $bits % 8;

        if (0 === $restBits) {
            return true;
        }

        $mask = (0xFF << (8 - $restBits)) & 0xFF;

        return (\ord($ipBytes[$fullBytes]) & $mask) === (\ord($subnetBytes[$fullBytes]) & $mask);
    };

    $clientIp = $_SERVER['REMOTE_ADDR'] ?? null;

    if (\is_string($clientIp) && '' !== $clientIp) {
        $lines = \file($lockFile, \FILE_IGNORE_NEW_LINES);

        foreach (false === $lines ? [] : $lines as $line) {
            $rule = \trim($line);

            if ('' !== $rule && !\str_starts_with($rule, '#') && $ipMatches($clientIp, $rule)) {
                return;
            }
        }
    }

    \http_response_code(503);
    \header('Retry-After: 300');
    \header('Cache-Control: no-store');
    \header('Content-Type: text/html; charset=utf-8');

    $page = $projectDir.'/templates/maintenance.html';

    if (\is_file($page)) {
        \readfile($page);
    } else {
        echo <<<'HTML'
            <!doctype html>
            <html lang="en">
            <head>
                <meta charset="utf-8">
                <meta name="viewport" content="width=device-width, initial-scale=1">
                <meta name="robots" content="noindex">
                <title>Maintenance</title>
                <style>
                    :root { color-scheme: light dark; }
                    body {
                        margin: 0;
                        min-height: 100vh;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        text-align: center;
                        font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
                    }
                    p { opacity: .7; font-size: 1.25rem; }
                </style>
            </head>
            <body>
            <main>
                <h1>Down for maintenance</h1>
                <p>We are working on the site. Please try again in a few minutes.</p>
            </main>
            </body>
            </html>

            HTML;
    }

    exit;
})(\dirname(__DIR__));
