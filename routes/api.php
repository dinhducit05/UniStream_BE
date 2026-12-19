<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DemoAPIController;
use App\Http\Controllers\FireBaseController;
use App\Http\Controllers\UserController;
use App\Models\User;
use Google\Service\Analytics\UserRef;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('demo-api', [DemoAPIController::class, 'demoAPI']);

Route::post('login', [AuthController::class, 'login']);

// Define router after authentication.
Route::group(['middleware' => 'auth:api'], function () {
    Route::get('/logout', [AuthController::class, 'logout']);

    Route::get('/setDeviceToken', [FireBaseController::class, 'saveToken']);
    Route::get('/my-info', [UserController::class, 'myInfo']);
    Route::get('/notifications', [UserController::class, 'notifications']);
    Route::post('/save-key', [UserController::class, 'saveKey']);
    Route::post('/register-live', [UserController::class, 'registerLive']);

    //Route for home page.
    Route::get('/index', [UserController::class, 'index']);
    Route::get('/live-detail/{id}', [UserController::class, 'liveDetail']);

    // Route for Youtube Auth.
    Route::get('/google-live-auth-url', [UserController::class, 'getGoogleLiveAuthURL']);
    Route::get('/render-token', [UserController::class, 'renderToken']);

    // Route for comment.
    Route::get('/comments', [UserController::class, 'comments']);
    Route::post('/comment', [UserController::class, 'comment']);

    Route::get('/check-toxic-comment', [UserController::class, 'checkToxicComment']);
});
