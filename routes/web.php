<?php

declare(strict_types=1);

use App\Http\Controllers\Api\UserAvatarController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\ConfirmPasswordController;
use App\Http\Controllers\Auth\CorrectEmailController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\ChangeEmailController;
use App\Http\Controllers\ConnectedAppController;
use App\Http\Controllers\DeleteAccountController;
use App\Http\Controllers\DiaryController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\FollowerController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\JournalPromptController;
use App\Http\Controllers\LlmsTxtController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PasskeyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\UserDataController;
use App\Http\Controllers\UsernameController;
use App\Http\Controllers\WeeklyGoalController;
use App\Http\Middleware\SpamTrap;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::view('/', 'welcome')->middleware('guest');
// Kept on the device by the service worker and shown when there is no connection.
Route::view('/offline', 'offline')->name('offline');
Route::get('/write', [DiaryController::class, 'tryWriting'])->name('diary.try');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login');

    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware(['throttle:register', SpamTrap::class]);

    Route::get('/password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email')->middleware('throttle:password-reset');

    Route::get('/password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/password/reset', [ResetPasswordController::class, 'reset'])->name('password.update')->middleware('throttle:password-reset');
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function (): void {
    Route::get('/email/verify', [VerificationController::class, 'show'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])->name('verification.verify');
    Route::put('/email/verify', CorrectEmailController::class)->name('verification.email')->middleware('throttle:6,1');
    Route::post('/email/verification-notification', [VerificationController::class, 'resend'])->name('verification.resend');

    Route::get('/password/confirm', [ConfirmPasswordController::class, 'showConfirmForm'])->name('password.confirm');
    Route::post('/password/confirm', [ConfirmPasswordController::class, 'confirm']);
});

Route::get('/password/change', [ChangePasswordController::class, 'showForm'])->middleware('auth');
Route::post('/password/change', [ChangePasswordController::class, 'change'])->name('password.change')->middleware('auth');

Route::get('/home', HomeController::class)->name('home')->middleware('auth');
Route::post('/contact', [PageController::class, 'send'])->name('contact.send')->middleware(['throttle:contact', SpamTrap::class]);

Route::get('/search', [SearchController::class, 'show'])->name('search');

Route::get('/user/{user:username}', [ProfileController::class, 'show'])->name('profile.show');
Route::post('/profile/{user:username}', [ProfileController::class, 'update']);

Route::post('/profile/{user:username}/follow', [FollowController::class, 'store'])->middleware('auth');

Route::post('/api/users/{user:username}/avatar', [UserAvatarController::class, 'store'])->middleware('auth');

Route::view('/about', 'pages.about');
Route::view('/faq', 'pages.faq');
Route::view('/security', 'pages.security');
Route::view('/for-students', 'pages.for-students');
foreach (config('landing-pages.pages') as $slug => $page) {
    Route::view("/{$slug}", 'pages.landing', ['page' => $page])->name("landing.{$slug}");
}

Route::view('/contact', 'pages.contact');
Route::view('/success', 'pages.success');
Route::view('/request-data', 'pages.request-data')->middleware('password.confirm');
Route::post('/request-data', [UserDataController::class, 'send'])->middleware('password.confirm')->name('request.data');

Route::middleware(['auth'])->group(function (): void {
    Route::get('/diaries', [DiaryController::class, 'index']);
    Route::get('/diaries/create', [DiaryController::class, 'create'])->name('diary.create');
    Route::post('/diaries', [DiaryController::class, 'store'])->name('diary.store');
    Route::get('/diaries/{diary}/edit', [DiaryController::class, 'edit'])->name('diary.edit');
    Route::put('/diaries/{diary}', [DiaryController::class, 'update'])->name('diary.update');
    Route::delete('/diaries/{diary}', [DiaryController::class, 'destroy'])->name('diary.destroy');

    Route::post('/follow/{user:username}', [FollowController::class, 'store'])->name('follow.store');
    Route::post('/followers/{user:username}', [FollowerController::class, 'accept'])->name('followers.accept');
    Route::delete('/followers/{user:username}', [FollowerController::class, 'destroy'])->name('followers.destroy');
});

/* Sitemap Route */
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.xml');
Route::get('/llms.txt', LlmsTxtController::class);

Route::get('/settings', SettingController::class)->middleware('verified');
Route::put('/settings/reminders', [ReminderController::class, 'update'])->name('settings.reminders')->middleware('verified');

// Leaving must not depend on a working email address.
Route::middleware('auth')->group(function (): void {
    Route::get('/settings/delete-account', [DeleteAccountController::class, 'show'])->name('account.delete');
    Route::delete('/settings/delete-account', [DeleteAccountController::class, 'destroy'])->name('account.destroy')->middleware('throttle:6,1');
});

