<?php
/**
 * Tabs markup (legacy).
 *
 * The tabs are links to their panels. Each panel is a native `<details>`, all in one `name` group,
 * so one is open at a time; its `<summary>` repeats the title, and shows only where the widget is
 * an accordion. With no script a tab still opens its panel (the browser opens the `<details>` that
 * holds a link's target), and `:has()` in the stylesheet marks the tab whose panel is open.
 * tabs.js adds the tab roles and the arrow keys, where the tabs show.
 *
 * The content is text filtered by wp_kses_post() and then passed through Elementor's text-editor
 * filters (shortcodes, embeds), or a saved template rendered by Elementor.
 *
 * @package CleanAddons
 *
 * @var array{id: string, position: string, align: string, icon_position: string, active: int, items: list<array{key: string, title: string, icon: string, anchor: string, panel: string, type: string, content: string, template: int, html: string}>} $view
 */

use CleanAddons\Design\Icons;

defined( 'ABSPATH' ) || exit;
?>
<div class="clad-tabs clad-ui clad-tabs--<?php echo esc_attr( $view['position'] ); ?> clad-tabs--align-<?php echo esc_attr( $view['align'] ); ?> clad-tabs--icon-<?php echo esc_attr( $view['icon_position'] ); ?>" id="<?php echo esc_attr( $view['id'] ); ?>">
	<div class="clad-tabs__list">
		<?php foreach ( $view['items'] as $clad_item ) : ?>
			<a class="clad-tabs__tab<?php echo '' !== $clad_item['key'] ? ' elementor-repeater-item-' . esc_attr( $clad_item['key'] ) : ''; ?>" id="<?php echo esc_attr( $clad_item['panel'] ); ?>-tab" href="#<?php echo esc_attr( $clad_item['panel'] ); ?>"<?php echo '' !== $clad_item['anchor'] ? ' data-link' : ''; ?>>
				<?php if ( '' !== $clad_item['icon'] ) : ?>
					<span class="clad-tabs__icon" aria-hidden="true"><?php echo wp_kses( $clad_item['icon'], Icons::kses() ); ?></span>
				<?php endif; ?>
				<span class="clad-tabs__label"><?php echo esc_html( $clad_item['title'] ); ?></span>
			</a>
		<?php endforeach; ?>
	</div>
	<div class="clad-tabs__panels">
		<?php foreach ( $view['items'] as $clad_i => $clad_item ) : ?>
			<details class="clad-tabs__item<?php echo '' !== $clad_item['key'] ? ' elementor-repeater-item-' . esc_attr( $clad_item['key'] ) : ''; ?>" name="<?php echo esc_attr( $view['id'] ); ?>"<?php echo $clad_i === $view['active'] ? ' open' : ''; ?>>
				<summary class="clad-tabs__toggle">
					<?php if ( '' !== $clad_item['icon'] ) : ?>
						<span class="clad-tabs__icon" aria-hidden="true"><?php echo wp_kses( $clad_item['icon'], Icons::kses() ); ?></span>
					<?php endif; ?>
					<span class="clad-tabs__label"><?php echo esc_html( $clad_item['title'] ); ?></span>
					<span class="clad-tabs__chevron" aria-hidden="true"></span>
				</summary>
				<div class="clad-tabs__panel" id="<?php echo esc_attr( $clad_item['panel'] ); ?>">
					<?php
					// Text: filtered by wp_kses_post() in view(), then Elementor's text-editor filters, whose
					// shortcodes and embeds come from the site's own plugins. A template: Elementor's own output.
					echo $clad_item['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					?>
				</div>
			</details>
		<?php endforeach; ?>
	</div>
</div>
