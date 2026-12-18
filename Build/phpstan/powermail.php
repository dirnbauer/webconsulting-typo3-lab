<?php

declare(strict_types=1);

// Public CI removes the private Powermail packages before Composer install.
// Always analyse the listener, using the installed package wherever available.
return is_file(__DIR__ . '/../../vendor/in2code/powermail/Classes/Events/CustomValidatorEvent.php')
    ? []
    : ['parameters' => ['scanFiles' => [__DIR__ . '/powermail.stub']]];
