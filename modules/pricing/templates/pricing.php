<?php
/**
 * Pricing table markup (legacy).
 *
 * A list of plans. With the billing switch, both prices are in the page and a radio button's state
 * chooses which shows: the stylesheet does the rest, so no script is needed.
 *
 * @package CleanAddons
 *
 * @var array{id: string, name_tag: string, billing: list<array{label: string, save: string}>, selected: int, feature_rows: int, has_images: bool, image_size: string, hover: string, plans: list<array{image: array{id: int, url: string}, note: string, name: string, description: string, badge: string, highlight: bool, periods: list<array{shows: int, price: string, before: string, after: string, period: string, original: string}>, features: list<array{text: string, included: bool}>, buttons: list<array{shows: int, text: string, url: string, external: bool, nofollow: bool}>}>, included_icon: string, excluded_icon: string} $view
 */

use CleanAddons\Design\Icons;
use CleanAddons\Modules\Pricing\Widget;

defined( 'ABSPATH' ) || exit;

$clad_icons = Icons::kses();
$clad_tag   = $view['name_tag'];
$clad_rows  = $view['feature_rows'] + ( $view['has_images'] ? 4 : 3 );
?>
<div class="clad-pricing clad-ui<?php echo '' !== $view['hover'] ? ' clad-pricing--' . esc_attr( $view['hover'] ) : ''; ?>" id="<?php echo esc_attr( $view['id'] ); ?>" style="--clad-pricing-feature-rows: <?php echo esc_attr( (string) $view['feature_rows'] ); ?>; --clad-pricing-rows: <?php echo esc_attr( (string) $clad_rows ); ?>;">
	<?php if ( array() !== $view['billing'] ) : ?>
		<fieldset class="clad-pricing__billing">
			<legend class="clad-pricing__sr"><?php esc_html_e( 'Billing period', 'clean-addons-for-elementor' ); ?></legend>
			<?php foreach ( $view['billing'] as $clad_i => $clad_option ) : ?>
				<span class="clad-pricing__option">
					<input class="clad-pricing__choice" type="radio" name="<?php echo esc_attr( $view['id'] ); ?>-period" id="<?php echo esc_attr( $view['id'] . '-period-' . ( $clad_i + 1 ) ); ?>" data-period="<?php echo esc_attr( (string) ( $clad_i + 1 ) ); ?>"<?php checked( $clad_i + 1, $view['selected'] ); ?>>
					<label for="<?php echo esc_attr( $view['id'] . '-period-' . ( $clad_i + 1 ) ); ?>">
						<?php echo esc_html( $clad_option['label'] ); ?>
						<?php if ( '' !== $clad_option['save'] ) : ?>
							<span class="clad-pricing__save"><?php echo esc_html( $clad_option['save'] ); ?></span>
						<?php endif; ?>
					</label>
				</span>
			<?php endforeach; ?>
		</fieldset>
	<?php endif; ?>
	<ul class="clad-pricing__plans" role="list">
		<?php foreach ( $view['plans'] as $clad_plan ) : ?>
			<li class="clad-pricing__plan<?php echo $clad_plan['highlight'] ? ' is-highlighted' : ''; ?>">
				<?php if ( $view['has_images'] ) : ?>
					<div class="clad-pricing__media">
						<?php
						$clad_image = $clad_plan['image']['id'] > 0 ? wp_get_attachment_image( $clad_plan['image']['id'], $view['image_size'], false, array( 'class' => 'clad-pricing__image' ) ) : '';
						if ( '' === $clad_image && '' !== $clad_plan['image']['url'] ) {
							$clad_image = '<img class="clad-pricing__image" src="' . esc_url( $clad_plan['image']['url'] ) . '" alt="" loading="lazy" decoding="async">';
						}
						echo wp_kses( $clad_image, Widget::image_kses() );
						?>
					</div>
				<?php endif; ?>
				<div class="clad-pricing__head">
					<?php if ( '' !== $clad_plan['badge'] ) : ?>
						<span class="clad-pricing__badge"><?php echo esc_html( $clad_plan['badge'] ); ?></span>
					<?php endif; ?>
					<?php if ( '' !== $clad_plan['name'] ) : ?>
						<<?php echo esc_attr( $clad_tag ); ?> class="clad-pricing__name"><?php echo esc_html( $clad_plan['name'] ); ?></<?php echo esc_attr( $clad_tag ); ?>>
					<?php endif; ?>
					<?php if ( '' !== $clad_plan['description'] ) : ?>
						<p class="clad-pricing__description"><?php echo esc_html( $clad_plan['description'] ); ?></p>
					<?php endif; ?>
				</div>
				<div class="clad-pricing__prices">
					<?php foreach ( $clad_plan['periods'] as $clad_period ) : ?>
						<p class="clad-pricing__price" data-shows="<?php echo esc_attr( (string) $clad_period['shows'] ); ?>">
							<?php if ( '' !== $clad_period['original'] ) : ?>
								<del class="clad-pricing__original"><span class="clad-pricing__sr"><?php esc_html_e( 'Original price:', 'clean-addons-for-elementor' ); ?> </span><?php echo esc_html( $clad_period['before'] . $clad_period['original'] . $clad_period['after'] ); ?></del>
							<?php endif; ?>
							<span class="clad-pricing__amount"><?php echo '' !== $clad_period['before'] ? '<span class="clad-pricing__unit">' . esc_html( $clad_period['before'] ) . '</span>' : ''; ?><?php echo esc_html( $clad_period['price'] ); ?><?php echo '' !== $clad_period['after'] ? '<span class="clad-pricing__unit">' . esc_html( $clad_period['after'] ) . '</span>' : ''; ?></span>
							<?php if ( '' !== $clad_period['period'] ) : ?>
								<span class="clad-pricing__period"><?php echo esc_html( $clad_period['period'] ); ?></span>
							<?php endif; ?>
						</p>
					<?php endforeach; ?>
				</div>
				<?php if ( array() !== $clad_plan['features'] ) : ?>
					<ul class="clad-pricing__features" role="list">
						<?php foreach ( $clad_plan['features'] as $clad_feature ) : ?>
							<li class="clad-pricing__feature<?php echo $clad_feature['included'] ? '' : ' is-excluded'; ?>">
								<span class="clad-pricing__mark"><?php echo wp_kses( $clad_feature['included'] ? $view['included_icon'] : $view['excluded_icon'], $clad_icons ); ?></span>
								<span>
									<span class="clad-pricing__sr"><?php echo esc_html( $clad_feature['included'] ? __( 'Included:', 'clean-addons-for-elementor' ) : __( 'Not included:', 'clean-addons-for-elementor' ) ); ?> </span>
									<?php echo esc_html( $clad_feature['text'] ); ?>
								</span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<div class="clad-pricing__action">
					<?php foreach ( $clad_plan['buttons'] as $clad_button ) : ?>
						<?php
						$clad_rel = trim( ( $clad_button['external'] ? 'noopener' : '' ) . ( $clad_button['nofollow'] ? ' nofollow' : '' ) );
						?>
						<a class="clad-pricing__button" href="<?php echo esc_url( $clad_button['url'] ); ?>"<?php echo $clad_button['shows'] ? ' data-shows="' . esc_attr( (string) $clad_button['shows'] ) . '"' : ''; ?><?php echo $clad_button['external'] ? ' target="_blank"' : ''; ?><?php echo '' !== $clad_rel ? ' rel="' . esc_attr( $clad_rel ) . '"' : ''; ?>><?php echo esc_html( $clad_button['text'] ); ?></a>
					<?php endforeach; ?>
					<?php if ( '' !== $clad_plan['note'] ) : ?>
						<p class="clad-pricing__note"><?php echo esc_html( $clad_plan['note'] ); ?></p>
					<?php endif; ?>
				</div>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
