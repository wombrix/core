<?php

declare(strict_types=1);

namespace WomBrix;

use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Parser;
use Symfony\Component\Yaml\Yaml;
use ZipArchive;

final class WorkspaceArchive
{
    public const MAX_ARCHIVE_BYTES = 20 * 1024 * 1024;
    private const MAX_ENTRY_BYTES = 2 * 1024 * 1024;
    private const MAX_ASSET_BYTES = 24 * 1024 * 1024;
    private const MAX_ENTRIES = 512;
    private const MAX_IMAGE_SIDE = 8192;
    private const MAX_IMAGE_PIXELS = 12000000;
    private const YAML_FILE = 'workspace.yaml';
    private const ASSET_TYPES = ['png' => 'png', 'jpg' => 'jpeg', 'jpeg' => 'jpeg', 'webp' => 'webp'];

    public static function export(array $workspace, ?ZipArchive $archive = null): string
    {
        $path = @tempnam(sys_get_temp_dir(), 'wombrix-');
        if ($path === false) {
            throw new RuntimeException('Workspace archive could not be created');
        }
        try {
            $archive ??= new ZipArchive();
            if ($archive->open($path, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Workspace archive could not be opened');
            }
            $document = ['version' => 1, 'tabs' => $workspace['tabs']];
            if (isset($workspace['settings'])) {
                $document['settings'] = $workspace['settings'];
                self::omitPersonalPreferences($document);
            }

            $total = 0;
            self::transformImages($document, static function ($value) use ($archive, &$total): string {
                if (!WorkspaceBackgroundImage::isValid($value)) {
                    throw new InvalidArgumentException('Invalid workspace image');
                }
                [$type, $encoded] = explode(',', $value, 2);
                $image = base64_decode($encoded);
                self::validateImage($image);
                $extension = substr($type, strlen('data:image/'), -strlen(';base64'));
                $name = 'assets/'.hash('sha256', $image).'.'.$extension;
                self::addToBudget($total, strlen($image));
                if ($archive->locateName($name) === false && !$archive->addFromString($name, $image)) {
                    throw new RuntimeException('Workspace asset could not be written');
                }
                return $name;
            });
            $yaml = Yaml::dump($document, 20, 2, Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK);
            if ($archive->numFiles >= self::MAX_ENTRIES || strlen($yaml) > self::MAX_ENTRY_BYTES) {
                throw new InvalidArgumentException('Workspace archive exceeds the limits');
            }
            if (!$archive->addFromString(self::YAML_FILE, $yaml) || !$archive->close()) {
                throw new RuntimeException('Workspace archive could not be written');
            }
            if (filesize($path) > self::MAX_ARCHIVE_BYTES) {
                throw new InvalidArgumentException('Workspace archive exceeds the limits');
            }
            return $path;
        } catch (\Throwable $error) {
            unset($archive);
            @unlink($path);
            throw $error;
        }
    }

    public static function import(string $path, ?ZipArchive $archive = null): array
    {
        $archive ??= new ZipArchive();
        if ($archive->open($path, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) {
            throw new InvalidArgumentException('Invalid ZIP container');
        }
        try {
            [$yaml, $assets] = self::readEntries($archive);
            $document = (new Parser(maxNestingLevel: 20))->parse($yaml, Yaml::PARSE_EXCEPTION_ON_INVALID_TYPE | Yaml::PARSE_EXCEPTION_ON_ALIAS);
            if (!is_array($document) || ($document['version'] ?? null) !== 1
                || array_diff(array_keys($document), ['version', 'tabs', 'settings']) !== []
                || !is_array($document['tabs'] ?? null)) {
                throw new InvalidArgumentException('Unsupported workspace package');
            }
            $total = 0;
            self::transformImages($document, static function ($reference) use ($assets, &$total): string {
                return self::resolveAsset($reference, $assets, $total);
            });
            unset($document['version']);
            self::omitPersonalPreferences($document);
            return $document;
        } catch (ParseException $error) {
            throw new InvalidArgumentException('Invalid workspace YAML', previous: $error);
        } finally {
            $archive->close();
        }
    }

    private static function omitPersonalPreferences(array &$document): void
    {
        if (is_array($document['settings'] ?? null)) {
            unset($document['settings']['locale'], $document['settings']['design']);
            if ($document['settings'] === []) {
                unset($document['settings']);
            }
        }
    }

    private static function resolveAsset(mixed $reference, array $assets, int &$total): string
    {
        if (!is_string($reference) || !isset($assets[$reference])) {
            throw new InvalidArgumentException('Asset reference could not be resolved');
        }
        [$image, $size] = $assets[$reference];
        self::addToBudget($total, $size);
        return $image;
    }

    private static function readEntries(ZipArchive $archive): array
    {
        if ($archive->numFiles > self::MAX_ENTRIES) {
            throw new InvalidArgumentException('Too many ZIP members');
        }
        $seen = [];
        $yaml = null;
        $assets = [];
        $total = 0;
        for ($index = 0; $index < $archive->numFiles; ++$index) {
            $entry = $archive->statIndex($index);
            if ($entry === false || $entry['size'] > self::MAX_ENTRY_BYTES) {
                throw new InvalidArgumentException('Invalid ZIP member size');
            }
            $name = $entry['name'];
            if (isset($seen[$name]) || $entry['encryption_method'] !== ZipArchive::EM_NONE) {
                throw new InvalidArgumentException('Invalid ZIP member');
            }
            $seen[$name] = true;
            if ($name === 'assets/' && $entry['size'] === 0) {
                continue;
            }

            $bytes = $archive->getFromIndex($index, self::MAX_ENTRY_BYTES + 1);
            if ($bytes === false || strlen($bytes) !== $entry['size']) {
                throw new InvalidArgumentException('ZIP member could not be read');
            }
            if ($name === self::YAML_FILE) {
                $yaml = $bytes;
                continue;
            }
            $assets[$name] = self::readAsset($name, $bytes, $total);
        }
        if ($yaml === null) {
            throw new InvalidArgumentException('Missing workspace.yaml');
        }
        return [$yaml, $assets];
    }

    private static function readAsset(string $name, string $bytes, int &$total): array
    {
        if (!preg_match('~\Aassets/[a-zA-Z0-9][a-zA-Z0-9._-]{0,127}\.(png|jpe?g|webp)\z~', $name, $matches)) {
            throw new InvalidArgumentException('Unexpected ZIP member path');
        }
        self::addToBudget($total, strlen($bytes));
        $image = 'data:image/'.self::ASSET_TYPES[$matches[1]].';base64,'.base64_encode($bytes);
        if (!WorkspaceBackgroundImage::isValid($image)) {
            throw new InvalidArgumentException('Invalid asset image');
        }
        self::validateImage($bytes);
        return [$image, strlen($bytes)];
    }

    private static function validateImage(string $bytes): void
    {
        [$width, $height] = getimagesizefromstring($bytes);
        if ($width > self::MAX_IMAGE_SIDE || $height > self::MAX_IMAGE_SIDE || $width * $height > self::MAX_IMAGE_PIXELS) {
            throw new InvalidArgumentException('Image dimensions exceed the limit');
        }

        set_error_handler(static function (): never {
            throw new InvalidArgumentException('Asset image could not be decoded');
        }, E_WARNING);
        try {
            imagecreatefromstring($bytes);
        } finally {
            restore_error_handler();
        }
    }

    private static function transformImages(array &$document, callable $transform): void
    {
        if (isset($document['settings']['backgroundImage'])) {
            $document['settings']['backgroundImage'] = $transform($document['settings']['backgroundImage']);
        }
        foreach ($document['tabs'] as &$tab) {
            if (!is_array($tab['brix'] ?? null)) {
                throw new InvalidArgumentException('Invalid tab contents');
            }
            foreach ($tab['brix'] as &$brix) {
                if (isset($brix['appearance']['image'])) {
                    $brix['appearance']['image'] = $transform($brix['appearance']['image']);
                }
            }
            unset($brix);
        }
        unset($tab);
    }

    private static function addToBudget(int &$total, int $length): void
    {
        $total += $length;
        if ($total > self::MAX_ASSET_BYTES) {
            throw new InvalidArgumentException('Workspace assets exceed the size limit');
        }
    }
}
