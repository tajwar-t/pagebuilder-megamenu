<?php
/**
 * Plugin Name: Page Builder Mega Menu
 * Description: Adds WPBakery Page Builder content support to menu items for use in mega menus.
 * Author: Tajwar
 * Version: 2.0
 */

add_filter( 'wp_setup_nav_menu_item', 'pb_mega_menu_add_custom_field' );
add_action( 'wp_update_nav_menu_item', 'pb_mega_menu_save_custom_field', 10, 3 );
add_filter( 'walker_nav_menu_start_el', 'pb_mega_menu_display_content', 10, 4 );

//Add CPT
add_action('init', function () {
    register_post_type('mega_menu', array(
        'labels' => array(
            'name' => 'Mega Menus',
            'singular_name' => 'Mega Menu',
        ),
        'public' => true,
        'show_ui' => true,
        'has_archive' => false,
        'rewrite' => false,
        'show_in_nav_menus' => false,
        'supports' => array('title', 'editor'),
        'menu_icon' => 'dashicons-screenoptions',
    ));
});


// Add a custom field to menu item admin
function pb_mega_menu_add_custom_field( $menu_item ) {
    $menu_item->pb_mega_menu_content = get_post_meta( $menu_item->ID, '_pb_mega_menu_content', true );
    return $menu_item;
}

// Save the custom field
function pb_mega_menu_save_custom_field( $menu_id, $menu_item_db_id, $args ) {
    if ( isset($_POST['pb_mega_menu_page_id'][$menu_item_db_id]) ) {
        update_post_meta( $menu_item_db_id, '_pb_mega_menu_page_id', intval($_POST['pb_mega_menu_page_id'][$menu_item_db_id]) );
    }
}


// Display field in menu admin
add_action( 'wp_nav_menu_item_custom_fields', 'pb_mega_menu_custom_field_input', 10, 4 );
function pb_mega_menu_custom_field_input( $item_id, $item, $depth, $args ) {
    $selected_menu_id = get_post_meta( $item_id, '_pb_mega_menu_page_id', true );
    $mega_menus = get_posts(array(
        'post_type' => 'mega_menu',
        'numberposts' => -1,
        'post_status' => 'publish'
    ));
    ?>
    <p class="field-pb-mega-menu-content description description-wide">
        <label for="pb-mega-menu-page-<?php echo esc_attr( $item_id ); ?>">
            Select a <strong>Mega Menu Block</strong><br />
            <select id="pb-mega-menu-page-<?php echo esc_attr( $item_id ); ?>" name="pb_mega_menu_page_id[<?php echo esc_attr( $item_id ); ?>]">
                <option value="">— None —</option>
                <?php foreach ( $mega_menus as $menu ) : ?>
                    <option value="<?php echo esc_attr( $menu->ID ); ?>" <?php selected( $selected_menu_id, $menu->ID ); ?>>
                        <?php echo esc_html( $menu->post_title ); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <?php if ( $selected_menu_id ) : ?>
            <br />
            <a href="<?php echo esc_url( admin_url( 'post.php?post=' . $selected_menu_id . '&action=edit&vc_edit=true' ) ); ?>" 
               class="button edit-wpb-popup" target="_blank">
                Edit with WPBakery
            </a>
        <?php endif; ?>
    </p>
    <?php
}



// Output the content on the frontend
function pb_mega_menu_display_content( $item_output, $item, $depth, $args ) {
    // Skip if we are in WPBakery frontend editor
    if ( function_exists( 'vc_is_inline' ) && vc_is_inline() ) {
        return $item_output;
    }
    if ( isset( $_GET['vc_editable'] ) && $_GET['vc_editable'] === 'true' ) {
        return $item_output;
    }

    $menu_id = get_post_meta( $item->ID, '_pb_mega_menu_page_id', true );

    if ( $menu_id ) {
        $content = apply_filters( 'the_content', get_post_field( 'post_content', $menu_id ) );

        $icon_html = ' <span class="mega-menu-icon"></span>';
        $item_output = str_replace( $item->title, $item->title . $icon_html, $item_output );

        $item_output .= '<div class="pb-mega-menu-content container">' . $content . '</div>';
    }

    return $item_output;
}




add_filter( 'nav_menu_css_class', 'pb_mega_menu_li_class', 10, 2 );
function pb_mega_menu_li_class( $classes, $item ) {
    $selected_menu_id = get_post_meta( $item->ID, '_pb_mega_menu_page_id', true );
    if ( !empty( $selected_menu_id ) ) {
        $classes[] = 'has-mega-menu';
    }
    return $classes;
}

// Add some styles
add_action( 'wp_enqueue_scripts', function() {
    wp_add_inline_style( 'wp-block-library', '
        .pb-mega-menu-content {
            padding: 20px !important;
            left: 0;
            background: #fff;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
            position: absolute;
            z-index: 9999;
            min-width: 300px;
            justify-self: center;
            top: auto;
            border-radius: 10px;
            box-shadow: 0px 5px 14px 0px #2aa5dea9;
            overflow: auto;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s ease, visibility 0.3s ease;
        }
        @media (min-width: 992px) {
            .navbar-expand-lg .navbar-collapse {
                position: relative;
            }
        }
        li.menu-item.has-mega-menu a{
            display:flex;
            align-items: center;
        }
        li.menu-item.has-mega-menu {
            padding-bottom: 1px; /* tiny buffer zone */
        }
        .mega-menu-icon {
            margin-left: 2px;
            font-size: 12px;
            content: "";
            border-top: solid 5px #020202;
            border-right: solid 5px #0000;
            border-left: solid 5px #0000;
            transition: all .2s ease-in-out;
        }
        li.menu-item.has-mega-menu:hover .mega-menu-icon {
            transform: translateY(-50%) rotate(180deg);
            border-top: solid 5px #02a6eb;
            margin-top: 4.5px;
        }

        @media(max-width: 990px){
            .pb-mega-menu-content {
                position: relative;
                display: none;
            }
            .mega-menu-icon {
                display: none;
            }
            li.menu-item.has-mega-menu {
                position: relative;
            }

            li.menu-item.has-mega-menu::before {
                content: "";
                position: absolute;
                top: 20px;
                transform: translateY(-50%);
                right: 10px;
                border-top: solid 5px #020202;
                border-right: solid 5px transparent;
                border-left: solid 5px transparent;
                transition: transform 0.3s ease-in-out;
            }
            li.menu-item.has-mega-menu:hover::before {
                transform: translateY(-50%) rotate(180deg);
                border-top: 5px solid #2aa5de;
            }
            li.menu-item:hover .pb-mega-menu-content {
                opacity: 1;
                display: block;
                visibility: visible;
            }
        }
        li.menu-item:hover .pb-mega-menu-content {
            opacity: 1;
            visibility: visible;
        }
    ' );
});