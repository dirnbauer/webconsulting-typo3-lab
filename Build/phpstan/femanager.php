<?php

declare(strict_types=1);

// Public CI removes in2code's private packages before Composer install.
// Always analyse the listener, using the installed package wherever available.
return is_file(__DIR__ . '/../../vendor/in2code/femanager/Classes/Event/BeforeMailSendEvent.php')
    ? []
    : ['parameters' => ['scanFiles' => [__DIR__ . '/femanager.stub']]];
