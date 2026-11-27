<?php

use App\Http\Controllers\Admin\UserApprovalController;
use App\Http\Controllers\Assistant\AssistantController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PendingApprovalController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Mail\DeleteEmailsController;
use App\Http\Controllers\Mail\GmailConnectionController;
use App\Http\Controllers\Mail\MailboxController;
use App\Http\Controllers\Mail\SyncController;
use App\Http\Controllers\Reply\ReplyController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/pending', PendingApprovalController::class)->name('pending');

    Route::middleware('approved')->group(function () {
        Route::get('/', [MailboxController::class, 'index'])->name('mailbox');

        Route::get('/gmail/connect', [GmailConnectionController::class, 'redirect'])->name('gmail.connect');
        Route::get('/gmail/callback', [GmailConnectionController::class, 'callback'])->name('gmail.callback');
        Route::post('/sync', [SyncController::class, 'store'])->middleware('throttle:6,1')->name('sync');

        Route::post('/emails/delete', DeleteEmailsController::class)->middleware('throttle:20,1')->name('emails.delete');
        Route::get('/emails/{email}', [MailboxController::class, 'show'])->can('view', 'email')->name('emails.show');
        Route::get('/emails/{email}/html', [MailboxController::class, 'html'])->can('view', 'email')->name('emails.html');

        Route::post('/assistant/ask', [AssistantController::class, 'ask'])->middleware('throttle:20,1')->name('assistant.ask');
        Route::get('/assistant/chips/{chipKey}', [AssistantController::class, 'chip'])->middleware('throttle:60,1')->name('assistant.chip');

        Route::middleware('can:reply,email')->group(function () {
            Route::post('/emails/{email}/reply/draft', [ReplyController::class, 'draft'])->middleware('throttle:15,1')->name('emails.reply.draft');
            Route::post('/emails/{email}/reply', [ReplyController::class, 'send'])->middleware('throttle:15,1')->name('emails.reply.send');
        });

        Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
            Route::get('/users', [UserApprovalController::class, 'index'])->name('users.index');
            Route::patch('/users/{user}/approve', [UserApprovalController::class, 'approve'])->name('users.approve');
            Route::patch('/users/{user}/revoke', [UserApprovalController::class, 'revoke'])->name('users.revoke');
        });
    });
});
