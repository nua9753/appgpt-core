<?php
/**
 * Full-width shell and publication checks for active AppGPT pages.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Pages;

use AppGPT\Core\Blocks\View;
use AppGPT\Core\Blocks\Pricing;
use AppGPT\Core\Plugin;
use WP_Post;

final class Layout {
	public function __construct( private Manager $pages, private View $view ) {}

	public function register(): void {
		add_filter( 'body_class', array( $this, 'theme_class' ) );
		add_filter( 'template_include', array( $this, 'template' ), 99 );
		add_filter( 'appgpt_core_prepublish_errors', array( $this, 'validate' ), 10, 3 );
		add_shortcode( 'appgpt_setting', array( $this, 'setting' ) );
		add_shortcode( 'appgpt_content', array( $this, 'content' ) );
		add_shortcode( 'appgpt_anchor', array( $this, 'anchor' ) );
		add_action( 'appgpt_core_page_assets', array( $this, 'enqueue' ) );
		add_filter( 'appgpt_core_schema', array( $this, 'schema' ), 25, 2 );
	}

	public function template( string $template ): string {
		$post = get_queried_object();
		return $post instanceof WP_Post && ( $this->pages->active_definition( $post ) || $this->pages->article_type( $post ) ) ? __DIR__ . '/page-shell.php' : $template;
	}

	/** @param list<string> $classes Existing body classes.
	 * @return list<string>
	 */
	public function theme_class( array $classes ): array {
		$theme = $this->theme();
		if ( '' !== $theme ) {
			$classes[] = 'appgpt-theme-' . $theme;
		}
		return $classes;
	}

	/** Visual theme named in the page's registry entry; empty for the default look. */
	private function theme(): string {
		$post = $this->current();
		return $post ? sanitize_html_class( (string) ( $this->pages->active_definition( $post )['theme'] ?? '' ) ) : '';
	}

	/** @param array<string, mixed>|string $atts Supported setting display parameters. */
	public function setting( array|string $atts ): string {
		if ( ! is_array( $atts ) || ! $this->current() ) {
			return '';
		}
		$ref = $this->view->value( $atts, 'ref' );
		if ( ! preg_match( '/^(brand|pricing|policy)\.[a-z_]+$/D', $ref ) ) {
			return '';
		}
		$value = $this->view->value( array( 'value' => '{{' . $ref . '}}' ), 'value' );
		return '' !== $value ? '<p>' . $this->view->text( $atts, 'label' ) . esc_html( $value ) . $this->view->text( $atts, 'suffix' ) . '</p>' : '';
	}

	/** @param array<string, mixed>|string $atts Published target and keyword. */
	public function anchor( array|string $atts ): string {
		if ( ! is_array( $atts ) || ! $this->current() ) {
			return '';
		}
		$text = $this->view->text( $atts, 'text' );
		$url  = $this->view->link( $this->view->value( $atts, 'path' ) );
		return '' !== $url ? '<a href="' . esc_url( $url ) . '">' . $text . '</a>' : $text;
	}

	/** @param array<string, mixed>|string $atts Dynamic content options. */
	public function content( array|string $atts ): string {
		if ( ! is_array( $atts ) || ! $this->current() ) {
			return '';
		}
		$brand = $this->view->settings->get( 'brand' );
		switch ( $atts['part'] ?? '' ) {
			case 'phone':
				$image = $this->view->image(
					array(
						'src'   => $brand['screenshot_url'],
						'alt'   => 'نمای برنامه‌ی اپ جی‌پی‌تی',
						'eager' => true,
					),
					320,
					640
				);
				return '' !== $image ? '<figure class="ag-phone">' . $image . '</figure>' : '';
			case 'teaser':
				$video  = $this->view->media_url( (string) $brand['teaser_url'] );
				$poster = $this->view->media_url( (string) $brand['teaser_poster'] );
				return $video ? '<section class="ag-teaser-section" aria-label="ویدیوی معرفی اپ جی‌پی‌تی"><video class="ag-teaser" controls preload="none" width="1280" height="720" src="' . esc_url( $video ) . '"' . ( $poster ? ' poster="' . esc_url( $poster ) . '"' : '' ) . '></video></section>' : '';
			// Keep rendering the shortcodes in homepages activated from earlier releases.
			case 'marquee':
				return $this->view->block( 'marquee-columns', array( 'useHomeExamples' => true ) );
			case 'examples':
				$gallery = $this->view->block( 'example-gallery', array( 'useHomeExamples' => true ) );
				return $gallery ? $this->view->part( 'section', array(), '<h2 class="wp-block-heading">ساخته‌شده با هوش مصنوعی اپ جی‌پی‌تی</h2>' . $gallery ) : '';
		}
		return '';
	}

	/** @param list<string> $errors Existing publication errors.
	 * @param array<string, mixed> $definition Approved page definition.
	 * @return list<string>
	 */
	public function validate( array $errors, WP_Post $post, array $definition ): array {
		$headings = $this->hero_titles( parse_blocks( $post->post_content ) );
		if ( array( $definition['heading'] ?? '' ) !== $headings || preg_match( '/<h1\b/i', $post->post_content ) ) {
			$errors[] = 'برگه باید دقیقاً یک عنوان اصلی مطابق مشخصات داشته باشد.';
		}
		return $errors;
	}

	/** @param list<array<string, mixed>> $blocks Parsed blocks.
	 * @return list<string>
	 */
	private function hero_titles( array $blocks ): array {
		$titles = array();
		foreach ( $blocks as $block ) {
			$name = $block['blockName'] ?? null;
			$atts = $block['attrs'] ?? array();
			if ( 'appgpt/section' === $name && ! ( $atts['enabled'] ?? true ) ) {
				continue;
			}
			if ( 'appgpt/page-hero' === $name ) {
				$titles[] = (string) ( $atts['title'] ?? '' );
			}
			$titles = array_merge( $titles, $this->hero_titles( $block['innerBlocks'] ?? array() ) );
		}
		return $titles;
	}

	private function current(): ?WP_Post {
		$post = get_queried_object();
		return $post instanceof WP_Post && $this->pages->active_definition( $post ) ? $post : null;
	}

	/** @param array<string, mixed> $graph Rank Math schema.
	 * @return array<string, mixed>
	 */
	public function schema( array $graph, bool $native_identity = false ): array {
		$post = $this->current();
		if ( ! $post ) {
			$article = get_queried_object();
			return $article instanceof WP_Post && 'news' === $this->pages->article_type( $article ) ? $this->organization( $graph, $native_identity ) : $graph;
		}
		foreach ( $graph as $id => $node ) {
			if ( is_array( $node ) && in_array( $node['@type'] ?? null, array( 'Article', 'BlogPosting' ), true ) ) {
				unset( $graph[ $id ] );
			}
		}
		$key = get_post_meta( $post->ID, Manager::KEY, true );
		if ( in_array( $key, array( 'about', 'contact' ), true ) ) {
			return $this->organization( $graph, $native_identity );
		}
		if ( 'download' === $key ) {
			return $this->mobile_application( $graph, $post );
		}
		if ( 'home' === $key ) {
			return $this->home_schema( $graph, $native_identity );
		}
		if ( in_array( $key, array( 'ai-image', 'ai-music', 'birthday-song', 'yalda', 'ai-logo', 'ai-video', 'ai-animation', 'animate-photo', 'photo-enhancer', 'photo-to-anime' ), true ) ) {
			return $this->tool_schema( $graph, $post, (string) ( $this->pages->active_definition( $post )['heading'] ?? '' ) );
		}
		if ( 'pricing' !== $key ) {
			return $graph;
		}
		$settings = $this->view->settings->get( 'pricing' );
		$offers   = array();
		$prices   = array();
		foreach ( Pricing::BUNDLES as $slug => $label ) {
			$price    = (int) $settings[ $slug . '_price' ] * 10;
			$prices[] = $price;
			$offers[] = array(
				'@type'         => 'Offer',
				'name'          => $label,
				'price'         => $price,
				'priceCurrency' => 'IRR',
			);
		}
		$graph['appgptOffers'] = array(
			'@type'         => 'AggregateOffer',
			'@id'           => get_permalink( $post ) . '#offers',
			'priceCurrency' => 'IRR',
			'lowPrice'      => min( $prices ),
			'highPrice'     => max( $prices ),
			'offerCount'    => count( $offers ),
			'offers'        => $offers,
		);
		return $graph;
	}

	/** @param array<string, mixed> $graph SEO graph.
	 * @return array<string, mixed>
	 */
	private function home_schema( array $graph, bool $native_identity ): array {
		$graph = $this->organization( $graph, $native_identity );
		foreach ( $graph as $id => $node ) {
			if ( ! $native_identity && is_array( $node ) && 'WebSite' === ( $node['@type'] ?? null ) ) {
				$graph[ $id ]['alternateName'] = array( 'AppGPT', 'اپ جی پی تی' );
			}
		}
		$graph['appgptWebApplication'] = array(
			'@type'               => 'WebApplication',
			'@id'                 => home_url( '/#webapp' ),
			'name'                => 'اپ جی‌پی‌تی',
			'url'                 => home_url( '/chat' ),
			'applicationCategory' => 'UtilitiesApplication',
			'operatingSystem'     => 'Web',
			'inLanguage'          => 'fa-IR',
		);
		$brand                         = $this->view->settings->get( 'brand' );
		$video                         = $this->view->media_url( (string) $brand['teaser_url'] );
		$poster                        = $this->view->media_url( (string) $brand['teaser_poster'] );
		$date                          = (string) $brand['teaser_date'];
		if ( $video && $poster && $date ) {
			$graph['appgptVideo'] = array(
				'@type'        => 'VideoObject',
				'name'         => 'آشنایی با اپ جی‌پی‌تی',
				'description'  => 'ویدیوی معرفی اپ جی‌پی‌تی',
				'thumbnailUrl' => $poster,
				'contentUrl'   => $video,
				'uploadDate'   => $date,
			);
		}
		return $graph;
	}

	/** @param array<string, mixed> $graph SEO graph.
	 * @return array<string, mixed>
	 */
	private function tool_schema( array $graph, WP_Post $post, string $name ): array {
		$url                           = get_permalink( $post );
		$graph['appgptWebApplication'] = array(
			'@type'               => 'WebApplication',
			'@id'                 => $url . '#webapp',
			'name'                => $name . ' - اپ جی‌پی‌تی',
			'url'                 => home_url( '/chat' ),
			'applicationCategory' => 'MultimediaApplication',
			'operatingSystem'     => 'Web, Android, iOS',
			'inLanguage'          => 'fa-IR',
			'isAccessibleForFree' => false,
			'publisher'           => array( '@id' => home_url( '/#organization' ) ),
		);

		$items = array();
		foreach ( $this->tool_links( parse_blocks( $post->post_content ) ) as $name => $link ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => count( $items ) + 1,
				'name'     => $name,
				'url'      => str_starts_with( $link, '/' ) ? home_url( $link ) : $link,
			);
		}
		if ( $items ) {
			$graph['appgptTools'] = array(
				'@type'           => 'ItemList',
				'@id'             => $url . '#tools',
				'name'            => 'ابزارهای ساخت عکس با هوش مصنوعی',
				'numberOfItems'   => count( $items ),
				'itemListElement' => $items,
			);
		}
		return $graph;
	}

	/** Published tool cards of the tools section only, so the list never points to a draft.
	 *
	 * @param array<array<string, mixed>> $blocks Parsed blocks.
	 * @return array<string, string>
	 */
	private function tool_links( array $blocks, bool $inside = false ): array {
		$links = array();
		foreach ( $blocks as $block ) {
			$atts = is_array( $block['attrs'] ?? null ) ? $block['attrs'] : array();
			if ( 'appgpt/section' === ( $block['blockName'] ?? null ) && ! ( $atts['enabled'] ?? true ) ) {
				continue;
			}
			$hub = $inside || ( 'appgpt/section' === ( $block['blockName'] ?? null ) && 'tools' === ( $atts['anchor'] ?? '' ) );
			if ( $hub && 'appgpt/tool-card' === ( $block['blockName'] ?? null ) ) {
				$link  = $this->view->link( $this->view->value( $atts, 'href' ) );
				$title = $this->view->value( $atts, 'title' );
				if ( '' !== $link && '' !== $title && ! str_starts_with( $link, '#' ) ) {
					$links[ $title ] = $link;
				}
			}
			$links += $this->tool_links( is_array( $block['innerBlocks'] ?? null ) ? $block['innerBlocks'] : array(), $hub );
		}
		return $links;
	}

	/** @param array<string, mixed> $graph SEO graph.
	 * @return array<string, mixed>
	 */
	private function mobile_application( array $graph, WP_Post $post ): array {
		$brand    = $this->view->settings->get( 'brand' );
		$app      = array(
			'@type'               => 'MobileApplication',
			'@id'                 => get_permalink( $post ) . '#application',
			'name'                => 'اپ جی‌پی‌تی',
			'operatingSystem'     => 'Android',
			'applicationCategory' => 'UtilitiesApplication',
			'offers'              => array(
				'@type'         => 'Offer',
				'price'         => 0,
				'priceCurrency' => 'IRR',
			),
		);
		$download = $brand['apk_url'] ? $brand['apk_url'] : ( $brand['bazaar_url'] ? $brand['bazaar_url'] : $brand['myket_url'] );
		if ( $download ) {
			$app['downloadUrl'] = (string) $download;
		}
		$rating = (float) $brand['bazaar_rating'];
		$count  = (int) $brand['bazaar_rating_count'];
		if ( $brand['bazaar_url'] && $rating >= 1 && $rating <= 5 && $count > 0 ) {
			$app['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => $rating,
				'ratingCount' => $count,
				'bestRating'  => 5,
			);
		}
		$graph['appgptApplication'] = $app;
		return $graph;
	}

	/** @param array<string, mixed> $graph SEO graph.
	 * @return array<string, mixed>
	 */
	private function organization( array $graph, bool $native_identity ): array {
		$brand        = $this->view->settings->get( 'brand' );
		$organization = array(
			'@type'         => 'Organization',
			'@id'           => home_url( '/#organization' ),
			'name'          => 'اپ جی‌پی‌تی',
			'alternateName' => array( 'AppGPT', 'اپ جی پی تی' ),
			'url'           => home_url( '/' ),
			'logo'          => $brand['logo_light'] ? (string) $brand['logo_light'] : $this->view->asset( 'assets/logo/appgpt-mark-black.png' ),
		);
		foreach ( array(
			'legal_name'    => 'legalName',
			'founding_date' => 'foundingDate',
			'address'       => 'address',
		) as $setting => $property ) {
			if ( $brand[ $setting ] ) {
				$organization[ $property ] = (string) $brand[ $setting ];
			}
		}
		$social   = preg_split( '/\R/u', (string) $brand['social_profiles'] );
		$profiles = array_values( array_filter( array_map( static fn ( string $url ): string => esc_url_raw( trim( $url ), array( 'https', 'http' ) ), is_array( $social ) ? $social : array() ) ) );
		if ( $profiles ) {
			$organization['sameAs'] = $profiles;
		}
		$contact = array();
		foreach ( array(
			'support_email'  => 'email',
			'support_phone'  => 'telephone',
			'support_in_app' => 'url',
		) as $setting => $property ) {
			if ( $brand[ $setting ] ) {
				$contact[ $property ] = 'url' === $property ? home_url( (string) $brand[ $setting ] ) : (string) $brand[ $setting ];
			}
		}
		if ( $contact ) {
			$organization['contactPoint'] = $contact + array(
				'@type'             => 'ContactPoint',
				'contactType'       => 'customer support',
				'availableLanguage' => 'fa',
			);
		}
		foreach ( $graph as $id => $node ) {
			if ( is_array( $node ) && in_array( 'Organization', (array) ( $node['@type'] ?? array() ), true ) ) {
				if ( $native_identity ) {
					$organization = array_diff_key( $organization, array_flip( array( '@type', '@id', 'name', 'alternateName', 'url', 'logo' ) ) );
				} else {
					$organization['@id'] = $node['@id'] ?? $organization['@id'];
				}
				$graph[ $id ] = array_replace( $node, $organization );
				return $graph;
			}
		}
		if ( ! $native_identity ) {
			$graph['appgptOrganization'] = $organization;
		}
		return $graph;
	}

	public function enqueue(): void {
		wp_enqueue_style( 'appgpt-pages', $this->view->asset( 'assets/css/pages.css' ), array( 'appgpt-block-base' ), Plugin::VERSION );
		$theme = $this->theme();
		if ( '' !== $theme ) {
			wp_enqueue_style( 'appgpt-theme-' . $theme, $this->view->asset( 'assets/css/' . $theme . '.css' ), array( 'appgpt-pages' ), Plugin::VERSION );
		}
		$post = $this->current();
		if ( $post && 'home' === get_post_meta( $post->ID, Manager::KEY, true ) ) {
			wp_enqueue_script( 'appgpt-home', $this->view->asset( 'assets/js/home.js' ), array(), Plugin::VERSION, true );
		}
	}
}
