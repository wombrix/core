<?php

declare(strict_types=1);

namespace WomBrix;

final class EmbeddedTargets
{
    private array $allowed = [];

    public function __construct(array $values = [], private readonly string $mode = 'legacy')
    {
        foreach ($values as $value) {
            if ($this->mode === 'legacy') {
                // Older releases compared the untrimmed URL and required a lowercase scheme.
                if (!str_starts_with($value, 'https://')) {
                    continue;
                }
            } else {
                $value = trim($value);
            }
            $origin = self::origin($value);
            if ($origin !== null && ($this->mode === 'legacy' || self::isOriginValue($value))) {
                $this->allowed[$this->mode === 'legacy' ? $value : $origin] = true;
            }
        }
    }

    public static function fromEnvironment(string|false $mode, string|false $origins, string|false $legacy): self
    {
        return match ($mode) {
            'self-service' => new self(mode: 'self-service'),
            'managed' => new self(explode(',', (string) $origins), 'managed'),
            false, '' => $legacy === false
                ? new self(mode: 'self-service')
                : new self(explode(',', $legacy)),
            default => new self(mode: 'managed'),
        };
    }

    private static function isOriginValue(string $value): bool
    {
        return strpbrk($value, '?#') === false && in_array(parse_url($value, PHP_URL_PATH), [null, '/'], true);
    }

    public static function origin(string $url): ?string
    {
        if (str_contains($url, '\\') || !filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }
        $parts = parse_url($url);
        if (strtolower($parts['scheme']) !== 'https' || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }
        $host = strtolower($parts['host']);
        if (str_starts_with($host, '[')) {
            $address = inet_pton(substr($host, 1, -1));
            $normalized = inet_ntop($address);
            if (str_contains($normalized, '.')) {
                $segments = unpack('n2', substr($address, 12));
                $normalized = substr($normalized, 0, strrpos($normalized, ':') + 1)
                    .dechex($segments[1]).':'.dechex($segments[2]);
            }
            $host = '['.$normalized.']';
        } elseif (!filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            && preg_match('/(?:^|\.)(?:[0-9]+|0x[0-9a-f]*)\.?$/D', $host)) {
            // Reject non-canonical IPv4 spellings interpreted differently by browsers.
            return null;
        }
        $port = $parts['port'] ?? 443;
        return 'https://'.$host.($port === 443 ? '' : ':'.$port);
    }

    public function allows(string $url): bool
    {
        $origin = self::origin($url);
        return $origin !== null && match ($this->mode) {
            'self-service' => true,
            'legacy' => isset($this->allowed[$url]),
            default => isset($this->allowed[$origin]),
        };
    }
}
