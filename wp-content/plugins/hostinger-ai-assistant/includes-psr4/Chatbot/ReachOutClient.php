<?php

namespace Hostinger\AiAssistant\Chatbot;

use Hostinger\AiAssistant\Hosting\SoftwareIdRepository;
use Hostinger\AiAssistant\Hosting\WpProxyClient;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class ReachOutClient {
    private const REACH_OUT_ENDPOINT = '/installations/%s/chatbot/reach-out';
    private const REQUEST_TIMEOUT    = 15;

    public function __construct(
        private WpProxyClient $client,
        private SoftwareIdRepository $software_id_repository
    ) {
    }

    /**
     * Register one or more proactive reach-outs for this installation.
     *
     * A single entry point so the caller dispatches every fired nudge in one go,
     * regardless of how many there are: the installation `software_id` is
     * resolved once for the whole set. The chatbot backend currently exposes a
     * per-reach-out endpoint, so we fan out here; once a true batch endpoint
     * exists, only this method's body changes to a single request. The chatbot
     * backend resolves the recipient from the installation, so no user id is sent.
     *
     * @param array<string, array{message: string, visuals?: array<int, array<string, mixed>>}> $reach_outs
     *        Reach-outs keyed by campaign/name identifier agreed with the chatbots team.
     *
     * @return array<string, bool> Campaign => true only when the service accepted the outreach,
     *                             so callers avoid marking a nudge as sent on failure.
     */
    public function send_batch( array $reach_outs ): array {
        $results = array();

        if ( empty( $reach_outs ) ) {
            return $results;
        }

        $software_id = $this->software_id_repository->get_software_id();

        foreach ( $reach_outs as $campaign => $reach_out ) {
            $results[ $campaign ] = $software_id !== '' && $this->dispatch_reach_out(
                $software_id,
                (string) $campaign,
                (string) ( $reach_out['message'] ?? '' ),
                $reach_out['visuals'] ?? array()
            );
        }

        return $results;
    }

    /**
     * @param array<int, array<string, mixed>> $visuals
     */
    private function dispatch_reach_out( string $software_id, string $campaign, string $message, array $visuals ): bool {
        if ( $message === '' ) {
            return false;
        }

        $payload = array(
            'message' => $message,
            'name'    => $campaign,
        );

        if ( ! empty( $visuals ) ) {
            $payload['visuals'] = $visuals;
        }

        $response = $this->client->post(
            sprintf( self::REACH_OUT_ENDPOINT, $software_id ),
            wp_json_encode( $payload ),
            array(),
            self::REQUEST_TIMEOUT
        );

        if ( is_wp_error( $response ) ) {
            return false;
        }

        $code = (int) wp_remote_retrieve_response_code( $response );
        if ( $code < 200 || $code >= 300 ) {
            return false;
        }

        $data = json_decode( (string) wp_remote_retrieve_body( $response ), true );

        return ! is_array( $data ) || ( $data['success'] ?? true ) !== false;
    }
}
