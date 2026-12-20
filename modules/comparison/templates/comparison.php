<?php
/**
 * Comparison table markup (legacy).
 *
 * A real table, whichever way it shows. The radio buttons before it choose the plan that shows when
 * the widget is set to one plan at a time: the stylesheet does the rest, so no script is needed.
 *
 * @package CleanAddons
 *
 * @var array{id: string, caption: string, focusable: bool, shown: int, plans: list<array{name: string, price: string, badge: string, highlight: bool, button: string, url: string, external: bool, nofollow: bool}>, groups: list<array{label: string, rows: list<array{label: string, cells: list<array{type: string, text: string, note: string, icon: string}>}>}>} $view
 */

use CleanAddons\Design\Icons;

defined( 'ABSPATH' ) || exit;

$clad_icons = Icons::kses();
$clad_says  = array(
	'check' => __( 'Included', 'clean-addons-for-elementor' ),
	'cross' => __( 'Not included', 'clean-addons-for-elementor' ),
	'dash'  => __( 'Not applicable', 'clean-addons-for-elementor' ),
);
?>
<div class="clad-comparison clad-ui" id="<?php echo esc_attr( $view['id'] ); ?>">
	<fieldset class="clad-comparison__switch">
		<legend class="clad-comparison__sr"><?php esc_html_e( 'Plan to show', 'clean-addons-for-elementor' ); ?></legend>
		<?php foreach ( $view['plans'] as $clad_i => $clad_plan ) : ?>
			<span class="clad-comparison__option">
				<input class="clad-comparison__choice" type="radio" name="<?php echo esc_attr( $view['id'] ); ?>-plan" id="<?php echo esc_attr( $view['id'] . '-plan-' . ( $clad_i + 1 ) ); ?>" data-plan="<?php echo esc_attr( (string) ( $clad_i + 1 ) ); ?>"<?php checked( $clad_i, $view['shown'] ); ?>>
				<label for="<?php echo esc_attr( $view['id'] . '-plan-' . ( $clad_i + 1 ) ); ?>"><?php echo esc_html( '' !== $clad_plan['name'] ? $clad_plan['name'] : (string) ( $clad_i + 1 ) ); ?></label>
			</span>
		<?php endforeach; ?>
	</fieldset>
	<div class="clad-comparison__scroll"<?php echo $view['focusable'] ? ' tabindex="0" role="group" aria-label="' . esc_attr( '' !== $view['caption'] ? $view['caption'] : __( 'Comparison', 'clean-addons-for-elementor' ) ) . '"' : ''; ?>>
		<table class="clad-comparison__table">
			<?php if ( '' !== $view['caption'] ) : ?>
				<caption class="clad-comparison__sr"><?php echo esc_html( $view['caption'] ); ?></caption>
			<?php endif; ?>
			<thead>
				<tr>
					<td class="clad-comparison__corner"></td>
					<?php foreach ( $view['plans'] as $clad_plan ) : ?>
						<th scope="col" class="clad-comparison__plan<?php echo $clad_plan['highlight'] ? ' is-highlighted' : ''; ?>">
							<?php if ( '' !== $clad_plan['badge'] ) : ?>
								<span class="clad-comparison__badge"><?php echo esc_html( $clad_plan['badge'] ); ?></span>
							<?php endif; ?>
							<span class="clad-comparison__name"><?php echo esc_html( $clad_plan['name'] ); ?></span>
							<?php if ( '' !== $clad_plan['price'] ) : ?>
								<span class="clad-comparison__price"><?php echo esc_html( $clad_plan['price'] ); ?></span>
							<?php endif; ?>
							<?php if ( '' !== $clad_plan['button'] && '' !== $clad_plan['url'] ) : ?>
								<?php
								$clad_rel = trim( ( $clad_plan['external'] ? 'noopener' : '' ) . ( $clad_plan['nofollow'] ? ' nofollow' : '' ) );
								?>
								<a class="clad-comparison__button" href="<?php echo esc_url( $clad_plan['url'] ); ?>"<?php echo $clad_plan['external'] ? ' target="_blank"' : ''; ?><?php echo '' !== $clad_rel ? ' rel="' . esc_attr( $clad_rel ) . '"' : ''; ?>><?php echo esc_html( $clad_plan['button'] ); ?></a>
							<?php endif; ?>
						</th>
					<?php endforeach; ?>
				</tr>
			</thead>
			<?php foreach ( $view['groups'] as $clad_group ) : ?>
				<tbody>
					<?php if ( '' !== $clad_group['label'] ) : ?>
						<tr class="clad-comparison__group">
							<th scope="rowgroup" colspan="<?php echo esc_attr( (string) ( count( $view['plans'] ) + 1 ) ); ?>"><?php echo esc_html( $clad_group['label'] ); ?></th>
						</tr>
					<?php endif; ?>
					<?php foreach ( $clad_group['rows'] as $clad_row ) : ?>
						<tr>
							<th scope="row" class="clad-comparison__feature"><?php echo esc_html( $clad_row['label'] ); ?></th>
							<?php foreach ( $clad_row['cells'] as $clad_i => $clad_cell ) : ?>
								<td class="clad-comparison__cell<?php echo $view['plans'][ $clad_i ]['highlight'] ? ' is-highlighted' : ''; ?>">
									<?php if ( 'text' === $clad_cell['type'] ) : ?>
										<span class="clad-comparison__text"><?php echo esc_html( $clad_cell['text'] ); ?></span>
									<?php elseif ( '' !== $clad_cell['type'] ) : ?>
										<span class="clad-comparison__mark clad-comparison__mark--<?php echo esc_attr( $clad_cell['type'] ); ?>"><?php echo wp_kses( $clad_cell['icon'], $clad_icons ); ?></span>
										<span class="clad-comparison__sr"><?php echo esc_html( $clad_says[ $clad_cell['type'] ] ); ?></span>
									<?php endif; ?>
									<?php if ( '' !== $clad_cell['note'] ) : ?>
										<small class="clad-comparison__note"><?php echo esc_html( $clad_cell['note'] ); ?></small>
									<?php endif; ?>
								</td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			<?php endforeach; ?>
		</table>
	</div>
</div>
