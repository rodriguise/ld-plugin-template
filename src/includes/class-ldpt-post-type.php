<?php
/**
 * Example custom post type, taxonomy, and post meta.
 *
 * This demonstrates the conventions used throughout the template:
 *  - the CPT is hidden from the front end ( public => false ) and nested under
 *    the LearnDash admin menu via show_in_menu => 'learndash-lms';
 *  - it is exposed to the block editor / REST ( show_in_rest => true );
 *  - post meta is registered for REST and edited through a side meta box.
 *
 * Rename / replace this with your plugin's own data model.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LDPT_Post_Type {

	const POST_TYPE = 'ldpt_item';

	public static function register() {
		self::register_post_type();
		self::register_taxonomy();
		self::register_meta();
		add_action( 'add_meta_boxes_' . self::POST_TYPE, array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_meta' ), 10, 2 );
	}

	public static function register_post_type() {
		$labels = array(
			'name'               => __( 'Items', 'ld-plugin-template' ),
			'singular_name'      => __( 'Item', 'ld-plugin-template' ),
			'add_new'            => __( 'Add New Item', 'ld-plugin-template' ),
			'add_new_item'       => __( 'Add New Item', 'ld-plugin-template' ),
			'edit_item'          => __( 'Edit Item', 'ld-plugin-template' ),
			'new_item'           => __( 'New Item', 'ld-plugin-template' ),
			'view_item'          => __( 'View Item', 'ld-plugin-template' ),
			'search_items'       => __( 'Search Items', 'ld-plugin-template' ),
			'not_found'          => __( 'No items found.', 'ld-plugin-template' ),
			'not_found_in_trash' => __( 'No items found in Trash.', 'ld-plugin-template' ),
			'all_items'          => __( 'Items', 'ld-plugin-template' ),
			'menu_name'          => __( 'Items', 'ld-plugin-template' ),
		);

		register_post_type( self::POST_TYPE, array(
			'labels'          => $labels,
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'learndash-lms',
			'show_in_rest'    => true,
			'rest_base'       => 'ldpt-items',
			'supports'        => array( 'title', 'editor', 'custom-fields' ),
			'capability_type' => 'post',
			'has_archive'     => false,
			'hierarchical'    => false,
			'menu_icon'       => 'dashicons-welcome-learn-more',
		) );
	}

	public static function register_taxonomy() {
		$labels = array(
			'name'          => __( 'Item Categories', 'ld-plugin-template' ),
			'singular_name' => __( 'Item Category', 'ld-plugin-template' ),
			'all_items'     => __( 'All Categories', 'ld-plugin-template' ),
			'edit_item'     => __( 'Edit Category', 'ld-plugin-template' ),
			'add_new_item'  => __( 'Add New Category', 'ld-plugin-template' ),
			'new_item_name' => __( 'New Category Name', 'ld-plugin-template' ),
			'menu_name'     => __( 'Categories', 'ld-plugin-template' ),
		);

		register_taxonomy( 'ldpt_item_category', self::POST_TYPE, array(
			'labels'            => $labels,
			'hierarchical'      => true,
			'public'            => false,
			'show_ui'           => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
		) );
	}

	/**
	 * Register post meta. Exposed to REST so block editor sidebars can read and
	 * write it. Keys are prefixed with an underscore to hide them from the
	 * default custom-fields UI.
	 */
	public static function register_meta() {
		$meta_fields = array(
			'_ldpt_subtitle' => array(
				'type'    => 'string',
				'default' => '',
			),
			'_ldpt_featured' => array(
				'type'    => 'boolean',
				'default' => false,
			),
		);

		foreach ( $meta_fields as $key => $args ) {
			$sanitizer = 'sanitize_text_field';
			if ( $args['type'] === 'boolean' ) {
				$sanitizer = 'rest_sanitize_boolean';
			} elseif ( $args['type'] === 'integer' ) {
				$sanitizer = 'absint';
			}

			register_post_meta( self::POST_TYPE, $key, array(
				'show_in_rest'      => true,
				'single'            => true,
				'type'              => $args['type'],
				'default'           => $args['default'],
				'sanitize_callback' => $sanitizer,
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
			) );
		}
	}

	public static function add_meta_boxes() {
		add_meta_box(
			'ldpt-item-settings',
			__( 'Item Settings', 'ld-plugin-template' ),
			array( __CLASS__, 'render_meta_box' ),
			self::POST_TYPE,
			'side',
			'default'
		);
	}

	public static function render_meta_box( $post ) {
		wp_nonce_field( 'ldpt_item_meta', 'ldpt_item_meta_nonce' );

		$subtitle = get_post_meta( $post->ID, '_ldpt_subtitle', true );
		$featured = (bool) get_post_meta( $post->ID, '_ldpt_featured', true );
		?>
		<p>
			<label for="ldpt-subtitle"><?php esc_html_e( 'Subtitle', 'ld-plugin-template' ); ?></label><br>
			<input type="text" id="ldpt-subtitle" name="_ldpt_subtitle" value="<?php echo esc_attr( $subtitle ); ?>" class="widefat">
		</p>
		<p>
			<label for="ldpt-featured">
				<input type="checkbox" id="ldpt-featured" name="_ldpt_featured" value="1" <?php checked( $featured ); ?>>
				<?php esc_html_e( 'Featured', 'ld-plugin-template' ); ?>
			</label>
		</p>
		<?php
	}

	public static function save_meta( $post_id, $post ) {
		if ( ! isset( $_POST['ldpt_item_meta_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( $_POST['ldpt_item_meta_nonce'], 'ldpt_item_meta' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		update_post_meta( $post_id, '_ldpt_featured', ! empty( $_POST['_ldpt_featured'] ) );

		if ( isset( $_POST['_ldpt_subtitle'] ) ) {
			update_post_meta( $post_id, '_ldpt_subtitle', sanitize_text_field( $_POST['_ldpt_subtitle'] ) );
		}
	}
}
