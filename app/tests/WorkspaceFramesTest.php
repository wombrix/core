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
use WomBrix\EmbeddedTargets;
use WomBrix\LocalAccounts;
use WomBrix\WorkspaceEndpoint;

final class WorkspaceFramesTest extends TestCase
{
    private string $directory;
    private Session $session;
    private LocalAccounts $accounts;
    private Core $core;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/wombrix-frames-'.bin2hex(random_bytes(6));
        mkdir($this->directory.'/workspace', 0700, true);
        mkdir($this->directory.'/accounts/ella', 0700, true);
        $this->session = new Session(new MockArraySessionStorage());
        $this->accounts = new LocalAccounts(password_hash('password', PASSWORD_DEFAULT), ['ella' => password_hash('other', PASSWORD_DEFAULT)]);
        $this->policy(EmbeddedTargets::fromEnvironment(false, false, false));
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

    private function policy(EmbeddedTargets $targets): void
    {
        $this->core = new Core('1', '', new DesktopAccess(
            $this->session, $this->accounts, new AccountStorage($this->directory), new WorkspaceEndpoint($targets),
        ));
    }

    private function account(string $account): void
    {
        $this->session->set('account', $account);
        $this->session->set('account_credentials', $this->accounts->fingerprint($account));
        $this->session->set('csrf', 'test-token');
    }

    private function send(string $path, string $method = 'GET', mixed $body = null, array $headers = []): Response
    {
        return $this->core->handle(Request::create('https://localhost'.$path, $method,
            server: $headers + ['HTTP_X_CSRF_TOKEN' => 'test-token'], content: json_encode($body)));
    }

    private function frame(string $path): Response
    {
        return $this->send($path, headers: ['HTTP_SEC_FETCH_SITE' => 'same-origin', 'HTTP_SEC_FETCH_DEST' => 'iframe']);
    }

    private function choice(string $action, string $origin, string $id = 'frame'): Response
    {
        return $this->send('/api/workspace/frame', 'POST', compact('id', 'origin', 'action'));
    }

    private function brix(string $url, string $id = 'frame'): array
    {
        return ['id' => $id, 'type' => 'embedded-application', 'config' => ['title' => 'A < B', 'url' => $url]];
    }

    private function document(int $revision, array ...$brix): array
    {
        return ['revision' => $revision, 'tabs' => [['id' => 'workspace', 'title' => 'Workspace', 'brix' => $brix]]];
    }

    private function legacy(string $url, string $account = 'operator'): void
    {
        $path = (new AccountStorage($this->directory))->directory($account).'/state.json';
        file_put_contents($path, json_encode($this->document(0, $this->brix($url))));
    }

    private function config(Response $response, int $index = 0): array
    {
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('no-store, private', $response->headers->get('Cache-Control'));
        return json_decode($response->getContent(), true)['tabs'][0]['brix'][$index]['config'];
    }

    public function testSelfServiceNormalizesTheOriginAndUsesTheExactLauncherCsp(): void
    {
        self::assertSame(401, $this->frame('/api/frame?id=frame')->getStatusCode());
        self::assertSame(401, $this->choice('once', 'https://example.test')->getStatusCode());
        $this->account('operator');
        $item = $this->brix('https://EXAMPLE.test:443/admin?a=1&b=2');
        $config = $this->config($this->send('/api/workspace', 'PUT', $this->document(0, $item) + ['settings' => ['locale' => 'en']]));
        self::assertSame('https://example.test', $config['origin']);
        self::assertSame('allowed', $config['frameStatus']);
        self::assertSame('/api/frame?id=frame', $config['frameUrl']);
        self::assertSame("frame-ancestors 'none'; frame-src 'self'", $this->send('/')->headers->get('Content-Security-Policy'));

        $response = $this->frame($config['frameUrl']);
        self::assertSame(200, $response->getStatusCode());
        self::assertSame("default-src 'none'; frame-ancestors 'self'; frame-src https://example.test; style-src 'unsafe-inline'", $response->headers->get('Content-Security-Policy'));
        self::assertSame('no-store, private', $response->headers->get('Cache-Control'));
        self::assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
        self::assertSame('en', $response->headers->get('Content-Language'));
        self::assertStringContainsString('<html lang="en" dir="ltr">', $response->getContent());
        self::assertStringContainsString('src="https://EXAMPLE.test:443/admin?a=1&amp;b=2" title="A &lt; B"', $response->getContent());
        self::assertStringContainsString('sandbox="allow-forms allow-scripts" referrerpolicy="no-referrer"', $response->getContent());
        self::assertSame(403, $this->send($config['frameUrl'])->getStatusCode());
        self::assertSame(403, $this->send($config['frameUrl'], headers: ['HTTP_SEC_FETCH_SITE' => 'cross-site', 'HTTP_SEC_FETCH_DEST' => 'iframe'])->getStatusCode());
        self::assertSame(403, $this->send($config['frameUrl'], headers: ['HTTP_SEC_FETCH_SITE' => 'same-origin', 'HTTP_SEC_FETCH_DEST' => 'document'])->getStatusCode());
        self::assertSame(404, $this->frame('/api/frame?id[]=frame')->getStatusCode());
        self::assertSame(404, $this->frame('/api/frame?id=unknown')->getStatusCode());
    }

