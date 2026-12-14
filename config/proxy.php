<?php

use Symfony\Component\HttpFoundation\IpUtils;

$proxies = array_map('trim', explode(',', (string) env('TRUSTED_PROXY_IPS', '')));

return [
    'trusted_ips' => array_values(array_filter(
        $proxies,
        static function (string $proxy): bool {
            [$ip, $prefix] = array_pad(explode('/', $proxy, 2), 2, null);
            if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
                return false;
            }

            return $prefix === null || (
                ctype_digit($prefix)
                && (int) $prefix > 0
                && IpUtils::checkIp($ip, $proxy)
            );
        },
    )),
];
