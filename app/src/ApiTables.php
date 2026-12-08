<?php

declare(strict_types=1);

namespace WomBrix;

use Closure;
use stdClass;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

final readonly class ApiTables
{
    private const MAX_ROWS = 100;
    private const MAX_COLUMNS = 20;

    private array $sources;

    public function __construct(array $configured, private Closure|PinnedHttpClient $fetch = new PinnedHttpClient())
    {
        $sources = [];
        foreach ($configured as $id => $source) {
            $url = $source['url'] ?? null;
            $ip = $source['ip'] ?? null;
            if (!is_string($id) || !is_string($url) || !filter_var($url, FILTER_VALIDATE_URL)
                || !is_string($ip) || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                continue;
            }

            $parts = parse_url($url);
            $segments = explode('.', $ip);
            if ($parts['scheme'] !== 'https' || isset($parts['user']) || isset($parts['pass'])
                || !preg_match('/^(?:[a-zA-Z0-9-]+\.)+[a-zA-Z][a-zA-Z0-9-]*$/D', $parts['host'])
                || in_array($segments[0], ['0', '127'], true)
                || str_starts_with($ip, '169.254.') || (int) $segments[0] >= 224) {
                continue;
            }
            $sources[$id] = ['url' => $url, 'ip' => $ip];
        }
        $this->sources = $sources;
    }

    public function handle(Request $request): JsonResponse
    {
        $id = $request->query->all()['source'] ?? '';
        if (!is_string($id) || !isset($this->sources[$id])) {
            return new JsonResponse(['error' => 'unknown_source'], 404);
        }

        $source = $this->sources[$id];
        $body = ($this->fetch)($source['url'], $source['ip']);
        $rows = json_decode($body ?? '');
        if (!is_array($rows) || count($rows) > self::MAX_ROWS) {
            return new JsonResponse(['error' => 'invalid_source_response'], 502);
        }
        $columns = [];
        foreach ($rows as $row) {
            if (!$row instanceof stdClass) {
                return new JsonResponse(['error' => 'invalid_source_response'], 502);
            }
            foreach ($row as $key => $value) {
                $columns[$key] = true;
                if (count($columns) > self::MAX_COLUMNS) {
                    return new JsonResponse(['error' => 'invalid_source_response'], 502);
                }
                if (($value !== null && !is_scalar($value)) || (is_float($value) && !is_finite($value))) {
                    return new JsonResponse(['error' => 'invalid_source_response'], 502);
                }
            }
        }
        return new JsonResponse(['rows' => $rows]);
    }
}
