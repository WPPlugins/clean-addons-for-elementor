<?php
/**
 * Document viewer markup (legacy).
 *
 * The toolbar and the frame are printed here, so the script only fills them in and nothing moves
 * when the file arrives. The link to the file is for screen readers, and takes the viewer's place
 * when the viewer can't be shown.
 *
 * @package CleanAddons
 *
 * @var array{id: string, kind: string, embed: string, url: string, title: string, size: string, toolbar: string, layout: string, download: bool, print: bool, fullscreen: bool, search: bool, sidebar: bool, config: array<string, mixed>} $view
 */

use CleanAddons\Modules\Document\Widget;

defined( 'ABSPATH' ) || exit;

// Our own line icons, drawn in the text colour.
$clad_icons = array(
	'prev'       => 'M15 5l-7 7 7 7',
	'next'       => 'M9 5l7 7-7 7',
	'up'         => 'M5 15l7-7 7 7',
	'down'       => 'M5 9l7 7 7-7',
	'out'        => 'M5 12h14',
	'in'         => 'M5 12h14M12 5v14',
	'close'      => 'M6 6l12 12M18 6L6 18',
	'side'       => 'M4 5h16v14H4zM9 5v14',
	'search'     => 'M10.5 4a6.5 6.5 0 1 1 0 13 6.5 6.5 0 0 1 0-13zM15.5 15.5L20 20',
	'download'   => 'M12 4v11M7 10l5 5 5-5M5 20h14',
	'print'      => 'M7 9V4h10v5M7 17H5a1 1 0 0 1-1-1v-5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v5a1 1 0 0 1-1 1h-2M7 14h10v6H7z',
	'fullscreen' => 'M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5',
);
$clad_icon  = static function ( string $name ) use ( $clad_icons ): void {
	echo '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="' . esc_attr( $clad_icons[ $name ] ) . '"/></svg>';
};
// Previous, the page number and next: in the toolbar, and in a second toolbar below when asked.
$clad_pages = static function () use ( $clad_icon ): void {
	?>
	<div class="clad-document__group">
		<button type="button" class="clad-document__button clad-document__turn" data-act="prev" aria-label="<?php esc_attr_e( 'Previous page', 'clean-addons-for-elementor' ); ?>" disabled><?php $clad_icon( 'prev' ); ?></button>
		<label class="clad-document__pages">
			<span class="clad-document__sr"><?php esc_html_e( 'Page', 'clean-addons-for-elementor' ); ?></span>
			<input class="clad-document__number" type="text" inputmode="numeric" autocomplete="off" value="" size="3" disabled>
			<span class="clad-document__count"></span>
		</label>
		<button type="button" class="clad-document__button clad-document__turn" data-act="next" aria-label="<?php esc_attr_e( 'Next page', 'clean-addons-for-elementor' ); ?>" disabled><?php $clad_icon( 'next' ); ?></button>
	</div>
	<?php
};
$clad_link  = '' !== $view['size']
	/* translators: 1: name of the document, 2: file size. */
	? sprintf( __( 'Download the PDF: %1$s (%2$s)', 'clean-addons-for-elementor' ), $view['title'], $view['size'] )
	/* translators: %s: name of the document. */
	: sprintf( __( 'Download the PDF: %s', 'clean-addons-for-elementor' ), $view['title'] );
$clad_end = $view['search'] || $view['download'] || $view['print'] || $view['fullscreen'];

// Another document: the online viewer's frame, named for screen readers and loaded only near the
// screen, with a plain link under it. Its own class, so the PDF script leaves it alone.
if ( 'pdf' !== $view['kind'] ) :
	$clad_open = 'google' === $view['kind']
		/* translators: %s: name of the document. */
		? sprintf( __( 'Open the document: %s', 'clean-addons-for-elementor' ), $view['title'] )
		: ( '' !== $view['size']
			/* translators: 1: name of the document, 2: file size. */
			? sprintf( __( 'Download the file: %1$s (%2$s)', 'clean-addons-for-elementor' ), $view['title'], $view['size'] )
			/* translators: %s: name of the document. */
			: sprintf( __( 'Download the file: %s', 'clean-addons-for-elementor' ), $view['title'] ) );
	?>
<div class="clad-embed clad-ui" id="<?php echo esc_attr( $view['id'] ); ?>">
	<div class="clad-embed__body">
		<iframe class="clad-embed__frame" src="<?php echo esc_url( $view['embed'] ); ?>" title="<?php echo esc_attr( $view['title'] ); ?>" loading="lazy" allowfullscreen></iframe>
	</div>
	<p class="clad-embed__bar"><a href="<?php echo esc_url( $view['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $clad_open ); ?></a></p>
</div>
	<?php
	return;
endif;

