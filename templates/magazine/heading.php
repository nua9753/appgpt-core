<?php defined( 'ABSPATH' ) || exit; ?>
<header class="appgpt-wrap appgpt-majale-heading">
	<div>
		<h1><?php echo esc_html( $data['title'] ); ?></h1>
		<?php if ( '' !== $data['text'] ) : ?>
			<p><?php echo esc_html( $data['text'] ); ?></p>
		<?php endif; ?>
	</div>
	<?php echo empty( $data['search'] ) ? '' : $magazine->part( 'search-form', array( 'hint' => $data['search'] ) ); ?>
</header>
