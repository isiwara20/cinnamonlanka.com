<?php
/**
 * Multi-Carrier Courier API Service (DHL Express, FedEx, UPS, Aramex)
 * Handles live checkout shipping rate calculation (Feature 19) and real-time shipment tracking (Feature 25).
 */

require_once __DIR__ . '/../dal/SiteSettingsDAL.php';
require_once __DIR__ . '/../dal/ShippingRatesDAL.php';

class CourierApiService
{
    private SiteSettingsDAL $settings;
    private ShippingRatesDAL $shippingDAL;

    public const PROVIDERS = [
        'dhl'    => 'DHL Express',
        'fedex'  => 'FedEx International',
        'ups'    => 'UPS Worldwide',
        'aramex' => 'Aramex Global',
    ];

    public const DEFAULT_SUPPLIER_COURIER_PROVIDERS = [
        ['name' => 'DHL Express', 'label' => 'DHL Express Worldwide'],
        ['name' => 'FedEx', 'label' => 'FedEx International'],
        ['name' => 'Aramex', 'label' => 'Aramex Global'],
        ['name' => 'Sri Lanka Post EMS', 'label' => 'Sri Lanka Post (EMS / Air Mail)'],
        ['name' => 'UPS', 'label' => 'UPS Worldwide'],
        ['name' => 'Pronto / Domestic', 'label' => 'Pronto / Domestic Courier'],
        ['name' => 'Certis Lanka', 'label' => 'Certis Lanka Courier'],
        ['name' => 'Other', 'label' => 'Other International Carrier'],
    ];

    public function __construct()
    {
        $this->settings = new SiteSettingsDAL();
        $this->shippingDAL = new ShippingRatesDAL();
    }

    public function getHubDispatchAddress(): array
    {
        $defaultName = (defined('SITE_NAME') ? SITE_NAME : 'Cinnamon Lanka') . ' — Receiving & QC Desk';
        $defaultAddr = function_exists('store_address') ? (string)store_address() : (defined('STORE_LOCATION') ? (string)STORE_LOCATION : '');
        $defaultCity = (string)($this->settings->get('courier_origin_city', 'Batapola') ?? 'Batapola');
        $defaultPhone = function_exists('store_phone_1') ? (string)store_phone_1() : (defined('STORE_PHONE_1') ? (string)STORE_PHONE_1 : '');
        $defaultEmail = function_exists('store_email') ? (string)store_email() : (defined('STORE_EMAIL') ? (string)STORE_EMAIL : '');

        $name = trim((string)($this->settings->get('hub_dispatch_name', '') ?? ''));
        $address = trim((string)($this->settings->get('hub_dispatch_address', '') ?? ''));
        $city = trim((string)($this->settings->get('hub_dispatch_city', '') ?? ''));
        $country = trim((string)($this->settings->get('hub_dispatch_country', '') ?? ''));
        $phone = trim((string)($this->settings->get('hub_dispatch_phone', '') ?? ''));
        $email = trim((string)($this->settings->get('hub_dispatch_email', '') ?? ''));

        return [
            'name'    => $name !== '' ? $name : $defaultName,
            'address' => $address !== '' ? $address : $defaultAddr,
            'city'    => $city !== '' ? $city : ($defaultCity !== '' ? $defaultCity : 'Batapola'),
            'country' => $country !== '' ? $country : 'Sri Lanka',
            'phone'   => $phone !== '' ? $phone : $defaultPhone,
            'email'   => $email !== '' ? $email : $defaultEmail,
        ];
    }

