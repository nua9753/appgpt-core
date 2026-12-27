<?php defined( 'ABSPATH' ) || exit; ?>
<form class="appgpt-majale-composer appgpt-majale-search-box" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="appgpt-visually-hidden" for="majale-search">جستجو در مجله</label>
	<input id="majale-search" type="search" name="s" value="<?php echo esc_attr( $data['value'] ?? '' ); ?>" placeholder="<?php echo esc_attr( $data['hint'] ); ?>" required />
	<button type="submit" class="appgpt-send is-ready" aria-label="جستجو"><?php echo $magazine->icon( 'search' ); ?></button>
</form>
