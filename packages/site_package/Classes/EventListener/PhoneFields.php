<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\EventListener;

use In2code\Powermail\Domain\Model\Answer;
use In2code\Powermail\Domain\Model\Field;
use In2code\Powermail\Events\CustomValidatorEvent;
use In2code\Powermail\Events\ValidationDataAttributeViewHelperEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Extbase\Validation\Validator\RegularExpressionValidator;
use TYPO3\CMS\Form\Event\AfterFormIsBuiltEvent;

final class PhoneFields
{
    // One expression for HTML pattern (v flag), Powermail JS and PCRE.
    // Count digits independently of separators and an optional area code.
    private const PATTERN = '^(?=(?:[^0-9]*[0-9]){5,15}[^0-9]*$)\s*\+?\s*'
        . '(?:\([0-9]+\)|[0-9])(?:\s*(?:[.\/\-]\s*)?(?:\([0-9]+\)|[0-9]))*\s*$';

    #[AsEventListener(identifier: 'lab.phone.powermail.attributes')]
    public function attributes(ValidationDataAttributeViewHelperEvent $event): void
    {
        if (self::isPhone($event->getField())) {
            $event->setAdditionalAttributes($event->getAdditionalAttributes() + [
                'inputmode' => 'tel',
                'pattern' => self::PATTERN,
                'title' => self::message(),
                'data-powermail-error-message' => self::message(),
            ]);
        }
    }

    #[AsEventListener(identifier: 'lab.phone.powermail.validation')]
    public function validate(CustomValidatorEvent $event): void
    {
        /** @var Answer $answer */
        foreach ($event->getMail()->getAnswers() as $answer) {
            $field = $answer->getField();
            if ($field === null || !self::isPhone($field)) {
                continue;
            }
            $value = $answer->getValue();
            // The existing mandatory validator handles missing values.
            if ($value !== null && $value !== '' && (is_array($value) || !preg_match('~' . self::PATTERN . '~Du', (string)$value))) {
                $event->getCustomValidator()->setErrorAndMessage($field, self::message());
            }
        }
    }

    #[AsEventListener(identifier: 'lab.phone.form')]
    public function form(AfterFormIsBuiltEvent $event): void
    {
        foreach ($event->form->getElements() as $element) {
            if ($element->getType() !== 'Telephone') {
                continue;
            }
            $validator = new RegularExpressionValidator();
            $validator->setOptions(['regularExpression' => '~' . self::PATTERN . '~Du', 'message' => self::message()]);
            $element->addValidator($validator);
            $attributes = $element->getProperties()['fluidAdditionalAttributes'] ?? [];
            $element->setProperty('fluidAdditionalAttributes', $attributes + [
                'pattern' => self::PATTERN,
                'title' => self::message(),
                'autocomplete' => 'tel',
            ]);
        }
    }

    private static function isPhone(Field $field): bool
    {
        return $field->getType() === 'input' && $field->getValidation() === 0
            && in_array(strtolower($field->getMarker()), ['phone', 'telephone', 'telefon', 'tel', 'mobile', 'handy'], true);
    }

    private static function message(): string
    {
        $language = ($GLOBALS['TYPO3_REQUEST'] ?? null)?->getAttribute('language');
        return match ($language instanceof SiteLanguage ? $language->getLocale()->getLanguageCode() : '') {
            'de' => 'Bitte geben Sie eine Telefonnummer mit 5 bis 15 Ziffern ein, z. B. +43 1 234 5678.',
            'hu' => 'Adjon meg egy 5–15 számjegyből álló telefonszámot, például +36 1 234 5678.',
            'zh' => '请输入 5 至 15 位数字的电话号码，例如 +86 10 1234 5678。',
            default => 'Enter a phone number with 5 to 15 digits, for example +43 1 234 5678.',
        };
    }
}
