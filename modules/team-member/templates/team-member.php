<?php
/**
 * Team member markup (legacy).
 *
 * A list of people. Each card holds four parts, in rows its row of cards shares (subgrid): the
 * photo, the name and role, the text about them, the profile links. So every name, text and set of
 * links starts at the same height, whatever the length of the text above it; the role stays right
 * under its name, so it drops a line only under a name that wraps. The photo is
 * decorative (the name says who it is), and each profile link is named for screen readers with the
 * person and the site.
 *
 * @package CleanAddons
 *
 * @var array{id: string, photo_position: string, name_tag: string, contact_text: bool, people: list<array{key: string, name: string, role: string, bio: string, url: string, external: bool, nofollow: bool, links: list<array{href: string, icon: string, label: string, text: string, new_tab: bool}>, photo_html: string}>} $view
 */

use CleanAddons\Modules\TeamMember\Widget;

defined( 'ABSPATH' ) || exit;

$clad_photo_kses = Widget::photo_kses();
$clad_icon_kses  = Widget::icon_kses();
$clad_tag        = $view['name_tag'];
?>
<div class="clad-team clad-ui clad-team--photo-<?php echo esc_attr( $view['photo_position'] ); ?>" id="<?php echo esc_attr( $view['id'] ); ?>">
	<ul class="clad-team__items" role="list">
		<?php foreach ( $view['people'] as $clad_person ) : ?>
			<li class="clad-team__item<?php echo '' !== $clad_person['key'] ? ' elementor-repeater-item-' . esc_attr( $clad_person['key'] ) : ''; ?>">
				<div class="clad-team__card">
					<?php if ( '' !== $clad_person['photo_html'] ) : ?>
						<span class="clad-team__photo"><?php echo wp_kses( $clad_person['photo_html'], $clad_photo_kses ); ?></span>
					<?php endif; ?>
					<div class="clad-team__head">
						<<?php echo esc_attr( $clad_tag ); ?> class="clad-team__name">
							<?php if ( '' !== $clad_person['url'] ) : ?>
								<?php $clad_rel = trim( ( $clad_person['external'] ? 'noopener' : '' ) . ( $clad_person['nofollow'] ? ' nofollow' : '' ) ); ?>
								<a href="<?php echo esc_url( $clad_person['url'] ); ?>"<?php echo $clad_person['external'] ? ' target="_blank"' : ''; ?><?php echo '' !== $clad_rel ? ' rel="' . esc_attr( $clad_rel ) . '"' : ''; ?>><?php echo esc_html( $clad_person['name'] ); ?>
								<?php
								if ( $clad_person['external'] ) :
									?>
									<span class="clad-team__sr"> <?php esc_html_e( '(opens in a new tab)', 'clean-addons-for-elementor' ); ?></span><?php endif; ?></a>
							<?php else : ?>
								<?php echo esc_html( $clad_person['name'] ); ?>
							<?php endif; ?>
						</<?php echo esc_attr( $clad_tag ); ?>>
						<?php if ( '' !== $clad_person['role'] ) : ?>
							<p class="clad-team__role"><?php echo esc_html( $clad_person['role'] ); ?></p>
						<?php endif; ?>
					</div>
					<?php if ( '' !== $clad_person['bio'] ) : ?>
						<div class="clad-team__bio">
							<?php
							echo wp_kses(
								wpautop( esc_html( $clad_person['bio'] ) ),
								array(
									'p'  => array(),
									'br' => array(),
								)
							);
							?>
						</div>
					<?php endif; ?>
					<?php if ( array() !== $clad_person['links'] ) : ?>
						<ul class="clad-team__links" role="list">
							<?php foreach ( $clad_person['links'] as $clad_link ) : ?>
								<?php if ( $view['contact_text'] && '' !== $clad_link['text'] ) : ?>
									<li class="clad-team__contact"><a class="clad-team__text-link" href="<?php echo esc_url( $clad_link['href'], array( 'mailto', 'tel' ) ); ?>"><?php echo wp_kses( Widget::icon_html( $clad_link['icon'] ), $clad_icon_kses ); ?><span><?php echo esc_html( $clad_link['text'] ); ?></span></a></li>
									<?php continue; ?>
								<?php endif; ?>
								<li><a class="clad-team__link" href="<?php echo esc_url( $clad_link['href'], array( 'http', 'https', 'mailto', 'tel' ) ); ?>" aria-label="<?php echo esc_attr( $clad_link['label'] ); ?>"<?php echo $clad_link['new_tab'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo wp_kses( Widget::icon_html( $clad_link['icon'] ), $clad_icon_kses ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
