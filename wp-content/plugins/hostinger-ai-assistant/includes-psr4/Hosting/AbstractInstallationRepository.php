<?php

namespace Hostinger\AiAssistant\Hosting;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

abstract class AbstractInstallationRepository {
    private const CACHE_TTL         = HOUR_IN_SECONDS;
    private const FAILURE_CACHE_TTL = 5 * MINUTE_IN_SECONDS;
    private const REQUEST_TIMEOUT   = 15;

    private ?array $resolved = null;

    public function __construct(
        private WpProxyClient $client,
        private SoftwareIdRepository $software_id_repository
    ) {
    }

    abstract protected function get_resource(): string;

    abstract protected function get_cache_key(): string;

    protected function get_installation_data(): ?array {
        if ( $this->resolved === null ) {
            $this->resolved = $this->get_cached_or_fetch();
        }

        return $this->resolved === array() ? null : $this->resolved;
    }

    private function get_cached_or_fetch(): array {
        $cached = get_transient( $this->get_cache_key() );
        if ( is_array( $cached ) ) {
            return $cached;
        }

        $software_id = $this->software_id_repository->get_software_id();
        $data        = $software_id === '' ? array() : $this->fetch( $software_id );

        set_transient( $this->get_cache_key(), $data, $data === array() ? self::FAILURE_CACHE_TTL : self::CACHE_TTL );

        return $data;
    }

    private function fetch( string $software_id ): array {
        $response = $this->client->get(
            '/installations/' . rawurlencode( $software_id ) . '/' . $this->get_resource(),
            array(),
            array(),
            self::REQUEST_TIMEOUT
        );

        if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) {
            return array();
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        return is_array( $body['data'] ?? null ) ? $body['data'] : array();
    }
}
