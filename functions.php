<?php
/**
 * Oudgoud block theme setup.
 */

if ( ! defined( 'ABSPATH' ) ) {
	http_response_code( 403 );
	exit;
}

if ( ! isset( $content_width ) ) {
	$content_width = 1100;
}

/**
 * Register theme features shared by the front end and block editors.
 */
function haven_setup() {
	load_theme_textdomain( 'oudgoud', get_template_directory() . '/languages' );

	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'wp-block-styles' );
	remove_theme_support( 'core-block-patterns' );

	/*
	 * A theme-relative path is read from disk and inlined into the editor
	 * settings. A URL would be fetched over HTTP, which fails behind the
	 * staging basic-auth guard and inlines the 401 page instead.
	 */
	add_editor_style( 'style.css' );

	add_image_size( 'featured-short', 360, 240, true );
}
add_action( 'after_setup_theme', 'haven_setup' );

/**
 * Remove wide text everywhere. The page editor also removes full width on the default template.
 */
function haven_text_block_alignments( $args ) {
	if ( 'text' !== ( $args['category'] ?? '' ) || empty( $args['supports']['align'] ) ) {
		return $args;
	}

	$alignments = $args['supports']['align'];
	if ( true === $alignments ) {
		$alignments = array( 'left', 'center', 'right', 'wide', 'full' );
	}

	$args['supports']['align'] = array_values( array_diff( $alignments, array( 'wide' ) ) );
	return $args;
}
add_filter( 'register_block_type_args', 'haven_text_block_alignments' );

/**
 * Resolve a theme asset's path, URI, and cache version.
 *
 * Development environments use file modification times. Production and
 * staging use the version declared in style.css, so every release that changes
 * theme assets must update the theme Version header.
 *
 * @param string $relative_path Theme-relative asset path.
 * @return array Asset path, URI, and version.
 */
function haven_get_theme_asset( $relative_path ) {
	static $theme_version;
	$theme_version ??= (string) wp_get_theme()->get( 'Version' );

	$path    = get_theme_file_path( $relative_path );
	$version = $theme_version;
	if ( in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) && is_file( $path ) ) {
		$version = (string) ( filemtime( $path ) ?: $theme_version );
	}

	return array(
		'path'    => $path,
		'uri'     => get_theme_file_uri( $relative_path ),
		'version' => $version,
	);
}

/** Theme script handles follow their filenames. */
function haven_enqueue_script( string $name, array $dependencies = array() ): void {
	$asset = haven_get_theme_asset( "js/$name.js" );
	wp_enqueue_script( "oudgoud-$name", $asset['uri'], $dependencies, $asset['version'], true );
}

function haven_enqueue_style( string $name ): void {
	$asset = haven_get_theme_asset( "css/$name.css" );
	wp_enqueue_style( "oudgoud-$name", $asset['uri'], array(), $asset['version'] );
}

/**
 * Provide theme icons until a Site Icon is configured in WordPress.
 */
function haven_output_fallback_site_icons() {
	if ( has_site_icon() ) {
		return;
	}

	$icons = array(
		'favicon-32'       => '32x32',
		'favicon-192'      => '192x192',
		'apple-touch-icon' => '180x180',
	);

	foreach ( $icons as $name => $sizes ) {
		$asset = haven_get_theme_asset( "images/$name.png" );

		printf(
			'<link rel="%1$s" href="%2$s" sizes="%3$s" type="image/png">' . "\n",
			'apple-touch-icon' === $name ? 'apple-touch-icon' : 'icon',
			esc_url( add_query_arg( 'ver', $asset['version'], $asset['uri'] ) ),
			esc_attr( $sizes )
		);
	}
}
add_action( 'wp_head', 'haven_output_fallback_site_icons', 2 );

/**
 * Preload fonts used by the above-the-fold header and page title.
 */
function haven_preload_primary_fonts() {
	$font_urls = array(
		get_theme_file_uri( 'css/fonts/arvo-latin-700.woff2' ),
		get_theme_file_uri( 'css/fonts/bevan-latin-400.woff2' ),
	);

	foreach ( $font_urls as $font_url ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( $font_url )
		);
	}
}
add_action( 'wp_head', 'haven_preload_primary_fonts', 1 );

/**
 * Register Oudgoud block styles.
 */
function haven_register_block_styles() {
	register_block_style(
		'core/cover',
		array(
			'name'  => 'small-panorama',
			'label' => __( 'Klein panorama', 'oudgoud' ),
		)
	);
	register_block_style(
		'core/query',
		array(
			'name'  => 'mobile-scroll',
			'label' => __( 'Mobiel scrollen', 'oudgoud' ),
		)
	);
}
add_action( 'init', 'haven_register_block_styles' );

