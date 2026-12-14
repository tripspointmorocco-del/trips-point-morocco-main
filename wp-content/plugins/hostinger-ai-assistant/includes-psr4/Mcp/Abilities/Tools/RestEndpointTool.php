<?php

namespace Hostinger\AiAssistant\Mcp\Abilities\Tools;

use Hostinger\AiAssistant\Functions;
use Hostinger\AiAssistant\Mcp\Dto\RestOperationConfig;
use Throwable;
use WP_REST_Server;
use WP_REST_Request;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

abstract class RestEndpointTool {
    private const DENIED_PARAMETERS = array(
        'context',
        '_fields',
        'meta',
        'meta_data',
        'offset',
        'search_columns',
        'search_semantics',
        'tax_relation',
        'dates_are_gmt',
    );

    private const SCHEMA_KEYWORDS = array( 'type', 'description', 'default', 'enum', 'items', 'properties', 'minimum', 'maximum', 'format' );

    protected string $type = 'tool';
    /**
     * @var RestOperationConfig[]
     */
    protected array $operation_configs = array();

    abstract public function register(): void;

    protected function register_operations( array $operations, string $controller_class, string $route, string $resource_type = 'post' ): void {
        foreach ( $operations as $operation => $config ) {
            $operation_config = RestOperationConfig::from_array( $operation, $config, $controller_class, $route, $resource_type );
            $this->register_single_operation( $operation_config );
        }
    }

    protected function register_single_operation( RestOperationConfig $config ): void {
        if ( ! $config->is_valid() ) {
            Functions::log_event( "Missing required configuration for operation: {$config->get_operation()}" );
            return;
        }

        try {
            $this->operation_configs[ $config->get_tool_name() ] = $config;

            $input_schema = $this->get_input_schema( $config );
            if ( $config->has_input_schema_modifications() ) {
                $input_schema = $this->apply_schema_modifications( $input_schema, $config->get_input_schema_modifications() );
            }

            $ability_args = array(
                'label'               => $config->get_label(),
                'description'         => $config->get_description(),
                'category'            => 'hostinger-ai-assistant',
                'input_schema'        => $input_schema,
                'execute_callback'    => function ( $input ) use ( $config ) {
                    return $this->execute_operation( $config, $input );
                },
                'permission_callback' => $config->get_permission_callback() ?? function () {
                    return current_user_can( 'manage_options' );
                },
                'meta'                => array(
                    'show_in_rest' => true,
                    'mcp'          => array(
                        'public' => true,
                        'type'   => $this->type,
                    ),
                ),
            );

            if ( $config->has_meta_modifications() ) {
                $ability_args['meta'] = $this->apply_meta_modifications( $ability_args['meta'], $config->get_meta_modifications() );
            }

            wp_register_ability( $config->get_tool_name(), $ability_args );
        } catch ( Throwable $e ) {
            Functions::log_event( 'Failed to register ability: ' . $e->getMessage() );
        }
    }

