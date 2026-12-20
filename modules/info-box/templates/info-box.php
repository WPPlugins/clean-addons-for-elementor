<?php
/**
 * Info Box markup (legacy).
 *
 * One link at most, so keyboards and screen readers meet it once: on the button, or on the title
 * when there's no button or the whole box is clickable. A whole-box link is the title's link
 * stretched over the card, so the link's name stays the title; the button then shows as a cue only.
 * A button names its title for screen readers (aria-describedby), so "Learn more" in several boxes
 * stays distinct. An icon is decoration; an image keeps its alternative text; a number is read.
 * With a heading tag, the text above and the title share an <hgroup>.
 *
 * @package CleanAddons
 *
 * @var array{id: string, media: string, title_tag: string, number: string, above: string, title: string, description: string, badge: string, url: string, external: bool, nofollow: bool, button: string, whole_box: bool, title_link: bool, media_html: string, button_icon: string} $view
 */

use CleanAddons\Design\Icons;
use CleanAddons\Modules\InfoBox\Widget;

defined( 'ABSPATH' ) || exit;

$clad_tag   = $view['title_tag'];
$clad_rel   = trim( ( $view['external'] ? 'noopener' : '' ) . ( $view['nofollow'] ? ' nofollow' : '' ) );
$clad_attrs = ' href="' . esc_url( $view['url'] ) . '"' . ( $view['external'] ? ' target="_blank"' : '' ) . ( '' !== $clad_rel ? ' rel="' . esc_attr( $clad_rel ) . '"' : '' );
$clad_group = '' !== $view['above'] && '' !== $view['title'] && in_array( $clad_tag, array( 'h2', 'h3', 'h4', 'h5', 'h6' ), true );
$clad_class = 'clad-ib clad-ui clad-ib--' . $view['media'] . ( $view['whole_box'] ? ' clad-ib--box' : '' ) . ( '' !== $view['url'] ? ' clad-ib--linked' : '' );
$clad_title = $view['title_link'] ? '<a class="clad-ib__link"' . $clad_attrs . '>' . esc_html( $view['title'] ) . '</a>' : esc_html( $view['title'] );
$clad_icon  = '' !== $view['button_icon'] ? '<span class="clad-ib__button-icon" aria-hidden="true">' . wp_kses( $view['button_icon'], Icons::kses() ) . '</span>' : '';
?>
<div class="<?php echo esc_attr( $clad_class ); ?>" id="<?php echo esc_attr( $view['id'] ); ?>">
	<?php if ( '' !== $view['badge'] ) : ?>
		<span class="clad-ib__badge"><?php echo esc_html( $view['badge'] ); ?></span>
	<?php endif; ?>
	<?php if ( 'number' === $view['media'] ) : ?>
		<div class="clad-ib__media clad-ib__media--number"><?php echo esc_html( $view['number'] ); ?></div>
	<?php elseif ( 'none' !== $view['media'] ) : ?>
		<div class="clad-ib__media clad-ib__media--<?php echo esc_attr( $view['media'] ); ?>"<?php echo 'icon' === $view['media'] ? ' aria-hidden="true"' : ''; ?>><?php echo wp_kses( $view['media_html'], Widget::media_kses() ); ?></div>
	<?php endif; ?>
	<div class="clad-ib__body">
		<?php if ( $clad_group ) : ?>
			<hgroup class="clad-ib__head">
		<?php endif; ?>
		<?php if ( '' !== $view['above'] ) : ?>
			<p class="clad-ib__above"><?php echo esc_html( $view['above'] ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $view['title'] ) : ?>
			<<?php echo esc_attr( $clad_tag ); ?> class="clad-ib__title" id="<?php echo esc_attr( $view['id'] ); ?>-title"><?php echo $clad_title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from escaped parts. ?></<?php echo esc_attr( $clad_tag ); ?>>
		<?php endif; ?>
		<?php if ( $clad_group ) : ?>
			</hgroup>
		<?php endif; ?>
		<?php if ( '' !== $view['description'] ) : ?>
			<div class="clad-ib__text"><?php echo wp_kses_post( wpautop( $view['description'] ) ); ?></div>
		<?php endif; ?>
		<?php if ( '' !== $view['button'] ) : ?>
			<div class="clad-ib__action">
			<?php if ( $view['title_link'] ) : ?>
				<span class="clad-ib__button" aria-hidden="true"><?php echo esc_html( $view['button'] ) . $clad_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the icon went through wp_kses() above. ?></span>
			<?php else : ?>
				<a class="clad-ib__button"<?php echo '' !== $view['title'] ? ' aria-describedby="' . esc_attr( $view['id'] ) . '-title"' : ''; ?><?php echo $clad_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from escaped parts. ?>><?php echo esc_html( $view['button'] ) . $clad_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the icon went through wp_kses() above. ?></a>
			<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</div>
