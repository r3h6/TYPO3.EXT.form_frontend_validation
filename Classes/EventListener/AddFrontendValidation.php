<?php

declare(strict_types=1);

namespace R3H6\FormFrontendValidation\EventListener;

use R3H6\FormFrontendValidation\Hook\FormRenderableHook;
use TYPO3\CMS\Form\Event\BeforeRenderableIsRenderedEvent;

/***
 *
 * This file is part of the "Form Frontend Validation" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

/**
 * Replaces the "beforeRendering" hook, which TYPO3 v14 no longer calls.
 */
final class AddFrontendValidation
{
    public function __construct(private readonly FormRenderableHook $formRenderableHook) {}

    public function __invoke(BeforeRenderableIsRenderedEvent $event): void
    {
        $this->formRenderableHook->beforeRendering($event->formRuntime, $event->renderable);
    }
}
