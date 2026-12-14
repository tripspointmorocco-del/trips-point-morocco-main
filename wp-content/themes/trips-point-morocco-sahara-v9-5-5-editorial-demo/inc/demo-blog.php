<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * V9.5.5 Demo Blog installer.
 * Creates only content marked with _tpm955_demo_blog and never overwrites normal posts.
 */
function tpm955_demo_find_post_by_slug( $slug, $post_type = 'post' ) {
    $q = new WP_Query( array(
        'post_type'      => $post_type,
        'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
        'name'           => sanitize_title( $slug ),
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'no_found_rows'  => true,
    ) );
    return ! empty( $q->posts[0] ) ? (int) $q->posts[0] : 0;
}

function tpm955_demo_asset_attachment( $filename, $title ) {
    $existing = get_posts( array(
        'post_type'      => 'attachment',
        'post_status'    => 'inherit',
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'meta_key'       => '_tpm955_demo_asset',
        'meta_value'     => sanitize_file_name( $filename ),
        'no_found_rows'  => true,
    ) );
    if ( ! empty( $existing[0] ) ) return (int) $existing[0];

    $source = get_template_directory() . '/assets/images/blog-demo/' . basename( $filename );
    if ( ! is_readable( $source ) ) return 0;

    $bytes = file_get_contents( $source );
    if ( false === $bytes ) return 0;
    $upload = wp_upload_bits( sanitize_file_name( $filename ), null, $bytes );
    if ( ! empty( $upload['error'] ) ) return 0;

    $type = wp_check_filetype( $upload['file'] );
    $attachment_id = wp_insert_attachment( array(
        'post_mime_type' => $type['type'],
        'post_title'     => sanitize_text_field( $title ),
        'post_content'   => '',
        'post_status'    => 'inherit',
    ), $upload['file'] );
    if ( is_wp_error( $attachment_id ) || ! $attachment_id ) return 0;

    require_once ABSPATH . 'wp-admin/includes/image.php';
    $meta = wp_generate_attachment_metadata( $attachment_id, $upload['file'] );
    if ( $meta ) wp_update_attachment_metadata( $attachment_id, $meta );
    update_post_meta( $attachment_id, '_tpm955_demo_asset', sanitize_file_name( $filename ) );
    update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $title ) );
    return (int) $attachment_id;
}

function tpm955_demo_img( $attachment_id, $alt, $caption = '' ) {
    $url = $attachment_id ? wp_get_attachment_image_url( $attachment_id, 'large' ) : '';
    if ( ! $url ) return '';
    $html  = '<figure class="wp-block-image size-large">';
    $html .= '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async">';
    if ( $caption ) $html .= '<figcaption>' . esc_html( $caption ) . '</figcaption>';
    $html .= '</figure>';
    return $html;
}

