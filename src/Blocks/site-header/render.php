<?php
/**
 * Renders the AppGPT site-header block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$menu   = wp_nav_menu(
		array(
			'theme_location' => 'appgpt-primary',
			'container'      => '',
			'fallback_cb'    => false,
			'echo'           => false,
		)
	);
	$auth   = esc_url( home_url( '/chat/auth' ) );
	$mobile = is_string( $menu ) && '' !== $menu
		? '<details class="ag-show-sm ag-mobile-menu"><summary class="ag-btn ag-btn-ghost ag-btn-icon" aria-label="منوی اصلی">' . $view->icon( 'menu', 18 ) . '</summary><nav aria-label="منوی اصلی">' . $menu . '</nav></details>'
		: '';
	return '<header class="ag-sitehead"><div class="ag-container ag-sitehead-in"><a class="ag-skip" href="#main">رفتن به محتوا</a>'
		. $view->part( 'logo' )
		. ( $menu ? '<nav aria-label="منوی اصلی" class="ag-sitenav">' . $menu . '</nav>' : '' )
		. '<div class="ag-sitehead-end"><label class="ag-theme">' . $view->icon( 'moon', 18 )
		. '<span class="ag-sr">تم صفحه</span><select data-ag-theme><option value="system">سیستم</option><option value="light">روشن</option><option value="dark">تیره</option></select></label>'
		. '<a href="' . $auth . '" class="ag-btn ag-btn-outline ag-btn-round ag-hide-sm">ورود</a><a href="' . $auth . '" class="ag-btn ag-btn-default ag-btn-round">' . $view->text( $attributes, 'cta', 'ثبت‌نام رایگان' ) . '</a>'
		. $mobile . '</div></div></header>';
};
