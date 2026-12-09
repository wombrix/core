<?php

declare(strict_types=1);

namespace WomBrix;

use DomainException;
use JsonException;
use RuntimeException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

final readonly class WorkspaceEndpoint
{
    public function __construct(private EmbeddedTargets $frames = new EmbeddedTargets([]), private ApiTables $tables = new ApiTables([]))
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

    public function handle(Request $request, WorkspaceStore $store): JsonResponse
    {
        try {
            if ($request->isMethod('GET')) {
                $workspace = $store->load();
                foreach ($workspace['tabs'] as &$tab) {
                    foreach ($tab['brix'] as &$brix) {
                        if (array_key_exists('appearance', $brix) && !BrixAppearance::isValid($brix['appearance'])) {
                            unset($brix['appearance']);
                        }
                        if ($brix['type'] === 'embedded-application' && !$this->frames->allows($brix['config']['url'])) {
                            $brix['config']['url'] = '';
                            $brix['config']['revoked'] = true;
                        }
                    }
                    unset($brix);
                }
                unset($tab);

                return new JsonResponse($workspace);
            }

            $workspace = json_decode($request->getContent(), true);
            if (!$this->isValid($workspace)) {
                return new JsonResponse(['error' => 'invalid_workspace'], 422);
            }

            $saved = $store->save($workspace['revision'], $workspace['tabs'], $workspace['settings'] ?? null);
            return $saved === null
                ? new JsonResponse(['error' => 'revision_conflict'], 409)
                : new JsonResponse($saved);
        } catch (DomainException) {
            return new JsonResponse(['error' => 'populated_tab'], 422);
        } catch (RuntimeException | JsonException) {
            return new JsonResponse(['error' => 'storage_unavailable'], 503);
        }
    }

    private function isValid(mixed $workspace): bool
    {
        if (!WorkspaceDocument::hasValidStructure($workspace)) {
            return false;
        }

        $ids = [];
        foreach ($workspace['tabs'] as $tab) {
            if (!$this->hasValidBrix($tab['brix'], $ids)) {
                return false;
            }
        }

        return true;
    }

    private function hasValidBrix(array $items, array &$ids): bool
    {
        foreach ($items as $brix) {
            if (!is_string($brix['id'] ?? null) || $brix['id'] === '' || isset($ids[$brix['id']])
                || !WorkspaceDocument::isValidGridSpan($brix['width'] ?? 1)
                || !in_array($brix['height'] ?? 1, [1, 2], true)) {
                return false;
            }
            if (array_key_exists('appearance', $brix) && !BrixAppearance::isValid($brix['appearance'])) {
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
                    || !is_string($link['icon'] ?? null) || strlen($link['icon']) > 64
                    || !in_array(parse_url($link['url'], PHP_URL_SCHEME), ['http', 'https'], true)
                    || !filter_var($link['url'], FILTER_VALIDATE_URL)) {
                    return false;
                }
            }
        }
        return true;
    }
}
