<?php

declare(strict_types=1);

namespace R3H6\FormFrontendValidation\Validation\Parsley;

use R3H6\FormFrontendValidation\Utility\FormElementUtility;
use R3H6\FormFrontendValidation\Validation\FrontendValidatorInterface;
use TYPO3\CMS\Extbase\Domain\Model\FileReference;
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;
use TYPO3\CMS\Extbase\Validation\Validator\ValidatorInterface;
use TYPO3\CMS\Form\Domain\Model\FormElements\FileUpload;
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

final class NotEmptyValidator implements FrontendValidatorInterface
{
    public function __invoke(FormRuntime $formRuntime, FormElementInterface $formElement, ?ValidatorInterface $validator = null): void
    {
        if ($formElement instanceof FileUpload && $this->hasUploadedFile($formRuntime, $formElement)) {
            // Parsley evaluates the HTML attribute as well
            $formElement->setProperty('fluidAdditionalAttributes', ['required' => null]);
            return;
        }

        FormElementUtility::addAttribute($formElement, 'data-parsley-trigger', 'change');
        FormElementUtility::addAttribute($formElement, 'data-parsley-errors-container', '#' . $formElement->getUniqueIdentifier() . '-errors');
        FormElementUtility::addAttribute($formElement, 'data-parsley-required', 'true');
        FormElementUtility::addAttribute($formElement, 'data-parsley-required-message', FormElementUtility::getErrorMessage($formRuntime, $formElement, 1221560910));
    }

    /**
     * The file input stays empty after an upload, the form keeps the file in its state.
     */
    private function hasUploadedFile(FormRuntime $formRuntime, FileUpload $formElement): bool
    {
        $value = $formRuntime[$formElement->getIdentifier()];
        return $value instanceof FileReference || ($value instanceof ObjectStorage && $value->count() > 0);
    }
}
