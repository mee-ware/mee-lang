```php
<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function mee_lang_registra_ponte() {
    add_shortcode( 'mee_ponte', 'mee_lang_shortcode_ponte' );
}

if ( did_action( 'init' ) ) {
    mee_lang_registra_ponte();
} else {
    add_action( 'init', 'mee_lang_registra_ponte' );
}

function mee_lang_shortcode_ponte( $atts = array(), $content = '', $tag = '' ) {
    if ( ! function_exists( 'mee_lang_gruppo' ) ) {
        return '';
    }

    $atts = shortcode_atts(
        array(
            'id' => 0,
            'da' => '',
            'a'  => '',
        ),
        is_array( $atts ) ? $atts : array(),
        'mee_ponte'
    );

    $post_id = absint( $atts['id'] );

    if ( ! $post_id ) {
        global $post;
        if ( $post instanceof WP_Post ) {
            $post_id = (int) $post->ID;
        } else {
            $post_id = function_exists( 'get_queried_object_id' ) ? (int) get_queried_object_id() : 0;
        }
    }

    if ( ! $post_id ) {
        return '<p>' . esc_html__( 'Post non trovato.', 'mee-lang' ) . '</p>';
    }

    $partner_id = (int) mee_lang_gruppo( $post_id );

    if ( ! $partner_id ) {
        return '<p>' . esc_html__( 'Nessun post gemello trovato.', 'mee-lang' ) . '</p>';
    }

    $post_corrente = get_post( $post_id );
    $post_partner  = get_post( $partner_id );

    if ( ! ( $post_corrente instanceof WP_Post ) || ! ( $post_partner instanceof WP_Post ) ) {
        return '<p>' . esc_html__( 'Post non valido.', 'mee-lang' ) . '</p>';
    }

    $lingua_corrente = function_exists( 'mee_lang_lingua_corrente' ) ? (string) mee_lang_lingua_corrente() : '';
    $lingua_post     = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $post_id ) : '';
    $lingua_partner  = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $partner_id ) : '';

    if ( $lingua_corrente !== '' && $lingua_post === $lingua_corrente ) {
        $post_sinistra   = $post_corrente;
        $lang_sinistra   = $lingua_post;
        $post_destra     = $post_partner;
        $lang_destra     = $lingua_partner;
    } else {
        $post_sinistra   = $post_partner;
        $lang_sinistra   = $lingua_partner;
        $post_destra     = $post_corrente;
        $lang_destra     = $lingua_post;
    }

    if ( isset( $atts['da'] ) && $atts['da'] !== '' ) {
        $lang_sinistra = sanitize_text_field( (string) $atts['da'] );
    }

    if ( isset( $atts['a'] ) && $atts['a'] !== '' ) {
        $lang_destra = sanitize_text_field( (string) $atts['a'] );
    }

    $testo_sinistra = (string) $post_sinistra->post_content;
    $testo_destra   = (string) $post_destra->post_content;

    if ( trim( wp_strip_all_tags( $testo_destra ) ) === '' && function_exists( 'mee_lang_traduci_testo' ) ) {
        $testo_destra = (string) mee_lang_traduci_testo( $testo_sinistra, $lang_sinistra, $lang_destra );
    }

    $messaggio = '';

    if ( isset( $_POST['mee_ponte_invia'] ) ) {
        if ( ! isset( $_POST['mee_ponte_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mee_ponte_nonce'] ) ), 'mee_ponte_salva' ) ) {
            $messaggio = __( 'Nonce non valido.', 'mee-lang' );
        } elseif ( ! current_user_can( 'edit_posts' ) ) {
            $messaggio = __( 'Permessi insufficienti.', 'mee-lang' );
        } else {
            $testo_invio = isset( $_POST['mee_ponte_testo'] ) ? wp_kses_post( wp_unslash( $_POST['mee_ponte_testo'] ) ) : '';
            $da_invio    = isset( $_POST['mee_ponte_da'] ) ? sanitize_text_field( wp_unslash( $_POST['mee_ponte_da'] ) ) : $lang_sinistra;
            $a_invio     = isset( $_POST['mee_ponte_a'] ) ? sanitize_text_field( wp_unslash( $_POST['mee_ponte_a'] ) ) : $lang_destra;
            $trad_invio  = isset( $_POST['mee_ponte_traduzione'] ) ? wp_kses_post( wp_unslash( $_POST['mee_ponte_traduzione'] ) ) : '';

            if ( function_exists( 'mee_lang_memoria_salva_a_mano' ) ) {
                mee_lang_memoria_salva_a_mano( $testo_invio, $da_invio, $a_invio, $trad_invio );
            }

            $messaggio   = __( 'Traduzione salvata in memoria.', 'mee-lang' );
            $testo_destra = $trad_invio;
        }
    }

    ob_start();
    ?>
    <div class="mee-ponte" data-id="<?php echo esc_attr( $post_id ); ?>">
        <?php if ( $messaggio !== '' ) : ?>
            <p class="mee-ponte-messaggio"><?php echo esc_html( $messaggio ); ?></p>
        <?php endif; ?>

        <div class="mee-ponte-colonne">
            <section class="mee-ponte-colonna mee-ponte-colonna-sinistra" lang="<?php echo esc_attr( $lang_sinistra ); ?>">
                <h3 class="mee-ponte-titolo-lingua"><?php echo esc_html( $lang_sinistra ); ?></h3>
                <div class="mee-ponte-contenuto">
                    <?php echo wp_kses_post( $testo_sinistra ); ?>
                </div>
            </section>

            <section class="mee-ponte-colonna mee-ponte-colonna-destra" lang="<?php echo esc_attr( $lang_destra ); ?>">
                <h3 class="mee-ponte-titolo-lingua"><?php echo esc_html( $lang_destra ); ?></h3>
                <div class="mee-ponte-contenuto">
                    <?php echo wp_kses_post( $testo_destra ); ?>
                </div>
            </section>
        </div>

        <?php if ( current_user_can( 'edit_posts' ) ) : ?>
            <form class="mee-ponte-form" method="post" action="">
                <?php wp_nonce_field( 'mee_ponte_salva', 'mee_ponte_nonce' ); ?>
                <input type="hidden" name="mee_ponte_invia" value="1">
                <input type="hidden" name="mee_ponte_da" value="<?php echo esc_attr( $lang_sinistra ); ?>">
                <input type="hidden" name="mee_ponte_a" value="<?php echo esc_attr( $lang_destra ); ?>">
                <input type="hidden" name="mee_ponte_testo" value="<?php echo esc_attr( $testo_sinistra ); ?>">

                <p>
                    <label for="mee-ponte-traduzione"><?php echo esc_html__( 'Traduzione manuale', 'mee-lang' ); ?></label><br>
                    <textarea id="mee-ponte-traduzione" name="mee_ponte_traduzione" rows="6" cols="80"><?php echo esc_textarea( $testo_destra ); ?></textarea>
                </p>
                <p>
                    <button type="submit"><?php echo esc_html__( 'Salva in memoria', 'mee-lang' ); ?></button>
                </p>
            </form>
        <?php endif; ?>
    </div>
    <?php

    return (string) ob_get_clean();
}
```