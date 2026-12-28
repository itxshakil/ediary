<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Diary;
use App\Enums\Privacy;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use Override;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ConnectedAppsTest extends TestCase
{
    use RefreshDatabase;

    private const string CALLBACK = 'https://app.example/callback';

    private const string VERIFIER = 'a-verifier-that-is-long-enough-for-the-oauth-specification';

    /**
     * The tests bring their own keys: a clean checkout has none.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $private);
        config(['passport.private_key' => $private, 'passport.public_key' => openssl_pkey_get_details($key)['key']]);
    }

    #[Test]
    public function an_app_can_register_connect_renew_and_be_disconnected(): void
    {
        $this->postJson('/mcp', [])->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Bearer realm="mcp", resource_metadata="' . url('/.well-known/oauth-protected-resource/mcp') . '"');

        $client = $this->postJson('/oauth/register', ['client_name' => 'Helper', 'redirect_uris' => [self::CALLBACK]])
            ->assertCreated()->json('client_id');
        $user = User::factory()->create();
        $tokens = $this->connect($user, $client)->assertOk()->json();

        $this->withToken($tokens['access_token'])->rpc('tools/list')->assertOk();
        $app = $user->connectedApps()->sole();
        $this->assertFalse($app->can_read);
        $this->assertNotNull($app->last_used_at);

        $renew = fn (string $token): TestResponse => $this->post('/oauth/token', ['grant_type' => 'refresh_token', 'client_id' => $client, 'refresh_token' => $token]);
        $tokens = $renew($tokens['refresh_token'])->assertOk()->json();

        $this->actingAs($user, 'web')->delete("/settings/apps/{$app->id}")->assertRedirect(url('/settings') . '#connected-apps');

        $this->app['auth']->forgetGuards();
        $this->withToken($tokens['access_token'])->rpc('tools/list')->assertUnauthorized();
        $renew($tokens['refresh_token'])->assertStatus(400);
        $this->assertDatabaseCount('connected_apps', 0);
    }

    #[Test]
    public function the_consent_page_is_plain_about_who_is_asking(): void
    {
        $client = $this->client('<b>Claude</b>');
        $user = User::factory()->create();

        $this->get($this->authorizeUrl($client))->assertRedirect('/login');
        $this->actingAs($user)->get($this->authorizeUrl($client))->assertOk()
            ->assertSee('Connect <b>Claude</b>?')
            ->assertSee('app.example')
            ->assertSee('Also let it read my diary')
            ->assertDontSeeHtml('checked="')
            ->assertDontSeeHtml('checked />')
            ->assertHeader('X-Frame-Options', 'DENY');

        $this->actingAs(User::factory()->create(['email_verified_at' => null]))->get($this->authorizeUrl($client))
            ->assertOk()->assertSee('verify your email address first')->assertDontSee('can_read');
    }

    #[Test]
    public function nothing_is_recorded_for_a_forged_or_cancelled_request(): void
    {
        $client = $this->client();
        $this->actingAs(User::factory()->create());

        $this->post('/settings/apps', ['client_id' => $client, 'auth_token' => 'made-up', 'can_read' => 1])->assertForbidden();

        $token = $this->get($this->authorizeUrl($client))->viewData('authToken');
        $this->delete('/oauth/authorize', ['auth_token' => $token])->assertRedirectContains('error=access_denied');

        $this->assertDatabaseCount('connected_apps', 0);
    }

    #[Test]
    public function apps_may_only_return_to_secure_sites_this_computer_or_known_editors(): void
    {
        $register = fn (string $uri): TestResponse => $this->postJson('/oauth/register', ['redirect_uris' => [$uri]]);

        foreach (['https://claude.ai/api/mcp/auth_callback', 'http://localhost:6274/callback', 'http://127.0.0.1:33418/', 'cursor://anysphere.cursor-mcp/oauth/callback'] as $uri) {
            $register($uri)->assertCreated();
        }
        foreach (['http://example.com/callback', 'http://localhost.example.com/', 'javascript://example.com/%0aalert(1)', 'unknown://app/callback'] as $uri) {
            $register($uri)->assertStatus(400);
        }
    }

    #[Test]
    public function an_app_that_may_only_add_cannot_read(): void
    {
        $user = $this->connected(canRead: false);
        $diary = Diary::factory()->create(['user_id' => $user->id, 'title' => 'Secret title']);

        $this->assertSame(['add-entry-tool', 'journal-prompt-tool'], $this->toolNames());
        foreach (['search-entries-tool' => [], 'read-entries-tool' => ['ids' => [$diary->id]], 'diary-stats-tool' => []] as $tool => $arguments) {
            $response = $this->callTool($tool, $arguments);
            $this->assertNotNull($response->json('error'), $tool);
            $response->assertDontSee('Secret title');
        }
    }

    #[Test]
    public function added_entries_are_always_private(): void
    {
        $this->travelTo('2026-10-20 20:00');
        $user = $this->connected(canRead: false, attributes: ['timezone' => 'Asia/Kolkata']);

        $result = $this->callTool('add-entry-tool', ['entry' => 'Went out', 'mood' => 'calm', 'tags' => ['walks', '2026'], 'privacy' => 'public']);
        $this->callTool('add-entry-tool', ['entry' => 'Earlier', 'date' => '2026-10-01']);

        // 20:00 UTC is already the next day in Kolkata.
        $result->assertJsonPath('result.structuredContent.date', '2026-10-21');
        [$first, $second] = $user->diaries()->oldest('id')->get();
        $this->assertSame([Privacy::Private, 'Went out'], [$first->privacy, $first->entry]);
        $this->assertEqualsCanonicalizing(['walks', '2026'], $first->tags->pluck('name')->all());
        $this->assertSame('2026-10-01 12:00', $second->created_at->setTimezone('Asia/Kolkata')->format('Y-m-d H:i'));
    }

    #[Test]
    public function bad_entries_are_refused_with_a_reason(): void
    {
        $this->travelTo('2026-10-20 12:00');
        $user = $this->connected(canRead: false);

        foreach ([[], ['entry' => 'x', 'mood' => 'peckish'], ['entry' => 'x', 'date' => '2026-12-01'], ['entry' => 'x', 'date' => 'yesterday'], ['entry' => 'x', 'date' => '1899-12-31'], ['entry' => 'x', 'tags' => ['a,b']]] as $arguments) {
            $this->callTool('add-entry-tool', $arguments)->assertJsonPath('result.isError', expect: true);
        }
        $this->assertSame(0, $user->diaries()->count());
    }

    #[Test]
    public function a_reading_app_sees_only_the_writers_own_entries(): void
    {
        $this->travelTo('2026-10-20 12:00');
        $user = $this->connected(canRead: true);
        $mine = Diary::factory()->create(['user_id' => $user->id, 'title' => 'River walk', 'entry' => 'It was still.', 'mood' => 'calm', 'created_at' => '2026-10-19 10:00']);
        Diary::factory()->create(['user_id' => $user->id, 'title' => 'River flood', 'mood' => 'anxious', 'created_at' => '2026-09-01 10:00']);
        $theirs = Diary::factory()->create(['user_id' => User::factory()->create()->id, 'title' => 'River of theirs', 'entry' => 'Not yours', 'privacy' => 'public']);

        $this->assertCount(5, $this->toolNames());
        $this->callTool('search-entries-tool', ['query' => 'river', 'from' => '2026-10-01'])
            ->assertJsonPath('result.structuredContent.total', 1)
            ->assertJsonPath('result.structuredContent.entries.0.title', 'River walk')
            ->assertDontSee('It was still.');
        $this->callTool('read-entries-tool', ['ids' => [$mine->id, $theirs->id]])
            ->assertJsonCount(1, 'result.structuredContent.entries')
            ->assertJsonPath('result.structuredContent.entries.0.entry', 'It was still.')
            ->assertDontSee('Not yours');
        $this->callTool('read-entries-tool', ['ids' => [$theirs->id]])->assertJsonPath('result.isError', expect: true);
        $this->callTool('diary-stats-tool')
            ->assertJsonPath('result.structuredContent.total_entries', 2)
            ->assertJsonPath('result.structuredContent.moods.calm', 1);
    }

    #[Test]
    public function reading_can_be_switched_in_settings_but_only_by_the_writer(): void
    {
        $user = $this->connected(canRead: false);
        $app = $user->connectedApps()->sole();

        $this->actingAs(User::factory()->create(), 'web')->put("/settings/apps/{$app->id}", ['can_read' => 1])->assertNotFound();
        $this->delete("/settings/apps/{$app->id}")->assertNotFound();
        $this->assertFalse($app->fresh()->can_read);

        $this->actingAs($user, 'web')->put("/settings/apps/{$app->id}", ['can_read' => 1]);
        $this->assertTrue($app->fresh()->can_read);
        $this->get('/settings')->assertOk()->assertSee(url('/mcp'))->assertSee('Test app')->assertSee('read your diary');
    }

    #[Test]
    public function an_expired_token_is_not_reported_as_an_error(): void
    {
        Exceptions::fake();

        $this->withToken('not-a-real-token')->rpc('tools/list')->assertUnauthorized();

        Exceptions::assertNothingReported();
    }

    #[Test]
    public function an_unverified_writer_cannot_be_reached(): void
    {
        $this->connected(canRead: true, attributes: ['email_verified_at' => null]);

        $this->rpc('tools/list')->assertForbidden();
    }

    #[Test]
    public function changing_the_password_disconnects_every_app(): void
    {
        Mail::fake();
        $user = $this->connected(canRead: true, attributes: ['password' => bcrypt('old-password')]);

        $this->actingAs($user, 'web')->post('/password/change', [
            'current-password' => 'old-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect('/home');

        $this->assertSame(0, $user->connectedApps()->count());
    }

    #[Test]
    public function only_old_registrations_nobody_connected_are_pruned(): void
    {
        $this->connected(canRead: false);
        $this->client('Never connected');
        $left = User::factory()->create()->connectedApps()->create(['client_id' => $this->client('Just disconnected')]);
        $this->travel(2)->months();
        $this->client('New');
        $left->disconnect();

        $this->artisan('apps:prune')->assertSuccessful();

        $this->assertEqualsCanonicalizing(['Test app', 'Just disconnected', 'New'], Passport::client()->newQuery()->pluck('name')->all());
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function connected(bool $canRead, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $client = $this->client('Test app');
        $user->connectedApps()->create(['client_id' => $client, 'can_read' => $canRead]);
        Passport::actingAs($user, ['mcp:use'], client: Passport::client()->newQuery()->findOrFail($client));

        return $user;
    }

    private function client(string $name = 'Test app'): string
    {
        return resolve(ClientRepository::class)
            ->createAuthorizationCodeGrantClient($name, [self::CALLBACK], confidential: false)
            ->getKey();
    }

    private function connect(User $user, string $client): TestResponse
    {
        $token = $this->actingAs($user, 'web')->get($this->authorizeUrl($client))->assertOk()->viewData('authToken');
        $location = $this->post('/settings/apps', ['client_id' => $client, 'auth_token' => $token])
            ->assertRedirectContains(self::CALLBACK)->headers->get('Location');
        parse_str((string) parse_url((string) $location, PHP_URL_QUERY), $query);
        $this->app['auth']->forgetGuards();

        return $this->post('/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $client,
            'redirect_uri' => self::CALLBACK,
            'code_verifier' => self::VERIFIER,
            'code' => $query['code'],
        ]);
    }

    private function authorizeUrl(string $client): string
    {
        return '/oauth/authorize?' . http_build_query([
            'client_id' => $client,
            'redirect_uri' => self::CALLBACK,
            'response_type' => 'code',
            'scope' => 'mcp:use',
            'state' => Str::random(),
            'code_challenge' => mb_rtrim(strtr(base64_encode(hash('sha256', self::VERIFIER, binary: true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ]);
    }

    /**
     * @param array<string, mixed> $params
     */
    private function rpc(string $method, array $params = []): TestResponse
    {
        return $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params]);
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function callTool(string $name, array $arguments = []): TestResponse
    {
        return $this->rpc('tools/call', ['name' => $name, 'arguments' => (object) $arguments]);
    }

    /**
     * @return list<string>
     */
    private function toolNames(): array
    {
        return $this->rpc('tools/list')->assertOk()->json('result.tools.*.name');
    }
}
