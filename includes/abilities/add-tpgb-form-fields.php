<?php
/**
 * Abilities: Add Nexter Blocks Form Field child blocks (tpgb/tp-form-*).
 *
 * Registers 9 abilities — one for each form field type:
 *   - tpgb/tp-form-name-field
 *   - tpgb/tp-form-email-field
 *   - tpgb/tp-form-number-field
 *   - tpgb/tp-form-message-field (textarea)
 *   - tpgb/tp-form-option-field (select)
 *   - tpgb/tp-form-checkbox-button
 *   - tpgb/tp-form-radio-button
 *   - tpgb/tp-form-hidden-field
 *   - tpgb/tp-form-submit-button
 *
 * @package The_Plus_Addons_For_Block_Editor
 * @since   1.3.0
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// -------------------------------------------------------------------------
// SHARED HELPERS
// -------------------------------------------------------------------------

/**
 * Permission callback shared by every form-field ability.
 *
 * @param array|null $input Ability input arguments.
 * @return bool True when the current user may edit posts (and target post if given).
 */
function tpgb_mcp_formfield_permission( ?array $input = null ): bool {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return false; }
	$post_id = absint( $input['post_id'] ?? 0 );
	if ( $post_id > 0 && ! current_user_can( 'edit_post', $post_id ) ) {
		return false; }
	return true;
}

// -------------------------------------------------------------------------
// SAVED MARKUP (mirrors each child block's JS save()).
// -------------------------------------------------------------------------
// Form fields are STATIC blocks: their render callbacks return the saved
// innerHTML, and block_Wrap_Render() early-returns on empty content. An
// attributes-only insert therefore renders blank. These helpers rebuild the
// exact save() output so the field shows on the front end and stays valid
// in the editor.

/**
 * Escape a value for an HTML attribute.
 *
 * @param mixed $value Raw value.
 * @return string Escaped value.
 */
function tpgb_mcp_ff_attr( $value ): string {
	if ( is_bool( $value ) ) {
		return $value ? 'true' : 'false';
	}
	return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' );
}

/**
 * Escape a value for an HTML text node.
 *
 * @param mixed $value Raw value.
 * @return string Escaped text.
 */
function tpgb_mcp_ff_text( $value ): string {
	return htmlspecialchars( (string) $value, ENT_NOQUOTES, 'UTF-8' );
}

/**
 * Build the outer wrapper class (classnames() semantics: base string kept verbatim).
 *
 * @param string $base  Base class string from save().
 * @param array  $attrs Block attributes.
 * @return string Class attribute value.
 */
function tpgb_mcp_ff_class( string $base, array $attrs ): string {
	if ( ! empty( $attrs['saveGlobalStyleClass'] ) ) {
		$base .= ' tpgb-block-' . $attrs['saveGlobalStyleClass'];
	}
	return $base;
}

/**
 * Conditional-logic data attribute (only when condEnable and condRule.src are set).
 *
 * @param array $attrs Block attributes.
 * @return string Attribute string with leading space, or empty.
 */
