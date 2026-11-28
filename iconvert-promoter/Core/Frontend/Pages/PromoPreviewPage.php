<?php

namespace CSPromo\Core\Frontend\Pages;

use CSPromo\Core\PostTypes\PromoPopups;
use CSPromo\Core\Traits\HasTemplate;
use CSPromo\Core\Frontend\PopupGenerate\PopupsListGenerator;
use CSPromo\Core\Services\TemplatesService;
use CSPromo\Core\Helpers\Sanitizer;
use KPromo\Core\Registry;
use KPromo\Core\StyleManager\StyleManager;
use stdClass;

class PromoPreviewPage {

	use HasTemplate;

	private $separator = '#';

	public function __construct() {
		add_action( 'wp_loaded', array( $this, 'guard_campaign_preview' ) );
		add_action( 'wp_loaded', array( $this, 'preview' ) );
		add_filter( 'single_template', array( $this, 'page_template' ) );
	}

	/**
	 * The campaign preview ( ?__iconvert-promoter-preview=<ID> ) renders any campaign, inactive ones too,
	 * so it is limited to the users who manage campaigns ( the plugin's admin pages need manage_options ).
	 */
	public function guard_campaign_preview() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only the presence of the parameter is checked.
		if ( ! isset( $_GET['__iconvert-promoter-preview'] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to preview campaigns.', 'iconvert-promoter' ), 403 );
		}
	}

	//Load template for specific page
	public function page_template( $page_template ) {
		global $post;

		if ( isset( $post->post_type ) && $post->post_type === 'cs-promo-popups' ) {
			$popup = PromoPopups::get( $post->ID );

			$this->maybe_preview_autosave( $post );

			wp_dequeue_style( 'admin-bar' );

			if ( $popup['popup_type'] === 'inline-promotion-bar' ) {
				return ICONVERTPR_PATH . '/frontend/templates/preview-inline-promotion-bar.php';
			} else {
				return ICONVERTPR_PATH . '/frontend/templates/preview-real.php';
			}
		}

		return $page_template;
	}

	private function maybe_preview_autosave( $post ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['iconvert-promoter-preview'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
			$preview_id  = sanitize_text_field( $_GET['iconvert-promoter-preview'] );
			$autoSavedID = PopupsListGenerator::getInstance()->getAutosaveID( $preview_id, $post->ID );
			if ( $autoSavedID > 0 ) {
				$new_post = get_post( $autoSavedID );
				global $wp_query, $more;
				$wp_query->posts[0] = $new_post;
				$more               = 1;
				setup_postdata( $new_post );

			}
		}
	}

	public function preview() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the nonce is checked below, before any value is read.
		if ( ! isset( $_GET['__iconvert-promoter-preview-remote-template'] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to preview templates.', 'iconvert-promoter' ), 403 );
		}

		check_admin_referer( 'iconvertpr_preview_remote_template' );

		$template_id = isset( $_GET['template_id'] ) ? absint( $_GET['template_id'] ) : 0;

		// sanitize_text_field() first ( what PHPCS knows ), then the Sanitizer keeps only known values.
		$promoType     = Sanitizer::promoType( isset( $_GET['promoType'] ) ? sanitize_text_field( wp_unslash( $_GET['promoType'] ) ) : '' );
		$position      = Sanitizer::position( isset( $_GET['position'] ) ? sanitize_text_field( wp_unslash( $_GET['position'] ) ) : '' );
		$animation_in  = Sanitizer::animation( isset( $_GET['animationIn'] ) ? sanitize_text_field( wp_unslash( $_GET['animationIn'] ) ) : '' );
		$animation_out = Sanitizer::animation( isset( $_GET['animationOut'] ) ? sanitize_text_field( wp_unslash( $_GET['animationOut'] ) ) : '' );
		$duration      = Sanitizer::animationDuration( isset( $_GET['animationDuration'] ) ? sanitize_text_field( wp_unslash( $_GET['animationDuration'] ) ) : '' );

		if ( strpos( $position, Sanitizer::SEPARATOR ) === false ) {
			$verticalAlign   = $position;
			$horizontalAlign = 'center';
		} else {
			list( $verticalAlign, $horizontalAlign ) = explode( Sanitizer::SEPARATOR, $position, 2 );
		}

		// The content position applies only to a floating bar at the top.
		$contentPosition = 'over-content';
		if ( $verticalAlign === 'start' && isset( $_GET['contentPosition'] ) ) {
			$contentPosition = Sanitizer::contentPosition( sanitize_text_field( wp_unslash( $_GET['contentPosition'] ) ) );
		}

		$inline = $promoType === 'inline-promotion-bar';

		$args = array(
			'template_id'       => $template_id,

			'promoType'         => $promoType,
			'verticalAlign'     => $verticalAlign,
			'horizontalAlign'   => $horizontalAlign,
			'contentPosition'   => $contentPosition,

			'animationIn'       => $animation_in,
			'animationOut'      => $animation_out,

			'animationDuration' => $duration,
		);

		$output = $this->wrapper( $args );

		$skeleton = self::template(
			'css-skeleton',
			array(
				'content' => $output,
				'inline'  => $inline,
			),
			false,
			'frontend'
		);

		self::template(
			'preview',
			array(
				'content'  => $output,
				'skeleton' => $skeleton,
				'inline'   => $inline,
			),
			true,
			'frontend'
		);
		die();
	}

	public static function registerInlineFonts( $content ) {
		preg_match_all( '/style=["\'][^"\']*font-family:\s*([^;]*)[^"\']*["\']/', $content, $style_matches );
		foreach ( $style_matches[1] as $family ) {
			$family = trim( $family );
			if ( $family ) {
				StyleManager::getInstance()->registerFonts( $family );
				$weights = StyleManager::getInstance()->getFonts()[ $family ] ?? array();
				foreach ( $weights as $weight ) {
					// Register the font with the registry
					Registry::getInstance()->registerFonts( $family, $weight );
				}
			}
		}
	}

	public function wrapper( $args ) {
		$idPromo = 0;

		$promoType = $args['promoType'];

		$template_content = null;

		$align = $args['verticalAlign'] . $this->separator . $args['horizontalAlign'];

		if ( $promoType === 'floating-bar' ) {
			$align = $args['verticalAlign'];
		}

		$templateService = new TemplatesService(
			array(
				'promoType'         => $promoType,
				'position'          => $align,
				'contentPosition'   => $args['contentPosition'],
				'animationIn'       => $args['animationIn'],
				'animationOut'      => $args['animationOut'],
				'animationDuration' => $args['animationDuration'],
			)
		);

		$template = $templateService->getTemplate( $args['template_id'] );

		if ( $template ) {
			call_user_func( ICONVERTPR_BUILDER_NS . '\\FrontendAssets::loadKubioAssets' );
			$template_content = $templateService->importContent( $template->content, 'preview-' . $args['template_id'] );

			add_action(
				'wp_enqueue_scripts',
				function () use ( $idPromo ) {

					wp_add_inline_script(
						'iconvertpr-popups-main',
						sprintf(
							'window.promoTriggersSettings = %s;',
							wp_json_encode(
								array(
									'params' => new stdClass(),
									'popups' => array(
										$idPromo => array(
											'preview' => array(),
										),
									),
								)
							)
						),
						'before'
					);
				}
			);

			$content = apply_filters( 'the_content', $template_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a core hook, fired on purpose.

			self::registerInlineFonts( $content );

			return $content;
		}

		return '';
	}
}
