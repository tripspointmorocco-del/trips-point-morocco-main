<?php
/**
 * Output for the migration scripts.
 *
 * On the command line every call goes straight to WP-CLI. When an administrator runs a script
 * from Tools → Trips Point updates (inc/admin/migrations.php), the lines are collected in
 * TPM9_Migration_IO::$lines and shown on that page, and error() stops the script by throwing
 * TPM9_Migration_Stop instead of ending the request.
 *
 * @package TripsPoint
 */

if ( ! class_exists( 'TPM9_Migration_IO' ) ) {

	/** Thrown by TPM9_Migration_IO::error() when a script runs from wp-admin. */
	class TPM9_Migration_Stop extends Exception {}

	final class TPM9_Migration_IO {

		/** @var string[]|null Collected lines (wp-admin run), or null on the command line. */
		public static $lines = null;

		private static function cli() {
			return null === self::$lines && defined( 'WP_CLI' ) && WP_CLI && class_exists( 'WP_CLI' );
		}

		public static function log( $message ) {
			if ( self::cli() ) {
				WP_CLI::log( $message );
				return;
			}
			self::$lines[] = (string) $message;
		}

		public static function warning( $message ) {
			if ( self::cli() ) {
				WP_CLI::warning( $message );
				return;
			}
			self::$lines[] = 'Warning: ' . $message;
		}

		public static function success( $message ) {
			if ( self::cli() ) {
				WP_CLI::success( $message );
				return;
			}
			self::$lines[] = 'Success: ' . $message;
		}

		/**
		 * Table of rows (arrays keyed by field).
		 *
		 * @param array    $rows   Rows.
		 * @param string[] $fields Columns, in order.
		 */
		public static function table( array $rows, array $fields ) {
			if ( self::cli() && function_exists( 'WP_CLI\\Utils\\format_items' ) ) {
				WP_CLI\Utils\format_items( 'table', $rows, $fields );
				return;
			}
			$width = array();
			foreach ( $fields as $field ) {
				$width[ $field ] = strlen( $field );
				foreach ( $rows as $row ) {
					$width[ $field ] = max( $width[ $field ], strlen( (string) ( $row[ $field ] ?? '' ) ) );
				}
			}
			$line = static function ( $cells ) use ( $fields, $width ) {
				$out = array();
				foreach ( $fields as $field ) {
					$out[] = str_pad( (string) ( $cells[ $field ] ?? '' ), $width[ $field ] );
				}
				return rtrim( implode( ' | ', $out ) );
			};
			self::log( $line( array_combine( $fields, $fields ) ) );
			foreach ( $rows as $row ) {
				self::log( $line( $row ) );
			}
		}

		public static function error( $message ) {
			if ( self::cli() ) {
				WP_CLI::error( $message ); // Exits.
			}
			self::$lines[] = 'Error: ' . $message;
			throw new TPM9_Migration_Stop( (string) $message );
		}
	}
}
