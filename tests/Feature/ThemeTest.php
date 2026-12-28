<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ThemeTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function every_kind_of_page_applies_the_chosen_theme_before_it_is_painted(): void
    {
        foreach (['/about', '/offline', '/no-such-page'] as $path) {
            $html = (string) $this->get($path)->getContent();

            $script = mb_strpos($html, "localStorage.getItem('theme')");
            $this->assertNotFalse($script, $path);
            $this->assertLessThan(mb_strpos($html, 'rel="stylesheet"'), $script, "{$path} would flash the wrong theme");
        }

        $this->assertStringContainsString("localStorage.getItem('theme')", (string) file_get_contents(public_path('offline.html')));
    }

    #[Test]
    public function guests_and_writers_can_choose_light_dark_or_device(): void
    {
        $this->get('/about')->assertSeeInOrder(['Light', 'Dark', 'Device']);
        $this->actingAs(User::factory()->create())->get('/settings')->assertSeeInOrder(['Appearance', 'Light', 'Dark', 'Device']);
    }
}
