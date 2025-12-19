<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HistoryController extends Controller
{
    public function index(Request $request, $eventId): JsonResponse
    {
        $query = DB::table('drawing_histories')
            ->where('event_id', $eventId)
            ->orderBy('created_at', 'desc');

        if ($request->has('category_id')) {
            $query->where('prize_category_id', $request->category_id);
        }

        if ($request->has('action')) {
            $query->where('action', $request->action);
        }

        $perPage = $request->input('per_page', 50);
        $histories = $query->paginate($perPage);

        return response()->json($histories);
    }

    public function winners($eventId): JsonResponse
    {
        $winners = DB:: table('winners')
            ->where('event_id', $eventId)
            ->orderBy('prize_category_id')
            ->orderBy('position')
            ->get();

        $result = [];
        foreach ($winners as $winner) {
            $participant = DB::table('participants')
                ->where('id', $winner->participant_id)
                ->first();

            $category = DB::table('prize_categories')
                ->where('id', $winner->prize_category_id)
                ->first();

            $result[] = [
                'id' => $winner->id,
                'position' => $winner->position,
                'won_at' => $winner->won_at,
                'is_claimed' => $winner->is_claimed,
                'participant' => $participant ? [
                    'id' => $participant->id,
                    'name' => $participant->name,
                    'coupon_code' => $participant->coupon_code,
                    'phone' => $participant->phone,
                    'email' => $participant->email,
                ] : null,
                'category' => $category ?  [
                    'id' => $category->id,
                    'name' => $category->name,
                    'description' => $category->description,
                ] : null,
            ];
        }

        return response()->json($result);
    }
}