<?php

declare(strict_types=1);

namespace R3H6\FormFrontendValidation\Utility;

use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use TYPO3\CMS\Form\Domain\Model\FormElements\FormElementInterface;
use TYPO3\CMS\Form\Domain\Runtime\FormRuntime;
use TYPO3\CMS\Form\Service\TranslationService;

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

final class FormElementUtility
{
    /**
     * @param mixed $value
     */
    public static function addAttribute(FormElementInterface $formElement, string $name, $value): void
    {
        $properties = $formElement->getProperties();
        $fluidAdditionalAttributes = $properties['fluidAdditionalAttributes'] ?? [];
        $fluidAdditionalAttributes[$name] = $value;
        $formElement->setProperty('fluidAdditionalAttributes', $fluidAdditionalAttributes);
    }

    /**
     * @param array<mixed>|null $arguments
     */
    public static function getErrorMessage(FormRuntime $formRuntime, FormElementInterface $formElement, int $code, ?array $arguments = null): string
    {
        $validationErrors = $formElement->getProperties()['validationErrorMessages'] ?? null;
        if (is_array($validationErrors)) {
            foreach ($validationErrors as $validationError) {
                if ((int)$validationError['code'] === $code) {
                    return is_array($arguments) ? vsprintf($validationError['message'], $arguments) : $validationError['message'];
                }
            }
        }
        // Prefers the translation files of the form, as the form framework does for errors of the server
        return GeneralUtility::makeInstance(TranslationService::class)->translateFormElementError(
            $formElement,
            $code,
            $arguments ?? [],
            (string)LocalizationUtility::translate('validation.error.' . $code, 'Form', $arguments),
            $formRuntime
        );
    }
}
