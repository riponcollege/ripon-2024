<?php


// Flush rewrite rules for custom post types
add_action( 'after_switch_theme', 'flush_rewrite_rules' );


// let's create the function for the custom type
function event_post_type() { 

	// creating (registering) the custom type 
	register_post_type( 'event', /* (http://codex.wordpress.org/Function_Reference/register_post_type) */
		// let's now add all the options for this post type
		array( 
			'labels' => array(
				'name' => __( 'Events', 'ptheme' ), /* This is the Title of the Group */
				'singular_name' => __( 'Event', 'ptheme' ), /* This is the individual type */
				'all_items' => __( 'All Events', 'ptheme' ), /* the all items menu item */
				'add_new' => __( 'Add New', 'ptheme' ), /* The add new menu item */
				'add_new_item' => __( 'Add New Event', 'ptheme' ), /* Add New Display Title */
				'edit' => __( 'Edit', 'ptheme' ), /* Edit Dialog */
				'edit_item' => __( 'Edit Event', 'ptheme' ), /* Edit Display Title */
				'new_item' => __( 'New Event', 'ptheme' ), /* New Display Title */
				'view_item' => __( 'View Event', 'ptheme' ), /* View Display Title */
				'search_items' => __( 'Search Event', 'ptheme' ), /* Search Custom Type Title */ 
				'not_found' =>  __( 'Nothing found in the database.', 'ptheme' ), /* This displays if there are no entries yet */ 
				'not_found_in_trash' => __( 'Nothing found in Trash', 'ptheme' ), /* This displays if there is nothing in the trash */
				'parent_item_colon' => ''
			), /* end of arrays */
			'description' => __( 'Manage the events listed on the site.', 'ptheme' ), /* Custom Type Description */
			'public' => true,
			'publicly_queryable' => true,
			'exclude_from_search' => false,
			'show_ui' => true,
			'query_var' => true,
			'menu_position' => 8, /* this is what order you want it to appear in on the left hand side menu */ 
			'menu_icon' => 'dashicons-calendar-alt', /* the icon for the custom post type menu */
			'rewrite'	=> array( 
				'slug' => 'event', 
				'with_front' => false 
			), /* you can specify its url slug */
			'has_archive' => false, /* you can rename the slug here */
			'capability_type' => 'page',
			'hierarchical' => true,
			/* the next one is important, it tells what's enabled in the post editor */
			'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' )
		) /* end of options */
	); /* end of register post type */

	// register_taxonomy_for_object_type( 'category', 'event' );	
	
}

// adding the function to the Wordpress init
add_action( 'init', 'event_post_type');



// now let's add custom categories (these act like categories)
register_taxonomy( 'event_cat', 
	array( 'event' ), /* if you change the name of register_post_type( 'custom_type', then you have to change this */
	array('hierarchical' => true,     /* if this is true, it acts like categories */
		'labels' => array(
			'name' => __( 'Event Categories', 'ptheme' ), /* name of the custom taxonomy */
			'singular_name' => __( 'Event Category', 'ptheme' ), /* single taxonomy name */
			'search_items' =>  __( 'Search Event Categories', 'ptheme' ), /* search title for taxomony */
			'all_items' => __( 'All Event Categories', 'ptheme' ), /* all title for taxonomies */
			'parent_item' => __( 'Parent Event Category', 'ptheme' ), /* parent title for taxonomy */
			'parent_item_colon' => __( 'Parent Event Category:', 'ptheme' ), /* parent taxonomy title */
			'edit_item' => __( 'Edit Event Category', 'ptheme' ), /* edit custom taxonomy title */
			'update_item' => __( 'Update Event Category', 'ptheme' ), /* update title for taxonomy */
			'add_new_item' => __( 'Add New Event Category', 'ptheme' ), /* add new title for taxonomy */
			'new_item_name' => __( 'New Event Category Name', 'ptheme' ) /* name title for taxonomy */
		),
		'show_admin_column' => true, 
		'show_ui' => true,
		'query_var' => true,
		'rewrite' => false
	)
);



// the rewrite rules for event pages
function event_rewrite() {

	// get the events page id
	$events_page = get_page_by_path( 'events' );
	$page_id = $events_page->ID;

	// add the rewrite rule
	add_rewrite_rule('^events/*', 'index.php?page_id=' . $page_id, 'top');

}
add_action( 'init', 'event_rewrite' );



// parse the event url and determine defaults if we don't have all we need
function parse_events_url() {

	// make our globals
	global $event_cat, $event_yr, $event_mo, $event_mo_name;

	// get the request uri
	$url = str_replace( '/events/', '', $_SERVER['REQUEST_URI'] );

	// get url parts
	$url_parts = explode( '/', $url );

	// if we have a year
	if ( !empty( $url_parts[0] ) ) {
		$event_cat = $url_parts[0] ;
	}
	if ( !isset( $event_cat ) ) {
		// or set to all categories
		$event_cat = 'all';
	}

	// if we have a year
	if ( !empty( $url_parts[1] ) ) {
		$event_yr = $url_parts[1];
	} else { 
		// or current year
		$event_yr = date( 'Y' );
	}

	// if we have a month
	if ( !empty( $url_parts[2] ) ) {
		$event_mo = $url_parts[2];
		$event_mo_name = date( 'M', strtotime( $event_yr . '-' . $event_mo . '-01' ) );
	} else {
		// or current month
		$event_mo = date( 'n' );
		$event_mo_name = date( 'M' );
	}

}



// checks an event url to see if it's got all the required parameters, and redirect it if not.
function check_events_url() {

	// make our globals
	global $event_cat, $event_yr, $event_mo, $event_mo_name;

	// get the request uri
	$url = str_replace( '/events/', '', $_SERVER['REQUEST_URI'] );

	// get the request uri parts
	$url_parts = explode( '/', $url );

	// parse the existing url
	parse_events_url();

	// A numeric first segment means the category was omitted — /events/2026/12/.
	// Shift it into the year slot so the canonical URL below is correct.
	if ( ctype_digit( (string) $event_cat ) ) {
		$event_yr = $event_cat;
		$event_cat = 'all';
		if ( ! empty( $url_parts[1] ) && ctype_digit( (string) $url_parts[1] ) ) {
			$event_mo = $url_parts[1];
		}
	}

	// One canonical form, redirect-to-it-once, then stop. Without the exit the
	// whole page still renders (and regenerates the calendar) after the header
	// is sent — a redirect cost ~0.9s and burned a cache miss per hit.
	$canonical = '/events/' . $event_cat . '/' . absint( $event_yr ) . '/' . absint( $event_mo ) . '/';
	$requested = strtok( $_SERVER['REQUEST_URI'], '?' );

	if ( ! isset( $url_parts[1], $url_parts[2], $url_parts[3] )
		|| isset( $url_parts[4] )
		|| ! ctype_digit( (string) $event_yr )
		|| ! ctype_digit( (string) $event_mo )
		|| $requested !== $canonical ) {

		wp_safe_redirect( $canonical, 301 );
		exit;

	}

}



// get the events for a given month
function get_month_events( $m, $y, $category='all' ) {

	// Overlap query: the event starts on or before the last moment of the month
	// and ends on or after the first. That is the same set as the old
	// LIKE '%Y-m%' OR-chain, but it needs two joins instead of four and compares
	// ranges instead of unindexable wildcards — 0.28s → 0.005s on a 160-event month.
	$month_start = sprintf( '%s-%02d-01 00:00:00', $y, $m );
	$month_end   = date( 'Y-m-t 23:59:59', strtotime( $month_start ) );

	$args = array(
		'meta_query' => array(
			'relation' => 'AND',
			array(
				'key' => '_p_event_start',
				'value' => $month_end,
				'compare' => '<='
			),
			array(
				'key' => '_p_event_end',
				'value' => $month_start,
				'compare' => '>='
			)
		),
		'post_type' => 'event',
		'orderby' => 'meta_value',
		'order' => 'ASC',
		'meta_key' => '_p_event_start',
		'posts_per_page' => 200,
		'no_found_rows' => true
	);

	//print_r( $args ); die;

	// add event category to the query if it's not showing all events
	if ( $category != 'all' ) {
		$args[ 'event_cat' ] = $category;
	}


	$event_query = new WP_Query( $args );
	$events = $event_query->get_posts();

	foreach ( $events as $key => $event ) {
		$event_info = array();
		$event_info = get_post_custom( $event->ID );

		foreach ( $event_info as $info_key => $info_item ) {
			$events[$key]->$info_key = $info_item[0];
		}
	}

	wp_reset_postdata();
	
	return $events;

}