function tpm955_demo_blog_definitions( $img ) {
    $camp = isset( $img['camp'] ) ? $img['camp'] : 0;
    $dunes = isset( $img['dunes'] ) ? $img['dunes'] : 0;
    $atlas = isset( $img['atlas'] ) ? $img['atlas'] : 0;
    $essa = isset( $img['essa'] ) ? $img['essa'] : 0;
    $road = isset( $img['road'] ) ? $img['road'] : 0;
    $desert = isset( $img['desert'] ) ? $img['desert'] : 0;

    return array(
        array(
            'slug' => 'merzouga-luxury-camp-guide-demo',
            'title' => 'Merzouga Luxury Desert Camp — What to Check Before Booking',
            'category' => 'Desert & Sahara',
            'excerpt' => 'A practical guide to choosing a Merzouga camp: tent comfort, bathrooms, temperature, electricity, meals, transport and the questions worth asking before you book.',
            'hero_kicker' => 'Camp guide · Merzouga · practical planning',
            'hero_subtitle' => 'What to Check Before Booking',
            'quick_answer' => 'Look beyond the word “luxury”. Confirm the bathroom setup, seasonal heating or cooling, electricity, quiet hours, meal plan and how you reach the camp before paying.',
            'thumb' => $camp,
            'content' =>
                '<h2 id="why-camp-choice-matters">Why Your Camp Choice Matters</h2>' .
                '<p>In the Sahara, the overnight stay is part of the experience rather than just a place to sleep. Small differences in location, tent design and service can change how comfortable the night feels.</p>' .
                '<blockquote><p><strong>Quick rule:</strong> ask for practical details in writing before booking, especially when a package uses words such as premium or luxury.</p></blockquote>' .
                '<h2 id="standard-vs-luxury">Standard vs Luxury — What Usually Changes?</h2>' .
                '<table><thead><tr><th>Feature</th><th>Standard camp</th><th>Higher-comfort camp</th></tr></thead><tbody><tr><td>Bathroom</td><td>May be shared</td><td>Often private or ensuite</td></tr><tr><td>Bedding</td><td>Simple</td><td>More hotel-like</td></tr><tr><td>Electricity</td><td>Limited or shared</td><td>Usually easier in the tent</td></tr><tr><td>Temperature control</td><td>Basic</td><td>May include heating or cooling options</td></tr><tr><td>Dining</td><td>Included set meal</td><td>More elaborate service may be offered</td></tr></tbody></table>' .
                tpm955_demo_img( $camp, 'Desert camp accommodation near Merzouga', 'Demo editorial image — replace with your own verified camp photography.' ) .
                '<h2 id="location-reality">Camp Location — Ask Where It Actually Is</h2><p>Some camps are closer to the dune edge while others require a longer transfer. Ask how the final transfer works, how long it takes, and whether luggage travels separately.</p>' .
                '<div class="wp-block-group"><p><strong>Ask before booking:</strong> “Where is the camp located, how do we reach it, and what happens to our luggage during the transfer?”</p></div>' .
                '<h2 id="seasonal-comfort">Seasonal Comfort — Summer & Winter</h2><div class="wp-block-columns"><div class="wp-block-column"><h3>Warm months</h3><p>Ask about ventilation, shade, late-evening temperatures and whether cooling is available.</p></div><div class="wp-block-column"><h3>Cold nights</h3><p>Ask about blankets, heating arrangements and whether the bathroom is fully enclosed.</p></div></div>' .
                '<h2 id="night-experience">The Night You Are Hoping For</h2>' . tpm955_demo_img( $desert, 'Morocco desert evening atmosphere', 'A calm evening, dinner and time outdoors are often the most memorable parts of the stay.' ) .
                '<p>A typical evening may combine sunset, dinner, conversation, music or stargazing. The exact program varies, so the operator should tell you what is included rather than leaving it vague.</p>' .
                '<h2 id="camel-or-4x4">Camel Ride or 4×4 — You Should Have a Choice</h2>' . tpm955_demo_img( $dunes, 'Travelers crossing desert dunes', 'Ask whether camel and vehicle transfers are both possible for your group.' ) .
                '<p>Families, older travelers and anyone who prefers not to ride may want a vehicle transfer. Confirm alternatives before arrival rather than assuming they will be available.</p>' .
                '<h2 id="questions-before-booking">10 Questions to Ask Before You Book</h2><ol><li>Is the bathroom private for our tent?</li><li>Is hot water available at useful times?</li><li>What electricity is available inside the tent?</li><li>Is heating provided in colder months?</li><li>Is cooling available in hotter months?</li><li>How do we reach the camp?</li><li>What happens to our luggage?</li><li>What meals are included?</li><li>Can dietary requests be handled?</li><li>What are the cancellation and pickup rules?</li></ol>' .
                '<h2 id="dinner-breakfast">Dinner & Breakfast</h2><p>Ask what the meal plan includes and notify the operator of dietary requirements when booking. Do not wait until arrival to mention an allergy or important restriction.</p>' .
                '<h2 id="faq">Frequently Asked Questions</h2><details><summary>Is every “luxury” camp the same?</summary><p>No. The label is not a technical standard, so compare the actual facilities and included services.</p></details><details><summary>Should I ask for photos of the exact camp?</summary><p>Yes. Current photos and a clear description reduce misunderstandings about location and facilities.</p></details><details><summary>Can families avoid the camel transfer?</summary><p>Many operators can arrange a vehicle alternative, but you should confirm it before booking.</p></details>'
        ),
        array(
            'slug' => 'merzouga-vs-zagora-demo',
            'title' => 'Merzouga vs Zagora — Which Desert Trip Fits Your Schedule?',
            'category' => 'Desert & Sahara',
            'excerpt' => 'A straightforward comparison of travel time, landscapes and trip length for two popular desert routes from Marrakech.',
            'hero_kicker' => 'Desert comparison · Morocco',
            'hero_subtitle' => 'Which Route Fits Your Schedule?',
            'quick_answer' => 'Choose the route based on how many days you have and what kind of desert scenery you want. Do not choose only by the lowest advertised price.',
            'thumb' => $dunes,
            'content' => '<h2 id="quick-comparison">Quick Comparison</h2><table><thead><tr><th>Question</th><th>Merzouga</th><th>Zagora</th></tr></thead><tbody><tr><td>Typical trip length</td><td>Better with several days</td><td>Works with a shorter itinerary</td></tr><tr><td>Landscape</td><td>Large dune scenery</td><td>Rockier desert landscapes</td></tr><tr><td>Road time</td><td>Longer</td><td>Shorter</td></tr></tbody></table>' . tpm955_demo_img( $dunes, 'Sahara dunes in Morocco', 'Use the landscape you want to experience—not just the itinerary name—to choose your route.' ) . '<h2 id="who-should-choose-merzouga">Who Should Choose Merzouga?</h2><p>Merzouga is better suited to travelers who can dedicate enough time to the road journey and want a stronger dune-focused experience.</p><h2 id="who-should-choose-zagora">Who Should Choose Zagora?</h2><p>Zagora can suit a tighter schedule when the goal is to experience southern Morocco without spending as many days on the route.</p><h2 id="decision">How to Decide</h2><blockquote><p>Start with your available days, then compare road time, overnight stops, camp type and what is actually included.</p></blockquote><h2 id="faq">Frequently Asked Questions</h2><details><summary>Can I do Merzouga as a rushed overnight?</summary><p>It may be possible through some operators, but a heavily compressed schedule usually means very long driving days.</p></details><details><summary>Is one desert always “better”?</summary><p>No. The better choice depends on your schedule and priorities.</p></details>'
        ),
        array(
            'slug' => 'what-to-pack-sahara-demo',
            'title' => 'What to Pack for a Sahara Desert Tour in Morocco',
            'category' => 'Travel Tips',
            'excerpt' => 'A practical packing list for desert drives, camp nights, changing temperatures and long travel days in Morocco.',
            'hero_kicker' => 'Packing guide · Sahara',
            'hero_subtitle' => 'A Practical Checklist',
            'quick_answer' => 'Pack for temperature changes, sun exposure and long road days. A light layered system is usually more useful than one bulky outfit.',
            'thumb' => $road,
            'content' => '<h2 id="essentials">The Essentials</h2><ul><li>Comfortable walking shoes</li><li>Sun protection</li><li>Reusable water bottle</li><li>Phone charging cable and power bank</li><li>A light layer for evening</li><li>Personal medication</li></ul><h2 id="clothing">Clothing Strategy</h2><p>Use breathable layers during the day and keep a warmer layer accessible for the evening. Conditions vary significantly by season.</p>' . tpm955_demo_img( $road, 'Morocco road journey through desert landscapes', 'Keep frequently used items in a small day bag rather than your main luggage.' ) . '<h2 id="camp-night">For the Camp Night</h2><p>A compact light, warm layer and small overnight bag can make the camp stay easier. Ask your operator what luggage is transferred to camp.</p><h2 id="what-not-to-overpack">What Not to Overpack</h2><p>Avoid carrying unnecessary heavy items that make frequent hotel and vehicle changes harder.</p><h2 id="faq">Frequently Asked Questions</h2><details><summary>Do I need special desert clothing?</summary><p>No. Comfortable travel clothing, layers and sun protection are more important than a costume-style outfit.</p></details>'
        ),
        array(
            'slug' => 'best-time-morocco-desert-demo',
            'title' => 'Best Time for a Morocco Desert Tour — A Seasonal Guide',
            'category' => 'Travel Tips',
            'excerpt' => 'How temperature, daylight and crowd levels can change a Morocco desert itinerary across the year.',
            'hero_kicker' => 'When to go · Morocco desert',
            'hero_subtitle' => 'A Seasonal Guide',
            'quick_answer' => 'There is no single perfect month. Choose according to your tolerance for heat or cold, daylight, crowd levels and the rest of your Morocco itinerary.',
            'thumb' => $desert,
            'content' => '<h2 id="spring">Spring</h2><p>Spring can offer comfortable touring conditions, but exact temperatures vary and weather can change quickly.</p><h2 id="summer">Summer</h2><p>Heat becomes an important planning factor. Confirm vehicle comfort, camp conditions and activity timing.</p><h2 id="autumn">Autumn</h2><p>Autumn can be attractive for travelers looking for warm days with more moderate conditions than peak summer.</p><h2 id="winter">Winter</h2><p>Daytime touring may be pleasant while desert nights can feel cold. Ask about heating and bedding at camp.</p>' . tpm955_demo_img( $desert, 'Morocco Sahara landscape', 'Season changes the comfort of the same itinerary, especially at night.' ) . '<h2 id="faq">Frequently Asked Questions</h2><details><summary>Is the desert always hot?</summary><p>No. Night temperatures can be much cooler than daytime temperatures, especially in winter.</p></details>'
        ),
        array(
            'slug' => 'ait-ben-haddou-ouarzazate-guide-demo',
            'title' => 'Aït Ben Haddou & Ouarzazate — How to Plan the Day Trip',
            'category' => 'Day Trips',
            'excerpt' => 'What to expect from a long day across the High Atlas, including road time, stops, walking and what to confirm before departure.',
            'hero_kicker' => 'Day trip guide · High Atlas',
            'hero_subtitle' => 'How to Plan the Day Well',
            'quick_answer' => 'Treat this as a full travel day. Confirm pickup time, planned stops, guide arrangements and how much free time you will have on arrival.',
            'thumb' => $atlas,
            'content' => '<h2 id="why-go">Why Take This Route?</h2><p>The journey combines mountain scenery, historic architecture and a dramatic change of landscape from Marrakech.</p>' . tpm955_demo_img( $atlas, 'Atlas Mountains landscape in Morocco', 'The road itself is part of the experience, so allow enough time for stops.' ) . '<h2 id="timing">Timing Matters</h2><p>An early departure helps reduce the pressure on the return journey. Ask how many stops are planned and what is optional.</p><h2 id="walking">Walking & Footwear</h2><p>Expect uneven surfaces in historic villages and viewpoints. Comfortable shoes are more useful than formal footwear.</p><h2 id="faq">Frequently Asked Questions</h2><details><summary>Is this a short outing?</summary><p>No. It is generally a full-day road trip and should be planned as such.</p></details>'
        ),
        array(
            'slug' => 'essaouira-day-trip-guide-demo',
            'title' => 'Essaouira Day Trip from Marrakech — What to Expect',
            'category' => 'Day Trips',
            'excerpt' => 'A simple planning guide for a Marrakech to Essaouira day trip: travel time, free time, walking, food and what makes the coast different.',
            'hero_kicker' => 'Atlantic coast · Day trip',
            'hero_subtitle' => 'What to Expect',
            'quick_answer' => 'Essaouira works best for travelers who want a slower coastal day. Confirm whether the trip is guided throughout or mainly provides transport with free time.',
            'thumb' => $essa,
            'content' => '<h2 id="feel-of-the-day">The Feel of the Day</h2><p>Essaouira offers a different pace from Marrakech, with a walkable medina, Atlantic views and time that can be structured or independent.</p>' . tpm955_demo_img( $essa, 'Essaouira coast in Morocco', 'A day trip can combine walking, lunch and free time near the coast.' ) . '<h2 id="guided-or-free">Guided or Free Time?</h2><p>Different operators structure the day differently. Ask what is included so you know whether you are buying transport, a guided excursion, or both.</p><h2 id="what-to-bring">What to Bring</h2><p>A light layer can be useful near the coast, along with comfortable shoes and sun protection.</p><h2 id="faq">Frequently Asked Questions</h2><details><summary>Can I explore independently?</summary><p>That depends on the tour format. Many day trips include substantial free time, but confirm before booking.</p></details>'
        ),
    );
}

