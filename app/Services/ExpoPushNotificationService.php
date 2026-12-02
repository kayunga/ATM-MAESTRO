<?php

namespace App\Services;

use App\Models\Call;
use App\Models\PushToken;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ExpoPushNotificationService
{
    private const EXPO_PUSH_URL = 'https://exp.host/--/api/v2/push/send';

    public function callAssigned(Call $call): void
    {
        $call->loadMissing(['atm.bank', 'engineer.user.pushTokens']);
        $tokens = $call->engineer?->user?->pushTokens ?? collect();

        if ($tokens->isEmpty()) {
            return;
        }

        foreach (array_chunk($tokens->all(), 100) as $tokenChunk) {
            $messages = array_map(fn (PushToken $token): array => [
                'to' => $token->token,
                'title' => "Call assigned: {$call->atm->bank->name} · {$call->atm->terminal_id}",
                'body' => 'Fault: '.Str::limit($call->fault_description, 350).' · Priority: '.strtoupper($call->priority),
                'sound' => 'default',
                'channelId' => 'calls',
                'data' => ['type' => 'call_assigned', 'callId' => $call->id],
            ], $tokenChunk);

            try {
                $response = Http::acceptJson()
                    ->timeout(5)
                    ->post(self::EXPO_PUSH_URL, $messages);
                $response->throw();
            } catch (ConnectionException|RequestException $exception) {
                Log::warning('Expo push delivery failed for an assigned call.', [
                    'call_id' => $call->id,
                    'exception' => $exception->getMessage(),
                ]);

                continue;
            }

            foreach ($response->json('data', []) as $index => $ticket) {
                if (($ticket['status'] ?? null) === 'error') {
                    Log::warning('Expo rejected a call-assignment push notification.', [
                        'call_id' => $call->id,
                        'push_token_id' => $tokenChunk[$index]->id ?? null,
                        'message' => $ticket['message'] ?? 'Unknown Expo push error.',
                    ]);

                    if (($ticket['details']['error'] ?? null) === 'DeviceNotRegistered') {
                        $pushToken = $tokenChunk[$index] ?? null;
                        $pushToken?->delete();
                    }
                }
            }
        }
    }
}
