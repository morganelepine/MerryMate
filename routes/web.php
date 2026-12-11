<?php

use App\Http\Controllers\BrandNoteController;
use App\Http\Controllers\BudgetGiftController;
use App\Http\Controllers\BudgetPurchaseController;
use App\Http\Controllers\BudgetRecipientController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\GiftListController;
use App\Http\Controllers\IdeaController;
use App\Http\Controllers\MultipleIdeaController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SecretSantaController;
use App\Http\Controllers\SecretSantaExclusionController;
use App\Http\Controllers\SecretSantaInvitationController;
use App\Http\Controllers\SecretSantaParticipantController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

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

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('lists.index');
    }
    return Inertia::render('Home', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

// Profile management
Route::middleware('auth')->prefix('profile')->group(function () {
    // Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::get('/', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/budget', [ProfileController::class, 'purchase'])->name('profile.purchase');
    Route::get('/gifts', [ProfileController::class, 'gifts'])->name('profile.gifts');
    Route::get('/notifications', [ProfileController::class, 'notifications'])->name('profile.notifications');
});

// Ideas management
Route::middleware('auth')->prefix('ideas')->group(function () {
    Route::get('/create/{list}', [IdeaController::class, 'create'])->name('ideas.create');
});

// No 'auth' middleware, only a throttle against abuse.
Route::middleware('throttle:60,1')->prefix('ideas')->group(function () {
    Route::patch('/{idea}/reserve',  [IdeaController::class, 'reserveIdea'])->name('ideas.reserve');
    Route::patch('/{idea}/purchase', [IdeaController::class, 'purchaseIdea'])->name('ideas.purchase');
    Route::patch('/{idea}/cancel',   [IdeaController::class, 'cancelReservationOrPurchase'])->name('ideas.cancel');
});

Route::resource('ideas', IdeaController::class)
    ->only(['store', 'update', 'destroy'])
    ->middleware(['auth', 'verified']);

Route::put('/brand-notes', [BrandNoteController::class, 'upsert'])
    ->middleware(['auth', 'verified'])
    ->name('brand-notes.upsert');

// Budget: gifts tracked outside of MerryMate lists
Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('budget-recipients', BudgetRecipientController::class)->only(['store', 'update', 'destroy']);
    Route::resource('budget-gifts', BudgetGiftController::class)->only(['store', 'update', 'destroy']);
    Route::patch('/budget-gifts/{budgetGift}/status', [BudgetGiftController::class, 'toggleStatus'])->name('budget-gifts.status');
    Route::patch('/ideas/{idea}/budget', [BudgetPurchaseController::class, 'updateIdea'])->name('ideas.budget');
    Route::patch('/multiple-ideas/{multipleIdea}/budget', [BudgetPurchaseController::class, 'updateMultipleIdea'])->name('multiple-ideas.budget');
});

// Multiple ideas management
Route::middleware('throttle:60,1')->prefix('multiple-ideas')->group(function () {
    Route::patch('/{multipleIdea}/reserve',  [MultipleIdeaController::class, 'reserveMultipleIdea'])->name('multiple-ideas.reserve');
    Route::patch('/{idea}/purchase',         [MultipleIdeaController::class, 'purchaseMultipleIdea'])->name('multiple-ideas.purchase');
    Route::patch('/{multipleIdea}/confirm-purchase', [MultipleIdeaController::class, 'confirmMultipleIdeaPurchase'])->name('multiple-ideas.confirm-purchase');
    Route::patch('/{multipleIdea}/cancel',   [MultipleIdeaController::class, 'cancelMultipleIdea'])->name('multiple-ideas.cancel');
});

