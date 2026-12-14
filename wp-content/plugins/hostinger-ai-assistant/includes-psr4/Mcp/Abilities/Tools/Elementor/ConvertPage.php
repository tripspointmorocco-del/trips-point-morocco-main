<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class ConvertPage extends BaseElementorTool {
    public function register(): void {
        $this->register_ability(
            'hostinger-ai/elementor-pages-convert',
            array(
                'label'               => __( 'Convert Page to Elementor', 'hostinger-ai-assistant' ),
                'description'         => 'Switch an existing page or post to the Elementor builder and save it: its current content moves into one Text Editor widget inside a container, as the editor\'s "Edit with Elementor" button does. This replaces the page\'s block-editor content, so switching back to the WordPress editor does not bring the blocks back; the old markup stays in the Text Editor widget and in revisions. Use when asked to build or edit a page with Elementor that is not built with Elementor yet. Needs `post_id` from `hostinger-ai/pages-search` or `hostinger-ai/posts-search`.',
                'category'            => $this->category,
                'input_schema'        => array(
                    'type'       => 'object',
                    'properties' => array(
                        'post_id' => array(
                            'type'        => 'integer',
                            'description' => 'ID of the page or post to convert',
                        ),
                    ),
                    'required'   => array( 'post_id' ),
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
                        'destructiveHint' => true,
                        'idempotentHint'  => false,
                        'openWorldHint'   => false,
                    ),
                ),
            )
        );
    }

    public function execute( array $input ): array {
        $post_id = (int) $input['post_id'];
        $post    = get_post( $post_id );

        if ( ! $post ) {
            return $this->post_not_found( $post_id );
        }

        if ( $this->is_elementor_post( $post_id ) ) {
            return $this->error( 'ALREADY_ELEMENTOR_PAGE', __( 'This post is already built with Elementor; edit it with the Elementor tools', 'hostinger-ai-assistant' ) );
        }

        if ( ! post_type_supports( $post->post_type, 'elementor' ) ) {
            /* translators: %s: post type */
            return $this->error( 'POST_TYPE_NOT_SUPPORTED', sprintf( __( 'Elementor is not enabled for the post type %s', 'hostinger-ai-assistant' ), $post->post_type ) );
        }

        $documents = $this->elementor_documents();
        $document  = $documents ? $documents->get( $post_id, false ) : null;

        if ( ! $document ) {
            return $this->error( 'ELEMENTOR_NOT_LOADED', __( 'Elementor is not loaded, so the post cannot be converted', 'hostinger-ai-assistant' ) );
        }

        $document->set_is_built_with_elementor( true );

        $save_result = $this->save_elementor_data( $post_id, $document->convert_to_elementor() );
        if ( ! $save_result['success'] ) {
            $document->set_is_built_with_elementor( false );

            return $save_result;
        }

        return array(
            'success'  => true,
            'post_id'  => $post_id,
            'view_url' => get_permalink( $post_id ),
            'edit_url' => $document->get_edit_url(),
        );
    }
}
