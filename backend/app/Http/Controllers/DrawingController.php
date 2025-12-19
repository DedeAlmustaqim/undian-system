<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DrawingController extends Controller
{
    public function getEligible($eventId, $categoryId): JsonResponse
    {
        $eligible = $this->getEligibleParticipants($eventId, $categoryId);

        return response()->json($eligible);
    }

    public function roll(Request $request, $eventId, $categoryId): JsonResponse
    {
        $category = DB::table('prize_categories')->where('id', $categoryId)->first();
        $count = $request->input('count', $category->winner_count);

        $eligible = $this->getEligibleParticipants($eventId, $categoryId);

        if (empty($eligible)) {
            return response()->json(['error' => 'No eligible participants'], 400);
        }

        // Shuffle and pick random
        shuffle($eligible);
        $rolling = array_slice($eligible, 0, min($count, count($eligible)));

        $result = array_map(fn($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'coupon_code' => $p->coupon_code,
        ], $rolling);

        return response()->json($result);
    }

    public function selectWinners(Request $request, $eventId, $categoryId): JsonResponse
    {
        $category = DB::table('prize_categories')->where('id', $categoryId)->first();

        // Count current winners
        $currentWinnerCount = DB::table('winners')
            ->where('prize_category_id', $categoryId)
            ->count();

        $remainingCount = $category->winner_count - $currentWinnerCount;

        if ($remainingCount <= 0) {
            return response()->json(['error' => 'All winners already selected'], 400);
        }

        $eligible = $this->getEligibleParticipants($eventId, $categoryId);

        if (empty($eligible)) {
            return response()->json(['error' => 'No eligible participants'], 400);
        }

        // Shuffle and select winners
        shuffle($eligible);
        $selectedParticipants = array_slice($eligible, 0, min($remainingCount, count($eligible)));

        $winners = [];
        $currentPosition = DB::table('winners')
            ->where('prize_category_id', $categoryId)
            ->max('position') ?? 0;

        foreach ($selectedParticipants as $participant) {
            $currentPosition++;

            $winnerId = DB::table('winners')->insertGetId([
                'event_id' => $eventId,
                'participant_id' => $participant->id,
                'prize_category_id' => $categoryId,
                'position' => $currentPosition,
                'won_at' => now(),
                'is_claimed' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $winners[] = [
                'id' => $winnerId,
                'position' => $currentPosition,
                'participant' => [
                    'id' => $participant->id,
                    'name' => $participant->name,
                    'coupon_code' => $participant->coupon_code,
                ],
            ];
        }

        // Check if category is completed
        $totalWinners = DB::table('winners')
            ->where('prize_category_id', $categoryId)
            ->count();

        if ($totalWinners >= $category->winner_count) {
            DB::table('prize_categories')
                ->where('id', $categoryId)
                ->update(['is_completed' => true, 'updated_at' => now()]);
        }

        // Log history
        DB::table('drawing_histories')->insert([
            'event_id' => $eventId,
            'prize_category_id' => $categoryId,
            'action' => 'winner_selected',
            'data' => json_encode(['winners' => $winners]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json($winners);
    }

    public function reroll(Request $request, $eventId, $categoryId, $winnerId): JsonResponse
    {
        $winner = DB::table('winners')->where('id', $winnerId)->first();

        if (!$winner) {
            return response()->json(['error' => 'Winner not found'], 404);
        }

        // Get eligible participants excluding all current winners in this category
        $excludeIds = DB::table('winners')
            ->where('prize_category_id', $categoryId)
            ->pluck('participant_id')
            ->toArray();

        $eligible = DB::table('participants')
            ->where('event_id', $eventId)
            ->where('is_eligible', true)
            ->whereNotIn('id', $excludeIds)
            ->get()
            ->toArray();

        if (empty($eligible)) {
            return response()->json(['error' => 'No eligible participants for reroll'], 400);
        }

        // Select new winner randomly
        $newParticipant = $eligible[array_rand($eligible)];

        // Update winner record
        DB::table('winners')
            ->where('id', $winnerId)
            ->update([
                'participant_id' => $newParticipant->id,
                'won_at' => now(),
                'updated_at' => now(),
            ]);

        // Log history
        DB::table('drawing_histories')->insert([
            'event_id' => $eventId,
            'prize_category_id' => $categoryId,
            'action' => 'reroll',
            'data' => json_encode([
                'old_participant_id' => $winner->participant_id,
                'new_participant_id' => $newParticipant->id,
                'position' => $winner->position,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'id' => $winnerId,
            'position' => $winner->position,
            'participant' => [
                'id' => $newParticipant->id,
                'name' => $newParticipant->name,
                'coupon_code' => $newParticipant->coupon_code,
            ],
        ]);
    }

    public function reset(Request $request, $eventId, $categoryId): JsonResponse
    {
        // Delete all winners for this category
        DB:: table('winners')
            ->where('prize_category_id', $categoryId)
            ->delete();

        // Reset category status
        DB::table('prize_categories')
            ->where('id', $categoryId)
            ->update(['is_completed' => false, 'updated_at' => now()]);

        // Log history
        DB::table('drawing_histories')->insert([
            'event_id' => $eventId,
            'prize_category_id' => $categoryId,
            'action' => 'reset',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['status' => 'reset', 'message' => 'Category has been reset']);
    }

    private function getEligibleParticipants($eventId, $categoryId): array
    {
        $winnerIds = DB::table('winners')
            ->where('prize_category_id', $categoryId)
            ->pluck('participant_id')
            ->toArray();

        return DB::table('participants')
            ->where('event_id', $eventId)
            ->where('is_eligible', true)
            ->whereNotIn('id', $winnerIds)
            ->get()
            ->toArray();
    }
}