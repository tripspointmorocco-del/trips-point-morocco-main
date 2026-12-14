<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class CreatePage extends ContainerTool {
    public function register(): void {
        $this->register_ability(
            'hostinger-ai/elementor-pages-create',
            array(
                'label'               => __( 'Create Elementor Page', 'hostinger-ai-assistant' ),
                'description'         => 'Create a new page built with Elementor, optionally starting with a heading. Use when asked to create a page with Elementor; add sections to it with `hostinger-ai/elementor-containers-create`. Pages are drafts unless `status` is publish; publish only when asked. The response includes view_url and edit_url (the Elementor editor); always include a direct link to the new page in your reply (view_url if published, otherwise edit_url, saying the page is an unpublished draft).',
                'category'            => $this->category,
                'input_schema'        => array(
                    'type'       => 'object',
                    'properties' => array(
                        'title'   => array(
                            'type'        => 'string',
                            'description' => 'Page title',
                            'minLength'   => 1,
                        ),
                        'heading' => array(
                            'type'        => 'string',
                            'description' => 'Text of a heading the page starts with',
                        ),
                        'status'  => array(
                            'type'    => 'string',
                            'enum'    => array( 'draft', 'publish' ),
                            'default' => 'draft',
                        ),
                    ),
                    'required'   => array( 'title' ),
                ),
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
                'meta'                => array(
                    'show_in_rest' => true,
                    'mcp'          => array(
                        'public' => true,
                        'type'   => $this->type,
                    ),
                    'annotations'  => array(
                        'readOnlyHint'    => false,
                        'destructiveHint' => false,
                        'idempotentHint'  => false,
                        'openWorldHint'   => false,
                    ),
                ),
            )
        );
    }

    public function execute( array $input ): array {
        $documents = $this->elementor_documents();
        if ( ! $documents ) {
            return $this->error( 'ELEMENTOR_NOT_LOADED', __( 'Elementor is not loaded, so the page cannot be created', 'hostinger-ai-assistant' ) );
        }

        $document = $documents->create(
            'wp-page',
            array(
                'post_title'  => $input['title'],
                'post_status' => $input['status'] ?? 'draft',
                'post_type'   => 'page',
            )
        );

        if ( is_wp_error( $document ) || ! $document->get_main_id() ) {
            return $this->error( 'PAGE_CREATE_FAILED', __( 'Elementor could not create the page', 'hostinger-ai-assistant' ) );
        }

        $post_id = $document->get_main_id();
        $heading = $input['heading'] ?? '';

        if ( $heading !== '' ) {
            $save_result = $this->save_elementor_data( $post_id, array( $this->make_heading_section( $heading ) ) );
            if ( ! $save_result['success'] ) {
                wp_delete_post( $post_id, true );

                return $save_result;
            }
        }

        return array(
            'success'  => true,
            'post_id'  => $post_id,
            'status'   => get_post_status( $post_id ),
            'view_url' => get_permalink( $post_id ),
            'edit_url' => $document->get_edit_url(),
        );
    }

    private function make_heading_section( string $heading ): array {
        $container               = $this->make_container( 'flex', 'column', 'boxed', '', 1, false );
        $container['elements'][] = array(
            'id'         => $this->gen_id(),
            'elType'     => 'widget',
            'widgetType' => 'heading',
            'settings'   => array( 'title' => $heading ),
            'elements'   => array(),
        );

        return $container;
    }
}