/**
 * Offer an FAQ in the inserter with WordPress's built-in question and answer controls.
 */
function haven_register_faq_variation( array $variations, WP_Block_Type $block_type ): array {
	if ( 'core/accordion' !== $block_type->name ) {
		return $variations;
	}

	$variations[] = array(
		'name'        => 'oudgoud/faq',
		'title'       => __( 'FAQ', 'oudgoud' ),
		'description' => __( 'Veelgestelde vragen met uitklapbare antwoorden.', 'oudgoud' ),
		'keywords'    => array( __( 'veelgestelde vragen', 'oudgoud' ), __( 'antwoord', 'oudgoud' ) ),
		'icon'        => 'editor-help',
		'attributes'  => array(
			'className'    => 'oudgoud-faq',
			'iconPosition' => 'left',
		),
		'isActive'    => array( 'className' ),
		'scope'       => array( 'inserter' ),
	);

	return $variations;
}
add_filter( 'get_block_type_variations', 'haven_register_faq_variation', 10, 2 );

/**
 * Register the callout and its editor controls.
 */
function haven_register_callout_block() {
	$editor = haven_get_theme_asset( 'js/callout.js' );

	wp_register_script(
		'oudgoud-callout-editor',
		$editor['uri'],
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		$editor['version'],
		true
	);

	register_block_type( __DIR__ . '/blocks/callout' );
}
add_action( 'init', 'haven_register_callout_block' );

/**
 * Load component styles only when their owning blocks are rendered.
 */
function haven_register_block_stylesheets() {
	$stylesheets = array(
		'core/navigation' => 'navigation',
		'core/archives'   => 'news-date-selector',
		'core/accordion'  => 'faq',
		'core/query'      => 'news-query',
		'core/columns'    => 'horizontal-tiles',
		'core/cover'      => 'landing-cover',
		'core/comments'   => 'comments',
		'oudgoud/callout' => 'callout',
	);

	foreach ( $stylesheets as $block_name => $name ) {
		$asset = haven_get_theme_asset( "css/$name.css" );
		wp_enqueue_block_style(
			$block_name,
			array(
				'handle' => "oudgoud-$name",
				'src'    => $asset['uri'],
				'ver'    => $asset['version'],
				'path'   => $asset['path'],
			)
		);
	}
}
add_action( 'init', 'haven_register_block_stylesheets' );

/**
 * Check whether parsed block data belongs to the news date selector.
 *
 * @param array $parsed_block Parsed block data.
 * @return bool Whether this is the theme's Archives block.
 */
function haven_is_news_date_selector_block( $parsed_block ) {
	if ( 'core/archives' !== $parsed_block['blockName'] ) {
		return false;
	}

	$class_name = $parsed_block['attrs']['className'] ?? '';
	$classes    = (array) preg_split( '/\s+/', trim( $class_name ) );

	return in_array( 'news-date-selector', $classes, true );
}

/**
 * Limit the news date selector to the main feed and monthly archives.
 *
 * The Archives block is present in the shared archive template so visitors can
 * switch months. Returning an empty string here prevents both markup and the
 * archive-count query on category, tag, author, and other archive pages.
 *
 * @param string|null $pre_render   Short-circuit value from an earlier filter.
 * @param array       $parsed_block Parsed block data.
 * @return string|null Empty markup outside supported views, otherwise unchanged.
 */
function haven_pre_render_news_date_selector( $pre_render, $parsed_block ) {
	if ( ! haven_is_news_date_selector_block( $parsed_block ) ) {
		return $pre_render;
	}

	$is_editor_request = is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST );
	$is_news_page      = is_home() || is_page_template( 'template-news-page' );

	if ( $is_editor_request || $is_news_page || is_month() ) {
		return $pre_render;
	}

	return '';
}
add_filter( 'pre_render_block', 'haven_pre_render_news_date_selector', 10, 2 );

/**
 * Give the Core Archives dropdown a site-specific visible label.
 *
 * @param string $block_content Rendered Archives block markup.
 * @param array  $parsed_block  Parsed block data.
 * @return string Updated block markup.
 */
