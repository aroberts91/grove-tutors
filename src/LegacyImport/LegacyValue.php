<?php

declare(strict_types=1);

namespace App\LegacyImport;

/**
 * Reads the encodings the Joomla/TutorZone tables used: empty strings and zero dates for "no value", unix timestamps,
 * JSON and comma-separated lists in text columns, money as decimals.
 */
final readonly class LegacyValue
{
    private const string TIMEZONE = 'Europe/London';

    public static function text(?string $value): ?string
    {
        $value = null === $value ? null : trim($value);

        return null === $value || '' === $value ? null : $value;
    }

    public static function date(?string $value): ?\DateTimeImmutable
    {
        $value = self::text($value);
        if (null === $value || str_starts_with($value, '0000-00-00')) {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', substr($value, 0, 10), new \DateTimeZone(self::TIMEZONE));
        if (false === $date) {
            throw UnmappedLegacyValue::for('date', $value);
        }

        return $date;
    }

    public static function dateTime(?string $value): ?\DateTimeImmutable
    {
        $value = self::text($value);
        if (null === $value || str_starts_with($value, '0000-00-00')) {
            return null;
        }

        return new \DateTimeImmutable($value, new \DateTimeZone(self::TIMEZONE));
    }

    /**
     * Legacy pages wrote and displayed these timestamps in UK time, so the calendar date is taken in Europe/London.
     */
    public static function dateFromUnix(int|string|null $value): ?\DateTimeImmutable
    {
        if (null === $value || '' === $value || 0 === (int)$value) {
            return null;
        }

        $date = (new \DateTimeImmutable('@' . (int)$value))->setTimezone(new \DateTimeZone(self::TIMEZONE));

        return $date->setTime(0, 0);
    }

    /**
     * @return list<string>
     */
    public static function jsonList(?string $value, string $field): array
    {
        $value = self::text($value);
        if (null === $value) {
            return [];
        }

        try {
            $decoded = json_decode($value, true, flags: \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw UnmappedLegacyValue::for($field, $value);
        }
        if (!\is_array($decoded) || !array_is_list($decoded)) {
            throw UnmappedLegacyValue::for($field, $value);
        }

        return array_map(static fn (mixed $item): string => \is_scalar($item) ? (string)$item : throw UnmappedLegacyValue::for($field, $value), $decoded);
    }

    /**
     * @return list<string>
     */
    public static function csvList(?string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string)$value)), static fn (string $item): bool => '' !== $item));
    }

    /**
     * Converts a decimal amount ("27.50") to integer pence without going through floats.
     */
    public static function pence(?string $value): ?int
    {
        $value = self::text($value);
        if (null === $value) {
            return null;
        }
        if (1 !== preg_match('/^(-?)(\d+)(?:\.(\d{1,2}))?$/', $value, $parts)) {
            throw UnmappedLegacyValue::for('money', $value);
        }

        $pence = (int)$parts[2] * 100 + (int)str_pad($parts[3] ?? '0', 2, '0');

        return '-' === $parts[1] ? -$pence : $pence;
    }

    public static function bool(?string $value): ?bool
    {
        return match (self::text($value)) {
            null    => null,
            '0'     => false,
            default => true,
        };
    }

    public static function int(?string $value): ?int
    {
        $value = self::text($value);

        return null === $value ? null : (int)$value;
    }
}
