<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class Authentification
{
    public function __construct(
        #[Autowire(param: 'app.cas_enabled')]
        private bool $casEnabled,
        #[Autowire(param: 'app.ntlm_enabled')]
        private bool $ntlmEnabled,
        #[Autowire(param: 'app.ldap_enabled')]
        private bool $ldapEnabled,
    ) {
    }

    public function ssoEnabled(): bool
    {
        return $this->casEnabled || $this->ntlmEnabled || $this->ldapEnabled;
    }
}