function haven_label_news_date_selector( $block_content, $parsed_block ) {
	if ( ! haven_is_news_date_selector_block( $parsed_block ) ) {
		return $block_content;
	}

	$processor = new WP_HTML_Tag_Processor( $block_content );

	if (
		$processor->next_tag(
			array(
				'tag_name'   => 'LABEL',
				'class_name' => 'wp-block-archives__label',
			)
		) &&
		$processor->next_token() &&
		'#text' === $processor->get_token_name()
	) {
		$processor->set_modifiable_text( __( 'Oud nieuws', 'oudgoud' ) );
	}

	return $processor->get_updated_html();
}
add_filter( 'render_block_core/archives', 'haven_label_news_date_selector', 10, 2 );

/**
 * Load the theme stylesheet on top of Global Styles.
 */
function haven_enqueue_assets() {
	$stylesheet = haven_get_theme_asset( 'style.css' );
	wp_enqueue_style( 'oudgoud-style', $stylesheet['uri'], array(), $stylesheet['version'] );
	wp_style_add_data( 'oudgoud-style', 'path', $stylesheet['path'] );

	haven_enqueue_script( 'header-navigation' );
	wp_script_add_data( 'oudgoud-header-navigation', 'strategy', 'defer' );
}
add_action( 'wp_enqueue_scripts', 'haven_enqueue_assets' );

require_once __DIR__ . '/form-dialogs.php';

/**
 * Load block-editor features required by the current editing context.
 */
function haven_enqueue_block_editor_assets() {
	haven_enqueue_script( 'news-cards-query-variation', array( 'wp-blocks', 'wp-i18n' ) );
	haven_enqueue_script( 'wide-image-compatibility', array( 'wp-element', 'wp-hooks' ) );

	$screen = get_current_screen();
	if ( $screen && 'post' === $screen->base && 'page' === $screen->post_type ) {
		haven_enqueue_script( 'landing-page-editor', array( 'wp-blocks', 'wp-data', 'wp-dom-ready', 'wp-hooks' ) );
	}
}
add_action( 'enqueue_block_editor_assets', 'haven_enqueue_block_editor_assets' );

/**
 * Load editor-only canvas styles that target the landing-page body class.
 *
 * These are not registered with add_editor_style(): when legacy blocks force
 * a non-iframed editor, editor styles are prefixed with .editor-styles-wrapper
 * and a body-class selector can no longer match. Block assets are loaded
 * unprefixed into the iframe, or into the admin document without one.
 */
function haven_enqueue_editor_canvas_assets() {
	if ( is_admin() ) {
		haven_enqueue_style( 'editor-landing-page' );
	}
}
add_action( 'enqueue_block_assets', 'haven_enqueue_editor_canvas_assets' );

/**
 * Allow only locally registered Oudgoud block patterns.
 *
 * Synced patterns and reusable blocks are user content and are not part of the
 * block pattern registry, so they remain available.
 */
function haven_restrict_block_patterns() {
	$registry = WP_Block_Patterns_Registry::get_instance();

	foreach ( $registry->get_all_registered() as $pattern ) {
		if ( ! str_starts_with( $pattern['name'], 'oudgoud/' ) ) {
			unregister_block_pattern( $pattern['name'] );
		}
	}
}
add_action( 'init', 'haven_restrict_block_patterns', PHP_INT_MAX );

// Prevent patterns from the WordPress.org Pattern Directory being registered.
add_filter( 'should_load_remote_block_patterns', '__return_false' );

/**
 * Remove non-Oudgoud patterns added directly to block editor settings.
 *
 * @param array $settings Editor settings.
 * @return array
 */
function haven_restrict_editor_patterns( $settings ) {
	$pattern_setting_keys = array(
		'__experimentalBlockPatterns',
		'__experimentalAdditionalBlockPatterns',
	);

	foreach ( $pattern_setting_keys as $setting_key ) {
		if ( empty( $settings[ $setting_key ] ) || ! is_array( $settings[ $setting_key ] ) ) {
			continue;
		}

		$settings[ $setting_key ] = array_values(
			array_filter(
				$settings[ $setting_key ],
				static fn( $pattern ) => str_starts_with( $pattern['name'] ?? '', 'oudgoud/' )
			)
		);
	}

	return $settings;
}
add_filter( 'block_editor_settings_all', 'haven_restrict_editor_patterns', 100 );

/**
 * Keep file-defined template structure locked in the Site Editor.
 * Navigation menu content remains editable through the Navigation screen.
 *
 * @param array                   $settings Editor settings.
 * @param WP_Block_Editor_Context $context  Current editor context.
 * @return array
 */
function haven_lock_site_editor_templates( $settings, $context ) {
	if ( isset( $context->name ) && 'core/edit-site' === $context->name ) {
		$settings['canLockBlocks'] = false;
	}

	return $settings;
}
add_filter( 'block_editor_settings_all', 'haven_lock_site_editor_templates', 10, 2 );
