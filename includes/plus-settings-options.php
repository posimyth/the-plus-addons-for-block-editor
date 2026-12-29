<?php
/**
 * TPGB Gutenberg Settings Options
 *
 * @since 1.0.0
 * @package ThePluginAddonsForBlockEditor
 */

// phpcs:disable Squiz.PHP.CommentedOutCode.Found
// phpcs:disable Squiz.Commenting.InlineComment.InvalidEndChar

// phpcs:disable WordPress.Files.FileName
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tpgb_ Gutenberg_ Settings_ Options.
 *
 * @since 1.0.0
 */
class Tpgb_Gutenberg_Settings_Options {

	/**
	 * Setting Name/Title
	 *
	 * @var string
	 */
	protected $setting_name = '';
	/**
	 * Setting logo.
	 *
	 * @var string
	 */
	protected $setting_logo = '';

	/**
	 * Options Page hook
	 *
	 * @var string
	 */
	protected $block_lists = array();
	/**
	 * Block extra.
	 *
	 * @var array
	 */
	protected $block_extra = array();

	/**
	 * Constructor
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		if ( is_admin() ) {

			add_action( 'init', array( $this, 'nexter_block_init' ) );

			add_action( 'wp_ajax_tpgb_blocks_opts_save', array( $this, 'tpgb_blocks_opts_save_action' ) );
			add_action( 'wp_ajax_tpgb_connection_data_save', array( $this, 'tpgb_connection_data_save_action' ) );
			add_action( 'wp_ajax_tpgb_custom_css_js_save', array( $this, 'tpgb_custom_css_js_save_action' ) );
			add_action( 'wp_ajax_tpgb_is_block_used_not', array( $this, 'tpgb_is_block_used_not_fun' ) );
			add_action( 'wp_ajax_tpgb_unused_disable_block', array( $this, 'tpgb_disable_unsed_block_fun' ) );
			add_action( 'wp_ajax_tpgb_performance_opt_cache', array( $this, 'tpgb_performance_opt_cache_save_action' ) );

			if ( ! defined( 'NEXTER_EXT_VER' ) ) {
				add_action( 'admin_enqueue_scripts', array( $this, 'tpgb_dash_admin_scripts' ), 10, 1 );
			}
			// Install WdesignKit.
			add_action( 'wp_ajax_nexter_ext_plugin_install', array( $this, 'nexter_ext_plugin_install_ajax' ) );

			// Remove All Notice From Dashboard Screnn.
			add_action( 'admin_head', array( $this, 'nxt_remove_admin_notices_page' ) );

			// Install Nexter Theme.
			add_action( 'wp_ajax_nexter_ext_theme_install', array( $this, 'nexter_ext_theme_install_ajax' ) );

			// add Filter to Enable All Block.
			add_filter( 'tpgb_blocks_enable_all', array( $this, 'tpgb_blocks_enable_all_filter' ) );

			// Scan Unused Block & Disabled it filter function.
			add_filter( 'tpgb_disable_unsed_block_filter', array( $this, 'tpgb_disable_unsed_block_filter_fun' ) );

			// Wdesignkit Block Enable Ajax.
			add_action( 'wp_ajax_nxt_wdk_widget_ajax_call', array( $this, 'nxt_wdk_widget_ajax_callback' ) );

			// WDesignKit Template Block List Merge hook.
			add_filter( 'nexter_block_list_merge', array( $this, 'nexter_block_list_merge_action' ), 10, 1 );

			// Store User Data in Database From Onborading.
			add_action( 'wp_ajax_nxt_boarding_store', array( $this, 'nxt_block_boarding_store' ) );

			add_filter( 'nxt_dashboard_localize_data', array( $this, 'localize_data' ), 10, 1 );

			add_filter(
				'admin_body_class',
				function ( $classes ) {
					if ( isset( $_GET['page'] ) && 'nxt_builder' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
						$classes .= ' post-type-nxt_builder nxt-page-nexter-builder ';
					}
					return $classes;
				},
				11
			);

			add_action( 'wp_ajax_nexter_temp_api_call', array( $this, 'nexter_temp_api_call' ) );
		}
	}

	/**
	 * Initiate Nexter Block
	 *
	 * @since 4.2.0
	 */
	public function nexter_block_init() {
		if ( defined( 'TPGBP_VERSION' ) ) {
			$options            = get_option( 'tpgb_white_label' );
			$this->setting_name = ( isset( $options['brand_name'] ) && ! empty( $options['brand_name'] ) ) ? $options['brand_name'] : ( ! empty( $options['tpgb_plugin_name'] ) ? $options['tpgb_plugin_name'] : __( 'Nexter', 'the-plus-addons-for-block-editor' ) );
			$this->setting_logo = ( isset( $options['theme_logo'] ) && ! empty( $options['theme_logo'] ) ) ? $options['theme_logo'] : ( isset( $options['tpgb_plus_logo'] ) && ! empty( $options['tpgb_plus_logo'] ) ? $options['tpgb_plus_logo'] : esc_url( TPGB_URL . 'dashboard/assets/svg/navbox/nexter-logo.svg' ) );
		} else {
			$this->setting_name = esc_html__( 'Nexter', 'the-plus-addons-for-block-editor' );
			$this->setting_logo = esc_url( TPGB_URL . 'dashboard/assets/svg/navbox/nexter-logo.svg' );
		}

		$this->block_listout();
	}

	/**
	 * Initiate our hooks
	 *
	 * @since 1.0.0
	 */
	public function hooks() {
		if ( is_admin() ) {
			add_action( 'nxt_new_update_notice', array( $this, 'nxt_new_update_notice_callback' ) );
			if ( ! defined( 'NEXTER_EXT_VER' ) ) {
				add_action( 'admin_menu', array( $this, 'add_options_page' ) );
			}
		}
	}

	/**
	 * Replace Textdomain Recursive
	 *
	 * @since 4.6.0
	 * @param array $array The array.
	 */
	public function nxt_replace_blockcate_domain( $array ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.stringFound,Universal.NamingConventions.NoReservedKeywordParameterNames.arrayFound

		foreach ( $array as $key => $item ) {
			if ( isset( $item['block_cate'] ) ) {

				// Replace ONLY the text-domain inside esc_html__().
				$array[ $key ]['block_cate'] = str_replace(
					'the-plus-addons-for-block-editor',
					'nexter-extension',
					$item['block_cate']
				);
			}
		}

		return $array;
	}

	/**
	 * Localize Data
	 *
	 * @since 4.6.0
	 * @param array $data The data.
	 */
	public function localize_data( $data ) {
		$default_load = get_option( 'tpgb_normal_blocks_opts' );
		// Apply Filters.
		$nxt_format_widget = array();
		if ( has_filter( 'nxt_wdk_widget_ajax_call' ) ) {
			$wdk_widget_data = apply_filters( 'nxt_wdk_widget_ajax_call', 'nxt_wdk_get_widget_ajax' );
			foreach ( $wdk_widget_data as $block ) {
				$unique_key = isset( $block['title'] ) ? $block['title'] : 'block_' . $block['id'];

				$nxt_format_widget[ $unique_key ] = array(
					'label'      => esc_html( $block['title'] ),
					'demoUrl'    => esc_url( $block['live_demo'] ),
					'docUrl'     => '',
					'videoUrl'   => '',
					'tag'        => 'pro' === $block['free_pro'] ? 'pro' : 'free',
					'block_cate' => esc_html__( 'WDesignKit', 'the-plus-addons-for-block-editor' ),
					'keyword'    => array(),
					'w_unique'   => $block['id'],
					'uniqueId'   => $block['w_unique'],
				);
				if ( isset( $block['w_type'] ) && ! empty( $block['w_type'] ) ) {
					if ( 'Publish' === $block['w_type'] ) {
						$nxt_format_widget[ $unique_key ]['w_type'] = 'Publish';
					} elseif ( 'Draft' === $block['w_type'] ) {
						$nxt_format_widget[ $unique_key ]['w_type'] = 'Draft';
					}
				}
			}
		}

		$ext_option = get_option( 'tpgb_connection_data' );

		if ( is_array( $ext_option ) && isset( $ext_option['nxtAiSettings'] ) && ! empty( $ext_option['nxtAiSettings'] ) ) {
			$decrypted = Tp_Blocks_Helper::tpgb_simple_decrypt( $ext_option['nxtAiSettings'], 'dy' );

			// Convert JSON string → PHP array.
			$decoded = json_decode( $decrypted, true );

			// Safety check.
			if ( json_last_error() === JSON_ERROR_NONE ) {
				$ext_option['nxtAiSettings'] = $decoded;
			} else {
				// Fallback: keep decrypted string if JSON fails.
				$ext_option['nxtAiSettings'] = $decrypted;
			}
		}

		// Merge WDesignKit Block List.
		$data['tpgb_nonce']                 = wp_create_nonce( 'nexter_admin_nonce' );
		$data['tpgb_url']                   = TPGB_URL . 'dashboard/';
		$data['tpgb_pro']                   = defined( 'TPGBP_VERSION' );
		$data['dashData']['blockList']      = array_merge( $this->nxt_replace_blockcate_domain( $this->block_lists ), $this->nxt_replace_blockcate_domain( $this->block_extra ), (array) $nxt_format_widget );
		$data['dashData']['avtiveBlock']    = ( isset( $default_load['enable_normal_blocks'] ) && is_array( $default_load['enable_normal_blocks'] ) ) ? count(
			array_filter(
				$default_load['enable_normal_blocks'],
				function ( $block ) {
					return strpos( $block, 'tp-' ) === 0;
				}
			)
		) : 0;
		$data['dashData']['enableBlock']    = array_merge( is_array( $default_load['enable_normal_blocks'] ) ? $default_load['enable_normal_blocks'] : array(), isset( $default_load['tp_extra_option'] ) && is_array( $default_load['tp_extra_option'] ) ? $default_load['tp_extra_option'] : array() );
		$data['dashData']['extOption']      = $ext_option;
		$data['dashData']['rollbacVer']     = Tpgb_Rollback::get_rollback_versions();
		$data['dashData']['tpgb_keyActmsg'] = class_exists( 'Tpgb_Pro_Library' ) ? Tpgb_Pro_Library::tpgb_pro_activate_msg() : '';
		// $data['dashData']['nxtactivateKey'] = get_option('tpgb_activate'); // phpcs:ignore Squiz.PHP.CommentedOutCode.Found
		$data['dashData']['tpgb_activePlan'] = ( class_exists( 'Tpgb_Pro_Library' ) && method_exists( 'Tpgb_Pro_Library', 'tpgb_get_activate_plan' ) ) ? Tpgb_Pro_Library::tpgb_get_activate_plan() : '';
		$data['dashData']['cacheData']       = array( get_option( 'tpgb_performance_cache' ), get_option( 'tpgb_delay_css_js' ), get_option( 'tpgb_defer_css_js' ) );
		$data['dashData']['customCode']      = get_option( 'tpgb_custom_css_js' );
		$data['dashData']['nxt_onboarding']  = get_option( 'nxt_onboarding_done' );
		$data['dashData']['nxt_wdkit_url']   = 'https://wdesignkit.com/';
		$data['dashData']['extensionPro']    = defined( 'NXT_PRO_EXT_VER' );
		$data['dashData']['tpgbRollbackUrl'] = wp_nonce_url( admin_url( 'admin-post.php?action=tpgb_rollback&version=TPGB_VERSION' ), 'tpgb_rollback' );
		$data['dashData']['settingData']     = $this->tpgb_get_blocks_settings_data();
		return $data;
	}

	/**
	 * Nxt new update notice callback.
	 */
	public function nxt_new_update_notice_callback() {
		$data = get_option( 'nxt_ext_menu_notice_count', array() );
		if ( ! is_array( $data ) ) {
			$data = array();
		}
		$flag                      = isset( $data['notice_flag'] ) ? intval( $data['notice_flag'] ) : 1;
		$data['menu_notice_count'] = $flag;
		update_option( 'nxt_ext_menu_notice_count', $data );
	}

	/**
	 * Nxt notice should show.
	 *
	 * @return mixed The result.
	 */
	public function nxt_notice_should_show() {
		$data = get_option( 'nxt_ext_menu_notice_count', array() );
		if ( ! is_array( $data ) ) {
			return false;
		}
		$menu_count = isset( $data['menu_notice_count'] ) ? intval( $data['menu_notice_count'] ) : 0;
		$flag       = isset( $data['notice_flag'] ) ? intval( $data['notice_flag'] ) : 1;
		return $menu_count < $flag;
	}

	/**
	 * Add menu options page
	 *
	 * @since 1.0.0
	 */
	public function add_options_page() {
		global $submenu;
		unset( $submenu['themes.php'][20] );
		unset( $submenu['themes.php'][15] );

		$options = get_option( 'tpgb_white_label' );

		// Set default or dynamic icon.
		$menu_icon = 'dashicons-nxt-builder-groups';
		if ( isset( $options['theme_logo'] ) && ! empty( $options['theme_logo'] ) ) {
			$menu_icon = esc_url( $options['theme_logo'] );
		} elseif ( isset( $options['tpgb_plus_logo'] ) && ! empty( $options['tpgb_plus_logo'] ) ) {
			$menu_icon = esc_url( $options['tpgb_plus_logo'] );
		}

		add_menu_page(
			esc_html( $this->setting_name ),
			esc_html( $this->setting_name ),
			'manage_options',
			'nexter_welcome',
			array( $this, 'nexter_ext_dashboard' ),
			$menu_icon,
			58
		);

		add_submenu_page(
			'nexter_welcome',
			__( 'Dashboard', 'the-plus-addons-for-block-editor' ),
			__( 'Dashboard', 'the-plus-addons-for-block-editor' ),
			'manage_options',
			'nexter_welcome',
		);

		if ( ! isset( $options['nxt_template_tab'] ) || ( isset( $options['nxt_template_tab'] ) && 'on' !== $options['nxt_template_tab'] ) ) {
			add_submenu_page(
				'nexter_welcome',
				__( 'Templates', 'the-plus-addons-for-block-editor' ),
				__( 'Templates', 'the-plus-addons-for-block-editor' ),
				'manage_options',
				'nexter_welcome#/templates',
				array( $this, 'nexter_ext_dashboard' ),
			);
		}
		add_submenu_page(
			'nexter_welcome',
			__( 'Blocks', 'the-plus-addons-for-block-editor' ),
			__( 'Blocks', 'the-plus-addons-for-block-editor' ),
			'manage_options',
			'nexter_welcome#/blocks',
			array( $this, 'nexter_ext_dashboard' ),
		);
		add_submenu_page(
			'nexter_welcome',
			__( 'Theme Builder', 'the-plus-addons-for-block-editor' ),
			__( 'Theme Builder', 'the-plus-addons-for-block-editor' ),
			'manage_options',
			'nexter_welcome#',
			array( $this, 'nexter_blocks_builder_display' )
		);
		add_submenu_page(
			'nexter_welcome',
			__( 'Code Snippets', 'the-plus-addons-for-block-editor' ),
			__( 'Code Snippets', 'the-plus-addons-for-block-editor' ),
			'manage_options',
			'nexter_welcome#/code_snippets',
			array( $this, 'nexter_ext_dashboard' ),
		);
		add_submenu_page(
			'nexter_welcome',
			__( 'Extensions', 'the-plus-addons-for-block-editor' ),
			__( 'Extensions', 'the-plus-addons-for-block-editor' ),
			'manage_options',
			'nexter_welcome#/utilities',
			array( $this, 'nexter_ext_dashboard' ),
		);
		add_submenu_page(
			'nexter_welcome',
			__( 'Theme Customizer', 'the-plus-addons-for-block-editor' ),
			__( 'Theme Customizer', 'the-plus-addons-for-block-editor' ),
			'manage_options',
			'nexter_welcome#/theme_customizer',
			array( $this, 'nexter_ext_dashboard' ),
		);

		add_submenu_page( 'nexter_welcome', esc_html__( 'Patterns', 'the-plus-addons-for-block-editor' ), esc_html__( 'Patterns', 'the-plus-addons-for-block-editor' ), 'manage_options', esc_url( admin_url( 'edit.php?post_type=wp_block' ) ) );

		$is_sub = get_option( 'tpgb_connection_data' );
		if ( defined( 'TPGBP_VERSION' ) && defined( 'TPGBP_PATH' ) && ( empty( $is_sub ) || ( ! empty( $is_sub ) && ! isset( $is_sub['nxt_form_submission_Disable'] ) ) || ( isset( $is_sub['nxt_form_submission_Disable'] ) && 'enable' === $is_sub['nxt_form_submission_Disable'] ) ) ) {
			add_submenu_page(
				'nexter_welcome',
				__( 'Form Submissions', 'the-plus-addons-for-block-editor' ),
				__( 'Form Submissions', 'the-plus-addons-for-block-editor' ),
				'manage_options',
				'nxt-form-submissions',
				array( $this, 'nxt_load_submissions_handler' )
			);
		}

		if ( ! defined( 'TPGBP_VERSION' ) ) {
			add_submenu_page(
				'nexter_welcome',
				esc_html__( 'Get Nexter Pro', 'the-plus-addons-for-block-editor' ),
				esc_html__( 'Get Nexter Pro', 'the-plus-addons-for-block-editor' ),
				'manage_options',
				esc_url( 'https://nexterwp.com/pricing/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings' )
			);
		}

		add_action( 'admin_footer', array( $this, 'nxt_link_in_new_tab' ) );

		// Hook to modify the submenu head title.
		// add_action('admin_menu', array($this, 'nxt_submenu_head_title') , 101); // phpcs:ignore Squiz.Commenting.InlineComment.InvalidEndChar
	}

