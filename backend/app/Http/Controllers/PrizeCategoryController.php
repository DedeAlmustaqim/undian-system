<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PrizeCategoryController extends Controller
{
    public function index($eventId): JsonResponse
    {
        $categories = DB:: table('prize_categories')
            ->where('event_id', $eventId)
            ->orderBy('sort_order')
            ->get();

        // Add winners and computed fields for each category
        foreach ($categories as $category) {
            $category->winners = $this->getWinnersForCategory($category->id);
            $category->remaining_winner_count = max(0, $category->winner_count - count($category->winners));
            $category->eligible_count = $this->getEligibleCount($eventId, $category->id);
        }

        return response()->json($categories);
    }

    public function store(Request $request, $eventId): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'winner_count' => 'required|integer|min:1',
            'prize_value' => 'nullable|numeric|min:0',
            'sort_order' => 'nullable|integer',
            'color_theme' => 'nullable|string|max: 50',
        ]);

        if (! isset($validated['sort_order'])) {
            $validated['sort_order'] = DB::table('prize_categories')
                ->where('event_id', $eventId)
                ->max('sort_order') + 1;
        }

        $validated['event_id'] = $eventId;
        $validated['is_active'] = true;
        $validated['is_completed'] = false;
        $validated['color_theme'] = $validated['color_theme'] ??  'purple';
        $validated['created_at'] = now();
        $validated['updated_at'] = now();

        $id = DB:: table('prize_categories')->insertGetId($validated);
        $category = DB::table('prize_categories')->where('id', $id)->first();

        return response()->json($category, 201);
    }

    public function show($eventId, $id): JsonResponse
    {
        $category = DB::table('prize_categories')
            ->where('event_id', $eventId)
            ->where('id', $id)
            ->first();

        if (!$category) {
            return response()->json(['error' => 'Category not found'], 404);
        }

        $category->winners = $this->getWinnersForCategory($id);
        $category->remaining_winner_count = max(0, $category->winner_count - count($category->winners));
        $category->eligible_count = $this->getEligibleCount($eventId, $id);

        return response()->json($category);
    }

    public function update(Request $request, $eventId, $id): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'winner_count' => 'sometimes|integer|min: 1',
            'prize_value' => 'nullable|numeric|min:0',
            'sort_order' => 'nullable|integer',
            'is_active' => 'sometimes|boolean',
            'color_theme' => 'nullable|string|max: 50',
        ]);

        $validated['updated_at'] = now();

        DB::table('prize_categories')
            ->where('event_id', $eventId)
            ->where('id', $id)
            ->update($validated);

        $category = DB:: table('prize_categories')->where('id', $id)->first();

        return response()->json($category);
    }

    public function destroy($eventId, $id): JsonResponse
    {
        DB::table('prize_categories')
            ->where('event_id', $eventId)
            ->where('id', $id)
            ->delete();

        return response()->json(null, 204);
    }

    private function getWinnersForCategory($categoryId): array
    {
        $winners = DB::table('winners')
            ->where('prize_category_id', $categoryId)
            ->orderBy('position')
            ->get();

        $result = [];
        foreach ($winners as $winner) {
            $participant = DB::table('participants')
                ->where('id', $winner->participant_id)
                ->first();

            $result[] = [
                'id' => $winner->id,
                'position' => $winner->position,
                'won_at' => $winner->won_at,
                'is_claimed' => $winner->is_claimed,
                'participant' => $participant ?  [
                    'id' => $participant->id,
                    'name' => $participant->name,
                    'coupon_code' => $participant->coupon_code,
                    'phone' => $participant->phone,
                    'email' => $participant->email,
                ] : null,
            ];
        }

        return $result;
    }

    private function getEligibleCount($eventId, $categoryId): int
    {
        $winnerIds = DB:: table('winners')
            ->where('prize_category_id', $categoryId)
            ->pluck('participant_id')
            ->toArray();

        return DB::table('participants')
            ->where('event_id', $eventId)
            ->where('is_eligible', true)
            ->whereNotIn('id', $winnerIds)
            ->count();
    }
}