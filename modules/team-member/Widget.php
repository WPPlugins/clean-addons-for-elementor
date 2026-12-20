<?php
/**
 * Team member, legacy widget (docs/widgets/team-member.md).
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\TeamMember;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;
use CleanAddons\Design\Style_Controls;
use CleanAddons\Editor\Legacy\Widget as Base;

defined( 'ABSPATH' ) || exit;

/**
 * The people behind a site: a list of cards, each with a photo, a name, a role, a few lines about
 * them and their profile links, for one person or a whole team. In a row, every name, text and set
 * of links starts at the same height. No script.
 *
 * Profile links are one address per line; the network is recognised from the address, and its icon
 * is WordPress's own, from the Social Icons block.
 *
 * Setting keys are stored in users' pages and never change meaning (spec §3.3).
 */
final class Widget extends Base {

	const MODULE_ID = 'team-member';

	/** Profile links per person, at most: a card is not a link directory. */
	const MAX_LINKS = 8;

	/**
	 * Sites recognised from an address, by the end of its host name, and the Social Icons block's
	 * name for each. A host matches itself and its subdomains (name.bandcamp.com).
	 */
	const SITES = array(
		'linkedin.com'    => 'linkedin',
		'x.com'           => 'x',
		'twitter.com'     => 'x',
		'bsky.app'        => 'bluesky',
		'github.com'      => 'github',
		'instagram.com'   => 'instagram',
		'facebook.com'    => 'facebook',
		'fb.com'          => 'facebook',
		'youtube.com'     => 'youtube',
		'youtu.be'        => 'youtube',
		'tiktok.com'      => 'tiktok',
		'threads.net'     => 'threads',
		'threads.com'     => 'threads',
		'dribbble.com'    => 'dribbble',
		'behance.net'     => 'behance',
		'medium.com'      => 'medium',
		'pinterest.com'   => 'pinterest',
		'reddit.com'      => 'reddit',
		'twitch.tv'       => 'twitch',
		'vimeo.com'       => 'vimeo',
		'spotify.com'     => 'spotify',
		'soundcloud.com'  => 'soundcloud',
		'codepen.io'      => 'codepen',
		'wordpress.org'   => 'wordpress',
		'gravatar.com'    => 'gravatar',
		'patreon.com'     => 'patreon',
		'etsy.com'        => 'etsy',
		'tumblr.com'      => 'tumblr',
		'flickr.com'      => 'flickr',
		'deviantart.com'  => 'deviantart',
		'discord.com'     => 'discord',
		'discord.gg'      => 'discord',
		't.me'            => 'telegram',
		'telegram.me'     => 'telegram',
		'wa.me'           => 'whatsapp',
		'whatsapp.com'    => 'whatsapp',
		'snapchat.com'    => 'snapchat',
		'vk.com'          => 'vk',
		'yelp.com'        => 'yelp',
		'goodreads.com'   => 'goodreads',
		'bandcamp.com'    => 'bandcamp',
		'dropbox.com'     => 'dropbox',
		'meetup.com'      => 'meetup',
		'last.fm'         => 'lastfm',
		'500px.com'       => 'fivehundredpx',
		'foursquare.com'  => 'foursquare',
		'getpocket.com'   => 'pocket',
		'mastodon.social' => 'mastodon',
		'mastodon.online' => 'mastodon',
		'amazon.com'      => 'amazon',
	);

	/**
	 * Our own icons: a phone (the Social Icons block has none) and a plain link, for sites it doesn't
	 * know or if its function is ever gone. Drawn for this widget.
	 */
	const OWN_ICONS = array(
		'phone' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="7" y="2.75" width="10" height="18.5" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.75"/><path d="M10.5 17.75h3" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/></svg>',
		'link'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="1.75" transform="rotate(-45 12 12)"><rect x="2.5" y="9" width="10.5" height="6" rx="3"/><rect x="11" y="9" width="10.5" height="6" rx="3"/></g></svg>',
	);