	/**
	 * Parent Page Rename in Sub menu
	 *
	 * @since 2.0.0
	 */
	public function nxt_submenu_head_title() {
		global $submenu;
		if ( isset( $submenu['nexter_welcome'] ) ) {
			$submenu['nexter_welcome'][0][0] = esc_html__( 'Dashboard', 'the-plus-addons-for-block-editor' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}
	}

	/**
	 * Open Link in New Tab WordPress Menu
	 *
	 * @since 2.0.0
	 */
	public function nxt_link_in_new_tab() {
		?>
		<script type="text/javascript">
			document.addEventListener('DOMContentLoaded', function() {
				var upgradeLink = document.querySelector('a[href*="https://nexterwp.com/pricing/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings"]');
				if (upgradeLink) {
					upgradeLink.setAttribute('target', '_blank');
					upgradeLink.setAttribute('rel', 'noopener noreferrer');
				}
				<?php if ( $this->nxt_notice_should_show() ) { ?> 
					var menuItem = document.querySelector('.toplevel_page_nexter_welcome.menu-top');
					if (menuItem) {
						menuItem.classList.add('nxt-admin-notice-active');
					} 
				<?php } ?>

				// const menuLinks = document.querySelectorAll( "#toplevel_page_nexter_welcome_page .wp-submenu a" );

				// menuLinks.forEach((link) => {
				//     if (link.href.includes("nexter_welcome_page#")) {
				//     link.addEventListener("click", (e) => {
				//         e.preventDefault();
				//         const url = new URL(link.href);
				//         window.location.hash = url.hash; // update hash only
				//     });
				//     }
				// });
			});
		</script>
		<?php
	}

	/**
	 * Enqueue DashBoard Scripts admin area.
	 *
	 * @since 2.0.0
	 */
	/* // phpcs:ignore Squiz.Commenting.BlockComment.NoEmptyLineBefore,Squiz.Commenting.BlockComment.NoCapital,Squiz.Commenting.BlockComment.CloserSameLine
	 * Enqueue DashBoard Scripts admin area.
	 * @since 2.0.0
	 * @param mixed $page The page.
	 */
	public function tpgb_dash_admin_scripts( $page ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter, Squiz.Commenting.FunctionComment

		$wdadded      = false;
		$nxtextension = false;

		include_once ABSPATH . 'wp-admin/includes/plugin.php';
		$pluginslist = get_plugins();
		if ( isset( $pluginslist['wdesignkit/wdesignkit.php'] ) && ! empty( $pluginslist['wdesignkit/wdesignkit.php'] ) ) {
			if ( is_plugin_active( 'wdesignkit/wdesignkit.php' ) ) {
				$wdadded = true;
			}
		}

		$extensionactivate = false;
		if ( isset( $pluginslist['nexter-extension/nexter-extension.php'] ) && ! empty( $pluginslist['nexter-extension/nexter-extension.php'] ) ) {
			if ( is_plugin_active( 'nexter-extension/nexter-extension.php' ) ) {
				$nxtextension = true;
			} else {
				$extensionactivate = true;
			}
		}

		if ( isset( $_GET['page'] ) && 'nexter_welcome' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$this->tpgb_dash_enqueue_style();
			$this->tpgb_dash_enqueue_scripts();
		} elseif ( isset( $_GET['page'] ) && 'nxt_builder' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			// Theme Builder JS Enqueue.
			wp_enqueue_style( 'nexter-theme-builder', TPGB_URL . 'dashboard/theme-builder/build/index.css', array(), TPGB_VERSION, 'all' );

			wp_enqueue_script( 'nexter-theme-builder', TPGB_URL . 'dashboard/theme-builder/build/index.js', array( 'react', 'react-dom', 'wp-dom-ready', 'wp-i18n' ), TPGB_VERSION, true );

			$nexter_theme_builder_config = array(
				'adminUrl'          => admin_url(),
				'ajaxurl'           => admin_url( 'admin-ajax.php' ),
				'ajax_nonce'        => wp_create_nonce( 'nexter_admin_nonce' ),
				'assets'            => TPGB_URL . 'dashboard/theme-builder/assets/',
				'is_pro'            => ( defined( 'NXT_PRO_EXT' ) ) ? true : false,
				'dashboard_url'     => admin_url( 'admin.php?page=nexter_welcome' ),
				'version'           => TPGB_VERSION,
				'import_temp_nonce' => wp_create_nonce( 'nxt_ajax' ),
				'wdkPlugin'         => $wdadded,
				'extensioninstall'  => $nxtextension,
				'extensionactivate' => $extensionactivate,
			);

			wp_localize_script( 'nexter-theme-builder', 'nexter_theme_builder_config', $nexter_theme_builder_config );

			wp_set_script_translations( 'nexter-theme-builder', 'the-plus-addons-for-block-editor', TPGB_PATH . '/languages/' );

		} elseif ( isset( $_GET['page'] ) && 'nxt_code_snippets' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			wp_enqueue_style( 'nxt-code-snippet-style', TPGB_URL . 'dashboard/code-snippets/index.css', array(), TPGB_VERSION, 'all' );

			wp_enqueue_script( 'nxt-code-snippet', TPGB_URL . 'dashboard/code-snippets/index.js', array( 'react', 'react-dom', 'react-jsx-runtime', 'wp-i18n', 'wp-dom-ready' ), TPGB_VERSION, true );

			// Attach JavaScript translations.
			wp_set_script_translations(
				'nxt-code-snippet',
				'the-plus-addons-for-block-editor',
			);
			wp_localize_script(
				'nxt-code-snippet',
				'nxt_code_snippet_data',
				array(
					'ajax_url'          => admin_url( 'admin-ajax.php' ),
					'ajax_nonce'        => wp_create_nonce( 'nexter_admin_nonce' ),
					'extensioninstall'  => $nxtextension,
					'extensionactivate' => $extensionactivate,
				)
			);
		}
	}

	/**
	 * The white-label name in force for each product, for the dashboard's lists and menu.
	 * White label is a Pro feature, so a product's name is only sent while its Pro plugin is
	 * active; the Pro name wins, then the Free one, and empty means "use the stock name".
	 */
	public function nxt_wl_product_names() {
		$names = array(
			'blocks'    => '',
			'extension' => '',
		);

		$blk = get_option( 'tpgb_white_label' );
		if ( defined( 'TPGBP_VERSION' ) && is_array( $blk ) ) {
			$name            = ! empty( $blk['tpgb_plugin_name'] ) ? $blk['tpgb_plugin_name'] : ( ! empty( $blk['tpgb_free_plugin_name'] ) ? $blk['tpgb_free_plugin_name'] : '' );
			$names['blocks'] = sanitize_text_field( $name );
		}

		$ext = get_option( 'nexter_white_label' );
		if ( defined( 'NXT_PRO_EXT' ) && is_array( $ext ) ) {
			$name               = ! empty( $ext['nxt_pro_plugin_name'] ) ? $ext['nxt_pro_plugin_name'] : ( ! empty( $ext['nxt_free_plugin_name'] ) ? $ext['nxt_free_plugin_name'] : '' );
			$names['extension'] = sanitize_text_field( $name );
		}

		return $names;
	}

	/**
	 * The build's own content hash is the asset version, so a rebuilt bundle is fetched even when
	 * the plugin version has not changed; the plugin version is the fallback.
	 *
	 * @since 2.0.0
	 */
	public function tpgb_dash_asset_version() {
		$ver_file = TPGB_PATH . 'dashboard/build/index.asset.php';
		if ( file_exists( $ver_file ) ) {
			$ver_asset = include $ver_file;
			if ( is_array( $ver_asset ) && ! empty( $ver_asset['version'] ) ) {
				return $ver_asset['version'];
			}
		}
		return TPGB_VERSION;
	}

	/**
	 * Enqueue Styles admin area.
	 *
	 * @since 2.0.0
	 */
	public function tpgb_dash_enqueue_style() {
		wp_enqueue_style( 'tpgb-dash-style', TPGB_URL . 'dashboard/build/index.css', array(), $this->tpgb_dash_asset_version(), 'all' );
	}

	/**
	 * Enqueue script admin area.
	 *
	 * @since 2.0.0
	 */
	public function tpgb_dash_enqueue_scripts() {
		$user         = wp_get_current_user();
		$default_load = get_option( 'tpgb_normal_blocks_opts' );
		$rollback_url = wp_nonce_url( admin_url( 'admin-post.php?action=tpgb_rollback&version=TPGB_VERSION' ), 'tpgb_rollback' );
		$dash_data    = array();
		$wdadded      = false;
		$nxtextension = false;
		$uichemy      = false;
		$nxtheme      = false;
		$plus_addons  = false;

		include_once ABSPATH . 'wp-admin/includes/plugin.php';

		$pluginslist = get_plugins();

		$wdkactive = false;
		if ( isset( $pluginslist['wdesignkit/wdesignkit.php'] ) && ! empty( $pluginslist['wdesignkit/wdesignkit.php'] ) ) {
			if ( is_plugin_active( 'wdesignkit/wdesignkit.php' ) ) {
				$wdadded = true;
			} else {
				$wdkactive = true;
			}
		}

		$extensionactivate = false;
		if ( isset( $pluginslist['nexter-extension/nexter-extension.php'] ) && ! empty( $pluginslist['nexter-extension/nexter-extension.php'] ) ) {
			if ( is_plugin_active( 'nexter-extension/nexter-extension.php' ) ) {
				$nxtextension = true;
			} else {
				$extensionactivate = true;
			}
		}

		$nxt_plugin   = false;
		$tpgbactivate = false;
		if ( isset( $pluginslist['the-plus-addons-for-block-editor/the-plus-addons-for-block-editor.php'] ) && ! empty( $pluginslist['the-plus-addons-for-block-editor/the-plus-addons-for-block-editor.php'] ) ) {
			if ( is_plugin_active( 'the-plus-addons-for-block-editor/the-plus-addons-for-block-editor.php' ) ) {
				$nxt_plugin = true;
			} else {
				$tpgbactivate = true;
			}
		}

		$uichemyactive = false;
		if ( isset( $pluginslist['uichemy/uichemy.php'] ) && ! empty( $pluginslist['uichemy/uichemy.php'] ) ) {
			if ( is_plugin_active( 'uichemy/uichemy.php' ) ) {
				$uichemy = true;
			} else {
				$uichemyactive = true;
			}
		}

		// Sticky Header Effects for Elementor, listed under More Products and on Home.
		$she_addon = false;
		$sheactive = false;
		if ( isset( $pluginslist['sticky-header-effects-for-elementor/sticky-header-effects-for-elementor.php'] ) ) {
			if ( is_plugin_active( 'sticky-header-effects-for-elementor/sticky-header-effects-for-elementor.php' ) ) {
				$she_addon = true;
			} else {
				$sheactive = true;
			}
		}

		$active_theme = wp_get_theme();
		$theme_name   = $active_theme->get( 'Name' );
		if ( isset( $theme_name ) && ! empty( $theme_name ) && 'Nexter' === $theme_name ) {
			$nxtheme = true;
		} elseif ( file_exists( WP_CONTENT_DIR . '/themes/' . 'nexter' ) && 'Nexter' !== $theme_name ) { // phpcs:ignore Generic.Strings.UnnecessaryStringConcat.Found
			$nxtheme = 'available';
		}

		$tpaeactive = false;
		if ( isset( $pluginslist['the-plus-addons-for-elementor-page-builder/theplus_elementor_addon.php'] ) && ! empty( $pluginslist['the-plus-addons-for-elementor-page-builder/theplus_elementor_addon.php'] ) ) {
			if ( is_plugin_active( 'the-plus-addons-for-elementor-page-builder/theplus_elementor_addon.php' ) ) {
				$plus_addons = true;
			} else {
				$tpaeactive = true;
			}
		}

		// Apply Filters.
		$nxt_format_widget = array();
		if ( has_filter( 'nxt_wdk_widget_ajax_call' ) ) {
			$wdk_widget_data = apply_filters( 'nxt_wdk_widget_ajax_call', 'nxt_wdk_get_widget_ajax' );
			foreach ( $wdk_widget_data as $block ) {
				$unique_key = isset( $block['title'] ) ? $block['title'] : 'block_' . $block['id'];

				$nxt_format_widget[ $unique_key ] = array(
					'label'      => esc_html( $block['title'] ),
					'demoUrl'    => esc_url( $block['live_demo'] ),
					'docUrl'     => '',
					'videoUrl'   => '',
					'tag'        => 'pro' === $block['free_pro'] ? 'pro' : 'free',
					'block_cate' => esc_html__( 'WDesignKit', 'the-plus-addons-for-block-editor' ),
					'keyword'    => array(),
					'w_unique'   => $block['id'],
					'uniqueId'   => $block['w_unique'],
				);

				if ( isset( $block['w_type'] ) && ! empty( $block['w_type'] ) ) {
					if ( 'Publish' === $block['w_type'] ) {
						$nxt_format_widget[ $unique_key ]['w_type'] = 'Publish';
					} elseif ( 'Draft' === $block['w_type'] ) {
						$nxt_format_widget[ $unique_key ]['w_type'] = 'Draft';
					}
				}
			}
		}

		if ( is_multisite() ) {
			$main_site_id = get_main_site_id();
			$licence_key  = get_blog_option( $main_site_id, 'tpgb_activate', array() );
			if ( empty( $licence_key ) ) {
					$licence_key = get_option( 'tpgb_activate' );
			}
		} else {
				$licence_key = get_option( 'tpgb_activate' );
		}

		if ( $user ) {

			$ext_option = get_option( 'tpgb_connection_data' );

			if ( is_array( $ext_option ) && isset( $ext_option['nxtAiSettings'] ) && ! empty( $ext_option['nxtAiSettings'] ) ) {
				$decrypted = Tp_Blocks_Helper::tpgb_simple_decrypt( $ext_option['nxtAiSettings'], 'dy' );

				// Convert JSON string → PHP array.
				$decoded = json_decode( $decrypted, true );

				// Safety check.
				if ( json_last_error() === JSON_ERROR_NONE ) {
					$ext_option['nxtAiSettings'] = $decoded;
				} else {
					// Fallback: keep decrypted string if JSON fails.
					$ext_option['nxtAiSettings'] = $decrypted;
				}
			}

			$dash_data = array(
				'userData'                     => array(
					'userName'    => esc_html( $user->display_name ),
					'profileLink' => esc_url( get_avatar_url( $user->ID ) ),
					'userEmail'   => get_option( 'admin_email' ),
					'siteUrl'     => get_option( 'siteurl' ),
				),
				'whiteLabelData'               => array(
					'brandname' => $this->setting_name,
					'brandlogo' => $this->setting_logo,
				),
				'blockList'                    => array_merge( $this->block_extra, $this->block_lists, (array) $nxt_format_widget ),
				'avtiveBlock'                  => ( isset( $default_load['enable_normal_blocks'] ) && is_array( $default_load['enable_normal_blocks'] ) ) ? count(
					array_filter(
						$default_load['enable_normal_blocks'],
						function ( $block ) {
							return strpos( $block, 'tp-' ) === 0;
						}
					)
				) : 0,
				'enableBlock'                  => array_merge(
					is_array( $default_load['enable_normal_blocks'] ) ? $default_load['enable_normal_blocks'] : array(),
					isset( $default_load['tp_extra_option'] ) && is_array( $default_load['tp_extra_option'] ) ? $default_load['tp_extra_option'] : array()
				),
				'extOption'                    => $ext_option,
				'cacheData'                    => array( get_option( 'tpgb_performance_cache' ), get_option( 'tpgb_delay_css_js' ), get_option( 'tpgb_defer_css_js' ) ),
				'customCode'                   => get_option( 'tpgb_custom_css_js' ),
				'rollbacVer'                   => Tpgb_Rollback::get_rollback_versions(),
				'tpgbRollbackUrl'              => $rollback_url,
				'wdadded'                      => $wdadded,
				'nexterBlock'                  => $nxt_plugin,
				'tpgbinstall'                  => $nxt_plugin,
				'nexterThemeActive'            => ( defined( 'NXT_VERSION' ) ) ? true : false,
				'wdTemplates'                  => array(),
				'nexterext'                    => $nxtextension,
				'extensioninstall'             => $nxtextension,
				'extensionPro'                 => defined( 'NXT_PRO_EXT_VER' ),
				'wpVersion'                    => get_bloginfo( 'version' ),
				'pluginVer'                    => TPGB_VERSION,
				'uichemy'                      => $uichemy,
				'nextheme'                     => $nxtheme,
				'wlProductNames'               => $this->nxt_wl_product_names(),
				'nexterThemeIntall'            => $nxtheme,
				'nexterCustLink'               => admin_url( 'customize.php' ),
				'whiteLabel'                   => get_option( 'tpgb_white_label' ),
				'keyActmsg'                    => class_exists( 'Tpgb_Pro_Library' ) ? Tpgb_Pro_Library::tpgb_pro_activate_msg() : '',
				'nxtactivateKey'               => $licence_key,
				'activePlan'                   => ( class_exists( 'Tpgb_Pro_Library' ) && method_exists( 'Tpgb_Pro_Library', 'tpgb_get_activate_plan' ) ) ? Tpgb_Pro_Library::tpgb_get_activate_plan() : '',
				'showSidebar'                  => $this->nxt_notice_should_show(),
				'nxt_onboarding'               => get_option( 'nxt_onboarding_done' ),
				'tpaeAddon'                    => $plus_addons,
				'nxtThemeSetting'              => (array) get_option( 'nexter_settings_opts', array() ),
				'nxt_wdkit_url'                => 'https://wdesignkit.com/',
				'extensionactivate'            => $extensionactivate,
				'tpgbactivate'                 => $tpgbactivate,
				'tpaeactive'                   => $tpaeactive,
				'wdkactive'                    => $wdkactive,
				'uichemyactive'                => $uichemyactive,
				'nexterThemeDet'               => admin_url( 'themes.php' ) . '?theme=nexter',
				'settingData'                  => $this->tpgb_get_blocks_settings_data(),
				'shareAnalytics'               => (int) get_site_option( 'posimyth_nexter_share_analytics', 0 ),
				'shareAnalyticsDocs'           => 'https://nexterwp.com/docs/data-sharing/?utm_source=wpbackend&utm_medium=admin&utm_campaign=datasharingsettings',
				'shareAnalyticsDocsOnboarding' => 'https://nexterwp.com/docs/data-sharing/?utm_source=wpbackend&utm_medium=admin&utm_campaign=datasharingonboarding',
				'sheAddon'                     => $she_addon,
				'sheactive'                    => $sheactive,
			);
		}

		/*
		 * The build lists what it imports (lodash, the JSX runtime) in index.asset.php; merge it in so
		 * the bundle never loads before a dependency it needs.
		 */
		$dash_deps  = array( 'react', 'react-dom', 'wp-i18n', 'wp-dom-ready', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-editor' );
		$dash_asset = TPGB_PATH . 'dashboard/build/index.asset.php';
		if ( file_exists( $dash_asset ) ) {
			$asset = include $dash_asset;
			if ( is_array( $asset ) && ! empty( $asset['dependencies'] ) ) {
				$dash_deps = array_values( array_unique( array_merge( $dash_deps, $asset['dependencies'] ) ) );
			}
		}
		wp_enqueue_script( 'nexter-dashscript', TPGB_URL . 'dashboard/build/index.js', $dash_deps, $this->tpgb_dash_asset_version(), true );

		wp_localize_script(
			'nexter-dashscript',
			'nxtext_ajax_object',
			array(
				'adminUrl'   => admin_url(),
				'ajax_url'   => admin_url( 'admin-ajax.php' ),
				'ajax_nonce' => wp_create_nonce( 'nexter_admin_nonce' ),
				'nxtex_url'  => TPGB_URL . 'dashboard/',
				'tpgb_url'   => TPGB_URL . 'dashboard/',
				'pro'        => defined( 'TPGBP_VERSION' ),
				'dashData'   => $dash_data,
			)
		);

		wp_set_script_translations( 'nexter-dashscript', 'the-plus-addons-for-block-editor', TPGB_PATH . '/languages/' );
	}

	/**
	 * Install Wdesignkit Plugin
	 *
	 * @since 1.4.0
	 */
	public function nexter_ext_plugin_install_ajax() {

		check_ajax_referer( 'nexter_admin_nonce', 'nexter_nonce' );

		if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'content' => __( 'Insufficient permissions.', 'the-plus-addons-for-block-editor' ) ) );
		}