// get upcoming events based on optional category
function get_upcoming_events( $limit, $category = 0, $exclude = 0 ) {

	$timestamp_start = date( 'Y-m-d', mktime( 0, 0, 0 ) );

	$args = array(
		'meta_query' => array(
			array(
				'key' => '_p_event_start',
				'value' => $timestamp_start,
				'compare' => '>=',
			)
		),
		'post_type' => 'event',
		'orderby' => 'meta_value',
		'meta_key' => '_p_event_start',
		'order' => 'ASC',
		'posts_per_page' => $limit
	);

	if ( !empty( $category ) ) {
		$categories = explode( ',', $category );
		if ( is_string( $categories[0] ) ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'event_cat',
					'field' => 'slug',
					'terms' => $categories
				)
			);
		} else {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'event_cat',
					'field' => 'id',
					'terms' => $categories
				)
			);
		}
	}

	if ( $exclude > 0 ) {
		if ( is_array( $exclude ) ) :
			$ex_clause = $exclude;
		else:
			$ex_clause = array( $exclude );
		endif;
		$args['post__not_in'] = $ex_clause;
	}

	$event_query = new WP_Query( $args );
	$events = $event_query->get_posts();

	foreach ( $events as $key => $event ) {
		$event_info = array();
		$event_info = get_post_custom( $event->ID );

		foreach ( $event_info as $info_key => $info_item ) {		
			$events[$key]->$info_key = $info_item[0];
		}
	}

	wp_reset_postdata();
	
	return $events;

}



// determine the previous month
function get_previous_month( $month, $year ) {
	if ( $month == 1 ) {
		return array( 'month' => 12, 'year' => $year-1 );
	} else {
		return array( 'month' => $month-1, 'year' => $year );
	}
}



// determine the next month
function get_next_month( $month, $year ) {
	if ( $month == 12 ) {
		return array( 'month' => 1, 'year' => $year+1 );
	} else {
		return array( 'month' => $month+1, 'year' => $year );
	}
}


// show month events
function show_month_events( $month, $year, $category = 'all' ) {

	// set up the events base url
	$event_base_url = "/events/";

	// No fragment cache: the month query is now ~5ms, and page caching belongs to
	// the HTTP layer (Hummingbird on production). Every render reads the DB, so a
	// new or edited event shows up immediately.

// let's make an empty calendar
	$calendar = '';

	// get the events for the month.
	$events = get_month_events( $month, $year, $category );

	// show next and previous month links.
	$prev = get_previous_month( $month, $year );
	$prev_ts = mktime( 0, 0, 0, $prev['month'], 1, $prev['year'] );
	$next = get_next_month( $month, $year );
	$next_ts = mktime( 0, 0, 0, $next['month'], 1, $next['year'] );

	// open the table tags
	$calendar .= '<div class="calendar-container"><div class="calendar-grid">';

	// add the prev and next buttons to switch months
	$calendar .= '<a href="' . $event_base_url . $category . '/' . $prev['year'] . '/' . $prev['month'] . '/" class="month-nav previous">&lt; Prev</a>';
	$calendar .= '<a href="' . $event_base_url . $category . '/' . $next['year'] . '/' . $next['month'] . '/" class="month-nav next">Next &gt;</a>';

	// get the month name based on the month and year passed
	$month_name = date( 'M', strtotime( $year . '-' . $month . '-01' ) );

	// month name
	$calendar .= '<h4>' . $month_name . " " . $year . '</h4>';

	// begin the table
	$calendar .= '<table cellpadding="0" cellspacing="0" class="calendar">';

	// day titles
	$headings = array('Sun','Mon','Tue','Wed','Thu','Fri','Sat');
	$calendar .= '<tr class="calendar-row"><td class="calendar-day-head">' . implode('</td><td class="calendar-day-head">', $headings ) . '</td></tr>';

	// days and weeks vars now ...
	$running_day = date('w',mktime(0,0,0,$month,1,$year));
	$days_in_month = date('t',mktime(0,0,0,$month,1,$year));
	$days_in_this_week = 1;
	$day_counter = 0;
	$dates_array = array();

	// row for week one
	$calendar .= '<tr class="calendar-row">';

	// print "blank" days until the first of the current week
	for ( $x = 0; $x < $running_day; $x++ ) :
		$calendar .= '<td class="calendar-day-np"> </td>';
		$days_in_this_week++;
	endfor;

	// keep going with days....
	for ( $list_day = 1; $list_day <= $days_in_month; $list_day++ ) :

		// let's check the start and end of the day
		$day_start = mktime( 0, 0, 0, $month, $list_day, $year );
		$day_end = mktime( 23, 59, 59, $month, $list_day, $year );

		// loop through all the events and list them for this day.
		$day_events = '';
		foreach ( $events as $event ) {
			if ( ( strtotime( $event->_p_event_start ) >= $day_start && strtotime( $event->_p_event_start ) <= $day_end ) ) {
				$day_events .= 'event';
			}
		}

		// start building out the day.
		$calendar .= '<td class="calendar-day' . ( !empty( $day_events ) ? ' has-events' : '' ) . '" data-day="' . $month . '-' . $list_day . '">' . $list_day . '</td>';

		// end row if it's the end of the week.
		if ( $running_day == 6 ) :
			$calendar .= '</tr>';
			if(($day_counter+1) != $days_in_month):
				$calendar .= '<tr class="calendar-row">';
			endif;
			$running_day = -1;
			$days_in_this_week = 0;
		endif;
		$days_in_this_week++; $running_day++; $day_counter++;

	endfor;

	// finish the rest of the days in the week
	if ( $days_in_this_week < 8 ) :
		for ( $x = 1; $x <= ( 8 - $days_in_this_week ); $x++ ) :
			$calendar .= '<td class="calendar-day-np"> </td>';
		endfor;
	endif;

	// end final row
	$calendar .= '</tr>';

	// close the table
	$calendar .= '</table>';

	// get the category dropdown
	$event_categories = get_terms(array(
		'taxonomy' => 'event_cat',
		'hide_empty' => true,
	));

	// category filter dropdown
	$calendar .= '<div class="event-category-switcher-container"><label for="event-category-switcher">Event Category</label><select name="event-category-switcher" class="event-category-switcher">';
	$calendar .= '<option value="/events/all/' . $year . '/' . $month . '/"' . ( $category == 'all' ? ' selected' : '' ) . '>- All Categories -</option>';
	foreach ( $event_categories as $event_category ) {
		$calendar .= '<option value="/events/' . $event_category->slug . '/' . $year . '/' . $month . '/"' . ( $event_category->slug == $category ? ' selected' : '' ) . '>' . 
			$event_category->name . 
			'</option>';
	}
	$calendar .= '</select>';

	// show category filter clear link if there's a category set
	if ( $category != 'all' ) $calendar .= '<a href="' . $event_base_url . 'all/' . $next['year'] . '/' . $next['month'] . '/" class="clear-category-filter">Show All Categories</a>';
	
	// close category filter div
	$calendar .= '</div>';
	
	// close the grid container
	$calendar .= '</div>';

	// loop through all the events and list them for this day.
	$events_list = '';
	if ( !empty( $events ) ) {
		foreach ( $events as $event ) {
			$show_times = ( date( "g:ia", strtotime( $event->_p_event_start ) ) != '12:00am' ? true : false );
			$same_day = ( date( "FjY", strtotime( $event->_p_event_start ) ) == date( "FjY", strtotime( $event->_p_event_end ) ) ? true : false );
			$start_time = ( $show_times ? date( "F jS g:i a", strtotime( $event->_p_event_start ) ) : date( "F jS", strtotime( $event->_p_event_start ) ) );
			$end_time = ( $same_day ? ( $show_times ? date( "g:i a", strtotime( $event->_p_event_end ) ) : '' ) : ( $show_times ? date( "F jS g:i a", strtotime( $event->_p_event_end ) ) : date( "F jS", strtotime( $event->_p_event_end ) ) ));
			$events_list .= "<div class='event' data-day='" . date( 'n', strtotime( $event->_p_event_start ) ) . "-" . date( 'j', strtotime( $event->_p_event_start ) ) . "'>
				<div class='event-title'>" . ( $event->_p_event_nolink == 'on' ? "" : "<a href=\"" . ( !empty( $event->_p_event_website ) ? $event->_p_event_website : get_permalink( $event->ID ) ) . "\" target='_blank'>" ) . $event->post_title . ( $event->_p_event_nolink == 'on' ? "" : "</a>" ) . "</div>
				<div class='event-time'>" . $start_time . ( !$same_day ? " - " . $end_time : '' ) . "</div>
				<div class='event-description'>" . $event->post_excerpt . "</div>
			</div>";
		}
	} else {
		$events_list .= '<p>No events to list for the selected month.</p>';
	}

	// add an empty div to populate event list into (for use on mobile).
	$calendar .= '<div class="calendar-event-list"><div class="calendar-event-list-title"><h4>Upcoming Events</h4></div><a class="clear-filter">Show All</a>' . $events_list . '</div></div>';
	
	/* all done, return result */
	print $calendar;

}


