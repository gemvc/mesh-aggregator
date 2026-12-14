<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class CoreIndependenceTest extends TestCase
{
    public function testAggregatorCoreDoesNotImportGemvcJwtTypes(): void
    {
        $root = dirname(__DIR__, 2) . '/src';
        $hits = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root));
        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }
            $path = $file->getPathname();
            if (str_contains($path, DIRECTORY_SEPARATOR . 'Adapter' . DIRECTORY_SEPARATOR . 'Gemvc' . DIRECTORY_SEPARATOR)) {
                continue;
            }
            $src = (string) file_get_contents($path);
            if (str_contains($src, 'GemvcAuthenticatedUser') || str_contains($src, 'JWTToken') || str_contains($src, 'Gemvc\\Http\\JWT')) {
                $hits[] = $path;
            }
        }
        self::assertSame([], $hits);
    }
}
