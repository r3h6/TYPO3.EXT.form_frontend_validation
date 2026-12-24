<?php

declare(strict_types=1);

namespace R3H6\FormFrontendValidation\Validation\Parsley;

use R3H6\FormFrontendValidation\Utility\FormElementUtility;
use R3H6\FormFrontendValidation\Validation\FrontendValidatorInterface;
use TYPO3\CMS\Extbase\Validation\Validator\ValidatorInterface;
use TYPO3\CMS\Form\Domain\Model\FormElements\FormElementInterface;

/***
 *
 * This file is part of the "Form Frontend Validation" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 *  (c) 2021
 *
 ***/

final class DateRangeValidator implements FrontendValidatorInterface
{
    /**
     * Format of the validator options and of the value of HTML date inputs.
     */
    private const INPUT_FORMAT = 'Y-m-d';

    public function __invoke(FormElementInterface $formElement, ?ValidatorInterface $validator = null): void
    {
        $options = $validator->getOptions();

        $minDate = $this->createDate($options['minimum']);
        $maxDate = $this->createDate($options['maximum']);

        $displayFormat = $formElement->getProperties()['displayFormat'] ?? self::INPUT_FORMAT;
        $minError = FormElementUtility::getErrorMessage($formElement, 1521293687, [$minDate?->format($displayFormat)]);
        $maxError = FormElementUtility::getErrorMessage($formElement, 1521293686, [$maxDate?->format($displayFormat)]);

        if ($minDate && $maxDate) {
            FormElementUtility::addAttribute($formElement, 'data-parsley-range', sprintf('[%s, %s]', $minDate->format(self::INPUT_FORMAT), $maxDate->format(self::INPUT_FORMAT)));
            FormElementUtility::addAttribute($formElement, 'data-parsley-range-message', $minError . ' ' . $maxError);
        } elseif ($minDate) {
            FormElementUtility::addAttribute($formElement, 'data-parsley-min', $minDate->format(self::INPUT_FORMAT));
            FormElementUtility::addAttribute($formElement, 'data-parsley-min-message', $minError);
            $formElement->setProperty('fluidAdditionalAttributes', ['max' => null]);
        } elseif ($maxDate) {
            FormElementUtility::addAttribute($formElement, 'data-parsley-max', $maxDate->format(self::INPUT_FORMAT));
            FormElementUtility::addAttribute($formElement, 'data-parsley-max-message', $maxError);
            $formElement->setProperty('fluidAdditionalAttributes', ['min' => null]);
        }
        FormElementUtility::addAttribute($formElement, 'data-parsley-trigger', 'change');
        FormElementUtility::addAttribute($formElement, 'data-parsley-errors-container', '#' . $formElement->getUniqueIdentifier() . '-errors');
    }

    /**
     * Supports relative dates like "today" or "-18 years" as TYPO3 v14 does.
     * The form framework reports invalid dates itself on submit.
     */
    private function createDate(?string $date): ?\DateTimeImmutable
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
