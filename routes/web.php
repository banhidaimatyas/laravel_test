<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\PostController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    //return view('welcome');
    return view('home');
})->name('home');


// Csak vendégek (be nem jelentkezett felhasználók) érhetik el
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');

    // A 'login' route-név kötelező: az auth middleware ide irányít át
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1') // max. 5 próbálkozás percenként
        ->name('login.store');
});
// Kijelentkezés: mindig POST (CSRF-védelem), és csak bejelentkezve
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/posts/create', [PostController::class, 'create'])->name('posts.create');
    Route::post('/posts', [PostController::class, 'store'])->name('posts.store');

    // kommentek
    Route::post('/post/{post}/comment', [CommentController::class, 'store'])->name('comment.store');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comment.destroy');
});



Route::get('/posts/{post}', [PostController::class, 'show'])->name('post.show');

// post
Route::get('/posts', [PostController::class, 'index'])->name('posts.index');

//update
Route::get('/posts/{post}/edit', [PostController::class, 'edit'])->name('post.edit');
Route::put('posts/{post}', [PostController::class, 'update'])->name('post.update');

//delete
Route::delete('posts/{post}', [PostController::class, 'destroy'])->name('post.destroy');

