<?php

declare(strict_types=1);

namespace WomBrix;

use JsonException;
use RuntimeException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

final readonly class WorkspaceEndpoint
{
    public function __construct(private WorkspaceStore $store, private EmbeddedTargets $frames = new EmbeddedTargets([]), private ApiTables $tables = new ApiTables([]))
    {
    }

    public function framePolicy(): string
    {
        return $this->frames->framePolicy();
    }

    public function table(Request $request): JsonResponse
    {
        return $this->tables->handle($request);
    }

    public function handle(Request $request): JsonResponse
    {
        try {
            if ($request->isMethod('GET')) {
                $workspace = $this->store->load();
                foreach ($workspace['brix'] as &$brix) {
                    if ($brix['type'] === 'embedded-application' && !$this->frames->allows($brix['config']['url'])) {
                        $brix['config']['url'] = '';
                        $brix['config']['revoked'] = true;
                    }
                }
                return new JsonResponse($workspace);
            }

            $workspace = json_decode($request->getContent(), true);
            if (!$this->isValid($workspace)) {
                return new JsonResponse(['error' => 'invalid_workspace'], 422);
            }

            $saved = $this->store->save($workspace['revision'], $workspace['brix']);
            return $saved === null
                ? new JsonResponse(['error' => 'revision_conflict'], 409)
                : new JsonResponse($saved);
        } catch (RuntimeException | JsonException) {
            return new JsonResponse(['error' => 'storage_unavailable'], 503);
        }
    }

    private function isValid(mixed $workspace): bool
    {
        if (!is_int($workspace['revision'] ?? null) || !is_array($workspace['brix'] ?? null)
            || !array_is_list($workspace['brix'])) {
            return false;
        }

        $ids = [];
        foreach ($workspace['brix'] as $brix) {
            if (!is_string($brix['id'] ?? null) || $brix['id'] === '' || isset($ids[$brix['id']])
                || !in_array($brix['width'] ?? 1, [1, 2], true)
                || !in_array($brix['height'] ?? 1, [1, 2], true)) {
                return false;
            }
            $ids[$brix['id']] = true;
            $config = $brix['config'] ?? null;
            if (!is_string($config['title'] ?? null)) {
                return false;
            }
            if (($brix['type'] ?? null) === 'embedded-application') {
                if (!is_string($config['url'] ?? null) || !$this->frames->allows($config['url'])) {
                    return false;
                }
                continue;
            }
            if (($brix['type'] ?? null) === 'api-table') {
                if (!is_string($config['source'] ?? null)) {
                    return false;
                }
                continue;
            }
            if (($brix['type'] ?? null) === 'markdown') {
                if (!is_string($config['content'] ?? null)) {
                    return false;
                }
                continue;
            }
            if (($brix['type'] ?? null) !== 'link-collection'
                || !is_array($config['links'] ?? null) || !array_is_list($config['links'])) {
                return false;
            }
            foreach ($config['links'] as $link) {
                if (!is_string($link['url'] ?? null) || !is_string($link['title'] ?? null)
                    || !in_array($link['icon'] ?? null, ['', '🔗', '📁', '⭐'], true)
                    || !in_array(parse_url($link['url'], PHP_URL_SCHEME), ['http', 'https'], true)
                    || !filter_var($link['url'], FILTER_VALIDATE_URL)) {
                    return false;
                }
            }
        }
        return true;
    }
}
