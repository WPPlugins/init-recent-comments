<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Get recent comments.
 *
 * @param array $args Optional query args.
 * @return array Array of WP_Comment objects.
 */
function init_plugin_suite_recent_comments_get_comments( $args = [] ) {
	$defaults = [
		'number'      => 5,
		'paged'       => 1, // hỗ trợ phân trang
		'status'      => 'approve',
		'post_status' => 'publish',
		'type'        => 'comment',
	];
	$args = wp_parse_args( $args, $defaults );
	// Tính offset thủ công vì get_comments không hỗ trợ 'paged'
	$args['offset'] = ( max( 1, absint( $args['paged'] ) ) - 1 ) * absint( $args['number'] );
	unset( $args['paged'] ); // get_comments không hiểu 'paged'
	return get_comments( $args );
}

/**
 * Get total approved comments (fast & optimized) for specified post types.
 *
 * @param array|string $post_types One or more post types. Default 'post'.
 * @return int
 */
function init_plugin_suite_recent_comments_get_total_comments( $post_types = 'post' ) {
	global $wpdb;
	
	// Cache key để tránh query trùng lặp
	$cache_key = 'init_total_comments_' . md5( serialize( $post_types ) );
	$cached_count = wp_cache_get( $cache_key, 'init_recent_comments' );
	
	if ( false !== $cached_count ) {
		return (int) $cached_count;
	}
	
	// Chuẩn hoá $post_types thành array
	$post_types = (array) $post_types;
	$post_types = array_map( 'sanitize_key', $post_types );
	
	// Tạo placeholders cho prepared statement
	$placeholders = array_fill( 0, count( $post_types ), '%s' );
	$placeholders_string = implode( ', ', $placeholders );
	
	// Tạo query string với placeholders
	$query_template = "SELECT COUNT(*) FROM {$wpdb->comments} AS c
		JOIN {$wpdb->posts} AS p ON p.ID = c.comment_post_ID
		WHERE c.comment_approved = '1'
		AND p.post_status = 'publish'
		AND p.post_type IN ( " . $placeholders_string . " )";
	
	// Sử dụng $wpdb->prepare() với query template
	$query = $wpdb->prepare(
		$query_template, // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Template is safe, contains only placeholders
		...$post_types
	);
	
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.NotPrepared -- Custom query with proper preparation
	$count = $wpdb->get_var( $query );
	
	// Cache kết quả trong 5 phút
	wp_cache_set( $cache_key, $count, 'init_recent_comments', 5 * MINUTE_IN_SECONDS );
	
	return (int) $count;
}

/**
 * Get total pages of recent comments.
 *
 * @param int $per Comments per page.
 * @param array|string $post_types Post types to count.
 * @return int
 */
function init_plugin_suite_recent_comments_get_total_pages( $per = 10, $post_types = 'post' ) {
	$total = init_plugin_suite_recent_comments_get_total_comments( $post_types );
	return (int) ceil( $total / max( 1, absint( $per ) ) );
}
