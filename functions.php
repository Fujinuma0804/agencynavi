<?php

/**
 * Translation
 */
load_theme_textdomain( 'tcd-w', get_template_directory() . '/languages' );

// style.cssのDescriptionをPoedit等に認識させる
__( '"ICONIC" is a WordPress theme for online stores that is compatible with Welcart. It builds a minimalistic e-commerce site that highlights your products. And some banner contents promote your products from any angles.', 'tcd-iconic' );

/**
 * Theme setup
 */
function iconic_setup() {
	// Post thumbnails
	add_theme_support( 'post-thumbnails' );

	// Title tag
	add_theme_support( 'title-tag' );

	// Image sizes
	add_image_size( 'size1', 300, 300, true );
	add_image_size( 'size2', 500, 500, true );
	add_image_size( 'size3', 740, 460, true );
	add_image_size( 'size4', 740, 540, true );
	add_image_size( 'size5', 1200, 0, false );
	add_image_size( 'size-card', 300, 300, true ); // カードリンクパーツ用

	// imgタグのsrcsetを未使用に
	add_filter( 'wp_calculate_image_srcset', '__return_false' );

	// Menu
	register_nav_menus( array(
		'global' => __( 'Global menu', 'tcd-w' )
	) );
}
add_action( 'after_setup_theme', 'iconic_setup' );

/**
 * Theme init
 */
function iconic_init() {
	global $dp_options;
	if ( ! $dp_options ) $dp_options = get_design_plus_option();

	// Emoji
	if ( 0 == $dp_options['use_emoji'] ) {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	}

	// カスタム投稿 お知らせ
	register_post_type( $dp_options['news_slug'], array(
		'label' => $dp_options['news_breadcrumb_label'],
		'labels' => array(
			'name' => $dp_options['news_breadcrumb_label'],
			'singular_name' => $dp_options['news_breadcrumb_label'],
			'add_new' => __( 'Add New', 'tcd-w' ),
			'add_new_item' => __( 'Add New Item', 'tcd-w' ),
			'edit_item' => __( 'Edit', 'tcd-w' ),
			'new_item' => __( 'New item', 'tcd-w' ),
			'view_item' => __( 'View Item', 'tcd-w' ),
			'search_items' => __( 'Search Items', 'tcd-w' ),
			'not_found' => __( 'Not Found', 'tcd-w' ),
			'not_found_in_trash' => __( 'Not found in trash', 'tcd-w' ),
			'parent_item_colon' => ''
		),
		'public' => true,
		'publicly_queryable' => true,
		'menu_position' => 5,
		'show_ui' => true,
		'query_var' => true,
		'rewrite' => true,
		'capability_type' => 'post',
		'has_archive' => true,
		'hierarchical' => false,
		'supports' => array( 'title', 'editor', 'thumbnail' )
	) );
}
add_action( 'init', 'iconic_init' );

/**
 * AJAX handler for saving Excel data
 */
