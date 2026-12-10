<?php

declare(strict_types=1);

namespace WomBrix;

use DomainException;
use InvalidArgumentException;
use JsonException;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

final readonly class WorkspaceEndpoint
{
    private WorkspaceFrames $frames;

    public function __construct(EmbeddedTargets $targets = new EmbeddedTargets(mode: 'self-service'), private ApiTables $tables = new ApiTables([]))
    {
        $this->frames = new WorkspaceFrames($targets);
    }

    public function table(Request $request): JsonResponse
    {
        return $this->tables->handle($request);
    }

    public function handle(Request $request, WorkspaceStore $store): JsonResponse
    {
        try {
            if ($request->isMethod('GET')) {
                return new JsonResponse($this->project($store->load()));
            }

            $workspace = json_decode($request->getContent(), true);
            if (!$this->isValid($workspace)) {
                return new JsonResponse(['error' => 'invalid_workspace'], 422);
            }

            $previous = $store->load();
            $previousGrants = $previous['frameGrants'] ?? [];
            $grants = $previousGrants;
            $error = $this->frames->prepare($workspace['tabs'], $previous['tabs'], $grants);
            if ($error !== null) {
                return new JsonResponse(['error' => $error], 422);
            }
            return $this->save($store, $workspace, $grants === $previousGrants ? null : $grants);
        } catch (DomainException) {
            return new JsonResponse(['error' => 'populated_tab'], 422);
        } catch (RuntimeException | JsonException) {
            return new JsonResponse(['error' => 'storage_unavailable'], 503);
        }
    }

    public function exportWorkspace(WorkspaceStore $store): Response
    {
        try {
            $archive = WorkspaceArchive::export($store->load());
            return (new BinaryFileResponse($archive, headers: ['Content-Type' => 'application/zip'], public: false))
                ->setContentDisposition('attachment', 'workspace.zip')
                ->deleteFileAfterSend();
        } catch (InvalidArgumentException) {
            return new JsonResponse(['error' => 'invalid_archive'], 422);
        } catch (RuntimeException | JsonException) {
            return new JsonResponse(['error' => 'storage_unavailable'], 503);
        }
    }

    public function importWorkspace(Request $request, WorkspaceStore $store): JsonResponse
    {
        $file = $request->files->get('archive');
        $revision = filter_var($request->request->all()['revision'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if (!$file instanceof UploadedFile || !$file->isValid()
            || $file->getSize() > WorkspaceArchive::MAX_ARCHIVE_BYTES || $revision === false) {
            return new JsonResponse(['error' => 'invalid_archive'], 422);
        }

        try {
            $workspace = WorkspaceArchive::import($file->getPathname());
            $workspace['revision'] = $revision;
            if (!$this->isValid($workspace)) {
                return new JsonResponse(['error' => 'invalid_archive'], 422);
            }

            foreach ($workspace['tabs'] as &$tab) {
                foreach ($tab['brix'] as &$brix) {
                    if ($brix['type'] === 'embedded-application') {
                        $url = $brix['config']['url'];
                        $brix['config'] = ['title' => $brix['config']['title'], 'url' => $url];
                    }
                    $brix['id'] = bin2hex(random_bytes(16));
                }
                unset($brix);
            }
            unset($tab);

            $saved = $store->replaceDocument($revision, $workspace);
            return $saved === null
                ? new JsonResponse(['error' => 'revision_conflict'], 409)
                : new JsonResponse($this->project($saved));
        } catch (InvalidArgumentException) {
            return new JsonResponse(['error' => 'invalid_archive'], 422);
        } catch (RuntimeException | JsonException) {
            return new JsonResponse(['error' => 'storage_unavailable'], 503);
        }
    }

    public function frameConsent(Request $request, WorkspaceStore $store, SessionInterface $session): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $id = $data['id'] ?? null;
        $origin = $data['origin'] ?? null;
        $action = $data['action'] ?? null;
        if (!is_string($id) || !is_string($origin) || !in_array($action, ['once', 'always', 'revoke'], true)) {
            return new JsonResponse(['error' => 'invalid_choice'], 422);
        }

        try {
            $workspace = $store->load();
            $config = $this->frames->find($workspace['tabs'], $id);
            if ($config === null) {
                return new JsonResponse(['error' => 'brix_not_found'], 404);
            }
            $grants = $workspace['frameGrants'] ?? [];
            $description = $this->frames->describe($id, $config, $grants);
            if ($origin !== $description['origin']) {
                return new JsonResponse(['error' => 'origin_changed'], 409);
            }
            if ($description['frameStatus'] === 'blocked' && $action !== 'revoke') {
                return new JsonResponse(['error' => 'iframe_blocked'], 403);
            }
            if ($action === 'once') {
                return new JsonResponse(['frameUrl' => $this->frames->issueOnce($session, $id, $origin)]);
            }

            if ($action === 'revoke') {
                unset($grants[$origin]);
            } else {
                $grants[$origin] = true;
            }
            return $this->save($store, $workspace, $grants);
        } catch (RuntimeException | JsonException) {
            return new JsonResponse(['error' => 'storage_unavailable'], 503);
        }
    }

    public function frame(Request $request, WorkspaceStore $store, SessionInterface $session): Response
    {
        if ($request->headers->get('Sec-Fetch-Site') !== 'same-origin'
            || $request->headers->get('Sec-Fetch-Dest') !== 'iframe') {
            return new Response('', 403);
        }
        $query = $request->query->all();
        $id = $query['id'] ?? null;
        if (!is_string($id)) {
            return new Response('', 404);
        }

        try {
            $workspace = $store->load();
            $config = $this->frames->find($workspace['tabs'], $id);
            if ($config === null) {
                return new Response('', 404);
            }
            $description = $this->frames->describe($id, $config, $workspace['frameGrants'] ?? []);
            $token = $query['once'] ?? null;
            $origin = $description['origin'];
            if ($description['frameStatus'] !== 'allowed' && (
                $description['frameStatus'] !== 'pending'
                || !is_string($token)
                || !$this->frames->hasOnce($session, $token, $id, $origin)
            )) {
                return new Response('', 403);
            }
            $url = htmlspecialchars($config['url'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $title = htmlspecialchars($config['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $language = UiLanguage::normalize($workspace['settings']['locale'] ?? null);
            return new Response(
                '<!doctype html><html '.UiLanguage::attributes($language).'><meta charset="utf-8"><title>'.$title.'</title>'
                .'<style>html,body{height:100%;margin:0}iframe{display:block;width:100%;height:100%;border:0}</style>'
                .'<iframe src="'.$url.'" title="'.$title.'" sandbox="allow-forms allow-scripts" referrerpolicy="no-referrer"></iframe>',
                200,
                [
                    'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'; frame-src ".$origin."; style-src 'unsafe-inline'",
                    'Referrer-Policy' => 'no-referrer',
                    'Content-Language' => $language,
                ],
            );
        } catch (RuntimeException | JsonException) {
            return new Response('', 503);
        }
    }

    private function save(WorkspaceStore $store, array $workspace, ?array $grants): JsonResponse
    {
        $saved = $store->save($workspace['revision'], $workspace['tabs'], $workspace['settings'] ?? null, $grants);
        return $saved === null
            ? new JsonResponse(['error' => 'revision_conflict'], 409)
            : new JsonResponse($this->project($saved));
    }

    private function project(array $workspace): array
    {
        foreach ($workspace['tabs'] as &$tab) {
            foreach ($tab['brix'] as &$brix) {
                if (array_key_exists('appearance', $brix) && !BrixAppearance::isValid($brix['appearance'])) {
                    unset($brix['appearance']);
                }
                if ($brix['type'] === 'embedded-application') {
                    $config = $brix['config'];
                    $brix['config'] = ['title' => $config['title'], 'url' => $config['url']]
                        + $this->frames->describe($brix['id'], $config, $workspace['frameGrants'] ?? []);
                }
            }
            unset($brix);
        }
        unset($tab);

        unset($workspace['frameGrants']);
        return $workspace;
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
                || (array_key_exists('rowSpan', $brix) && !WorkspaceDocument::isValidGridSpan($brix['rowSpan']))
                || (array_key_exists('collapsedByDefault', $brix) && !is_bool($brix['collapsedByDefault']))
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
                if (!is_string($config['url'] ?? null)) {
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
