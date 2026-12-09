<?php

declare(strict_types=1);

namespace WomBrix;

use DomainException;
use RuntimeException;

final readonly class WorkspaceStore
{
    public function __construct(private string $path)
    {
    }

    public function load(): array
    {
        if (!is_file($this->path)) {
            return WorkspaceDocument::fromLegacy(['revision' => 0, 'brix' => []]);
        }

        $contents = @file_get_contents($this->path);
        if ($contents === false) {
            throw new RuntimeException('Workspace could not be read');
        }

        $workspace = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        if (!isset($workspace['tabs']) && is_array($workspace['brix'] ?? null) && array_is_list($workspace['brix'])) {
            $workspace = WorkspaceDocument::fromLegacy($workspace);
        }

        if (!WorkspaceDocument::hasValidStructure($workspace)) {
            throw new RuntimeException('Workspace data is invalid');
        }
        return $workspace;
    }

    public function save(int $revision, array $tabs, ?array $settings = null, ?array $frameGrants = null): ?array
    {
        $lock = @fopen($this->path.'.lock', 'c');
        if ($lock === false) {
            throw new RuntimeException('Workspace lock could not be opened');
        }

        try {
            if (!flock($lock, LOCK_EX)) {
                throw new RuntimeException('Workspace could not be locked');
            }

            $workspace = $this->load();
            if ($workspace['revision'] !== $revision) {
                return null;
            }

            if (!WorkspaceDocument::preservesBrixFromRemovedTabs($workspace['tabs'], $tabs)) {
                throw new DomainException('A populated tab cannot be removed without moving its Brix');
            }

            $workspace['revision'] = $revision + 1;
            $workspace['tabs'] = $tabs;
            if ($settings !== null) {
                $workspace['settings'] = $settings;
            }
            if ($frameGrants !== null) {
                $workspace['frameGrants'] = $frameGrants;
            }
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
