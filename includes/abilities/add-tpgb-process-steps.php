<?php
/**
 * Ability: Add Nexter Blocks Process Steps (tpgb/tp-process-steps) to a Gutenberg page.
 *
 * The tp-process-steps renders a sequence of step cards with icon/image/text,
 * connector separator, optional counter, multiple layout variations,
 * and full styling for title/description/icon/counter/content/wrapper.
 *
 * @package The_Plus_Addons_For_Block_Editor_Pro
 * @since   10.10.22
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

wp_register_ability(
	'nexter-blocks/add-tpgb-process-steps',
	array(
		'label'               => __( 'Add Nexter Blocks Process Steps', 'the-plus-addons-for-block-editor' ),
		'description'         => __( 'Adds the Nexter Blocks Process Steps block (tpgb/tp-process-steps) with a list of steps (title/desc/icon/image/text), layout style variation, optional counter indicator, connector separator styling, full typography/colors for title/description/icon/text/counter, per-state backgrounds/borders/radii/shadows for icon, counter, content card, and step wrapper, plus standard animation, visibility, identity, layout, transition, global wrapper styling, and transform settings.', 'the-plus-addons-for-block-editor' ),
		'category'            => 'nexter-blocks',

		'input_schema'        => array(
			'type'                 => 'object',
			'properties'           => array_merge(
				array(

					/* ── Core ─────────────────────────────────────────────── */
					'post_id'           => array(
						'type'        => 'integer',
						'description' => 'WordPress page/post ID to insert the block into.',
					),
					'position'          => array(
						'type'        => 'integer',
						'description' => 'Zero-based insert position. Use -1 to append.',
						'default'     => -1,
					),
					'parent_block_id'   => array(
						'type'        => 'string',
						'description' => 'Optional block_id of a parent container block.',
						'default'     => '',
					),

					/* ── Layout / Variation ───────────────────────────────── */
					'style'             => array(
						'type'        => 'string',
						'enum'        => array( 'style-1', 'style-2' ),
						'description' => 'Layout variation. style-1 = vertical list: the steps are stacked top to bottom, each with its icon on the left and its content on the right. style-2 = horizontal row: the steps sit side by side, each with its icon above its content. contentMargin applies to style-1, sepSize to style-2.',
						'default'     => 'style-1',
					),
					'vertOnTablet'      => array(
						'type'        => 'boolean',
						'description' => 'Force vertical (stacked) layout on tablet.',
						'default'     => false,
					),
					'nmlLoutMobile'     => array(
						'type'        => 'boolean',
						'description' => 'Keep normal (horizontal) layout on mobile.',
						'default'     => false,
					),
					'imgSt2Align'       => array(
						'type'        => 'string',
						'enum'        => array( 'left', 'center', 'right' ),
						'description' => 'Style-2 only. Takes effect only when nmlLoutMobile is true, on screens up to 767px wide; it has no effect on desktop.',
						'default'     => 'center',
					),
					'cntntSt2Align'     => array(
						'type'        => 'string',
						'enum'        => array( 'left', 'center', 'right' ),
						'description' => 'Style-2 only. Takes effect only when nmlLoutMobile is true, on screens up to 767px wide; it has no effect on desktop.',
						'default'     => 'center',
					),
					'specialBG'         => array(
						'type'        => 'boolean',
						'description' => 'Enable special pulsing background behind icon.',
						'default'     => false,
					),
					'dfltActive'        => array(
						'type'        => 'string',
						'description' => 'Default active step index, or "none".',
						'default'     => 'none',
					),

					/* ── Counter ──────────────────────────────────────────── */
					'displayCounter'    => array(
						'type'        => 'boolean',
						'description' => 'Show the step counter (1, 2, 3...) next to each icon. The counter is hidden unless this is true, and the counter colour, background, spacing and typography inputs (counterNmlColor, counterHvrColor, counterNmlBg, counterHvrBg, counterLeftSpace, counterTopSpace, enableCounterTypo, counterTypoSize, counterTypoPreset and the counter border, radius and shadow inputs) have no effect without it. counterNmlBg styles only the small counter badge; normalBgColor styles the large icon circle.',
						'default'     => false,
					),
					'counterStyle'      => array(
						'type'        => 'string',
						'enum'        => array( 'number_normal', 'decimal_leading_zero', 'upper_alpha', 'lower_alpha', 'upper_roman', 'lower_roman', 'lower_greek', 'dc_custom_text' ),
						'description' => 'Counter format, shown only when displayCounter is true. number_normal = 1, 2, 3. decimal_leading_zero = 01, 02, 03. upper_alpha = A, B, C. lower_alpha = a, b, c. upper_roman = I, II, III. lower_roman = i, ii, iii. lower_greek = Greek letters. Every format except number_normal adds a trailing period. dc_custom_text shows each step\'s own customText label instead of a number.',
						'default'     => 'number_normal',
					),

					/* ── Steps list ───────────────────────────────────────── */
					'process_steps'     => array(
						'type'        => 'array',
						'description' => 'List of process steps.',
						'items'       => array(
							'type'       => 'object',
							'properties' => array(
								'title'           => array(
									'type'        => 'string',
									'description' => 'Step title.',
								),
								'desc'            => array(
									'type'        => 'string',
									'description' => 'Step description.',
								),
								'selectIcon'      => array(
									'type'    => 'string',
									'enum'    => array( 'icon', 'image', 'text' ),
									'default' => 'icon',
								),
								'fontAwesomeIcon' => array(
									'type'        => 'string',
									'description' => 'Icon class when selectIcon=icon.',
									'default'     => 'fas fa-star',
								),
								'stepImage'       => array(
									'type'        => 'object',
									'description' => 'Step image as { url, id? } when selectIcon=image.',
									'properties'  => array(
										'url' => array( 'type' => 'string' ),
										'id'  => array( 'type' => 'integer' ),
									),
								),
								'imageSize'       => array(
									'type'    => 'string',
									'default' => 'thumbnail',
								),
								'stepText'        => array(
									'type'        => 'string',
									'description' => 'Text label when selectIcon=text.',
									'default'     => '',
								),
								'customText'      => array(
									'type'        => 'string',
									'description' => 'Custom counter label when counterStyle=dc_custom_text.',
									'default'     => 'step',
								),
								'linkUrl'         => array(
									'type'        => 'object',
									'description' => 'Step link { url, target, nofollow }.',
									'properties'  => array(
										'url'      => array( 'type' => 'string' ),
										'target'   => array( 'type' => 'string' ),
										'nofollow' => array( 'type' => 'string' ),
									),
								),
							),
							'required'   => array( 'title' ),
						),
					),

					/* ── Title ────────────────────────────────────────────── */
					'titleNmlColor'     => array(
						'type'    => 'string',
						'default' => '',
					),
					'titleHvrColor'     => array(
						'type'    => 'string',
						'default' => '',
					),
					'enableTitleTypo'   => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'titleTypoSize'     => array(
						'type'    => 'integer',
						'default' => 0,
					),
					'titleTypoPreset'   => array(
						'type'    => 'string',
						'default' => '',
					),
					'titleTopSpace'     => array(
						'type'    => 'integer',
						'default' => 0,
					),

					/* ── Description ──────────────────────────────────────── */
					'descNmlColor'      => array(
						'type'    => 'string',
						'default' => '',
					),
					'descHvrColor'      => array(
						'type'    => 'string',
						'default' => '',
					),
					'enableDescTypo'    => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'descTypoSize'      => array(
						'type'    => 'integer',
						'default' => 0,
					),
					'descTypoPreset'    => array(
						'type'    => 'string',
						'default' => '',
					),
					'descTopSpace'      => array(
						'type'    => 'integer',
						'default' => 0,
					),

					/* ── Icon ─────────────────────────────────────────────── */
					'iconSize'          => array(
						'type'        => 'integer',
						'description' => 'Icon font-size in px.',
						'default'     => 0,
					),
					'iconNmlColor'      => array(
						'type'    => 'string',
						'default' => '',
					),
					'iconHvrColor'      => array(
						'type'    => 'string',
						'default' => '',
					),
					'bgSize'            => array(
						'type'        => 'integer',
						'description' => 'Icon background/circle size in px.',
						'default'     => 0,
					),
					'normalBgColor'     => array(
						'type'        => 'string',
						'description' => 'Icon container background color (normal).',
						'default'     => '',
					),
					'hoverBgColor'      => array(
						'type'        => 'string',
						'description' => 'Icon container background color (hover/active).',
						'default'     => '',
					),
					'bgNmlB'            => array(
						'type'        => 'object',
						'description' => 'Icon container border (normal) {type,color,width}.',
					),
					'bgHvrB'            => array(
						'type'        => 'object',
						'description' => 'Icon container border (hover) {type,color,width}.',
					),
					'nmlBRadius'        => array(
						'type'        => 'object',
						'description' => 'Icon container border radius (normal) {top,right,bottom,left,unit}.',
					),
					'hvrBRadius'        => array(
						'type'        => 'object',
						'description' => 'Icon container border radius (hover) {top,right,bottom,left,unit}.',
					),
					'nmlBGShadow'       => array(
						'type'        => 'object',
						'description' => 'Icon container box shadow (normal).',
					),
					'hvrBGShadow'       => array(
						'type'        => 'object',
						'description' => 'Icon container box shadow (hover).',
					),

					/* ── Step text label ──────────────────────────────────── */
					'textNmlColor'      => array(
						'type'    => 'string',
						'default' => '',
					),
					'textHvrColor'      => array(
						'type'    => 'string',
						'default' => '',
					),
					'enableTextTypo'    => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'textTypoSize'      => array(
						'type'    => 'integer',
						'default' => 0,
					),
					'textTypoPreset'    => array(
						'type'    => 'string',
						'default' => '',
					),

					/* ── Connector / Separator ────────────────────────────── */
					'bType'             => array(
						'type'        => 'string',
						'enum'        => array( 'solid', 'dashed', 'dotted', 'double', 'custom' ),
						'description' => 'Connector line style. "custom" uses customImg.',
						'default'     => 'solid',
					),
					'sepNmlColor'       => array(
						'type'    => 'string',
						'default' => '',
					),
					'sepHvrColor'       => array(
						'type'    => 'string',
						'default' => '',
					),
					'sepBSize'          => array(
						'type'        => 'integer',
						'description' => 'Connector line border width in px.',
						'default'     => 0,
					),
					'sepSize'           => array(
						'type'        => 'integer',
						'description' => 'Connector segment length in px (style-2).',
						'default'     => 0,
					),
					'sepOffset'         => array(
						'type'    => 'integer',
						'default' => 0,
					),
					'imgMaxSize'        => array(
						'type'        => 'integer',
						'description' => 'Custom separator image max size in px.',
						'default'     => 0,
					),
					'customImg'         => array(
						'type'        => 'object',
						'description' => 'Custom separator image as { url, id? }.',
						'properties'  => array(
							'url' => array( 'type' => 'string' ),
							'id'  => array( 'type' => 'integer' ),
						),
					),

					/* ── Counter styling ──────────────────────────────────── */
					'counterNmlColor'   => array(
						'type'        => 'string',
						'description' => 'Counter text colour (normal). Needs displayCounter: true.',
						'default'     => '',
					),
					'counterHvrColor'   => array(
						'type'        => 'string',
						'description' => 'Counter text colour (hover). Needs displayCounter: true.',
						'default'     => '',
					),
					'enableCounterTypo' => array(
						'type'        => 'boolean',
						'description' => 'Switch on custom typography for the counter. Needs displayCounter: true.',
						'default'     => false,
					),
					'counterTypoSize'   => array(
						'type'        => 'integer',
						'description' => 'Counter font size. Needs displayCounter: true.',
						'default'     => 0,
					),
					'counterTypoPreset' => array(
						'type'        => 'string',
						'description' => 'Counter typography preset. Needs displayCounter: true.',
						'default'     => '',
					),
					'counterLeftSpace'  => array(
						'type'        => 'integer',
						'description' => 'Counter horizontal offset in px (margin-left). Needs displayCounter: true.',
						'default'     => 0,
					),
					'counterTopSpace'   => array(
						'type'        => 'integer',
						'description' => 'Counter vertical offset in px (margin-top). Needs displayCounter: true.',
						'default'     => 0,
					),
					'counterPadding'    => array(
						'type'        => 'object',
						'description' => 'Counter padding {top,bottom,left,right,unit}. Applies only when counterStyle is dc_custom_text (it pads the custom text label) and displayCounter is true.',
					),
					'counterNmlBg'      => array(
						'type'        => 'string',
						'description' => 'Background colour of the small counter badge (normal). Needs displayCounter: true. It does not colour the large icon circle; use normalBgColor for that.',
						'default'     => '',
					),
					'counterHvrBg'      => array(
						'type'        => 'string',
						'description' => 'Background colour of the small counter badge (hover). Needs displayCounter: true.',
						'default'     => '',
					),
					'counterNmlB'       => array(
						'type'        => 'object',
						'description' => 'Counter border (normal).',
					),
					'counterHvrB'       => array(
						'type'        => 'object',
						'description' => 'Counter border (hover).',
					),
					'counterNmlBRadius' => array(
						'type'        => 'object',
						'description' => 'Counter border radius (normal).',
					),
					'counterHvrBRadius' => array(
						'type'        => 'object',
						'description' => 'Counter border radius (hover).',
					),
					'counterNmlShadow'  => array(
						'type'        => 'object',
						'description' => 'Counter box shadow (normal).',
					),
					'counterHvrShadow'  => array(
						'type'        => 'object',
						'description' => 'Counter box shadow (hover).',
					),

					/* ── Right-content card ───────────────────────────────── */
					'contentPadding'    => array(
						'type'        => 'object',
						'description' => 'Right-content padding {top,bottom,left,right,unit}.',
					),
					'contentMargin'     => array(
						'type'        => 'integer',
						'description' => 'Right-side gap from icon container in px (style-1).',
						'default'     => 0,
					),
					'contentNmlBgColor' => array(
						'type'    => 'string',
						'default' => '',
					),
					'contentHvrBgColor' => array(
						'type'    => 'string',
						'default' => '',
					),
					'contentNmlB'       => array(
						'type'        => 'object',
						'description' => 'Right-content border (normal).',
					),
					'contentHvrB'       => array(
						'type'        => 'object',
						'description' => 'Right-content border (hover).',
					),
					'contentNmlBRadius' => array(
						'type'        => 'object',
						'description' => 'Right-content border radius (normal).',
					),
					'contentHvrBRadius' => array(
						'type'        => 'object',
						'description' => 'Right-content border radius (hover).',
					),
					'contentNmlShadow'  => array(
						'type'        => 'object',
						'description' => 'Right-content box shadow (normal).',
					),
					'contentHvrShadow'  => array(
						'type'        => 'object',
						'description' => 'Right-content box shadow (hover).',
					),

					/* ── Per-step wrapper ─────────────────────────────────── */
					'repPadding'        => array(
						'type'        => 'object',
						'description' => 'Step wrapper padding {top,bottom,left,right,unit}.',
					),
					'repMargin'         => array(
						'type'        => 'object',
						'description' => 'Step wrapper margin {top,bottom,left,right,unit}.',
					),
					'repNmlBgColor'     => array(
						'type'    => 'string',
						'default' => '',
					),
					'repHvrBgColor'     => array(
						'type'    => 'string',
						'default' => '',
					),
					'repNmlB'           => array(
						'type'        => 'object',
						'description' => 'Step wrapper border (normal).',
					),
					'repHvrB'           => array(
						'type'        => 'object',
						'description' => 'Step wrapper border (hover).',
					),
					'repNmlBRadius'     => array(
						'type'        => 'object',
						'description' => 'Step wrapper border radius (normal).',
					),
					'repHvrBRadius'     => array(
						'type'        => 'object',
						'description' => 'Step wrapper border radius (hover).',
					),
					'repNmlShadow'      => array(
						'type'        => 'object',
						'description' => 'Step wrapper box shadow (normal).',
					),
					'repHvrShadow'      => array(
						'type'        => 'object',
						'description' => 'Step wrapper box shadow (hover).',
					),

					/* ── Carousel ─────────────────────────────────────────── */
					'carouselToggle'    => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'carouselEffect'    => array(
						'type'    => 'string',
						'default' => 'con_pro_hover',
					),
				),
				tpgbp_mcp_typo_schema( 'titleTypo' ),
				tpgbp_mcp_typo_schema( 'descTypo' ),
				tpgbp_mcp_typo_schema( 'textTypo' ),
				tpgbp_mcp_typo_schema( 'counterTypo' ),
				tpgbp_mcp_common_schema()
			),
			'required'             => array( 'post_id' ),
			'additionalProperties' => false,
		),

		'output_schema'       => array(
			'type'       => 'object',
			'properties' => array(
				'block_id'   => array( 'type' => 'string' ),
				'block_name' => array( 'type' => 'string' ),
				'post_id'    => array( 'type' => 'integer' ),
			),
		),

		'execute_callback'    => 'tpgbp_mcp_add_process_steps_ability',
		'permission_callback' => 'tpgbp_mcp_default_permission',
		'meta'                => array(
			'show_in_rest' => true,
			'mcp'          => array(
				'public' => true,
				'type'   => 'tool',
			),
		),
	)
);

