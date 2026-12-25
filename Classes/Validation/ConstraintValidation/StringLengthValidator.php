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

final class StringLengthValidator implements FrontendValidatorInterface
{
    public function __invoke(FormRuntime $formRuntime, FormElementInterface $formElement, ?ValidatorInterface $validator = null): void
    {
        FormElementUtility::addAttribute($formElement, 'data-validation-id', $formElement->getUniqueIdentifier());

        $options = $validator->getOptions();
        $minimum = (int)$options['minimum'];
        // The core validator defaults to PHP_INT_MAX when no maximum is configured.
        $maximum = (int)$options['maximum'] === PHP_INT_MAX ? 0 : (int)$options['maximum'];

        if ($minimum) {
            FormElementUtility::addAttribute($formElement, 'minlength', $minimum);
        }
        if ($maximum) {
            FormElementUtility::addAttribute($formElement, 'maxlength', $maximum);
        }

        if ($minimum && $maximum) {
            FormElementUtility::addAttribute($formElement, 'data-validation-length', FormElementUtility::getErrorMessage($formRuntime, $formElement, 1428504122, [$minimum, $maximum]));
        } elseif ($minimum) {
            FormElementUtility::addAttribute($formElement, 'data-validation-length', FormElementUtility::getErrorMessage($formRuntime, $formElement, 1238108068, [$minimum]));
        } elseif ($maximum) {
            FormElementUtility::addAttribute($formElement, 'data-validation-length', FormElementUtility::getErrorMessage($formRuntime, $formElement, 1238108069, [$maximum]));
        }
    }
}
