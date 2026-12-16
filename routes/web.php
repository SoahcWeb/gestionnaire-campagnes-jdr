<?php

use App\Http\Controllers\CampaignContentController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\CampaignGenerationController;
use App\Http\Controllers\CampaignMemberController;
use App\Http\Controllers\CampaignPlaceController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');
Route::inertia('/mentions-legales', 'Legal')->name('legal');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [CampaignController::class, 'index'])->name('dashboard');

    Route::get('campaigns', [CampaignController::class, 'listing'])->name('campaigns.index');
    Route::post('campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
    Route::post('campaigns/generate', [CampaignGenerationController::class, 'campaign'])->name('campaigns.generate');
    Route::get('campaigns/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
    Route::get('campaigns/{campaign}/map', [CampaignController::class, 'map'])->name('campaigns.map');
    foreach (['members', 'places', 'quests', 'notes'] as $section) {
        Route::get('campaigns/{campaign}/'.$section, [CampaignController::class, 'show'])
            ->defaults('section', $section)
            ->name('campaigns.'.$section.'.index');
    }
    Route::get('campaigns/{campaign}/places/{place}', [CampaignController::class, 'showPlace'])->whereNumber('place')->name('campaigns.places.show');
    Route::get('campaigns/{campaign}/quests/{quest}', [CampaignController::class, 'showQuest'])->whereNumber('quest')->name('campaigns.quests.show');
    Route::post('campaigns/{campaign}/quests/generate', [CampaignGenerationController::class, 'quest'])->name('campaigns.quests.generate');
    Route::post('campaigns/{campaign}/places/generate', [CampaignGenerationController::class, 'place'])->name('campaigns.places.generate');
    Route::post('campaigns/{campaign}/quests', [CampaignContentController::class, 'storeQuest'])->name('campaigns.quests.store');
    Route::put('campaigns/{campaign}/quests/{quest}', [CampaignContentController::class, 'saveQuest'])->whereNumber('quest')->name('campaigns.quests.save');
    Route::get('campaigns/{campaign}/quests/{quest}/image', [CampaignContentController::class, 'questImage'])->whereNumber('quest')->name('campaigns.quests.image');
    Route::post('campaigns/{campaign}/places', [CampaignPlaceController::class, 'store'])->name('campaigns.places.store');
    Route::put('campaigns/{campaign}/places/{place}', [CampaignPlaceController::class, 'update'])->whereNumber('place')->name('campaigns.places.update');
    Route::post('campaigns/{campaign}/places/{place}/activity', [CampaignPlaceController::class, 'activity'])->whereNumber('place')->name('campaigns.places.activity');
    Route::get('campaigns/{campaign}/places/{place}/image', [CampaignPlaceController::class, 'image'])->whereNumber('place')->name('campaigns.places.image');
    Route::post('campaigns/{campaign}/notes', [CampaignContentController::class, 'storeNote'])->name('campaigns.notes.store');
    Route::put('campaigns/{campaign}/notes/{note}', [CampaignContentController::class, 'updateNote'])->whereNumber('note')->name('campaigns.notes.update');
    Route::put('campaigns/{campaign}', [CampaignController::class, 'update'])->name('campaigns.update');
    Route::delete('campaigns/{campaign}', [CampaignController::class, 'destroy'])->name('campaigns.destroy');
    Route::post('campaigns/{campaign}/members', [CampaignMemberController::class, 'store'])->name('campaigns.members.store');
    Route::delete('campaigns/{campaign}/members/{member}', [CampaignMemberController::class, 'destroy'])->name('campaigns.members.destroy');
});

require __DIR__.'/settings.php';
