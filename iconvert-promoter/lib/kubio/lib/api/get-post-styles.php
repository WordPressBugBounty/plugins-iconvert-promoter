<?php
namespace KPromo;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- hook names come from Utils::getStringWithNamespacePrefix(), which prefixes them with this plugin's own namespace ( KPromo ).

defined( 'ABSPATH' ) || exit;
use KPromo\Core\Utils;
use KPromo\Core\Arr;

add_action(
	'template_redirect',
	function () {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( Arr::has( $_REQUEST, Utils::getKubioUrlWithRestPrefix( '__kubio-rendered-styles' ) ) && Utils::canEdit() ) {
			wp_enqueue_scripts();
			$content = ob_start();
			wp_print_styles();
			$content = ob_get_clean();
			return wp_send_json_success(
				array(
					'content' => apply_filters( Utils::getStringWithNamespacePrefix( 'kubio/editor-rendered-styles' ), $content ),
				)
			);
		}
	},
	PHP_INT_MAX
);
