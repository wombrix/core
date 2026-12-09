<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use WomBrix\WorkspaceStore;

final class WorkspaceStoreTest extends TestCase
{
    public function testUpdatesArePersistentAndRejectStaleRevisions(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'wombrix-');
        try {
            unlink($path);
            $store = new WorkspaceStore($path);
            self::assertSame(['revision' => 0, 'tabs' => [['id' => 'workspace', 'title' => 'Workspace', 'brix' => []]]], $store->load());
            $tabs = [['id' => 'notes', 'title' => 'Notizen', 'brix' => [['id' => 'example']]]];
            self::assertSame(['revision' => 1, 'tabs' => $tabs], $store->save(0, $tabs));
            self::assertNull($store->save(0, []));
            self::assertSame(['revision' => 1, 'tabs' => $tabs], (new WorkspaceStore($path))->load());
        } finally {
            unlink($path);
            unlink($path.'.lock');
        }
    }

    public function testMissingDirectoryPreventsOpeningTheLock(): void
    {
        $store = new WorkspaceStore(sys_get_temp_dir().'/wombrix-'.bin2hex(random_bytes(8)).'/state');
        $this->expectExceptionMessage('Workspace lock could not be opened');
        $store->save(0, []);
    }

    public function testLockFailurePreventsWriting(): void
    {
        stream_wrapper_register('wombrix-test', FailingWorkspaceStream::class);
        try {
            $this->expectExceptionMessage('Workspace could not be locked');
            (new WorkspaceStore('wombrix-test://workspace'))->save(0, []);
        } finally {
            stream_wrapper_unregister('wombrix-test');
        }
    }

    public function testUnreadableFileIsNotTreatedAsAnEmptyWorkspace(): void
    {
        stream_wrapper_register('wombrix-test', FailingWorkspaceStream::class);
        try {
            $this->expectExceptionMessage('Workspace could not be read');
            (new WorkspaceStore('wombrix-test://workspace'))->load();
        } finally {
            stream_wrapper_unregister('wombrix-test');
        }
    }

    public function testWriteFailureLeavesThePreviousStateIntact(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'wombrix-');
        $original = '{"revision":4,"brix":[]}';
        file_put_contents($path, $original);
        mkdir($path.'.tmp');
        try {
            $this->expectExceptionMessage('Workspace could not be written');
            (new WorkspaceStore($path))->save(4, [['id' => 'workspace', 'title' => 'Workspace', 'brix' => [['id' => 'example']]]]);
        } finally {
            self::assertSame($original, file_get_contents($path));
            rmdir($path.'.tmp');
            unlink($path.'.lock');
            unlink($path);
        }
    }

    public function testFailedReplacementRemovesTheTemporaryFile(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'wombrix-');
        unlink($path);
        mkdir($path);
        try {
            $this->expectExceptionMessage('Workspace could not be replaced');
            (new WorkspaceStore($path))->save(0, []);
        } finally {
            self::assertFileDoesNotExist($path.'.tmp');
            rmdir($path);
            unlink($path.'.lock');
        }
    }
}

final class FailingWorkspaceStream
{
    public mixed $context;

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        return $mode === 'c';
    }

    public function url_stat(string $path, int $flags): array
    {
        return ['mode' => 0100600];
    }

    public function stream_lock(int $operation): bool
    {
        return false;
    }
}
