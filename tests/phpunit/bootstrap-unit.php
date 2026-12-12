<?php
/**
 * Bootstrap for standalone unit tests.
 *
 * These tests exercise the pure parsing / conversion logic in isolation —
 * no WordPress, no database and no network. A few WordPress functions used by
 * the classes are stubbed minimally so the code under test can run.
 *
 * @package NExT_FC2Blog2WP
 */

require_once dirname( __DIR__, 2 ) . '/vendor/autoload.php';

if ( ! function_exists( 'esc_attr' ) ) {
	/**
	 * Minimal stub of WordPress' esc_attr().
	 *
	 * @param string $text Text to escape.
	 * @return string
	 */
	function esc_attr( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'wp_parse_url' ) ) {
	/**
	 * Minimal stub of WordPress' wp_parse_url().
	 *
	 * @param string $url       URL to parse.
	 * @param int    $component Component to retrieve.
	 * @return mixed
	 */
	function wp_parse_url( $url, $component = -1 ) {
		return parse_url( $url, $component );
	}
}

if ( ! function_exists( 'sanitize_key' ) ) {
	/**
	 * Minimal stub of WordPress' sanitize_key().
	 *
	 * @param string $key Key to sanitize.
	 * @return string
	 */
	function sanitize_key( $key ) {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
	}
}

require_once dirname( __DIR__, 2 ) . '/class/fc2_html_parser.php';
require_once dirname( __DIR__, 2 ) . '/class/next-fc2blog2wp_class.php';
