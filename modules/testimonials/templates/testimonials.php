<?php
/**
 * Testimonials markup (legacy).
 *
 * Each card is a <figure>: the quote in a <blockquote>, the person in its <figcaption>. In a grid
 * the cards are a list. In a carousel they're slides in a region, as the WAI carousel pattern has
 * it; every card stays in the page, so screen readers and the browser's find reach them all. The
 * arrows and the dots are hidden until the script runs, so they never show without something
 * behind them. The stars are drawn by CSS and hidden from screen readers, who
 * hear the rating as text.
 *
 * @package CleanAddons
 *
 * @var array{id: string, layout: string, photo_position: string, quote_mark: bool, arrows: bool, dots: bool, items: list<array{key: string, title: string, quote: string, name: string, role: string, rating: ?float, url: string, external: bool, nofollow: bool, photo_html: string}>} $view
 */

use CleanAddons\Modules\Testimonials\Widget;

defined( 'ABSPATH' ) || exit;

$clad_list     = $view['id'] . '-list';
$clad_carousel = 'carousel' === $view['layout'];
$clad_total    = count( $view['items'] );
$clad_tag      = $clad_carousel ? 'div' : 'ul';
$clad_kses     = Widget::photo_kses();
$clad_top      = 'top' === $view['photo_position'];
?>
<div class="clad-tst clad-ui clad-tst--<?php echo esc_attr( $view['layout'] ); ?> clad-tst--photo-<?php echo esc_attr( $view['photo_position'] ); ?>" id="<?php echo esc_attr( $view['id'] ); ?>"
<?php if ( $clad_carousel ) : ?>
	role="region" aria-roledescription="<?php esc_attr_e( 'carousel', 'clean-addons-for-elementor' ); ?>" aria-label="<?php esc_attr_e( 'Testimonials', 'clean-addons-for-elementor' ); ?>"
