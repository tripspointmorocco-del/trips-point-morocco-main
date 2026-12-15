<?php
define( 'WP_CACHE', true );



/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the web site, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * Localized language
 * * ABSPATH
 *
 * @link https://wordpress.org/support/article/editing-wp-config-php/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'u530029138_31AmJ' );

/** Database username */
define( 'DB_USER', 'u530029138_jbxEn' );

/** Database password */
define( 'DB_PASSWORD', 'Alix@2313' );

/** Database hostname */
define( 'DB_HOST', '127.0.0.1' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',          'kXdAjcOp!UA/$e~0~@(5*wlxT%5D.TNTuxf9$stHM!b%kAR&Azd|`Q4^ Z4$C=[e' );
define( 'SECURE_AUTH_KEY',   'py?*OB4c#$]I=pa<ihPWG6{Sd@3;%#5)5$$L>vBL3|Rw 2=,_Qd:98CrkCdNchT4' );
define( 'LOGGED_IN_KEY',     'Gov2dHIDRz$X%D2cUo)gpP$KC<6:|eZ>[fpLpB<_0#.FIGLh^#RbK^Ct1j0Q:,MP' );
define( 'NONCE_KEY',         'u#aSEBUedp8Xt@-2*p.EK6U.~q`*O}W[xYt[9|r #l qZH],<3{%vfDkLO;tO16]' );
define( 'AUTH_SALT',         'HbeK)PS0U)%POt4K5k#:2)akUwP9#;D.uxALEI[jX9Fyi =zJlG#bIMZ^;SGW_BA' );
define( 'SECURE_AUTH_SALT',  '39g,XMoZNAkntC95@kxr/|%av#Y{]q)h9eR{`i8uRg&W,!!N77^U!C`,N{VIxeq{' );
define( 'LOGGED_IN_SALT',    'C>Pm)yLH6oH]~L+i,l9NQ(6G7jV?md@U0@7uwJZj=1s)Q>zCHx }.]&*B+v!tb#J' );
define( 'NONCE_SALT',        ',^7]2#6,z09(Js.i1WN-#+Yuh8D/#J>.4;lg}P0X9$Wa^*U>lRn`4PuHw{>%N`gt' );
define( 'WP_CACHE_KEY_SALT', 'J^mVXW^^[@%_Cm8`}[`)(?9$Oc`49F%{0^Qf.UyE[*^?M7O:ZW`2cW,g<n<Vwx6B' );


/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'wp_';


/* Add any custom values between this line and the "stop editing" line. */



/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://wordpress.org/support/article/debugging-in-wordpress/
 */
if ( ! defined( 'WP_DEBUG' ) ) {
	define( 'WP_DEBUG', false );
}
// Never print PHP errors to visitors (they reveal file paths); log them instead.
if ( ! defined( 'WP_DEBUG_DISPLAY' ) ) {
	define( 'WP_DEBUG_DISPLAY', false );
}
@ini_set( 'display_errors', '0' );

define( 'FS_METHOD', 'direct' );
define( 'COOKIEHASH', '9eb9f889acba85fb72d9e8146bcc5d6b' );
define( 'WP_AUTO_UPDATE_CORE', 'minor' );
define( 'WP_MEMORY_LIMIT', '1536M' );
/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
 /* SC_WC */
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
