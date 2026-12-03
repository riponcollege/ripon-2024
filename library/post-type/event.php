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

	// Retention is measured from the event END (falling back to the start when no
	// end is stored). The cutoff must be a 'Y-m-d H:i:s' string: meta_value holds
	// dates, so comparing it to a unix timestamp made MySQL do a string compare
	// ('2' > '1') that never matched, and this cron deleted nothing for months.
	$cutoff = date( 'Y-m-d H:i:s', time() - ( 86400 * (int) $retention ) );

	$args = array(
		'meta_query' => array(
			'relation' => 'AND',
			// Never touch anything that starts after the cutoff, whatever its end value
			// looks like. 14 events store an empty _p_event_end, and an empty string
			// sorts before every date, so an end-only test would delete them even when
			// the event is still upcoming.
			array(
				'key' => '_p_event_start',
				'value' => $cutoff,
				'compare' => '<='
			),
			array(
				'relation' => 'OR',
				array(
					'key' => '_p_event_end',
					'value' => $cutoff,
					'compare' => '<='
				),
				array(
					'key' => '_p_event_end',
					'value' => '',
					'compare' => '='
				),
				array(
					'key' => '_p_event_end',
					'compare' => 'NOT EXISTS'
				)
			)
		),
		'post_type' => 'event',
		'orderby' => 'meta_value',
		'meta_key' => '_p_event_start',
		'order' => 'ASC',
		'posts_per_page' => 50
	);

	// get the posts
	$to_delete = new WP_Query( $args );

	// if we have posts.
	$deleted = 0;
	if ( $to_delete->have_posts() ) {

		// loop through them
		while ( $to_delete->have_posts() ) : $to_delete->the_post();

			// Belt and braces: legacy CMB2 events stored Unix epochs, and an epoch
			// string sorts before every Y-m-d cutoff. Parse both shapes and refuse to
			// delete anything that has not actually started yet.
			$start_raw = get_post_meta( get_the_ID(), '_p_event_start', true );
			$start_ts  = ctype_digit( (string) $start_raw ) ? (int) $start_raw : strtotime( $start_raw );
			if ( $start_ts && $start_ts > time() ) {
				continue;
			}

			// delete (forcing deletion from the database).
			wp_delete_post( get_the_ID(), 1 );
			$deleted++;

		endwhile;
	}

	// Leave a trail: this runs every 15 minutes and previously did nothing silently.
	if ( $deleted > 0 ) {
		error_log( sprintf( 'event_cleanup: deleted %d events ending on or before %s', $deleted, $cutoff ) );
	}

}


function gcal_events_import() {
    global $wpdb, $events_import_debug;

	$calendars = get_field( 'calendars', 'options' );
	foreach ( $calendars as $calendar ) {
		
		// load up the calendar id
		$calendarId = $calendar['calid'];
		//print_r( $calendar ); die;

		// add formatting for log/debug opton
		if ( $events_import_debug == 'log' ) print "<pre>";

		// only process calendar if it's activated
		if ( $calendar['active'] ) :

			// Build the request URL
			$url = "https://www.googleapis.com/calendar/v3/calendars/" . urlencode($calendarId) . "/events" . 
				"?key=" . GOOGLE_API_KEY .
				"&maxResults=1000" .
				"&singleEvents=true" .  // Expands recurring events into individual instances
				"&orderBy=startTime";   // Orders results chronologically

			// Make the HTTP request
			$response = file_get_contents($url);
			$data = json_decode($response, true);
			//print_r( $data ); die;

			if ( $events_import_debug == 'log' ) print "Calendar '<strong>" . $calendar['calid'] . "</strong>' activated. Processing..\n";

			// Loop through and display events
			if (isset($data['items'])) {
				foreach ($data['items'] as $event) {

					$summary = $event['summary'];

					// format some times
					$start_time = strtotime( ( isset( $event['start']['dateTime'] ) ? $event['start']['dateTime'] : $event['start']['date'] ) );
					$end_time = strtotime( ( isset( $event['end']['dateTime'] ) ? $event['end']['dateTime'] : $event['end']['date'] ) );
					$timezone = isset( $event['start']['timeZone'] ) ? $event['start']['timeZone'] : 'America/Chicago';

					if ( !isset( $event['start']['dateTime'] ) ) {
						$offsetSeconds = 0;
					} else {
						$tz = new DateTimeZone( $timezone );
						$date = new DateTime('now', $tz);
						$offsetSeconds = $tz->getOffset($date);
					}

									// get a previous post if it exists.
					$previous_post = $wpdb->get_results( $wpdb->prepare(
						"SELECT * FROM {$wpdb->postmeta} WHERE meta_key = '_p_event_external_id' AND meta_value = %s LIMIT 1",
						(string) $event['id']
					) );

					// set up an array of the post data
					$post_data = array(
						'post_author' => 24,
						'post_title' => $event['summary'],
						'post_content' => $event['description'],
						'post_type' => 'event',
						'post_status' => 'publish',
						'comment_status' => 'closed',
						'ping_status' => 'closed'
					);

					// if we're creating this event
					if ( empty( $previous_post ) ) {

						// insert it first
						$post_id = wp_insert_post( $post_data );

						// and then add the external event id for our new post id
						add_post_meta( $post_id, '_p_event_external_id', $event['id'] );

						// log output
						if ( $events_import_debug == 'log' ) print "Add event: <strong>\"" . $event['summary'] . "\"</strong>\n";

					} else {

						// since the post exists already, set the id
						$post_id = $previous_post[0]->post_id;
						
						// also add that post ID to the $post_data array so we can use it to update the post
						$post_data['ID'] = $post_id;

						// update the post data from the original
						wp_update_post( $post_data );

						// log output
						if ( $events_import_debug == 'log' ) print "Update event: <strong>\"" . $event['summary'] . "\"</strong>\n";

					}
					

					// set update some event details to postmeta (they'll be added if they don't exist)
					update_post_meta( $post_id, '_p_event_start', date( 'Y-m-d H:i:s', $start_time+$offsetSeconds ) );
					update_post_meta( $post_id, '_p_event_end', date( 'Y-m-d H:i:s', $end_time+$offsetSeconds ) );
					update_post_meta( $post_id, '_p_event_website', $event['htmlLink'] );
					if ( isset( $event['location'] ) ) update_post_meta( $post_id, '_p_event_location', $event['location'] );


					// if we have categories to add it to
					if ( !empty( $calendar['category'] ) ) {

						// loop through the catgories
						foreach ( $calendar['category'] as $cat ) {

							// check if our category exists.
							$cat_info = term_exists( $cat->name, 'event_cat' );

							// if the category doesn't exist
							if ( !$cat_info ) {

								// create the category (returns new category info)
								$cat_info = wp_insert_term( $cat->name, 'event_cat' );
								if ( $cat_info ) {
									if ( $events_import_debug == 'log' ) print " - Create event category: " . $cat->name . "\n";
								}

							}

							// add our new post to that category
							if ( wp_set_post_terms( $post_id, $cat_info['term_id'], 'event_cat', 1 ) ) {
								if ( $events_import_debug == 'log' ) print " - Add event to category: " . $cat->name . "\n";
							}
						}

						
					} // end if have category


				}
			} else {
				if ( $events_import_debug == 'log' ) print "No events found or error occurred.\n";
			}
		
		else:

			if ( $events_import_debug == 'log' ) print "Calendar '<strong>" . $calendar['calid'] . "</strong>' not activated.\n";

		endif;

		// add formatting for log/debug opton
		if ( $events_import_debug == 'log' ) print "</pre>";

	}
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