function save_excel_data_ajax() {
    // Check nonce for security
    if (!wp_verify_nonce($_POST['nonce'], 'excel_upload_nonce')) {
        wp_die('Security check failed');
    }
    
    // Check if user has permission
    if (!current_user_can('edit_posts')) {
        wp_send_json_error('Permission denied');
    }
    
    $target_page = intval($_POST['target_page']);
    $format = sanitize_text_field($_POST['format']);
    $excel_data = json_decode(stripslashes($_POST['excel_data']), true);
    
    if (!$target_page || !$format || !$excel_data) {
        wp_send_json_error('Invalid data provided');
    }
    
    // Define format specifications
    $format_specs = array(
        'Format 1' => array('No', 'Category', 'Nation, Area', '国・地域', 'Official language', 'Legislation DB', 'Ref', 'Official gazette', 'Ref', 'Agencies', 'Note'),
        'Format 2' => array('No', ' ', ' ', 'Abbr', 'Official Gov', 'Agencies', 'Law DB', 'Ref', 'Regulations DB', 'Ref', 'Note'),
        'Format 3' => array('No.', 'Organization', 'Subordinate organization', '組織名称', 'News', 'Remarks')
    );
    
    $format_columns = isset($format_specs[$format]) ? $format_specs[$format] : array();
    
    if (empty($format_columns)) {
        wp_send_json_error('Invalid format selected');
    }
    
    // Get page content
    $page_content = get_post_field('post_content', $target_page);
    
    // Remove previous Excel data content
    $page_content = remove_previous_excel_data($page_content);
    
    // Get current date for display
    $current_date = date('Y. M');
    
    // Create HTML table from Excel data
    $table_html = '<div class="excel-data-display">';
    $table_html .= '<div class="excel-file-section">';
    $table_html .= '<h3>Updated: ' . $current_date . '</h3>';
    $table_html .= '<div class="excel-table-wrapper">';
    $table_html .= '<table class="excel-data-table">';
    
    if (!empty($excel_data)) {
        // Get Excel headers (first row)
        $excel_headers = isset($excel_data[0]) ? $excel_data[0] : array();
        
        // Match Excel headers with table headers (avoid reusing the same Excel column for duplicate headers like Ref)
        $header_mapping = array();
        $used_excel_indexes = array();
        foreach ($format_columns as $table_index => $table_header) {
            foreach ($excel_headers as $excel_index => $excel_header) {
                if (in_array($excel_index, $used_excel_indexes, true)) { continue; }
                $excel_header_lower = strtolower(trim($excel_header));
                $table_header_lower = strtolower(trim($table_header));
                
                if ($excel_header_lower === $table_header_lower ||
                    strpos($excel_header_lower, $table_header_lower) !== false ||
                    strpos($table_header_lower, $excel_header_lower) !== false) {
                    $header_mapping[$table_index] = $excel_index;
                    $used_excel_indexes[] = $excel_index;
                    break;
                }
            }
        }
        
        // Display table headers
        $table_html .= '<thead><tr>';
        foreach ($format_columns as $header) {
            $table_html .= '<th>' . esc_html($header) . '</th>';
        }
        $table_html .= '</tr></thead><tbody>';
        
        // Display data rows (skip first row if it's headers)
        $start_row = 0;
        if (!empty($excel_headers)) {
            $first_row_lower = array_map(function($cell) { return strtolower(trim($cell)); }, $excel_headers);
            $format_headers_lower = array_map(function($header) { return strtolower(trim($header)); }, $format_columns);
            
            foreach ($format_headers_lower as $format_header) {
                foreach ($first_row_lower as $cell) {
                    if ($cell === $format_header || strpos($cell, $format_header) !== false || strpos($format_header, $cell) !== false) {
                        $start_row = 1;
                        break 2;
                    }
                }
            }
        }
        
        for ($i = $start_row; $i < count($excel_data); $i++) {
            // Skip rows that are empty for all mapped columns except first (No)
            $row_values = array();
            foreach ($format_columns as $table_index => $table_header) {
                $mapped_index = isset($header_mapping[$table_index]) ? $header_mapping[$table_index] : null;
                $row_values[$table_index] = ($mapped_index !== null && isset($excel_data[$i][$mapped_index])) ? trim((string)$excel_data[$i][$mapped_index]) : '';
            }
            $non_number_empty = true;
            foreach ($row_values as $idx => $val) {
                if ($idx === 0) { continue; }
                if ($val !== '') { $non_number_empty = false; break; }
            }
            if ($non_number_empty && $row_values[0] !== '') {
                continue;
            }

            $table_html .= '<tr>';
            foreach ($format_columns as $table_index => $table_header) {
                $cell_value = '';
                if (isset($header_mapping[$table_index]) && isset($excel_data[$i][$header_mapping[$table_index]])) {
                    $cell_value = $excel_data[$i][$header_mapping[$table_index]];
                }
                
                // Check if cell contains HTML (hyperlink)
                if (is_string($cell_value) && strpos($cell_value, '<a href=') !== false) {
                    $table_html .= '<td>' . $cell_value . '</td>';
                } else {
                    $table_html .= '<td>' . esc_html($cell_value) . '</td>';
                }
            }
            $table_html .= '</tr>';
        }
        $table_html .= '</tbody>';
    } else {
        $table_html .= '<tbody><tr><td colspan="' . count($format_columns) . '">No data available</td></tr></tbody>';
    }
    
    $table_html .= '</table></div></div></div>';
    
    // Add CSS styles
    $table_html .= '<style>
    .excel-data-display { margin: 20px 0; }
    .excel-file-section { margin-bottom: 30px; }
    .excel-file-section h3 { color: #333; margin-bottom: 15px; padding-bottom: 5px; text-align: right; font-size: 14px; }
    .excel-table-wrapper { overflow-x: auto; border: 1px solid #ddd; border-radius: 4px; overflow-y: auto; max-height: 70vh; }
    .excel-data-table { width: 100%; border-collapse: collapse; text-align: center; font-family: "Meiryo UI", "Yu Gothic", "Hiragino Sans", sans-serif; font-size: 14px; }
    .excel-data-table thead { position: sticky; top: 0; z-index: 10; }
    .excel-data-table th { background: #44230f; color: white; padding: 12px 8px; text-align: center; font-weight: bold; border: none; white-space: nowrap; position: sticky; top: 0; z-index: 10; }
    .excel-data-table td { padding: 10px 8px; border-bottom: 1px solid #eee; border-right: none; vertical-align: top; }
    .excel-data-table tbody tr:nth-child(even) { background: #f9f9f9; }
    .excel-data-table tbody tr:hover { background: #f0f0f0; }
    @media (max-width: 768px) { 
        .excel-data-table { font-size: 12px; } 
        .excel-data-table th, .excel-data-table td { padding: 8px 4px; }
        .excel-table-wrapper { max-height: 60vh; }
    }
    /* Enhanced sticky header for better browser support */
    .excel-data-table thead th {
        position: -webkit-sticky;
        position: sticky;
        top: 0;
        z-index: 10;
        background: #44230f !important;
    }
    </style>';
    
    // Update the page content (replace previous content with new data)
    $updated_content = $page_content . "\n\n" . $table_html;
    $result = wp_update_post(array(
        'ID' => $target_page,
        'post_content' => $updated_content
    ));
    
    if ($result) {
        wp_send_json_success('Data saved successfully and previous Excel data removed');
    } else {
        wp_send_json_error('Failed to save data');
    }
}

/**
 * Remove previous Excel data content from page
 */
function remove_previous_excel_data($content) {
    // Remove Excel data display sections
    $patterns = array(
        '/<div class="excel-data-display">.*?<\/div>\s*<\/div>\s*<\/div>/s',
        '/<style>\s*\.excel-data-display.*?<\/style>/s'
    );
    
    foreach ($patterns as $pattern) {
        $content = preg_replace($pattern, '', $content);
    }
    
    // Clean up any extra whitespace
    $content = preg_replace('/\n\s*\n\s*\n/', "\n\n", $content);
    $content = trim($content);
    
    return $content;
}
add_action('wp_ajax_save_excel_data', 'save_excel_data_ajax');
add_action('wp_ajax_nopriv_save_excel_data', 'save_excel_data_ajax');

/**
 * Theme scripts and style
 */
function iconic_scripts() {
	global $dp_options;
	if ( ! $dp_options ) $dp_options = get_design_plus_option();

	// usces_cart.cssはwelcartから自動で読み込まれます
	// get_stylesheet_directory_uri() . '/usces_cart.css' のため子テーマ時はコピーや@import等が必要

	// slick読み込みフラグ
	$slick_load = false;

	if ( is_front_page() ) {
		$slick_load = true;
		wp_enqueue_script( 'iconic-front-page', get_template_directory_uri() . '/js/front-page.js', array( 'jquery' ), version_num(), true );
	}

	// 共通
	wp_enqueue_style( 'iconic-style', get_stylesheet_uri(), array(), version_num() );
	wp_enqueue_script( 'iconic-script', get_template_directory_uri() . '/js/functions.js', array( 'jquery' ), version_num(), true );

	// slick
	if ( $slick_load ) {
		wp_enqueue_script( 'iconic-slick', get_template_directory_uri() . '/js/slick.min.js', array( 'jquery' ), version_num(), true );
		wp_enqueue_style( 'iconic-slick', get_template_directory_uri() . '/css/slick.min.css' );

		// ページビルダーのslick.js,slick.cssを読み込まないように
		add_filter( 'page_builder_slick_enqueue_script', '__return_false' );
		add_filter( 'page_builder_slick_enqueue_style', '__return_false' );
	}

	// フッターバー
	if ( is_mobile() && 'type3' !== $dp_options['footer_bar_display'] ) {
		wp_enqueue_style( 'iconic-footer-bar', get_template_directory_uri() . '/css/footer-bar.css', false, version_num() );
		wp_enqueue_script( 'iconic-footer-bar', get_template_directory_uri() . '/js/footer-bar.js', array( 'jquery' ), version_num(), true );
	}

	// ヘッダースクロール
	if ( 'type2' == $dp_options['header_fix'] || 'type2' == $dp_options['mobile_header_fix'] ) {
		wp_enqueue_script( 'iconic-header-fix', get_template_directory_uri() . '/js/header-fix.js', array( 'jquery' ), version_num(), true );
	}

	// comment
	if ( is_single() && comments_open() ) {
		wp_enqueue_script( 'comment-reply' );
		wp_enqueue_script( 'iconic-comment', get_template_directory_uri() . '/js/comment.js', array(), version_num() );
	}

	// アドミンバーのインラインスタイルを出力しない
	remove_action( 'wp_head', '_admin_bar_bump_cb' );
}
add_action( 'wp_enqueue_scripts', 'iconic_scripts' );

function iconic_admin_scripts() {
	// 管理画面共通
	wp_enqueue_style( 'tcd_admin_css', get_template_directory_uri() . '/admin/css/tcd_admin.css', array(), version_num() );
	wp_enqueue_script( 'tcd_script', get_template_directory_uri() . '/admin/js/tcd_script.js', array(), version_num() );
	wp_localize_script( 'tcd_script', 'TCD_MESSAGES', array(
		'ajaxSubmitSuccess' => __( 'Settings Saved Successfully', 'tcd-w' ),
		'ajaxSubmitError' => __( 'Can not save data. Please try again.', 'tcd-w' )
	) );

	// 画像アップロードで使用
	wp_enqueue_script( 'cf-media-field', get_template_directory_uri() . '/admin/js/cf-media-field.js', array( 'media-upload' ), version_num() );
	wp_localize_script( 'cf-media-field', 'cfmf_text', array(
		'image_title' => __( 'Please Select Image', 'tcd-w' ),
		'image_button' => __( 'Use this Image', 'tcd-w' ),
		'video_title' => __( 'Please Select Video', 'tcd-w' ),
		'video_button' => __( 'Use this Video', 'tcd-w' )
	) );

	// メディアアップローダーAPIを利用するための処理 Welcart商品ページは除外
    if ( ! isset( $_GET['page'] ) || ( $_GET['page'] != 'usces_itemedit' && $_GET['page'] != 'usces_itemnew' ) ) {
        wp_enqueue_media();
    }
    
	// ウィジェットで使用
	wp_enqueue_script( 'iconic-widget-script', get_template_directory_uri() . '/admin/js/widget.js', array( 'jquery' ), version_num() );

	// テーマオプションのタブで使用
	wp_enqueue_script( 'jquery.cookieTab', get_template_directory_uri() . '/admin/js/jquery.cookieTab.js', array(), version_num() );

	// テーマオプションのAJAX保存で使用
	wp_enqueue_script( 'jquery-form' );

	// フッターバー
	wp_enqueue_style( 'iconic-admin-footer-bar', get_template_directory_uri() . '/admin/css/footer-bar.css', array(), version_num() );
	wp_enqueue_script( 'iconic-admin-footer-bar', get_template_directory_uri() . '/admin/js/footer-bar.js', array(), version_num() );

	// WPカラーピッカー
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_script( 'wp-color-picker' );
}
add_action( 'admin_enqueue_scripts', 'iconic_admin_scripts' );

// Editor style
function iconic_add_editor_styles() {
	add_editor_style( 'admin/css/editor-style-02.css' );
}
add_action( 'admin_init', 'iconic_add_editor_styles' );

// 各サムネイル画像生成時の品質を82→90に
function iconic_wp_editor_set_quality( $quality, $mime_type ) {
	return 90;
}
add_filter( 'wp_editor_set_quality', 'iconic_wp_editor_set_quality', 10, 2 );

// Widget area
function iconic_widgets_init() {
	// Common side widget
	register_sidebar( array(
		'before_widget' => '<div class="p-widget p-widget-sidebar %2$s" id="%1$s">' . "\n",
		'after_widget' => "</div>\n",
		'before_title' => '<h2 class="p-widget__title">',
		'after_title' => '</h2>' . "\n",
		'name' => __( 'Common side widget', 'tcd-w' ),
        'description' => __('Widgets set in this widget area are displayed as "basic widget" in the sidebar of all pages. If there are individual settings, the widget will be displayed.', 'tcd-w'),
		'id' => 'common_side_widget'
	) );

	// Post side widget
	register_sidebar( array(
		'before_widget' => '<div class="p-widget p-widget-sidebar %2$s" id="%1$s">' . "\n",
		'after_widget' => "</div>\n",
		'before_title' => '<h2 class="p-widget__title">',
		'after_title' => '</h2>' . "\n",
		'name' => __( 'Post side widget', 'tcd-w' ),
		'id' => 'post_side_widget'
	) );

	// News side widget
	register_sidebar( array(
		'before_widget' => '<div class="p-widget p-widget-sidebar %2$s" id="%1$s">' . "\n",
		'after_widget' => "</div>\n",
		'before_title' => '<h2 class="p-widget__title">',
		'after_title' => '</h2>' . "\n",
		'name' => __( 'News side widget', 'tcd-w' ),
		'id' => 'news_side_widget'
	) );

	// Page side widget
	register_sidebar( array(
		'before_widget' => '<div class="p-widget p-widget-sidebar %2$s" id="%1$s">' . "\n",
		'after_widget' => "</div>\n",
		'before_title' => '<h2 class="p-widget__title">',
		'after_title' => '</h2>' . "\n",
		'name' => __( 'Page side widget', 'tcd-w' ),
		'id' => 'page_side_widget'
	) );

	// Welcart side widget
	register_sidebar( array(
		'before_widget' => '<div class="p-widget p-widget-sidebar %2$s" id="%1$s">' . "\n",
		'after_widget' => "</div>\n",
		'before_title' => '<h2 class="p-widget__title">',
		'after_title' => '</h2>' . "\n",
		'name' => __( 'Welcart side widget', 'tcd-w' ),
		'id' => 'welcart_side_widget'
	) );

	// Footer
	register_sidebar( array(
		'before_widget' => '<div class="p-widget p-widget-footer %2$s" id="%1$s">' . "\n",
		'after_widget' => "</div>\n",
		'before_title' => '<h2 class="p-widget__title">',
		'after_title' => '</h2>' . "\n",
		'name' => __( 'Footer widget', 'tcd-w' ),
		'id' => 'footer_widget'
	) );

	// Post side widget (mobile)
	register_sidebar( array(
		'before_widget' => '<div class="p-widget p-widget-sidebar %2$s" id="%1$s">' . "\n",
		'after_widget' => "</div>\n",
		'before_title' => '<h2 class="p-widget__title">',
		'after_title' => '</h2>' . "\n",
		'name' => __( 'Post side widget (mobile)', 'tcd-w' ),
		'id' => 'post_side_widget_mobile'
	) );

	// News side widget (mobile)
	register_sidebar( array(
		'before_widget' => '<div class="p-widget p-widget-sidebar %2$s" id="%1$s">' . "\n",
		'after_widget' => "</div>\n",
		'before_title' => '<h2 class="p-widget__title">',
		'after_title' => '</h2>' . "\n",
		'name' => __( 'News side widget (mobile)', 'tcd-w' ),
		'id' => 'news_side_widget_mobile'
	) );

	// Page side widget (mobile)
	register_sidebar( array(
		'before_widget' => '<div class="p-widget p-widget-sidebar %2$s" id="%1$s">' . "\n",
		'after_widget' => "</div>\n",
		'before_title' => '<h2 class="p-widget__title">',
		'after_title' => '</h2>' . "\n",
		'name' => __( 'Page side widget (mobile)', 'tcd-w' ),
		'id' => 'page_side_widget_mobile'
	) );

	// Welcart side widget (mobile)
	register_sidebar( array(
		'before_widget' => '<div class="p-widget p-widget-sidebar %2$s" id="%1$s">' . "\n",
		'after_widget' => "</div>\n",
		'before_title' => '<h2 class="p-widget__title">',
		'after_title' => '</h2>' . "\n",
		'name' => __( 'Welcart side widget (mobile)', 'tcd-w' ),
		'id' => 'welcart_side_widget_mobile'
	) );

	// Footer (mobile)
	register_sidebar( array(
		'before_widget' => '<div class="p-widget p-widget-footer %2$s" id="%1$s">' . "\n",
		'after_widget' => "</div>\n",
		'before_title' => '<h2 class="p-widget__title">',
		'after_title' => '</h2>' . "\n",
		'name' => __( 'Footer widget (mobile)', 'tcd-w' ),
		'id' => 'footer_widget_mobile'
	) );
}
add_action( 'widgets_init', 'iconic_widgets_init' );

/**
 * get active sidebar
 */
function get_active_sidebar() {
	global $post, $dp_options;
	if ( ! $dp_options ) $dp_options = get_design_plus_option();

	$sidebars = array();

	if ( is_front_page() || is_home() ) {
		return false;

	} elseif ( is_welcart_archive() || is_welcart_single() || is_welcart_search_page() ) {
		if ( is_mobile() ) {
			$sidebars[] = 'welcart_side_widget_mobile';
		} else {
			$sidebars[] = 'welcart_side_widget';
		}

	} elseif ( is_welcart_page() ) {
		return false;

	} elseif ( ( is_post_type_archive( $dp_options['news_slug'] ) || is_singular( $dp_options['news_slug'] ) ) ) {
		if ( is_mobile() ) {
			$sidebars[] = 'news_side_widget_mobile';
		} else {
			$sidebars[] = 'news_side_widget';
		}

	} elseif ( is_archive() ) {
		return false;

	} elseif ( is_page() ) {
		if ( 'show' == $post->display_side_content ) {
			if ( is_mobile() ) {
				$sidebars[] = 'page_side_widget_mobile';
			} else {
				$sidebars[] = 'page_side_widget';
			}
		}

	} elseif ( is_singular() ) {
		if ( is_mobile() ) {
			$sidebars[] = 'post_side_widget_mobile';
		} else {
			$sidebars[] = 'post_side_widget';
		}
	}

	if ( ! empty( $sidebars ) ) {
		$sidebars[] = 'common_side_widget';

		foreach( $sidebars as $sidebar ) {
			if ( is_active_sidebar( $sidebar ) ) {
				return $sidebar;
			}
		}
	}

	return false;
}

/**
 * body class
 */
function iconic_body_classes( $classes ) {
	global $dp_options;
	if ( ! $dp_options ) $dp_options = get_design_plus_option();

	if ( is_welcart_single() ) {
		$classes[] = 'single-item';
	}

	if ( get_active_sidebar() ) {
		if ( is_welcart_archive() || is_welcart_single() || is_welcart_page() ) {
			$classes[] = 'l-sidebar--' . $dp_options['sidebar_welcart'];
		} else {
			$classes[] = 'l-sidebar--' . $dp_options['sidebar'];
		}
	}

	if ( $dp_options['header_fix'] == 'type2' && !wp_is_mobile() ) {
		$classes[] = 'l-header__fix';
	}

	if ( $dp_options['mobile_header_fix'] == 'type2' && wp_is_mobile() ) {
		$classes[] = 'l-header__fix l-header__fix--mobile';
	}

	return array_unique( $classes );
}
add_filter( 'body_class', 'iconic_body_classes' );

/**
 * Excerpt
 */
function custom_excerpt_length( $length = null ) {
	return 64;
}
add_filter( 'excerpt_length', 'custom_excerpt_length', 999 );

function custom_excerpt_more( $more = null ) {
	return '...';
}
add_filter( 'excerpt_more', 'custom_excerpt_more' );

/**
 * Remove wpautop from the excerpt
 */
remove_filter( 'the_excerpt', 'wpautop' );

/**
 * Customize archive title
 */
function iconic_archive_title( $title ) {
	global $author, $post;
	if ( is_author() ) {
		$title = get_the_author_meta( 'display_name', $author );
	} elseif ( is_category() || is_tag() ) {
		$title = single_term_title( '', false );
	} elseif ( is_day() ) {
		$title = get_the_time( __( 'F jS, Y', 'tcd-w' ), $post );
	} elseif ( is_month() ) {
		$title = get_the_time( __( 'F, Y', 'tcd-w' ), $post );
	} elseif ( is_year() ) {
		$title = get_the_time( __( 'Y', 'tcd-w' ), $post );
	} elseif ( is_search() ) {
		$title = __( 'Search result', 'tcd-w' );
	}
	return $title;
}
add_filter( 'get_the_archive_title', 'iconic_archive_title', 10 );

/**
 * ビジュアルエディタに表(テーブル)の機能を追加
 */
function mce_external_plugins_table( $plugins ) {
	$plugins['table'] = 'https://cdnjs.cloudflare.com/ajax/libs/tinymce/4.7.4/plugins/table/plugin.min.js';
	return $plugins;
}
add_filter( 'mce_external_plugins', 'mce_external_plugins_table' );

/**
 * tinymceのtableボタンにclass属性プルダウンメニューを追加
 */
function mce_buttons_table( $buttons ) {
	$buttons[] = 'table';
	return $buttons;
}
add_filter( 'mce_buttons', 'mce_buttons_table' );

function table_classes_tinymce( $settings ) {
	$styles = array(
		array( 'title' => __( 'Default style', 'tcd-w' ), 'value' => '' ),
		array( 'title' => __( 'No border', 'tcd-w' ), 'value' => 'table_no_border' ),
		array( 'title' => __( 'Display only horizontal border', 'tcd-w' ), 'value' => 'table_border_horizontal' )
	);
	$settings['table_class_list'] = json_encode( $styles );
	return $settings;
}
add_filter( 'tiny_mce_before_init', 'table_classes_tinymce' );

/**
 * ビジュアルエディタにページ分割ボタンを追加
 */
function add_nextpage_buttons( $buttons ) {
	$buttons[] = 'wp_page';
	return $buttons;
}
add_filter( 'mce_buttons', 'add_nextpage_buttons' );

/**
 * Translate Hex to RGB
 */
function hex2rgb( $hex ) {
	$hex = str_replace( '#', '', $hex );

	if ( strlen( $hex ) == 3 ) {
		$r = hexdec( substr( $hex, 0, 1 ) . substr( $hex, 0, 1 ) );
		$g = hexdec( substr( $hex, 1, 1 ) . substr( $hex, 1, 1 ) );
		$b = hexdec( substr( $hex, 2, 1 ) . substr( $hex, 2, 1 ) );
	} else {
		$r = hexdec( substr( $hex, 0, 2 ) );
		$g = hexdec( substr( $hex, 2, 2 ) );
		$b = hexdec( substr( $hex, 4, 2 ) );
	}

	return array( $r, $g, $b );
}

/**
 * ユーザーエージェントを判定するための関数
 */
function is_mobile() {
	static $is_mobile = null;

	if ( $is_mobile !== null ) {
		return $is_mobile;
	}

	// タブレットも含める場合は wp_is_mobile()
	$ua = array(
		'iPhone', // iPhone
		'iPod', // iPod touch
		'Android.*Mobile', // 1.5+ Android *** Only mobile
		'Windows.*Phone', // *** Windows Phone
		'dream', // Pre 1.5 Android
		'CUPCAKE', // 1.5+ Android
		'BlackBerry', // BlackBerry
		'BB10', // BlackBerry10
		'webOS', // Palm Pre Experimental
		'incognito', // Other iPhone browser
		'webmate' // Other iPhone browser
	);

	if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
		$is_mobile = false;
	} elseif ( preg_match( '/' . implode( '|', $ua ) . '/i', $_SERVER['HTTP_USER_AGENT'] ) ) {
		$is_mobile = true;
	} else {
		$is_mobile = false;
	}

	return $is_mobile;
}

/**
 * レスポンシブOFF機能を判定するための関数
 */
function is_no_responsive() {
	return false;
}

/**
 * スクリプトのバージョン管理
 */
function version_num() {
	static $theme_version = null;

	if ( $theme_version !== null ) {
		return $theme_version;
	}

	if ( function_exists( 'wp_get_theme' ) ) {
		$theme_data = wp_get_theme();
	} else {
		$theme_data = get_theme_data( TEMPLATEPATH . '/style.css' );
	}

	if ( isset( $theme_data['Version'] ) ) {
		$theme_version = $theme_data['Version'];
	} else {
		$theme_version = '';
	}

	return $theme_version;
}


/**
 * カスタムコメント
 */
function custom_comments( $comment, $args, $depth ) {
	$GLOBALS['comment'] = $comment;
	global $commentcount;
	if ( ! $commentcount ) {
		$commentcount = 0;
	}
?>
<li id="comment-<?php comment_ID(); ?>" class="c-comment__list-item comment">
	<div class="c-comment__item-header u-clearfix">
		<div class="c-comment__item-meta u-clearfix">
<?php
	if ( function_exists( 'get_avatar' ) && get_option( 'show_avatars' ) ) {
		echo get_avatar( $comment, 35, '', false, array( 'class' => 'c-comment__item-avatar' ) );
	}
	if ( get_comment_author_url() ) {
		echo '<a id="commentauthor-' . get_comment_ID() . '" class="c-comment__item-author" rel="nofollow">' . get_comment_author() . '</a>' . "\n";
	} else {
		echo '<span id="commentauthor-' . get_comment_ID() . '" class="c-comment__item-author">' . get_comment_author() . '</span>' . "\n";
	}
?>
			<time class="c-comment__item-date" datetime="<?php comment_time( 'c' ); ?>"><?php comment_time( __( 'F jS, Y', 'tcd-w' ) ); ?></time>
		</div>
		<ul class="c-comment__item-act">
<?php
	if ( 1 == get_option( 'thread_comments' ) ) :
?>
			<li><?php comment_reply_link( array_merge( $args, array( 'add_below' => 'comment-content', 'depth' => $depth, 'max_depth' => $args['max_depth'], 'reply_text' => __( 'REPLY', 'tcd-w' ) . '' ) ) ); ?></li>
<?php
	else :
?>
			<li><a href="javascript:void(0);" onclick="MGJS_CMT.reply('commentauthor-<?php comment_ID(); ?>', 'comment-<?php comment_ID(); ?>', 'js-comment__textarea');"><?php _e( 'REPLY', 'tcd-w' ); ?></a></li>
<?php
	endif;
?>
		<li><a href="javascript:void(0);" onclick="MGJS_CMT.quote('commentauthor-<?php comment_ID(); ?>', 'comment-<?php comment_ID(); ?>', 'comment-content-<?php comment_ID(); ?>', 'js-comment__textarea');"><?php _e( 'QUOTE', 'tcd-w' ); ?></a></li>
		<?php edit_comment_link( __( 'EDIT', 'tcd-w' ), '<li>', '</li>'); ?>
		</ul>
	</div>
	<div id="comment-content-<?php comment_ID(); ?>" class="c-comment__item-body">
<?php
	if ( 0 == $comment->comment_approved ) {
		echo '<span class="c-comment__item-note">' . __( 'Your comment is awaiting moderation.', 'tcd-w' ) . '</span>' . "\n";
	} else {
		comment_text();
	}
?>
	</div>
<?php
}

// News 表示件数
function pre_get_posts_news( $wp_query ) {
	global $dp_options;
	if ( ! $dp_options ) $dp_options = get_design_plus_option();

	if ( ! is_admin() && $wp_query->is_main_query() && $wp_query->is_post_type_archive( $dp_options['news_slug'] ) && 0 < $dp_options['archive_news_num'] ) {
		$wp_query->set( 'posts_per_page', $dp_options['archive_news_num'] );
	}
}
add_filter( 'pre_get_posts', 'pre_get_posts_news' );

// Theme options
get_template_part( 'admin/theme-options' );
get_template_part( 'admin/theme-options-tools' );

// Contents Builder
get_template_part( 'admin/contents-builder' );

// Add custom columns
get_template_part( 'functions/admin_column' );

// Category custom fields
get_template_part( 'functions/category' );

// Custom CSS
get_template_part( 'functions/custom_css' );

// Add quicktags to the visual editor
get_template_part( 'functions/custom_editor' );

// hook wp_head
get_template_part( 'functions/head' );

// Mega menu
get_template_part( 'functions/megamenu' );

// OGP
get_template_part( 'functions/ogp' );

// Recommend post
get_template_part( 'functions/recommend' );

// Page builder
get_template_part( 'pagebuilder/pagebuilder' );

// Post custom fields
get_template_part( 'functions/post_cf' );

// Page custom fields
get_template_part( 'functions/page_cf' );
get_template_part( 'functions/page_cf2' );
// Password protected pages
get_template_part( 'functions/password_form' );

// Show custom fields in quick edit
get_template_part( 'functions/quick_edit' );

// Meta title and description
get_template_part( 'functions/seo' );

// Shortcode
get_template_part( 'functions/short_code' );

// Update notifier
get_template_part( 'functions/update_notifier' );

// Welcart
get_template_part( 'functions/welcart' );
get_template_part( 'functions/welcart_cf' );

// Widgets
get_template_part( 'widget/ad' );
get_template_part( 'widget/archive_list' );
get_template_part( 'widget/category_list' );
get_template_part( 'widget/google_search' );
get_template_part( 'widget/item_category' );
get_template_part( 'widget/site_info' );
get_template_part( 'widget/styled_post_list_tab' );

// Card link
get_template_part( 'functions/card-link' );


// ウィジェットブロックエディターを無効化 --------------------------------------------------------------------------------
function exclude_theme_support() {
    remove_theme_support( 'widgets-block-editor' );
}
add_action( 'after_setup_theme', 'exclude_theme_support' );


// 月別アーカイブから商品記事のみ公開の月を除去
add_filter('getarchives_where', 'welcart_getarchives_where');
function welcart_getarchives_where( $r ){
	$where = "WHERE post_type = 'post' AND post_status = 'publish' AND post_mime_type <> 'item' ";
	return $where;
}

// 指定色から淡い色を作る --------------------------------------------------------------------------------
function lightness( $hexCode, $adjustPercent ) {
    $hexCode = ltrim( $hexCode, '#' );
    if ( strlen( $hexCode ) == 3 ) {
        $hexCode = $hexCode[0] . $hexCode[0] . $hexCode[1] . $hexCode[1] . $hexCode[2] . $hexCode[2];
    }
    $hexCode = array_map( 'hexdec', str_split( $hexCode, 2 ) );
    foreach ( $hexCode as & $color ) {
        $adjustableLimit = $adjustPercent < 0 ? $color : 255 - $color;
        $adjustAmount = ceil( $adjustableLimit * $adjustPercent );
        $color = str_pad( dechex( $color + $adjustAmount ), 2, '0', STR_PAD_LEFT );
    }
    return '#' . implode( $hexCode );
}

// Email template functions
function get_email_template($template_name, $variables = array()) {
    $option_name = 'email_manager_' . $template_name;
    $template = get_option($option_name, '');
    
    // Debug: Log template retrieval
    error_log('Looking for template: ' . $option_name);
    error_log('Template found: ' . (!empty($template) ? 'Yes' : 'No'));
    
    if (empty($template)) {
        error_log('Template is empty for: ' . $option_name);
        return false;
    }
    
    // Handle conditional content based on payment method
    $payment_method = isset($variables['payment_method']) ? $variables['payment_method'] : '';
    error_log('Payment method: ' . $payment_method);
    
    // Replace conditional blocks
    $template = preg_replace_callback('/\{if_payment_method:([^}]+)\}(.*?)\{\/if_payment_method\}/s', function($matches) use ($payment_method) {
        $required_method = trim($matches[1]);
        $content = $matches[2];
        
        error_log('Checking payment method: ' . $required_method . ' vs ' . $payment_method);
        
        if ($payment_method === $required_method) {
            return $content;
        }
        return '';
    }, $template);
    
    // Replace variables in template
    foreach ($variables as $key => $value) {
        $template = str_replace('{' . $key . '}', $value, $template);
        error_log('Replacing {' . $key . '} with: ' . $value);
    }
    
    error_log('Final template length: ' . strlen($template));
    return $template;
}

function send_custom_email($to, $subject, $template_name, $variables = array()) {
    error_log('send_custom_email called with template: ' . $template_name);
    error_log('To: ' . $to);
    error_log('Subject: ' . $subject);
    
    $message = get_email_template($template_name, $variables);
    
    if (!$message) {
        error_log('Failed to get email template: ' . $template_name);
        return false;
    }
    
    error_log('Email template retrieved successfully');
    error_log('Message length: ' . strlen($message));
    
    $headers = array('Content-Type: text/plain; charset=UTF-8');
    
    $result = wp_mail($to, $subject, $message, $headers);
    error_log('wp_mail result: ' . ($result ? 'Success' : 'Failed'));
    
    return $result;
}

// Handle application form submission
add_action('wp_ajax_submit_application', 'handle_application_submission');
add_action('wp_ajax_nopriv_submit_application', 'handle_application_submission');

// Function to ensure email templates exist with proper payment method logic
function ensure_email_templates_exist() {
    // Check if English template exists
    if (!get_option('email_manager_application_submission_en')) {
        $default_en_template = 'Dear {full_name}

Thank you for applying for the Compliance Source (C Source) service.

To activate your account, please follow the instructions below to complete the payment process.

{if_payment_method:credit_card}
＜For credit card payments＞
Please make your payment via this link.
https://buy.stripe.com/fZueVddwU54a8CVbEz5gd3I
{/if_payment_method}

{if_payment_method:paypal}
＜For PayPal payments＞
Please make your payment via this link.
https://www.paypal.com/ncp/payment/MNRME3WCL33KW
{/if_payment_method}

{if_payment_method:bank_transfer}
＜For bank transfer payments＞
Please make payment to the following account.
All fees associated with the payment will be your responsibility.
-----------------------------------------------------------------------------
Wire To: The Shoko Chukin Bank,Ltd. HACHIOJI OFFICE
（SWIFT code : SKCKJPJT) (Bank : 2004) (Branch : 132)
Account Number: 1106171
Name of Account: SAKIYOMI CO., LTD
-----------------------------------------------------------------------------{/if_payment_method}

Once payment is confirmed, we will proceed with account activation.
This process typically takes 1–2 business days.
Once activated, you will receive an automatic notification, after which you will be able to log in.

Please let us know if you have any questions or concerns.

======================================
AgencyNavi
agencynavi@sakiyomi.co.jp
https://www.agencynavi.com/';
        
        update_option('email_manager_application_submission_en', $default_en_template);
        error_log('Created default English email template');
    }
    
    // Check if Japanese template exists
    if (!get_option('email_manager_application_submission_jp')) {
        $default_jp_template = '{full_name} 様

Compliance Source(C Source)サービスの会員登録のお申込ありがとうございます。

アカウントの有効化のために、以下の案内にしたがって、お支払い手続きをお願い致します。

{if_payment_method:credit_card}
＜クレジットカード払いの方へ＞
こちらのリンクからお支払いをお願い致します。
https://buy.stripe.com/5kQ14n9gE9kqf1j3835gd3J
{/if_payment_method}

{if_payment_method:paypal}
＜Paypal支払の方へ＞
こちらのリンクからお支払いをお願い致します。
https://www.paypal.com/ncp/payment/MNRME3WCL33KW
{/if_payment_method}

{if_payment_method:bank_transfer}
＜銀行振込の場合＞
下記口座にお振込みください。
お振込み手数料はご負担ください。
-----------------------------------------------------------------------------
金融機関名：三菱UFJ銀行 (code:0005)
支店：福生支店　(code:316)
口座：普通 0404005
名義：カ）サキヨミ
-----------------------------------------------------------------------------
{/if_payment_method}

お支払いを確認後、アカウントの有効化処理を行います。
通常、この処理には1～2営業日が必要です。
有効化されると、あなたへ自動通知が送られますので、その後、ログインが可能になります。

不明点等がございましたらお知らせください。

======================================
AgencyNavi
agencynavi@sakiyomi.co.jp
https://www.agencynavi.com/';
        
        update_option('email_manager_application_submission_jp', $default_jp_template);
        error_log('Created default Japanese email template');
    }
    
    // Check if account activation templates exist
    if (!get_option('email_manager_account_activation_jp')) {
        $default_activation_jp = '{full_name} 様

Compliance Source(C Source)サービスのアカウントの有効化を行いました。

以降、ウェブサイトにログインしてコンテンツの確認が可能です。
ウェブサイト上のログインボタンよりログインしてコンテンツをお楽しみください。

Website: https://www.agencynavi.com/

不明点等がございましたらお知らせください。

======================================
AgencyNavi
agencynavi@sakiyomi.co.jp
https://www.agencynavi.com/';
        
        update_option('email_manager_account_activation_jp', $default_activation_jp);
        error_log('Created default Japanese account activation template');
    }
    
    if (!get_option('email_manager_account_activation_en')) {
        $default_activation_en = 'Dear {full_name}

Your Compliance Source (C Source) service account has been activated.

You can now log in to the website and view the content.
Please log in using the login button on the website to enjoy the content.

Website: https://www.agencynavi.com/

Please let us know if you have any questions.

======================================
AgencyNavi
agencynavi@sakiyomi.co.jp
https://www.agencynavi.com/';
        
        update_option('email_manager_account_activation_en', $default_activation_en);
        error_log('Created default English account activation template');
    }
}

// Run this function on init to ensure templates exist
add_action('init', 'ensure_email_templates_exist');

function handle_application_submission() {
    // Add debugging
    error_log('Application submission started');
    
    // Verify nonce
    if (!isset($_POST['application_nonce']) || !wp_verify_nonce($_POST['application_nonce'], 'application_form')) {
        wp_die('Security check failed.');
    }
    
    // Verify reCAPTCHA
    $recaptcha_response = isset($_POST['g-recaptcha-response']) ? $_POST['g-recaptcha-response'] : '';
    $recaptcha_fallback = isset($_POST['recaptcha_fallback']) ? $_POST['recaptcha_fallback'] : false;
    
    // If reCAPTCHA is not working (fallback mode), skip verification
    if ($recaptcha_fallback === 'true') {
        error_log('reCAPTCHA fallback mode - skipping verification');
    } else if (empty($recaptcha_response)) {
        echo 'reCAPTCHA verification failed. Please try again.';
        wp_die();
    }
    
    // Verify reCAPTCHA with Google (only if not in fallback mode)
    if ($recaptcha_fallback !== 'true' && !empty($recaptcha_response)) {
        $recaptcha_secret = '6LdRE6wrAAAAADjxpg8b5AhFQFZOtVexKQ8-vjA6'; // Replace with your secret key
        $recaptcha_verify_url = 'https://www.google.com/recaptcha/api/siteverify';
        $recaptcha_data = array(
            'secret' => $recaptcha_secret,
            'response' => $recaptcha_response,
            'remoteip' => $_SERVER['REMOTE_ADDR']
        );
        
        $recaptcha_options = array(
            'http' => array(
                'header' => "Content-type: application/x-www-form-urlencoded\r\n",
                'method' => 'POST',
                'content' => http_build_query($recaptcha_data)
            )
        );
        
        $recaptcha_context = stream_context_create($recaptcha_options);
        $recaptcha_result = file_get_contents($recaptcha_verify_url, false, $recaptcha_context);
        $recaptcha_result_data = json_decode($recaptcha_result, true);
        
        if (!$recaptcha_result_data['success']) {
            echo 'reCAPTCHA verification failed. Please try again.';
            wp_die();
        }
    }

    // Get current logged-in user (if logged in)
    $current_user = wp_get_current_user();
    $is_logged_in = is_user_logged_in();
    
    // Get form data
    $organization_name = sanitize_text_field($_POST['organization_name']);
    $department = sanitize_text_field($_POST['department']);
    $full_name = sanitize_text_field($_POST['full_name']);
    $email = sanitize_email($_POST['email']);
    $username = sanitize_user($_POST['username']);
    $password = $_POST['password'];
    $payment_method = sanitize_text_field($_POST['payment_method']);
    $billing_address = sanitize_textarea_field($_POST['billing_address']);
    $lang = sanitize_text_field($_POST['lang']);

    // Validate required fields
    if (empty($organization_name) || empty($full_name) || empty($email) || empty($username) || empty($password) || empty($payment_method)) {
        echo $lang === 'jp' ? '必須項目を入力してください。' : 'Please fill in all required fields.';
        wp_die();
    }

    // If user is logged in, verify credentials
    if ($is_logged_in) {
        if ($username !== $current_user->user_login) {
            echo $lang === 'jp' ? 'ログインユーザー名が一致しません。' : 'Username does not match your login credentials.';
            wp_die();
        }

        if ($email !== $current_user->user_email) {
            echo $lang === 'jp' ? 'メールアドレスが一致しません。' : 'Email address does not match your login credentials.';
            wp_die();
        }

        // Verify password
        if (!wp_check_password($password, $current_user->user_pass, $current_user->ID)) {
            echo $lang === 'jp' ? 'パスワードが正しくありません。' : 'Password is incorrect.';
            wp_die();
        }

        // Check if user is a subscriber
        if (!in_array('subscriber', $current_user->roles)) {
            echo $lang === 'jp' ? '申込には購読者権限が必要です。' : 'You must be a subscriber to submit an application.';
            wp_die();
        }
    } else {
        // For non-logged-in users, attempt to send emails FIRST; only register on success
        $user_subject = $lang === 'jp' ? '【AgencyNavi】申込ありがとうございます' : '【AgencyNavi】Thank you for your application';
        $template_suffix = $lang === 'jp' ? 'application_submission_jp' : 'application_submission_en';
        $email_variables = array(
            'full_name' => $full_name,
            'organization_name' => $organization_name,
            'email' => $email,
            'username' => $username,
            'payment_method' => $payment_method
        );
        
        $user_email_sent = send_custom_email($email, $user_subject, $template_suffix, $email_variables);
        if (!$user_email_sent) {
            // Fallback user email
            if ($lang === 'jp') {
                $fallback_message = "{$full_name} 様\n\n";
                $fallback_message .= "Compliance Source(C Source)サービスの申込ありがとうございます。\n\n";
                $fallback_message .= "アカウントの有効化のために、以下の案内にしたがって、お支払い手続きをお願い致します。\n\n";
                if ($payment_method === 'credit_card') {
                    $fallback_message .= "＜クレジットカード払いの方へ＞\n";
                    $fallback_message .= "こちらのリンクからお支払いをお願い致します。\n";
                    $fallback_message .= "https://buy.stripe.com/5kQ14n9gE9kqf1j3835gd3J\n\n";
                } elseif ($payment_method === 'paypal') {
                    $fallback_message .= "＜Paypal支払の方へ＞\n";
                    $fallback_message .= "こちらのリンクからお支払いをお願い致します。\n";
                    $fallback_message .= "https://www.paypal.com/ncp/payment/MNRME3WCL33KW\n\n";
                } else {
                    $fallback_message .= "＜銀行振込の場合＞\n";
                    $fallback_message .= "下記口座にお振込みください。\n";
                    $fallback_message .= "お振込み手数料はご負担ください。\n";
                    $fallback_message .= "-----------------------------------------------------------------------------\n";
                    $fallback_message .= "金融機関名：三菱UFJ銀行 (code:0005)\n";
                    $fallback_message .= "支店：福生支店　(code:316)\n";
                    $fallback_message .= "口座：普通 0404005\n";
                    $fallback_message .= "名義：カ）サキヨミ\n";
                    $fallback_message .= "-----------------------------------------------------------------------------\n\n";
                }
            } else {
                $fallback_message = "Dear {$full_name}\n\n";
                $fallback_message .= "Thank you for applying for the Compliance Source (C Source) service.\n\n";
                $fallback_message .= "To activate your account, please follow the instructions below to complete the payment process.\n\n";
                if ($payment_method === 'credit_card') {
                    $fallback_message .= "＜For credit card payments＞\n";
                    $fallback_message .= "Please make your payment via this link.\n";
                    $fallback_message .= "https://buy.stripe.com/fZueVddwU54a8CVbEz5gd3I\n\n";
                } elseif ($payment_method === 'paypal') {
                    $fallback_message .= "＜For PayPal payments＞\n";
                    $fallback_message .= "Please make your payment via this link.\n";
                    $fallback_message .= "https://www.paypal.com/ncp/payment/MNRME3WCL33KW\n\n";
                } else {
                    $fallback_message .= "＜For bank transfer payments＞\n";
                    $fallback_message .= "Please make payment to the following account.\n";
                    $fallback_message .= "All fees associated with the payment will be your responsibility.\n";
                    $fallback_message .= "-----------------------------------------------------------------------------\n";
                    $fallback_message .= "Wire To: The Shoko Chukin Bank,Ltd. HACHIOJI OFFICE\n";
                    $fallback_message .= "（SWIFT code : SKCKJPJT) (Bank : 2004) (Branch : 132)\n";
                    $fallback_message .= "Account Number: 1106171\n";
                    $fallback_message .= "Name of Account: SAKIYOMI CO., LTD\n";
                    $fallback_message .= "-----------------------------------------------------------------------------\n\n";
                }
            }
            $user_headers = array('Content-Type: text/plain; charset=UTF-8');
            $user_email_sent = wp_mail($email, $user_subject, $fallback_message, $user_headers);
        }
        if (!$user_email_sent) {
            echo $lang === 'jp' ? 'ユーザーへのメール送信に失敗しました。' : 'Failed to send email to user.';
            wp_die();
        }
        
        // Store pending application and send admin approval link
        $token = wp_generate_password(20, false, false);
        $pending = an_get_pending_applications();
        $pending[$token] = array(
            'organization_name' => $organization_name,
            'department' => $department,
            'full_name' => $full_name,
            'email' => $email,
            'username' => $username,
            'password' => $password,
            'payment_method' => $payment_method,
            'billing_address' => $billing_address,
            'lang' => $lang,
            'created_at' => current_time('mysql')
        );
        an_save_pending_applications($pending);

        $sig = wp_hash($token);
        $approve_url = admin_url('admin-ajax.php?action=approve_application&token=' . $token . '&sig=' . $sig);

        $admin_email = array('alert@sakiyomi.co.jp','goldentime0719@gmail.com');
        $admin_subject = '【AgencyNavi】新しい申込（承認が必要）';
        $admin_message = "新しい申込がありました。以下のリンクから承認してください。\n\n";
        $admin_message .= "承認リンク: {$approve_url}\n\n";
        $admin_message .= "申請者: {$full_name}\n";
        $admin_message .= "組織名: {$organization_name}\n";
        $admin_message .= "所属・部署: {$department}\n";
        $admin_message .= "メールアドレス: {$email}\n";
        $admin_message .= "ユーザー名: {$username}\n";
        $admin_message .= "支払方法: {$payment_method}\n";
        if ($payment_method === 'bank_transfer') {
            $admin_message .= "請求先住所: {$billing_address}\n";
        }
        $admin_message .= "申請日時: " . current_time('Y-m-d H:i:s') . "\n\n";
        $admin_message .= "======================================\n";
        $admin_message .= "AgencyNavi\n";
        $admin_message .= "agencynavi@sakiyomi.co.jp\n";
        $admin_message .= "https://www.agencynavi.com/\n";
        $admin_headers = ['Content-Type: text/plain; charset=UTF-8'];
        $admin_email_sent = wp_mail($admin_email, $admin_subject, $admin_message, $admin_headers);
        
        if (!$admin_email_sent) {
            // Cleanup pending record if admin mail fails
            $pending = an_get_pending_applications();
            unset($pending[$token]);
            an_save_pending_applications($pending);
            echo $lang === 'jp' ? '管理者へのメール送信に失敗しました。' : 'Failed to send email to admin.';
            wp_die();
        }

        // Inform applicant of pending approval
        echo $lang === 'jp' ? 'success: 申込を受け付けました。管理者の承認後にアカウントが作成されます。' : 'success: Application received. Your account will be created after admin approval.';
        wp_die();
    }

    if ($is_logged_in) {
        // No new account creation path
    } else {
        // For non-logged-in users, create a new user account ONLY AFTER emails succeeded
        if (username_exists($username)) {
            echo $lang === 'jp' ? 'このユーザー名は既に使用されています。' : 'This username is already taken.';
            wp_die();
        }

        if (email_exists($email)) {
            echo $lang === 'jp' ? 'このメールアドレスは既に登録されています。' : 'This email address is already registered.';
            wp_die();
        }

        // Create new user
        $user_id = wp_create_user($username, $password, $email);
        
        if (is_wp_error($user_id)) {
            echo $lang === 'jp' ? 'ユーザー作成に失敗しました。' : 'Failed to create user account.';
            wp_die();
        }

        // Set user role to subscriber
        $user = new WP_User($user_id);
        $user->set_role('subscriber');
        
        // Set registration and default expiration (1 year from registration)
        $user_data = get_userdata($user_id);
        $registered_ts = $user_data && $user_data->user_registered ? strtotime($user_data->user_registered) : current_time('timestamp');
        update_user_meta($user_id, 'account_registration_date', date('Y-m-d', $registered_ts));
        $default_exp_ts = strtotime('+1 year', $registered_ts);
        update_user_meta($user_id, 'account_expiration', date('Y-m-d', $default_exp_ts));

        // Update current_user for the rest of the function
        $current_user = $user;
    }

    // Update user meta with application data
    update_user_meta($current_user->ID, 'organization_name', $organization_name);
    update_user_meta($current_user->ID, 'department', $department);
    update_user_meta($current_user->ID, 'payment_method', $payment_method);
    update_user_meta($current_user->ID, 'billing_address', $billing_address);
    // Save preferred language from application (en|jp)
    if (!empty($lang)) { update_user_meta($current_user->ID, 'preferred_lang', $lang); }

    // Send email to user and admin (only for logged-in flow; non-logged-in flow already sent before creation)
    if ($is_logged_in) {
    $user_subject = $lang === 'jp' ? '【AgencyNavi】申込ありがとうございます' : '【AgencyNavi】Thank you for your application';
    
    $template_suffix = $lang === 'jp' ? 'application_submission_jp' : 'application_submission_en';
    $email_variables = array(
        'full_name' => $full_name,
        'organization_name' => $organization_name,
        'email' => $email,
        'username' => $username,
        'payment_method' => $payment_method
    );
    
    $user_email_sent = send_custom_email($email, $user_subject, $template_suffix, $email_variables);
    
    // If custom email fails, send fallback email
    if (!$user_email_sent) {
        if ($lang === 'jp') {
            $fallback_message = "{$full_name} 様\n\n";
            $fallback_message .= "Compliance Source(C Source)サービスの申込ありがとうございます。\n\n";
            $fallback_message .= "アカウントの有効化のために、以下の案内にしたがって、お支払い手続きをお願い致します。\n\n";
            if ($payment_method === 'credit_card') {
                $fallback_message .= "＜クレジットカード払いの方へ＞\n";
                $fallback_message .= "こちらのリンクからお支払いをお願い致します。\n";
                $fallback_message .= "https://buy.stripe.com/5kQ14n9gE9kqf1j3835gd3J\n\n";
            } elseif ($payment_method === 'paypal') {
                $fallback_message .= "＜Paypal支払の方へ＞\n";
                $fallback_message .= "こちらのリンクからお支払いをお願い致します。\n";
                $fallback_message .= "https://www.paypal.com/ncp/payment/MNRME3WCL33KW\n\n";
            } else {
                $fallback_message .= "＜銀行振込の場合＞\n";
                $fallback_message .= "下記口座にお振込みください。\n";
                $fallback_message .= "お振込み手数料はご負担ください。\n";
                $fallback_message .= "-----------------------------------------------------------------------------\n";
                $fallback_message .= "金融機関名：三菱UFJ銀行 (code:0005)\n";
                $fallback_message .= "支店：福生支店　(code:316)\n";
                $fallback_message .= "口座：普通 0404005\n";
                $fallback_message .= "名義：カ）サキヨミ\n";
                $fallback_message .= "-----------------------------------------------------------------------------\n\n";
            }
        } else {
            $fallback_message = "Dear {$full_name}\n\n";
            $fallback_message .= "Thank you for applying for the Compliance Source (C Source) service.\n\n";
            $fallback_message .= "To activate your account, please follow the instructions below to complete the payment process.\n\n";
            if ($payment_method === 'credit_card') {
                $fallback_message .= "＜For credit card payments＞\n";
                $fallback_message .= "Please make your payment via this link.\n";
                $fallback_message .= "https://buy.stripe.com/fZueVddwU54a8CVbEz5gd3I\n\n";
            } elseif ($payment_method === 'paypal') {
                $fallback_message .= "＜For PayPal payments＞\n";
                $fallback_message .= "Please make your payment via this link.\n";
                $fallback_message .= "https://www.paypal.com/ncp/payment/MNRME3WCL33KW\n\n";
            } else {
                $fallback_message .= "＜For bank transfer payments＞\n";
                $fallback_message .= "Please make payment to the following account.\n";
                $fallback_message .= "All fees associated with the payment will be your responsibility.\n";
                $fallback_message .= "-----------------------------------------------------------------------------\n";
                $fallback_message .= "Wire To: The Shoko Chukin Bank,Ltd. HACHIOJI OFFICE\n";
                $fallback_message .= "（SWIFT code : SKCKJPJT) (Bank : 2004) (Branch : 132)\n";
                $fallback_message .= "Account Number: 1106171\n";
                $fallback_message .= "Name of Account: SAKIYOMI CO., LTD\n";
                $fallback_message .= "-----------------------------------------------------------------------------\n\n";
            }
            }
        $user_headers = array('Content-Type: text/plain; charset=UTF-8');
        $user_email_sent = wp_mail($email, $user_subject, $fallback_message, $user_headers);
    }

    // Send notification email to admin
        $admin_email = array('alert@sakiyomi.co.jp','goldentime0719@gmail.com');
    $admin_subject = '【AgencyNavi】新しい申込がありました';
    $admin_message = "新しい申込がありました。\n\n";
    $admin_message .= "申請者: {$full_name}\n";
    $admin_message .= "組織名: {$organization_name}\n";
    $admin_message .= "所属・部署: {$department}\n";
    $admin_message .= "メールアドレス: {$email}\n";
    $admin_message .= "ユーザー名: {$username}\n";
    $admin_message .= "支払方法: {$payment_method}\n";
    if ($payment_method === 'bank_transfer') {
        $admin_message .= "請求先住所: {$billing_address}\n";
    }
    $admin_message .= "申請日時: " . current_time('Y-m-d H:i:s') . "\n\n";
    $admin_message .= "管理画面で確認してください。\n";
    $admin_message .= "======================================\n";
    $admin_message .= "AgencyNavi\n";
    $admin_message .= "agencynavi@sakiyomi.co.jp\n";
    $admin_message .= "https://www.agencynavi.com/\n";
    
    $admin_headers = ['Content-Type: text/plain; charset=UTF-8'];
    $admin_email_sent = wp_mail($admin_email, $admin_subject, $admin_message, $admin_headers);

    // Log email results
    error_log('User email sent: ' . ($user_email_sent ? 'Yes' : 'No'));
    error_log('Admin email sent: ' . ($admin_email_sent ? 'Yes' : 'No'));
    
    if ($user_email_sent && $admin_email_sent) {
        error_log('Both emails sent successfully');
        echo $lang === 'jp' ? 'success: 申込が完了しました。メールをご確認ください。ログインページに移動します。' : 'success: Application submitted successfully. Please check your email. Redirecting to login page...';
    } elseif ($user_email_sent) {
        error_log('Only user email sent successfully');
        echo $lang === 'jp' ? 'success: 申込が完了しました。メールをご確認ください。（管理者通知は失敗しました）ログインページに移動します。' : 'success: Application submitted successfully. Please check your email. (Admin notification failed) Redirecting to login page...';
    } else {
        error_log('Email sending failed');
        echo $lang === 'jp' ? '申込の送信に失敗しました。' : 'Application submission failed.';
    }

    wp_die();
    } else {
        // Non-logged-in flow: emails already sent successfully; respond success
        echo $lang === 'jp' ? 'success: 申込が完了しました。メールをご確認ください。ログインページに移動します。' : 'success: Application submitted successfully. Please check your email. Redirecting to login page...';
        wp_die();
    }
}

// Redirect non-logged-in users to login page
add_action('template_redirect', function () {
    // Skip redirect for these pages
    if (is_front_page() || is_page('login') || is_page('register') || is_admin()) {
        return;
    }

});

// Redirect to home page after successful login
add_action('wp_login', function ($user_login, $user) {
    wp_redirect(home_url());
    exit;
}, 10, 2);

// Customize WP-Members form labels for multi-language support
add_filter('wpmem_login_form', 'customize_wpmem_login_form');
add_filter('wpmem_register_form', 'customize_wpmem_register_form');

function customize_wpmem_login_form($form) {
    // Remove "Existing Users Log In" label
    $form = str_replace('Existing Users Log In', 'Log In', $form);
    
    // Add data attributes for language switching
    $form = str_replace(
        'Username or Email',
        '<span data-en="Username or Email" data-jp="ユーザー名またはメールアドレス">Username or Email</span>',
        $form
    );
    
    $form = str_replace(
        'Password',
        '<span data-en="Password" data-jp="パスワード">Password</span>',
        $form
    );
    
    $form = str_replace(
        'Remember Me',
        '<span data-en="Remember Me" data-jp="ログイン情報を記憶する">Remember Me</span>',
        $form
    );
    
    $form = str_replace(
        'New User?',
        '<span data-en="New User?" data-jp="新規ユーザー？">New User?</span>',
        $form
    );


    $form = str_replace(
        'Click here to register',
        '<a href="' . site_url('/membership') . '"><span data-en="Click here to register" data-jp="こちらをクリックして登録">Click here to register</span></a>',
        $form
    );

    return $form;
}

function customize_wpmem_register_form($form) {
    // Add data attributes for registration form
    $form = str_replace(
        'New User Registration',
        '<span data-en="New User Registration" data-jp="新規ユーザー登録">New User Registration</span>',
        $form
    );
    
    $form = str_replace(
        'Choose a Username',
        '<span data-en="Choose a Username" data-jp="ユーザー名を選択">Choose a Username</span>',
        $form
    );
    
    $form = str_replace(
        'Email',
        '<span data-en="Email" data-jp="メールアドレス">Email</span>',
        $form
    );
    
    $form = str_replace(
        '<label for="password" class="text">Password</label>',
        '<span data-en="Password" data-jp="パスワード">Password</span>',
        $form
    );
    
    $form = str_replace(
        'Confirm Password',
        '<span data-en="Confirm Password" data-jp="パスワード確認">Confirm Password</span>',
        $form
    );
    
    $form = str_replace(
        'Required field',
        '<span data-en="Required field" data-jp="必須項目">Required field</span>',
        $form
    );
    
    $form = str_replace(
        'Already have an account? Click here to log in',
        '<span data-en="Already have an account? Click here to log in" data-jp="すでにアカウントをお持ちですか？こちらをクリックしてログイン">Already have an account? Click here to log in</span>',
        $form
    );
    
    return $form;
}

// AJAX handler for role change + email
add_action('wp_ajax_change_user_role', 'handle_role_change_ajax');

function handle_role_change_ajax() {
    if (!isset($_POST['user_id'], $_POST['new_role'], $_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'users_mgmt')) {
        wp_send_json_error('Invalid request.');
    }

    $user_id = intval($_POST['user_id']);
    $new_role = sanitize_text_field($_POST['new_role']);
    $user = get_userdata($user_id);

    if (!$user || $user->ID == get_current_user_id()) {
        wp_send_json_error('Invalid user.');
    }

    $user->set_role($new_role);

    // Send email ONLY if new role is Contributor
    if ($new_role === 'contributor') {
        // Set activation and default expiration dates if not yet set
        $now_ts = current_time('timestamp');
        $activation = get_user_meta($user->ID, 'account_activation_date', true);
        if (!$activation) {
            update_user_meta($user->ID, 'account_activation_date', date('Y-m-d', $now_ts));
        }
        $expiration = get_user_meta($user->ID, 'account_expiration', true);
        if (!$expiration) {
            $reg_ts = $user->user_registered ? strtotime($user->user_registered) : $now_ts;
            $one_year = strtotime('+1 year', $reg_ts);
            update_user_meta($user->ID, 'account_expiration', date('Y-m-d', $one_year));
        }
        
        // Get the user's first and last name (fallback to display_name)
        $first_name = $user->first_name ?: $user->display_name;
        $last_name = $user->last_name ?: '';
        $full_name = trim("$first_name $last_name");
        
        // Send activation email using custom template
        $pref_lang = get_user_meta($user->ID, 'preferred_lang', true);
        $is_jp = ($pref_lang === 'jp');
        $subject = $is_jp ? '【AgencyNavi】Compliance Source サービスのアカウントが有効化されました' : '【AgencyNavi】Your Compliance Source account has been activated';
        $email_variables = array(
            'full_name' => $full_name,
            'email' => $user->user_email,
            'username' => $user->user_login
        );
        
        // Choose template based on preferred language
        $template_key = $is_jp ? 'account_activation_jp' : 'account_activation_en';
        $email_sent = send_custom_email($user->user_email, $subject, $template_key, $email_variables);
        
        // If custom email fails, send fallback email
        if (!$email_sent) {
            if ($is_jp) {
                $fallback_message = "{$full_name} 様\n\n";
                $fallback_message .= "Compliance Source(C Source)サービスのアカウントの有効化を行いました。\n\n";
                $fallback_message .= "以降、ウェブサイトにログインしてコンテンツの確認が可能です。\n";
                $fallback_message .= "ウェブサイト上のログインボタンよりログインしてコンテンツをお楽しみください。\n\n";
                $fallback_message .= "Website: https://www.agencynavi.com/\n\n";
                $fallback_message .= "不明点等がございましたらお知らせください。\n\n";
                $fallback_message .= "======================================\n";
                $fallback_message .= "AgencyNavi\n";
                $fallback_message .= "agencynavi@sakiyomi.co.jp\n";
                $fallback_message .= "https://www.agencynavi.com/\n";
            } else {
                $fallback_message = "Dear {$full_name}\n\n";
                $fallback_message .= "Your Compliance Source (C Source) service account has been activated.\n\n";
                $fallback_message .= "You can now log in to the website and view the content.\n";
                $fallback_message .= "Please log in using the login button on the website to enjoy the content.\n\n";
                $fallback_message .= "Website: https://www.agencynavi.com/\n\n";
                $fallback_message .= "Please let us know if you have any questions.\n\n";
                $fallback_message .= "======================================\n";
                $fallback_message .= "AgencyNavi\n";
                $fallback_message .= "agencynavi@sakiyomi.co.jp\n";
                $fallback_message .= "https://www.agencynavi.com/\n";
            }

            $headers = array('Content-Type: text/plain; charset=UTF-8');
            $email_sent = wp_mail($user->user_email, $subject, $fallback_message, $headers);
        }
        
        // Log email result
        error_log('AJAX Account activation email sent to: ' . $user->user_email . ' - Result: ' . ($email_sent ? 'Success' : 'Failed'));
        
        if ($email_sent) {
            wp_send_json_success('Role updated & email sent!');
        } else {
            wp_send_json_success('Role updated, but email failed to send.');
        }
    }         
    else {
        wp_send_json_success('Role updated!');
    }
}

// Admin AJAX: Update a user's expiration date
add_action('wp_ajax_update_user_expiration', function() {
    if (!current_user_can('administrator')) {
        wp_send_json_error('Permission denied');
    }
    $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
    if (!wp_verify_nonce($nonce, 'users_mgmt')) {
        wp_send_json_error('Invalid nonce');
    }
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    $date = isset($_POST['expiration']) ? sanitize_text_field($_POST['expiration']) : '';
    if (!$user_id || !$date) {
        wp_send_json_error('Missing parameters');
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        wp_send_json_error('Invalid date format');
    }
    update_user_meta($user_id, 'account_expiration', $date);
    wp_send_json_success('Expiration updated');
});

// Add meta box in page editor
add_action('template_redirect', 'custom_wpmem_redirect_to_home');
function custom_wpmem_redirect_to_home() {
    if (is_page()) {
        global $post;
        // Only apply if WP-Members restriction is active
        $wpmem_block = get_post_meta($post->ID, '_wpmem_block', true);
        if ($wpmem_block !== '1') return; // Not restricted, skip
        $user = wp_get_current_user();
        $allowed_roles = array('administrator', 'contributor'); // Roles allowed
        // If guest or user role is not allowed
        if (!is_user_logged_in() || !array_intersect($allowed_roles, $user->roles)) {
            // Redirect to homepage
            show_access_denied_alert();
            // wp_redirect(home_url());
            exit;
        }
    }
}
// Function to show access denied alert and redirect
function show_access_denied_alert() {
    ?>
    <script>
    // Show alert immediately when page loads
    document.addEventListener('DOMContentLoaded', function() {
        var overlay = document.createElement('div');
        overlay.setAttribute('style','position:fixed;inset:0;background:rgba(0,0,0,0.6);z-index:99999;display:flex;align-items:center;justify-content:center;padding:20px;');
        var box = document.createElement('div');
        box.setAttribute('style','background:#fff;max-width:640px;width:100%;border-radius:8px;padding:24px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,"Noto Sans JP","Hiragino Sans","Meiryo",sans-serif;font-size:16px;line-height:1.7;color:#222;');
        box.innerHTML = '<p style="margin:0 0 12px;">This content is restricted to activated members. If you are an existing user, please log in. New users may register <a href="<?php echo site_url();?>/membership" style="color:#0073aa;text-decoration:underline;">from here</a>.</p>'
                       + '<p style="margin:0 0 20px;">本コンテンツは有効化されたメンバーのみ閲覧可能です。当該ユーザーはログインしてください。新規訪問者は<a href="<?php echo site_url();?>/membership" style="color:#0073aa;text-decoration:underline;">こちら</a>から登録可能です。</p>'
                       + '<div style="text-align:right;"><button id="access-denied-close" style="background:#0073aa;color:#fff;border:none;border-radius:4px;padding:8px 14px;cursor:pointer;">OK</button></div>';
        overlay.appendChild(box);
        document.body.appendChild(overlay);
        document.getElementById('access-denied-close').addEventListener('click', function() {
            window.location.href = '<?php echo home_url(); ?>';
        });
    });
    </script>
    <?php
}

// Function to hide page content for subscribers
function hide_page_content_for_subscribers($content) {
    // Return access denied message instead of page content
    $access_denied_message = '
    <div style="text-align: center; padding: 50px 20px; background: #f8f9fa; border-radius: 8px; margin: 20px 0;">
        
    </div>';
    
    return $access_denied_message;
}

add_action('after_setup_theme', 'remove_admin_bar');
    function remove_admin_bar() {
        if (!current_user_can('administrator') && !is_admin()) {
            show_admin_bar(false);
        }
}
// Add 1-minute interval to WP-Cron
add_filter('cron_schedules', function($schedules) {
    $schedules['every_day'] = array(
        'interval' => 24 * 60 * 60, // 86400 seconds = 1 day
        'display'  => 'Every Day'
    );
    return $schedules;
});

add_action('wp', 'setup_expiration_cron');
function setup_expiration_cron() {
    $desired = 'every_minute';
    $current = wp_get_schedule('check_user_expirations');
    if ($current && $current !== $desired) {
        wp_clear_scheduled_hook('check_user_expirations');
    }
    if (!wp_next_scheduled('check_user_expirations')) {
        wp_schedule_event(time(), $desired, 'check_user_expirations');
    }
}

// Handle expiration notifications
add_action('check_user_expirations', 'check_and_send_expiration_notifications');
function check_and_send_expiration_notifications() {
    $users = get_users(array('role' => 'contributor'));
    $today = current_time('Y-m-d');
    $five_days_from_now = date('Y-m-d', strtotime('+5 days'));
    foreach ($users as $user) {
        $expiration_date = get_user_meta($user->ID, 'account_expiration', true);
        
        if (!$expiration_date) {
            continue;
        }
        
        $first_name = $user->first_name ?: $user->display_name;
        $last_name = $user->last_name ?: '';
        $full_name = trim("$first_name $last_name");
        
        $email_variables = array(
            'full_name' => $full_name,
            'email' => $user->user_email,
            'username' => $user->user_login,
            'expiration_date' => $expiration_date
        );
        
        // Send warning email 5 days before expiration
        if ($expiration_date <= $five_days_from_now && $expiration_date >= $today) {
            $subject = '【AgencyNavi】アカウント有効期限のご案内';
            send_custom_email($user->user_email, $subject, 'expiration_warning_en', $email_variables);
        }
        
        // Send notice email on/after expiration
        if ($expiration_date < $today) {
            $subject = '【AgencyNavi】アカウント有効期限切れのご案内';
            send_custom_email($user->user_email, $subject, 'expiration_notice_en', $email_variables);
        }
    }
}

// Clean up cron job on deactivation
register_deactivation_hook(__FILE__, 'cleanup_expiration_cron');
function cleanup_expiration_cron() {
    wp_clear_scheduled_hook('check_user_expirations');
}

// Add admin menu for email manager
add_action('admin_menu', 'add_email_manager_menu');
function add_email_manager_menu() {
    add_menu_page(
        'Email Manager',
        'Email Manager',
        'manage_options',
        'email-manager',
        'email_manager_page',
        'dashicons-email-alt',
        30
    );
}

function email_manager_page() {
    // Check if user has permission
    if (!current_user_can('manage_options')) {
        wp_die('You do not have sufficient permissions to access this page.');
    }
    
    // Handle form submission
    if (isset($_POST['save_emails']) && wp_verify_nonce($_POST['email_manager_nonce'], 'email_manager')) {
        $email_types = array(
            'application_submission_en',
            'application_submission_jp',
            'account_activation_en',
            'account_activation_jp',
            'expiration_warning_en',
            'expiration_warning_jp',
            'expiration_notice_en',
            'expiration_notice_jp'
        );
        
        foreach ($email_types as $type) {
            if (isset($_POST[$type])) {
                update_option('email_manager_' . $type, wp_kses_post($_POST[$type]));
            }
        }
        
        echo '<div class="notice notice-success"><p>Email templates saved successfully!</p></div>';
    }
    
    ?>
    <div class="wrap">
        <h1>Email Manager</h1>
        
        <form method="post" action="">
            <?php wp_nonce_field('email_manager', 'email_manager_nonce'); ?>
            
            <div class="email-sections">
                <!-- Application Submission Email -->
                <div class="email-section">
                    <h2>Application Submission Email</h2>
                    
                    <div class="email-tabs">
                        <button type="button" class="tab-button active" onclick="showTab('application_en')">English</button>
                        <button type="button" class="tab-button" onclick="showTab('application_jp')">Japanese</button>
                    </div>
                    
                    <div id="application_en" class="tab-content active">
                        <h3>English Version</h3>
                        <textarea name="application_submission_en" rows="25" style="width: 100%; padding: 15px; border: 1px solid #ddd; border-radius: 5px; font-family: monospace;"><?php echo esc_textarea(get_option('email_manager_application_submission_en', 'Dear {full_name}

Thank you for registering for the Compliance Source (C Source) service.

To activate your account, please follow the instructions below to complete the payment process.

{if_payment_method:credit_card}
＜For credit card payments＞
Please make your payment via this link.
https://buy.stripe.com/fZueVddwU54a8CVbEz5gd3I
{/if_payment_method}

{if_payment_method:paypal}
＜For PayPal payments＞
Please make your payment via this link.
https://www.paypal.com/ncp/payment/MNRME3WCL33KW
{/if_payment_method}

{if_payment_method:bank_transfer}
＜For bank transfer payments＞
Please make payment to the following account.
All fees associated with the payment will be your responsibility.
-----------------------------------------------------------------------------
Wire To: The Shoko Chukin Bank,Ltd. HACHIOJI OFFICE
（SWIFT code : SKCKJPJT) (Bank : 2004) (Branch : 132)
Account Number: 1106171
Name of Account: SAKIYOMI CO., LTD
-----------------------------------------------------------------------------
{/if_payment_method}

Once payment is confirmed, we will proceed with account activation.
This process typically takes 1–2 business days.
Once activated, you will receive an automatic notification, after which you will be able to log in.

Please let us know if you have any questions or concerns.

======================================
AgencyNavi
agencynavi@sakiyomi.co.jp
https://www.agencynavi.com/')); ?></textarea>
                        <p class="help-text">Available variables: {full_name}, {organization_name}, {email}, {username}, {payment_method}<br>
                        Conditional blocks: {if_payment_method:credit_card}...{/if_payment_method}, {if_payment_method:paypal}...{/if_payment_method}, {if_payment_method:bank_transfer}...{/if_payment_method}</p>
                    </div>
                    
                    <div id="application_jp" class="tab-content">
                        <h3>Japanese Version</h3>
                        <textarea name="application_submission_jp" rows="25" style="width: 100%; padding: 15px; border: 1px solid #ddd; border-radius: 5px; font-family: monospace;"><?php echo esc_textarea(get_option('email_manager_application_submission_jp', '{full_name} 様

Compliance Source(C Source)サービスの会員登録のお申込ありがとうございます。

アカウントの有効化のために、以下の案内にしたがって、お支払い手続きをお願い致します。

{if_payment_method:credit_card}
＜クレジットカード払いの方へ＞
こちらのリンクからお支払いをお願い致します。
https://buy.stripe.com/5kQ14n9gE9kqf1j3835gd3J
{/if_payment_method}

{if_payment_method:paypal}
＜Paypal支払の方へ＞
こちらのリンクからお支払いをお願い致します。
https://www.paypal.com/ncp/payment/MNRME3WCL33KW
{/if_payment_method}

{if_payment_method:bank_transfer}
＜銀行振込の場合＞
下記口座にお振込みください。
お振込み手数料はご負担ください。
-----------------------------------------------------------------------------
金融機関名：三菱UFJ銀行 (code:0005)
支店：福生支店　(code:316)
口座：普通 0404005
名義：カ）サキヨミ
-----------------------------------------------------------------------------
{/if_payment_method}

お支払いを確認後、アカウントの有効化処理を行います。
通常、この処理には1～2営業日が必要です。
有効化されると、あなたへ自動通知が送られますので、その後、ログインが可能になります。

不明点等がございましたらお知らせください。

======================================
AgencyNavi
agencynavi@sakiyomi.co.jp
https://www.agencynavi.com/')); ?></textarea>
                        <p class="help-text">Available variables: {full_name}, {organization_name}, {email}, {username}, {payment_method}<br>
                        Conditional blocks: {if_payment_method:credit_card}...{/if_payment_method}, {if_payment_method:paypal}...{/if_payment_method}, {if_payment_method:bank_transfer}...{/if_payment_method}</p>
                    </div>
                </div>

                <!-- Account Activation Email -->
                <div class="email-section">
                    <h2>Account Activation Email</h2>
                    
                    <div class="email-tabs">
                        <button type="button" class="tab-button active" onclick="showTab('activation_en')">English</button>
                        <button type="button" class="tab-button" onclick="showTab('activation_jp')">Japanese</button>
                    </div>
                    
                    <div id="activation_en" class="tab-content active">
                        <h3>English Version</h3>
                        <textarea name="account_activation_en" rows="15" style="width: 100%; padding: 15px; border: 1px solid #ddd; border-radius: 5px; font-family: monospace;"><?php echo esc_textarea(get_option('email_manager_account_activation_en', 'Dear {full_name}
{full_name} 様

Your Compliance Source (C Source) service account has been activated.
Compliance Source(C Source)サービスのアカウントの有効化を行いました。

You can now log in to the website and view the content.
以降、ウェブサイトにログインしてコンテンツの確認が可能です。
Please log in using the login button on the website to enjoy the content.
ウェブサイト上のログインボタンよりログインしてコンテンツをお楽しみください。

Website: https://www.agencynavi.com/

Please let us know if you have any questions.
不明点等がございましたらお知らせください。

======================================
AgencyNavi
agencynavi@sakiyomi.co.jp
https://www.agencynavi.com/')); ?></textarea>
                        <p class="help-text">Available variables: {full_name}, {email}, {username}</p>
                    </div>
                    
                    <div id="activation_jp" class="tab-content">
                        <h3>Japanese Version</h3>
                        <textarea name="account_activation_jp" rows="15" style="width: 100%; padding: 15px; border: 1px solid #ddd; border-radius: 5px; font-family: monospace;"><?php echo esc_textarea(get_option('email_manager_account_activation_jp', 'Dear {full_name}
{full_name} 様

Your Compliance Source (C Source) service account has been activated.
Compliance Source(C Source)サービスのアカウントの有効化を行いました。

You can now log in to the website and view the content.
以降、ウェブサイトにログインしてコンテンツの確認が可能です。
Please log in using the login button on the website to enjoy the content.
ウェブサイト上のログインボタンよりログインしてコンテンツをお楽しみください。

Website: https://www.agencynavi.com/

Please let us know if you have any questions.
不明点等がございましたらお知らせください。

======================================
AgencyNavi
agencynavi@sakiyomi.co.jp
https://www.agencynavi.com/')); ?></textarea>
                        <p class="help-text">Available variables: {full_name}, {email}, {username}</p>
                    </div>
                </div>

                <!-- Expiration Warning Email -->
                <div class="email-section">
                    <h2>Expiration Warning Email (5 days before)</h2>
                    
                    <div class="email-tabs">
                        <button type="button" class="tab-button active" onclick="showTab('warning_en')">English</button>
                        <button type="button" class="tab-button" onclick="showTab('warning_jp')">Japanese</button>
                    </div>
                    
                    <div id="warning_en" class="tab-content active">
                        <h3>English Version</h3>
                        <textarea name="expiration_warning_en" rows="25" style="width: 100%; padding: 15px; border: 1px solid #ddd; border-radius: 5px; font-family: monospace;"><?php echo esc_textarea(get_option('email_manager_expiration_warning_en', 'Dear {full_name}
{full_name} 様

Your Compliance Source (C Source) service account will expire soon.
Compliance Source(C Source)サービスのアカウントについて、あなたのアカウントはまもなく有効期限切れとなります。

To keep using the service, if you pay by PayPal or bank transfer, please make a payment for the next period.
継続的なご利用のために、Paypal支払い、または銀行振込でのお支払いの場合は、次の期間のためのお支払いをお願い致します。
If you pay by credit card, it\'ll be automatically charged, so you don\'t need to do anything else.
クレジットカード払いの方は自動決済となりますので追加の手続きは不要です。

＜For PayPal payments／Paypal支払の方へ＞
Please make your payment via this link. こちらのリンクからお支払いをお願い致します。
https://www.paypal.com/ncp/payment/MNRME3WCL33KW

＜For bank transfer payments／銀行振込でのお支払いの方へ＞
For overseas businesses
Please make payment to the following account.
All fees associated with the payment will be your responsibility.
-----------------------------------------------------------------------------
Wire To: The Shoko Chukin Bank,Ltd. HACHIOJI OFFICE
（SWIFT code : SKCKJPJT) (Bank : 2004) (Branch : 132)
Account Number: 1106171
Name of Account: SAKIYOMI CO., LTD
-----------------------------------------------------------------------------

日本国内事業者向け
以下の口座へお支払いをお願い致します。
お支払いに要する各種手数料はあなたの負担となります。
-----------------------------------------------------------------------------
金融機関名：三菱UFJ銀行 (code:0005)
支店：福生支店　(code:316)
口座：普通 0404005
名義：カ）サキヨミ
-----------------------------------------------------------------------------

Once payment is confirmed, we will proceed with account activation.
お支払いを確認後、アカウントの有効化処理を行います。
No notification will be sent when updates are enabled.
更新の場合は有効化通知の連絡はありません。

Please let us know if you have any questions.
不明点等がございましたらお知らせください。

======================================
AgencyNavi
agencynavi@sakiyomi.co.jp
https://www.agencynavi.com/')); ?></textarea>
                        <p class="help-text">Available variables: {full_name}, {email}, {username}, {expiration_date}</p>
                    </div>
                    
                    <div id="warning_jp" class="tab-content">
                        <h3>Japanese Version</h3>
                        <textarea name="expiration_warning_jp" rows="25" style="width: 100%; padding: 15px; border: 1px solid #ddd; border-radius: 5px; font-family: monospace;"><?php echo esc_textarea(get_option('email_manager_expiration_warning_jp', 'Dear {full_name}
{full_name} 様

Your Compliance Source (C Source) service account will expire soon.
Compliance Source(C Source)サービスのアカウントについて、あなたのアカウントはまもなく有効期限切れとなります。

To keep using the service, if you pay by PayPal or bank transfer, please make a payment for the next period.
継続的なご利用のために、Paypal支払い、または銀行振込でのお支払いの場合は、次の期間のためのお支払いをお願い致します。
If you pay by credit card, it\'ll be automatically charged, so you don\'t need to do anything else.
クレジットカード払いの方は自動決済となりますので追加の手続きは不要です。

＜For PayPal payments／Paypal支払の方へ＞
Please make your payment via this link. こちらのリンクからお支払いをお願い致します。
https://www.paypal.com/ncp/payment/MNRME3WCL33KW

＜For bank transfer payments／銀行振込でのお支払いの方へ＞
For overseas businesses
Please make payment to the following account.
All fees associated with the payment will be your responsibility.
-----------------------------------------------------------------------------
Wire To: The Shoko Chukin Bank,Ltd. HACHIOJI OFFICE
（SWIFT code : SKCKJPJT) (Bank : 2004) (Branch : 132)
Account Number: 1106171
Name of Account: SAKIYOMI CO., LTD
-----------------------------------------------------------------------------

日本国内事業者向け
以下の口座へお支払いをお願い致します。
お支払いに要する各種手数料はあなたの負担となります。
-----------------------------------------------------------------------------
金融機関名：三菱UFJ銀行 (code:0005)
支店：福生支店　(code:316)
口座：普通 0404005
名義：カ）サキヨミ
-----------------------------------------------------------------------------

Once payment is confirmed, we will proceed with account activation.
お支払いを確認後、アカウントの有効化処理を行います。
No notification will be sent when updates are enabled.
更新の場合は有効化通知の連絡はありません。

Please let us know if you have any questions.
不明点等がございましたらお知らせください。

======================================
AgencyNavi
agencynavi@sakiyomi.co.jp
https://www.agencynavi.com/')); ?></textarea>
                        <p class="help-text">Available variables: {full_name}, {email}, {username}, {expiration_date}</p>
                    </div>
                </div>

                <!-- Expiration Notice Email -->
                <div class="email-section">
                    <h2>Expiration Notice Email (On/After Expiration)</h2>
                    
                    <div class="email-tabs">
                        <button type="button" class="tab-button active" onclick="showTab('notice_en')">English</button>
                        <button type="button" class="tab-button" onclick="showTab('notice_jp')">Japanese</button>
                    </div>
                    
                    <div id="notice_en" class="tab-content active">
                        <h3>English Version</h3>
                        <textarea name="expiration_notice_en" rows="15" style="width: 100%; padding: 15px; border: 1px solid #ddd; border-radius: 5px; font-family: monospace;"><?php echo esc_textarea(get_option('email_manager_expiration_notice_en', 'Dear {full_name}
{full_name} 様

Your Compliance Source (C Source) service account has expired.
Compliance Source(C Source)サービスのアカウントの有効期限が切れました。

To continue using the service, please renew your subscription by making a payment.
サービスの継続利用のため、お支払いによりサブスクリプションを更新してください。

Please contact us if you have any questions.
ご不明な点がございましたら、お気軽にお問い合わせください。

======================================
AgencyNavi
agencynavi@sakiyomi.co.jp
https://www.agencynavi.com/')); ?></textarea>
                        <p class="help-text">Available variables: {full_name}, {email}, {username}, {expiration_date}</p>
                    </div>
                    
                    <div id="notice_jp" class="tab-content">
                        <h3>Japanese Version</h3>
                        <textarea name="expiration_notice_jp" rows="15" style="width: 100%; padding: 15px; border: 1px solid #ddd; border-radius: 5px; font-family: monospace;"><?php echo esc_textarea(get_option('email_manager_expiration_notice_jp', 'Dear {full_name}
{full_name} 様

Your Compliance Source (C Source) service account has expired.
Compliance Source(C Source)サービスのアカウントの有効期限が切れました。

To continue using the service, please renew your subscription by making a payment.
サービスの継続利用のため、お支払いによりサブスクリプションを更新してください。

Please contact us if you have any questions.
ご不明な点がございましたら、お気軽にお問い合わせください。

======================================
AgencyNavi
agencynavi@sakiyomi.co.jp
https://www.agencynavi.com/')); ?></textarea>
                        <p class="help-text">Available variables: {full_name}, {email}, {username}, {expiration_date}</p>
                    </div>
                </div>
            </div>

            <div style="text-align: center; margin-top: 30px;">
                <button type="submit" name="save_emails" class="button button-primary" style="padding: 10px 20px; font-size: 16px;">
                    Save All Email Templates
                </button>
                <button type="button" id="run-expiration-check-now" class="button" style="padding: 10px 20px; font-size: 16px; margin-left: 8px;">
                    Run Expiration Check Now
                </button>
                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    var runBtn = document.getElementById('run-expiration-check-now');
                    if (!runBtn) return;
                    runBtn.addEventListener('click', function() {
                        runBtn.disabled = true;
                        runBtn.textContent = 'Running...';
                        var formData = new FormData();
                        formData.append('action', 'run_expiration_check_now');
                        formData.append('_ajax_nonce', '<?php echo wp_create_nonce('run_expiration_check_now'); ?>');
                        fetch(ajaxurl, { method: 'POST', body: formData, credentials: 'same-origin' })
                            .then(function(res){ 
                                return res.json(); 
                            })
                            .then(function(json){
                                var notice = document.createElement('div');
                                notice.className = 'notice ' + (json.success ? 'notice-success' : 'notice-error');
                                notice.innerHTML = '<p>' + (json.data || (json.success ? 'Expiration check executed.' : 'Failed to execute.')) + '</p>';
                                document.querySelector('.wrap').insertBefore(notice, document.querySelector('.wrap').firstChild.nextSibling);
                            })
                            .catch(function(){
                                var notice = document.createElement('div');
                                notice.className = 'notice notice-error';
                                notice.innerHTML = '<p>Request failed.</p>';
                                document.querySelector('.wrap').insertBefore(notice, document.querySelector('.wrap').firstChild.nextSibling);
                            })
                            .finally(function(){
                                runBtn.disabled = false;
                                runBtn.textContent = 'Run Expiration Check Now';
                            });
                    });
                });
                </script>
            </div>
        </form>
    </div>

    <style>
    .email-section {
        margin-bottom: 40px;
        background: #f9f9f9;
        padding: 25px;
        border-radius: 8px;
        border: 1px solid #ddd;
    }

    .email-tabs {
        margin-bottom: 20px;
    }

    .tab-button {
        background: #ddd;
        border: none;
        padding: 10px 20px;
        margin-right: 5px;
        cursor: pointer;
        border-radius: 5px 5px 0 0;
    }

    .tab-button.active {
        background: #0073aa;
        color: white;
    }

    .tab-content {
        display: none;
    }

    .tab-content.active {
        display: block;
    }

    .help-text {
        font-size: 12px;
        color: #666;
        margin-top: 10px;
        font-style: italic;
    }

    textarea {
        resize: vertical;
        min-height: 300px;
    }

    h3 {
        color: #0073aa;
        margin-bottom: 15px;
    }
    </style>

    <script>
    function showTab(tabId) {
        // Hide all tab contents
        const tabContents = document.querySelectorAll('.tab-content');
        tabContents.forEach(content => {
            content.classList.remove('active');
        });
        
        // Remove active class from all tab buttons
        const tabButtons = document.querySelectorAll('.tab-button');
        tabButtons.forEach(button => {
            button.classList.remove('active');
        });
        
        // Show selected tab content
        document.getElementById(tabId).classList.add('active');
        
        // Add active class to clicked button
        event.target.classList.add('active');
    }
    </script>
    <?php
}

// AJAX: Run expiration check now (admin only)
add_action('wp_ajax_run_expiration_check_now', function() {
	if ( ! current_user_can('manage_options') ) {
		wp_send_json_error('Permission denied');
	}
	check_ajax_referer('run_expiration_check_now');
	check_and_send_expiration_notifications();
	wp_send_json_success('Expiration check executed.');
});

// Helper: pending applications store --------------------------------------------------
function an_get_pending_applications() {
	$pending = get_option('an_pending_applications');
	return is_array($pending) ? $pending : array();
}
function an_save_pending_applications( $pending ) {
	if ( is_array($pending) ) {
		update_option('an_pending_applications', $pending, false);
	}
}

// Admin approval endpoint: create user upon approval ----------------------------------
add_action('wp_ajax_approve_application', 'an_approve_application_handler');
add_action('wp_ajax_nopriv_approve_application', 'an_approve_application_handler');
function an_approve_application_handler() {
	$token = isset($_GET['token']) ? sanitize_text_field($_GET['token']) : '';
	$sig   = isset($_GET['sig']) ? sanitize_text_field($_GET['sig']) : '';
	if ( ! $token || ! $sig || ! hash_equals( wp_hash($token), $sig ) ) {
		wp_die('Invalid or expired approval link.');
	}
	$pending = an_get_pending_applications();
	if ( empty($pending[$token]) ) {
		wp_die('Application not found or already processed.');
	}
	$data = $pending[$token];
	// Safety: re-check duplicates
	if ( username_exists($data['username']) ) {
		unset($pending[$token]);
		an_save_pending_applications($pending);
		wp_die('Username already exists.');
	}
	if ( email_exists($data['email']) ) {
		unset($pending[$token]);
		an_save_pending_applications($pending);
		wp_die('Email already exists.');
	}
	$user_id = wp_create_user($data['username'], $data['password'], $data['email']);
	if ( is_wp_error($user_id) ) {
		wp_die('Failed to create user.');
	}
	$user = new WP_User($user_id);
	$user->set_role('subscriber');
	$user_data = get_userdata($user_id);
	$registered_ts = $user_data && $user_data->user_registered ? strtotime($user_data->user_registered) : current_time('timestamp');
	update_user_meta($user_id, 'account_registration_date', date('Y-m-d', $registered_ts));
	$default_exp_ts = strtotime('+1 year', $registered_ts);
	update_user_meta($user_id, 'account_expiration', date('Y-m-d', $default_exp_ts));
	update_user_meta($user_id, 'organization_name', $data['organization_name']);
	update_user_meta($user_id, 'department', $data['department']);
	update_user_meta($user_id, 'payment_method', $data['payment_method']);
	update_user_meta($user_id, 'billing_address', $data['billing_address']);
	if ( ! empty($data['lang']) ) { update_user_meta($user_id, 'preferred_lang', $data['lang']); }
	// Remove pending record
	unset($pending[$token]);
	an_save_pending_applications($pending);
	// Notify applicant of registration approval (not activation)
	$subject = $data['lang'] === 'jp' ? '【AgencyNavi】登録が承認されました' : '【AgencyNavi】Your registration has been approved';
	$message = ($data['lang'] === 'jp')
		? ( $data['full_name'] . " 様\n\nCompliance Source(C Source)サービスへの会員登録が承認されました。\nお支払いが確認でき次第、アカウントを有効化いたします（有効化後に別途通知が届きます）。\n\nWebsite: " . home_url('/') . "\n" )
		: ( 'Dear ' . $data['full_name'] . "\n\nYour registration for the Compliance Source (C Source) service has been approved.\nOnce your payment is confirmed, we will activate your account (you will receive a separate notification).\n\nWebsite: " . home_url('/') . "\n" );
	wp_mail($data['email'], $subject, $message, array('Content-Type: text/plain; charset=UTF-8'));
	wp_die('Application approved and user created successfully.');
}

add_action('pre_user_query', function($user_search) {
    global $pagenow;

    // ユーザー管理ページ以外では処理しない
    if ($pagenow === 'users.php') {
        global $wpdb;
        
        // Show administrators and users with account_expiration meta
        $user_search->query_where = str_replace(
            'WHERE 1=1',
            "WHERE 1=1 AND (
                {$wpdb->users}.ID IN (
                    SELECT user_id FROM {$wpdb->usermeta} 
                    WHERE meta_key = '{$wpdb->prefix}capabilities' 
                    AND meta_value LIKE '%administrator%'
                ) OR {$wpdb->users}.ID IN (
                    SELECT user_id FROM {$wpdb->usermeta} 
                    WHERE meta_key = 'account_expiration'
                )
            )",
            $user_search->query_where
        );
    }
});