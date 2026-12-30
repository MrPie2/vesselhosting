<?php

namespace App\Observers;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Throwable;

class PlatformActivityObserver
{
    public function created(Model $model): void
    {
        $this->record($model, 'created', 'success', 'created');
    }

    public function updated(Model $model): void
    {
        $changes = collect($model->getChanges())->except(['updated_at'])->all();
        if (!$changes) return;
        $this->record($model, 'updated', 'info', 'updated', ['changed_fields' => array_keys($changes)]);
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'deleted', 'warning', 'deleted');
    }

    private function record(Model $model, string $action, string $status, string $verb, array $properties = []): void
    {
        try {
            $type = class_basename($model);
            $identifier = $model->getAttribute('number')
                ?? $model->getAttribute('domain')
                ?? $model->getAttribute('subject')
                ?? ('#' . $model->getKey());
            $category = match ($type) {
                'Order' => 'billing',
                'Hosting', 'Domain' => 'provisioning',
                'SupportTicket' => 'support',
                default => 'platform',
            };
            $description = $type . ' ' . $identifier . ' was ' . $verb . '.';
            ActivityLog::create([
                'user_id' => Auth::id() ?? $model->getAttribute('user_id'),
                'event' => strtolower($type) . '.' . $action,
                'category' => $category,
                'description' => $description,
                'subject_type' => $model::class,
                'subject_id' => $model->getKey(),
                'status' => $status,
                'properties' => $properties,
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
