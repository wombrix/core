<?php

declare(strict_types=1);

namespace WomBrix;

final class EmbeddedTargets
{
    private array $originsByUrl = [];

    public function __construct(array $urls)
    {
        foreach ($urls as $url) {
            if (!filter_var($url, FILTER_VALIDATE_URL)) {
                continue;
            }

            $parts = parse_url($url);
            if ($parts['scheme'] !== 'https' || isset($parts['user']) || isset($parts['pass'])) {
                continue;
            }

            $this->originsByUrl[$url] = 'https://'.$parts['host']
                .(isset($parts['port']) ? ':'.$parts['port'] : '');
        }
    }

    public function allows(string $url): bool
    {
        return $url === '' || isset($this->originsByUrl[$url]);
    }

    public function framePolicy(): string
    {
        $origins = array_unique($this->originsByUrl);
        return "frame-ancestors 'none'; frame-src ".($origins === [] ? "'none'" : implode(' ', $origins));
    }
}
