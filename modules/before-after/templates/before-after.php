<?php
/**
 * Before/after markup (legacy).
 *
 * The before image is the base layer; the after layer above it is clipped at the divider
 * (`--clad-ba-pos`), with each label inside its layer so it's revealed with its image. The range
 * input is hidden until the script runs: without JavaScript the comparison shows, still, at its
 * starting position. Labels are hidden from screen readers, which get the alt texts and the
 * range's own label instead.
 *
 * @package CleanAddons
 *
 * @var array{id: string, orientation: string, move: string, labels: string, label_position: string, ratio: string, start: int, range_label: string, valuetext: string, before: array{label: string, html: string}, after: array{label: string, html: string}} $view
 */

use CleanAddons\Modules\BeforeAfter\Widget;

defined( 'ABSPATH' ) || exit;

$clad_image_kses = Widget::image_kses();
$clad_classes    = 'clad-ba clad-ui clad-ba--' . $view['orientation'] . ' clad-ba--labels-' . $view['labels'] . ' clad-ba--label-' . $view['label_position'];
?>
<div class="<?php echo esc_attr( $clad_classes ); ?>" id="<?php echo esc_attr( $view['id'] ); ?>" data-move="<?php echo esc_attr( $view['move'] ); ?>" style="<?php echo esc_attr( '--clad-ba-ratio: ' . $view['ratio'] . '; --clad-ba-pos: ' . $view['start'] . '%;' ); ?>">
	<?php foreach ( array( 'before', 'after' ) as $clad_side ) : ?>
		<div class="clad-ba__layer clad-ba__layer--<?php echo esc_attr( $clad_side ); ?>">
			<?php echo wp_kses( $view[ $clad_side ]['html'], $clad_image_kses ); ?>
			<?php if ( 'none' !== $view['labels'] && '' !== $view[ $clad_side ]['label'] ) : ?>
				<span class="clad-ba__label" aria-hidden="true"><?php echo esc_html( $view[ $clad_side ]['label'] ); ?></span>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
	<input class="clad-ba__range" type="range" min="0" max="100" step="1" value="<?php echo esc_attr( (string) $view['start'] ); ?>" aria-label="<?php echo esc_attr( $view['range_label'] ); ?>" aria-valuetext="<?php echo esc_attr( str_replace( '%d', (string) $view['start'], str_replace( '%%', '%', $view['valuetext'] ) ) ); ?>" data-valuetext="<?php echo esc_attr( str_replace( '%%', '%', $view['valuetext'] ) ); ?>"<?php echo 'vertical' === $view['orientation'] ? ' aria-orientation="vertical"' : ''; ?> hidden>
	<span class="clad-ba__handle" aria-hidden="true"><span class="clad-ba__knob"><svg viewBox="0 0 24 24" width="24" height="24" focusable="false"><path d="M9 6l-6 6 6 6M15 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"/></svg></span></span>
</div>
