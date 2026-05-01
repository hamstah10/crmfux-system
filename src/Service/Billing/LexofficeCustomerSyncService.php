<?php

namespace App\Service\Billing;

use App\Entity\Billing\InvoiceIntegration;
use App\Entity\CRM\Customer;
use App\Enum\InvoiceProvider;
use Doctrine\ORM\EntityManagerInterface;

class LexofficeCustomerSyncService
{
    private const MAX_RETRIES = 3;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LexofficeApiClient $apiClient,
    ) {
    }

    /**
     * @return array{ok: bool, message: string, externalContactId?: string}
     */
    public function syncCustomer(Customer $customer): array
    {
        $integration = $this->em->getRepository(InvoiceIntegration::class)->findOneBy([
            'tenant' => $customer->getTenant(),
            'provider' => InvoiceProvider::Lexoffice,
        ]);

        if (!$integration instanceof InvoiceIntegration || !$integration->isActive()) {
            return ['ok' => false, 'message' => 'Keine aktive Lexoffice-Integration gefunden.'];
        }

        $credentials = $this->decodeCredentials($integration->getEncryptedCredentials());
        $apiKey = trim((string)($credentials['apiKey'] ?? ''));
        if ($apiKey === '') {
            return ['ok' => false, 'message' => 'Lexoffice API-Key fehlt.'];
        }

        $externalContactId = $this->getExternalContactId($customer);
        $payload = $this->buildContactPayload($customer);

        $result = null;
        if ($externalContactId !== null) {
            $detail = $this->requestWithRetry('GET', '/v1/contacts/' . rawurlencode($externalContactId), $apiKey, []);
            if (($detail['ok'] ?? false) === true) {
                $currentVersion = $detail['data']['version'] ?? null;
                if (is_int($currentVersion) || (is_string($currentVersion) && ctype_digit($currentVersion))) {
                    $payload['version'] = (int)$currentVersion;
                }
            }

            $result = $this->requestWithRetry('PUT', '/v1/contacts/' . rawurlencode($externalContactId), $apiKey, $payload);

            // Wichtig: Bei bestehender Contact-ID niemals blind neu anlegen.
            // Nur wenn der Kontakt wirklich nicht mehr existiert (404), wird er neu erstellt.
            if (($result['ok'] ?? false) !== true) {
                $statusCode = (int)($result['statusCode'] ?? 0);
                if ($statusCode !== 404) {
                    $integration->setLastErrorAt(new \DateTimeImmutable());
                    $integration->setLastErrorMessage($this->extractApiError($result));
                    $this->em->flush();

                    return ['ok' => false, 'message' => $this->extractApiError($result)];
                }
            }
        }

        // Nur für neue Kontakte (oder wenn alter Kontakt 404 war) anlegen
        if (!is_array($result) || (($result['ok'] ?? false) !== true)) {
            $result = $this->requestWithRetry('POST', '/v1/contacts', $apiKey, $payload);
        }

        if (($result['ok'] ?? false) !== true) {
            $integration->setLastErrorAt(new \DateTimeImmutable());
            $integration->setLastErrorMessage($this->extractApiError($result));
            $this->em->flush();

            return ['ok' => false, 'message' => $this->extractApiError($result)];
        }

        $resolvedContactId = (string)($result['data']['id'] ?? $result['data']['contactId'] ?? $externalContactId ?? '');
        if ($resolvedContactId === '') {
            $integration->setLastErrorAt(new \DateTimeImmutable());
            $integration->setLastErrorMessage('Lexoffice-Antwort enthält keine Contact-ID.');
            $this->em->flush();

            return ['ok' => false, 'message' => 'Lexoffice-Antwort enthält keine Contact-ID.'];
        }

        $lexofficeCustomerNumber = $this->resolveLexofficeCustomerNumber($result['data'] ?? null);
        if ($lexofficeCustomerNumber === null || $lexofficeCustomerNumber === '') {
            $detail = $this->requestWithRetry('GET', '/v1/contacts/' . rawurlencode($resolvedContactId), $apiKey, []);
            if (($detail['ok'] ?? false) === true) {
                $lexofficeCustomerNumber = $this->resolveLexofficeCustomerNumber($detail['data'] ?? null);
            }
        }
        $this->setExternalContactData($customer, $resolvedContactId, $lexofficeCustomerNumber);
        if ($lexofficeCustomerNumber !== null && $lexofficeCustomerNumber !== '') {
            $customer->setLexofficeCustomerNumber($lexofficeCustomerNumber);
        }
        $integration->setLastSuccessAt(new \DateTimeImmutable());
        $integration->setLastErrorAt(null);
        $integration->setLastErrorMessage(null);
        $this->em->flush();

        return [
            'ok' => true,
            'message' => 'Kunde erfolgreich mit Lexoffice synchronisiert.',
            'externalContactId' => $resolvedContactId,
        ];
    }

    /** @return array<string,mixed> */
    private function decodeCredentials(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /** @return array<string,mixed> */
    private function buildContactPayload(Customer $customer): array
    {
        $firstName = trim((string)$customer->getFirstName());
        $lastName = trim((string)$customer->getLastName());
        $company = trim((string)$customer->getCompanyName());

        $customerType = trim((string)$customer->getCustomerType());
        $forcePrivate = $customerType === 'private';
        $isCompany = !$forcePrivate && ($company !== '' || $customerType === 'business');
        if (!$isCompany) {
            if ($firstName === '' && $lastName === '') {
                $firstName = 'Kunde';
                $lastName = 'Unbekannt';
            } elseif ($firstName !== '' && $lastName === '') {
                $lastName = 'Unbekannt';
            } elseif ($firstName === '' && $lastName !== '') {
                $firstName = 'Kunde';
            }
        }

        $email = trim((string)$customer->getEmail());
        $street = trim((string)$customer->getStreet());
        $houseNumber = trim((string)$customer->getHouseNumber());
        $streetWithNumber = trim($street . ' ' . $houseNumber);
        $zip = trim((string)$customer->getPostalCode());
        $city = trim((string)$customer->getCity());
        $countryCode = strtoupper(trim((string)$customer->getCountry()));
        if ($countryCode === '') {
            $countryCode = 'DE';
        }

        $payload = [
            'version' => 0,
            // Lexoffice expects role objects, not a string array
            'roles' => [
                'customer' => new \stdClass(),
            ],
            'addresses' => [
                'billing' => [[
                    'street' => $streetWithNumber !== '' ? $streetWithNumber : 'Unbekannte Straße',
                    'zip' => $zip !== '' ? $zip : '00000',
                    'city' => $city !== '' ? $city : 'Unbekannt',
                    'countryCode' => $countryCode,
                ]],
            ],
        ];

        $crmCustomerNumber = trim((string)$customer->getCustomerNumber());
        if ($crmCustomerNumber !== '') {
            $payload['note'] = 'CRM Kundennummer: ' . $crmCustomerNumber;
        }

        if ($isCompany) {
            $payload['company'] = [
                'name' => $company !== '' ? $company : trim(($firstName !== '' ? $firstName : 'Kunde') . ' ' . ($lastName !== '' ? $lastName : 'Firma')),
            ];
        } else {
            $payload['person'] = [
                'firstName' => $firstName !== '' ? $firstName : 'Kunde',
                'lastName' => $lastName !== '' ? $lastName : 'Unbekannt',
            ];
        }

        if ($email !== '') {
            $payload['emailAddresses'] = ['business' => [$email]];
        }

        return $payload;
    }

    private function extractApiError(array $result): string
    {
        $data = $result['data'] ?? null;
        if (is_array($data)) {
            $message = trim((string)($data['message'] ?? $data['error'] ?? ''));
            if ($message !== '') {
                return 'Lexoffice Fehler: ' . $message;
            }
            if (!empty($data['issues']) && is_array($data['issues'])) {
                $first = $data['issues'][0] ?? null;
                if (is_array($first)) {
                    $m = trim((string)($first['message'] ?? $first['error'] ?? ''));
                    if ($m !== '') {
                        return 'Lexoffice Fehler: ' . $m;
                    }
                }
            }
            if (isset($data['raw']) && is_string($data['raw']) && trim($data['raw']) !== '') {
                $raw = trim($data['raw']);
                if (mb_strlen($raw) > 220) {
                    $raw = mb_substr($raw, 0, 220) . '...';
                }
                return 'Lexoffice Fehler: ' . $raw;
            }
        }

        $statusCode = (int)($result['statusCode'] ?? 0);
        return $statusCode > 0
            ? sprintf('Lexoffice Fehler (HTTP %d).', $statusCode)
            : 'Kunde konnte nicht mit Lexoffice synchronisiert werden.';
    }

    /** @return array<string,mixed> */
    private function requestWithRetry(string $method, string $path, string $apiKey, array $payload): array
    {
        $attempt = 0;
        $last = [];

        while ($attempt < self::MAX_RETRIES) {
            $attempt++;
            $result = $this->apiClient->request($method, $path, $apiKey, $payload);
            $last = $result;

            if (($result['ok'] ?? false) === true) {
                return $result;
            }

            $statusCode = (int)($result['statusCode'] ?? 0);
            $msg = mb_strtolower((string)($result['data']['message'] ?? $result['data']['error'] ?? $result['data']['raw'] ?? ''));
            $isRateLimit = $statusCode === 429 || str_contains($msg, 'rate limit');
            if (!$isRateLimit) {
                return $result;
            }

            usleep($attempt * 400000);
        }

        return $last;
    }

    private function getExternalContactId(Customer $customer): ?string
    {
        $tags = $customer->getTags();
        if (!is_array($tags)) {
            return null;
        }

        $meta = $tags['_integration'] ?? null;
        if (!is_array($meta)) {
            return null;
        }

        $lexoffice = $meta['lexoffice'] ?? null;
        if (!is_array($lexoffice)) {
            return null;
        }

        $id = trim((string)($lexoffice['contactId'] ?? ''));
        return $id !== '' ? $id : null;
    }

    private function setExternalContactData(Customer $customer, string $externalContactId, ?string $lexofficeCustomerNumber): void
    {
        $tags = $customer->getTags();
        if (!is_array($tags)) {
            $tags = [];
        }

        $meta = $tags['_integration'] ?? [];
        if (!is_array($meta)) {
            $meta = [];
        }

        $lexoffice = $meta['lexoffice'] ?? [];
        if (!is_array($lexoffice)) {
            $lexoffice = [];
        }

        $lexoffice['contactId'] = $externalContactId;
        if ($lexofficeCustomerNumber !== null && $lexofficeCustomerNumber !== '') {
            $lexoffice['customerNumber'] = $lexofficeCustomerNumber;
        }
        $lexoffice['syncedAt'] = (new \DateTimeImmutable())->format(DATE_ATOM);

        $meta['lexoffice'] = $lexoffice;
        $tags['_integration'] = $meta;

        $customer->setTags($tags);
    }

    private function resolveLexofficeCustomerNumber(mixed $data): ?string
    {
        if (!is_array($data)) {
            return null;
        }

        $candidates = [
            $data['customerNumber'] ?? null,
            $data['number'] ?? null,
            $data['contactNumber'] ?? null,
            $data['roles']['customer']['number'] ?? null,
            $data['roles']['customer']['customerNumber'] ?? null,
            $data['company']['contactNumber'] ?? null,
            $data['company']['number'] ?? null,
            $data['person']['contactNumber'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (!is_scalar($candidate)) {
                continue;
            }
            $v = trim((string)$candidate);
            if ($v !== '') {
                return $v;
            }
        }

        return null;
    }
}