    public function testLegacyRequiresChoiceAndChangingOnlyTitleOrPathDoesNotApproveIt(): void
    {
        $this->account('operator');
        $origin = 'https://example.test:444';
        $this->legacy($origin.'/admin');
        $before = $this->config($this->send('/api/workspace'));
        self::assertSame('pending', $before['frameStatus']);
        self::assertArrayNotHasKey('frameUrl', $before);
        self::assertSame(403, $this->frame('/api/frame?id=frame')->getStatusCode());

        $item = $this->brix($origin.'/other');
        $item['config'] += ['frameUrl' => '/forged', 'frameStatus' => 'allowed'];
        $document = $this->document(0, $item) + ['frameGrants' => [$origin => true]];
        $edited = $this->config($this->send('/api/workspace', 'PUT', $document));
        self::assertSame('pending', $edited['frameStatus']);
        self::assertArrayNotHasKey('frameUrl', $edited);
        self::assertSame(409, $this->choice('once', 'https://different.test')->getStatusCode());
        self::assertSame(422, $this->choice('unknown', $origin)->getStatusCode());
        self::assertSame(404, $this->choice('once', $origin, 'other')->getStatusCode());
        self::assertSame(403, $this->send('/api/workspace/frame', 'POST',
            ['id' => 'frame', 'action' => 'once', 'origin' => $origin], ['HTTP_X_CSRF_TOKEN' => 'bad'])->getStatusCode());

        $ticket = json_decode($this->choice('once', $origin)->getContent(), true)['frameUrl'];
        self::assertStringStartsWith('/api/frame?id=frame&once=', $ticket);
        self::assertSame(200, $this->frame($ticket)->getStatusCode());
        self::assertSame(200, $this->frame($ticket)->getStatusCode());
        self::assertSame('pending', $this->config($this->send('/api/workspace'))['frameStatus']);
        self::assertSame(403, $this->frame('/api/frame?id=frame&once=forged')->getStatusCode());

        self::assertSame('allowed', $this->config($this->choice('always', $origin))['frameStatus']);
        self::assertSame('allowed', $this->config($this->send('/api/workspace'))['frameStatus']);
        self::assertSame(200, $this->frame('/api/frame?id=frame')->getStatusCode());

        $this->policy(EmbeddedTargets::fromEnvironment('managed', '', false));
        $restricted = $this->config($this->send('/api/workspace'));
        self::assertSame('blocked', $restricted['frameStatus']);
        self::assertTrue($restricted['frameApproved']);
        self::assertSame(403, $this->frame($ticket)->getStatusCode());
        self::assertSame(403, $this->choice('always', $origin)->getStatusCode());
        self::assertArrayNotHasKey('frameApproved', $this->config($this->choice('revoke', $origin)));
        $this->policy(EmbeddedTargets::fromEnvironment(false, false, false));
        self::assertSame('pending', $this->config($this->send('/api/workspace'))['frameStatus']);
        self::assertSame(403, $this->frame('/api/frame?id=frame')->getStatusCode());
        $new = $this->config($this->send('/api/workspace', 'PUT', $this->document(3, $this->brix('https://new.test'))));
        self::assertSame('allowed', $new['frameStatus']);
        self::assertSame('https://new.test', $new['origin']);
        self::assertSame(409, $this->choice('always', $origin)->getStatusCode());
    }