    protected function get_input_schema( RestOperationConfig $config ): array {
        $controller_class = $config->get_controller_class();
        $controller       = new $controller_class( $config->get_resource_type() );
        $operation        = $config->get_operation();
        $skip_ids         = $config->should_skip_ids();

        switch ( $operation ) {
            case 'list':
                if ( method_exists( $controller, 'get_collection_params' ) ) {
                    return $this->build_input_schema( $controller->get_collection_params(), $config->get_input_fields() );
                }
                break;
            case 'create':
                if ( method_exists( $controller, 'get_endpoint_args_for_item_schema' ) ) {
                    $args = $this->remove_injected_fields( $controller->get_endpoint_args_for_item_schema( WP_REST_Server::CREATABLE ), $controller );
                    return $this->build_input_schema( $args, $config->get_input_fields() );
                }
                break;
            case 'update':
                if ( method_exists( $controller, 'get_endpoint_args_for_item_schema' ) ) {
                    $args   = $this->remove_injected_fields( $controller->get_endpoint_args_for_item_schema( WP_REST_Server::EDITABLE ), $controller );
                    $schema = $this->build_input_schema( $args, $config->get_input_fields() );

                    if ( ! $skip_ids ) {
                        $schema['properties']['id'] = array(
                            'type'        => 'integer',
                            'description' => 'Unique identifier for the resource',
                        );

                        if ( ! isset( $schema['required'] ) ) {
                            $schema['required'] = array();
                        }
                        if ( ! in_array( 'id', $schema['required'], true ) ) {
                            $schema['required'][] = 'id';
                        }
                    }

                    return $schema;
                }
                break;
            case 'get':
                if ( $skip_ids ) {
                    break;
                }

                return array(
                    'type'       => 'object',
                    'properties' => array(
                        'id' => array(
                            'type'        => 'integer',
                            'description' => 'Unique identifier for the resource',
                        ),
                    ),
                    'required'   => array( 'id' ),
                );
            case 'delete':
                return array(
                    'type'       => 'object',
                    'properties' => array(
                        'id' => array(
                            'type'        => 'integer',
                            'description' => 'Unique identifier for the resource',
                        ),
                    ),
                    'required'   => array( 'id' ),
                );
            case 'report':
                return array(
                    'type' => 'object',
                );
            case 'batch':
                return array(
                    'type'       => 'object',
                    'properties' => array(
                        'create' => array(
                            'type'        => 'array',
                            'description' => 'List of coupon objects to create',
                            'items'       => array( 'type' => 'object' ),
                        ),
                        'update' => array(
                            'type'        => 'array',
                            'description' => 'List of coupon objects to update (must include id)',
                            'items'       => array( 'type' => 'object' ),
                        ),
                        'delete' => array(
                            'type'        => 'array',
                            'description' => 'List of coupon IDs to delete',
                            'items'       => array( 'type' => 'integer' ),
                        ),
                    ),
                );
        }

        return array(
            'type' => 'object',
        );
    }

    protected function sanitize_args_to_schema( array $args ): array {
        $properties = array_map( array( $this, 'simplify_types' ), $this->clean_properties( $args ) );
        $required   = array_keys(
            array_filter(
                array_intersect_key( $args, $properties ),
                function ( $arg ) {
                    return ( $arg['required'] ?? false ) === true;
                }
            )
        );

        $schema = array(
            'type'       => 'object',
            'properties' => $properties,
        );

        if ( ! empty( $required ) ) {
            $schema['required'] = $required;
        }

        return $schema;
    }

    protected function apply_schema_modifications( array $schema, array $modifications ): array {
        if ( isset( $modifications['properties'] ) ) {
            foreach ( $modifications['properties'] as $key => $value ) {
                if ( isset( $schema['properties'][ $key ] ) ) {
                    $schema['properties'][ $key ] = array_filter(
                        array_merge( $schema['properties'][ $key ], $value ),
                        function ( $property_value ) {
                            return $property_value !== null;
                        }
                    );
                } else {
                    $schema['properties'][ $key ] = $value;
                }
            }
        }

        if ( isset( $modifications['required'] ) ) {
            $schema['required'] = array_values( array_unique( array_merge( $schema['required'] ?? array(), $modifications['required'] ) ) );
        }

        return $schema;
    }

    protected function apply_meta_modifications( array $meta, array $modifications ): array {
        return $this->array_merge_recursive_distinct( $meta, $modifications );
    }

    /**
     * Merges two arrays recursively, but does not overwrite numeric keys.
     */
    private function array_merge_recursive_distinct( array $array1, array $array2 ): array {
        $merged = $array1;

        foreach ( $array2 as $key => $value ) {
            if ( is_array( $value ) && isset( $merged[ $key ] ) && is_array( $merged[ $key ] ) ) {
                if ( $this->is_indexed_array( $value ) || $this->is_indexed_array( $merged[ $key ] ) ) {
                    $merged[ $key ] = $value;
                } else {
                    $merged[ $key ] = $this->array_merge_recursive_distinct( $merged[ $key ], $value );
                }
            } else {
                $merged[ $key ] = $value;
            }
        }

        return $merged;
    }

    private function is_indexed_array( array $items ): bool {
        if ( empty( $items ) ) {
            return false;
        }
        return array_keys( $items ) === range( 0, count( $items ) - 1 );
    }

