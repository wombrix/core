<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use WomBrix\AccountStorage;
use WomBrix\Core;
use WomBrix\DesktopAccess;
use WomBrix\LocalAccounts;
use WomBrix\WorkspaceEndpoint;

final class LocalAccountsTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/wombrix-accounts-'.bin2hex(random_bytes(6));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->directory);
    }

    public function testTheSessionSelectsTheWorkspaceForEveryReadAndWrite(): void
    {
        $accountDirectory = $this->directory.'/accounts/ella';
        mkdir($accountDirectory, 0700, true);
        mkdir($this->directory.'/workspace', 0700);
        $operatorBrix = [['id' => 'operator-notes', 'type' => 'markdown', 'width' => 2, 'height' => 2,
            'config' => ['title' => 'Operator', 'content' => 'Existing notes']]];
        $operatorPath = $this->directory.'/workspace/state.json';
        $legacy = ['revision' => 4, 'brix' => $operatorBrix];
        file_put_contents($operatorPath, json_encode($legacy, JSON_THROW_ON_ERROR));
        $operatorState = ['revision' => 4, 'tabs' => [['id' => 'workspace', 'title' => 'Workspace', 'brix' => $operatorBrix]]];
        file_put_contents($this->directory.'/password.hash', password_hash('existing password', PASSWORD_DEFAULT)."\n");
        file_put_contents($this->directory.'/accounts.json', json_encode([
            'ella' => password_hash('ella password', PASSWORD_DEFAULT),
        ], JSON_THROW_ON_ERROR));

        $operator = new Session(new MockArraySessionStorage());
        $ella = new Session(new MockArraySessionStorage());
        $operatorCore = $this->core($operator);
        $ellaCore = $this->core($ella);
        $this->login($operatorCore, $operator, ['password' => 'existing password']);
        $this->login($ellaCore, $ella, ['username' => 'ella', 'password' => 'ella password']);

        $workspace = Request::create('https://localhost/api/workspace?account=operator', server: ['HTTP_X_WOMBRIX_ACCOUNT' => 'operator']);
        self::assertSame($operatorState, $this->workspace($operatorCore, $workspace));
        $emptyTab = ['id' => 'workspace', 'title' => 'Workspace', 'brix' => []];
        self::assertSame(['revision' => 0, 'tabs' => [$emptyTab]], $this->workspace($ellaCore, $workspace));

        $brix = [['id' => 'notes', 'type' => 'markdown', 'config' => ['title' => 'Private', 'content' => 'Only Ella']]];
        $tabs = [$emptyTab, ['id' => 'private', 'title' => 'Privat', 'brix' => $brix, 'columns' => 5]];
        $ellaSettings = ['title' => 'Ellas Workspace'];
        $payload = ['revision' => 0, 'tabs' => $tabs, 'settings' => $ellaSettings, 'account' => 'operator'];
        $write = Request::create(
            'https://localhost/api/workspace?account=operator',
            'PUT',
            server: ['HTTP_X_CSRF_TOKEN' => $ella->get('csrf')],
            content: json_encode($payload, JSON_THROW_ON_ERROR),
        );
        self::assertSame(['revision' => 1, 'tabs' => $tabs, 'settings' => $ellaSettings], $this->workspace($ellaCore, $write));
        self::assertSame($operatorState, $this->workspace($operatorCore, $workspace));
        self::assertSame($legacy, json_decode(file_get_contents($operatorPath), true, flags: JSON_THROW_ON_ERROR));
        self::assertSame(['revision' => 1, 'tabs' => $tabs, 'settings' => $ellaSettings], $this->workspace($ellaCore, $workspace));
        self::assertSame(['revision' => 1, 'tabs' => $tabs, 'settings' => $ellaSettings], json_decode(file_get_contents($accountDirectory.'/state.json'), true));

        unlink($this->directory.'/accounts.json');
        self::assertSame(401, $this->core($ella)->handle($workspace)->getStatusCode());
        self::assertSame($operatorState, $this->workspace($this->core($operator), $workspace));

        file_put_contents($this->directory.'/accounts.json', json_encode([
            'ella' => password_hash('new password', PASSWORD_DEFAULT),
        ], JSON_THROW_ON_ERROR));
        $ellaCore = $this->core($ella);
        self::assertSame(401, $ellaCore->handle($workspace)->getStatusCode());
        $this->login($ellaCore, $ella, ['username' => 'ella', 'password' => 'new password']);
        self::assertSame(['revision' => 1, 'tabs' => $tabs, 'settings' => $ellaSettings], $this->workspace($ellaCore, $workspace));

        $operatorState['settings'] = ['title' => 'Betreiber'];
        $operatorWrite = Request::create(
            'https://localhost/api/workspace',
            'PUT',
            server: ['HTTP_X_CSRF_TOKEN' => $operator->get('csrf')],
            content: json_encode($operatorState, JSON_THROW_ON_ERROR),
        );
        $operatorState['revision'] = 5;
        self::assertSame($operatorState, $this->workspace($operatorCore, $operatorWrite));
        self::assertSame($operatorState, $this->workspace($operatorCore, $workspace));
        self::assertSame(['revision' => 1, 'tabs' => $tabs, 'settings' => $ellaSettings], $this->workspace($ellaCore, $workspace));
    }

    public function testOnlyConfiguredLocalIdentitiesCanAuthenticate(): void
    {
        $hash = password_hash('password', PASSWORD_DEFAULT);
        $extra = password_hash('other', PASSWORD_DEFAULT);
        $accounts = new LocalAccounts($hash, [
            'operator' => $extra,
            'ella-1' => $extra,
            '../workspace' => $extra,
            'Uppercase' => $extra,
            '123' => $extra,
            'invalid_hash' => 'plaintext',
            'invalid_type' => [$extra],
            str_repeat('a', 32) => $extra,
            str_repeat('a', 33) => $extra,
        ]);

        self::assertSame('operator', $accounts->authenticate('', 'password'));
        self::assertSame('operator', $accounts->authenticate('operator', 'password'));
        self::assertNull($accounts->authenticate('operator', 'other'));
        self::assertSame('ella-1', $accounts->authenticate('ella-1', 'other'));
        self::assertSame(str_repeat('a', 32), $accounts->authenticate(str_repeat('a', 32), 'other'));
        foreach (['../workspace', 'Uppercase', '123', 'invalid_hash', 'invalid_type', 'unknown', str_repeat('a', 33)] as $unknown) {
            self::assertFalse($accounts->contains($unknown));
            self::assertNull($accounts->authenticate($unknown, 'other'));
        }
        self::assertNull($accounts->authenticate('unknown', 'password'));
        self::assertNull((new LocalAccounts('', []))->authenticate('unknown', 'password'));
        self::assertNull($accounts->authenticate('ella-1', 'password'));
        self::assertNull($accounts->authenticate(['ella-1'], 'other'));
        self::assertNull($accounts->authenticate('ella-1', ['other']));
    }

    public function testInvalidAdditionalAccountFilesLeaveOperatorAccessIntact(): void
    {
        file_put_contents($this->directory.'/password.hash', password_hash('password', PASSWORD_DEFAULT));
        foreach (['{', '123', '[]'] as $contents) {
            file_put_contents($this->directory.'/accounts.json', $contents);
            $accounts = LocalAccounts::fromDirectory($this->directory);
            self::assertSame('operator', $accounts->authenticate('operator', 'password'));
            self::assertFalse($accounts->contains('ella'));
        }
    }

    public function testOldSessionFlagsCannotGrantAccess(): void
    {
        file_put_contents($this->directory.'/password.hash', password_hash('password', PASSWORD_DEFAULT));
        $session = new Session(new MockArraySessionStorage());
        $session->set('authenticated', true);
        $core = $this->core($session);
        self::assertSame(401, $core->handle(Request::create('https://localhost/api/workspace'))->getStatusCode());
        $session->set('account', ['operator']);
        self::assertSame(401, $core->handle(Request::create('https://localhost/api/workspace'))->getStatusCode());
        $session->set('account', 'deleted');
        self::assertSame('/login', $core->handle(Request::create('https://localhost/'))->headers->get('Location'));
    }

    public function testTheStorageDirectoryRejectsInvalidAccountNames(): void
    {
        $storage = new AccountStorage($this->directory);
        $this->expectException(InvalidArgumentException::class);
        $storage->directory('../workspace');
    }

    private function core(Session $session): Core
    {
        return new Core('1', '', new DesktopAccess(
            $session,
            LocalAccounts::fromDirectory($this->directory),
            new AccountStorage($this->directory),
            new WorkspaceEndpoint(),
        ));
    }

    private function login(Core $core, Session $session, array $credentials): void
    {
        self::assertSame(200, $core->handle(Request::create('https://localhost/login'))->getStatusCode());
        $login = $core->handle(Request::create('https://localhost/login', 'POST', $credentials + ['csrf' => $session->get('csrf')]));
        self::assertSame(303, $login->getStatusCode());
        self::assertSame('/', $login->headers->get('Location'));
    }

    private function workspace(Core $core, Request $request): array
    {
        $response = $core->handle($request);
        self::assertSame(200, $response->getStatusCode());
        return json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }
}
