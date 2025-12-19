<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EventController extends Controller
{
    public function index(): JsonResponse
    {
        $events = DB::table('events')
            ->select('events.*')
            ->selectRaw('(SELECT COUNT(*) FROM participants WHERE participants.event_id = events.id) as participants_count')
            ->selectRaw('(SELECT COUNT(*) FROM prize_categories WHERE prize_categories.event_id = events.id) as prize_categories_count')
            ->selectRaw('(SELECT COUNT(*) FROM winners WHERE winners.event_id = events.id) as winners_count')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($events);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max: 255',
            'description' => 'nullable|string',
            'event_date' => 'nullable|date',
            'venue' => 'nullable|string|max:255',
        ]);

        $validated['created_at'] = now();
        $validated['updated_at'] = now();

        $id = DB::table('events')->insertGetId($validated);
        $event = DB::table('events')->where('id', $id)->first();

        return response()->json($event, 201);
    }

    public function show($id): JsonResponse
    {
        $event = DB::table('events')->where('id', $id)->first();

        if (!$event) {
            return response()->json(['error' => 'Event not found'], 404);
        }

        // Get statistics
        $event->statistics = [
            'total_participants' => DB::table('participants')->where('event_id', $id)->count(),
            'eligible_participants' => DB::table('participants')->where('event_id', $id)->where('is_eligible', true)->count(),
            'total_categories' => DB::table('prize_categories')->where('event_id', $id)->count(),
            'completed_categories' => DB::table('prize_categories')->where('event_id', $id)->where('is_completed', true)->count(),
            'total_winners' => DB::table('winners')->where('event_id', $id)->count(),
        ];

        // Get categories
        $event->prize_categories = DB:: table('prize_categories')
            ->where('event_id', $id)
            ->orderBy('sort_order')
            ->get();

        return response()->json($event);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max: 255',
            'description' => 'nullable|string',
            'event_date' => 'nullable|date',
            'venue' => 'nullable|string|max:255',
            'status' => 'sometimes|in:draft,active,completed',
        ]);

        $validated['updated_at'] = now();

        DB::table('events')->where('id', $id)->update($validated);
        $event = DB::table('events')->where('id', $id)->first();

        return response()->json($event);
    }

    public function destroy($id): JsonResponse
    {
        DB:: table('events')->where('id', $id)->delete();

        return response()->json(null, 204);
    }
}