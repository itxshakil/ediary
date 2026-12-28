<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ServiceWorkerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * One missing core asset makes the whole service worker install fail, which silently
     * disables offline support, so every precached URL must exist.
     */
    #[Test]
    public function the_service_worker_and_its_precache_list_are_never_cached(): void
    {
        $htaccess = (string) file_get_contents(public_path('.htaccess'));

        $this->assertStringContainsString('<FilesMatch "^(service-worker|sw-precache)\\.js$">', $htaccess);
        $this->assertStringContainsString('Header set Cache-Control "no-cache"', $htaccess);
    }

    #[Test]
    public function every_precached_core_asset_exists(): void
    {
        $script = (string) file_get_contents(public_path('service-worker.js'));
        preg_match_all('/const CORE_(?:FILES|PAGES) = \[(.*?)\];/s', $script, $lists);
        preg_match_all("/'([^']+)'/", implode(',', $lists[1]), $urls);

        $this->assertCount(2, $lists[1], 'Could not find CORE_FILES and CORE_PAGES in service-worker.js');

        $user = User::factory()->create();

        foreach ($urls[1] as $url) {
            if (is_file(public_path($url))) {
                continue;
            }

            // Some pages exist for one audience only ("/" for guests, "/home" once signed in);
            // the worker skips redirected responses, so each page must load for someone.
            $this->app['auth']->forgetGuards();
            $guest = $this->get($url)->status();
            $signedIn = $this->actingAs($user)->get($url)->status();
            $this->assertContains(200, [$guest, $signedIn], "{$url} should load for guests or signed-in users");
        }
    }

    #[Test]
    public function the_build_precache_manifest_lists_existing_assets(): void
    {
        $script = (string) file_get_contents(public_path('build/sw-precache.js'));
        preg_match_all('#"(/build/[^"]+)"#', $script, $assets);

        $this->assertNotEmpty($assets[1]);

        foreach ($assets[1] as $asset) {
            $this->assertFileExists(public_path($asset));
        }
    }

    /**
     * Browsers only offer to install the app when the linked manifest is valid and its icons load.
     */
    #[Test]
    public function the_layout_links_one_valid_manifest_whose_files_exist(): void
    {
        $html = $this->get('/about')->assertOk()->getContent();

        preg_match_all('/<link rel="manifest" href="([^"]+)"/', (string) $html, $links);
        $this->assertCount(1, $links[1], 'Exactly one manifest should be linked');

        $manifest = json_decode((string) file_get_contents(public_path($links[1][0])), associative: true, flags: JSON_THROW_ON_ERROR);

        $this->assertArrayHasKey('id', $manifest);
        $this->assertArrayHasKey('theme_color', $manifest);
        $sizes = array_column($manifest['icons'], 'sizes');
        $this->assertContains('192x192', $sizes);
        $this->assertContains('512x512', $sizes);

        foreach ([...$manifest['icons'], ...$manifest['screenshots'] ?? []] as $image) {
            $this->assertFileExists(public_path($image['src']));
        }
    }

    /**
     * Browsers quietly ignore an icon or screenshot whose real size isn't the one it claims.
     */
    #[Test]
    public function every_manifest_image_is_the_size_it_claims(): void
    {
        $manifest = $this->manifest();

        foreach ([...$manifest['icons'], ...$manifest['screenshots'], ...array_merge(...array_column($manifest['shortcuts'], 'icons'))] as $image) {
            $size = getimagesize(public_path($image['src']));
            $this->assertIsArray($size, $image['src']);
            $this->assertSame($image['sizes'], "{$size[0]}x{$size[1]}", $image['src']);
        }
    }

    #[Test]
    public function the_app_can_be_installed_well_on_phones_tablets_and_computers(): void
    {
        $manifest = $this->manifest();

        $this->assertArrayNotHasKey('orientation', $manifest, 'Tablets are used sideways too');
        $this->assertEqualsCanonicalizing(['any', 'maskable', 'monochrome'], array_values(array_unique(array_column($manifest['icons'], 'purpose'))));
        $this->assertEqualsCanonicalizing(['narrow', 'wide'], array_values(array_unique(array_column($manifest['screenshots'], 'form_factor'))));
        foreach ($manifest['screenshots'] as $screenshot) {
            $this->assertNotEmpty($screenshot['label']);
        }
    }

    #[Test]
    public function reminders_come_from_push_only(): void
    {
        $worker = (string) file_get_contents(public_path('service-worker.js'));
        $pwa = (string) file_get_contents(resource_path('js/modules/pwa.js'));

        $this->assertStringContainsString("addEventListener('push'", $worker);
        // The device can't know whether someone already wrote today, so it no longer decides by itself.
        $this->assertStringNotContainsString('periodicsync', $worker);
        $this->assertStringNotContainsString('periodicSync.register', $pwa);
    }

    #[Test]
    public function the_installed_app_opens_offline_and_redirects_are_never_cached(): void
    {
        $worker = (string) file_get_contents(public_path('service-worker.js'));

        $this->assertStringContainsString('cache.match(request, { ignoreSearch: true })', $worker);
        $this->assertStringContainsString('fresh.ok && !fresh.redirected', $worker);
    }

    /**
     * @return array<string, mixed>
     */
    private function manifest(): array
    {
        return json_decode((string) file_get_contents(public_path('manifest.webmanifest')), associative: true, flags: JSON_THROW_ON_ERROR);
    }
}
