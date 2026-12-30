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
        $this->record($model, 'created', $this->statusFor($model, 'success'), 'created');
    }

    public function updated(Model $model): void
    {
        $changes = collect($model->getChanges())->except(['updated_at'])->all();
        if (!$changes) {
            return;
        }

        $this->record(
            $model,
            'updated',
            $this->statusFor($model, 'info'),
            'updated',
            ['changed_fields' => array_keys($changes)]
        );
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'deleted', 'warning', 'deleted');
    }

    private function statusFor(Model $model, string $default): string
    {
        $status = strtolower((string) $model->getAttribute('status'));

        return match ($status) {
            'failed', 'error' => 'failed',
            'suspended', 'terminated', 'cancelled' => 'warning',
            'active', 'completed', 'paid', 'registered', 'connected' => 'success',
            default => $default,
        };
    }

    private function record(Model $model, string $action, string $status, string $verb, array $properties = []): void
    {
        try {
            $type = class_basename($model);
            $identifier = $model->getAttribute('number')
                ?? $model->getAttribute('domain')
                ?? $model->getAttribute('name')
                ?? $model->getAttribute('email')
                ?? $model->getAttribute('repository_name')
                ?? $model->getAttribute('subject')
                ?? ('#' . $model->getKey());

            $category = match ($type) {
                'Order' => 'billing',
                'Hosting', 'Domain' => 'provisioning',
                'SupportTicket', 'SupportTicketMessage' => 'support',
                'DnsRecord' => 'domains',
                'OrderItem' => 'billing',
                'ResourceAsset' => 'resources',
                'Plan', 'HostingPlan', 'DomainPrice' => 'configuration',
                'GithubConnection' => 'integrations',
                'Deployment', 'DeploymentProject' => 'deployment',
                'User' => 'customers',
                default => 'platform',
            };

            $actorId = Auth::id()
                ?? $model->getAttribute('user_id')
                ?? $model->getAttribute('sender_id')
                ?? ($type === 'Deployment' ? $model->project?->user_id : null);

            ActivityLog::create([
                'user_id' => $actorId,
                'event' => strtolower(preg_replace('/(?<!^)[A-Z]/', '.$0', $type)) . '.' . $action,
                'category' => $category,
                'description' => $type . ' ' . $identifier . ' was ' . $verb . '.',
                'subject_type' => $model::class,
                'subject_id' => $model->getKey(),
                'status' => $status,
                'properties' => $properties,
            ]);
        } catch (Throwable) {
            // Audit failures must not break customer or admin operations.
        }
    }
}
