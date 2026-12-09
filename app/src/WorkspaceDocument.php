<?php

declare(strict_types=1);

namespace WomBrix;

final class WorkspaceDocument
{
    private const MAX_COLUMNS = 9007199254740991;

    public static function fromLegacy(array $workspace): array
    {
        $workspace['tabs'] = [['id' => 'workspace', 'title' => 'Workspace', 'brix' => $workspace['brix']]];
        unset($workspace['brix']);

        return $workspace;
    }

    public static function hasValidStructure(mixed $workspace): bool
    {
        if (!is_int($workspace['revision'] ?? null) || !is_array($workspace['tabs'] ?? null)
            || !array_is_list($workspace['tabs']) || $workspace['tabs'] === []) {
            return false;
        }

        $ids = [];
        foreach ($workspace['tabs'] as $tab) {
            if (!is_string($tab['id'] ?? null) || $tab['id'] === '' || isset($ids[$tab['id']])
                || !is_string($tab['title'] ?? null) || trim($tab['title']) === ''
                || !is_array($tab['brix'] ?? null) || !array_is_list($tab['brix'])) {
                return false;
            }
            if (array_key_exists('columns', $tab) && (!is_int($tab['columns'])
                || $tab['columns'] < 1 || $tab['columns'] > self::MAX_COLUMNS)) {
                return false;
            }
            $ids[$tab['id']] = true;
        }

        return true;
    }

    public static function preservesBrixFromRemovedTabs(array $previousTabs, array $newTabs): bool
    {
        $remainingTabs = array_column($newTabs, null, 'id');
        $remainingBrix = [];
        foreach ($newTabs as $tab) {
            foreach ($tab['brix'] as $brix) {
                $remainingBrix[$brix['id']] = true;
            }
        }

        foreach ($previousTabs as $tab) {
            if (isset($remainingTabs[$tab['id']])) {
                continue;
            }

            foreach ($tab['brix'] as $brix) {
                if (!isset($remainingBrix[$brix['id']])) {
                    return false;
                }
            }
        }

        return true;
    }
}
