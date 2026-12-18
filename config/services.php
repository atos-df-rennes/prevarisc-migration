<?php

declare(strict_types=1);

use App\Controller\Admin\AdminController;
use App\DependencyInjection\PrevariscMailerDsnProcessor;
use App\DependencyInjection\ThirdpartyPluginEnvVarProcessor;
use App\Security\FormLoginAuthenticator;
use App\Security\LdapClientFactory;
use App\Service\CouchesCarto;
use App\Service\DossierRapportOdtService;
use App\Service\EtablissementPieceJointeService;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Ldap\Ldap;

use function Symfony\Component\DependencyInjection\Loader\Configurator\expr;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->import(__DIR__.'/prevarisc.php');
    $containerConfigurator->import(__DIR__.'/platau.php');

    $services = $containerConfigurator->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure()
        ->bind('$srcDir', '%kernel.project_dir%')
        ->bind('$dataPath', '%app.data_path%')
        ->bind('$realDataPath', '%app.files_path%')
        ->bind('$fileFormat', '%app.datastore_file_format%')
        ->bind('$documentsDataPath', '%app.data_path%/uploads/documents/')
        ->bind('$documentsRealDataPath', '%app.files_path%/uploads/documents/')
        ->bind('$mailEnabled', '%app.mail_enabled%')
        ->bind('$securityKey', '%app.security_key%')
        ->bind('$documentsCommissionDataPath', '%app.data_path%/uploads/documents_commission/')
        ->bind('$documentsCommissionRealDataPath', '%app.files_path%/uploads/documents_commission/')
        ->bind('$courriersMembresDataPath', '%app.data_path%/uploads/courriers/')
        ->bind('$courriersMembresRealDataPath', '%app.files_path%/uploads/courriers/')
        ->bind('$debugEnabled', '%app.debug%')
        ->bind('$sdis29CustomEnabled', '%app.sdis29_custom_enabled%')
        ->bind('$geobretagneUrl', '%app.geobretagne_url%')
        ->bind('$facteurCriticiteCustomEnabled', '%app.facteur_criticite_custom_enabled%')
        ->bind(FlashBagInterface::class, service('session.flash_bag'))
        ->bind('$searchCache', service('cache.search'))
    ;

    $services->load('App\\', __DIR__.'/../src/')
        ->exclude([
            __DIR__.'/../src/DependencyInjection/',
            __DIR__.'/../src/Entity/',
            __DIR__.'/../src/Enum/',
            __DIR__.'/../src/Kernel.php',
        ]);

    $services->load('App\Controller\\', __DIR__.'/../src/Controller/')
        ->tag('controller.service_arguments');

    $services->set(AdminController::class)
        ->arg('$ldapEncryption', '%app.ldap_encryption%');

    // Environment Variable Processor pour construire MAILER_DSN depuis PREVARISC_MAIL_*
    $services->set(PrevariscMailerDsnProcessor::class)
        ->tag('container.env_var_processor');

    // Environment Variable Processor pour détecter si Plugin_SDIS29 est actif (PREVARISC_THIRDPARTY_PLUGINS)
    $services->set(ThirdpartyPluginEnvVarProcessor::class)
        ->tag('container.env_var_processor');

    // Service LDAP partagé : connexion lazy, évite une nouvelle instance à chaque tentative d'auth.
    // Utilisé uniquement si PREVARISC_LDAP_ENABLED=1.
    $services->set('app.ldap', Ldap::class)
        ->factory(LdapClientFactory::create(...))
        ->args([
            '%app.ldap_host%',
            '%app.ldap_port%',
            '%app.ldap_encryption%',
            '%app.ldap_ca_cert_file%',
        ]);

    $services->set(FormLoginAuthenticator::class)
        ->arg('$logger', service('monolog.logger.authentication'))
        ->arg('$tokenStorage', service('security.token_storage'))
        ->arg('$csrfTokenManager', service('security.csrf.token_manager'))
        ->arg('$ldapEncryption', '%app.ldap_encryption%')
        ->arg('$ldap', service('app.ldap'));

    $services->set(CouchesCarto::class)
        ->arg('$cache', service('cache.ign_capabilities'));

    $services->set(EtablissementPieceJointeService::class)
        ->arg('$datastoreLogger', service('monolog.logger.datastore'));

    $services->set('logger.null', NullLogger::class);

    $services->set(DossierRapportOdtService::class)
        ->arg('$rapportLogger', expr("parameter('app.debug') ? service('monolog.logger.rapport') : service('logger.null')"));
};