    public function testOtherAccountsAndExplicitWorkspaceIdentifiersCannotAccessTheOwnerFrame(): void
    {
        $this->account('operator');
        $origin = 'https://owner.test';
        $this->legacy($origin.'/private');
        $ticket = json_decode($this->choice('once', $origin)->getContent(), true)['frameUrl'];
        self::assertSame(200, $this->frame($ticket)->getStatusCode());
        self::assertSame('allowed', $this->config($this->choice('always', $origin))['frameStatus']);
        $this->account('ella');

        self::assertSame(404, $this->send('/api/workspace/operator')->getStatusCode());
        $other = json_decode($this->send('/api/workspace?owner=operator')->getContent(), true);
        self::assertSame($this->document(0), $other);
        self::assertSame(404, $this->frame('/api/frame?id=frame&owner=operator')->getStatusCode());
        self::assertSame(404, $this->choice('revoke', $origin)->getStatusCode());

        $this->legacy($origin.'/other', 'ella');
        self::assertSame('pending', $this->config($this->send('/api/workspace'))['frameStatus']);
        self::assertSame(403, $this->frame($ticket)->getStatusCode());
        self::assertSame(200, $this->send('/api/workspace?owner=operator', 'PUT', $this->document(0))->getStatusCode());
        $this->account('operator');
        self::assertSame($origin.'/private', $this->config($this->send('/api/workspace'))['url']);
        self::assertSame(200, $this->frame('/api/frame?id=frame')->getStatusCode());
    }

    public function testIndependentOriginGrantsSurviveEditsAndArePrunedAfterRemoval(): void
    {
        $this->account('operator');
        $notes = ['id' => 'notes', 'type' => 'markdown', 'config' => ['title' => 'Notes', 'content' => '']];
        $first = $this->brix('https://first.test/admin');
        $second = $this->brix('https://second.test/admin', 'other');
        self::assertSame('allowed', $this->config($this->send('/api/workspace', 'PUT', $this->document(0, $notes, $first)), 1)['frameStatus']);
        $secondSave = $this->send('/api/workspace', 'PUT', $this->document(1, $notes, $first, $second));
        self::assertSame('allowed', $this->config($secondSave, 1)['frameStatus']);
        self::assertSame('allowed', $this->config($secondSave, 2)['frameStatus']);

        $revoked = $this->choice('revoke', 'https://second.test', 'other');
        self::assertSame('allowed', $this->config($revoked, 1)['frameStatus']);
        self::assertSame('pending', $this->config($revoked, 2)['frameStatus']);

        self::assertSame(200, $this->send('/api/workspace', 'PUT', $this->document(3, $notes, $second))->getStatusCode());
        $persisted = json_decode(file_get_contents($this->directory.'/workspace/state.json'), true);
        self::assertSame([], $persisted['frameGrants']);
        self::assertSame('pending', $this->config($this->send('/api/workspace'), 1)['frameStatus']);
    }

    public function testConsentRequiresAnIndividuallyValidIdOriginAndAction(): void
    {
        $this->account('operator');
        $this->legacy('https://example.test/admin');
        $choice = ['id' => 'frame', 'origin' => 'https://example.test', 'action' => 'always'];
        foreach ([['id' => null], ['origin' => []], ['action' => 'unknown']] as $invalid) {
            $response = $this->send('/api/workspace/frame', 'POST', array_replace($choice, $invalid));
            self::assertSame(422, $response->getStatusCode());
            self::assertSame(['error' => 'invalid_choice'], json_decode($response->getContent(), true));
        }
        self::assertSame('pending', $this->config($this->send('/api/workspace'))['frameStatus']);
    }

    public function testInvalidLegacyTargetsAndUnavailableStorageDoNotBreakUnrelatedWrites(): void
    {
        $this->account('operator');
        $this->legacy('https://127.1/');
        self::assertSame('blocked', $this->config($this->send('/api/workspace'))['frameStatus']);
        self::assertSame(200, $this->send('/api/workspace', 'PUT', $this->document(0, $this->brix('https://127.1/')))->getStatusCode());
        self::assertSame(422, $this->send('/api/workspace', 'PUT', $this->document(1, $this->brix('https://192.173/')))->getStatusCode());
        foreach (['{', '[]'] as $invalid) {
            file_put_contents($this->directory.'/workspace/state.json', $invalid);
            self::assertSame(503, $this->frame('/api/frame?id=frame')->getStatusCode());
            self::assertSame(503, $this->choice('once', 'https://example.test')->getStatusCode());
        }
    }
}
