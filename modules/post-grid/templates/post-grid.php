<?php
/**
 * Post Grid markup (legacy).
 *
 * A list of posts. Each card holds its parts in six rows shared with the cards beside it
 * (subgrid): image, category, title, details, text, "Read more". A part a card hasn't got leaves
 * its row empty, so every title, text and "Read more" in a row starts at the same height.
 *
 * Each card is one link for the keyboard and screen readers, named by the post's title: the
 * title's link, or with the title hidden "Read more" (followed by the title for screen readers),
 * or else the image. With the whole card as the link, that link covers the card; otherwise the
 * image and "Read more" are links for the mouse too, left out of the keyboard's way.
 *
 * Numbered pages and "Load more" are links to the next page. A status line, for screen readers,
 * says what "Load more" added.
 *
 * @package CleanAddons
 *
 * @var array{id: string, key: string, link: string, title_tag: string, badge: string, image_position: string, pagination: string, show_image: bool, show_title: bool, show_excerpt: bool, show_more: bool, new_tab: bool, more_text: string, more_label: string, shown: string, pages_label: string, paged: int, pages: int, linked: bool, wait: bool, next: string, links: list<array{kind: string, page: int, url: string}>, posts: list<array{id: int, title: string, url: string, image: string, badge: string, meta: list<array{kind: string, text: string, datetime: string}>, excerpt: string}>} $view
 */

use CleanAddons\Modules\PostGrid\Widget;

defined( 'ABSPATH' ) || exit;

