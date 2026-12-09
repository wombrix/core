<?php

declare(strict_types=1);

namespace WomBrix;

use Symfony\Component\HttpFoundation\Session\SessionInterface;

final readonly class WorkspaceFrames
{
    public function __construct(private EmbeddedTargets $targets)
    {
    }

    public function describe(string $id, array $config, array $grants): array
    {
        $url = $config['url'];
        $origin = EmbeddedTargets::origin($url);
        $status = match (true) {
            $url === '' => 'empty',
            !$this->targets->allows($url) => 'blocked',
            ($grants[$origin] ?? false) === true => 'allowed',
            default => 'pending',
        };
        $description = ['origin' => $origin, 'frameStatus' => $status];
        if ($status === 'allowed') {
            $description['frameUrl'] = self::url($id);
        } elseif ($status === 'blocked' && ($grants[$origin] ?? false) === true) {
            $description['frameApproved'] = true;
        }
        return $description;
    }

    public function prepare(array &$tabs, array $previous, array &$grants): ?string
    {
        $old = [];
        foreach ($previous as $tab) {
            foreach ($tab['brix'] as $brix) {
                if ($brix['type'] === 'embedded-application') {
                    $old[$brix['id']] = $brix['config']['url'];
                }
            }
        }
        $retained = [];
        foreach ($tabs as &$tab) {
            foreach ($tab['brix'] as &$brix) {
                if ($brix['type'] !== 'embedded-application') {
                    continue;
                }
                $config = $brix['config'];
                $url = $config['url'];
                $priorUrl = $old[$brix['id']] ?? '';
                $origin = EmbeddedTargets::origin($url);
                if ($origin !== null) {
                    $retained[$origin] = true;
                }
                if ($url !== '' && $url !== $priorUrl) {
                    if ($origin === null) {
                        return 'invalid_workspace';
                    }
                    if (!$this->targets->allows($url)) {
                        return 'iframe_blocked';
                    }
                    if ($origin !== EmbeddedTargets::origin($priorUrl)) {
                        $grants[$origin] = true;
                    }
                }
                $brix['config'] = ['title' => $config['title'], 'url' => $url];
            }
            unset($brix);
        }
        unset($tab);
        $grants = array_intersect_key($grants, $retained);
        return null;
    }

    public function find(array $tabs, string $id): ?array
    {
        foreach ($tabs as $tab) {
            foreach ($tab['brix'] as $brix) {
                if ($brix['id'] === $id && $brix['type'] === 'embedded-application') {
                    return $brix['config'];
                }
            }
        }
        return null;
    }

    public function issueOnce(SessionInterface $session, string $id, string $origin): string
    {
        $token = bin2hex(random_bytes(32));
        $tokens = array_slice($session->get('frame-once', []), -31, null, true);
        $tokens[$token] = [$session->get('account'), $session->get('csrf'), $id, $origin];
        $session->set('frame-once', $tokens);
        return self::url($id).'&once='.$token;
    }

    public function hasOnce(SessionInterface $session, string $token, string $id, string $origin): bool
    {
        return ($session->get('frame-once', [])[$token] ?? null) === [$session->get('account'), $session->get('csrf'), $id, $origin];
    }

    private static function url(string $id): string
    {
        return '/api/frame?id='.rawurlencode($id);
    }
}
