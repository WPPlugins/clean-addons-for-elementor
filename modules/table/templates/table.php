<?php
/**
 * Table markup (legacy).
 *
 * The whole table is here, so every row shows without JavaScript and in print. The search box and
 * the footer are hidden until the script has something to do with them.
 *
 * @package CleanAddons
 *
 * @var array<string, mixed> $view
 */

use CleanAddons\Design\Icons;
use CleanAddons\Modules\Table\Widget;

defined( 'ABSPATH' ) || exit;

$clad_icon_kses  = Icons::kses();
$clad_image_kses = Widget::image_kses();
$clad_columns    = $view['columns'];
$clad_image_size = $view['image_size'];
$clad_interacts  = $view['sorting'] || $view['search'] || $view['per_page'] || $view['count'];

// Classes a column gives its cells. The first column's cells have no line before them, so a line
// between columns never doubles the card's edge; by column, not by `:first-child`, so a row whose
// first cell is covered by a row span still gets its line.
$clad_column_class = array();
foreach ( $clad_columns as $clad_c => $clad_column ) {
	$clad_classes = 0 === $clad_c ? array( 'clad-table__first' ) : array();
	if ( in_array( $clad_column['align'], array( 'start', 'center', 'end' ), true ) ) {
		$clad_classes[] = 'clad-table__cell--' . $clad_column['align'];
	}
	foreach ( $clad_column['hide'] as $clad_device ) {
		$clad_classes[] = 'clad-table__hide-' . $clad_device;
	}
	$clad_column_class[ $clad_c ] = implode( ' ', $clad_classes );
}

// The body's cells in the highlighted columns (Column colour), by the column a cell starts in.
$clad_last      = count( $clad_columns ) - 1;
$clad_highlight = array();
foreach ( array_keys( $clad_columns ) as $clad_key ) {
	$clad_c                    = (int) $clad_key;
	$clad_highlight[ $clad_c ] = ( 'first' === $view['highlight'] && 0 === $clad_c )
		|| ( 'last' === $view['highlight'] && $clad_last === $clad_c )
		|| ( 'even' === $view['highlight'] && 1 === $clad_c % 2 )
		|| ( 'odd' === $view['highlight'] && 0 === $clad_c % 2 );
}

