<?php
/**
 * Contact Form 7 links shared by buttons and rich text.
 */

defined( 'ABSPATH' ) || exit;

function haven_enqueue_form_links() {
	if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
		return;
	}

	$links = array();
	foreach ( WPCF7_ContactForm::find( array( 'post_status' => 'publish' ) ) as $form ) {
		$links[] = array(
			/* translators: %s: Contact Form 7 title. */
			'title' => sprintf( __( 'Formulier: %s (dialoogvenster)', 'oudgoud' ), $form->title() ),
			'url'   => '#formulier-' . $form->hash(),
		);
	}

	if ( $links ) {
		$asset = haven_get_theme_asset( 'js/form-links.js' );
		wp_enqueue_script( 'oudgoud-form-links', $asset['uri'], array( 'wp-data', 'wp-block-editor' ), $asset['version'], true );
		wp_localize_script( 'oudgoud-form-links', 'oudgoudFormLinks', $links );
	}
}
add_action( 'enqueue_block_editor_assets', 'haven_enqueue_form_links' );

/**
 * A link can pass through several nested blocks. Schedule its form only once.
 */
function haven_prepare_form_dialogs( $html ) {
	static $seen = array();

	if ( ! str_contains( $html, '#formulier-' ) || ! function_exists( 'wpcf7_get_contact_form_by_hash' ) || is_admin() ) {
		return $html;
	}

	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag( 'a' ) ) {
		$href = $tags->get_attribute( 'href' );
		if ( ! is_string( $href ) || ! preg_match( '/^#formulier-([a-f0-9]{7})$/D', $href, $match ) ) {
			continue;
		}

		$id = substr( $href, 1 );
		if ( ! isset( $seen[ $id ] ) ) {
			$form        = wpcf7_get_contact_form_by_hash( $match[1] );
			$seen[ $id ] = $form && 'publish' === get_post_status( $form->id() );
			if ( $seen[ $id ] ) {
				add_action( 'wp_footer', static fn() => haven_render_form_dialog( $id, $form ) );
				add_action( 'wp_enqueue_scripts', 'haven_enqueue_form_dialogs', 20 );
			}
		}

		if ( $seen[ $id ] ) {
			$tags->set_attribute( 'aria-haspopup', 'dialog' );
			$tags->set_attribute( 'aria-controls', $id );
		}
	}
	return $tags->get_updated_html();
}
add_filter( 'render_block', 'haven_prepare_form_dialogs' );

function haven_render_form_dialog( $id, $form ) {
	?>
	<dialog class="form-dialog" id="<?php echo esc_attr( $id ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>-title">
		<header>
			<h2 id="<?php echo esc_attr( $id ); ?>-title"><?php echo esc_html( $form->title() ); ?></h2>
			<form method="dialog">
				<button type="submit" autofocus aria-label="<?php esc_attr_e( 'Sluiten', 'oudgoud' ); ?>">&times;</button>
			</form>
		</header>
		<?php echo do_shortcode( $form->shortcode() ); ?>
	</dialog>
	<?php
}

/** Share form assets between shortcodes and dialogs rendered in the footer. */
function haven_enqueue_form_assets() {
	$style  = haven_get_theme_asset( 'css/contact-form.css' );
	$script = haven_get_theme_asset( 'js/form-steps.js' );
	wp_enqueue_style( 'oudgoud-contact-form', $style['uri'], array(), $style['version'] );
	wp_enqueue_script( 'oudgoud-form-steps', $script['uri'], array( 'wp-i18n' ), $script['version'], true );
}
add_action( 'wpcf7_shortcode_callback', 'haven_enqueue_form_assets' );

function haven_enqueue_form_dialogs() {
	haven_enqueue_form_assets();
	$style  = haven_get_theme_asset( 'css/form-dialog.css' );
	$script = haven_get_theme_asset( 'js/form-dialog.js' );
	wp_enqueue_style( 'oudgoud-form-dialog', $style['uri'], array(), $style['version'] );
	wp_enqueue_script( 'oudgoud-form-dialog', $script['uri'], array(), $script['version'], true );
	if ( ! wp_script_is( 'contact-form-7' ) ) {
		wpcf7_enqueue_scripts();
	}
	if ( ! wp_style_is( 'contact-form-7' ) ) {
		wpcf7_enqueue_styles();
	}
}
