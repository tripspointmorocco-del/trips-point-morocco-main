<?php

namespace Hostinger\AiAssistant\Providers;

use Hostinger\AiAssistant\Container;
use Hostinger\AiAssistant\Settings\AbilityAccess;
use Hostinger\AiAssistant\Settings\McpServerAccessGuard;
use Hostinger\AiAssistant\Settings\SettingsRoutes;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class SettingsProvider implements ProviderInterface {
    public function register( Container $container ): void {
        $container->get( AbilityAccess::class )->init();
        $container->get( McpServerAccessGuard::class )->init();

        add_action(
            'rest_api_init',
            static function () use ( $container ): void {
                $container->get( SettingsRoutes::class )->register_routes();
            }
        );
    }
}
