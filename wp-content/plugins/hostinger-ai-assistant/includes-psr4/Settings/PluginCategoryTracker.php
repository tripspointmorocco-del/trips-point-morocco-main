<?php

namespace Hostinger\AiAssistant\Settings;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

/**
 * Remembers when each other-plugin ability category first showed up, so the Settings page can
 * flag recent ones as new. The first sighting is stored when the page lists the category.
 */
class PluginCategoryTracker {
    public const OPTION = 'hostinger_ai_assistant_plugin_categories_seen';

    private const NEW_PERIOD = 7 * DAY_IN_SECONDS;

    /**
     * @param array<int, array{category: string}> $groups
     */
    public function mark_new( array $groups ): array {
        $seen = $this->record( array_column( $groups, 'category' ) );
        $now  = time();

        foreach ( $groups as $index => $group ) {
            $groups[ $index ]['is_new'] = $now - $seen[ $group['category'] ] < self::NEW_PERIOD;
        }

        return $groups;
    }

    private function record( array $categories ): array {
        $saved   = get_option( self::OPTION, array() );
        $seen    = is_array( $saved ) ? $saved : array();
        $missing = array_diff( $categories, array_keys( $seen ) );

        if ( empty( $missing ) ) {
            return $seen;
        }

        $seen += array_fill_keys( $missing, time() );

        update_option( self::OPTION, $seen, false );

        return $seen;
    }
}
