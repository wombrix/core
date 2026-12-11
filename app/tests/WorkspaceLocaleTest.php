<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use WomBrix\AccountStorage;
use WomBrix\Core;
use WomBrix\DesktopAccess;
use WomBrix\LocalAccounts;
use WomBrix\UiLanguage;
use WomBrix\WorkspaceEndpoint;

final class WorkspaceLocaleTest extends TestCase
{
    private string $directory;
    private Session $session;
    private Core $core;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/wombrix-locale-'.bin2hex(random_bytes(6));
        mkdir($this->directory.'/workspace', 0700, true);
        mkdir($this->directory.'/accounts/ella', 0700, true);
        $this->startBrowser();
    }

    private function startBrowser(): void
    {
        $this->session = new Session(new MockArraySessionStorage());
        $accounts = new LocalAccounts(password_hash('password', PASSWORD_DEFAULT), [
            'ella' => password_hash('other', PASSWORD_DEFAULT),
        ]);
        $this->core = new Core('1', '<!doctype html><html lang="de"><body></body></html>', new DesktopAccess(
            $this->session,
            $accounts,
            new AccountStorage($this->directory),
            new WorkspaceEndpoint(),
        ));
    }

    protected function tearDown(): void
    {
        foreach (new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        ) as $entry) {
            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }
        rmdir($this->directory);
    }

    private function request(string $path, string $method = 'GET', array $params = [], string $body = ''): Response
    {
        return $this->core->handle(Request::create('https://localhost'.$path, $method, $params, server: [
            'HTTP_X_CSRF_TOKEN' => $this->session->get('csrf', ''),
        ], content: $body));
    }

    private function login(string $username, string $password): void
    {
        $this->request('/login');
        $response = $this->request('/login', 'POST', [
            'username' => $username,
            'password' => $password,
            'csrf' => $this->session->get('csrf'),
        ]);
        self::assertSame(303, $response->getStatusCode());
    }

    private function settings(array $overrides): Response
    {
        $workspace = json_decode($this->request('/api/workspace')->getContent(), true, flags: JSON_THROW_ON_ERROR);
        $workspace['settings'] = $overrides;
        return $this->request('/api/workspace', 'PUT', body: json_encode($workspace, JSON_THROW_ON_ERROR));
    }

    public function testLanguageFollowsTheAuthenticatedAccountAndPreservesPersonalContent(): void
    {
        $this->login('operator', 'password');
        self::assertStringContainsString('<html lang="de" dir="ltr">', $this->request('/')->getContent());
        $saved = $this->settings(['locale' => 'en', 'title' => 'Mein persönliches Dashboard']);
        self::assertSame(200, $saved->getStatusCode());
        $desktop = $this->request('/');
        self::assertStringContainsString('<html lang="en" dir="ltr">', $desktop->getContent());
        self::assertStringContainsString('aria-label="Log out" title="Log out"', $desktop->getContent());
        self::assertSame('en', $desktop->headers->get('Content-Language'));
        $workspace = json_decode($this->request('/api/workspace')->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(['locale' => 'en', 'title' => 'Mein persönliches Dashboard'], $workspace['settings']);
        $this->settings(['title' => 'Geänderter Titel']);
        $workspace = json_decode($this->request('/api/workspace')->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(['title' => 'Geänderter Titel', 'locale' => 'en'], $workspace['settings']);

        foreach (['fr', null, ['en']] as $invalid) {
            self::assertSame(422, $this->settings(['locale' => $invalid])->getStatusCode());
        }

        self::assertSame('/login', $this->request('/logout', 'POST', ['csrf' => $this->session->get('csrf')])->headers->get('Location'));
        self::assertSame('de', $this->request('/login')->headers->get('Content-Language'));
        $this->login('ella', 'other');
        self::assertStringContainsString('<html lang="de" dir="ltr">', $this->request('/?lang=en')->getContent());
        self::assertStringContainsString('aria-label="Abmelden"', $this->request('/')->getContent());
        self::assertArrayNotHasKey('settings', json_decode($this->request('/api/workspace')->getContent(), true, flags: JSON_THROW_ON_ERROR));

        $this->request('/logout', 'POST', ['csrf' => $this->session->get('csrf')]);
        $this->login('operator', 'password');
        self::assertStringContainsString('<html lang="en" dir="ltr">', $this->request('/')->getContent());
        $notFound = $this->request('/missing');
        self::assertSame('This page was not found.', $notFound->getContent());
        self::assertSame('en', $notFound->headers->get('Content-Language'));
        $method = $this->request('/logout');
        self::assertSame('This action is unavailable on this page.', $method->getContent());
        self::assertSame('POST', $method->headers->get('Allow'));
        $csrf = $this->request('/logout', 'POST');
        self::assertSame('Your session is invalid. Reload the page.', $csrf->getContent());
        $this->settings(['locale' => 'de']);
        self::assertStringContainsString('<html lang="de" dir="ltr">', $this->request('/')->getContent());
        foreach (['{invalid', '{}'] as $invalidWorkspace) {
            file_put_contents($this->directory.'/workspace/state.json', $invalidWorkspace);
            self::assertSame('de', $this->request('/?lang=en')->headers->get('Content-Language'));
        }
    }

    public function testDesignFollowsTheAccountAcrossBrowserSessions(): void
    {
        $this->login('operator', 'password');
        self::assertSame(200, $this->settings(['design' => 'compact'])->getStatusCode());

        $this->startBrowser();
        $this->login('ella', 'other');
        self::assertArrayNotHasKey('settings', json_decode($this->request('/api/workspace')->getContent(), true));
        self::assertSame(200, $this->settings(['design' => 'wombrix'])->getStatusCode());

        $this->startBrowser();
        $this->login('operator', 'password');
        self::assertSame('compact', json_decode($this->request('/api/workspace')->getContent(), true)['settings']['design']);
        self::assertSame(422, $this->settings(['design' => ['compact']])->getStatusCode());
        self::assertSame(['title' => 'Mein Workspace', 'design' => 'compact'],
            json_decode($this->settings(['title' => 'Mein Workspace'])->getContent(), true)['settings']);
        self::assertSame(200, $this->settings(['design' => 'retired-design'])->getStatusCode());
    }

    public function testPublicEnglishLoginAndErrorsAreExplicitAndIndependentOfTheAccount(): void
    {
        $form = $this->request('/login?lang=en');
        self::assertSame('en', $form->headers->get('Content-Language'));
        self::assertStringContainsString('<html lang="en" dir="ltr">', $form->getContent());
        self::assertStringContainsString('action="/login?lang=en" novalidate', $form->getContent());
        self::assertStringContainsString('<label>Username ', $form->getContent());
        self::assertStringContainsString('<label>Password ', $form->getContent());
        self::assertStringContainsString('<button>Sign in</button>', $form->getContent());
        $invalid = $this->request('/login?lang=en', 'POST', ['csrf' => $this->session->get('csrf'), 'password' => 'wrong']);
        self::assertSame(401, $invalid->getStatusCode());
        self::assertStringContainsString('<p>Sign-in failed.</p>', $invalid->getContent());
        self::assertSame('de', $this->request('/login?lang[]=en')->headers->get('Content-Language'));
    }
    public function testServerCatalogsCoverIdenticalKeysAndEveryMessageUsedByTheServer(): void
    {
        $class = new ReflectionClass(UiLanguage::class);
        $catalogs = $class->getConstant('MESSAGES');
        self::assertSame(array_keys(UiLanguage::names()), array_keys($catalogs));
        self::assertSame(array_keys($catalogs['de']), array_keys($catalogs['en']));

        $server = file_get_contents(__DIR__.'/../src/DesktopAccess.php').file_get_contents(__DIR__.'/../src/Core.php');
        preg_match_all("/'((?:auth|error)\\.[a-z_]+)'/", $server, $matches);
        self::assertEqualsCanonicalizing(array_keys($catalogs['en']), array_unique($matches[1]));
        foreach ($catalogs as $locale => $messages) {
            foreach ($messages as $key => $translation) {
                self::assertNotSame('', $translation);
                self::assertSame($translation, UiLanguage::text($locale, $key));
            }
        }
    }

}
