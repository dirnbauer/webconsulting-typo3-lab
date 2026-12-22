<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional;

use In2code\Powermail\Controller\FormController;
use In2code\Powermail\Domain\Model\Form;
use In2code\Powermail\Domain\Model\Mail;
use In2code\Powermail\Events\FormControllerInitializeObjectEvent;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Extbase\Mvc\ExtbaseRequestParameters;
use TYPO3\CMS\Extbase\Mvc\Request;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use Webconsulting\SitePackage\EventListener\NormalizePowermailForm;
use Webconsulting\SitePackage\Powermail\FriendlyCaptchaValidator;

final class PowermailIntegrationTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['backend', 'frontend', 'filelist', 'extbase', 'fluid', 'scheduler'];
    protected array $testExtensionsToLoad = ['in2code/powermail', 'studiomitte/friendlycaptcha'];

    public function testOnlyConfiguredFormsPassTheOriginalSubmissionAndOptinChecks(): void
    {
        $table = 'tx_powermail_domain_model_form';
        $db = $this->getConnectionPool()->getConnectionForTable($table);
        $db->insert($table, ['uid' => 11, 'pid' => 1, 'title' => 'Contact']);
        $db->insert($table, ['uid' => 12, 'pid' => 1, 'title' => 'Kontakt', 'sys_language_uid' => 1, 'l10n_parent' => 11]);
        $controller = (new \ReflectionClass(FormController::class))->newInstanceWithoutConstructor();
        $event = new FormControllerInitializeObjectEvent(['main' => ['form' => '12,15']], $controller);
        (new NormalizePowermailForm($this->getConnectionPool()))($event);
        self::assertSame('11,15', $event->getSettings()['main']['form']);
        $controller->setSettings($event->getSettings());
        $request = new Request((new ServerRequest())->withAttribute('extbase', new ExtbaseRequestParameters()));
        foreach ([11 => false, 15 => false, 35 => true] as $uid => $reject) {
            (new \ReflectionProperty($controller, 'request'))->setValue($controller, $request->withArguments(['mail' => ['form' => $uid]]));
            self::assertSame($reject, (new \ReflectionMethod($controller, 'formParamsDoNotMatch'))->invoke($controller));
            $form = new Form();
            $form->_setProperty('uid', $uid);
            $mail = (new Mail())->setForm($form);
            self::assertSame($reject, (new \ReflectionMethod($controller, 'formParamsDoNotMatchForOptinConfirm'))->invoke($controller, $mail));
        }
    }

    public function testCaptchaDefaultsDoNotSkipVerificationAndIncompleteRelationsDoNotCrash(): void
    {
        $validator = (new \ReflectionClass(FriendlyCaptchaValidator::class))->newInstanceWithoutConstructor();
        $hasCaptcha = new \ReflectionMethod($validator, 'isFormWithCaptchaField');
        self::assertFalse($hasCaptcha->invoke($validator, new Mail()));
        $form = self::createStub(Form::class);
        $form->method('getPages')->willReturn(null);
        self::assertFalse($hasCaptcha->invoke($validator, (new Mail())->setForm($form)));
        $GLOBALS['TYPO3_REQUEST'] = (new ServerRequest())->withParsedBody(['tx_powermail_pi1' => ['action' => 'create']]);
        $skip = new \ReflectionMethod($validator, 'isCaptchaCheckToSkip');
        self::assertFalse($skip->invoke($validator));
        (new \ReflectionProperty($validator, 'flexForm'))->setValue($validator, ['settings' => ['flexform' => ['main' => ['confirmation' => '1']]]]);
        self::assertTrue($skip->invoke($validator));
    }
}
