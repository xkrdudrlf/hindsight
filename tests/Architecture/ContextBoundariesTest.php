<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use PhpToken;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

// Contexts talk through public events only. These tests read the source files and
// fail on any class name that crosses a boundary, in a use statement or written in full.
final class ContextBoundariesTest extends TestCase
{
    // Test 5. Rule 4: Insights may import only from App\Sleep\PublicEvents, never from Sleep's Domain, Application or Infrastructure.
    public function test_insights_uses_nothing_from_sleep_but_its_public_events(): void
    {
        $crossings = self::namesIn('Insights', static fn (string $name): bool =>
            self::isIn($name, 'App\Sleep') && !self::isIn($name, 'App\Sleep\PublicEvents'));

        self::assertSame([], $crossings, 'Insights reaches into Sleep beyond its public events.');
    }

    // Slice 3, step 5. The boundary rule: Sleep imports nothing from Insights.
    public function test_sleep_uses_nothing_from_insights(): void
    {
        $crossings = self::namesIn('Sleep', static fn (string $name): bool => self::isIn($name, 'App\Insights'));

        self::assertSame([], $crossings, 'Sleep reaches into Insights.');
    }

    /**
     * Every qualified class name in the context's source files that matches, as "file: name".
     *
     * @param callable(string): bool $matches
     * @return list<string>
     */
    private static function namesIn(string $context, callable $matches): array
    {
        $directory = dirname(__DIR__, 2) . '/src/' . $context;
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS));
        $found = [];
        $scanned = 0;

        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            ++$scanned;

            foreach (PhpToken::tokenize((string) file_get_contents($file->getPathname())) as $token) {
                if (!$token->is([T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED])) {
                    continue;
                }

                $name = ltrim($token->text, '\\');
                if ($matches($name)) {
                    $found[] = substr($file->getPathname(), strlen($directory) + 1) . ': ' . $name;
                }
            }
        }

        // Guards against passing because the folder was wrong and nothing was read.
        self::assertGreaterThan(0, $scanned, "No PHP files found in src/$context.");

        return $found;
    }

    // True for the namespace itself and anything inside it, but not for a sibling such as App\SleepX.
    private static function isIn(string $name, string $namespace): bool
    {
        return $name === $namespace || str_starts_with($name, $namespace . '\\');
    }
}