// get a list of event categories in an array
function get_event_categories() {
    $args = array(
		'orderby'            => 'name',
		'order'              => 'ASC',
		'number'             => null,
		'echo'               => 0,
		'taxonomy'           => 'event_cat',
    );
    return get_categories( $args ); 
}


// filter events by category using a dropdown menu
function filter_by_event_type() {

	wp_dropdown_categories( 
		array(
			'show_option_all' => 'All Event Categories',
			'orderby' => 'NAME', 
			'taxonomy' => 'event_cat',
			'class' => 'event-category',
			'exclude' => '7756',
			'hierarchical' => 1,
			'depth' => 1,
			'selected' => ( isset( $_GET['event_category'] ) ? $_GET['event_category'] : 0 )
		) 
	);

}


// returns a duration from start and end timestamps
function duration( $start, $end ) {
	// get duration in seconds
	$duration_seconds = $end - $start;

	// calculate days, then hours, then minutes
	$days = floor( $duration_seconds / 86400 );
	$hours = floor( ( $duration_seconds - ( $days * 86400 ) ) / 3600 );
	$minutes = floor( ( $duration_seconds - ( $days * 86400 ) - ( $hours * 3600 ) ) / 60 );

	// build a time string
	$time_string_parts = array();
	if ( $days > 0 ) $time_string_parts[] = $days . ' day' . ( $days > 1 ? 's' : '' );
	if ( $hours > 0 ) $time_string_parts[] = $hours . ' hour' . ( $hours > 1 ? 's' : '' );
	if ( $minutes > 0 ) $time_string_parts[]= $minutes . ' minute' . ( $minutes > 1 ? 's' : '' );

	// return it.
	return implode( ", ", $time_string_parts );
}


// set the event columns for the event custom post type
add_filter( 'manage_edit-event_columns', 'edit_event_columns' ) ;
function edit_event_columns( $columns ) {

	$columns = array(
		'cb' => '<input type="checkbox" />',
		'title' => __( 'Event' ),
		'start' => __( 'Date' ),
		'category' => __( 'Category' ),
	);

	return $columns;
}


// add some post clauses to select more fields when we get events.
add_filter( 'posts_clauses', 'manage_event_clauses', 1, 2 );
function manage_event_clauses( $pieces, $query ) {
	global $wpdb;

	/**
	* We only want our code to run in the main WP query
	* AND if an orderby query variable is designated.
	*/
	if ( $query->get( 'post_type' ) == 'event' && $query->get( 'orderby' ) == 'event_cat' ) {

		// Get the order query variable - ASC or DESC
		$order = strtoupper( $query->get( 'order' ) );

		// Make sure the order setting qualifies. If not, set default as ASC
		if ( $order != 'ASC' ) $order = 'DESC';

		// join category name
		$pieces[ 'join' ] .= " LEFT JOIN $wpdb->term_relationships wp_termrel ON wp_termrel.object_id = {$wpdb->posts}.ID ";
		$pieces[ 'join' ] .= " LEFT JOIN $wpdb->term_taxonomy wp_termtax ON wp_termrel.term_taxonomy_id = wp_termtax.term_id ";
		$pieces[ 'join' ] .= " LEFT JOIN $wpdb->terms wp_terms ON wp_terms.term_id = wp_termtax.term_id ";
		
		// add order
		$pieces[ 'orderby' ] = "wp_terms.name $order";

	}

	return $pieces;

}




// event shortcode
function events_shortcode( $event_atts ) {

	// set shortcode defaults
	$a = shortcode_atts( array(
		'limit' => 5,
		'category' => 0,
		'show_excerpt' => 0,
		'display' => 'list'
	), $event_atts );


	// get the events
	$events = get_upcoming_events( $a['limit'], $a['category'] );

	// start an empty event.
	$list = '';

	// list the events
	if ( !empty( $events ) ) {
		$list .= '<div class="event-list">';
		$num = 0;
		foreach ( $events as $event ) {

			// piece together an excerpt.
			$excerpt = ( !empty( $event->post_excerpt ) ? $event->post_excerpt : wp_trim_words( $event->post_content, 30 ) . "[...]" );

			$list .= '<div class="event' . ( $num == 0 ? ' first' : '' ) . '">';
			$list .= '<div class="event-date">';
				$list .= '<span class="event-date-month">' . date( 'M', strtotime( $event->_p_event_start ) ) . '</span>';
				$list .= '<span class="event-date-day">' . date( 'j', strtotime( $event->_p_event_start ) ) . '</span>';
			$list .= '</div>';
			$list .= '<h3><a href="' . ( !empty( $event->_p_event_website ) ? $event->_p_event_website : get_permalink( $event->ID ) ) . '"' . ( !empty( $event->_p_event_website ) ? ' target="_blank"' : '' ) . '>' . $event->post_title . '</a></h3>';
			$list .= '<div class="event-excerpt">' . $excerpt . '</div>';
			$list .= '</div>';
			$num++;
		}
		$list .= '</div>';
	}

	return $list;

}
add_shortcode( 'events', 'events_shortcode' );


