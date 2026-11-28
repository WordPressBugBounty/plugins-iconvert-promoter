<?php

namespace KPromo\Core\Background;

use KPromo\Core\Element;
use KPromo\Core\ElementBase;
use KPromo\Core\Utils;
use KPromo\Core\StyleManager\Props\BackgroundImage as BackgroundImageProp;
use KPromo\Core\StyleManager\Props\Background;

class BackgroundImage extends ElementBase {
	function __construct( $value ) {
		parent::__construct( $value, BackgroundDefaults::getDefaultImage() );
	}

	function wrapperComputedStyle() {

		if ( $this->useParallaxScript() ) {
			$url                      = esc_url( (string) $this->get( '0.source.url' ) );
			$style['backgroundImage'] = "url(\"$url\")";
		} else {
			$image   = $this->getMergedValue();
			$image   = $image[0];
			$bg      = new Background( 'background' );
			$bgImage = new BackgroundImageProp( $image, $bg->config( 'default' ) );
			$style   = $bgImage->toStyle();
		}
		// the featured image when the post has one ( "if available" ), the chosen image otherwise
		$featured_url = $this->useFeaturedImage() ? get_the_post_thumbnail_url( null, 'full' ) : false;
		if ( $featured_url ) {
			$featured_url             = esc_url( $featured_url );
			$style['backgroundImage'] = "url(\"$featured_url\")";
		}

		return $style;
	}

	function useParallaxScript() {
		return $this->get( '0.useParallax' );
	}
	function useFeaturedImage() {
		return $this->get( '0.useFeaturedImage' );
	}
	function useBackgroundLayer() {
		return $this->get( '0.forceBackgroundLayer' );
	}
	function getClasses() {
		$classes = array( 'background-layer' );
		if ( $this->useParallaxScript() ) {
			$classes[] = 'paraxify';
		}
		if ( $this->useBackgroundLayer() ) {
			$classes[] = 'forceBackgroundLayer';
		}

		return $classes;
	}

	function __toString() {
		$classes = $this->getClasses();

		$scriptData = Utils::useJSComponentProps(
			'parallax',
			array(
				'enabled' => $this->useParallaxScript(),
				'test'    => 'temp',
			)
		);

		return new Element(
			Element::DIV,
			array_merge(
				$scriptData,
				array(
					'style'     => $this->wrapperComputedStyle(),
					'className' => $classes,
				)
			)
		) . '';
	}
}