// -------------------------------------------------------------------------
// EXECUTE CALLBACK
// -------------------------------------------------------------------------

/**
 * Build a Nexter Blocks image attribute from { url, id? }.
 *
 * @param array $img Raw image values.
 * @return array Image attribute.
 */
function tpgbp_mcp_process_steps_image_attr( array $img ): array {
	$out = array(
		'url' => esc_url_raw( (string) ( $img['url'] ?? '' ) ),
	);
	if ( isset( $img['id'] ) ) {
		$out['id'] = absint( $img['id'] );
	}
	return $out;
}

/**
 * Execute callback: insert a tpgb/tp-process-steps block into a post.
 *
 * @param array $input Ability input arguments.
 * @return array|WP_Error Ability result or error on failure.
 */
function tpgbp_mcp_add_process_steps_ability( array $input ) {

	$block_name = 'tpgb/tp-process-steps';

	$blocks = tpgbp_mcp_prepare_insertion( $block_name, $input );
	if ( is_wp_error( $blocks ) ) {
		return $blocks;
	}

	// ---------------------------------------------------------------------
	// Build attributes.
	// ---------------------------------------------------------------------
	$block_id  = tpgb_mcp_generate_block_id();
	$attrs     = array( 'block_id' => $block_id );
	$font_attr = tpgb_mcp_font_family_attr( $input );

	/* ── Layout / Variation ───────────────────────────────────────────── */
	$style          = sanitize_key( (string) ( $input['style'] ?? 'style-1' ) );
	$attrs['style'] = in_array( $style, array( 'style-1', 'style-2' ), true ) ? $style : 'style-1';

	$attrs['vertOnTablet']  = ! empty( $input['vertOnTablet'] );
	$attrs['nmlLoutMobile'] = ! empty( $input['nmlLoutMobile'] );

	if ( ! empty( $input['imgSt2Align'] ) ) {
		$ia                   = sanitize_key( (string) $input['imgSt2Align'] );
		$attrs['imgSt2Align'] = in_array( $ia, array( 'left', 'center', 'right' ), true ) ? $ia : 'center';
	}
	if ( ! empty( $input['cntntSt2Align'] ) ) {
		$ca                     = sanitize_key( (string) $input['cntntSt2Align'] );
		$attrs['cntntSt2Align'] = in_array( $ca, array( 'left', 'center', 'right' ), true ) ? $ca : 'center';
	}

	$attrs['specialBG'] = ! empty( $input['specialBG'] );

	if ( isset( $input['dfltActive'] ) && '' !== $input['dfltActive'] ) {
		$attrs['dfltActive'] = sanitize_text_field( (string) $input['dfltActive'] );
	}

	/* ── Counter toggle ───────────────────────────────────────────────── */
	$attrs['displayCounter'] = ! empty( $input['displayCounter'] );
	if ( ! empty( $input['counterStyle'] ) ) {
		$cs                    = sanitize_key( (string) $input['counterStyle'] );
		$allowed_cs            = array( 'number_normal', 'decimal_leading_zero', 'upper_alpha', 'lower_alpha', 'upper_roman', 'lower_roman', 'lower_greek', 'dc_custom_text' );
		$attrs['counterStyle'] = in_array( $cs, $allowed_cs, true ) ? $cs : 'number_normal';
	}

	/* ── Steps list ───────────────────────────────────────────────────── */
	if ( ! empty( $input['process_steps'] ) && is_array( $input['process_steps'] ) ) {
		$attrs['processSteps'] = array_map(
			static function ( array $item, int $index ): array {
				$select_icon = sanitize_key( (string) ( $item['selectIcon'] ?? 'icon' ) );
				if ( ! in_array( $select_icon, array( 'icon', 'image', 'text' ), true ) ) {
					$select_icon = 'icon';
				}
				$entry = array(
					'_key'            => (string) $index,
					'title'           => sanitize_text_field( (string) ( $item['title'] ?? 'Step ' . ( $index + 1 ) ) ),
					'desc'            => wp_kses_post( (string) ( $item['desc'] ?? '' ) ),
					'selectIcon'      => $select_icon,
					'fontAwesomeIcon' => sanitize_text_field( (string) ( $item['fontAwesomeIcon'] ?? 'fas fa-star' ) ),
					'stepImage'       => ! empty( $item['stepImage'] ) && is_array( $item['stepImage'] )
						? tpgbp_mcp_process_steps_image_attr( $item['stepImage'] )
						: array( 'url' => '' ),
					'imageSize'       => sanitize_text_field( (string) ( $item['imageSize'] ?? 'thumbnail' ) ),
					'stepText'        => sanitize_text_field( (string) ( $item['stepText'] ?? '' ) ),
					'customText'      => sanitize_text_field( (string) ( $item['customText'] ?? 'step' ) ),
					'linkUrl'         => array(
						'url'      => isset( $item['linkUrl']['url'] ) ? esc_url_raw( (string) $item['linkUrl']['url'] ) : '',
						'target'   => isset( $item['linkUrl']['target'] ) ? sanitize_text_field( (string) $item['linkUrl']['target'] ) : '',
						'nofollow' => isset( $item['linkUrl']['nofollow'] ) ? sanitize_text_field( (string) $item['linkUrl']['nofollow'] ) : '',
					),
				);
				return $entry;
			},
			$input['process_steps'],
			array_keys( $input['process_steps'] )
		);
	}

	/* ── Title styling ────────────────────────────────────────────────── */
	if ( ! empty( $input['titleNmlColor'] ) ) {
		$attrs['titleNmlColor'] = sanitize_text_field( (string) $input['titleNmlColor'] );
	}
	if ( ! empty( $input['titleHvrColor'] ) ) {
		$attrs['titleHvrColor'] = sanitize_text_field( (string) $input['titleHvrColor'] );
	}
	$_typo_title_typo = tpgbp_mcp_typo_attr( $input, 'titleTypo', $font_attr );
	if ( null !== $_typo_title_typo ) {
		$attrs['titleTypo'] = $_typo_title_typo;
	}
	if ( ! empty( $input['titleTopSpace'] ) ) {
		$attrs['titleTopSpace'] = tpgbp_mcp_responsive_px( absint( $input['titleTopSpace'] ) );
	}

	/* ── Description styling ──────────────────────────────────────────── */
	if ( ! empty( $input['descNmlColor'] ) ) {
		$attrs['descNmlColor'] = sanitize_text_field( (string) $input['descNmlColor'] );
	}
	if ( ! empty( $input['descHvrColor'] ) ) {
		$attrs['descHvrColor'] = sanitize_text_field( (string) $input['descHvrColor'] );
	}
	$_typo_desc_typo = tpgbp_mcp_typo_attr( $input, 'descTypo', $font_attr );
	if ( null !== $_typo_desc_typo ) {
		$attrs['descTypo'] = $_typo_desc_typo;
	}
	if ( ! empty( $input['descTopSpace'] ) ) {
		$attrs['descTopSpace'] = tpgbp_mcp_responsive_px( absint( $input['descTopSpace'] ) );
	}

	/* ── Icon styling ─────────────────────────────────────────────────── */
	if ( ! empty( $input['iconSize'] ) ) {
		$attrs['iconSize'] = tpgbp_mcp_responsive_px( absint( $input['iconSize'] ) );
	}
	if ( ! empty( $input['iconNmlColor'] ) ) {
		$attrs['iconNmlColor'] = sanitize_text_field( (string) $input['iconNmlColor'] );
	}
	if ( ! empty( $input['iconHvrColor'] ) ) {
		$attrs['iconHvrColor'] = sanitize_text_field( (string) $input['iconHvrColor'] );
	}
	if ( ! empty( $input['bgSize'] ) ) {
		$attrs['bgSize'] = tpgbp_mcp_responsive_px( absint( $input['bgSize'] ) );
	}
	if ( ! empty( $input['normalBgColor'] ) ) {
		$attrs['normalBG'] = tpgbp_mcp_bg_color( (string) $input['normalBgColor'] );
	}
	if ( ! empty( $input['hoverBgColor'] ) ) {
		$attrs['hoverBG'] = tpgbp_mcp_bg_color( (string) $input['hoverBgColor'] );
	}
	if ( ! empty( $input['bgNmlB'] ) && is_array( $input['bgNmlB'] ) ) {
		$attrs['bgNmlB'] = tpgbp_mcp_border( $input['bgNmlB'] );
	}
	if ( ! empty( $input['bgHvrB'] ) && is_array( $input['bgHvrB'] ) ) {
		$attrs['bgHvrB'] = tpgbp_mcp_border( $input['bgHvrB'] );
	}
	if ( ! empty( $input['nmlBRadius'] ) && is_array( $input['nmlBRadius'] ) ) {
		$attrs['nmlBRadius'] = tpgbp_mcp_radius( $input['nmlBRadius'] );
	}
	if ( ! empty( $input['hvrBRadius'] ) && is_array( $input['hvrBRadius'] ) ) {
		$attrs['hvrBRadius'] = tpgbp_mcp_radius( $input['hvrBRadius'] );
	}
	if ( ! empty( $input['nmlBGShadow'] ) && is_array( $input['nmlBGShadow'] ) ) {
		$attrs['nmlBGShadow'] = tpgbp_mcp_bshadow( $input['nmlBGShadow'] );
	}
	if ( ! empty( $input['hvrBGShadow'] ) && is_array( $input['hvrBGShadow'] ) ) {
		$attrs['hvrBGShadow'] = tpgbp_mcp_bshadow( $input['hvrBGShadow'] );
	}

	/* ── Step text label styling ──────────────────────────────────────── */
	if ( ! empty( $input['textNmlColor'] ) ) {
		$attrs['textNmlColor'] = sanitize_text_field( (string) $input['textNmlColor'] );
	}
	if ( ! empty( $input['textHvrColor'] ) ) {
		$attrs['textHvrColor'] = sanitize_text_field( (string) $input['textHvrColor'] );
	}
	$_typo_text_typo = tpgbp_mcp_typo_attr( $input, 'textTypo', $font_attr );
	if ( null !== $_typo_text_typo ) {
		$attrs['textTypo'] = $_typo_text_typo;
	}

	/* ── Connector / Separator ────────────────────────────────────────── */
	if ( ! empty( $input['bType'] ) ) {
		$bt             = sanitize_key( (string) $input['bType'] );
		$allowed_bt     = array( 'solid', 'dashed', 'dotted', 'double', 'custom' );
		$attrs['bType'] = in_array( $bt, $allowed_bt, true ) ? $bt : 'solid';
	}
	if ( ! empty( $input['sepNmlColor'] ) ) {
		$attrs['sepNmlColor'] = sanitize_text_field( (string) $input['sepNmlColor'] );
	}
	if ( ! empty( $input['sepHvrColor'] ) ) {
		$attrs['sepHvrColor'] = sanitize_text_field( (string) $input['sepHvrColor'] );
	}
	if ( ! empty( $input['sepBSize'] ) ) {
		$attrs['sepBSize'] = tpgbp_mcp_responsive_px( absint( $input['sepBSize'] ) );
	}
	if ( ! empty( $input['sepSize'] ) ) {
		$attrs['sepSize'] = tpgbp_mcp_responsive_px( absint( $input['sepSize'] ) );
	}
	if ( ! empty( $input['sepOffset'] ) ) {
		$attrs['sepOffset'] = tpgbp_mcp_responsive_px( intval( $input['sepOffset'] ) );
	}
	if ( ! empty( $input['imgMaxSize'] ) ) {
		$attrs['imgMaxSize'] = tpgbp_mcp_responsive_px( absint( $input['imgMaxSize'] ) );
	}
	if ( ! empty( $input['customImg'] ) && is_array( $input['customImg'] ) ) {
		$attrs['customImg'] = tpgbp_mcp_process_steps_image_attr( $input['customImg'] );
	}

	/* ── Counter styling ──────────────────────────────────────────────── */
	if ( ! empty( $input['counterNmlColor'] ) ) {
		$attrs['counterNmlColor'] = sanitize_text_field( (string) $input['counterNmlColor'] );
	}
	if ( ! empty( $input['counterHvrColor'] ) ) {
		$attrs['counterHvrColor'] = sanitize_text_field( (string) $input['counterHvrColor'] );
	}
	$_typo_counter_typo = tpgbp_mcp_typo_attr( $input, 'counterTypo', $font_attr );
	if ( null !== $_typo_counter_typo ) {
		$attrs['counterTypo'] = $_typo_counter_typo;
	}
	if ( ! empty( $input['counterLeftSpace'] ) ) {
		$attrs['counterLeftSpace'] = tpgbp_mcp_responsive_px( intval( $input['counterLeftSpace'] ) );
	}
	if ( ! empty( $input['counterTopSpace'] ) ) {
		$attrs['counterTopSpace'] = tpgbp_mcp_responsive_px( intval( $input['counterTopSpace'] ) );
	}
	if ( ! empty( $input['counterPadding'] ) && is_array( $input['counterPadding'] ) ) {
		$attrs['counterPadding'] = tpgbp_mcp_spacing( $input['counterPadding'] );
	}
	if ( ! empty( $input['counterNmlBg'] ) ) {
		$attrs['counterNmlBG'] = tpgbp_mcp_bg_color( (string) $input['counterNmlBg'] );
	}
	if ( ! empty( $input['counterHvrBg'] ) ) {
		$attrs['counterHvrBG'] = tpgbp_mcp_bg_color( (string) $input['counterHvrBg'] );
	}
	if ( ! empty( $input['counterNmlB'] ) && is_array( $input['counterNmlB'] ) ) {
		$attrs['counterNmlB'] = tpgbp_mcp_border( $input['counterNmlB'] );
	}
	if ( ! empty( $input['counterHvrB'] ) && is_array( $input['counterHvrB'] ) ) {
		$attrs['counterHvrB'] = tpgbp_mcp_border( $input['counterHvrB'] );
	}
	if ( ! empty( $input['counterNmlBRadius'] ) && is_array( $input['counterNmlBRadius'] ) ) {
		$attrs['counterNmlBRadius'] = tpgbp_mcp_radius( $input['counterNmlBRadius'] );
	}
	if ( ! empty( $input['counterHvrBRadius'] ) && is_array( $input['counterHvrBRadius'] ) ) {
		$attrs['counterHvrBRadius'] = tpgbp_mcp_radius( $input['counterHvrBRadius'] );
	}
	if ( ! empty( $input['counterNmlShadow'] ) && is_array( $input['counterNmlShadow'] ) ) {
		$attrs['counterNmlShadow'] = tpgbp_mcp_bshadow( $input['counterNmlShadow'] );
	}
	if ( ! empty( $input['counterHvrShadow'] ) && is_array( $input['counterHvrShadow'] ) ) {
		$attrs['counterHvrShadow'] = tpgbp_mcp_bshadow( $input['counterHvrShadow'] );
	}

	/* ── Right-content card styling ───────────────────────────────────── */
	if ( ! empty( $input['contentPadding'] ) && is_array( $input['contentPadding'] ) ) {
		$attrs['contentPadding'] = tpgbp_mcp_spacing( $input['contentPadding'] );
	}
	if ( ! empty( $input['contentMargin'] ) ) {
		$attrs['contentMargin'] = tpgbp_mcp_responsive_px( intval( $input['contentMargin'] ) );
	}
	if ( ! empty( $input['contentNmlBgColor'] ) ) {
		$attrs['contentNmlBG'] = tpgbp_mcp_bg_color( (string) $input['contentNmlBgColor'] );
	}
	if ( ! empty( $input['contentHvrBgColor'] ) ) {
		$attrs['contentHvrBG'] = tpgbp_mcp_bg_color( (string) $input['contentHvrBgColor'] );
	}
	if ( ! empty( $input['contentNmlB'] ) && is_array( $input['contentNmlB'] ) ) {
		$attrs['contentNmlB'] = tpgbp_mcp_border( $input['contentNmlB'] );
	}
	if ( ! empty( $input['contentHvrB'] ) && is_array( $input['contentHvrB'] ) ) {
		$attrs['contentHvrB'] = tpgbp_mcp_border( $input['contentHvrB'] );
	}
	if ( ! empty( $input['contentNmlBRadius'] ) && is_array( $input['contentNmlBRadius'] ) ) {
		$attrs['contentNmlBRadius'] = tpgbp_mcp_radius( $input['contentNmlBRadius'] );
	}
	if ( ! empty( $input['contentHvrBRadius'] ) && is_array( $input['contentHvrBRadius'] ) ) {
		$attrs['contentHvrBRadius'] = tpgbp_mcp_radius( $input['contentHvrBRadius'] );
	}
	if ( ! empty( $input['contentNmlShadow'] ) && is_array( $input['contentNmlShadow'] ) ) {
		$attrs['contentNmlShadow'] = tpgbp_mcp_bshadow( $input['contentNmlShadow'] );
	}
	if ( ! empty( $input['contentHvrShadow'] ) && is_array( $input['contentHvrShadow'] ) ) {
		$attrs['contentHvrShadow'] = tpgbp_mcp_bshadow( $input['contentHvrShadow'] );
	}

	/* ── Per-step wrapper styling ─────────────────────────────────────── */
	if ( ! empty( $input['repPadding'] ) && is_array( $input['repPadding'] ) ) {
		$attrs['repPadding'] = tpgbp_mcp_spacing( $input['repPadding'] );
	}
	if ( ! empty( $input['repMargin'] ) && is_array( $input['repMargin'] ) ) {
		$attrs['repMargin'] = tpgbp_mcp_spacing( $input['repMargin'] );
	}
	if ( ! empty( $input['repNmlBgColor'] ) ) {
		$attrs['repNmlBG'] = tpgbp_mcp_bg_color( (string) $input['repNmlBgColor'] );
	}
	if ( ! empty( $input['repHvrBgColor'] ) ) {
		$attrs['repHvrBG'] = tpgbp_mcp_bg_color( (string) $input['repHvrBgColor'] );
	}
	if ( ! empty( $input['repNmlB'] ) && is_array( $input['repNmlB'] ) ) {
		$attrs['repNmlB'] = tpgbp_mcp_border( $input['repNmlB'] );
	}
	if ( ! empty( $input['repHvrB'] ) && is_array( $input['repHvrB'] ) ) {
		$attrs['repHvrB'] = tpgbp_mcp_border( $input['repHvrB'] );
	}
	if ( ! empty( $input['repNmlBRadius'] ) && is_array( $input['repNmlBRadius'] ) ) {
		$attrs['repNmlBRadius'] = tpgbp_mcp_radius( $input['repNmlBRadius'] );
	}
	if ( ! empty( $input['repHvrBRadius'] ) && is_array( $input['repHvrBRadius'] ) ) {
		$attrs['repHvrBRadius'] = tpgbp_mcp_radius( $input['repHvrBRadius'] );
	}
	if ( ! empty( $input['repNmlShadow'] ) && is_array( $input['repNmlShadow'] ) ) {
		$attrs['repNmlShadow'] = tpgbp_mcp_bshadow( $input['repNmlShadow'] );
	}
	if ( ! empty( $input['repHvrShadow'] ) && is_array( $input['repHvrShadow'] ) ) {
		$attrs['repHvrShadow'] = tpgbp_mcp_bshadow( $input['repHvrShadow'] );
	}

	/* ── Carousel ─────────────────────────────────────────────────────── */
	if ( ! empty( $input['carouselToggle'] ) ) {
		$attrs['carouselToggle'] = true;
	}
	if ( ! empty( $input['carouselEffect'] ) ) {
		$attrs['carouselEffect'] = sanitize_text_field( (string) $input['carouselEffect'] );
	}

	// Common attrs (animation, identity, layout, transition, global spacing/bg/border/radius/shadow, transform, raw settings).
	tpgbp_mcp_apply_common_attrs( $attrs, $input );

	// ---------------------------------------------------------------------
	// Build, insert, save.
	// ---------------------------------------------------------------------
	return tpgbp_mcp_finalize_insertion( $block_name, $block_id, $attrs, $blocks, $input );
}