// add a people shortcode
function event_agenda_shortcode( $atts ) {

	// set default params and override with those in shortcode
	extract( shortcode_atts( array(
		'category' => '',
		'show_title' => 0,
		'style' => ''
	), $atts ));

	// if we have a slug
	if ( !empty( $category ) ) {
		
		// get the agenda posts matching the slug
		$agenda_events = get_posts( array(
			'posts_per_page' => -1,
			'post_type' => 'event',
			'post_status' => 'publish',
			'tax_query' => array(
				array(
					'taxonomy' => 'event_cat',
					'field' => 'slug',
					'terms' => $category
				),
			),
			'meta_query' => array(
				'relation' => 'AND',
				'event_start' => array(
					'key' => '_p_event_start'
				),
				'event_end' => array(
					'key' => '_p_event_end',
				),
			),
			'orderby' => array(
				'event_start' => 'ASC',
				'event_end' => 'ASC',
			),
		) );
		
		// if we're displaying by day
		if ( $style == 'group-days' ) {
			$day_stepper = 0;
		}

	    // make sure we have agenda items
	    if ( !empty( $agenda_events ) ) {

			// if we don't have a current day
			if ( !isset( $current_day ) ) {
				$current_day = date( 'F j, Y', strtotime( get_field( '_p_event_start', $agenda_events[0]->ID ) ) );
			}

			$agenda_content = '';

			// show header if we're grouping by days
			if ( stristr( $style, 'group-days' ) && !stristr( $style, 'no-title' ) ) $agenda_content .= '<h3 class="agenda-day-header">' . $current_day . '</h3>';

			// empty content in case we don't have agenda items
			$agenda_content .= '<div class="agenda-container' . ( !empty( $agenda_style ) ? ' ' . $agenda_style : '' ) . '">';

			// start generating the agenda code
			$agenda_content .= '<section class="agenda">';

			// if we're supposed to display the headers, do so
			$agenda_content .='<div class="agenda-item agenda-heading">' . 
				'<div class="time">' . ( $style == 'group-days' ? 'Time' : 'Date/Time' ) . '</div>' .
				( !stristr( $style, 'no-location' ) ? '<div class="location">Location</div>' : '' ) .
				'<div class="content">Session Information</div>' .
			'</div>';

			foreach ( $agenda_events as $item ) {

				// get the time, location, and description
				$time = strtotime( get_field( '_p_event_start', $item->ID ) );
				$time_end = strtotime( get_field( '_p_event_end', $item->ID ) );
				$virtual = get_field( 'virtual', $item->ID );
				$location = get_field( '_p_event_location_text', $item->ID );
				$description = apply_filters( 'the_content', $item->post_excerpt );
				$color = get_field( 'color', $item->ID );
				if ( !$color ) $color = 'grey';

				// if we're grouping by days
				if ( $style == 'group-days' && $current_day != date( 'F j, Y', $time ) ) {

					// set the current day
					$current_day = date( 'F j, Y', $time );

					// close the previous days agenda div
					$agenda_content .= '</section></div>';

					$agenda_content .= '<h3 class="agenda-day-header">' . $current_day . '</h3>';

					// empty content in case we don't have agenda items
					$agenda_content .= '<div class="agenda-container' . ( !empty( $agenda_style ) ? ' ' . $agenda_style : '' ) . '">';
	
					// start generating the agenda code
					$agenda_content .= '<section class="agenda">';
	
					// if we're supposed to display the headers, do so
					$agenda_content .='<div class="agenda-item agenda-heading">' . 
						'<div class="time">' . ( $style == 'group-days' ? 'Time' : 'Date/Time' ) . '</div>' .
						( !stristr( $style, 'no-location' ) ? '<div class="location">Location</div>' : '' ) .
						'<div class="content">Session Information</div>' .
					'</div>';

				}

				// put together the people
				$people = get_field( 'people', $item->ID );
				$people_content = '';
				if ( !empty( $people ) ) {
					foreach ( $people as $person ) {
						// get some info about the person
						$person_title = get_post_meta( $person, '_p_person_title', 1 );
						$person_org = get_post_meta( $person, '_p_person_organization', 1 );

						$person_info = get_post( $person );
						$people_content .= '<div class="person">' . 
							'<div class="person-thumbnail"><a href="' . get_the_permalink( $person_info ) . '"><img src="' . get_the_post_thumbnail_url( $person_info ) . '" class="person-thumbnail" /></a></div>' .
							'<div class="person-info"><strong><a href="' . get_the_permalink( $person_info ) . '">' . $person_info->post_title . '</a></strong>' . ( !empty( $person_title ) ? '<br>' . $person_title : '' ) . ( !empty( $person_org ) ? '<br>' . $person_org : '' ) . '</div>' .
						'</div>';
					}
				}

				// put together the sponsors
				$sponsor_content = '';
				if ( have_rows( 'sponsors', $item->ID  ) ) {
					while ( have_rows( 'sponsors', $item->ID ) ) : the_row();
						$sponsor_content .= '<div class="sponsor"><img src="' . get_sub_field( 'logo' ) . '" alt="' . get_sub_field( 'name' ) . '" /></div>';
					endwhile;
				}
				
				// get the date/time to list in agenda table
				if ( stristr( $style, 'group-days' ) ) {
					$datetime = str_replace( ':00', '', date( 'g:i a', $time ) ) . ' - ' . str_replace( ':00', '', date( 'g:i a', $time_end ) ) . ( $virtual ? ' PT' : '' );
				} else {
					$times = format_times( $time, $time_end, 1, $virtual );
					$datetime = $times['formatted'];
				}

				// create agenda item
				$agenda_content .='<div class="agenda-item ' . $color . '">' . 
					'<div class="time"><strong>' . $datetime . '</strong></div>' .
					( !stristr( $style, 'no-location' ) ? '<div class="location">' . $location . '</div>' : '' ) .
					'<div class="content">' . 
					'<strong><a href="' . get_permalink( $item ) . '">' . $item->post_title . '</a></strong>' .
					'<div class="description">' . $description . '</div>' . 
					( !empty( $people_content ) ? '<div class="people">' . $people_content . '</div>' : '' ). 
					( !empty( $sponsor_content ) ? '<div class="sponsors">' . $sponsor_content . '</div>' : '' ) .
					'</div>' .
				'</div>';

			}

			// close the agenda div
			$agenda_content .= '</section>';

	    }

		$agenda_content .= '</div>';
    }

	return $agenda_content;
}
add_shortcode( 'event-agenda', 'event_agenda_shortcode' );


// format times for output in agendas and event pages
function format_times( $time_start = 0, $time_end = 0, $short = false, $virtual = false ) {

	// empty array to return
	$return = array();

	// if we have a start date/time
	if ( $time_start > 0 ) {

		// get the short month names for start and end
		$start_short_month = get_ap_month( date( 'n', $time_start ) );
		$end_short_month = get_ap_month( date( 'n', $time_end ) );

		// start dates+times in multiple timezones
		$return['start_date'] = ( $short ? get_ap_month( date( 'n', $time_start ) ) : date( 'F', $time_start ) ) . ' ' . date( 'j', $time_start ) . '<sup>' . date( 'S', $time_start ) . '</sup>';
		$return['start_time'] = str_replace( ':00', '', date( ( $short ? 'g:ia' : 'g:i a' ), $time_start ) );
		$return['start_time_mt'] = str_replace( ':00', '', date( ( $short ? 'g:ia' : 'g:i a' ), $time_start + 3600 ) );
		$return['start_time_et'] = str_replace( ':00', '', date( ( $short ? 'g:ia' : 'g:i a' ), $time_start + ( 3600 * 3 ) ) );
		
		// end times in multiple timezones
		$return['end_date'] = ( $short ? get_ap_month( date( 'n', $time_end ) ) : date( 'F', $time_end ) ) . ' ' . date( 'j', $time_end ) . '<sup>' . date( 'S', $time_end ) . '</sup> ';
		$return['end_time'] = str_replace( ':00', '', date( ( $short ? 'g:ia' : 'g:i a' ), $time_end ) );
		$return['end_time_mt'] = str_replace( ':00', '', date( ( $short ? 'g:ia' : 'g:i a' ), $time_end + 3600 ) );
		$return['end_time_et'] = str_replace( ':00', '', date( ( $short ? 'g:ia' : 'g:i a' ), $time_end + ( 3600 * 3 ) ) );

		// store whether or not to display times based on if they're midnight
		$return['show_start_time'] = ( $return['start_time'] == '12 am' || $return['start_time'] == '12am' ? false : true );
		$return['show_end_time'] = ( $return['end_time'] == '12 am' || $return['end_time'] == '12am' ? false : true );

		// determine if the start and end are the same day
		$return['is_multiday'] = ( date( 'md', $time_start ) == date( 'md', $time_end ) ? false : true );

		// check if start and end happen on same day
		if ( $return['start_date'] == $return['end_date'] ) $return['is_multiday'] = false;

		// if we also have an end time
		$return['has_end'] = ( $time_end > 0 ? true : false );

		// store the string we'll use between dates and times
		$at = ( !$short ? ' ' : '' ) . '<span class="date-at">@</span>' . ( !$short ? ' ' : '' );
		$from = ' <span class="date-at">from</span> ';
		$dash = ( !$short ? ' ' : '' ) . '<span class="date-at">&mdash;</span>' . ( !$short ? ' ' : '' );

		// format the date
		if ( $return['is_multiday'] ) {

			// show multi-day event
			$return['formatted'] = $return['start_date'] . ( $return['show_start_time'] ? $at . $return['start_time'] : '' ) . 
				( $return['has_end'] ? $dash . '<span class="nowrap">' . $return['end_date'] . 
				( $return['show_end_time'] ? $at . $return['end_time'] : '' ) . '</span>' : '' );

		} else {
			
			if ( $virtual ) {
				$return['formatted'] = '<strong>' . $return['start_date'] . '</strong><br>' .
					( $return['show_start_time'] ? ( !$return['has_end'] ? $at : '' ) . '<span class="nowrap">' . $return['start_time'] : '' ) . 
					( $return['show_end_time'] ? ( $return['has_end'] ? $dash . $return['end_time'] : '' ) : '' ) . ' PT</span><br>' . 
					( $return['show_start_time'] ? ( !$return['has_end'] ? $at : '' ) . '<span class="nowrap">' . $return['start_time_mt'] : '' ) . 
					( $return['show_end_time'] ? ( $return['has_end'] ? $dash . $return['end_time_mt'] : '' ) : '' ) . ' MT</span><br>' . 
					( $return['show_start_time'] ? ( !$return['has_end'] ? $at : '' ) . '<span class="nowrap">' . $return['start_time_et'] : '' ) . 
					( $return['show_end_time'] ? ( $return['has_end'] ? $dash . $return['end_time_et'] : '' ) : '' ) . ' ET</span>';

			} else {

				// show same day event start and end or date without end time.
				$return['formatted'] = $return['start_date'] . ( $return['has_end'] ? ( !$short ? $from : '<span class="date-at">:</span> ' ) : '' ) . 
					( $return['show_start_time'] ? ( !$return['has_end'] ? $at : '' ) . '<span class="nowrap">' . $return['start_time'] : '' ) . 
					( $return['show_end_time'] ? ( $return['has_end'] ? $dash . $return['end_time'] : '' ) : '' ) . '</span>';
					
			}

		}

	} else {

		// return empty if we don't have a start time
		$return['start_date'] = false;
		$return['start_time'] = false;
		$return['end_date'] = false;
		$return['end_time'] = false;
		$return['show_start_time'] = false;
		$return['show_end_time'] = false;
		$return['is_multiday'] = false;
		$return['has_end'] = false;
		$return['formatted'] = false;
		
	}
	
	// return it
	return $return;
}


