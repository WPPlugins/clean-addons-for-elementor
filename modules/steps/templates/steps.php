<?php
/**
 * Steps markup (legacy).
 *
 * An ordered list. A number marker is read out; an icon or image marker is decorative, since the
 * list itself gives the order. The title links when the step has a link. The highlighted step is
 * `aria-current="step"`, so it's announced as the current one.
 *
 * @package CleanAddons
 *
 * @var array{id: string, title_tag: string, start: int, steps: list<array{number: string, current: bool, label: string, title: string, text: string, marker: string, marker_html: string, url: string, external: bool, nofollow: bool}>} $view
 */

use CleanAddons\Modules\Steps\Widget;

defined( 'ABSPATH' ) || exit;

$clad_marker_kses = Widget::marker_kses();
$clad_tag         = $view['title_tag'];
?>
<ol class="clad-steps clad-ui" id="<?php echo esc_attr( $view['id'] ); ?>" role="list"<?php echo 1 !== $view['start'] ? ' start="' . esc_attr( (string) $view['start'] ) . '"' : ''; ?>>
	<?php foreach ( $view['steps'] as $clad_step ) : ?>
		<li class="clad-steps__step<?php echo $clad_step['current'] ? ' is-current' : ''; ?>"<?php echo $clad_step['current'] ? ' aria-current="step"' : ''; ?>>
			<?php if ( 'number' === $clad_step['marker'] ) : ?>
				<span class="clad-steps__marker clad-steps__marker--number"><?php echo esc_html( $clad_step['number'] ); ?></span>
			<?php else : ?>
				<span class="clad-steps__marker clad-steps__marker--<?php echo esc_attr( $clad_step['marker'] ); ?>" aria-hidden="true"><?php echo wp_kses( $clad_step['marker_html'], $clad_marker_kses ); ?></span>
			<?php endif; ?>
			<div class="clad-steps__body">
				<?php if ( '' !== $clad_step['label'] ) : ?>
					<span class="clad-steps__label"><?php echo esc_html( $clad_step['label'] ); ?></span>
				<?php endif; ?>
				<?php if ( '' !== $clad_step['title'] ) : ?>
					<<?php echo esc_attr( $clad_tag ); ?> class="clad-steps__title">
					<?php if ( '' !== $clad_step['url'] ) : ?>
						<?php
						$clad_rel = trim( ( $clad_step['external'] ? 'noopener' : '' ) . ( $clad_step['nofollow'] ? ' nofollow' : '' ) );
						?>
						<a href="<?php echo esc_url( $clad_step['url'] ); ?>"<?php echo $clad_step['external'] ? ' target="_blank"' : ''; ?><?php echo '' !== $clad_rel ? ' rel="' . esc_attr( $clad_rel ) . '"' : ''; ?>><?php echo esc_html( $clad_step['title'] ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $clad_step['title'] ); ?>
					<?php endif; ?>
					</<?php echo esc_attr( $clad_tag ); ?>>
				<?php endif; ?>
				<?php if ( '' !== $clad_step['text'] ) : ?>
					<div class="clad-steps__text"><?php echo wp_kses_post( $clad_step['text'] ); ?></div>
				<?php endif; ?>
			</div>
		</li>
	<?php endforeach; ?>
</ol>