    /**
     * @return array<int, array{name: string, label: string}>
     */
    public function getSupplierCourierProviders(): array
    {
        $raw = (string)($this->settings->get('supplier_courier_providers', '') ?? '');
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && !empty($decoded)) {
                $clean = [];
                foreach ($decoded as $row) {
                    if (!is_array($row)) continue;
                    $name = trim((string)($row['name'] ?? ''));
                    $label = trim((string)($row['label'] ?? $name));
                    if ($name !== '') {
                        $clean[] = ['name' => $name, 'label' => $label !== '' ? $label : $name];
                    }
                }
                if (!empty($clean)) {
                    return $clean;
                }
            }
        }
        return self::DEFAULT_SUPPLIER_COURIER_PROVIDERS;
    }

    public function getConfig(): array
    {
        return [
            'enabled'        => ($this->settings->get('courier_api_enabled', '1') ?? '1') === '1',
            'provider'       => strtolower(trim((string)($this->settings->get('courier_api_provider', 'dhl') ?? 'dhl'))),
            'mode'           => strtolower(trim((string)($this->settings->get('courier_api_mode', 'sandbox') ?? 'sandbox'))) === 'production' ? 'production' : 'sandbox',
            'api_key'        => trim((string)($this->settings->get('courier_api_key', '') ?? '')),
            'api_secret'     => trim((string)($this->settings->get('courier_api_secret', '') ?? '')),
            'account_number' => trim((string)($this->settings->get('courier_account_number', '') ?? '')),
            'origin_country' => strtoupper(trim((string)($this->settings->get('courier_origin_country', 'LK') ?? 'LK'))) ?: 'LK',
            'origin_city'    => trim((string)($this->settings->get('courier_origin_city', 'Colombo') ?? 'Colombo')) ?: 'Colombo',
            'origin_postal'  => trim((string)($this->settings->get('courier_origin_postal', '00100') ?? '00100')) ?: '00100',
        ];
    }

    public static function detectProviderKey(string $carrierNameOrKey, string $default = 'dhl'): string
    {
        $v = strtolower(trim($carrierNameOrKey));
        if (str_contains($v, 'dhl')) return 'dhl';
        if (str_contains($v, 'fedex')) return 'fedex';
        if (str_contains($v, 'ups')) return 'ups';
        if (str_contains($v, 'aramex')) return 'aramex';
        return isset(self::PROVIDERS[$v]) ? $v : $default;
    }

    public static function carrierTrackingPortalUrl(string $providerKey, string $trackingNumber): string
    {
        $tn = rawurlencode(trim($trackingNumber));
        return match ($providerKey) {
            'dhl'    => "https://www.dhl.com/en/express/tracking.html?AWB={$tn}&brand=DHL",
            'fedex'  => "https://www.fedex.com/fedextrack/?trknbr={$tn}",
            'ups'    => "https://www.ups.com/track?tracknum={$tn}",
            'aramex' => "https://www.aramex.com/track/results?ShipmentNumber={$tn}",
            default  => '',
        };
    }

    public static function estimateCartWeightKg(array $cartItems): float
    {
        $weight = 0.0;
        foreach ($cartItems as $item) {
            $qty = max(1, (int)($item['quantity'] ?? 1));
            $itemWeight = 0.5;
            if (!empty($item['weight_kg']) && is_numeric($item['weight_kg'])) {
                $itemWeight = (float)$item['weight_kg'];
            } elseif (!empty($item['weight']) && is_numeric($item['weight'])) {
                $w = (float)$item['weight'];
                $itemWeight = ($w > 25) ? ($w / 1000.0) : $w;
            }
            $weight += max(0.1, $itemWeight) * $qty;
        }
        return round(max(0.5, $weight), 2);
    }

    /**
     * Calculate live shipping options for checkout using configured Courier API (or store rate matrix fallback).
     *
     * @return array{provider: string, provider_label: string, source: string, weight_kg: float, quotes: array<int, array<string, mixed>>}
     */
    public function calculateShippingRates(
        string $countryCode,
        float $subtotal,
        float $weightKg = 1.0,
        string $destCity = '',
        string $destPostal = '',
        ?string $overrideProvider = null
    ): array {
        $cfg = $this->getConfig();
        $countryCode = strtoupper(trim($countryCode ?: ShippingRatesDAL::SRI_LANKA_CODE));
        $weightKg = max(0.5, round($weightKg, 2));
        $providerKey = $overrideProvider ? self::detectProviderKey($overrideProvider, $cfg['provider']) : $cfg['provider'];
        $providerLabel = self::PROVIDERS[$providerKey] ?? 'DHL Express';

        $baseStoreFee = $this->shippingDAL->calculateFee($countryCode, $subtotal);

        // When Courier API integration is unchecked/disabled in Admin, hide courier service options
        // and display only Economy Shipping from configured country/domestic zone rates.
        if (!$cfg['enabled']) {
            $economyQuote = [
                'code'    => 'standard',
                'label'   => 'Economy Shipping',
                'carrier' => 'Economy Shipping',
                'fee'     => $baseStoreFee,
                'eta'     => $countryCode === ShippingRatesDAL::SRI_LANKA_CODE ? '1 - 3 business days' : '5 - 10 business days',
            ];
            return [
                'api_enabled'    => false,
                'provider'       => '',
                'provider_label' => 'Economy Shipping',
                'source'         => 'zone_rates',
                'weight_kg'      => $weightKg,
                'quotes'         => [$economyQuote],
            ];
        }

        // Try live Carrier Rating API when API credentials are configured and shipping internationally
        $liveQuotes = null;
        $source = 'carrier_rate_table';

        if ($cfg['api_key'] !== '' && $cfg['api_secret'] !== '' && $countryCode !== ShippingRatesDAL::SRI_LANKA_CODE) {
            $liveQuotes = $this->fetchLiveRatesFromCarrier($cfg, $providerKey, $countryCode, $destCity, $destPostal, $weightKg);
            if (!empty($liveQuotes)) {
                $source = 'live_api';
            }
        }

        if (empty($liveQuotes)) {
            $liveQuotes = $this->buildFallbackQuotes($countryCode, $subtotal, $weightKg, $baseStoreFee, $providerKey, $providerLabel);
        }

        return [
            'api_enabled'    => true,
            'provider'       => $providerKey,
            'provider_label' => $providerLabel,
            'source'         => $source,
            'weight_kg'      => $weightKg,
            'quotes'         => $liveQuotes,
        ];
    }

    /**
     * Resolve exact fee for a selected delivery method/courier option cleanly server-side.
     */
    public function resolveSelectedFee(
        string $countryCode,
        float $subtotal,
        string $deliveryMethod = 'standard',
        float $weightKg = 1.0,
        string $destCity = '',
        string $destPostal = ''
    ): array {
        $calc = $this->calculateShippingRates($countryCode, $subtotal, $weightKg, $destCity, $destPostal);
        $methodNorm = strtolower(trim($deliveryMethod));

        foreach ($calc['quotes'] as $q) {
            if (strtolower($q['code']) === $methodNorm) {
                return [
                    'fee'      => (int)round((float)$q['fee']),
                    'carrier'  => (string)$q['carrier'],
                    'eta'      => (string)$q['eta'],
                    'source'   => $calc['source'],
                ];
            }
        }

        $first = $calc['quotes'][0] ?? ['fee' => $this->shippingDAL->calculateFee($countryCode, $subtotal), 'carrier' => $calc['provider_label'], 'eta' => '3 - 7 business days'];
        return [
            'fee'      => (int)round((float)$first['fee']),
            'carrier'  => (string)$first['carrier'],
            'eta'      => (string)$first['eta'],
            'source'   => $calc['source'],
        ];
    }

    private function buildFallbackQuotes(
        string $countryCode,
        float $subtotal,
        float $weightKg,
        int $baseStoreFee,
        string $providerKey,
        string $providerLabel
    ): array {
        if ($countryCode === ShippingRatesDAL::SRI_LANKA_CODE) {
            $standardFee = $baseStoreFee;
            $expressFee = max(550, (int)round(($standardFee > 0 ? $standardFee : 350) + (300 * max(0, $weightKg - 0.5))));
            return [
                [
                    'code'    => 'standard',
                    'label'   => 'Economy Shipping',
                    'carrier' => 'Economy Shipping',
                    'fee'     => $standardFee,
                    'eta'     => '1 - 3 business days',
                ],
                [
                    'code'    => 'express',
                    'label'   => $providerLabel . ' Priority Courier',
                    'carrier' => $providerLabel,
                    'fee'     => $expressFee,
                    'eta'     => 'Next business day',
                ],
            ];
        }

        // International shipping: fallback zone rate shown as Economy Shipping + configured courier API Express Air option
        $extraHalfKg = max(0, (int)ceil(($weightKg - 1.0) / 0.5));
        $standardIntl = $baseStoreFee + ($extraHalfKg * 1250);
        $expressMultiplier = match ($providerKey) {
            'dhl'    => 1.18,
            'fedex'  => 1.15,
            'ups'    => 1.20,
            'aramex' => 1.08,
            default  => 1.15,
        };
        $expressIntl = (int)round(($standardIntl * $expressMultiplier) / 50) * 50;

        return [
            [
                'code'    => 'standard',
                'label'   => 'Economy Shipping',
                'carrier' => 'Economy Shipping',
                'fee'     => $standardIntl,
                'eta'     => '5 - 9 business days',
            ],
            [
                'code'    => 'express',
                'label'   => $providerLabel . ' Express Air',
                'carrier' => $providerLabel,
                'fee'     => $expressIntl,
                'eta'     => '2 - 4 business days',
            ],
        ];
    }

    private function fetchLiveRatesFromCarrier(
        array $cfg,
        string $providerKey,
        string $destCountry,
        string $destCity,
        string $destPostal,
        float $weightKg
    ): ?array {
        try {
            if ($providerKey === 'dhl') {
                return $this->fetchDhlRates($cfg, $destCountry, $destCity, $destPostal, $weightKg);
            }
            if ($providerKey === 'fedex') {
                return $this->fetchFedexRates($cfg, $destCountry, $destPostal, $weightKg);
            }
            if ($providerKey === 'ups') {
                return $this->fetchUpsRates($cfg, $destCountry, $destPostal, $weightKg);
            }
            if ($providerKey === 'aramex') {
                return $this->fetchAramexRates($cfg, $destCountry, $destCity, $weightKg);
            }
        } catch (\Throwable $e) {
            error_log('CourierApiService rate error (' . $providerKey . '): ' . $e->getMessage());
        }
        return null;
    }

    private function fetchDhlRates(array $cfg, string $destCountry, string $destCity, string $destPostal, float $weightKg): ?array
    {
        $base = $cfg['mode'] === 'production'
            ? 'https://express.api.dhl.com/mydhlapi/rates'
            : 'https://express.api.dhl.com/mydhlapi/test/rates';

        $params = [
            'accountNumber' => $cfg['account_number'],
            'originCountryCode' => $cfg['origin_country'],
            'originPostalCode' => $cfg['origin_postal'],
            'originCityName' => $cfg['origin_city'],
            'destinationCountryCode' => $destCountry,
            'destinationPostalCode' => $destPostal !== '' ? $destPostal : '10001',
            'destinationCityName' => $destCity !== '' ? $destCity : 'City',
            'weight' => $weightKg,
            'length' => 25,
            'width' => 20,
            'height' => 15,
            'plannedShippingDate' => date('Y-m-d', strtotime('+1 day')),
            'isCustomsDeclarable' => 'true',
            'unitOfMeasurement' => 'metric',
        ];

        $headers = [
            'Authorization: Basic ' . base64_encode($cfg['api_key'] . ':' . $cfg['api_secret']),
            'Accept: application/json',
        ];

        $res = $this->httpRequest('GET', $base . '?' . http_build_query($params), $headers);
        if (empty($res['products']) || !is_array($res['products'])) {
            return null;
        }

        $quotes = [];
        foreach (array_slice($res['products'], 0, 2) as $idx => $prod) {
            $price = 0.0;
            foreach ($prod['totalPrice'] ?? [] as $tp) {
                if (!empty($tp['price']) && (strtoupper($tp['currencyType'] ?? '') === 'BILLC' || $price <= 0)) {
                    $price = (float)$tp['price'];
                }
            }
            if ($price <= 0) continue;
            $quotes[] = [
                'code'    => $idx === 0 ? 'standard' : 'express',
                'label'   => (string)($prod['productName'] ?? 'DHL Express'),
                'carrier' => 'DHL Express',
                'fee'     => (int)round($price),
                'eta'     => (string)($prod['deliveryCapabilities']['estimatedDeliveryDateAndTime'] ?? '3 - 5 business days'),
            ];
        }
        return !empty($quotes) ? $quotes : null;
    }

    private function fetchFedexRates(array $cfg, string $destCountry, string $destPostal, float $weightKg): ?array
    {
        $host = $cfg['mode'] === 'production' ? 'https://apis.fedex.com' : 'https://apis-sandbox.fedex.com';
        $tokenRes = $this->httpRequest(
            'POST',
            $host . '/oauth/token',
            ['Content-Type: application/x-www-form-urlencoded'],
            http_build_query([
                'grant_type' => 'client_credentials',
                'client_id' => $cfg['api_key'],
                'client_secret' => $cfg['api_secret'],
            ])
        );
        $accessToken = $tokenRes['access_token'] ?? '';
        if ($accessToken === '') return null;

        $payload = [
            'accountNumber' => ['value' => $cfg['account_number']],
            'rateRequestControlParameters' => ['returnTransitTimes' => true],
            'requestedShipment' => [
                'shipper' => ['address' => ['postalCode' => $cfg['origin_postal'], 'countryCode' => $cfg['origin_country']]],
                'recipient' => ['address' => ['postalCode' => $destPostal !== '' ? $destPostal : '10001', 'countryCode' => $destCountry]],
                'pickupType' => 'DROPOFF_AT_FEDEX_LOCATION',
                'rateRequestType' => ['ACCOUNT', 'LIST'],
                'requestedPackageLineItems' => [[
                    'weight' => ['units' => 'KG', 'value' => $weightKg],
                ]],
            ],
        ];
        $res = $this->httpRequest(
            'POST',
            $host . '/rate/v1/rates/quotes',
            ['Authorization: Bearer ' . $accessToken, 'Content-Type: application/json'],
            json_encode($payload)
        );
        $details = $res['output']['rateReplyDetails'] ?? [];
        if (!is_array($details) || empty($details)) return null;

        $quotes = [];
        foreach (array_slice($details, 0, 2) as $idx => $d) {
            $amt = (float)($d['ratedShipmentDetails'][0]['totalNetCharge'] ?? 0);
            if ($amt <= 0) continue;
            $quotes[] = [
                'code'    => $idx === 0 ? 'standard' : 'express',
                'label'   => (string)($d['serviceName'] ?? 'FedEx International'),
                'carrier' => 'FedEx',
                'fee'     => (int)round($amt),
                'eta'     => (string)($d['commit']['dateDetail']['dayFormat'] ?? '2 - 5 business days'),
            ];
        }
        return !empty($quotes) ? $quotes : null;
    }

    private function fetchUpsRates(array $cfg, string $destCountry, string $destPostal, float $weightKg): ?array
    {
        $host = $cfg['mode'] === 'production' ? 'https://onlinetools.ups.com' : 'https://wwwcie.ups.com';
        $tokenRes = $this->httpRequest(
            'POST',
            $host . '/security/v1/oauth/token',
            [
                'Authorization: Basic ' . base64_encode($cfg['api_key'] . ':' . $cfg['api_secret']),
                'Content-Type: application/x-www-form-urlencoded',
            ],
            'grant_type=client_credentials'
        );
        $accessToken = $tokenRes['access_token'] ?? '';
        if ($accessToken === '') return null;

        $payload = [
            'RateRequest' => [
                'Shipment' => [
                    'Shipper' => [
                        'ShipperNumber' => $cfg['account_number'],
                        'Address' => ['PostalCode' => $cfg['origin_postal'], 'CountryCode' => $cfg['origin_country']],
                    ],
                    'ShipTo' => [
                        'Address' => ['PostalCode' => $destPostal !== '' ? $destPostal : '10001', 'CountryCode' => $destCountry],
                    ],
                    'Service' => ['Code' => '65', 'Description' => 'UPS Saver'],
                    'Package' => [
                        'PackagingType' => ['Code' => '02'],
                        'PackageWeight' => ['UnitOfMeasurement' => ['Code' => 'KGS'], 'Weight' => (string)$weightKg],
                    ],
                ],
            ],
        ];
        $res = $this->httpRequest(
            'POST',
            $host . '/api/rating/v1/Rate',
            ['Authorization: Bearer ' . $accessToken, 'Content-Type: application/json'],
            json_encode($payload)
        );
        $rated = $res['RateResponse']['RatedShipment'] ?? null;
        if (!$rated) return null;
        $first = isset($rated[0]) ? $rated[0] : $rated;
        $amt = (float)($first['TotalCharges']['MonetaryValue'] ?? 0);
        if ($amt <= 0) return null;

        return [[
            'code'    => 'express',
            'label'   => 'UPS Worldwide Express Saver',
            'carrier' => 'UPS',
            'fee'     => (int)round($amt),
            'eta'     => '2 - 4 business days',
        ]];
    }

    private function fetchAramexRates(array $cfg, string $destCountry, string $destCity, float $weightKg): ?array
    {
        $payload = [
            'ClientInfo' => [
                'UserName' => $cfg['api_key'],
                'Password' => $cfg['api_secret'],
                'Version' => 'v1.0',
                'AccountNumber' => $cfg['account_number'],
                'AccountPin' => $cfg['api_secret'],
                'AccountEntity' => 'CMB',
                'AccountCountryCode' => $cfg['origin_country'],
            ],
            'OriginAddress' => ['City' => $cfg['origin_city'], 'CountryCode' => $cfg['origin_country']],
            'DestinationAddress' => ['City' => $destCity !== '' ? $destCity : 'City', 'CountryCode' => $destCountry],
            'ShipmentDetails' => [
                'PaymentType' => 'P',
                'ProductGroup' => 'EXP',
                'ProductType' => 'PPX',
                'NumberOfPieces' => 1,
                'ActualWeight' => ['Value' => $weightKg, 'Unit' => 'KG'],
            ],
        ];
        $res = $this->httpRequest(
            'POST',
            'https://ws.aramex.net/ShippingAPI.V2/RateCalculator/Service_1_0.svc/json/CalculateRate',
            ['Content-Type: application/json'],
            json_encode($payload)
        );
        $amt = (float)($res['TotalAmount']['Value'] ?? 0);
        if ($amt <= 0) return null;

        return [[
            'code'    => 'express',
            'label'   => 'Aramex Priority Express',
            'carrier' => 'Aramex',
            'fee'     => (int)round($amt),
            'eta'     => '3 - 6 business days',
        ]];
    }

    /**
     * Real-time shipment tracking via configured Courier Tracking API + internal portal audit trail (Feature 25).
     */
    public function trackShipment(string $carrierName, string $trackingNumber, array $portalHistory = [], ?array $orderRow = null): array
    {
        $cfg = $this->getConfig();
        $providerKey = self::detectProviderKey($carrierName, $cfg['provider']);
        $providerLabel = $carrierName !== '' ? $carrierName : (self::PROVIDERS[$providerKey] ?? 'Carrier');
        $portalUrl = $cfg['enabled'] ? self::carrierTrackingPortalUrl($providerKey, $trackingNumber) : '';

        $apiEvents = [];
        $currentStatus = '';
        $currentLocation = '';
        $estimatedDelivery = '';
        $source = 'portal';

        if ($trackingNumber !== '' && $cfg['enabled'] && $cfg['api_key'] !== '') {
            $live = $this->fetchLiveTracking($cfg, $providerKey, $trackingNumber);
            if (!empty($live)) {
                $source = 'live_api';
                $currentStatus = (string)($live['status'] ?? '');
                $currentLocation = (string)($live['location'] ?? '');
                $estimatedDelivery = (string)($live['estimated_delivery'] ?? '');
                $apiEvents = $live['events'] ?? [];
            }
        }

        // Map internal portal audit trail cleanly so tracking view is always populated
        $normalizedPortal = [];
        foreach ($portalHistory as $h) {
            $st = (string)($h['new_status'] ?? $h['status'] ?? '');
            $normalizedPortal[] = [
                'timestamp'   => (string)($h['created_at'] ?? ''),
                'status'      => ucwords(str_replace('_', ' ', $st)),
                'location'    => 'Cinnamon Lanka / Carrier Network',
                'description' => (string)($h['comment'] ?? $h['notes'] ?? ''),
                'source'      => 'portal',
            ];
        }

        $events = !empty($apiEvents) ? array_merge($apiEvents, $normalizedPortal) : $normalizedPortal;

        if ($currentStatus === '' && $orderRow) {
            $currentStatus = ucwords(str_replace('_', ' ', (string)($orderRow['order_status'] ?? 'pending')));
        }
        if ($currentLocation === '' && $orderRow) {
            $city = trim((string)($orderRow['city'] ?? ''));
            $country = trim((string)($orderRow['shipping_country'] ?? 'LK'));
            $currentLocation = trim(($city !== '' ? $city . ', ' : '') . $country);
        }

        return [
            'success'            => true,
            'tracking_number'    => $trackingNumber,
            'carrier'            => $providerLabel,
            'provider_key'       => $providerKey,
            'source'             => $source,
            'status'             => $currentStatus ?: 'In Processing',
            'location'           => $currentLocation ?: 'Colombo Hub, Sri Lanka',
            'estimated_delivery' => $estimatedDelivery,
            'carrier_url'        => $portalUrl,
            'events'             => $events,
        ];
    }

    private function fetchLiveTracking(array $cfg, string $providerKey, string $trackingNumber): ?array
    {
        try {
            if ($providerKey === 'dhl') {
                $res = $this->httpRequest(
                    'GET',
                    'https://api-eu.dhl.com/track/shipments?trackingNumber=' . rawurlencode($trackingNumber),
                    ['DHL-API-Key: ' . $cfg['api_key'], 'Accept: application/json']
                );
                $ship = $res['shipments'][0] ?? null;
                if (!$ship) return null;
                $events = [];
                foreach ($ship['events'] ?? [] as $ev) {
                    $events[] = [
                        'timestamp'   => (string)($ev['timestamp'] ?? ''),
                        'status'      => (string)($ev['status'] ?? $ev['statusCode'] ?? ''),
                        'location'    => (string)($ev['location']['address']['addressLocality'] ?? ''),
                        'description' => (string)($ev['description'] ?? ''),
                        'source'      => 'live_api',
                    ];
                }
                return [
                    'status'             => (string)($ship['status']['status'] ?? $ship['status']['description'] ?? ''),
                    'location'           => (string)($ship['status']['location']['address']['addressLocality'] ?? ''),
                    'estimated_delivery' => (string)($ship['estimatedTimeOfDelivery'] ?? ''),
                    'events'             => $events,
                ];
            }

            if ($providerKey === 'fedex' && $cfg['api_secret'] !== '') {
                $host = $cfg['mode'] === 'production' ? 'https://apis.fedex.com' : 'https://apis-sandbox.fedex.com';
                $tokenRes = $this->httpRequest(
                    'POST',
                    $host . '/oauth/token',
                    ['Content-Type: application/x-www-form-urlencoded'],
                    http_build_query(['grant_type' => 'client_credentials', 'client_id' => $cfg['api_key'], 'client_secret' => $cfg['api_secret']])
                );
                $token = $tokenRes['access_token'] ?? '';
                if ($token === '') return null;
                $res = $this->httpRequest(
                    'POST',
                    $host . '/track/v1/tracks',
                    ['Authorization: Bearer ' . $token, 'Content-Type: application/json'],
                    json_encode(['trackingInfo' => [['trackingNumberInfo' => ['trackingNumber' => $trackingNumber]]], 'includeDetailedScans' => true])
                );
                $trk = $res['output']['completeTrackResults'][0]['trackResults'][0] ?? null;
                if (!$trk) return null;
                $events = [];
                foreach ($trk['scanEvents'] ?? [] as $ev) {
                    $events[] = [
                        'timestamp'   => (string)($ev['date'] ?? ''),
                        'status'      => (string)($ev['eventDescription'] ?? ''),
                        'location'    => (string)($ev['scanLocation']['city'] ?? ''),
                        'description' => (string)($ev['derivedStatus'] ?? ''),
                        'source'      => 'live_api',
                    ];
                }
                return [
                    'status'             => (string)($trk['latestStatusDetail']['description'] ?? ''),
                    'location'           => (string)($trk['latestStatusDetail']['scanLocation']['city'] ?? ''),
                    'estimated_delivery' => (string)($trk['estimatedDeliveryTimeWindow']['window']['ends'] ?? ''),
                    'events'             => $events,
                ];
            }

            if ($providerKey === 'ups' && $cfg['api_secret'] !== '') {
                $host = $cfg['mode'] === 'production' ? 'https://onlinetools.ups.com' : 'https://wwwcie.ups.com';
                $tokenRes = $this->httpRequest(
                    'POST',
                    $host . '/security/v1/oauth/token',
                    ['Authorization: Basic ' . base64_encode($cfg['api_key'] . ':' . $cfg['api_secret']), 'Content-Type: application/x-www-form-urlencoded'],
                    'grant_type=client_credentials'
                );
                $token = $tokenRes['access_token'] ?? '';
                if ($token === '') return null;
                $res = $this->httpRequest(
                    'GET',
                    $host . '/api/track/v1/details/' . rawurlencode($trackingNumber),
                    ['Authorization: Bearer ' . $token, 'transId: cl-' . time(), 'transactionSrc: CinnamonLanka']
                );
                $pkg = $res['trackResponse']['shipment'][0]['package'][0] ?? null;
                if (!$pkg) return null;
                $events = [];
                foreach ($pkg['activity'] ?? [] as $ev) {
                    $events[] = [
                        'timestamp'   => trim(($ev['date'] ?? '') . ' ' . ($ev['time'] ?? '')),
                        'status'      => (string)($ev['status']['description'] ?? ''),
                        'location'    => (string)($ev['location']['address']['city'] ?? ''),
                        'description' => (string)($ev['status']['description'] ?? ''),
                        'source'      => 'live_api',
                    ];
                }
                return [
                    'status'             => (string)($pkg['currentStatus']['description'] ?? ''),
                    'location'           => (string)($events[0]['location'] ?? ''),
                    'estimated_delivery' => (string)($pkg['deliveryDate'][0]['date'] ?? ''),
                    'events'             => $events,
                ];
            }

            if ($providerKey === 'aramex') {
                $res = $this->httpRequest(
                    'POST',
                    'https://ws.aramex.net/ShippingAPI.V2/Tracking/Service_1_0.svc/json/TrackShipments',
                    ['Content-Type: application/json'],
                    json_encode([
                        'ClientInfo' => [
                            'UserName' => $cfg['api_key'],
                            'Password' => $cfg['api_secret'],
                            'Version' => 'v1.0',
                            'AccountNumber' => $cfg['account_number'],
                            'AccountPin' => $cfg['api_secret'],
                            'AccountEntity' => 'CMB',
                            'AccountCountryCode' => $cfg['origin_country'],
                        ],
                        'GetLastTrackingUpdateOnly' => false,
                        'Shipments' => [$trackingNumber],
                    ])
                );
                $trk = $res['TrackingResults'][0]['Value'] ?? null;
                if (!is_array($trk) || empty($trk)) return null;
                $events = [];
                foreach ($trk as $ev) {
                    $events[] = [
                        'timestamp'   => (string)($ev['UpdateDateTime'] ?? ''),
                        'status'      => (string)($ev['UpdateDescription'] ?? ''),
                        'location'    => (string)($ev['UpdateLocation'] ?? ''),
                        'description' => (string)($ev['Comments'] ?? ''),
                        'source'      => 'live_api',
                    ];
                }
                return [
                    'status'   => (string)($events[0]['status'] ?? ''),
                    'location' => (string)($events[0]['location'] ?? ''),
                    'events'   => $events,
                ];
            }
        } catch (\Throwable $e) {
            error_log('CourierApiService track error (' . $providerKey . '): ' . $e->getMessage());
        }
        return null;
    }

    private function httpRequest(string $method, string $url, array $headers = [], ?string $body = null): ?array
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        if ($body !== null && $method !== 'GET') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (!is_string($raw) || $code < 200 || $code >= 400) {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }
}
