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

final class RegularExpressionValidator implements FrontendValidatorInterface
{
    public function __invoke(FormRuntime $formRuntime, FormElementInterface $formElement, ?ValidatorInterface $validator = null): void
    {
        $expression = RegularExpressionConverter::toJavaScript($validator->getOptions()['regularExpression']);
        if ($expression === null) {
            return;
        }

        FormElementUtility::addAttribute($formElement, 'data-validation-id', $formElement->getUniqueIdentifier());
        FormElementUtility::addAttribute($formElement, 'data-validation-pattern', $expression['source']);
        FormElementUtility::addAttribute($formElement, 'data-validation-pattern-flags', $expression['flags']);
        FormElementUtility::addAttribute($formElement, 'data-validation-pattern-message', FormElementUtility::getErrorMessage($formRuntime, $formElement, 1221565130));
    }
}
