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
 * The photos of tools/photos as attachments, in order: added to the media
 * library where missing or changed (its old copy then deleted).
 *
 * @return int[]
 */
function rs_showcase_photos() {
	$files = glob( __DIR__ . '/photos/*.{jpg,jpeg,png,webp}', GLOB_BRACE );
	sort( $files );
	if ( ! $files ) {
		exit( "No photos in tools/photos.\n" );
	}
	// Only WordPress's own sizes, as on a site with no theme of its own.
	$core = array( 'thumbnail', 'medium', 'medium_large', 'large', '1536x1536', '2048x2048' );
	add_filter(
		'intermediate_image_sizes_advanced',
		function ( $sizes ) use ( $core ) {
			return array_intersect_key( $sizes, array_flip( $core ) );
		}
	);

	$ids = array();
	foreach ( $files as $file ) {
		$mark  = basename( $file ) . ':' . md5_file( $file );
		$found = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => RS_SHOWCASE_PHOTO, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => $mark, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		if ( $found ) {
			$ids[] = (int) $found[0];
			continue;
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
		echo 'Photo added: ', basename( $file ), "\n";
		$ids[] = (int) $id;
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
 * The page of one example.
 *
 * @param array $example An example of effects.php.
 * @param int[] $photos  Attachment IDs.
 * @return string
 */
function rs_showcase_page( $example, $photos ) {
	// Each page with its own files only.
	$GLOBALS['wp_scripts'] = null;
	$GLOBALS['wp_styles']  = null;

	if ( ! empty( $example['photos'] ) ) {
		$photos = array_slice( $photos, 0, (int) $example['photos'] );
	}
	$slides = array();
	foreach ( $photos as $id ) {
		// All the keys a saved slide has (WP_Swiper_Admin::posted_slides()).
		$slides[] = array(
			'id'                 => $id,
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
		);
	}
	$settings = wp_parse_args( WP_Swiper_Settings::sanitize( $example['settings'] ), WP_Swiper_Settings::defaults() );

	WP_Swiper_Render::register_assets();
	$markup = WP_Swiper_Render::render_slider( 0, $slides, $settings );

	// WordPress's emoji styles: not the slider's.
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	wp_dequeue_style( 'wp-emoji-styles' );

	ob_start();
	wp_print_styles();
	$styles = ob_get_clean();
	ob_start();
	wp_print_scripts();
	$scripts = ob_get_clean();

	$page = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
		. '<title>' . esc_html( $example['title'] ) . '</title>' . $styles
		. '<style>html,body{margin:0;background:transparent}main{box-sizing:border-box;display:flex;flex-direction:column;min-height:100vh}@media (max-width:1024px){main{justify-content:center;padding:16px}}</style>'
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
		preg_match_all( '#wp-content/[^"\'\s?)<>,]+#', $text, $found );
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
