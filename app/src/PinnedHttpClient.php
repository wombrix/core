<?php

declare(strict_types=1);

namespace WomBrix;

final class PinnedHttpClient
{
    private const LIMIT = 262144;

    public function __construct(private readonly ?string $caFile = null)
    {
    }

    public function __invoke(string $url, string $address): ?string
    {
        $body = '';
        $parts = parse_url($url);
        $host = $parts['host'];
        $port = $parts['port'] ?? 443;
        $curl = curl_init($url);
        $options = [
            CURLOPT_RESOLVE => ["$host:$port:$address"],
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_PROXY => '',
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT_MS => 1000,
            CURLOPT_TIMEOUT_MS => 3000,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body): int {
                if (strlen($body) + strlen($chunk) > self::LIMIT) {
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ];
        if ($this->caFile !== null) {
            $options[CURLOPT_CAINFO] = $this->caFile;
        }
        curl_setopt_array($curl, $options);
        $success = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        return $success === true && $status === 200 ? $body : null;
    }
}