$clad_kses   = Widget::image_kses();
$clad_tag    = $view['title_tag'];
$clad_card   = 'card' === $view['link'];
$clad_main   = $view['show_title'] ? 'title' : ( $view['show_more'] ? 'more' : 'image' );
$clad_target = $view['new_tab'] ? ' target="_blank" rel="noopener"' : '';
$clad_tab    = $view['new_tab'] ? ' <span class="clad-posts__sr">' . esc_html__( '(opens in a new tab)', 'clean-addons-for-elementor' ) . '</span>' : '';
$clad_class  = 'clad-posts clad-ui clad-posts--image-' . ( $view['show_image'] ? $view['image_position'] : 'none' ) . ( $clad_card ? ' clad-posts--card' : '' );
?>
<div class="<?php echo esc_attr( $clad_class ); ?>" id="<?php echo esc_attr( $view['id'] ); ?>" data-page="<?php echo esc_attr( (string) $view['paged'] ); ?>" data-pages="<?php echo esc_attr( (string) $view['pages'] ); ?>">
	<ul class="clad-posts__items" role="list">
		<?php foreach ( $view['posts'] as $clad_post ) : ?>
			<?php
			$clad_title_id = $view['id'] . '-t' . $clad_post['id'];
			$clad_main_cls = 'clad-posts__link' . ( $clad_card ? ' clad-posts__link--card' : '' );
			?>
			<li class="clad-posts__item" data-post="<?php echo esc_attr( (string) $clad_post['id'] ); ?>">
				<article class="clad-posts__card"<?php echo $view['show_title'] ? ' aria-labelledby="' . esc_attr( $clad_title_id ) . '"' : ' aria-label="' . esc_attr( $clad_post['title'] ) . '"'; ?>>
					<?php if ( $view['show_image'] ) : ?>
						<div class="clad-posts__media<?php echo '' === $clad_post['image'] ? ' is-empty' : ''; ?>">
							<?php if ( 'image' === $clad_main ) : ?>
								<a class="<?php echo esc_attr( $clad_main_cls ); ?> clad-posts__frame" href="<?php echo esc_url( $clad_post['url'] ); ?>" aria-label="<?php echo esc_attr( $view['new_tab'] ? sprintf( /* translators: %s: the link's name. */ __( '%s (opens in a new tab)', 'clean-addons-for-elementor' ), $clad_post['title'] ) : $clad_post['title'] ); ?>"<?php echo $clad_target; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>><?php echo wp_kses( $clad_post['image'], $clad_kses ); ?></a>
							<?php elseif ( ! $clad_card ) : ?>
								<a class="clad-posts__frame" href="<?php echo esc_url( $clad_post['url'] ); ?>" tabindex="-1" aria-hidden="true"<?php echo $clad_target; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>><?php echo wp_kses( $clad_post['image'], $clad_kses ); ?></a>
							<?php else : ?>
								<span class="clad-posts__frame"><?php echo wp_kses( $clad_post['image'], $clad_kses ); ?></span>
							<?php endif; ?>
							<?php if ( 'over' === $view['badge'] && '' !== $clad_post['badge'] ) : ?>
								<span class="clad-posts__badge clad-posts__badge--over"><?php echo esc_html( $clad_post['badge'] ); ?></span>
							<?php endif; ?>
						</div>
					<?php endif; ?>
					<div class="clad-posts__body">
						<?php if ( 'above' === $view['badge'] && '' !== $clad_post['badge'] ) : ?>
							<p class="clad-posts__tax"><span class="clad-posts__badge"><?php echo esc_html( $clad_post['badge'] ); ?></span></p>
						<?php endif; ?>
						<?php if ( $view['show_title'] ) : ?>
							<<?php echo esc_attr( $clad_tag ); ?> class="clad-posts__title" id="<?php echo esc_attr( $clad_title_id ); ?>"><a class="<?php echo esc_attr( $clad_main_cls ); ?>" href="<?php echo esc_url( $clad_post['url'] ); ?>"<?php echo $clad_target; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>><?php echo esc_html( $clad_post['title'] ); ?><?php echo $clad_tab; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?></a></<?php echo esc_attr( $clad_tag ); ?>>
						<?php endif; ?>
						<?php if ( array() !== $clad_post['meta'] ) : ?>
							<p class="clad-posts__meta">
								<?php foreach ( $clad_post['meta'] as $clad_detail ) : ?>
									<?php if ( '' !== $clad_detail['datetime'] ) : ?>
										<time class="clad-posts__detail" datetime="<?php echo esc_attr( $clad_detail['datetime'] ); ?>"><?php echo esc_html( $clad_detail['text'] ); ?></time>
									<?php else : ?>
										<span class="clad-posts__detail"><?php echo esc_html( $clad_detail['text'] ); ?></span>
									<?php endif; ?>
								<?php endforeach; ?>
							</p>
						<?php endif; ?>
						<?php if ( '' !== $clad_post['excerpt'] ) : ?>
							<p class="clad-posts__excerpt"><?php echo esc_html( $clad_post['excerpt'] ); ?></p>
						<?php endif; ?>
						<?php if ( $view['show_more'] ) : ?>
							<p class="clad-posts__action">
								<?php if ( 'more' === $clad_main ) : ?>
									<a class="<?php echo esc_attr( $clad_main_cls ); ?> clad-posts__more" href="<?php echo esc_url( $clad_post['url'] ); ?>"<?php echo $clad_target; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>><?php echo esc_html( $view['more_text'] ); ?><span class="clad-posts__sr">: <?php echo esc_html( $clad_post['title'] ); ?></span><?php echo $clad_tab; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?></a>
								<?php elseif ( $clad_card ) : ?>
									<span class="clad-posts__more" aria-hidden="true"><?php echo esc_html( $view['more_text'] ); ?></span>
								<?php else : ?>
									<a class="clad-posts__more" href="<?php echo esc_url( $clad_post['url'] ); ?>" tabindex="-1" aria-hidden="true"<?php echo $clad_target; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>><?php echo esc_html( $view['more_text'] ); ?></a>
								<?php endif; ?>
							</p>
						<?php endif; ?>
					</div>
				</article>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php
	// With links: links to WordPress's own pages. Linkless: buttons whose pages the script fetches
	// from `data-href`, never a link, and hidden until it runs (decisions.md, 2026-11-17).
	$clad_wait = $view['wait'] ? ' hidden' : '';
	?>
	<?php if ( array() !== $view['links'] ) : ?>
		<nav class="clad-posts__pages" aria-label="<?php echo esc_attr( $view['pages_label'] ); ?>"<?php echo $clad_wait; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>>
			<ul class="clad-posts__numbers" role="list">
				<?php
				// "Page %s" around the visible number: the words are for screen readers, in the
				// language's own order.
				/* translators: %s: page number. */
				$clad_page_words = explode( '%s', __( 'Page %s', 'clean-addons-for-elementor' ), 2 ) + array( '', '' );
				foreach ( $view['links'] as $clad_link ) :
					$clad_number = ( '' !== $clad_page_words[0] ? '<span class="clad-posts__sr">' . esc_html( $clad_page_words[0] ) . '</span>' : '' )
						. esc_html( number_format_i18n( $clad_link['page'] ) )
						. ( '' !== $clad_page_words[1] ? '<span class="clad-posts__sr">' . esc_html( $clad_page_words[1] ) . '</span>' : '' );
					if ( 'prev' === $clad_link['kind'] ) {
						$clad_inner = '<span aria-hidden="true">‹</span><span class="clad-posts__sr">' . esc_html__( 'Previous page', 'clean-addons-for-elementor' ) . '</span>';
					} elseif ( 'next' === $clad_link['kind'] ) {
						$clad_inner = '<span class="clad-posts__sr">' . esc_html__( 'Next page', 'clean-addons-for-elementor' ) . '</span><span aria-hidden="true">›</span>';
					} else {
						$clad_inner = $clad_number;
					}
					$clad_class = 'clad-posts__page' . ( in_array( $clad_link['kind'], array( 'prev', 'next' ), true ) ? ' clad-posts__step' : '' ) . ( 'current' === $clad_link['kind'] ? ' is-current' : '' );
					?>
					<li>
						<?php if ( 'gap' === $clad_link['kind'] ) : ?>
							<span class="clad-posts__gap" aria-hidden="true">…</span>
						<?php elseif ( 'current' === $clad_link['kind'] && $view['linked'] ) : ?>
							<span class="<?php echo esc_attr( $clad_class ); ?>" aria-current="page"><?php echo $clad_inner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?></span>
						<?php elseif ( 'current' === $clad_link['kind'] ) : ?>
							<button type="button" class="<?php echo esc_attr( $clad_class ); ?>" aria-current="page" data-kind="current"><?php echo $clad_inner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?></button>
						<?php elseif ( $view['linked'] ) : ?>
							<a class="<?php echo esc_attr( $clad_class ); ?>" href="<?php echo esc_url( $clad_link['url'] ); ?>"<?php echo in_array( $clad_link['kind'], array( 'prev', 'next' ), true ) ? ' rel="' . esc_attr( $clad_link['kind'] ) . '"' : ''; ?>><?php echo $clad_inner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?></a>
						<?php else : ?>
							<button type="button" class="<?php echo esc_attr( $clad_class ); ?>" data-kind="<?php echo esc_attr( $clad_link['kind'] ); ?>" data-href="<?php echo esc_url( $clad_link['url'] ); ?>"><?php echo $clad_inner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?></button>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>
	<?php endif; ?>
	<?php if ( '' !== $view['next'] ) : ?>
		<p class="clad-posts__load-row"<?php echo $clad_wait; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>>
			<?php if ( $view['linked'] ) : ?>
				<a class="clad-posts__load" href="<?php echo esc_url( $view['next'] ); ?>"><?php echo esc_html( $view['more_label'] ); ?></a>
			<?php else : ?>
				<button type="button" class="clad-posts__load" data-href="<?php echo esc_url( $view['next'] ); ?>"><?php echo esc_html( $view['more_label'] ); ?></button>
			<?php endif; ?>
		</p>
	<?php endif; ?>
	<?php if ( 'numbers' === $view['pagination'] && array() !== $view['links'] && ! $view['linked'] ) : ?>
		<p class="clad-posts__status clad-posts__sr" role="status" data-at="<?php /* translators: 1: the page now shown, 2: how many pages there are. */ echo esc_attr( __( 'Page %1$s of %2$s.', 'clean-addons-for-elementor' ) ); ?>"></p>
	<?php elseif ( 'more' === $view['pagination'] ) : ?>
		<p class="clad-posts__status clad-posts__sr" role="status" data-shown="<?php echo esc_attr( $view['shown'] ); ?>" data-all="<?php esc_attr_e( 'That\'s all of them.', 'clean-addons-for-elementor' ); ?>"></p>
	<?php endif; ?>
</div>
