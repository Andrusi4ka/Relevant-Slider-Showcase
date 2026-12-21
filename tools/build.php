<?php
/**
 * Builds the showcase's pages with the plugin's own code, on a local
 * WordPress with Relevant Slider (wp-swiper) installed.
 *
 *   php tools/build.php <name>   the page of one example of effects.php
 *   php tools/build.php --all    every example
 *   php tools/build.php          only index.html and the files
 *
 * Every run also writes the menu of index.html (the examples whose page is
 * there, in the order of effects.php) and the plugin's version, copies the
 * files the pages use (the plugin's CSS / JS, the photos and their sizes)
 * into wp-content/ and deletes from there what no page uses any more.
 *
 * The photos: tools/photos/*.jpg|png|webp, in the order of their names,
 * added to the site's media library once (a changed file is added again).
 *
 * The site: --wp=<folder of wp-load.php>, by default two folders up from
 * here (the showcase cloned into the site's folder). Only the plugin runs:
 * the site's theme and its other plugins are left out, so that nothing but
 * the slider shapes the pages.
 */

if ( 'cli' !== PHP_SAPI ) {
	exit( "Run it from the command line.\n" );
}

$rs_root = dirname( __DIR__ );
$rs_args = array_slice( $argv, 1 );
$rs_wp   = dirname( $rs_root );
$rs_only = array();
foreach ( $rs_args as $rs_arg ) {
	if ( 0 === strpos( $rs_arg, '--wp=' ) ) {
		$rs_wp = rtrim( substr( $rs_arg, 5 ), '/\\' );
	} else {
		$rs_only[] = $rs_arg;
	}
}

if ( ! file_exists( $rs_wp . '/wp-load.php' ) ) {
	exit( "No WordPress in $rs_wp (give --wp=<folder>).\n" );
}

// Before WordPress loads: only the plugin, no theme.
$rs_plugin = 'wp-swiper/wp-swiper.php';
$GLOBALS['wp_filter'] = array(
	'option_active_plugins' => array(
		10 => array(
			array(
				'function'      => function () use ( $rs_plugin ) {
					return array( $rs_plugin );
				},
				'accepted_args' => 1,
			),
		),
	),
	'template'              => array( 10 => array( array( 'function' => 'rs_showcase_no_theme', 'accepted_args' => 1 ) ) ),
	'stylesheet'            => array( 10 => array( array( 'function' => 'rs_showcase_no_theme', 'accepted_args' => 1 ) ) ),
);
function rs_showcase_no_theme() {
	return 'rs-showcase-no-theme';
}

$_SERVER['HTTP_HOST']   = isset( $_SERVER['HTTP_HOST'] ) ? $_SERVER['HTTP_HOST'] : 'localhost';
$_SERVER['REQUEST_URI'] = '/';
require $rs_wp . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

if ( ! class_exists( 'WP_Swiper_Render' ) ) {
	exit( "Relevant Slider ($rs_plugin) is not on this site.\n" );
}

$rs_examples = require __DIR__ . '/effects.php';
$rs_names    = wp_list_pluck( $rs_examples, 'name' );
if ( array( '--all' ) === $rs_only ) {
	$rs_only = $rs_names;
}
foreach ( $rs_only as $rs_name ) {
	if ( ! in_array( $rs_name, $rs_names, true ) ) {
		exit( "No example \"$rs_name\" in tools/effects.php. There are: " . implode( ', ', $rs_names ) . "\n" );
	}
}

// The meta that marks a photo of the showcase: its file's name and hash.
const RS_SHOWCASE_PHOTO = '_rs_showcase_photo';

/**
 * A file of tools/ as an attachment: added to the media library where
 * missing or changed (its old copy then deleted).
 *
 * @param string $file The file's path.
 * @return int
 */
function rs_showcase_attachment( $file ) {
	static $sizes = false;
	if ( ! $sizes ) {
		// Only WordPress's own sizes, as on a site with no theme of its own.
		$core = array( 'thumbnail', 'medium', 'medium_large', 'large', '1536x1536', '2048x2048' );
		add_filter(
			'intermediate_image_sizes_advanced',
			function ( $sizes ) use ( $core ) {
				return array_intersect_key( $sizes, array_flip( $core ) );
			}
		);
		$sizes = true;
	}

	$mark  = basename( $file ) . ':' . md5_file( $file );
	$found = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => RS_SHOWCASE_PHOTO, // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $mark, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	if ( $found ) {
		return (int) $found[0];
	}
	// An older copy of the same file name: deleted.
	global $wpdb;
	$old = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = %s AND meta_value LIKE %s", RS_SHOWCASE_PHOTO, $wpdb->esc_like( basename( $file ) . ':' ) . '%' ) );
	foreach ( $old as $old_id ) {
		wp_delete_attachment( (int) $old_id, true );
	}
	$tmp = wp_tempnam( basename( $file ) );
	copy( $file, $tmp );
	$id = media_handle_sideload(
		array(
			'name'     => basename( $file ),
			'tmp_name' => $tmp,
		),
		0,
		pathinfo( $file, PATHINFO_FILENAME )
	);
	if ( is_wp_error( $id ) ) {
		exit( basename( $file ) . ': ' . $id->get_error_message() . "\n" );
	}
	update_post_meta( $id, RS_SHOWCASE_PHOTO, $mark );
	echo 'Added to the media library: ', basename( $file ), "\n";
	return (int) $id;
}