// event-cta shortcode
function events_cta_shortcode( $event_atts ) {

	// set shortcode defaults
	$a = shortcode_atts( array(
		'limit' => -1,
		'category' => 0,
		'show_excerpt' => 0,
		'display' => 'list'
	), $event_atts );


	// get the events
	$events = get_upcoming_events( $a['limit'], $a['category'] );

	// start an empty event.
	$list = '';

	// list the events
	if ( !empty( $events ) ) {
		$list .= '<div class="event-list-cta' . ( $a['display'] == 'narrow' ? ' narrow' : '' ) . '">';
		$num = 0;
		foreach ( $events as $event ) {

			// piece together an excerpt.
			$excerpt = ( !empty( $event->post_excerpt ) ? $event->post_excerpt : wp_trim_words( $event->post_content, 20 ) );

			$link_url = get_permalink( $event->ID );

			// open the event item
			$list .= '<div class="event' . ( $num == 0 ? ' first' : '' ) . '">';

			// narrow styles
			if ( $a['display'] == 'narrow' ) {
				$list .= '<div class="event-date">';
					$list .= '<span class="event-date-month">' . date( 'M', $event->_p_event_start ) . '</span>';
					$list .= '<span class="event-date-day">' . date( 'j', $event->_p_event_start ) . '</span>';
				$list .= '</div>';
			} else {
				// state-related event list-style branding
				$list .= '<div class="event-branding ' . $event->_p_event_branding . '">';
				$list .= '<img src="' . get_bloginfo( 'template_url' ) . '/img/event-brand/' . $event->_p_event_branding . '.svg" />';
				$list .= '</div>';
			}

			// start event columns
			$list .= '<div class="event-cta-columns">';

			$time_start = strtotime( $event->_p_event_start );
			$time_end = strtotime( $event->_p_event_end );
			$time_formatted = format_times( $time_start, $time_end, 1 );
			
			// start event info
			$list .= '<div class="event-info">';
			$list .= '<h3><a href="' . ( !empty( $event->_p_event_website ) ? $event->_p_event_website : get_permalink( $event->ID ) ) . '"' . ( !empty( $event->_p_event_website ) ? ' target="_blank"' : '' ) . '>' . $event->post_title . '</a></h3>';
			$list .= '<div class="event-date">' . $time_formatted['formatted'] /* date( 'M j, Y \a\t g:i a', strtotime( $event->_p_event_start ) ) */ . '</div>';
			$list .= '<p class="event-excerpt">' . $excerpt . '</p>';
			$list .= '</div>';

			$registration_text = $event->_p_event_registration_text;
			if ( empty( $event->_p_event_registration_text ) ) {
				$registration_text = 'Register Now';
			}

			// start event ctas
			$list .= '<div class="event-ctas">';
			$list .= '<a href="' . $link_url . '" class="more-info">More Info</a>';
			$list .= '<a href="' . $event->_p_event_registration . '" class="register">' . $registration_text . '</a>';
			if ( !empty( $event->_p_event_cta1_link ) ) $list .= '<a href="' . $event->_p_event_cta1_link . '" class="cta1">' . $event->_p_event_cta1_text . '</a>';
			if ( !empty( $event->_p_event_cta2_link ) ) $list .= '<a href="' . $event->_p_event_cta2_link . '" class="cta2">' . $event->_p_event_cta2_text . '</a>';
			$list .= '</div>';

			// end event columns
			$list .= '</div>';

			// close the event item
			$list .= '</div>';
			$num++;
		}
		$list .= '</div>';
	}

	return $list;

}
add_shortcode( 'events-cta', 'events_cta_shortcode' );



function wpa84258_admin_posts_sort_last_name( $query ){
    global $pagenow;
    if ( is_admin() && 'edit.php' == $pagenow && isset( $_GET['post_type'] ) && $_GET['post_type'] == 'event' ) {
		$query->set( 'meta_key', '_p_event_start' );
		$query->set( 'orderby', 'meta_value' );
		$query->set( 'order', 'ASC' );
    }
}
add_action( 'pre_get_posts', 'wpa84258_admin_posts_sort_last_name' );



// add content to custom event admin listing columns
add_action( 'manage_event_posts_custom_column', 'manage_event_columns', 10, 2 );
function manage_event_columns( $column, $post_id ) {
	global $post;

	switch( $column ) {

		/* If displaying the 'duration' column. */
		case 'start' :

			/* Get the post meta. */
			$start = get_post_meta( $post_id, '_p_event_start', true );

			print $start;
			/* If no duration is found, output a default message. 
			if ( empty( $start ) ) {
				echo __( '-' );

			} else if ( is_numeric( $start ) ) {
				printf( date( 'Y/m/d @ g:ia', $start ) );
			
			} else {
				printf( date( 'Y/m/d @ g:ia', strtotime( $start ) ) );
			}
			*/
			break;

		/* If displaying the 'genre' column. */
		case 'category' :

			/* Get the genres for the post. */
			$terms = get_the_terms( $post_id, 'event_cat' );

			/* If terms were found. */
			if ( !empty( $terms ) ) {

				$out = array();

				/* Loop through each term, linking to the 'edit posts' page for the specific term. */
				foreach ( $terms as $term ) {
					$out[] = sprintf( '<a href="%s">%s</a>',
						esc_url( add_query_arg( array( 'post_type' => $post->post_type, 'event_cat' => $term->slug ), 'edit.php' ) ),
						esc_html( sanitize_term_field( 'name', $term->name, $term->term_id, 'event_cat', 'display' ) )
					);
				}

				/* Join the terms, separating them with a comma. */
				echo join( ', ', $out );
			}

			/* If no terms were found, output a default message. */
			else {
				_e( 'No Category' );
			}

			break;

		/* Just break out of the switch statement for everything else. */
		default :
			break;
	}
}