		$plu_slug = ( isset( $_POST['slug'] ) && ! empty( $_POST['slug'] ) ) ? sanitize_text_field( wp_unslash( $_POST['slug'] ) ) : '';

		$php_file_name = $plu_slug;
		if ( ! empty( $plu_slug ) && 'the-plus-addons-for-elementor-page-builder' === $plu_slug ) {
			$php_file_name = 'theplus_elementor_addon';
		}

		// Only the plugins the dashboard itself offers may be installed or activated.
		$allowed_plugins = array(
			'the-plus-addons-for-block-editor',
			'the-plus-addons-for-elementor-page-builder',
			'nexter-extension',
			'wdesignkit',
			'uichemy',
			'sticky-header-effects-for-elementor',
		);

		if ( ! in_array( $plu_slug, $allowed_plugins, true ) ) {
			wp_send_json_error( array( 'content' => __( 'This plugin cannot be installed from here.', 'the-plus-addons-for-block-editor' ) ) );
		}

		$installed_plugins = get_plugins();
		$plugin_basename   = $plu_slug . '/' . $php_file_name . '.php';

		// On multisite, a site administrator has manage_options but not these.
		if ( ! current_user_can( 'activate_plugins' )
			|| ! current_user_can( 'activate_plugin', $plugin_basename )
			|| ( ! isset( $installed_plugins[ $plugin_basename ] ) && ! current_user_can( 'install_plugins' ) ) ) {
			wp_send_json_error( array( 'content' => __( 'Insufficient permissions.', 'the-plus-addons-for-block-editor' ) ) );
		}

		include_once ABSPATH . 'wp-admin/includes/file.php';
		include_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		include_once ABSPATH . 'wp-admin/includes/class-automatic-upgrader-skin.php';
		include_once ABSPATH . 'wp-admin/includes/class-plugin-upgrader.php';

		$result = array();

		require_once ABSPATH . 'wp-admin/includes/plugin-install.php';

		$plugin_info = plugins_api(
			'plugin_information',
			array(
				'slug'   => $plu_slug,
				'fields' => array(
					'version' => false,
				),
			)
		);

		if ( is_wp_error( $plugin_info ) ) {
			wp_send_json_error( array( 'content' => __( 'Failed to retrieve plugin information.', 'the-plus-addons-for-block-editor' ) ) );
		}

		$skin     = new \Automatic_Upgrader_Skin();
		$upgrader = new \Plugin_Upgrader( $skin );

		$plugin_basename = '' . $plu_slug . '/' . $php_file_name . '.php';

