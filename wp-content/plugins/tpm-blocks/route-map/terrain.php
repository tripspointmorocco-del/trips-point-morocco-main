<?php
namespace TripsPoint\BlockPack\RouteMap;

defined( 'ABSPATH' ) || exit;
?>
<rect width="960" height="390" fill="#f6e8c8"/>
<circle cx="148" cy="56" r="35" fill="#f8dfa7"/>
<?php if ( 'coast' === $map['terrain'] ) : ?>
    <path fill="#cce3df" d="M0 25C136 6 171 92 306 93s179-22 269 44 151 153 385 83v170H0Z"/>
    <path fill="#a8d0d1" d="M0 93c155-32 172 48 306 53s169-16 259 41 165 149 395 85v118H0Z"/>
    <path fill="none" stroke="#f9eed4" stroke-width="3" d="M0 25C136 6 171 92 306 93s179-22 269 44 151 153 385 83"/>
    <path fill="none" stroke="#80b8bb" stroke-opacity=".65" stroke-width="1.5" d="M44 166q33-13 64 0m-28 22q28-9 53 0m169 85q42-16 79 0m-144 24q28-12 59 0m330 32q33-16 78 0m20 18q29-13 62 0M55 337q38-16 78 0"/>
<?php else : ?>
    <path fill="#e9d3a9" d="m0 120 72-43 47 18L238 5l41 42 63-29 95 66 62-25 49 28 76-54 41 33 96-45 59 46 45-14 95 53v177H0Z"/>
    <path fill="#d4b48c" d="M0 154 103 109l45 16L238 5l-30 77 65-35 30 53 39-82 40 60 55 6-68 29 68 24 62-78 15 52 34-24 76-54-17 67 58-34 22 31 74-76-14 65 73-19 53 42 31-24 56 25v129H0Z"/>
    <path fill="#f6e3bf" d="m194 69 44-64 41 42-26-6-19 20-7-20Zm127-21 21-30 34 24-16-5-14 13-5-12Zm284 0 19-15 37 29-25-9-17 12-1-10Zm122 10 34-37 34 28-23-4-20 15 1-16Z"/>
    <path fill="#bd9877" opacity=".47" d="m0 190 115-39 32 13 61-82-22 67 70-51 26 39 45-1 38-23 72 24 63-22 26 19 81-34-18 41 76-39 20 40 116-46 72 40 87-20v104H0Z"/>
    <?php if ( 'mountains' === $map['terrain'] ) : ?>
        <path fill="#d7c49d" d="M0 245c155-66 211 4 356-18s243-49 384-21 172 48 220 34v150H0Z"/>
        <path fill="#e8d8ae" d="M0 280c101 35 195 32 277 2s141-38 268-7 232 38 415-1v116H0Z"/>
        <path fill="none" stroke="#ab946d" stroke-opacity=".5" d="M0 311q145 44 310-7t270 8 380-1M0 332q139 45 290 1t266 6 404-7"/>
    <?php else : ?>
        <path fill="#efd29b" d="M0 228c150 43 221-15 359-16 168-1 265 114 428 53 62-23 104-40 173-34v159H0Z"/>
        <path fill="#e6bc77" d="M0 291c163 70 231-52 393-31 99 13 151 60 283 54 115-5 165-62 284-60v136H0Z"/>
        <path fill="#f2d59a" d="M0 340c176-57 291 37 434-4 121-35 163-29 274-5 85 18 168-27 252-19v78H0Z"/>
        <path fill="none" stroke="#bc8f52" stroke-opacity=".48" stroke-width="1.5" d="M15 316c112 45 187 1 262-17m12-22c108-28 148 11 236 39m35 24c79 19 159 19 227-9m-10-26c76-29 114-44 177-42M10 365c141-40 217-4 298 4m113-17c72-15 122-24 176-18"/>
    <?php endif; ?>
<?php endif; ?>
<?php if ( $map['water'] ) : ?>
    <path fill="none" stroke="#83bfcd" stroke-width="7" stroke-linecap="round" d="M373 169c31 17 37 45 68 47s64 27 58 56 29 38 58 40 61 27 49 79"/>
    <path fill="none" stroke="#bce1e5" stroke-width="2" stroke-linecap="round" d="M373 169c31 17 37 45 68 47s64 27 58 56 29 38 58 40 61 27 49 79"/>
    <text class="tpm-route-map-water" x="524" y="295"><?php echo esc_html( $map['water'] ); ?></text>
<?php endif; ?>
