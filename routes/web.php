<?php

use App\Http\Controllers\CampaignController;
use App\Http\Controllers\CampaignMemberController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');
Route::inertia('/mentions-legales', 'Legal')->name('legal');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [CampaignController::class, 'index'])->name('dashboard');

    Route::post('campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
    Route::get('campaigns/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
    Route::post('campaigns/{campaign}/quests/generate', [CampaignController::class, 'generateQuest'])->name('campaigns.quests.generate');
    Route::post('campaigns/{campaign}/quests', [CampaignController::class, 'storeQuest'])->name('campaigns.quests.store');
    Route::get('campaigns/{campaign}/quests/{quest}', [CampaignController::class, 'showQuest'])->name('campaigns.quests.show');
    Route::put('campaigns/{campaign}/quests/{quest}', [CampaignController::class, 'updateQuest'])->name('campaigns.quests.update');
    Route::put('campaigns/{campaign}', [CampaignController::class, 'update'])->name('campaigns.update');
    Route::post('campaigns/{campaign}/members', [CampaignMemberController::class, 'store'])->name('campaigns.members.store');
    Route::delete('campaigns/{campaign}/members/{member}', [CampaignMemberController::class, 'destroy'])->name('campaigns.members.destroy');
});

require __DIR__.'/settings.php';
