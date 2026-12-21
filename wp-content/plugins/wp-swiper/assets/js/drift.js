/**
 * WP Swiper, the Drift effect: photos of different sizes drifting across the
 * block without stopping, the far ones smaller, darker and slower, so that
 * it looks deep. Loaded only where Drift is shown
 * (WP_Swiper_Render::enqueue_drift()), after frontend.js, which calls
 * window.wpSwiperDrift() for each (init()). No Swiper: the lightbox loads it
 * when it first opens.
 *
 * The photos wait in a <template> (render: trait-wp-swiper-render-drift.php).
 * As many as the device in view has in view are put on the stage, each with
 * a depth of its own (its size, light, speed and layer), spread along a
 * track a little longer than the block. A photo that drifts out at one end
 * comes back at the other, at a new height, as the next photo in turn: so
 * every photo shows, however many there are. Every size is worked out here
 * (inline), again whenever the block resizes.
 */
( function () {
	'use strict';

	var shared = window.wpSwiperShared;
	if ( ! shared ) {
		return;
	}

	var REDUCED = !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	// The speed while slowed down (a share of the set one), and how quickly it
	// gets there and back (per second).
	var SLOW = 0.3;
	var EASE = 2.5;
	// How long a touch slows them down (ms).
	var TOUCH_SLOW = 2000;
	// The most time one frame moves them by (s): their speed holds down to 10
	// frames a second, and a tab shown again does not make them jump.
	var LONGEST_FRAME = 0.1;
	// The near and far photos' sizes either side of the middle one, at full Depth.
	var SPREAD = 0.55;
	// How much darker the farthest photo is, at full Depth.
	var DIM = 0.5;
	// Where photos stand across the block: from 6% to 94% of its height.
	var TOP = 0.06;
	var BAND = 0.88;

	/**
	 * A seeded random number from 0 to 1 (Park–Miller): the same seed, the
	 * same order and places.
	 *
	 * @param {number} seed 1 and up.
	 * @return {Function}
	 */
	function seeded( seed ) {
		var state = seed % 2147483647 || 1;
		return function () {
			state = state * 16807 % 2147483647;
			return ( state - 1 ) / 2147483646;
		};
	}

	/*
	 * Drift's own helpers below, not shared with Lanes (lanes.js has its own):
	 * a change for one effect leaves the other as it is.
	 */

	/**
	 * A pooled photo's own width / height: render_slide()'s
	 * style="--wp-swiper-img-ratio:1.5;…" (read as text: the <template>'s
	 * nodes are not on the page); 1 without it.
	 *
	 * @param {Element} slide A .swiper-slide of the pool.
	 * @return {number}
	 */
	function ownRatio( slide ) {
		var own = /--wp-swiper-img-ratio:\s*([\d.]+)/.exec( slide.getAttribute( 'style' ) || '' );
		return own && Number( own[ 1 ] ) > 0 ? Number( own[ 1 ] ) : 1;
	}

	/**
	 * Height "Auto" on the device in view: the block fills its column (as a
	 * slider does); otherwise its own Height.
	 *
	 * @param {Element} root   The .wp-swiper block.
	 * @param {Object}  config Drift's config (its fill).
	 */
	function fitHeight( root, config ) {
		if ( ! config.fill ) {
			return;
		}
		var on = shared.fills( config );
		root.classList.toggle( 'wp-swiper--fill', on );
		if ( on ) {
			shared.fillHeight( root, true, 0 );
		} else {
			root.style.height = '';
		}
	}

	/**
	 * The pool's photos for the lightbox, in slide order (each once), and
	 * where the clicked one is among them.
	 *
	 * @param {Element[]} slides The pool's photos.
	 * @param {number}    real   The clicked photo's slide index.
	 * @return {Object} { items, start }
	 */
	function lightboxItems( slides, real ) {
		var items = [];
		var start = 0;
		slides.forEach( function ( node ) {
			if ( ! node.matches( shared.LIGHTBOX_SHOWN ) ) {
				return;
			}
			var index = Number( node.getAttribute( 'data-wp-swiper-index' ) );
			if ( index === real ) {
				start = items.length;
			}
			items.push( shared.lightboxItem( node, index, '' ) );
		} );
		return { items: items, start: start };
	}

	/**
	 * The lightbox: a click on a photo opens it, the pool's photos beside it
	 * (whatever copy was clicked); `wait` is told when it opens and closes.
	 *
	 * @param {Element}   el     The .wp-swiper-drift block.
	 * @param {Element[]} slides The pool's photos.
	 * @param {Object}    config { radius } of the lightbox.
	 * @param {Function}  wait   Called with true when it opens, false when it closes.
	 */
	function lightbox( el, slides, config, wait ) {
		el.addEventListener( 'click', function ( e ) {
			var slide = e.target.closest( '.swiper-slide' );
			if ( ! slide || ! el.contains( slide ) || e.defaultPrevented || e.target.closest( '.wp-swiper__link' ) || ! slide.matches( shared.LIGHTBOX_SHOWN ) ) {
				return;
			}
			e.preventDefault();
			var list = lightboxItems( slides, Number( slide.getAttribute( 'data-wp-swiper-index' ) ) );
			wait( true );
			shared.openLightbox( list.items, list.start, function () {
				wait( false );
			}, { radius: config.radius, thumbRadius: false, thumbs: false } );
		} );
	}

	/**
	 * @param {Element} el     The .wp-swiper-drift block.
	 * @param {Object}  config { count, size (per device), speed, reverse,
	 *                         depth (0..1), slow, shuffle, ratio (0: each
	 *                         photo's own), fill (false or per device),
	 *                         lightbox (false or { radius }) }.
	 * @return {Object|null} { layout() } (anew, whatever was there).
	 */
	function drift( el, config ) {
		var root = el.parentNode;
		var stage = el.querySelector( '.wp-swiper-drift__stage' );
		var pool = el.querySelector( 'template.wp-swiper-drift__pool' );
		if ( ! stage || ! pool ) {
			return null;
		}
		var slides = [].slice.call( pool.content.children );
		if ( ! slides.length ) {
			return null;
		}
		// A background: moved into its block before it is measured.
		shared.background( root );

		var random = seeded( config.shuffle ? 1 + Math.floor( Math.random() * 2147483645 ) : 11 );
		var order = turn( slides.length );
		var next = 0;
		var speed = Math.max( 5, Number( config.speed ) || 30 );
		var depth = Math.max( 0, Math.min( 1, Number( config.depth ) || 0 ) );
		var way = config.reverse ? 1 : -1;
		// The block and its track: { width, height, base, margin, track }.
		var box = null;
		var items = [];
		var last = '';
		var pace = 1;
		var hovered = false;
		var slowUntil = 0;
		var inView = true;
		var viewing = false;
		var frame = 0;
		var then = 0;

		// The photos' order: as set, or shuffled.
		function turn( count ) {
			var list = [];
			for ( var i = 0; i < count; i++ ) {
				list.push( i );
			}
			for ( var j = count - 1; config.shuffle && j > 0; j-- ) {
				var k = Math.floor( random() * ( j + 1 ) );
				var swap = list[ j ];
				list[ j ] = list[ k ];
				list[ k ] = swap;
			}
			return list;
		}

		function ratioOf( slide ) {
			return Number( config.ratio ) > 0 ? Number( config.ratio ) : ownRatio( slide );
		}

		// A photo's scale from its nearness (0 far .. 1 near): 1 in the middle.
		function scaleOf( near ) {
			return 1 + depth * SPREAD * ( 2 * near - 1 );
		}

		// Whether another photo on the stage shows this slide already.
		function shown( index, except ) {
			return items.some( function ( item ) {
				return item !== except && item.index === index;
			} );
		}

		/*
		 * The item's photo: the slide's copy, as large as its scale makes it,
		 * darker the farther it is, on its layer. A slide shown twice: the
		 * second left to the eye only (no screen reader reads it, no Tab stops
		 * on it). `late`: one coming in while they drift, loaded at once.
		 */
		function photo( item, late ) {
			var node = document.importNode( slides[ item.index ], true );
			var width = box.base * scaleOf( item.near );
			var height = width / ratioOf( slides[ item.index ] );
			item.width = width;
			node.style.width = width + 'px';
			node.style.height = height + 'px';
			node.style.zIndex = String( 1 + Math.round( item.near * 100 ) );
			node.style.filter = depth ? 'brightness(' + ( 1 - depth * DIM * ( 1 - item.near ) ).toFixed( 3 ) + ')' : '';
			var img = node.querySelector( 'img.wp-swiper__image' );
			if ( img ) {
				var own = img.getAttribute( 'width' ) / img.getAttribute( 'height' ) || 1;
				img.setAttribute( 'sizes', Math.ceil( Math.max( width, height * own ) ) + 'px' );
				if ( late ) {
					img.setAttribute( 'loading', 'eager' );
				}
			}
			if ( shown( item.index, item ) ) {
				node.setAttribute( 'aria-hidden', 'true' );
				[].forEach.call( node.querySelectorAll( 'a' ), function ( link ) {
					link.setAttribute( 'tabindex', '-1' );
				} );
			}
			return node;
		}

		// An item with the next photo in turn, at a new depth and height.
		function fresh( item, late ) {
			item.index = order[ next % order.length ];
			next++;
			item.near = Math.pow( random(), 1.4 );
			item.y = TOP + random() * BAND;
			var node = photo( item, late );
			if ( item.node ) {
				stage.replaceChild( node, item.node );
			} else {
				stage.appendChild( node );
			}
			item.node = node;
		}

		function draw( item ) {
			item.node.style.transform = 'translate3d(' + item.x.toFixed( 1 ) + 'px,' + ( item.y * box.height ).toFixed( 1 ) + 'px,0) translate(-50%,-50%)';
		}

		// The block's size and the track along it, for the device in view.
		function measure( width, height, device ) {
			var set = Math.max( 40, Number( config.size[ device ] ) || 200 );
			var base = Math.max( 20, Math.min( set, height / 3 ) );
			var margin = base * ( 1 + depth * SPREAD );
			return { width: width, height: height, base: base, margin: margin, track: width + 2 * margin };
		}

		/*
		 * The photos for the block's size and the device in view: as many as
		 * set, spread along the track (each a little off its even place). A
		 * new layout keeps where each one was along it.
		 */
		function layout( force ) {
			fitHeight( root, config );
			var width = el.clientWidth;
			var height = el.clientHeight;
			if ( ! width || ! height ) {
				return;
			}
			var device = shared.device();
			var key = [ device, width, height ].join( '|' );
			if ( key === last && ! force ) {
				return;
			}
			last = key;
			var count = Math.max( 1, Number( config.count[ device ] ) || 1 );
			var along = items.map( function ( item ) {
				return ( item.x + box.margin ) / box.track;
			} );
			box = measure( width, height, device );
			stage.textContent = '';
			items = [];
			next = 0;
			for ( var i = 0; i < count; i++ ) {
				var item = { node: null };
				items.push( item );
				fresh( item, false );
				var at = i < along.length ? along[ i ] : ( i + random() * 0.8 ) / count;
				item.x = at * box.track - box.margin;
				draw( item );
			}
		}

		/*
		 * One step: each photo along the track at its own speed (the near ones
		 * faster); one past the end comes in at the other as the next photo.
		 */
		function step( seconds ) {
			var target = hovered || Date.now() < slowUntil ? SLOW : 1;
			pace += ( target - pace ) * Math.min( 1, seconds * EASE );
			items.forEach( function ( item ) {
				item.x += way * speed * pace * scaleOf( item.near ) * seconds;
				var out = way < 0 ? item.x < -box.margin : item.x > box.width + box.margin;
				if ( out ) {
					item.x -= way * box.track;
					fresh( item, true );
				}
				draw( item );
			} );
		}

		function moving() {
			return ! REDUCED && inView && ! viewing && !! box;
		}

		function tick( now ) {
			frame = 0;
			if ( ! moving() ) {
				return;
			}
			step( Math.min( LONGEST_FRAME, ( now - then ) / 1000 || 0 ) );
			then = now;
			frame = requestAnimationFrame( tick );
		}

		// Drifting or still, as they should be now.
		function sync() {
			if ( moving() && ! frame ) {
				then = performance.now();
				frame = requestAnimationFrame( tick );
			}
		}

		var queued = false;
		function relayout() {
			if ( queued ) {
				return;
			}
			queued = true;
			requestAnimationFrame( function () {
				queued = false;
				layout( false );
			} );
		}

		function watch() {
			if ( 'ResizeObserver' in window ) {
				new ResizeObserver( relayout ).observe( el );
			}
			window.addEventListener( 'resize', relayout );
			if ( config.fill ) {
				window.addEventListener( 'load', relayout );
				shared.watchNeighbours( root, relayout );
			}
			// Out of sight: still (no work for nothing).
			if ( 'IntersectionObserver' in window ) {
				new IntersectionObserver( function ( entries ) {
					inView = entries[ entries.length - 1 ].isIntersecting;
					sync();
				} ).observe( el );
			}
		}

		// Slow down on hover: while the mouse is over a photo; a touch for a while.
		function slowing() {
			el.addEventListener( 'pointerover', function ( e ) {
				if ( 'mouse' === e.pointerType ) {
					hovered = !! e.target.closest( '.swiper-slide' );
				}
			} );
			el.addEventListener( 'pointerleave', function () {
				hovered = false;
			} );
			el.addEventListener( 'pointerdown', function ( e ) {
				if ( 'mouse' !== e.pointerType ) {
					slowUntil = Date.now() + TOUCH_SLOW;
				}
			} );
		}

		layout( true );
		watch();
		if ( config.slow ) {
			slowing();
		}
		// Lightbox: the photos wait while it is open.
		if ( config.lightbox ) {
			lightbox( el, slides, config.lightbox, function ( open ) {
				viewing = open;
				sync();
			} );
		}
		sync();

		requestAnimationFrame( function () {
			root.classList.add( 'wp-swiper--ready' );
		} );

		return {
			layout: function () {
				layout( true );
			}
		};
	}

	window.wpSwiperDrift = drift;
	// frontend.js already ran (this file came later, say added by a page
	// builder): Drift now. Those set up already are left as they are.
	if ( document.readyState !== 'loading' && window.wpSwiperInit ) {
		window.wpSwiperInit();
	}
}() );
