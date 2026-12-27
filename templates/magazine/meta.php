<?php defined( 'ABSPATH' ) || exit; ?>
<p class="appgpt-majale-meta">
	<?php if ( ! empty( $data['badge'] ) ) : ?>
		<b><?php echo esc_html( $data['badge'] ); ?></b>
	<?php endif; ?>
	<?php if ( ! empty( $data['category'] ) ) : ?>
		<a href="<?php echo esc_url( get_category_link( $data['category'] ) ); ?>"><?php echo esc_html( $data['category']->name ); ?></a>
	<?php endif; ?>
	<time datetime="<?php echo esc_attr( get_the_date( 'Y-m-d', $data['post'] ) ); ?>"><?php echo esc_html( $magazine->date( $data['post'] ) ); ?></time>
	<span><?php echo esc_html( $magazine->number( $magazine->minutes( $data['post'] ) ) ); ?> دقیقه مطالعه</span>
</p>