// Lists management
Route::middleware('auth')->prefix('lists')->group(function () {
    Route::get('/created',          [GiftListController::class, 'authLists'])->name('lists.authLists');
    Route::get('/followed',         [GiftListController::class, 'followedLists'])->name('lists.followedLists');
    Route::get('/to-follow',        [GiftListController::class, 'listsToFollow'])->name('lists.listsToFollow');
    Route::post('/{list}/follow',   [GiftListController::class, 'followList'])->name('lists.followList');
    Route::patch('/{list}/archive', [GiftListController::class, 'archive'])->name('lists.archive');
    Route::delete('/{list}/followers/{follower}', [GiftListController::class, 'removeFollower'])->name('lists.removeFollower');
    Route::get('/search',           [GiftListController::class, 'search'])->name('lists.search');
});

Route::resource('lists', GiftListController::class)
    ->only(['index', 'create', 'store', 'update', 'destroy'])
    ->middleware(['auth', 'verified']);

Route::get('/lists/{list}', [GiftListController::class, 'show'])->name('lists.show');
Route::post('/lists/{list}/guest-access', [GiftListController::class, 'guestAccess'])
    ->name('lists.guestAccess')
    ->middleware('throttle:10,1');

// SecretMate (Secret Santa)
// Open to signed-out visitors: it is how people without an account get in.
Route::get('/secret-mate/invitations/{token}', [SecretSantaInvitationController::class, 'accept'])->name('secret-santas.invitations.accept');
Route::middleware('auth')->prefix('secret-mate')->name('secret-santas.')->scopeBindings()->group(function () {
    Route::get('/',                         [SecretSantaController::class, 'index'])->name('index');
    Route::post('/',                        [SecretSantaController::class, 'store'])->name('store');
    Route::get('/join/{code}',              [SecretSantaParticipantController::class, 'joinPage'])->name('join');
    Route::post('/join/{code}',             [SecretSantaParticipantController::class, 'join'])->name('join.store');
    Route::get('/{secretSanta}',            [SecretSantaController::class, 'show'])->name('show');
    Route::put('/{secretSanta}',            [SecretSantaController::class, 'update'])->name('update');
    Route::delete('/{secretSanta}',         [SecretSantaController::class, 'destroy'])->name('destroy');
    Route::post('/{secretSanta}/draw',      [SecretSantaController::class, 'draw'])->name('draw');
    Route::post('/{secretSanta}/reveal',    [SecretSantaParticipantController::class, 'reveal'])->name('reveal');
    Route::put('/{secretSanta}/lists',      [SecretSantaParticipantController::class, 'updateLists'])->name('lists.update');
    Route::post('/{secretSanta}/participants',                [SecretSantaParticipantController::class, 'store'])->name('participants.store');
    Route::delete('/{secretSanta}/participants/{participant}', [SecretSantaParticipantController::class, 'destroy'])->name('participants.destroy');
    Route::post('/{secretSanta}/invitations',                 [SecretSantaInvitationController::class, 'store'])->name('invitations.store')->middleware('throttle:20,1');
    Route::delete('/{secretSanta}/invitations/{invitation}',  [SecretSantaInvitationController::class, 'destroy'])->name('invitations.destroy');
    Route::post('/{secretSanta}/exclusions',                  [SecretSantaExclusionController::class, 'store'])->name('exclusions.store');
    Route::delete('/{secretSanta}/exclusions/{exclusion}',    [SecretSantaExclusionController::class, 'destroy'])->name('exclusions.destroy');
});

// Notifications management
Route::middleware('auth')->prefix('notifications')->group(function () {
    Route::get('/all',          [NotificationController::class, 'index']);
    Route::get('/unread',       [NotificationController::class, 'indexUnreadNotifications']);
    Route::patch('/mark/{id}',  [NotificationController::class, 'markNotification']);
    Route::patch('/mark/all',   [NotificationController::class, 'markAllNotifications']);
    Route::delete('/{id}',      [NotificationController::class, 'destroy']);
    Route::post('/request-access/{listOwner}/{list}',       [NotificationController::class, 'requestAccessToList'])->name('notifications.requestAccessToList');
    Route::post('/respond-access/{notificationId}/{list}',  [NotificationController::class, 'respondToAccessRequest'])->name('notifications.respondToAccessRequest');
});

require __DIR__.'/auth.php';
