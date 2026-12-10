<?php

declare(strict_types=1);

namespace WomBrix;

final class UiLanguage
{
    private const DEFAULT = 'de';

    private const NAMES = ['de' => 'Deutsch', 'en' => 'English'];

    private const DIRECTIONS = ['de' => 'ltr', 'en' => 'ltr'];

    private const MESSAGES = [
        'de' => [
            'auth.language' => 'Sprache der Anmeldung',
            'auth.username' => 'Benutzername',
            'auth.password' => 'Passwort',
            'auth.sign_in' => 'Anmelden',
            'auth.sign_in_failed' => 'Anmeldung fehlgeschlagen.',
            'auth.logout' => 'Abmelden',
            'error.https_required' => 'HTTPS ist erforderlich.',
            'error.desktop_not_configured' => 'Der Zugang zu WomBrix ist noch nicht eingerichtet.',
            'error.sign_in_required' => 'Bitte melde dich an.',
            'error.csrf' => 'Die Sitzung ist ungültig. Lade die Seite neu.',
            'error.not_found' => 'Diese Seite wurde nicht gefunden.',
            'error.method_not_allowed' => 'Diese Aktion ist für die Seite nicht verfügbar.',
        ],
        'en' => [
            'auth.language' => 'Sign-in language',
            'auth.username' => 'Username',
            'auth.password' => 'Password',
            'auth.sign_in' => 'Sign in',
            'auth.sign_in_failed' => 'Sign-in failed.',
            'auth.logout' => 'Log out',
            'error.https_required' => 'HTTPS is required.',
            'error.desktop_not_configured' => 'Access to WomBrix has not been configured yet.',
            'error.sign_in_required' => 'Please sign in.',
            'error.csrf' => 'Your session is invalid. Reload the page.',
            'error.not_found' => 'This page was not found.',
            'error.method_not_allowed' => 'This action is unavailable on this page.',
        ],
    ];

    public static function names(): array
    {
        return self::NAMES;
    }

    public static function isSupported(mixed $locale): bool
    {
        return is_string($locale) && isset(self::MESSAGES[$locale]);
    }

    public static function normalize(mixed $locale): string
    {
        return self::isSupported($locale) ? $locale : self::DEFAULT;
    }

    public static function attributes(string $locale): string
    {
        return 'lang="'.$locale.'" dir="'.self::DIRECTIONS[$locale].'"';
    }

    public static function text(string $locale, string $key): string
    {
        return self::MESSAGES[$locale][$key];
    }

    public static function html(string $locale, string $key): string
    {
        return htmlspecialchars(self::text($locale, $key), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
