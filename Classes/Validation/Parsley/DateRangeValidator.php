<?php

declare(strict_types=1);

namespace R3H6\FormFrontendValidation\Validation\Parsley;

use R3H6\FormFrontendValidation\Utility\DateUtility;
use R3H6\FormFrontendValidation\Utility\FormElementUtility;
use R3H6\FormFrontendValidation\Validation\FrontendValidatorInterface;
use TYPO3\CMS\Extbase\Validation\Validator\ValidatorInterface;
use TYPO3\CMS\Form\Domain\Model\FormElements\FormElementInterface;
use TYPO3\CMS\Form\Domain\Runtime\FormRuntime;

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
    public function __invoke(FormRuntime $formRuntime, FormElementInterface $formElement, ?ValidatorInterface $validator = null): void
    {
        $options = $validator->getOptions();

        $minDate = DateUtility::createDate($options['minimum']);
        $maxDate = DateUtility::createDate($options['maximum']);

        $displayFormat = $formElement->getProperties()['displayFormat'] ?? DateUtility::INPUT_FORMAT;
        $minError = FormElementUtility::getErrorMessage($formRuntime, $formElement, 1521293687, [$minDate?->format($displayFormat)]);
        $maxError = FormElementUtility::getErrorMessage($formRuntime, $formElement, 1521293686, [$maxDate?->format($displayFormat)]);

        if ($minDate && $maxDate) {
            FormElementUtility::addAttribute($formElement, 'data-parsley-range', sprintf('[%s, %s]', $minDate->format(DateUtility::INPUT_FORMAT), $maxDate->format(DateUtility::INPUT_FORMAT)));
            FormElementUtility::addAttribute($formElement, 'data-parsley-range-message', $minError . ' ' . $maxError);
        } elseif ($minDate) {
            FormElementUtility::addAttribute($formElement, 'data-parsley-min', $minDate->format(DateUtility::INPUT_FORMAT));
            FormElementUtility::addAttribute($formElement, 'data-parsley-min-message', $minError);
            $formElement->setProperty('fluidAdditionalAttributes', ['max' => null]);
        } elseif ($maxDate) {
            FormElementUtility::addAttribute($formElement, 'data-parsley-max', $maxDate->format(DateUtility::INPUT_FORMAT));
            FormElementUtility::addAttribute($formElement, 'data-parsley-max-message', $maxError);
            $formElement->setProperty('fluidAdditionalAttributes', ['min' => null]);
        }
        FormElementUtility::addAttribute($formElement, 'data-parsley-trigger', 'change');
        FormElementUtility::addAttribute($formElement, 'data-parsley-errors-container', '#' . $formElement->getUniqueIdentifier() . '-errors');
    }
}
