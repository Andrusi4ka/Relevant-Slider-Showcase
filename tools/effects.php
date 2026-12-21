<?php
/**
 * The examples of the showcase (the menu: in the order of the plugin's Effect).
 *
 * Each: name (the page, <name>.html, and the link #<name>: the plugin's
 * Effect), title, about (one line under the title) and either
 *
 * - settings (as the slider's edit screen saves them, over the plugin's
 *   defaults; a checkbox left out is off) and photos: one slider; or
 * - base (settings for all its blocks) and blocks: sliders one under
 *   another, each with an id, a title, about, its own settings and photos.
 *
 * photos: names of tools/photos without the extension, each a name or
 * array( name, 'caption' => …, 'description' => … ) (any key of a slide);
 * a number: that many from the first; left out: all of them.
 * A setting "{media:<file>}": that file of tools/media (an image setting).
 *
 * Then: php tools/build.php <name>
 */

// The photos by what is on them.
$rs_flowers    = array( 'img-0002', 'img-0004', 'img-0010', 'img-0011', 'img-0016', 'img-0017', 'img-0021', 'img-0024', 'img-0026', 'img-0027' );
$rs_landscapes = array( 'img-0034', 'img-0031', 'img-0032', 'img-0013', 'img-0033', 'img-0039', 'img-0035' );
$rs_animals    = array( 'img-0036', 'img-0037', 'img-0040', 'img-0042', 'img-0044', 'img-0046', 'img-0047', 'img-0048', 'img-0041', 'img-0043' );
$rs_insects    = array( 'img-0003', 'img-0006', 'img-0007', 'img-0008', 'img-0014', 'img-0015', 'img-0019', 'img-0023', 'img-0030' );

// The same soft shadow on every example that has one.
$rs_shadow = array(
	'image_shadow'        => '1',
	'image_shadow_x'      => '0',
	'image_shadow_y'      => '14',
	'image_shadow_blur'   => '28',
	'image_shadow_spread' => '-6',
	'image_shadow_color'  => 'rgba(20,38,28,0.32)',
);

// A caption of a heading in bold and a paragraph under it (a caption has one size).
function rs_banner( $heading, $text ) {
	return '<p><strong>' . $heading . '</strong></p><p>' . $text . '</p>';
}

// A caption of a name in bold and a line beside it.
function rs_named( $name, $text ) {
	return '<p><strong>' . $name . '</strong><br>' . $text . '</p>';
}

