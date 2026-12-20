<?php
/**
 * Accordion and FAQ markup (legacy).
 *
 * Each item is a native `<details>`: its `<summary>` holds the title (a heading, so visitors can
 * jump between questions) and the icon, drawn by CSS and hidden from screen readers, who hear the
 * browser's own "expanded" or "collapsed". With one open at a time, the items share a `name`, the
 * browser's own grouping. The content is text filtered by wp_kses_post() and then passed through
 * Elementor's text-editor filters (shortcodes, embeds), or a saved template rendered by Elementor.
 *
 * @package CleanAddons
 *
 * @var array{id: string, title_tag: string, icon: string, icon_position: string, one_open: bool, search: string, schema: string, items: list<array{key: string, title: string, anchor: string, open: bool, type: string, content: string, template: int, html: string}>} $view
 */

defined( 'ABSPATH' ) || exit;

$clad_tag = $view['title_tag'];
?>
<div class="clad-acc clad-ui clad-acc--icon-<?php echo esc_attr( $view['icon'] ); ?> clad-acc--icon-<?php echo esc_attr( $view['icon_position'] ); ?>" id="<?php echo esc_attr( $view['id'] ); ?>">
	<?php if ( '' !== $view['search'] ) : ?>
		<?php
		// Shown by accordion.js, which does the searching: without it the box would do nothing.
		?>
		<div class="clad-acc__search" hidden
			<?php /* translators: 1: how many items match, 2: how many there are. */ ?>
			data-found="<?php echo esc_attr( __( '%1$s of %2$s match', 'clean-addons-for-elementor' ) ); ?>"
			data-none="<?php esc_attr_e( 'Nothing matches. Try other words.', 'clean-addons-for-elementor' ); ?>">
			<label class="clad-acc__search-box">
				<span class="clad-acc__sr"><?php echo esc_html( $view['search'] ); ?></span>
				<input class="clad-acc__search-input" type="search" autocomplete="off" placeholder="<?php echo esc_attr( $view['search'] ); ?>">
			</label>
			<p class="clad-acc__found" role="status"></p>
		</div>
	<?php endif; ?>
	<?php foreach ( $view['items'] as $clad_item ) : ?>
		<details class="clad-acc__item<?php echo '' !== $clad_item['key'] ? ' elementor-repeater-item-' . esc_attr( $clad_item['key'] ) : ''; ?>"<?php echo $view['one_open'] ? ' name="' . esc_attr( $view['id'] ) . '"' : ''; ?><?php echo '' !== $clad_item['anchor'] ? ' id="' . esc_attr( $clad_item['anchor'] ) . '"' : ''; ?><?php echo $clad_item['open'] ? ' open' : ''; ?>>
			<summary class="clad-acc__title">
				<<?php echo esc_attr( $clad_tag ); ?> class="clad-acc__heading"><?php echo esc_html( $clad_item['title'] ); ?></<?php echo esc_attr( $clad_tag ); ?>>
				<?php if ( 'none' !== $view['icon'] ) : ?>
					<span class="clad-acc__icon" aria-hidden="true"></span>
				<?php endif; ?>
			</summary>
			<div class="clad-acc__content">
				<?php
				// Text: filtered by wp_kses_post() in view(), then Elementor's text-editor filters, whose
				// shortcodes and embeds come from the site's own plugins. A template: Elementor's own output.
				echo $clad_item['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
			</div>
		</details>
	<?php endforeach; ?>
	<?php if ( '' !== $view['schema'] ) : ?>
		<script type="application/ld+json"><?php echo $view['schema']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode() with JSON_HEX_TAG: no "<" can close the element. ?></script>
	<?php endif; ?>
</div>
