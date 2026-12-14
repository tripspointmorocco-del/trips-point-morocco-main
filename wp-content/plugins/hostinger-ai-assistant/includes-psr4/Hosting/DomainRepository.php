<?php

namespace Hostinger\AiAssistant\Hosting;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class DomainRepository extends AbstractInstallationRepository {
    public function get_domain_details(): ?array {
        return $this->get_installation_data();
    }

    protected function get_resource(): string {
        return 'domain';
    }

    protected function get_cache_key(): string {
        return 'hostinger_ai_assistant_domain_details';
    }
}
