<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class FaqTest extends TestCase
{
    #[Test]
    public function every_question_opens_to_its_answer(): void
    {
        $response = $this->get('/faq')->assertOk();

        foreach (config('faq.questions') as $faq) {
            $response->assertSeeHtmlInOrder(['<details', '<summary', e($faq['q']), '</summary>', Str::inlineMarkdown($faq['a']), '</details>']);
        }
    }

    #[Test]
    public function search_engines_get_the_same_questions_and_answers_as_plain_text(): void
    {
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', (string) $this->get('/faq')->getContent(), $matches);
        $data = json_decode($matches[1], associative: true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(['https://schema.org', 'FAQPage'], [$data['@context'], $data['@type']]);
        $this->assertSame(array_column(config('faq.questions'), 'q'), array_column($data['mainEntity'], 'name'));
        $this->assertSame(
            'Export your entries in Settings and print the file, or print any page from your browser.',
            collect($data['mainEntity'])->firstWhere('name', 'How can I print my entries?')['acceptedAnswer']['text'],
        );
    }

    #[Test]
    public function the_home_page_answers_the_main_questions_and_links_to_the_rest(): void
    {
        $response = $this->get('/')->assertOk()->assertSeeHtml('href="' . url('/faq') . '"');

        foreach (config('faq.questions') as $faq) {
            ($faq['home'] ?? false) ? $response->assertSee($faq['q']) : $response->assertDontSee($faq['q']);
        }
    }

    #[Test]
    public function links_in_the_answers_work(): void
    {
        preg_match_all('#\]\((/[^)\#]*)#', implode(' ', array_column(config('faq.questions'), 'a')), $links);
        $this->assertNotEmpty($links[1]);

        foreach (array_unique($links[1]) as $path) {
            $this->assertContains($this->get($path)->getStatusCode(), [200, 302], $path);
        }
    }
}
