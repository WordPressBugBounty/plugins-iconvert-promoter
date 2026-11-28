<?php

namespace CSPromo\Core\Helpers;

use CSPromo\Core\PostTypes\PromoPopupsSettings;

/**
 * Normalizes the popup layout settings that come from a request ( the template preview,
 * the popup preview ). Each method takes an unslashed value and returns a known value or
 * the default, so nothing user-typed reaches the block attributes.
 */
class Sanitizer {

	const SEPARATOR = '#';

	const ALIGNS = array( 'start', 'center', 'end' );

	const CONTENT_POSITIONS = array( 'over-content', 'above-content' );

	/**
	 * A key of PromoPopupsSettings::getTypes().
	 */
	public static function promoType( $value, $default = 'simple-popup' ) {
		$value = is_string( $value ) ? sanitize_key( $value ) : '';

		return array_key_exists( $value, PromoPopupsSettings::getTypes() ) ? $value : $default;
	}

	/**
	 * One of start, center, end.
	 */
	public static function align( $value, $default = 'center' ) {
		return is_string( $value ) && in_array( $value, self::ALIGNS, true ) ? $value : $default;
	}

	/**
	 * "vertical#horizontal" ( popups ) or "vertical" ( floating bar ), each part an align.
	 */
	public static function position( $value, $default = 'center#center' ) {
		if ( ! is_string( $value ) || $value === '' ) {
			return $default;
		}

		if ( strpos( $value, self::SEPARATOR ) === false ) {
			return self::align( $value );
		}

		list( $vertical, $horizontal ) = explode( self::SEPARATOR, $value, 2 );

		return self::align( $vertical ) . self::SEPARATOR . self::align( $horizontal );
	}

	/**
	 * Floating bar content position: over-content or above-content ( "Push content" ).
	 */
	public static function contentPosition( $value, $default = 'over-content' ) {
		$value = is_string( $value ) ? sanitize_key( $value ) : '';

		return in_array( $value, self::CONTENT_POSITIONS, true ) ? $value : $default;
	}

	/**
	 * "none" or "<type>#<name>", as in the animation select options ( e.g. effectFading#fadeIn ).
	 */
	public static function animation( $value, $default = '' ) {
		if ( ! is_string( $value ) ) {
			return $default;
		}

		if ( $value === 'none' || preg_match( '/^[A-Za-z0-9_]+(-[A-Za-z0-9_]+)*#[A-Za-z0-9_]+$/', $value ) ) {
			return $value;
		}

		return $default;
	}

	/**
	 * Seconds, a positive number.
	 */
	public static function animationDuration( $value, $default = 1 ) {
		if ( ! is_numeric( $value ) ) {
			return $default;
		}

		$value = (float) $value;

		return $value > 0 ? $value : $default;
	}

	/**
	 * Sanitizes the known keys of a settings array and drops every other key.
	 *
	 * @param array $settings Unslashed settings, e.g. the decoded "settings" query value.
	 * @param array $keys     The keys to keep.
	 * @return array
	 */
	public static function promoSettings( $settings, $keys = array( 'promoType', 'position', 'contentPosition', 'animationIn', 'animationOut', 'animationDuration' ) ) {
		if ( ! is_array( $settings ) ) {
			return array();
		}

		$map = array(
			'promoType'         => 'promoType',
			'position'          => 'position',
			'contentPosition'   => 'contentPosition',
			'animationIn'       => 'animation',
			'animationOut'      => 'animation',
			'animationDuration' => 'animationDuration',
		);

		$result = array();
		foreach ( $keys as $key ) {
			if ( isset( $map[ $key ] ) && array_key_exists( $key, $settings ) ) {
				$result[ $key ] = call_user_func( array( self::class, $map[ $key ] ), $settings[ $key ] );
			}
		}

		return $result;
	}
}
