<?php
/**
 * The table's data control: a summary and an "Edit data" button in the panel.
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Table;

use CleanAddons\Assets;
use CleanAddons\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * A panel repeater slows down badly with size (decisions.md), so the rows are edited in a
 * spreadsheet-style editor that opens over the page (`assets/table-editor.js`). Its code loads in
 * Elementor's editor only.
 */
final class Data_Control extends \Elementor\Base_Data_Control {

	const TYPE = 'clad-table-data';

	/**
	 * Control type.
	 *
	 * @return string
	 */
	public function get_type() {
		return self::TYPE;
	}

	/**
	 * Empty until a widget gives its own default.
	 *
	 * @return array{columns: array<mixed>, head: array<mixed>, rows: array<mixed>}
	 * @phpstan-ignore method.childReturnType (Elementor documents a string; its repeater returns an array)
	 */
	public function get_default_value() {
		return array(
			'columns' => array(),
			'head'    => array(),
			'rows'    => array(),
		);
	}

	/**
	 * Loads the data editor. Elementor calls this in its editor only.
	 *
	 * @return void
	 */
	public function enqueue() {
		self::enqueue_editor();
	}

	/**
	 * Loads the data editor. The chart's control uses it too, also when the table module is off.
	 *
	 * @return void
	 */
	public static function enqueue_editor() {
		if ( wp_script_is( 'clad-table-editor', 'enqueued' ) ) {
			return;
		}
		$plugin = Plugin::instance();
		$module = $plugin ? $plugin->registry()->get( 'table' ) : null;
		if ( ! $module ) {
			return;
		}
		wp_enqueue_style( 'clad-table-editor', $module->url() . 'assets/table-editor.css', array(), Assets::version( $module, 'table-editor.css' ) );
		wp_enqueue_script( 'clad-table-editor', $module->url() . 'assets/table-editor.js', array( 'jquery', 'elementor-editor' ), Assets::version( $module, 'table-editor.js' ), true );
		wp_localize_script(
			'clad-table-editor',
			'cladTableEditor',
			array(
				'rest'    => rest_url( 'clad/v1/table/import' ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'maxRows' => Data::MAX_ROWS,
				'maxCols' => Data::MAX_COLUMNS,
				'maxSize' => Import::MAX_BYTES,
				'i18n'    => self::phrases(),
			)
		);
	}

	/**
	 * The panel's part.
	 *
	 * @return void
	 */
	public function content_template() {
		?>
		<div class="elementor-control-field clad-table-data">
			<div class="clad-table-data__summary"></div>
			<button type="button" class="elementor-button clad-table-data__edit"><?php esc_html_e( 'Edit data', 'clean-addons-for-elementor' ); ?></button>
		</div>
		<?php
	}

	/**
	 * What the data editor says.
	 *
	 * @return array<string, string|array<string, string>>
	 */
	private static function phrases(): array {
		return array(
			'title'         => __( 'Edit table data', 'clean-addons-for-elementor' ),
			/* translators: 1: number of columns, 2: number of rows. */
			'summary'       => __( 'Columns: %1$s · Rows: %2$s', 'clean-addons-for-elementor' ),
			'apply'         => __( 'Apply', 'clean-addons-for-elementor' ),
			'cancel'        => __( 'Cancel', 'clean-addons-for-elementor' ),
			'close'         => __( 'Close', 'clean-addons-for-elementor' ),
			'discard'       => __( 'Discard your changes to this table?', 'clean-addons-for-elementor' ),
			'import'        => __( 'Import', 'clean-addons-for-elementor' ),
			'exportCsv'     => __( 'Export CSV', 'clean-addons-for-elementor' ),
			'addRow'        => __( 'Add row', 'clean-addons-for-elementor' ),
			'addCol'        => __( 'Add column', 'clean-addons-for-elementor' ),
			'delRow'        => __( 'Delete row', 'clean-addons-for-elementor' ),
			'delCol'        => __( 'Delete column', 'clean-addons-for-elementor' ),
			'rowUp'         => __( 'Move row up', 'clean-addons-for-elementor' ),
			'rowDown'       => __( 'Move row down', 'clean-addons-for-elementor' ),
			'colLeft'       => __( 'Move column left', 'clean-addons-for-elementor' ),
			'colRight'      => __( 'Move column right', 'clean-addons-for-elementor' ),
			'merge'         => __( 'Merge cells', 'clean-addons-for-elementor' ),
			'split'         => __( 'Split cell', 'clean-addons-for-elementor' ),
			'hasSpans'      => __( 'Split the merged cells first: this row or column is part of one.', 'clean-addons-for-elementor' ),
			/* translators: 1: maximum rows, 2: maximum columns. */
			'limit'         => __( 'A table holds up to %1$s rows and %2$s columns.', 'clean-addons-for-elementor' ),
			'header'        => __( 'Header', 'clean-addons-for-elementor' ),
			/* translators: 1: row number, 2: column letter. */
			'cellName'      => __( 'Row %1$s, column %2$s', 'clean-addons-for-elementor' ),
			/* translators: %s: column letter. */
			'headName'      => __( 'Header, column %s', 'clean-addons-for-elementor' ),
			'cell'          => __( 'Selected cell', 'clean-addons-for-elementor' ),
			/* translators: %s: column letter. */
			'column'        => __( 'Column %s', 'clean-addons-for-elementor' ),
			'cellType'      => __( 'Cell type', 'clean-addons-for-elementor' ),
			'types'         => array(
				'text'   => __( 'Text', 'clean-addons-for-elementor' ),
				'rich'   => __( 'Rich text', 'clean-addons-for-elementor' ),
				'number' => __( 'Number', 'clean-addons-for-elementor' ),
				'icon'   => __( 'Icon', 'clean-addons-for-elementor' ),
				'image'  => __( 'Image', 'clean-addons-for-elementor' ),
				'button' => __( 'Button', 'clean-addons-for-elementor' ),
				'link'   => __( 'Link', 'clean-addons-for-elementor' ),
			),
			'text'          => __( 'Text', 'clean-addons-for-elementor' ),
			'html'          => __( 'Text and HTML', 'clean-addons-for-elementor' ),
			'bold'          => __( 'Bold', 'clean-addons-for-elementor' ),
			'italic'        => __( 'Italic', 'clean-addons-for-elementor' ),
			'addLink'       => __( 'Link', 'clean-addons-for-elementor' ),
			'linkAddress'   => __( 'Link address', 'clean-addons-for-elementor' ),
			'url'           => __( 'Address (URL)', 'clean-addons-for-elementor' ),
			'newTab'        => __( 'Open in a new tab', 'clean-addons-for-elementor' ),
			'iconPick'      => __( 'Choose icon', 'clean-addons-for-elementor' ),
			'iconText'      => __( 'What it means (for screen readers)', 'clean-addons-for-elementor' ),
			'imagePick'     => __( 'Choose image', 'clean-addons-for-elementor' ),
			'imageRemove'   => __( 'Remove image', 'clean-addons-for-elementor' ),
			'alt'           => __( 'Alternative text', 'clean-addons-for-elementor' ),
			'align'         => __( 'Alignment', 'clean-addons-for-elementor' ),
			'aligns'        => array(
				''       => __( 'As the table', 'clean-addons-for-elementor' ),
				'start'  => __( 'Start', 'clean-addons-for-elementor' ),
				'center' => __( 'Centre', 'clean-addons-for-elementor' ),
				'end'    => __( 'End', 'clean-addons-for-elementor' ),
			),
			'sort'          => __( 'Sort as', 'clean-addons-for-elementor' ),
			'sorts'         => array(
				'auto'     => __( 'Automatic', 'clean-addons-for-elementor' ),
				'text'     => __( 'Text', 'clean-addons-for-elementor' ),
				'number'   => __( 'Number', 'clean-addons-for-elementor' ),
				'date'     => __( 'Date (month first)', 'clean-addons-for-elementor' ),
				'date-dmy' => __( 'Date (day first)', 'clean-addons-for-elementor' ),
				'none'     => __( 'Not sortable', 'clean-addons-for-elementor' ),
			),
			'hide'          => __( 'Hide on', 'clean-addons-for-elementor' ),
			'devices'       => array(
				'desktop' => __( 'Desktop', 'clean-addons-for-elementor' ),
				'tablet'  => __( 'Tablet', 'clean-addons-for-elementor' ),
				'mobile'  => __( 'Phone', 'clean-addons-for-elementor' ),
			),
			'width'         => __( 'Width (such as 120px or 20%)', 'clean-addons-for-elementor' ),
			'importTitle'   => __( 'Import data', 'clean-addons-for-elementor' ),
			'importNote'    => __( 'The import replaces the rows in this editor. It keeps no link to the source.', 'clean-addons-for-elementor' ),
			'paste'         => __( 'Paste CSV, or cells from a spreadsheet', 'clean-addons-for-elementor' ),
			'readPaste'     => __( 'Read pasted data', 'clean-addons-for-elementor' ),
			'file'          => __( 'Excel, CSV or JSON file', 'clean-addons-for-elementor' ),
			'address'       => __( 'Address of a CSV or JSON file, or a Google Sheet published as CSV', 'clean-addons-for-elementor' ),
			'fetch'         => __( 'Fetch', 'clean-addons-for-elementor' ),
			'fetching'      => __( 'Fetching…', 'clean-addons-for-elementor' ),
			'firstHeader'   => __( 'The first row is the header', 'clean-addons-for-elementor' ),
			/* translators: 1: number of rows, 2: number of columns. */
			'found'         => __( 'Found %1$s rows and %2$s columns.', 'clean-addons-for-elementor' ),
			/* translators: 1: maximum rows, 2: maximum columns. */
			'truncated'     => __( 'Only the first %1$s rows and %2$s columns will be imported.', 'clean-addons-for-elementor' ),
			'useImport'     => __( 'Replace the table with this data', 'clean-addons-for-elementor' ),
			'back'          => __( 'Back to the table', 'clean-addons-for-elementor' ),
			'unreadable'    => __( 'No rows could be read from this.', 'clean-addons-for-elementor' ),
			'tooLarge'      => __( 'This file is larger than 2 MB.', 'clean-addons-for-elementor' ),
			'excelTooLarge' => __( 'This Excel file is larger than 10 MB.', 'clean-addons-for-elementor' ),
			'excelFailed'   => __( 'This Excel file could not be read. Saving it as CSV may help.', 'clean-addons-for-elementor' ),
			'oldExcel'      => __( 'This file has a password or uses the old .xls format. Save it as .xlsx or CSV first.', 'clean-addons-for-elementor' ),
			'reading'       => __( 'Reading…', 'clean-addons-for-elementor' ),
			'sheet'         => __( 'Sheet', 'clean-addons-for-elementor' ),
			'fetchFailed'   => __( 'The address could not be fetched.', 'clean-addons-for-elementor' ),
			'chart'         => array(
				'title'     => __( 'Edit chart data', 'clean-addons-for-elementor' ),
				'hint'      => __( 'The first column holds the labels. Each other column is a series, with its name in the header.', 'clean-addons-for-elementor' ),
				/* translators: 1: number of series, 2: number of labels. */
				'summary'   => __( 'Series: %1$s · Labels: %2$s', 'clean-addons-for-elementor' ),
				'discard'   => __( 'Discard your changes to this chart?', 'clean-addons-for-elementor' ),
				'useImport' => __( 'Replace the chart\'s data with this', 'clean-addons-for-elementor' ),
				'back'      => __( 'Back to the data', 'clean-addons-for-elementor' ),
			),
		);
	}
}
