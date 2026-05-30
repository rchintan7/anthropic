<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

use App\Http\Controllers\ChatController;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('/conversations', [ChatController::class, 'getConversations']);
Route::get('/conversations/{id}', [ChatController::class, 'getConversation']);
Route::post('/chat/send', [ChatController::class, 'send']);
Route::post('/chat/image', [ChatController::class, 'uploadImage']);
Route::post('/chat/tool', [ChatController::class, 'executeTool']);
Route::get('/chat/stream', [ChatController::class, 'stream']);

