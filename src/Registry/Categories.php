<?php
/**
 * Categories: how modules are grouped on the settings screen and in Elementor's panel
 * (owner, 2026-11-09; docs/research/2026-11-09-panel-categories.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * The settings screen groups modules by job, in a fixed order. Elementor's panel has one category
 * for every widget, and a second for site parts that shows only while a site template is edited:
 * a widget whose category isn't registered stays out of the panel.
 */
final class Categories {

	/** The panel category of every widget but the site parts. */
	const PANEL = 'clad-widgets';

	/** The panel category of the site parts, registered only in site templates. */
	const PANEL_SITE = 'clad-site';

	/** The category id of the site parts. */
	const SITE_PARTS = 'site-parts';

	/**
	 * Elementor's document types for site templates: headers, footers, singles and archives.
	 *
	 * @var string[]
	 */
	const SITE_TEMPLATES = array( 'header', 'footer', 'single', 'single-post', 'single-page', 'archive', 'search-results', 'error-404' );

	/**
	 * The settings screen's groups, in order, keyed by category id.
	 *
	 * @return array<string, string>
	 */
	public static function all(): array {
		$categories = array(
			'text'           => __( 'Text', 'clean-addons-for-elementor' ),
			'buttons-boxes'  => __( 'Buttons and boxes', 'clean-addons-for-elementor' ),
			'data-lists'     => __( 'Data and lists', 'clean-addons-for-elementor' ),
			'people'         => __( 'People and trust', 'clean-addons-for-elementor' ),
			'interactive'    => __( 'Interactive', 'clean-addons-for-elementor' ),
			'media'          => __( 'Media', 'clean-addons-for-elementor' ),
			'posts'          => __( 'Posts', 'clean-addons-for-elementor' ),
			'navigation'     => __( 'Navigation', 'clean-addons-for-elementor' ),
			'forms'          => __( 'Forms', 'clean-addons-for-elementor' ),
			'social'         => __( 'Social and contact', 'clean-addons-for-elementor' ),
			'woocommerce'    => __( 'WooCommerce', 'clean-addons-for-elementor' ),
			self::SITE_PARTS => __( 'Site parts', 'clean-addons-for-elementor' ),
			'extensions'     => __( 'Extensions', 'clean-addons-for-elementor' ),
		);

		/**
		 * Lets add-ons add categories.
		 *
		 * @param array<string, string> $categories Category id => translated label, in order.
		 */
		return (array) apply_filters( 'clad/categories', $categories );
	}

	/**
	 * The panel category a module's widget goes in.
	 *
	 * @param string $category The module's category id.
	 */
	public static function panel( string $category ): string {
		return self::SITE_PARTS === $category ? self::PANEL_SITE : self::PANEL;
	}

	/**
	 * The panel categories to register now, with their titles.
	 *
	 * @param bool $site_template Whether a site template is being edited.
	 * @return array<string, string>
	 */
	public static function panel_titles( bool $site_template ): array {
		$titles = array( self::PANEL => __( 'Clean Addons', 'clean-addons-for-elementor' ) );
		if ( $site_template ) {
			$titles[ self::PANEL_SITE ] = __( 'Clean Addons: Site', 'clean-addons-for-elementor' );
		}
		return $titles;
	}

	/**
	 * Whether the document being edited is a site template (a header, footer, single or archive).
	 */
	public static function is_site_template(): bool {
		$type = '';
		if ( class_exists( '\Elementor\Plugin' ) ) {
			$documents = \Elementor\Plugin::$instance->documents;
			// Elementor's docblocks promise a document; before the editor picks one there's none.
			$document = self::document( $documents->get_current() );
			if ( ! $document && get_the_ID() ) {
				$document = self::document( $documents->get( (int) get_the_ID() ) );
			}
			$type = $document ? (string) $document->get_name() : '';
		}

		/**
		 * Whether site parts show in the panel, for a header and footer builder of our own.
		 *
		 * @param bool   $site_template Whether the document is one of Elementor's site templates.
		 * @param string $type          The document type, empty when unknown.
		 */
		return (bool) apply_filters( 'clad/is_site_template', in_array( $type, self::SITE_TEMPLATES, true ), $type );
	}

	/**
	 * A document, or null for anything else (false or nothing).
	 *
	 * @param mixed $value What Elementor's documents manager returned.
	 */
	private static function document( $value ): ?\Elementor\Core\Base\Document {
		return $value instanceof \Elementor\Core\Base\Document ? $value : null;
	}
}
