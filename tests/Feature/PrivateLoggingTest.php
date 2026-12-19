<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\ExceptionOccurred;
use App\Services\Core\ErrorReporter;
use App\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Override;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * Entries are encrypted at rest, so what people write must not leak into logs or error emails.
 */
final class PrivateLoggingTest extends TestCase
{
    use RefreshDatabase;

    private string $log;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->log = (string) tempnam(sys_get_temp_dir(), 'request-log');
        config(['logging.channels.request' => ['driver' => 'single', 'path' => $this->log]]);
    }

    #[Override]
    protected function tearDown(): void
    {
        File::delete($this->log);

        parent::tearDown();
    }

    #[Test]
    public function the_request_log_names_the_route_but_not_what_was_written(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/diaries', ['entry' => 'MARKER form']);
        $this->actingAs($user)->postJson('/diary/sync', ['entry' => 'MARKER json'])->assertCreated();
        $this->actingAs($user)->getJson('/diaries')->assertOk()->assertSee('MARKER');
        $this->actingAs($user)->get('/diary/search?q=MARKER')->assertOk();
        $this->get('/password/reset/MARKER');

        $log = File::get($this->log);
        $this->assertStringNotContainsString('MARKER', $log);
        $this->assertStringContainsString('POST diaries', $log);
        $this->assertStringContainsString('"user_id":' . $user->id, $log);
    }

    #[Test]
    public function failed_validation_is_logged_by_field_name_only(): void
    {
        $this->post('/register', ['email' => 'MARKER', 'password' => 'MARKER']);

        $log = File::get($this->log);
        $this->assertStringContainsString('"invalid_fields":["email","password"]', $log);
        $this->assertStringNotContainsStringIgnoringCase('MARKER', $log);
    }

    #[Test]
    public function a_failed_save_does_not_log_the_title(): void
    {
        config(['logging.default' => 'request']);
        Schema::drop('taggables');
        Schema::table('diaries', fn (Blueprint $table) => $table->renameColumn('mood', 'mood_gone'));

        $this->actingAs(User::factory()->create())
            ->postJson('/diaries', ['entry' => 'MARKER text', 'title' => 'MARKER title'])->assertStatus(500);

        $log = File::get($this->log);
        $this->assertStringContainsString('mood', $log);
        $this->assertStringNotContainsString('MARKER', $log);
    }

    #[Test]
    public function different_query_errors_are_each_emailed(): void
    {
        Mail::fake();
        config(['mail.support.address' => 'dev@example.com']);

        foreach (['select * from missing_one', 'select * from missing_two', 'select * from missing_two'] as $sql) {
            try {
                DB::select($sql);
            } catch (QueryException $exception) {
                app(ErrorReporter::class)->report($exception);
            }
        }

        Mail::assertSent(ExceptionOccurred::class, 2);
    }

    #[Test]
    public function error_emails_leave_out_what_was_written(): void
    {
        Mail::fake();
        config(['mail.support.address' => 'dev@example.com']);
        request()->merge(['entry' => 'MARKER']);

        $reporter = app(ErrorReporter::class);
        $exception = (fn (string $entry): RuntimeException => new RuntimeException('Boom'))('MARKER');
        $reporter->report($exception);
        $reporter->report($exception);

        Mail::assertSent(ExceptionOccurred::class, 1);
        Mail::assertSent(ExceptionOccurred::class, function (ExceptionOccurred $mail): bool {
            $html = $mail->render();

            return str_contains($html, 'Boom') && ! str_contains($html, 'MARKER');
        });
    }
}