// enable sortable columns for event post type
add_filter("manage_edit-event_sortable_columns", 'edit_event_sort');
function edit_event_sort($columns) {
	$custom = array(
		'start' 	=> '_p_event_start',
		'end' 		=> '_p_event_end',
		'category'	=> 'event_cat'
	);
	return wp_parse_args($custom, $columns);
}

// add the event data to the RSS feed for event post types.
function rss_event_date() {
	global $post;
	if ( $post->post_type == 'event' ) {
		print "<eventDate>" . date( 'r', get_post_meta( $post->ID, CMB_PREFIX . 'event_start', 1 ) ) . "</eventDate>";
	}
}
add_action( 'rss2_item', 'rss_event_date' );


// hook into feed and sort/limit event post type by event date.
function rss_event_sort( $query ) {
	if ( $query->is_feed && ( !empty( $query->get('event_cat') ) || $query->get('post_type')=='event' ) ) {
		$query->set('orderby','meta_value');
		$query->set('meta_key', CMB_PREFIX . 'event_start');
		$query->set('order','ASC');
		$query->set('posts_per_page','30');
		$query->set('meta_value',mktime());
		$query->set('meta_compare','>=');
	}
	return $query;
}
add_filter( 'pre_get_posts', 'rss_event_sort' );


add_filter( 'cron_schedules', 'add_15m_interval' );
function add_15m_interval( $schedules ) { 
    $schedules['fifteen_minutes'] = array(
        'interval' => 900,
        'display'  => esc_html__( 'Every Fifteen Minutes' ) );
    return $schedules;
}


// register an action that does the event cleanup
add_action( 'event_cleanup', 'event_cleanup' );


// if we don't have a schedule created
if ( !wp_next_scheduled( 'event_cleanup' ) ) {

	// clean up old events on the same schedule.
	wp_schedule_event( time(), 'fifteen_minutes', 'event_cleanup' );
}


function event_cleanup() {

	// get the retention setting from the database
	$retention = get_field( 'event-retention', 'option' );

	// select all events older than the retention window
	$timestamp_old = time() - ( 86400 * $retention );

	$args = array(
		'meta_query' => array(
			'relation' => 'AND',
			array(
				'key' => '_p_event_start',
				// _p_event_start is stored as 'Y-m-d H:i:s', so the comparison
				// has to be a string in that same shape. Passing an integer
				// timestamp made this a CHAR comparison of '2026-…' against
				// '1796…', which is false for every row and deleted nothing.
				// H (not G) keeps the hour zero-padded; string comparison
				// depends on it.
				'value' => date( 'Y-m-d H:i:s', $timestamp_old ),
				'compare' => '<='
			)
		),
		'post_type' => 'event',
		// Drafts are excluded on purpose: a manual event may be half-finished,
		// and this sweeps whatever is past the window without asking.
		'post_status' => 'publish',
		'orderby' => 'meta_value',
		'meta_key' => '_p_event_start',
		'order' => 'ASC',
		'posts_per_page' => 50
	);

	// get the posts
	$to_delete = new WP_Query( $args );

	// if we have posts.
	if ( $to_delete->have_posts() ) {

		// loop through them
		while ( $to_delete->have_posts() ) : $to_delete->the_post();

			// The query selects on start, which every event has. Skip anything
			// that has not finished yet so a long-running event is not deleted
			// mid-run. A manual event may carry no end date at all; empty means
			// "no end", which falls through to deletion.
			$end = get_post_meta( get_the_ID(), '_p_event_end', true );
			if ( $end && strtotime( $end ) > time() ) {
				continue;
			}

			// delete (forcing deletion from the database).
			wp_delete_post( get_the_ID(), 1 );

		endwhile;
	}

}


/**
 * Google Calendar → `event` posts.
 *
 * Rewritten 2026-12-05. Behavior is unchanged except where noted:
 *  - the window is bounded (retention + margin) instead of "every event the
 *    calendar has ever held", and pages are followed instead of silently
 *    stopping at the first 1000 results
 *  - existing external ids are read in one query; the old lookup ran an
 *    unindexed wp_postmeta scan per event, per calendar, every hour
 *  - a post or a meta row is written only when its value actually changed, so
 *    a quiet hour no longer rewrites every event (which also fired save_post
 *    → the page-cache flush and a post_modified bump, on every event, hourly)
 *  - HTTP failures are logged; they used to look exactly like an empty
 *    calendar ("No events found or error occurred")
 */
function gcal_events_import() {

	global $events_import_debug;

	$started    = microtime( true );
	$cal_total  = 0;
	$cal_errors = array();

	$calendars = get_field( 'calendars', 'options' );

	if ( ! is_array( $calendars ) || empty( $calendars ) ) {
		error_log( 'gcal import: no calendars configured' );
		// Still record the run: otherwise the panel keeps showing the last healthy
		// run and the empty configuration is invisible.
		update_option(
			'gcal_import_last_run',
			array(
				'finished'  => time(),
				'duration'  => round( microtime( true ) - $started, 2 ),
				'added'     => 0,
				'updated'   => 0,
				'unchanged' => 0,
				'skipped'   => 0,
				'calendars' => 0,
				'errors'    => array(
					array( 'calid' => '(none)', 'error' => 'no calendars configured' ),
				),
			),
			false
		);
		return;
	}

	$retention = (int) get_field( 'event-retention', 'option' );

	// event_cleanup() deletes anything that ended before the retention window,
	// so re-reading that far back is wasted work. The margin covers an event
	// that ends today but started long ago, plus a cleanup run that is behind.
	$window_days = (int) apply_filters( 'gcal_import_window_days', max( 14, $retention + 7 ) );

	$existing = gcal_import_existing_posts();

	$stats = array( 'added' => 0, 'updated' => 0, 'unchanged' => 0, 'skipped' => 0 );

	foreach ( $calendars as $calendar ) {

		if ( empty( $calendar['active'] ) || empty( $calendar['calid'] ) ) {
			continue;
		}

		$cal_total++;

		$events = gcal_import_fetch_events( $calendar['calid'], $window_days );

		if ( is_wp_error( $events ) ) {
			$cal_errors[] = array(
				'calid' => $calendar['calid'],
				'error' => $events->get_error_message(),
			);
			error_log( sprintf( 'gcal import: %s: %s', $calendar['calid'], $events->get_error_message() ) );
			continue;
		}

		if ( $events_import_debug == 'log' ) {
			print "<pre>Calendar '<strong>" . esc_html( $calendar['calid'] ) . "</strong>' activated, " . count( $events ) . " events.\n";
		}

		// Resolve this calendar's categories once, not once per event.
		$term_ids = gcal_import_calendar_terms( $calendar );

		foreach ( $events as $event ) {

			$result = gcal_import_save_event( $event, $existing, $term_ids,
				isset( $calendar['event_url'] ) ? $calendar['event_url'] : '' );

			if ( is_wp_error( $result ) ) {
				$stats['skipped']++;
				continue;
			}

			$stats[ $result['action'] ]++;

			if ( $events_import_debug == 'log' ) {
				print ucfirst( $result['action'] ) . " event: <strong>\"" . esc_html( $event['summary'] ) . "\"</strong>\n";
			}
		}

		if ( $events_import_debug == 'log' ) {
			print "</pre>";
		}
	}

	// Record the run for the admin panel. Written on every run, including the no-op
	// ones: "nothing changed" is exactly what an operator needs to see, and it is the
	// case the error log below deliberately stays silent about.
	update_option(
		'gcal_import_last_run',
		array(
			'finished'  => time(),
			'duration'  => round( microtime( true ) - $started, 2 ),
			'added'     => (int) $stats['added'],
			'updated'   => (int) $stats['updated'],
			'unchanged' => (int) $stats['unchanged'],
			'skipped'   => (int) $stats['skipped'],
			'calendars' => (int) $cal_total,
			'errors'    => $cal_errors,
		),
		false
	);

	// One line per run, and only when the run actually did something, so an
	// idle hour stays quiet in the error log.
	if ( $stats['added'] || $stats['updated'] || $stats['skipped'] ) {
		error_log( sprintf(
			'gcal import: %d added, %d updated, %d unchanged, %d skipped',
			$stats['added'],
			$stats['updated'],
			$stats['unchanged'],
			$stats['skipped']
		) );
	}
}


