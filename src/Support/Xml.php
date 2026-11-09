<?php

namespace WiserWebSolutions\Lobbyist\Support;

use RuntimeException;

/** Shared XML value decoding; provider schemas stay in their driver packages. */
final class Xml
{
    /** @return array<string, mixed> */
    public static function xmlArray(string $xml): array
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $document = simplexml_load_string($xml, options: LIBXML_NONET);
            if ($document === false) {
                throw new RuntimeException('Malformed federal XML document.');
            }
            $payload = self::xmlValue($document);

            return is_array($payload) ? $payload : [];
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    /** @return list<array<string, mixed>> */
    public static function items(mixed $value, string $wrapper = 'item'): array
    {
        if (! is_array($value) || $value === []) {
            return [];
        }
        $value = $value[$wrapper] ?? $value;
        if (! is_array($value) || $value === []) {
            return [];
        }

        return array_is_list($value) ? $value : [$value];
    }

    private static function xmlValue(\SimpleXMLElement $element): mixed
    {
        $attributes = [];
        foreach ($element->attributes() as $key => $value) {
            $attributes[$key] = (string) $value;
        }
        $groups = [];
        foreach ($element->children() as $key => $child) {
            $groups[$key][] = self::xmlValue($child);
        }
        if ($groups === []) {
            $text = trim((string) $element);

            return $attributes === [] ? ($text === '' ? null : $text) : ['@attributes' => $attributes, 0 => $text];
        }
        $result = $attributes === [] ? [] : ['@attributes' => $attributes];
        foreach ($groups as $key => $values) {
            $result[$key] = count($values) === 1 ? $values[0] : $values;
        }

        return $result;
    }
}
