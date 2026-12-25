<?php

declare(strict_types=1);

namespace R3H6\FormFrontendValidation\Validation\ConstraintValidation;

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

final class NumberRangeValidator implements FrontendValidatorInterface
{
    public function __invoke(FormRuntime $formRuntime, FormElementInterface $formElement, ?ValidatorInterface $validator = null): void
    {
        $options = $validator->getOptions();
        $minimum = min($options['minimum'], $options['maximum']);
        $maximum = max($options['minimum'], $options['maximum']);
        $message = FormElementUtility::getErrorMessage($formRuntime, $formElement, 1221561046, [$minimum, $maximum]);

        FormElementUtility::addAttribute($formElement, 'data-validation-id', $formElement->getUniqueIdentifier());
        FormElementUtility::addAttribute($formElement, 'data-validation-number', FormElementUtility::getErrorMessage($formRuntime, $formElement, 1221563685));
        FormElementUtility::addAttribute($formElement, 'min', $minimum);
        FormElementUtility::addAttribute($formElement, 'data-validation-min', $message);
        FormElementUtility::addAttribute($formElement, 'max', $maximum);
        FormElementUtility::addAttribute($formElement, 'data-validation-max', $message);
    }
}
