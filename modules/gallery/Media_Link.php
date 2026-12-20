<?php
/**
 * The gallery's link per image: a "Gallery link" field on images in the media library, where
 * WordPress keeps what belongs to an image (its alternative text, caption, description). A gallery
 * set to its images' own links leads each image there.
 *
 * @package CleanAddons
 */

namespace CleanAddons\Modules\Gallery;

defined( 'ABSPATH' ) || exit;

/**
 * Adds and saves the field.
 */
class Media_Link {

	/** Where the address is kept, on the attachment. */
	public const META = '_clad_gallery_link';

	/** The field's name in the form: WordPress leaves out fields whose name starts with an underscore. */
	public const FIELD = 'clad_gallery_link';

	/**
	 * Hooked by the registry on `init`, while the gallery is enabled.
	 */
	public function register_hooks(): void {
		add_filter( 'attachment_fields_to_edit', array( $this, 'field' ), 10, 2 );
		add_filter( 'attachment_fields_to_save', array( $this, 'save' ), 10, 2 );
	}

	/**
	 * The field, on images only. WordPress prints it in the attachment's details, in the media
	 * library and in the media window Elementor opens.
	 *
	 * @param mixed         $fields     Fields WordPress shows (an array, unless another filter broke it).
	 * @param \WP_Post|null $attachment The attachment.
	 * @return mixed
	 */
	public function field( $fields, $attachment ) {
		if ( ! is_array( $fields ) || ! $attachment instanceof \WP_Post || ! wp_attachment_is_image( $attachment ) ) {
			return $fields;
		}
		$fields[ self::FIELD ] = array(
			'label' => __( 'Gallery link', 'clean-addons-for-elementor' ),
			'input' => 'text',
			'value' => esc_url( (string) get_post_meta( $attachment->ID, self::META, true ) ),
			'helps' => __( 'Where this image leads in a Clean Addons gallery set to each image\'s own link.', 'clean-addons-for-elementor' ),
		);
		return $fields;
	}

	/**
	 * Saves the field. WordPress has already checked that the user may edit the attachment, and
	 * its nonce, before this filter runs.
	 *
	 * @param mixed $post       The attachment's post data (an array).
	 * @param mixed $attachment The fields sent (an array).
	 * @return mixed
	 */
	public function save( $post, $attachment ) {
		$id = is_array( $post ) && isset( $post['ID'] ) ? (int) $post['ID'] : 0;
		if ( $id <= 0 || ! is_array( $attachment ) || ! array_key_exists( self::FIELD, $attachment ) || ! current_user_can( 'edit_post', $id ) ) {
			return $post;
		}
		$url = esc_url_raw( trim( (string) wp_unslash( $attachment[ self::FIELD ] ) ) );
		if ( '' === $url ) {
			delete_post_meta( $id, self::META );
		} else {
			update_post_meta( $id, self::META, $url );
		}
		return $post;
	}
}
