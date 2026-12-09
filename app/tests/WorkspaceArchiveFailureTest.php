<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use WomBrix\WorkspaceArchive;

final class WorkspaceArchiveFailureTest extends TestCase
{
    private function fixture(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'wombrix-archive-test-');
        $archive = new ZipArchive();
        self::assertTrue($archive->open($path, ZipArchive::OVERWRITE));
        self::assertTrue($archive->addFromString('workspace.yaml', 'version: 1'));
        self::assertTrue($archive->close());
        return $path;
    }

    #[RunInSeparateProcess]
    public function testExportFailsWhenAScratchFileCannotBeAllocated(): void
    {
        require __DIR__.'/fixtures/archive-temp-failure.php';
        $this->expectExceptionMessage('Workspace archive could not be created');
        WorkspaceArchive::export(['tabs' => []]);
    }

    public function testExportReportsZipOpenFailure(): void
    {
        $zip = $this->createPartialMock(ZipArchive::class, ['open']);
        $zip->method('open')->willReturn(ZipArchive::ER_OPEN);
        $this->expectExceptionMessage('Workspace archive could not be opened');
        WorkspaceArchive::export(['tabs' => []], $zip);
    }

    public function testExportReportsZipEntryWriteFailure(): void
    {
        $zip = $this->createPartialMock(ZipArchive::class, ['addFromString']);
        $zip->method('addFromString')->willReturn(false);
        $this->expectExceptionMessage('Workspace archive could not be written');
        WorkspaceArchive::export(['tabs' => []], $zip);
    }

    public function testExportReportsAssetWriteFailure(): void
    {
        $zip = $this->createPartialMock(ZipArchive::class, ['addFromString']);
        $zip->method('addFromString')->willReturn(false);
        $this->expectExceptionMessage('Workspace asset could not be written');
        WorkspaceArchive::export(['tabs' => [], 'settings' => [
            'backgroundImage' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAACXBIWXMAAAABAAAAAQBPJcTWAAAADklEQVR4nGOoAwMGCAUAKWYF6Y6N2VsAAAAASUVORK5CYII=',
        ]], $zip);
    }

    public function testExportRejectsZipExceedingTheDownloadLimit(): void
    {
        $zip = new class extends ZipArchive {
            public function close(): bool
            {
                $filename = $this->filename;
                $result = parent::close();
                $file = fopen($filename, 'r+');
                ftruncate($file, WorkspaceArchive::MAX_ARCHIVE_BYTES + 1);
                fclose($file);
                return $result;
            }
        };
        $this->expectExceptionMessage('Workspace archive exceeds the limits');
        WorkspaceArchive::export(['tabs' => []], $zip);
    }

    public function testImportRejectsUnreadableContentAndEncryptedFiles(): void
    {
        $path = $this->fixture();
        try {
            $encrypted = $this->createPartialMock(ZipArchive::class, ['statIndex']);
            $encrypted->method('statIndex')->willReturn(['size' => 10, 'name' => 'workspace.yaml', 'encryption_method' => ZipArchive::EM_AES_256]);
            $unreadable = $this->createPartialMock(ZipArchive::class, ['getFromIndex']);
            $unreadable->method('getFromIndex')->willReturn(false);
            foreach ([[$encrypted, 'Invalid ZIP member'], [$unreadable, 'ZIP member could not be read']] as [$zip, $message]) {
                try {
                    WorkspaceArchive::import($path, $zip);
                    self::fail('Archive should be rejected');
                } catch (InvalidArgumentException $error) {
                    self::assertSame($message, $error->getMessage());
                }
            }
        } finally {
            unlink($path);
        }
    }
}
