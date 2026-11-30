<?php
/**
 * Renders the AppGPT price-card block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;
use AppGPT\Core\Blocks\Pricing;

return static function ( View $view, array $attributes ): string {
	$bundle = $view->value( $attributes, 'bundle', 'zerang' );
	if ( ! isset( Pricing::BUNDLES[ $bundle ] ) ) {
		return '';
	}
	$pricing  = $view->settings->get( 'pricing' );
	$featured = (bool) $pricing[ $bundle . '_featured' ];
	$discount = (int) $pricing[ $bundle . '_discount' ];
	$checkout = str_replace( '{bundle}', rawurlencode( $bundle ), (string) $pricing['checkout_bundle'] );
	$checkout = '' !== $checkout ? $view->link( $checkout ) : '';
	$badge    = $discount > 0 ? $view->part(
		'badge',
		array(
			'label'   => $view->number( $discount ) . '٪ تخفیف',
			'variant' => $featured ? 'default' : 'secondary',
		)
	) : '';
	$content  = $view->paragraph( array( 'contents' => $pricing[ $bundle . '_contents' ] ), 'contents', 'ag-price-items' );
	return '<article class="ag-price' . ( $featured ? ' is-featured' : '' ) . '"><div class="ag-price-head"><h3>' . esc_html( Pricing::BUNDLES[ $bundle ] ) . '</h3>'
		. $badge . '</div><p class="ag-muted ag-price-period">' . esc_html( $view->number( (int) $pricing[ $bundle . '_days' ] ) ) . ' روز</p>'
		. $content . '<p class="ag-price-amount"><strong>' . esc_html( $view->number( (int) $pricing[ $bundle . '_price' ] ) ) . '</strong> تومان</p>'
		. ( $checkout ? '<a href="' . esc_url( $checkout ) . '" class="ag-btn ag-btn-round ' . ( $featured ? 'ag-btn-default' : 'ag-btn-outline' ) . '">' . $view->text( $attributes, 'cta', 'خرید بسته' ) . '</a>' : '' ) . '</article>';
};