    protected function execute_operation( RestOperationConfig $config, array $input ): WP_Error|array {
        $operation = $config->get_operation();
        $route     = $config->get_route();
        $method    = $config->get_http_method_for_operation();

        $request_route = $route;

        // Replace path placeholders like (?P<parent>\d+) with provided input params.
        // This allows nested REST routes such as /wp/v2/posts/(?P<parent>\d+)/revisions.
        if ( preg_match_all( '/\(\?P<([a-zA-Z_][a-zA-Z0-9_]*)>[^)]+\)/', $request_route, $matches ) ) {
            $param_names = $matches[1] ?? array();
            foreach ( $param_names as $param_name ) {
                if ( ! array_key_exists( $param_name, $input ) ) {
                    return new WP_Error(
                        'route_param_missing',
                        sprintf( /* translators: %s is a route parameter name */ __( 'Missing required route parameter: %s', 'hostinger-ai-assistant' ), $param_name ),
                        array( 'status' => 400 )
                    );
                }

                $value = $input[ $param_name ];
                $value = is_scalar( $value ) ? (string) $value : '';

                $request_route = preg_replace( '/\(\?P<' . preg_quote( $param_name, '/' ) . '>[^)]+\)/', rawurlencode( $value ), $request_route, 1 );
                unset( $input[ $param_name ] );
            }
        }

        if ( $config->should_skip_ids() ) {
            unset( $input['id'] );
        }

        $deleted_post_id = 0;
        if ( isset( $input['id'] ) && in_array( $operation, array( 'get', 'update', 'delete' ), true ) ) {
            if ( $operation === 'delete' ) {
                $deleted_post_id = intval( $input['id'] );
            }
            $request_route .= '/' . $this->format_route_id( $input['id'] );
            unset( $input['id'] );
        }

        $request = new WP_REST_Request( $method, $request_route );
        foreach ( $input as $key => $value ) {
            $request->set_param( $key, $value );
        }

        if ( $operation === 'delete' && ! isset( $input['force'] ) && $this->requires_force_delete( $config ) ) {
            $request->set_param( 'force', true );
        }

        $response = rest_do_request( $request );
        if ( $response->is_error() ) {
            return $response->as_error();
        }

        $data = $response->get_data();

        if ( $operation === 'delete' && $deleted_post_id > 0 && is_a( $config->get_controller_class(), 'WP_REST_Posts_Controller', true ) ) {
            $this->delete_associated_menu_items( $deleted_post_id );
        }

        if ( $operation === 'create' && is_array( $data ) && is_a( $config->get_controller_class(), 'WP_REST_Posts_Controller', true ) ) {
            $data = $this->add_post_links( $data );
        }

        if ( in_array( $operation, array( 'list', 'report' ), true ) ) {
            return array( 'data' => $data );
        }

        return $data;
    }

    protected function format_route_id( mixed $id ): string {
        return (string) intval( $id );
    }

    protected function get_text_fields_schema( array $fields ): array {
        $properties = array();

        foreach ( $fields as $field ) {
            $properties[ $field ] = array(
                'type' => array( 'string', 'object' ),
            );
        }

        return array( 'properties' => $properties );
    }

    protected function requires_force_delete( RestOperationConfig $config ): bool {
        $controllers_without_trash = array(
            'WP_REST_Terms_Controller',
            'WC_REST_Terms_Controller',
            'WP_REST_Attachments_Controller',
            'WP_REST_Menu_Items_Controller',
            'WP_REST_Users_Controller',
        );

        foreach ( $controllers_without_trash as $controller_class ) {
            if ( is_a( $config->get_controller_class(), $controller_class, true ) ) {
                return true;
            }
        }

        return false;
    }

    protected function add_post_links( array $data ): array {
        $post = isset( $data['id'] ) ? get_post( intval( $data['id'] ) ) : null;

        if ( ! $post || ! is_post_type_viewable( $post->post_type ) ) {
            return $data;
        }

        $data['view_url'] = $post->post_status === 'publish' ? get_permalink( $post ) : get_preview_post_link( $post );
        $data['edit_url'] = get_edit_post_link( $post->ID, 'raw' );

        return $data;
    }