?>
<div class="clad-document clad-ui clad-document--bar-<?php echo esc_attr( $view['toolbar'] ); ?> clad-document--<?php echo esc_attr( $view['layout'] ); ?>" id="<?php echo esc_attr( $view['id'] ); ?>" data-config="<?php echo esc_attr( (string) wp_json_encode( $view['config'] ) ); ?>">
	<?php if ( 'none' !== $view['toolbar'] ) : ?>
		<div class="clad-document__bar">
			<?php if ( $view['sidebar'] ) : ?>
				<div class="clad-document__group clad-document__group--side">
					<button type="button" class="clad-document__button" data-act="side" aria-label="<?php esc_attr_e( 'Pages and contents', 'clean-addons-for-elementor' ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $view['id'] ); ?>-side" disabled><?php $clad_icon( 'side' ); ?></button>
				</div>
			<?php endif; ?>
			<?php $clad_pages(); ?>
			<div class="clad-document__group clad-document__group--zoom">
				<button type="button" class="clad-document__button" data-act="out" aria-label="<?php esc_attr_e( 'Zoom out', 'clean-addons-for-elementor' ); ?>" disabled><?php $clad_icon( 'out' ); ?></button>
				<span class="clad-document__menu">
					<select class="clad-document__zoom" aria-label="<?php esc_attr_e( 'Zoom', 'clean-addons-for-elementor' ); ?>" disabled>
						<?php foreach ( Widget::zooms() as $clad_value => $clad_name ) : ?>
							<option value="<?php echo esc_attr( is_numeric( $clad_value ) ? (string) ( (int) $clad_value / 100 ) : $clad_value ); ?>"><?php echo esc_html( $clad_name ); ?></option>
						<?php endforeach; ?>
						<option value="" hidden></option>
					</select>
					<svg class="clad-document__chevron" viewBox="0 0 12 8" aria-hidden="true" focusable="false"><path d="M1.5 1.75 6 6.25l4.5-4.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
				</span>
				<button type="button" class="clad-document__button" data-act="in" aria-label="<?php esc_attr_e( 'Zoom in', 'clean-addons-for-elementor' ); ?>" disabled><?php $clad_icon( 'in' ); ?></button>
			</div>
			<?php if ( $clad_end ) : ?>
				<div class="clad-document__group clad-document__group--end">
					<?php if ( $view['search'] ) : ?>
						<button type="button" class="clad-document__button" data-act="search" aria-label="<?php esc_attr_e( 'Search', 'clean-addons-for-elementor' ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $view['id'] ); ?>-find" disabled><?php $clad_icon( 'search' ); ?></button>
					<?php endif; ?>
					<?php if ( $view['download'] ) : ?>
						<a class="clad-document__button" href="<?php echo esc_url( $view['url'] ); ?>" download aria-label="<?php esc_attr_e( 'Download', 'clean-addons-for-elementor' ); ?>"><?php $clad_icon( 'download' ); ?></a>
					<?php endif; ?>
					<?php if ( $view['print'] ) : ?>
						<button type="button" class="clad-document__button" data-act="print" aria-label="<?php esc_attr_e( 'Print', 'clean-addons-for-elementor' ); ?>"><?php $clad_icon( 'print' ); ?></button>
					<?php endif; ?>
					<?php if ( $view['fullscreen'] ) : ?>
						<button type="button" class="clad-document__button" data-act="fullscreen" aria-label="<?php esc_attr_e( 'Full screen', 'clean-addons-for-elementor' ); ?>" aria-pressed="false" hidden><?php $clad_icon( 'fullscreen' ); ?></button>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<?php if ( $view['search'] ) : ?>
		<div class="clad-document__find" id="<?php echo esc_attr( $view['id'] ); ?>-find" role="search" hidden>
			<input class="clad-document__query" type="search" autocomplete="off" aria-label="<?php esc_attr_e( 'Search the document', 'clean-addons-for-elementor' ); ?>">
			<span class="clad-document__found" role="status"></span>
			<button type="button" class="clad-document__button" data-act="up" aria-label="<?php esc_attr_e( 'Previous match', 'clean-addons-for-elementor' ); ?>"><?php $clad_icon( 'up' ); ?></button>
			<button type="button" class="clad-document__button" data-act="down" aria-label="<?php esc_attr_e( 'Next match', 'clean-addons-for-elementor' ); ?>"><?php $clad_icon( 'down' ); ?></button>
			<button type="button" class="clad-document__button" data-act="close" aria-label="<?php esc_attr_e( 'Close search', 'clean-addons-for-elementor' ); ?>"><?php $clad_icon( 'close' ); ?></button>
		</div>
	<?php endif; ?>
	<div class="clad-document__body">
		<?php if ( $view['sidebar'] ) : ?>
			<div class="clad-document__side" id="<?php echo esc_attr( $view['id'] ); ?>-side" role="navigation" aria-label="<?php esc_attr_e( 'Pages and contents', 'clean-addons-for-elementor' ); ?>" hidden>
				<div class="clad-document__tabs" hidden>
					<button type="button" class="clad-document__tab" data-tab="thumbs" aria-pressed="true"><?php esc_html_e( 'Pages', 'clean-addons-for-elementor' ); ?></button>
					<button type="button" class="clad-document__tab" data-tab="outline" aria-pressed="false"><?php esc_html_e( 'Contents', 'clean-addons-for-elementor' ); ?></button>
				</div>
				<ol class="clad-document__thumbs"></ol>
				<div class="clad-document__outline" hidden></div>
			</div>
		<?php endif; ?>
		<div class="clad-document__area" tabindex="0" role="group" aria-label="<?php echo esc_attr( $view['title'] ); ?>">
			<div class="clad-document__sheet"></div>
		</div>
	</div>
	<?php if ( 'both' === $view['toolbar'] ) : ?>
		<div class="clad-document__bar clad-document__bar--pages">
			<?php $clad_pages(); ?>
		</div>
	<?php endif; ?>
	<p class="clad-document__status clad-document__sr" aria-live="polite"></p>
	<p class="clad-document__fallback"><a href="<?php echo esc_url( $view['url'] ); ?>"><?php echo esc_html( $clad_link ); ?></a></p>
</div>
