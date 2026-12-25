<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\EventListener;

use In2code\Powermail\Domain\Model\Answer;
use In2code\Powermail\Domain\Model\Field;
use In2code\Powermail\Domain\Model\Mail;
use In2code\Powermail\Domain\Validator\CustomValidator;
use In2code\Powermail\Events\CustomValidatorEvent;
use In2code\Powermail\Events\ValidationDataAttributeViewHelperEvent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Localization\TranslationDomainMapper;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Validation\Validator\RegularExpressionValidator;
use TYPO3\CMS\Form\Domain\Model\FormDefinition;
use TYPO3\CMS\Form\Domain\Model\FormElements\FormElementInterface;
use TYPO3\CMS\Form\Event\AfterFormIsBuiltEvent;
use Webconsulting\SitePackage\EventListener\PhoneFields;

final class PhoneFieldsTest extends TestCase
{
    /** @return iterable<array{string, bool}> */
    public static function numbers(): iterable
    {
        foreach (['', '+43 1 234 5678', '(01)2345678', '0664/123-45-67', '+36 (1) 1234567', '13800138000', '+49 (0)30 1234 567'] as $value) {
            yield [$value, true];
        }
        foreach (['abc', '   ', '12', '1234567890123456', '12345abc', '++43 12345', '12+345', '(12345', '1234---5'] as $value) {
            yield [$value, false];
        }
    }

    #[DataProvider('numbers')]
    public function testPowermail(string $value, bool $valid): void
    {
        if (!class_exists(Field::class)) {
            self::markTestSkipped('Public CI has no private Powermail package.');
        }
        $listener = new PhoneFields();
        $field = new Field();
        $field->setMarker('phone');
        $field->setType('input');
        $attrs = new ValidationDataAttributeViewHelperEvent(['required' => 'required'], $field, []);
        $listener->attributes($attrs);
        self::assertSame('required', $attrs->getAdditionalAttributes()['required']);
        self::assertSame($valid, $value === '' || preg_match('~' . $attrs->getAdditionalAttributes()['pattern'] . '~Du', $value) === 1);
        $mail = new Mail();
        $mail->addAnswer((new Answer())->setField($field)->setValue($value));
        $custom = $this->getMockBuilder(CustomValidator::class)->disableOriginalConstructor()->getMock();
        $custom->expects($valid ? self::never() : self::once())->method('setErrorAndMessage')->with($field, self::isString());
        $listener->validate(new CustomValidatorEvent($mail, $custom));
    }

    #[DataProvider('numbers')]
    public function testFormFramework(string $value, bool $valid): void
    {
        $element = $this->createMock(FormElementInterface::class);
        $element->method('getType')->willReturn('Telephone');
        $element->expects(self::once())->method('setProperty')->with('fluidAdditionalAttributes', self::callback(
            static fn (array $properties): bool => $valid === ($value === '' || preg_match('~' . $properties['pattern'] . '~Du', $value) === 1)
        ));
        $element->expects(self::once())->method('addValidator')->with(self::callback(
            function (RegularExpressionValidator $validator) use ($valid, $value): bool {
                if (!$valid) {
                    $mapper = $this->createStub(TranslationDomainMapper::class);
                    $mapper->method('isLabelReference')->willReturn(false);
                    GeneralUtility::addInstance(TranslationDomainMapper::class, $mapper);
                }
                return $validator->validate($value)->hasErrors() !== $valid;
            }
        ));
        $form = $this->createStub(FormDefinition::class);
        $form->method('getElements')->willReturn(['phone' => $element]);
        (new PhoneFields())->form(new AfterFormIsBuiltEvent($form));
    }

    public function testOtherFieldsKeepTheirAttributes(): void
    {
        if (!class_exists(Field::class)) {
            self::markTestSkipped('Public CI has no private Powermail package.');
        }
        $field = new Field();
        $field->setMarker('reason');
        $event = new ValidationDataAttributeViewHelperEvent([], $field, []);
        (new PhoneFields())->attributes($event);
        self::assertSame([], $event->getAdditionalAttributes());
    }
}