		if ( ! isset( $installed_plugins[ $plugin_basename ] ) && empty( $installed_plugins[ $plugin_basename ] ) ) {
			$installed         = $upgrader->install( $plugin_info->download_link );
			$activation_result = activate_plugin( $plugin_basename );
			if ( ! empty( $plu_slug ) && 'wdesignkit' === $plu_slug ) {
				$this->wdk_installed_settings_enable();
			}
			$success = null === $activation_result;
			wp_send_json( array( 'Sucees' => true ) );
		} elseif ( isset( $installed_plugins[ $plugin_basename ] ) ) {
			$activation_result = activate_plugin( $plugin_basename );
			if ( ! empty( $plu_slug ) && 'wdesignkit' === $plu_slug ) {
				$this->wdk_installed_settings_enable();
			}
			$success = null === $activation_result;
			wp_send_json( array( 'Sucees' => true ) );
		}
	}

	/**
	 * Wdk installed settings enable.
	 */
	public function wdk_installed_settings_enable() {

		if ( defined( 'TPGB_VERSION' ) ) {
			$settings = array(
				'gutenberg_builder'  => true,
				'gutenberg_template' => true,
			);
			$builder  = array( 'elementor' );
			do_action( 'wdkit_active_settings', $settings, $builder );
		} elseif ( defined( 'ELEMENTOR_VERSION' ) ) {
			$settings = array(
				'elementor_builder'  => true,
				'elementor_template' => true,
			);
			$builder  = array( 'nexter-blocks' );
			do_action( 'wdkit_active_settings', $settings, $builder );
		}
	}

	/**
	 * Install Nexter Theme
	 *
	 * @since 2.0.0
	 */
	public function nexter_ext_theme_install_ajax() {
		check_ajax_referer( 'nexter_admin_nonce', 'nexter_nonce' );

		if ( ! current_user_can( 'install_themes' ) ) {
			wp_send_json_error( __( 'You are not allowed to do this action', 'the-plus-addons-for-block-editor' ) );
		}

		// The dashboard only ever installs the Nexter theme.
		$theme_slug = 'nexter';
		// Use the core themes_api() helper. It performs the api.wordpress.org
		// request through WordPress' controlled path and returns a sanitized
		// object, so the response body is never passed to unserialize() (which
		// would allow PHP object injection on a tampered/MITM'd response).
		if ( ! function_exists( 'themes_api' ) ) {
			require_once wp_normalize_path( ABSPATH . 'wp-admin/includes/theme.php' );
		}

		$theme_info = themes_api(
			'theme_information',
			array(
				'slug'   => $theme_slug,
				'fields' => array(
					'download_link' => true,
				),
			)
		);

		// Check for errors.
		if ( is_wp_error( $theme_info ) || empty( $theme_info->download_link ) ) {
			wp_send_json( array( 'Sucees' => false ) );
		} else {
			$theme_name    = ! empty( $theme_info->name ) ? $theme_info->name : $theme_slug;
			$theme_zip_url = $theme_info->download_link;
			global $wp_filesystem;

			// Install the theme.
			$theme = wp_remote_get( $theme_zip_url, array( 'timeout' => 60 ) );
			if ( ! function_exists( 'WP_Filesystem' ) ) {
				require_once wp_normalize_path( ABSPATH . '/wp-admin/includes/file.php' );
			}

			WP_Filesystem();
			$active_theme = wp_get_theme();
			$theme_name   = $active_theme->get( 'Name' );

			$wp_filesystem->put_contents( WP_CONTENT_DIR . '/themes/' . $theme_slug . '.zip', $theme['body'] );

			$zip = new ZipArchive();
			if ( $zip->open( WP_CONTENT_DIR . '/themes/' . $theme_slug . '.zip' ) === true ) {
				$zip->extractTo( WP_CONTENT_DIR . '/themes/' );
				$zip->close();
			}
			$wp_filesystem->delete( WP_CONTENT_DIR . '/themes/' . $theme_slug . '.zip' );
			wp_send_json( array( 'Sucees' => true ) );
		}

		exit;
	}

	/**
	 * Remove All Notice From Dash Board
	 *
	 * @since 2.0.0
	 */
	public function nxt_remove_admin_notices_page() {
		$current_screen = get_current_screen();

		if ( 'toplevel_page_nexter_welcome_page' === $current_screen->base ) {
			$this->nxt_remove_all_actions( 'admin_notices' );
			$this->nxt_remove_all_actions( 'all_admin_notices' );
		}
	}

	/**
	 * Helper function to remove all actions for a specific hook
	 *
	 * @since 2.0.0
	 * @param mixed $hook_name The hook name.
	 */
	public function nxt_remove_all_actions( $hook_name ) {
		global $wp_filter;

		if ( isset( $wp_filter[ $hook_name ] ) ) {
			unset( $wp_filter[ $hook_name ] );
		}
	}

	/**
	 * Save Performance Cache Option
	 *
	 * @since 1.4.0
	 */
	public function tpgb_performance_opt_cache_save_action() {
		check_ajax_referer( 'nexter_admin_nonce', 'security' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error();
		}
		if ( ( isset( $_POST['perf_caching'] ) && ! empty( $_POST['perf_caching'] ) ) || isset( $_POST['delay_js'] ) || isset( $_POST['defer_js'] ) ) {
			$action_page  = 'tpgb_performance_cache';
			$perf_caching = sanitize_text_field( wp_unslash( $_POST['perf_caching'] ) );
			if ( false === get_option( $action_page ) ) {
				add_option( $action_page, $perf_caching );
			} else {
				update_option( $action_page, $perf_caching );
			}

			$action_page = 'tpgb_delay_css_js';
			$delay_js    = sanitize_text_field( wp_unslash( $_POST['delay_js'] ) );
			if ( false === get_option( $action_page ) ) {
				add_option( $action_page, $delay_js );
			} else {
				update_option( $action_page, $delay_js );
			}
			$action_page = 'tpgb_defer_css_js';
			$defer_js    = sanitize_text_field( wp_unslash( $_POST['defer_js'] ) );
			if ( false === get_option( $action_page ) ) {
				add_option( $action_page, $defer_js );
			} else {
				update_option( $action_page, $defer_js );
			}
			wp_send_json_success();
		}
		wp_send_json_error();
	}

	/**
	 * Tpgb blocks opts save action.
	 */
	public function tpgb_blocks_opts_save_action() {
		$action_page = 'tpgb_normal_blocks_opts';
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_safe_redirect( esc_url( admin_url( 'admin.php?page=nexter_welcome' ) ) );
			exit;
		}
		if ( isset( $_POST['submit-key'] ) && ! empty( $_POST['submit-key'] ) && 'Save' === $_POST['submit-key'] ) {

			if ( ! isset( $_POST['nonce_tpgb_normal_blocks_opts'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce_tpgb_normal_blocks_opts'] ), 'nexter_admin_nonce' ) ) { // nonce_tpgb_normal_blocks_action.
				wp_safe_redirect( esc_url( admin_url( 'admin.php?page=nexter_welcome' ) ) );
				exit;
			} else {
				Tpgb_Library()->remove_backend_dir_files();
				if ( false === get_option( $action_page ) ) {
					$default_value = array(
						'enable_normal_blocks' => '',
						'tp_extra_option'      => '',
					);
					add_option( $action_page, $default_value );
					wp_safe_redirect( esc_url( admin_url( 'admin.php?page=nexter_welcome' ) ) );
				} else {
					$update_value = array( 'enable_normal_blocks' => '' );
					if ( isset( $_POST['enable_normal_blocks'] ) && ! empty( $_POST['enable_normal_blocks'] ) ) {
						$block_list = map_deep( wp_unslash( json_decode( sanitize_text_field( wp_unslash( $_POST['enable_normal_blocks'] ) ), true ) ), 'sanitize_text_field' );

						if ( is_array( $block_list ) ) {
							$update_value = array( 'enable_normal_blocks' => $block_list );
						} else {
							$update_value = array( 'enable_normal_blocks' => sanitize_text_field( $block_list ) );
						}
					}

					$update_extra_val = array( 'tp_extra_option' => '' );
					if ( isset( $_POST['tp_extra_option'] ) && ! empty( $_POST['tp_extra_option'] ) ) {
						$extra_list = map_deep( wp_unslash( json_decode( sanitize_text_field( wp_unslash( $_POST['tp_extra_option'] ) ), true ) ), 'sanitize_text_field' );

						if ( is_array( $extra_list ) ) {
							$update_extra_val = array( 'tp_extra_option' => $extra_list );
						} else {
							$update_extra_val = array( 'tp_extra_option' => sanitize_text_field( $extra_list ) );
						}
					}

					$block_value = array_merge( $update_value, $update_extra_val );

					$updated  = update_option( $action_page, $block_value );
					$response = '';
					if ( has_filter( 'nxt_wdk_widget_ajax_call' ) ) {
						$response = apply_filters( 'nxt_wdk_widget_ajax_call', 'wdk_update_widget' );
					}

					if ( $updated ) {
						wp_send_json( array( 'Success' => true ) );
					} else {
						wp_send_json( array( 'Success' => false ) );
					}
				}
			}
		} else {
			wp_send_json( array( 'Sucees' => false ) );
		}
	}

	/**
	 * Tpgb connection data save action.
	 */
	public function tpgb_connection_data_save_action() {
		if ( class_exists( 'Tp_Blocks_Helper' ) ) {
			error_log( 'Tp_Blocks_Helper class exists.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
		$action_page = 'tpgb_connection_data';
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_safe_redirect( esc_url( admin_url( 'admin.php?page=nexter_welcome' ) ) );
			exit;
		}
		if ( isset( $_POST['submit-key'] ) && ! empty( $_POST['submit-key'] ) && 'Save' === $_POST['submit-key'] ) {
			// Verify nonce.
			if ( ! isset( $_POST['nonce_tpgb_connection_data'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce_tpgb_connection_data'] ), 'nexter_admin_nonce' ) ) {
				wp_send_json(
					array(
						'success' => false,
						'message' => 'Security check failed.',
					),
					403
				);
				exit;
			}

			// Validate connection data exists.
			if ( ! isset( $_POST['tpgb_connection_data'] ) || empty( $_POST['tpgb_connection_data'] ) ) {
				wp_send_json(
					array(
						'success' => false,
						'message' => 'No data provided.',
					),
					400
				);
				exit;
			}

			// Decode and validate JSON.
			$get_arr = json_decode( stripslashes( sanitize_text_field( wp_unslash( $_POST['tpgb_connection_data'] ) ) ), true );

			if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $get_arr ) ) {
				wp_send_json(
					array(
						'success' => false,
						'message' => 'Invalid data format.',
					),
					400
				);
				exit;
			}

			// Encrypt AI settings if they exist.
			if ( class_exists( 'Tp_Blocks_Helper' ) && isset( $get_arr['nxtAiSettings'] ) && is_array( $get_arr['nxtAiSettings'] ) ) {
				$get_arr['nxtAiSettings'] = Tp_Blocks_Helper::tpgb_simple_decrypt(
					wp_json_encode( $get_arr['nxtAiSettings'] ),
					'ey'
				);
			}

			// Save or update option.
			$option_exists = get_option( $action_page );

			if ( false === $option_exists ) {
				// Option doesn't exist, add it.
				$result = add_option( $action_page, $get_arr );
			} else {
				// Option exists, update it.
				$result = update_option( $action_page, $get_arr );
			}

			// Send JSON response.
			if ( $result ) {
				wp_send_json(
					array(
						'success' => true,
						'message' => 'Settings saved successfully.',
					)
				);
			} else {
				wp_send_json(
					array(
						'success' => false,
						'message' => 'Failed to save settings. No changes were made.',
					)
				);
			}
			exit;
		} else {
			// Invalid request, redirect to admin page.
			wp_safe_redirect( esc_url( admin_url( 'admin.php?page=nexter_welcome' ) ) );
			exit;
		}
	}

	/**
	 * Tpgb custom css js save action.
	 */
	public function tpgb_custom_css_js_save_action() {
		$action_page = 'tpgb_custom_css_js';
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json( array( 'Success' => false ) );
		}
		if ( isset( $_POST['submit-key'] ) && ! empty( $_POST['submit-key'] ) && 'Save' === $_POST['submit-key'] ) {
			if ( ! isset( $_POST['nonce_tpgb_custom_css_js'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce_tpgb_custom_css_js'] ), 'nexter_admin_nonce' ) ) {
				wp_send_json( array( 'Success' => false ) );
			} else {
				$get_arr = $_POST;
				unset( $get_arr['nonce_tpgb_custom_css_js'] );
				unset( $get_arr['_wp_http_referer'] );
				unset( $get_arr['action'] );
				unset( $get_arr['submit-key'] );

				$get_arr['tpgb_custom_js_editor']  = isset( $get_arr['tpgb_custom_js_editor'] ) ? stripslashes( $get_arr['tpgb_custom_js_editor'] ) : '';
				$get_arr['tpgb_custom_css_editor'] = isset( $get_arr['tpgb_custom_css_editor'] ) ? stripslashes( $get_arr['tpgb_custom_css_editor'] ) : '';

				// Without unfiltered_html (a sub-site admin on multisite) scripts and markup may be kept, not added or changed.
				if ( ! current_user_can( 'unfiltered_html' ) ) {
					$saved   = get_option( $action_page );
					$old_js  = isset( $saved['tpgb_custom_js_editor'] ) ? $saved['tpgb_custom_js_editor'] : '';
					$old_css = isset( $saved['tpgb_custom_css_editor'] ) ? $saved['tpgb_custom_css_editor'] : '';

					$js_changed = $get_arr['tpgb_custom_js_editor'] !== $old_js;
					$css_markup = $get_arr['tpgb_custom_css_editor'] !== $old_css && preg_match( '#</?\w+#', $get_arr['tpgb_custom_css_editor'] );
					if ( $js_changed || $css_markup ) {
						wp_send_json( array( 'Success' => false ) );
					}
				}

				if ( false === get_option( $action_page ) ) {
					add_option( $action_page, $get_arr );
					wp_send_json( array( 'Success' => true ) );
				} else {
					update_option( $action_page, $get_arr );
					wp_send_json( array( 'Success' => true ) );
				}
			}
		} else {
			wp_send_json( array( 'Success' => false ) );
		}
	}

	/**
	 * Block listout.
	 */
	public function block_listout() {
		$this->block_lists = array(
			'tp-accordion'                  => array(
				'label'      => esc_html__( 'Accordion', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-accordion-toggle/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/wordpress-accordion-toggle/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'freemium',
				'block_cate' => esc_html__( 'Tabbed', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'accordion', 'FAQ', 'content accordion', 'collapsible content', 'expandable content', 'hover-accordion', 'SEO schema accordion', 'foldable content', 'video accordion' ),
			),
			'tp-advanced-buttons'           => array(
				'label'      => esc_html__( 'Pro Buttons', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-pro-button/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/wordpress-pro-button/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Advanced', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'pro buttons', 'animated CTA button', 'animated download button', 'interactive button', 'hover-effect button', 'call-to-action button', 'CTA download button', 'stylish download button' ),
			),
			'tp-advanced-chart'             => array(
				'label'      => esc_html__( 'Advanced Chart', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-advanced-charts-and-graph/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/advanced-charts/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Advanced', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'chart', 'line chart', 'bar chart', 'radar chart', 'doughnut chart', 'pie chart', 'polar area chart', 'bubble chart', 'animated chart', 'chart tooltip', 'responsive chart', 'interactive chart' ),
			),
			'tp-adv-typo'                   => array(
				'label'      => esc_html__( 'Advanced Typography', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-advanced-typography/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/advanced-typography/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Advanced', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'advanced typography', 'text effects', 'knockout text', 'circular text', 'marquee text', 'vertical text', 'text stroke', 'outline text', 'blend-mode text', 'text blend', 'image reveal text', 'vertical typography', 'text mask', 'arc text', 'underline animation' ),
			),
			'tp-animated-service-boxes'     => array(
				'label'      => esc_html__( 'Animated Service Boxes', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-animated-service-boxes/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/animated-service-boxes/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Advanced', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'animated service boxes', 'image accordion', 'vertical image accordion', 'horizontal image accordion', 'info banner', 'service element', 'Lottie animated box', 'expandable service box', 'interactive service boxes', 'animated info banner', 'animated service element', 'animated Lottie box', 'animated expandable service box', 'animated interactive service box' ),
			),
			'tp-audio-player'               => array(
				'label'      => esc_html__( 'Audio Player', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-audio-music-player/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/audio-player/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'audio player', 'music playlist', 'streaming audio', 'self-hosted audio', 'external audio source', 'audio playback', 'audio block', 'embed audio', 'sound player' ),
			),
			'tp-before-after'               => array(
				'label'      => esc_html__( 'Before After', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-before-after-image-comparison-slider/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/before-after/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'before-after slider', 'image comparison', 'before after image', 'horizontal image compare', 'vertical image compare', 'opacity image slider', 'photo comparison', 'before after photo' ),
			),
			'tp-blockquote'                 => array(
				'label'      => esc_html__( 'Blockquote', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-blockquote-block/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/blockquote/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'blockquote', 'quote box', 'author quote', 'text quote', 'quote', 'content quote', 'text highlighting' ),
			),
			'tp-breadcrumbs'                => array(
				'label'      => esc_html__( 'Breadcrumbs', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-breadcrumb-bar/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/breadcrumb/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'breadcrumb', 'breadcrumb navigation', 'breadcrumb trail', 'SEO breadcrumb', 'full-width breadcrumb', 'home icon breadcrumb', 'responsive breadcrumb', 'navigation path' ),
			),
			'tp-button'                     => array(
				'label'      => esc_html__( 'Advanced Button', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-advanced-button/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/advance-button/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Advanced', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'advanced button', 'button', 'CTA button', 'hover-text button', 'icon button', 'call-to-action button', 'button with icon', 'gradient button', 'popup button interactions', 'eye-catching button designs' ),
			),
			'tp-button-core'                => array(
				'label'      => esc_html__( 'Button', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-button/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/wordpress-button/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'button', 'custom button', 'call-to-action button', 'CTA button', 'icon button', 'image button' ),
			),
			'tp-anything-carousel'          => array(
				'label'      => esc_html__( 'Carousel Anything', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-advanced-carousel-sliders/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/wordpress-advanced-carousel-sliders/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'carousel anything', 'vertical carousel', 'infinite loop slider', 'multi-column carousel', 'autoplay carousel', 'draggable slider', 'slider', 'autoplay slideshow', 'slideshow', 'mousewheel slider' ),
			),
			'tp-carousel-remote'            => array(
				'label'      => esc_html__( 'Carousel Remote', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-remote-sync/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/wordpress-remote-sync/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Advanced', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'carousel navigation', 'carousel remote', 'synced carousel', 'remote-control slider', 'remote navigation', 'next/prev controller', 'dot pagination controller', 'switcher remote', 'remote sync' ),
			),
			'tp-circle-menu'                => array(
				'label'      => esc_html__( 'Circle Menu', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-circle-menu/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/circle-menu/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'circle menu', 'bubble menu', 'circular nav', 'circular navigation', 'radial menu', 'toggle menu', 'icon menu' ),
			),
			'tp-code-highlighter'           => array(
				'label'      => esc_html__( 'Code Highlighter', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-source-code-syntax-highlighter/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'syntax highlighter', 'code highlighter', 'code syntax highlighter', 'highlight code' ),
			),
			'tp-countdown'                  => array(
				'label'      => esc_html__( 'Countdown', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-countdown-timer/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/countdown/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'freemium',
				'block_cate' => esc_html__( 'Advanced', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'countdown timer', 'scarcity countdown', 'evergreen countdown', 'fake-number counter', 'content swap timer', 'FOMO countdown', 'inline countdown', 'marketing countdown timer', 'urgency countdown', 'event countdown', 'offer countdown' ),
			),
			'tp-container'                  => array(
				'label'      => esc_html__( 'Container', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-container/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/container/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'container', 'flexbox container', 'grid container', 'full-width container', 'boxed container', 'responsive container', 'sticky container', 'clickable container', 'parallax container', 'video container', 'animated container', 'multi-column container', 'nested container' ),
			),
			'tp-cookie-consent'             => array(
				'label'      => esc_html__( 'Cookie Consent', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-extensions/cookie-consent-for-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-extension/cookie-consent/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'cookie consent', 'GDPR cookie banner', ' CCPA cookie banner', 'privacy policy banner', 'data protection banner' ),
			),
			'tp-coupon-code'                => array(
				'label'      => esc_html__( 'Coupon Code', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-coupon-code/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/coupon-code/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'coupon code', 'peel coupon', 'scratch coupon', 'slide-out coupon', 'masked link coupon', 'popup coupon', 'redirect coupon', 'discount code', 'promotional coupon', 'discount coupon' ),
			),
			'tp-creative-image'             => array(
				'label'      => esc_html__( 'Advanced Image', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-advanced-image/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/advanced-image/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '#video',
				'tag'        => 'freemium',
				'block_cate' => esc_html__( 'Advanced', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'advanced image', 'creative image', 'scroll reveal image', 'image mask', 'parallax image', 'animated image', 'scrolling image' ),
			),
			'tp-cta-banner'                 => array(
				'label'      => esc_html__( 'CTA Banner', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-cta-banner/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/cta-banner/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'advertisement banner', 'interactive banner', 'hover effects banner', 'parallax ad banner', 'CTA banner', 'promotional banner', 'ad banner', 'image banner', 'marketing banner' ),
			),
			'tp-data-table'                 => array(
				'label'      => esc_html__( 'Data Table', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-data-table/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/wordpress-data-table/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'freemium',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'table', 'data table', 'sort table', 'search table', 'CSV import table', 'Google Sheet table', 'responsive table' ),
			),
			'tp-dark-mode'                  => array(
				'label'      => esc_html__( 'Dark Mode', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-dark-mode-switcher/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/dark-mode/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'dark mode toggle', 'dark mode button', 'night mode switcher', 'dark theme', 'night theme', 'night mode' ),
			),
			'tp-draw-svg'                   => array(
				'label'      => esc_html__( 'Draw SVG', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-draw-animated-svg-icon/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/draw-svg/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Advanced', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'draw SVG', 'SVG animation', 'custom SVG animation', 'SVG path animation' ),
			),
			'tp-dynamic-device'             => array(
				'label'      => esc_html__( 'Dynamic Device', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-device-mockups/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/wordpress-device-mockups/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Advanced', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'dynamic device', 'device mockup', 'responsive screen mockup', 'iframe mockup', 'manual scroll device', 'auto-scroll device', 'device slider', 'custom device mockup', 'mockup carousel', 'carousel mockup', 'scrolling device preview', 'live website mockup' ),
			),
			'tp-empty-space'                => array(
				'label'      => esc_html__( 'Spacer', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-spacer/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/spacer/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'blank space', 'spacer', 'vertical space', 'empty block', 'adjustable spacer', 'white-space', 'page spacer', 'content gap' ),
			),
			'tp-external-form-styler'       => array(
				'label'      => esc_html__( 'External Form Styler', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-contact-form-stylers/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/wordpress-contact-form-stylers/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '#',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'external form styling', 'form customization', 'form design', 'responsive form design', 'CSS form styling' ),
			),
			'tp-expand'                     => array(
				'label'      => esc_html__( 'Expand', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-unfold-read-more-button/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/wordpress-unfold-read-more-button/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'expandable content', 'collapsible section', 'unfold section', 'content toggle', 'collapsible panel', 'expand button', 'read more section', 'load more section' ),
			),
			'tp-flipbox'                    => array(
				'label'      => esc_html__( 'Flipbox', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-flipbox/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/flipbox/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'freemium',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'flipbox', 'horizontal flipbox', 'vertical flipbox', 'flipbox carousel', 'flipbox grid', 'interactive flipbox', 'flipbox with button', 'animated flipbox', 'responsive flipbox' ),
			),
			'tp-form-block'                 => array(
				'label'      => esc_html__( 'Form', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/builder/wordpress-form-builder/',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'freemium',
				'block_cate' => esc_html__( 'Builder', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'form builder', 'contact form', 'newsletter form', 'free form', 'CAPTCHA form', 'Google reCAPTCHA form', 'Cloudflare Turnstile form', 'email notification form', 'database entry form', 'redirect form', 'Brevo form', 'Mailchimp form', 'GetResponse form', 'ConvertKit form', 'Slack form', 'Discord form', 'WebHook form', 'Drip form' ),
			),
			'tp-google-map'                 => array(
				'label'      => esc_html__( 'Google Map', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-google-maps/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/wordpress-google-maps/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'freemium',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'google map', 'multiple locations map', 'custom map marker', 'multiple map markers', 'map overlay content', 'map terrain map', 'hybrid map', 'satellite map', 'roadmap' ),
			),
			'tp-heading-animation'          => array(
				'label'      => esc_html__( 'Heading Animation', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-heading-animation/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/heading-animation/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'animated heading', 'text animation', 'heading animation', 'text animation effects', 'typing heading', 'flipping text', 'zoom-in heading', 'underline heading animation', 'slide-in heading', 'bounce letter heading', 'prefix-postfix heading', 'split text animation', 'looping animated title', 'heading highlight animation' ),
			),
			'tp-heading'                    => array(
				'label'      => esc_html__( 'Heading', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-heading/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/wordpress-heading/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'heading', 'heading text', 'heading block', 'custom heading' ),
			),
			'tp-heading-title'              => array(
				'label'      => esc_html__( 'Advanced Heading', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-title-block/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/advance-heading/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Advanced', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'advanced heading', 'styled heading', 'animated heading', 'heading with subtitle', 'subtitle', 'extra title', 'heading separator' ),
			),
			'tp-hotspot'                    => array(
				'label'      => esc_html__( 'Hotspot', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-hotspot-pinpoint-image/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/hotspot/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'hotspot image', 'interactive hotspot', 'image pin tooltip', 'icon hotspot', 'text hotspot', 'hotspot tooltip', 'animated hotspot', 'custom hotspot' ),
			),
			'tp-hovercard'                  => array(
				'label'      => esc_html__( 'Hover Card', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/hover-card-animations-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/hover-card/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Advanced', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'hover card', 'interactive card', 'animated hover card', 'custom hover layout', 'responsive hover card', 'customizable card' ),
			),
			'tp-icon-box'                   => array(
				'label'      => esc_html__( 'Icon', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-icon/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/wordpress-icon/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'icon', 'custom icon', 'SVG icon', 'font icon', 'icon hover effect' ),
			),
			'tp-image'                      => array(
				'label'      => esc_html__( 'Image', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-image/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/wordpress-image/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'image', 'image block', 'insert image', 'custom image' ),
			),
			'tp-infobox'                    => array(
				'label'      => esc_html__( 'Infobox', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-infobox/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/infobox/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'infobox', 'infobox layout', 'infobox carousel', 'infobox listing', 'animated info box', 'svg infobox', 'linked infobox', 'icon infobox', 'image infobox', 'responsive infobox', 'infobox button' ),
			),
			'tp-interactive-circle-info'    => array(
				'label'      => esc_html__( 'Interactive Circle Info', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-interactive-circle-infographic/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/interactive-circle-info/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Tabbed', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'interactive circle', 'circle infographic', 'interactive circle info', 'circular CTA', 'circle navigation' ),
			),
			'tp-login-register'             => array(
				'label'      => __( 'Login & Signup', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-login-form/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/wordpress-login-and-registration-form/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Advanced', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'login form', 'registration form', 'signup form', 'wp login form', 'wp registration form', 'login register form', 'social login', 'password reset', 'login redirect', 'recaptcha signup', 'facebook login', 'google login', 'mailchimp subscribe', 'user registration form', 'user login form' ),
			),
			'tp-lottiefiles'                => array(
				'label'      => esc_html__( 'LottieFiles Animation', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-lottiefiles-animations/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/lottie-animations-nexter-blocks/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'Lottie animation', 'Lottie autoplay', 'Lottie hover animation', 'Lottie scroll animation', 'Lottie parallax effect' ),
			),
			'tp-mailchimp'                  => array(
				'label'      => esc_html__( 'Mailchimp', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-mailchimp-form/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'Mailchimp signup form', 'email opt-in form', 'newsletter subscription form', 'GDPR-ready form', 'double opt-in signup', 'lead capture form', 'subscription form', 'email marketing form' ),
			),
			'tp-media-listing'              => array(
				'label'      => esc_html__( 'Media Listing', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/listing/wordpress-image-gallery/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Listing', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'gallery listing', 'media listing', 'image gallery', 'video gallery', 'grid gallery', 'masonry gallery', 'metro gallery', 'carousel gallery', 'filterable gallery', 'repeater gallery' ),
			),
			'tp-messagebox'                 => array(
				'label'      => esc_html__( 'Message box', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-message-box/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/message-box/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'message box', 'alert box', 'notification box', 'dismissible message', 'closeable alert', 'CTA notification', 'warning message', 'user alert', 'pop-up message' ),
			),
			'tp-mobile-menu'                => array(
				'label'      => esc_html__( 'Mobile Menu', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/builder/wordpress-mobile-menu/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Builder', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'mobile menu', 'off-canvas menu', 'swiper menu', 'split mobile menu', 'fixed bottom menu', 'sticky mobile nav', 'extra toggle bar', 'slide-out menu' ),
			),
			'tp-mouse-cursor'               => array(
				'label'      => esc_html__( 'Mouse Cursor', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-custom-cursors/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/mouse-cursor/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'custom cursor', 'mouse cursor', 'mouse pointer', 'follow image cursor', 'follow text cursor', 'follow circle cursor', 'blend cursor', 'cursor effects', 'custom pointer', 'animated mouse pointer' ),
			),
			'tp-navigation-builder'         => array(
				'label'      => esc_html__( 'Navigation Menu', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/builder/wordpress-navigation-menu/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'freemium',
				'block_cate' => esc_html__( 'Builder', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'navigation menu', 'horizontal menu', 'vertical menu', 'mega menu', 'mobile navigation', 'toggle menu', 'menu hover effect', 'repeater menu', 'responsive menu', 'swiper menu', 'hamburger menu', 'dropdown menu', 'custom menu', 'mobile-friendly menu' ),
			),
			'tp-number-counter'             => array(
				'label'      => esc_html__( 'Number Counter', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-number-counter/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/number-counter/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'number counter', 'animated counter', 'milestone counter', 'counter block', 'number animation', 'statistics counter', 'counter animation', 'count-up block', 'KPI counter', 'live counter' ),
			),
			'tp-popup-builder'              => array(
				'label'      => esc_html__( 'Popup Builder', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/builder/wordpress-popup-builder/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Builder', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'popup', 'popup builder', 'modal popup', 'off-canvas popup', 'slide popup', 'corner popup', 'exit-intent popup', 'page scroll popup', 'timed popup' ),
			),
			'tp-post-author'                => array(
				'label'      => esc_html__( 'Post Author', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/builder/wordpress-post-author-box/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Builder', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'post author box', 'author bio', 'author information', 'post author profile', 'blog author details', 'author image', 'author name', 'author social links', 'author details', 'customized author box', 'author info', 'blog post author', 'author box' ),
			),
			'tp-post-comment'               => array(
				'label'      => esc_html__( 'Post Comments', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/builder/wordpress-post-comment-form/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Builder', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'post comment', 'comment section', 'blog comments', 'user feedback', 'comment form' ),
			),
			'tp-post-content'               => array(
				'label'      => esc_html__( 'Post Content', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/builder/wordpress-post-content/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Builder', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'post content', 'blog content', 'dynamic post content', 'post excerpt' ),
			),
			'tp-post-image'                 => array(
				'label'      => esc_html__( 'Post Image', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/builder/wordpress-post-featured-image/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Builder', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'post featured image', 'blog featured image', 'featured image', 'dynamic post image', 'post thumbnail' ),
			),
			'tp-post-listing'               => array(
				'label'      => esc_html__( 'Post Listing', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/listing/wordpress-post-listing/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'freemium',
				'block_cate' => esc_html__( 'Listing', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'blog listing', 'post listing', 'post grid', 'masonry blog', 'metro blog layout', 'post carousel', 'post filter', 'load more posts', 'post pagination', 'lazy load posts', 'order posts' ),
			),
			'tp-post-meta'                  => array(
				'label'      => esc_html__( 'Post Meta Info', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/builder/wordpress-post-meta-info/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Builder', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'post meta', 'meta data', 'post meta information', 'date meta', 'author name meta', 'taxonomy meta', 'comment count meta', 'post metadata' ),
			),
			'tp-post-navigation'            => array(
				'label'      => esc_html__( 'Post Navigation', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/builder/wordpress-post-navigation/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Builder', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'post navigation', 'blog post nav', 'prev next buttons', 'post prev next', 'blog post navigation', 'next post button', 'previous post button', 'blog navigation buttons' ),
			),
			'tp-post-title'                 => array(
				'label'      => esc_html__( 'Post Title', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/builder/wordpress-post-title/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Builder', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'post title', 'dynamic title', 'post heading', 'blog title' ),
			),
			'tp-pricing-list'               => array(
				'label'      => esc_html__( 'Pricing List', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-pricing-list/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/pricing-list/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'pricing list', 'menu price list', 'modern pricing list', 'food menu', 'menu list', 'flip-box pricing' ),
			),
			'tp-pricing-table'              => array(
				'label'      => esc_html__( 'Pricing Table', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-pricing-table/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/pricing-table/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'freemium',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'pricing table', 'pricing plan comparison', 'pricing comparison', 'responsive pricing table', 'highlighted pricing' ),
			),
			'tp-preloader'                  => array(
				'label'      => esc_html__( 'Pre Loader', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-preloader-animation-and-page-transitions/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/wordpress-preloader-animation-and-page-transitions/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'preloader', 'page loader', 'page loader animation', 'Lottie preloader', 'image preloader', 'icon preloader', 'text preloader', 'progress bar preloader', 'multiple preloaders', 'page transition', 'custom preloader', 'loading animations' ),
			),
			'tp-pro-paragraph'              => array(
				'label'      => esc_html__( 'Paragraph', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-pro-paragraph/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/wordpress-pro-paragraph/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '#video',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'paragraph', 'styled paragraph', 'advanced paragraph' ),
			),
			'tp-process-steps'              => array(
				'label'      => esc_html__( 'Process Steps', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-process-steps/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/process-steps/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'process steps', 'step-by-step flow', 'horizontal steps', 'vertical steps', 'numbered steps', 'icon steps', 'image steps', 'Lottie steps', 'interactive process steps', 'custom process steps' ),
			),
			'tp-product-listing'            => array(
				'label'      => esc_html__( 'Product Listing', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/listing/wordpress-product-listing/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Listing', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'product listing', 'WooCommerce products', 'product grid', 'product carousel', 'product metro style', 'product masonry style', 'product filtering', 'product pagination', 'load-more products' ),
			),
			'tp-progress-bar'               => array(
				'label'      => esc_html__( 'Progress Bar', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-progress-bar/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/progress-bar/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'progress bar', 'circular progress', 'circle progress bar', 'linear progress bar', 'animated progress bar', 'percentage counter', 'progress indicator', 'skill meter', 'percentage progress indicator', 'pie progress', 'bar chart progress' ),
			),
			'tp-progress-tracker'           => array(
				'label'      => esc_html__( 'Progress Tracker', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-reading-scroll-progress-bar/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/progress-tracker/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'reading progress tracker', 'reading progress bar', 'scroll progress bar', 'reading indicator', 'page scroll meter', 'content scroll indicator', 'reading time bar', 'reading-meter' ),
			),
			'tp-repeater-block'             => array(
				'label'      => esc_html__( 'Repeater', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/listing/wordpress-repeater/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/display-dynamic-repeater-field-data-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Listing', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'repeater field', 'dynamic repeater', 'custom field listing', 'ACF repeater', 'JetEngine repeater', 'SCF repeater', 'repeater block' ),
			),
			'tp-site-logo'                  => array(
				'label'      => esc_html__( 'Site Logo', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/builder/wordpress-site-logo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '#video',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Builder', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'site logo', 'site logo uploader', 'custom logo', 'sticky header logo', 'logo change on hover', 'interactive logo', 'custom logo link', 'dual logo' ),
			),
			'tp-stylist-list'               => array(
				'label'      => esc_html__( 'Stylish List', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-stylish-list/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/stylist-list/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '#video',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'stylish list', 'icon list', 'stylish icon list', 'vertical icon list', 'horizontal icon list', 'interactive icon list', 'tooltip icon list', 'hover background list', 'pin hint list', 'read more list' ),
			),
			'tp-scroll-navigation'          => array(
				'label'      => esc_html__( 'Scroll Navigation', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-one-page-scroll-navigation/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/scroll-navigation/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '#video',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'scroll navigation', 'one page navigation', 'single page scrolling', 'section-based navigation', 'smooth scroll navigation' ),
			),
			'tp-scroll-sequence'            => array(
				'label'      => esc_html__( 'Scroll Sequence', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-image-scroll-sequence/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/scroll-sequence/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '#video',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'scroll animation', 'scroll sequence', 'image gallery animation', 'dynamic scroll effects', 'interactive image sequences', 'image sequence animation', 'sequence scrolling' ),
			),
			'tp-search-bar'                 => array(
				'label'      => esc_html__( 'Search Bar', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/builder/wordpress-ajax-search-bar/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/search-bar/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'ajax search bar', 'live search bar', 'ajax live search', 'search autocomplete', 'taxonomy search', 'cpt search', 'product search', 'advanced search', 'real-time search', 'instant search', 'custom post type search', 'search suggestions', 'site search', 'custom field search' ),
			),
			'tp-social-icons'               => array(
				'label'      => esc_html__( 'Social Icon', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-social-icons/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/social-icon/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'social icons', 'tooltip social icon', 'animated social icon', 'custom social links', 'vertical icon layout', 'horizontal icon layout' ),
			),
			'tp-social-embed'               => array(
				'label'      => esc_html__( 'Social Embed', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-social-embed/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Social', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'social media embed', 'facebook embed', 'X (twitter) embed', 'instagram embed', 'youtube embed', 'vimeo embed', 'google maps embed', 'social feed', 'facebook comments', 'facebook post', 'facebook vVideo', 'facebook page', 'facebook like button', 'twitter profile', 'instagram reels', 'youtube playlist', 'google maps', 'vimeo video', 'tweets', 'retweet button', 'twitter follow button', 'twitter likes timeline' ),
			),
			'tp-social-feed'                => array(
				'label'      => esc_html__( 'Social Feed', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-social-feed/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'freemium',
				'block_cate' => esc_html__( 'Social', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'social feed', 'live social feed', 'instagram feed', 'facebook feed', 'X (twitter) feed', 'youtube feed', 'vimeo feed', 'multi-platform social feed', 'social feed carousel', 'masonry social feed', 'grid social feed', 'social media wall' ),
			),
			'tp-social-sharing'             => array(
				'label'      => esc_html__( 'Social Sharing', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-social-sharing-icons/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/social-sharing/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '#',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Advanced', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'social sharing', 'share buttons', 'share counter', 'social share toggle', 'horizontal social share', 'vertical social share', 'fake share count' ),
			),
			'tp-social-reviews'             => array(
				'label'      => esc_html__( 'Social Reviews', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-social-reviews/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'freemium',
				'block_cate' => esc_html__( 'Social', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'social reviews', 'facebook reviews', 'google reviews', 'manual reviews', 'review badge', 'review carousel', 'review grid layout', 'facebook badge', 'google badge', 'social proof block', 'customer reviews', 'user reviews', 'social validation' ),
			),
			'tp-spline-3d-viewer'           => array(
				'label'      => esc_html__( 'Spline 3D Viewer', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-spline-3d-viewer/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/spline-3d-viewer/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( '3D viewer', 'interactive 3D objects', 'Spline 3D viewer', 'embedded 3D model', '3D embed', '3D object viewer', 'web-3D model', '3D model embed', 'responsive 3D model' ),
			),
			'tp-smooth-scroll'              => array(
				'label'      => esc_html__( 'Smooth Scroll', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-smooth-scroll/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/smooth-scroll/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '#',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'smooth scroll', 'smooth scroll effect', 'smooth scrolling', 'page smooth scroll', 'scroll navigation', 'infinite scroll', 'scrolling effects', 'scrolling animation' ),
			),
			'tp-switcher'                   => array(
				'label'      => esc_html__( 'Switcher', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-content-switcher/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/wordpress-content-switcher/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '#video',
				'tag'        => 'freemium',
				'block_cate' => esc_html__( 'Tabbed', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'switcher', 'content toggle', 'dual content switch', 'dual content', 'comparison toggle', 'plan switcher' ),
			),
			'tp-table-content'              => array(
				'label'      => esc_html__( 'Table of Contents', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-table-of-contents/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/table-of-content/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'table of contents', 'TOC', 'collapsible table', 'sticky table of contents', 'collapsible TOC', 'sticky TOC', 'smooth-scroll TOC', 'fixed table of contents', 'article navigation', 'content outline' ),
			),
			'tp-tabs-tours'                 => array(
				'label'      => esc_html__( 'Tabs Tours', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-tab-content/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/wordpress-tab-content/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '#video',
				'tag'        => 'freemium',
				'block_cate' => esc_html__( 'Tabbed', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'tabs block', 'tabs tours', 'content tabs', 'tab navigation', 'tab layout', 'vertical tab', 'horizontal tab' ),
			),
			'tp-dynamic-category'           => array(
				'label'      => esc_html__( 'Taxonomy Listing', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/builder/wordpress-taxonomy-listing/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Listing', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'dynamic category', 'dynamic tags', 'dynamic taxonomy', 'dynamic term', 'dynamic category grid', 'dynamic product category', 'dynamic post category', 'dynamic CPT category', 'dynamic WooCommerce category', 'dynamic product tags' ),
			),
			'tp-team-listing'               => array(
				'label'      => esc_html__( 'Team Member', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/listing/wordpress-team-members/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'freemium',
				'block_cate' => esc_html__( 'Listing', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'team member listing', 'team listing', 'team profile', 'team carousel', 'team grid', 'team masonry', 'team profile filter', 'team bio' ),
			),
			'tp-testimonials'               => array(
				'label'      => esc_html__( 'Testimonials', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/listing/wordpress-testimonial-reviews/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'freemium',
				'block_cate' => esc_html__( 'Listing', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'testimonial', 'client review', 'testimonial carousel', 'review grid', 'masonry testimonials', 'testimonial grid', 'customer feedback', 'client testimonials' ),
			),
			'tp-timeline'                   => array(
				'label'      => esc_html__( 'Timeline', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-timeline/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/timeline/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'timeline', 'event timeline', 'milestone timeline', 'vertical timeline', 'masonry timeline', 'responsive timeline' ),
			),
			'tp-video'                      => array(
				'label'      => esc_html__( 'Video', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/blocks/wordpress-video-player/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-blocks/video/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Essential', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'video embed', 'video player', 'YouTube embed', 'Vimeo video', 'self-hosted video', 'video popup', 'responsive video player', 'video embedding' ),
			),
			'tp-search-filter'              => array(
				'label'      => esc_html__( 'Search Filter', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/shop-page-demo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => '',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Creative', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'search', 'filter', 'wp filter', 'wp' ),
			),
			'tp-single-product-pricing'     => array(
				'label'      => esc_html__( 'Single Product Pricing', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/product/air-jordan-1-high-og/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-product-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'product price', ' regular price', 'sale price' ),
			),
			'tp-single-product-meta'        => array(
				'label'      => esc_html__( 'Single Product Meta', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/product/air-jordan-1-high-og/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-product-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'product attribute', 'product meta', ' product category', 'product tag' ),
			),
			'tp-single-product-stock'       => array(
				'label'      => esc_html__( 'Single Product Stock', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/product/air-jordan-12-cream-gs/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-product-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'product stock', 'inventory status', 'stock status' ),
			),
			'tp-single-product-image'       => array(
				'label'      => esc_html__( 'Single Product Image', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/product/air-jordan-12-cream-gs/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-product-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'product image', 'product image gallery', ' woocommerce image', 'product photo gallery', 'product photo' ),
			),
			'tp-single-product-rating'      => array(
				'label'      => esc_html__( 'Single Product Rating', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/product/air-jordan-1-high-og/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-product-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'product rating', 'star rating', 'customer rating', 'rating badge' ),
			),
			'tp-product-add-to-cart'        => array(
				'label'      => esc_html__( 'Product Add to Cart', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/product/air-jordan-1-high-og/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-product-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'add to cart', 'add to cart button', ' buy now button', 'add to basket', 'add item to cart', ' add product' ),
			),
			'tp-single-product-review'      => array(
				'label'      => esc_html__( 'Single Product Review', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/product/air-jordan-1-high-og/#product-reviews?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-product-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'single product review', 'product review' ),
			),
			'tp-single-product-tab'         => array(
				'label'      => esc_html__( 'Single Product tab', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/product/air-slide-1/#product-tabs?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-product-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'product tabs', 'description tab', 'reviews tab', 'additional information tab', 'single product tabs', ' product information tabs', ' woocommerce tabs' ),
			),
			'tp-cart-table'                 => array(
				'label'      => esc_html__( 'Cart Table', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/cart-page-demo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-cart-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'cart table', 'shopping cart table', 'cart items list', 'cart summary table' ),
			),
			'tp-cart-total'                 => array(
				'label'      => esc_html__( 'Cart Total', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/cart-page-demo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-cart-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'cart total', 'cart subtotal', 'order total' ),
			),
			'tp-checkout-login'             => array(
				'label'      => esc_html__( 'Checkout Login', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/checkout-page-demo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-checkout-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'checkout login form', 'login at checkout', 'returning customer login' ),
			),
			'tp-billing-address'            => array(
				'label'      => esc_html__( 'Billing Address', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/checkout-page-demo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-checkout-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'billing address', ' billing address form', 'billing info' ),
			),
			'tp-shipping-address'           => array(
				'label'      => esc_html__( 'Shipping Address', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/checkout-page-demo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-checkout-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'shipping address', 'delivery address', 'shipping address form', 'shipping info' ),
			),
			'tp-additional-information'     => array(
				'label'      => esc_html__( 'Additional Information', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/checkout-page-demo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-checkout-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'additional information field', 'order notes field, checkout extra notes', 'special instructions field' ),
			),
			'tp-apply-coupon'               => array(
				'label'      => esc_html__( 'Apply Coupon', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/checkout-page-demo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-checkout-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'apply coupon', 'coupon code field', 'enter discount code', 'coupon discount apply', 'coupon code input' ),
			),
			'tp-free-shipping-progress-bar' => array(
				'label'      => esc_html__( 'Free Shipping Progress Bar', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/cart-page-demo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-cart-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'free shipping progress bar', 'free shipping threshold', 'shipping progress', 'cart shipping bar' ),
			),
			'tp-payment-method'             => array(
				'label'      => esc_html__( 'Payment Method', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/checkout-page-demo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-checkout-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'payment method', 'payment options', 'select payment option', 'checkout payment choice' ),
			),
			'tp-order-review'               => array(
				'label'      => esc_html__( 'Order Review', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/checkout-page-demo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-checkout-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'order review', 'order summary', 'order details', 'checkout order overview', 'purchase summary' ),
			),
			'tp-thank-you-address'          => array(
				'label'      => esc_html__( 'Thank You Address', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/thank-you-page-demo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-thank-you-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'address details', 'shipping details', 'billing details', 'shipping summary', 'billing summary' ),
			),
			'tp-order-confirmation'         => array(
				'label'      => esc_html__( 'Order Confirmation', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/thank-you-page-demo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-thank-you-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'order confirmation', 'purchase summary', ' order details' ),
			),
			'tp-order-payment'              => array(
				'label'      => esc_html__( 'Order Payment', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/thank-you-page-demo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-thank-you-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'order payment', 'payment confirmation' ),
			),
			'tp-thank-you-order-details'    => array(
				'label'      => esc_html__( 'Thank You Order Details', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/thank-you-page-demo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/build-a-woocommerce-thank-you-page-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'order details', 'order summary', ' purchase details', 'order received details' ),
			),
			'tp-my-account'                 => array(
				'label'      => esc_html__( 'My Account', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/my-account-demo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/add-a-woocommerce-my-account-block-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'my account', 'account dashboard', 'Woo my account', 'woocommerce my account', 'customer profile', 'customer account' ),
			),
			'tp-product-compare'            => array(
				'label'      => esc_html__( 'Product Compare', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/shop-page-demo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/add-a-woocommerce-product-compare-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'product compare', 'compare products', 'product comparison', 'product compare list' ),
			),
			'tp-product-quick-view'         => array(
				'label'      => esc_html__( 'Product Quick View', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/shop-page-demo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/add-woocommerce-product-quick-view-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'product quick view', 'quick view modal', 'product quick view modal' ),
			),
			'tp-product-wishlist'           => array(
				'label'      => esc_html__( 'Product Wishlist', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/shop-page-demo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/add-a-woocommerce-product-wishlist-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'product wishlist', 'wishlist list', 'product wishlist list' ),
			),
			'tp-mini-cart'                  => array(
				'label'      => esc_html__( 'Mini Cart', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://gtemplates.wdesignkit.com/nexterdemos/shop-page-demo/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/docs/add-a-woocommerce-mini-cart-in-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'WooCommerce', 'the-plus-addons-for-block-editor' ),
				'keyword'    => array( 'mini cart', 'cart icon', 'cart button', 'cart modal' ),
			),
		);

		$this->block_extra = array(
			'tp-global-block-style'     => array(
				'label'      => esc_html__( 'Global Block Style', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/extras/wordpress-global-block-style/',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Extras', 'the-plus-addons-for-block-editor' ),
			),
			'tp-advanced-border-radius' => array(
				'label'      => esc_html__( 'Advanced Border Radius', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/extras/wordpress-advanced-border-radius/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Extras', 'the-plus-addons-for-block-editor' ),
			),
			'tp-content-hover-effect'   => array(
				'label'      => esc_html__( 'Content Hover Effect', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/extras/mouse-hover-animation-for-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Extras', 'the-plus-addons-for-block-editor' ),
			),
			'tp-continuous-animation'   => array(
				'label'      => esc_html__( 'Continuous Animation', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/extras/wordpress-floating-effect/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Extras', 'the-plus-addons-for-block-editor' ),
			),
			'tp-display-rules'          => array(
				'label'      => esc_html__( 'Display Rules', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/extras/wordpress-display-conditional-rules/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-extras/wordpress-display-conditional-rules/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'freemium',
				'block_cate' => esc_html__( 'Extras', 'the-plus-addons-for-block-editor' ),
			),
			'tp-equal-height'           => array(
				'label'      => esc_html__( 'Equal Column Height', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/extras/wordpress-same-equal-height/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'docUrl'     => 'https://nexterwp.com/help/nexter-extras/wordpress-same-equal-height/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'free',
				'block_cate' => esc_html__( 'Extras', 'the-plus-addons-for-block-editor' ),
			),
			'tp-global-tooltip'         => array(
				'label'      => esc_html__( 'Global Tooltip', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/extras/wordpress-global-tooltip/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Extras', 'the-plus-addons-for-block-editor' ),
			),
			'tp-magic-scroll'           => array(
				'label'      => esc_html__( 'Magic Scroll', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/extras/magic-scroll-effect-for-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Extras', 'the-plus-addons-for-block-editor' ),
			),
			'tp-mouse-parallax'         => array(
				'label'      => esc_html__( 'Mouse Parallax', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/extras/mouse-hover-animation-for-wordpress/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Extras', 'the-plus-addons-for-block-editor' ),
			),
			'tp-scoll-animation'        => array(
				'label'      => esc_html__( 'On Scroll Animation', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/extras/wordpress-on-scroll-content-animations/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'freemium',
				'block_cate' => esc_html__( 'Extras', 'the-plus-addons-for-block-editor' ),
			),
			'tp-3d-tilt'                => array(
				'label'      => esc_html__( '3D Tilt', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/extras/mouse-hover-animation-for-wordpress/#tilt-3d',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Extras', 'the-plus-addons-for-block-editor' ),
			),
			'tp-gsap-animation'         => array(
				'label'      => esc_html__( 'GSAP Animation', 'the-plus-addons-for-block-editor' ),
				'demoUrl'    => 'https://nexterwp.com/nexter-blocks/extras/wordpress-gsap-animation/?utm_source=wpbackend&utm_medium=blocks&utm_campaign=nextersettings',
				'videoUrl'   => '',
				'tag'        => 'pro',
				'block_cate' => esc_html__( 'Extras', 'the-plus-addons-for-block-editor' ),
			),
		);
	}

	/**
	 * Render Dashboard Root Div
	 *
	 * @since 1.0.0 nxtext
	 */
	public function nexter_ext_dashboard() {
		echo '<div id="nexter-dash"></div>';
		do_action( 'nxt_new_update_notice' );
	}

	/**
	 * Theme Builder Render html
	 *
	 * @since  1.0.0
	 */
	public function nexter_blocks_builder_display() {
		echo '<div id="nexter-theme-builder"></div>';
	}

	/**
	 * Get post statuses sql.
	 *
	 * @return mixed The result.
	 */
	public function get_post_statuses_sql() {
		$statuses = array_map(
			function ( $item ) {
				return esc_sql( $item );
			},
			array( 'publish', 'private', 'pending', 'future', 'draft' )
		);
		return "'" . implode( "', '", $statuses ) . "'";
	}

	/**
	 * Scan Unused Blocks
	 *
	 * @since 1.3.1
	 */
	public function tpgb_is_block_used_not_fun() {
		if ( defined( 'DOING_AJAX' ) && DOING_AJAX &&
			isset( $_POST['nonce'] ) &&
			! empty( $_POST['nonce'] ) &&
			wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'nexter_admin_nonce' ) &&
			current_user_can( 'manage_options' )
		) {
			global $wpdb;
			$block_scan = array();

			if ( isset( $_POST['default_block'] ) && 'false' === $_POST['default_block'] ) {
				$this->block_listout();
				if ( ! empty( $this->block_lists ) ) {
					foreach ( $this->block_lists as $key => $block ) {
						$sql_posts      = $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_status IN ( {$this->get_post_statuses_sql()} ) AND post_content LIKE %s LIMIT 1", '%<!-- wp:tpgb/' . $wpdb->esc_like( $key ) . '%' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.SlowDBQuery.slow_db_query_tax_query
						$found_in_posts = $wpdb->get_var( $sql_posts ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.SlowDBQuery.slow_db_query_tax_query

						$block_scan[ $key ] = $found_in_posts ? 1 : 0;
						if ( ! $found_in_posts ) {
							$sql_widgets      = $wpdb->prepare( "SELECT option_id FROM {$wpdb->options} WHERE option_name = %s AND option_value LIKE %s LIMIT 1", 'widget_block', '%<!-- wp:tpgb/' . $wpdb->esc_like( $key ) . '%' );
							$found_in_widgets = $wpdb->get_var( $sql_widgets ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.SlowDBQuery.slow_db_query_tax_query

							$block_scan[ $key ] = $found_in_widgets ? 1 : 0;
						}
					}
				}
			} elseif ( isset( $_POST['default_block'] ) && '' !== $_POST['default_block'] && true === $_POST['default_block'] ) {
				$block_types = WP_Block_Type_Registry::get_instance()->get_all_registered();
				if ( ! empty( $block_types ) ) {
					foreach ( $block_types as $key => $block ) {
						if ( str_contains( $key, 'core/' ) ) {
							if ( 'core/missing' !== $key && 'core/block' !== $key && 'core/widget-group' !== $key && ! empty( $block->title ) ) {
								$core_key       = str_replace( 'core/', '', $key );
								$core_key       = esc_sql( $core_key );
								$pass_key       = str_replace( 'core/', 'core-', $key );
								$sql_posts      = $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_status IN ( {$this->get_post_statuses_sql()} ) AND post_content LIKE %s LIMIT 1", '%<!-- wp:' . $wpdb->esc_like( $core_key ) . '%' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.SlowDBQuery.slow_db_query_tax_query
								$found_in_posts = $wpdb->get_var( $sql_posts ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.SlowDBQuery.slow_db_query_tax_query

								$block_scan[ $pass_key ] = $found_in_posts ? 1 : 0;
								if ( ! $found_in_posts ) {
									$sql_widgets             = $wpdb->prepare( "SELECT option_id FROM {$wpdb->options} WHERE option_name = %s AND option_value LIKE %s LIMIT 1", 'widget_block', '%<!-- wp:' . $wpdb->esc_like( $core_key ) . '%' );
									$found_in_widgets        = $wpdb->get_var( $sql_widgets ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.SlowDBQuery.slow_db_query_tax_query
									$block_scan[ $pass_key ] = $found_in_widgets ? 1 : 0;
								}
							}
						}
					}
				}
			}
			wp_send_json( $block_scan );
			exit;
		}
		exit;
	}

	/**
	 * Unused Disable Blocks
	 *
	 * @since 1.4.4
	 */
	public function tpgb_disable_unsed_block_fun() {
		if ( defined( 'DOING_AJAX' ) && DOING_AJAX && isset( $_POST['nonce'] ) && ! empty( $_POST['nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'nexter_admin_nonce' ) && current_user_can( 'manage_options' ) ) {

			if ( ! isset( $_POST['blocks'] ) || empty( $_POST['blocks'] ) ) {
				echo 0;
				exit;
			}
			$default_block = ( isset( $_POST['default_block'] ) && '' !== $_POST['default_block'] ) ? sanitize_text_field( wp_unslash( $_POST['default_block'] ) ) : '';
			if ( isset( $default_block ) && '' !== $default_block && 'false' === $default_block ) {
				$blocks = map_deep( wp_unslash( json_decode( sanitize_text_field( wp_unslash( $_POST['blocks'] ) ), true ) ), 'sanitize_text_field' );

				$action_page  = 'tpgb_normal_blocks_opts';
				$all_block    = get_option( $action_page );
				$update_block = array();
				if ( is_array( $blocks ) ) {
					foreach ( $blocks as $key => $val ) {
						if ( 1 === (int) $val ) {
							$update_block[] = $key;
						}
					}
					$all_block['enable_normal_blocks'] = map_deep( wp_unslash( $update_block ), 'sanitize_text_field' );
					update_option( $action_page, $all_block );
					Tpgb_Library()->remove_backend_dir_files();
					echo 1;
					exit;
				}
			}
		}
		echo 0;
		exit;
	}

	/**
	 * Filter to Enable All Block For WDesignkit
	 *
	 * @since 4.0.14
	 */
	public function tpgb_blocks_enable_all_filter() {
		$this->block_listout();
		$default_value = array(
			'enable_normal_blocks' => array(),
			'tp_extra_option'      => array(),
		);

		$free_enable = ! defined( 'TPGBP_VERSION' );

		$process_blocks = function ( $blocks, $key ) use ( &$default_value, $free_enable ) {
			foreach ( $blocks as $block_key => $block ) {
				if ( class_exists( 'Tpgb_Library' ) && method_exists( 'Tpgb_Library', 'remove_backend_dir_files' ) ) {
					Tpgb_Library()->remove_backend_dir_files();
				}

				if ( ! $free_enable || ( isset( $block['tag'] ) && 'free' === $block['tag'] ) ) {
					$default_value[ $key ][] = $block_key;
				}
			}
		};

		if ( ! empty( $this->block_lists ) ) {
			$process_blocks( $this->block_lists, 'enable_normal_blocks' );
		}
		if ( ! empty( $this->block_extra ) ) {
			$process_blocks( $this->block_extra, 'tp_extra_option' );
		}

		$option_exists = get_option( 'tpgb_normal_blocks_opts' );
		return false === $option_exists ? add_option( 'tpgb_normal_blocks_opts', $default_value ) : update_option( 'tpgb_normal_blocks_opts', $default_value );
	}

	/*
	 * Unused Disable Blocks Filter Function For WDesignkit
	 * @since 4.0.1
	 */

	public function tpgb_disable_unsed_block_filter_fun() { // phpcs:ignore Squiz.Commenting.FunctionComment
		global $wpdb;

		$this->block_listout();
		$block_scan = array();

		if ( ! empty( $this->block_lists ) ) {
			foreach ( $this->block_lists as $key => $block ) {
				$post_statuses = $this->get_post_statuses_sql();
				$like_key      = '%<!-- wp:tpgb/' . $wpdb->esc_like( $key ) . '%';

				$sql_posts      = $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_status IN ($post_statuses) AND post_content LIKE %s LIMIT 1", $like_key ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				$found_in_posts = $wpdb->get_var( $sql_posts ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.SlowDBQuery.slow_db_query_tax_query

				$block_scan[ $key ] = $found_in_posts ? 1 : 0;

				if ( ! $found_in_posts ) {
					$sql_widgets      = $wpdb->prepare( "SELECT option_id FROM {$wpdb->options} WHERE option_name = %s AND option_value LIKE %s LIMIT 1", 'widget_block', $like_key );
					$found_in_widgets = $wpdb->get_var( $sql_widgets ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.SlowDBQuery.slow_db_query_tax_query

					$block_scan[ $key ] = $found_in_widgets ? 1 : 0;
				}
			}

			$action_page = 'tpgb_normal_blocks_opts';
			$all_block   = get_option( $action_page );

			if ( is_array( $block_scan ) ) {
				$update_block = array();
				foreach ( $block_scan as $key => $val ) {
					if ( 1 === $val ) {
						$update_block[] = $key;
					}
				}
				$all_block['enable_normal_blocks'] = map_deep( wp_unslash( $update_block ), 'sanitize_text_field' );
				update_option( $action_page, $all_block );

				if ( class_exists( 'Tpgb_Library' ) && method_exists( 'Tpgb_Library', 'remove_backend_dir_files' ) ) {
					Tpgb_Library()->remove_backend_dir_files();
				}
			}
		}
	}

	/*
	 * Wdesignkit Widgets Enable / Disabled Ajax
	 * @since 4.0.7
	 */
	public function nxt_wdk_widget_ajax_callback() { // phpcs:ignore Squiz.Commenting.FunctionComment

		// The capability used to be enforced only inside the `nxt_wdk_widget_ajax_call` filter callback (Nexter's own,
		// tp_nxt_wdkit_widget_ajax_call(); another plugin can hook the same filter). Check it here too so this
		// admin-ajax entry point never depends on who answers the filter (docs/ROUND2-SECURITY.md).
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'content' => __( 'Insufficient permissions.', 'the-plus-addons-for-block-editor' ) ), 403 );
		}

		// This call rewrites a widget file, so it must come from our own screen. Nexter Extension draws that screen
		// when it is active and its older builds send no nonce: without one, the browser must say same-origin.
		if ( isset( $_POST['nexter_nonce'] ) ) {
			check_ajax_referer( 'nexter_admin_nonce', 'nexter_nonce' );
		} elseif ( ! $this->nxt_is_same_origin_request() ) {
			wp_send_json_error( array( 'content' => __( 'Security check failed. Reload the page and try again.', 'the-plus-addons-for-block-editor' ) ), 403 );
		}

		if ( ! class_exists( 'nxt_Wdk_Widget_Api' ) ) {
			require_once TPGB_PATH . 'classes/extras/tpgb-wdk-widgets-api.php'; // Adjust this path/constant to match where this file actually lives in your plugin.
		}

		$response = apply_filters( 'nxt_wdk_widget_ajax_call', 'wdk_update_widget' );

		wp_send_json( $response );
		wp_die();
	}

	/**
	 * Whether the browser says this request was sent by a page on the admin's own origin.
	 * Another site cannot set either header from a visitor's browser.
	 *
	 * @return bool
	 */
	private function nxt_is_same_origin_request() {
		if ( ! empty( $_SERVER['HTTP_SEC_FETCH_SITE'] ) ) {
			return 'same-origin' === sanitize_key( wp_unslash( $_SERVER['HTTP_SEC_FETCH_SITE'] ) );
		}

		// Plain http sites get no Sec-Fetch-Site, so compare Origin with the admin URL.
		if ( empty( $_SERVER['HTTP_ORIGIN'] ) ) {
			return false;
		}
		$origin = wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) ) );
		$admin  = wp_parse_url( admin_url() );

		foreach ( array( 'scheme', 'host', 'port' ) as $part ) {
			if ( strtolower( (string) ( $origin[ $part ] ?? '' ) ) !== strtolower( (string) ( $admin[ $part ] ?? '' ) ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Wdesignkit Import Template Block List Merge
	 *
	 * @since 4.2.4
	 * @param array $block_list The block list.
	 */
	public function nexter_block_list_merge_action( $block_list ) {

		if ( empty( $block_list ) ) {
			return array(
				'success'     => true,
				'message'     => 'Block Name Not Found.',
				'description' => 'Block Name Not Found.',
			);
		}

		$option_key = 'tpgb_normal_blocks_opts';
		$all_block  = get_option( $option_key );

		if ( ! is_array( $all_block ) ) {
			$all_block = array();
		}

		if ( ! isset( $all_block['enable_normal_blocks'] ) || ! is_array( $all_block['enable_normal_blocks'] ) ) {
			$all_block['enable_normal_blocks'] = array();
		}

		$sani_block_list = map_deep( wp_unslash( $block_list ), 'sanitize_text_field' );

		$all_block['enable_normal_blocks'] = array_unique( array_merge( $all_block['enable_normal_blocks'], $sani_block_list ) );

		if ( in_array( 'tp-google-map', $sani_block_list, true ) ) {
			$connection_key  = 'tpgb_connection_data';
			$connection_opts = get_option( $connection_key );

			if ( ! is_array( $connection_opts ) ) {
				$connection_opts = array();
			}

			// Check if not set OR explicitly "disable".
			if ( ! isset( $connection_opts['gmap_api_switch'] ) || 'disable' === $connection_opts['gmap_api_switch'] ) {
				$connection_opts['gmap_api_switch'] = 'enable';
				update_option( $connection_key, $connection_opts );
			}
		}

		update_option( $option_key, $all_block );
		return array(
			'success'     => true,
			'message'     => 'success',
			'description' => 'success',
		);
	}

	/*
	* Store User Data in Database From Onboarding Process
	* @since 4.2.4
	*/
	public function nxt_block_boarding_store() { // phpcs:ignore Squiz.Commenting.FunctionComment

		check_ajax_referer( 'nexter_admin_nonce', 'security' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error();
			exit;
		}

		$tponb_data = ( isset( $_POST['boardingData'] ) && ! empty( $_POST['boardingData'] ) ) ? json_decode( sanitize_text_field( wp_unslash( $_POST['boardingData'] ) ), true ) : array();

		if ( isset( $tponb_data ) && ! empty( $tponb_data ) ) {

			// $tpoUpdate = update_option('tpgb_onboarding_data' , $tponb_data); // phpcs:ignore Squiz.PHP.CommentedOutCode.Found

			/*
			 * Onboarding's diagnostics checkbox now records consent through the shared SDK.
			 *
			 * This used to assemble an untracked payload — server software, memory limit, max execution
			 * time, PHP and WP versions, active theme, the full active-plugin list via get_plugins(), the
			 * enabled-blocks list, the site URL, the site language and the raw admin_email — and POST it to
			 * api.posimyth.com/wp-json/tpgb/v2/tpgb_store_user_data. That ran outside the shared consent
			 * model entirely: no opt-in surface, no white-label suppression, no capability check beyond the
			 * nonce, and it sent the administrator's email address, which the consent copy explicitly
			 * promises is never sent.
			 *
			 * It was also the ONLY consumer of this checkbox: Nexter Blocks never registered the
			 * nxt_set_share_analytics action that the shared dashboard bundle posts to, so ticking the box
			 * did nothing else. That action is registered in the main plugin file now, and the SDK owns the
			 * rest — one suite-wide opt-in, a payload with no personal data, and a first ping the moment
			 * consent is given. Recording the answer either way also stops the consent notice re-asking on
			 * the very next admin page load.
			 *
			 * add_option( 'nxt_onboarding_done' ) used to sit INSIDE the remote call's success branch, so a
			 * failed or non-200 response left onboarding permanently unfinished — and a 200 without a
			 * success flag returned no JSON at all and hung the wizard. It is unconditional now.
			 */
			$tpgb_consent = ! empty( $tponb_data['tpgb_onboarding'] );

			// Site option + autoloaded, matching the SDK's has_consent() and the notice's own writes.
			update_site_option( 'posimyth_nexter_share_analytics', $tpgb_consent ? 1 : 0 );

			if ( class_exists( 'Posimyth_Consent_Notice' ) ) {
				update_site_option( 'posi_consent_dismissed_nexter_suite', 1 );
			}

			if ( $tpgb_consent && class_exists( 'Posimyth_Tracker_TPGB' ) ) {
				Posimyth_Tracker_TPGB::send_first_ping();
			}

			add_option( 'nxt_onboarding_done', true );
			wp_send_json( array( 'onBoarding' => true ) );
		}
		exit;
	}

	/**
	 * Permitted hostnames for the server-side API proxy.
	 *
	 * Only requests whose host exactly matches one of these values (or is a
	 * direct subdomain of one) will be forwarded. Everything else is blocked
	 * to prevent SSRF attacks.
	 *
	 * @since 10.0.0
	 * @var string[]
	 */
	private $nexter_api_allowlist = array(
		'wdesignkit.com',
	);

	/**
	 * Validate that a URL is safe to proxy.
	 *
	 * Checks:
	 *  1. WordPress URL validation passes.
	 *  2. Scheme is https (never http, no file://, no ftp://, etc.).
	 *  3. Host is in the allowlist or is a direct subdomain of an allowed host.
	 *  4. Host does not resolve to a private / loopback / link-local address
	 *     (guards against DNS rebinding; PHP-level check only — not a full
	 *     network-layer block, so a WAF/network policy is still recommended).
	 *
	 * @since 10.0.0
	 * @param string $url Raw URL to validate.
	 * @return bool True if the URL is safe to proxy, false otherwise.
	 */
	private function nexter_is_allowed_api_url( $url ) {
		// 1. WordPress basic URL validation.
		if ( ! wp_http_validate_url( $url ) ) {
			return false;
		}

		$parsed = wp_parse_url( $url );

		// 2. HTTPS only — no http, file, ftp, data, etc.
		if ( empty( $parsed['scheme'] ) || 'https' !== strtolower( $parsed['scheme'] ) ) {
			return false;
		}

		// 3. Host must be present and match the allowlist.
		if ( empty( $parsed['host'] ) ) {
			return false;
		}

		$host         = strtolower( $parsed['host'] );
		$host_allowed = false;

		foreach ( $this->nexter_api_allowlist as $allowed_domain ) {
			$allowed_domain = strtolower( $allowed_domain );
			// Exact match or direct subdomain (e.g. api.wdesignkit.com).
			if ( $host === $allowed_domain || str_ends_with( $host, '.' . $allowed_domain ) ) {
				$host_allowed = true;
				break;
			}
		}

		if ( ! $host_allowed ) {
			return false;
		}

		// 4. Block private / loopback / link-local IP ranges.
		// gethostbyname() returns the input unchanged when it cannot resolve,
		// so unresolvable hosts are safely caught by the allowlist check above.
		$ip = gethostbyname( $host );
		if ( $ip !== $host ) {
			// PHP's FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE blocks
			// 10.x, 172.16-31.x, 192.168.x, 127.x, ::1, link-local, etc.
			if ( false === filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Template Get ajax call.
	 *
	 * Server-side proxy used by the dashboard template browser to fetch data
	 * from the wDesignKit API. The destination URL is validated against a
	 * strict allowlist before any outbound request is made.
	 *
	 * @since 4.6.0
	 * @since 10.0.0 Added URL allowlist, private-IP rejection, and HTTPS-only
	 *               enforcement to prevent SSRF attacks.
	 */
	public function nexter_temp_api_call() {

		check_ajax_referer( 'nexter_admin_nonce', 'nexter_nonce' );

		if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'content' => __( 'Insufficient permissions.', 'the-plus-addons-for-block-editor' ) ) );
			exit;
		}

		// Validate HTTP method — only POST and GET are permitted.
		$allowed_methods = array( 'POST', 'GET' );
		$method          = isset( $_POST['method'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['method'] ) ) ) : 'POST';

		if ( ! in_array( $method, $allowed_methods, true ) ) {
			wp_send_json_error(
				array(
					'HTTP_CODE' => 400,
					'error'     => __( 'Invalid HTTP method.', 'the-plus-addons-for-block-editor' ),
				)
			);
			exit;
		}

		// Validate the target URL against the allowlist before making any request.
		$api_url = isset( $_POST['api_url'] ) ? esc_url_raw( wp_unslash( $_POST['api_url'] ) ) : '';

		if ( empty( $api_url ) || ! $this->nexter_is_allowed_api_url( $api_url ) ) {
			wp_send_json_error(
				array(
					'HTTP_CODE' => 403,
					'error'     => __( 'Request blocked: destination URL is not in the permitted allowlist.', 'the-plus-addons-for-block-editor' ),
				)
			);
			exit;
		}

		$body = isset( $_POST['url_body'] ) ? json_decode( sanitize_text_field( wp_unslash( $_POST['url_body'] ) ), true ) : array();

		/**
		 * Optional response cache, opt-in per request via `cache_ttl` (seconds).
		 * Mirrors the same block in Nexter Extension's copy of this proxy —
		 * both plugins register `wp_ajax_nexter_temp_api_call`, and whichever
		 * runs first answers, so the cache has to exist in both to be reliable.
		 */
		$cache_ttl = isset( $_POST['cache_ttl'] ) ? absint( wp_unslash( $_POST['cache_ttl'] ) ) : 0;
		$cache_ttl = min( $cache_ttl, DAY_IN_SECONDS );
		$cache_key = '';
		if ( $cache_ttl > 0 ) {
			$cache_key  = 'nxt_api_' . md5( $api_url . '|' . $method . '|' . wp_json_encode( $body ) );
			$cache_bust = isset( $_POST['cache_bust'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['cache_bust'] ) );
			if ( $cache_bust ) {
				delete_transient( $cache_key );
			} else {
				$cached = get_transient( $cache_key );
				if ( false !== $cached && is_array( $cached ) ) {
					$cached['NXT_CACHED'] = true;
					wp_send_json( $cached );
					exit;
				}
			}
		}

		$args = array(
			'method'  => $method,
			'timeout' => 10, // Reduced from 30 to limit slow-loris exposure.
			'headers' => array(
				'Content-Type' => 'application/json',
			),
		);

		if ( ! empty( $body ) && is_array( $body ) ) {
			$args['body'] = wp_json_encode( $body );
		}

		// Make the outbound request. Both branches reach here only after the
		// allowlist check, so the URL is known-safe.
		if ( 'POST' === $method ) {
			$response = wp_remote_post( $api_url, $args );
		} else {
			$response = wp_remote_get( $api_url, $args );
		}

		if ( is_wp_error( $response ) ) {
			wp_send_json_error(
				array(
					'HTTP_CODE' => 502,
					'error'     => $response->get_error_message(),
				)
			);
			exit;
		}

		$statuscode = wp_remote_retrieve_response_code( $response );
		$getdataone = wp_remote_retrieve_body( $response );

		$response_data    = json_decode( $getdataone, true );
		$statuscode_array = array( 'HTTP_CODE' => $statuscode );

		// Merge status code with response data.
		if ( is_array( $response_data ) ) {
			$final = array_merge( $statuscode_array, $response_data );
		} else {
			$final = array_merge( $statuscode_array, array( 'data' => $response_data ) );
		}

		// Only cache successful responses, so a transient can't pin an error.
		if ( $cache_ttl > 0 && ! empty( $cache_key ) && 200 === (int) $statuscode && ! empty( $response_data ) ) {
			$this->nexter_purge_expired_api_transients();
			set_transient( $cache_key, $final, $cache_ttl );
		}

		wp_send_json( $final );
		exit;
	}

	/**
	 * Delete expired `nxt_api_*` response transients.
	 *
	 * WordPress only clears an expired transient when it's next requested, so
	 * keys never asked for again would linger in wp_options. Runs only on a
	 * cache miss, just before a new entry is written.
	 */
	private function nexter_purge_expired_api_transients() {
		global $wpdb;
		$expired = $wpdb->get_col( //phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options}
				WHERE option_name LIKE %s AND option_value < %d LIMIT 100",
				$wpdb->esc_like( '_transient_timeout_nxt_api_' ) . '%',
				time()
			)
		);
		if ( empty( $expired ) ) {
			return;
		}
		foreach ( $expired as $timeout_name ) {
			delete_transient( substr( $timeout_name, strlen( '_transient_timeout_' ) ) );
		}
	}

	/**
	 * Load submissions handler when URL contains 'nxt-form-submissions'
	 */
	public function nxt_load_submissions_handler() {
		if ( isset( $_GET['page'] ) && 'nxt-form-submissions' === $_GET['page'] && file_exists( TPGBP_PATH . 'classes/extras/nxt-form-submissions.php' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			require_once TPGBP_PATH . 'classes/extras/nxt-form-submissions.php';

			if ( class_exists( 'Tpgb_Submissions_Table' ) ) {
				$submissions_table = new Tpgb_Submissions_Table();
				$submissions_table->nxt_submission_table();
			} else {
				echo '<div class="wrap">';
				echo '<h1>Error: Submission table not found</h1>';
				echo '</div>';
			}
		}
	}

	/**
	 * Get Blocks Settings Data.
	 *
	 * @since 4.6.0
	 * @return array Sequential array of setting definitions for the dashboard.
	 */
	public function tpgb_get_blocks_settings_data() {

		$is_pro = defined( 'TPGBP_VERSION' );

		$setting_data = array(
			array(
				'key'       => 'gmap_api_switch',
				'name'      => esc_html__( 'Connect Google Maps API Key', 'the-plus-addons-for-block-editor' ),
				'desc'      => esc_html__( 'To integrate Google Maps with your Maps Block, please enable the API, paste your Google Maps API key by clicking on the settings gear, and then save the changes.', 'the-plus-addons-for-block-editor' ),
				'popDesc'   => __( 'Paste your <a href = "https://developers.google.com/maps/documentation/embed/get-api-key" target="_blank" rel="noopener noreferrer"> Google Maps API Key </a>', 'the-plus-addons-for-block-editor' ),
				'formField' => array( 'googlemap_api' => esc_html__( 'Enter API Key', 'the-plus-addons-for-block-editor' ) ),
				'docLink'   => 'https://nexterwp.com/help/nexter-blocks/wordpress-google-maps/?utm_source=nexter-addons&utm_medium=dashboard&utm_campaign=settings',
			),
			array(
				'key'  => 'gfont_load',
				'name' => esc_html__( 'Enable Google Fonts', 'the-plus-addons-for-block-editor' ),
				'desc' => esc_html__( 'To disable Google Fonts, toggle this off. It will prevent any Google Fonts from loading and instead use the system font. If you want to avoid any Google Font requests, simply disable this option.', 'the-plus-addons-for-block-editor' ),
			),
			array(
				'key'  => 'gbl_css',
				'name' => esc_html__( 'Enable Nexter Global CSS', 'the-plus-addons-for-block-editor' ),
				'desc' => esc_html__( 'If you do not plan to use Global CSS from Nexter Blocks and prefer to load it from your theme, you can disable it. It reduces extra CSS & JS loading on your site, ensuring faster performance and complete control over design.', 'the-plus-addons-for-block-editor' ),
			),
			array(
				'key'  => 'assets_performance',
				'name' => esc_html__( 'Show Nexter Performance in Admin Bar', 'the-plus-addons-for-block-editor' ),
				'desc' => esc_html__( 'This option adds the Nexter Performance menu to the WordPress top admin bar, allowing you to purge assets for individual pages or all pages directly from any screen.', 'the-plus-addons-for-block-editor' ),
			),
		);

		// Font Awesome — gains pro fields (kit ID + docs) only when pro is active.
		$fontawesome = array(
			'key'  => 'fontawesome_load',
			'name' => esc_html__( 'Load Font Awesome PRO Icons', 'the-plus-addons-for-block-editor' ),
			'desc' => esc_html__( 'Connect Font Awesome PRO icons by adding your Font awesome API key in the settings for access to more premium icons for your website.', 'the-plus-addons-for-block-editor' ),
		);

		if ( $is_pro ) {
			$fontawesome['popDesc']   = __( "Paste your Font Awesome PRO Kit ID below <a href = 'https://fontawesome.com/license' target='_blank' rel='noopener noreferrer'> Get ID </a>", 'the-plus-addons-for-block-editor' );
			$fontawesome['formField'] = array( 'fontawesome_pro_kit' => esc_html__( 'FontAwesome Pro Kit', 'the-plus-addons-for-block-editor' ) );
			$fontawesome['docLink']   = '#';
		}

		$setting_data[] = $fontawesome;

		$setting_data[] = array(
			'key'     => 'tpgb_template_load',
			'name'    => esc_html__( ' Enable Ajax Templates', 'the-plus-addons-for-block-editor' ),
			'desc'    => esc_html__( 'Load templates using Ajax mode for optimal performance. This file will load after the page finishes loading and will dynamically request content as you scroll.', 'the-plus-addons-for-block-editor' ),
			'docLink' => 'https://www.nexterwp.com/docs/enable-ajax-loading-for-wordpress-patterns-in-nexter-blocks/',
		);
		$setting_data[] = array(
			'key'     => 'tpgb_lazy_render',
			'name'    => esc_html__( 'Lazy Rendering (SEO Friendly)', 'the-plus-addons-for-block-editor' ),
			'desc'    => __( 'If enabled, you can start using the class <b>nxt-lazy-load</b> in places where you want to lazy load content in an SEO-friendly way.', 'the-plus-addons-for-block-editor' ),
			'docLink' => 'https://www.nexterwp.com/docs/add-seo-friendly-lazy-loading-in-wordpress/',
		);
		$setting_data[] = array(
			'key'  => 'tpgb_dashicons_icon',
			'name' => esc_html__( 'Disable Dashicons', 'the-plus-addons-for-block-editor' ),
			'desc' => esc_html__( "If you don't need Dashicons from Nexter Blocks, you can disable them to reduce unnecessary CSS loading and improve your site's performance.", 'the-plus-addons-for-block-editor' ),
		);
		$setting_data[] = array(
			'key'  => 'tpgb_preset_import',
			'name' => esc_html__( 'Disable Template Button', 'the-plus-addons-for-block-editor' ),
			'desc' => esc_html__( 'Turn off the template import option in the Gutenberg Editor if you’re not planning to use it.', 'the-plus-addons-for-block-editor' ),
		);
		$setting_data[] = array(
			'key'  => 'nxt_qab_enable',
			'name' => esc_html__( 'Disable Quick Action Bar', 'the-plus-addons-for-block-editor' ),
			'desc' => esc_html__( 'Turn off the Quick Action Bar in the Gutenberg editor if you don’t plan to use it.', 'the-plus-addons-for-block-editor' ),
		);
		$setting_data[] = array(
			'key'  => 'nxt_enable_mcp_abilities',
			'name' => esc_html__( 'Enable MCP Abilities', 'the-plus-addons-for-block-editor' ),
			'desc' => esc_html__( 'If enabled, you can utilize MCP capabilities to enhance automation, streamline workflows, and enable smarter interactions across supported features.', 'the-plus-addons-for-block-editor' ),
		);

		// Pro-only connectors.
		if ( $is_pro ) {
			$setting_data[] = array(
				'key'       => 'mailchmp',
				'name'      => esc_html__( 'Connect Mailchimp CRM', 'the-plus-addons-for-block-editor' ),
				'desc'      => esc_html__( ' Add your Mailchimp API key to connect with our Mailchimp form block and send emails directly to your CRM.', 'the-plus-addons-for-block-editor' ),
				'popDesc'   => __( 'Paste your your <a href = "https://mailchimp.com/help/about-api-keys/" target="_blank" rel="noopener noreferrer"> Mailchimp API Key </a> & <a href = "https://mailchimp.com/help/find-audience-id/" target="_blank" rel="noopener noreferrer">  List ID </a>', 'the-plus-addons-for-block-editor' ),
				'formField' => array(
					'mailchimp_api' => esc_html__( 'Enter API Key', 'the-plus-addons-for-block-editor' ),
					'mailchimp_id'  => esc_html__( 'Enter Audience / List ID', 'the-plus-addons-for-block-editor' ),
				),
			);
			$setting_data[] = array(
				'key'       => 'recaptcha',
				'name'      => esc_html__( 'Connect Google reCAPTCHA', 'the-plus-addons-for-block-editor' ),
				'desc'      => esc_html__( ' Add your Google reCAPTCHA Site Key and Secret Key to enable spam protection with our form blocks and secure your site.', 'the-plus-addons-for-block-editor' ),
				'popDesc'   => __( 'Place your <a href = "https://www.google.com/recaptcha/about/" target="_blank" rel="noopener noreferrer"> Google reCAPTCHA </a> Site Key & Secret Key', 'the-plus-addons-for-block-editor' ),
				'formField' => array(
					'tpgb_site_key_recaptcha'   => esc_html__( 'Site Key reCAPTCHA v3', 'the-plus-addons-for-block-editor' ),
					'tpgb_secret_key_recaptcha' => esc_html__( 'Secret Key reCAPTCHA v3', 'the-plus-addons-for-block-editor' ),
				),
			);
			$setting_data[] = array(
				'key'       => 'tpgb_event_tracking',
				'name'      => esc_html__( ' Add Event Tracking ID', 'the-plus-addons-for-block-editor' ),
				'desc'      => esc_html__( 'Add your Facebook Pixel ID and GA4 ID here to enable event tracking for your clicks. This will allow you to track events directly from WordPress for your ads and GA4 analytics.', 'the-plus-addons-for-block-editor' ),
				'popDesc'   => __( 'Paste your your <a href = "https://support.google.com/analytics/answer/12270356" target="_blank" rel="noopener noreferrer">  GA4 Measurement ID </a> & <a href = "https://www.facebook.com/business/help/952192354843755?id=1205376682832142" target="_blank" rel="noopener noreferrer">  Facebook Pixel </a>', 'the-plus-addons-for-block-editor' ),
				'formField' => array(
					'event_track_google'   => esc_html__( 'GA4 ID', 'the-plus-addons-for-block-editor' ),
					'event_track_facebook' => esc_html__( 'Facebook Pixel ID', 'the-plus-addons-for-block-editor' ),
				),
				'docLink'   => 'https://www.nexterwp.com/help/nexter-extras/event-tracking-for-wordpress/',
			);
			$setting_data[] = array(
				'key'  => 'nxt_form_submission_Disable',
				'name' => esc_html__( 'Enable Form Submission Menu', 'the-plus-addons-for-block-editor' ),
				'desc' => esc_html__( 'Keep the Form Submission menu visible in the WordPress admin to view, manage, and export entries collected from Nexter form blocks.', 'the-plus-addons-for-block-editor' ),
			);
			$setting_data[] = array(
				'key'  => 'tpgb_swatches_enable',
				'name' => esc_html__( 'Enable WooCommerce Swatches', 'the-plus-addons-for-block-editor' ),
				'desc' => esc_html__( 'If you need WooCommerce Swatches from Nexter Blocks, you can enable them to add swatches to your WooCommerce products.', 'the-plus-addons-for-block-editor' ),
			);
		}

		/**
		 * Filter the dashboard Blocks Settings list.
		 *
		 * @since 4.6.0
		 * @param array $setting_data Sequential array of setting definitions.
		 */
		return apply_filters( 'tpgb_blocks_settings_data', $setting_data );
	}
}
// Get it started.
$tpgb_gutenberg_settings_options = new Tpgb_Gutenberg_Settings_Options();
$tpgb_gutenberg_settings_options->hooks();
