<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Powermail;

use StudioMitte\FriendlyCaptcha\FieldValidator\PowermailValidator;

/**
 * Powermail can validate an incomplete mail or a plugin rendered without a
 * FlexForm. Keep the provider's verification and error handling intact.
 */
final class FriendlyCaptchaValidator extends PowermailValidator
{
    protected function isFormWithCaptchaField(mixed $mail): bool
    {
        $form = $mail->getForm();
        return $form !== null && $form->getPages() !== null && parent::isFormWithCaptchaField($mail);
    }

    protected function isCaptchaCheckToSkip(): bool
    {
        $this->flexForm['settings']['flexform']['main'] ??= [];
        $this->flexForm['settings']['flexform']['main'] += ['confirmation' => '0', 'optin' => '0'];
        return parent::isCaptchaCheckToSkip();
    }
}
