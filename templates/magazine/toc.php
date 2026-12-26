<?php defined( 'ABSPATH' ) || exit; ?>
<div class="appgpt-majale-toc-head">
	<span class="appgpt-majale-ring" aria-hidden="true"><b data-toc-now>۱</b></span>
	<p><strong>در این مطلب</strong><span data-toc-left>حدود <?php echo esc_html( $magazine->number( $data['minutes'] ) ); ?> دقیقه</span></p>
</div>
<ol>
	<?php foreach ( $data['sections'] as $section ) : ?>
		<li>
			<a href="#<?php echo esc_attr( $section['id'] ); ?>"><span><?php echo esc_html( $section['name'] ); ?></span><svg class="appgpt-majale-ticks" width="20" height="14" aria-hidden="true"><use href="#appgpt-icon-ticks" /></svg></a>
		</li>
	<?php endforeach; ?>
</ol>
