<?php

namespace App\Http\Controllers;

use App\Models\Domain;
use App\Models\Hosting;
use App\Models\User;
use App\Services\ResellerClubDomainService;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AdminHostingController
{
    public function changePrimaryDomain(Request $request, Hosting $hosting)
    {
        $data = $request->validate([
            'domain' => ['required', 'string', 'max:253', 'regex:/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\\.)+[a-z]{2,63}$/i'],
        ]);

        $domainName = strtolower(trim($data['domain']));
        try {
            $this->whmRequest($hosting, 'modifyacct', [
                'user' => $hosting->username,
                'domain' => $domainName,
            ]);
        } catch (Throwable $e) {
            return $this->providerFailure($e);
        }

        // A primary-domain change must also have a matching Domain record so
        // admin/customer domain views and the hosting relationship stay aligned.
        // Do not rename the previous Domain row: it may represent a real
        // registrar registration with its own order ID and lifecycle.
        DB::transaction(function () use ($hosting, $domainName) {
            $domain = Domain::firstOrCreate(
                [
                    'user_id' => $hosting->user_id,
                    'domain' => $domainName,
                ],
                [
                    'status' => 'external',
                    'ownership_source' => 'external',
                    'registration_status' => 'not_required',
                ]
            );

            $hosting->update([
                'domain' => $domainName,
                'domain_id' => $domain->id,
            ]);
        });

        app(ActivityLogger::class)->log('hosting.primary_domain.changed', 'provisioning', 'Primary domain changed to ' . $domainName . ' for hosting account ' . ($hosting->username ?: $hosting->id) . '.', $hosting->fresh(), 'success', ['domain' => $domainName], Auth::id());
        return back()->with('status', 'Primary domain changed successfully in WHM and Vesselhost.');
    }

    public function transfer(Request $request, Hosting $hosting)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', 'exists:users,email'],
        ]);

        $newOwner = User::where('email', $data['email'])->firstOrFail();

        if ((string) $newOwner->id === (string) $hosting->user_id) {
            throw ValidationException::withMessages([
                'email' => 'This hosting account already belongs to that customer.',
            ]);
        }

        $domainTransferred = false;

        try {
            DB::transaction(function () use ($hosting, $newOwner, &$domainTransferred) {
                $lockedHosting = Hosting::whereKey($hosting->id)->lockForUpdate()->firstOrFail();
                $previousOwnerId = (string) $lockedHosting->user_id;

                if ($previousOwnerId === (string) $newOwner->id) {
                    throw ValidationException::withMessages([
                        'email' => 'This hosting account already belongs to that customer.',
                    ]);
                }

                $domain = null;
                if ($lockedHosting->domain_id) {
                    $domain = Domain::whereKey($lockedHosting->domain_id)->lockForUpdate()->first();
                }

                if (!$domain && $lockedHosting->domain) {
                    $domain = Domain::where('user_id', $previousOwnerId)
                        ->where('domain', $lockedHosting->domain)
                        ->lockForUpdate()
                        ->first();
                }

                if ($domain && (string) $domain->user_id !== $previousOwnerId) {
                    throw ValidationException::withMessages([
                        'email' => 'The linked domain is not owned by the current hosting customer. Resolve the domain ownership mismatch before transferring this account.',
                    ]);
                }

                if ($domain) {
                    $domain->update(['user_id' => $newOwner->id]);
                    $domainTransferred = true;
                }

                $lockedHosting->update(['user_id' => $newOwner->id]);
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            return back()->withErrors([
                'hosting_transfer' => 'The hosting account could not be transferred. No ownership changes were saved.',
            ]);
        }

        app(ActivityLogger::class)->log('hosting.transferred', 'provisioning', 'Hosting account ' . ($hosting->domain ?: $hosting->username) . ' transferred to ' . $newOwner->email . '.', $hosting->fresh(), 'warning', ['new_owner_id' => $newOwner->id, 'linked_domain_transferred' => $domainTransferred], Auth::id());
        return back()->with('status', 'Hosting account' . ($domainTransferred ? ' and linked domain' : '') . ' transferred to ' . $newOwner->email . '.');
    }

    public function suspend(Request $request, Hosting $hosting)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $this->whmRequest($hosting, 'suspendacct', [
                'user' => $hosting->username,
                'reason' => $data['reason'],
                'disallowun' => 0,
                'leave-ftp-accts-enabled' => 0,
            ]);
        } catch (Throwable $e) {
            return $this->providerFailure($e);
        }

        $hosting->update(['status' => 'suspended']);
        app(ActivityLogger::class)->log('hosting.suspended', 'provisioning', 'Hosting account ' . ($hosting->domain ?: $hosting->username) . ' suspended by an administrator.', $hosting, 'warning', ['reason' => $data['reason']], Auth::id());

        return back()->with('status', 'Hosting account suspended successfully.');
    }


    public function terminate(Hosting $hosting)
    {
        if (in_array(strtolower((string) $hosting->provisioning_status), ['terminated'], true) || strtolower((string) $hosting->status) === 'terminated') {
            return back()->withErrors([
                'hosting_action' => 'This hosting account has already been terminated.',
            ]);
        }

        if (!$hosting->username) {
            return back()->withErrors([
                'hosting_action' => 'Cannot terminate this account because its cPanel username is missing.',
            ]);
        }

        try {
            // If Vesselhost currently considers the account active, suspend it first.
            // WHM termination is then performed as a separate destructive operation.
            if (strtolower((string) $hosting->status) !== 'suspended') {
                $this->whmRequest($hosting, 'suspendacct', [
                    'user' => $hosting->username,
                    'reason' => 'Account terminated by administrator',
                    'disallowun' => 1,
                    'leave-ftp-accts-enabled' => 0,
                ]);
            }

            $this->whmRequest($hosting, 'removeacct', [
                'user' => $hosting->username,
            ]);
        } catch (Throwable $e) {
            return $this->providerFailure($e);
        }

        // Keep the local record for order history and audit purposes.
        // The cPanel account itself has been removed from WHM.
        $hosting->update([
            'status' => 'terminated',
            'provisioning_status' => 'terminated',
            'provisioning_error' => null,
        ]);
        app(ActivityLogger::class)->log('hosting.terminated', 'provisioning', 'Hosting account ' . ($hosting->domain ?: $hosting->username) . ' permanently terminated in WHM.', $hosting, 'warning', ['username' => $hosting->username], Auth::id());

        return back()->with('status', 'Hosting account permanently terminated in WHM. The local record has been retained for history.');
    }

    public function unsuspend(Hosting $hosting)
    {
        if (strtolower((string) $hosting->status) === 'terminated' || strtolower((string) $hosting->provisioning_status) === 'terminated') {
            return back()->withErrors([
                'hosting_action' => 'A terminated hosting account cannot be unsuspended.',
            ]);
        }

        if (!$hosting->username) {
            return back()->withErrors([
                'hosting_action' => 'Cannot unsuspend this account because its cPanel username is missing.',
            ]);
        }

        try {
            $this->whmRequest($hosting, 'unsuspendacct', [
                'user' => $hosting->username,
            ]);
        } catch (Throwable $e) {
            return $this->providerFailure($e);
        }

        $hosting->update(['status' => 'active']);
        app(ActivityLogger::class)->log('hosting.unsuspended', 'provisioning', 'Hosting account ' . ($hosting->domain ?: $hosting->username) . ' unsuspended by an administrator.', $hosting, 'success', ['username' => $hosting->username], Auth::id());

        return back()->with('status', 'Hosting account unsuspended successfully.');
    }

    public function updateNameservers(Request $request, Hosting $hosting, ResellerClubDomainService $domainService)
    {
        $data = $request->validate([
            'nameservers' => ['required', 'array', 'min:2', 'max:4'],
            'nameservers.*' => ['required', 'string', 'max:253', 'regex:/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\\.)+[a-z]{2,63}$/i'],
        ]);

        try {
            $domain = $this->registrarDomain($hosting);
            $domainService->setNameservers($domain, array_values($data['nameservers']));
        } catch (Throwable $e) {
            return $this->providerFailure($e);
        }

        app(ActivityLogger::class)->log('domain.nameservers.updated', 'provisioning', 'Nameservers updated for ' . $domain->domain . '.', $domain, 'success', ['nameservers' => array_values($data['nameservers'])], $hosting->user_id);
        return back()->with('status', 'Domain nameservers updated successfully at ResellerClub.');
    }

    public function setGlueRecords(Request $request, Hosting $hosting)
    {
        $data = $request->validate([
            'hostname' => ['required', 'string', 'max:253', 'regex:/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\\.)+[a-z]{2,63}$/i'],
            'ips' => ['required', 'array', 'min:1', 'max:8'],
            'ips.*' => ['nullable', 'ip'],
        ]);

        try {
            $domain = $this->registrarDomain($hosting);
            $query = $this->registrarAuthQuery($domain);
            $ips = array_values(array_filter($data['ips'], fn ($ip) => is_string($ip) && trim($ip) !== ''));
            if (count($ips) < 1) {
                throw ValidationException::withMessages(['ips' => 'Enter at least one IPv4 or IPv6 address.']);
            }

            $query['cns'] = strtolower($data['hostname']);
            $url = $this->registrarBaseUrl() . '/domains/add-cns.json?' . http_build_query($query);
            foreach ($ips as $ip) {
                $url .= '&ip=' . rawurlencode($ip);
            }

            $this->registrarRequest($url);
        } catch (Throwable $e) {
            return $this->providerFailure($e);
        }

        app(ActivityLogger::class)->log('domain.glue.created', 'provisioning', 'Glue record registered for ' . $data['hostname'] . '.', $domain, 'success', ['hostname' => $data['hostname'], 'ip_count' => count($ips)], $hosting->user_id);
        return back()->with('status', 'Glue record registered successfully at the domain registry.');
    }

    public function removeGlueRecords(Request $request, Hosting $hosting)
    {
        $data = $request->validate([
            'hostname' => ['required', 'string', 'max:253'],
            'ip' => ['required', 'ip'],
        ]);

        try {
            $domain = $this->registrarDomain($hosting);
            $query = $this->registrarAuthQuery($domain);
            $query['cns'] = strtolower(trim($data['hostname']));
            $query['ip'] = $data['ip'];

            $url = $this->registrarBaseUrl() . '/domains/delete-cns-ip.json?' . http_build_query($query);
            $this->registrarRequest($url);
        } catch (Throwable $e) {
            return $this->providerFailure($e);
        }

        app(ActivityLogger::class)->log('domain.glue.deleted', 'provisioning', 'Glue record IP removed for ' . $data['hostname'] . '.', $domain, 'warning', ['hostname' => $data['hostname'], 'ip' => $data['ip']], $hosting->user_id);
        return back()->with('status', 'Glue record IP address removed successfully.');
    }

    public function updateRegistrant(Request $request, Hosting $hosting)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'address_line_1' => ['required', 'string', 'max:64'],
            'address_line_2' => ['nullable', 'string', 'max:64'],
            'city' => ['required', 'string', 'max:64'],
            'state' => ['required', 'string', 'max:64'],
            'country' => ['required', 'string', 'size:2'],
            'zipcode' => ['required', 'string', 'max:16'],
            'phone_cc' => ['required', 'regex:/^[0-9]{1,3}$/'],
            'phone' => ['required', 'regex:/^[0-9]{4,13}$/'],
            'authorization' => ['required', 'in:required,designated_agent'],
            'sixty_day_lock_optout' => ['nullable', 'boolean'],
        ]);

        try {
            $domain = $this->registrarDomain($hosting);
            $auth = $this->registrarAuthQuery($domain);
            $customerId = (string) config('services.resellerclub.customer_id');
            if ($customerId === '') {
                throw new RuntimeException('ResellerClub customer ID is not configured.');
            }
            $contact = [
            'auth-userid' => (string) config('services.resellerclub.user_id'),
            'api-key' => (string) config('services.resellerclub.api_key'),
            'name' => $data['name'],
            'company' => trim((string) ($data['company'] ?? '')) ?: 'N/A',
            'email' => $data['email'],
            'address-line-1' => $data['address_line_1'],
            'city' => $data['city'],
            'state' => $data['state'],
            'country' => strtoupper($data['country']),
            'zipcode' => $data['zipcode'],
            'phone-cc' => $data['phone_cc'],
            'phone' => $data['phone'],
            'customer-id' => $customerId,
            'type' => 'Contact',
        ];

        if (!empty($data['address_line_2'])) {
            $contact['address-line-2'] = $data['address_line_2'];
        }

        $contactResponse = Http::timeout(30)->acceptJson()->post(
            $this->registrarBaseUrl() . '/contacts/add.json?' . http_build_query($contact)
        );

        $contactId = $contactResponse->json();
        if ($contactResponse->failed() || !is_numeric($contactId)) {
            throw new RuntimeException($this->registrarError($contactResponse->json(), $contactResponse->body()));
        }

        // ResellerClub requires a new contact to be created and associated;
        // its legacy contact-modification endpoint is deprecated.
        $orderDetails = $this->registrarRequest(
            $this->registrarBaseUrl() . '/domains/details.json?' .
            http_build_query($auth + ['options' => 'ContactIds']),
            'GET'
        );

        $registrantId = data_get($orderDetails, 'registrantcontactid');
        $adminId = data_get($orderDetails, 'admincontactid');
        $techId = data_get($orderDetails, 'techcontactid');
        $billingId = data_get($orderDetails, 'billingcontactid');

        if (!$registrantId || !$adminId || !$techId || !$billingId) {
            throw new RuntimeException('ResellerClub did not return all existing contact IDs. The new contact was created but has not been attached to the domain.');
        }

        $association = $auth + [
            'reg-contact-id' => (string) $contactId,
            'admin-contact-id' => (string) $adminId,
            'tech-contact-id' => (string) $techId,
            'billing-contact-id' => (string) $billingId,
        ];

        if ($data['authorization'] === 'designated_agent') {
            $association['designated-agent'] = 'true';
        } elseif ($request->boolean('sixty_day_lock_optout')) {
            $association['sixty-day-lock-optout'] = 'true';
        }

        $this->registrarRequest(
            $this->registrarBaseUrl() . '/domains/modify-contact.json?' . http_build_query($association)
        );
        } catch (Throwable $e) {
            return $this->providerFailure($e);
        }

        app(ActivityLogger::class)->log('domain.registrant.updated', 'provisioning', 'Registrant contact change submitted for ' . $domain->domain . '.', $domain, 'success', [], $hosting->user_id);
        return back()->with('status', 'New registrant contact submitted to ResellerClub. Check the registrar action status and any approval emails before treating the change as complete.');
    }

    public function resendVerificationEmail(Hosting $hosting)
    {
        try {
            $domain = $this->registrarDomain($hosting);
            $query = $this->registrarAuthQuery($domain);
            $this->registrarRequest(
                $this->registrarBaseUrl() . '/domains/raa/resend-verification.json?' .
                http_build_query($query)
            );
        } catch (Throwable $e) {
            return $this->providerFailure($e);
        }

        app(ActivityLogger::class)->log('domain.verification.resent', 'provisioning', 'Registrant verification email resend requested for ' . $domain->domain . '.', $domain, 'success', [], $hosting->user_id);
        return back()->with('status', 'Registrant verification email resend request accepted by ResellerClub.');
    }

    public function accountInfo(Hosting $hosting)
    {
        try {
            $whm = $this->whmRequest($hosting, 'accountsummary', [
                'user' => $hosting->username,
            ]);
        } catch (Throwable $e) {
            return $this->providerFailure($e);
        }

        $registrar = null;
        try {
            $domain = $this->registrarDomain($hosting);
            $registrar = $this->registrarRequest(
                $this->registrarBaseUrl() . '/domains/details.json?' .
                http_build_query($this->registrarAuthQuery($domain) + ['options' => 'All']),
                'GET'
            );
        } catch (Throwable $e) {
            $registrar = ['lookup_error' => $e->getMessage()];
        }

        return view('admin.hosting-account-info', compact('hosting', 'whm', 'registrar'));
    }

    private function providerFailure(Throwable $e)
    {
        report($e);
        return back()->withErrors(['hosting_action' => $e->getMessage()]);
    }

    private function whmRequest(Hosting $hosting, string $function, array $parameters): array
    {
        return app(\App\Services\WhmApiService::class)->request($hosting, $function, $parameters);
    }

    private function registrarDomain(Hosting $hosting): Domain
    {
        $domain = $hosting->domainRelation;
        if (!$domain && $hosting->domain) {
            $domain = Domain::where('user_id', $hosting->user_id)
                ->where('domain', $hosting->domain)
                ->first();
        }

        if (!$domain || !$domain->reseller_order_id) {
            throw new RuntimeException('This hosting account is not linked to a ResellerClub domain order. Registrar actions are unavailable until the domain order is linked.');
        }

        return $domain;
    }

    private function registrarAuthQuery(Domain $domain): array
    {
        $userId = (string) config('services.resellerclub.user_id');
        $apiKey = (string) config('services.resellerclub.api_key');

        if ($userId === '' || $apiKey === '') {
            throw new RuntimeException('ResellerClub API credentials are not configured.');
        }

        return [
            'auth-userid' => $userId,
            'api-key' => $apiKey,
            'order-id' => (string) $domain->reseller_order_id,
        ];
    }

    private function registrarBaseUrl(): string
    {
        $url = rtrim((string) (config('services.resellerclub.url') ?: 'https://httpapi.com/api'), '/');
        return $url;
    }

    private function registrarRequest(string $url, string $method = 'POST'): array|string|bool
    {
        $client = Http::timeout(30)->acceptJson();
        $response = strtoupper($method) === 'GET' ? $client->get($url) : $client->post($url);
        $data = $response->json();

        if ($response->failed()) {
            throw new RuntimeException($this->registrarError($data, $response->body()));
        }

        if (is_array($data) && strtoupper((string) ($data['status'] ?? '')) === 'ERROR') {
            throw new RuntimeException($this->registrarError($data, $response->body()));
        }

        if ($data === null) {
            $body = trim($response->body());
            if ($body === 'true' || $body === '1') return true;
            if ($body === 'false' || $body === '0') {
                throw new RuntimeException('ResellerClub did not complete the requested operation.');
            }
            throw new RuntimeException('ResellerClub returned an invalid response: ' . substr($body, 0, 1000));
        }

        return $data;
    }

    private function registrarError(mixed $data, string $body): string
    {
        if (is_array($data)) {
            $message = $data['message'] ?? $data['error'] ?? null;
            if (is_string($message) && trim($message) !== '') {
                return 'ResellerClub API error: ' . trim($message);
            }
        }

        return 'ResellerClub API error: ' . substr(trim($body), 0, 1500);
    }
}
