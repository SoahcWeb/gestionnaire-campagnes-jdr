<?php

use App\Models\Campaign;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (Campaign::illustratedFrames() as $gameType => $style) {
            $campaigns = DB::table('campaigns')
                ->where('game_type', $gameType)
                ->where(fn (Builder $query) => $query
                    ->whereNull('frame')
                    ->orWhereNotIn('frame', $style['frames']));

            $campaigns->select('id')->chunkById(500, function ($batch) use ($campaigns, $gameType): void {
                foreach ($batch as $campaign) {
                    (clone $campaigns)->where('id', $campaign->id)->update([
                        'frame' => Campaign::randomFrame($gameType),
                    ]);
                }
            });
        }
    }

    public function down(): void
    {
        // All selected values are also valid in the original frame column.
    }
};
