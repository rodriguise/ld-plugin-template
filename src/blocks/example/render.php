<?php
/**
 * Server-side render for the ldpt/example block.
 *
 * Available in scope: $attributes, $content, $block.
 * Enqueue the shared frontend assets only when the block actually renders.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$course_id = absint( $attributes['courseId'] ?? 0 );
$heading   = $attributes['heading'] ?? '';
$message   = $attributes['message'] ?? '';

wp_enqueue_style( 'ldpt-frontend' );
wp_enqueue_script( 'ldpt-frontend' );

$course_title = $course_id ? get_the_title( $course_id ) : '';
$course_url   = $course_id ? get_permalink( $course_id ) : '';
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'ldpt-example' ) ); ?>>
	<?php if ( $heading ) : ?>
		<h3 class="ldpt-example__heading"><?php echo wp_kses_post( $heading ); ?></h3>
	<?php endif; ?>

	<?php if ( $message ) : ?>
		<p class="ldpt-example__message"><?php echo wp_kses_post( $message ); ?></p>
	<?php endif; ?>

	<?php if ( $course_url ) : ?>
		<a class="ldpt-example__link" href="<?php echo esc_url( $course_url ); ?>">
			<?php
			/* translators: %s: course title. */
			printf( esc_html__( 'Go to %s', 'ld-plugin-template' ), esc_html( $course_title ) );
			?>
		</a>
	<?php elseif ( current_user_can( 'edit_posts' ) ) : ?>
		<p class="ldpt-example__notice"><?php esc_html_e( 'Select a course in the block settings.', 'ld-plugin-template' ); ?></p>
	<?php endif; ?>
</div>
