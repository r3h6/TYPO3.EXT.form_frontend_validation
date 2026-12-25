<?php

declare(strict_types=1);

namespace R3H6\FormFrontendValidation\Validation\ConstraintValidation;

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
 ***/

final class DateRangeValidator implements FrontendValidatorInterface
{
    public function __invoke(FormRuntime $formRuntime, FormElementInterface $formElement, ?ValidatorInterface $validator = null): void
    {
        FormElementUtility::addAttribute($formElement, 'data-validation-id', $formElement->getUniqueIdentifier());

        $options = $validator->getOptions();
        $displayFormat = $formElement->getProperties()['displayFormat'] ?? DateUtility::INPUT_FORMAT;

        $minimum = DateUtility::createDate($options['minimum']);
        if ($minimum !== null) {
            FormElementUtility::addAttribute($formElement, 'min', $minimum->format(DateUtility::INPUT_FORMAT));
            FormElementUtility::addAttribute($formElement, 'data-validation-min', FormElementUtility::getErrorMessage($formRuntime, $formElement, 1521293687, [$minimum->format($displayFormat)]));
        }

        $maximum = DateUtility::createDate($options['maximum']);
        if ($maximum !== null) {
            FormElementUtility::addAttribute($formElement, 'max', $maximum->format(DateUtility::INPUT_FORMAT));
            FormElementUtility::addAttribute($formElement, 'data-validation-max', FormElementUtility::getErrorMessage($formRuntime, $formElement, 1521293686, [$maximum->format($displayFormat)]));
        }
    }
}