/**
 * The photos of tools/photos as attachments, by name without the extension
 * (img-0001), in the order of their names.
 *
 * @return int[]
 */
function rs_showcase_photos() {
	$files = glob( __DIR__ . '/photos/*.{jpg,jpeg,png,webp}', GLOB_BRACE );
	sort( $files );
	if ( ! $files ) {
		exit( "No photos in tools/photos.\n" );
	}
	$ids = array();
	foreach ( $files as $file ) {
		$ids[ pathinfo( $file, PATHINFO_FILENAME ) ] = rs_showcase_attachment( $file );
	}
	return $ids;
}

// The site's address written as a path from the showcase's root.
function rs_showcase_relative( $html ) {
	$home = trailingslashit( site_url() );
	$alts = array( $home, set_url_scheme( $home, 'http' ), set_url_scheme( $home, 'https' ) );
	foreach ( array_unique( $alts ) as $url ) {
		$html = str_replace( array( $url, str_replace( '/', '\/', $url ) ), array( '', '' ), $html );
	}
	return $html;
}

/**
 * The slides of a block: its photos (names of tools/photos, each a name or
 * array( name, 'caption' => …, 'description' => … ), or how many of all
 * from the first), all the photos when it names none.
 *
 * @param array $block  A block of effects.php.
 * @param int[] $photos rs_showcase_photos().
 * @return array
 */
function rs_showcase_slides( $block, $photos ) {
	$list = isset( $block['photos'] ) ? $block['photos'] : array_keys( $photos );
	if ( is_int( $list ) ) {
		$list = array_slice( array_keys( $photos ), 0, $list );
	}
	$slides = array();
	foreach ( $list as $item ) {
		$item = (array) $item;
		$name = $item[0];
		if ( ! isset( $photos[ $name ] ) ) {
			exit( "No photo \"$name\" in tools/photos.\n" );
		}
		// All the keys a saved slide has (WP_Swiper_Admin::posted_slides()).
		$slides[] = array_merge(
			array(
				'id'                 => $photos[ $name ],
				'caption'            => '',
				'description'        => '',
				'caption_size'       => '',
				'description_size'   => '',
				'caption_weight'     => '',
				'description_weight' => '',
				'caption_color'      => '',
				'description_color'  => '',
				'link'               => '',
				'new_tab'            => false,
				'poster'             => 0,
				'position'           => '',
			),
			array_diff_key( $item, array( 0 => true ) )
		);
	}
	return $slides;
}

/**
 * A block's settings over the example's and the plugin's defaults; a value
 * "{media:<file>}" is that file of tools/media as an attachment.
 *
 * @param array $example An example of effects.php.
 * @param array $block   One of its blocks.
 * @return array
 */
function rs_showcase_settings( $example, $block ) {
	$settings = array_merge( isset( $example['base'] ) ? $example['base'] : array(), isset( $block['settings'] ) ? $block['settings'] : array() );
	foreach ( $settings as $key => $value ) {
		if ( is_string( $value ) && preg_match( '/^\{media:([^}]+)\}$/', $value, $match ) ) {
			$file = __DIR__ . '/media/' . $match[1];
			if ( ! file_exists( $file ) ) {
				exit( "No file tools/media/{$match[1]}.\n" );
			}
			$settings[ $key ] = (string) rs_showcase_attachment( $file );
		}
	}
	return wp_parse_args( WP_Swiper_Settings::sanitize( $settings ), WP_Swiper_Settings::defaults() );
}

/**
 * The page of one example: its slider, or its blocks one under another,
 * each with a title and a line about it.
 *
 * @param array $example An example of effects.php.
 * @param int[] $photos  rs_showcase_photos().
 * @return string
 */
