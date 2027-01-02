<?php

use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CampaignContentController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\CampaignGenerationController;
use App\Http\Controllers\CampaignImageGenerationController;
use App\Http\Controllers\CampaignMemberController;
use App\Http\Controllers\CampaignNpcController;
use App\Http\Controllers\CampaignPlaceController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');
Route::inertia('/mentions-legales', 'Legal')->name('legal');
Route::inertia('/pricing', 'Pricing')->name('pricing');
Route::middleware(['auth', 'can:access-administration'])->prefix('admin')->name('administration.')->group(function () {
    Route::get('/', AdministrationController::class)->name('index');
    Route::patch('/users/{user}/ai-plan', [AdministrationController::class, 'updatePlan'])->name('users.ai-plan');
    Route::put('/ai-demo', [AdministrationController::class, 'updateDemo'])->name('ai-demo');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [CampaignController::class, 'index'])->name('dashboard');
    Route::get('my-games', [CampaignController::class, 'myGames'])->name('my-games');
    Route::post('my-games/invitations/{campaign}/accept', [CampaignMemberController::class, 'accept'])->name('my-games.invitations.accept');
    Route::delete('my-games/invitations/{campaign}', [CampaignMemberController::class, 'decline'])->name('my-games.invitations.decline');
    Route::get('calendar', [CalendarController::class, 'index'])->name('calendar');
    Route::post('calendar/sessions', [CalendarController::class, 'store'])->name('calendar.sessions.store');
    Route::put('calendar/sessions/{session}', [CalendarController::class, 'update'])->name('calendar.sessions.update');
    Route::inertia('community', 'Workspace', [
        'title' => 'La communauté des rôlistes',
        'subtitle' => 'Découvrez la communauté, partagez vos idées et échangez avec d’autres passionnés.',
        'background' => '/images/Communaut%C3%A9/communaute-background.png',
    ])->name('community');
    Route::get('campaigns', [CampaignController::class, 'listing'])->name('campaigns.index');
    Route::post('campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
    Route::post('campaigns/generate', [CampaignGenerationController::class, 'campaign'])->name('campaigns.generate');
    Route::post('campaigns/images/generate', [CampaignImageGenerationController::class, 'campaign'])->name('campaigns.images.generate');
    Route::post('campaigns/{campaign}/images/{kind}/generate', [CampaignImageGenerationController::class, 'content'])
        ->whereIn('kind', ['campaign', 'place', 'quest'])->name('campaigns.content.images.generate');
    Route::get('campaigns/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
    Route::get('campaigns/{campaign}/map', [CampaignController::class, 'map'])->name('campaigns.map');
    foreach (['members', 'places', 'quests', 'notes'] as $section) {
        Route::get('campaigns/{campaign}/'.$section, [CampaignController::class, 'show'])
            ->defaults('section', $section)
            ->name('campaigns.'.$section.'.index');
    }
    Route::get('campaigns/{campaign}/places/{place}', [CampaignController::class, 'showPlace'])->whereNumber('place')->name('campaigns.places.show');
    Route::get('campaigns/{campaign}/quests/{quest}', [CampaignController::class, 'showQuest'])->whereNumber('quest')->name('campaigns.quests.show');
    Route::prefix('campaigns/{campaign}/{kind}/{entry}/npcs')
        ->where(['kind' => 'places|quests', 'entry' => '[0-9]+'])
        ->name('campaigns.npcs.')
        ->group(function () {
            Route::post('generate', [CampaignNpcController::class, 'generate'])->name('generate');
            Route::post('/', [CampaignNpcController::class, 'store'])->name('store');
            Route::post('attach', [CampaignNpcController::class, 'attach'])->name('attach');
            Route::post('{character}/game-sheet/generate', [CampaignNpcController::class, 'generateSheet'])->whereNumber('character')->name('generate-sheet');
            Route::put('{character}/game-sheet', [CampaignNpcController::class, 'updateSheet'])->whereNumber('character')->name('game-sheet');
            Route::delete('{character}', [CampaignNpcController::class, 'detach'])->whereNumber('character')->name('detach');
        });
    Route::post('campaigns/{campaign}/quests/generate', [CampaignGenerationController::class, 'quest'])->name('campaigns.quests.generate');
    Route::post('campaigns/{campaign}/places/generate', [CampaignGenerationController::class, 'place'])->name('campaigns.places.generate');
    Route::post('campaigns/{campaign}/quests', [CampaignContentController::class, 'storeQuest'])->name('campaigns.quests.store');
    Route::put('campaigns/{campaign}/quests/{quest}', [CampaignContentController::class, 'saveQuest'])->whereNumber('quest')->name('campaigns.quests.save');
    Route::get('campaigns/{campaign}/quests/{quest}/image', [CampaignContentController::class, 'questImage'])->whereNumber('quest')->name('campaigns.quests.image');
    Route::put('campaigns/{campaign}/quests/{quest}/image', [CampaignContentController::class, 'updateQuestImage'])->whereNumber('quest')->name('campaigns.quests.image.update');
    Route::post('campaigns/{campaign}/places', [CampaignPlaceController::class, 'store'])->name('campaigns.places.store');
    Route::put('campaigns/{campaign}/places/{place}', [CampaignPlaceController::class, 'update'])->whereNumber('place')->name('campaigns.places.update');
    Route::post('campaigns/{campaign}/places/{place}/activity', [CampaignPlaceController::class, 'activity'])->whereNumber('place')->name('campaigns.places.activity');
    Route::get('campaigns/{campaign}/places/{place}/image', [CampaignPlaceController::class, 'image'])->whereNumber('place')->name('campaigns.places.image');
    Route::post('campaigns/{campaign}/notes', [CampaignContentController::class, 'storeNote'])->name('campaigns.notes.store');
    Route::put('campaigns/{campaign}/notes/{note}', [CampaignContentController::class, 'updateNote'])->whereNumber('note')->name('campaigns.notes.update');
    Route::put('campaigns/{campaign}', [CampaignController::class, 'update'])->name('campaigns.update');
    Route::put('campaigns/{campaign}/banner-image', [CampaignController::class, 'updateBannerImage'])->name('campaigns.banner-image.update');
    Route::delete('campaigns/{campaign}', [CampaignController::class, 'destroy'])->name('campaigns.destroy');
    Route::post('campaigns/{campaign}/members', [CampaignMemberController::class, 'store'])->name('campaigns.members.store');
    Route::delete('campaigns/{campaign}/members/{member}', [CampaignMemberController::class, 'destroy'])->name('campaigns.members.destroy');
});

require __DIR__.'/settings.php';
