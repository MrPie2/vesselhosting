<?php

namespace App\Services;

use App\Models\GithubConnection;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GithubUserTokenService
{
    public function accessToken(GithubConnection $connection): string
    {
        if (!$connection->expires_at || $connection->expires_at->isFuture()) {
            return $connection->access_token;
        }

        if (!$connection->refresh_token || ($connection->refresh_token_expires_at && $connection->refresh_token_expires_at->isPast())) {
            throw new RuntimeException('Your GitHub connection has expired. Reconnect your GitHub account.');
        }

        $response = Http::asForm()->acceptJson()->timeout(20)->post('https://github.com/login/oauth/access_token', [
            'client_id' => config('services.github_deployment.client_id'),
            'client_secret' => config('services.github_deployment.client_secret'),
            'grant_type' => 'refresh_token',
            'refresh_token' => $connection->refresh_token,
        ]);

        if (!$response->successful() || !$response->json('access_token')) {
            throw new RuntimeException('GitHub authorization expired. Reconnect your GitHub account.');
        }

        $connection->forceFill([
            'access_token' => $response->json('access_token'),
            'refresh_token' => $response->json('refresh_token', $connection->refresh_token),
            'expires_at' => now()->addSeconds((int) $response->json('expires_in', 28800)),
            'refresh_token_expires_at' => now()->addSeconds((int) $response->json('refresh_token_expires_in', 15897600)),
        ])->save();

        return $connection->access_token;
    }
}
