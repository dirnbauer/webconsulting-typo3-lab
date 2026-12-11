<?php

declare(strict_types=1);

/*
 * The lab's autoloader with site_package's test namespace, then the testing
 * framework's directories for the test instances below public/typo3temp/.
 * The database comes from the environment of the run (typo3Database*): see
 * Build/FunctionalTests.xml and Build/Scripts/runTests.sh -s functional.
 */
(static function (): void {
    $loader = require __DIR__ . '/../../../../vendor/autoload.php';
    $loader->addPsr4('Webconsulting\\SitePackage\\Tests\\', __DIR__ . '/../');
    $testbase = new \TYPO3\TestingFramework\Core\Testbase();
    $testbase->defineOriginalRootPath();
    $root = (string)constant('ORIGINAL_ROOT');
    $testbase->createDirectory($root . 'typo3temp/var/tests');
    $testbase->createDirectory($root . 'typo3temp/var/transient');
})();