<?php endif; ?>
>
	<?php if ( $view['arrows'] ) : ?>
		<div class="clad-tst__nav" hidden>
			<button class="clad-tst__button clad-tst__arrow clad-tst__arrow--prev" type="button" aria-controls="<?php echo esc_attr( $clad_list ); ?>" aria-label="<?php esc_attr_e( 'Previous testimonial', 'clean-addons-for-elementor' ); ?>">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
			</button>
			<button class="clad-tst__button clad-tst__arrow clad-tst__arrow--next" type="button" aria-controls="<?php echo esc_attr( $clad_list ); ?>" aria-label="<?php esc_attr_e( 'Next testimonial', 'clean-addons-for-elementor' ); ?>">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
			</button>
		</div>
	<?php endif; ?>
	<<?php echo esc_attr( $clad_tag ); ?> class="clad-tst__items" id="<?php echo esc_attr( $clad_list ); ?>"<?php echo $clad_carousel ? '' : ' role="list" aria-label="' . esc_attr__( 'Testimonials', 'clean-addons-for-elementor' ) . '"'; ?>>
		<?php foreach ( $view['items'] as $clad_n => $clad_item ) : ?>
			<?php
			$clad_class = 'clad-tst__item' . ( '' !== $clad_item['key'] ? ' elementor-repeater-item-' . $clad_item['key'] : '' );
			$clad_photo = '' !== $clad_item['photo_html'] ? '<span class="clad-tst__photo">' . wp_kses( $clad_item['photo_html'], $clad_kses ) . '</span>' : '';
			?>
			<?php if ( $clad_carousel ) : ?>
				<?php /* translators: 1: the card's number, 2: how many there are. */ ?>
				<div class="<?php echo esc_attr( $clad_class ); ?>" role="group" aria-roledescription="<?php esc_attr_e( 'slide', 'clean-addons-for-elementor' ); ?>" aria-label="<?php echo esc_attr( sprintf( __( '%1$d of %2$d', 'clean-addons-for-elementor' ), $clad_n + 1, $clad_total ) ); ?>">
			<?php else : ?>
				<li class="<?php echo esc_attr( $clad_class ); ?>">
			<?php endif; ?>
				<figure class="clad-tst__card">
					<div class="clad-tst__body">
					<?php if ( $clad_top ) : ?>
						<?php echo $clad_photo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built above from wp_kses() output. ?>
					<?php endif; ?>
					<?php if ( $view['quote_mark'] ) : ?>
						<svg class="clad-tst__mark" viewBox="0 0 32 24" aria-hidden="true"><path d="M0 24V14.4C0 6.6 4.2 1.8 12.6 0l1.3 3.4C9.5 4.8 7.3 7.4 7 11h6v13H0zm18 0V14.4C18 6.6 22.2 1.8 30.6 0l1.3 3.4c-4.4 1.4-6.6 4-6.9 7.6h6v13H18z" fill="currentColor"/></svg>
					<?php endif; ?>
					<?php if ( null !== $clad_item['rating'] ) : ?>
						<p class="clad-tst__rating">
							<span class="clad-tst__stars" style="--clad-tst-rating: <?php echo esc_attr( (string) ( $clad_item['rating'] * 20 ) ); ?>%" aria-hidden="true"></span>
							<span class="clad-tst__sr"><?php echo esc_html( Widget::rating_text( $clad_item['rating'] ) ); ?></span>
						</p>
					<?php endif; ?>
					<?php if ( '' !== $clad_item['title'] ) : ?>
						<p class="clad-tst__title"><?php echo esc_html( $clad_item['title'] ); ?></p>
					<?php endif; ?>
					<blockquote class="clad-tst__quote">
						<?php
						echo wp_kses(
							wpautop( esc_html( $clad_item['quote'] ) ),
							array(
								'p'  => array(),
								'br' => array(),
							)
						);
						?>
					</blockquote>
					</div>
					<?php if ( '' !== $clad_item['name'] || '' !== $clad_item['role'] || ( ! $clad_top && '' !== $clad_photo ) ) : ?>
						<figcaption class="clad-tst__author"><span class="clad-tst__person">
							<?php if ( ! $clad_top ) : ?>
								<?php echo $clad_photo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built above from wp_kses() output. ?>
							<?php endif; ?>
							<span class="clad-tst__who">
								<?php if ( '' !== $clad_item['name'] ) : ?>
									<span class="clad-tst__name">
										<?php if ( '' !== $clad_item['url'] ) : ?>
											<?php $clad_rel = trim( ( $clad_item['external'] ? 'noopener' : '' ) . ( $clad_item['nofollow'] ? ' nofollow' : '' ) ); ?>
											<a href="<?php echo esc_url( $clad_item['url'] ); ?>"<?php echo $clad_item['external'] ? ' target="_blank"' : ''; ?><?php echo '' !== $clad_rel ? ' rel="' . esc_attr( $clad_rel ) . '"' : ''; ?>><?php echo esc_html( $clad_item['name'] ); ?>
											<?php
											if ( $clad_item['external'] ) :
												?>
												<span class="clad-tst__sr"> <?php esc_html_e( '(opens in a new tab)', 'clean-addons-for-elementor' ); ?></span><?php endif; ?></a>
										<?php else : ?>
											<?php echo esc_html( $clad_item['name'] ); ?>
										<?php endif; ?>
									</span>
								<?php endif; ?>
								<?php if ( '' !== $clad_item['role'] ) : ?>
									<span class="clad-tst__role"><?php echo esc_html( $clad_item['role'] ); ?></span>
								<?php endif; ?>
							</span>
						</span></figcaption>
					<?php endif; ?>
				</figure>
			<?php echo $clad_carousel ? '</div>' : '</li>'; ?>
		<?php endforeach; ?>
	</<?php echo esc_attr( $clad_tag ); ?>>
	<?php if ( $view['dots'] && $clad_total > 1 ) : ?>
		<div class="clad-tst__dots" hidden>
			<?php for ( $clad_i = 1; $clad_i <= $clad_total; $clad_i++ ) : ?>
				<?php /* translators: 1: the card's number, 2: how many there are. */ ?>
				<button class="clad-tst__dot" type="button" aria-controls="<?php echo esc_attr( $clad_list ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Show testimonial %1$d of %2$d', 'clean-addons-for-elementor' ), $clad_i, $clad_total ) ); ?>"></button>
			<?php endfor; ?>
		</div>
	<?php endif; ?>
</div>