function tpm955_install_demo_blog() {
    if ( ! current_user_can( 'manage_options' ) ) return new WP_Error( 'forbidden', __( 'You do not have permission to install demo content.', 'mde' ) );

    $assets = array(
        'camp'   => tpm955_demo_asset_attachment( 'demo-3.jpg', 'Morocco desert camp' ),
        'dunes'  => tpm955_demo_asset_attachment( 'tour-merzouga.jpg', 'Merzouga desert dunes' ),
        'atlas'  => tpm955_demo_asset_attachment( 'tour-atlas.jpg', 'Atlas Mountains Morocco' ),
        'essa'   => tpm955_demo_asset_attachment( 'tour-essaouira.jpg', 'Essaouira Morocco coast' ),
        'road'   => tpm955_demo_asset_attachment( 'demo-2.jpg', 'Morocco road journey' ),
        'desert' => tpm955_demo_asset_attachment( 'hero-desert.jpg', 'Morocco Sahara landscape' ),
    );

    $guide_page = tpm955_demo_find_post_by_slug( 'travel-guide', 'page' );
    if ( ! $guide_page ) {
        $guide_page = wp_insert_post( array(
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => 'Travel Guide',
            'post_name'    => 'travel-guide',
            'post_content' => '',
        ) );
    }
    if ( ! is_wp_error( $guide_page ) && $guide_page && ! get_option( 'page_for_posts' ) ) {
        update_option( 'page_for_posts', (int) $guide_page );
    }

    $created = 0; $updated = 0;
    foreach ( tpm955_demo_blog_definitions( $assets ) as $item ) {
        $term = term_exists( $item['category'], 'category' );
        if ( ! $term ) $term = wp_insert_term( $item['category'], 'category' );
        $cat_id = is_wp_error( $term ) ? 0 : (int) ( is_array( $term ) ? $term['term_id'] : $term );

        $existing_id = tpm955_demo_find_post_by_slug( $item['slug'], 'post' );
        $postarr = array(
            'post_type'    => 'post',
            'post_status'  => 'publish',
            'post_title'   => $item['title'],
            'post_name'    => $item['slug'],
            'post_excerpt' => $item['excerpt'],
            'post_content' => wp_kses_post( $item['content'] ),
        );
        if ( $cat_id ) $postarr['post_category'] = array( $cat_id );

        if ( $existing_id && '1' === get_post_meta( $existing_id, '_tpm955_demo_blog', true ) ) {
            $postarr['ID'] = $existing_id;
            $post_id = wp_update_post( $postarr, true );
            $updated++;
        } elseif ( $existing_id ) {
            continue; // Never overwrite user-created content with the same slug.
        } else {
            $post_id = wp_insert_post( $postarr, true );
            $created++;
        }
        if ( is_wp_error( $post_id ) || ! $post_id ) continue;

        update_post_meta( $post_id, '_tpm955_demo_blog', '1' );
        update_post_meta( $post_id, '_tpm954_hero_kicker', $item['hero_kicker'] );
        update_post_meta( $post_id, '_tpm954_hero_subtitle', $item['hero_subtitle'] );
        update_post_meta( $post_id, '_tpm954_quick_answer', $item['quick_answer'] );
        update_post_meta( $post_id, '_tpm954_author_note', 'Trips Point Morocco editorial demo — replace with your real author credentials before launch.' );
        if ( ! empty( $item['thumb'] ) ) set_post_thumbnail( $post_id, (int) $item['thumb'] );
    }

    return array( 'created' => $created, 'updated' => $updated, 'page_id' => is_wp_error( $guide_page ) ? 0 : (int) $guide_page );
}