	/**
	 * Allowed values of the settings that pick between fixed options; the first is the default.
	 *
	 * @return array<string, string[]>
	 */
	public static function choices(): array {
		return array(
			'photo_position' => array( 'top', 'cover', 'side' ),
			'name_tag'       => array( 'h3', 'h2', 'h4', 'h5', 'h6', 'p', 'div' ),
		);
	}

	/**
	 * Controls, in the design system's order (spec §3.7).
	 */
	protected function register_controls(): void {
		$this->content_controls();
		$this->layout_controls();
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
	 * Content tab: the people, and how their names and links are written.
	 */
	private function content_controls(): void {
		$this->start_controls_section(
			'section_people',
			array( 'label' => __( 'People', 'clean-addons-for-elementor' ) )
		);

		$people = new Repeater();
		$people->add_control(
			'name',
			array(
				'label'       => __( 'Name', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$people->add_control(
			'role',
			array(
				'label'       => __( 'Role', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$people->add_control(
			'photo',
			array(
				'label'   => __( 'Photo', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
			)
		);
		$people->add_control(
			'bio',
			array(
				'label'   => __( 'About them', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 4,
				'dynamic' => array( 'active' => true ),
			)
		);
		$people->add_control(
			'profiles',
			array(
				'label'       => __( 'Profile links', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 4,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => "https://www.linkedin.com/in/…\nname@example.com",
				'description' => __( 'One per line: a profile address, an email address or a phone number. The icon follows the site.', 'clean-addons-for-elementor' ),
			)
		);
		$people->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'options'     => array( 'url', 'is_external', 'nofollow' ),
				'placeholder' => 'https://',
				'description' => __( 'Makes the name a link, such as to their own page.', 'clean-addons-for-elementor' ),
			)
		);

		$this->add_control(
			'people',
			array(
				'label'       => __( 'People', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $people->get_controls(),
				'title_field' => '{{ name }}',
				'default'     => self::default_people(),
			)
		);

		$this->add_control(
			'name_tag',
			array(
				'label'       => __( 'Name tag', 'clean-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'h3',
				'options'     => array(
					'h2'  => 'H2',
					'h3'  => 'H3',
					'h4'  => 'H4',
					'h5'  => 'H5',
					'h6'  => 'H6',
					'p'   => __( 'Paragraph', 'clean-addons-for-elementor' ),
					'div' => __( 'Plain', 'clean-addons-for-elementor' ),
				),
				'separator'   => 'before',
				'description' => __( 'A heading lets visitors jump from one person to the next.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'contact_text',
			array(
				'label'        => __( 'Email and phone as text', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => __( 'Shows the address and number themselves, as in a staff directory, above the other links.', 'clean-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'profiles_new_tab',
			array(
				'label'        => __( 'Open profile links in a new tab', 'clean-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Content tab: where the photo goes, alignment, and how many cards side by side.
	 */
	private function layout_controls(): void {
		$this->start_controls_section(
			'section_layout',
			array( 'label' => __( 'Layout', 'clean-addons-for-elementor' ) )
		);
		$this->add_control(
			'photo_position',
			array(
				'label'   => __( 'Photo', 'clean-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'top',
				'options' => array(
					'top'   => __( 'Above the name', 'clean-addons-for-elementor' ),
					'cover' => __( 'Across the top of the card', 'clean-addons-for-elementor' ),
					'side'  => __( 'Beside the name', 'clean-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'photo_ratio',
			array(
				'label'                => __( 'Photo shape', 'clean-addons-for-elementor' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => 'square',
				'options'              => array(
					'square'    => __( 'Square', 'clean-addons-for-elementor' ),
					'portrait'  => __( 'Portrait (4:5)', 'clean-addons-for-elementor' ),
					'landscape' => __( 'Landscape (4:3)', 'clean-addons-for-elementor' ),
				),
				'selectors_dictionary' => array(
					'square'    => '1',
					'portrait'  => '4 / 5',
					'landscape' => '4 / 3',
				),
				'selectors'            => array( '{{WRAPPER}}' => '--clad-team-ratio: {{VALUE}};' ),
				'condition'            => array( 'photo_position' => 'cover' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment', 'clean-addons-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'start'  => array(
						'title' => __( 'Start', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Centre', 'clean-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
				),
				'selectors_dictionary' => array(
					'start'  => '--clad-team-align: start; --clad-team-items: flex-start;',
					'center' => '--clad-team-align: center; --clad-team-items: center;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
				'description'          => __( 'Centred by default with the photo above, from the start beside it.', 'clean-addons-for-elementor' ),
			)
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
				),
				'selectors'      => array( '{{WRAPPER}}' => '--clad-team-columns: {{VALUE}};' ),
			)
		);
		Style_Controls::size( $this, 'gap', __( 'Space between cards', 'clean-addons-for-elementor' ), '--clad-team-gap' );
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
		Style_Controls::color( $this, 'card_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-team-bg' );
		Style_Controls::color( $this, 'card_border', __( 'Border colour', 'clean-addons-for-elementor' ), '--clad-team-line' );
		Style_Controls::size( $this, 'card_border_width', __( 'Border width', 'clean-addons-for-elementor' ), '--clad-team-line-width', array( 'px' ) );
		Style_Controls::size( $this, 'card_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-team-radius', array( 'px', 'em', 'rem' ) );
		Style_Controls::spacing( $this, 'card_padding', __( 'Padding', 'clean-addons-for-elementor' ), '--clad-team-padding' );
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'label'    => __( 'Shadow', 'clean-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .clad-team__card',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_photo',
			array(
				'label' => __( 'Photo', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::size( $this, 'photo_size', __( 'Size', 'clean-addons-for-elementor' ), '--clad-team-photo-size' );
		Style_Controls::size( $this, 'photo_radius', __( 'Corner radius', 'clean-addons-for-elementor' ), '--clad-team-photo-radius', array( '%', 'px', 'em' ) );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => __( 'Name, role and text', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::typography( $this, 'name_typography', '.clad-team__name', __( 'Name typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'name_color', __( 'Name colour', 'clean-addons-for-elementor' ), '--clad-team-name-color' );
		Style_Controls::typography( $this, 'role_typography', '.clad-team__role', __( 'Role typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'role_color', __( 'Role colour', 'clean-addons-for-elementor' ), '--clad-team-role-color' );
		Style_Controls::typography( $this, 'bio_typography', '.clad-team__bio', __( 'Text typography', 'clean-addons-for-elementor' ) );
		Style_Controls::color( $this, 'bio_color', __( 'Text colour', 'clean-addons-for-elementor' ), '--clad-team-bio-color' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_links',
			array(
				'label' => __( 'Profile links', 'clean-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		Style_Controls::size( $this, 'link_size', __( 'Size', 'clean-addons-for-elementor' ), '--clad-team-link-size' );
		Style_Controls::color( $this, 'link_color', __( 'Icon colour', 'clean-addons-for-elementor' ), '--clad-team-link-ink' );
		Style_Controls::color( $this, 'link_background', __( 'Background', 'clean-addons-for-elementor' ), '--clad-team-link-bg' );
		Style_Controls::color( $this, 'link_hover_color', __( 'Icon colour on hover', 'clean-addons-for-elementor' ), '--clad-team-link-hover-ink' );
		Style_Controls::color( $this, 'link_hover_background', __( 'Background on hover', 'clean-addons-for-elementor' ), '--clad-team-link-hover-bg' );
		$this->end_controls_section();
	}

	/**
	 * Front end and editor preview.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$view     = self::view( is_array( $settings ) ? $settings : array(), (string) $this->get_id() );

		if ( array() === $view['people'] ) {
			$this->render_empty( __( 'Add a person in the Content tab, with at least their name.', 'clean-addons-for-elementor' ) );
			return;
		}
		$size = 'cover' === $view['photo_position'] ? 'medium_large' : 'medium';
		foreach ( $view['people'] as $i => $person ) {
			$view['people'][ $i ]['photo_html'] = self::image_html( $person['photo'], $size );
		}
		$this->render_template( 'team-member', $view );
	}

	/**
	 * Template values from settings. Everything the template prints is whitelisted, text, or a URL
	 * for esc_url().
	 *
	 * @param array<string, mixed> $settings Settings for display.
	 * @param string               $id       Element id.
	 * @return array<string, mixed>
	 */
	public static function view( array $settings, string $id ): array {
		$view = array( 'id' => 'clad-team-' . preg_replace( '/[^a-z0-9]/i', '', $id ) );
		foreach ( self::choices() as $key => $allowed ) {
			$value        = (string) ( $settings[ $key ] ?? '' );
			$view[ $key ] = in_array( $value, $allowed, true ) ? $value : $allowed[0];
		}
		$new_tab              = 'yes' === ( $settings['profiles_new_tab'] ?? '' );
		$view['contact_text'] = 'yes' === ( $settings['contact_text'] ?? '' );

		$people = array();
		foreach ( is_array( $settings['people'] ?? null ) ? $settings['people'] : array() as $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}
			$name = self::text( $raw['name'] ?? '' );
			if ( '' === $name ) {
				continue;
			}
			$link     = is_array( $raw['link'] ?? null ) ? $raw['link'] : array();
			$people[] = array(
				'key'      => preg_replace( '/[^a-z0-9]/i', '', self::text( $raw['_id'] ?? '' ) ),
				'name'     => $name,
				'role'     => self::text( $raw['role'] ?? '' ),
				'bio'      => self::text( $raw['bio'] ?? '' ),
				'photo'    => $raw['photo'] ?? null,
				'url'      => self::url( $link['url'] ?? '' ),
				'external' => ! empty( $link['is_external'] ),
				'nofollow' => ! empty( $link['nofollow'] ),
				'links'    => self::profiles( self::text( $raw['profiles'] ?? '' ), $name, $new_tab ),
			);
		}
		// Written out, email and phone come first, each on its own line above the icons.
		if ( $view['contact_text'] ) {
			$written = static function ( $link ) {
				return '' !== $link['text'];
			};
			foreach ( $people as $i => $person ) {
				$people[ $i ]['links'] = array_merge(
					array_values( array_filter( $person['links'], $written ) ),
					array_values(
						array_filter(
							$person['links'],
							static function ( $link ) use ( $written ) {
								return ! $written( $link );
							}
						)
					)
				);
			}
		}
		$view['people'] = $people;
		return $view;
	}

	/**
	 * Profile links from the lines a person's field holds: each one's address, icon and what a
	 * screen reader hears ("Sam Carter on LinkedIn"), since an icon alone says nothing and a page
	 * of people would otherwise be a row of identical "LinkedIn" links. Lines that aren't an
	 * address, an email address or a phone number are skipped.
	 *
	 * @param string $lines   The field's text.
	 * @param string $name    The person's name.
	 * @param bool   $new_tab Whether profiles open in a new tab (email and phone never do).
	 * @return list<array{href: string, icon: string, label: string, text: string, new_tab: bool}>
	 */
	public static function profiles( string $lines, string $name, bool $new_tab = false ): array {
		$links = array();
		$split = preg_split( '/\R/', $lines );
		foreach ( is_array( $split ) ? $split : array() as $line ) {
			$link = self::profile( trim( $line ), $name );
			if ( null === $link ) {
				continue;
			}
			$link['new_tab'] = $new_tab && 0 === strpos( $link['href'], 'http' );
			if ( $link['new_tab'] ) {
				/* translators: %s: the link's name. */
				$link['label'] = sprintf( __( '%s (opens in a new tab)', 'clean-addons-for-elementor' ), $link['label'] );
			}
			$links[] = $link;
			if ( count( $links ) >= self::MAX_LINKS ) {
				break;
			}
		}
		return $links;
	}

	/**
	 * One profile link, or null when the line is none of: an email address (with or without
	 * `mailto:`), a phone number (with or without `tel:`), a web address (with or without
	 * `https://`).
	 *
	 * @param string $line One line of the field.
	 * @param string $name The person's name.
	 * @return array{href: string, icon: string, label: string, text: string}|null
	 */
	public static function profile( string $line, string $name ): ?array {
		if ( '' === $line ) {
			return null;
		}
		$email = (string) preg_replace( '/^mailto:/i', '', $line );
		if ( is_email( $email ) ) {
			return array(
				'href'  => 'mailto:' . $email,
				'icon'  => 'mail',
				'text'  => $email,
				/* translators: %s: a person's name. */
				'label' => sprintf( __( 'Email %s', 'clean-addons-for-elementor' ), $name ),
			);
		}
		$phone = (string) preg_replace( '/^tel:/i', '', $line );
		if ( preg_match( '/^\+?[\d\s().\/-]+$/', $phone ) && preg_match_all( '/\d/', $phone ) >= 5 ) {
			return array(
				'href'  => 'tel:' . preg_replace( '/[^\d+]/', '', $phone ),
				'icon'  => 'phone',
				'text'  => trim( $phone ),
				/* translators: %s: a person's name. */
				'label' => sprintf( __( 'Call %s', 'clean-addons-for-elementor' ), $name ),
			);
		}
		if ( preg_match( '/\s/', $line ) ) {
			return null;
		}
		$url  = preg_match( '#^[a-z][a-z0-9+.-]*:#i', $line ) ? $line : 'https://' . ltrim( $line, '/' );
		$url  = esc_url_raw( $url, array( 'http', 'https' ) );
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( '' === $url || '' === $host || false === strpos( $host, '.' ) ) {
			return null;
		}
		$host    = (string) preg_replace( '/^(www|m|mobile)\./', '', $host );
		$service = self::service( $host, (string) wp_parse_url( $url, PHP_URL_PATH ) );
		$site    = '' !== $service ? self::service_name( $service ) : $host;
		return array(
			'href'  => $url,
			'icon'  => '' !== $service ? $service : 'link',
			'text'  => '',
			/* translators: 1: a person's name, 2: a site, such as LinkedIn or example.com. */
			'label' => sprintf( __( '%1$s on %2$s', 'clean-addons-for-elementor' ), $name, $site ),
		);
	}

	/**
	 * The Social Icons block's name for the site an address is on, or ''. An address on a site we
	 * don't list whose path starts with "/@" is taken for a Mastodon server, as most are.
	 *
	 * @param string $host Host name, without "www.".
	 * @param string $path Path.
	 */
	public static function service( string $host, string $path ): string {
		foreach ( self::SITES as $site => $service ) {
			if ( $host === $site || substr( $host, -strlen( $site ) - 1 ) === '.' . $site ) {
				return $service;
			}
		}
		return 0 === strpos( $path, '/@' ) ? 'mastodon' : '';
	}

	/**
	 * A site's display name, as the Social Icons block has it ("LinkedIn").
	 *
	 * @param string $service The block's name for the site.
	 */
	private static function service_name( string $service ): string {
		$name = function_exists( 'block_core_social_link_services' ) ? block_core_social_link_services( $service, 'name' ) : '';
		return is_string( $name ) && '' !== $name ? $name : ucfirst( $service );
	}

	/**
	 * An icon's markup: our own phone and plain link, or the Social Icons block's icon for a site,
	 * falling back to the plain link when the block's function or icon isn't there.
	 *
	 * @param string $icon What profile() returned as the icon.
	 */
	public static function icon_html( string $icon ): string {
		if ( isset( self::OWN_ICONS[ $icon ] ) ) {
			return self::OWN_ICONS[ $icon ];
		}
		$svg = function_exists( 'block_core_social_link_services' ) ? block_core_social_link_services( $icon, 'icon' ) : '';
		return is_string( $svg ) && 0 === strpos( $svg, '<svg' ) ? $svg : self::OWN_ICONS['link'];
	}

	/**
	 * What an icon's markup may contain, for wp_kses() in the template.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function icon_kses(): array {
		$shape = array_fill_keys( array( 'd', 'x', 'y', 'width', 'height', 'rx', 'ry', 'cx', 'cy', 'r', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'fill-rule', 'clip-rule', 'transform' ), true );
		return array(
			'svg'    => array_fill_keys( array( 'viewbox', 'width', 'height', 'version', 'xmlns', 'aria-hidden', 'focusable' ), true ),
			'g'      => $shape,
			'path'   => $shape,
			'rect'   => $shape,
			'circle' => $shape,
		);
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
	 * A link target, or '' when empty or unsafe: esc_url_raw() drops `javascript:`, `data:` and
	 * other protocols WordPress doesn't allow (spec §4).
	 *
	 * @param mixed $url Saved URL.
	 */
	private static function url( $url ): string {
		$url = self::text( $url );
		return '' !== $url ? esc_url_raw( $url ) : '';
	}

	/**
	 * A photo from the media library with its srcset, or a plain image for an external or dynamic
	 * URL. Decorative (empty alt): the name below it says who it is.
	 *
	 * @param mixed  $image Saved media setting.
	 * @param string $size  Image size.
	 */
	private static function image_html( $image, string $size ): string {
		if ( ! is_array( $image ) ) {
			return '';
		}
		$id = (int) ( $image['id'] ?? 0 );
		if ( $id > 0 ) {
			$html = wp_get_attachment_image(
				$id,
				$size,
				false,
				array(
					'alt'     => '',
					'loading' => 'lazy',
				)
			);
			if ( '' !== $html ) {
				return $html;
			}
		}
		$url = self::url( $image['url'] ?? '' );
		return '' !== $url ? '<img src="' . esc_url( $url ) . '" alt="" loading="lazy" decoding="async">' : '';
	}

	/**
	 * What a photo's markup may contain, for wp_kses() in the template.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function photo_kses(): array {
		return array(
			'img' => array_fill_keys( array( 'src', 'srcset', 'sizes', 'alt', 'class', 'width', 'height', 'loading', 'decoding', 'fetchpriority' ), true ),
		);
	}

	/**
	 * People a new widget starts with.
	 *
	 * @return list<array<string, mixed>>
	 */
	private static function default_people(): array {
		return array(
			array(
				'name'     => __( 'Sam Carter', 'clean-addons-for-elementor' ),
				'role'     => __( 'Founder', 'clean-addons-for-elementor' ),
				'bio'      => __( 'Started the studio after ten years building sites for local shops.', 'clean-addons-for-elementor' ),
				'profiles' => "https://www.linkedin.com/\nsam@example.com",
			),
			array(
				'name'     => __( 'Alex Morgan', 'clean-addons-for-elementor' ),
				'role'     => __( 'Head of design', 'clean-addons-for-elementor' ),
				'bio'      => __( 'Turns rough ideas into calm, clear pages.', 'clean-addons-for-elementor' ),
				'profiles' => "https://www.linkedin.com/\nhttps://dribbble.com/",
			),
			array(
				'name'     => __( 'Jordan Lee', 'clean-addons-for-elementor' ),
				'role'     => __( 'Lead developer', 'clean-addons-for-elementor' ),
				'bio'      => __( 'Keeps every site quick, tested and readable by everyone.', 'clean-addons-for-elementor' ),
				'profiles' => "https://www.linkedin.com/\nhttps://github.com/",
			),
		);
	}
}
