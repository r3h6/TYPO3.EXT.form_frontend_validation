<?php

declare(strict_types=1);

namespace R3H6\FormFrontendValidation\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Crypto\HashService;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Form\Security\HashScope;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/***
 *
 * This file is part of the "Form Frontend Validation" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

// TYPO3 v14 deprecates the registration of form YAML files in TypoScript
#[IgnoreDeprecations]
final class FormRenderingTest extends FunctionalTestCase
{
    private const FIXTURES = 'EXT:form_frontend_validation/Tests/Functional/Fixtures/';
    private const TYPOSCRIPT = 'EXT:form_frontend_validation/Configuration/TypoScript/Parsley/';
    private const CONSTRAINT_VALIDATION_TYPOSCRIPT = 'EXT:form_frontend_validation/Configuration/TypoScript/ConstraintValidation/';

    protected array $coreExtensionsToLoad = ['form'];

    protected array $testExtensionsToLoad = ['r3h6/form-frontend-validation'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->getConnectionPool()->getConnectionForTable('pages')->insert('pages', [
            'uid' => 1,
            'pid' => 0,
            'title' => 'Root',
            'slug' => '/',
            'doktype' => 1,
            'is_siteroot' => 1,
        ]);
    }

    #[Test]
    public function validatorsAreRenderedAsParsleyAttributes(): void
    {
        $this->setUpSiteWithStaticTemplates();

        $this->assertAttributes(self::parsleyAttributes(), $this->renderPage());
    }

    /**
     * @return \Generator<string, array{string, array<string, string>}>
     */
    private static function parsleyAttributes(): \Generator
    {
        yield 'NotEmpty' => ['required', [
            'data-parsley-required' => 'true',
            'data-parsley-required-message' => 'This field is mandatory.',
            'data-parsley-errors-container' => '#validation-1-required-errors',
        ]];
        yield 'StringLength' => ['length', [
            'data-parsley-length' => '[5, 10]',
            'data-parsley-length-message' => 'Your text must be a minimum of 5 characters in length and no longer than 10.',
        ]];
        yield 'StringLength with minimum' => ['length-minimum', [
            'data-parsley-length' => '',
            'data-parsley-minlength' => '5',
            'data-parsley-minlength-message' => 'You must enter text which is longer than 5 characters.',
        ]];
        yield 'Message of the form' => ['translated', ['data-parsley-minlength-message' => 'Please enter 5 characters or more.']];
        yield 'StringLength with maximum' => ['length-maximum', [
            'data-parsley-maxlength' => '10',
            'data-parsley-maxlength-message' => 'You must enter text which is no longer than 10 characters.',
        ]];
        yield 'Alphanumeric' => ['alphanumeric', ['data-parsley-type' => 'alphanum']];
        yield 'RegularExpression' => ['regex', ['data-parsley-pattern' => '/zzz/']];
        yield 'RegularExpression with other delimiter and modifiers' => ['regex-delimiter', ['data-parsley-pattern' => '/^a/b$/i']];
        yield 'RegularExpression with escape sequences' => ['regex-escaped', ['data-parsley-pattern' => '/^\d+\/\d+$/']];
        yield 'RegularExpression with unicode modifier' => ['regex-unicode', ['data-parsley-pattern' => '']];
        yield 'RegularExpression with POSIX class' => ['regex-posix', ['data-parsley-pattern' => '']];
        yield 'RegularExpression with extended syntax' => ['regex-unsupported', ['data-parsley-pattern' => '']];
        yield 'Integer' => ['integer', ['data-parsley-type' => 'integer']];
        yield 'Float' => ['float', ['data-parsley-pattern' => '/^(?=.*\.)[0-9.e+-]+$/']];
        yield 'EmailAddress' => ['email', ['data-parsley-type' => 'email']];
        yield 'Number' => ['number', ['data-parsley-type' => 'number', 'step' => 'any']];
        yield 'Number with step' => ['number-step', ['step' => '5']];
        yield 'Number with Integer' => ['number-integer', ['step' => '1']];
        yield 'NumberRange' => ['range', ['data-parsley-range' => '[5, 10]']];
        yield 'NumberRange with decimals' => ['range-decimal', ['data-parsley-range' => '[0.5, 2.5]']];
        yield 'DateRange with maximum' => ['date-maximum', [
            'data-parsley-max' => '2024-11-30',
            'data-parsley-max-message' => 'You must select a date before 30.11.2024.',
        ]];
        yield 'DateRange with minimum' => ['date-minimum', [
            'data-parsley-min' => '2024-11-01',
            'data-parsley-min-message' => 'You must select a date after 01.11.2024.',
        ]];
        yield 'DateRange with minimum and maximum' => ['date-range', [
            'data-parsley-range' => '[2024-11-01, 2024-11-30]',
            'data-parsley-range-message' => 'You must select a date after 01.11.2024. You must select a date before 30.11.2024.',
        ]];
        yield 'DateRange with relative date' => ['date-relative', [
            'data-parsley-range' => '[2024-01-01, 2024-11-30]',
            'data-parsley-range-message' => 'You must select a date after 01.01.2024. You must select a date before 30.11.2024.',
        ]];
        yield 'DateRange with invalid date' => ['date-invalid', [
            'data-parsley-range' => '',
            'data-parsley-min' => '',
            'data-parsley-max' => '2024-11-30',
        ]];
        yield 'Count' => ['count-0', [
            'data-parsley-mincheck' => '2',
            'data-parsley-maxcheck' => '3',
            'data-parsley-mincheck-message' => 'You must select between 2 to 3 elements.',
            'data-parsley-maxcheck-message' => 'You must select between 2 to 3 elements.',
        ]];
        yield 'Count with minimum' => ['count-minimum-0', [
            'data-parsley-mincheck' => '2',
            'data-parsley-maxcheck' => '',
            'data-parsley-mincheck-message' => 'You must select between 2 to ∞ elements.',
        ]];
        yield 'Count with maximum' => ['count-maximum-0', [
            'data-parsley-maxcheck' => '3',
            'data-parsley-maxcheck-message' => 'You must select between 0 to 3 elements.',
        ]];
        yield 'Count on file upload' => ['files', ['data-parsley-mincheck' => '']];
        yield 'NotEmpty on file upload' => ['file', ['data-parsley-required' => 'true', 'required' => 'required']];
        yield 'AdvancedPassword' => ['password', ['data-parsley-equalto' => '#validation-1-password-confirmation']];
    }

    #[Test]
    public function fieldIsRenderedWithErrorContainerAndCoreMarkup(): void
    {
        $this->setUpSiteWithStaticTemplates();

        $page = $this->renderPage();

        $this->findOne($page, '//form[@data-parsley-validate]');
        $this->findOne($page, '//*[@id="validation-1-required-errors"]');
        $this->findOne($page, '//label[@for="validation-1-required" and @class="form-label"]');
        $this->findOne($page, '//*[@class="form-text" and text()="Some description"]');
    }

    #[Test]
    public function fieldKeepsAccessibleMarkupOfTypo3V14(): void
    {
        if ((new Typo3Version())->getMajorVersion() < 14) {
            self::markTestSkipped('TYPO3 v13 renders the legacy markup.');
        }
        $this->setUpSiteWithStaticTemplates();

        $page = $this->renderPage();

        $this->findOne($page, '//label[@for="validation-1-required"]/span[@class="required"]');
        $this->findOne($page, '//*[@id="validation-1-required-desc" and text()="Some description"]');
        $this->findOne($page, '//fieldset[legend[normalize-space()="Count"]]//*[@id="validation-1-count-0"]');
        $this->findOne($page, '//fieldset//*[@id="validation-1-count-errors"]');
    }

    #[Test]
    #[DataProvider('invalidElementsProvider')]
    public function submittedFormRendersOneErrorContainerPerField(string $element): void
    {
        $this->setUpSiteWithStaticTemplates();

        $page = $this->submitInvalidForm();

        $this->findOne($page, sprintf('//*[@id="validation-1-%s-errors"]', $element));
        $this->findOne($page, sprintf('//*[@role="alert" and (@id="validation-1-%1$s-errors" or following-sibling::*[@id="validation-1-%1$s-errors"])]', $element));
    }

    /**
     * @return \Generator<string, array{string}>
     */
    public static function invalidElementsProvider(): \Generator
    {
        yield 'field' => ['required'];
        yield 'fieldset' => ['count'];
    }

    #[Test]
    public function uploadedFileIsNotRequiredAgain(): void
    {
        $this->setUpSiteWithStaticTemplates();
        $page = $this->renderPage();
        $name = 'tx_form_formframework[validation-1][file][submittedFile][resourcePointer]';
        $request = $this->createSubmitRequest($page, [
            urlencode($name) . '=' . urlencode($this->createResourcePointer()),
            ...$this->getFieldValues($page),
        ]);
        $page = $this->renderPage($request);

        $this->findOne($page, '//*[@id="validation-1-file-file-reference"]');
        $input = $this->findOne($page, '//*[@id="validation-1-file"]');
        self::assertFalse($input->hasAttribute('data-parsley-required'));
        self::assertFalse($input->hasAttribute('required'));
    }

    #[Test]
    public function siteSetAddsValidationAndAssets(): void
    {
        $this->setUpSiteWithSet([]);

        $page = $this->renderPage();

        $this->findOne($page, '//*[@id="validation-1-required" and @data-parsley-required]');
        $this->findOne($page, '//script[contains(@src, "jquery.min.js")]/following::script[contains(@src, "parsley.min.js")]');
        self::assertCount(0, $this->query($page, '//script[@external or @disablecompression or @excludefromconcatenation]'));
        self::assertStringContainsString('.parsley-errors-list', (string)$page->document->textContent);
    }

    #[Test]
    public function siteSetAssetsCanBeDisabled(): void
    {
        $this->setUpSiteWithSet([
            'formFrontendValidation.parsley' => false,
            'formFrontendValidation.jquery' => false,
            'formFrontendValidation.styles' => false,
        ]);

        $page = $this->renderPage();

        $this->findOne($page, '//*[@id="validation-1-required" and @data-parsley-required]');
        self::assertCount(0, $this->query($page, '//script[@src]'));
        self::assertStringNotContainsString('.parsley-errors-list', (string)$page->document->textContent);
    }

    /**
     * @param array<string, string> $colors
     * @param list<string> $expectedDeclarations
     */
    #[Test]
    #[DataProvider('colorsProvider')]
    public function siteSetColorsAreAdjustable(string $set, string $staticTemplate, array $colors, array $expectedDeclarations): void
    {
        $this->setUpSiteWithSet($colors, $set);

        $this->assertStyleDeclarations($expectedDeclarations, $this->renderPage());
    }

    /**
     * @param array<string, string> $colors
     * @param list<string> $expectedDeclarations
     */
    #[Test]
    #[DataProvider('colorsProvider')]
    public function staticTemplateColorsAreAdjustable(string $set, string $staticTemplate, array $colors, array $expectedDeclarations): void
    {
        $this->setUpSiteWithStaticStyles($staticTemplate, $colors);

        $this->assertStyleDeclarations($expectedDeclarations, $this->renderPage());
    }

    /**
     * @return \Generator<string, array{string, string, array<string, string>, list<string>}>
     */
    public static function colorsProvider(): \Generator
    {
        $parsley = ['form-frontend-validation/parsley', 'Parsley/Styles'];
        yield 'Parsley with default colors' => [...$parsley, [], [
            'color: #B94A48;',
            'background-color: #F2DEDE;',
            'border: 1px solid #EED3D7;',
            'color: #B94A48;',
        ]];
        yield 'Parsley with custom colors' => [...$parsley, [
            'formFrontendValidation.colors.text' => '#111111',
            'formFrontendValidation.colors.background' => '#222222',
            'formFrontendValidation.colors.border' => '#333333',
        ], [
            'color: #111111;',
            'background-color: #222222;',
            'border: 1px solid #333333;',
            'color: #111111;',
        ]];

        $inlineErrors = ['form-frontend-validation/constraint-validation-inline', 'ConstraintValidationInline/Styles'];
        yield 'Inline errors with default colors' => [...$inlineErrors, [], [
            'border-color: #B94A48;',
            'color: #B94A48;',
        ]];
        yield 'Inline errors with custom colors' => [...$inlineErrors, [
            'formFrontendValidation.constraintValidationInline.colors.text' => '#111111',
            'formFrontendValidation.constraintValidationInline.colors.border' => '#333333',
        ], [
            'border-color: #333333;',
            'color: #111111;',
        ]];
    }

    #[Test]
    public function validatorsAreRenderedAsConstraintAttributes(): void
    {
        $this->setUpSiteWithConstraintValidationTemplates();

        $this->assertAttributes(self::constraintAttributes(), $this->renderPage());
    }

    /**
     * @return \Generator<string, array{string, array<string, string>}>
     */
    private static function constraintAttributes(): \Generator
    {
        yield 'NotEmpty' => ['required', [
            'required' => 'required',
            'data-validation-id' => 'validation-1-required',
            'data-validation-required' => 'This field is mandatory.',
        ]];
        yield 'NotEmpty on checkbox group' => ['count-required-0', [
            'required' => '',
            'data-validation-id' => 'validation-1-count-required',
            'data-validation-required' => 'This field is mandatory.',
        ]];
        yield 'StringLength' => ['length', [
            'minlength' => '5',
            'maxlength' => '10',
            'data-validation-length' => 'Your text must be a minimum of 5 characters in length and no longer than 10.',
        ]];
        yield 'StringLength with minimum' => ['length-minimum', [
            'minlength' => '5',
            'maxlength' => '',
            'data-validation-length' => 'You must enter text which is longer than 5 characters.',
        ]];
        yield 'Message of the form' => ['translated', ['data-validation-length' => 'Please enter 5 characters or more.']];
        yield 'StringLength with maximum' => ['length-maximum', [
            'minlength' => '',
            'maxlength' => '10',
            'data-validation-length' => 'You must enter text which is no longer than 10 characters.',
        ]];
        yield 'Alphanumeric' => ['alphanumeric', ['data-validation-alphanumeric' => 'You can only enter letters or digits.']];
        yield 'RegularExpression' => ['regex', [
            'data-validation-pattern' => 'zzz',
            'data-validation-pattern-flags' => '',
            'data-validation-pattern-message' => 'You must enter a valid value. Please refer to the description of this field.',
        ]];
        yield 'RegularExpression not supported by JavaScript' => ['regex-unsupported', ['data-validation-pattern' => '']];
        yield 'Integer' => ['integer', ['data-validation-integer' => 'You must enter a valid number.']];
        yield 'Float' => ['float', ['data-validation-float' => 'You must enter a valid floating point number.']];
        yield 'EmailAddress' => ['text-email', ['data-validation-email' => 'You must enter a valid email address.']];
        yield 'Number' => ['number', [
            'step' => 'any',
            'data-validation-number' => 'You must enter a valid number.',
        ]];
        yield 'Number with step' => ['number-step', ['step' => '5']];
        yield 'NumberRange' => ['text-range', [
            'min' => '5',
            'max' => '10',
            'data-validation-number' => 'You must enter a valid number.',
            'data-validation-min' => 'You must enter a valid number between 5 and 10.',
            'data-validation-max' => 'You must enter a valid number between 5 and 10.',
        ]];
        yield 'DateRange' => ['date-range', [
            'min' => '2024-11-01',
            'max' => '2024-11-30',
            'data-validation-min' => 'You must select a date after 01.11.2024.',
            'data-validation-max' => 'You must select a date before 30.11.2024.',
        ]];
        yield 'DateRange with maximum' => ['date-maximum', [
            'min' => '',
            'max' => '2024-11-30',
        ]];
        yield 'DateRange with relative date' => ['date-relative', ['min' => '2024-01-01']];
        yield 'DateRange with invalid date' => ['date-invalid', [
            'min' => '',
            'max' => '2024-11-30',
        ]];
        yield 'Count' => ['count-0', [
            'data-validation-count-min' => '2',
            'data-validation-count-max' => '3',
            'data-validation-count' => 'You must select between 2 to 3 elements.',
        ]];
        yield 'Count with minimum' => ['count-minimum-0', [
            'data-validation-count-max' => '',
            'data-validation-count' => 'You must select between 2 to ∞ elements.',
        ]];
        yield 'Count with maximum' => ['count-maximum-0', [
            'data-validation-count-min' => '',
            'data-validation-count' => 'You must select between 0 to 3 elements.',
        ]];
        yield 'AdvancedPassword' => ['password', [
            'data-validation-id' => 'validation-1-password',
            'data-validation-confirmation' => 'Password does not match confirmation',
        ]];
    }

    #[Test]
    public function constraintValidationSiteSetAddsValidationAndScript(): void
    {
        $this->setUpSiteWithSet([], 'form-frontend-validation/constraint-validation');

        $page = $this->renderPage();

        $this->findOne($page, '//form[@data-validation and not(@data-parsley-validate)]');
        $this->findOne($page, '//*[@id="validation-1-required" and @data-validation-required and not(@data-parsley-required)]');
        $this->findOne($page, '//script[@src]');
        $this->findOne($page, '//script[contains(@src, "ConstraintValidation.js") and @defer]');
        self::assertStringNotContainsString('.form-validation-error', (string)$page->document->textContent);
    }

    #[Test]
    public function inlineErrorsSiteSetExtendsConstraintValidation(): void
    {
        $this->setUpSiteWithSet([], 'form-frontend-validation/constraint-validation-inline');

        $page = $this->renderPage();

        $this->findOne($page, '//form[@data-validation]');
        $this->findOne($page, '//script[contains(@src, "ConstraintValidation.js") and @defer]/following::script[contains(@src, "ConstraintValidationInline.js") and @defer]');
        self::assertStringContainsString('.form-validation-error', (string)$page->document->textContent);
    }

    #[Test]
    public function constraintValidationSiteSetAssetsCanBeDisabled(): void
    {
        $this->setUpSiteWithSet([
            'formFrontendValidation.constraintValidation.script' => false,
            'formFrontendValidation.constraintValidationInline.script' => false,
            'formFrontendValidation.constraintValidationInline.styles' => false,
        ], 'form-frontend-validation/constraint-validation-inline');

        $page = $this->renderPage();

        $this->findOne($page, '//form[@data-validation]');
        self::assertCount(0, $this->query($page, '//script[@src]'));
        self::assertStringNotContainsString('.form-validation-error', (string)$page->document->textContent);
    }

    #[Test]
    public function validatorsOfPreviouslyRenderedFormAreNotReused(): void
    {
        $this->setUpSiteWithoutFrontendValidation();
        self::assertCount(0, $this->query($this->renderPage(), '//*[@data-parsley-required]'));

        $this->setUpSiteWithStaticTemplates();
        self::assertNotCount(0, $this->query($this->renderPage(), '//*[@data-parsley-required]'));
    }

    /**
     * Checks all elements on one page, because rendering it for each of them is slow.
     *
     * @param iterable<string, array{string, array<string, string>}> $expectations
     */
    private function assertAttributes(iterable $expectations, \DOMXPath $page): void
    {
        foreach ($expectations as $case => [$element, $expectedAttributes]) {
            $input = $this->findOne($page, sprintf('//*[@id="validation-1-%s"]', $element));
            foreach ($expectedAttributes as $name => $value) {
                self::assertSame($value, $input->getAttribute($name), $case . ': ' . $name);
            }
        }
    }

    /**
     * @param list<string> $expectedDeclarations
     */
    private function assertStyleDeclarations(array $expectedDeclarations, \DOMXPath $page): void
    {
        preg_match_all('/^\s*((?:color|background-color|border|border-color): .+)$/m', (string)$page->document->textContent, $matches);
        self::assertSame($expectedDeclarations, $matches[1]);
    }

    private function setUpSiteWithoutFrontendValidation(): void
    {
        $this->writeSite([]);
        $this->setUpFrontendRootPage(1, [
            'EXT:form/Configuration/TypoScript/setup.typoscript',
            self::FIXTURES . 'page.typoscript',
        ]);
        $this->allowFixtureForms();
    }

    private function setUpSiteWithConstraintValidationTemplates(): void
    {
        $this->writeSite([]);
        $this->setUpFrontendRootPage(1, [
            'EXT:form/Configuration/TypoScript/setup.typoscript',
            self::CONSTRAINT_VALIDATION_TYPOSCRIPT . 'setup.typoscript',
            self::FIXTURES . 'page.typoscript',
        ]);
        $this->allowFixtureForms();
    }

    private function setUpSiteWithStaticTemplates(): void
    {
        $this->writeSite([]);
        $this->setUpFrontendRootPage(1, [
            'EXT:form/Configuration/TypoScript/setup.typoscript',
            self::TYPOSCRIPT . 'setup.typoscript',
            self::TYPOSCRIPT . 'jQuery/setup.typoscript',
            self::TYPOSCRIPT . 'JavaScript/setup.typoscript',
            self::TYPOSCRIPT . 'Styles/setup.typoscript',
            self::FIXTURES . 'page.typoscript',
        ]);
        $this->allowFixtureForms();
    }

    /**
     * @param array<string, string> $constants
     */
    private function setUpSiteWithStaticStyles(string $staticTemplate, array $constants): void
    {
        $this->writeSite([]);
        $this->setUpFrontendRootPage(1, [
            'EXT:form/Configuration/TypoScript/setup.typoscript',
            self::FIXTURES . 'page.typoscript',
        ], [
            'include_static_file' => 'EXT:form_frontend_validation/Configuration/TypoScript/' . $staticTemplate,
            'constants' => implode("\n", array_map(
                static fn(string $name, string $value): string => $name . ' = ' . $value,
                array_keys($constants),
                $constants
            )),
        ]);
        $this->allowFixtureForms();
    }

    /**
     * @param array<string, bool|string> $settings
     */
    private function setUpSiteWithSet(array $settings, string $set = 'form-frontend-validation/parsley'): void
    {
        $sitePath = $this->writeSite([
            'dependencies' => [$set],
            'settings' => $settings,
        ]);
        GeneralUtility::writeFile($sitePath . '/setup.typoscript', "@import '" . self::FIXTURES . "page.typoscript'\n" . $this->fixtureFormsTypoScript());
    }

    private function allowFixtureForms(): void
    {
        $this->addTypoScriptToTemplateRecord(1, $this->fixtureFormsTypoScript());
    }

    private function fixtureFormsTypoScript(): string
    {
        return 'plugin.tx_form.settings.yamlConfigurations.99 = ' . self::FIXTURES . "form.yaml\n";
    }

    /**
     * @param array<string, mixed> $configuration
     */
    private function writeSite(array $configuration): string
    {
        $path = $this->instancePath . '/typo3conf/sites/test';
        GeneralUtility::mkdir_deep($path);
        GeneralUtility::writeFile($path . '/config.yaml', Yaml::dump($configuration + [
            'rootPageId' => 1,
            'base' => 'https://example.com/',
            'languages' => [[
                'languageId' => 0,
                'title' => 'English',
                'locale' => 'en_US.UTF-8',
                'base' => '/',
            ]],
        ], 5));
        $this->get(CacheManager::class)->flushCaches();
        return $path;
    }

    private function submitInvalidForm(): \DOMXPath
    {
        $page = $this->renderPage();
        return $this->renderPage($this->createSubmitRequest($page, [
            urlencode('tx_form_formframework[validation-1][count][]') . '=a',
            ...$this->getFieldValues($page),
        ]));
    }

    /**
     * The form framework renders this value for files that are already uploaded.
     */
    private function createResourcePointer(): string
    {
        GeneralUtility::mkdir_deep($this->instancePath . '/fileadmin');
        GeneralUtility::writeFile($this->instancePath . '/fileadmin/upload.txt', 'Text');
        $file = $this->get(StorageRepository::class)->getDefaultStorage()?->getFile('/upload.txt');
        self::assertInstanceOf(File::class, $file);
        return $this->get(HashService::class)->appendHmac('file:' . $file->getUid(), HashScope::ResourcePointer->prefix());
    }

    /**
     * @return list<string>
     */
    private function getFieldValues(\DOMXPath $page): array
    {
        $fields = [];
        foreach ($this->query($page, '//form//input[not(@type="checkbox") and not(@type="file") and not(contains(@name, "[count"))]') as $input) {
            self::assertInstanceOf(\DOMElement::class, $input);
            $fields[] = urlencode($input->getAttribute('name')) . '=' . urlencode($input->getAttribute('value'));
        }
        return $fields;
    }

    /**
     * @param list<string> $fields
     */
    private function createSubmitRequest(\DOMXPath $page, array $fields): InternalRequest
    {
        $form = $this->findOne($page, '//form[@data-parsley-validate]');
        $request = (new InternalRequest('https://example.com' . $form->getAttribute('action')))
            ->withMethod('POST')
            ->withHeader('Content-Type', 'application/x-www-form-urlencoded');
        $request->getBody()->write(implode('&', $fields));
        return $request;
    }

    private function renderPage(InternalRequest $request = new InternalRequest('https://example.com/')): \DOMXPath
    {
        $response = $this->executeFrontendSubRequest($request);
        self::assertSame(200, $response->getStatusCode());
        $document = new \DOMDocument();
        $document->loadHTML((string)$response->getBody(), LIBXML_NOERROR);
        return new \DOMXPath($document);
    }

    private function findOne(\DOMXPath $page, string $expression): \DOMElement
    {
        $nodes = $this->query($page, $expression);
        self::assertCount(1, $nodes, $expression);
        $node = $nodes->item(0);
        self::assertInstanceOf(\DOMElement::class, $node);
        return $node;
    }

    /**
     * @return \DOMNodeList<\DOMNameSpaceNode|\DOMNode>
     */
    private function query(\DOMXPath $page, string $expression): \DOMNodeList
    {
        $nodes = $page->query($expression);
        self::assertInstanceOf(\DOMNodeList::class, $nodes);
        return $nodes;
    }
}
