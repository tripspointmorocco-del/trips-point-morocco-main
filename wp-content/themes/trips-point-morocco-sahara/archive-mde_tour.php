<?php
/**
 * Tours archive with destination, type and sort filters.
 *
 * Filtering runs in tpm9_archive_filter_query() (inc/template-filters.php).
 *
 * @package TripsPoint
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();

// A published "Tours archive" layout replaces the built-in order of sections.
$tpm9_layout = function_exists( 'tpm9_render_layout' ) ? tpm9_render_layout( 'tours' ) : '';
?>
<main id="primary" tabindex="-1" class="tp-main">
    <?php
    if ( '' !== $tpm9_layout ) {
        echo $tpm9_layout; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered blocks.
    } else {
        tpm9_tour_archive_hero();
        get_template_part( 'template-parts/tours/archive-results' );
        tpm9_tour_archive_category();
        // Closing call to action, shared with the homepage (edited in the same place).
        get_template_part( 'template-parts/home/final' );
    }
    ?>
</main>
<?php
get_footer();
