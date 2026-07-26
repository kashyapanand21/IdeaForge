<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HackathonController;
use App\Http\Controllers\HackathonMilestoneController;
use App\Http\Controllers\IdeaAttachmentController;
use App\Http\Controllers\IdeaController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamInviteController;
use App\Http\Controllers\TeamMemberController;
use App\Http\Controllers\VoteController;
use Illuminate\Support\Facades\Route;

// Public
Route::inertia('/', 'welcome')->name('home');

// Guest-only
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->name('password.email');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])->name('password.update');
});

// Auth-only
Route::middleware('auth')->group(function () {

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed')
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/invites/{token}', [TeamInviteController::class, 'confirm'])
        ->name('invites.confirm');
    Route::get('/invites/{token}/decline', [TeamInviteController::class, 'declinePage'])
        ->name('invites.decline-page');

    // App routes — require verified email
    Route::middleware('verified')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Literal path registered BEFORE the ideas resource route — otherwise
        // GET /ideas/{idea} (from Route::resource below) would greedily match
        // /ideas/export/csv first, treating "export" as an idea ID and 404ing
        // before this route is ever reached.
        Route::get('/ideas/export/csv', [IdeaController::class, 'exportCsv'])->name('ideas.export');

        // Ideas — real resource routes replacing the old stubs
        Route::resource('ideas', IdeaController::class);
        Route::post('/ideas/{idea}/share', [IdeaController::class, 'share'])
            ->name('ideas.share');
        Route::post('/ideas/{idea}/status', [IdeaController::class, 'changeStatus'])
            ->name('ideas.status');
        Route::post('/ideas/{idea}/pin', [IdeaController::class, 'pin'])
            ->name('ideas.pin');
        Route::post('/ideas/{idea}/vote', [VoteController::class, 'store'])
            ->name('ideas.vote');
        Route::post('/ideas/{idea}/comments', [CommentController::class, 'store'])
            ->name('comments.store');
        Route::post('/comments/{comment}/replies', [CommentController::class, 'reply'])
            ->name('comments.reply');
        Route::patch('/comments/{comment}', [CommentController::class, 'update'])
            ->name('comments.update');
        Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])
            ->name('comments.destroy');
        Route::post('/ideas/{idea}/attachments', [IdeaAttachmentController::class, 'store'])
            ->name('idea-attachments.store');
        Route::delete('/attachments/{attachment}', [IdeaAttachmentController::class, 'destroy'])
            ->name('idea-attachments.destroy');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

        Route::inertia('/profile', 'profile/index')->name('profile.index');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
        Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');

        // Teams
        Route::resource('teams', TeamController::class);
        Route::post('/teams/{team}/transfer-ownership', [TeamController::class, 'transferOwnership'])
            ->name('teams.transfer-ownership');
        Route::post('/teams/{team}/avatar', [TeamController::class, 'updateAvatar'])
            ->name('teams.avatar.update');
        Route::delete('/teams/{team}/avatar', [TeamController::class, 'destroyAvatar'])
            ->name('teams.avatar.destroy');

        Route::post('/teams/{team}/invites', [TeamInviteController::class, 'store'])
            ->name('teams.invites.store');
        Route::delete('/teams/{team}/invites/{invite}', [TeamInviteController::class, 'destroy'])
            ->name('teams.invites.destroy');

        Route::post('/invites/{token}/accept', [TeamInviteController::class, 'accept'])
            ->name('invites.accept');
        Route::post('/invites/{token}/decline', [TeamInviteController::class, 'decline'])
            ->name('invites.decline');

        Route::delete('/teams/{team}/members/{user}', [TeamMemberController::class, 'destroy'])
            ->name('teams.members.destroy');
        Route::delete('/teams/{team}/leave', [TeamMemberController::class, 'leave'])
            ->name('teams.leave');
        Route::get('/hackathons', [HackathonController::class, 'index'])->name('hackathons.index');
        Route::post('/hackathons', [HackathonController::class, 'store'])->name('hackathons.store');
        Route::get('/hackathons/{hackathon}', [HackathonController::class, 'show'])->name('hackathons.show');
        Route::get('/hackathons/{hackathon}/export/csv', [HackathonController::class, 'exportMilestonesCsv'])
            ->name('hackathons.export-milestones');
        Route::post('/hackathons/{hackathon}/status', [HackathonController::class, 'changeStatus'])->name('hackathons.status');
        Route::delete('/hackathons/{hackathon}', [HackathonController::class, 'destroy'])->name('hackathons.destroy');

        Route::post('/hackathons/{hackathon}/milestones', [HackathonMilestoneController::class, 'store'])
            ->name('hackathon-milestones.store');
        Route::patch('/milestones/{milestone}', [HackathonMilestoneController::class, 'update'])
            ->name('hackathon-milestones.update');
        Route::post('/milestones/{milestone}/done', [HackathonMilestoneController::class, 'markDone'])
            ->name('hackathon-milestones.mark-done');
        Route::delete('/milestones/{milestone}', [HackathonMilestoneController::class, 'destroy'])
            ->name('hackathon-milestones.destroy');
    });
});
