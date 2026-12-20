<?php
/**
 * Table of contents markup (legacy).
 *
 * A `nav` landmark, hidden until the script has read the page's headings and built the lists
 * inside `.clad-toc__body`: without JavaScript there are no links to show. The settings travel as
 * data attributes. With the toggle, the title becomes a button that shows or hides the list.
 *
 * @package CleanAddons
 *
 * @var array{id: string, title: string, title_tag: string, collapsible: bool, initial: string, from: int, to: int, container: string, exclude_text: string, exclude_selector: string, min: int, hierarchy: bool, fold: bool, numbering: string, suffix: string, smooth: bool, update_url: bool, highlight: bool, sticky: bool, label: string, empty: string} $view
 */

defined( 'ABSPATH' ) || exit;

$clad_title    = '' !== $view['title'] ? $view['title'] : $view['label'];
$clad_has_head = '' !== $view['title'] || $view['collapsible'];
$clad_flag     = static function ( bool $on ): string {
	return $on ? '1' : '0';
};
?>
<nav class="<?php echo esc_attr( 'clad-toc clad-ui' . ( $view['sticky'] ? ' clad-toc--sticky' : '' ) . ( $view['fold'] ? ' clad-toc--fold' : '' ) ); ?>" id="<?php echo esc_attr( $view['id'] ); ?>"
	<?php if ( $clad_has_head ) : ?>
	aria-labelledby="<?php echo esc_attr( $view['id'] . '-title' ); ?>"
	<?php else : ?>
	aria-label="<?php echo esc_attr( $view['label'] ); ?>"
	<?php endif; ?>
	data-from="<?php echo esc_attr( (string) $view['from'] ); ?>" data-to="<?php echo esc_attr( (string) $view['to'] ); ?>" data-min="<?php echo esc_attr( (string) $view['min'] ); ?>" data-container="<?php echo esc_attr( $view['container'] ); ?>" data-exclude="<?php echo esc_attr( $view['exclude_text'] ); ?>" data-exclude-selector="<?php echo esc_attr( $view['exclude_selector'] ); ?>" data-hierarchy="<?php echo esc_attr( $clad_flag( $view['hierarchy'] ) ); ?>" data-numbering="<?php echo esc_attr( $view['numbering'] ); ?>" data-suffix="<?php echo esc_attr( $view['suffix'] ); ?>" data-smooth="<?php echo esc_attr( $clad_flag( $view['smooth'] ) ); ?>" data-url="<?php echo esc_attr( $clad_flag( $view['update_url'] ) ); ?>" data-highlight="<?php echo esc_attr( $clad_flag( $view['highlight'] ) ); ?>" data-initial="<?php echo esc_attr( $view['collapsible'] ? $view['initial'] : 'open' ); ?>" data-empty="<?php echo esc_attr( $view['empty'] ); ?>" hidden>
	<?php if ( $clad_has_head ) : ?>
		<<?php echo esc_attr( $view['title_tag'] ); ?> class="clad-toc__title" id="<?php echo esc_attr( $view['id'] . '-title' ); ?>">
		<?php if ( $view['collapsible'] ) : ?>
			<button class="clad-toc__toggle" type="button" aria-expanded="true" aria-controls="<?php echo esc_attr( $view['id'] . '-body' ); ?>"><span><?php echo esc_html( $clad_title ); ?></span><svg class="clad-toc__chevron" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
		<?php else : ?>
			<?php echo esc_html( $clad_title ); ?>
		<?php endif; ?>
		</<?php echo esc_attr( $view['title_tag'] ); ?>>
	<?php endif; ?>
	<div class="clad-toc__body" id="<?php echo esc_attr( $view['id'] . '-body' ); ?>"></div>
</nav>
