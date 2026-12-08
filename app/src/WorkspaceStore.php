<?php

declare(strict_types=1);

namespace WomBrix;

use RuntimeException;

final readonly class WorkspaceStore
{
    public function __construct(private string $path)
    {
    }

    public function load(): array
    {
        if (!is_file($this->path)) {
            return ['revision' => 0, 'brix' => []];
        }

        $contents = @file_get_contents($this->path);
        if ($contents === false) {
            throw new RuntimeException('Workspace could not be read');
        }

        $workspace = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        if (!is_int($workspace['revision'] ?? null) || !is_array($workspace['brix'] ?? null)
            || !array_is_list($workspace['brix'])) {
            throw new RuntimeException('Workspace data is invalid');
        }
        return $workspace;
    }

    public function save(int $revision, array $brix): ?array
    {
        $lock = @fopen($this->path.'.lock', 'c');
        if ($lock === false) {
            throw new RuntimeException('Workspace lock could not be opened');
        }

        try {
            if (!flock($lock, LOCK_EX)) {
                throw new RuntimeException('Workspace could not be locked');
            }

            if ($this->load()['revision'] !== $revision) {
                return null;
            }

            $workspace = ['revision' => $revision + 1, 'brix' => $brix];
            $this->replace(json_encode($workspace, JSON_THROW_ON_ERROR));
            return $workspace;
        } finally {
            fclose($lock);
        }
    }

    private function replace(string $contents): void
    {
        $temporary = $this->path.'.tmp';
        try {
            if (@file_put_contents($temporary, $contents) !== strlen($contents)) {
                throw new RuntimeException('Workspace could not be written');
            }
            if (!@rename($temporary, $this->path)) {
                throw new RuntimeException('Workspace could not be replaced');
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }
}
