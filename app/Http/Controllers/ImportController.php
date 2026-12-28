<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Diary\ImportDiariesAction;
use App\Enums\Privacy;
use App\Exceptions\UnreadableBackup;
use App\Support\DiaryBackup;
use App\Support\PendingImport;
use App\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Restores entries from an export in two steps: choose a file and see what is in it, then add them.
 */
final readonly class ImportController
{
    private const int LARGEST_FILE_KB = 20 * 1024;

    public function __construct(private PendingImport $pending) {}

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['backup' => ['required', 'file', 'max:' . self::LARGEST_FILE_KB]], [
            'backup.required' => 'Choose a file first.',
            'backup.max' => 'This file is larger than 20 MB, which is too big to import.',
            'backup.uploaded' => "The file didn't arrive. It may be too big, or the connection dropped.",
        ]);

        $json = (string) $request->file('backup')->get();

        try {
            DiaryBackup::parse($json);
        } catch (UnreadableBackup $unreadableBackup) {
            return redirect('/settings')->withErrors(['backup' => $unreadableBackup->getMessage()]);
        }

        $this->pending->put($this->user($request), $json);

        return redirect()->route('import.show');
    }

    public function show(Request $request, ImportDiariesAction $action): RedirectResponse|View
    {
        $backup = $this->backup($request);
        if (! $backup instanceof DiaryBackup) {
            return $this->askAgain();
        }

        $user = $this->user($request);
        $missing = $action->missing($user, $backup);
        $times = array_column($backup->entries, 'written_at');

        return view('settings.import', [
            'total' => count($backup->entries),
            'new' => count($missing),
            'shared' => count(array_filter($missing, static fn (array $entry): bool => $entry['privacy'] !== Privacy::Private)),
            'from' => min($times)->setTimezone($user->localTimezone()),
            'to' => max($times)->setTimezone($user->localTimezone()),
        ]);
    }

    public function confirm(Request $request, ImportDiariesAction $action): RedirectResponse
    {
        $backup = $this->backup($request);
        if (! $backup instanceof DiaryBackup) {
            return $this->askAgain();
        }

        $added = $action->execute($this->user($request), $backup);
        $this->pending->forget($this->user($request));

        return redirect('/diaries')->with('success', number_format($added) . ' ' . Str::plural('entry', $added) . ' added to your diary.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->pending->forget($this->user($request));

        return redirect('/settings')->with('success', 'Nothing was imported.');
    }

    private function backup(Request $request): ?DiaryBackup
    {
        $json = $this->pending->get($this->user($request));

        // It was read once before it was kept, so it reads again.
        return $json === null ? null : DiaryBackup::parse($json);
    }

    private function askAgain(): RedirectResponse
    {
        return redirect('/settings')->with('error', 'Please choose the file again. We only keep it for a short while.');
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
