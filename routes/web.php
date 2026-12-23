<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\RedirectController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VotingController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

// Landing pública; quem já está logado vai para o feed
Route::get('/', [LandingController::class, 'show'])->name('landing');

// Modo demonstração (404 quando APP_DEMO=false)
Route::post('/demo/{perfil}', [DemoController::class, 'login'])->name('demoLogin');

// Visitantes
Route::middleware('guest')->group(function () {
    Route::controller(RedirectController::class)->group(function () {
        Route::get('/login', 'redirectLoginUser')->name('redirectLoginUser');
        Route::get('/user/register', 'redirectRegister')->name('redirectRegister');
    });

    Route::post('/register-user', [RegisterController::class, 'createRegister'])->name('createRegister');
    Route::post('/login-post', [LoginController::class, 'userLogin'])->name('userLogin');
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Usuários logados
Route::middleware('auth')->group(function () {
    Route::get('/feed', [RedirectController::class, 'redirectHome'])->name('redirectHome');
    Route::get('/publication/create', [RedirectController::class, 'redirectCreatePublication'])->name('redirectCreatePublication');
    Route::post('/publication/create-post', [PublicationController::class, 'createPublication'])->name('createPublication');

    // Publicações: dono ou admin da comunidade (PublicationPolicy)
    Route::get('/update-publication/{publication}', [RedirectController::class, 'redirectUpdatePublication'])
        ->can('update', 'publication')->name('redirectUpdatePublication');
    Route::controller(PublicationController::class)->group(function () {
        Route::post('/update-publication-post/{publication}', 'updatePublication')->can('update', 'publication')->name('updatePublication');
        Route::post('/contact-authorities/{publication}', 'contactAuthorities')->can('changeStatus', 'publication')->name('contactAuthorities');
        Route::post('/deactivate-publication/{publication}', 'deactivatePublication')->can('deactivate', 'publication')->name('deactivatePublication');
        Route::post('/reactivate-publication/{publication}', 'reactivatePublication')->can('reactivate', 'publication')->name('reactivatePublication');
    });

    // Votação dos avisos
    Route::controller(VotingController::class)->group(function () {
        Route::post('/publication/{publication}/vote', 'vote')->can('vote', 'publication')->name('votePublication');
        Route::post('/publication/{publication}/approve', 'approve')->can('approve', 'publication')->name('approvePublication');
        Route::post('/publication/{publication}/reject', 'reject')->can('reject', 'publication')->name('rejectPublication');
        Route::post('/publication/{publication}/report', 'report')->can('report', 'publication')->name('reportPublication');
    });

    // Usuários: o próprio ou admin da comunidade (UserPolicy)
    Route::controller(RedirectController::class)->group(function () {
        Route::get('/update-user/{user}', 'redirectUpdateUser')->can('update', 'user')->name('redirectUpdateUser');
        Route::get('/update-user-personal-information/{user}', 'redirectUpdatePersonalInformation')->can('update', 'user')->name('redirectUpdatePersonalInformation');
        Route::get('/update-user-address/{user}', 'redirectUpdateUserAddress')->can('update', 'user')->name('redirectUpdateUserAddress');
        Route::get('/update-user-housing-profile/{user}', 'redirectUpdateUserHousingProfile')->can('update', 'user')->name('redirectUpdateUserHousingProfile');
        Route::get('/update-admin/{user}', 'redirectUpdateAdmin')->can('update', 'user')->name('redirectUpdateAdmin');
    });
    Route::controller(UserController::class)->group(function () {
        Route::post('/ban-user/{user}', 'banUser')->can('ban', 'user')->name('banUser');
        Route::post('/unban-user/{user}', 'unbanUser')->can('ban', 'user')->name('unbanUser');
        Route::post('/update-user-post/{user}', 'updateUser')->can('update', 'user')->name('updateUser');
        Route::post('/update-user-address-post/{user}', 'updateUserAddress')->can('update', 'user')->name('updateUserAddress');
        Route::post('/update-user-housing-profile-post/{user}', 'updateUserHousingProfileAnswers')->can('update', 'user')->name('updateUserHousingProfileAnswers');
    });
    Route::controller(AdminController::class)->group(function () {
        Route::post('/update-admin-post/{user}', 'updateAdmin')->can('update', 'user')->name('updateAdmin');
        Route::post('/deactivate-admin/{user}', 'deactivateAdmin')->can('ban', 'user')->name('deactivateAdmin');
        Route::post('/reactivate-admin/{user}', 'reactivateAdmin')->can('ban', 'user')->name('reactivateAdmin');
    });

    // Listagem de membros: só admins
    Route::get('/list-users', [RedirectController::class, 'redirectListUsers'])
        ->can('viewAny', User::class)->name('redirectListUsers');
});