return array(
	array(
		'name'     => 'drift',
		'title'    => 'Drift',
		'about'    => 'Photos of different sizes drifting across, the far ones smaller, darker and slower.',
		'settings' => array(
			'effect'             => 'drift',
			'drift_count'        => '16',
			'drift_count_mobile' => '9',
			'drift_size'         => '220',
			'drift_size_mobile'  => '130',
			'drift_speed'        => '40',
			'drift_depth'        => '70',
			'drift_slow'         => '1',
			'drift_shuffle'      => '1',
			'height'             => '560',
			'height_mobile'      => '480',
			'border_rounded'     => '1',
			'border_radius'      => '14',
			'lightbox'           => '1',
			'navigation'         => '1',
		) + $rs_shadow,
	),

	array(
		'name'   => 'slide',
		'title'  => 'Slide',
		'about'  => 'Photos in a row, one or more in view, sliding along: the effect with the most ways to show them.',
		'base'   => array(
			'effect'         => 'slide',
			'height'         => '440',
			'height_tablet'  => '400',
			'height_mobile'  => '320',
			'border_rounded' => '1',
			'border_radius'  => '14',
			'lightbox'       => '1',
			'navigation'     => '1',
			'pagination'     => 'bullets',
			'loop'           => '1',
			'keyboard'       => '1',
			'mouse_drag'     => '1',
			'speed'          => '600',
		) + $rs_shadow,
		'blocks' => array(
			array(
				'id'       => 'carousel',
				'title'    => 'Carousel',
				'about'    => 'Three photos side by side, round and round, with arrows and bullets.',
				'settings' => array(
					'slides_per_view'        => '3',
					'slides_per_view_tablet' => '2',
					'slides_per_view_mobile' => '1',
					'space_between'          => '20',
					'space_between_mobile'   => '12',
				),
				'photos'   => $rs_flowers,
			),
			array(
				'id'       => 'peek',
				'title'    => 'The neighbours peek in',
				'about'    => 'The current photo in the middle, the one before and the one after at the edges.',
				'settings' => array(
					'centered_slides'        => '1',
					'slides_per_view'        => '1.6',
					'slides_per_view_tablet' => '1.4',
					'slides_per_view_mobile' => '1.15',
					'space_between'          => '24',
					'space_between_mobile'   => '12',
					'height'                 => '460',
				),
				'photos'   => $rs_landscapes,
			),
			array(
				'id'       => 'expand',
				'title'    => 'Expand',
				'about'    => 'The current photo wide, the others narrow strips beside it.',
				'settings' => array(
					'expand_active'          => '1',
					'slides_per_view'        => '5',
					'slides_per_view_tablet' => '4',
					'slides_per_view_mobile' => '3',
					'active_width'           => '50',
					'active_width_mobile'    => '70',
					'space_between'          => '10',
					'space_between_mobile'   => '6',
				),
				'photos'   => array_slice( $rs_animals, 0, 9 ),
			),
			array(
				'id'       => 'auto-width',
				'title'    => 'Width from the photo',
				'about'    => 'Each photo as wide as its own shape: the tall ones narrow, the wide ones wide.',
				'settings' => array(
					'auto_width'           => '1',
					'space_between'        => '16',
					'space_between_mobile' => '10',
					'height'               => '380',
					'height_tablet'        => '340',
					'height_mobile'        => '260',
				),
				'photos'   => array( 'img-0009', 'img-0001', 'img-0018', 'img-0005', 'img-0020', 'img-0012', 'img-0022', 'img-0025', 'img-0038', 'img-0045', 'img-0043', 'img-0028' ),
			),
			array(
				'id'       => 'marquee',
				'title'    => 'Continuous scroll',
				'about'    => 'Photos moving on without a stop, a dot between them.',
				'settings' => array(
					'marquee'                 => '1',
					'marquee_speed'           => '50',
					'marquee_separator'       => 'dot',
					'marquee_separator_size'  => '8',
					'marquee_separator_color' => '#86A078',
					'slides_per_view'         => '4',
					'slides_per_view_tablet'  => '3',
					'slides_per_view_mobile'  => '2',
					'space_between'           => '36',
					'space_between_mobile'    => '24',
					'height'                  => '240',
					'height_tablet'           => '220',
					'height_mobile'           => '160',
					'navigation'              => '',
					'pagination'              => 'none',
				),
				'photos'   => $rs_insects,
			),
			array(
				'id'       => 'marquee-image',
				'title'    => 'Continuous scroll with an image between',
				'about'    => 'The other way round, a flower of your own turning between the photos.',
				'settings' => array(
					'marquee'                       => '1',
					'marquee_direction'             => 'reverse',
					'marquee_speed'                 => '40',
					'marquee_separator'             => 'image',
					'marquee_separator_image'       => '{media:separator-flower.png}',
					'marquee_separator_size'        => '28',
					'marquee_separator_size_mobile' => '20',
					'marquee_separator_spin'        => '60',
					'slides_per_view'               => '3',
					'slides_per_view_tablet'        => '2.5',
					'slides_per_view_mobile'        => '1.6',
					'space_between'                 => '56',
					'space_between_mobile'          => '40',
					'height'                        => '260',
					'height_tablet'                 => '240',
					'height_mobile'                 => '180',
					'navigation'                    => '',
					'pagination'                    => 'none',
				),
				'photos'   => $rs_animals,
			),
			array(
				'id'       => 'vertical',
				'title'    => 'Vertical',
				'about'    => 'Photos going up and down, the bullets at the side.',
				'settings' => array(
					'direction'                    => 'vertical',
					'slides_per_view'              => '1',
					'pagination_position_vertical' => 'right-center',
					'height'                       => '480',
					'height_mobile'                => '360',
				),
				'photos'   => array( 'img-0033', 'img-0031', 'img-0032', 'img-0034', 'img-0013', 'img-0039', 'img-0035' ),
			),
			array(
				'id'       => 'ken-burns',
				'title'    => 'One photo with Ken Burns',
				'about'    => 'One photo at a time, the camera slowly coming closer; it moves on by itself.',
				'settings' => array(
					'slides_per_view' => '1',
					'zoom'            => '1',
					'zoom_direction'  => 'in',
					'zoom_amount'     => '15',
					'autoplay'        => '1',
					'autoplay_delay'  => '5000',
					'pause_on_hover'  => '1',
					'speed'           => '900',
					'height'          => '520',
					'height_tablet'   => '440',
					'height_mobile'   => '340',
				),
				'photos'   => array( 'img-0039', 'img-0031', 'img-0013', 'img-0032', 'img-0035' ),
			),
			array(
				'id'       => 'banner',
				'title'    => 'Banner with text',
				'about'    => 'A large photo with a heading and a whole paragraph of text over it.',
				'settings' => array(
					'slides_per_view'     => '1',
					'caption_bg'          => '1',
					'caption_bg_style'    => 'gradient',
					'caption_size'        => '19',
					'caption_size_tablet' => '17',
					'caption_size_mobile' => '15',
					'height'              => '520',
					'height_tablet'       => '440',
					'height_mobile'       => '380',
				),
				'photos'   => array(
					array( 'img-0013', 'caption' => rs_banner( 'Fields of colour', 'Rows of flowers in bloom run all the way to the edge of the forest, each one a colour of its own. In early summer the hills turn into a striped blanket of red, white, yellow and purple, and the air smells of honey.' ) ),
					array( 'img-0034', 'caption' => rs_banner( 'Summer in the Alps', 'Green slopes climb up to the rocky peaks, with a wooden hut in the meadow below. The cows graze here until autumn, and the only sounds are their bells and the wind in the firs.' ) ),
					array( 'img-0032', 'caption' => rs_banner( 'A lake under the peaks', 'Turquoise water lies still at the foot of the mountains, fed by the snow that melts above. On a calm morning the peaks and the clouds are mirrored in it, and a path runs all the way around.' ) ),
					array( 'img-0039', 'caption' => rs_banner( 'Hyacinths in the sun', 'A bright spring morning under a deep blue sky, the sun low behind the flowers. Hyacinths bloom for a few weeks only, but their colour and scent fill the whole garden while they last.' ) ),
				),
			),
			array(
				'id'       => 'captions',
				'title'    => 'Captions',
				'about'    => 'A name and a line of text on each photo.',
				'settings' => array(
					'slides_per_view'        => '3',
					'slides_per_view_tablet' => '2',
					'slides_per_view_mobile' => '1.2',
					'space_between'          => '20',
					'space_between_mobile'   => '12',
					'caption_bg'             => '1',
					'caption_bg_style'       => 'gradient',
					'pagination_placement' => 'outside',
					'pagination_colors' => '1',
					'pagination_color' => '#183e29',
					'pagination_inactive_color' => '#86a078',
				),
				'photos'   => array(
					array( 'img-0047', 'caption' => rs_named( 'Scarlet ibis', 'Its colour comes from the red crabs and shrimps it eats.' ) ),
					array( 'img-0043', 'caption' => rs_named( 'Red panda', 'It spends most of the day asleep high up in the trees.' ) ),
					array( 'img-0044', 'caption' => rs_named( 'Blue-and-yellow macaw', 'A parrot that can live for more than sixty years.' ) ),
					array( 'img-0041', 'caption' => rs_named( 'Tiger', 'No two tigers have the same pattern of stripes.' ) ),
					array( 'img-0038', 'caption' => rs_named( 'Owl', 'It can turn its head almost all the way round.' ) ),
					array( 'img-0040', 'caption' => rs_named( 'Lamb', 'It knows its mother by her voice among the whole flock.' ) ),
					array( 'img-0042', 'caption' => rs_named( 'Guinea pig', 'It squeaks and chirps to tell the others how it feels.' ) ),
					array( 'img-0046', 'caption' => rs_named( 'Pelican', 'Its throat pouch holds more than its stomach does.' ) ),
					array( 'img-0036', 'caption' => rs_named( 'Sea turtle', 'It swims thousands of kilometres to lay its eggs.' ) ),
					array( 'img-0037', 'caption' => rs_named( 'Iguana', 'It warms up in the sun before it can start its day.' ) ),
				),
			),
			array(
				'id'       => 'description',
				'title'    => 'Caption on a band, description below',
				'about'    => 'The caption on a solid band; the current photo’s description under the slider.',
				'settings' => array(
					'centered_slides'        => '1',
					'slides_per_view'        => '1.4',
					'slides_per_view_mobile' => '1.1',
					'space_between'          => '24',
					'space_between_mobile'   => '12',
					'caption_bg'             => '1',
					'caption_bg_style'       => 'solid',
					'caption_bg_color'       => 'rgba(24,62,41,0.82)',
					'description_own_color'  => '1',
					'description_color'      => '#5f6661',
					'description_transition' => 'fade',
					'description_offset'     => '18',
				),
				'photos'   => array(
					array( 'img-0003', 'caption' => rs_named( 'Honeybee', 'Deep in a white rose, gathering pollen.' ), 'description' => 'A honeybee visits up to a hundred flowers on a single trip out of the hive. The pollen it carries back on its legs feeds the young bees, and on the way it pollinates the plants it lands on, roses among them. A whole colony works together all summer to store enough honey for the winter.' ),
					array( 'img-0015', 'caption' => rs_named( 'Blue butterfly', 'Resting on verbena in the late sun.' ), 'description' => 'Small blue butterflies like this one live in meadows and gardens full of wild flowers. They fly only on warm, sunny days and rest with their wings closed when clouds come. The blue on their wings is not a colour of its own: it comes from tiny scales that catch the light.' ),
					array( 'img-0008', 'caption' => rs_named( 'Swallowtail', 'Over a bed of orange flowers.' ), 'description' => 'Swallowtails are among the largest butterflies of the garden, named after the long tails of their hind wings. They feed on nectar while still beating their wings, ready to fly off at once. Bright, flat-topped flowers like these are their favourites.' ),
					array( 'img-0007', 'caption' => rs_named( 'Painted lady', 'Its wings open on a purple flower.' ), 'description' => 'The painted lady travels further than almost any other butterfly. Every spring millions of them fly north from Africa to Europe, and their young return in the autumn, a journey of thousands of kilometres. Buddleia, the butterfly bush, is one of the flowers they stop at.' ),
					array( 'img-0030', 'caption' => rs_named( 'Lavender', 'A bee among the purple spikes.' ), 'description' => 'Lavender blooms in the middle of summer and draws bees from all around with its strong scent. Each small flower on the spike holds a drop of nectar, so a bee can spend a long time on a single plant. The honey made from it is light and smells of the flowers.' ),
					array( 'img-0023', 'caption' => rs_named( 'Marigold', 'A bee busy at the heart of the flower.' ), 'description' => 'Marigolds bloom from early summer until the first frost, so they feed the bees when many other flowers are gone. Their many petals hide the small flowers in the middle, where the pollen is. Gardeners plant them among the vegetables to bring the bees in.' ),
				),
			),
			array(
				'id'       => 'vertical-text',
				'title'    => 'Vertical captions',
				'about'    => 'The caption running up along the edge of the photo.',
				'settings' => array(
					'slides_per_view'        => '4',
					'slides_per_view_tablet' => '3',
					'slides_per_view_mobile' => '2',
					'space_between'          => '16',
					'space_between_mobile'   => '10',
					'caption_bg'             => '1',
					'caption_orientation'    => 'up',
					'pagination_placement' => 'outside',
					'pagination_colors' => '1',
					'pagination_color' => '#183e29',
					'pagination_inactive_color' => '#86a078',
					'height'                 => '420',
					'height_mobile'          => '300',
				),
				'photos'   => array(
					array( 'img-0004', 'caption' => rs_named( 'Rose', 'In full bloom all summer' ) ),
					array( 'img-0024', 'caption' => rs_named( 'Tulips', 'The colours of April' ) ),
					array( 'img-0001', 'caption' => rs_named( 'Crocuses', 'The first flowers of spring' ) ),
					array( 'img-0026', 'caption' => rs_named( 'Bird of paradise', 'A flower like a bird in flight' ) ),
					array( 'img-0011', 'caption' => rs_named( 'Balloon flower', 'Its buds swell like balloons' ) ),
					array( 'img-0029', 'caption' => rs_named( 'Lotus', 'It opens in the morning sun' ) ),
					array( 'img-0020', 'caption' => rs_named( 'Blossom', 'Pink on bare branches' ) ),
					array( 'img-0002', 'caption' => rs_named( 'Passion flower', 'A flower like a clock face' ) ),
				),
			),
			array(
				'id'       => 'autoplay',
				'title'    => 'Autoplay and a counter',
				'about'    => 'It moves on by itself every three seconds and waits while the mouse is over it; a counter instead of bullets.',
				'settings' => array(
					'autoplay'               => '1',
					'autoplay_delay'         => '3000',
					'pause_on_hover'         => '1',
					'pagination'             => 'fraction',
					'slides_per_view'        => '2',
					'slides_per_view_mobile' => '1',
					'space_between'          => '20',
					'space_between_mobile'   => '12',
				),
				'photos'   => array( 'img-0005', 'img-0012', 'img-0017', 'img-0021', 'img-0025', 'img-0027' ),
			),
			array(
				'id'       => 'hover',
				'title'    => 'Zoom on hover and a gradient',
				'about'    => 'A warm gradient over the photos; the one under the mouse comes closer.',
				'settings' => array(
					'image_hover_zoom'       => '1',
					'image_gradient_on'      => '1',
					'image_gradient'         => 'linear;bottom;rgba(255,110,30,0.6)@0;rgba(255,40,130,0.2)@100',
					'slides_per_view'        => '4',
					'slides_per_view_tablet' => '3',
					'slides_per_view_mobile' => '2',
					'space_between'          => '16',
					'space_between_mobile'   => '10',
					'height'                 => '360',
					'height_mobile'          => '260',
				),
				'photos'   => array( 'img-0019', 'img-0014', 'img-0006', 'img-0009', 'img-0022', 'img-0018', 'img-0013', 'img-0039' ),
			),
		),
	),
);
