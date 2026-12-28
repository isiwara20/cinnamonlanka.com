<?php
/**
 * Customer Shipping / Billing Address Formatting Helpers
 * Standardizes full 8-field customer address rendering across storefront views,
 * admin portal, packing slips, shipping labels, and invoices.
 */

if (!function_exists('ezymart_resolve_country_name')) {
    function ezymart_resolve_country_name(?string $countryCode): string
    {
        $raw = trim((string)$countryCode);
        if ($raw === '' || strcasecmp($raw, 'LK') === 0 || strcasecmp($raw, 'Sri Lanka') === 0) {
            return 'Sri Lanka';
        }

        $code = strtoupper($raw);
        $builtin = [
            'LK' => 'Sri Lanka',
            'US' => 'United States',
            'GB' => 'United Kingdom',
            'UK' => 'United Kingdom',
            'AU' => 'Australia',
            'CA' => 'Canada',
            'JP' => 'Japan',
            'KR' => 'South Korea',
            'DE' => 'Germany',
            'FR' => 'France',
            'SG' => 'Singapore',
            'MY' => 'Malaysia',
            'IN' => 'India',
            'AE' => 'United Arab Emirates',
            'NZ' => 'New Zealand',
            'NL' => 'Netherlands',
            'IT' => 'Italy',
            'ES' => 'Spain',
            'CH' => 'Switzerland',
            'SE' => 'Sweden',
            'NO' => 'Norway',
            'QA' => 'Qatar',
            'SA' => 'Saudi Arabia',
            'MV' => 'Maldives',
        ];
        if (isset($builtin[$code])) {
            return $builtin[$code];
        }

        if (class_exists('ShippingRatesDAL')) {
            foreach (ShippingRatesDAL::DEFAULT_COUNTRIES as $c) {
                if (strtoupper($c['code']) === $code) {
                    return $c['name'];
                }
            }
        }

        return $raw;
    }
}

if (!function_exists('ezymart_extract_customer_address')) {
    /**
     * Extract canonical customer address fields from an order row.
     *
     * @return array{full_name:string,address_1:string,address_2:string,city:string,state:string,postal_code:string,country:string,phone:string,email:string}
     */
    function ezymart_extract_customer_address(array $order): array
    {
        return [
            'full_name'   => trim((string)($order['full_name'] ?? $order['shipping_name'] ?? '')),
            'address_1'   => trim((string)($order['address_1'] ?? $order['address'] ?? '')),
            'address_2'   => trim((string)($order['address_2'] ?? '')),
            'city'        => trim((string)($order['city'] ?? '')),
            'state'       => trim((string)($order['district'] ?? $order['state'] ?? '')),
            'postal_code' => trim((string)($order['postal_code'] ?? '')),
            'country'     => ezymart_resolve_country_name($order['shipping_country'] ?? $order['country'] ?? 'LK'),
            'phone'       => trim((string)($order['phone'] ?? '')),
            'email'       => trim((string)($order['email'] ?? '')),
        ];
    }
}

if (!function_exists('ezymart_format_customer_address_lines')) {
    /**
     * Return labeled plain-text address lines suitable for PDF invoices and plain text blocks.
     *
     * @return string[]
     */
    function ezymart_format_customer_address_lines(array $order, bool $includeEmail = false): array
    {
        $a = ezymart_extract_customer_address($order);
        $lines = [];
        if ($a['full_name'] !== '') {
            $lines[] = $a['full_name'];
        }
        $lines[] = 'Address Line 1: ' . ($a['address_1'] !== '' ? $a['address_1'] : '—');
        $lines[] = 'Address Line 2: ' . ($a['address_2'] !== '' ? $a['address_2'] : '—');
        $lines[] = 'City: ' . ($a['city'] !== '' ? $a['city'] : '—');
        $lines[] = 'State / Province: ' . ($a['state'] !== '' ? $a['state'] : '—');
        $lines[] = 'Postal / ZIP Code: ' . ($a['postal_code'] !== '' ? $a['postal_code'] : '—');
        $lines[] = 'Country: ' . ($a['country'] !== '' ? $a['country'] : 'Sri Lanka');
        $lines[] = 'Phone: ' . ($a['phone'] !== '' ? $a['phone'] : '—');
        if ($includeEmail && $a['email'] !== '') {
            $lines[] = 'Email: ' . $a['email'];
        }
        return $lines;
    }
}

if (!function_exists('ezymart_render_customer_address_html')) {
    /**
     * Render standardized HTML customer address block showing all 8 required fields.
     *
     * @param array{include_email?:bool,font_size?:string,line_height?:string} $opts
     */
    function ezymart_render_customer_address_html(array $order, array $opts = []): string
    {
        $a = ezymart_extract_customer_address($order);
        $includeEmail = !empty($opts['include_email']);
        $fontSize = $opts['font_size'] ?? '13px';
        $lineHeight = $opts['line_height'] ?? '1.65';
        $h = static fn(string $v): string => htmlspecialchars($v !== '' ? $v : '—', ENT_QUOTES, 'UTF-8');

        $rows = [
            ['Full Name', $a['full_name'], true],
            ['Address Line 1', $a['address_1'], false],
            ['Address Line 2', $a['address_2'], false],
            ['City', $a['city'], false],
            ['State / Province / Region', $a['state'], false],
            ['Postal / ZIP Code', $a['postal_code'], false],
            ['Country', $a['country'], true],
            ['Phone Number', $a['phone'], false],
        ];
        if ($includeEmail && $a['email'] !== '') {
            $rows[] = ['Email', $a['email'], false];
        }

        $html = '<div style="font-size:' . htmlspecialchars($fontSize) . '; line-height:' . htmlspecialchars($lineHeight) . '; color:#334155;">';
        foreach ($rows as [$label, $val, $bold]) {
            $valHtml = $bold ? '<strong>' . $h($val) . '</strong>' : $h($val);
            $html .= '<div><span style="color:#64748b;">' . htmlspecialchars($label) . ':</span> ' . $valHtml . '</div>';
        }
        $html .= '</div>';

        return $html;
    }
}
