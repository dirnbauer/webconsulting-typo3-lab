<?php
declare(strict_types=1);

use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Webconsulting\T3ops\Check\AsCheck;

return static function (ContainerConfigurator $config, ContainerBuilder $builder): void {
    $builder->registerAttributeForAutoconfiguration(AsCheck::class,
        static fn(ChildDefinition $service, AsCheck $check) => $service->addTag('t3ops.check'));
};
