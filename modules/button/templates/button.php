<?php
/**
 * Button markup (legacy).
 *
 * A link when there's a URL; without one, a span that looks the same, so keyboards and screen
 * readers don't meet a link that leads nowhere. The icon is decoration. A button with only an icon
 * is named by its "Name for screen readers". A link that opens a new tab says so to screen readers.
 *
 * @package CleanAddons
 *
 * @var array{icon_side: string, text: string, sub: string, label: string, url: string, external: bool, nofollow: bool, attrs: array<string, string>, button_id: string, icon: string} $view
 */

use CleanAddons\Design\Icons;

defined( 'ABSPATH' ) || exit;

$clad_linked = '' !== $view['url'];
$clad_attrs  = $view['attrs'];
if ( $clad_linked ) {
	$clad_attrs['href'] = $view['url'];
	if ( $view['external'] ) {
		$clad_attrs['target'] = '_blank';
	}
	$clad_rel = trim( ( $view['external'] ? 'noopener' : '' ) . ( $view['nofollow'] ? ' nofollow' : '' ) );
	if ( '' !== $clad_rel ) {
		$clad_attrs['rel'] = $clad_rel;
	}
	if ( '' === $view['text'] ) {
		$clad_attrs['aria-label'] = $view['label'];
	}
}
if ( '' !== $view['button_id'] ) {
	$clad_attrs['id'] = $view['button_id'];
}
$clad_attrs['class'] = 'clad-btn' . ( '' === $view['text'] ? ' clad-btn--icon-only' : '' ) . ( '' !== $view['icon'] ? ' clad-btn--icon-' . $view['icon_side'] : '' );
$clad_tag            = $clad_linked ? 'a' : 'span';
?>
<div class="clad-btn-wrap clad-ui">
	<<?php echo esc_attr( $clad_tag ); ?>
	<?php
	foreach ( $clad_attrs as $clad_name => $clad_value ) {
		echo ' ' . esc_attr( $clad_name ) . '="' . ( 'href' === $clad_name ? esc_url( $clad_value ) : esc_attr( $clad_value ) ) . '"';
	}
	?>
	>
		<?php if ( '' !== $view['icon'] ) : ?>
			<span class="clad-btn__icon" aria-hidden="true"><?php echo wp_kses( $view['icon'], Icons::kses() ); ?></span>
		<?php endif; ?>
		<?php if ( '' !== $view['text'] ) : ?>
			<span class="clad-btn__body">
				<span class="clad-btn__text"><?php echo esc_html( $view['text'] ); ?></span>
				<?php if ( '' !== $view['sub'] ) : ?>
					<span class="clad-btn__sub"><?php echo esc_html( $view['sub'] ); ?></span>
				<?php endif; ?>
			</span>
		<?php endif; ?>
		<?php if ( $clad_linked && $view['external'] && '' !== $view['text'] ) : ?>
			<span class="clad-btn__sr"><?php esc_html_e( '(opens in a new tab)', 'clean-addons-for-elementor' ); ?></span>
		<?php endif; ?>
	</<?php echo esc_attr( $clad_tag ); ?>>
</div>
