<?php

declare(strict_types=1);

namespace WomBrix;

final readonly class LocalAccounts
{
    public const OPERATOR = 'operator';

    private array $hashes;

    public function __construct(string $operatorHash, array $configured)
    {
        $hashes = [];
        if (self::isHash($operatorHash)) {
            $hashes[self::OPERATOR] = $operatorHash;
        }

        foreach ($configured as $username => $hash) {
            if ($username !== self::OPERATOR && self::isUsername($username) && is_string($hash) && self::isHash($hash)) {
                $hashes[$username] = $hash;
            }
        }
        $this->hashes = $hashes;
    }

    public static function fromDirectory(string $directory): self
    {
        $hash = trim((string) @file_get_contents($directory.'/password.hash'));
        $configured = json_decode((string) @file_get_contents($directory.'/accounts.json'), true);
        return new self($hash, is_array($configured) ? $configured : []);
    }

    public function authenticate(mixed $username, mixed $password): ?string
    {
        if (!is_string($username) || !is_string($password)) {
            return null;
        }

        $username = $username === '' ? self::OPERATOR : $username;
        $hash = $this->hashes[$username] ?? null;
        // Verify unknown accounts against the operator hash to keep failure behavior consistent.
        if (!password_verify($password, $hash ?? $this->hashes[self::OPERATOR] ?? '') || $hash === null) {
            return null;
        }

        return $username;
    }

    public function contains(string $username): bool
    {
        return isset($this->hashes[$username]);
    }

    public function fingerprint(string $username): ?string
    {
        $hash = $this->hashes[$username] ?? null;
        return $hash === null ? null : hash('sha256', $hash);
    }

    public static function isUsername(mixed $username): bool
    {
        return is_string($username) && preg_match('/\A[a-z][a-z0-9_-]{0,31}\z/', $username) === 1;
    }

    private static function isHash(string $hash): bool
    {
        return password_get_info($hash)['algo'] !== null;
    }
}
