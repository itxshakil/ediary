<?php

declare(strict_types=1);

namespace Tests\Feature;

use FilesystemIterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\TestCase;

/**
 * House rules for every page: flat colour, sentence case and plain copy.
 */
final class InterfaceRulesTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function banned(): array
    {
        return [
            'gradients' => ['/bg-(gradient|linear|radial)-|(?<!mask-)(linear|radial|conic)-gradient\(/'],
            'uppercase labels' => ['/\buppercase\b/'],
            'separator characters' => ['/ [·•|] (?![|\'"])/u'],
            'em dashes' => ['/—/u'],
            'decorative blur' => ['/\bbackdrop-blur/'],
        ];
    }

    #[Test]
    #[DataProvider('banned')]
    public function pages_do_not_use(string $pattern): void
    {
        $found = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views'), FilesystemIterator::SKIP_DOTS));
        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            // Emails follow the mail template, and articles are their author's own prose.
            if (preg_match('#/(emails|blogs)/#', $file->getPathname()) === 1) {
                continue;
            }

            // Blade logic, comments and the browser tab's title aren't part of the page.
            $source = (string) preg_replace(['/\{\{--.*?--\}\}/s', '/@php.*?@endphp/s', '/<script.*?<\/script>/s', '/<title>.*?<\/title>/s'], '', (string) file_get_contents($file->getPathname()));
            foreach (explode("\n", $source) as $line) {
                if (preg_match($pattern, $line) === 1) {
                    $found[] = $file->getFilename() . ': ' . mb_trim($line);
                }
            }
        }

        $this->assertSame([], $found);
    }
}
