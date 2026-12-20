<?php
/**
 * Gallery markup (legacy).
 *
 * A list of figures, each image in a link to its full-size file (or its own link), so without a
 * script every image shows and opens. The script adds the filters, the "Show more" button and the viewer: the
 * browser's own modal dialog, inside the widget so it takes the widget's design and colours.
 * Images outside the first filter, or past the number shown at first, are marked here, and the
 * stylesheet hides them only when scripts run, so nothing moves as the page loads.
 *
 * @package CleanAddons
 *
 * @var array{id: string, layout: string, last_row: string, caption: string, caption_position: string, link: string, viewer: bool, new_tab: bool, show_note: bool, show_count: bool, limit: int, more_label: string, groups: string[], filters: bool, all_label: string, initial: int, items: list<array{groups: int[], html: string, ratio: float, full: string, srcset: string, width: int, height: int, alt: string, text: string, name: string, link: string, out: bool, later: bool}>} $view
 */

use CleanAddons\Modules\Gallery\Widget;

defined( 'ABSPATH' ) || exit;

$clad_count   = count( $view['items'] );
$clad_caption = 'none' !== $view['caption'];
$clad_classes = 'clad-gallery clad-ui clad-gallery--' . $view['layout'] . ' clad-gallery--caption-' . $view['caption_position'];
if ( 'justified' === $view['layout'] && 'fill' === $view['last_row'] ) {
	$clad_classes .= ' clad-gallery--fill';
}
?>
<div class="<?php echo esc_attr( $clad_classes ); ?>" id="<?php echo esc_attr( $view['id'] ); ?>" data-limit="<?php echo esc_attr( (string) $view['limit'] ); ?>">
	<?php if ( $view['filters'] ) : ?>
		<div class="clad-gallery__filters" role="group" aria-label="<?php esc_attr_e( 'Filter the images', 'clean-addons-for-elementor' ); ?>">
			<?php if ( '' !== $view['all_label'] ) : ?>
				<button type="button" class="clad-gallery__filter" data-group="0" aria-pressed="<?php echo 0 === $view['initial'] ? 'true' : 'false'; ?>"><?php echo esc_html( $view['all_label'] ); ?></button>
			<?php endif; ?>
			<?php foreach ( $view['groups'] as $clad_n => $clad_name ) : ?>
				<button type="button" class="clad-gallery__filter" data-group="<?php echo esc_attr( (string) ( $clad_n + 1 ) ); ?>" aria-pressed="<?php echo $clad_n + 1 === $view['initial'] ? 'true' : 'false'; ?>"><?php echo esc_html( $clad_name ); ?></button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<ul class="clad-gallery__items" role="list">
		<?php foreach ( $view['items'] as $clad_i => $clad_item ) : ?>
			<?php
			$clad_item_class = 'clad-gallery__item' . ( $clad_item['out'] ? ' is-out' : '' ) . ( $clad_item['later'] ? ' is-later' : '' );
			$clad_label      = '' !== $clad_item['name'] ? $clad_item['name'] : sprintf(
				/* translators: 1: the image's place in the gallery, 2: how many images it has. */
				__( 'Image %1$s of %2$s', 'clean-addons-for-elementor' ),
				number_format_i18n( $clad_i + 1 ),
				number_format_i18n( $clad_count )
			);
			// The link's attributes: a name when the image has no alternative text, which lightbox
			// opens it (Elementor's opens any link to an image unless told not to), and the full image
			// for our viewer.
			$clad_link = array( 'href' => 'custom' === $view['link'] ? $clad_item['link'] : $clad_item['full'] );
			if ( $view['new_tab'] ) {
				$clad_link['target'] = '_blank';
				$clad_link['rel']    = 'noopener';
			}
			if ( '' === $clad_item['alt'] ) {
				$clad_link['aria-label'] = $clad_label;
			}
			if ( 'elementor' === $view['link'] ) {
				$clad_link['data-elementor-open-lightbox']      = 'yes';
				$clad_link['data-elementor-lightbox-slideshow'] = $view['id'];
				if ( '' !== $clad_item['text'] ) {
					$clad_link['data-elementor-lightbox-title'] = $clad_item['text'];
				}
			} else {
				$clad_link['data-elementor-open-lightbox'] = 'no';
			}
			if ( $view['viewer'] ) {
				$clad_link['aria-haspopup'] = 'dialog';
				$clad_link['data-srcset']   = $clad_item['srcset'];
				$clad_link['data-width']    = (string) $clad_item['width'];
				$clad_link['data-height']   = (string) $clad_item['height'];
				if ( $view['show_note'] && '' !== $clad_item['text'] ) {
					$clad_link['data-note'] = $clad_item['text'];
				}
			}
			?>
			<li class="<?php echo esc_attr( $clad_item_class ); ?>" data-groups="<?php echo esc_attr( implode( ' ', $clad_item['groups'] ) ); ?>" style="--clad-gallery-r: <?php echo esc_attr( (string) $clad_item['ratio'] ); ?>">
				<figure class="clad-gallery__figure">
					<?php if ( 'none' === $view['link'] || '' === $clad_link['href'] ) : ?>
						<div class="clad-gallery__frame"><?php echo wp_kses( $clad_item['html'], Widget::image_kses() ); ?></div>
					<?php else : ?>
						<a class="clad-gallery__frame"
						<?php
						foreach ( $clad_link as $clad_attr => $clad_value ) {
							echo ' ' . esc_attr( $clad_attr ) . '="' . ( 'href' === $clad_attr ? esc_url( $clad_value ) : esc_attr( $clad_value ) ) . '"';
						}
						?>
						><?php echo wp_kses( $clad_item['html'], Widget::image_kses() ); ?></a>
					<?php endif; ?>
					<?php if ( $clad_caption && '' !== $clad_item['text'] ) : ?>
						<figcaption class="clad-gallery__caption"><?php echo esc_html( $clad_item['text'] ); ?></figcaption>
					<?php endif; ?>
				</figure>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php
	if ( 'masonry' === $view['layout'] ) {
		wp_print_inline_script_tag( Widget::pack_now() );
	}
	?>
	<?php if ( $view['limit'] > 0 && $clad_count > $view['limit'] ) : ?>
		<button type="button" class="clad-gallery__more"><?php echo esc_html( $view['more_label'] ); ?></button>
	<?php endif; ?>
	<?php if ( $view['viewer'] ) : ?>
		<dialog class="clad-gallery__viewer" aria-label="<?php esc_attr_e( 'Image viewer', 'clean-addons-for-elementor' ); ?>">
			<figure class="clad-gallery__view">
				<img class="clad-gallery__full" alt="" decoding="async">
				<?php if ( $view['show_note'] ) : ?>
					<figcaption class="clad-gallery__note"></figcaption>
				<?php endif; ?>
			</figure>
			<?php if ( $view['show_count'] ) : ?>
				<p class="clad-gallery__count" aria-live="polite" data-format="<?php /* translators: 1: the image shown, 2: how many there are. */ echo esc_attr( _x( '%1$s of %2$s', 'the image shown of how many', 'clean-addons-for-elementor' ) ); ?>"></p>
			<?php endif; ?>
			<button type="button" class="clad-gallery__nav clad-gallery__nav--prev" aria-label="<?php esc_attr_e( 'Previous image', 'clean-addons-for-elementor' ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 5l-7 7 7 7"/></svg></button>
			<button type="button" class="clad-gallery__nav clad-gallery__nav--next" aria-label="<?php esc_attr_e( 'Next image', 'clean-addons-for-elementor' ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9 5l7 7-7 7"/></svg></button>
			<button type="button" class="clad-gallery__close" aria-label="<?php esc_attr_e( 'Close', 'clean-addons-for-elementor' ); ?>" autofocus><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
		</dialog>
	<?php endif; ?>
</div>
