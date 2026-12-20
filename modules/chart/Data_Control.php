<?php
/**
 * The chart's data control: a summary and an "Edit data" button in the panel.
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Chart;

use CleanAddons\Modules\Table\Data_Control as Table_Control;

defined( 'ABSPATH' ) || exit;

/**
 * The numbers are edited in the table's spreadsheet window, in its plain mode (decisions.md). Its
 * code stays in the table module and loads from there in Elementor's editor only, also when the
 * table module is off.
 */
final class Data_Control extends \Elementor\Base_Data_Control {

	const TYPE = 'clad-chart-data';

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
		Table_Control::enqueue_editor();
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
}