    protected function delete_associated_menu_items( int $post_id ): void {
        $menu_item_ids = wp_get_associated_nav_menu_items( $post_id, 'post_type' );
        foreach ( $menu_item_ids as $menu_item_id ) {
            wp_delete_post( intval( $menu_item_id ), true );
        }

        $this->remove_block_navigation_links( $post_id );
    }

    protected function remove_block_navigation_links( int $post_id ): void {
        $posts = get_posts(
            array(
                'post_type'        => array( 'wp_navigation', 'wp_template_part', 'wp_template' ),
                'post_status'      => 'any',
                'numberposts'      => -1,
                'suppress_filters' => false,
            )
        );

        foreach ( $posts as $post ) {
            if ( $post->post_content === '' || strpos( $post->post_content, '"id":' . $post_id ) === false ) {
                continue;
            }

            $filtered    = $this->filter_out_navigation_links( parse_blocks( $post->post_content ), $post_id );
            $new_content = serialize_blocks( $filtered );

            if ( $new_content !== $post->post_content ) {
                wp_update_post(
                    array(
                        'ID'           => $post->ID,
                        'post_content' => $new_content,
                    )
                );
            }
        }
    }

    protected function filter_out_navigation_links( array $blocks, int $post_id ): array {
        $result = array();

        foreach ( $blocks as $block ) {
            if ( $this->is_navigation_link_to_post( $block, $post_id ) ) {
                continue;
            }

            $result[] = $this->filter_inner_navigation_links( $block, $post_id );
        }

        return $result;
    }

    protected function filter_inner_navigation_links( array $block, int $post_id ): array {
        if ( empty( $block['innerBlocks'] ) ) {
            return $block;
        }

        $new_inner_blocks  = array();
        $new_inner_content = array();
        $index             = 0;

        foreach ( $block['innerContent'] as $chunk ) {
            if ( is_string( $chunk ) ) {
                $new_inner_content[] = $chunk;
                continue;
            }

            $inner_block = $block['innerBlocks'][ $index ] ?? null;
            ++$index;

            if ( $inner_block === null || $this->is_navigation_link_to_post( $inner_block, $post_id ) ) {
                continue;
            }

            $new_inner_blocks[]  = $this->filter_inner_navigation_links( $inner_block, $post_id );
            $new_inner_content[] = null;
        }

        $block['innerBlocks']  = $new_inner_blocks;
        $block['innerContent'] = $new_inner_content;

        return $block;
    }

    protected function is_navigation_link_to_post( array $block, int $post_id ): bool {
        $block_name = $block['blockName'] ?? '';
        if ( $block_name !== 'core/navigation-link' && $block_name !== 'core/navigation-submenu' ) {
            return false;
        }

        $attrs = $block['attrs'] ?? array();
        $kind  = $attrs['kind'] ?? '';
        $type  = $attrs['type'] ?? '';

        if ( $kind !== 'post-type' && $type !== 'page' && $type !== 'post' ) {
            return false;
        }

        return isset( $attrs['id'] ) && intval( $attrs['id'] ) === $post_id;
    }

    /**
     * Keeps the parameters an agent needs: see clean_properties() for what every REST tool drops.
     * A non-empty allow-list then keeps only the listed fields; see RestOperationConfig::get_input_fields().
     */
    private function build_input_schema( array $args, array $fields ): array {
        $schema = $this->sanitize_args_to_schema( $args );
        if ( empty( $fields ) ) {
            return $this->remove_empty_properties( $schema );
        }

        $schema['properties'] = $this->keep_fields( $schema['properties'], $fields );
        if ( isset( $schema['required'] ) ) {
            $schema['required'] = array_values( array_intersect( $schema['required'], array_keys( $schema['properties'] ) ) );
        }

        return $this->remove_empty_properties( $schema );
    }

    /**
     * An empty `properties` encodes as a JSON array, which is not a valid schema.
     */
    private function remove_empty_properties( array $schema ): array {
        if ( empty( $schema['properties'] ) ) {
            unset( $schema['properties'] );
        }

        return $schema;
    }

