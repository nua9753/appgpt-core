<?php defined( 'ABSPATH' ) || exit; ?>
<form class="appgpt-majale-field" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="appgpt-visually-hidden" for="majale-search">جستجو در مجله</label>
	<input id="majale-search" type="search" name="s" value="<?php echo esc_attr( $data['value'] ?? '' ); ?>" placeholder="<?php echo esc_attr( $data['hint'] ); ?>" required />
	<button type="submit" aria-label="جستجو"><?php echo $magazine->icon( 'search', 21 ); ?></button>
</form>
