<?php
/**
 * Plugin Name: mee-lang Pro
 * Description: Unlocks the extra languages for mee-lang. Install this on sites that need three languages or more.
 * Version: 1.0.0
 * Author: Breed Art Studios
 * License: GPLv2 or later
 * Requires Plugins: mee-lang
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Il numero di lingue di traduzione che questo sito puo' avere. */
add_filter( 'mee_lang_secondary_languages', function () {
	return 20;
} );
