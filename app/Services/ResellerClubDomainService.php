<?php

namespace App\Services;

use App\Models\Domain;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class ResellerClubDomainService
{
    public function register(Domain $domain, int $years = 1, array $registrant = []): array
    {
        $userId = (string) config('services.resellerclub.user_id');
        $apiKey = (string) config('services.resellerclub.api_key');
        $url = rtrim((string) (config('services.resellerclub.url') ?: 'https://httpapi.com/api'), '/');

        if ($userId === '' || $apiKey === '') {
            throw new RuntimeException('ResellerClub API credentials are missing. Check RESELLERCLUB_USER_ID and RESELLERCLUB_API_KEY.');
        }

        $nameservers = $registrant['nameservers'] ?? config('services.resellerclub.nameservers', []);
        $nameservers = is_array($nameservers) ? array_values(array_filter(array_map('trim', $nameservers))) : [];
        if (count($nameservers) < 2) {
            throw new RuntimeException('Please provide at least two valid nameservers for this domain at checkout.');
        }

        try {
            $ids = $this->resolveCustomerAndContact($registrant, $url, $userId, $apiKey);
            $query = [
                'auth-userid' => $userId, 'api-key' => $apiKey,
                'domain-name' => strtolower(trim($domain->domain)),
                'customer-id' => $ids['customer_id'],
                'reg-contact-id' => $ids['contact_id'],
                'admin-contact-id' => $ids['contact_id'],
                'tech-contact-id' => $ids['contact_id'],
                'billing-contact-id' => $ids['contact_id'],
                'invoice-option' => 'NoInvoice', 'years' => max(1, $years),
                'auto-renew' => 'false', 'ns' => $nameservers,
            ];
            $queryString = http_build_query(array_diff_key($query, ['ns' => true]));
            foreach ($nameservers as $nameserver) {
                $queryString .= '&ns=' . rawurlencode($nameserver);
            }
            $response = Http::timeout(45)->acceptJson()->post($url . '/domains/register.json?' . $queryString);
            $data = $response->json();
            if ($response->failed() || (is_array($data) && strtoupper((string) ($data['status'] ?? '')) === 'ERROR')) {
                throw new RuntimeException($this->providerMessage($response->status(), $response->body()));
            }
            $resellerOrderId = is_array($data)
                ? ($data['entityid'] ?? $data['order-id'] ?? $data['orderid'] ?? null)
                : (is_numeric($data) ? (string) $data : null);

            if (!$resellerOrderId && is_numeric(trim($response->body()))) {
                $resellerOrderId = trim($response->body());
            }

            if (!$resellerOrderId) {
                throw new RuntimeException('ResellerClub did not return a valid domain order ID. The domain has not been marked as registered. Provider response: ' . substr(trim($response->body()), 0, 1000));
            }

            $domain->forceFill([
                'status' => 'active',
                'registration_status' => 'registered',
                'registration_error' => null,
                'dns_status' => 'propagating',
                'expiry_date' => now()->addYears(max(1, $years)),
                'reseller_order_id' => (string) $resellerOrderId,
                'nameserver_1' => $nameservers[0] ?? null,
                'nameserver_2' => $nameservers[1] ?? null,
                'nameserver_3' => $nameservers[2] ?? null,
                'nameserver_4' => $nameservers[3] ?? null,
            ])->save();

            return ['success' => true, 'response' => $data, 'nameservers' => $nameservers,
                'customer_id' => $ids['customer_id'], 'contact_id' => $ids['contact_id']];
        } catch (Throwable $e) {
            report($e);
            throw $e instanceof RuntimeException ? $e : new RuntimeException('Unable to register domain with ResellerClub: ' . $e->getMessage(), 0, $e);
        }
    }

    private function resolveCustomerAndContact(array $d, string $url, string $userId, string $apiKey): array
    {
        foreach (['name','email','address_line_1','city','state','country','zipcode','phone_cc','phone'] as $key) {
            if (empty($d[$key])) throw new RuntimeException('Domain registrant details are incomplete. Return to checkout and complete all required fields.');
        }

        $auth = ['auth-userid' => $userId, 'api-key' => $apiKey];
        $email = strtolower(trim($d['email']));
        $lookup = Http::timeout(30)->acceptJson()->get($url . '/customers/details.json', $auth + ['username' => $email]);
        $lookupData = $lookup->json();
        $customerId = is_array($lookupData) ? ($lookupData['customerid'] ?? $lookupData['customer-id'] ?? null) : null;

        if (!$customerId) {
            $signup = $auth + [
                'username' => $email, 'passwd' => bin2hex(random_bytes(18)),
                'name' => $d['name'], 'company' => trim((string) ($d['company'] ?? '')) ?: 'N/A',
                'address-line-1' => $d['address_line_1'], 'city' => $d['city'],
                'state' => $d['state'], 'country' => strtoupper($d['country']),
                'zipcode' => $d['zipcode'], 'phone-cc' => preg_replace('/\D+/', '', $d['phone_cc']),
                'phone' => preg_replace('/\D+/', '', $d['phone']), 'lang-pref' => 'en',
            ];
            // The legacy ResellerClub HTTP API documents customer signup at signup.xml.
            // The JSON variant of this v2 endpoint currently returns HTTP 404.
            $created = Http::timeout(45)->asForm()->post($url . '/customers/v2/signup.xml', $signup);
            $createdBody = trim($created->body());
            $createdData = $created->json();

            if ($created->failed()) {
                throw new RuntimeException('ResellerClub customer creation failed: ' . $this->providerMessage($created->status(), $createdBody));
            }

            if (is_array($createdData) && strtoupper((string) ($createdData['status'] ?? '')) === 'ERROR') {
                throw new RuntimeException('ResellerClub customer creation failed: ' . ($createdData['message'] ?? 'Unknown provider error.'));
            }

            // XML response mode may return the customer ID as a scalar or inside an element.
            $customerId = is_array($createdData)
                ? ($createdData['customerid'] ?? $createdData['customer-id'] ?? $createdData['entityid'] ?? null)
                : (is_numeric($createdBody) ? $createdBody : null);

            if (!$customerId && preg_match('/<(?:customerid|customer-id|entityid|number)\\b[^>]*>\\s*(\\d+)\\s*<\\//i', $createdBody, $matches)) {
                $customerId = $matches[1];
            }

            if (!$customerId && preg_match('/<status>\\s*ERROR\\s*<\\/status>.*?<message>(.*?)<\\/message>/is', $createdBody, $matches)) {
                throw new RuntimeException('ResellerClub customer creation failed: ' . html_entity_decode(strip_tags($matches[1])));
            }

            if (!$customerId) {
                throw new RuntimeException('ResellerClub did not return the new customer ID. Provider response: ' . substr($createdBody, 0, 1000));
            }
        }

        $contact = $auth + [
            'name' => $d['name'], 'company' => trim((string) ($d['company'] ?? '')) ?: 'N/A',
            'email' => $email, 'address-line-1' => $d['address_line_1'],
            'city' => $d['city'], 'country' => strtoupper($d['country']), 'zipcode' => $d['zipcode'],
            'phone-cc' => preg_replace('/\D+/', '', $d['phone_cc']),
            'phone' => preg_replace('/\D+/', '', $d['phone']), 'customer-id' => $customerId, 'type' => 'Contact',
        ];
        if (!empty($d['address_line_2'])) $contact['address-line-2'] = $d['address_line_2'];
        $createdContact = Http::timeout(45)->acceptJson()->asForm()->post($url . '/contacts/add.json', $contact);
        $contactData = $createdContact->json();
        if ($createdContact->failed() || (is_array($contactData) && strtoupper((string) ($contactData['status'] ?? '')) === 'ERROR')) {
            throw new RuntimeException('ResellerClub registrant contact creation failed: ' . (is_array($contactData) ? ($contactData['message'] ?? 'Unknown provider error.') : $createdContact->body()));
        }
        $contactId = is_array($contactData) ? ($contactData['contactid'] ?? $contactData['contact-id'] ?? $contactData['entityid'] ?? null) : (is_numeric($contactData) ? $contactData : null);
        if (!$contactId) throw new RuntimeException('ResellerClub did not return the new registrant contact ID.');

        return ['customer_id' => (string) $customerId, 'contact_id' => (string) $contactId];
    }

    public function setNameservers(Domain $domain, array $nameservers): array
    {
        $userId = (string) config('services.resellerclub.user_id');
        $apiKey = (string) config('services.resellerclub.api_key');
        $url = rtrim((string) (config('services.resellerclub.url') ?: 'https://httpapi.com/api'), '/');

        $nameservers = array_values(array_filter(
            array_map(fn ($ns) => strtolower(trim((string) $ns)), $nameservers),
            fn ($ns) => $ns !== ''
        ));

        if ($userId === '' || $apiKey === '') {
            throw new RuntimeException('ResellerClub domain management is not configured.');
        }

        if (count($nameservers) < 2 || count($nameservers) > 4) {
            throw new RuntimeException('Provide between 2 and 4 nameservers.');
        }

        if (!$domain->reseller_order_id) {
            throw new RuntimeException('This domain does not have a ResellerClub registration order ID, so its nameservers cannot be changed from Vesselhost.');
        }

        $query = http_build_query([
            'auth-userid' => $userId,
            'api-key' => $apiKey,
            'order-id' => $domain->reseller_order_id,
        ]);

        foreach ($nameservers as $nameserver) {
            $query .= '&ns=' . rawurlencode($nameserver);
        }

        try {
            $response = Http::timeout(30)->acceptJson()->post($url . '/domains/modify-ns.json?' . $query);
            $data = $response->json();

            if ($response->failed()) {
                throw new RuntimeException($this->providerMessage($response->status(), $response->body()));
            }

            if (is_array($data) && strtoupper((string) ($data['status'] ?? '')) === 'ERROR') {
                throw new RuntimeException('ResellerClub API error: ' . ($data['message'] ?? $data['error'] ?? 'Nameserver change was rejected.'));
            }

            $domain->forceFill([
                'nameserver_1' => $nameservers[0] ?? null,
                'nameserver_2' => $nameservers[1] ?? null,
                'nameserver_3' => $nameservers[2] ?? null,
                'nameserver_4' => $nameservers[3] ?? null,
                'dns_status' => 'propagating',
            ])->save();

            return ['success' => true, 'response' => $data, 'nameservers' => $nameservers];
        } catch (Throwable $e) {
            report($e);
            throw $e instanceof RuntimeException
                ? $e
                : new RuntimeException('Unable to update domain nameservers: ' . $e->getMessage(), 0, $e);
        }
    }

    private function providerMessage(int $status, string $body): string
    {
        $data = json_decode($body, true);
        if (is_array($data)) {
            $message = $data['message'] ?? $data['error'] ?? $data['description'] ?? null;
            if (is_string($message) && trim($message) !== '') return 'ResellerClub API error: ' . trim($message);
        }

        return $body !== ''
            ? 'ResellerClub API error (HTTP ' . $status . '): ' . substr(trim($body), 0, 2000)
            : 'ResellerClub rejected the domain registration (HTTP ' . $status . ').';
    }
}
