<?php
/**
 * Timeline markup (legacy).
 *
 * An ordered list. A number marker is read out; a dot or icon is decorative, since the list itself
 * gives the order. The arrows stay hidden until the script finds something to scroll.
 *
 * @package CleanAddons
 *
 * @var array{id: string, title_tag: string, image_size: string, reveal: string, items: list<array{key: string, number: string, label: string, sublabel: string, title: string, text: string, image: array{id: int, url: string}, marker: string, marker_html: string, url: string, external: bool, nofollow: bool}>} $view
 */

use CleanAddons\Modules\Timeline\Widget;

defined( 'ABSPATH' ) || exit;

$clad_kses = Widget::media_kses();
$clad_tag  = $view['title_tag'];
$clad_list = $view['id'] . '-items';
?>
<div class="clad-timeline clad-ui" id="<?php echo esc_attr( $view['id'] ); ?>"<?php echo '' !== $view['reveal'] ? ' data-reveal="' . esc_attr( $view['reveal'] ) . '"' : ''; ?>>
	<div class="clad-timeline__nav" hidden>
		<button class="clad-timeline__arrow clad-timeline__arrow--prev" type="button" aria-controls="<?php echo esc_attr( $clad_list ); ?>" aria-label="<?php esc_attr_e( 'Previous items', 'clean-addons-for-elementor' ); ?>">
			<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
		</button>
		<button class="clad-timeline__arrow clad-timeline__arrow--next" type="button" aria-controls="<?php echo esc_attr( $clad_list ); ?>" aria-label="<?php esc_attr_e( 'Next items', 'clean-addons-for-elementor' ); ?>">
			<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
		</button>
	</div>
	<ol class="clad-timeline__items" id="<?php echo esc_attr( $clad_list ); ?>" role="list" aria-label="<?php esc_attr_e( 'Timeline', 'clean-addons-for-elementor' ); ?>">
		<?php foreach ( $view['items'] as $clad_item ) : ?>
			<li class="clad-timeline__item<?php echo '' !== $clad_item['key'] ? ' elementor-repeater-item-' . esc_attr( $clad_item['key'] ) : ''; ?>">
				<?php if ( 'number' === $clad_item['marker'] ) : ?>
					<span class="clad-timeline__marker clad-timeline__marker--number"><?php echo esc_html( $clad_item['number'] ); ?></span>
				<?php else : ?>
					<span class="clad-timeline__marker clad-timeline__marker--<?php echo esc_attr( $clad_item['marker'] ); ?>" aria-hidden="true"><?php echo wp_kses( $clad_item['marker_html'], $clad_kses ); ?></span>
				<?php endif; ?>
				<?php if ( '' !== $clad_item['label'] || '' !== $clad_item['sublabel'] ) : ?>
					<p class="clad-timeline__label">
						<?php echo '' !== $clad_item['label'] ? '<span class="clad-timeline__tag">' . esc_html( $clad_item['label'] ) . '</span>' : ''; ?>
						<?php if ( '' !== $clad_item['sublabel'] ) : ?>
							<span class="clad-timeline__sublabel"><?php echo esc_html( $clad_item['sublabel'] ); ?></span>
						<?php endif; ?>
					</p>
				<?php endif; ?>
				<?php
				$clad_image = $clad_item['image']['id'] > 0 ? wp_get_attachment_image( $clad_item['image']['id'], $view['image_size'], false, array( 'class' => 'clad-timeline__image' ) ) : '';
				if ( '' === $clad_image && '' !== $clad_item['image']['url'] ) {
					$clad_image = '<img class="clad-timeline__image" src="' . esc_url( $clad_item['image']['url'] ) . '" alt="" loading="lazy" decoding="async">';
				}
				?>
				<?php if ( '' !== $clad_image || '' !== $clad_item['title'] || '' !== $clad_item['text'] ) : ?>
					<div class="clad-timeline__card">
						<?php echo wp_kses( $clad_image, $clad_kses ); ?>
						<?php if ( '' !== $clad_item['title'] ) : ?>
							<<?php echo esc_attr( $clad_tag ); ?> class="clad-timeline__title">
							<?php if ( '' !== $clad_item['url'] ) : ?>
								<?php
								$clad_rel = trim( ( $clad_item['external'] ? 'noopener' : '' ) . ( $clad_item['nofollow'] ? ' nofollow' : '' ) );
								?>
								<a href="<?php echo esc_url( $clad_item['url'] ); ?>"<?php echo $clad_item['external'] ? ' target="_blank"' : ''; ?><?php echo '' !== $clad_rel ? ' rel="' . esc_attr( $clad_rel ) . '"' : ''; ?>><?php echo esc_html( $clad_item['title'] ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $clad_item['title'] ); ?>
							<?php endif; ?>
							</<?php echo esc_attr( $clad_tag ); ?>>
						<?php endif; ?>
						<?php if ( '' !== $clad_item['text'] ) : ?>
							<div class="clad-timeline__text"><?php echo wp_kses_post( $clad_item['text'] ); ?></div>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
</div>
