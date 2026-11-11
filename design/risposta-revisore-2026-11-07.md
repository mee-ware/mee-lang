<!-- BOZZA: si spedisce solo con la parola del titolare. -->

Subject: Re: [WordPress Plugin Directory] Review in Progress: mee-lang

Hello,

thank you for the review. The updated package is uploaded from the "Add your plugin" page with the account breedartstudios.

readme.txt: every comparative claim and the comparison table have been removed; the file now describes only what the plugin does.

No locked functionality: there is no licence check, no trial, no quota and no time limit anywhere in the code. This package handles the site language and one translation language, with all its features available. Further translation languages are added by a separate add-on plugin hosted outside WordPress.org, as in other bilingual plugins in the directory.

Styles and scripts are loaded with wp_register_style/script and wp_add_inline_style/script; no style or script tag is printed by hand.

Where the language of a "link this page" request is read, the nonce and the edit_post capability are checked at that point.

REQUEST_URI is read through esc_url_raw( wp_unslash( ... ) ) in redirect.php and url.php.

JSON-LD is printed only with wp_json_encode().

Activation: the cache table no longer uses the zero default date that strict MySQL rejects, and the database version is stored only when the table really exists.

load_plugin_textdomain is gone, and no .po files are in the package.

Best regards,
Luca Rezzolla
mee-table / Breed Art Studios
