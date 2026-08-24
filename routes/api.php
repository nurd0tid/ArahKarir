<?php

use App\Http\Controllers\Api\V1\Admin\MediaUploadController;
use App\Http\Controllers\Api\V1\Auth\EmailOtpController;
use App\Http\Controllers\Api\V1\Auth\RegistrationController;
use App\Http\Controllers\Api\V1\Commerce\EntitlementController;
use App\Http\Controllers\Api\V1\Commerce\OrderController;
use App\Http\Controllers\Api\V1\Commerce\PaymentWebhookController;
use App\Http\Controllers\Api\V1\Exam\ExamAttemptController;
use App\Http\Controllers\Api\V1\Exam\QuestionReportController;
use App\Http\Controllers\Api\V1\Learning\FlashcardController;
use App\Http\Controllers\Api\V1\Learning\LearningGroupController;
use App\Http\Controllers\Api\V1\Learning\LiveClassController;
use App\Http\Controllers\Api\V1\Learning\StageResourceController;
use App\Http\Controllers\Api\V1\Ranking\LeaderboardController;
use App\Http\Controllers\Api\V1\SystemPingController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('/system/ping', SystemPingController::class)->name('system.ping');
    Route::post('/auth/register', RegistrationController::class)->middleware('throttle:registration')->name('auth.register');
    Route::post('/auth/email/otp/send', [EmailOtpController::class, 'resend'])->middleware('throttle:otp-resend')->name('auth.email.otp.send');
    Route::post('/auth/email/otp/verify', [EmailOtpController::class, 'verify'])->middleware('throttle:otp-verify')->name('auth.email.otp.verify');
    if (app()->environment(['local', 'testing'])) {
        Route::post('/webhooks/payments/sandbox', PaymentWebhookController::class)->middleware('throttle:120,1')->name('webhooks.payments.sandbox');
    }
    Route::post('/builder/webhooks/payments', PaymentWebhookController::class)->middleware('throttle:120,1')->name('builder.webhooks.payments');
    Route::prefix('admin/media')->name('admin.media.')->middleware(['auth:sanctum', 'account.active', 'backoffice', 'permission:materials.manage', 'throttle:60,1'])->group(function (): void {
        Route::post('/uploads/signature', [MediaUploadController::class, 'signature'])->name('uploads.signature');
        Route::post('/uploads/finalize', [MediaUploadController::class, 'finalize'])->name('uploads.finalize');
    });
    Route::middleware(['auth:sanctum', 'account.active', 'member.verified', 'role:Member'])->group(function (): void {
        Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:30,1')->name('orders.store');
        Route::post('/orders/{order}/payment', [OrderController::class, 'payment'])->middleware('throttle:20,1')->name('orders.payment');
        Route::get('/entitlements', EntitlementController::class)->middleware('throttle:60,1')->name('entitlements.index');
        Route::get('/learning/stages/{stage}/resources', StageResourceController::class)->middleware('throttle:60,1')->name('learning.stages.resources');
        Route::get('/learning/flashcards', [FlashcardController::class, 'index'])->middleware('throttle:60,1')->name('learning.flashcards.index');
        Route::get('/learning/flashcards/{deck}/cards', [FlashcardController::class, 'cards'])->middleware(['profile.complete', 'throttle:60,1'])->name('learning.flashcards.cards');
        Route::get('/learning/groups', LearningGroupController::class)->middleware('throttle:60,1')->name('learning.groups.index');
        Route::get('/live-classes', [LiveClassController::class, 'index'])->middleware('throttle:60,1')->name('live-classes.index');
        Route::get('/live-classes/{liveClass}', [LiveClassController::class, 'show'])->middleware('throttle:60,1')->name('live-classes.show');
        Route::get('/rankings/exams/{exam}', [LeaderboardController::class, 'exam'])->middleware('throttle:60,1')->name('rankings.exams.index');
        Route::get('/rankings/exams/{exam}/me', [LeaderboardController::class, 'examMe'])->middleware('throttle:60,1')->name('rankings.exams.me');
        Route::get('/rankings/global', [LeaderboardController::class, 'global'])->middleware('throttle:60,1')->name('rankings.global.index');
        Route::get('/rankings/global/me', [LeaderboardController::class, 'globalMe'])->middleware('throttle:60,1')->name('rankings.global.me');
        Route::post('/live-classes/{liveClass}/join', [LiveClassController::class, 'join'])->middleware(['profile.complete', 'throttle:live-class-join'])->name('live-classes.join');
        Route::middleware('profile.complete')->group(function (): void {
            Route::post('/exams/{exam}/attempts', [ExamAttemptController::class, 'start'])->middleware('throttle:20,1')->name('exams.attempts.start');
            Route::get('/exam-attempts/{attempt}', [ExamAttemptController::class, 'show'])->middleware('throttle:60,1')->name('exam-attempts.show');
            Route::put('/exam-attempts/{attempt}/answers/{item}', [ExamAttemptController::class, 'saveAnswer'])->middleware('throttle:120,1')->name('exam-attempts.answers.update');
            Route::post('/exam-attempts/{attempt}/navigation', [ExamAttemptController::class, 'navigate'])->middleware('throttle:120,1')->name('exam-attempts.navigation');
            Route::post('/exam-attempts/{attempt}/subtests/{subtest}/finish', [ExamAttemptController::class, 'finishSubtest'])->middleware('throttle:20,1')->name('exam-attempts.subtests.finish');
            Route::post('/exam-attempts/{attempt}/subtests/{subtest}/start', [ExamAttemptController::class, 'startSubtest'])->middleware('throttle:20,1')->name('exam-attempts.subtests.start');
            Route::post('/exam-attempts/{attempt}/heartbeat', [ExamAttemptController::class, 'heartbeat'])->middleware('throttle:60,1')->name('exam-attempts.heartbeat');
            Route::post('/exam-attempts/{attempt}/submit', [ExamAttemptController::class, 'submit'])->middleware('throttle:20,1')->name('exam-attempts.submit');
            Route::post('/exam-attempts/{attempt}/question-reports', [QuestionReportController::class, 'store'])->middleware('throttle:question-report')->name('exam-attempts.question-reports.store');
        });
    });
});