function rs_showcase_page( $example, $photos ) {
	// Each page with its own files only.
	$GLOBALS['wp_scripts'] = null;
	$GLOBALS['wp_styles']  = null;
	WP_Swiper_Render::register_assets();

	$blocks = isset( $example['blocks'] ) ? $example['blocks'] : array( $example );
	$markup = '';
	foreach ( array_values( $blocks ) as $index => $block ) {
		// Each slider its own ID, as on a page with several.
		$settings = rs_showcase_settings( $example, $block );
		$slider   = WP_Swiper_Render::render_slider( $index + 1, rs_showcase_slides( $block, $photos ), $settings );
		// width: the slider in a narrower column in the middle (the block's, else the example's).
		$width = isset( $block['width'] ) ? $block['width'] : ( isset( $example['width'] ) ? $example['width'] : 0 );
		if ( $width ) {
			$slider = '<div class="rs-column" style="max-width:' . (int) $width . 'px">' . $slider . '</div>';
		}
		// Use as background: the slider behind a section's own heading and text,
		// in the block its Background class names (as a page builder's row).
		if ( ! empty( $block['section'] ) ) {
			$slider = '<div class="rs-section ' . esc_attr( $settings['background_class'] ) . '"><div class="rs-section__content">'
				. '<h2>' . esc_html( $block['section']['heading'] ) . '</h2><p>' . esc_html( $block['section']['text'] ) . '</p>'
				. ( empty( $block['section']['button'] ) ? '' : '<a class="rs-section__button" href="#">' . esc_html( $block['section']['button'] ) . '</a>' )
				. '</div>' . $slider . '</div>';
		}
		if ( isset( $example['blocks'] ) ) {
			$markup .= '<section class="rs-block"' . ( empty( $block['id'] ) ? '' : ' id="' . esc_attr( $block['id'] ) . '"' ) . '>'
				. '<h3>' . esc_html( $block['title'] ) . '</h3>'
				. ( empty( $block['about'] ) ? '' : '<p class="rs-block__about">' . esc_html( $block['about'] ) . '</p>' )
				. $slider . '</section>';
		} else {
			$markup .= $slider;
		}
	}

	// WordPress's emoji styles: not the slider's.
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	wp_dequeue_style( 'wp-emoji-styles' );

	ob_start();
	wp_print_styles();
	$styles = ob_get_clean();
	ob_start();
	wp_print_scripts();
	$scripts = ob_get_clean();

	// One slider: on its own, in the middle of a tablet's or phone's screen.
	// Blocks: one under another, as the showcase's text.
	$css = isset( $example['blocks'] )
		? 'html,body{margin:0;background:transparent;overflow-x:clip}body{font:15px/1.5 Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#1f2421}'
			. 'main{box-sizing:border-box;display:flex;flex-direction:column;gap:64px;padding:6px 0 56px}'
			. '.rs-block h3{margin:0;font-size:19px;font-weight:600;letter-spacing:-.01em}.rs-block__about{margin:4px 0 20px;color:#5f6661}'
			. '.rs-column{width:100%;margin:0 auto}'
			. '.rs-section{position:relative;display:flex;align-items:center;min-height:480px;padding:48px 56px;box-sizing:border-box;border-radius:14px;overflow:hidden;color:#fff}'
			. '.rs-section__content{position:relative;z-index:1;max-width:560px}.rs-section h2{margin:0 0 12px;font-size:38px;line-height:1.1;letter-spacing:-.02em}.rs-section p{margin:0 0 24px;font-size:17px;line-height:1.55}'
			. '.rs-section__button{display:inline-block;padding:12px 22px;border-radius:999px;background:#fff;color:#183e29;font-weight:600;text-decoration:none}'
			. '@media (max-width:1024px){main{gap:48px;padding:20px 16px 40px}}'
			. '@media (max-width:767px){.rs-section{min-height:420px;padding:32px 24px}.rs-section h2{font-size:28px}.rs-section p{font-size:15px}}'
		: 'html,body{margin:0;background:transparent;overflow-x:clip}main{box-sizing:border-box;display:flex;flex-direction:column;min-height:100vh}'
			. '@media (max-width:1024px){main{justify-content:center;padding:16px}}';

	// The example's own CSS (effects.php 'css'): room a 3D effect needs, say.
	if ( ! empty( $example['css'] ) ) {
		$css .= $example['css'];
	}

	$page = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
		. '<title>' . esc_html( $example['title'] ) . '</title>' . $styles
		. '<style>' . $css . '</style>'
		. '</head><body><main>' . $markup . '</main>' . $scripts . '</body></html>' . "\n";
	return rs_showcase_relative( $page );
}

/**
 * The files under wp-content/ a text uses, and those their CSS uses.
 *
 * @param string $text HTML or CSS.
 * @param string $base The text's folder from the root ('' for a page).
 * @return string[] Paths from the root.
 */
