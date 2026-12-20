<?php
/**
 * Counter markup (legacy).
 *
 * The final number is in the markup, formatted: it's what shows without the script, what screen
 * readers and search engines read, and what prints. The count plays in a second copy over it,
 * hidden from screen readers, in the same grid cell, so the cell is as wide as the wider of the two
 * from the start and nothing around the number moves while it counts. When the first value is
 * wider than the last (counting down from 1,000 to 5), a third copy of it holds the room.
 * The icon is decoration; an image keeps its alternative text.
 *
 * @package CleanAddons
 *
 * @var array{id: string, media: string, title_tag: string, separator: string, image_size: string, prefix: string, suffix: string, title: string, text: string, group: string, point: string, final: string, first: string, chars: int, from: string, to: string, decimals: int, duration: int, media_html: string} $view
 */

use CleanAddons\Modules\Counter\Widget;

defined( 'ABSPATH' ) || exit;

$clad_tag  = $view['title_tag'];
$clad_room = mb_strlen( $view['first'] ) > mb_strlen( $view['final'] );
?>
<div class="clad-counter clad-ui clad-counter--<?php echo esc_attr( $view['media'] ); ?>" id="<?php echo esc_attr( $view['id'] ); ?>">
	<?php if ( 'none' !== $view['media'] ) : ?>
		<div class="clad-counter__media clad-counter__media--<?php echo esc_attr( $view['media'] ); ?>"<?php echo 'icon' === $view['media'] ? ' aria-hidden="true"' : ''; ?>><?php echo wp_kses( $view['media_html'], Widget::media_kses() ); ?></div>
	<?php endif; ?>
	<div class="clad-counter__body">
		<?php
		// One line with nothing between the parts, so no space creeps in beside the number.
		$clad_data  = array(
			'from'     => $view['from'],
			'to'       => $view['to'],
			'decimals' => (string) $view['decimals'],
			'group'    => $view['group'],
			'point'    => $view['point'],
			'duration' => (string) $view['duration'],
		);
		$clad_line  = '' !== $view['prefix'] ? '<span class="clad-counter__affix clad-counter__prefix">' . esc_html( $view['prefix'] ) . '</span>' : '';
		$clad_line .= '<span class="clad-counter__value"';
		foreach ( $clad_data as $clad_key => $clad_value ) {
			$clad_line .= ' data-' . $clad_key . '="' . esc_attr( $clad_value ) . '"';
		}
		$clad_line .= '><span class="clad-counter__final">' . esc_html( $view['final'] ) . '</span>';
		$clad_line .= '<span class="clad-counter__count" aria-hidden="true">' . esc_html( $view['first'] ) . '</span>';
		$clad_line .= $clad_room ? '<span class="clad-counter__room" aria-hidden="true">' . esc_html( $view['first'] ) . '</span>' : '';
		$clad_line .= '</span>';
		$clad_line .= '' !== $view['suffix'] ? '<span class="clad-counter__affix clad-counter__suffix">' . esc_html( $view['suffix'] ) . '</span>' : '';
		?>
		<p class="clad-counter__number" style="--clad-counter-chars: <?php echo esc_attr( (string) $view['chars'] ); ?>"><?php echo $clad_line; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built above from escaped parts. ?></p>
		<?php if ( '' !== $view['title'] ) : ?>
			<<?php echo esc_attr( $clad_tag ); ?> class="clad-counter__title"><?php echo esc_html( $view['title'] ); ?></<?php echo esc_attr( $clad_tag ); ?>>
		<?php endif; ?>
		<?php if ( '' !== $view['text'] ) : ?>
			<div class="clad-counter__text"><?php echo wp_kses_post( wpautop( $view['text'] ) ); ?></div>
		<?php endif; ?>
	</div>
</div>
