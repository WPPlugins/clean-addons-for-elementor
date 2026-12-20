<?php
/**
 * Chart markup (legacy).
 *
 * The space is reserved in the stylesheet, so nothing moves when the script draws. The data table
 * comes from the same numbers, and takes over if the chart can't be drawn.
 *
 * @package CleanAddons
 *
 * @var array{id: string, config: array<string, mixed>, summary: string, legend: array{name: string, items: list<string>, first: bool, colours: int}, table: string, heading: string, labels: list<string>, series: list<array{name: string, cells: list<string>}>, skipped: int, extra: bool, hint: string} $view
 */

defined( 'ABSPATH' ) || exit;

?>
<figure class="clad-chart clad-ui" id="<?php echo esc_attr( $view['id'] ); ?>" data-config="<?php echo esc_attr( (string) wp_json_encode( $view['config'] ) ); ?>">
	<div class="clad-chart__plot clad-chart__plot--<?php echo esc_attr( $view['config']['legend'] ); ?>">
		<?php
		// Before the chart or after it, so reading order and tab order match what's on screen.
		ob_start();
		if ( array() !== $view['legend']['items'] ) :
			?>
			<ul class="clad-chart__legend" role="list" aria-label="<?php echo esc_attr( $view['legend']['name'] ); ?>">
				<?php foreach ( $view['legend']['items'] as $clad_i => $clad_name ) : ?>
					<?php $clad_n = (int) $clad_i % $view['legend']['colours'] + 1; ?>
					<li><button type="button" class="clad-chart__toggle" aria-pressed="true"><span class="clad-chart__swatch" style="--clad-chart-swatch: var(--clad-chart-c<?php echo (int) $clad_n; ?>, var(--clad-chart-default-<?php echo (int) $clad_n; ?>))"></span><?php echo esc_html( $clad_name ); ?></button></li>
				<?php endforeach; ?>
			</ul>
			<?php
		endif;
		$clad_legend = (string) ob_get_clean();
		if ( $view['legend']['first'] ) {
			echo $clad_legend; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above, as it was built.
		}
		?>
		<div class="clad-chart__box">
			<canvas class="clad-chart__canvas" role="img" aria-label="<?php echo esc_attr( $view['summary'] ); ?>"></canvas>
		</div>
		<?php
		if ( ! $view['legend']['first'] ) {
			echo $clad_legend; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above, as it was built.
		}
		?>
	</div>
	<?php if ( '' !== $view['table'] ) : ?>
		<div class="clad-chart__data clad-chart__data--<?php echo esc_attr( $view['table'] ); ?>"<?php echo 'visible' === $view['table'] ? ' tabindex="0" role="group" aria-label="' . esc_attr__( 'Chart data', 'clean-addons-for-elementor' ) . '"' : ''; ?>>
			<table class="clad-chart__table">
				<caption class="clad-chart__caption"><?php echo esc_html( $view['summary'] ); ?></caption>
				<thead>
					<tr>
						<?php if ( '' !== $view['heading'] ) : ?>
							<th scope="col"><?php echo esc_html( $view['heading'] ); ?></th>
						<?php else : ?>
							<td></td>
						<?php endif; ?>
						<?php foreach ( $view['series'] as $clad_series ) : ?>
							<th scope="col"><?php echo esc_html( $clad_series['name'] ); ?></th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $view['labels'] as $clad_row => $clad_label ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $clad_label ); ?></th>
							<?php foreach ( $view['series'] as $clad_series ) : ?>
								<td><?php echo esc_html( $clad_series['cells'][ $clad_row ] ); ?></td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
	<?php if ( '' !== $view['hint'] ) : ?>
		<p class="clad-empty"><?php echo esc_html( $view['hint'] ); ?></p>
	<?php endif; ?>
</figure>