function rs_showcase_files( $text, $base = '' ) {
	$files = array();
	$text  = str_replace( '\/', '/', $text );
	if ( '' === $base ) {
		preg_match_all( '#wp-content/[^"\'\s?)<>,&]+#', $text, $found );
		$files = $found[0];
	} else {
		preg_match_all( '#url\(\s*["\']?(?!data:|https?:|//|\#)([^"\')?\#]+)#', $text, $found );
		foreach ( $found[1] as $path ) {
			$files[] = rs_showcase_normalize( $base . '/' . $path );
		}
	}
	$all = array();
	foreach ( array_unique( $files ) as $file ) {
		$all[] = $file;
		if ( '.css' === substr( $file, -4 ) && file_exists( ABSPATH . $file ) ) {
			$all = array_merge( $all, rs_showcase_files( file_get_contents( ABSPATH . $file ), dirname( $file ) ) );
		}
	}
	return array_unique( $all );
}

function rs_showcase_normalize( $path ) {
	$parts = array();
	foreach ( explode( '/', $path ) as $part ) {
		if ( '..' === $part ) {
			array_pop( $parts );
		} elseif ( '' !== $part && '.' !== $part ) {
			$parts[] = $part;
		}
	}
	return implode( '/', $parts );
}

$rs_photos = $rs_only ? rs_showcase_photos() : array();
foreach ( $rs_examples as $rs_example ) {
	if ( in_array( $rs_example['name'], $rs_only, true ) ) {
		file_put_contents( $rs_root . '/' . $rs_example['name'] . '.html', rs_showcase_page( $rs_example, $rs_photos ) );
		echo 'Page: ', $rs_example['name'], ".html\n";
	}
}

// The menu: the examples whose page is there.
$rs_menu = array();
foreach ( $rs_examples as $rs_example ) {
	if ( file_exists( $rs_root . '/' . $rs_example['name'] . '.html' ) ) {
		$rs_menu[] = array(
			'name'  => $rs_example['name'],
			'title' => $rs_example['title'],
			'about' => $rs_example['about'],
		);
	}
}
// In the order of the plugin's Effect setting.
$rs_order = array_keys( WP_Swiper_Settings::fields()['effect']['choices'] );
usort(
	$rs_menu,
	function ( $a, $b ) use ( $rs_order ) {
		$at = array_search( $a['name'], $rs_order, true );
		$bt = array_search( $b['name'], $rs_order, true );
		return ( false === $at ? PHP_INT_MAX : $at ) <=> ( false === $bt ? PHP_INT_MAX : $bt );
	}
);
$rs_index = file_get_contents( $rs_root . '/index.html' );
$rs_index = preg_replace( '/var EXAMPLES = .*;\n/', 'var EXAMPLES = ' . str_replace( '$', '\$', wp_json_encode( $rs_menu, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) . ";\n", $rs_index, 1 );
$rs_index = preg_replace( '/<span class="version">[^<]*/', '<span class="version">Version ' . WP_SWIPER_VERSION, $rs_index, 1 );
file_put_contents( $rs_root . '/index.html', $rs_index );

// The logo: the plugin's icon (its working copy has docs/, its zip not).
if ( file_exists( WP_PLUGIN_DIR . '/wp-swiper/docs/icon.svg' ) ) {
	copy( WP_PLUGIN_DIR . '/wp-swiper/docs/icon.svg', $rs_root . '/icon.svg' );
}

// The files: those of every page copied, the rest under wp-content/ deleted.
$rs_used = array();
foreach ( $rs_menu as $rs_item ) {
	$rs_used = array_merge( $rs_used, rs_showcase_files( file_get_contents( $rs_root . '/' . $rs_item['name'] . '.html' ) ) );
}
$rs_used = array_unique( $rs_used );
foreach ( $rs_used as $rs_file ) {
	if ( ! file_exists( ABSPATH . $rs_file ) ) {
		echo "Missing on the site: $rs_file\n";
		continue;
	}
	wp_mkdir_p( dirname( $rs_root . '/' . $rs_file ) );
	copy( ABSPATH . $rs_file, $rs_root . '/' . $rs_file );
}
if ( is_dir( $rs_root . '/wp-content' ) ) {
	$rs_items = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $rs_root . '/wp-content', FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
	foreach ( $rs_items as $rs_item ) {
		$rs_path = str_replace( '\\', '/', substr( $rs_item->getPathname(), strlen( $rs_root ) + 1 ) );
		if ( $rs_item->isDir() ) {
			@rmdir( $rs_item->getPathname() ); // Only when empty.
		} elseif ( ! in_array( $rs_path, $rs_used, true ) ) {
			unlink( $rs_item->getPathname() );
			echo "Removed: $rs_path\n";
		}
	}
}
echo 'Menu: ', implode( ', ', wp_list_pluck( $rs_menu, 'name' ) ), ' · version ', WP_SWIPER_VERSION, "\n";
