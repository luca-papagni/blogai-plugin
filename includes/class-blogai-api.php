<?php
/**
 * Plugin Name: BlogAI Pro
 * Description: WordPress blog automation SaaS platform
 * Version: 1.0.0
 * Author: BlogAI Pro
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('BLOGAI_PLUGIN_URL', plugin_dir_url(__FILE__));
define('BLOGAI_PLUGIN_PATH', plugin_dir_path(__FILE__));

// Database setup
register_activation_hook(__FILE__, 'blogai_create_tables');

function blogai_create_tables() {
    global $wpdb;
    
    $charset_collate = $wpdb->get_charset_collate();
    
    // Users table
    $table_users = $wpdb->prefix . 'blogai_users';
    $sql_users = "CREATE TABLE $table_users (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        wp_user_id bigint(20) NOT NULL,
        plan varchar(20) DEFAULT 'starter',
        is_active tinyint(1) DEFAULT 1,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql_users);
}

// Shortcode per landing page
add_shortcode('blogai_landing', 'blogai_landing_shortcode');

function blogai_landing_shortcode($atts) {
    ob_start();
    ?>
    <div style="text-align: center; padding: 40px 20px;">
        <h1>Contenuti <span style="color: #3B82F6;">automatici</span> per il tuo WordPress</h1>
        <p>Un agente AI che scrive e pubblica articoli SEO-ottimizzati automaticamente.</p>
        <div style="margin: 30px 0;">
            <a href="/shop/" style="background: #3B82F6; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; margin: 10px;">Inizia Gratis 7 Giorni</a>
        </div>
        <p><small>Nessuna carta di credito richiesta</small></p>
    </div>
    <?php
    return ob_get_clean();
}

// Shortcode per dashboard - DISABILITATO per evitare conflitti
// add_shortcode('blogai_dashboard', 'blogai_dashboard_shortcode');

function blogai_dashboard_shortcode($atts) {
    if (!is_user_logged_in()) {
        return '<p>Devi essere loggato per accedere alla dashboard. <a href="' . wp_login_url() . '">Accedi qui</a></p>';
    }
    
    return '<div style="padding: 20px;"><h2>Dashboard BlogAI Pro</h2><p>Benvenuto nella tua dashboard!</p></div>';
}

// Menu admin
add_action('admin_menu', 'blogai_admin_menu');

function blogai_admin_menu() {
    add_menu_page(
        'BlogAI Pro',
        'BlogAI Pro',
        'manage_options',
        'blogai-dashboard',
        'blogai_admin_page',
        'dashicons-robot',
        30
    );
}

function blogai_admin_page() {
    echo '<div class="wrap"><h1>BlogAI Pro</h1><p>Plugin attivo e funzionante!</p></div>';
}
?>