function tpgb_mcp_ff_cond( array $attrs ): string {
	if ( ! empty( $attrs['condEnable'] ) && ! empty( $attrs['condRule'] ) && is_array( $attrs['condRule'] ) && ! empty( $attrs['condRule']['src'] ) ) {
		$json = wp_json_encode( $attrs['condRule'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		return ' data-nxt-cond="' . tpgb_mcp_ff_attr( $json ) . '"';
	}
	return '';
}

/**
 * Required-state attributes shared by inputs: data-required + boolean required.
 *
 * @param bool $req Required toggle.
 * @return string Attribute string with leading space.
 */
function tpgb_mcp_ff_req( bool $req ): string {
	return ' data-required="' . ( $req ? 'true' : 'false' ) . '"' . ( $req ? ' required' : '' );
}

/**
 * Help text span (rendered at top/bottom when hlpTxt is on).
 *
 * @param array  $attrs Block attributes.
 * @param string $where 'top' or 'bottom'.
 * @return string Markup or empty.
 */
function tpgb_mcp_ff_help( array $attrs, string $where ): string {
	if ( empty( $attrs['hlpTxt'] ) || ( $attrs['descPoss'] ?? 'top' ) !== $where ) {
		return '';
	}
	return '<span class="nxt-help-text">' . tpgb_mcp_ff_text( $attrs['desctxt'] ?? '' ) . '</span>';
}

/**
 * Label rendered via RichText.Content (value is raw HTML).
 *
 * @param string $class Base class.
 * @param array  $attrs Block attributes.
 * @return string Label markup.
 */
function tpgb_mcp_ff_label( string $class, array $attrs ): string {
	$cls = $class . ' ' . ( ! empty( $attrs['reqTgl'] ) ? 'required' : '' );
	return '<label class="' . tpgb_mcp_ff_attr( $cls ) . '">' . (string) ( $attrs['labelss'] ?? '' ) . '</label>';
}

/**
 * Placeholder icon for text-like inputs.
 *
 * @param string $type  Icon type (none|fontAwsome|image).
 * @param string $icon  Font Awesome class.
 * @param mixed  $image Image attribute ({url}).
 * @param bool   $wrap  Wrap each icon in span.nxt-inner-icon-wrap (number field).
 * @param bool   $need_icon For fontAwsome, require icon class to render the span.
 * @return string Markup or empty.
 */
function tpgb_mcp_ff_icon( string $type, string $icon, $image, bool $wrap, bool $need_icon ): string {
	$img_url = ( is_array( $image ) && ! empty( $image['url'] ) ) ? (string) $image['url'] : '';
	$show    = 'none' !== $type && ( ( 'fontAwsome' === $type && ( ! $need_icon || '' !== $icon ) ) || ( 'image' === $type && '' !== $img_url ) );
	if ( ! $show ) {
		return '';
	}
	$inner = '';
	if ( 'fontAwsome' === $type && '' !== $icon ) {
		$inner = '<i class="' . tpgb_mcp_ff_attr( 'nxt-inner-icon ' . $icon ) . '"></i>';
	} elseif ( 'image' === $type && '' !== $img_url ) {
		$inner = '<img class="nxt-icon" src="' . tpgb_mcp_ff_attr( $img_url ) . '" alt="icon"/>';
	}
	if ( $wrap && '' !== $inner ) {
		$inner = '<span class="nxt-inner-icon-wrap">' . $inner . '</span>';
	}
	return '<span class="nxt-placeholder-icon">' . $inner . '</span>';
}

/**
 * Normalise a label/value the way save() does: whitespace runs to "-", lower-cased.
 *
 * @param string $value Raw string.
 * @return string Slug-like string.
 */
function tpgb_mcp_ff_slug( string $value ): string {
	$value = (string) preg_replace( '/\s+/u', '-', $value );
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $value, 'UTF-8' ) : strtolower( $value );
}

/**
 * Render the saved markup for a form-field block.
 *
 * @param string $block_name Block name.
 * @param array  $attrs      Block attributes as stored.
 * @return string Saved HTML, or empty string for unknown blocks.
 */
function tpgb_mcp_formfield_render_html( string $block_name, array $attrs ): string {
	// save() receives attributes with block.json defaults applied.
	$type = WP_Block_Type_Registry::get_instance()->get_registered( $block_name );
	if ( $type ) {
		$attrs = $type->prepare_attributes_for_render( $attrs );
	}

	$id   = (string) ( $attrs['block_id'] ?? '' );
	$req  = ! empty( $attrs['reqTgl'] );
	$cond = tpgb_mcp_ff_cond( $attrs );
	$opts = ( isset( $attrs['fldOptions'] ) && is_array( $attrs['fldOptions'] ) ) ? $attrs['fldOptions'] : array();

	switch ( $block_name ) {
		case 'tpgb/tp-form-name-field':
			$html  = '<div class="' . tpgb_mcp_ff_attr( tpgb_mcp_ff_class( 'tp-form-name-field tpgb-block-' . $id, $attrs ) ) . '"' . $cond . '>';
			$html .= '<div class="nxt-name-input">' . tpgb_mcp_ff_label( 'nxt-name-label', $attrs ) . tpgb_mcp_ff_help( $attrs, 'top' );
			$html .= '<div class="nxt-input-container">' . tpgb_mcp_ff_icon( (string) ( $attrs['nameIconType'] ?? 'none' ), (string) ( $attrs['nameIcons'] ?? '' ), $attrs['nameImage'] ?? null, false, false );
			$html .= '<input class="nxt-name-richtext" type="text" placeholder="' . tpgb_mcp_ff_attr( $attrs['placeholder'] ?? '' ) . '" data-required="' . ( $req ? 'true' : 'false' ) . '" autocomplete="' . tpgb_mcp_ff_attr( $attrs['autoComplete'] ?? '' ) . '" name="text-field"';
			if ( isset( $attrs['maxAlphabets'] ) && ! is_array( $attrs['maxAlphabets'] ) ) {
				$html .= ' maxlength="' . tpgb_mcp_ff_attr( $attrs['maxAlphabets'] ) . '"';
			}
			$html .= ( $req ? ' required' : '' ) . '/></div>';
			$html .= tpgb_mcp_ff_help( $attrs, 'bottom' );
			$html .= '<span class="nxt-error-show" data-error-message="' . tpgb_mcp_ff_attr( $attrs['error'] ?? '' ) . '" data-name-validation="' . tpgb_mcp_ff_attr( ! empty( $attrs['valName'] ) ) . '"></span>';
			return $html . '</div></div>';

		case 'tpgb/tp-form-email-field':
			$html  = '<div class="' . tpgb_mcp_ff_attr( tpgb_mcp_ff_class( 'tp-form-email-field tpgb-block-' . $id . ' ', $attrs ) ) . '"' . $cond . '>';
			$html .= '<div class="nxt-email-input">' . tpgb_mcp_ff_label( 'nxt-email-label', $attrs ) . tpgb_mcp_ff_help( $attrs, 'top' );
			$html .= '<div class="nxt-input-container">' . tpgb_mcp_ff_icon( (string) ( $attrs['iconType'] ?? 'none' ), (string) ( $attrs['icons'] ?? '' ), $attrs['ButtonImage'] ?? null, false, true );
			$html .= '<input type="email" placeholder="' . tpgb_mcp_ff_attr( $attrs['placeholder'] ?? '' ) . '" class="nxt-email-richtext" data-required="' . ( $req ? 'true' : 'false' ) . '" autocomplete="' . tpgb_mcp_ff_attr( $attrs['autoComplete'] ?? '' ) . '" name="email"' . ( $req ? ' required' : '' ) . '/></div>';
			$html .= tpgb_mcp_ff_help( $attrs, 'bottom' );
			$html .= '<span class="nxt-error-email" data-error-message="' . tpgb_mcp_ff_attr( $attrs['error'] ?? '' ) . '"></span>';
			return $html . '</div></div>';

		case 'tpgb/tp-form-number-field':
			$html  = '<div class="' . tpgb_mcp_ff_attr( tpgb_mcp_ff_class( 'nxt-number-field tpgb-block-' . $id . ' ', $attrs ) ) . '"' . $cond . '>';
			$html .= '<div class="nxt-number-input">' . tpgb_mcp_ff_label( 'nxt-number-label', $attrs ) . tpgb_mcp_ff_help( $attrs, 'top' );
			$html .= '<div class="nxt-input-container">' . tpgb_mcp_ff_icon( (string) ( $attrs['numIconType'] ?? 'none' ), (string) ( $attrs['numIcons'] ?? '' ), $attrs['numImage'] ?? null, true, true );
			$html .= '<input type="number" placeholder="' . tpgb_mcp_ff_attr( $attrs['placeholder'] ?? '' ) . '" class="nxt-number-richtext"';
			foreach ( array( 'max' => 'maxNum', 'min' => 'minNum' ) as $html_attr => $key ) {
				if ( isset( $attrs[ $key ] ) && ! is_array( $attrs[ $key ] ) ) {
					$html .= ' ' . $html_attr . '="' . tpgb_mcp_ff_attr( $attrs[ $key ] ) . '"';
				}
			}
			$html .= ' name="number" data-required="' . ( $req ? 'true' : 'false' ) . '" oninput="javascript: if (this.value.length &gt; this.maxLength) this.value = this.value.slice(0, this.maxLength);"';
			if ( isset( $attrs['maxCount'] ) && ! is_array( $attrs['maxCount'] ) ) {
				$html .= ' maxlength="' . tpgb_mcp_ff_attr( $attrs['maxCount'] ) . '"';
			}
			$html .= ( $req ? ' required' : '' ) . '/></div>';
			$html .= tpgb_mcp_ff_help( $attrs, 'bottom' );
			$html .= '<span class="nxt-error-number" data-error-message="' . tpgb_mcp_ff_attr( $attrs['error'] ?? '' ) . '"></span>';
			return $html . '</div></div>';

		case 'tpgb/tp-form-message-field':
			$placeholder = ! empty( $attrs['placeholder'] ) ? $attrs['placeholder'] : 'Message';
			$autocomp    = ! empty( $attrs['autoComplete'] ) ? $attrs['autoComplete'] : 'off';
			$html        = '<div class="' . tpgb_mcp_ff_attr( tpgb_mcp_ff_class( 'tp-form-message-field tpgb-block-' . $id . ' ', $attrs ) ) . '"' . $cond . '>';
			$html       .= '<div class="nxt-message-input">' . tpgb_mcp_ff_label( 'nxt-message-label', $attrs ) . tpgb_mcp_ff_help( $attrs, 'top' );
			$html       .= '<textarea placeholder="' . tpgb_mcp_ff_attr( $placeholder ) . '" class="nxt-message-richtext" data-required="' . ( $req ? 'true' : 'false' ) . '" autocomplete="' . tpgb_mcp_ff_attr( $autocomp ) . '"';
			if ( isset( $attrs['lineNum'] ) && ! is_array( $attrs['lineNum'] ) ) {
				$html .= ' rows="' . tpgb_mcp_ff_attr( $attrs['lineNum'] ) . '"';
			}
			$html .= ' name="message"';
			if ( isset( $attrs['UniqueId'] ) && ! is_array( $attrs['UniqueId'] ) ) {
				$html .= ' data-item-id="' . tpgb_mcp_ff_attr( $attrs['UniqueId'] ) . '"';
			}
			$html .= ( $req ? ' required' : '' ) . '></textarea>';
			$html .= tpgb_mcp_ff_help( $attrs, 'bottom' );
			$html .= '<span class="nxt-message-error" data-error-message="' . tpgb_mcp_ff_attr( $attrs['error'] ?? '' ) . '"></span>';
			return $html . '</div></div>';

		case 'tpgb/tp-form-option-field':
			$html = '<div class="' . tpgb_mcp_ff_attr( tpgb_mcp_ff_class( 'nxt-form-option tpgb-block-' . $id . ' ', $attrs ) ) . '"' . $cond . '>';
			if ( count( $opts ) > 0 ) {
				$html .= '<div class="nxt-option-container">' . tpgb_mcp_ff_label( 'nxt-option-label', $attrs ) . tpgb_mcp_ff_help( $attrs, 'top' );
				$html .= '<select class="nxt-option-field"' . tpgb_mcp_ff_req( $req ) . ' name="select">';
				foreach ( $opts as $opt ) {
					$html .= '<option value="' . tpgb_mcp_ff_attr( $opt['fldValue'] ?? '' ) . '">' . tpgb_mcp_ff_text( $opt['fldLabel'] ?? '' ) . '</option>';
				}
				$html .= '</select>' . tpgb_mcp_ff_help( $attrs, 'bottom' ) . '</div>';
			}
			$html .= '<span class="nxt-error-select" data-error-message="' . tpgb_mcp_ff_attr( $attrs['error'] ?? '' ) . '"></span>';
			return $html . '</div>';

		case 'tpgb/tp-form-checkbox-button':
		case 'tpgb/tp-form-radio-button':
			$is_cb  = 'tpgb/tp-form-checkbox-button' === $block_name;
			$prefix = $is_cb ? 'check' : 'radio';
			$base   = $is_cb ? 'tp-form-checkbox-button tpgb-block-' . $id : 'tp-form-radio-button tpgb-block-' . $id . ' ';
			$html   = '<div class="' . tpgb_mcp_ff_attr( tpgb_mcp_ff_class( $base, $attrs ) ) . '"' . $cond . '>';
			$html  .= tpgb_mcp_ff_label( 'nxt-' . $prefix . '-title-label', $attrs );
			$html  .= '<div class="' . tpgb_mcp_ff_attr( 'nxt-' . $prefix . '-box ' . ( $attrs['optPos'] ?? '' ) . ' ' . ( $attrs['bRadius'] ?? '' ) ) . '">' . tpgb_mcp_ff_help( $attrs, 'top' );
			foreach ( array_values( $opts ) as $i => $opt ) {
				$label = (string) ( $opt['fldLabel'] ?? '' );
				$value = (string) ( $opt['fldValue'] ?? '' );
				$fid   = ( $is_cb ? 'checkbox' : 'radio' ) . tpgb_mcp_ff_slug( $label ) . $i . $id;
				if ( $is_cb ) {
					$html .= '<div class="nxt-checkbox-list"><input class="nxt-check-richtext" type="checkbox" id="' . tpgb_mcp_ff_attr( $fid ) . '" value="' . tpgb_mcp_ff_attr( tpgb_mcp_ff_slug( $value ) ) . '"' . tpgb_mcp_ff_req( $req ) . ' name="checkbox"/>';
					$html .= '<label class="nxt-check-label" for="' . tpgb_mcp_ff_attr( $fid ) . '">' . tpgb_mcp_ff_text( $label ) . '</label></div>';
				} else {
					$html .= '<div class="nxt-radio-list"><input class="nxt-radio-richtext" type="radio" id="' . tpgb_mcp_ff_attr( $fid ) . '" name="' . tpgb_mcp_ff_attr( 'radio-group' . $id ) . '" value="' . tpgb_mcp_ff_attr( $value ) . '"' . tpgb_mcp_ff_req( $req ) . '/>';
					$html .= '<label class="nxt-radio-label" for="' . tpgb_mcp_ff_attr( $fid ) . '">' . tpgb_mcp_ff_text( $label ) . '</label></div>';
				}
			}
			$html .= tpgb_mcp_ff_help( $attrs, 'bottom' ) . '</div>';
			$html .= '<span class="nxt-error-' . ( $is_cb ? 'checkbox' : 'radiobox' ) . '" data-error-message="' . tpgb_mcp_ff_attr( $attrs['error'] ?? '' ) . '"></span>';
			return $html . '</div>';

		case 'tpgb/tp-form-hidden-field':
			$html  = '<div class="' . tpgb_mcp_ff_attr( tpgb_mcp_ff_class( 'tp-form-hidden-field tpgb-block-' . $id . ' ', $attrs ) ) . '">';
			$html .= '<div class="nxt-hidden-input"><input class="hidden-richtext" type="hidden"';
			if ( isset( $attrs['actualValue'] ) && ! is_array( $attrs['actualValue'] ) ) {
				$html .= ' value="' . tpgb_mcp_ff_attr( $attrs['actualValue'] ) . '"';
			}
			return $html . '/></div></div>';

		case 'tpgb/tp-form-submit-button':
			$btype   = (string) ( $attrs['ButtonType'] ?? 'none' );
			$bicon   = (string) ( $attrs['ButtonIcon'] ?? '' );
			$bimg    = ( isset( $attrs['ButtonImage'] ) && is_array( $attrs['ButtonImage'] ) && ! empty( $attrs['ButtonImage']['url'] ) ) ? (string) $attrs['ButtonImage']['url'] : '';
			$bsvg    = ( isset( $attrs['svgIcon'] ) && is_array( $attrs['svgIcon'] ) && ! empty( $attrs['svgIcon']['url'] ) ) ? (string) $attrs['svgIcon']['url'] : '';
			$layout  = ! empty( $attrs['isInline'] ) ? 'nxt-btn-inline' : 'nxt-btn-block';
			$form_id = ! empty( $attrs['parentFormId'] ) ? ' id="' . tpgb_mcp_ff_attr( $attrs['parentFormId'] ) . '"' : '';
			$html    = '<div class="' . tpgb_mcp_ff_attr( tpgb_mcp_ff_class( 'nxt-submit-button tpgb-block-' . $id . ' ' . $layout, $attrs ) ) . '">';
			$html   .= '<button type="submit" class="nxt-submit"' . $form_id . '>';
			if ( 'none' !== $btype && ( ( 'fontAwsome' === $btype && '' !== $bicon ) || ( 'image' === $btype && '' !== $bimg ) || ( 'svg' === $btype && '' !== $bsvg ) ) ) {
				$html .= '<span class="nxt-button-svg ">';
				if ( 'fontAwsome' === $btype ) {
					$html .= '<i class="' . tpgb_mcp_ff_attr( 'nxt-btn-symbol ' . $bicon ) . '"></i>';
				} elseif ( 'image' === $btype ) {
					$html .= '<img class="nxt-btn-symbol" src="' . tpgb_mcp_ff_attr( $bimg ) . '" alt="Button Icon"/>';
				} else {
					$html .= '<div class="tpgb-draw-svg" data-id="' . tpgb_mcp_ff_attr( 'service-svg-' . $id ) . '" data-type="delayed" data-duration="1"';
					foreach ( array( 'data-stroke' => 'headSvgColor', 'data-fillcolor' => 'headSvgfill', 'data-strokecolorhover' => 'svgstroHov', 'data-fillcolorhover' => 'svgfillHov' ) as $html_attr => $key ) {
						if ( isset( $attrs[ $key ] ) && ! is_array( $attrs[ $key ] ) ) {
							$html .= ' ' . $html_attr . '="' . tpgb_mcp_ff_attr( $attrs[ $key ] ) . '"';
						}
					}
					$html .= ' data-fillenable="yes"><object id="' . tpgb_mcp_ff_attr( 'service-svg-' . $id ) . '" type="image/svg+xml" data="' . tpgb_mcp_ff_attr( $bsvg ) . '" aria-label="icon"></object></div>';
				}
				$html .= '</span>';
			}
			$html .= '<span class="nxt-btn-text">' . tpgb_mcp_ff_text( $attrs['labelss'] ?? '' ) . '</span><span class="nxt-loader"></span></button>';
			return $html . '</div>';
	}

	return '';
}

/**
 * Insert a form-field block into the page or parent container.
 * To place inside a tp-form-block container, pass parent_block_id.
 *
 * @param array  $input      Ability input arguments.
 * @param string $block_name Block type, e.g. 'tpgb/tp-form-name-field'.
 * @param array  $attrs      Block attributes built so far.
 * @return array Ability result, or array with `error` key on failure.
 */
function tpgb_mcp_insert_formfield( array $input, string $block_name, array $attrs ): array {
	$post_id  = absint( $input['post_id'] ?? 0 );
	$position = intval( $input['position'] ?? -1 );

	if ( $post_id <= 0 ) {
		return array( 'error' => new WP_Error( 'missing_params', __( 'post_id is required.', 'the-plus-addons-for-block-editor' ) ) );
	}

	$post = get_post( $post_id );
	if ( ! $post instanceof WP_Post ) {
		return array( 'error' => new WP_Error( 'invalid_post', __( 'Target post not found.', 'the-plus-addons-for-block-editor' ) ) );
	}

	if ( ! tpgb_mcp_has_registered_block( $block_name ) ) {
		return array(
			'error' => new WP_Error(
				'block_missing',
				sprintf(
					/* translators: %s: block name. */
					__( '%s is not registered.', 'the-plus-addons-for-block-editor' ),
					$block_name
				)
			),
		);
	}

	$blocks = tpgb_mcp_get_blocks( $post_id );
	if ( is_wp_error( $blocks ) ) {
		return array( 'error' => $blocks ); }

	$block = tpgb_mcp_build_block( $block_name, $attrs );

	// Static blocks: store the save() markup so the field renders (and validates in the editor).
	$html = tpgb_mcp_formfield_render_html( $block_name, $attrs );
	if ( '' !== $html ) {
		$block['innerHTML']    = $html;
		$block['innerContent'] = array( $html );
	}

	$parent_id = ! empty( $input['parent_block_id'] ) ? sanitize_text_field( $input['parent_block_id'] ) : '';
	if ( '' !== $parent_id ) {
		if ( ! tpgb_mcp_insert_inner_block( $blocks, $parent_id, $block, $position ) ) {
			return array( 'error' => new WP_Error( 'parent_not_found', __( 'Parent block not found.', 'the-plus-addons-for-block-editor' ) ) );
		}
	} else {
		tpgb_mcp_insert_block( $blocks, $block, $position );
	}

	$save_result = tpgb_mcp_save_blocks( $post_id, $blocks );
	if ( is_wp_error( $save_result ) ) {
		return array( 'error' => $save_result ); }

	return array(
		'block_id'   => $attrs['block_id'],
		'block_name' => $block_name,
		'post_id'    => $post_id,
	);
}

/**
 * Shared output schema declaration for every form-field ability.
 *
 * @return array JSON-schema describing the ability output payload.
 */
function tpgb_mcp_formfield_output_schema(): array {
	return array(
		'type'       => 'object',
		'properties' => array(
			'block_id'   => array( 'type' => 'string' ),
			'block_name' => array( 'type' => 'string' ),
			'post_id'    => array( 'type' => 'integer' ),
		),
	);
}

// -------------------------------------------------------------------------
// 1. NAME FIELD (tpgb/tp-form-name-field).
// -------------------------------------------------------------------------

wp_register_ability(
	'nexter-blocks/add-tpgb-form-name-field',
	array(
		'label'               => __( 'Add Form Name Field', 'the-plus-addons-for-block-editor' ),
		'description'         => __( 'Adds a text input field for names inside a Nexter Form Block. Must be placed inside tpgb/tp-form-block using parent_block_id.', 'the-plus-addons-for-block-editor' ),
		'category'            => 'nexter-blocks',
		'input_schema'        => array(
			'type'                 => 'object',
			'properties'           => array(
				'post_id'          => array( 'type' => 'integer' ),
				'position'         => array(
					'type'    => 'integer',
					'default' => -1,
				),
				'parent_block_id'  => array(
					'type'        => 'string',
					'default'     => '',
					'description' => 'block_id of parent tpgb/tp-form-block. REQUIRED for form fields.',
				),
				'label'            => array(
					'type'    => 'string',
					'default' => 'Name',
				),
				'placeholder'      => array(
					'type'    => 'string',
					'default' => 'Name',
				),
				'required'         => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'errorMsg'         => array(
					'type'    => 'string',
					'default' => 'This field is required.',
				),
				'autoComplete'     => array(
					'type'    => 'string',
					'enum'    => array( 'off', 'on', 'name', 'given-name', 'family-name' ),
					'default' => 'off',
				),
				'validateName'     => array(
					'type'        => 'boolean',
					'default'     => false,
					'description' => 'Only allow alphabetic characters.',
				),
				'maxAlphabets'     => array(
					'type'        => 'integer',
					'default'     => 0,
					'description' => 'Max character count.',
				),
				'iconType'         => array(
					'type'    => 'string',
					'enum'    => array( 'none', 'icon', 'image' ),
					'default' => 'none',
				),
				'icon'             => array(
					'type'        => 'string',
					'default'     => '',
					'description' => 'Font Awesome class when iconType is "icon".',
				),
				'iconImageUrl'     => array(
					'type'        => 'string',
					'default'     => '',
					'description' => 'Image URL when iconType is "image".',
				),
				'iconColor'        => array(
					'type'    => 'string',
					'default' => '',
				),
				'iconHoverColor'   => array(
					'type'    => 'string',
					'default' => '',
				),
				'showHelpText'     => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'helpText'         => array(
					'type'    => 'string',
					'default' => 'Description',
				),
				'helpTextPosition' => array(
					'type'    => 'string',
					'enum'    => array( 'top', 'bottom' ),
					'default' => 'top',
				),
				'fieldSize'        => array(
					'type'    => 'string',
					'enum'    => array( '', 'small', 'medium', 'large', 'full' ),
					'default' => '',
				),
			),
			'required'             => array( 'post_id', 'parent_block_id' ),
			'additionalProperties' => false,
		),
		'output_schema'       => tpgb_mcp_formfield_output_schema(),
		'execute_callback'    => 'tpgb_mcp_add_form_name_field',
		'permission_callback' => 'tpgb_mcp_formfield_permission',
		'meta'                => array(
			'show_in_rest' => true,
			'mcp'          => array(
				'public' => true,
				'type'   => 'tool',
			),
		),
	)
);

/**
 * Execute callback: insert a tpgb/tp-form-name-field block.
 *
 * @param array $input Ability input arguments.
 * @return array|WP_Error Ability result or error on failure.
 */
function tpgb_mcp_add_form_name_field( array $input ) {
	$attrs = array( 'block_id' => tpgb_mcp_generate_block_id() );

	if ( ! empty( $input['label'] ) && 'Name' !== $input['label'] ) {
		$attrs['labelss'] = sanitize_text_field( $input['label'] ); }
	if ( ! empty( $input['placeholder'] ) && 'Name' !== $input['placeholder'] ) {
		$attrs['placeholder'] = sanitize_text_field( $input['placeholder'] ); }
	if ( ! empty( $input['required'] ) ) {
		$attrs['reqTgl'] = true; }
	if ( ! empty( $input['errorMsg'] ) && 'This field is required.' !== $input['errorMsg'] ) {
		$attrs['error'] = sanitize_text_field( $input['errorMsg'] ); }
	if ( ! empty( $input['autoComplete'] ) && 'off' !== $input['autoComplete'] ) {
		$attrs['autoComplete'] = sanitize_text_field( $input['autoComplete'] ); }
	if ( ! empty( $input['validateName'] ) ) {
		$attrs['valName'] = true; }
	if ( ! empty( $input['maxAlphabets'] ) ) {
		$attrs['maxAlphabets'] = (string) absint( $input['maxAlphabets'] ); }

	$icon_type = sanitize_key( $input['iconType'] ?? 'none' );
	if ( 'none' !== $icon_type ) {
		$attrs['nameIconType'] = 'icon' === $icon_type ? 'fontAwsome' : $icon_type;
		if ( 'icon' === $icon_type && ! empty( $input['icon'] ) ) {
			$attrs['nameIcons'] = sanitize_text_field( $input['icon'] ); }
		if ( 'image' === $icon_type && ! empty( $input['iconImageUrl'] ) ) {
			$attrs['nameImage'] = array( 'url' => esc_url_raw( $input['iconImageUrl'] ) ); }
	}

	if ( ! empty( $input['iconColor'] ) ) {
		$attrs['icnClr'] = sanitize_text_field( $input['iconColor'] ); }
	if ( ! empty( $input['iconHoverColor'] ) ) {
		$attrs['hvrIcnClr'] = sanitize_text_field( $input['iconHoverColor'] ); }
	if ( ! empty( $input['showHelpText'] ) ) {
		$attrs['hlpTxt'] = true; }
	if ( ! empty( $input['helpText'] ) && 'Description' !== $input['helpText'] ) {
		$attrs['desctxt'] = sanitize_text_field( $input['helpText'] ); }
	if ( ! empty( $input['helpTextPosition'] ) && 'top' !== $input['helpTextPosition'] ) {
		$attrs['descPoss'] = sanitize_key( $input['helpTextPosition'] ); }
	if ( ! empty( $input['fieldSize'] ) ) {
		$attrs['inpSz'] = array( 'md' => sanitize_key( $input['fieldSize'] ) ); }

	$res = tpgb_mcp_insert_formfield( $input, 'tpgb/tp-form-name-field', $attrs );
	return isset( $res['error'] ) ? $res['error'] : $res;
}

// -------------------------------------------------------------------------
// 2. EMAIL FIELD.
// -------------------------------------------------------------------------

wp_register_ability(
	'nexter-blocks/add-tpgb-form-email-field',
	array(
		'label'               => __( 'Add Form Email Field', 'the-plus-addons-for-block-editor' ),
		'description'         => __( 'Adds an email input field inside a Nexter Form Block. Must be placed inside tpgb/tp-form-block using parent_block_id.', 'the-plus-addons-for-block-editor' ),
		'category'            => 'nexter-blocks',
		'input_schema'        => array(
			'type'                 => 'object',
			'properties'           => array(
				'post_id'          => array( 'type' => 'integer' ),
				'position'         => array(
					'type'    => 'integer',
					'default' => -1,
				),
				'parent_block_id'  => array(
					'type'        => 'string',
					'default'     => '',
					'description' => 'block_id of parent tpgb/tp-form-block. REQUIRED.',
				),
				'label'            => array(
					'type'    => 'string',
					'default' => 'Email',
				),
				'placeholder'      => array(
					'type'    => 'string',
					'default' => 'Email',
				),
				'required'         => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'errorMsg'         => array(
					'type'    => 'string',
					'default' => 'This field is required.',
				),
				'autoComplete'     => array(
					'type'    => 'string',
					'default' => 'off',
				),
				'iconType'         => array(
					'type'    => 'string',
					'enum'    => array( 'none', 'icon', 'image' ),
					'default' => 'none',
				),
				'icon'             => array(
					'type'    => 'string',
					'default' => '',
				),
				'iconImageUrl'     => array(
					'type'    => 'string',
					'default' => '',
				),
				'iconColor'        => array(
					'type'    => 'string',
					'default' => '',
				),
				'iconHoverColor'   => array(
					'type'    => 'string',
					'default' => '',
				),
				'showHelpText'     => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'helpText'         => array(
					'type'    => 'string',
					'default' => 'Description',
				),
				'helpTextPosition' => array(
					'type'    => 'string',
					'enum'    => array( 'top', 'bottom' ),
					'default' => 'top',
				),
				'fieldSize'        => array(
					'type'    => 'string',
					'enum'    => array( '', 'small', 'medium', 'large', 'full' ),
					'default' => '',
				),
			),
			'required'             => array( 'post_id', 'parent_block_id' ),
			'additionalProperties' => false,
		),
		'output_schema'       => tpgb_mcp_formfield_output_schema(),
		'execute_callback'    => 'tpgb_mcp_add_form_email_field',
		'permission_callback' => 'tpgb_mcp_formfield_permission',
		'meta'                => array(
			'show_in_rest' => true,
			'mcp'          => array(
				'public' => true,
				'type'   => 'tool',
			),
		),
	)
);

/**
 * Execute callback: insert a tpgb/tp-form-email-field block.
 *
 * @param array $input Ability input arguments.
 * @return array|WP_Error Ability result or error on failure.
 */
function tpgb_mcp_add_form_email_field( array $input ) {
	$attrs = array( 'block_id' => tpgb_mcp_generate_block_id() );

	if ( ! empty( $input['label'] ) && 'Email' !== $input['label'] ) {
		$attrs['labelss'] = sanitize_text_field( $input['label'] ); }
	if ( ! empty( $input['placeholder'] ) && 'Email' !== $input['placeholder'] ) {
		$attrs['placeholder'] = sanitize_text_field( $input['placeholder'] ); }
	if ( isset( $input['required'] ) && ! $input['required'] ) {
		$attrs['reqTgl'] = false; } // Default is true.
	if ( ! empty( $input['errorMsg'] ) && 'This field is required.' !== $input['errorMsg'] ) {
		$attrs['error'] = sanitize_text_field( $input['errorMsg'] ); }
	if ( ! empty( $input['autoComplete'] ) && 'off' !== $input['autoComplete'] ) {
		$attrs['autoComplete'] = sanitize_text_field( $input['autoComplete'] ); }

	$icon_type = sanitize_key( $input['iconType'] ?? 'none' );
	if ( 'none' !== $icon_type ) {
		$attrs['iconType'] = 'icon' === $icon_type ? 'fontAwsome' : $icon_type;
		if ( 'icon' === $icon_type && ! empty( $input['icon'] ) ) {
			$attrs['icons'] = sanitize_text_field( $input['icon'] ); }
		if ( 'image' === $icon_type && ! empty( $input['iconImageUrl'] ) ) {
			$attrs['ButtonImage'] = array( 'url' => esc_url_raw( $input['iconImageUrl'] ) ); }
	}

	if ( ! empty( $input['iconColor'] ) ) {
		$attrs['icnClr'] = sanitize_text_field( $input['iconColor'] ); }
	if ( ! empty( $input['iconHoverColor'] ) ) {
		$attrs['hvrIcnClr'] = sanitize_text_field( $input['iconHoverColor'] ); }
	if ( ! empty( $input['showHelpText'] ) ) {
		$attrs['hlpTxt'] = true; }
	if ( ! empty( $input['helpText'] ) && 'Description' !== $input['helpText'] ) {
		$attrs['desctxt'] = sanitize_text_field( $input['helpText'] ); }
	if ( ! empty( $input['helpTextPosition'] ) && 'top' !== $input['helpTextPosition'] ) {
		$attrs['descPoss'] = sanitize_key( $input['helpTextPosition'] ); }
	if ( ! empty( $input['fieldSize'] ) ) {
		$attrs['inpSz'] = array( 'md' => sanitize_key( $input['fieldSize'] ) ); }

	$res = tpgb_mcp_insert_formfield( $input, 'tpgb/tp-form-email-field', $attrs );
	return isset( $res['error'] ) ? $res['error'] : $res;
}

// -------------------------------------------------------------------------
// 3. NUMBER FIELD.
// -------------------------------------------------------------------------

wp_register_ability(
	'nexter-blocks/add-tpgb-form-number-field',
	array(
		'label'               => __( 'Add Form Number Field', 'the-plus-addons-for-block-editor' ),
		'description'         => __( 'Adds a number input field inside a Nexter Form Block. Must be placed inside tpgb/tp-form-block using parent_block_id.', 'the-plus-addons-for-block-editor' ),
		'category'            => 'nexter-blocks',
		'input_schema'        => array(
			'type'                 => 'object',
			'properties'           => array(
				'post_id'          => array( 'type' => 'integer' ),
				'position'         => array(
					'type'    => 'integer',
					'default' => -1,
				),
				'parent_block_id'  => array(
					'type'        => 'string',
					'default'     => '',
					'description' => 'block_id of parent tpgb/tp-form-block. REQUIRED.',
				),
				'label'            => array(
					'type'    => 'string',
					'default' => 'Number',
				),
				'placeholder'      => array(
					'type'    => 'string',
					'default' => 'Number',
				),
				'required'         => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'errorMsg'         => array(
					'type'    => 'string',
					'default' => 'This field is required.',
				),
				'validateNumber'   => array(
					'type'        => 'boolean',
					'default'     => false,
					'description' => 'Enforce numeric input only.',
				),
				'minNumber'        => array(
					'type'    => 'string',
					'default' => '',
				),
				'maxNumber'        => array(
					'type'    => 'string',
					'default' => '',
				),
				'maxCount'         => array(
					'type'        => 'string',
					'default'     => '15',
					'description' => 'Max digit count.',
				),
				'iconType'         => array(
					'type'    => 'string',
					'enum'    => array( 'none', 'icon', 'image' ),
					'default' => 'none',
				),
				'icon'             => array(
					'type'    => 'string',
					'default' => '',
				),
				'iconImageUrl'     => array(
					'type'    => 'string',
					'default' => '',
				),
				'iconColor'        => array(
					'type'    => 'string',
					'default' => '',
				),
				'iconHoverColor'   => array(
					'type'    => 'string',
					'default' => '',
				),
				'showHelpText'     => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'helpText'         => array(
					'type'    => 'string',
					'default' => 'Description',
				),
				'helpTextPosition' => array(
					'type'    => 'string',
					'enum'    => array( 'top', 'bottom' ),
					'default' => 'top',
				),
				'fieldSize'        => array(
					'type'    => 'string',
					'enum'    => array( '', 'small', 'medium', 'large', 'full' ),
					'default' => '',
				),
			),
			'required'             => array( 'post_id', 'parent_block_id' ),
			'additionalProperties' => false,
		),
		'output_schema'       => tpgb_mcp_formfield_output_schema(),
		'execute_callback'    => 'tpgb_mcp_add_form_number_field',
		'permission_callback' => 'tpgb_mcp_formfield_permission',
		'meta'                => array(
			'show_in_rest' => true,
			'mcp'          => array(
				'public' => true,
				'type'   => 'tool',
			),
		),
	)
);

/**
 * Execute callback: insert a tpgb/tp-form-number-field block.
 *
 * @param array $input Ability input arguments.
 * @return array|WP_Error Ability result or error on failure.
 */
function tpgb_mcp_add_form_number_field( array $input ) {
	$attrs = array( 'block_id' => tpgb_mcp_generate_block_id() );

	if ( ! empty( $input['label'] ) && 'Number' !== $input['label'] ) {
		$attrs['labelss'] = sanitize_text_field( $input['label'] ); }
	if ( ! empty( $input['placeholder'] ) && 'Number' !== $input['placeholder'] ) {
		$attrs['placeholder'] = sanitize_text_field( $input['placeholder'] ); }
	if ( ! empty( $input['required'] ) ) {
		$attrs['reqTgl'] = true; }
	if ( ! empty( $input['errorMsg'] ) && 'This field is required.' !== $input['errorMsg'] ) {
		$attrs['error'] = sanitize_text_field( $input['errorMsg'] ); }
	if ( ! empty( $input['validateNumber'] ) ) {
		$attrs['valNum'] = true; }
	if ( ! empty( $input['minNumber'] ) ) {
		$attrs['minNum'] = sanitize_text_field( $input['minNumber'] ); }
	if ( ! empty( $input['maxNumber'] ) ) {
		$attrs['maxNum'] = sanitize_text_field( $input['maxNumber'] ); }
	if ( ! empty( $input['maxCount'] ) && '15' !== $input['maxCount'] ) {
		$attrs['maxCount'] = sanitize_text_field( $input['maxCount'] ); }

	$icon_type = sanitize_key( $input['iconType'] ?? 'none' );
	if ( 'none' !== $icon_type ) {
		$attrs['numIconType'] = 'icon' === $icon_type ? 'fontAwsome' : $icon_type;
		if ( 'icon' === $icon_type && ! empty( $input['icon'] ) ) {
			$attrs['numIcons'] = sanitize_text_field( $input['icon'] ); }
		if ( 'image' === $icon_type && ! empty( $input['iconImageUrl'] ) ) {
			$attrs['numImage'] = array( 'url' => esc_url_raw( $input['iconImageUrl'] ) ); }
	}

	if ( ! empty( $input['iconColor'] ) ) {
		$attrs['icnClr'] = sanitize_text_field( $input['iconColor'] ); }
	if ( ! empty( $input['iconHoverColor'] ) ) {
		$attrs['hvrIcnClr'] = sanitize_text_field( $input['iconHoverColor'] ); }
	if ( ! empty( $input['showHelpText'] ) ) {
		$attrs['hlpTxt'] = true; }
	if ( ! empty( $input['helpText'] ) && 'Description' !== $input['helpText'] ) {
		$attrs['desctxt'] = sanitize_text_field( $input['helpText'] ); }
	if ( ! empty( $input['helpTextPosition'] ) && 'top' !== $input['helpTextPosition'] ) {
		$attrs['descPoss'] = sanitize_key( $input['helpTextPosition'] ); }
	if ( ! empty( $input['fieldSize'] ) ) {
		$attrs['inpSz'] = array( 'md' => sanitize_key( $input['fieldSize'] ) ); }

	$res = tpgb_mcp_insert_formfield( $input, 'tpgb/tp-form-number-field', $attrs );
	return isset( $res['error'] ) ? $res['error'] : $res;
}

// -------------------------------------------------------------------------
// 4. MESSAGE FIELD (textarea).
// -------------------------------------------------------------------------

wp_register_ability(
	'nexter-blocks/add-tpgb-form-message-field',
	array(
		'label'               => __( 'Add Form Message Field', 'the-plus-addons-for-block-editor' ),
		'description'         => __( 'Adds a multi-line textarea field inside a Nexter Form Block. Must be placed inside tpgb/tp-form-block using parent_block_id.', 'the-plus-addons-for-block-editor' ),
		'category'            => 'nexter-blocks',
		'input_schema'        => array(
			'type'                 => 'object',
			'properties'           => array(
				'post_id'          => array( 'type' => 'integer' ),
				'position'         => array(
					'type'    => 'integer',
					'default' => -1,
				),
				'parent_block_id'  => array(
					'type'        => 'string',
					'default'     => '',
					'description' => 'block_id of parent tpgb/tp-form-block. REQUIRED.',
				),
				'label'            => array(
					'type'    => 'string',
					'default' => 'Message',
				),
				'placeholder'      => array(
					'type'    => 'string',
					'default' => 'Message',
				),
				'required'         => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'errorMsg'         => array(
					'type'    => 'string',
					'default' => 'This field is required.',
				),
				'rows'             => array(
					'type'        => 'string',
					'default'     => '2',
					'description' => 'Number of textarea rows.',
				),
				'autoComplete'     => array(
					'type'    => 'string',
					'default' => 'off',
				),
				'showHelpText'     => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'helpText'         => array(
					'type'    => 'string',
					'default' => 'Description',
				),
				'helpTextPosition' => array(
					'type'    => 'string',
					'enum'    => array( 'top', 'bottom' ),
					'default' => 'top',
				),
				'fieldSize'        => array(
					'type'    => 'string',
					'enum'    => array( '', 'small', 'medium', 'large', 'full' ),
					'default' => '',
				),
			),
			'required'             => array( 'post_id', 'parent_block_id' ),
			'additionalProperties' => false,
		),
		'output_schema'       => tpgb_mcp_formfield_output_schema(),
		'execute_callback'    => 'tpgb_mcp_add_form_message_field',
		'permission_callback' => 'tpgb_mcp_formfield_permission',
		'meta'                => array(
			'show_in_rest' => true,
			'mcp'          => array(
				'public' => true,
				'type'   => 'tool',
			),
		),
	)
);

/**
 * Execute callback: insert a tpgb/tp-form-message-field block.
 *
 * @param array $input Ability input arguments.
 * @return array|WP_Error Ability result or error on failure.
 */
function tpgb_mcp_add_form_message_field( array $input ) {
	$attrs = array( 'block_id' => tpgb_mcp_generate_block_id() );

	if ( ! empty( $input['label'] ) && 'Message' !== $input['label'] ) {
		$attrs['labelss'] = sanitize_text_field( $input['label'] ); }
	if ( ! empty( $input['placeholder'] ) && 'Message' !== $input['placeholder'] ) {
		$attrs['placeholder'] = sanitize_text_field( $input['placeholder'] ); }
	if ( ! empty( $input['required'] ) ) {
		$attrs['reqTgl'] = true; }
	if ( ! empty( $input['errorMsg'] ) && 'This field is required.' !== $input['errorMsg'] ) {
		$attrs['error'] = sanitize_text_field( $input['errorMsg'] ); }
	if ( ! empty( $input['rows'] ) && '2' !== $input['rows'] ) {
		$attrs['lineNum'] = sanitize_text_field( $input['rows'] ); }
	if ( ! empty( $input['autoComplete'] ) && 'off' !== $input['autoComplete'] ) {
		$attrs['autoComplete'] = sanitize_text_field( $input['autoComplete'] ); }
	if ( ! empty( $input['showHelpText'] ) ) {
		$attrs['hlpTxt'] = true; }
	if ( ! empty( $input['helpText'] ) && 'Description' !== $input['helpText'] ) {
		$attrs['desctxt'] = sanitize_text_field( $input['helpText'] ); }
	if ( ! empty( $input['helpTextPosition'] ) && 'top' !== $input['helpTextPosition'] ) {
		$attrs['descPoss'] = sanitize_key( $input['helpTextPosition'] ); }
	if ( ! empty( $input['fieldSize'] ) ) {
		$attrs['inpSz'] = array( 'md' => sanitize_key( $input['fieldSize'] ) ); }

	$res = tpgb_mcp_insert_formfield( $input, 'tpgb/tp-form-message-field', $attrs );
	return isset( $res['error'] ) ? $res['error'] : $res;
}

// -------------------------------------------------------------------------
// 5. OPTION FIELD (select dropdown).
// -------------------------------------------------------------------------

wp_register_ability(
	'nexter-blocks/add-tpgb-form-option-field',
	array(
		'label'               => __( 'Add Form Select Dropdown', 'the-plus-addons-for-block-editor' ),
		'description'         => __( 'Adds a select dropdown field inside a Nexter Form Block with custom options. Must be placed inside tpgb/tp-form-block using parent_block_id.', 'the-plus-addons-for-block-editor' ),
		'category'            => 'nexter-blocks',
		'input_schema'        => array(
			'type'                 => 'object',
			'properties'           => array(
				'post_id'          => array( 'type' => 'integer' ),
				'position'         => array(
					'type'    => 'integer',
					'default' => -1,
				),
				'parent_block_id'  => array(
					'type'        => 'string',
					'default'     => '',
					'description' => 'block_id of parent tpgb/tp-form-block. REQUIRED.',
				),
				'label'            => array(
					'type'    => 'string',
					'default' => 'Select',
				),
				'required'         => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'errorMsg'         => array(
					'type'    => 'string',
					'default' => 'This field is required.',
				),
				'options'          => array(
					'type'        => 'array',
					'description' => 'Array of option strings e.g. ["Option 1", "Option 2", "Option 3"].',
					'items'       => array( 'type' => 'string' ),
				),
				'showHelpText'     => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'helpText'         => array(
					'type'    => 'string',
					'default' => 'Description',
				),
				'helpTextPosition' => array(
					'type'    => 'string',
					'enum'    => array( 'top', 'bottom' ),
					'default' => 'top',
				),
				'fieldSize'        => array(
					'type'    => 'string',
					'enum'    => array( '', 'small', 'medium', 'large', 'full' ),
					'default' => '',
				),
			),
			'required'             => array( 'post_id', 'parent_block_id' ),
			'additionalProperties' => false,
		),
		'output_schema'       => tpgb_mcp_formfield_output_schema(),
		'execute_callback'    => 'tpgb_mcp_add_form_option_field',
		'permission_callback' => 'tpgb_mcp_formfield_permission',
		'meta'                => array(
			'show_in_rest' => true,
			'mcp'          => array(
				'public' => true,
				'type'   => 'tool',
			),
		),
	)
);

/**
 * Execute callback: insert a tpgb/tp-form-option-field block.
 *
 * @param array $input Ability input arguments.
 * @return array|WP_Error Ability result or error on failure.
 */
function tpgb_mcp_add_form_option_field( array $input ) {
	$attrs = array( 'block_id' => tpgb_mcp_generate_block_id() );

	if ( ! empty( $input['label'] ) && 'Select' !== $input['label'] ) {
		$attrs['labelss'] = sanitize_text_field( $input['label'] ); }
	if ( ! empty( $input['required'] ) ) {
		$attrs['reqTgl'] = true; }
	if ( ! empty( $input['errorMsg'] ) && 'This field is required.' !== $input['errorMsg'] ) {
		$attrs['error'] = sanitize_text_field( $input['errorMsg'] ); }

	if ( ! empty( $input['options'] ) && is_array( $input['options'] ) ) {
		$opts = array();
		foreach ( $input['options'] as $o ) {
			// Shape must match the block's fldOptions items ({fldLabel, fldValue}); save() reads both.
			$opt_text = sanitize_text_field( (string) $o );
			$opts[]   = array(
				'fldLabel' => $opt_text,
				'fldValue' => $opt_text,
			);
		}
		$attrs['fldOptions'] = $opts;
	}

	if ( ! empty( $input['showHelpText'] ) ) {
		$attrs['hlpTxt'] = true; }
	if ( ! empty( $input['helpText'] ) && 'Description' !== $input['helpText'] ) {
		$attrs['desctxt'] = sanitize_text_field( $input['helpText'] ); }
	if ( ! empty( $input['helpTextPosition'] ) && 'top' !== $input['helpTextPosition'] ) {
		$attrs['descPoss'] = sanitize_key( $input['helpTextPosition'] ); }
	if ( ! empty( $input['fieldSize'] ) ) {
		$attrs['inpSz'] = array( 'md' => sanitize_key( $input['fieldSize'] ) ); }

	$res = tpgb_mcp_insert_formfield( $input, 'tpgb/tp-form-option-field', $attrs );
	return isset( $res['error'] ) ? $res['error'] : $res;
}

// -------------------------------------------------------------------------
// 6. CHECKBOX BUTTON.
// -------------------------------------------------------------------------

wp_register_ability(
	'nexter-blocks/add-tpgb-form-checkbox-button',
	array(
		'label'               => __( 'Add Form Checkbox Group', 'the-plus-addons-for-block-editor' ),
		'description'         => __( 'Adds a checkbox group field inside a Nexter Form Block. Must be placed inside tpgb/tp-form-block using parent_block_id.', 'the-plus-addons-for-block-editor' ),
		'category'            => 'nexter-blocks',
		'input_schema'        => array(
			'type'                 => 'object',
			'properties'           => array(
				'post_id'          => array( 'type' => 'integer' ),
				'position'         => array(
					'type'    => 'integer',
					'default' => -1,
				),
				'parent_block_id'  => array(
					'type'        => 'string',
					'default'     => '',
					'description' => 'block_id of parent tpgb/tp-form-block. REQUIRED.',
				),
				'label'            => array(
					'type'    => 'string',
					'default' => 'Checkbox',
				),
				'required'         => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'errorMsg'         => array(
					'type'    => 'string',
					'default' => 'This field is required.',
				),
				'options'          => array(
					'type'        => 'array',
					'description' => 'Array of checkbox option labels.',
					'items'       => array( 'type' => 'string' ),
				),
				'optionPosition'   => array(
					'type'    => 'string',
					'enum'    => array( 'vertical', 'horizontal' ),
					'default' => 'vertical',
				),
				'checkboxPosition' => array(
					'type'    => 'string',
					'enum'    => array( '', 'left', 'right' ),
					'default' => '',
				),
				'borderRadius'     => array(
					'type'    => 'string',
					'enum'    => array( 'square', 'round' ),
					'default' => 'square',
				),
				'showHelpText'     => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'helpText'         => array(
					'type'    => 'string',
					'default' => 'Description',
				),
				'helpTextPosition' => array(
					'type'    => 'string',
					'enum'    => array( 'top', 'bottom' ),
					'default' => 'top',
				),
				'fieldSize'        => array(
					'type'    => 'string',
					'enum'    => array( '', 'small', 'medium', 'large', 'full' ),
					'default' => '',
				),
			),
			'required'             => array( 'post_id', 'parent_block_id' ),
			'additionalProperties' => false,
		),
		'output_schema'       => tpgb_mcp_formfield_output_schema(),
		'execute_callback'    => 'tpgb_mcp_add_form_checkbox_button',
		'permission_callback' => 'tpgb_mcp_formfield_permission',
		'meta'                => array(
			'show_in_rest' => true,
			'mcp'          => array(
				'public' => true,
				'type'   => 'tool',
			),
		),
	)
);

/**
 * Execute callback: insert a tpgb/tp-form-checkbox-button block.
 *
 * @param array $input Ability input arguments.
 * @return array|WP_Error Ability result or error on failure.
 */
function tpgb_mcp_add_form_checkbox_button( array $input ) {
	$attrs = array( 'block_id' => tpgb_mcp_generate_block_id() );

	if ( ! empty( $input['label'] ) && 'Checkbox' !== $input['label'] ) {
		$attrs['labelss'] = sanitize_text_field( $input['label'] ); }
	if ( ! empty( $input['required'] ) ) {
		$attrs['reqTgl'] = true; }
	if ( ! empty( $input['errorMsg'] ) && 'This field is required.' !== $input['errorMsg'] ) {
		$attrs['error'] = sanitize_text_field( $input['errorMsg'] ); }

	if ( ! empty( $input['options'] ) && is_array( $input['options'] ) ) {
		$opts = array();
		foreach ( $input['options'] as $o ) {
			// Shape must match the block's fldOptions items ({fldLabel, fldValue}); save() reads both.
			$opt_text = sanitize_text_field( (string) $o );
			$opts[]   = array(
				'fldLabel' => $opt_text,
				'fldValue' => $opt_text,
			);
		}
		$attrs['fldOptions'] = $opts;
	}

	if ( ! empty( $input['optionPosition'] ) && 'vertical' !== $input['optionPosition'] ) {
		$attrs['optPos'] = sanitize_key( $input['optionPosition'] ); }
	if ( ! empty( $input['checkboxPosition'] ) ) {
		$attrs['chkPosition'] = sanitize_key( $input['checkboxPosition'] ); }
	if ( ! empty( $input['borderRadius'] ) && 'square' !== $input['borderRadius'] ) {
		$attrs['bRadius'] = sanitize_key( $input['borderRadius'] ); }
	if ( ! empty( $input['showHelpText'] ) ) {
		$attrs['hlpTxt'] = true; }
	if ( ! empty( $input['helpText'] ) && 'Description' !== $input['helpText'] ) {
		$attrs['desctxt'] = sanitize_text_field( $input['helpText'] ); }
	if ( ! empty( $input['helpTextPosition'] ) && 'top' !== $input['helpTextPosition'] ) {
		$attrs['descPoss'] = sanitize_key( $input['helpTextPosition'] ); }
	if ( ! empty( $input['fieldSize'] ) ) {
		$attrs['inpSz'] = array( 'md' => sanitize_key( $input['fieldSize'] ) ); }

	$res = tpgb_mcp_insert_formfield( $input, 'tpgb/tp-form-checkbox-button', $attrs );
	return isset( $res['error'] ) ? $res['error'] : $res;
}

// -------------------------------------------------------------------------
// 7. RADIO BUTTON.
// -------------------------------------------------------------------------

wp_register_ability(
	'nexter-blocks/add-tpgb-form-radio-button',
	array(
		'label'               => __( 'Add Form Radio Group', 'the-plus-addons-for-block-editor' ),
		'description'         => __( 'Adds a radio button group field inside a Nexter Form Block. Must be placed inside tpgb/tp-form-block using parent_block_id.', 'the-plus-addons-for-block-editor' ),
		'category'            => 'nexter-blocks',
		'input_schema'        => array(
			'type'                 => 'object',
			'properties'           => array(
				'post_id'          => array( 'type' => 'integer' ),
				'position'         => array(
					'type'    => 'integer',
					'default' => -1,
				),
				'parent_block_id'  => array(
					'type'        => 'string',
					'default'     => '',
					'description' => 'block_id of parent tpgb/tp-form-block. REQUIRED.',
				),
				'label'            => array(
					'type'    => 'string',
					'default' => 'Radio',
				),
				'required'         => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'errorMsg'         => array(
					'type'    => 'string',
					'default' => 'This field is required.',
				),
				'options'          => array(
					'type'        => 'array',
					'description' => 'Array of radio option labels.',
					'items'       => array( 'type' => 'string' ),
				),
				'optionPosition'   => array(
					'type'    => 'string',
					'enum'    => array( 'vertical', 'horizontal' ),
					'default' => 'vertical',
				),
				'borderRadius'     => array(
					'type'    => 'string',
					'enum'    => array( 'round', 'square' ),
					'default' => 'round',
				),
				'showHelpText'     => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'helpText'         => array(
					'type'    => 'string',
					'default' => 'Description',
				),
				'helpTextPosition' => array(
					'type'    => 'string',
					'enum'    => array( 'top', 'bottom' ),
					'default' => 'top',
				),
				'fieldSize'        => array(
					'type'    => 'string',
					'enum'    => array( '', 'small', 'medium', 'large', 'full' ),
					'default' => '',
				),
			),
			'required'             => array( 'post_id', 'parent_block_id' ),
			'additionalProperties' => false,
		),
		'output_schema'       => tpgb_mcp_formfield_output_schema(),
		'execute_callback'    => 'tpgb_mcp_add_form_radio_button',
		'permission_callback' => 'tpgb_mcp_formfield_permission',
		'meta'                => array(
			'show_in_rest' => true,
			'mcp'          => array(
				'public' => true,
				'type'   => 'tool',
			),
		),
	)
);

/**
 * Execute callback: insert a tpgb/tp-form-radio-button block.
 *
 * @param array $input Ability input arguments.
 * @return array|WP_Error Ability result or error on failure.
 */
function tpgb_mcp_add_form_radio_button( array $input ) {
	$attrs = array( 'block_id' => tpgb_mcp_generate_block_id() );

	if ( ! empty( $input['label'] ) && 'Radio' !== $input['label'] ) {
		$attrs['labelss'] = sanitize_text_field( $input['label'] ); }
	if ( ! empty( $input['required'] ) ) {
		$attrs['reqTgl'] = true; }
	if ( ! empty( $input['errorMsg'] ) && 'This field is required.' !== $input['errorMsg'] ) {
		$attrs['error'] = sanitize_text_field( $input['errorMsg'] ); }

	if ( ! empty( $input['options'] ) && is_array( $input['options'] ) ) {
		$opts = array();
		foreach ( $input['options'] as $o ) {
			// Shape must match the block's fldOptions items ({fldLabel, fldValue}); save() reads both.
			$opt_text = sanitize_text_field( (string) $o );
			$opts[]   = array(
				'fldLabel' => $opt_text,
				'fldValue' => $opt_text,
			);
		}
		$attrs['fldOptions'] = $opts;
	}

	if ( ! empty( $input['optionPosition'] ) && 'vertical' !== $input['optionPosition'] ) {
		$attrs['optPos'] = sanitize_key( $input['optionPosition'] ); }
	if ( ! empty( $input['borderRadius'] ) && 'round' !== $input['borderRadius'] ) {
		$attrs['bRadius'] = sanitize_key( $input['borderRadius'] ); }
	if ( ! empty( $input['showHelpText'] ) ) {
		$attrs['hlpTxt'] = true; }
	if ( ! empty( $input['helpText'] ) && 'Description' !== $input['helpText'] ) {
		$attrs['desctxt'] = sanitize_text_field( $input['helpText'] ); }
	if ( ! empty( $input['helpTextPosition'] ) && 'top' !== $input['helpTextPosition'] ) {
		$attrs['descPoss'] = sanitize_key( $input['helpTextPosition'] ); }
	if ( ! empty( $input['fieldSize'] ) ) {
		$attrs['inpSz'] = array( 'md' => sanitize_key( $input['fieldSize'] ) ); }

	$res = tpgb_mcp_insert_formfield( $input, 'tpgb/tp-form-radio-button', $attrs );
	return isset( $res['error'] ) ? $res['error'] : $res;
}

// -------------------------------------------------------------------------
// 8. HIDDEN FIELD.
// -------------------------------------------------------------------------

wp_register_ability(
	'nexter-blocks/add-tpgb-form-hidden-field',
	array(
		'label'               => __( 'Add Form Hidden Field', 'the-plus-addons-for-block-editor' ),
		'description'         => __( 'Adds a hidden input field inside a Nexter Form Block. Useful for passing context values with submissions. Must be placed inside tpgb/tp-form-block using parent_block_id.', 'the-plus-addons-for-block-editor' ),
		'category'            => 'nexter-blocks',
		'input_schema'        => array(
			'type'                 => 'object',
			'properties'           => array(
				'post_id'         => array( 'type' => 'integer' ),
				'position'        => array(
					'type'    => 'integer',
					'default' => -1,
				),
				'parent_block_id' => array(
					'type'        => 'string',
					'default'     => '',
					'description' => 'block_id of parent tpgb/tp-form-block. REQUIRED.',
				),
				'fieldName'       => array(
					'type'        => 'string',
					'default'     => 'Hidden Name',
					'description' => 'Name attribute for the hidden field.',
				),
				'fieldValue'      => array(
					'type'        => 'string',
					'default'     => '',
					'description' => 'Hidden value submitted with the form.',
				),
			),
			'required'             => array( 'post_id', 'parent_block_id' ),
			'additionalProperties' => false,
		),
		'output_schema'       => tpgb_mcp_formfield_output_schema(),
		'execute_callback'    => 'tpgb_mcp_add_form_hidden_field',
		'permission_callback' => 'tpgb_mcp_formfield_permission',
		'meta'                => array(
			'show_in_rest' => true,
			'mcp'          => array(
				'public' => true,
				'type'   => 'tool',
			),
		),
	)
);

/**
 * Execute callback: insert a tpgb/tp-form-hidden-field block.
 *
 * @param array $input Ability input arguments.
 * @return array|WP_Error Ability result or error on failure.
 */
function tpgb_mcp_add_form_hidden_field( array $input ) {
	$attrs = array( 'block_id' => tpgb_mcp_generate_block_id() );

	if ( ! empty( $input['fieldName'] ) && 'Hidden Name' !== $input['fieldName'] ) {
		$attrs['nameValue'] = sanitize_text_field( $input['fieldName'] );
	}
	if ( ! empty( $input['fieldValue'] ) ) {
		$attrs['actualValue'] = sanitize_text_field( $input['fieldValue'] );
	}

	$res = tpgb_mcp_insert_formfield( $input, 'tpgb/tp-form-hidden-field', $attrs );
	return isset( $res['error'] ) ? $res['error'] : $res;
}

// -------------------------------------------------------------------------
// 9. SUBMIT BUTTON.
// -------------------------------------------------------------------------

wp_register_ability(
	'nexter-blocks/add-tpgb-form-submit-button',
	array(
		'label'               => __( 'Add Form Submit Button', 'the-plus-addons-for-block-editor' ),
		'description'         => __( 'Adds the submit button inside a Nexter Form Block. Every form needs exactly one submit button. Must be placed inside tpgb/tp-form-block using parent_block_id.', 'the-plus-addons-for-block-editor' ),
		'category'            => 'nexter-blocks',
		'input_schema'        => array(
			'type'                 => 'object',
			'properties'           => array(
				'post_id'         => array( 'type' => 'integer' ),
				'position'        => array(
					'type'    => 'integer',
					'default' => -1,
				),
				'parent_block_id' => array(
					'type'        => 'string',
					'default'     => '',
					'description' => 'block_id of parent tpgb/tp-form-block. REQUIRED.',
				),
				'label'           => array(
					'type'        => 'string',
					'default'     => 'Submit',
					'description' => 'Button text.',
				),
				'alignment'       => array(
					'type'    => 'string',
					'enum'    => array( 'left', 'center', 'right' ),
					'default' => 'left',
				),
				'isInline'        => array(
					'type'        => 'boolean',
					'default'     => false,
					'description' => 'Display button inline with prior field.',
				),
				'iconType'        => array(
					'type'    => 'string',
					'enum'    => array( 'none', 'icon', 'image', 'svg' ),
					'default' => 'none',
				),
				'icon'            => array(
					'type'        => 'string',
					'default'     => '',
					'description' => 'Font Awesome class (when iconType is "icon").',
				),
				'iconImageUrl'    => array(
					'type'    => 'string',
					'default' => '',
				),
				'iconPosition'    => array(
					'type'        => 'string',
					'enum'        => array( '-1', '1' ),
					'default'     => '-1',
					'description' => '-1 = before text, 1 = after text.',
				),
				'iconSize'        => array(
					'type'    => 'integer',
					'default' => 0,
				),
				'iconSpacing'     => array(
					'type'    => 'integer',
					'default' => 0,
				),
				'iconColor'       => array(
					'type'    => 'string',
					'default' => '',
				),
				'iconHoverColor'  => array(
					'type'    => 'string',
					'default' => '',
				),
				'buttonSize'      => array(
					'type'    => 'string',
					'enum'    => array( '', 'small', 'medium', 'large', 'full' ),
					'default' => '',
				),
			),
			'required'             => array( 'post_id', 'parent_block_id' ),
			'additionalProperties' => false,
		),
		'output_schema'       => tpgb_mcp_formfield_output_schema(),
		'execute_callback'    => 'tpgb_mcp_add_form_submit_button',
		'permission_callback' => 'tpgb_mcp_formfield_permission',
		'meta'                => array(
			'show_in_rest' => true,
			'mcp'          => array(
				'public' => true,
				'type'   => 'tool',
			),
		),
	)
);

/**
 * Execute callback: insert a tpgb/tp-form-submit-button block.
 *
 * @param array $input Ability input arguments.
 * @return array|WP_Error Ability result or error on failure.
 */
function tpgb_mcp_add_form_submit_button( array $input ) {
	$attrs = array( 'block_id' => tpgb_mcp_generate_block_id() );

	if ( ! empty( $input['label'] ) && 'Submit' !== $input['label'] ) {
		$attrs['labelss'] = sanitize_text_field( $input['label'] ); }
	if ( ! empty( $input['alignment'] ) && 'left' !== $input['alignment'] ) {
		$attrs['btnAlign'] = array( 'md' => sanitize_key( $input['alignment'] ) );
	}
	if ( ! empty( $input['isInline'] ) ) {
		$attrs['isInline'] = true; }

	$icon_type = sanitize_key( $input['iconType'] ?? 'none' );
	if ( 'none' !== $icon_type ) {
		$attrs['ButtonType'] = 'icon' === $icon_type ? 'fontAwsome' : $icon_type;
		if ( 'icon' === $icon_type && ! empty( $input['icon'] ) ) {
			$attrs['ButtonIcon'] = sanitize_text_field( $input['icon'] ); }
		if ( 'image' === $icon_type && ! empty( $input['iconImageUrl'] ) ) {
			$attrs['ButtonImage'] = array( 'url' => esc_url_raw( $input['iconImageUrl'] ) ); }
	}

	if ( ! empty( $input['iconPosition'] ) && '-1' !== $input['iconPosition'] ) {
		$attrs['iconPos'] = sanitize_text_field( $input['iconPosition'] ); }
	if ( ! empty( $input['iconSize'] ) ) {
		$attrs['iconSz'] = array(
			'md'   => (string) absint( $input['iconSize'] ),
			'unit' => 'px',
		); }
	if ( ! empty( $input['iconSpacing'] ) ) {
		$attrs['iconSpc'] = array(
			'md'   => (string) absint( $input['iconSpacing'] ),
			'unit' => 'px',
		); }
	if ( ! empty( $input['iconColor'] ) ) {
		$attrs['icnClr'] = sanitize_text_field( $input['iconColor'] ); }
	if ( ! empty( $input['iconHoverColor'] ) ) {
		$attrs['hvrIcnClr'] = sanitize_text_field( $input['iconHoverColor'] ); }
	if ( ! empty( $input['buttonSize'] ) ) {
		$attrs['btnSz'] = array( 'md' => sanitize_key( $input['buttonSize'] ) ); }

	$res = tpgb_mcp_insert_formfield( $input, 'tpgb/tp-form-submit-button', $attrs );
	return isset( $res['error'] ) ? $res['error'] : $res;
}
