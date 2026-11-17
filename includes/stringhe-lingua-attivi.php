<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'mee_lang_domini_attivi' ) ) {
	/**
	 * I text domain dei plugin attivi e del tema attivo.
	 *
	 * @return array
	 */
	function mee_lang_domini_attivi() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$tutti  = get_plugins();
		$domini = array( (string) wp_get_theme()->get( 'TextDomain' ) );
		foreach ( (array) get_option( 'active_plugins', array() ) as $file ) {
			$domini[] = ! empty( $tutti[ $file ]['TextDomain'] ) ? (string) $tutti[ $file ]['TextDomain'] : dirname( (string) $file );
		}
		return array_values( array_unique( array_filter( $domini ) ) );
	}
}
