<?php
/**
 * International dialing country code list & phone formatting helpers.
 */

if (!function_exists('ezymart_phone_country_codes')) {
    function ezymart_phone_country_codes(): array
    {
        return [
            ['code' => '+94',  'iso' => 'LK', 'label' => '🇱🇰 +94 (Sri Lanka)'],
            ['code' => '+1',   'iso' => 'US', 'label' => '🇺🇸 +1 (USA / Canada)'],
            ['code' => '+44',  'iso' => 'GB', 'label' => '🇬🇧 +44 (United Kingdom)'],
            ['code' => '+61',  'iso' => 'AU', 'label' => '🇦🇺 +61 (Australia)'],
            ['code' => '+971', 'iso' => 'AE', 'label' => '🇦🇪 +971 (UAE)'],
            ['code' => '+91',  'iso' => 'IN', 'label' => '🇮🇳 +91 (India)'],
            ['code' => '+65',  'iso' => 'SG', 'label' => '🇸🇬 +65 (Singapore)'],
            ['code' => '+60',  'iso' => 'MY', 'label' => '🇲🇾 +60 (Malaysia)'],
            ['code' => '+81',  'iso' => 'JP', 'label' => '🇯🇵 +81 (Japan)'],
            ['code' => '+82',  'iso' => 'KR', 'label' => '🇰🇷 +82 (South Korea)'],
            ['code' => '+49',  'iso' => 'DE', 'label' => '🇩🇪 +49 (Germany)'],
            ['code' => '+33',  'iso' => 'FR', 'label' => '🇫🇷 +33 (France)'],
            ['code' => '+39',  'iso' => 'IT', 'label' => '🇮🇹 +39 (Italy)'],
            ['code' => '+31',  'iso' => 'NL', 'label' => '🇳🇱 +31 (Netherlands)'],
            ['code' => '+41',  'iso' => 'CH', 'label' => '🇨🇭 +41 (Switzerland)'],
            ['code' => '+46',  'iso' => 'SE', 'label' => '🇸🇪 +46 (Sweden)'],
            ['code' => '+34',  'iso' => 'ES', 'label' => '🇪🇸 +34 (Spain)'],
            ['code' => '+64',  'iso' => 'NZ', 'label' => '🇳🇿 +64 (New Zealand)'],
            ['code' => '+966', 'iso' => 'SA', 'label' => '🇸🇦 +966 (Saudi Arabia)'],
            ['code' => '+974', 'iso' => 'QA', 'label' => '🇶🇦 +974 (Qatar)'],
            ['code' => '+965', 'iso' => 'KW', 'label' => '🇰🇼 +965 (Kuwait)'],
            ['code' => '+968', 'iso' => 'OM', 'label' => '🇴🇲 +968 (Oman)'],
            ['code' => '+973', 'iso' => 'BH', 'label' => '🇧🇭 +973 (Bahrain)'],
            ['code' => '+86',  'iso' => 'CN', 'label' => '🇨🇳 +86 (China)'],
            ['code' => '+852', 'iso' => 'HK', 'label' => '🇭🇰 +852 (Hong Kong)'],
            ['code' => '+66',  'iso' => 'TH', 'label' => '🇹🇭 +66 (Thailand)'],
            ['code' => '+62',  'iso' => 'ID', 'label' => '🇮🇩 +62 (Indonesia)'],
            ['code' => '+960', 'iso' => 'MV', 'label' => '🇲🇻 +960 (Maldives)'],
            ['code' => '+27',  'iso' => 'ZA', 'label' => '🇿🇦 +27 (South Africa)'],
        ];
    }
}

if (!function_exists('ezymart_split_phone')) {
    /**
     * Split an existing phone string like "+94 771234567" into ['code' => '+94', 'number' => '771234567'].
     */
    function ezymart_split_phone(?string $fullPhone, string $defaultCode = '+94'): array
    {
        $raw = trim((string)$fullPhone);
        if ($raw === '') {
            return ['code' => $defaultCode, 'number' => ''];
        }

        if (str_starts_with($raw, '+')) {
            $codes = array_column(ezymart_phone_country_codes(), 'code');
            // Longest prefix match first (e.g. +971 before +9, +1)
            usort($codes, static fn(string $a, string $b): int => strlen($b) <=> strlen($a));
            $compact = preg_replace('/\s+/', '', $raw);
            foreach ($codes as $code) {
                if (str_starts_with($compact, $code)) {
                    return [
                        'code' => $code,
                        'number' => trim(substr($compact, strlen($code))),
                    ];
                }
            }
        }

        return ['code' => $defaultCode, 'number' => $raw];
    }
}

if (!function_exists('ezymart_combine_phone')) {
    /**
     * Combine selected country code and raw phone number cleanly.
     */
    function ezymart_combine_phone(?string $countryCode, ?string $rawNumber): string
    {
        $number = trim((string)$rawNumber);
        if ($number === '') {
            return '';
        }

        // If user pasted a full "+..." number explicitly, normalize whitespace and keep it
        if (str_starts_with($number, '+')) {
            return preg_replace('/\s+/', ' ', $number);
        }

        $code = trim((string)$countryCode);
        if ($code === '' || !preg_match('/^\+\d{1,4}$/', $code)) {
            $code = '+94';
        }

        // Strip spaces, dashes, parentheses; drop single leading national '0'
        $digits = preg_replace('/[^\d]+/', '', $number);
        if ($digits === '') {
            return '';
        }

        $codeDigits = substr($code, 1);
        if (str_starts_with($digits, $codeDigits) && strlen($digits) > strlen($codeDigits) + 6) {
            $digits = substr($digits, strlen($codeDigits));
        } elseif (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return $code . ' ' . $digits;
    }
}

if (!function_exists('ezymart_render_country_code_options')) {
    function ezymart_render_country_code_options(string $selectedCode = '+94'): string
    {
        $selectedCode = trim($selectedCode) ?: '+94';
        $html = '';
        foreach (ezymart_phone_country_codes() as $row) {
            $sel = ($row['code'] === $selectedCode) ? ' selected' : '';
            $html .= '<option value="' . htmlspecialchars($row['code'], ENT_QUOTES, 'UTF-8') . '"'
                   . ' data-iso="' . htmlspecialchars($row['iso'], ENT_QUOTES, 'UTF-8') . '"' . $sel . '>'
                   . htmlspecialchars($row['label'], ENT_QUOTES, 'UTF-8')
                   . '</option>';
        }
        return $html;
    }
}