Route::get('/settings/passkeys', PasskeyController::class)->name('passkeys')->middleware(['auth', 'password.confirm']);

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::put('/settings/email', [ChangeEmailController::class, 'store'])->name('settings.email')->middleware('throttle:6,1');
    Route::get('/settings/email/{user}', [ChangeEmailController::class, 'confirm'])->name('settings.email.confirm')->whereNumber('user')->middleware('signed');
    Route::post('/settings/push', [PushSubscriptionController::class, 'store'])->name('settings.push');
    Route::delete('/settings/push', [PushSubscriptionController::class, 'destroy']);
    Route::put('/settings/goal', [WeeklyGoalController::class, 'update'])->name('settings.goal');

    Route::post('/settings/import', [ImportController::class, 'store'])->name('import.store')->middleware('throttle:10,1');
    Route::get('/settings/import', [ImportController::class, 'show'])->name('import.show');
    Route::post('/settings/import/confirm', [ImportController::class, 'confirm'])->name('import.confirm')->middleware('throttle:10,1');
    Route::delete('/settings/import', [ImportController::class, 'destroy'])->name('import.destroy');

    Route::post('/settings/apps', [ConnectedAppController::class, 'approve'])->name('connected-apps.approve');
    Route::put('/settings/apps/{app}', [ConnectedAppController::class, 'update'])->name('connected-apps.update')->whereNumber('app');
    Route::delete('/settings/apps/{app}', [ConnectedAppController::class, 'destroy'])->name('connected-apps.destroy')->whereNumber('app');
});

// The service worker answers "Share to Ediary" on the device. This only runs when it isn't active yet.
Route::post('/share', fn () => redirect()->route('diary.create')->with('error', "That didn't come through. Please share it again."));

Route::middleware('signed')->group(function (): void {
    Route::get('/reminders/unsubscribe/{user}', [ReminderController::class, 'confirmUnsubscribe'])->name('reminders.unsubscribe');
    Route::post('/reminders/unsubscribe/{user}', [ReminderController::class, 'unsubscribe']);
    Route::post('/reminders/later/{user}', [ReminderController::class, 'later'])->name('reminders.later')->middleware('throttle:10,1');
});
Route::put('/username', [UsernameController::class, 'update'])->middleware('verified');

Route::view('/blog', 'blogs.index');
Route::permanentRedirect('/blogs', '/blog');
// Retired: merged into the beginner's guide.
Route::permanentRedirect('/blogs/how-to-write-diary', '/blogs/how-to-start-writing-a-diary');

Route::get('/journal-prompts', [JournalPromptController::class, 'index'])->name('journal-prompts');
Route::get('/journal-prompts/{slug}', [JournalPromptController::class, 'show'])->name('journal-prompts.show');
foreach (config('blog.posts') as $slug => $post) {
    Route::view("/blogs/{$slug}", "blogs.{$post['view']}", ['post' => ['slug' => $slug] + $post])->name("blogs.{$post['view']}");
}

Route::post('/diary/sync', [SyncController::class, 'store'])
    ->name('diary.sync')
    ->middleware('auth');

// Search & Filters
Route::get('/diary/search', App\Http\Controllers\Diary\SearchController::class)
    ->name('diary.search')
    ->middleware('auth');

Route::get('/diary/tag/{tag}', [DiaryController::class, 'byTag'])
    ->name('diary.tag')
    ->middleware('auth');

Route::get('/diary/mood/{mood}', [DiaryController::class, 'byMood'])
    ->name('diary.mood')
    ->middleware('auth');

// Analytics & Stats
Route::get('/diary/recent', [DiaryController::class, 'recent'])
    ->name('diary.recent')
    ->middleware('auth');

Route::get('/diary/stats', [DiaryController::class, 'stats'])
    ->name('diary.stats')
    ->middleware('auth');

// Engagement
Route::post('/diary/{diary}/like', [DiaryController::class, 'like'])
    ->name('diary.like')
    ->middleware('auth');

Route::post('/diary/{diary}/comment', [DiaryController::class, 'comment'])
    ->name('diary.comment')
    ->middleware('auth');

Route::delete('/comments/{comment}', [DiaryController::class, 'deleteComment'])
    ->name('comment.destroy')
    ->middleware('auth');

// Export
Route::get('/diary/export', [DiaryController::class, 'export'])
    ->name('diary.export')
    ->middleware('auth');

// Public views
Route::get('/diary/public/{diary}', [DiaryController::class, 'showPublic'])
    ->name('diary.public');

Route::get('/explore', [DiaryController::class, 'explore'])
    ->name('diary.explore')
    ->middleware('auth');
