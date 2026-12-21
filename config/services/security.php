<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Gingerminds\MultisiteBundle\Security\SiteAccess;

/*
 * Site access of the users (the site and language permissions: core ResourceVoter).
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set('gingerminds_multisite.security.site_access', SiteAccess::class)
        ->args([service('security.helper')]);
    $services->alias(SiteAccess::class, 'gingerminds_multisite.security.site_access');
};
