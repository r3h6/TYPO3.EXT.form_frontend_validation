<?php

defined('TYPO3') || die('Access denied.');

\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addStaticFile('form_frontend_validation', 'Configuration/TypoScript/Parsley', 'Form Validation "Parsley"');
\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addStaticFile('form_frontend_validation', 'Configuration/TypoScript/Parsley/JavaScript', 'Form Validation "Parsley JavaScript"');
\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addStaticFile('form_frontend_validation', 'Configuration/TypoScript/Parsley/jQuery', 'Form Validation "jQuery"');
\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addStaticFile('form_frontend_validation', 'Configuration/TypoScript/Parsley/Styles', 'Form Validation "Parsley Styles"');
\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addStaticFile('form_frontend_validation', 'Configuration/TypoScript/ConstraintValidation', 'Form Validation "Constraint Validation API"');
\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addStaticFile('form_frontend_validation', 'Configuration/TypoScript/ConstraintValidation/JavaScript', 'Form Validation "Constraint Validation API JavaScript"');
\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addStaticFile('form_frontend_validation', 'Configuration/TypoScript/ConstraintValidationInline/JavaScript', 'Form Validation "Constraint Validation API Inline Errors JavaScript"');
\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addStaticFile('form_frontend_validation', 'Configuration/TypoScript/ConstraintValidationInline/Styles', 'Form Validation "Constraint Validation API Inline Errors Styles"');
