<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SocketService
{
    protected string $socketUrl;

    public function __construct()
    {
        $this->socketUrl = config('services.socket.url', 'http://localhost:3001');
    }

    /**
     * Emit event to Socket.IO server
     */
    public function emit(int $eventId, string $event, array $data = []): bool
    {
        try {
            $response = Http::timeout(5)->post("{$this->socketUrl}/emit", [
                'eventId' => $eventId,
                'event' => $event,
                'data' => $data,
            ]);

            if ($response->failed()) {
                Log::warning("Socket emit failed:  {$event}", [
                    'eventId' => $eventId,
                    'status' => $response->status(),
                ]);
                return false;
            }

            return true;
        } catch (\Exception $e) {
            Log::error('Socket emit error: ' . $e->getMessage());
            return false;
        }
    }
}