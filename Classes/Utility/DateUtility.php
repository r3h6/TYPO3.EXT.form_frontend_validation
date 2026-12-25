<?php

declare(strict_types=1);

namespace R3H6\FormFrontendValidation\Utility;

/***
 *
 * This file is part of the "Form Frontend Validation" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

final class DateUtility
{
    /**
     * Format of the validator options and of the value of HTML date inputs.
     */
    public const INPUT_FORMAT = 'Y-m-d';

    /**
     * Supports relative dates like "today" or "-18 years" as TYPO3 v14 does.
     * The form framework reports invalid dates itself on submit.
     */
    public static function createDate(?string $date): ?\DateTimeImmutable
    {
        if ($date === null || $date === '') {
            return null;
        }
        $absoluteDate = \DateTimeImmutable::createFromFormat(self::INPUT_FORMAT, $date);
        if ($absoluteDate !== false) {
            return $absoluteDate;
        }
        $timestamp = strtotime($date);
        return $timestamp === false ? null : (new \DateTimeImmutable())->setTimestamp($timestamp);
    }
}
