<?php

namespace Hostinger\AiAssistant\Hosting;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class PlanRepository extends AbstractInstallationRepository {
    public function get_plan_details(): ?array {
        return $this->get_installation_data();
    }

    protected function get_resource(): string {
        return 'usage';
    }

    protected function get_cache_key(): string {
        return 'hostinger_ai_assistant_plan_usage';
    }
}
