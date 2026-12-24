<?php

declare(strict_types=1);

namespace R3H6\FormFrontendValidation\Tests\Unit\Validation\ConstraintValidation;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use R3H6\FormFrontendValidation\Validation\ConstraintValidation\RegularExpressionConverter;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/***
 *
 * This file is part of the "Form Frontend Validation" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

final class RegularExpressionConverterTest extends UnitTestCase
{
    #[Test]
    #[DataProvider('supportedExpressionsProvider')]
    public function convertsSupportedExpressions(string $expression, string $source, string $flags): void
    {
        self::assertSame(['source' => $source, 'flags' => $flags], RegularExpressionConverter::toJavaScript($expression));
    }

    /**
     * @return \Generator<string, array{string, string, string}>
     */
    public static function supportedExpressionsProvider(): \Generator
    {
        yield 'slashes' => ['/^\d+$/', '^\d+$', ''];
        yield 'other delimiter' => ['#^a/b$#', '^a/b$', ''];
        yield 'bracket delimiters' => ['{^a{2}$}', '^a{2}$', ''];
        yield 'supported modifiers' => ['/a/imsD', 'a', 'ims'];
        yield 'escaped syntax characters' => ['/\.\/\\\\/', '\.\/\\\\', ''];
        yield 'escaped literal characters' => ['/[\w\-]+\@/', '[\w\x2d]+\x40', ''];
        yield 'unicode digits' => ['/^\d\D$/u', '^\p{Nd}\P{Nd}$', 'u'];
    }

    #[Test]
    #[DataProvider('unsupportedExpressionsProvider')]
    public function rejectsUnsupportedExpressions(string $expression): void
    {
        self::assertNull(RegularExpressionConverter::toJavaScript($expression));
    }

    /**
     * @return \Generator<string, array{string}>
     */
    public static function unsupportedExpressionsProvider(): \Generator
    {
        yield 'empty' => [''];
        yield 'missing delimiter' => ['/a'];
        yield 'extended syntax' => ['/a b/x'];
        yield 'unicode word characters' => ['/^\w+$/u'];
    }
}
