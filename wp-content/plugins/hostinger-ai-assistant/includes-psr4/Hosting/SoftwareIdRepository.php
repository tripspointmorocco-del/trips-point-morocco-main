<?php

namespace Hostinger\AiAssistant\Hosting;

use Hostinger\WpHelper\Config;
use Hostinger\WpHelper\Utils;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class SoftwareIdRepository {
    private const INSTALLATIONS_ENDPOINT = '/installations';
    private const SOFTWARE_ID_OPTION     = 'hostinger_sfid';
    private const SOFTWARE_ID_OVERRIDE   = 'HOSTINGER_SOFTWARE_ID_OVERRIDE';
    private const REQUEST_TIMEOUT        = 15;

    public function __construct(
        private WpProxyClient $client,
        private Config $config,
        private Utils $utils
    ) {
    }

    public function get_software_id(): string {
        if ( defined( self::SOFTWARE_ID_OVERRIDE ) && ! empty( constant( self::SOFTWARE_ID_OVERRIDE ) ) ) {
            return (string) constant( self::SOFTWARE_ID_OVERRIDE );
        }

        $cached = get_option( self::SOFTWARE_ID_OPTION );
        if ( is_string( $cached ) && $cached !== '' ) {
            return $cached;
        }

        $config_software_id = (string) $this->config->getConfigValue( 'software_id', '' );
        if ( $config_software_id !== '' ) {
            update_option( self::SOFTWARE_ID_OPTION, $config_software_id, true );

            return $config_software_id;
        }

        return $this->fetch_software_id();
    }

    private function fetch_software_id(): string {
        $response = $this->client->get(
            self::INSTALLATIONS_ENDPOINT,
            array( 'domain' => $this->utils->getHostInfo() ),
            array(),
            self::REQUEST_TIMEOUT
        );

        if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) {
            return '';
        }

        $data        = json_decode( wp_remote_retrieve_body( $response ), true );
        $software_id = (string) ( $data['data'][0]['id'] ?? '' );

        if ( $software_id !== '' ) {
            update_option( self::SOFTWARE_ID_OPTION, $software_id, true );
        }

        return $software_id;
    }
}
