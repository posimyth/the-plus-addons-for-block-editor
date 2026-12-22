<?php
/**
 * Tp Import Media.
 *
 * @package ThePluginAddonsForBlockEditor
 */

// phpcs:disable WordPress.Files.FileName

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Import Media.
 *
 * @since 1.1.0
 */
class Tpgb_Import_Images {

	/**
	 * Replaced images IDs.
	 *
	 * The old attachment ID and the new attachment ID generated after the import.
	 *
	 * @since 1.1.0
	 * @access private
	 *
	 * @var array
	 */
	private static $new_image_ids = array();

	/**
	 * Get attachment url image hash sha1.
	 *
	 * Retrieve the sha1 hash of the image URL.
	 *
	 * @since 1.1.0
	 * @access private
	 *
	 * @param string $attachment_url The attachment URL.
	 */
	private static function get_attachment_url_hash_image( $attachment_url ) {
		return sha1( $attachment_url );
	}

	/**
	 * Media Import image.
	 *
	 * Import a single image from a remote server, upload the image WordPress
	 * uploads folder, create a new attachment in the database and updates the
	 * attachment metadata.
	 *
	 * @since 1.1.3
	 * @access public
	 *
	 * @param array $attachment The attachment.
	 */
	public static function media_import( $attachment ) {
		$stored_image = self::get_store_image_saved( $attachment );

		if ( $stored_image ) {
			return $stored_image;
		}

		// Extract the file name and extension from the url.
		$file_name = basename( wp_parse_url( $attachment['url'], PHP_URL_PATH ) );

		// Images only, and a bounded number per request.
		$check = wp_check_filetype( $file_name );
		if ( empty( $check['type'] ) || 0 !== strpos( $check['type'], 'image/' ) ) {
			return $attachment;
		}
		static $imported = 0;
		if ( ++$imported > 100 ) {
			return $attachment;
		}

		$response = wp_safe_remote_get( $attachment['url'], array( 'timeout' => 15 ) );

		// Keep the original link when the download fails (error page, login wall, unreachable host).
		if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return $attachment;
		}

		$file_content = wp_remote_retrieve_body( $response );

		// Empty or larger than 10 MB.
		if ( empty( $file_content ) || strlen( $file_content ) > 10 * MB_IN_BYTES ) {
			return $attachment;
		}

		$upload_data = wp_upload_bits( $file_name, null, $file_content );
		if ( ! empty( $upload_data['error'] ) ) {
			return $attachment;
		}

		// A 200 response can still be a web page, so check the file really is an image.
		if ( 'image/svg+xml' !== $check['type'] && ! wp_get_image_mime( $upload_data['file'] ) ) {
			wp_delete_file( $upload_data['file'] );
			return $attachment;
		}

		$post_image = array(
			'post_title' => $file_name,
			'guid'       => isset( $upload_data['url'] ) ? $upload_data['url'] : '',
		);

		$info = wp_check_filetype( $upload_data['file'] );
		if ( ! empty( $info ) ) {
			$post_image['post_mime_type'] = $info['type'];
		} else {
			return $attachment;
		}

		$post_id = wp_insert_attachment( $post_image, $upload_data['file'] );

		// On REST requests.
		if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
			require_once ABSPATH . '/wp-admin/includes/image.php';
		}

		if ( ! function_exists( 'wp_read_video_metadata' ) ) {
			require_once ABSPATH . '/wp-admin/includes/media.php';
		}

		wp_update_attachment_metadata(
			$post_id,
			wp_generate_attachment_metadata( $post_id, $upload_data['file'] )
		);
		update_post_meta( $post_id, 'tpgb_source_image_key', self::get_attachment_url_hash_image( $attachment['url'] ) );

		$new_attachment_img = array(
			'id'  => $post_id,
			'url' => $upload_data['url'],
		);
		if ( isset( $attachment['id'] ) ) {
			self::$new_image_ids[ $attachment['id'] ] = $new_attachment_img;
		}
		return $new_attachment_img;
	}

	/**
	 * Get store saved image.
	 *
	 * Retrieve new image ID, if the image has a new ID after the import.
	 *
	 * @since 1.1.0
	 * @access private
	 *
	 * @param array $attachment The attachment.
	 */
	private static function get_store_image_saved( $attachment ) {
		global $wpdb;

		if ( isset( $attachment['id'] ) && isset( self::$new_image_ids[ $attachment['id'] ] ) ) {
			return self::$new_image_ids[ $attachment['id'] ];
		}

		$post_id = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			$wpdb->prepare(
				'SELECT `post_id` FROM `' . $wpdb->postmeta . '` WHERE `meta_key` = \'tpgb_source_image_key\' AND `meta_value` = %s
				;',
				self::get_attachment_url_hash_image( $attachment['url'] )
			)
		);

		if ( ! empty( $post_id ) ) {
			$new_attachment_img = array(
				'id'  => $post_id,
				'url' => wp_get_attachment_url( $post_id ),
			);
			if ( isset( $attachment['id'] ) ) {
				self::$new_image_ids[ $attachment['id'] ] = $new_attachment_img;
			}
			return $new_attachment_img;
		}

		return false;
	}

	/**
	 * Import images Constructor.
	 *
	 * @since 1.1.0
	 * @access public
	 */
	public function __construct() {
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		WP_Filesystem();
	}
}
