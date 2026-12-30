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
                'description' => mb_substr($description, 0, 500),
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'status' => $status,
                'properties' => $this->safeProperties($properties),
            ]);
        } catch (Throwable) {
            // Auditing must never interrupt the business operation it records.
            // Avoid report() here because a database outage could cause a reporting loop.
        }
    }

    public function logException(Throwable $exception, array $context = []): void
    {
        $request = app()->bound('request') ? request() : null;

        $this->log(
            'system.exception',
            'errors',
            $this->safeText('Application exception: ' . class_basename($exception) . ' — ' . $exception->getMessage()),
            null,
            'failed',
            array_merge([
                'exception' => $exception::class,
                'message' => $this->safeText($exception->getMessage(), 1500),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'method' => $request?->method(),
                'path' => $request?->path(),
                'request_id' => $request?->headers->get('X-Request-ID'),
            ], $context)
        );
    }

    public function logFailedJob(string $connection, string $job, Throwable $exception): void
    {
        $this->logException($exception, [
            'source' => 'queue',
            'connection' => $connection,
            'job' => $job,
        ]);
    }

    private function safeText(string $value, int $limit = 2000): string
    {
        $value = preg_replace('/(password|token|secret|api[-_]?key|authorization|client_secret|access_token|refresh_token)\s*[:=]\s*[^&\s,;]+/i', '$1=[redacted]', $value);
        $value = preg_replace('/Bearer\s+[A-Za-z0-9._~+\/=-]+/i', 'Bearer [redacted]', $value);

        return mb_substr($value, 0, $limit);
    }

    private function safeProperties(array $properties): array
    {
        $blocked = [
            'password', 'token', 'secret', 'api_key', 'authorization', 'access_token', 'refresh_token',
            'private_key', 'access_key', 'client_secret', 'cookie', 'session',
            'credential', 'signature', 'webhook_body',
        ];

        $sanitize = function (array $values) use (&$sanitize, $blocked): array {
            foreach ($values as $key => $value) {
                $keyName = str_replace(['-', '.'], '_', strtolower((string) $key));

                if (collect($blocked)->contains(fn ($part) => str_contains($keyName, $part))) {
                    unset($values[$key]);
                    continue;
                }

                if (is_array($value)) {
                    $values[$key] = $sanitize($value);
                } elseif (is_string($value)) {
                    $values[$key] = $this->safeText($value, 2000);
                } elseif (!is_null($value) && !is_scalar($value)) {
                    $values[$key] = '[omitted]';
                }
            }

            return $values;
        };

        return $sanitize($properties);
    }
}