/**
 * Every `event` post that carries a Google event id, as [ external_id => post_id ].
 *
 * One query for the whole run. wp_postmeta is indexed on post_id and meta_key
 * but NOT on meta_value, so the per-event lookup this replaces narrowed to the
 * meta_key and then scanned all ~1,200 rows of it — once per event, per
 * calendar, per hour.
 */
function gcal_import_existing_posts() {

	global $wpdb;

	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT pm.post_id, pm.meta_value
		   FROM {$wpdb->postmeta} pm
		   INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		  WHERE pm.meta_key = %s
		    AND p.post_type = %s
		    AND p.post_status NOT IN ( 'trash', 'auto-draft' )",
		'_p_event_external_id',
		'event'
	), ARRAY_A );

	$map = array();

	foreach ( (array) $rows as $row ) {
		if ( '' !== (string) $row['meta_value'] ) {
			$map[ (string) $row['meta_value'] ] = (int) $row['post_id'];
		}
	}

	return $map;
}


/**
 * Fetch the events the importer cares about, following nextPageToken.
 *
 * `fields` matters as much as the pagination: the default response also
 * carries attendees, reminders, conferenceData and attachments, none of which
 * this importer reads.
 */
function gcal_import_fetch_events( $calendar_id, $window_days ) {

	$events     = array();
	$page_token = '';
	// Zulu form on purpose: gmdate( 'c' ) emits '+00:00' and add_query_arg()
	// leaves the '+' unencoded, which Google reads as a space → 400 Bad Request.
	$time_min   = gmdate( 'Y-m-d\TH:i:s\Z', time() - ( DAY_IN_SECONDS * (int) $window_days ) );
	$endpoint   = 'https://www.googleapis.com/calendar/v3/calendars/' . rawurlencode( $calendar_id ) . '/events';

	for ( $page = 0; $page < 20; $page++ ) {

		$args = array(
			'key'          => GOOGLE_API_KEY,
			'timeMin'      => $time_min,
			'singleEvents' => 'true',
			'orderBy'      => 'startTime',
			'maxResults'   => 2500,
			'fields'       => 'items(id,status,summary,description,location,htmlLink,start,end),nextPageToken',
		);

		if ( $page_token ) {
			$args['pageToken'] = $page_token;
		}

		$response = wp_remote_get( add_query_arg( $args, $endpoint ), array( 'timeout' => 20 ) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code ) {
			$message = isset( $body['error']['message'] ) ? $body['error']['message'] : 'HTTP ' . $code;
			return new WP_Error( 'gcal_http', $message );
		}

		if ( ! is_array( $body ) ) {
			return new WP_Error( 'gcal_json', 'response was not JSON' );
		}

		if ( ! empty( $body['items'] ) ) {
			$events = array_merge( $events, $body['items'] );
		}

		if ( empty( $body['nextPageToken'] ) ) {
			break;
		}

		$page_token = $body['nextPageToken'];
	}

	return $events;
}


/**
 * The `event_cat` term ids a calendar maps to. ACF returns term objects (or
 * ids) depending on the field's return format, so both shapes are handled.
 */
function gcal_import_calendar_terms( $calendar ) {

	$term_ids = array();

	if ( empty( $calendar['category'] ) || ! is_array( $calendar['category'] ) ) {
		return $term_ids;
	}

	foreach ( $calendar['category'] as $cat ) {

		$term_id = 0;
		$name    = '';

		if ( is_object( $cat ) ) {
			$term_id = isset( $cat->term_id ) ? (int) $cat->term_id : 0;
			$name    = isset( $cat->name ) ? $cat->name : '';
		} elseif ( is_array( $cat ) ) {
			$term_id = isset( $cat['term_id'] ) ? (int) $cat['term_id'] : 0;
			$name    = isset( $cat['name'] ) ? $cat['name'] : '';
		} else {
			$name = (string) $cat;
		}

		if ( ! $term_id && '' !== $name ) {
			$found = term_exists( $name, 'event_cat' );
			if ( $found ) {
				$term_id = (int) ( is_array( $found ) ? $found['term_id'] : $found );
			} else {
				$new = wp_insert_term( $name, 'event_cat' );
				if ( ! is_wp_error( $new ) ) {
					$term_id = (int) $new['term_id'];
				}
			}
		}

		if ( $term_id ) {
			$term_ids[] = $term_id;
		}
	}

	return array_values( array_unique( $term_ids ) );
}


/**
 * Event start/end as 'Y-m-d H:i:s' wall-clock strings — the shape the theme
 * already stores and reads back with strtotime()/date() under WordPress's UTC
 * default. All-day events keep offset 0.
 */
function gcal_import_event_times( $event ) {

	$start_raw = '';
	if ( isset( $event['start']['dateTime'] ) ) {
		$start_raw = $event['start']['dateTime'];
	} elseif ( isset( $event['start']['date'] ) ) {
		$start_raw = $event['start']['date'];
	}

	if ( '' === $start_raw ) {
		return new WP_Error( 'gcal_no_start', 'event has no start' );
	}

	$end_raw = '';
	if ( isset( $event['end']['dateTime'] ) ) {
		$end_raw = $event['end']['dateTime'];
	} elseif ( isset( $event['end']['date'] ) ) {
		$end_raw = $event['end']['date'];
	}

	$start = strtotime( $start_raw );
	$end   = $end_raw ? strtotime( $end_raw ) : $start;

	$offset = 0;

	if ( isset( $event['start']['dateTime'] ) ) {
		$timezone = isset( $event['start']['timeZone'] ) ? $event['start']['timeZone'] : 'America/Chicago';
		$tz       = new DateTimeZone( $timezone );

		// DST-correct: the offset in force on the EVENT's date, not today's.
		// Using "now" shifted every event on the far side of a DST boundary by
		// an hour, and the hourly re-import kept re-applying it.
		$offset = $tz->getOffset( new DateTime( $start_raw, $tz ) );
	}

	return array(
		'start' => date( 'Y-m-d H:i:s', $start + $offset ),
		'end'   => date( 'Y-m-d H:i:s', $end + $offset ),
	);
}


/**
 * Insert or update one event. $existing is by reference so an id that appears
 * in two calendars is not inserted twice within the same run.
 */
