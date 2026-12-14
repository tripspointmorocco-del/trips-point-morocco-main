<?php

namespace Hostinger\AiAssistant\Hosting;

use Hostinger\WpHelper\Config;
use Hostinger\WpHelper\Requests\Client;
use Hostinger\WpHelper\Utils;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class WpProxyClient extends Client {
    public function __construct( Config $config, Utils $utils ) {
        parent::__construct(
            $config->getConfigValue( 'wp_proxy_ai_rest_uri', HOSTINGER_AI_ASSISTANT_WP_API_PROXY_URI ),
            array(
                Config::TOKEN_HEADER  => Utils::getApiToken(),
                Config::DOMAIN_HEADER => $utils->getHostInfo(),
                'Content-Type'        => 'application/json',
                'Accept'              => 'application/json',
            )
        );
    }
}
