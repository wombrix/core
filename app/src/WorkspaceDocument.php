<?php

declare(strict_types=1);

namespace WomBrix;

final class WorkspaceDocument
{
    private const MAX_GRID_SPAN = 9007199254740991;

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

        if (array_key_exists('settings', $workspace) && !self::hasValidSettings($workspace['settings'])) {
            return false;
        }

        $ids = [];
        foreach ($workspace['tabs'] as $tab) {
            if (!is_string($tab['id'] ?? null) || $tab['id'] === '' || isset($ids[$tab['id']])
                || !is_string($tab['title'] ?? null) || trim($tab['title']) === ''
                || !is_array($tab['brix'] ?? null) || !array_is_list($tab['brix'])) {
                return false;
            }
            if (array_key_exists('columns', $tab) && !self::isValidGridSpan($tab['columns'])) {
                return false;
            }
            $ids[$tab['id']] = true;
        }

        return true;
    }

    public static function isValidGridSpan(mixed $span): bool
    {
        return is_int($span) && $span >= 1 && $span <= self::MAX_GRID_SPAN;
    }

    private static function hasValidSettings(mixed $settings): bool
    {
        if (!is_array($settings) || array_is_list($settings)) {
            return false;
        }

        if (array_key_exists('theme', $settings) && !WorkspaceTheme::isValid($settings['theme'])) {
            return false;
        }

        if (!WorkspaceBackgroundImage::isValid($settings['backgroundImage'] ?? null)
            || (array_key_exists('design', $settings) && !is_string($settings['design']))
            || (array_key_exists('locale', $settings) && !UiLanguage::isSupported($settings['locale']))) {
            return false;
        }

        return !array_key_exists('title', $settings)
            || (is_string($settings['title']) && trim($settings['title']) !== '');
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
