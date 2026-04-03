<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RouteController;
use App\Http\Controllers\FilterController;
use App\Http\Controllers\PointController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\ScoreController;
use App\Http\Controllers\RouteOrderController;
use App\Http\Controllers\AdminController;

Route::get('/test-api', function() {
    return ['message' => 'API works'];
});

Route::get('/', function () {
    return view('vue');
});
Route::prefix('api/admin')->group(function () {
    Route::post('/events', [AdminController::class, 'createEvent']);
    Route::get('/events', [AdminController::class, 'getEvents']);
});
Route::prefix('api')->group(function () {
    Route::get('/routes/{routeId}/events', [RouteOrderController::class, 'getEventsByRoute']);

    Route::get('/user/{userId}/bookings', [RouteOrderController::class, 'getUserBookings']);

    Route::post('/bookings', [RouteOrderController::class, 'createBooking']);

    // Получить все бронирования для события (для админки)
    Route::get('/events/{eventId}/bookings', [RouteOrderController::class, 'getEventBookings']);

    // Отменить бронирование (для админки)
    Route::delete('/bookings/{bookingId}', [RouteOrderController::class, 'cancelBooking']);

    Route::get('/events/{eventId}', [RouteOrderController::class, 'getEvent']);

    Route::post('/bookings', [RouteOrderController::class, 'createBooking']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/routes/{id}/reviews', [ScoreController::class, 'index']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/routes/{id}/reviews', [ScoreController::class, 'store']);
    });
    Route::get('/routes', [RouteController::class, 'getRoutes']);
    Route::get('/routes/{id}', [RouteController::class, 'getRoute']);
    Route::post('/routes/filter', [FilterController::class, 'index']);


    Route::get('/score/{route_id}', [ScoreController::class, 'index']);


    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/routes/{routeId}/reviews', [ScoreController::class, 'store']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);
        Route::post('/routes/{id}/points', [PointController::class, 'addPoint']);
        Route::get('/user/reviews', [ScoreController::class, 'userReviews']);

        Route::prefix('favorites')->group(function () {
            Route::get('/', [FavoriteController::class, 'index']);
            Route::post('/', [FavoriteController::class, 'store']);
            Route::delete('/{routeId}', [FavoriteController::class, 'destroy']);
        });


        Route::post('/score', [ScoreController::class, 'store']);
        Route::delete('/score/{id}', [ScoreController::class, 'destroy']);
    });
});
Route::get('/routes/{routeId}/reviews', [ScoreController::class, 'index']);

Route::get('/profile', function () {
    return view('vue');
});

Route::prefix('api/admin')->group(function () {
    Route::post('/approval-requests', [App\Http\Controllers\ApprovalController::class, 'createRequest']);
    Route::get('/approval-requests', [App\Http\Controllers\ApprovalController::class, 'getRequests']);
    Route::get('/approval-requests/{id}', [App\Http\Controllers\ApprovalController::class, 'getRequest']);
    Route::delete('/approval-requests/{id}', [App\Http\Controllers\ApprovalController::class, 'deleteRequest']);
    Route::post('/approval-requests/{id}/resend', [App\Http\Controllers\ApprovalController::class, 'resendEmails']);
    // Route::delete('/approval-requests/{id}/cancel', [App\Http\Controllers\ApprovalController::class, 'cancelRequest']); // Временно закомментировано
});

// Голосование (публичные маршруты)
Route::post('/api/vote/{token}', [App\Http\Controllers\ApprovalController::class, 'vote']);
// Route::get('/api/vote/{token}/status', [App\Http\Controllers\ApprovalController::class, 'getVoteStatus']); // Временно закомментировано
Route::get('/vote/{token}', function ($token) {
    return view('vote');
});

// Тестовый маршрут
Route::get('/test-date', function () {
    return [
        'server_now' => now()->toDateTimeString(),
        'server_date' => now()->toDateString(),
        'timezone' => config('app.timezone'),
    ];
});

Route::get('/api/admin/test', [App\Http\Controllers\TestController::class, 'test']);