function gcal_import_save_event( $event, &$existing, $term_ids, $event_url = '' ) {

	// Admin-supplied link for every event from this calendar. Google Calendar is
	// the authority for the event itself, but the destination is the client's
	// choice: blank means "link to the event page on this site", which is what
	// the templates fall back to when _p_event_website is empty.
	$event_url = is_string( $event_url ) ? esc_url_raw( trim( $event_url ) ) : '';

	if ( empty( $event['id'] ) ) {
		return new WP_Error( 'gcal_no_id', 'event has no id' );
	}

	// singleEvents=true expands recurring events, and a cancelled instance of
	// one is still returned.
	if ( isset( $event['status'] ) && 'cancelled' === $event['status'] ) {
		return new WP_Error( 'gcal_cancelled', 'cancelled instance' );
	}

	if ( empty( $event['summary'] ) ) {
		$event['summary'] = '(untitled event)';
	}

	$times = gcal_import_event_times( $event );

	if ( is_wp_error( $times ) ) {
		return $times;
	}

	$post_id = isset( $existing[ (string) $event['id'] ] ) ? (int) $existing[ (string) $event['id'] ] : 0;

	// A digest of what Google gave us, stored on the post. Comparing against the
	// post's own fields does not work: WordPress sanitizes post_content on save
	// (kses, entity encoding), so the stored value never equals the incoming one
	// and every run rewrote those rows.
	//
	// The calendar's event_url is part of the digest on purpose. Without it,
	// editing the override in Import Events would change nothing for events that
	// Google had not touched: they short-circuit as "unchanged" below and keep
	// whatever link they were given last run.
	$hash = md5( wp_json_encode( array(
		(string) $event['summary'],
		isset( $event['description'] ) ? (string) $event['description'] : '',
		$times['start'],
		$times['end'],
		isset( $event['location'] ) ? (string) $event['location'] : '',
		$event_url,
	) ) );

	if ( $post_id && get_post_meta( $post_id, '_p_event_source_hash', true ) === $hash ) {
		return array( 'post_id' => $post_id, 'action' => 'unchanged' );
	}

	$post_data = array(
		'post_author'    => 24,
		'post_title'     => $event['summary'],
		'post_content'   => isset( $event['description'] ) ? $event['description'] : '',
		'post_type'      => 'event',
		'post_status'    => 'publish',
		'comment_status' => 'closed',
		'ping_status'    => 'closed',
	);

	if ( ! $post_id ) {

		$post_id = wp_insert_post( $post_data );

		if ( ! $post_id || is_wp_error( $post_id ) ) {
			return new WP_Error( 'gcal_insert', 'wp_insert_post failed' );
		}

		add_post_meta( $post_id, '_p_event_external_id', $event['id'] );

		$existing[ (string) $event['id'] ] = $post_id;
		$action = 'added';

	} else {

		$post_data['ID'] = $post_id;
		wp_update_post( $post_data );
		$action = 'updated';

	}

	$meta = array(
		'_p_event_start'        => $times['start'],
		'_p_event_end'          => $times['end'],
		'_p_event_website'      => $event_url,
		'_p_event_source_hash'  => $hash,
	);

	if ( isset( $event['location'] ) ) {
		$meta['_p_event_location'] = $event['location'];
	}

	foreach ( $meta as $key => $value ) {
		if ( get_post_meta( $post_id, $key, true ) !== (string) $value ) {
			update_post_meta( $post_id, $key, $value );
		}
	}

	if ( ! empty( $term_ids ) ) {
		wp_set_post_terms( $post_id, $term_ids, 'event_cat', true );
	}

	return array( 'post_id' => $post_id, 'action' => $action );
}


// 1. Create a custom hook and link it to your execution function
add_action( 'gcal_import_cron_hook', 'gcal_import_cron_exec' );

// 2. Define what the cron job actually does
function gcal_import_cron_exec() {

	// run the gcal import function
	gcal_events_import();

    // only when debugging: this runs hourly and fills the log
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
        error_log( 'gcal import successful' );
    }

}


// if our cron job is not scheduled
if ( !wp_next_scheduled( 'gcal_import_cron_hook' ) ) {

	// scheduled the import cron
	wp_schedule_event( time(), 'hourly', 'gcal_import_cron_hook' );
}


// hook when we switch themes
add_action( 'switch_theme', 'clear_gcal_import_cron' );

// clear the gcal import because it's only relevant for the cron
function clear_gcal_import_cron() {
    $timestamp = wp_next_scheduled( 'gcal_import_cron_hook' );
    if ( $timestamp ) {
        wp_unschedule_event( $timestamp, 'gcal_import_cron_hook' );
    }
}



// An event post is not the calendar page. Saving one purges only /event/<slug>/,
// while the calendar lives at /events/<cat>/<year>/<month>/ — a page assembled from
// many events. With the theme's own fragment cache gone, the page cache in front
// (Hummingbird) is what would keep a stale calendar, so clear it on any event change.
// Debounced: a bulk import would otherwise clear the cache once per row.
function ripon_flush_page_cache_on_event_change( $post_id ) {

	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}

	if ( 'event' !== get_post_type( $post_id ) ) {
		return;
	}

	if ( ! wp_next_scheduled( 'ripon_flush_event_page_cache' ) ) {
		wp_schedule_single_event( time() + 300, 'ripon_flush_event_page_cache' );
	}

}
add_action( 'save_post', 'ripon_flush_page_cache_on_event_change' );
add_action( 'deleted_post', 'ripon_flush_page_cache_on_event_change' );

// Hummingbird's public purge hook. With no argument it clears the whole page cache;
// passing a post ID would only purge that post's own URL, which is the gap above.
add_action( 'ripon_flush_event_page_cache', function () {
	do_action( 'wphb_clear_page_cache' );
} );

/**
 * Last Google Calendar import run, rendered on the "Import events" options page.
 *
 * Crontrol can show that the hook ran and how many HTTP calls it made, but not what
 * the import did: the summary goes to error_log(), which Crontrol does not capture.
 * This puts the numbers next to the calendars they come from.
 */
function gcal_import_admin_panel() {

	// get_current_screen() is only defined in wp-admin context; a notice hook that
	// runs anywhere else would fatal without this guard.
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

	// The options page is created through ACF Extended's UI, so its slug lives in the
	// database rather than in a menu registration we can read. Match the screen id
	// (toplevel_page_<slug>, settings_page_<slug>, acf-options-<slug>, ...) and fall
	// back to the page query var so a different parent menu cannot hide the panel.
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	$is_import_page = ( $screen && false !== strpos( $screen->id, 'import-events' ) )
		|| 'import-events' === $page;

	if ( ! $is_import_page ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$run  = get_option( 'gcal_import_last_run' );
	$next = wp_next_scheduled( 'gcal_import_cron_hook' );

	echo '<div class="notice notice-info" style="padding:12px 16px;margin:16px 0;">';
	echo '<p style="margin:0 0 8px;font-weight:600;">Google Calendar import &mdash; last run</p>';

	if ( ! is_array( $run ) || empty( $run['finished'] ) ) {
		echo '<p style="margin:0;">No run recorded yet. The hook runs hourly; this panel fills in after the next one.</p>';
		echo '</div>';
		return;
	}

	$rows = array(
		'Finished'  => sprintf(
			'%s (%s ago)',
			esc_html( wp_date( 'Y-m-d H:i:s T', $run['finished'] ) ),
			esc_html( human_time_diff( $run['finished'], time() ) )
		),
		'Duration'  => esc_html( number_format_i18n( (float) $run['duration'], 2 ) ) . ' s',
		'Added'     => (int) $run['added'],
		'Updated'   => (int) $run['updated'],
		'Unchanged' => (int) $run['unchanged'],
		'Skipped'   => (int) $run['skipped'],
		'Calendars' => (int) $run['calendars'],
	);

	echo '<table class="widefat striped" style="max-width:520px;margin:0 0 8px;"><tbody>';
	foreach ( $rows as $label => $value ) {
		printf(
			'<tr><td style="width:140px;font-weight:600;">%s</td><td>%s</td></tr>',
			esc_html( $label ),
			$value
		);
	}
	echo '</tbody></table>';

	// Fetching nothing without an error means no calendar was active, which reads
	// identically to "nothing to import" everywhere else. Call it out.
	if ( (int) $run['calendars'] < 1 ) {
		echo '<p style="margin:0 0 6px;color:#b32d2e;"><strong>No calendars were fetched</strong> &mdash; check that at least one calendar above is active and has an ID.</p>';
	}

	if ( ! empty( $run['errors'] ) && is_array( $run['errors'] ) ) {
		echo '<p style="margin:8px 0 4px;font-weight:600;">Fetch errors on the last run</p>';
		echo '<ul style="margin:0 0 6px 18px;list-style:disc;">';
		foreach ( $run['errors'] as $err ) {
			printf(
				'<li><code>%s</code> &mdash; %s</li>',
				esc_html( isset( $err['calid'] ) ? $err['calid'] : '?' ),
				esc_html( isset( $err['error'] ) ? $err['error'] : '?' )
			);
		}
		echo '</ul>';
	}

	printf(
		'<p style="margin:8px 0 0;color:#646970;">Next scheduled run: %s</p>',
		$next
			? esc_html( sprintf( '%s (%s)', wp_date( 'Y-m-d H:i:s T', $next ), human_time_diff( time(), $next ) ) )
			: 'not scheduled'
	);

	echo '</div>';
}
add_action( 'admin_notices', 'gcal_import_admin_panel' );
