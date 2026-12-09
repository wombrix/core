<?php

declare(strict_types=1);

namespace WomBrix;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

final readonly class DesktopAccess
{
    public function __construct(private SessionInterface $session, private string $passwordHash, private WorkspaceEndpoint $workspace)
    {
    }

    public function handle(Request $request, string $route, string $desktop): Response
    {
        $response = $this->respond($request, $route, $desktop);
        $response->headers->set('Cache-Control', 'no-store');
        $response->headers->set('Content-Security-Policy', $this->workspace->framePolicy());
        return $response;
    }

    private function respond(Request $request, string $route, string $desktop): Response
    {
        if (!$request->isSecure()) {
            return new Response('HTTPS required', 403);
        }

        if ($this->passwordHash === '') {
            return new Response('Desktop access has not been configured', 503);
        }

        if ($route === 'workspace' || $route === 'table') {
            if (!$this->session->get('authenticated', false)) {
                return new Response('Authentication required', 401);
            }
            if ($request->isMethod('PUT') && !hash_equals($this->session->get('csrf'), (string) $request->headers->get('X-CSRF-Token'))) {
                return new Response('Invalid CSRF token', 403);
            }
            return $route === 'table' ? $this->workspace->table($request) : $this->workspace->handle($request);
        }

        if ($request->isMethod('POST')) {
            return $this->submit($request, $route);
        }

        if ($route === 'login') {
            if (!$this->session->has('csrf')) {
                $this->renewToken();
            }
            return $this->loginForm(200);
        }

        if (!$this->session->get('authenticated', false)) {
            return new RedirectResponse('/login', 303);
        }

        $logout = '<form method="post" action="/logout">'.$this->tokenField().'<button type="submit" class="icon-button" aria-label="Abmelden" title="Abmelden">'
            .'<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M11 4H5v16h6m-2-8h12m-5-5 5 5-5 5"/></svg>'
            .'</button></form>';
        return new Response(str_replace('</body>', $logout.'</body>', $desktop));
    }

    private function submit(Request $request, string $route): Response
    {
        $token = $this->session->get('csrf', '');
        $data = $request->request->all();
        $submitted = $data['csrf'] ?? null;
        if ($token === '' || !is_string($submitted) || !hash_equals($token, $submitted)) {
            return new Response('Invalid CSRF token', 403);
        }

        if ($route === 'logout') {
            $this->session->invalidate();
            return new RedirectResponse('/login', 303);
        }

        $password = $data['password'] ?? null;
        if (!is_string($password) || !password_verify($password, $this->passwordHash)) {
            return $this->loginForm(401);
        }

        $this->session->migrate(true);
        $this->session->set('authenticated', true);
        $this->renewToken();
        return new RedirectResponse('/', 303);
    }

    private function loginForm(int $status): Response
    {
        $message = $status === 401 ? '<p>Anmeldung fehlgeschlagen.</p>' : '';
        return new Response('<!doctype html><html lang="de"><meta charset="utf-8"><title>WomBrix</title>'
            .'<main><h1>WomBrix</h1>'.$message.'<form method="post" action="/login">'.$this->tokenField()
            .'<label>Passwort <input type="password" name="password" required autocomplete="current-password"></label>'
            .'<button>Anmelden</button></form></main></html>', $status);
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
