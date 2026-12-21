<?php
/**
 * The examples of the showcase, in the order of its menu.
 *
 * Each: name (the page, <name>.html, and the link #<name>), title, about
 * (one line under the title), settings (as the slider's edit screen saves
 * them, over the plugin's defaults; a checkbox left out is off) and,
 * optionally, photos (how many of tools/photos, in order; all by default).
 *
 * Add one example at a time, then: php tools/build.php <name>
 */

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
			// A soft shadow under each photo, a little below it.
			'image_shadow'        => '1',
			'image_shadow_x'      => '0',
			'image_shadow_y'      => '14',
			'image_shadow_blur'   => '28',
			'image_shadow_spread' => '-6',
			'image_shadow_color'  => 'rgba(20,38,28,0.32)',
		),
	),
);
