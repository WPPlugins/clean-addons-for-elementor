<?php
/**
 * Document viewer, legacy widget (docs/widgets/document.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Document;

use Elementor\Controls_Manager;
use CleanAddons\Design\Style_Controls;
use CleanAddons\Editor\Legacy\Widget as Base;

defined( 'ABSPATH' ) || exit;

/**
 * A PDF drawn page by page with PDF.js, which loads only when the viewer comes near the screen. A
 * plain link to the file is always in the markup: for screen readers, and in the viewer's place
 * when it can't be shown.
 *
 * Setting keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Widget extends Base {

	const MODULE_ID = 'document';

	/**
	 * The PDF.js version shipped in `assets/vendor/pdfjs/` (tests/vendors.php).
	 */
	const PDFJS = '6.5.438';

	/**
	 * Office files Microsoft's online viewer shows: extension => media type.
	 */
	const OFFICE = array(
		'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
		'doc'  => 'application/msword',
		'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
		'xls'  => 'application/vnd.ms-excel',
		'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
		'ppt'  => 'application/vnd.ms-powerpoint',
	);

	/**
	 * Starting zoom: value => translated name. PHP keeps the percentages as integer keys.
	 *
	 * @return array<int|string, string>
	 */
	public static function zooms(): array {
		$zooms = array(
			'width' => __( 'Fit width', 'clean-addons-for-elementor' ),
			'page'  => __( 'Fit page', 'clean-addons-for-elementor' ),
		);
		foreach ( self::steps() as $step ) {
			/* translators: %d: zoom level in percent. */
			$zooms[ (string) $step ] = sprintf( __( '%d%%', 'clean-addons-for-elementor' ), $step );
		}
		return $zooms;
	}

	/**
	 * The zoom levels the toolbar steps through, in percent.
	 *
	 * @return list<int>
	 */
	public static function steps(): array {
		return array( 50, 75, 100, 125, 150, 200, 300 );
	}

	/**
	 * Controls, in the design system's order (spec §3.7).
	 */
	protected function register_controls(): void {
		$this->content_controls();
		$this->viewer_controls();
		Style_Controls::design(
			$this,
			array(
				'soft'    => __( 'Soft', 'clean-addons-for-elementor' ),
				'outline' => __( 'Outline', 'clean-addons-for-elementor' ),
				'solid'   => __( 'Solid', 'clean-addons-for-elementor' ),
			)
		);
		$this->style_controls();
	}

	/**
	 * Content tab: the file.
	 */
	private function content_controls(): void {
		$this->start_controls_section(
			'section_document',
			array( 'label' => __( 'Document', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'kind',
			array(
				'label'       => __( 'Type', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'pdf',
				'options'     => array(
					'pdf'    => __( 'PDF', 'clean-addons-for-elementor' ),
					'office' => __( 'Word, Excel or PowerPoint', 'clean-addons-for-elementor' ),
					'google' => __( 'Google Docs, Sheets or Slides', 'clean-addons-for-elementor' ),
				),
				'description' => __( 'PDFs are drawn on your site. Other documents are shown by Microsoft\'s or Google\'s online viewer: the file must be public, and visitors\' browsers connect to that company.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'source',
			array(
				'label'     => __( 'Source', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'media',
				'options'   => array(
					'media' => __( 'Media library', 'clean-addons-for-elementor' ),
					'url'   => __( 'Address', 'clean-addons-for-elementor' ),
				),
				'condition' => array( 'kind!' => 'google' ),
			)
		);
		$this->add_control(
			'file',
			array(
				'label'      => __( 'PDF', 'clean-addons-for-elementor' ),
				'type'       => Controls_Manager::MEDIA,
				'media_type' => array( 'application/pdf' ),
				'dynamic'    => array( 'active' => true ),
				'condition'  => array(
					'kind!'  => array( 'office', 'google' ),
					'source' => 'media',
				),
			)
		);
		$this->add_control(
			'office_file',
			array(
				'label'      => __( 'File', 'clean-addons-for-elementor' ),
				'type'       => Controls_Manager::MEDIA,
				'media_type' => array_values( self::OFFICE ),
				'dynamic'    => array( 'active' => true ),
				'condition'  => array(
					'kind'   => 'office',
					'source' => 'media',
				),
			)
		);
		$this->add_control(
			'url',
			array(
				'label'       => __( 'Address of the file', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'options'     => false,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
				'description' => __( 'A PDF on another site shows only if that site allows it. The editor says so when it doesn\'t.', 'clean-addons-for-elementor' ),
				'condition'   => array(
					'kind!'  => 'google',
					'source' => 'url',
				),
			)
		);
		$this->add_control(
			'google_url',
			array(
				'label'       => __( 'Link to the document', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'options'     => false,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://docs.google.com/…',
				'description' => __( 'Its Share link, shared with anyone who has the link.', 'clean-addons-for-elementor' ),
				'condition'   => array( 'kind' => 'google' ),
			)
		);
		$this->add_control(
			'title',
			array(
				'label'       => __( 'Name', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'Read out by screen readers, and used in the link to the file. Empty uses the file\'s own title.', 'clean-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: how the viewer opens, and its buttons.
	 */
	private function viewer_controls(): void {
		$this->start_controls_section(
			'section_viewer',
			array( 'label' => __( 'Viewer', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'start_page',
			array(
				'label'     => __( 'Starting page', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'step'      => 1,
				'default'   => 1,
				'condition' => array( 'kind' => 'pdf' ),
			)
		);
		$this->add_control(
			'zoom',
			array(
				'label'     => __( 'Starting zoom', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'width',
				'options'   => self::zooms(),
				'condition' => array( 'kind' => 'pdf' ),
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'     => __( 'Pages', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'single',
				'options'   => array(
					'single' => __( 'One at a time', 'clean-addons-for-elementor' ),
					'scroll' => __( 'One under another', 'clean-addons-for-elementor' ),
				),
				'condition' => array( 'kind' => 'pdf' ),
			)
		);
		$this->add_responsive_control(
			'height',
			array(
				'label'       => __( 'Height', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px', 'vh' ),
				'range'       => array(
					'px' => array(
						'min' => 200,
						'max' => 1400,
					),
					'vh' => array(
						'min' => 30,
						'max' => 100,
					),
				),
				'description' => __( 'The toolbar included, for a PDF. Kept free before the file loads, so the page doesn\'t move.', 'clean-addons-for-elementor' ),
				'selectors'   => array( '{{WRAPPER}}' => '--clad-document-height: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'toolbar',
			array(
				'label'     => __( 'Toolbar', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'top',
				'options'   => array(
					'top'    => __( 'Top', 'clean-addons-for-elementor' ),
					'bottom' => __( 'Bottom', 'clean-addons-for-elementor' ),
					'both'   => __( 'Top, with page buttons below', 'clean-addons-for-elementor' ),
					'none'   => __( 'None', 'clean-addons-for-elementor' ),
				),
				'separator' => 'before',
				'condition' => array( 'kind' => 'pdf' ),
			)
		);
		$this->add_control(
			'sidebar',
			array(
				'label'       => __( 'Pages and contents button', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => __( 'A side panel of page thumbnails, and the document\'s own contents when it has them. Not shown on narrow screens.', 'clean-addons-for-elementor' ),
				'condition'   => array(
					'kind'     => 'pdf',
					'toolbar!' => 'none',
				),
			)
		);
		$this->add_control(
			'search',
			array(
				'label'     => __( 'Search button', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => array(
					'kind'     => 'pdf',
					'toolbar!' => 'none',
				),
			)
		);
		$this->add_control(
			'download',
			array(
				'label'       => __( 'Download button', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => __( 'Turning it off hides the button only. It doesn\'t protect the file: anyone who can view it can save it.', 'clean-addons-for-elementor' ),
				'condition'   => array(
					'kind'     => 'pdf',
					'toolbar!' => 'none',
				),
			)
		);
		$this->add_control(
			'print',
			array(
				'label'     => __( 'Print button', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => array(
					'kind'     => 'pdf',
					'toolbar!' => 'none',
				),
			)
		);
		$this->add_control(
			'fullscreen',
			array(
				'label'       => __( 'Full screen button', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => __( 'Shown only in browsers that allow it. iPhones don\'t.', 'clean-addons-for-elementor' ),
				'condition'   => array(
					'kind'     => 'pdf',
					'toolbar!' => 'none',
				),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Style tab, after the Design section. Empty settings leave the design's own colours (spec §3.7).
	 */
	private function style_controls(): void {
		// The outer frame first, then its parts, as in every widget.
		$this->start_controls_section(
			'section_style_frame',
			array(
				'label' => __( 'Frame', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::color( $this, 'area_background', __( 'Background behind the page', 'clean-addons-for-elementor' ), '--clad-document-area' );
		Style_Controls::color( $this, 'border_color', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-document-border' );
		Style_Controls::size( $this, 'radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-document-radius' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_toolbar',
			array(
				'label' => __( 'Toolbar', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'toolbar_typography', '.clad-document__bar' );
		Style_Controls::color( $this, 'toolbar_color', __( 'Text colour', 'clean-addons-for-elementor' ), '--clad-document-bar-color' );
		Style_Controls::color( $this, 'toolbar_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-document-bar-background' );
		$this->end_controls_section();
	}

	/**
	 * The viewer's script, which only a PDF needs: another document is an online viewer's frame. The
	 * editor always gets it, so a switch to PDF draws at once.
	 *
	 * @return string[]
	 */
	public function get_script_depends(): array {
		$elementor = \Elementor\Plugin::$instance;
		$editing   = $elementor->editor->is_edit_mode() || $elementor->preview->is_preview_mode();
		if ( ! $editing && in_array( $this->get_settings( 'kind' ), array( 'office', 'google' ), true ) ) {
			return array();
		}
		return parent::get_script_depends();
	}

	/**
	 * Prints the viewer.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$view     = self::view( is_array( $settings ) ? $settings : array(), (string) $this->get_id() );

		if ( '' === $view['url'] ) {
			$hints = array(
				'pdf'    => __( 'Choose a PDF in the Content tab.', 'clean-addons-for-elementor' ),
				'office' => __( 'Choose a Word, Excel or PowerPoint file in the Content tab.', 'clean-addons-for-elementor' ),
				'google' => __( 'Paste the Share link of a Google Doc, Sheet or Slides file in the Content tab.', 'clean-addons-for-elementor' ),
			);
			$this->render_empty( $hints[ $view['kind'] ] );
			return;
		}
		$this->render_template( 'document', $view );
	}

	/**
	 * Template values from settings. Choices are whitelisted, numbers are numbers, the address is
	 * checked, and text is escaped where the template prints it.
	 *
	 * @param array<string, mixed> $settings Settings for display.
	 * @param string               $id       Element id.
	 * @return array{id: string, kind: string, embed: string, url: string, title: string, size: string, toolbar: string, layout: string, download: bool, print: bool, fullscreen: bool, search: bool, sidebar: bool, config: array<string, mixed>}
	 */
	public static function view( array $settings, string $id ): array {
		$kind   = (string) ( $settings['kind'] ?? '' );
		$kind   = in_array( $kind, array( 'office', 'google' ), true ) ? $kind : 'pdf';
		$source = 'google' === $kind || 'url' === ( $settings['source'] ?? '' ) ? 'url' : 'media';
		$file   = $settings[ 'office' === $kind ? 'office_file' : 'file' ] ?? null;
		$file   = is_array( $file ) ? $file : array();
		$link   = $settings[ 'google' === $kind ? 'google_url' : 'url' ] ?? null;
		$link   = is_array( $link ) ? $link : array();
		$attach = 'media' === $source ? absint( $file['id'] ?? 0 ) : 0;
		$url    = self::url( 'media' === $source ? ( $file['url'] ?? '' ) : ( $link['url'] ?? '' ) );
		if ( $attach > 0 ) {
			$saved = wp_get_attachment_url( $attach );
			$url   = $saved ? self::url( $saved ) : $url;
		}
		$embed = self::embed( $kind, $url );
		if ( 'pdf' !== $kind && '' === $embed ) {
			$url = '';
		}
		$title = self::text( $settings['title'] ?? '' );
		if ( '' === $title && $attach > 0 ) {
			$title = self::text( get_the_title( $attach ) );
		}
		if ( '' === $title && '' !== $url ) {
			$title = 'google' === $kind ? __( 'Document', 'clean-addons-for-elementor' ) : self::text( rawurldecode( wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) );
		}
		$zoom    = (string) ( $settings['zoom'] ?? '' );
		$zoom    = isset( self::zooms()[ $zoom ] ) ? $zoom : 'width';
		$start   = max( 1, absint( $settings['start_page'] ?? 1 ) );
		$vendor  = CLAD_URL . 'assets/vendor/pdfjs/';
		$toolbar = (string) ( $settings['toolbar'] ?? '' );
		$toolbar = in_array( $toolbar, array( 'bottom', 'both', 'none' ), true ) ? $toolbar : 'top';
		$layout  = 'scroll' === ( $settings['layout'] ?? '' ) ? 'scroll' : 'single';
		// Buttons need a toolbar to sit in.
		$button = static function ( string $key ) use ( $settings, $toolbar ): bool {
			return 'none' !== $toolbar && 'yes' === ( $settings[ $key ] ?? '' );
		};

		return array(
			'id'         => 'clad-document-' . $id,
			'kind'       => $kind,
			'embed'      => $embed,
			'url'        => $url,
			'title'      => $title,
			'size'       => self::size( $attach, $url ),
			'toolbar'    => $toolbar,
			'layout'     => $layout,
			'download'   => $button( 'download' ),
			'print'      => $button( 'print' ),
			'fullscreen' => $button( 'fullscreen' ),
			'search'     => $button( 'search' ),
			'sidebar'    => $button( 'sidebar' ),
			'config'     => array(
				'url'    => $url,
				'start'  => $start,
				'layout' => $layout,
				'zoom'   => is_numeric( $zoom ) ? (int) $zoom / 100 : $zoom,
				'steps'  => array_map(
					static function ( int $step ): float {
						return $step / 100;
					},
					self::steps()
				),
				'lib'    => $vendor . 'pdf.min.js?ver=' . self::PDFJS,
				'worker' => $vendor . 'pdf.worker.min.js?ver=' . self::PDFJS,
				'assets' => $vendor,
				'text'   => array(
					/* translators: 1: page number, 2: number of pages. */
					'page'   => __( 'Page %1$s of %2$s', 'clean-addons-for-elementor' ),
					/* translators: %s: zoom level in percent. */
					'zoom'   => __( '%s%%', 'clean-addons-for-elementor' ),
					/* translators: %s: page number. */
					'link'   => __( 'Go to page %s', 'clean-addons-for-elementor' ),
					/* translators: 1: number of the match, 2: number of matches. */
					'match'  => _x( '%1$s of %2$s', 'the search match of how many', 'clean-addons-for-elementor' ),
					'none'   => __( 'Not found', 'clean-addons-for-elementor' ),
					'wait'   => __( 'Searching…', 'clean-addons-for-elementor' ),
					'failed' => __( 'This PDF couldn\'t be shown here. A file on another site shows only if that site allows it, and a damaged or password-protected file can\'t be shown. Visitors get the link to the file instead.', 'clean-addons-for-elementor' ),
				),
			),
		);
	}

	/**
	 * The address of the online viewer that shows a document we don't draw ourselves, or '' when the
	 * document isn't one it shows. Office files go to Microsoft's viewer, by their own address.
	 * Google files go to Google's own preview: a shared file's /preview, or a published file's
	 * embedded page. A PDF needs none.
	 *
	 * @param string $kind 'pdf', 'office' or 'google'.
	 * @param string $url  The document's checked address.
	 */
	public static function embed( string $kind, string $url ): string {
		if ( '' === $url || 'pdf' === $kind ) {
			return '';
		}
		if ( 'office' === $kind ) {
			$ext = strtolower( pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
			return isset( self::OFFICE[ $ext ] ) ? 'https://view.officeapps.live.com/op/embed.aspx?src=' . rawurlencode( $url ) : '';
		}
		if ( ! preg_match( '#^https://docs\.google\.com/(document|spreadsheets|presentation)/d/(e/)?([A-Za-z0-9_-]{10,})#', $url, $match ) ) {
			return '';
		}
		$base = 'https://docs.google.com/' . $match[1] . '/d/' . $match[2] . $match[3];
		if ( '' === $match[2] ) {
			return $base . '/preview';
		}
		$published = array(
			'document'     => '/pub?embedded=true',
			'spreadsheets' => '/pubhtml?widget=true&headers=false',
			'presentation' => '/embed',
		);
		return $base . $published[ $match[1] ];
	}

	/**
	 * The file's size for the link, when it's in the media library. An address elsewhere would
	 * need a request to the other site on every page view, so it goes without.
	 *
	 * @param int    $attach Attachment id, or 0.
	 * @param string $url    Address of the file.
	 */
	private static function size( int $attach, string $url ): string {
		if ( 0 === $attach && '' !== $url && 0 === strpos( $url, (string) wp_get_upload_dir()['baseurl'] ) ) {
			$attach = (int) attachment_url_to_postid( $url );
		}
		$path  = $attach > 0 ? get_attached_file( $attach ) : false;
		$bytes = $path && is_readable( $path ) ? filesize( $path ) : false;
		return $bytes ? (string) size_format( $bytes, $bytes < MB_IN_BYTES ? 0 : 1 ) : '';
	}

	/**
	 * A text setting, trimmed.
	 *
	 * @param mixed $value Saved value.
	 */
	private static function text( $value ): string {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	/**
	 * An address on the web, or '' when empty or unsafe: only http and https, so a `javascript:`
	 * or `data:` address never reaches the link or the script (spec §4).
	 *
	 * @param mixed $url Saved URL.
	 */
	private static function url( $url ): string {
		$url = self::text( $url );
		return '' !== $url ? esc_url_raw( $url, array( 'http', 'https' ) ) : '';
	}
}