function tpm955_demo_blog_admin_menu() {
    add_theme_page(
        __( 'Demo Blog', 'mde' ),
        __( 'Demo Blog', 'mde' ),
        'manage_options',
        'tpm955-demo-blog',
        'tpm955_demo_blog_admin_page'
    );
}
add_action( 'admin_menu', 'tpm955_demo_blog_admin_menu' );

function tpm955_demo_blog_admin_page() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    $result = null;
    if ( isset( $_POST['tpm955_install_demo_blog'] ) ) {
        check_admin_referer( 'tpm955_install_demo_blog' );
        $result = tpm955_install_demo_blog();
        if ( ! is_wp_error( $result ) ) flush_rewrite_rules( false );
    }
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'TPM Demo Blog', 'mde' ); ?></h1>
        <p><?php esc_html_e( 'Creates a Travel Guide page and six editable demo articles using the V9.5.4 editorial layout. Existing non-demo posts are never overwritten.', 'mde' ); ?></p>
        <?php if ( is_wp_error( $result ) ) : ?>
            <div class="notice notice-error"><p><?php echo esc_html( $result->get_error_message() ); ?></p></div>
        <?php elseif ( is_array( $result ) ) : ?>
            <div class="notice notice-success"><p><?php echo esc_html( sprintf( __( 'Demo blog ready: %1$d created, %2$d refreshed.', 'mde' ), $result['created'], $result['updated'] ) ); ?></p></div>
        <?php endif; ?>
        <div class="card" style="max-width:760px;padding:22px">
            <h2><?php esc_html_e( 'Included demo content', 'mde' ); ?></h2>
            <ul style="list-style:disc;padding-left:22px">
                <li>Merzouga Luxury Desert Camp — What to Check Before Booking</li>
                <li>Merzouga vs Zagora — Which Desert Trip Fits Your Schedule?</li>
                <li>What to Pack for a Sahara Desert Tour in Morocco</li>
                <li>Best Time for a Morocco Desert Tour — A Seasonal Guide</li>
                <li>Aït Ben Haddou & Ouarzazate — How to Plan the Day Trip</li>
                <li>Essaouira Day Trip from Marrakech — What to Expect</li>
            </ul>
            <p><strong><?php esc_html_e( 'Note:', 'mde' ); ?></strong> <?php esc_html_e( 'This is starter/demo copy. Replace prices, operational claims, author credentials and photographs with your verified business information before publishing commercially.', 'mde' ); ?></p>
            <form method="post">
                <?php wp_nonce_field( 'tpm955_install_demo_blog' ); ?>
                <p><button type="submit" name="tpm955_install_demo_blog" value="1" class="button button-primary button-hero"><?php esc_html_e( 'Install / Refresh Demo Blog', 'mde' ); ?></button></p>
            </form>
        </div>
    </div>
    <?php
}
