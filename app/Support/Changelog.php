<?php

namespace App\Support;

/**
 * Release notes (resources/data/changelog.json).
 * A change marked "audience": "owner" is about the owner panel: it is shown only in the owner panel,
 * never on the public "What's new" page or inside a school's software.
 */
class Changelog
{
    public const TYPES = ['new' => 'New', 'improved' => 'Improved', 'fixed' => 'Fixed'];

    /** Every release with every change, newest first (owner panel, update packages). */
    public static function all(): array
    {
        static $all;

        return $all ??= json_decode((string) @file_get_contents(resource_path('data/changelog.json')), true)['releases'] ?? [];
    }

    /** Releases with only the changes schools see; releases with no such change are left out. */
    public static function releases(): array
    {
        $out = [];
        foreach (self::all() as $r) {
            $r['changes'] = array_values(array_filter($r['changes'], fn ($c) => self::isPublic($c)));
            if ($r['changes']) {
                $out[] = $r;
            }
        }

        return $out;
    }

    public static function latest(): ?array
    {
        return self::releases()[0] ?? null;
    }

    public static function isPublic(array $change): bool
    {
        return ($change['audience'] ?? 'school') !== 'owner';
    }

    /** Text in the current language (Hindi falls back to English). */
    public static function text(array $item): string
    {
        return app()->getLocale() === 'hi' && ! empty($item['hi']) ? $item['hi'] : ($item['en'] ?? '');
    }
}
