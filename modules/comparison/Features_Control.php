<?php
/**
 * The comparison's features control: a summary and an "Edit features" button in the panel.
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Comparison;

use CleanAddons\Assets;
use CleanAddons\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * A repeater row can't know how many plans there are, so the cells are edited in a small grid that
 * opens over the page (owner, 2026-11-06). Its code loads in Elementor's editor only.
 */
final class Features_Control extends \Elementor\Base_Data_Control {

	const TYPE = 'clad-comparison-features';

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
	 * @return array{rows: array<mixed>}
	 * @phpstan-ignore method.childReturnType (Elementor documents a string; its repeater returns an array)
	 */
	public function get_default_value() {
		return array( 'rows' => array() );
	}

	/**
	 * Loads the grid. Elementor calls this in its editor only.
	 *
	 * @return void
	 */
	public function enqueue() {
		$plugin = Plugin::instance();
		$module = $plugin ? $plugin->registry()->get( 'comparison' ) : null;
		if ( ! $module ) {
			return;
		}
		wp_enqueue_style( 'clad-comparison-editor', $module->url() . 'assets/comparison-editor.css', array(), Assets::version( $module, 'comparison-editor.css' ) );
		wp_enqueue_script( 'clad-comparison-editor', $module->url() . 'assets/comparison-editor.js', array( 'jquery', 'elementor-editor' ), Assets::version( $module, 'comparison-editor.js' ), true );
		wp_localize_script(
			'clad-comparison-editor',
			'cladComparisonEditor',
			array(
				'maxRows' => Data::MAX_ROWS,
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
		<div class="elementor-control-field clad-comparison-data">
			<div class="clad-comparison-data__summary"></div>
			<button type="button" class="elementor-button clad-comparison-data__edit"><?php esc_html_e( 'Edit features', 'clean-addons-for-elementor' ); ?></button>
		</div>
		<?php
	}

	/**
	 * What the grid says.
	 *
	 * @return array<string, string>
	 */
	private static function phrases(): array {
		return array(
			'title'      => __( 'Edit features', 'clean-addons-for-elementor' ),
			/* translators: %s: number of features. */
			'summary'    => __( 'Features: %s', 'clean-addons-for-elementor' ),
			'apply'      => __( 'Apply', 'clean-addons-for-elementor' ),
			'cancel'     => __( 'Cancel', 'clean-addons-for-elementor' ),
			'close'      => __( 'Close', 'clean-addons-for-elementor' ),
			'discard'    => __( 'Discard your changes to these features?', 'clean-addons-for-elementor' ),
			'addRow'     => __( 'Add feature', 'clean-addons-for-elementor' ),
			'addGroup'   => __( 'Add group heading', 'clean-addons-for-elementor' ),
			'delete'     => __( 'Delete row', 'clean-addons-for-elementor' ),
			'moveUp'     => __( 'Move up', 'clean-addons-for-elementor' ),
			'moveDown'   => __( 'Move down', 'clean-addons-for-elementor' ),
			'feature'    => __( 'Feature', 'clean-addons-for-elementor' ),
			'heading'    => __( 'Group heading', 'clean-addons-for-elementor' ),
			'untitled'   => __( 'Plan', 'clean-addons-for-elementor' ),
			'check'      => __( 'Included', 'clean-addons-for-elementor' ),
			'cross'      => __( 'Not included', 'clean-addons-for-elementor' ),
			'dash'       => __( 'Not applicable', 'clean-addons-for-elementor' ),
			'empty'      => __( 'Empty', 'clean-addons-for-elementor' ),
			/* translators: 1: the feature's name, 2: the plan's name. */
			'cellName'   => __( '%1$s, %2$s', 'clean-addons-for-elementor' ),
			'note'       => __( 'Note on the selected cell', 'clean-addons-for-elementor' ),
			'help'       => __( 'Click a cell or press Space to switch between a check, a cross and a dash. Type for text. Paste cells from a spreadsheet: yes and no become checks and crosses.', 'clean-addons-for-elementor' ),
			'noPlans'    => __( 'Add plans in the panel first: each one becomes a column here.', 'clean-addons-for-elementor' ),
			/* translators: %s: maximum number of rows. */
			'limit'      => __( 'A comparison holds up to %s rows.', 'clean-addons-for-elementor' ),
			/* translators: %s: number of plans. */
			'pastedWide' => __( 'Only the first %s columns were pasted: add plans in the panel for the rest.', 'clean-addons-for-elementor' ),
			/* translators: Words pasted from a spreadsheet that mean a check, separated by commas. */
			'yesWords'   => __( 'yes,y,true', 'clean-addons-for-elementor' ),
			/* translators: Words pasted from a spreadsheet that mean a cross, separated by commas. */
			'noWords'    => __( 'no,n,false', 'clean-addons-for-elementor' ),
		);
	}
}
