<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Yaml\Yaml;
use WomBrix\AccountStorage;
use WomBrix\Core;
use WomBrix\DesktopAccess;
use WomBrix\EmbeddedTargets;
use WomBrix\LocalAccounts;
use WomBrix\WorkspaceEndpoint;

final class WorkspaceTransferTest extends TestCase
{
    private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAACXBIWXMAAAABAAAAAQBPJcTWAAAADklEQVR4nGOoAwMGCAUAKWYF6Y6N2VsAAAAASUVORK5CYII=';
    private string $dir;
    private Session $session;
    private LocalAccounts $accounts;
    private Core $core;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/wombrix-transfer-'.bin2hex(random_bytes(6));
        mkdir($this->dir.'/workspace', 0700, true);
        mkdir($this->dir.'/accounts/ella', 0700, true);
        $this->session = new Session(new MockArraySessionStorage());
        $this->accounts = new LocalAccounts(password_hash('password', PASSWORD_DEFAULT), ['ella' => password_hash('other', PASSWORD_DEFAULT)]);
        $this->setCore(new WorkspaceEndpoint());
    }

    protected function tearDown(): void
    {
        foreach (new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        ) as $entry) {
            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }
        rmdir($this->dir);
    }

    private function setCore(WorkspaceEndpoint $endpoint): void
    {
        $this->core = new Core('1', '', new DesktopAccess($this->session, $this->accounts, new AccountStorage($this->dir), $endpoint));
    }

    private function login(string $account): void
    {
        $this->session->set('account', $account);
        $this->session->set('account_credentials', $this->accounts->fingerprint($account));
        $this->session->set('csrf', 'test-token');
    }

    private function document(): array
    {
        return [
            'revision' => 7,
            'settings' => ['title' => 'Mein Workspace', 'backgroundImage' => self::PNG, 'theme' => ['background' => '#001122']],
            'tabs' => [
                ['id' => 'start', 'title' => 'Start', 'columns' => 3, 'brix' => [
                    ['id' => 'a', 'type' => 'markdown', 'width' => 2, 'height' => 2, 'rowSpan' => 2,
                        'collapsedByDefault' => true, 'appearance' => ['image' => self::PNG], 'config' => ['title' => 'Notiz', 'content' => "Text\n**Fett**"]],
                    ['id' => 'b', 'type' => 'link-collection', 'config' => ['title' => 'Links', 'links' => [
                        ['title' => 'A', 'url' => 'https://example.test/', 'icon' => '👋🏽'],
                        ['title' => 'B', 'url' => 'https://example.test/b', 'icon' => 'icon:star'],
                    ]]],
                    ['id' => 'c', 'type' => 'embedded-application', 'config' => ['title' => 'Einbettung', 'url' => 'https://example.test/frame']],
                    ['id' => 'd', 'type' => 'api-table', 'config' => ['title' => 'Daten', 'source' => 'orders']],
                ]],
                ['id' => 'later', 'title' => 'Später', 'brix' => []],
            ],
            'frameGrants' => ['https://example.test' => true],
        ];
    }

    private function send(string $url, string $method = 'GET', array $params = [], array $files = [], string $token = 'test-token', ?string $content = null): Response
    {
        return $this->core->handle(Request::create('https://localhost'.$url, $method, $params, files: $files,
            server: ['HTTP_X_CSRF_TOKEN' => $token], content: $content));
    }

    private function transfer(string $path, string $revision): Response
    {
        return $this->send('/api/workspace/import', 'POST', ['revision' => $revision], ['archive' => new UploadedFile($path, 'workspace.zip', test: true)]);
    }

    private function archive(array $entries): string
    {
        $path = $this->dir.'/test-'.bin2hex(random_bytes(5)).'.zip';
        $archive = new ZipArchive();
        self::assertTrue($archive->open($path, ZipArchive::CREATE));
        foreach ($entries as $name => $contents) {
            self::assertTrue($archive->addFromString($name, $contents));
        }
        self::assertTrue($archive->close());
        return $path;
    }

    public function testTransfersAllContentWithoutGrantOrCrossAccountChanges(): void
    {
        $source = $this->document();
        $source['settings']['locale'] = 'en';
        $operator = $this->dir.'/workspace/state.json';
        $ella = $this->dir.'/accounts/ella/state.json';
        file_put_contents($operator, json_encode($source));
        file_put_contents($ella, json_encode(['revision' => 3, 'settings' => ['locale' => 'de'], 'tabs' => [['id' => 'old', 'title' => 'Bisher', 'brix' => [
            ['id' => 'own', 'type' => 'markdown', 'config' => ['title' => 'Alt', 'content' => 'Alt']],
        ]]]]));

        $this->login('operator');
        $download = $this->send('/api/workspace/export');
        self::assertInstanceOf(BinaryFileResponse::class, $download);
        self::assertSame('application/zip', $download->headers->get('Content-Type'));
        self::assertStringContainsString('workspace.zip', $download->headers->get('Content-Disposition'));
        self::assertTrue($download->headers->hasCacheControlDirective('no-store'));
        $path = $download->getFile()->getPathname();
        rename($path, $this->dir.'/roundtrip.zip');
        $path = $this->dir.'/roundtrip.zip';
        $archive = new ZipArchive();
        self::assertTrue($archive->open($path));
        $names = array_column(array_map($archive->statIndex(...), range(0, $archive->numFiles - 1)), 'name');
        self::assertCount(2, $names);
        self::assertContains('workspace.yaml', $names);
        $yaml = Yaml::parse($archive->getFromName('workspace.yaml'));
        self::assertSame(1, $yaml['version']);
        self::assertArrayNotHasKey('revision', $yaml);
        self::assertArrayNotHasKey('frameGrants', $yaml);
        self::assertArrayNotHasKey('locale', $yaml['settings']);
        self::assertSame($yaml['settings']['backgroundImage'], $yaml['tabs'][0]['brix'][0]['appearance']['image']);
        self::assertStringStartsWith('assets/', $yaml['settings']['backgroundImage']);
        self::assertSame(explode(',', self::PNG)[1], base64_encode($archive->getFromName($yaml['settings']['backgroundImage'])));
        $archive->close();

        $this->login('ella');
        $this->setCore(new WorkspaceEndpoint(EmbeddedTargets::fromEnvironment('managed', '', false)));
        $response = $this->transfer($path, '3');
        self::assertSame(200, $response->getStatusCode(), $response->getContent());
        $projected = json_decode($response->getContent(), true);
        self::assertSame('blocked', $projected['tabs'][0]['brix'][2]['config']['frameStatus']);
        self::assertSame($source, json_decode(file_get_contents($operator), true));
        $new = json_decode(file_get_contents($ella), true);
        self::assertSame(4, $new['revision']);
        self::assertArrayNotHasKey('frameGrants', $new);
        self::assertSame(['locale' => 'de'] + $source['settings'], $new['settings']);
        self::assertNotSame('a', $new['tabs'][0]['brix'][0]['id']);
        foreach ($new['tabs'][0]['brix'] as $index => &$brix) {
            $brix['id'] = $source['tabs'][0]['brix'][$index]['id'];
        }
        unset($brix);
        self::assertSame($source['tabs'], $new['tabs']);

        $this->login('operator');
        $this->setCore(new WorkspaceEndpoint());
        $repeat = json_decode($this->transfer($path, '7')->getContent(), true);
        self::assertSame(8, $repeat['revision']);
        self::assertSame('en', $repeat['settings']['locale']);
        self::assertSame('pending', $repeat['tabs'][0]['brix'][2]['config']['frameStatus']);
    }

    public function testPersonalPreferencesStayWithTheAccountWhenTransferring(): void
    {
        $state = $this->dir.'/workspace/state.json';
        $tabs = [['id' => 'tab', 'title' => 'Tab', 'brix' => []]];
        file_put_contents($state, json_encode(['revision' => 0, 'tabs' => $tabs, 'settings' => ['locale' => 'en', 'design' => 'compact']]));
        $this->login('operator');

        $download = $this->send('/api/workspace/export');
        self::assertInstanceOf(BinaryFileResponse::class, $download);
        $path = $download->getFile()->getPathname();
        rename($path, $this->dir.'/locale-only.zip');
        $archive = new ZipArchive();
        self::assertTrue($archive->open($this->dir.'/locale-only.zip'));
        self::assertSame(['version' => 1, 'tabs' => $tabs], Yaml::parse($archive->getFromName('workspace.yaml')));
        $archive->close();

        $other = $this->archive(['workspace.yaml' => Yaml::dump([
            'version' => 1, 'tabs' => $tabs, 'settings' => ['locale' => 'de', 'design' => 'wombrix'],
        ], 6)]);
        $imported = $this->transfer($other, '0');
        self::assertSame(200, $imported->getStatusCode());
        self::assertSame(['locale' => 'en', 'design' => 'compact'], json_decode($imported->getContent(), true)['settings']);

        $this->login('ella');
        $firstImport = $this->transfer($other, '0');
        self::assertSame(200, $firstImport->getStatusCode());
        self::assertArrayNotHasKey('settings', json_decode($firstImport->getContent(), true));
    }

    public function testRejectsMalformedPackagesAndStaleOrUnauthenticatedWritesWithoutLosingState(): void
    {
        $state = $this->dir.'/workspace/state.json';
        $source = $this->document();
        file_put_contents($state, $original = json_encode($source));
        self::assertSame(401, $this->send('/api/workspace/export')->getStatusCode());
        self::assertSame(401, $this->send('/api/workspace/import', 'POST')->getStatusCode());
        $this->login('operator');
        self::assertSame(403, $this->send('/api/workspace/import', 'POST', token: 'wrong')->getStatusCode());
        self::assertSame(422, $this->send('/api/workspace/import', 'POST')->getStatusCode());

        $file = $this->dir.'/bad.zip';
        file_put_contents($file, 'not a ZIP');
        $base = ['version' => 1, 'tabs' => [['id' => 'tab', 'title' => 'T', 'brix' => []]]];
        $document = Yaml::dump($base, 10);
        $unresolved = Yaml::dump($base + ['settings' => ['backgroundImage' => 'assets/missing.png']], 10);
        foreach ([
            $file,
            $this->archive(['workspace.yaml' => 'version: [']),
            $this->archive(['workspace.yaml' => 'version: 1'."\n".'tabs: &tabs []'."\n".'settings: *tabs']),
            $this->archive(['workspace.yaml' => $unresolved]),
            $this->archive(['workspace.yaml' => $document, '../escape.png' => 'not an image']),
            $this->archive(['workspace.yaml' => $document, 'assets/fake.png' => 'not an image']),
            $this->archive(['assets/' => '']),
            $this->archive(['workspace.yaml' => "version: 2\ntabs: []"]),
            $this->archive(['workspace.yaml' => "version: 1\ntabs: [{id: tab, title: T}]"]),
            $this->archive(['workspace.yaml' => "version: 1\ntabs: []"]),
        ] as $invalid) {
            self::assertSame(422, $this->transfer($invalid, '7')->getStatusCode());
            self::assertSame($original, file_get_contents($state));
        }
        $good = $this->archive(['workspace.yaml' => $document, 'assets/' => '']);
        self::assertSame(422, $this->transfer($good, 'x')->getStatusCode());
        self::assertSame(409, $this->transfer($good, '6')->getStatusCode());
        self::assertSame($original, file_get_contents($state));
    }

    public function testInvalidImageAndUnsupportedSizesLeaveThePriorWorkspaceUsable(): void
    {
        $state = $this->dir.'/workspace/state.json';
        file_put_contents($state, $original = json_encode($this->document()));
        $this->login('operator');
        $yaml = Yaml::dump([
            'version' => 1,
            'settings' => ['backgroundImage' => 'assets/image.png'],
            'tabs' => [['id' => 'tab', 'title' => 'T', 'brix' => []]],
        ], 10);
        $png = base64_decode(explode(',', self::PNG)[1]);
        $truncated = substr($png, 0, 29);
        $wide = substr_replace($png, pack('N', 8193), 16, 4);
        $tall = substr_replace($png, pack('N', 8193), 20, 4);
        $pixels = substr_replace($png, pack('N2', 4000, 4000), 16, 8);
        foreach ([$truncated, $wide, $tall, $pixels, str_repeat('a', 2 * 1024 * 1024 + 1)] as $image) {
            self::assertIsArray(getimagesizefromstring($png));
            self::assertSame(422, $this->transfer($this->archive(['workspace.yaml' => $yaml, 'assets/image.png' => $image]), '7')->getStatusCode());
            self::assertSame($original, file_get_contents($state));
        }
        self::assertSame(422, $this->transfer($this->archive(array_fill_keys(
            array_map(static fn (int $n): string => 'assets/'.$n.'.png', range(1, 513)), $png,
        )), '7')->getStatusCode());
        $size = 2 * 1024 * 1024;
        $reference = array_fill(0, 13, ['image' => 'assets/image.png']);
        $workspace = ['version' => 1, 'tabs' => [['id' => 'tab', 'title' => 'T', 'brix' => array_map(
            static fn (array $appearance): array => ['appearance' => $appearance], $reference,
        )]]];
        self::assertSame(422, $this->transfer($this->archive([
            'workspace.yaml' => Yaml::dump($workspace, 10), 'assets/image.png' => str_pad($png, $size, "\0"),
        ]), '7')->getStatusCode());
        self::assertSame($original, file_get_contents($state));

        $hugeUpload = $this->dir.'/huge.zip';
        $sparse = fopen($hugeUpload, 'wb');
        ftruncate($sparse, 20 * 1024 * 1024 + 1);
        fclose($sparse);
        self::assertSame(422, $this->transfer($hugeUpload, '7')->getStatusCode());
        self::assertSame(422, $this->send('/api/workspace/import', 'POST', ['revision' => '7'], [
            'archive' => new UploadedFile($hugeUpload, 'bad.zip', error: UPLOAD_ERR_INI_SIZE, test: true),
        ])->getStatusCode());
        self::assertSame($original, file_get_contents($state));
    }

    public function testExportsAndReimportsPreviouslyBlockedLegacyUrls(): void
    {
        $state = $this->dir.'/workspace/state.json';
        $source = $this->document();
        $source['tabs'][0]['brix'][2]['config']['url'] = 'http://older.example.test/';
        file_put_contents($state, json_encode($source));
        $this->login('operator');
        $download = $this->send('/api/workspace/export');
        self::assertInstanceOf(BinaryFileResponse::class, $download);
        $path = $download->getFile()->getPathname();
        rename($path, $this->dir.'/legacy.zip');
        $response = $this->transfer($this->dir.'/legacy.zip', '7');
        self::assertSame(200, $response->getStatusCode());
        $config = json_decode($response->getContent(), true)['tabs'][0]['brix'][2]['config'];
        self::assertSame('http://older.example.test/', $config['url']);
        self::assertSame('blocked', $config['frameStatus']);
        self::assertArrayNotHasKey('frameUrl', $config);
    }

    public function testArchiveEndpointsReportStorageFailuresAndExportSizeErrors(): void
    {
        $state = $this->dir.'/workspace/state.json';
        $yaml = Yaml::dump(['version' => 1, 'tabs' => [['id' => 'x', 'title' => 'T', 'brix' => []]]]);
        $path = $this->archive(['workspace.yaml' => $yaml]);
        $this->login('operator');
        foreach (['{', '{"revision":0,"tabs":[]}'] as $invalidState) {
            file_put_contents($state, $invalidState);
            self::assertSame(503, $this->send('/api/workspace/export')->getStatusCode());
            self::assertSame(503, $this->transfer($path, '0')->getStatusCode());
        }
        $source = $this->document();
        unset($source['settings']);
        $source['tabs'][0]['brix'][0]['config']['content'] = str_repeat('a', 2 * 1024 * 1024);
        file_put_contents($state, json_encode($source));
        self::assertSame(422, $this->send('/api/workspace/export')->getStatusCode());
        $source['tabs'][0]['brix'][0]['appearance']['image'] = 'corrupt image';
        file_put_contents($state, json_encode($source));
        self::assertSame(422, $this->send('/api/workspace/export')->getStatusCode());
    }

    public function testValidatesNewRasterPropertiesWithoutChangingLegacyDocuments(): void
    {
        $this->login('operator');
        $item = ['id' => 'item', 'type' => 'markdown', 'config' => ['title' => 'A', 'content' => 'A']];
        $base = ['revision' => 0, 'tabs' => [['id' => 'tab', 'title' => 'Tab', 'brix' => [$item]]]];
        foreach ([['rowSpan' => 0], ['rowSpan' => null], ['collapsedByDefault' => 1], ['collapsedByDefault' => null]] as $invalid) {
            $input = $base;
            $input['tabs'][0]['brix'][0] += $invalid;
            self::assertSame(422, $this->send('/api/workspace', 'PUT', content: json_encode($input))->getStatusCode());
        }
        self::assertSame(200, $this->send('/api/workspace', 'PUT', content: json_encode($base))->getStatusCode());
        $state = json_decode($this->send('/api/workspace')->getContent(), true);
        self::assertSame($item, $state['tabs'][0]['brix'][0]);
    }
}
