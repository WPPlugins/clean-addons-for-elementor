<?php
/**
 * Specs list markup (legacy).
 *
 * A description list per group. Rows past "Show more" carry `--extra` classes and stay visible
 * until the script collapses them, so the full list shows without JavaScript and in print.
 *
 * @package CleanAddons
 *
 * @var array{id: string, layout: string, heading_tag: string, extra: int, more_text: string, less_text: string, groups: list<array{heading: string, extra: bool, rows: list<array{label: string, value: string, unit: string, note: string, mark: string, url: string, external: bool, nofollow: bool, icon: string, extra: bool}>}>} $view
 */

use CleanAddons\Design\Icons;

defined( 'ABSPATH' ) || exit;

$clad_icon_kses = Icons::kses();
$clad_marks     = array(
	'yes' => array( Icons::MARKS['check'], __( 'Yes', 'clean-addons-for-elementor' ) ),
	'no'  => array( Icons::MARKS['cross'], __( 'No', 'clean-addons-for-elementor' ) ),
);
// The row's link, opened around the value, or around the label when there is no value.
$clad_open = static function ( array $row ): string {
	$rel = trim( ( $row['external'] ? 'noopener' : '' ) . ( $row['nofollow'] ? ' nofollow' : '' ) );
	return '<a class="clad-specs__link" href="' . esc_url( $row['url'] ) . '"' . ( $row['external'] ? ' target="_blank"' : '' ) . ( '' !== $rel ? ' rel="' . esc_attr( $rel ) . '"' : '' ) . '>';
};
?>
<div class="clad-specs clad-ui clad-specs--<?php echo esc_attr( $view['layout'] ); ?>" id="<?php echo esc_attr( $view['id'] ); ?>">
	<?php foreach ( $view['groups'] as $clad_group ) : ?>
		<div class="clad-specs__group<?php echo $clad_group['extra'] ? ' clad-specs__group--extra' : ''; ?>">
			<?php if ( '' !== $clad_group['heading'] ) : ?>
				<<?php echo esc_attr( $view['heading_tag'] ); ?> class="clad-specs__heading"><?php echo esc_html( $clad_group['heading'] ); ?></<?php echo esc_attr( $view['heading_tag'] ); ?>>
			<?php endif; ?>
			<dl class="clad-specs__list">
				<?php foreach ( $clad_group['rows'] as $clad_row ) : ?>
					<?php
					$clad_link_label = '' !== $clad_row['url'] && '' === $clad_row['value'];
					$clad_link_value = '' !== $clad_row['url'] && '' !== $clad_row['value'];
					$clad_marked     = '' !== $clad_row['mark'] && '' !== $clad_row['value'];
					?>
					<div class="clad-specs__row<?php echo $clad_row['extra'] ? ' clad-specs__row--extra' : ''; ?>">
						<dt class="clad-specs__label">
							<?php if ( '' !== $clad_row['icon'] ) : ?>
								<span class="clad-specs__icon"><?php echo wp_kses( $clad_row['icon'], $clad_icon_kses ); ?></span>
							<?php endif; ?>
							<?php
							echo $clad_link_label ? $clad_open( $clad_row ) . esc_html( $clad_row['label'] ) . '</a>' : esc_html( $clad_row['label'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in $clad_open.
							?>
						</dt>
						<dd class="clad-specs__value<?php echo $clad_marked ? ' clad-specs__value--marked' : ''; ?>">
							<?php if ( '' !== $clad_row['mark'] ) : ?>
								<span class="clad-specs__mark clad-specs__mark--<?php echo esc_attr( $clad_row['mark'] ); ?>"><?php echo wp_kses( $clad_marks[ $clad_row['mark'] ][0], $clad_icon_kses ); ?></span>
								<?php if ( '' === $clad_row['value'] ) : ?>
									<span class="clad-specs__sr"><?php echo esc_html( $clad_marks[ $clad_row['mark'] ][1] ); ?></span>
								<?php endif; ?>
							<?php endif; ?>
							<?php
							// One line, so a link's underline doesn't run into the spaces around it. Next to a
							// mark, the text is wrapped so its lines hang beside the mark.
							echo $clad_marked ? '<span class="clad-specs__text">' : '';
							echo $clad_link_value ? $clad_open( $clad_row ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in $clad_open.
							echo esc_html( $clad_row['value'] );
							echo '' !== $clad_row['unit'] ? ' <span class="clad-specs__unit">' . esc_html( $clad_row['unit'] ) . '</span>' : '';
							echo $clad_link_value ? '</a>' : '';
							echo $clad_marked ? '</span>' : '';
							?>
							<?php if ( '' !== $clad_row['note'] ) : ?>
								<span class="clad-specs__note"><?php echo esc_html( $clad_row['note'] ); ?></span>
							<?php endif; ?>
						</dd>
					</div>
				<?php endforeach; ?>
			</dl>
		</div>
	<?php endforeach; ?>
	<?php if ( $view['extra'] > 0 ) : ?>
		<button type="button" class="clad-specs__more" aria-controls="<?php echo esc_attr( $view['id'] ); ?>" aria-expanded="true" data-more="<?php echo esc_attr( $view['more_text'] ); ?>" data-less="<?php echo esc_attr( $view['less_text'] ); ?>" hidden><?php echo esc_html( $view['less_text'] ); ?></button>
	<?php endif; ?>
</div>
