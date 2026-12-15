<?php

use App\Http\Controllers\Api\Mobile\PublicContentController;
use Illuminate\Support\Facades\Route;

Route::prefix('mobile/v1')
    ->middleware('throttle:60,1')
    ->name('mobile.v1.')
    ->controller(PublicContentController::class)
    ->group(function () {
        Route::get('/devotions', 'devotions')->name('devotions.index');
        Route::get('/devotions/{slug}', 'devotionDetail')->name('devotions.show');
        Route::get('/lessons', 'lessons')->name('lessons.index');
        Route::get('/lessons/{slug}', 'lessonDetail')->name('lessons.show');
        Route::get('/children', 'children')->name('children.index');
        Route::get('/children/{slug}', 'childDetail')->name('children.show');
    });

Route::get('/mobile/v1/testimonials', [PublicContentController::class, 'testimonials'])
    ->middleware('throttle:60,1')->name('mobile.v1.testimonials.index');

Route::prefix('mobile/v1/study')->group(function () {
    Route::post('/login', [\App\Http\Controllers\Api\Mobile\StudyController::class, 'login'])
        ->middleware('throttle:10,1');
    Route::post('/login/google', [\App\Http\Controllers\Api\Mobile\StudyController::class, 'googleLogin'])
        ->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
        $controller = \App\Http\Controllers\Api\Mobile\StudyController::class;
        Route::delete('/session', [$controller, 'logout']);
        Route::get('/resume', [$controller, 'resume']);
        Route::get('/my-courses', [$controller, 'myCourses']);
        Route::get('/my-questions', [$controller, 'myQuestions']);
        Route::get('/lessons/{lesson:slug}', [$controller, 'status']);
        Route::get('/lessons/{lesson:slug}/certificate', [$controller, 'certificate']);
        Route::post('/lessons/{lesson:slug}/certificate', [$controller, 'claimCertificate']);
        Route::post('/lessons/{lesson:slug}/enroll', [$controller, 'enroll']);
        Route::get('/lessons/{lesson:slug}/topics/{slug}', [$controller, 'topic']);
        Route::get('/lessons/{lesson:slug}/topics/{slug}/read', [$controller, 'readTopic']);
        Route::post('/lessons/{lesson:slug}/topics/{slug}/questions', [$controller, 'askTopicQuestion'])
            ->middleware('throttle:10,1,study-question:');
        Route::get('/lessons/{lesson:slug}/quizzes/{quiz}', [$controller, 'quiz']);
        Route::post('/lessons/{lesson:slug}/quizzes/{quiz}', [$controller, 'submitQuiz']);
        Route::post('/lessons/{lesson:slug}/topics/{slug}/complete', [$controller, 'complete']);
    });
});
