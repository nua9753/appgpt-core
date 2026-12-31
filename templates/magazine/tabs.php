<?php
defined( 'ABSPATH' ) || exit;
$now = $data['now'] ?? 0;
?>
<nav class="appgpt-tabs" aria-label="دسته‌ها">
	<a href="<?php echo esc_url( $magazine->blog() ); ?>"<?php echo 0 === $now ? ' aria-current="page"' : ''; ?>>همه<small><?php echo esc_html( $magazine->number( (int) wp_count_posts()->publish ) ); ?></small></a>
	<?php foreach ( $magazine->categories() as $term ) : ?>
		<a href="<?php echo esc_url( get_category_link( $term ) ); ?>"<?php echo $term->term_id === $now ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $term->name ); ?><small><?php echo esc_html( $magazine->number( $term->count ) ); ?></small></a>
	<?php endforeach; ?>
</nav>
