<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ParticipantController extends Controller
{
    public function index($eventId): JsonResponse
    {
        $participants = DB:: table('participants')
            ->where('event_id', $eventId)
            ->orderBy('name')
            ->get();

        return response()->json($participants);
    }

    public function store(Request $request, $eventId): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'coupon_code' => 'required|string|max: 50',
            'phone' => 'nullable|string|max: 20',
            'email' => 'nullable|email|max:255',
            'company' => 'nullable|string|max:255',
        ]);

        // Check unique coupon_code within event
        $exists = DB::table('participants')
            ->where('event_id', $eventId)
            ->where('coupon_code', $validated['coupon_code'])
            ->exists();

        if ($exists) {
            return response()->json(['error' => 'Coupon code already exists in this event'], 422);
        }

        $validated['event_id'] = $eventId;
        $validated['is_eligible'] = true;
        $validated['created_at'] = now();
        $validated['updated_at'] = now();

        $id = DB::table('participants')->insertGetId($validated);
        $participant = DB:: table('participants')->where('id', $id)->first();

        return response()->json($participant, 201);
    }

    public function show($eventId, $id): JsonResponse
    {
        $participant = DB::table('participants')
            ->where('event_id', $eventId)
            ->where('id', $id)
            ->first();

        if (!$participant) {
            return response()->json(['error' => 'Participant not found'], 404);
        }

        return response()->json($participant);
    }

    public function update(Request $request, $eventId, $id): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'coupon_code' => 'sometimes|string|max:50',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max: 255',
            'company' => 'nullable|string|max:255',
            'is_eligible' => 'sometimes|boolean',
        ]);

        $validated['updated_at'] = now();

        DB::table('participants')
            ->where('event_id', $eventId)
            ->where('id', $id)
            ->update($validated);

        $participant = DB::table('participants')->where('id', $id)->first();

        return response()->json($participant);
    }

    public function destroy($eventId, $id): JsonResponse
    {
        DB:: table('participants')
            ->where('event_id', $eventId)
            ->where('id', $id)
            ->delete();

        return response()->json(null, 204);
    }

    public function eligible($eventId): JsonResponse
    {
        // Get winner participant IDs
        $winnerIds = DB:: table('winners')
            ->where('event_id', $eventId)
            ->pluck('participant_id')
            ->toArray();

        $participants = DB::table('participants')
            ->where('event_id', $eventId)
            ->where('is_eligible', true)
            ->whereNotIn('id', $winnerIds)
            ->get();

        return response()->json($participants);
    }
}