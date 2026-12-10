<?php

declare(strict_types=1);

namespace WomBrix;

use JsonException;
use RuntimeException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

final readonly class DesktopAccess
{
    public function __construct(
        private SessionInterface $session,
        private LocalAccounts $accounts,
        private AccountStorage $storage,
        private WorkspaceEndpoint $workspace,
    ) {
    }

    public function handle(Request $request, string $route, string $desktop): Response
    {
        $response = $this->respond($request, $route, $desktop);
        $response->headers->set('Cache-Control', 'no-store');
        if (!$response->headers->has('Content-Security-Policy')) {
            $response->headers->set('Content-Security-Policy', "frame-ancestors 'none'; frame-src 'self'");
        }
        return $response;
    }

    public function routingError(Request $request, string $message, int $status, array $headers = []): Response
    {
        $language = $this->accountLanguage($this->currentAccount(), $this->requestedLanguage($request));
        return $this->error($language, $message, $status, $headers);
    }

    private function requestedLanguage(Request $request): string
    {
        return UiLanguage::normalize($request->query->all()['lang'] ?? null);
    }

    private function accountLanguage(?string $account, string $fallback): string
    {
        if ($account === null) {
            return $fallback;
        }
        try {
            $workspace = $this->workspaceStore($account)->load();
            return UiLanguage::normalize($workspace['settings']['locale'] ?? null);
        } catch (RuntimeException | JsonException) {
            return UiLanguage::normalize(null);
        }
    }

    private function workspaceStore(string $account): WorkspaceStore
    {
        return new WorkspaceStore($this->storage->directory($account).'/state.json');
    }

    private function error(string $language, string $message, int $status, array $headers = []): Response
    {
        return new Response(UiLanguage::text($language, $message), $status, [
            'Content-Language' => $language,
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ] + $headers);
    }

    private function respond(Request $request, string $route, string $desktop): Response
    {
        $language = $this->requestedLanguage($request);
        if (!$request->isSecure()) {
            return $this->error($language, 'error.https_required', 403);
        }

        if (!$this->accounts->contains(LocalAccounts::OPERATOR)) {
            return $this->error($language, 'error.desktop_not_configured', 503);
        }

        if (in_array($route, ['workspace', 'workspace-export', 'workspace-import', 'table', 'frame', 'frame-consent'], true)) {
            $account = $this->currentAccount();
            if ($account === null) {
                return $this->error($language, 'error.sign_in_required', 401);
            }
            if (!$request->isMethodSafe() && !hash_equals($this->session->get('csrf'), (string) $request->headers->get('X-CSRF-Token'))) {
                return $this->error($this->accountLanguage($account, $language), 'error.csrf', 403);
            }
            $store = $this->workspaceStore($account);
            return match ($route) {
                'workspace-export' => $this->workspace->exportWorkspace($store),
                'workspace-import' => $this->workspace->importWorkspace($request, $store),
                'table' => $this->workspace->table($request),
                'frame' => $this->workspace->frame($request, $store, $this->session),
                'frame-consent' => $this->workspace->frameConsent($request, $store, $this->session),
                default => $this->workspace->handle($request, $store),
            };
        }

        if ($request->isMethod('POST')) {
            return $this->submit($request, $route, $language);
        }

        if ($route === 'login') {
            if (!$this->session->has('csrf')) {
                $this->renewToken();
            }
            return $this->loginForm(200, $language);
        }

        $account = $this->currentAccount();
        if ($account === null) {
            return new RedirectResponse('/login', 303);
        }

        $language = $this->accountLanguage($account, $language);
        $label = UiLanguage::html($language, 'auth.logout');
        $logout = '<form method="post" action="/logout">'.$this->tokenField().'<button type="submit" class="icon-button" aria-label="'.$label.'" title="'.$label.'">'
            .'<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M11 4H5v16h6m-2-8h12m-5-5 5 5-5 5"/></svg>'
            .'</button></form>';
        $desktop = str_replace('<html lang="de">', '<html '.UiLanguage::attributes($language).'>', $desktop);
        return new Response(str_replace('</body>', $logout.'</body>', $desktop), headers: ['Content-Language' => $language]);
    }

    private function submit(Request $request, string $route, string $language): Response
    {
        $token = $this->session->get('csrf', '');
        $data = $request->request->all();
        $submitted = $data['csrf'] ?? null;
        if ($token === '' || !is_string($submitted) || !hash_equals($token, $submitted)) {
            $language = $route === 'logout' ? $this->accountLanguage($this->currentAccount(), $language) : $language;
            return $this->error($language, 'error.csrf', 403);
        }

        if ($route === 'logout') {
            $this->session->invalidate();
            return new RedirectResponse('/login', 303);
        }

        $account = $this->accounts->authenticate($data['username'] ?? '', $data['password'] ?? null);
        if ($account === null) {
            return $this->loginForm(401, $language);
        }

        $this->session->migrate(true);
        $this->session->set('account', $account);
        $this->session->set('account_credentials', $this->accounts->fingerprint($account));
        $this->renewToken();
        return new RedirectResponse('/', 303);
    }

    private function currentAccount(): ?string
    {
        $account = $this->session->get('account');
        if (!is_string($account)) {
            return null;
        }

        $fingerprint = $this->accounts->fingerprint($account);
        return $fingerprint !== null && $fingerprint === $this->session->get('account_credentials')
            ? $account
            : null;
    }

    private function loginForm(int $status, string $language): Response
    {
        $message = $status === 401 ? '<p>'.UiLanguage::html($language, 'auth.sign_in_failed').'</p>' : '';
        $action = $this->loginPath($language);
        $links = [];
        foreach (UiLanguage::names() as $locale => $name) {
            $links[] = '<a href="'.$this->loginPath($locale).'" lang="'.$locale.'">'.$name.'</a>';
        }
        return new Response('<!doctype html><html '.UiLanguage::attributes($language).'><meta charset="utf-8"><title>WomBrix</title>'
            .'<nav aria-label="'.UiLanguage::html($language, 'auth.language').'">'.implode(' ', $links).'</nav>'
            .'<main><h1>WomBrix</h1>'.$message.'<form method="post" action="'.$action.'" novalidate>'.$this->tokenField()
            .'<label>'.UiLanguage::html($language, 'auth.username').' <input name="username" value="operator" autocomplete="username"></label>'
            .'<label>'.UiLanguage::html($language, 'auth.password').' <input type="password" name="password" required autocomplete="current-password"></label>'
            .'<button>'.UiLanguage::html($language, 'auth.sign_in').'</button></form></main></html>', $status, ['Content-Language' => $language]);
    }

    private function loginPath(string $locale): string
    {
        return $locale === 'de' ? '/login' : '/login?lang='.$locale;
    }

    private function tokenField(): string
    {
        return '<input type="hidden" name="csrf" value="'.$this->session->get('csrf').'">';
    }

    private function renewToken(): void
    {
        $this->session->set('csrf', bin2hex(random_bytes(32)));
    }
}
