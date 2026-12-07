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
            self::assertSame(['revision' => 0, 'brix' => []], $store->load());
            $brix = [['id' => 'example']];
            self::assertSame(['revision' => 1, 'brix' => $brix], $store->save(0, $brix));
            self::assertNull($store->save(0, []));
            self::assertSame(['revision' => 1, 'brix' => $brix], (new WorkspaceStore($path))->load());
        } finally {
            unlink($path);
            unlink($path.'.lock');
        }
    }
}
