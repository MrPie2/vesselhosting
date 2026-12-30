<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Throwable;

class ActivityLogger
{
    public function log(
        string $event,
        string $category,
        string $description,
        ?Model $subject = null,
        string $status = 'info',
        array $properties = [],
        ?int $userId = null
    ): void {
        try {
            ActivityLog::create([
                'user_id' => $userId ?? Auth::id(),
                'event' => $event,
                'category' => $category,
                'description' => $description,
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'status' => $status,
                'properties' => $this->safeProperties($properties),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function safeProperties(array $properties): array
    {
        $blocked = ['password', 'token', 'secret', 'api_key', 'authorization', 'private_key'];
        foreach ($properties as $key => $value) {
            if (collect($blocked)->contains(fn ($part) => str_contains(strtolower((string) $key), $part))) {
                unset($properties[$key]);
            }
        }

        return $properties;
    }
}