    /**
     * Removes fields other plugins add to the item schema with register_rest_field().
     */
    private function remove_injected_fields( array $args, object $controller ): array {
        global $wp_rest_additional_fields;

        if ( ! method_exists( $controller, 'get_item_schema' ) ) {
            return $args;
        }

        $object_type = $controller->get_item_schema()['title'] ?? '';

        return array_diff_key( $args, $wp_rest_additional_fields[ $object_type ] ?? array() );
    }

    private function keep_fields( array $properties, array $fields ): array {
        $kept = array();

        foreach ( $fields as $key => $nested_fields ) {
            $name = is_int( $key ) ? $nested_fields : $key;
            if ( ! isset( $properties[ $name ] ) ) {
                continue;
            }

            $property = $properties[ $name ];
            if ( is_array( $nested_fields ) && is_array( $property['properties'] ?? null ) ) {
                $property['properties'] = $this->keep_fields( $property['properties'], $nested_fields );
            }
            if ( is_array( $nested_fields ) && is_array( $property['items']['properties'] ?? null ) ) {
                $property['items']['properties'] = $this->keep_fields( $property['items']['properties'], $nested_fields );
            }

            $kept[ $name ] = $property;
        }

        return $kept;
    }

    /**
     * Drops read-only and date-time fields, response-shaping and rarely used query options,
     * exclusion filters and meta, at every level.
     */
    private function clean_properties( array $properties ): array {
        $cleaned = array();

        foreach ( $properties as $key => $property ) {
            if ( ! is_array( $property ) || $this->is_dropped( $key, $property ) ) {
                continue;
            }

            $cleaned[ $key ] = $this->clean_property( $property );
        }

        return $cleaned;
    }

    private function is_dropped( string $key, array $property ): bool {
        return ! empty( $property['readonly'] )
            || ( $property['format'] ?? '' ) === 'date-time'
            || in_array( $key, self::DENIED_PARAMETERS, true )
            || str_ends_with( $key, '_exclude' );
    }

    private function clean_property( array $property ): array {
        $property = array_filter(
            array_intersect_key( $property, array_flip( self::SCHEMA_KEYWORDS ) ),
            function ( $value ) {
                return $value !== null;
            }
        );

        if ( isset( $property['enum'] ) && is_array( $property['enum'] ) ) {
            $property['enum'] = array_values( $property['enum'] );
        }

        if ( isset( $property['properties'] ) && is_array( $property['properties'] ) ) {
            $property['properties'] = $this->clean_properties( $property['properties'] );
        }

        if ( empty( $property['properties'] ) ) {
            unset( $property['properties'] );
        }

        if ( isset( $property['items'] ) && is_array( $property['items'] ) ) {
            $property['items'] = $this->clean_property( $property['items'] );
        }

        return $property;
    }

    /**
     * Collapses multi-type unions to one type, except text fields like `title` and `content`,
     * which keep string|object so agents can send plain text.
     */
    private function simplify_types( array $property ): array {
        if ( ! isset( $property['type'] ) ) {
            return $property;
        }

        // REST accepts plain text for rendered fields (those with a `raw` part), even where it declares only `object`.
        if ( isset( $property['properties']['raw'] ) ) {
            $property['type'] = array( 'string', 'object' );
        }

        $types = (array) $property['type'];

        if ( ! isset( $property['items'] ) && array_intersect( $types, array( 'object', 'array' ) ) ) {
            $property['items'] = array(
                'type' => array( 'string', 'number', 'boolean', 'integer', 'null' ),
            );
        }

        if ( count( $types ) > 1 && ! empty( $property['properties'] ) ) {
            $property['type'] = in_array( 'string', $types, true ) ? array( 'string', 'object' ) : 'object';
        } elseif ( count( $types ) > 1 && isset( $property['items'] ) ) {
            $property['type'] = 'array';
        }

        $types = (array) $property['type'];

        if ( in_array( 'object', $types, true ) && ! in_array( 'array', $types, true ) ) {
            unset( $property['items'] );
        }

        if ( in_array( 'array', $types, true ) && ! in_array( 'object', $types, true ) ) {
            unset( $property['properties'] );
        }

        if ( ! array_diff( $types, array( 'string', 'boolean', 'integer', 'number', 'null' ) ) ) {
            unset( $property['properties'], $property['items'] );
        }

        return $property;
    }
}
