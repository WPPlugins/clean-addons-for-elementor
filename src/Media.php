<?php
/**
 * What widgets with images share: the screen widths Elementor switches layouts at, and whether
 * Elementor already decides which images load lazily.
 *
 * @package CleanAddons
 */

namespace CleanAddons;

defined( 'ABSPATH' ) || exit;

/**
 * Static helpers for image markup.
 */
final class Media {

	/** Elementor's own widths, used when the site's can't be read. */
	const DEFAULT_WIDTHS = array(
		'mobile' => 767,
		'tablet' => 1024,
	);

	/**
	 * Largest width of Elementor's tablet and phone, as the site has them set.
	 *
	 * @return array<string, int>
	 */
	public static function breakpoints(): array {
		$widths = self::DEFAULT_WIDTHS;
		// They're read from the site's kit; without one (a broken install), the defaults do.
		try {
			$active = (array) \Elementor\Plugin::$instance->breakpoints->get_active_breakpoints();
			foreach ( $active as $name => $breakpoint ) {
				if ( isset( $widths[ $name ] ) && $breakpoint instanceof \Elementor\Core\Breakpoints\Breakpoint && (int) $breakpoint->get_value() > 0 ) {
					$widths[ $name ] = (int) $breakpoint->get_value();
				}
			}
		} catch ( \Throwable $e ) {
			return self::DEFAULT_WIDTHS;
		}
		return $widths;
	}

	/**
	 * Whether Elementor's optimized image loading is on, as Elementor reads it. It's on by default
	 * and lazy-loads every image after the page's first few; a widget adding its own `loading`
	 * would then print the attribute twice.
	 */
	public static function elementor_lazy_loads(): bool {
		return class_exists( '\Elementor\Modules\ImageLoadingOptimization\Module' ) && '1' === get_option( 'elementor_optimized_image_loading', '1' );
	}

	/**
	 * A `sizes` attribute for an image as wide as one of a row of columns, per device: the phone's
	 * and the tablet's from their widths, the rest for wider screens.
	 *
	 * @param array<string, int>         $columns Columns per device (desktop, tablet, mobile).
	 * @param array<string, int>         $widths  Largest width of the tablet and the phone, in px.
	 * @param float|array<string, float> $share   Share of a column the image takes (1 = all of it,
	 *                                            more for an image cropped wider than its column
	 *                                            shows), for every device or per device.
	 */
	public static function column_sizes( array $columns, array $widths, $share = 1.0 ): string {
		$parts = array();
		foreach ( array( 'mobile', 'tablet', 'desktop' ) as $device ) {
			$part    = is_array( $share ) ? (float) ( $share[ $device ] ?? 1.0 ) : (float) $share;
			$size    = round( 100 / max( 1, (int) ( $columns[ $device ] ?? 1 ) ) * $part, 2 ) . 'vw';
			$parts[] = isset( $widths[ $device ] ) ? '(max-width: ' . $widths[ $device ] . 'px) ' . $size : $size;
		}
		return implode( ', ', $parts );
	}
}
