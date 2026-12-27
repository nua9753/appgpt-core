<?php defined( 'ABSPATH' ) || exit; ?>
<nav class="appgpt-breadcrumb appgpt-wrap" aria-label="مسیر صفحه">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo $magazine->icon( 'home', 16 ); ?>اپ جی‌پی‌تی</a>
	<?php foreach ( $data['links'] as $label => $url ) : ?>
		<span aria-hidden="true">‹</span><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
	<?php endforeach; ?>
	<?php if ( ! empty( $data['here'] ) ) : ?>
		<span aria-hidden="true">‹</span><b><?php echo esc_html( $data['here'] ); ?></b>
	<?php endif; ?>
</nav>
