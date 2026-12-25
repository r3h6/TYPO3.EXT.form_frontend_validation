<?php

declare(strict_types=1);

namespace R3H6\FormFrontendValidation\Validation\Parsley;

use R3H6\FormFrontendValidation\Utility\FormElementUtility;
use R3H6\FormFrontendValidation\Validation\ConstraintValidation\RegularExpressionConverter;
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

final class RegularExpressionValidator implements FrontendValidatorInterface
{
    public function __invoke(FormRuntime $formRuntime, FormElementInterface $formElement, ?ValidatorInterface $validator = null): void
    {
        $expression = RegularExpressionConverter::toJavaScript($validator->getOptions()['regularExpression']);
        if ($expression === null || !$this->isSupportedByParsley($expression['source'], $expression['flags'])) {
            return;
        }

        FormElementUtility::addAttribute($formElement, 'data-parsley-trigger', 'change');
        FormElementUtility::addAttribute($formElement, 'data-parsley-errors-container', '#' . $formElement->getUniqueIdentifier() . '-errors');
        FormElementUtility::addAttribute($formElement, 'data-parsley-pattern', sprintf('/%s/%s', $expression['source'], $expression['flags']));
        FormElementUtility::addAttribute($formElement, 'data-parsley-pattern-message', FormElementUtility::getErrorMessage($formRuntime, $formElement, 1221565130));
    }

    /**
     * Parsley knows neither the unicode nor the "s" flag. Without the unicode flag
     * JavaScript gives unknown syntax another meaning instead of rejecting it.
     */
    private function isSupportedByParsley(string $source, string $flags): bool
    {
        if (strspn($flags, 'im') !== strlen($flags)) {
            return false;
        }
        $hasOnlyCommonEscapeSequences = preg_match('/^(?:[^\\\\]|\\\\(?:[dDwWsSbBnrtf0-9]|x[0-9a-fA-F]{2}|[^a-zA-Z0-9]))*$/', $source) === 1;
        $sourceWithoutEscapeSequences = (string)preg_replace('/\\\\./', '_', $source);
        // POSIX classes, "]" as first character of a class, possessive quantifiers, inline options and verbs
        $hasPhpSyntax = preg_match('/\[:|\[\^?\]|[*+?}]\+|\(\?(?![:=!]|<[=!])|\(\*/', $sourceWithoutEscapeSequences) === 1;

        return $hasOnlyCommonEscapeSequences && !$hasPhpSyntax;
    }
}
