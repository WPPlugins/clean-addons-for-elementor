<?php
/**
 * Post Grid, legacy widget (docs/widgets/post-grid.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\PostGrid;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use CleanAddons\Design\Style_Controls;
use CleanAddons\Editor\Legacy\Widget as Base;
use CleanAddons\Media;

defined( 'ABSPATH' ) || exit;

/**
 * Posts or pages as a grid of cards: the featured image, a category, the title, a line of details
 * (author, date, comments), a few lines of text and "Read more". Cards in a row are as tall as each
 * other, with "Read more" at the foot of each. Each card is one link for the keyboard and screen readers: its title.
 *
 * More posts come on numbered pages, or with "Load more". Both are real links to the next page, so
 * they work with no script and search engines follow them; with the script, "Load more" fetches
 * that page and adds its cards in place. Each grid keeps its own page in the address
 * (`?clad-page-<id>=2`), so several grids on a page never move each other, and none touches the
 * page's own paging. Showing the page's own list (an archive or search template) follows the
 * page's paging instead.
 *
 * It shows posts and pages (owner, 2026-11-16; docs/widgets/post-grid.md).
 *
 * Setting keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Widget extends Base {

	const MODULE_ID = 'post-grid';

	/** Most posts on one page. */
	const MAX_COUNT = 100;

	/** Most choices listed for categories, tags and authors in the panel. */
	const MAX_CHOICES = 300;

	/** Details a card can show under its title, in the order they're picked. */
	const META = array( 'author', 'date', 'modified', 'comments', 'reading' );

	/**
	 * A usual content width per device, in px, to tell whether a card is wide enough for its image
	 * beside the text.
	 */
	const TYPICAL_WIDTHS = array(
		'mobile'  => 420,
		'tablet'  => 800,
		'desktop' => 1140,
	);

	/**
	 * The card width, in px, below which the image moves above the text (28rem, post-grid.css).
	 */
	const SIDE_MIN_WIDTH = 448;

	/**
	 * Allowed values of the settings that pick between fixed options; the first is the default.
	 *
	 * @return array<string, string[]>
	 */
	public static function choices(): array {
		return array(
			'source'         => array( 'post', 'page', 'manual', 'current' ),
			'orderby'        => array( 'date', 'modified', 'title', 'comment_count', 'menu_order', 'rand' ),
			'order'          => array( 'desc', 'asc' ),
			'image_position' => array( 'top', 'side' ),
			'image_ratio'    => array( '3-2', '16-9', '4-3', '1-1', '4-5' ),
			'badge'          => array( 'above', 'over', 'none' ),
			'badge_taxonomy' => array( 'category', 'post_tag' ),
			'title_tag'      => array( 'h3', 'h2', 'h4', 'h5', 'h6' ),
			'link'           => array( 'card', 'parts' ),
			'pagination'     => array( 'none', 'numbers', 'more' ),
			'paging'         => array( 'linkless', 'links' ),
		);
	}

	/**
	 * Whether a grid on this page already has links to its pages. They all read WordPress's own
	 * page number (`/page/2/`), so only the first one gets them; any other is linkless
	 * (decisions.md, 2026-11-17).
	 *
	 * @var bool
	 */
	private static $linked = false;

	/**
	 * Whether Elementor elements hold a post grid of its own posts with links to its pages,
	 * nested ones included. Such a page answers at `/page/2/` (see Paging).
	 *
	 * @param array<int|string, mixed> $elements Elements, as Elementor saves them.
	 */
	public static function linked_in( array $elements ): bool {
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			if ( 'widget' === ( $element['elType'] ?? '' ) && 'clad-' . self::MODULE_ID === ( $element['widgetType'] ?? '' ) ) {
				$view = self::view( is_array( $element['settings'] ?? null ) ? $element['settings'] : array(), '' );
				if ( 'none' !== $view['pagination'] && 'links' === $view['paging'] && 'current' !== $view['source'] ) {
					return true;
				}
			}
			if ( is_array( $element['elements'] ?? null ) && self::linked_in( $element['elements'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * WordPress's own page number: `paged`, or `page` on a single post or page and on a static
	 * front page, where WordPress moves it.
	 */
	public static function wp_page(): int {
		return max( 1, (int) get_query_var( 'paged' ), is_singular() ? (int) get_query_var( 'page' ) : 0 );
	}

	/**
	 * Posts, and the page a grid is on, change without the page being saved: Elementor must not
	 * keep this widget's output in its element cache.
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Controls, in the design system's order (spec §3.7).
	 */
	protected function register_controls(): void {
		$this->query_controls();
		$this->card_controls();
		$this->layout_controls();
		$this->pages_controls();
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
	 * Content tab: which posts.
	 */
	private function query_controls(): void {
		$this->start_controls_section(
			'section_query',
			array( 'label' => __( 'Posts', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'source',
			array(
				'label'   => __( 'Show', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'post',
				'options' => array(
					'post'    => __( 'Posts', 'clean-addons-for-elementor' ),
					'page'    => __( 'Pages', 'clean-addons-for-elementor' ),
					'manual'  => __( 'Chosen by hand', 'clean-addons-for-elementor' ),
					'current' => __( 'The page\'s own list', 'clean-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'posts',
			array(
				'label'       => __( 'Posts and pages', 'clean-addons-for-elementor' ),
				'type'        => Post_Picker::TYPE,
				'description' => __( 'Shown in the order chosen.', 'clean-addons-for-elementor' ),
				'condition'   => array( 'source' => 'manual' ),
			)
		);
		$this->add_control(
			'source_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'For an archive or search results template: the posts that page lists, on its own pages. Here in the editor, your latest posts stand in.', 'clean-addons-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => array( 'source' => 'current' ),
			)
		);
		$this->add_control(
			'categories',
			array(
				'label'       => __( 'Categories', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => self::term_choices( 'category' ),
				'description' => __( 'Posts in any of them. Empty: every category.', 'clean-addons-for-elementor' ),
				'condition'   => array( 'source' => 'post' ),
			)
		);
		$this->add_control(
			'tags',
			array(
				'label'       => __( 'Tags', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => self::term_choices( 'post_tag' ),
				'description' => __( 'Posts with any of them, and in a chosen category if there are any.', 'clean-addons-for-elementor' ),
				'condition'   => array( 'source' => 'post' ),
			)
		);
		$this->add_control(
			'authors',
			array(
				'label'       => __( 'Authors', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => self::author_choices(),
				'condition'   => array( 'source' => array( 'post', 'page' ) ),
			)
		);
		$this->add_control(
			'count',
			array(
				'label'     => __( 'Posts per page', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 6,
				'min'       => 1,
				'max'       => self::MAX_COUNT,
				'condition' => array( 'source!' => 'current' ),
			)
		);
		$this->add_control(
			'orderby',
			array(
				'label'     => __( 'Order by', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'date',
				'options'   => array(
					'date'          => __( 'Date published', 'clean-addons-for-elementor' ),
					'modified'      => __( 'Date updated', 'clean-addons-for-elementor' ),
					'title'         => __( 'Title', 'clean-addons-for-elementor' ),
					'comment_count' => __( 'Number of comments', 'clean-addons-for-elementor' ),
					'menu_order'    => __( 'Page order', 'clean-addons-for-elementor' ),
					'rand'          => __( 'Random', 'clean-addons-for-elementor' ),
				),
				'condition' => array( 'source' => array( 'post', 'page' ) ),
			)
		);
		$this->add_control(
			'order',
			array(
				'label'     => __( 'Order', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'desc',
				'options'   => array(
					'desc' => __( 'Newest, or Z to A, first', 'clean-addons-for-elementor' ),
					'asc'  => __( 'Oldest, or A to Z, first', 'clean-addons-for-elementor' ),
				),
				'condition' => array(
					'source'   => array( 'post', 'page' ),
					'orderby!' => 'rand',
				),
			)
		);
		$this->add_control(
			'offset',
			array(
				'label'       => __( 'Skip the first', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 0,
				'min'         => 0,
				'max'         => 100,
				'description' => __( 'For instance 1, under a grid that already shows the newest post.', 'clean-addons-for-elementor' ),
				'condition'   => array( 'source' => array( 'post', 'page' ) ),
			)
		);
		$this->add_control(
			'exclude',
			array(
				'label'       => __( 'Leave out', 'clean-addons-for-elementor' ),
				'type'        => Post_Picker::TYPE,
				'description' => __( 'Posts or pages this grid never shows.', 'clean-addons-for-elementor' ),
				'condition'   => array( 'source' => array( 'post', 'page' ) ),
			)
		);
		$this->add_control(
			'exclude_current',
			array(
				'label'       => __( 'Leave out the post being read', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => __( 'On a post or page, this grid doesn\'t list it again.', 'clean-addons-for-elementor' ),
				'condition'   => array( 'source!' => 'current' ),
			)
		);
		$this->add_control(
			'with_image',
			array(
				'label'     => __( 'Only posts with a featured image', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'condition' => array( 'source!' => 'current' ),
			)
		);
		$this->add_control(
			'empty_text',
			array(
				'label'       => __( 'When there are none', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Nothing to show yet.', 'clean-addons-for-elementor' ),
				'label_block' => true,
				'description' => __( 'Shown to visitors when no post matches. Empty shows nothing.', 'clean-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: what each card shows.
	 */
	private function card_controls(): void {
		$this->start_controls_section(
			'section_card',
			array( 'label' => __( 'Cards', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'show_image',
			array(
				'label'   => __( 'Featured image', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'image_position',
			array(
				'label'       => __( 'Image', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'top',
				'options'     => array(
					'top'  => __( 'Above the text', 'clean-addons-for-elementor' ),
					'side' => __( 'Beside the text', 'clean-addons-for-elementor' ),
				),
				'description' => __( 'Beside the text, it moves above it once a card is too narrow.', 'clean-addons-for-elementor' ),
				'condition'   => array( 'show_image' => 'yes' ),
			)
		);
		$this->add_control(
			'image_ratio',
			array(
				'label'                => __( 'Image shape', 'clean-addons-for-elementor' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => '3-2',
				'options'              => array(
					'3-2'  => __( 'Landscape (3:2)', 'clean-addons-for-elementor' ),
					'16-9' => __( 'Wide (16:9)', 'clean-addons-for-elementor' ),
					'4-3'  => __( 'Landscape (4:3)', 'clean-addons-for-elementor' ),
					'1-1'  => __( 'Square', 'clean-addons-for-elementor' ),
					'4-5'  => __( 'Portrait (4:5)', 'clean-addons-for-elementor' ),
				),
				'selectors_dictionary' => array(
					'3-2'  => '3 / 2',
					'16-9' => '16 / 9',
					'4-3'  => '4 / 3',
					'1-1'  => '1',
					'4-5'  => '4 / 5',
				),
				'selectors'            => array( '{{WRAPPER}}' => '--clad-posts-ratio: {{VALUE}};' ),
				'description'          => __( 'Every image is cropped to it, so the cards stay aligned. Posts without one get a quiet tile of the same shape.', 'clean-addons-for-elementor' ),
				'condition'            => array( 'show_image' => 'yes' ),
			)
		);
		$this->add_control(
			'badge',
			array(
				'label'   => __( 'Category', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'above',
				'options' => array(
					'above' => __( 'Above the title', 'clean-addons-for-elementor' ),
					'over'  => __( 'Over the image', 'clean-addons-for-elementor' ),
					'none'  => __( 'Hidden', 'clean-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'badge_taxonomy',
			array(
				'label'     => __( 'Taken from', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'category',
				'options'   => array(
					'category' => __( 'Categories', 'clean-addons-for-elementor' ),
					'post_tag' => __( 'Tags', 'clean-addons-for-elementor' ),
				),
				'condition' => array( 'badge!' => 'none' ),
			)
		);
		$this->add_control(
			'show_title',
			array(
				'label'   => __( 'Title', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'       => __( 'Title tag', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'h3',
				'options'     => array(
					'h2' => 'H2',
					'h3' => 'H3',
					'h4' => 'H4',
					'h5' => 'H5',
					'h6' => 'H6',
				),
				'description' => __( 'One level below the heading above the grid.', 'clean-addons-for-elementor' ),
				'condition'   => array( 'show_title' => 'yes' ),
			)
		);
		$this->add_control(
			'title_lines',
			array(
				'label'       => __( 'How many lines for a title', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'max'         => 6,
				'step'        => 1,
				// Written only when set. The heading clips what overflows, so the link's focus ring
				// is drawn inside it.
				'selectors'   => array(
					'{{WRAPPER}} .clad-posts__title' => 'display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: {{VALUE}}; line-clamp: {{VALUE}}; overflow: hidden;',
					'{{WRAPPER}} .clad-posts__title a:focus-visible' => 'outline-offset: -2px;',
				),
				'description' => __( 'A longer title ends with "…" on screen. Screen readers still read all of it. Empty shows every line.', 'clean-addons-for-elementor' ),
				'condition'   => array( 'show_title' => 'yes' ),
			)
		);
		$this->add_control(
			'meta',
			array(
				'label'       => __( 'Details under the title', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'default'     => array( 'date', 'author' ),
				'options'     => array(
					'author'   => __( 'Author', 'clean-addons-for-elementor' ),
					'date'     => __( 'Date published', 'clean-addons-for-elementor' ),
					'modified' => __( 'Date updated', 'clean-addons-for-elementor' ),
					'comments' => __( 'Comments', 'clean-addons-for-elementor' ),
					'reading'  => __( 'Reading time', 'clean-addons-for-elementor' ),
				),
				'description' => __( 'In the order picked.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'show_excerpt',
			array(
				'label'   => __( 'Show excerpt', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'excerpt_length',
			array(
				'label'       => __( 'How many words', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 20,
				'min'         => 5,
				'max'         => 100,
				'description' => __( 'The post\'s own excerpt when it has one, cut to this length.', 'clean-addons-for-elementor' ),
				'condition'   => array( 'show_excerpt' => 'yes' ),
			)
		);
		$this->add_control(
			'show_more',
			array(
				'label'   => __( '"Read more"', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'more_text',
			array(
				'label'     => __( 'Its text', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Read more', 'clean-addons-for-elementor' ),
				'condition' => array( 'show_more' => 'yes' ),
			)
		);
		$this->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'card',
				'options'     => array(
					'card'  => __( 'The whole card', 'clean-addons-for-elementor' ),
					'parts' => __( 'Image, title and "Read more"', 'clean-addons-for-elementor' ),
				),
				'description' => __( 'Either way, the keyboard and screen readers find one link per post, named by its title.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'new_tab',
			array(
				'label' => __( 'Open posts in a new tab', 'clean-addons-for-elementor' ),
				'type'  => Controls_Manager::SWITCHER,
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Content tab: how many cards side by side.
	 */
	private function layout_controls(): void {
		$this->start_controls_section(
			'section_layout',
			array( 'label' => __( 'Layout', 'clean-addons-for-elementor' ) )
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Cards side by side', 'clean-addons-for-elementor' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options'        => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
				),
				'selectors'      => array( '{{WRAPPER}}' => '--clad-posts-columns: {{VALUE}};' ),
			)
		);
		Style_Controls::size( $this, 'gap', __( 'Space between cards', 'clean-addons-for-elementor' ), '--clad-posts-gap' );
		$this->end_controls_section();
	}

	/**
	 * Content tab: more posts than fit on one page.
	 */
	private function pages_controls(): void {
		$this->start_controls_section(
			'section_pages',
			array( 'label' => __( 'More posts', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'pagination',
			array(
				'label'   => __( 'After the cards', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'none',
				'options' => array(
					'none'    => __( 'Nothing', 'clean-addons-for-elementor' ),
					'numbers' => __( 'Numbered pages', 'clean-addons-for-elementor' ),
					'more'    => __( '"Load more" button', 'clean-addons-for-elementor' ),
				),
			)
		);
		// Linkless or with links: the user's call, for their site's search results (owner, 2026-11-17).
		$this->add_control(
			'paging',
			array(
				'label'     => __( 'Links', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'linkless',
				'options'   => array(
					'linkless' => __( 'Linkless', 'clean-addons-for-elementor' ),
					'links'    => __( 'With links', 'clean-addons-for-elementor' ),
				),
				'condition' => array( 'pagination!' => 'none' ),
			)
		);
		foreach ( array(
			'numbers_linkless' => array( 'numbers', 'linkless', __( 'Pages change in place, with no links and no new addresses. Best for related posts, or a page with several grids.', 'clean-addons-for-elementor' ) ),
			'numbers_links'    => array( 'numbers', 'links', __( 'Each page is a link search engines can follow (/page/2/). Best for a blog, category, tag or search page. Only one grid on a page can use links; use Linkless for the others.', 'clean-addons-for-elementor' ) ),
			'more_linkless'    => array( 'more', 'linkless', __( 'Posts are added in place, with no link.', 'clean-addons-for-elementor' ) ),
			'more_links'       => array( 'more', 'links', __( 'Posts are added in place, with a link to the next page underneath for search engines. Best for a blog or archive page. Only one grid on a page can use links; use Linkless for the others.', 'clean-addons-for-elementor' ) ),
		) as $hint => $when ) {
			$this->add_control(
				'paging_hint_' . $hint,
				array(
					'type'            => Controls_Manager::RAW_HTML,
					'raw'             => esc_html( $when[2] ),
					'content_classes' => 'elementor-descriptor',
					'condition'       => array(
						'pagination' => $when[0],
						'paging'     => $when[1],
					),
				)
			);
		}
		$this->add_control(
			'more_label',
			array(
				'label'     => __( 'Button text', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Load more', 'clean-addons-for-elementor' ),
				'condition' => array( 'pagination' => 'more' ),
			)
		);
		$this->add_control(
			'pages_label',
			array(
				'label'       => __( 'Name for screen readers', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'More posts', 'clean-addons-for-elementor' ),
				'description' => __( 'The page numbers are a navigation landmark; give each grid on a page its own name.', 'clean-addons-for-elementor' ),
				'condition'   => array( 'pagination' => 'numbers' ),
			)
		);
		$this->add_control(
			'max_pages',
			array(
				'label'       => __( 'Most pages', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 0,
				'min'         => 0,
				'max'         => 100,
				'description' => __( '0 for all of them.', 'clean-addons-for-elementor' ),
				'condition'   => array( 'pagination!' => 'none' ),
			)
		);
		$this->add_responsive_control(
			'pages_align',
			array(
				'label'     => __( 'Alignment', 'clean-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'start'  => array(
						'title' => __( 'Start', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Centre', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
					'end'    => array(
						'title' => __( 'End', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}}' => '--clad-posts-pages-align: {{VALUE}};' ),
				'condition' => array( 'pagination!' => 'none' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Style tab (spec §3.7), after the Design section. Each control overrides the design.
	 */
	private function style_controls(): void {
		$this->start_controls_section(
			'section_style_cards',
			array(
				'label' => __( 'Cards', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::color( $this, 'card_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-posts-bg' );
		Style_Controls::color( $this, 'card_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-posts-line' );
		Style_Controls::size( $this, 'card_border_width', __( 'Border width', 'clean-addons-for-elementor' ), '--clad-posts-line-width', array( 'px' ) );
		Style_Controls::size( $this, 'card_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-posts-radius', array( 'px', 'em', 'rem' ) );
		// One size, all round: the image runs out to the card's edges by it.
		Style_Controls::size( $this, 'card_padding', __( 'Padding', 'clean-addons-for-elementor' ), '--clad-posts-padding' );
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'label'    => __( 'Shadow', 'clean-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .clad-posts__card',
			)
		);
		Style_Controls::color( $this, 'card_hover_border', __( 'Border colour on hover', 'clean-addons-for-elementor' ), '--clad-posts-hover-line' );
		// As the pricing table's and the info box's cards: Lift by default (owner, 2026-11-09).
		$this->add_control(
			'card_hover',
			array(
				'label'        => __( 'Hover effect', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'lift',
				'options'      => array(
					'none' => __( 'None', 'clean-addons-for-elementor' ),
					'lift' => __( 'Lift', 'clean-addons-for-elementor' ),
					'grow' => __( 'Grow', 'clean-addons-for-elementor' ),
				),
				'prefix_class' => 'clad-posts-hover-',
				'description'  => __( 'Stays still for visitors who ask their device for less motion.', 'clean-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_image',
			array(
				'label'     => __( 'Image', 'clean-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_image' => 'yes' ),
			)
		);
		Style_Controls::size( $this, 'image_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-posts-image-radius', array( 'px', 'em', 'rem' ) );
		Style_Controls::size( $this, 'image_width', __( 'Width beside the text', 'clean-addons-for-elementor' ), '--clad-posts-image-width', array( '%', 'px', 'em' ) );
		Style_Controls::color( $this, 'image_placeholder', __( 'Tile without an image', 'clean-addons-for-elementor' ), '--clad-posts-tile' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => __( 'Category, title and text', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'badge_typography', '.clad-posts__badge', __( 'Category typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'badge_color', __( 'Category colour', 'clean-addons-for-elementor' ), '--clad-posts-badge-ink' );
		Style_Controls::color( $this, 'badge_background', __( 'Category background', 'clean-addons-for-elementor' ), '--clad-posts-badge-bg' );
		Style_Controls::typography( $this, 'title_typography', '.clad-posts__title', __( 'Title typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'title_color', __( 'Title colour', 'clean-addons-for-elementor' ), '--clad-posts-title-color' );
		Style_Controls::color( $this, 'title_hover_color', __( 'Title colour on hover', 'clean-addons-for-elementor' ), '--clad-posts-title-hover' );
		Style_Controls::typography( $this, 'meta_typography', '.clad-posts__meta', __( 'Details typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'meta_color', __( 'Details colour', 'clean-addons-for-elementor' ), '--clad-posts-meta-color' );
		Style_Controls::typography( $this, 'excerpt_typography', '.clad-posts__excerpt', __( 'Text typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'excerpt_color', __( 'Text colour', 'clean-addons-for-elementor' ), '--clad-posts-excerpt-color' );
		Style_Controls::typography( $this, 'more_typography', '.clad-posts__more', __( '"Read more" typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'more_color', __( '"Read more" colour', 'clean-addons-for-elementor' ), '--clad-posts-more-color' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_pages',
			array(
				'label'     => __( 'Page numbers and button', 'clean-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'pagination!' => 'none' ),
			)
		);
		Style_Controls::typography( $this, 'pages_typography', '.clad-posts__page, .clad-posts__load', __( 'Typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'pages_color', __( 'Text colour', 'clean-addons-for-elementor' ), '--clad-posts-page-ink' );
		Style_Controls::color( $this, 'pages_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-posts-page-bg' );
		Style_Controls::color( $this, 'pages_current_color', __( 'Current page and button text', 'clean-addons-for-elementor' ), '--clad-posts-now-ink' );
		Style_Controls::color( $this, 'pages_current_background', __( 'Current page and button background', 'clean-addons-for-elementor' ), '--clad-posts-now-bg' );
		$this->end_controls_section();
	}

	/**
	 * Front end and editor preview.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$view     = self::view( is_array( $settings ) ? $settings : array(), (string) $this->get_id() );
		$editing  = \Elementor\Plugin::$instance->editor->is_edit_mode();

		// Links to the pages for the first grid on the page that asks for them; the rest are linkless.
		$linked = 'links' === $view['paging'] && 'none' !== $view['pagination'] && ! self::$linked;
		if ( $linked && ! $editing ) {
			self::$linked = true;
		}

		global $wp_query;
		$own = 'current' === $view['source'] && ! $editing && $wp_query instanceof \WP_Query;
		if ( $own ) {
			$query = $wp_query;
			$paged = self::wp_page();
			$pages = (int) $query->max_num_pages;
		} else {
			$paged = $linked && ! $editing ? self::wp_page() : self::requested_page( $view['key'] );
			$query = new \WP_Query( self::query_args( $view, $paged, (int) get_queried_object_id() ) );
			$pages = self::page_count( (int) $query->found_posts, $view );
		}
		if ( $view['max_pages'] > 0 ) {
			$pages = min( $pages, $view['max_pages'] );
		}

		if ( ! $query->have_posts() || $paged > max( 1, $pages ) ) {
			if ( $editing ) {
				$this->render_empty( __( 'No posts match the choices in the Content tab.', 'clean-addons-for-elementor' ) );
			} elseif ( '' !== $view['empty_text'] ) {
				printf( '<p class="clad-posts-empty">%s</p>', esc_html( $view['empty_text'] ) );
			}
			return;
		}

		update_post_thumbnail_cache( $query );
		$view['posts']  = self::cards( is_array( $query->posts ) ? $query->posts : array(), $view );
		$view['paged']  = $paged;
		$view['pages']  = $pages;
		$view['linked'] = $linked;
		// Linkless buttons need the script, so they wait for it; in the editor they show as they look.
		$view['wait']  = ! $linked && ! $editing;
		$wp_paging     = $own || $linked;
		$view['links'] = 'numbers' === $view['pagination'] && $pages > 1 ? self::page_links( $view, $paged, $pages, $wp_paging ) : array();
		$view['next']  = 'more' === $view['pagination'] && $paged < $pages ? self::page_url( $view, $paged + 1, $wp_paging ) : '';
		$this->render_template( 'post-grid', $view );
	}

	/**
	 * Template values from settings. Everything the template prints is whitelisted, a number, or
	 * text for esc_html().
	 *
	 * @param array<string, mixed> $settings Settings for display.
	 * @param string               $id       Element id.
	 * @return array<string, mixed>
	 */
	public static function view( array $settings, string $id ): array {
		$id   = (string) preg_replace( '/[^a-z0-9]/i', '', $id );
		$view = array(
			'id'  => 'clad-posts-' . $id,
			// Where a linkless grid's script asks for a page; never in a link (see Paging).
			'key' => 'clad-page-' . $id,
		);
		foreach ( self::choices() as $key => $allowed ) {
			$value        = (string) ( $settings[ $key ] ?? '' );
			$view[ $key ] = in_array( $value, $allowed, true ) ? $value : $allowed[0];
		}
		if ( 'rand' === $view['orderby'] ) {
			$view['order'] = 'desc';
		}
		foreach ( array( 'show_image', 'show_title', 'show_excerpt', 'show_more' ) as $key ) {
			// Shown unless switched off; a widget saved before a part existed shows it.
			$view[ $key ] = 'yes' === ( $settings[ $key ] ?? 'yes' );
		}
		// A card needs something to be its link: with no image, title or "Read more", the title.
		if ( ! $view['show_image'] && ! $view['show_title'] && ! $view['show_more'] ) {
			$view['show_title'] = true;
		}
		$view['exclude_current'] = 'yes' === ( $settings['exclude_current'] ?? 'yes' );
		$view['with_image']      = 'yes' === ( $settings['with_image'] ?? '' );
		$view['new_tab']         = 'yes' === ( $settings['new_tab'] ?? '' );

		$view['categories'] = 'post' === $view['source'] ? self::ids( $settings['categories'] ?? array() ) : array();
		$view['tags']       = 'post' === $view['source'] ? self::ids( $settings['tags'] ?? array() ) : array();
		$view['authors']    = 'manual' !== $view['source'] ? self::ids( $settings['authors'] ?? array() ) : array();
		$view['chosen']     = 'manual' === $view['source'] ? array_slice( self::ids( $settings['posts'] ?? array() ), 0, self::MAX_COUNT ) : array();
		// The posts to leave out, a setting, not a query argument.
		// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude
		$view['exclude'] = in_array( $view['source'], array( 'post', 'page' ), true ) ? self::ids( $settings['exclude'] ?? array() ) : array();

		$view['count']          = self::number( $settings['count'] ?? 6, 6, 1, self::MAX_COUNT );
		$view['offset']         = 'manual' !== $view['source'] ? self::number( $settings['offset'] ?? 0, 0, 0, 100 ) : 0;
		$view['max_pages']      = self::number( $settings['max_pages'] ?? 0, 0, 0, 100 );
		$view['excerpt_length'] = self::number( $settings['excerpt_length'] ?? 20, 20, 5, 100 );

		$meta = array();
		foreach ( is_array( $settings['meta'] ?? null ) ? $settings['meta'] : array() as $part ) {
			if ( is_string( $part ) && in_array( $part, self::META, true ) && ! in_array( $part, $meta, true ) ) {
				$meta[] = $part;
			}
		}
		$view['meta'] = $meta;
		// Pages have no categories or tags.
		if ( 'page' === $view['source'] ) {
			$view['badge'] = 'none';
		}
		if ( ! $view['show_image'] && 'over' === $view['badge'] ) {
			$view['badge'] = 'above';
		}

		$view['more_text']   = self::text( $settings['more_text'] ?? '' );
		$view['more_text']   = '' !== $view['more_text'] ? $view['more_text'] : __( 'Read more', 'clean-addons-for-elementor' );
		$view['more_label']  = self::text( $settings['more_label'] ?? '' );
		$view['more_label']  = '' !== $view['more_label'] ? $view['more_label'] : __( 'Load more', 'clean-addons-for-elementor' );
		$view['pages_label'] = self::text( $settings['pages_label'] ?? '' );
		$view['pages_label'] = '' !== $view['pages_label'] ? $view['pages_label'] : __( 'More posts', 'clean-addons-for-elementor' );
		$view['empty_text']  = self::text( $settings['empty_text'] ?? __( 'Nothing to show yet.', 'clean-addons-for-elementor' ) );
		$view['shown']       = 'more' === $view['pagination'] ? self::shown_phrases( $view['count'] ) : '';

		// Responsive defaults aren't in the settings on the front end (Elementor writes them only
		// into its CSS), so each device gets its own here.
		$view['columns'] = array();
		foreach ( array(
			'desktop' => 3,
			'tablet'  => 2,
			'mobile'  => 1,
		) as $device => $fallback ) {
			$key                        = 'desktop' === $device ? 'columns' : 'columns_' . $device;
			$view['columns'][ $device ] = self::number( $settings[ $key ] ?? $fallback, $fallback, 1, 6 );
		}
		return $view;
	}

	/**
	 * WP_Query arguments for one page of a grid. A grid's own "skip the first" is added to the
	 * pages before, as WordPress drops `paged` once `offset` is set. Posts chosen by hand come in
	 * the order chosen. Left out: the post being read and the ones chosen.
	 *
	 * @param array<string, mixed> $view    From view().
	 * @param int                  $paged   Page, from 1.
	 * @param int                  $current The post being read, or 0.
	 * @return array<string, mixed>
	 */
	public static function query_args( array $view, int $paged, int $current ): array {
		$manual    = 'manual' === $view['source'];
		$post_type = $manual ? array( 'post', 'page' ) : ( 'page' === $view['source'] ? 'page' : 'post' );
		$args      = array(
			'post_type'           => $post_type,
			'post_status'         => 'publish',
			'posts_per_page'      => $view['count'],
			'offset'              => $view['offset'] + ( max( 1, $paged ) - 1 ) * $view['count'],
			'orderby'             => $view['orderby'],
			'order'               => strtoupper( $view['order'] ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => 'none' === $view['pagination'],
		);
		if ( $manual ) {
			// None chosen yet: nothing, rather than every post.
			$args['post__in'] = array() !== $view['chosen'] ? $view['chosen'] : array( 0 );
			$args['orderby']  = 'post__in';
		}
		if ( 'rand' === $args['orderby'] || $manual ) {
			unset( $args['order'] );
		}
		if ( 'post' === $post_type && array() !== $view['categories'] ) {
			$args['category__in'] = $view['categories'];
		}
		if ( 'post' === $post_type && array() !== $view['tags'] ) {
			$args['tag__in'] = $view['tags'];
		}
		if ( array() !== $view['authors'] ) {
			$args['author__in'] = $view['authors'];
		}
		$out = $view['exclude'];
		if ( $view['exclude_current'] && $current > 0 ) {
			$out[] = $current;
		}
		if ( array() !== $out ) {
			// Leaving posts out is the job here, and the list is short: the ones chosen and the post
			// being read.
			// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
			$args['post__not_in'] = array_values( array_unique( array_map( 'intval', $out ) ) );
		}
		if ( $view['with_image'] ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Opt-in, and an indexed key.
				array(
					'key'     => '_thumbnail_id',
					'compare' => 'EXISTS',
				),
			);
		}
		/**
		 * Filters a post grid's query, for developers: the arguments to WP_Query.
		 *
		 * @param array<string, mixed> $args The arguments.
		 * @param array<string, mixed> $view The grid's settings, checked (from view()).
		 */
		$filtered = apply_filters( 'clad/post_grid/query_args', $args, $view );
		// @phpstan-ignore function.alreadyNarrowedType (a filter in another plugin may return anything)
		return is_array( $filtered ) ? $filtered : $args;
	}

	/**
	 * Pages a grid's posts fill, after the ones it skips.
	 *
	 * @param int                  $found Posts WordPress found, skipped ones included.
	 * @param array<string, mixed> $view  From view().
	 */
	public static function page_count( int $found, array $view ): int {
		return (int) ceil( max( 0, $found - $view['offset'] ) / max( 1, $view['count'] ) );
	}

	/**
	 * The page asked for in the address, from 1.
	 *
	 * @param string $key This grid's address key.
	 */
	public static function requested_page( string $key ): int {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A public page number, read only.
		$value = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
		return ctype_digit( $value ) ? max( 1, min( 10000, (int) $value ) ) : 1;
	}

	/**
	 * The address of a page of a grid (decisions.md, 2026-11-17). With links, and for the page's
	 * own list, it's WordPress's own (`/page/2/`). Linkless, it's only where the script fetches
	 * the page from, never a link: this address with the grid's key, and no grid's key for page 1.
	 *
	 * @param array<string, mixed> $view      From view().
	 * @param int                  $page      Page, from 1.
	 * @param bool                 $wp_paging Whether the grid follows WordPress's own paging.
	 */
	public static function page_url( array $view, int $page, bool $wp_paging ): string {
		if ( $wp_paging ) {
			return (string) get_pagenum_link( $page, false );
		}
		$keys = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only the keys' names are read.
		foreach ( array_keys( $_GET ) as $key ) {
			if ( 1 === preg_match( '/^clad-page-[a-z0-9]+$/', (string) $key ) ) {
				$keys[] = (string) $key;
			}
		}
		$url = (string) remove_query_arg( array_merge( $keys, array( $view['key'] ) ) );
		return $page <= 1 ? $url : (string) add_query_arg( $view['key'], $page, $url );
	}

	/**
	 * The page numbers to show: the first and last, the current one with one on each side, and a
	 * gap (0) wherever pages are left out. Seven or fewer pages show all of them.
	 *
	 * @param int $current Current page.
	 * @param int $total   Pages.
	 * @return list<int>
	 */
	public static function page_numbers( int $current, int $total ): array {
		if ( $total <= 7 ) {
			return range( 1, max( 1, $total ) );
		}
		$keep = array_unique( array( 1, 2, $current - 1, $current, $current + 1, $total - 1, $total ) );
		$keep = array_filter(
			$keep,
			static function ( $n ) use ( $total ) {
				return $n >= 1 && $n <= $total;
			}
		);
		sort( $keep );
		$list = array();
		$last = 0;
		foreach ( $keep as $n ) {
			if ( 2 === $n - $last ) {
				$list[] = $n - 1;
			} elseif ( $n - $last > 2 ) {
				$list[] = 0;
			}
			$list[] = $n;
			$last   = $n;
		}
		return $list;
	}

	/**
	 * The numbered pages' links: previous, the numbers (and gaps), next.
	 *
	 * @param array<string, mixed> $view  From view().
	 * @param int                  $paged Current page.
	 * @param int                  $pages Pages.
	 * @param bool                 $own   Whether the grid follows WordPress's own paging.
	 * @return list<array{kind: string, page: int, url: string}>
	 */
	private static function page_links( array $view, int $paged, int $pages, bool $own ): array {
		$links = array();
		if ( $paged > 1 ) {
			$links[] = array(
				'kind' => 'prev',
				'page' => $paged - 1,
				'url'  => self::page_url( $view, $paged - 1, $own ),
			);
		}
		foreach ( self::page_numbers( $paged, $pages ) as $n ) {
			$links[] = array(
				'kind' => 0 === $n ? 'gap' : ( $n === $paged ? 'current' : 'page' ),
				'page' => $n,
				'url'  => 0 === $n || $n === $paged ? '' : self::page_url( $view, $n, $own ),
			);
		}
		if ( $paged < $pages ) {
			$links[] = array(
				'kind' => 'next',
				'page' => $paged + 1,
				'url'  => self::page_url( $view, $paged + 1, $own ),
			);
		}
		return $links;
	}

	/**
	 * What each card shows, read from its post.
	 *
	 * @param array<int, mixed>    $posts Posts from the query.
	 * @param array<string, mixed> $view  From view().
	 * @return list<array<string, mixed>>
	 */
	public static function cards( array $posts, array $view ): array {
		$widths = Media::breakpoints();
		$share  = array();
		foreach ( self::TYPICAL_WIDTHS as $device => $width ) {
			// Beside the text, the image takes part of the card; on a card too narrow for that, it
			// moves above the text, as wide as the card.
			$beside           = 'side' === $view['image_position'] && $width / max( 1, $view['columns'][ $device ] ) >= self::SIDE_MIN_WIDTH;
			$share[ $device ] = $beside ? 0.45 : 1.0;
		}
		list( $across, $down ) = array_map( 'intval', explode( '-', (string) ( $view['image_ratio'] ?? '3-2' ) ) );
		$frame                 = $down > 0 ? $across / $down : 1.5;
		// Without Elementor's own image loading, the first row loads at once, as it's likely in
		// view, and the rest as they come near.
		$eager = Media::elementor_lazy_loads() ? PHP_INT_MAX : $view['columns']['desktop'];
		$cards = array();
		foreach ( $posts as $i => $post ) {
			$post = get_post( $post );
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}
			$title   = trim( wp_strip_all_tags( get_the_title( $post ) ) );
			$cards[] = array(
				'id'      => (int) $post->ID,
				'title'   => '' !== $title ? $title : __( '(no title)', 'clean-addons-for-elementor' ),
				'url'     => (string) get_permalink( $post ),
				'image'   => $view['show_image'] ? self::image( $post, $view['columns'], $widths, $share, $frame, $i >= $eager ) : '',
				'badge'   => 'none' !== $view['badge'] ? self::badge( $post, $view['badge_taxonomy'] ) : '',
				'meta'    => self::details( $post, $view['meta'] ),
				'excerpt' => $view['show_excerpt'] ? self::excerpt( $post, $view['excerpt_length'] ) : '',
			);
		}
		return $cards;
	}

	/**
	 * A post's featured image, decorative (its title names the card), or ''.
	 *
	 * The frame crops it to one shape. An image wider than the frame loses its sides, so the file
	 * must be wider than the frame by as much to stay sharp; its sizes attribute says so.
	 *
	 * @param \WP_Post             $post    The post.
	 * @param array<string, int>   $columns Columns per device.
	 * @param array<string, int>   $widths  The tablet's and the phone's largest widths.
	 * @param array<string, float> $share  Share of a column the frame takes, per device.
	 * @param float                $frame   The frame's width over its height.
	 * @param bool                 $lazy    Whether it loads only as it comes near the screen.
	 */
	private static function image( \WP_Post $post, array $columns, array $widths, array $share, float $frame, bool $lazy ): string {
		$id = (int) get_post_thumbnail_id( $post );
		if ( $id <= 0 ) {
			return '';
		}
		$meta       = wp_get_attachment_metadata( $id );
		$wide       = is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ? (float) $meta['width'] / (float) $meta['height'] : $frame;
		$attributes = array(
			'class' => 'clad-posts__image',
			'alt'   => '',
			'sizes' => Media::column_sizes(
				$columns,
				$widths,
				array_map(
					static function ( float $part ) use ( $wide, $frame ): float {
						return $part * max( 1.0, $wide / $frame );
					},
					$share
				)
			),
		);
		if ( $lazy ) {
			$attributes['loading'] = 'lazy';
		}
		return (string) wp_get_attachment_image( $id, 'large', false, $attributes );
	}

	/**
	 * The name of a post's first term in a taxonomy, or ''.
	 *
	 * @param \WP_Post $post     The post.
	 * @param string   $taxonomy Whitelisted taxonomy.
	 */
	private static function badge( \WP_Post $post, string $taxonomy ): string {
		$terms = get_the_terms( $post, $taxonomy );
		if ( ! is_array( $terms ) || array() === $terms ) {
			return '';
		}
		$term = reset( $terms );
		return trim( wp_strip_all_tags( $term->name ) );
	}

	/**
	 * A post's details, in the order picked: each one's kind, text, and a machine-readable date
	 * for a date.
	 *
	 * @param \WP_Post $post  The post.
	 * @param string[] $parts Whitelisted details.
	 * @return list<array{kind: string, text: string, datetime: string}>
	 */
	public static function details( \WP_Post $post, array $parts ): array {
		$details = array();
		foreach ( $parts as $part ) {
			$text     = '';
			$datetime = '';
			if ( 'author' === $part ) {
				$name = trim( wp_strip_all_tags( (string) get_the_author_meta( 'display_name', (int) $post->post_author ) ) );
				/* translators: %s: an author's name. */
				$text = '' !== $name ? sprintf( __( 'By %s', 'clean-addons-for-elementor' ), $name ) : '';
			} elseif ( 'date' === $part ) {
				$text     = (string) get_the_date( '', $post );
				$datetime = (string) get_the_date( 'c', $post );
			} elseif ( 'modified' === $part ) {
				/* translators: %s: a date. */
				$text     = sprintf( __( 'Updated %s', 'clean-addons-for-elementor' ), (string) get_the_modified_date( '', $post ) );
				$datetime = (string) get_the_modified_date( 'c', $post );
			} elseif ( 'reading' === $part ) {
				$minutes = self::reading_minutes( $post );
				if ( $minutes > 0 ) {
					/* translators: %s: minutes it takes to read a post. */
					$text = sprintf( _n( '%s min read', '%s min read', $minutes, 'clean-addons-for-elementor' ), number_format_i18n( $minutes ) );
				}
			} elseif ( 'comments' === $part ) {
				$count = (int) get_comments_number( $post );
				if ( $count > 0 || comments_open( $post ) ) {
					/* translators: %s: number of comments. */
					$text = sprintf( _n( '%s comment', '%s comments', $count, 'clean-addons-for-elementor' ), number_format_i18n( $count ) );
				}
			}
			if ( '' !== $text ) {
				$details[] = array(
					'kind'     => $part,
					'text'     => $text,
					'datetime' => $datetime,
				);
			}
		}
		return $details;
	}

	/**
	 * Minutes it takes to read a post's text, at about 200 words a minute (or 500 characters, in
	 * languages WordPress counts by characters), at least one; 0 for a protected or empty post.
	 *
	 * @param \WP_Post $post The post.
	 */
	public static function reading_minutes( \WP_Post $post ): int {
		if ( post_password_required( $post ) ) {
			return 0;
		}
		$text = trim( html_entity_decode( wp_strip_all_tags( excerpt_remove_blocks( strip_shortcodes( (string) $post->post_content ) ) ), ENT_QUOTES, 'UTF-8' ) );
		if ( '' === $text ) {
			return 0;
		}
		// The same word count WordPress uses for excerpts in this language.
		if ( 0 === strpos( wp_get_word_count_type(), 'characters' ) ) {
			$count = mb_strlen( (string) preg_replace( '/\s+/u', '', $text ) );
			return max( 1, (int) round( $count / 500 ) );
		}
		$count = (int) preg_match_all( '/\S+/u', $text );
		return max( 1, (int) round( $count / 200 ) );
	}

	/**
	 * A few words of a post: its own excerpt when it has one, else the start of its text, without
	 * tags, shortcodes or blocks. Content is never run through `the_content`, which would render
	 * a page built with Elementor (perhaps holding this grid) inside each card. Nothing for a
	 * password-protected post.
	 *
	 * @param \WP_Post $post  The post.
	 * @param int      $words Most words.
	 */
	public static function excerpt( \WP_Post $post, int $words ): string {
		if ( post_password_required( $post ) ) {
			return '';
		}
		$text = has_excerpt( $post ) ? (string) $post->post_excerpt : excerpt_remove_blocks( strip_shortcodes( (string) $post->post_content ) );
		$text = trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' ) ) );
		return '' !== $text ? wp_trim_words( $text, $words, '…' ) : '';
	}

	/**
	 * Choices for a taxonomy's terms in the panel, the most used first. Read only in the admin,
	 * where the panel is; the front end doesn't need them.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @return array<int, string>
	 */
	private static function term_choices( string $taxonomy ): array {
		if ( ! is_admin() ) {
			return array();
		}
		$terms   = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'orderby'    => 'count',
				'order'      => 'DESC',
				'number'     => self::MAX_CHOICES,
			)
		);
		$choices = array();
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$choices[ $term->term_id ] = $term->name;
		}
		return $choices;
	}

	/**
	 * Choices for authors in the panel: people with published posts or pages.
	 *
	 * @return array<string, string>
	 */
	private static function author_choices(): array {
		if ( ! is_admin() ) {
			return array();
		}
		$users   = get_users(
			array(
				'has_published_posts' => array( 'post', 'page' ),
				'number'              => self::MAX_CHOICES,
				'orderby'             => 'display_name',
				'fields'              => array( 'ID', 'display_name' ),
			)
		);
		$choices = array();
		foreach ( $users as $user ) {
			if ( is_object( $user ) && isset( $user->ID, $user->display_name ) ) {
				$choices[ (string) $user->ID ] = (string) $user->display_name;
			}
		}
		return $choices;
	}

	/**
	 * A list of ids from a multiple select.
	 *
	 * @param mixed $value Saved value.
	 * @return list<int>
	 */
	private static function ids( $value ): array {
		$ids = array();
		foreach ( is_array( $value ) ? $value : array() as $id ) {
			if ( is_numeric( $id ) && (int) $id > 0 ) {
				$ids[] = (int) $id;
			}
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * A whole number setting within limits.
	 *
	 * @param mixed $value    Saved value.
	 * @param int   $fallback When it isn't a number.
	 * @param int   $min      Smallest.
	 * @param int   $max      Largest.
	 */
	private static function number( $value, int $fallback, int $min, int $max ): int {
		$value = is_numeric( $value ) ? (int) $value : $fallback;
		return max( $min, min( $max, $value ) );
	}

	/**
	 * What the status line says after "Load more", for every count one click can add (0 to a page
	 * of posts): {"from": phrase}, each phrase used from its count up to the next key. Languages
	 * have up to six plural forms, which only WordPress's translation knows, so they're picked here.
	 *
	 * @param int $max Posts per page.
	 */
	private static function shown_phrases( int $max ): string {
		$forms = array();
		$last  = '';
		for ( $n = 0; $n <= $max; $n++ ) {
			/* translators: %d: how many posts "Load more" added. */
			$phrase = _n( '%d more post shown.', '%d more posts shown.', $n, 'clean-addons-for-elementor' );
			if ( $phrase !== $last ) {
				$forms[ $n ] = $phrase;
				$last        = $phrase;
			}
		}
		return (string) wp_json_encode( $forms, JSON_FORCE_OBJECT );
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
	 * What a featured image's markup may contain, for wp_kses() in the template.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function image_kses(): array {
		return array(
			'img' => array_fill_keys( array( 'src', 'srcset', 'sizes', 'alt', 'class', 'width', 'height', 'loading', 'decoding', 'fetchpriority' ), true ),
		);
	}
}