// Prints what's inside a cell.
$clad_print_cell = static function ( array $cell ) use ( $clad_icon_kses, $clad_image_kses, $clad_image_size ) {
	switch ( $cell['type'] ) {
		case 'rich':
			echo wp_kses_post( $cell['text'] );
			break;
		case 'link':
		case 'button':
			$text = '' !== $cell['text'] ? $cell['text'] : $cell['url'];
			if ( '' === $cell['url'] ) {
				echo esc_html( $text );
				break;
			}
			printf(
				'<a class="%1$s" href="%2$s"%3$s>%4$s</a>',
				'button' === $cell['type'] ? 'clad-table__button' : 'clad-table__link',
				esc_url( $cell['url'] ),
				$cell['new_tab'] ? ' target="_blank" rel="noopener"' : '',
				esc_html( $text )
			);
			break;
		case 'icon':
			$icon = Icons::html( $cell['icon'] );
			if ( '' !== $icon ) {
				echo '<span class="clad-table__icon">' . wp_kses( $icon, $clad_icon_kses ) . '</span>';
			}
			if ( '' !== $cell['text'] ) {
				// The icon is decorative: this says what it means.
				echo '<span class="clad-table__sr">' . esc_html( $cell['text'] ) . '</span>';
			}
			break;
		case 'image':
			$html = '';
			$alt  = '' !== $cell['alt'] ? $cell['alt'] : $cell['text'];
			if ( $cell['id'] > 0 ) {
				$attrs = array( 'class' => 'clad-table__image' );
				if ( '' !== $alt ) {
					$attrs['alt'] = $alt;
				}
				$html = wp_get_attachment_image( $cell['id'], $clad_image_size, false, $attrs );
			}
			if ( '' === $html && '' !== $cell['url'] ) {
				$html = '<img class="clad-table__image" src="' . esc_url( $cell['url'] ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async">';
			}
			echo wp_kses( $html, $clad_image_kses );
			break;
		default:
			echo false === strpos( $cell['text'], "\n" ) ? esc_html( $cell['text'] ) : nl2br( esc_html( $cell['text'] ) );
	}
};

// What a cell sorts and searches by, when it shows no text of its own.
$clad_cell_sort = static function ( array $cell ): string {
	return 'image' === $cell['type'] ? ( '' !== $cell['alt'] ? $cell['alt'] : $cell['text'] ) : '';
};

// Prints one row of the body or the footer.
$clad_print_row = static function ( array $row, bool $body = true ) use ( $view, $clad_column_class, $clad_highlight, $clad_print_cell, $clad_cell_sort ) {
	echo '<tr>';
	foreach ( $row as $c => $cell ) {
		if ( null === $cell ) {
			continue;
		}
		$tag   = $view['row_headers'] && 0 === $c ? 'th' : 'td';
		$class = trim(
			$clad_column_class[ $c ]
			. ( 'number' === $cell['type'] ? ' clad-table__cell--number' : '' )
			. ( $body && $clad_highlight[ $c ] ? ' clad-table__hl' : '' )
		);
		$sort  = $clad_cell_sort( $cell );
		printf(
			'<%1$s%2$s%3$s%4$s%5$s%6$s>',
			esc_html( $tag ),
			'th' === $tag ? ' scope="' . ( $cell['rowspan'] > 1 ? 'rowgroup' : 'row' ) . '"' : '',
			$cell['colspan'] > 1 ? ' colspan="' . (int) $cell['colspan'] . '"' : '',
			$cell['rowspan'] > 1 ? ' rowspan="' . (int) $cell['rowspan'] . '"' : '',
			'' !== $class ? ' class="' . esc_attr( $class ) . '"' : '',
			'' !== $sort ? ' data-sort="' . esc_attr( $sort ) . '"' : ''
		);
		$clad_print_cell( $cell );
		echo '</' . esc_html( $tag ) . '>';
	}
	echo '</tr>';
};
?>
<div
	class="clad-table clad-ui<?php echo $view['sticky'] ? ' clad-table--sticky' : ''; ?>"
	id="<?php echo esc_attr( $view['id'] ); ?>"
	<?php if ( $clad_interacts ) : ?>
		data-sorting="<?php echo $view['sorting'] ? '1' : '0'; ?>"
		data-search="<?php echo $view['search'] ? '1' : '0'; ?>"
		data-per-page="<?php echo (int) $view['per_page']; ?>"
		data-count="<?php echo $view['count'] ? '1' : '0'; ?>"
		<?php if ( $view['sorting'] && $view['sort_first'] >= 0 ) : ?>
			data-sort-first="<?php echo (int) $view['sort_first']; ?>"
			data-sort-order="<?php echo esc_attr( $view['sort_order'] ); ?>"
		<?php endif; ?>
		data-phrases="<?php echo esc_attr( (string) wp_json_encode( $view['phrases'] ) ); ?>"
	<?php endif; ?>
>
	<?php if ( $view['search'] || $view['page_sizes'] ) : ?>
		<div class="clad-table__tools" hidden>
			<?php if ( $view['page_sizes'] ) : ?>
				<div class="clad-table__sizes">
					<label class="clad-table__tool-text" for="<?php echo esc_attr( $view['id'] ); ?>-size"><?php esc_html_e( 'Rows per page', 'clean-addons-for-elementor' ); ?></label>
					<span class="clad-table__menu">
						<select class="clad-table__size clad-table__tool-text" id="<?php echo esc_attr( $view['id'] ); ?>-size">
							<?php foreach ( $view['page_sizes'] as $clad_size ) : ?>
								<option value="<?php echo (int) $clad_size; ?>"<?php selected( $clad_size, $view['per_page'] ); ?>><?php echo (int) $clad_size; ?></option>
							<?php endforeach; ?>
						</select>
						<?php
						// Our own arrow, inset like the search box's clear button: the browser's sits against the edge.
						?>
						<svg class="clad-table__chevron" viewBox="0 0 12 8" aria-hidden="true" focusable="false"><path d="M1.5 1.75 6 6.25l4.5-4.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</span>
				</div>
			<?php endif; ?>
			<?php if ( $view['search'] ) : ?>
				<div class="clad-table__find">
					<label class="clad-table__search-label clad-table__tool-text" for="<?php echo esc_attr( $view['id'] ); ?>-search"><?php esc_html_e( 'Search', 'clean-addons-for-elementor' ); ?></label>
					<input class="clad-table__search clad-table__tool-text" id="<?php echo esc_attr( $view['id'] ); ?>-search" type="search">
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<div class="clad-table__frame">
		<?php
		// A scrollable area must be reachable by keyboard. The script drops the tab stop when the table fits.
		?>
		<div class="clad-table__scroll" role="group" tabindex="0" aria-label="<?php echo esc_attr( '' !== $view['caption'] ? $view['caption'] : __( 'Table', 'clean-addons-for-elementor' ) ); ?>">
			<table class="clad-table__table">
				<?php if ( '' !== $view['caption'] ) : ?>
					<caption class="clad-table__caption clad-table__caption--<?php echo esc_attr( $view['caption_mode'] ); ?>"><?php echo esc_html( $view['caption'] ); ?></caption>
				<?php endif; ?>
				<?php
				$clad_widths = array_filter( array_column( $clad_columns, 'width' ) );
				if ( $clad_widths ) :
					?>
					<colgroup>
						<?php foreach ( $clad_columns as $clad_column ) : ?>
							<col<?php echo '' !== $clad_column['width'] ? ' style="width:' . esc_attr( $clad_column['width'] ) . '"' : ''; ?>>
						<?php endforeach; ?>
					</colgroup>
				<?php endif; ?>
				<?php if ( $view['head'] ) : ?>
					<thead>
						<tr>
							<?php
							foreach ( $view['head'] as $clad_c => $clad_cell ) :
								if ( null === $clad_cell ) {
									continue;
								}
								?>
								<th
									scope="<?php echo $clad_cell['colspan'] > 1 ? 'colgroup' : 'col'; ?>"
									<?php if ( $clad_cell['colspan'] > 1 ) : ?>
										colspan="<?php echo (int) $clad_cell['colspan']; ?>"
									<?php endif; ?>
									<?php if ( '' !== $clad_column_class[ $clad_c ] ) : ?>
										class="<?php echo esc_attr( $clad_column_class[ $clad_c ] ); ?>"
									<?php endif; ?>
									<?php if ( $view['sorting'] ) : ?>
										data-sort-type="<?php echo esc_attr( $clad_columns[ $clad_c ]['sort'] ); ?>"
									<?php endif; ?>
								><?php $clad_print_cell( $clad_cell ); ?></th>
							<?php endforeach; ?>
						</tr>
					</thead>
				<?php endif; ?>
				<tbody>
					<?php
					foreach ( $view['rows'] as $clad_row ) {
						$clad_print_row( $clad_row );
					}
					?>
				</tbody>
				<?php if ( $view['foot'] ) : ?>
					<tfoot>
						<?php $clad_print_row( $view['foot'], false ); ?>
					</tfoot>
				<?php endif; ?>
			</table>
		</div>
	</div>
	<?php if ( $clad_interacts ) : ?>
		<div class="clad-table__footer" hidden>
			<p class="clad-table__count clad-table__tool-text" role="status"></p>
			<div class="clad-table__pages clad-table__tool-text" role="group" hidden></div>
		</div>
		<?php if ( $view['sorting'] ) : ?>
			<p class="clad-table__announce clad-table__sr" role="status"></p>
		<?php endif; ?>
	<?php endif; ?>
</div>
