<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * A short plain-text guide to the site for AI tools (llmstxt.org), built from the same registries as the sitemap.
 */
final class LlmsTxtController
{
    private const string INTRO = <<<'MD'
        # Ediary

        > Ediary is a free, private online diary that works offline. Entries are encrypted at rest, private by default and unlimited. Signing up needs only an email address.

        Entries are not end-to-end encrypted: the server decrypts an entry when its writer opens it. Titles, moods and tags are stored unencrypted so search and stats work.
        MD;

    public function __invoke(): Response
    {
        $sections = [
            'Start here' => [
                $this->link('Write an entry', 'write', 'Try writing before creating an account.'),
                $this->link('About', 'about', 'Why Ediary exists.'),
                $this->link('Security and privacy', 'security', 'What is encrypted, what is not, and who can see entries.'),
                $this->link('MCP server', 'mcp', 'For AI apps, over OAuth: adds private entries, and reads them only if the writer allows it.'),
                $this->link('FAQ', 'faq', 'Common questions.'),
            ],
            'Features' => $this->links(config('landing-pages.pages'), '', 'eyebrow', 'meta_description'),
            'Guides' => $this->links(
                array_filter(config('blog.posts'), fn (array $post): bool => $post['listed'] ?? true),
                'blogs/',
                'title',
                'description',
            ),
            'Journal prompts' => $this->links(config('journal-prompts.pages'), 'journal-prompts/', 'title', 'meta_description'),
        ];

        $text = self::INTRO . "\n";
        foreach ($sections as $heading => $links) {
            $text .= "\n## {$heading}\n\n" . implode("\n", $links) . "\n";
        }

        return response($text)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /**
     * @param  array<string, array<string, mixed>> $pages
     * @return list<string>
     */
    private function links(array $pages, string $prefix, string $title, string $description): array
    {
        return array_values(array_map(
            fn (string $slug, array $page): string => $this->link($page[$title], $prefix . $slug, $page[$description]),
            array_keys($pages),
            $pages,
        ));
    }

    private function link(string $title, string $path, string $description): string
    {
        return sprintf('- [%s](%s): %s', $title, url($path), $description);
    }
}
