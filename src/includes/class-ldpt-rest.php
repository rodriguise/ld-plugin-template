<?php
/**
 * Example REST routes for the block editor.
 *
 * Blocks that need to let an author pick a LearnDash course (or other data)
 * call these endpoints via @wordpress/api-fetch. This shows the safe pattern:
 * a namespaced route, a capability check in permission_callback, and a small
 * id/title payload.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LDPT_REST {

	const NAMESPACE = 'ldpt/v1';

	public static function register() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function register_routes() {
		register_rest_route( self::NAMESPACE, '/courses', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_courses' ),
			'permission_callback' => function () {
				return current_user_can( 'edit_posts' );
			},
		) );

		register_rest_route( self::NAMESPACE, '/lessons', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_lessons' ),
			'permission_callback' => function () {
				return current_user_can( 'edit_posts' );
			},
			'args'                => array(
				'course_id' => array(
					'required' => true,
					'type'     => 'integer',
				),
			),
		) );
	}

	/**
	 * List published LearnDash courses as { id, title } pairs.
	 */
	public static function get_courses() {
		$posts = get_posts( array(
			'post_type'      => 'sfwd-courses',
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'orderby'        => 'title',
			'order'          => 'ASC',
		) );

		return rest_ensure_response( self::to_options( $posts ) );
	}

	/**
	 * List the lessons of a course, preferring LearnDash's own ordering helper
	 * and falling back to a meta query when it is unavailable.
	 */
	public static function get_lessons( WP_REST_Request $request ) {
		$course_id = absint( $request->get_param( 'course_id' ) );
		$posts     = array();

		if ( function_exists( 'learndash_get_lesson_list' ) ) {
			$posts = learndash_get_lesson_list( $course_id );
		}

		if ( empty( $posts ) ) {
			$posts = get_posts( array(
				'post_type'      => 'sfwd-lessons',
				'meta_key'       => 'course_id',
				'meta_value'     => $course_id,
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => 'menu_order',
				'order'          => 'ASC',
			) );
		}

		return rest_ensure_response( self::to_options( $posts ) );
	}

	private static function to_options( $posts ) {
		$results = array();
		foreach ( $posts as $post ) {
			if ( is_object( $post ) ) {
				$results[] = array(
					'id'    => $post->ID,
					'title' => $post->post_title,
				);
			}
		}
		return $results;
	}
}
