<?php

declare(strict_types=1);

namespace R3H6\FormFrontendValidation\Validation\ConstraintValidation;

/***
 *
 * This file is part of the "Form Frontend Validation" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

/**
 * Converts PHP regular expressions for the unicode mode of JavaScript, which
 * rejects unknown syntax instead of giving it another meaning.
 */
final class RegularExpressionConverter
{
    private const CLOSING_DELIMITERS = ['(' => ')', '[' => ']', '{' => '}', '<' => '>'];
    private const SUPPORTED_MODIFIERS = 'imsuD';

    /**
     * @return array{source: string, flags: string}|null null if JavaScript can not match the same values
     */
    public static function toJavaScript(string $expression): ?array
    {
        $expression = ltrim($expression);
        $openingDelimiter = substr($expression, 0, 1);
        $closingDelimiter = self::CLOSING_DELIMITERS[$openingDelimiter] ?? $openingDelimiter;
        $end = $closingDelimiter === '' ? false : strrpos($expression, $closingDelimiter, 1);
        if ($end === false) {
            return null;
        }

        $source = substr($expression, 1, $end - 1);
        $modifiers = rtrim(substr($expression, $end + 1));
        if (strspn($modifiers, self::SUPPORTED_MODIFIERS) !== strlen($modifiers)) {
            return null;
        }

        $isUnicode = str_contains($modifiers, 'u');
        // With the modifier "u" these include all unicode letters in PHP, but not in JavaScript
        if ($isUnicode && preg_match('/\\\\[wWbB]/', $source) === 1) {
            return null;
        }

        return [
            'source' => self::convertEscapeSequences($source, $isUnicode),
            'flags' => str_replace('D', '', $modifiers),
        ];
    }

    private static function convertEscapeSequences(string $source, bool $isUnicode): string
    {
        return (string)preg_replace_callback(
            '/\\\\([\x21-\x7e])/',
            static fn(array $match): string => match (true) {
                $isUnicode && $match[1] === 'd' => '\p{Nd}',
                $isUnicode && $match[1] === 'D' => '\P{Nd}',
                // JavaScript only allows to escape alphanumeric and syntax characters
                ctype_alnum($match[1]), str_contains('^$\\.*+?()[]{}|/', $match[1]) => $match[0],
                default => sprintf('\x%02x', ord($match[1])),
            },
            $source
        );
    }
}
