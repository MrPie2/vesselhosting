<?php

namespace App\Services;

use App\Models\DeploymentProject;
use RuntimeException;

class DeploymentSshKeyService
{
    public function __construct(private readonly WhmApiService $whm)
    {
    }

    /**
     * Create a dedicated SSH identity inside the selected cPanel account,
     * authorize its public key, and retain the private key encrypted in DB.
     */
    public function provision(DeploymentProject $project): void
    {
        $project->loadMissing('hosting');

        if (!$project->hosting || !$project->hosting->username || !$project->hosting->server_hostname) {
            throw new RuntimeException('The linked hosting account is missing its cPanel username or server hostname.');
        }

        if ($project->ssh_authorized_at && $project->ssh_private_key) {
            return;
        }

        $keyName = 'vesselhost-deploy-' . $project->getKey();
        $hosting = $project->hosting;

        // cPanel UAPI creates the key within the customer account. No WHM
        // master credential or key material is sent to GitHub.
        $this->whm->uapi($hosting, 'SSH', 'genkey', [
            'name' => $keyName,
            'type' => 'rsa',
            'bits' => 4096,
            'abort_on_existing_key' => 0,
        ]);

        $privateResponse = $this->whm->uapi($hosting, 'SSH', 'fetchkey', [
            'name' => $keyName,
        ]);
        $privateKey = $this->extractKey($privateResponse);
        if (!$privateKey || !str_contains($privateKey, 'PRIVATE KEY')) {
            throw new RuntimeException('cPanel generated the SSH key, but its private key could not be retrieved. Verify the account SSH feature and WHM API permissions.');
        }

        $publicResponse = $this->whm->uapi($hosting, 'SSH', 'fetchkey', [
            'name' => $keyName . '.pub',
        ]);
        $publicKey = $this->extractKey($publicResponse);

        if (!$publicKey || !str_starts_with(trim($publicKey), 'ssh-')) {
            throw new RuntimeException('cPanel did not return a valid OpenSSH public key.');
        }

        // cPanel currently exposes authorization through API 2; no equivalent
        // UAPI authorization function is documented by cPanel.
        $authorization = $this->whm->api2($hosting, 'SSH', 'authkey', [
            'key' => $keyName,
            'action' => 'authorize',
        ]);

        $authorized = (int) data_get($authorization, 'cpanelresult.event.result', 0) === 1
            || (int) data_get($authorization, 'cpanelresult.data.0.result', 0) === 1;

        if (!$authorized) {
            $reason = data_get($authorization, 'cpanelresult.data.0.reason')
                ?: data_get($authorization, 'cpanelresult.error')
                ?: 'cPanel did not authorize the deployment SSH key.';
            throw new RuntimeException((string) $reason);
        }

        // Keep the private half only in Vesselhost's encrypted database field.
        // The authorized public key remains in the cPanel account.
        $this->whm->uapi($hosting, 'SSH', 'delkey', [
            'name' => $keyName,
        ]);

        $project->forceFill([
            'ssh_key_name' => $keyName,
            'ssh_private_key' => $privateKey,
            'ssh_public_key' => trim($publicKey),
            'ssh_authorized_at' => now(),
        ])->save();
    }

    private function extractKey(array $payload): ?string
    {
        $candidates = [
            data_get($payload, 'result.data.key'),
            data_get($payload, 'result.data.0.key'),
            data_get($payload, 'data.uapi.result.data.key'),
            data_get($payload, 'data.uapi.result.data.0.key'),
            data_get($payload, 'data.uapi.data.key'),
            data_get($payload, 'data.uapi.data.0.key'),
            data_get($payload, 'result.data'),
            data_get($payload, 'data.uapi.result.data'),
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && str_contains($candidate, '-----BEGIN')) {
                return $candidate;
            }
            if (is_array($candidate)) {
                foreach ($candidate as $value) {
                    if (is_string($value) && (str_contains($value, '-----BEGIN') || str_starts_with(trim($value), 'ssh-'))) {
                        return $value;
                    }
                }
            }
        }

        return null;
    }
}
