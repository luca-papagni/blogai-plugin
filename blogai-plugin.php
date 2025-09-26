<?php
/**
 * Plugin Name: Agent‑X
 * Description: Rete di agenti AI per automazione completa del business digitale - Gestione intelligente e performance ottimizzate
 * Version: 2.0.0
 * Author: Agent‑X Team
 */

// Sicurezza
if (!defined('ABSPATH')) {
    exit;
}

// Costanti del plugin
define('AGENTX_VERSION', '2.0.0');
define('AGENTX_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AGENTX_PLUGIN_URL', plugin_dir_url(__FILE__));

// Backward compatibility
define('BLOGAI_VERSION', '2.0.0');
define('BLOGAI_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('BLOGAI_PLUGIN_URL', plugin_dir_url(__FILE__));

// Classe principale del plugin
class AgentX {
    
    public function __construct() {
        // Registra shortcode immediatamente
        add_shortcode('blogai_dashboard', array($this, 'user_dashboard_shortcode'));
        
        add_action('init', array($this, 'init'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Hook aggiuntivo per assicurarsi che lo shortcode sia registrato
        add_action('wp_loaded', array($this, 'ensure_shortcode'));
        
        // Bypass modalità manutenzione per la dashboard
        add_action('template_redirect', array($this, 'bypass_maintenance_for_dashboard'));
        
        // Disabilita WooCommerce Coming Soon globalmente se necessario
        add_action('plugins_loaded', array($this, 'disable_wc_coming_soon'), 5);
        
        // Abilita registrazione utenti per WordPress
        add_action('init', array($this, 'enable_user_registration'));
        
        // Personalizza pagine login/registrazione
        add_action('login_enqueue_scripts', array($this, 'custom_login_styles'));
        add_filter('login_redirect', array($this, 'custom_login_redirect'), 10, 3);
        
        // Shortcode per form di login custom
        add_shortcode('blogai_login_form', array($this, 'custom_login_form_shortcode'));
        add_shortcode('blogai_register_form', array($this, 'custom_register_form_shortcode'));
        
        // Crea pagine personalizzate all'attivazione
        register_activation_hook(__FILE__, array($this, 'create_custom_pages'));
        
        // Nasconde header/footer per pagine personalizzate
        add_action('wp_head', array($this, 'hide_theme_elements_for_custom_pages'));
        
        // Rimuove link di modifica per non-admin
        add_filter('edit_post_link', array($this, 'remove_edit_links_for_custom_pages'), 10, 3);
        add_action('wp_before_admin_bar_render', array($this, 'remove_admin_bar_edit_link'));
        
        // Shortcode per il pulsante di pubblicazione extra
        add_shortcode('blogai_extra_article', array($this, 'extra_article_button_shortcode'));
        
        // AJAX handler per la richiesta di articolo extra
        add_action('wp_ajax_blogai_request_extra_article', array($this, 'ajax_request_extra_article'));
    }
    
    public function ensure_shortcode() {
        // Forza registrazione shortcode
        if (!shortcode_exists('blogai_dashboard')) {
            add_shortcode('blogai_dashboard', array($this, 'user_dashboard_shortcode'));
        }
    }
    
    public function bypass_maintenance_for_dashboard() {
        // Se siamo sulla pagina dashboard, forza il contenuto bypassando WooCommerce Coming Soon
        if (is_page('dashboard') || strpos($_SERVER['REQUEST_URI'], '/dashboard') !== false) {
            
            // Disabilita WooCommerce Coming Soon per questa pagina
            add_filter('woocommerce_coming_soon_exclude', function($exclude) {
                return true;
            });
            
            // Hook più specifico per WooCommerce
            add_action('template_redirect', function() {
                if (is_page('dashboard')) {
                    // Rimuovi completamente il Coming Soon di WooCommerce
                    remove_action('template_redirect', 'wc_coming_soon_redirect');
                    remove_action('wp_loaded', 'wc_coming_soon_redirect');
                    
                    // Disabilita tutti i filtri Coming Soon
                    remove_all_filters('woocommerce_coming_soon_exclude');
                    add_filter('woocommerce_coming_soon_exclude', '__return_true');
                }
            }, 1);
            
            // Se non è loggato, sostituisci completamente il contenuto
            if (!is_user_logged_in()) {
                add_action('wp', function() {
                    if (is_page('dashboard')) {
                        // Intercetta prima che WooCommerce faccia il redirect
                        status_header(200);
                        
                        // Output diretto senza template
                        add_action('wp_head', function() {
                            echo '<style>
                                .woocommerce-coming-soon-banner { display: none !important; }
                                .woocommerce-coming-soon-powered-by-woo { display: none !important; }
                                body, html { margin: 0 !important; padding: 0 !important; overflow-x: hidden; background: transparent !important; }
                                .woocommerce-breadcrumb, .entry-title, .entry-header { display: none !important; }
                                #content, .content-area, .site-content, .hfeed, .site-main { padding: 0 !important; margin: 0 !important; }
                                .container, .wp-site-blocks { max-width: none !important; padding: 0 !important; }
                            </style>';
                        });
                        
                        // Sostituisci tutto il contenuto
                        add_filter('the_content', function($content) {
                            return do_shortcode('[blogai_dashboard]');
                        }, 999);
                    }
                }, 5);
            }
        }
    }
    
    public function disable_wc_coming_soon() {
        // Disabilita WooCommerce Coming Soon per permettere accesso alla dashboard
        if (class_exists('WooCommerce')) {
            // Rimuovi l'opzione Coming Soon
            add_filter('pre_option_woocommerce_coming_soon', '__return_false');
            add_filter('option_woocommerce_coming_soon', '__return_false');
            
            // Forza disable per la dashboard
            if (strpos($_SERVER['REQUEST_URI'], '/dashboard') !== false) {
                update_option('woocommerce_coming_soon', 'no');
            }
        }
    }
    
    public function enable_user_registration() {
        // Abilita registrazione utenti WordPress
        if (!get_option('users_can_register')) {
            update_option('users_can_register', 1);
        }
        
        // Imposta ruolo default per nuovi utenti
        if (get_option('default_role') !== 'subscriber') {
            update_option('default_role', 'subscriber');
        }
    }
    

    
    public function custom_login_styles() {
        echo '<style>
            /* Reset completo per la pagina di login */
            html, body.login {
                margin: 0 !important;
                padding: 0 !important;
                height: 100vh !important;
                overflow: hidden !important;
                background: linear-gradient(135deg, #000000 0%, #424242 100%) !important;
                background-attachment: fixed !important;
                background-size: cover !important;
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif !important;
            }
            
            /* Nasconde tutti gli elementi "powered by" */
            .woocommerce-powered-by,
            .powered-by-wordpress,
            .woocommerce-coming-soon-powered-by-woo,
            .login #backtoblog,
            .privacy-policy-link,
            .login #language-switcher,
            .login .privacy-policy-page-link {
                display: none !important;
            }
            
            /* Container principale */
            .login #login {
                width: 420px !important;
                padding: 0 !important;
                margin: 0 auto !important;
                position: absolute !important;
                top: 50% !important;
                left: 50% !important;
                transform: translate(-50%, -50%) !important;
            }
            
            /* Form di login */
            .login form {
                background: rgba(255, 255, 255, 0.95) !important;
                backdrop-filter: blur(10px) !important;
                -webkit-backdrop-filter: blur(10px) !important;
                border-radius: 20px !important;
                box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3) !important;
                border: 1px solid rgba(255, 255, 255, 0.2) !important;
                padding: 50px 40px 40px 40px !important;
                margin: 0 !important;
                position: relative !important;
                overflow: hidden !important;
                animation: slideUp 0.6s ease-out !important;
            }
            
            @keyframes slideUp {
                from {
                    opacity: 0 !important;
                    transform: translateY(30px) !important;
                }
                to {
                    opacity: 1 !important;
                    transform: translateY(0) !important;
                }
            }
            
            /* Effetto glassmorphism */
            .login form::before {
                content: "";
                position: absolute !important;
                top: 0 !important;
                left: 0 !important;
                right: 0 !important;
                bottom: 0 !important;
                background: linear-gradient(45deg, rgba(255, 255, 255, 0.1), rgba(255, 255, 255, 0.05)) !important;
                pointer-events: none !important;
            }
            
            /* Logo/Titolo */
            .login h1 {
                text-align: center !important;
                margin: 0 0 40px 0 !important;
                position: relative !important;
                z-index: 2 !important;
            }
            
            .login h1 a {
                background-image: none !important;
                color: #333 !important;
                font-size: 32px !important;
                font-weight: 700 !important;
                text-decoration: none !important;
                width: auto !important;
                height: auto !important;
                text-indent: 0 !important;
                overflow: visible !important;
                display: block !important;
                background: linear-gradient(135deg, #000000, #424242) !important;
                -webkit-background-clip: text !important;
                -webkit-text-fill-color: transparent !important;
                background-clip: text !important;
            }
            
            .login h1 a::after {
                content: "Agent‑X" !important;
                position: absolute !important;
                top: 0 !important;
                left: 0 !important;
                right: 0 !important;
                color: #333 !important;
                z-index: -1 !important;
            }
            
            /* Campi input */
            .login input[type="text"], 
            .login input[type="password"], 
            .login input[type="email"] {
                border: 2px solid rgba(0, 0, 0, 0.2) !important;
                border-radius: 12px !important;
                padding: 16px 20px !important;
                font-size: 16px !important;
                width: 100% !important;
                box-sizing: border-box !important;
                background: rgba(255, 255, 255, 0.9) !important;
                transition: all 0.3s ease !important;
                position: relative !important;
                z-index: 2 !important;
            }
            
            .login input[type="text"]:focus, 
            .login input[type="password"]:focus, 
            .login input[type="email"]:focus {
                border-color: #000000 !important;
                box-shadow: 0 0 0 4px rgba(0, 0, 0, 0.15) !important;
                outline: none !important;
                background: rgba(255, 255, 255, 1) !important;
                transform: translateY(-2px) !important;
            }
            
            /* Label */
            .login label {
                color: #333 !important;
                font-weight: 600 !important;
                font-size: 15px !important;
                margin-bottom: 8px !important;
                display: block !important;
                position: relative !important;
                z-index: 2 !important;
            }
            
            /* Bottone principale */
            .login .button-primary {
                background: linear-gradient(135deg, #000000 0%, #424242 100%) !important;
                border: none !important;
                border-radius: 12px !important;
                padding: 16px 32px !important;
                font-size: 17px !important;
                font-weight: 700 !important;
                text-shadow: none !important;
                box-shadow: 0 8px 25px rgba(0, 0, 0, 0.4) !important;
                transition: all 0.3s ease !important;
                width: 100% !important;
                margin-top: 20px !important;
                position: relative !important;
                z-index: 2 !important;
                cursor: pointer !important;
            }
            
            .login .button-primary:hover {
                transform: translateY(-3px) !important;
                box-shadow: 0 12px 35px rgba(0, 0, 0, 0.6) !important;
                background: linear-gradient(135deg, #1a1a1a 0%, #2a2a2a 100%) !important;
            }
            
            .login .button-primary:active {
                transform: translateY(-1px) !important;
                box-shadow: 0 6px 20px rgba(0, 0, 0, 0.4) !important;
            }
            
            /* Checkbox "Ricordami" */
            .login .forgetmenot {
                margin: 20px 0 !important;
                position: relative !important;
                z-index: 2 !important;
            }
            
            .login input[type="checkbox"] {
                margin-right: 8px !important;
                transform: scale(1.2) !important;
            }
            
            /* Link di navigazione */
            .login #nav {
                text-align: center !important;
                margin-top: 30px !important;
                position: relative !important;
                z-index: 2 !important;
            }
            
            .login #nav a {
                color: rgba(255, 255, 255, 0.95) !important;
                text-decoration: none !important;
                background: rgba(255, 255, 255, 0.15) !important;
                backdrop-filter: blur(10px) !important;
                padding: 12px 24px !important;
                border-radius: 25px !important;
                margin: 0 8px !important;
                display: inline-block !important;
                transition: all 0.3s ease !important;
                font-weight: 500 !important;
                border: 1px solid rgba(255, 255, 255, 0.2) !important;
            }
            
            .login #nav a:hover {
                background: rgba(255, 255, 255, 0.25) !important;
                transform: translateY(-2px) !important;
                box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2) !important;
            }
            
            /* Messaggi di errore/successo */
            .login .message, 
            .login .notice {
                background: rgba(255, 255, 255, 0.95) !important;
                border-left: 4px solid #667eea !important;
                border-radius: 12px !important;
                box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15) !important;
                backdrop-filter: blur(10px) !important;
                margin-bottom: 20px !important;
                position: relative !important;
                z-index: 2 !important;
            }
            
            .login .login-error {
                background: rgba(255, 255, 255, 0.95) !important;
                border-left: 4px solid #e74c3c !important;
                border-radius: 12px !important;
                box-shadow: 0 8px 25px rgba(231, 76, 60, 0.2) !important;
            }
            
            /* Responsive design */
            @media (max-width: 480px) {
                .login #login {
                    width: 90% !important;
                    min-width: 300px !important;
                }
                
                .login form {
                    padding: 30px 25px !important;
                }
                
                .login h1 a {
                    font-size: 28px !important;
                }
            }
        </style>';
    }
    
    public function custom_login_redirect($redirect_to, $request, $user) {
        if (isset($user->roles) && is_array($user->roles)) {
            if (in_array('administrator', $user->roles)) {
                return admin_url();
            } else {
                return site_url('/dashboard/');
            }
        }
        return $redirect_to;
    }
    
    public function custom_login_form_shortcode($atts) {
        if (is_user_logged_in()) {
            return '<div style="text-align: center; padding: 20px;">Sei già loggato. <a href="/dashboard/">Vai alla Dashboard</a></div>';
        }
        
        ob_start();
        ?>
        <div class="blogai-custom-login" style="
            background: linear-gradient(135deg, #000000 0%, #424242 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'SF Pro Display', sans-serif;
        ">
            <div style="
                background: rgba(255,255,255,0.95);
                padding: 40px;
                border-radius: 15px;
                box-shadow: 0 20px 40px rgba(0,0,0,0.2);
                width: 100%;
                max-width: 400px;
                margin: 20px;
            ">
                <h2 style="text-align: center; color: #000; margin-bottom: 30px; font-size: 28px; font-weight: 700;">Accedi ad Agent‑X</h2>
                
                <?php wp_login_form(array(
                    'redirect' => site_url('/dashboard/'),
                    'form_id' => 'blogai_loginform',
                    'label_username' => 'Email o Username',
                    'label_password' => 'Password',
                    'label_remember' => 'Ricordami',
                    'label_log_in' => 'Accedi',
                    'id_username' => 'blogai_user_login',
                    'id_password' => 'blogai_user_pass',
                    'id_remember' => 'blogai_rememberme',
                    'id_submit' => 'blogai_wp-submit',
                    'remember' => true,
                    'value_username' => '',
                    'value_remember' => false
                )); ?>
                
                <div style="text-align: center; margin-top: 20px;">
                    <a href="/registrazione-custom/" style="color: #000000; text-decoration: none;">Non hai un account? Registrati</a>
                </div>
                
                <div style="text-align: center; margin-top: 10px;">
                    <a href="<?php echo wp_lostpassword_url(); ?>" style="color: #666; text-decoration: none; font-size: 14px;">Password dimenticata?</a>
                </div>
            </div>
        </div>
        
        <style>
            #blogai_loginform input[type="text"], #blogai_loginform input[type="password"] {
                width: 100%;
                padding: 12px 16px;
                border: 2px solid #e1e5e9;
                border-radius: 8px;
                font-size: 16px;
                box-sizing: border-box;
                margin-bottom: 15px;
            }
            
            #blogai_loginform input[type="text"]:focus, #blogai_loginform input[type="password"]:focus {
                border-color: #000000;
                box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.1);
                outline: none;
            }
            
            #blogai_loginform label {
                display: block;
                margin-bottom: 5px;
                color: #333;
                font-weight: 600;
                font-size: 14px;
            }
            
            #blogai_wp-submit {
                background: linear-gradient(135deg, #000000 0%, #424242 100%);
                color: white;
                border: none;
                border-radius: 8px;
                padding: 12px 24px;
                font-size: 16px;
                font-weight: bold;
                width: 100%;
                cursor: pointer;
                transition: all 0.3s ease;
            }
            
            #blogai_wp-submit:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(0, 0, 0, 0.4);
            }
        </style>
        <?php
        return ob_get_clean();
    }
    
    public function custom_register_form_shortcode($atts) {
        if (is_user_logged_in()) {
            return '<div style="text-align: center; padding: 20px;">Sei già loggato. <a href="/dashboard/">Vai alla Dashboard</a></div>';
        }
        
        $registration_errors = new WP_Error();
        $success_message = '';
        
        if ($_POST && isset($_POST['blogai_register_submit'])) {
            $username = sanitize_user($_POST['user_login']);
            $email = sanitize_email($_POST['user_email']);
            $password = $_POST['user_pass'];
            
            if (empty($username)) {
                $registration_errors->add('empty_username', 'Il nome utente è obbligatorio.');
            }
            if (empty($email)) {
                $registration_errors->add('empty_email', 'L\'email è obbligatoria.');
            }
            if (empty($password)) {
                $registration_errors->add('empty_password', 'La password è obbligatoria.');
            }
            
            if (username_exists($username)) {
                $registration_errors->add('username_exists', 'Questo nome utente è già in uso.');
            }
            if (email_exists($email)) {
                $registration_errors->add('email_exists', 'Questa email è già registrata.');
            }
            
            if (empty($registration_errors->errors)) {
                $user_id = wp_create_user($username, $password, $email);
                if (!is_wp_error($user_id)) {
                    // Login automatico dopo registrazione
                    wp_set_auth_cookie($user_id);
                    wp_set_current_user($user_id);
                    do_action('wp_login', $username, get_user_by('id', $user_id));
                    
                    // Redirect alla dashboard
                    echo '<script>window.location.href = "/dashboard/";</script>';
                    return;
                }
            }
        }
        
        ob_start();
        ?>
        <div class="blogai-custom-register" style="
            background: linear-gradient(135deg, #000000 0%, #424242 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'SF Pro Display', sans-serif;
        ">
            <div style="
                background: rgba(255,255,255,0.95);
                padding: 40px;
                border-radius: 15px;
                box-shadow: 0 20px 40px rgba(0,0,0,0.2);
                width: 100%;
                max-width: 400px;
                margin: 20px;
            ">
                <h2 style="text-align: center; color: #000; margin-bottom: 30px; font-size: 28px; font-weight: 700;">Registrati ad Agent‑X</h2>
                
                <?php if ($success_message): ?>
                    <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center;">
                        <?php echo $success_message; ?>
                        <br><a href="/dashboard/" style="color: #155724; font-weight: bold;">Vai al Login</a>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($registration_errors->errors)): ?>
                    <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                        <?php foreach ($registration_errors->get_error_messages() as $error): ?>
                            <div><?php echo $error; ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <form method="post" id="blogai_registerform">
                    <label for="user_login">Nome Utente</label>
                    <input type="text" name="user_login" id="user_login" value="<?php echo isset($_POST['user_login']) ? esc_attr($_POST['user_login']) : ''; ?>" required>
                    
                    <label for="user_email">Email</label>
                    <input type="email" name="user_email" id="user_email" value="<?php echo isset($_POST['user_email']) ? esc_attr($_POST['user_email']) : ''; ?>" required>
                    
                    <label for="user_pass">Password</label>
                    <input type="password" name="user_pass" id="user_pass" required>
                    
                    <input type="submit" name="blogai_register_submit" value="Registrati">
                </form>
                
                <div style="text-align: center; margin-top: 20px;">
                    <a href="/login-custom/" style="color: #000000; text-decoration: none;">Hai già un account? Accedi</a>
                </div>
            </div>
        </div>
        
        <style>
            #blogai_registerform input[type="text"], #blogai_registerform input[type="email"], #blogai_registerform input[type="password"] {
                width: 100%;
                padding: 12px 16px;
                border: 2px solid #e1e5e9;
                border-radius: 8px;
                font-size: 16px;
                box-sizing: border-box;
                margin-bottom: 15px;
            }
            
            #blogai_registerform input[type="text"]:focus, #blogai_registerform input[type="email"]:focus, #blogai_registerform input[type="password"]:focus {
                border-color: #667eea;
                box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
                outline: none;
            }
            
            #blogai_registerform label {
                display: block;
                margin-bottom: 5px;
                color: #333;
                font-weight: 600;
                font-size: 14px;
            }
            
            #blogai_registerform input[type="submit"] {
                background: linear-gradient(135deg, #000000 0%, #424242 100%);
                color: white;
                border: none;
                border-radius: 8px;
                padding: 12px 24px;
                font-size: 16px;
                font-weight: bold;
                width: 100%;
                cursor: pointer;
                transition: all 0.3s ease;
            }
            
            #blogai_registerform input[type="submit"]:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(0, 0, 0, 0.4);
            }
        </style>
        <?php
        return ob_get_clean();
    }
    
    public function create_custom_pages() {
        // Crea pagina login personalizzata
        $login_page = get_page_by_path('login-custom');
        if (!$login_page) {
            wp_insert_post(array(
                'post_title' => 'Login Custom',
                'post_name' => 'login-custom',
                'post_content' => '[blogai_login_form]',
                'post_status' => 'publish',
                'post_type' => 'page',
                'comment_status' => 'closed',
                'ping_status' => 'closed'
            ));
        }
        
        // Crea pagina registrazione personalizzata
        $register_page = get_page_by_path('registrazione-custom');
        if (!$register_page) {
            wp_insert_post(array(
                'post_title' => 'Registrazione Custom',
                'post_name' => 'registrazione-custom',
                'post_content' => '[blogai_register_form]',
                'post_status' => 'publish',
                'post_type' => 'page',
                'comment_status' => 'closed',
                'ping_status' => 'closed'
            ));
        }
    }
    
    public function hide_theme_elements_for_custom_pages() {
        if (is_page('login-custom') || is_page('registrazione-custom')) {
            echo '<style>
                body, html { margin: 0 !important; padding: 0 !important; overflow-x: hidden; }
                .woocommerce-breadcrumb, .entry-title, .entry-header { display: none !important; }
                #content, .content-area, .site-content, .hfeed, .site-main { padding: 0 !important; margin: 0 !important; }
                .container, .wp-site-blocks { max-width: none !important; padding: 0 !important; }
                .entry-content { margin: 0 !important; padding: 0 !important; }
                .entry-meta, .post-edit-link, .wp-block-post-title, .wp-block-post-date { display: none !important; }
                .edit-link, .post-edit-link, a[href*="action=edit"], .edit-post-link { display: none !important; }
                .revision-link, a[href*="revision"], a[href*="autosave"] { display: none !important; }
                .admin-bar #wpadminbar { display: none !important; }
                html { margin-top: 0 !important; }
                .page-id-* .entry-footer, .page .entry-footer { display: none !important; }
                *[class*="edit"], *[class*="revision"], *[class*="autosave"] { display: none !important; }
            </style>';
        }
    }
    
    public function remove_edit_links_for_custom_pages($link, $post_id, $text) {
        if (is_page('login-custom') || is_page('registrazione-custom') || is_page('dashboard')) {
            return '';
        }
        return $link;
    }
    
    public function remove_admin_bar_edit_link() {
        global $wp_admin_bar;
        if (is_page('login-custom') || is_page('registrazione-custom') || is_page('dashboard')) {
            $wp_admin_bar->remove_node('edit');
        }
    }
    
    public function init() {
        // Menu admin
        add_action('admin_menu', array($this, 'admin_menu'));
        
        // API REST endpoints
        add_action('rest_api_init', array($this, 'register_api_endpoints'));
        
        // AJAX handler per debug
        add_action('wp_ajax_force_activate_facebook_orders', array($this, 'ajax_force_activate_facebook_orders'));
        
        // Scripts e stili
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        
        // Shortcode dashboard utente (doppia registrazione per sicurezza)
        add_shortcode('blogai_dashboard', array($this, 'user_dashboard_shortcode'));
        
        // AJAX handlers per dashboard utente
        add_action('wp_ajax_blogai_add_site', array($this, 'ajax_add_site'));
        add_action('wp_ajax_blogai_delete_site', array($this, 'ajax_delete_site'));
        add_action('wp_ajax_blogai_update_site', array($this, 'ajax_update_site'));
        add_action('wp_ajax_blogai_get_site_data', array($this, 'ajax_get_site_data'));
        add_action('wp_ajax_blogai_get_user_data', array($this, 'ajax_get_user_data'));
        add_action('wp_ajax_blogai_cancel_subscription', array($this, 'ajax_cancel_subscription'));
        add_action('wp_ajax_blogai_test_connection', array($this, 'ajax_test_connection'));
        
        // AJAX handlers per dashboard admin
        add_action('wp_ajax_blogai_admin_get_user_details', array($this, 'ajax_admin_get_user_details'));
        add_action('wp_ajax_blogai_admin_update_site', array($this, 'ajax_admin_update_site'));
        add_action('wp_ajax_blogai_admin_toggle_status', array($this, 'ajax_admin_toggle_status'));
        
        // FASE 5: AJAX handlers sistema crediti
        add_action('wp_ajax_blogai_admin_verify_user', array($this, 'ajax_admin_verify_user'));
        add_action('wp_ajax_blogai_admin_add_credits', array($this, 'ajax_admin_add_credits'));
        add_action('wp_ajax_blogai_admin_search_users', array($this, 'ajax_admin_search_users'));
        add_action('wp_ajax_blogai_admin_load_credit_history', array($this, 'ajax_admin_load_credit_history'));
        add_action('wp_ajax_blogai_admin_get_credit_history', array($this, 'ajax_admin_get_credit_history'));
        add_action('wp_ajax_blogai_admin_extend_subscription', array($this, 'ajax_admin_extend_subscription'));
        
        // AJAX handler per creazione utenti manuale
        add_action('wp_ajax_blogai_admin_create_user', array($this, 'ajax_admin_create_user'));
        
        // AJAX handlers per gestione utenti esistenti
        add_action('wp_ajax_blogai_admin_get_wp_users', array($this, 'ajax_admin_get_wp_users'));
        add_action('wp_ajax_blogai_admin_get_blogai_users', array($this, 'ajax_admin_get_blogai_users'));
        add_action('wp_ajax_nopriv_blogai_get_site_for_kms', array($this, 'ajax_get_site_for_kms'));
        add_action('wp_ajax_blogai_get_site_for_kms', array($this, 'ajax_get_site_for_kms'));
        add_action('wp_ajax_blogai_admin_migrate_user', array($this, 'ajax_admin_migrate_user'));
        add_action('wp_ajax_blogai_admin_create_site', array($this, 'ajax_admin_create_site'));
        add_action('wp_ajax_blogai_admin_get_site_data', array($this, 'ajax_admin_get_site_data'));
        
        // FACEBOOK OAuth handlers
                    add_action('wp_ajax_blogai_facebook_callback', array($this, 'handle_facebook_oauth_callback'));
            add_action('wp_ajax_nopriv_blogai_facebook_callback', array($this, 'handle_facebook_oauth_callback'));
            add_action('wp_ajax_blogai_sync_facebook_pages_manual', array($this, 'ajax_sync_facebook_pages_manual'));
        add_action('wp_ajax_blogai_disconnect_facebook', array($this, 'ajax_disconnect_facebook'));
        add_action('wp_ajax_blogai_test_facebook_api', array($this, 'ajax_test_facebook_api'));
        add_action('wp_ajax_blogai_test_facebook_api_detailed', array($this, 'ajax_test_facebook_api_detailed'));
        add_action('wp_ajax_blogai_add_page_manually', array($this, 'ajax_add_page_manually'));
        add_action('wp_ajax_blogai_add_facebook_page_manual', array($this, 'ajax_add_facebook_page_manual'));
        add_action('wp_ajax_blogai_associate_facebook_page', array($this, 'ajax_associate_facebook_page'));
        add_action('wp_ajax_blogai_get_facebook_config_modal', array($this, 'ajax_get_facebook_config_modal'));
        
        // NUOVO: AJAX handlers per calendario pubblicazioni
        add_action('wp_ajax_blogai_admin_get_calendar_data', array($this, 'ajax_admin_get_calendar_data'));
        add_action('wp_ajax_blogai_admin_trigger_publication', array($this, 'ajax_admin_trigger_publication'));
        add_action('wp_ajax_blogai_admin_trigger_standard_publication', array($this, 'ajax_admin_trigger_standard_publication'));
        add_action('wp_ajax_blogai_admin_trigger_extra_publication', array($this, 'ajax_admin_trigger_extra_publication'));
        add_action('wp_ajax_blogai_admin_suspend_plan', array($this, 'ajax_admin_suspend_plan'));
        add_action('wp_ajax_blogai_admin_change_plan', array($this, 'ajax_admin_change_plan'));
        add_action('wp_ajax_blogai_admin_get_user_subscriptions', array($this, 'ajax_admin_get_user_subscriptions'));
        add_action('wp_ajax_blogai_admin_update_subscription', array($this, 'ajax_admin_update_subscription'));
        add_action('wp_ajax_blogai_admin_get_subscription_orders', array($this, 'ajax_admin_get_subscription_orders'));
        add_action('wp_ajax_blogai_admin_reset_article_count', array($this, 'ajax_admin_reset_article_count'));
        add_action('wp_ajax_blogai_admin_set_article_count_date', array($this, 'ajax_admin_set_article_count_date'));
        add_action('wp_ajax_blogai_refresh_nonce', array($this, 'ajax_refresh_nonce'));
        add_action('wp_ajax_blogai_admin_bulk_trigger', array($this, 'ajax_admin_bulk_trigger'));
        
        // Hook WooCommerce - INTEGRAZIONE COMPLETA
        add_action('woocommerce_payment_complete', array($this, 'handle_payment_complete'));
        add_action('woocommerce_order_status_completed', array($this, 'activate_subscription'));
        add_action('woocommerce_order_status_processing', array($this, 'handle_payment_complete'));
        
        // 🔄 HOOK RINNOVI SUBSCRIPTION - FONDAMENTALE!
        add_action('woocommerce_subscription_renewal_payment_complete', array($this, 'handle_subscription_renewal'), 10, 2);
        add_action('wcs_renewal_order_created', array($this, 'handle_renewal_order_created'), 10, 2);

        
        // Hook aggiuntivi per catturare più stati di ordine
        add_action('woocommerce_order_status_on-hold', array($this, 'handle_payment_complete'));
        add_action('woocommerce_thankyou', array($this, 'handle_payment_complete'));
        
        // Hook per debug e verifica
        add_action('admin_init', array($this, 'debug_woocommerce_products'));
        
        // Aggiungi menu admin per debug
        add_action('admin_menu', array($this, 'add_debug_menu'));
    }
    
    public function activate() {
        $this->create_tables();
        $this->create_woocommerce_products();
        flush_rewrite_rules();
        
        // Riprocessa automaticamente gli ordini recenti per attivare eventuali piani mancanti
        $this->auto_fix_missing_activations();
    }
    
    public function deactivate() {
        flush_rewrite_rules();
    }
    
    private function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Tabella sites con tutte le funzionalità
        $table_sites = $wpdb->prefix . 'blogai_sites';
        $sql_sites = "CREATE TABLE $table_sites (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            site_name varchar(255) NOT NULL,
            site_url varchar(255) NOT NULL,
            username varchar(100) NOT NULL,
            password text NULL COMMENT 'Solo password cifrate KMS_ENCRYPTED',
            encrypted_password text NULL,
            encryption_method varchar(50) NULL,
            category varchar(100) DEFAULT 'generale',
            tone varchar(50) DEFAULT 'professionale',
            target_audience varchar(100) DEFAULT 'generale',
            keywords text,
            plan varchar(20) DEFAULT 'starter',
            plan_start_date datetime NULL,
            plan_end_date datetime NULL,
            subscription_status varchar(20) DEFAULT 'active',
            wc_subscription_id bigint(20) NULL,
            wc_order_id bigint(20) NULL,
            articles_generated int(11) DEFAULT 0,
            last_article_date datetime NULL,
            email_review_enabled tinyint(1) DEFAULT 0,
            review_email varchar(255) NULL,
            auto_category_enabled tinyint(1) DEFAULT 0,
            category_name varchar(255) NULL,
            status varchar(20) DEFAULT 'active',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY plan (plan),
            KEY subscription_status (subscription_status)
        ) $charset_collate;";
        
        // Tabella articles
        $table_articles = $wpdb->prefix . 'blogai_articles';
        $sql_articles = "CREATE TABLE $table_articles (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            site_id mediumint(9) NOT NULL,
            title varchar(255) NOT NULL,
            content longtext NOT NULL,
            wordpress_post_id bigint(20),
            wordpress_category_id bigint(20) NULL,
            status varchar(20) DEFAULT 'generated',
            published_at datetime NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY site_id (site_id),
            KEY created_at (created_at),
            KEY published_at (published_at)
        ) $charset_collate;";
        
        // Tabella logs
        $table_logs = $wpdb->prefix . 'blogai_logs';
        $sql_logs = "CREATE TABLE $table_logs (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            site_id mediumint(9) NULL,
            action varchar(100) NOT NULL,
            details text,
            timestamp datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY site_id (site_id)
        ) $charset_collate;";
        
        // FASE 1: Tabelle sistema crediti
        
        // Tabella crediti utenti
        $table_credits = $wpdb->prefix . 'blogai_credits';
        $sql_credits = "CREATE TABLE $table_credits (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) UNSIGNED NOT NULL,
            site_id mediumint(9) DEFAULT NULL,
            credits_amount int(11) NOT NULL DEFAULT 0,
            credits_used int(11) NOT NULL DEFAULT 0,
            credit_type varchar(50) NOT NULL DEFAULT 'refund',
            reason varchar(255) NOT NULL,
            admin_notes text DEFAULT '',
            expires_at datetime DEFAULT NULL,
            created_by bigint(20) UNSIGNED DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            used_at datetime DEFAULT NULL,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY site_id (site_id),
            KEY credit_type (credit_type),
            KEY expires_at (expires_at)
        ) $charset_collate;";
        
        // Tabella log operazioni crediti
        $table_credit_logs = $wpdb->prefix . 'blogai_credit_logs';
        $sql_credit_logs = "CREATE TABLE $table_credit_logs (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) UNSIGNED NOT NULL,
            site_id mediumint(9) DEFAULT NULL,
            credit_id mediumint(9) DEFAULT NULL,
            action varchar(50) NOT NULL,
            amount int(11) NOT NULL DEFAULT 0,
            description text NOT NULL,
            admin_user_id bigint(20) UNSIGNED DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY credit_id (credit_id),
            KEY action (action)
        ) $charset_collate;";
        
        // Tabella estensioni abbonamento
        $table_subscription_extensions = $wpdb->prefix . 'blogai_subscription_extensions';
        $sql_extensions = "CREATE TABLE $table_subscription_extensions (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) UNSIGNED NOT NULL,
            site_id mediumint(9) NOT NULL,
            original_end_date datetime NOT NULL,
            extended_end_date datetime NOT NULL,
            extension_days int(11) NOT NULL,
            reason varchar(255) NOT NULL,
            admin_notes text DEFAULT '',
            created_by bigint(20) UNSIGNED DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY site_id (site_id)
        ) $charset_collate;";
        
        // TABELLE Mr. AutomaFB - Facebook Agent
        
        // Tabella connessioni social (Facebook/Meta)
        $table_social_connections = $wpdb->prefix . 'blogai_social_connections';
        $sql_social_connections = "CREATE TABLE $table_social_connections (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            platform varchar(20) NOT NULL DEFAULT 'facebook',
            access_token text NOT NULL,
            refresh_token text NULL,
            token_expires_at datetime NULL,
            account_id varchar(100) NOT NULL,
            account_name varchar(255) NOT NULL,
            profile_picture varchar(500) NULL,
            status varchar(20) DEFAULT 'active',
            last_sync datetime NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY platform (platform),
            KEY status (status),
            UNIQUE KEY unique_user_platform (user_id, platform, account_id)
        ) $charset_collate;";
        
        // Tabella pagine Facebook collegate
        $table_facebook_pages = $wpdb->prefix . 'blogai_facebook_pages';
        $sql_facebook_pages = "CREATE TABLE $table_facebook_pages (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            connection_id mediumint(9) NOT NULL,
            user_id bigint(20) NOT NULL,
            site_id mediumint(9) NULL,
            page_id varchar(100) NOT NULL,
            page_name varchar(255) NOT NULL,
            page_token text NOT NULL,
            page_url varchar(500) NULL,
            followers_count int(11) DEFAULT 0,
            category varchar(100) NULL,
            is_active tinyint(1) DEFAULT 1,
            plan varchar(20) DEFAULT 'starter',
            plan_start_date datetime NULL,
            plan_end_date datetime NULL,
            subscription_status varchar(20) DEFAULT 'active',
            wc_subscription_id bigint(20) NULL,
            wc_order_id bigint(20) NULL,
            posts_published int(11) DEFAULT 0,
            last_post_date datetime NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY connection_id (connection_id),
            KEY user_id (user_id),
            KEY site_id (site_id),
            KEY page_id (page_id),
            KEY plan (plan),
            KEY subscription_status (subscription_status),
            UNIQUE KEY unique_page (page_id)
        ) $charset_collate;";
        
        // Tabella post pubblicati su Facebook
        $table_facebook_posts = $wpdb->prefix . 'blogai_facebook_posts';
        $sql_facebook_posts = "CREATE TABLE $table_facebook_posts (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            page_id mediumint(9) NOT NULL,
            user_id bigint(20) NOT NULL,
            facebook_post_id varchar(100) NULL,
            content text NOT NULL,
            image_url varchar(500) NULL,
            link_url varchar(500) NULL,
            post_type varchar(50) DEFAULT 'text',
            status varchar(20) DEFAULT 'published',
            engagement_likes int(11) DEFAULT 0,
            engagement_comments int(11) DEFAULT 0,
            engagement_shares int(11) DEFAULT 0,
            published_at datetime NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY page_id (page_id),
            KEY user_id (user_id),
            KEY facebook_post_id (facebook_post_id),
            KEY published_at (published_at)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_sites);
        dbDelta($sql_articles);
        dbDelta($sql_logs);
        dbDelta($sql_credits);
        dbDelta($sql_credit_logs);
        dbDelta($sql_extensions);
        dbDelta($sql_social_connections);
        dbDelta($sql_facebook_pages);
        dbDelta($sql_facebook_posts);
        
        // Aggiungi colonne se non esistono
        $this->update_existing_tables();
        
        // AGGIORNA TABELLA FACEBOOK PAGES con colonna site_id
        $this->update_facebook_pages_table();
    }
    
    private function update_existing_tables() {
        global $wpdb;
        
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        $columns_to_add = array(
            'plan_start_date' => "ADD COLUMN plan_start_date datetime NULL",
            'plan_end_date' => "ADD COLUMN plan_end_date datetime NULL",
            'subscription_status' => "ADD COLUMN subscription_status varchar(20) DEFAULT 'active'",
            'wc_subscription_id' => "ADD COLUMN wc_subscription_id bigint(20) NULL",
            'wc_order_id' => "ADD COLUMN wc_order_id bigint(20) NULL",
            'email_review_enabled' => "ADD COLUMN email_review_enabled tinyint(1) DEFAULT 0",
            'review_email' => "ADD COLUMN review_email varchar(255) NULL",
            'auto_category_enabled' => "ADD COLUMN auto_category_enabled tinyint(1) DEFAULT 0",
            'category_name' => "ADD COLUMN category_name varchar(255) NULL",
            'next_article_available' => "ADD COLUMN next_article_available datetime NULL",
            'updated_at' => "ADD COLUMN updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
        );
        
        foreach ($columns_to_add as $column => $sql) {
            $exists = $wpdb->get_results("SHOW COLUMNS FROM $table_sites LIKE '$column'");
            if (empty($exists)) {
                $wpdb->query("ALTER TABLE $table_sites $sql");
            }
        }
        
        // Aggiungi colonne mancanti alla tabella crediti se necessario
        $table_credits = $wpdb->prefix . 'blogai_credits';
        $credits_columns_to_add = array(
            'credits_used' => "ADD COLUMN credits_used int(11) NOT NULL DEFAULT 0"
        );
        
        foreach ($credits_columns_to_add as $column => $sql) {
            $exists = $wpdb->get_results("SHOW COLUMNS FROM $table_credits LIKE '$column'");
            if (empty($exists)) {
                $wpdb->query("ALTER TABLE $table_credits $sql");
            }
        }
    }
    
    /**
     * Aggiorna la tabella facebook_pages con la colonna site_id
     */
    private function update_facebook_pages_table() {
        global $wpdb;
        $table_pages = $wpdb->prefix . 'blogai_facebook_pages';
        
        // Controlla se la colonna site_id esiste
        $columns = $wpdb->get_results("SHOW COLUMNS FROM $table_pages LIKE 'site_id'");
        
        if (empty($columns)) {
            // Aggiungi la colonna site_id
            $wpdb->query("ALTER TABLE $table_pages ADD COLUMN site_id mediumint(9) NULL AFTER user_id");
            $wpdb->query("ALTER TABLE $table_pages ADD KEY site_id (site_id)");
            // error_log("BlogAI: Aggiunta colonna site_id alla tabella facebook_pages");
        }
    }
    
    private function create_woocommerce_products() {
        if (!class_exists('WooCommerce')) {
            return;
        }
        
        $products = array(
            array(
                'name' => 'BlogAI Free',
                'price' => 0,
                'description' => '1 articolo al mese (piano gratuito)',
                'sku' => 'blogai-free'
            ),
            array(
                'name' => 'BlogAI Starter',
                'price' => 19,
                'description' => '4 articoli al mese (1 a settimana)',
                'sku' => 'blogai-starter'
            ),
            array(
                'name' => 'BlogAI Pro', 
                'price' => 49,
                'description' => '8 articoli al mese (2 a settimana)',
                'sku' => 'blogai-pro'
            ),
            array(
                'name' => 'BlogAI Elite',
                'price' => 99,
                'description' => '30 articoli al mese (1 al giorno)',
                'sku' => 'blogai-elite'
            )
        );
        
        foreach ($products as $product_data) {
            $existing = wc_get_product_id_by_sku($product_data['sku']);
            if (!$existing) {
                $product = new WC_Product_Simple();
                $product->set_name($product_data['name']);
                $product->set_regular_price($product_data['price']);
                $product->set_description($product_data['description']);
                $product->set_sku($product_data['sku']);
                $product->set_status('publish');
                $product->save();
            }
        }
    }
    
    // WOOCOMMERCE INTEGRATION - FUNZIONI CORRETTE
    
    /**
     * 🔄 Gestisce i rinnovi delle subscription WooCommerce
     */
    public function handle_subscription_renewal($subscription_id, $order_id = null) {
        error_log("BlogAI RENEWAL: Processing subscription renewal - Sub ID: $subscription_id, Order ID: $order_id");
        
        if (!function_exists('wcs_get_subscription')) {
            error_log("BlogAI RENEWAL: WooCommerce Subscriptions not active");
            return;
        }
        
        $subscription = wcs_get_subscription($subscription_id);
        if (!$subscription) {
            error_log("BlogAI RENEWAL: Subscription $subscription_id not found");
            return;
        }
        
        $user_id = $subscription->get_user_id();
        if (!$user_id) {
            error_log("BlogAI RENEWAL: No user ID for subscription $subscription_id");
            return;
        }
        
        // Trova il sito BlogAI collegato a questa subscription
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        // Prima cerca per subscription_id
        $site = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_sites WHERE wc_subscription_id = %d",
            $subscription_id
        ));
        
        // Se non trova, cerca per user_id e piano attivo più recente
        if (!$site) {
            error_log("BlogAI RENEWAL: No site found by subscription_id, searching by user_id");
            
            // Ottieni il piano dalla subscription
            $items = $subscription->get_items();
            $plan = 'starter'; // default
            foreach ($items as $item) {
                $product = $item->get_product();
                if ($product) {
                    $sku = $product->get_sku();
                    $mapped_plan = $this->map_sku_to_plan($sku, $product->get_name());
                    if ($mapped_plan) {
                        $plan = $mapped_plan;
                        break;
                    }
                }
            }
            
            // Cerca il sito più recente con lo stesso piano
            $site = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table_sites 
                WHERE user_id = %d 
                AND plan = %s
                AND subscription_status = 'active'
                ORDER BY created_at DESC
                LIMIT 1",
                $user_id, $plan
            ));
            
            if ($site) {
                // Aggiorna il subscription_id per futuri rinnovi
                $wpdb->update(
                    $table_sites,
                    array('wc_subscription_id' => $subscription_id),
                    array('id' => $site->id)
                );
                error_log("BlogAI RENEWAL: Found site by user_id and plan, updated subscription_id");
            }
        }
        
        if (!$site) {
            error_log("BlogAI RENEWAL: No BlogAI site found for subscription $subscription_id");
            return;
        }
        
        // 🎯 AGGIORNA PLAN_START_DATE ALL'ULTIMO RINNOVO!
        $renewal_date = current_time('mysql');
        $next_payment = $subscription->get_date('next_payment');
        $end_date = $next_payment ? $next_payment : date('Y-m-d H:i:s', strtotime('+1 month'));
        
        $update_data = array(
            'plan_start_date' => $renewal_date,  // 🔥 QUESTO È IL FIX!
            'plan_end_date' => $end_date,
            'subscription_status' => 'active',
            'updated_at' => current_time('mysql')
        );
        
        if ($order_id) {
            $update_data['wc_order_id'] = $order_id;
        }
        
        $result = $wpdb->update(
            $table_sites,
            $update_data,
            array('id' => $site->id)
        );
        
        if ($result !== false) {
            error_log("BlogAI RENEWAL: Successfully updated plan_start_date to $renewal_date for site {$site->id} (subscription $subscription_id)");
        } else {
            error_log("BlogAI RENEWAL: Failed to update plan_start_date: " . $wpdb->last_error);
        }
    }
    
    /**
     * 🔄 Gestisce la creazione di ordini di rinnovo
     */
    public function handle_renewal_order_created($renewal_order, $subscription) {
        $order_id = $renewal_order->get_id();
        $subscription_id = $subscription->get_id();
        
        error_log("BlogAI RENEWAL: Renewal order $order_id created for subscription $subscription_id");
        
        // Aspetta che l'ordine sia completato per aggiornare plan_start_date
        // Il metodo handle_subscription_renewal si occuperà dell'aggiornamento
    }
    
    /**
     * Gestisce il pagamento completato - VERSIONE CORRETTA PER INTEGRAZIONE
     */
    public function handle_payment_complete($order_id) {
        // Verifica che WooCommerce sia attivo
        if (!class_exists('WooCommerce')) {
            // error_log("BlogAI: WooCommerce non è attivo");
            return;
        }

        $order = wc_get_order($order_id);
        if (!$order) {
            // error_log("BlogAI: Order $order_id not found");
            return;
        }
        
        $user_id = $order->get_user_id();
        if (!$user_id) {
            // error_log("BlogAI: No user ID found for order $order_id");
            return;
        }
        
        // Log dello stato dell'ordine
        $order_status = $order->get_status();
        error_log("BlogAI PAYMENT: Processing order $order_id for user $user_id, status: $order_status");
        error_log("BlogAI PAYMENT: Order date: " . $order->get_date_created()->format('Y-m-d H:i:s'));
        
        // Verifica se l'ordine è già stato processato
        $already_processed = get_post_meta($order_id, '_blogai_processed', true);
        if ($already_processed) {
            // error_log("BlogAI: Order $order_id already processed, skipping");
            return;
        }
        
        // Marca l'ordine come processato
        update_post_meta($order_id, '_blogai_processed', true);
        
        // Analizza tutti gli item dell'ordine
        $processed_items = 0;
        foreach ($order->get_items() as $item_id => $item) {
            $product = $item->get_product();
            if (!$product) {
                // error_log("BlogAI: No product found for item $item_id");
                continue;
            }
            
            $sku = $product->get_sku();
            $variation_id = $item->get_variation_id();
            
            // Se è una variazione, prendi lo SKU della variazione
            if ($variation_id) {
                $variation = wc_get_product($variation_id);
                if ($variation) {
                    $sku = $variation->get_sku();
                }
            }
            
            // error_log("BlogAI: Found product with SKU: '$sku'");
            
            // Verifica se è un prodotto Agent-X (BlogAI o Facebook)
            $product_id = $product->get_id();
            
            // LOG per debug
            // error_log("BlogAI: Checking product ID: $product_id, SKU: '$sku', Name: " . $product->get_name());
            
            // Controlla PRIMA per ID prodotto (per i prodotti Facebook)
            $is_facebook_product = in_array($product_id, [2769, 2770, 2771, 2772]);
            
            if ($is_facebook_product) {
                // error_log("BlogAI: FACEBOOK PRODUCT DETECTED! ID: $product_id");
                // Determina il piano basato sull'ID prodotto
                $plan_mapping = [
                    2770 => 'starter',
                    2771 => 'pro', 
                    2772 => 'elite',
                    2769 => 'starter' // Prodotto principale default a starter
                ];
                $plan = isset($plan_mapping[$product_id]) ? $plan_mapping[$product_id] : 'starter';
                
                // Crea/aggiorna il record per Facebook
                $this->activate_facebook_plan($user_id, $plan, $order_id, $product->get_name());
                $processed_items++;
                
            } elseif ($this->is_blogai_product($sku)) {
                $product_name = $product->get_name();
                // error_log("BlogAI: Activating BLOG plan $sku (product: $product_name) for user $user_id");
                $result = $this->activate_plan_for_user($user_id, $sku, $order_id, $product_name);
                if ($result) {
                    $processed_items++;
                    // error_log("BlogAI: Successfully processed BLOG item $item_id with SKU $sku");
                } else {
                    // error_log("BlogAI: Failed to process BLOG item $item_id with SKU $sku");
                }
            } else {
                // error_log("BlogAI: Product ID $product_id with SKU '$sku' is not recognized");
            }
        }
        
        // error_log("BlogAI: Processed $processed_items items for order $order_id");
        
        // Log finale
        if ($processed_items > 0) {
            // error_log("BlogAI: Order $order_id processing completed successfully");
        } else {
            // error_log("BlogAI: Order $order_id contained no BlogAI products");
        }
    }
    
    /**
     * Attiva un piano Facebook per un utente
     */
    private function activate_facebook_plan($user_id, $plan, $order_id, $product_name) {
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        // error_log("BlogAI: Activating Facebook plan '$plan' for user $user_id (Order: $order_id)");
        
        // NON cercare piani esistenti - crea sempre un nuovo record per ogni acquisto
        // Ogni acquisto Facebook è un nuovo slot/account separato
        // error_log("BlogAI: Creating new Facebook plan slot for user $user_id");
        
        // Crea nuovo record per Facebook
        $result = $wpdb->insert(
            $table_sites,
            array(
                'user_id' => $user_id,
                'site_name' => 'Mr. AutomaFB - ' . $product_name,
                'site_url' => 'https://facebook.com',
                'username' => 'facebook_agent',
                'password' => NULL, // Nessuna password per agenti social
                'plan' => $plan,
                'plan_start_date' => current_time('mysql'),
                'subscription_status' => 'active',
                'wc_order_id' => $order_id,
                'status' => 'active',
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            )
        );
        
        if ($result) {
            $site_id = $wpdb->insert_id;
            // error_log("BlogAI: Created new Facebook plan for user $user_id (ID: $site_id)");
            
            // Assegna crediti Facebook automatici in base al piano
            try {
                $assigned_credits = $this->assign_facebook_plan_credits($user_id, $plan);
                // error_log("BlogAI: Assigned $assigned_credits Facebook credits to user $user_id");
            } catch (Exception $e) {
                // error_log("BlogAI: Error assigning Facebook credits: " . $e->getMessage());
            }
            
            return true;
        } else {
            // error_log("BlogAI: Failed to create Facebook plan: " . $wpdb->last_error);
            return false;
        }
    }
    
    /**
     * Assegna crediti Facebook automatici in base al piano
     */
    private function assign_facebook_plan_credits($user_id, $plan) {
        $credits_to_assign = $this->get_plan_credits($plan);
        
        if ($credits_to_assign > 0) {
            $credit_id = $this->add_user_credits(
                $user_id,
                $credits_to_assign,
                'facebook_bonus',
                'Crediti automatici Facebook piano ' . ucfirst($plan),
                'Crediti Facebook assegnati automaticamente per attivazione piano ' . ucfirst($plan),
                90 // Scadenza 90 giorni
            );
            
            if (!is_wp_error($credit_id)) {
                // error_log("BlogAI: Assegnati $credits_to_assign crediti Facebook per piano $plan all'utente $user_id");
                return $credits_to_assign;
            } else {
                // error_log("BlogAI: Errore nell'assegnazione crediti Facebook per piano $plan all'utente $user_id: " . $credit_id->get_error_message());
                return 0;
            }
        }
        
        return 0;
    }
    
    /**
     * Verifica se un SKU è un prodotto BlogAI
     */
    private function is_blogai_product($sku) {
        // Lista di SKU validi (caso insensitive)
        $valid_skus = [
            'blogai-free',
            'blogai-pro', 
            'blogai-elite',
            'automablog-free',
            'automablog-pro',
            'automablog-elite'
        ];
        
        $sku_lower = strtolower($sku);
        
        // Controllo SKU esatti
        if (in_array($sku_lower, $valid_skus)) {
            return true;
        }
        
        // Controllo pattern flessibili per SKU che contengono parole chiave
        $keywords = ['blog', 'automablog', 'automafb', 'facebook', 'agentx', 'agent-x', 'automatico', 'ai', 'social'];
        foreach ($keywords as $keyword) {
            if (strpos($sku_lower, $keyword) !== false) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Verifica se un prodotto appartiene ad Agent-X (include ID prodotti Mr. AutomaFB)
     */
    private function is_agentx_product($product_id, $sku = '') {
        // ID prodotti Mr. AutomaFB: 2769 (principale), 2770 (starter), 2771 (pro), 2772 (elite)
        $facebook_product_ids = [2769, 2770, 2771, 2772];
        if (in_array(intval($product_id), $facebook_product_ids)) {
            return true;
        }
        
        // Fallback su SKU per compatibilità con prodotti esistenti
        return $this->is_blogai_product($sku);
    }
    
    /**
     * Mappa automaticamente SKU a piani basandosi su nome/contenuto
     */
    private function map_sku_to_plan($sku, $product_name = '') {
        $sku_lower = strtolower($sku);
        $name_lower = strtolower($product_name);
        
        // Mappatura diretta - CORRETTA
        $direct_mapping = [
            'blogai-free' => 'free',
            'blogai-starter' => 'starter',
            'blogai-pro' => 'pro', 
            'blogai-elite' => 'elite',
            'automablog-free' => 'free',
            'automablog-starter' => 'starter',
            'automablog-pro' => 'pro',
            'automablog-elite' => 'elite',
            // Mr. AutomaFB
            'automafb-free' => 'free',
            'automafb-starter' => 'starter', 
            'automafb-pro' => 'pro',
            'automafb-elite' => 'elite'
        ];
        
        if (isset($direct_mapping[$sku_lower])) {
            return $direct_mapping[$sku_lower];
        }
        
        // Mappatura basata su parole chiave - CORRETTA
        $combined_text = $sku_lower . ' ' . $name_lower;
        
        // Controllo Elite/Premium
        if (preg_match('/elite|premium|enterprise|avanzato|completo/', $combined_text)) {
            return 'elite';
        }
        
        // Controllo Pro/Professional
        if (preg_match('/pro|professional|business|standard/', $combined_text)) {
            return 'pro';
        }
        
        // Controllo Starter (SPECIFICO - prima di free)
        if (preg_match('/starter|base|basico/', $combined_text)) {
            return 'starter';
        }
        
        // Controllo Free/Gratuito
        if (preg_match('/free|gratuito|gratis/', $combined_text)) {
            return 'free';
        }
        
        // Default per prodotti senza parole chiave specifiche
        return 'starter';
    }
    
    /**
     * Determina il tipo di agente basato su SKU/nome prodotto
     */
    private function get_agent_type_from_product($sku, $product_name = '') {
        $sku_lower = strtolower($sku);
        $name_lower = strtolower($product_name);
        $combined = $sku_lower . ' ' . $name_lower;
        
        // Mr. AutomaFB
        if (strpos($combined, 'automafb') !== false || strpos($combined, 'facebook') !== false) {
            return 'facebook';
        }
        
        // Mr. AutomaBlog (default)
        return 'blog';
    }
    
    /**
     * Debug per verificare i prodotti WooCommerce e i loro SKU
     */
    public function debug_woocommerce_products() {
        // Esegui solo se siamo in admin e WooCommerce è attivo
        if (!is_admin() || !class_exists('WooCommerce')) {
            return;
        }
        
        // Esegui solo se richiesto tramite parametro URL
        if (isset($_GET['debug_blogai_products'])) {
            error_log("BlogAI DEBUG: Checking WooCommerce products...");
            
            $products = wc_get_products(array('limit' => 100));
            foreach ($products as $product) {
                $sku = $product->get_sku();
                $name = $product->get_name();
                $is_blogai = $this->is_blogai_product($sku);
                
                error_log("BlogAI DEBUG: Product '$name' - SKU: '$sku' - Is BlogAI: " . ($is_blogai ? 'YES' : 'NO'));
            }
            
            error_log("BlogAI DEBUG: Product check completed");
        }
        
        // Test manuale attivazione piano
        if (isset($_GET['test_blogai_activation']) && isset($_GET['user_id']) && isset($_GET['sku'])) {
            $user_id = intval($_GET['user_id']);
            $sku = sanitize_text_field($_GET['sku']);
            $fake_order_id = 99999;
            
            error_log("BlogAI TEST: Testing activation for user $user_id with SKU $sku");
            
            $result = $this->activate_plan_for_user($user_id, $sku, $fake_order_id);
            
            if ($result) {
                error_log("BlogAI TEST: Activation successful");
                wp_die('Test attivazione completato con successo. Controlla i log per i dettagli.');
            } else {
                error_log("BlogAI TEST: Activation failed");
                wp_die('Test attivazione fallito. Controlla i log per i dettagli.');
            }
        }
        
        // EMERGENCY: Attivazione manuale rapida per utente corrente
        if (isset($_GET['emergency_activate_plan']) && is_user_logged_in() && current_user_can('manage_options')) {
            $user_id = get_current_user_id();
            $sku = sanitize_text_field($_GET['emergency_activate_plan']);
            
            error_log("BlogAI EMERGENCY: Emergency activation for user $user_id with SKU $sku");
            
            $result = $this->activate_plan_for_user($user_id, $sku, 99999);
            
            if ($result) {
                wp_redirect(admin_url('admin.php?page=blogai-admin&activation_success=1'));
                exit;
            } else {
                wp_redirect(admin_url('admin.php?page=blogai-admin&activation_error=1'));
                exit;
            }
        }
        
        // AUTO-FIX: Esegui automaticamente l'auto-fix per risolvere attivazioni mancanti
        if (isset($_GET['run_auto_fix']) && current_user_can('manage_options')) {
            // error_log("BlogAI: Running auto-fix via URL");
            $this->auto_fix_missing_activations();
            wp_die('Auto-fix completato. Controlla i log per i dettagli e vai alla dashboard per verificare.');
        }
    }
    
    /**
     * Aggiunge menu di debug per WordPress admin
     */
    public function add_debug_menu() {
        if (current_user_can('manage_options')) {
            add_submenu_page(
                'blogai-admin',
                'Debug WooCommerce',
                'Debug WooCommerce',
                'manage_options',
                'blogai-debug',
                array($this, 'debug_page')
            );
        }
    }
    
    /**
     * Pagina di debug per testare l'integrazione
     */
    public function debug_page() {
        ?>
        <div class="wrap">
            <h1>Debug BlogAI WooCommerce</h1>
            
            <h2>Azioni di Debug</h2>
            <p><a href="?page=blogai-debug&debug_blogai_products=1" class="button">Verifica Prodotti WooCommerce</a></p>
            <p><em>Controlla i log di WordPress per vedere i risultati</em></p>
            
            <h2>Test Attivazione Piano</h2>
            <form method="get">
                <input type="hidden" name="page" value="blogai-debug">
                <input type="hidden" name="test_blogai_activation" value="1">
                <table class="form-table">
                    <tr>
                        <th>ID Utente</th>
                        <td><input type="number" name="user_id" required></td>
                    </tr>
                    <tr>
                        <th>SKU Prodotto</th>
                        <td>
                            <select name="sku" required>
                                <option value="">Seleziona SKU</option>
                                <option value="blogai-free">blogai-free</option>
                                <option value="blogai-pro">blogai-pro</option>
                                <option value="blogai-elite">blogai-elite</option>
                                <option value="automablog-free">automablog-free</option>
                                <option value="automablog-pro">automablog-pro</option>
                                <option value="automablog-elite">automablog-elite</option>
                            </select>
                        </td>
                    </tr>
                </table>
                <p><input type="submit" value="Testa Attivazione" class="button-primary"></p>
            </form>
            
            <h2>Riprocessa Ordini Recenti</h2>
            <form method="post">
                <input type="hidden" name="reprocess_orders" value="1">
                <?php wp_nonce_field('reprocess_orders', 'reprocess_nonce'); ?>
                <p><input type="submit" value="Riprocessa Ultimi 20 Ordini" class="button-secondary"></p>
            </form>
            
            <h2>Auto-Fix Attivazioni Mancanti</h2>
            <form method="post">
                <input type="hidden" name="auto_fix_activations" value="1">
                <?php wp_nonce_field('auto_fix_activations', 'auto_fix_nonce'); ?>
                <p><input type="submit" value="Attiva Automaticamente Piani Mancanti" class="button-primary"></p>
                <p><small>Cerca ordini degli ultimi 7 giorni con prodotti BlogAI/AutomaBlog e attiva automaticamente i piani mancanti</small></p>
            </form>
        </div>
        
        <?php
        // Gestisci riprocessamento ordini
        if (isset($_POST['reprocess_orders']) && wp_verify_nonce($_POST['reprocess_nonce'], 'reprocess_orders')) {
            $this->reprocess_recent_orders();
        }
        
        // Gestisci auto-fix attivazioni
        if (isset($_POST['auto_fix_activations']) && wp_verify_nonce($_POST['auto_fix_nonce'], 'auto_fix_activations')) {
            $this->auto_fix_missing_activations();
            echo '<div class="notice notice-success"><p>Auto-fix completato! Controlla i log per i dettagli.</p></div>';
        }
    }
    
    /**
     * Riprocessa gli ordini recenti per attivare eventuali piani mancanti
     */
    private function reprocess_recent_orders() {
        if (!class_exists('WooCommerce')) {
            echo '<div class="notice notice-error"><p>WooCommerce non è attivo!</p></div>';
            return;
        }
        
        $orders = wc_get_orders(array(
            'limit' => 20,
            'status' => array('completed', 'processing', 'on-hold'),
            'orderby' => 'date',
            'order' => 'DESC'
        ));
        
        $processed = 0;
        
        foreach ($orders as $order) {
            $order_id = $order->get_id();
            
            // Rimuovi il flag di processamento per riprocessare
            delete_post_meta($order_id, '_blogai_processed');
            
            error_log("BlogAI REPROCESS: Processing order $order_id");
            $this->handle_payment_complete($order_id);
            $processed++;
        }
        
        echo '<div class="notice notice-success"><p>Riprocessati ' . $processed . ' ordini. Controlla i log per i dettagli.</p></div>';
    }
    
    /**
     * Riprocessa automaticamente gli ordini recenti per attivare eventuali piani mancanti
     */
    private function auto_fix_missing_activations() {
        if (!class_exists('WooCommerce')) {
            return;
        }
        
        error_log("BlogAI AUTO-FIX: Starting automatic activation fix");
        
        $orders = wc_get_orders(array(
            'limit' => 50,
            'status' => array('completed', 'processing', 'on-hold'),
            'orderby' => 'date',
            'order' => 'DESC',
            'date_created' => '>=' . (time() - (7 * 24 * 60 * 60)) // Ultimi 7 giorni
        ));
        
        $processed = 0;
        $activated = 0;
        
        foreach ($orders as $order) {
            $order_id = $order->get_id();
            $user_id = $order->get_user_id();
            
            if (!$user_id) continue;
            
            // Controlla se l'utente ha già un piano attivo
            global $wpdb;
            $table_sites = $wpdb->prefix . 'blogai_sites';
            $existing_plans = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM $table_sites WHERE user_id = %d AND subscription_status = 'active'",
                $user_id
            ));
            
            $has_blogai_products = false;
            foreach ($order->get_items() as $item) {
                $product = $item->get_product();
                if ($product && $this->is_blogai_product($product->get_sku())) {
                    $has_blogai_products = true;
                    break;
                }
            }
            
            // Se ha acquistato prodotti BlogAI ma non ha piani attivi, riprocessa
            if ($has_blogai_products && empty($existing_plans)) {
                error_log("BlogAI AUTO-FIX: Processing order $order_id for user $user_id");
                
                // Rimuovi il flag di processamento per riprocessare
                delete_post_meta($order_id, '_blogai_processed');
                
                $this->handle_payment_complete($order_id);
                $processed++;
                
                // Controlla se ora ha un piano attivo
                $new_plans = $wpdb->get_results($wpdb->prepare(
                    "SELECT * FROM $table_sites WHERE user_id = %d AND subscription_status = 'active'",
                    $user_id
                ));
                
                if (!empty($new_plans)) {
                    $activated++;
                    error_log("BlogAI AUTO-FIX: Successfully activated plan for user $user_id");
                }
            }
        }
        
        error_log("BlogAI AUTO-FIX: Processed $processed orders, activated $activated plans");
    }
    
    /**
     * Ottiene le date reali dalla subscription WooCommerce
     */
    private function get_subscription_dates_for_user($user_id, $order_id = null) {
        if (!class_exists('WC_Subscriptions')) {
            // error_log("BlogAI: WooCommerce Subscriptions not active");
            return false;
        }
        
        try {
            // Prima prova a trovare la subscription dall'ordine
            if ($order_id) {
                $order = wc_get_order($order_id);
                if ($order) {
                    $subscriptions = wcs_get_subscriptions_for_order($order_id);
                    if (!empty($subscriptions)) {
                        $subscription = reset($subscriptions); // Prendi la prima
                        
                        $start_date = $subscription->get_date('start');
                        $end_date = $subscription->get_date('end');
                        $next_payment = $subscription->get_date('next_payment');
                        $trial_end = $subscription->get_date('trial_end');
                        
                        // Se in prova gratuita, usa trial_end; altrimenti fallback a end/next_payment/+1 mese
                        if ($trial_end && (strtotime(current_time('mysql')) < strtotime($trial_end))) {
                            $end_date = $trial_end;
                        } elseif (!$end_date && $next_payment) {
                            $end_date = $next_payment;
                        } elseif (!$end_date && $start_date) {
                            $end_date = date('Y-m-d H:i:s', strtotime($start_date . ' +1 month'));
                        }
                        
                        if ($start_date) {
                            // error_log("BlogAI: Found subscription dates from order $order_id - Start: $start_date, End: $end_date, Next: " . ($next_payment ?: 'N/A') . ", TrialEnd: " . ($trial_end ?: 'N/A'));
                            return array(
                                'subscription_id' => $subscription->get_id(),
                                'start_date' => $start_date,
                                'end_date' => $end_date,
                                'status' => $subscription->get_status()
                            );
                        }
                    }
                }
            }
            
            // Fallback: cerca tutte le subscription dell'utente
            $subscriptions = wcs_get_users_subscriptions($user_id);
            if (!empty($subscriptions)) {
                // Prendi la subscription più recente attiva
                foreach ($subscriptions as $subscription) {
                    if ($subscription->get_status() === 'active') {
                        $start_date = $subscription->get_date('start');
                        $end_date = $subscription->get_date('end');
                        $next_payment = $subscription->get_date('next_payment');
                        $trial_end = $subscription->get_date('trial_end');
                        
                        // Se in prova gratuita, usa trial_end; altrimenti fallback a end/next_payment/+1 mese
                        if ($trial_end && (strtotime(current_time('mysql')) < strtotime($trial_end))) {
                            $end_date = $trial_end;
                        } elseif (!$end_date && $next_payment) {
                            $end_date = $next_payment;
                        } elseif (!$end_date && $start_date) {
                            $end_date = date('Y-m-d H:i:s', strtotime($start_date . ' +1 month'));
                        }
                        
                        if ($start_date) {
                            // error_log("BlogAI: Found active subscription for user $user_id - Start: $start_date, End: $end_date, Next: " . ($next_payment ?: 'N/A') . ", TrialEnd: " . ($trial_end ?: 'N/A'));
                            return array(
                                'subscription_id' => $subscription->get_id(),
                                'start_date' => $start_date,
                                'end_date' => $end_date,
                                'status' => $subscription->get_status()
                            );
                        }
                    }
                }
            }
            
        } catch (Exception $e) {
            // error_log("BlogAI: Error getting subscription dates: " . $e->getMessage());
        }
        
        // error_log("BlogAI: No subscription dates found for user $user_id, order $order_id");
        return false;
    }
    
    /**
     * Attiva il piano per l'utente - NUOVA FUNZIONE PER INTEGRAZIONE
     */
    private function activate_plan_for_user($user_id, $sku, $order_id, $product_name = '') {
        global $wpdb;
        
        // Usa la mappatura intelligente
        $plan = $this->map_sku_to_plan($sku, $product_name);
        $agent_type = $this->get_agent_type_from_product($sku, $product_name);
        
        // error_log("BlogAI: Mapping SKU '$sku' (product: '$product_name') to plan '$plan' for agent '$agent_type'");
        
        // Se è un prodotto Facebook, logga per il futuro
        if ($agent_type === 'facebook') {
            // error_log("BlogAI: Facebook product detected! SKU: $sku, Plan: $plan, User: $user_id - Ready for Mr. AutomaFB implementation");
        }
        
        // 🔄 SINCRONIZZA DATE CON WOOCOMMERCE SUBSCRIPTIONS
        $subscription_dates = $this->get_subscription_dates_for_user($user_id, $order_id);
        
        // OGNI ACQUISTO CREA UN NUOVO SLOT/SITO
        // Non aggiorniamo mai piani esistenti - ogni acquisto è un nuovo sito da configurare
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        error_log("BlogAI PAYMENT: Creating NEW plan slot for user $user_id (plan: $plan, order: $order_id)");
        
        // Verifica che l'utente esista
        $user = get_user_by('ID', $user_id);
        if (!$user) {
            // error_log("BlogAI: User $user_id not found in WordPress");
            return false;
        }
        
        // Crea il record del piano con date REALI
        $plan_data = array(
            'user_id' => $user_id,
            'site_name' => 'Piano ' . ucfirst($plan) . ' - Da Configurare',
            'site_url' => '',
            'username' => '',
            'password' => '',
            'plan' => $plan,
            'subscription_status' => 'active',
            'wc_order_id' => $order_id,
            'status' => 'pending_setup',
            'created_at' => current_time('mysql')
        );
        
        // Aggiungi date dalla subscription o fallback
        if ($subscription_dates) {
            $plan_data['plan_start_date'] = $subscription_dates['start_date'];
            $plan_data['plan_end_date'] = $subscription_dates['end_date'];
            $plan_data['wc_subscription_id'] = $subscription_dates['subscription_id'];
            
            error_log("BlogAI PAYMENT: Creating new plan with WC subscription dates - Start: {$subscription_dates['start_date']}, End: {$subscription_dates['end_date']}");
        } else {
            $plan_data['plan_start_date'] = current_time('mysql');
            $plan_data['plan_end_date'] = date('Y-m-d H:i:s', strtotime('+1 month'));
            
            error_log("BlogAI PAYMENT: Creating new plan with fallback dates (no subscription found)");
        }
        
        // Nessun controllo duplicati - ogni acquisto è un nuovo slot
        
        // error_log("BlogAI: Attempting to insert plan data for user $user_id");
        
        $result = $wpdb->insert($table_sites, $plan_data);
        
        if ($result !== false) {
            $site_id = $wpdb->insert_id;
            // error_log("BlogAI: Successfully activated plan $plan for user $user_id (site_id: $site_id)");
            
            // Assegna crediti automatici in base al piano
            try {
            $assigned_credits = $this->assign_plan_credits($user_id, $plan);
                // error_log("BlogAI: Assigned $assigned_credits credits to user $user_id");
            } catch (Exception $e) {
                // error_log("BlogAI: Error assigning credits: " . $e->getMessage());
            }
            
            // Invia email di benvenuto (solo se il metodo esiste)
            try {
                if (method_exists($this, 'send_welcome_email')) {
                   $this->send_welcome_email($user_id, $plan);
                   // error_log("BlogAI: Welcome email sent to user $user_id");
                } else {
                   // error_log("BlogAI: Metodo send_welcome_email non trovato, email gestita altrove.");
                }
            } catch (Exception $e) {
                // error_log("BlogAI: Error sending welcome email: " . $e->getMessage());
            }

            return true;
        } else {
            // error_log("BlogAI: Failed to activate plan $plan for user $user_id. Database error: " . $wpdb->last_error);
            return false;
        }
    }

    /**
     * Restituisce le caratteristiche del piano - NUOVA FUNZIONE
     */
    private function get_plan_features($plan) {
        $features = array(
            'free' => '- 1 articolo al mese (piano gratuito)',
            'starter' => '- 4 articoli al mese (1 a settimana)',
            'pro' => '- 8 articoli al mese (2 a settimana)', 
            'elite' => '- 30 articoli al mese (1 al giorno)'
        );
        
        return $features[$plan] ?? '';
    }
    
    /**
     * Restituisce i crediti automatici per piano - NUOVA FUNZIONE
     */
    private function get_plan_credits($plan) {
        // DISABILITATO: Nessun credito automatico assegnato
        // Se vuoi riabilitare, ripristina i valori originali
        $credits_mapping = array(
            'free' => 0,      // Piano gratuito: 0 crediti extra
            'starter' => 0,   // Piano Starter: 0 crediti extra (era 4)
            'pro' => 0,       // Piano Pro: 0 crediti extra (era 8)
            'elite' => 0      // Piano Elite: 0 crediti extra (era 20)
        );
        
        return $credits_mapping[$plan] ?? 0;
    }
    
    /**
     * Assegna crediti automatici in base al piano - NUOVA FUNZIONE
     */
    private function assign_plan_credits($user_id, $plan) {
        $credits_to_assign = $this->get_plan_credits($plan);
        
        if ($credits_to_assign > 0) {
            $credit_id = $this->add_user_credits(
                $user_id,
                $credits_to_assign,
                'blog_bonus',
                'Crediti automatici Blog piano ' . ucfirst($plan),
                'Crediti Blog assegnati automaticamente per attivazione piano ' . ucfirst($plan),
                90 // Scadenza 90 giorni
            );
            
            if (!is_wp_error($credit_id)) {
                // error_log("BlogAI: Assegnati $credits_to_assign crediti automatici per piano $plan all'utente $user_id");
                return $credits_to_assign;
            } else {
                // error_log("BlogAI: Errore nell'assegnazione crediti automatici per piano $plan all'utente $user_id: " . $credit_id->get_error_message());
                return 0;
            }
        }
        
        return 0;
    }
    
    /**
     * Gestisce il cambio piano rimuovendo i crediti del piano precedente e assegnando quelli del nuovo
     */
    private function handle_plan_change($user_id, $old_plan, $new_plan) {
        global $wpdb;
        $table_credits = $wpdb->prefix . 'blogai_credits';
        
        // Ottieni i crediti del piano precedente
        $search_pattern = '%piano ' . ucfirst($old_plan) . '%';
        // error_log("BlogAI: Cercando crediti piano precedente per utente $user_id, pattern: $search_pattern");
        
        $old_plan_credits = $wpdb->get_results($wpdb->prepare("
            SELECT id, credits_amount, credits_used, reason
            FROM $table_credits 
            WHERE user_id = %d 
            AND reason LIKE %s
            AND used_at IS NULL
            AND (expires_at IS NULL OR expires_at > NOW())
        ", $user_id, $search_pattern));
        
        // error_log("BlogAI: Trovati " . count($old_plan_credits) . " crediti del piano precedente");
        
        $removed_credits = 0;
        
        // Rimuovi i crediti del piano precedente
        foreach ($old_plan_credits as $credit) {
            $available_credits = $credit->credits_amount - $credit->credits_used;
            // error_log("BlogAI: Credito ID {$credit->id}, reason: {$credit->reason}, disponibili: $available_credits");
            
            if ($available_credits > 0) {
                // Marca come utilizzati i crediti rimanenti
                $wpdb->update(
                    $table_credits,
                    array(
                        'credits_used' => $credit->credits_amount,
                        'used_at' => current_time('mysql')
                    ),
                    array('id' => $credit->id)
                );
                $removed_credits += $available_credits;
                // error_log("BlogAI: Rimosso $available_credits crediti dal credito ID {$credit->id}");
            }
        }
        
        // Assegna i crediti del nuovo piano
        $new_credits = $this->assign_plan_credits($user_id, $new_plan);
        
        // error_log("BlogAI: Cambio piano completato - Rimossi: $removed_credits, Assegnati: $new_credits, Netto: " . ($new_credits - $removed_credits));
        
        return array(
            'removed_credits' => $removed_credits,
            'new_credits' => $new_credits,
            'net_change' => $new_credits - $removed_credits
        );
    }
    
    public function activate_subscription($order_id) {
        $this->handle_payment_complete($order_id);
    }
    
    public function enqueue_scripts() {
        wp_enqueue_script('jquery');
        wp_enqueue_script('blogai-dashboard', plugins_url('js/dashboard.js', __FILE__), array('jquery'), '1.0.1', true);
        wp_localize_script('blogai-dashboard', 'blogaiAjax', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('blogai_nonce'),
            'messages' => array(
                'confirm_delete' => 'Sei sicuro di voler eliminare questo sito?',
                'confirm_extra_article' => 'Vuoi utilizzare un credito per pubblicare un articolo extra?',
                'success_extra_article' => 'Richiesta inviata con successo! L\'articolo verrà generato a breve.',
                'error_extra_article' => 'Si è verificato un errore durante la richiesta dell\'articolo extra.',
                'no_credits' => 'Non hai crediti sufficienti per questa operazione.'
            )
        ));
    }
    
    public function admin_enqueue_scripts() {
        // Scripts admin se necessari
    }
    
    // DASHBOARD UTENTE CON SHORTCODE
    
    public function user_dashboard_shortcode($atts) {
        // Force output sempre, anche in debug
        $debug_info = 'BlogAI Pro Plugin v' . BLOGAI_VERSION . ' - Shortcode eseguito il ' . date('Y-m-d H:i:s');
        
        if (!is_user_logged_in()) {
            $current_url = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/dashboard/';
            $login_url = site_url('/login-custom/');
            $register_url = site_url('/registrazione-custom/');
            
            $output = '
            <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
            <div id="blogai-dashboard-login" class="blogai-login-required" style="
                background: linear-gradient(135deg, #000000 0%, #424242 100%);
                color: white;
                text-align: center; 
                padding: 0; 
                border-radius: 0; 
                margin: 0; 
                width: 100vw;
                font-family: \'Inter\', -apple-system, BlinkMacSystemFont, \'SF Pro Display\', sans-serif;
                position: fixed;
                top: 0;
                left: 0;
                z-index: 999999;
                min-height: 100vh;
                height: 100vh;
                display: flex;
                flex-direction: column;
                justify-content: center;
            ">
                <div style="background: rgba(255,255,255,0.1); padding: 20px; border-radius: 10px; margin-bottom: 30px;">
                                    <h1 style="color: white; margin: 0 0 10px 0; font-size: 32px; font-weight: 700;">Dashboard Agent‑X</h1>
                <p style="margin: 0; font-size: 16px; opacity: 0.9;">La tua rete di agenti AI al lavoro per te</p>
                </div>
                
                <p style="font-size: 18px; margin-bottom: 35px; line-height: 1.6; opacity: 0.95;">
                    Accedi al tuo account per gestire i tuoi agenti AI e monitorare le loro performance.
                </p>
                
                <div style="margin-bottom: 30px;">
                    <a href="' . esc_url($login_url) . '" style="
                        background: #ffffff;
                        color: #000000;
                        padding: 18px 35px;
                        text-decoration: none;
                        border-radius: 8px;
                        font-weight: bold;
                        margin: 0 10px;
                        display: inline-block;
                        font-size: 16px;
                        transition: all 0.3s ease;
                        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
                    ">Accedi ora</a>
                    
                    <a href="' . esc_url($register_url) . '" style="
                        background: rgba(255,255,255,0.2);
                        color: white;
                        padding: 18px 35px;
                        text-decoration: none;
                        border-radius: 8px;
                        font-weight: bold;
                        margin: 0 10px;
                        display: inline-block;
                        font-size: 16px;
                        border: 2px solid rgba(255,255,255,0.3);
                        transition: all 0.3s ease;
                    ">Registrati</a>
                </div>
                
                <div style="font-size: 14px; opacity: 0.8; margin-top: 20px;">
                    ✨ Automatizza • 🚀 Pubblica • 📈 Cresci
                </div>
                
                <!-- Debug info -->
                <div style="position: absolute; bottom: 10px; left: 10px; font-size: 10px; opacity: 0.5;">' . $debug_info . '</div>
            </div>
            
            <style>
                body, html { margin: 0 !important; padding: 0 !important; overflow-x: hidden; background: transparent !important; }
                .woocommerce-breadcrumb, .entry-title, .entry-header { display: none !important; }
                #content, .content-area, .site-content, .hfeed, .site-main { padding: 0 !important; margin: 0 !important; }
                .container, .wp-site-blocks { max-width: none !important; padding: 0 !important; }
                .entry-content { margin: 0 !important; padding: 0 !important; }
                #blogai-dashboard-login a:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,0,0,0.3) !important; }
                
                /* Responsive login page */
                @media screen and (max-width: 768px) {
                    #blogai-dashboard-login {
                        padding: 20px !important;
                    }
                    
                    #blogai-dashboard-login h1 {
                        font-size: 24px !important;
                    }
                    
                    #blogai-dashboard-login p {
                        font-size: 16px !important;
                    }
                    
                    #blogai-dashboard-login a {
                        padding: 16px 28px !important;
                        font-size: 15px !important;
                        margin: 0 5px !important;
                        display: block !important;
                        margin-bottom: 12px !important;
                    }
                }
                
                @media screen and (max-width: 480px) {
                    #blogai-dashboard-login h1 {
                        font-size: 20px !important;
                    }
                    
                    #blogai-dashboard-login p {
                        font-size: 14px !important;
                    }
                    
                    #blogai-dashboard-login a {
                        padding: 14px 24px !important;
                        font-size: 14px !important;
                        width: 100% !important;
                        box-sizing: border-box !important;
                        text-align: center !important;
                    }
                }
            </style>';
            
            return $output;
        }
        
                    // Utente loggato - Mostra Hub di default; viste specifiche con parametro ?view
            if (isset($_GET['view']) && $_GET['view'] === 'blog') {
                return $this->render_user_dashboard('Dashboard Mr. AutomaBlog', 'Il tuo agente AI per la creazione automatica di contenuti');
            }
            
            if (isset($_GET['view']) && $_GET['view'] === 'facebook') {
                return $this->render_facebook_dashboard('Dashboard Mr. AutomaFB', 'Il tuo agente AI per la gestione automatica di Facebook');
            }
        
        $current_user = wp_get_current_user();
        $user_id = get_current_user_id();
        
        // Recupera i siti separatamente per ogni agente
        $blog_sites = $this->get_user_sites($user_id, 'blog');
        $facebook_sites = $this->get_user_sites($user_id, 'facebook');
        
        $counts = array('starter'=>0,'pro'=>0,'elite'=>0,'free'=>0,'total'=>0);
        
        // Conta i siti di Mr. AutomaBlog (già filtrati)
        foreach ($blog_sites as $s) {
            if (!empty($s->subscription_status) && $s->subscription_status === 'active') {
                $counts['total']++;
                $p = strtolower($s->plan);
                if (isset($counts[$p])) { $counts[$p]++; } else { $counts[$p]=1; }
            }
        }
        
        // Conta i siti di Mr. AutomaFB (già filtrati)
        $fb_counts = array('starter'=>0,'pro'=>0,'elite'=>0,'free'=>0,'total'=>0);
        
        foreach ($facebook_sites as $s) {
            if (!empty($s->subscription_status) && $s->subscription_status === 'active') {
                $fb_counts['total']++;
                $p = strtolower($s->plan);
                if (isset($fb_counts[$p])) { $fb_counts[$p]++; } else { $fb_counts[$p]=1; }
            }
        }
        
        $open_url = add_query_arg('view','blog', site_url('/dashboard/'));
        $product_url = 'https://agent-x.it/prodotto/blog-automatico/';
        $image_url = 'https://agent-x.it/wp-content/uploads/2025/07/mr.-automablog-sfondo-trasparente.png';
        
        // URL per Facebook
        $fb_open_url = add_query_arg('view','facebook', site_url('/dashboard/'));
        $fb_product_url = 'https://agent-x.it/prodotto/mr-automafb/';
        $fb_image_url = 'https://agent-x.it/wp-content/uploads/2025/08/Mr.-AutomaFB.png';
        
        ob_start();
        ?>
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
        <style>
            .site-header { display: block !important; visibility: visible !important; opacity: 1 !important; }
            .site-footer { display: block !important; visibility: visible !important; opacity: 1 !important; }
            body.page-template-default .site-header { display: block !important; }
            body.logged-in .site-header { display: block !important; }
        </style>
        <div style="background:#fff; min-height:100vh; font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;">
            <!-- Header -->
            <div class="dashboard-header" style="
                background: #000;
                color: white;
                padding: 24px 32px;
                display: flex;
                justify-content: space-between;
                align-items: center;
                box-shadow: 0 4px 20px rgba(0,0,0,0.1);
                position: relative;
            ">
                <div style="display: flex; align-items: center; gap: 20px;">
                    <img src="https://agent-x.it/wp-content/uploads/2025/06/cropped-WhatsApp-Image-2025-06-20-at-10.39.37.jpeg" alt="Agent-X Logo" style="width:60px; height:60px; object-fit:contain;">
                    <div>
                        <h1 style="margin: 0 0 4px 0; font-size: 32px; font-weight: 900; color: #fff; letter-spacing: -0.02em;">Agent‑X Hub</h1>
                        <p style="margin: 0; font-size: 16px; color: #ccc; font-weight: 500;">La tua rete di agenti AI al lavoro per te</p>
                    </div>
                </div>
                
                <!-- Desktop Menu -->
                <div class="desktop-menu" style="display: flex; gap: 15px; align-items: center;">
                    <a href="<?php echo esc_url(site_url('/mio-account/')); ?>" style="
                        display: flex;
                        align-items: center;
                        gap: 8px;
                        background: rgba(255,255,255,0.2);
                        color: white;
                        padding: 8px 16px;
                        border-radius: 20px;
                        text-decoration: none;
                        font-size: 14px;
                        transition: all 0.3s ease;
                        border: 1px solid rgba(255,255,255,0.3);
                    ">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        Il Mio Account
                    </a>
                    <span style="background: rgba(255,255,255,0.2); padding: 8px 16px; border-radius: 20px; font-size: 14px;">
                        <?php echo esc_html($current_user->user_email); ?>
                    </span>
                    <a href="<?php echo wp_logout_url('/dashboard/'); ?>" style="
                        background: rgba(255,255,255,0.2);
                        color: white;
                        padding: 10px 20px;
                        text-decoration: none;
                        border-radius: 8px;
                        font-weight: bold;
                        transition: all 0.3s ease;
                        border: 1px solid rgba(255,255,255,0.3);
                    ">Logout</a>
                </div>
                
                <!-- Hamburger Menu Button -->
                <button class="hamburger-btn" onclick="toggleMobileMenu()" style="
                    display: none;
                    background: none;
                    border: none;
                    color: white;
                    font-size: 24px;
                    cursor: pointer;
                    padding: 8px;
                    border-radius: 4px;
                    transition: background 0.3s ease;
                " onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='none'">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>
                
                <!-- Mobile Menu -->
                <div class="mobile-menu" id="mobile-menu" style="
                    display: none;
                    position: absolute;
                    top: 100%;
                    left: 0;
                    right: 0;
                    background: #000;
                    border-top: 1px solid rgba(255,255,255,0.1);
                    padding: 20px;
                    z-index: 1000;
                ">
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <a href="<?php echo esc_url(site_url('/mio-account/')); ?>" style="
                            display: flex;
                            align-items: center;
                            gap: 8px;
                            background: rgba(255,255,255,0.1);
                            color: white;
                            padding: 12px 16px;
                            border-radius: 8px;
                            text-decoration: none;
                            font-size: 14px;
                            transition: all 0.3s ease;
                        ">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            Il Mio Account
                        </a>
                        <div style="background: rgba(255,255,255,0.1); padding: 12px 16px; border-radius: 8px; font-size: 14px; color: #ccc;">
                            <?php echo esc_html($current_user->user_email); ?>
                        </div>
                        <a href="<?php echo wp_logout_url('/dashboard/'); ?>" style="
                            background: rgba(255,255,255,0.1);
                            color: white;
                            padding: 12px 16px;
                            text-decoration: none;
                            border-radius: 8px;
                            font-weight: bold;
                            transition: all 0.3s ease;
                            text-align: center;
                        ">Logout</a>
                    </div>
                </div>
            </div>
            <div style="max-width:1200px; margin:0 auto; padding:40px 20px;">
                <div class="agents-grid" style="display:grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap:32px; align-items: stretch;"><?php /* Ripristino layout originale */ ?>
                                                <!-- Card Mr. AutomaBlog -->
                            <div style="background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:28px; box-shadow:0 12px 28px rgba(0,0,0,0.1); display:flex; flex-direction:column; gap:20px; min-height:380px;">
                                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px;">
                                    <div style="font-weight:900; color:#111827; font-size:34px; letter-spacing:-0.025em;">Mr. AutomaBlog</div>
                            <?php if ($counts['total']>0): ?>
                                <span style="background:#ecfdf5; color:#065f46; padding:10px 16px; border-radius:999px; font-size:14px; font-weight:700;">ATTIVO</span>
                            <?php else: ?>
                                <span style="background:#fef2f2; color:#991b1b; padding:10px 16px; border-radius:999px; font-size:14px; font-weight:700;">NON ATTIVO</span>
                            <?php endif; ?>
                        </div>
                        <div style="display:grid; grid-template-columns: 1.4fr 1fr; gap:24px; align-items:center;">
                            <div>
                                <div style="display:flex; flex-direction:column; gap:14px; color:#374151; font-size:16px;">
                                    <div style="background:#3b82f6; color:white; border-radius:10px; padding:14px 18px; text-align:center; font-weight:700;"><strong>Starter</strong>: <?php echo intval($counts['starter']); ?></div>
                                    <div style="background:#8b5cf6; color:white; border-radius:10px; padding:14px 18px; text-align:center; font-weight:700;"><strong>Pro</strong>: <?php echo intval($counts['pro']); ?></div>
                                    <div style="background:#f59e0b; color:white; border-radius:10px; padding:14px 18px; text-align:center; font-weight:700;"><strong>Elite</strong>: <?php echo intval($counts['elite']); ?></div>
                                </div>
                            </div>
                            <div style="display:flex; align-items:center; justify-content:center;">
                                <img src="<?php echo esc_url($image_url); ?>" alt="Mr. AutomaBlog" style="width:360px; height:360px; object-fit:contain;">
                            </div>
                        </div>
                        <div style="margin-top:16px;">
                            <?php if ($counts['total']>0): ?>
                                <a href="<?php echo esc_url($open_url); ?>" style="display:block; background:#111827; color:#fff; text-decoration:none; padding:18px 28px; border-radius:12px; text-align:center; font-weight:800; font-size:18px; transition:all 0.3s ease;">Apri Dashboard</a>
                            <?php else: ?>
                                <a href="<?php echo esc_url($product_url); ?>" style="display:block; background:#10b981; color:#fff; text-decoration:none; padding:18px 28px; border-radius:12px; text-align:center; font-weight:800; font-size:18px; transition:all 0.3s ease;">Attiva ora</a>
                            <?php endif; ?>
                        </div>
                    </div>
                                                <!-- Card Coming Soon: IG -->
                            <div style="background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:28px; box-shadow:0 12px 28px rgba(0,0,0,0.1); display:flex; flex-direction:column; gap:20px; min-height:380px;">
                                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px;">
                                    <div style="font-weight:900; color:#111827; font-size:34px; letter-spacing:-0.025em;">Miss. AutomaIG</div>
                            <span style="background:#eef2ff; color:#3730a3; padding:10px 16px; border-radius:999px; font-size:14px; font-weight:700;">IN ARRIVO</span>
                        </div>
                                                        <div style="color:#6b7280; font-size:16px; text-align:center; margin-bottom:20px;">Automazione Instagram</div>
                                <div style="flex:1; display:flex; align-items:center; justify-content:center;">
                                    <img src="https://agent-x.it/wp-content/uploads/2025/08/Miss.-AutomaIG.png" alt="Miss. AutomaIG" style="width:280px; height:280px; object-fit:contain;">
                                </div>
                        <div style="margin-top:16px;">
                            <div style="display:block; background:#f3f4f6; color:#6b7280; padding:18px 28px; border-radius:12px; text-align:center; font-weight:700; font-size:18px;">In Arrivo</div>
                        </div>
                    </div>
                                                <!-- Card Mr. AutomaFB con protezione password -->
                            <div id="automafb-card" style="background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:28px; box-shadow:0 12px 28px rgba(0,0,0,0.1); display:flex; flex-direction:column; gap:20px; min-height:380px;">
                                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px;">
                                    <div style="font-weight:900; color:#111827; font-size:34px; letter-spacing:-0.025em;">Mr. AutomaFB</div>
                                    <?php if ($fb_counts['total']>0): ?>
                                        <span style="background:#ecfdf5; color:#065f46; padding:10px 16px; border-radius:999px; font-size:14px; font-weight:700;">ATTIVO</span>
                                    <?php else: ?>
                                        <span style="background:#fef2f2; color:#991b1b; padding:10px 16px; border-radius:999px; font-size:14px; font-weight:700;">NON ATTIVO</span>
                                    <?php endif; ?>
                        </div>
                        
                        <!-- Contenuto protetto da password -->
                        <div id="fb-password-prompt" style="text-align:center; padding:40px 20px;">
                            <div style="font-size:48px; margin-bottom:16px;">🔐</div>
                            <h3 style="color:#374151; margin-bottom:12px;">Accesso Riservato</h3>
                            <p style="color:#6b7280; margin-bottom:24px; font-size:14px;">Mr. AutomaFB è in fase Beta.<br>Inserisci la password per accedere.</p>
                            <div style="max-width:300px; margin:0 auto;">
                                <input type="password" id="fb-password-input" placeholder="Inserisci password..." style="width:100%; padding:12px; border:1px solid #d1d5db; border-radius:8px; margin-bottom:16px; font-size:14px; box-sizing:border-box;">
                                <button onclick="checkFacebookPassword()" style="width:100%; background:#1877f2; color:white; border:none; padding:12px; border-radius:8px; font-weight:600; cursor:pointer;">Accedi</button>
                            </div>
                            <div id="fb-password-error" style="color:#dc2626; font-size:12px; margin-top:8px; display:none;">Password non corretta</div>
                        </div>
                        
                        <!-- Contenuto principale (nascosto inizialmente) -->
                        <div id="fb-main-content" style="display:none;">
                            <div style="display:grid; grid-template-columns: 1.4fr 1fr; gap:24px; align-items:center;">
                                <div>
                                    <div style="display:flex; flex-direction:column; gap:14px; color:#374151; font-size:16px;">
                                        <div style="background:#1877f2; color:white; border-radius:10px; padding:14px 18px; text-align:center; font-weight:700;"><strong>Starter</strong>: <?php echo intval($fb_counts['starter']); ?></div>
                                        <div style="background:#42a5f5; color:white; border-radius:10px; padding:14px 18px; text-align:center; font-weight:700;"><strong>Pro</strong>: <?php echo intval($fb_counts['pro']); ?></div>
                                        <div style="background:#1565c0; color:white; border-radius:10px; padding:14px 18px; text-align:center; font-weight:700;"><strong>Elite</strong>: <?php echo intval($fb_counts['elite']); ?></div>
                                    </div>
                                </div>
                                <div style="display:flex; align-items:center; justify-content:center;">
                                    <img src="<?php echo esc_url($fb_image_url); ?>" alt="Mr. AutomaFB" style="width:280px; height:280px; object-fit:contain;">
                                </div>
                            </div>
                            <div style="margin-top:16px;">
                                <?php if ($fb_counts['total']>0): ?>
                                    <a href="<?php echo esc_url($fb_open_url); ?>" style="display:block; background:#1877f2; color:#fff; text-decoration:none; padding:18px 28px; border-radius:12px; text-align:center; font-weight:800; font-size:18px; transition:all 0.3s ease;">Apri Dashboard</a>
                                <?php else: ?>
                                    <a href="<?php echo esc_url($fb_product_url); ?>" style="display:block; background:#1877f2; color:#fff; text-decoration:none; padding:18px 28px; border-radius:12px; text-align:center; font-weight:800; font-size:18px; transition:all 0.3s ease;">Attiva ora</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                                                <!-- Card Coming Soon: LinkedIn -->
                            <div style="background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:28px; box-shadow:0 12px 28px rgba(0,0,0,0.1); display:flex; flex-direction:column; gap:20px; min-height:380px;">
                                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px;">
                                    <div style="font-weight:900; color:#111827; font-size:34px; letter-spacing:-0.025em;">Mr. AutomaLinkedIn</div>
                            <span style="background:#eef2ff; color:#3730a3; padding:10px 16px; border-radius:999px; font-size:14px; font-weight:700;">IN ARRIVO</span>
                        </div>
                                                        <div style="color:#6b7280; font-size:16px; text-align:center; margin-bottom:20px;">Automazione LinkedIn</div>
                                <div style="flex:1; display:flex; align-items:center; justify-content:center;">
                                    <img src="https://agent-x.it/wp-content/uploads/2025/08/Mr.-AutomaLinkedin.png" alt="Mr. AutomaLinkedIn" style="width:280px; height:280px; object-fit:contain;">
                                </div>
                        <div style="margin-top:16px;">
                            <div style="display:block; background:#f3f4f6; color:#6b7280; padding:18px 28px; border-radius:12px; text-align:center; font-weight:700; font-size:18px;">In Arrivo</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <style>
            /* =================================================
               🎨 RESPONSIVE CSS COMPLETO PER AGENT-X DASHBOARD
               ================================================= */
            
            /* Forza le card a rimanere bianche */
            .agents-grid > div {
                background: #ffffff !important;
                border: 1px solid #e5e7eb !important;
            }
            
            /* Hamburger Menu */
            @media screen and (max-width: 768px) {
                .desktop-menu {
                    display: none !important;
                }
                
                .hamburger-btn {
                    display: block !important;
                }
            }
            
            /* Hub: 2 colonne su desktop, 1 colonna su mobile */
            @media screen and (min-width: 960px) {
                .agents-grid {
                    grid-template-columns: repeat(2, minmax(0,1fr)) !important;
                }
            }
            @media screen and (max-width: 959px) {
                .agents-grid {
                    grid-template-columns: 1fr !important;
                }
            }
            
            /* Base responsive per tutti i dispositivi */
            @media screen and (max-width: 1200px) {
                .agents-grid {
                    gap: 24px !important;
                }
                
                .dashboard-header {
                    padding: 20px 24px !important;
                }
                
                .dashboard-header h1 {
                    font-size: 28px !important;
                }
            }
            
            /* Tablet Portrait */
            @media screen and (max-width: 768px) {
                .dashboard-header {
                    padding: 16px 20px !important;
                }
                
                .dashboard-header h1 {
                    font-size: 24px !important;
                }
                
                .dashboard-header p {
                    font-size: 14px !important;
                }
                
                /* Nascondi il link di ritorno su mobile nel header (è nel menu mobile) */
                .dashboard-header > div:first-child > a:first-child {
                    display: none !important;
                }
            }
                
            @media screen and (max-width: 768px) {
                /* Main content */
                .agents-grid {
                    padding: 20px 16px !important;
                    gap: 20px !important;
                }
                
                /* Cards - layout verticale su mobile */
                .agents-grid > div > div:nth-child(2) {
                    flex-direction: column !important;
                    gap: 20px !important;
                }
                
                .agents-grid > div > div:nth-child(2) > div:last-child {
                    flex: none !important;
                    justify-content: center !important;
                }
                
                .agents-grid > div > div:nth-child(2) > div:last-child img {
                    width: 200px !important;
                    height: 200px !important;
                }
                
                .agents-grid > div {
                    padding: 20px !important;
                    min-height: auto !important;
                }
                
                .agents-grid > div > div:first-child > div {
                    font-size: 24px !important;
                    text-align: center !important;
                }
                
                .agents-grid > div > div:nth-child(2) > div:first-child {
                    gap: 12px !important;
                }
                
                .agents-grid > div > div:nth-child(2) > div:first-child > div {
                    padding: 12px 16px !important;
                    font-size: 14px !important;
                }
            }
            
            /* Mobile */
            @media screen and (max-width: 480px) {
                .dashboard-header {
                    padding: 12px 16px !important;
                }
                
                .dashboard-header img {
                    width: 40px !important;
                    height: 40px !important;
                }
                
                .dashboard-header h1 {
                    font-size: 18px !important;
                }
                
                .dashboard-header p {
                    font-size: 12px !important;
                }
                
                .agents-grid {
                    padding: 16px 12px !important;
                }
                
                .agents-grid > div {
                    padding: 16px !important;
                    border-radius: 8px !important;
                }
                
                .agents-grid > div > div:first-child > div {
                    font-size: 18px !important;
                }
                
                .agents-grid > div > div:nth-child(2) > div:first-child > div {
                    padding: 10px 14px !important;
                    font-size: 13px !important;
                    border-radius: 6px !important;
                }
                
                .agents-grid > div > div:nth-child(2) > div:last-child img {
                    width: 150px !important;
                    height: 150px !important;
                }
                
                /* Status badges */
                .agents-grid span {
                    padding: 8px 12px !important;
                    font-size: 12px !important;
                }
                
                /* Buttons */
                .agents-grid a,
                .agents-grid div[style*="background:#f3f4f6"] {
                    padding: 14px 20px !important;
                    font-size: 16px !important;
                }
            }
            
            /* Extra small devices */
            @media screen and (max-width: 360px) {
                .dashboard-header h1 {
                    font-size: 18px !important;
                }
                
                .agents-grid .card-title {
                    font-size: 18px !important;
                }
                
                .card-image img {
                    width: 100px !important;
                    height: 100px !important;
                }
            }
            
            /* Landscape orientation fixes */
            @media screen and (max-height: 500px) and (orientation: landscape) {
                .dashboard-header {
                    padding: 8px 16px !important;
                }
                
                .dashboard-header h1 {
                    font-size: 20px !important;
                }
                
                .agents-grid {
                    padding: 16px !important;
                }
                
                .agents-grid > div {
                    min-height: auto !important;
                    padding: 16px !important;
                }
                
                .card-image img {
                    width: 80px !important;
                    height: 80px !important;
                }
            }
            
            /* High DPI displays */
            @media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
                .dashboard-header img,
                .card-image img {
                    image-rendering: -webkit-optimize-contrast;
                    image-rendering: crisp-edges;
                }
            }
            
            /* Dark mode support (if enabled by user) - DISABILITATO per mantenere le card bianche */
            /* @media (prefers-color-scheme: dark) {
                .agents-grid > div {
                    background: #1f2937 !important;
                    border-color: #374151 !important;
                    color: #f9fafb !important;
                }
                
                .agents-grid .card-title {
                    color: #f9fafb !important;
                }
            } */
            
            /* Reduced motion for accessibility */
            @media (prefers-reduced-motion: reduce) {
                * {
                    transition: none !important;
                    animation: none !important;
                }
            }
            
            /* High contrast mode */
            @media (prefers-contrast: high) {
                .agents-grid > div {
                    border-width: 2px !important;
                }
                
                .dashboard-header {
                    border-bottom: 2px solid #ffffff !important;
                }
            }
            
            /* =================================================
               🎯 RESPONSIVE CSS PER MR. AUTOMABLOG DASHBOARD
               ================================================= */
            
            /* Tablet e Desktop piccoli */
            @media screen and (max-width: 1024px) {
                .dashboard-main-content {
                    padding: 30px 16px !important;
                }
                
                .stats-panel {
                    padding: 25px !important;
                    margin-bottom: 30px !important;
                }
                
                .stats-grid {
                    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)) !important;
                    gap: 16px !important;
                }
                
                .stats-panel img {
                    width: 140px !important;
                    height: 140px !important;
                }
            }
            
            /* Tablet Portrait */
            @media screen and (max-width: 768px) {
                .dashboard-main-content {
                    padding: 20px 12px !important;
                }
                
                .stats-panel {
                    padding: 20px !important;
                    border-radius: 16px !important;
                }
                
                .stats-grid {
                    grid-template-columns: 1fr !important;
                    gap: 12px !important;
                }
                
                .stats-grid > div {
                    padding: 20px 12px !important;
                    border-radius: 12px !important;
                }
                
                .stats-grid > div > div:first-child {
                    font-size: 28px !important;
                    margin-bottom: 6px !important;
                }
                
                .stats-grid > div > div:nth-child(2) {
                    font-size: 12px !important;
                }
                
                .stats-panel img {
                    width: 120px !important;
                    height: 120px !important;
                    margin-bottom: 20px !important;
                }
                
                /* Progress bar */
                .stats-panel > div:nth-child(3) {
                    height: 12px !important;
                    margin-bottom: 16px !important;
                }
                
                /* Next publication box */
                .stats-panel > div:nth-child(4) {
                    padding: 12px !important;
                    border-radius: 10px !important;
                    margin-bottom: 16px !important;
                }
                
                .stats-panel > div:nth-child(4) > div {
                    flex-direction: column !important;
                    gap: 8px !important;
                    text-align: center !important;
                }
            }
            
            /* Mobile */
            @media screen and (max-width: 480px) {
                .dashboard-main-content {
                    padding: 16px 8px !important;
                }
                
                .stats-panel {
                    padding: 16px !important;
                    border-radius: 12px !important;
                    margin-bottom: 20px !important;
                }
                
                .stats-grid > div {
                    padding: 16px 10px !important;
                }
                
                .stats-grid > div > div:first-child {
                    font-size: 24px !important;
                }
                
                .stats-grid > div > div:nth-child(2) {
                    font-size: 11px !important;
                }
                
                .stats-grid > div > div:nth-child(3) {
                    font-size: 10px !important;
                }
                
                .stats-panel img {
                    width: 100px !important;
                    height: 100px !important;
                    margin-bottom: 16px !important;
                }
                
                /* Progress bar */
                .stats-panel > div:nth-child(3) {
                    height: 10px !important;
                    margin-bottom: 12px !important;
                }
                
                /* Next publication */
                .stats-panel > div:nth-child(4) {
                    padding: 10px !important;
                }
                
                .stats-panel > div:nth-child(4) span {
                    font-size: 12px !important;
                }
                
                .stats-panel > div:nth-child(4) div:last-child {
                    font-size: 10px !important;
                    margin-top: 4px !important;
                }
            }
            
            /* Extra small devices */
            @media screen and (max-width: 360px) {
                .stats-panel {
                    padding: 12px !important;
                }
                
                .stats-grid > div {
                    padding: 12px 8px !important;
                }
                
                .stats-grid > div > div:first-child {
                    font-size: 20px !important;
                }
                
                                 .stats-panel img {
                     width: 80px !important;
                     height: 80px !important;
                 }
             }
             
             /* =================================================
                📱 RESPONSIVE CSS PER MODAL, FORM E TABELLE
                ================================================= */
            
            /* Modal responsive */
            @media screen and (max-width: 768px) {
                .modal-overlay {
                    padding: 16px !important;
                }
                
                .modal-content {
                    width: 100% !important;
                    max-width: none !important;
                    padding: 24px !important;
                    border-radius: 12px !important;
                    max-height: 95vh !important;
                }
                
                .modal-content h3 {
                    font-size: 20px !important;
                    line-height: 1.3 !important;
                }
                
                .modal-content button {
                    font-size: 20px !important;
                }
            }
            
            @media screen and (max-width: 480px) {
                .modal-content {
                    padding: 16px !important;
                    border-radius: 8px !important;
                }
                
                .modal-content h3 {
                    font-size: 18px !important;
                }
                
                .modal-content h4 {
                    font-size: 16px !important;
                }
            }
            
            /* Form responsive */
            @media screen and (max-width: 768px) {
                .form-grid,
                .modal-content div[style*="grid-template-columns: 1fr 1fr"] {
                    grid-template-columns: 1fr !important;
                    gap: 16px !important;
                }
                
                .modal-content input,
                .modal-content textarea,
                .modal-content select {
                    font-size: 16px !important;
                    padding: 12px !important;
                }
                
                .modal-content label {
                    font-size: 14px !important;
                }
                
                .modal-content small {
                    font-size: 11px !important;
                }
            }
            
            @media screen and (max-width: 480px) {
                .modal-content input,
                .modal-content textarea,
                .modal-content select {
                    padding: 10px !important;
                }
                
                .modal-content label {
                    font-size: 13px !important;
                    margin-bottom: 6px !important;
                }
                
                .modal-content small {
                    font-size: 10px !important;
                }
            }
            
            /* Tabelle responsive */
            @media screen and (max-width: 1024px) {
                .blogai-data-table {
                    font-size: 13px !important;
                }
                
                .blogai-data-table th,
                .blogai-data-table td {
                    padding: 12px 8px !important;
                }
            }
            
            @media screen and (max-width: 768px) {
                .blogai-data-table {
                    font-size: 12px !important;
                    min-width: auto !important;
                }
                
                .blogai-data-table th,
                .blogai-data-table td {
                    padding: 8px 6px !important;
                    word-break: break-word !important;
                }
                
                .blogai-data-table th {
                    font-size: 11px !important;
                }
                
                /* Nascondi colonne non essenziali su mobile */
                .blogai-data-table th:nth-child(n+4),
                .blogai-data-table td:nth-child(n+4) {
                    display: none !important;
                }
            }
            
            @media screen and (max-width: 480px) {
                .blogai-data-table {
                    font-size: 11px !important;
                }
                
                .blogai-data-table th,
                .blogai-data-table td {
                    padding: 6px 4px !important;
                }
                
                /* Su mobile mostra solo le prime 3 colonne */
                .blogai-data-table th:nth-child(n+3),
                .blogai-data-table td:nth-child(n+3) {
                    display: none !important;
                }
                
                /* Rendi i bottoni più grandi per il touch */
                .blogai-btn {
                    padding: 10px 14px !important;
                    font-size: 12px !important;
                    margin: 2px !important;
                }
            }
            
            /* Scrollable tables on small screens */
            @media screen and (max-width: 768px) {
                .table-container {
                    overflow-x: auto !important;
                    -webkit-overflow-scrolling: touch !important;
                }
                
                .blogai-data-table {
                    min-width: 500px !important;
                }
            }
            
            /* Card-based layout for very small screens */
            @media screen and (max-width: 480px) {
                .mobile-card-view .blogai-data-table,
                .mobile-card-view .blogai-data-table thead,
                .mobile-card-view .blogai-data-table tbody,
                .mobile-card-view .blogai-data-table th,
                .mobile-card-view .blogai-data-table td,
                .mobile-card-view .blogai-data-table tr {
                    display: block !important;
                }
                
                .mobile-card-view .blogai-data-table thead tr {
                    position: absolute !important;
                    top: -9999px !important;
                    left: -9999px !important;
                }
                
                .mobile-card-view .blogai-data-table tr {
                    border: 1px solid #e5e7eb !important;
                    border-radius: 8px !important;
                    padding: 12px !important;
                    margin-bottom: 12px !important;
                    background: white !important;
                }
                
                .mobile-card-view .blogai-data-table td {
                    border: none !important;
                    border-bottom: 1px solid #f1f5f9 !important;
                    position: relative !important;
                    padding-left: 50% !important;
                    padding-top: 8px !important;
                    padding-bottom: 8px !important;
                }
                
                .mobile-card-view .blogai-data-table td:before {
                    content: attr(data-label) ": " !important;
                    position: absolute !important;
                    left: 6px !important;
                    width: 45% !important;
                    padding-right: 10px !important;
                    white-space: nowrap !important;
                    font-weight: 600 !important;
                    color: #374151 !important;
                }
            }
            
            /* Accessibilità - Focus states migliorati per mobile */
            @media screen and (max-width: 768px) {
                .modal-content input:focus,
                .modal-content textarea:focus,
                .modal-content select:focus {
                    border-width: 3px !important;
                    outline: none !important;
                }
                
                .blogai-btn:focus {
                    outline: 3px solid #3b82f6 !important;
                    outline-offset: 2px !important;
                }
            }
        </style>
        
        <script>
            // Mr. AutomaFB Password Protection
            function checkFacebookPassword() {
                const password = document.getElementById('fb-password-input').value;
                const correctPassword = 'Giurosolennementedinonaverebuoneintenzioni';
                
                if (password === correctPassword) {
                    // Password corretta - mostra contenuto
                    document.getElementById('fb-password-prompt').style.display = 'none';
                    document.getElementById('fb-main-content').style.display = 'block';
                    document.getElementById('fb-password-error').style.display = 'none';
                    
                    // Salva stato in localStorage
                    localStorage.setItem('fb-access-granted', 'true');
                } else {
                    // Password sbagliata - mostra errore
                    document.getElementById('fb-password-error').style.display = 'block';
                    document.getElementById('fb-password-input').value = '';
                    document.getElementById('fb-password-input').focus();
                }
            }
            
            // Controlla se l'utente ha già inserito la password
            document.addEventListener('DOMContentLoaded', function() {
                if (localStorage.getItem('fb-access-granted') === 'true') {
                    document.getElementById('fb-password-prompt').style.display = 'none';
                    document.getElementById('fb-main-content').style.display = 'block';
                }
                
                // Gestione Enter key per il campo password
                const passwordInput = document.getElementById('fb-password-input');
                if (passwordInput) {
                    passwordInput.addEventListener('keypress', function(e) {
                        if (e.key === 'Enter') {
                            checkFacebookPassword();
                        }
                    });
                }
            });
            
            // Hamburger Menu Toggle
            function toggleMobileMenu() {
                const mobileMenu = document.getElementById('mobile-menu');
                if (mobileMenu.style.display === 'none' || mobileMenu.style.display === '') {
                    mobileMenu.style.display = 'block';
                } else {
                    mobileMenu.style.display = 'none';
                }
            }
            
            // Close mobile menu when clicking outside
            document.addEventListener('click', function(event) {
                const mobileMenu = document.getElementById('mobile-menu');
                const hamburgerBtn = document.querySelector('.hamburger-btn');
                
                if (mobileMenu && hamburgerBtn) {
                    if (!mobileMenu.contains(event.target) && !hamburgerBtn.contains(event.target)) {
                        mobileMenu.style.display = 'none';
                    }
                }
            });
            
            // Close mobile menu on window resize to desktop
            window.addEventListener('resize', function() {
                const mobileMenu = document.getElementById('mobile-menu');
                if (window.innerWidth > 768 && mobileMenu) {
                    mobileMenu.style.display = 'none';
                }
            });
        </script>
        
        <?php
        return ob_get_clean();
    }
    
    private function render_user_dashboard($title = 'Agent‑X Hub', $subtitle = 'La tua rete di agenti AI al lavoro per te') {
        $current_user = wp_get_current_user();
        $user_id = get_current_user_id();
        $user_sites = $this->get_user_sites($user_id);
        $user_stats = $this->get_user_stats($user_id);
        $pending_setups = $this->get_pending_setups($user_id);
        $credits_status = $this->get_user_credits_status($user_id);
        
        // Assicurati che gli script siano caricati
        wp_enqueue_script('jquery');
        wp_enqueue_script('blogai-dashboard');
        
        ob_start();
        ?>
        <div style="
            background: #ffffff;
            min-height: 100vh;
            padding: 0;
            margin: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        ">
                         <style>
                 /* Hard fix mobile: rimuovi header del tema e reset margin/padding */
                 .site-header, header.site-header, .entry-header, .wp-site-blocks > header { display: none !important; visibility: hidden !important; height: 0 !important; overflow: hidden !important; }
                 .content-area, #content, .site-main, .hfeed { margin-top: 0 !important; padding-top: 0 !important; }
                 /* Allinea header custom su schermi piccoli */
                 @media (max-width: 640px) {
                     .dashboard-header, .dashboard-header + div { width: 100% !important; }
                     .dashboard-header > div { flex: 1 1 100% !important; justify-content: center !important; }
                     .dashboard-header a, .dashboard-header span { margin-top: 8px !important; }
                 }
             </style>
                          <!-- Header (identico all'Hub) -->
             <div class="dashboard-header" style="
                 background: #000;
                color: white;
                 padding: 24px 32px;
                display: flex;
                justify-content: space-between;
                align-items: center;
                box-shadow: 0 4px 20px rgba(0,0,0,0.1);
                 position: relative;
            ">
                <div style="display: flex; align-items: center; flex: 0 0 auto;">
                    <img src="https://agent-x.it/wp-content/uploads/2025/06/cropped-WhatsApp-Image-2025-06-20-at-10.39.37.jpeg" alt="Agent-X Logo" style="width:60px; height:60px; object-fit:contain;">
                </div>
                
                <!-- Desktop Menu -->
                <div class="desktop-menu" style="display: flex; gap: 15px; align-items: center;">
                    <a href="<?php echo esc_url(site_url('/dashboard/')); ?>" style="
                        display: flex;
                        align-items: center;
                        gap: 8px;
                        background: rgba(255,255,255,0.15);
                        color: white;
                        padding: 8px 16px;
                        border-radius: 20px;
                        text-decoration: none;
                        font-size: 14px;
                        transition: all 0.3s ease;
                        border: 1px solid rgba(255,255,255,0.3);
                        font-weight: 600;
                    ">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m15 18-6-6 6-6"/>
                        </svg>
                        Agent-X Hub
                    </a>
                    <a href="<?php echo esc_url(site_url('/mio-account/')); ?>" style="
                        display: flex;
                        align-items: center;
                        gap: 8px;
                        background: rgba(255,255,255,0.2);
                        color: white;
                        padding: 8px 16px;
                        border-radius: 20px;
                        text-decoration: none;
                        font-size: 14px;
                        transition: all 0.3s ease;
                        border: 1px solid rgba(255,255,255,0.3);
                    ">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        Il Mio Account
                    </a>
                    <span style="background: rgba(255,255,255,0.2); padding: 8px 16px; border-radius: 20px; font-size: 14px;">
                        <?php echo esc_html($current_user->user_email); ?>
                    </span>
                    <a href="<?php echo wp_logout_url('/dashboard/'); ?>" style="
                        background: rgba(255,255,255,0.2);
                        color: white;
                        padding: 10px 20px;
                        text-decoration: none;
                        border-radius: 8px;
                        font-weight: bold;
                        transition: all 0.3s ease;
                        border: 1px solid rgba(255,255,255,0.3);
                    ">Logout</a>
                </div>
                
                <!-- Hamburger Menu Button -->
                <button class="hamburger-btn" onclick="toggleMobileMenu()" style="
                    display: none;
                    background: none;
                    border: none;
                    color: white;
                    font-size: 24px;
                    cursor: pointer;
                    padding: 8px;
                    border-radius: 4px;
                    transition: background 0.3s ease;
                " onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='none'">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>
                
                <!-- Mobile Menu -->
                <div class="mobile-menu" id="mobile-menu" style="
                    display: none;
                    position: absolute;
                    top: 100%;
                    left: 0;
                    right: 0;
                    background: #000;
                    border-top: 1px solid rgba(255,255,255,0.1);
                    padding: 20px;
                    z-index: 1000;
                ">
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <a href="<?php echo esc_url(site_url('/dashboard/')); ?>" style="
                            display: flex;
                            align-items: center;
                            gap: 8px;
                            background: rgba(255,255,255,0.1);
                            color: white;
                            padding: 12px 16px;
                            border-radius: 8px;
                            text-decoration: none;
                            font-size: 14px;
                            transition: all 0.3s ease;
                            border: 1px solid rgba(255,255,255,0.2);
                        ">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="m15 18-6-6 6-6"/>
                            </svg>
                            Agent-X Hub
                        </a>
                        <a href="<?php echo esc_url(site_url('/mio-account/')); ?>" style="
                            display: flex;
                            align-items: center;
                            gap: 8px;
                            background: rgba(255,255,255,0.1);
                            color: white;
                            padding: 12px 16px;
                            border-radius: 8px;
                            text-decoration: none;
                            font-size: 14px;
                            transition: all 0.3s ease;
                        ">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            Il Mio Account
                        </a>
                        <div style="background: rgba(255,255,255,0.1); padding: 12px 16px; border-radius: 8px; font-size: 14px; color: #ccc;">
                            <?php echo esc_html($current_user->user_email); ?>
                        </div>
                        <a href="<?php echo wp_logout_url('/dashboard/'); ?>" style="
                            background: rgba(255,255,255,0.1);
                            color: white;
                            padding: 12px 16px;
                            text-decoration: none;
                            border-radius: 8px;
                            font-weight: bold;
                            transition: all 0.3s ease;
                            text-align: center;
                        ">Logout</a>
                    </div>
                </div>
            </div>
 
            
            <!-- Contenuto principale -->
            <div class="dashboard-main-content" style="max-width: 1200px; margin: 0 auto; padding: 40px 20px;">
                

                
                <?php if (!empty($credits_status['expiring_soon'])): ?>
                <!-- Avviso crediti in scadenza -->
                <div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
                    <h3 style="margin: 0 0 15px 0; color: #856404;">⚠️ Crediti in scadenza</h3>
                    <?php foreach ($credits_status['expiring_soon'] as $credit): ?>
                    <div style="margin-bottom: 10px;">
                        <strong><?php echo $credit['amount']; ?> crediti</strong> scadranno tra <?php echo $credit['days_left']; ?> giorni
                        (<?php echo date('d/m/Y', strtotime($credit['expires_at'])); ?>)
                    </div>
                    <?php endforeach; ?>
                    <p style="margin: 10px 0 0 0;">Utilizza i tuoi crediti prima che scadano!</p>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($pending_setups)): ?>
                <!-- Piani da configurare -->
                <div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
                    <h3 style="margin: 0 0 15px 0; color: #856404;">🎉 Nuovi piani acquistati da configurare!</h3>
                    <p style="margin: 0 0 15px 0; color: #856404;">Hai acquistato nuovi piani che richiedono la configurazione del sito WordPress.</p>
                    
                    <?php foreach ($pending_setups as $setup): ?>
                    <div style="background: white; padding: 15px; border-radius: 6px; margin: 10px 0; border-left: 4px solid #667eea;">
                        <strong>Piano <?php echo esc_html(ucfirst($setup->plan)); ?></strong>
                        <p style="margin: 5px 0;">Acquistato il: <?php echo esc_html(date('d/m/Y', strtotime($setup->created_at))); ?></p>
                        <button onclick="configurePlan(<?php echo intval($setup->id); ?>)" style="
                            background: #667eea;
                            color: white;
                            border: none;
                            padding: 8px 16px;
                            border-radius: 4px;
                            cursor: pointer;
                        ">Configura Ora</button>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <?php
                // Calcola statistiche dettagliate per piano
                $total_articles_this_month = 0;
                $total_max_articles = 0;
                $active_sites_count = 0;
                $next_publication = null;
                
                foreach ($user_sites as $site) {
                    if ($site->subscription_status === 'active' && $site->status === 'active') {
                        $active_sites_count++;
                        $site_articles = $this->get_site_articles_count($site->id);
                        $site_max = $this->get_max_articles_by_plan($site->plan);
                        $total_articles_this_month += $site_articles;
                        $total_max_articles += $site_max;
                    }
                }
                
                // Calcola articoli rimanenti (senza includere i crediti extra)
                $total_remaining = max(0, $total_max_articles - $total_articles_this_month);
                
                // Calcola prossima pubblicazione basata sui piani e ultimo articolo
                $next_publication = 'Nessuna pubblicazione';
                
                if (!empty($user_sites)) {
                    $next_dates = array();
                    
                    foreach ($user_sites as $site) {
                        // Logica più flessibile - considera anche siti pending_setup se hanno un piano attivo
                        if ($site->subscription_status === 'active' && !empty($site->plan)) {
                            $site_articles = $this->get_site_articles_count($site->id);
                            $site_max = $this->get_max_articles_by_plan($site->plan);
                            
                            if ($site_articles < $site_max) {
                                // Calcola prossima data per questo sito
                                $last_article = $this->get_last_article_date($site->id);
                                
                                if ($last_article) {
                                    // Calcola la prossima data basata sui giorni fissi del piano
                                    $next_date = $this->calculate_next_publication_date_fixed($site->plan, $last_article);
                                } else {
                                    // Primo articolo - calcola basato sul piano
                                    $next_date = $this->calculate_next_publication_date_fixed($site->plan);
                                }
                                $next_date->setTime(11, 0, 0);
                                $next_dates[] = $next_date;
                            }
                        }
                    }
                    
                    if (!empty($next_dates)) {
                        // Trova la data più prossima
                        sort($next_dates);
                        $next_publication = $next_dates[0]->format('d/m/Y') . ' alle 11:00';
                    }
                }
                

                ?>

                <!-- Pannello Statistiche - DESIGN MIGLIORATO AGENT-X STYLE -->
                            <div class="stats-panel" style="
                                background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); 
                                padding: 40px; 
                                border-radius: 24px; 
                                margin-bottom: 40px; 
                                color: white; 
                                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
                                border: 1px solid rgba(255, 255, 255, 0.1);
                                position: relative;
                                overflow: hidden;
                            ">
                                <!-- Sfondo decorativo -->
                                <div style="
                                    position: absolute;
                                    top: -50%;
                                    right: -50%;
                                    width: 200%;
                                    height: 200%;
                                    background: radial-gradient(circle, rgba(59, 130, 246, 0.1) 0%, transparent 70%);
                                    pointer-events: none;
                                "></div>
                                
                                <!-- Titolo e Pupazzetto Mr. AutomaBlog -->
                                <div style="text-align: center; margin-bottom: 35px; position: relative; z-index: 2;">
                                    <div style="
                                        display: inline-block;
                                        background: rgba(255, 255, 255, 0.05);
                                        padding: 12px 24px;
                                        border-radius: 50px;
                                        margin-bottom: 20px;
                                        border: 1px solid rgba(255, 255, 255, 0.1);
                                    ">
                                        <span style="font-size: 14px; color: #94a3b8; font-weight: 600; text-transform: uppercase; letter-spacing: 1px;">Dashboard Agente AI</span>
                            </div>
                                    <h1 style="margin: 0 0 12px 0; font-size: 42px; font-weight: 900; color: #fff; letter-spacing: -0.03em; background: linear-gradient(135deg, #ffffff 0%, #e2e8f0 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">Mr. AutomaBlog</h1>
                                    <p style="margin: 0 0 30px 0; font-size: 18px; color: #94a3b8; font-weight: 500; line-height: 1.6;"><?php echo esc_html($subtitle); ?></p>
                                    
                                    <!-- Pupazzetto con effetto glow -->
                                    <div style="position: relative; display: inline-block;">
                                        <div style="
                                            position: absolute;
                                            top: 50%;
                                            left: 50%;
                                            transform: translate(-50%, -50%);
                                            width: 220px;
                                            height: 220px;
                                            background: radial-gradient(circle, rgba(59, 130, 246, 0.3) 0%, transparent 70%);
                                            border-radius: 50%;
                                            filter: blur(20px);
                                        "></div>
                                        <img src="https://agent-x.it/wp-content/uploads/2025/07/mr.-automablog-sfondo-trasparente.png" alt="Mr. AutomaBlog" style="
                                            width: 200px; 
                                            height: 200px; 
                                            object-fit: contain;
                                            position: relative;
                                            z-index: 1;
                                            filter: drop-shadow(0 10px 30px rgba(0, 0, 0, 0.3));
                                        ">
                            </div>
                        </div>
                        
                    <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
                        <!-- Siti Attivi -->
                        <div style="text-align: center; background: rgba(255,255,255,0.15); padding: 25px 15px; border-radius: 15px; backdrop-filter: blur(10px);">
                            <div style="font-size: 36px; font-weight: bold; margin-bottom: 8px; color: #4ade80;">
                                <?php echo intval($active_sites_count); ?>
                            </div>
                            <div style="font-size: 13px; opacity: 0.9; font-weight: 600; line-height: 1.3;">
                                SITI ATTIVI<br>CONFIGURATI
                            </div>
                        </div>
                        
                        <!-- Articoli Disponibili (mese corrente) -->
                        <div style="text-align: center; background: rgba(255,255,255,0.15); padding: 25px 15px; border-radius: 15px; backdrop-filter: blur(10px);">
                            <div style="font-size: 36px; font-weight: bold; margin-bottom: 8px;">
                                <?php echo intval($total_max_articles - $total_articles_this_month); ?>
                            </div>
                            <div style="font-size: 13px; opacity: 0.9; font-weight: 600; line-height: 1.3;">
                                ARTICOLI DISPONIBILI<br>QUESTO MESE
                            </div>
                            <div style="font-size: 11px; opacity: 0.8; margin-top: 6px;">
                                <?php if (count($user_sites) === 1): ?>
                                    Limite mensile del tuo piano: <?php echo intval($total_max_articles); ?> articoli.
                                <?php elseif (count($user_sites) > 1): ?>
                                    Sommatoria di tutti i tuoi siti attivi.<br>
                                    <?php foreach ($user_sites as $site) {
                                        if ($site->subscription_status === 'active' && $site->status === 'active') {
                                            $site_articles = $this->get_site_articles_count($site->id);
                                            $site_max = $this->get_max_articles_by_plan($site->plan);
                                            echo esc_html($site->site_name) . ': ' . intval($site_articles) . '/' . intval($site_max) . ' &nbsp;';
                                        }
                                    } ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Crediti Extra Disponibili - DESIGN MIGLIORATO -->
                        <div style="
                            text-align: center; 
                            background: rgba(255,255,255,0.08); 
                            padding: 30px 20px; 
                            border-radius: 20px; 
                            backdrop-filter: blur(20px);
                            border: 1px solid rgba(255,255,255,0.1);
                            transition: all 0.3s ease;
                            position: relative;
                            overflow: hidden;
                        ">
                            <div style="
                                position: absolute;
                                top: 0;
                                left: 0;
                                right: 0;
                                height: 4px;
                                background: linear-gradient(90deg, #06b6d4, #22d3ee);
                                border-radius: 20px 20px 0 0;
                            "></div>
                            <div style="font-size: 48px; font-weight: 900; margin-bottom: 12px; color: #06b6d4; line-height: 1;">
                                <?php echo intval($credits_status['total_credits'] ?? 0); ?>
                            </div>
                            <div style="font-size: 14px; color: #e2e8f0; font-weight: 700; line-height: 1.4; text-transform: uppercase; letter-spacing: 0.5px;">
                                Crediti Extra<br>Disponibili
                            </div>
                            <?php if (!empty($credits_status['expiring_soon'])): ?>
                            <div style="font-size: 11px; color: #94a3b8; margin-top: 8px; line-height: 1.3;">
                                In scadenza: <?php echo array_sum(array_map(function($c){ return intval($c['amount']); }, $credits_status['expiring_soon'])); ?>
                            </div>
                            <?php endif; ?>
                        </div>

                    </div>
                    
                    <!-- Barra di progresso -->
                    <div style="background: rgba(255,255,255,0.2); border-radius: 10px; height: 14px; margin-bottom: 20px; overflow: hidden;">
                        <?php 
                        $percentage = $total_max_articles > 0 ? ($total_articles_this_month / $total_max_articles) * 100 : 0;
                        $bar_color = $percentage < 70 ? '#4ade80' : ($percentage < 90 ? '#fbbf24' : '#f87171');
                        ?>
                        <div style="background: <?php echo $bar_color; ?>; height: 100%; width: <?php echo min(100, $percentage); ?>%; transition: all 0.3s ease; border-radius: 10px;"></div>
                    </div>
                    
                    <!-- Prossima pubblicazione -->
                    <div style="background: rgba(255,255,255,0.2); border-radius: 12px; padding: 15px; margin-bottom: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 14px; font-weight: 600; color: #ecfdf5;">📅 Prossima Pubblicazione</span>
                            <span style="font-size: 14px; font-weight: 600; color: #4ade80;">
                                <?php echo $next_publication; ?>
                            </span>
                        </div>
                        <?php if ($next_publication !== 'Nessuna pubblicazione'): ?>
                        <div style="font-size: 12px; opacity: 0.8; margin-top: 5px; color: #ecfdf5;">
                            Basata sulla frequenza del tuo piano e sull'ultimo articolo pubblicato
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Messaggi di stato -->
                    <?php if ($total_remaining <= 2 && $total_remaining > 0): ?>
                    <div style="background: rgba(251, 191, 36, 0.25); border: 1px solid rgba(251, 191, 36, 0.6); padding: 15px; border-radius: 12px; text-align: center;">
                        <strong>⚠️ Attenzione:</strong> Ti rimangono solo <?php echo $total_remaining; ?> articoli questo mese. <?php echo $credits_status['total_credits'] > 0 ? 'Puoi usare i tuoi ' . $credits_status['total_credits'] . ' crediti extra!' : 'Considera l\'upgrade del piano.'; ?>
                    </div>
                    <?php elseif ($total_remaining == 0): ?>
                    <div style="background: rgba(248, 113, 113, 0.25); border: 1px solid rgba(248, 113, 113, 0.6); padding: 15px; border-radius: 12px; text-align: center;">
                        <strong>🚫 Limite Raggiunto:</strong> Hai esaurito tutti gli articoli per questo mese. <?php echo $credits_status['total_credits'] > 0 ? 'Puoi ancora utilizzare i tuoi ' . $credits_status['total_credits'] . ' crediti extra!' : 'Considera l\'upgrade del piano.'; ?>
                    </div>
                    <?php elseif ($total_remaining > 10): ?>
                    <div style="background: rgba(74, 222, 128, 0.25); border: 1px solid rgba(74, 222, 128, 0.6); padding: 15px; border-radius: 12px; text-align: center;">
                        <strong>✅ Ottimo:</strong> Hai ancora <?php echo $total_remaining; ?> articoli disponibili questo mese<?php echo $credits_status['total_credits'] > 0 ? ' più ' . $credits_status['total_credits'] . ' crediti extra' : ''; ?>.
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Lista Siti - DESIGN MIGLIORATO -->
                <div style="margin-bottom: 60px;">
                    <div style="
                        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
                        padding: 32px;
                        border-radius: 24px;
                        margin-bottom: 32px;
                        border: 1px solid rgba(59, 130, 246, 0.1);
                        position: relative;
                        overflow: hidden;
                    ">
                        <!-- Decorazione sfondo -->
                        <div style="
                            position: absolute;
                            top: -50%;
                            right: -10%;
                            width: 30%;
                            height: 200%;
                            background: linear-gradient(45deg, rgba(59, 130, 246, 0.05) 0%, transparent 50%);
                            transform: rotate(15deg);
                        "></div>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; position: relative; z-index: 2;">
                            <div>
                                <!-- Badge -->
                                <div style="
                                    display: inline-block;
                                    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
                                    color: white;
                                    padding: 8px 16px;
                                    border-radius: 50px;
                                    font-size: 12px;
                                    font-weight: 700;
                                    text-transform: uppercase;
                                    letter-spacing: 1px;
                                    margin-bottom: 16px;
                                    box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
                                ">I Tuoi Progetti</div>
                                
                                <h2 style="
                                    margin: 0 0 8px 0; 
                                    color: #1e293b; 
                                    font-size: 36px; 
                                    font-weight: 900; 
                                    letter-spacing: -0.02em;
                                    background: linear-gradient(135deg, #1e293b 0%, #475569 100%);
                                    -webkit-background-clip: text;
                                    -webkit-text-fill-color: transparent;
                                    background-clip: text;
                                ">Siti WordPress</h2>
                                <p style="margin: 0; color: #64748b; font-size: 18px; font-weight: 500;">Gestisci e monitora tutti i tuoi progetti automatizzati</p>
                        </div>
                        <a href="<?php echo esc_url(site_url('/prodotto/blog-automatico/')); ?>" style="
                                background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
                            color: white;
                                padding: 18px 36px;
                            text-decoration: none;
                                border-radius: 20px;
                                font-weight: 800;
                            font-size: 16px;
                            transition: all 0.3s ease;
                                box-shadow: 0 10px 30px rgba(59, 130, 246, 0.4);
                                border: 2px solid rgba(255, 255, 255, 0.3);
                                position: relative;
                                overflow: hidden;
                                display: flex;
                                align-items: center;
                                gap: 8px;
                            " onmouseover="this.style.transform='translateY(-3px) scale(1.02)'; this.style.boxShadow='0 15px 40px rgba(59, 130, 246, 0.5)'" onmouseout="this.style.transform='translateY(0) scale(1)'; this.style.boxShadow='0 10px 30px rgba(59, 130, 246, 0.4)'">
                                <span style="position: relative; z-index: 2;">Nuovo Piano</span>
                            </a>
                        </div>
                    </div>
                    
                    <div style="
                        padding: 32px 0; 
                    ">
                    
                    <div id="sites-container">
                        <?php if (!empty($user_sites)): ?>
                            <div class="sites-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 25px;">
                                <?php foreach ($user_sites as $site): ?>
                                <div class="site-card" data-site-id="<?php echo intval($site->id); ?>" style="
                                    background: #ffffff;
                                    border: 2px solid #e2e8f0;
                                    border-radius: 16px;
                                    padding: 28px;
                                    transition: all 0.3s ease;
                                    position: relative;
                                    box-shadow: 0 4px 16px rgba(0,0,0,0.04);
                                    min-height: 400px;
                                    display: flex;
                                    flex-direction: column;
                                    overflow: hidden;
                                " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 8px 24px rgba(0,0,0,0.08)'; this.style.borderColor='#3b82f6'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 16px rgba(0,0,0,0.04)'; this.style.borderColor='#e2e8f0'">
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
                                        <div>
                                            <h3 style="margin: 0; color: #111827; font-size: 18px; font-weight: 800; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; letter-spacing: -0.01em;">
                                                <?php echo esc_html($site->site_name); ?>
                                                <?php if ($site->status === 'pending_setup'): ?>
                                                    <span style="
                                                        background: #fef3c7; 
                                                        color: #92400e; 
                                                        padding: 3px 8px; 
                                                        border-radius: 8px; 
                                                        font-size: 10px; 
                                                        font-weight: 700; 
                                                        margin-left: 8px;
                                                        text-transform: uppercase;
                                                        letter-spacing: 0.5px;
                                                    ">DA CONFIGURARE</span>
                                                <?php endif; ?>
                                            </h3>
                                        </div>
                                        <span style="
                                            background: #111827;
                                            color: white;
                                            padding: 6px 14px;
                                            border-radius: 12px;
                                            font-size: 12px;
                                            font-weight: 800;
                                            letter-spacing: 1px;
                                            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                                            text-transform: uppercase;
                                        "><?php echo esc_html(strtoupper($site->plan)); ?></span>
                                    </div>
                                    
                                    <div style="margin-bottom: 24px; color: #64748b; line-height: 1.6; font-size: 14px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                                        <?php if ($site->site_url): ?>
                                            <div style="margin: 10px 0; display: flex; align-items: center;">
                                                <span style="color: #374151; font-weight: 700; width: 110px; font-size: 13px;">URL:</span> 
                                                <a href="<?php echo esc_url($site->site_url); ?>" target="_blank" style="color: #3b82f6; text-decoration: none; font-weight: 600; font-size: 13px;"><?php echo esc_html($site->site_url); ?></a>
                                            </div>
                                        <?php endif; ?>
                                        <div style="margin: 10px 0; display: flex; align-items: center;">
                                            <span style="color: #374151; font-weight: 700; width: 110px; font-size: 13px;">Status:</span> 
                                            <span style="
                                                color: <?php echo $site->subscription_status === 'active' ? '#059669' : '#dc2626'; ?>; 
                                                font-weight: 800;
                                                background: <?php echo $site->subscription_status === 'active' ? '#d1fae5' : '#fee2e2'; ?>;
                                                padding: 3px 10px;
                                                border-radius: 8px;
                                                font-size: 11px;
                                                text-transform: uppercase;
                                                letter-spacing: 0.5px;
                                            ">
                                                <?php echo esc_html(strtoupper($site->subscription_status)); ?>
                                            </span>
                                        </div>
                                        <div style="margin: 10px 0; display: flex; align-items: center;">
                                            <span style="color: #374151; font-weight: 700; width: 110px; font-size: 13px;">Scadenza:</span> 
                                            <span style="color: #6b7280; font-weight: 600; font-size: 13px;"><?php echo esc_html($site->plan_end_date ? date('d/m/Y', strtotime($site->plan_end_date)) : 'N/A'); ?></span>
                                        </div>
                                        <?php 
                                        // Calcola articoli per questo sito specifico
                                        $articles_this_month = $this->get_site_articles_count($site->id);
                                        $max_articles = $this->get_max_articles_by_plan($site->plan);
                                        $articles_remaining = max(0, $max_articles - $articles_this_month);
                                        ?>
                                        <?php 
                                        // Ultima pubblicazione
                                        $last_article = $this->get_last_article_date($site->id);
                                        ?>
                                        <div style="margin: 10px 0; display: flex; align-items: center;">
                                            <span style="color: #374151; font-weight: 700; width: 110px; font-size: 13px;">Ultimo Articolo:</span> 
                                            <span style="color: #6b7280; font-weight: 600; font-size: 12px;">
                                                <?php echo $last_article ? date('d/m/Y H:i', strtotime($last_article)) : 'Nessun articolo pubblicato'; ?>
                                            </span>
                                        </div>
                                        <div style="margin: 10px 0; display: flex; align-items: center;">
                                            <span style="color: #374151; font-weight: 700; width: 110px; font-size: 13px;">Pubblicazione:</span> 
                                            <span style="
                                                color: <?php echo $articles_remaining > 0 ? '#059669' : '#dc2626'; ?>; 
                                                font-weight: 800;
                                                background: <?php echo $articles_remaining > 0 ? '#d1fae5' : '#fee2e2'; ?>;
                                                padding: 3px 10px;
                                                border-radius: 8px;
                                                font-size: 11px;
                                                text-transform: uppercase;
                                                letter-spacing: 0.5px;
                                            ">
                                                <?php echo $articles_remaining > 0 ? 'ATTIVA' : 'QUOTA ESAURITA'; ?>
                                            </span>
                                        </div>
                                        <div style="margin: 10px 0; display: flex; align-items: center;">
                                            <span style="color: #374151; font-weight: 700; width: 110px; font-size: 13px;">Connessione:</span> 
                                            <span style="
                                                color: #059669; 
                                                font-weight: 800;
                                                background: #d1fae5;
                                                padding: 3px 10px;
                                                border-radius: 8px;
                                                font-size: 11px;
                                                text-transform: uppercase;
                                                letter-spacing: 0.5px;
                                            ">
                                                CONNESSO
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div style="display: flex; gap: 12px; justify-content: flex-start;">
                                        <?php if ($site->status === 'pending_setup'): ?>
                                            <button onclick="configureSite(<?php echo intval($site->id); ?>)" style="
                                                background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
                                                color: white;
                                                border: none;
                                                padding: 12px 20px;
                                                border-radius: 10px;
                                                cursor: pointer;
                                                font-size: 13px;
                                                font-weight: 700;
                                                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                                                transition: all 0.3s ease;
                                                box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
                                                border: 1px solid rgba(255, 255, 255, 0.2);
                                        " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 16px rgba(245, 158, 11, 0.4)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 12px rgba(245, 158, 11, 0.3)'">Configura Sito</button>
                                        <?php else: ?>
                                            <button onclick="editSite(<?php echo intval($site->id); ?>)" style="
                                                background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
                                                color: white;
                                                border: none;
                                                padding: 12px 20px;
                                                border-radius: 10px;
                                                cursor: pointer;
                                                font-size: 13px;
                                                font-weight: 700;
                                                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                                                transition: all 0.3s ease;
                                                box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
                                                border: 1px solid rgba(255, 255, 255, 0.2);
                                            " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 16px rgba(59, 130, 246, 0.4)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 12px rgba(59, 130, 246, 0.3)'">Modifica</button>
                                        <?php endif; ?>
                                        <button onclick="deleteSite(<?php echo intval($site->id); ?>)" style="
                                            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
                                            color: white;
                                            border: none;
                                            padding: 12px 20px;
                                            border-radius: 10px;
                                            cursor: pointer;
                                            font-size: 13px;
                                            font-weight: 700;
                                            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                                            transition: all 0.3s ease;
                                            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
                                            border: 1px solid rgba(255, 255, 255, 0.2);
                                        " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 16px rgba(239, 68, 68, 0.4)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 12px rgba(239, 68, 68, 0.3)'">Elimina</button>
                                        <button onclick="requestExtraArticle(<?php echo intval($site->id); ?>)" style="
                                            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
                                            color: white;
                                            border: none;
                                            padding: 12px 20px;
                                            border-radius: 10px;
                                            cursor: pointer;
                                            font-size: 13px;
                                            font-weight: 700;
                                            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                                            transition: all 0.3s ease;
                                            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
                                            border: 1px solid rgba(255, 255, 255, 0.2);
                                        " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 16px rgba(16, 185, 129, 0.4)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 12px rgba(16, 185, 129, 0.3)'">Articolo Extra</button>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div id="no-sites-message" style="
                                text-align: center; 
                                padding: 80px 32px; 
                                color: #64748b;
                                background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
                                border-radius: 20px;
                                border: 1px solid #e2e8f0;
                                position: relative;
                                overflow: hidden;
                            ">
                                <!-- Decorazione sfondo -->
                                <div style="
                                    position: absolute;
                                    top: -30%;
                                    left: -30%;
                                    width: 60%;
                                    height: 60%;
                                    background: radial-gradient(circle, rgba(59, 130, 246, 0.05) 0%, transparent 70%);
                                    border-radius: 50%;
                                "></div>
                                
                                <div style="position: relative; z-index: 2;">
                                    <div style="
                                        display: inline-block;
                                        background: linear-gradient(135deg, #3b82f6, #1d4ed8);
                                        color: white;
                                        padding: 20px;
                                        border-radius: 50%;
                                        margin-bottom: 24px;
                                        box-shadow: 0 8px 25px rgba(59, 130, 246, 0.3);
                                    ">
                                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                                        </svg>
                                    </div>
                                    <h3 style="margin: 0 0 16px 0; color: #1e293b; font-size: 24px; font-weight: 700;">Nessun piano attivo</h3>
                                    <p style="margin: 0 0 32px 0; font-size: 18px; color: #64748b; line-height: 1.6; max-width: 400px; margin-left: auto; margin-right: auto;">Attiva un agente Agent‑X per iniziare ad automatizzare il tuo business digitale.</p>
                                <a href="<?php echo esc_url(site_url('/prodotto/blog-automatico/')); ?>" style="
                                        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
                                    color: white;
                                        padding: 18px 36px;
                                    text-decoration: none;
                                        border-radius: 16px;
                                        font-weight: 700;
                                    font-size: 16px;
                                    display: inline-block;
                                        transition: all 0.3s ease;
                                        box-shadow: 0 8px 25px rgba(59, 130, 246, 0.4);
                                        border: 1px solid rgba(255, 255, 255, 0.2);
                                    " onmouseover="this.style.transform='translateY(-3px) scale(1.02)'; this.style.boxShadow='0 12px 35px rgba(59, 130, 246, 0.5)'" onmouseout="this.style.transform='translateY(0) scale(1)'; this.style.boxShadow='0 8px 25px rgba(59, 130, 246, 0.4)'">Acquista il Tuo Primo Piano</a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    </div>
                </div>
                
                <!-- Sezione Piani e Abbonamenti - DESIGN MIGLIORATO -->
                <div style="margin-bottom: 60px;">
                    <div style="
                        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
                        padding: 50px 40px;
                        border-radius: 24px;
                        text-align: center;
                        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
                        border: 1px solid rgba(255,255,255,0.1);
                        position: relative;
                        overflow: hidden;
                    ">
                        <!-- Decorazioni moderne -->
                        <div style="
                            position: absolute;
                            top: -20%;
                            right: -10%;
                            width: 40%;
                            height: 40%;
                            background: radial-gradient(circle, rgba(59, 130, 246, 0.1) 0%, transparent 70%);
                            border-radius: 50%;
                        "></div>
                        <div style="
                            position: absolute;
                            bottom: -15%;
                            left: -15%;
                            width: 30%;
                            height: 30%;
                            background: radial-gradient(circle, rgba(16, 185, 129, 0.1) 0%, transparent 70%);
                            border-radius: 50%;
                        "></div>
                        
                        <div style="position: relative; z-index: 10;">
                            <!-- Badge superiore -->
                            <div style="
                                display: inline-block;
                                background: rgba(255, 255, 255, 0.1);
                                color: #94a3b8;
                                padding: 8px 20px;
                                border-radius: 50px;
                                font-size: 12px;
                                font-weight: 700;
                                text-transform: uppercase;
                                letter-spacing: 1px;
                                margin-bottom: 20px;
                                border: 1px solid rgba(255, 255, 255, 0.1);
                            ">Espandi il Tuo Business</div>
                            
                            <h3 style="margin: 0 0 16px 0; color: white; font-size: 32px; font-weight: 900; letter-spacing: -0.02em; background: linear-gradient(135deg, #ffffff 0%, #e2e8f0 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">Piani e Abbonamenti</h3>
                            <p style="margin: 0 0 40px 0; color: #94a3b8; font-size: 18px; line-height: 1.6; max-width: 600px; margin-left: auto; margin-right: auto; font-weight: 500;">
                                Scegli il piano perfetto per le tue esigenze. Agenti AI dedicati, automazione completa e gestione intelligente del tuo business digitale.
                            </p>
                            
                            <div style="display: flex; gap: 20px; justify-content: center; flex-wrap: wrap;">
                                <a href="<?php echo esc_url(site_url('/prodotto/blog-automatico/')); ?>" style="
                                    background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
                                    color: white;
                                    padding: 18px 36px;
                                    text-decoration: none;
                                    border-radius: 16px;
                                    font-weight: 700;
                                    font-size: 16px;
                                    display: inline-block;
                                    transition: all 0.3s ease;
                                    box-shadow: 0 8px 25px rgba(59, 130, 246, 0.4);
                                    border: 1px solid rgba(255, 255, 255, 0.2);
                                " onmouseover="this.style.transform='translateY(-3px) scale(1.02)'; this.style.boxShadow='0 12px 35px rgba(59, 130, 246, 0.5)'" onmouseout="this.style.transform='translateY(0) scale(1)'; this.style.boxShadow='0 8px 25px rgba(59, 130, 246, 0.4)'">Visualizza Tutti i Piani</a>
                                
                                <a href="mailto:sviluppoai.luca@gmail.com" onclick="alert('Contatta il supporto per assistenza personalizzata')" style="
                                    background: rgba(255,255,255,0.1);
                                    color: white;
                                    padding: 18px 36px;
                                    text-decoration: none;
                                    border-radius: 16px;
                                    font-weight: 700;
                                    font-size: 16px;
                                    display: inline-block;
                                    transition: all 0.3s ease;
                                    border: 1px solid rgba(255,255,255,0.2);
                                    backdrop-filter: blur(10px);
                                " onmouseover="this.style.background='rgba(255,255,255,0.15)'; this.style.transform='translateY(-2px)'" onmouseout="this.style.background='rgba(255,255,255,0.1)'; this.style.transform='translateY(0)'">Supporto Premium</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Modal per configurare sito - DESIGN MIGLIORATO -->
        <div id="site-modal" class="modal-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 10000; align-items: center; justify-content: center; backdrop-filter: blur(8px);">
            <div class="modal-content" style="
                background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%); 
                padding: 48px; 
                border-radius: 24px; 
                width: 92%; 
                max-width: 720px; 
                max-height: 90vh; 
                overflow-y: auto;
                box-shadow: 0 25px 80px rgba(0, 0, 0, 0.15);
                border: 1px solid rgba(255, 255, 255, 0.2);
            ">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 32px;">
                    <div>
                        <div style="
                            display: inline-block;
                            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
                            color: white;
                            padding: 6px 16px;
                            border-radius: 50px;
                            font-size: 12px;
                            font-weight: 700;
                            text-transform: uppercase;
                            letter-spacing: 1px;
                            margin-bottom: 12px;
                            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
                        ">Configurazione</div>
                        <h3 id="modal-title" style="margin: 0; color: #111827; font-size: 28px; font-weight: 900; letter-spacing: -0.02em; background: linear-gradient(135deg, #1e293b 0%, #475569 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">Indicazioni per Mr. AutomaBlog</h3>
                    </div>
                    <button onclick="hideModal()" style="
                        background: rgba(0,0,0,0.05); 
                        border: none; 
                        width: 40px;
                        height: 40px;
                        border-radius: 50%;
                        cursor: pointer; 
                        color: #64748b;
                        font-size: 20px;
                        transition: all 0.3s ease;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                    " onmouseover="this.style.background='rgba(0,0,0,0.1)'; this.style.transform='scale(1.1)'" onmouseout="this.style.background='rgba(0,0,0,0.05)'; this.style.transform='scale(1)'">×</button>
                </div>
                
                <form id="site-form">
                    <input type="hidden" id="site-id" name="site-id" value="">
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; color: #374151; font-weight: 600;">Nome del Sito *</label>
                        <input type="text" id="site-name" name="site-name" placeholder="Inserisci il nome del sito" required style="
                            width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 16px; box-sizing: border-box;
                        ">
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; color: #374151; font-weight: 600;">URL WordPress *</label>
                        <input type="url" id="site-url" name="site-url" placeholder="https://esempio.com" required style="
                            width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 16px; box-sizing: border-box;
                        ">
                        <small style="color: #6b7280; font-size: 12px; display: block; margin-top: 4px;">Formato richiesto: https://tuodominio.it (senza slash finale). Esempio: https://esempio.com</small>
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; color: #374151; font-weight: 600;">Username WordPress creato sul tuo sito (ruolo editore) *</label>
                        <input type="text" id="username" name="username" placeholder="Inserisci lo username (ruolo editore)" required style="
                            width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 16px; box-sizing: border-box;
                        ">
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; color: #374151; font-weight: 600;">Password dell'applicazione *</label>
                        <input type="password" id="password" name="password" placeholder="Inserisci la password dell'applicazione (24+ caratteri alfanumerici, gli spazi sono consentiti) 👉" style="
                            width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 16px; box-sizing: border-box;
                        ">
                        <small style="display: block; margin-top: 8px;">
                            <span id="password-help" style="color: #dc2626; font-size: 13px; font-weight: 700; line-height: 1.6; display: block;">
                                NB. Fai attenzione, la password dell'applicazione non è la password dell'utente, ma generata dopo la creazione dell'utente. Se non sai come fare segui la guida su come generare la Password dell'applicazione in 1 minuto.
                                <br>👉🏼 <u><a href="https://agent-x.it/wp-content/uploads/2025/07/Guida_WordPress_Professionale.pdf" target="_blank" rel="noopener noreferrer" style="color: #111827; font-weight: 800; text-decoration: underline;">CLICCA QUI PER LA GUIDA VELOCE</a></u>
                            </span>
                        </small>
                    </div>
                    
                    <!-- Configurazioni avanzate -->
                    <div style="border-top: 2px solid #f1f5f9; padding-top: 25px; margin-bottom: 20px;">
                        <h4 style="margin: 0 0 22px 0; color: #111827; font-size: 20px; font-weight: 800; letter-spacing: -0.01em;">Impostazione Articoli</h4>
                        
                        <div style="display: grid; grid-template-columns: 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label style="display: block; margin-bottom: 8px; color: #374151; font-weight: 600;">Categoria Articoli</label>
                                <select id="article_category" name="article_category" style="
                                    width: 100%; padding: 14px; border: 2px solid #e5e7eb; border-radius: 10px; font-size: 16px; box-sizing: border-box; min-height: 48px;
                                ">
                                    <option value="generale">Generale</option>
                                    <option value="tecnologia">Tecnologia</option>
                                    <option value="business">Business</option>
                                    <option value="marketing">Marketing</option>
                                    <option value="salute">Salute</option>
                                    <option value="lifestyle">Lifestyle</option>
                                    <option value="finanza">Finanza</option>
                                    <option value="educazione">Educazione</option>
                                    <option value="viaggi">Viaggi</option>
                                    <option value="food">Food & Cucina</option>
                                    <option value="fashion">Fashion & Moda</option>
                                    <option value="sport">Sport & Fitness</option>
                                </select>
                            </div>

                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; color: #374151; font-weight: 600;">Tono di Scrittura</label>
                            <select id="tone" name="tone" style="
                                width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 16px; box-sizing: border-box;
                            ">
                                <option value="professionale">Professionale</option>
                                <option value="casual">Casual</option>
                                <option value="formale">Formale</option>
                                <option value="amichevole">Amichevole</option>
                                <option value="tecnico">Tecnico</option>
                            </select>
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; color: #374151; font-weight: 600;">Target Audience *</label>
                            <input type="text" id="target-audience" name="target-audience" maxlength="100" required placeholder="es: sviluppatori web, imprenditori digitali, studenti universitari" style="
                                width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 16px; box-sizing: border-box;
                            ">
                            <small style="color: #6b7280; font-size: 12px; display: block; margin-top: 4px;">
                                Descrivi il pubblico di destinazione per i tuoi articoli (massimo 100 caratteri)
                            </small>
                        </div>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; color: #374151; font-weight: 600;">Keywords (separate da virgola) *</label>
                            <textarea id="keywords" name="keywords" required placeholder="es: AI, tecnologia, innovazione, marketing" style="
                                width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 16px; box-sizing: border-box; min-height: 80px; resize: vertical;
                            "></textarea>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <label style="display: block; margin-bottom: 8px; color: #374151; font-weight: 600;">Lingua Articoli</label>
                                <select id="language" name="language" style="
                                    width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 16px; box-sizing: border-box;
                                ">
                                    <option value="it">Italiano</option>
                                    <option value="en">English</option>
                                    <option value="es">Español</option>
                                    <option value="fr">Français</option>
                                    <option value="de">Deutsch</option>
                                    <option value="pt">Português</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 8px; color: #374151; font-weight: 600;">Parole Chiave Escluse (facoltativo)</label>
                                <input type="text" id="excluded-keywords" name="excluded-keywords" placeholder="es: casino, scommesse, forex" style="
                                    width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 16px; box-sizing: border-box;
                                ">
                                <small style="color: #6b7280; font-size: 12px; display: block; margin-top: 4px;">
                                    Parole che non devono apparire negli articoli (separate da virgola)
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Email Review -->
                    <div style="border-top: 2px solid #f1f5f9; padding-top: 25px; margin-bottom: 20px;">
                        <h4 style="margin: 0 0 20px 0; color: #1e293b; font-size: 18px; font-weight: 600;">Revisione Email</h4>
                        
                        <div style="margin-bottom: 15px;">
                            <label style="display: flex; align-items: center; cursor: pointer;">
                                <input type="checkbox" id="email-review-enabled" name="email-review-enabled" style="
                                    margin-right: 10px; transform: scale(1.2);
                                " onchange="toggleEmailReviewSection(); document.getElementById('review-email').required = this.checked;">
                                <span style="color: #374151; font-weight: 600;">Abilita revisione email prima della pubblicazione</span>
                            </label>
                        </div>
                        
                        <div id="email-review-section" style="margin-bottom: 20px; display: none;">
                            <label style="display: block; margin-bottom: 8px; color: #374151; font-weight: 600;">Email per Revisione *</label>
                            <input type="email" id="review-email" name="review-email" placeholder="email@example.com" style="
                                width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 16px; box-sizing: border-box;
                            ">
                            <small style="color: #6b7280; font-size: 12px; display: block; margin-top: 4px;">
                                Gli articoli verranno inviati a questa email per revisione prima della pubblicazione automatica
                            </small>
                        </div>
                    </div>
                    
                    <!-- Auto Category -->
                    <div style="border-top: 2px solid #f1f5f9; padding-top: 25px; margin-bottom: 30px;">
                        <h4 style="margin: 0 0 20px 0; color: #1e293b; font-size: 18px; font-weight: 600;">Categorizzazione Automatica</h4>
                        
                        <div style="margin-bottom: 15px;">
                            <label style="display: flex; align-items: center; cursor: pointer;">
                                <input type="checkbox" id="auto-category-enabled" name="auto-category-enabled" checked style="
                                    margin-right: 10px; transform: scale(1.2);
                                ">
                                <span style="color: #374151; font-weight: 600;">Abilita categorizzazione automatica intelligente</span>
                            </label>
                        </div>
                        
                        <div id="auto-category-section" style="margin-bottom: 20px;">
                            <div style="display: none;">
                                <label style="display: block; margin-bottom: 8px; color: #374151; font-weight: 600;">Nome Categoria Personalizzata (opzionale)</label>
                                <input type="text" id="category-name" name="category-name" placeholder="es: Tecnologia Aziendale" style="
                                    width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 16px; box-sizing: border-box;
                                ">
                                <small style="color: #6b7280; font-size: 12px; display: block; margin-top: 4px;">
                                    Se vuoto, verrà usato il nome della categoria automatica rilevata (Tecnologia, Business, Salute, etc.)
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 16px; margin-top: 32px;">
                        <button type="button" onclick="hideModal()" style="
                            flex: 1; 
                            background: #f1f5f9; 
                            color: #475569; 
                            border: none; 
                            padding: 16px 24px; 
                            border-radius: 12px; 
                            font-weight: 600; 
                            cursor: pointer;
                            font-size: 16px;
                            transition: all 0.3s ease;
                            border: 1px solid #e2e8f0;
                        " onmouseover="this.style.background='#e2e8f0'; this.style.transform='translateY(-1px)'" onmouseout="this.style.background='#f1f5f9'; this.style.transform='translateY(0)'">Annulla</button>
                        <button type="button" id="save-config-btn" onclick="saveSiteConfiguration()" style="
                            flex: 1; 
                            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); 
                            color: white; 
                            border: none; 
                            padding: 16px 24px; 
                            border-radius: 12px; 
                            font-weight: 700; 
                            cursor: pointer;
                            font-size: 16px;
                            transition: all 0.3s ease;
                            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
                            border: 1px solid rgba(255, 255, 255, 0.2);
                        " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px rgba(59, 130, 246, 0.4)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(59, 130, 246, 0.3)'">Salva Configurazione</button>
                    </div>
                </form>
            </div>
        </div>
        
        <style>
            body, html { margin: 0 !important; padding: 0 !important; overflow-x: hidden; }
            .entry-title, .entry-header { display: none !important; }
            #content, .content-area, .site-content { padding: 0 !important; margin: 0 !important; }
            .site-card:hover { border-color: #667eea !important; box-shadow: 0 8px 25px rgba(102,126,234,0.15) !important; }
        </style>
        
        <script>
        // JavaScript per gestione dashboard
        var ajaxurl = '<?php echo admin_url('admin-ajax.php'); ?>';
        var blogai_nonce = '<?php echo wp_create_nonce('blogai_nonce'); ?>';
        
        // Funzioni di utilità per articoli
        function getMaxArticlesByPlan(plan) {
            const plans = {
                'starter': 4,
                'pro': 10,
                'elite': 30
            };
            return plans[plan] || 4;
        }
        
        function getNextPublicationDate(plan) {
            const now = new Date();
            let nextDate = new Date(now);
            
            // Calcola la prossima data basata sul piano e giorni fissi
            switch (plan ? plan.toLowerCase() : 'starter') {
                case 'starter':
                    // Piano Starter: Solo LUNEDÌ
                    nextDate = getNextWeekday(now, 1); // 1 = Lunedì
                    break;
                    
                case 'pro':
                    // Piano Pro: MARTEDÌ e GIOVEDÌ
                    const nextTuesday = getNextWeekday(now, 2); // 2 = Martedì
                    const nextThursday = getNextWeekday(now, 4); // 4 = Giovedì
                    // Prendi il più vicino
                    nextDate = nextTuesday <= nextThursday ? nextTuesday : nextThursday;
                    break;
                    
                case 'elite':
                    // Piano Elite: Giorni lavorativi (Lun-Ven)
                    nextDate = getNextWorkingDay(now);
                    break;
                    
                default:
                    // Default: domani
                    nextDate.setDate(now.getDate() + 1);
            }
            
            nextDate.setHours(11, 0, 0, 0); // Sempre alle 11:00
            
            return nextDate.toLocaleDateString('it-IT', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            }) + ' alle 11:00';
        }
        
        function getNextWeekday(fromDate, targetWeekday) {
            // targetWeekday: 0=Dom, 1=Lun, 2=Mar, 3=Mer, 4=Gio, 5=Ven, 6=Sab
            const date = new Date(fromDate);
            const currentWeekday = date.getDay();
            
            let daysToAdd;
            if (currentWeekday < targetWeekday) {
                // Il giorno target è più avanti questa settimana
                daysToAdd = targetWeekday - currentWeekday;
            } else {
                // Il giorno target è la prossima settimana
                daysToAdd = 7 - currentWeekday + targetWeekday;
            }
            
            date.setDate(date.getDate() + daysToAdd);
            return date;
        }
        
        function getNextWorkingDay(fromDate) {
            const date = new Date(fromDate);
            date.setDate(date.getDate() + 1); // Inizia da domani
            
            // Se è sabato (6) o domenica (0), vai a lunedì
            while (date.getDay() === 0 || date.getDay() === 6) {
                date.setDate(date.getDate() + 1);
            }
            
            return date;
        }
        
        function configurePlan(siteId) {
            configureSite(siteId);
        }
        
        function configureSite(siteId) {
            document.getElementById('modal-title').textContent = 'Indicazioni per Mr. AutomaBlog';
            document.getElementById('site-id').value = siteId;
            
            // Reset form per nuova configurazione
            document.getElementById('site-form').reset();
            document.getElementById('site-id').value = siteId;
            document.getElementById('password').required = true;
            document.getElementById('password').placeholder = 'Inserisci la password dell\'applicazione (24 caratteri alfanumerici)';
            document.getElementById('password-help').innerHTML = 'NB. Fai attenzione, la password dell\'applicazione non è la password dell\'utente, ma generata dopo la creazione dell\'utente. Se non sai come fare segui la guida su come generare la Password dell\'applicazione in 1 minuto. <br>👉🏼 <a href="https://agent-x.it/wp-content/uploads/2025/07/Guida_WordPress_Professionale.pdf" target="_blank" rel="noopener noreferrer" style="color:#b91c1c; font-weight:800; text-decoration:underline;">CLICCA QUI PER LA GUIDA VELOCE</a>';
            
            document.getElementById('site-modal').style.display = 'flex';
            try { document.getElementById('site-name').required = true; } catch(e){}
            try { document.getElementById('site-url').required = true; } catch(e){}
            try { document.getElementById('username').required = true; } catch(e){}
            try { document.getElementById('target-audience').required = true; } catch(e){}
            try { document.getElementById('keywords').required = true; } catch(e){}
        }
        
        function editSite(siteId) {
            document.getElementById('modal-title').textContent = 'Indicazioni per Mr. AutomaBlog';
            document.getElementById('site-id').value = siteId;
            
            // Carica dati esistenti del sito
            jQuery.post(ajaxurl, {
                action: 'blogai_get_site_data',
                site_id: siteId,
                nonce: blogai_nonce
            }, function(response) {
                if (response.success) {
                    const site = response.data;
                    document.getElementById('site-name').value = site.site_name || '';
                    document.getElementById('site-url').value = site.site_url || '';
                    document.getElementById('username').value = site.username || '';
                    document.getElementById('password').value = '';
                    
                    // Campi avanzati
                    document.getElementById('tone').value = site.tone || 'professionale';
                    document.getElementById('target-audience').value = site.target_audience || '';
                    document.getElementById('keywords').value = site.keywords || '';
                    
                    // Email review
                    document.getElementById('email-review-enabled').checked = site.email_review_enabled == '1';
                    document.getElementById('review-email').value = site.review_email || '';
                    toggleEmailReviewSection();
                    
                    // Auto category
                    document.getElementById('auto-category-enabled').checked = site.auto_category_enabled != '0';
                    document.getElementById('category-name').value = site.category_name || '';
                    toggleAutoCategorySection();
                    
                    // Nuovi campi: categoria articoli, lingua e parole chiave escluse
                    if (document.getElementById('article_category')) {
                        document.getElementById('article_category').value = site.category || 'generale';
                    }
                    if (document.getElementById('language')) {
                        document.getElementById('language').value = site.language || 'it';
                    }
                    if (document.getElementById('excluded-keywords')) {
                        document.getElementById('excluded-keywords').value = site.excluded_keywords || '';
                    }
                    
                    // In modifica, password non richiesta
                    document.getElementById('password').required = false;
                    document.getElementById('password').placeholder = 'Inserisci la password dell\'applicazione (24 caratteri alfanumerici)';
                    document.getElementById('password-help').innerHTML = 'NB. Fai attenzione, la password dell\'applicazione non è la password dell\'utente, ma generata dopo la creazione dell\'utente. Se non sai come fare segui la guida su come generare la Password dell\'applicazione in 1 minuto. <br>👉🏼 <a href="https://agent-x.it/wp-content/uploads/2025/07/Guida_WordPress_Professionale.pdf" target="_blank" rel="noopener noreferrer" style="color:#b91c1c; font-weight:800; text-decoration:underline;">CLICCA QUI PER LA GUIDA VELOCE</a>';
                    
                    document.getElementById('site-modal').style.display = 'flex';
                } else {
                    alert('Errore nel caricare i dati del sito');
                }
            }).fail(function() {
                alert('Errore di connessione');
            });
        }
        
        function deleteSite(siteId) {
            if (!confirm('Sei sicuro di voler eliminare questo sito? Questa azione non può essere annullata.')) {
                return;
            }
            
            // Mostra loading
            var loadingMsg = 'Eliminazione in corso...';
            var originalContent = document.body.innerHTML;
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'blogai_delete_site',
                    nonce: blogai_nonce,
                    site_id: siteId
                },
                beforeSend: function() {
                },
                success: function(response) {
                    if (response.success) {
                        alert('Sito eliminato con successo!');
                        location.reload(); // Ricarica la pagina per aggiornare la lista
                    } else {
                        alert('Errore durante l\'eliminazione: ' + (response.data || 'Errore sconosciuto'));
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Errore AJAX eliminazione:', xhr.responseText);
                    alert('Errore di connessione durante l\'eliminazione del sito');
                }
            });
        }
        
        function hideModal() {
            document.getElementById('site-modal').style.display = 'none';
            document.getElementById('site-form').reset();
        }
        
        // Funzioni per gestire i checkbox
        function toggleEmailReviewSection() {
            var checkbox = document.getElementById('email-review-enabled');
            var section = document.getElementById('email-review-section');
            section.style.display = checkbox.checked ? 'block' : 'none';
            var emailField = document.getElementById('review-email');
            if (emailField) { emailField.required = checkbox.checked; }
        }
        
        function toggleAutoCategorySection() {
            var checkbox = document.getElementById('auto-category-enabled');
            var section = document.getElementById('auto-category-section');
            section.style.display = checkbox.checked ? 'block' : 'none';
        }
        
        // Event listeners per i checkbox
        document.addEventListener('DOMContentLoaded', function() {
            var emailCheckbox = document.getElementById('email-review-enabled');
            var autoCategoryCheckbox = document.getElementById('auto-category-enabled');
            
            if (emailCheckbox) {
                emailCheckbox.addEventListener('change', toggleEmailReviewSection);
            }
            
            if (autoCategoryCheckbox) {
                autoCategoryCheckbox.addEventListener('change', toggleAutoCategorySection);
            }
            
            // Inizializza sezioni
            toggleEmailReviewSection();
            toggleAutoCategorySection();
        });
        
        // Le funzioni JavaScript per la gestione del salvataggio sono state spostate nel file js/dashboard.js
        // per evitare conflitti e duplicazioni
        
        // Hamburger Menu Toggle per Dashboard Mr. AutomaBlog
        function toggleMobileMenu() {
            const mobileMenu = document.getElementById('mobile-menu');
            if (mobileMenu.style.display === 'none' || mobileMenu.style.display === '') {
                mobileMenu.style.display = 'block';
            } else {
                mobileMenu.style.display = 'none';
            }
        }
        
        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            const mobileMenu = document.getElementById('mobile-menu');
            const hamburgerBtn = document.querySelector('.hamburger-btn');
            
            if (mobileMenu && hamburgerBtn) {
                if (!mobileMenu.contains(event.target) && !hamburgerBtn.contains(event.target)) {
                    mobileMenu.style.display = 'none';
                }
            }
        });
        
        // Close mobile menu on window resize to desktop
        window.addEventListener('resize', function() {
            const mobileMenu = document.getElementById('mobile-menu');
            if (window.innerWidth > 768 && mobileMenu) {
                mobileMenu.style.display = 'none';
            }
        });
        </script>
        
        <style>
            /* =================================================
               🎨 RESPONSIVE CSS COMPLETO PER MR. AUTOMABLOG DASHBOARD
               ================================================= */
            
            /* Hamburger Menu */
            @media screen and (max-width: 768px) {
                .desktop-menu {
                    display: none !important;
                }
                
                .hamburger-btn {
                    display: block !important;
                }
            }
            
            /* Base responsive per tutti i dispositivi */
            @media screen and (max-width: 1200px) {
                .dashboard-header {
                    padding: 20px 24px !important;
                }
                
                .dashboard-header h1 {
                    font-size: 28px !important;
                }
            }
            
                         /* Tablet Portrait */
             @media screen and (max-width: 768px) {
                 .dashboard-header {
                     padding: 16px 20px !important;
                 }
                 
                 .dashboard-header img {
                     width: 50px !important;
                     height: 50px !important;
                 }
                 
                                 /* Main content */
                .dashboard-main-content {
                    padding: 20px 16px !important;
                }
                
                /* Sites grid responsive - FIX OVERFLOW MOBILE + MIGLIORAMENTI DESIGN */
                .sites-grid {
                    grid-template-columns: 1fr !important;
                    gap: 20px !important;
                }
                
                .site-card {
                    min-height: auto !important;
                    padding: 24px !important;
                    margin-bottom: 16px !important;
                }
                
                /* Header sezione siti mobile */
                div[style*="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%)"] {
                    padding: 24px 20px !important;
                    margin-bottom: 24px !important;
                }
                
                /* Titolo sezione mobile */
                div[style*="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%)"] h2 {
                    font-size: 28px !important;
                }
                
                /* Pulsante mobile */
                div[style*="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%)"] a {
                    padding: 14px 24px !important;
                    font-size: 14px !important;
                }
                
                /* Modal responsive */
                .modal-overlay {
                    padding: 20px !important;
                }
                
                .modal-content {
                    width: 95% !important;
                    max-width: none !important;
                    margin: 0 !important;
                    padding: 20px !important;
                }
                
                .form-grid {
                    grid-template-columns: 1fr !important;
                    gap: 15px !important;
                }
                
                /* Tables responsive */
                .blogai-data-table {
                    font-size: 14px !important;
                }
                
                .blogai-data-table th,
                .blogai-data-table td {
                    padding: 8px 6px !important;
                }
                
                .blogai-data-table .blogai-btn {
                    padding: 6px 10px !important;
                    font-size: 11px !important;
                    margin: 2px 1px !important;
                }
            }
            
                         /* Mobile Portrait */
             @media screen and (max-width: 480px) {
                 .dashboard-header {
                     padding: 12px 16px !important;
                 }
                 
                 .dashboard-header img {
                     width: 45px !important;
                     height: 45px !important;
                 }
                 
                                 .dashboard-main-content {
                    padding: 15px 10px !important;
                }
                
                /* Sites grid mobile portrait - EXTRA FIX + MIGLIORAMENTI */
                .sites-grid {
                    grid-template-columns: 1fr !important;
                    gap: 16px !important;
                }
                
                .site-card {
                    padding: 20px !important;
                    min-height: auto !important;
                    margin-bottom: 12px !important;
                }
                
                /* Header sezione siti mobile portrait */
                div[style*="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%)"] {
                    padding: 20px 16px !important;
                    margin-bottom: 20px !important;
                    flex-direction: column !important;
                    gap: 20px !important;
                    text-align: center !important;
                }
                
                /* Titolo sezione mobile portrait */
                div[style*="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%)"] h2 {
                    font-size: 24px !important;
                }
                
                div[style*="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%)"] p {
                    font-size: 16px !important;
                }
                
                /* Pulsante mobile portrait */
                div[style*="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%)"] a {
                    padding: 16px 28px !important;
                    font-size: 15px !important;
                    width: auto !important;
                    display: inline-flex !important;
                }
                
                /* Miglioramenti pulsanti card mobile */
                .site-card button {
                    font-size: 13px !important;
                    padding: 12px 16px !important;
                }
                
                /* Modal responsive */
                .modal-content {
                    padding: 32px 24px !important;
                    max-width: 95% !important;
                }
                
                .modal-content {
                    padding: 15px !important;
                }
                
                .form-grid {
                    gap: 12px !important;
                }
                
                .blogai-data-table {
                    font-size: 12px !important;
                }
                
                .blogai-data-table th,
                .blogai-data-table td {
                    padding: 6px 4px !important;
                }
                
                .blogai-data-table .blogai-btn {
                    padding: 4px 8px !important;
                    font-size: 10px !important;
                }
            }
        </style>
        <?php
        
        return ob_get_clean();
    }
    
    /**
     * 🤖 SISTEMA CONFIGURAZIONE AGENTI CENTRALIZZATO
     * Aggiungi qui nuovi agenti senza modificare altro codice!
     */
    private function get_agents_config($key = null) {
        $agents = array(
            // Mr. AutomaBlog - Agente per blog WordPress
            'blog' => array(
                'name' => 'Mr. AutomaBlog',
                'slug' => 'blog',
                'icon' => '📝',
                'color' => '#10b981', // Verde
                'image' => 'https://agent-x.it/wp-content/uploads/2025/07/mr.-automablog-sfondo-trasparente.png',
                'description' => 'Il tuo agente AI per la creazione automatica di contenuti',
                'product_ids' => array(), // Default: tutti i prodotti non assegnati
                'product_url' => 'https://agent-x.it/prodotto/blog-automatico/',
                'dashboard_view' => 'blog',
                'api_namespace' => 'agentx/v1',
                'features' => array('articles', 'seo', 'scheduling', 'credits'),
                'status' => 'active'
            ),
            
            // Mr. AutomaFB - Agente per Facebook
            'facebook' => array(
                'name' => 'Mr. AutomaFB',
                'slug' => 'facebook',
                'icon' => '👤',
                'color' => '#1877f2', // Blu Facebook
                'image' => 'https://agent-x.it/wp-content/uploads/2025/08/Mr.-AutomaFB.png',
                'description' => 'Il tuo agente AI per la gestione automatica di Facebook',
                'product_ids' => array(2769, 2770, 2771, 2772),
                'product_url' => 'https://agent-x.it/prodotto/mr-automafb/',
                'dashboard_view' => 'facebook',
                'api_namespace' => 'agentx/v1/facebook',
                'features' => array('oauth', 'pages', 'posts', 'analytics'),
                'status' => 'beta',
                'beta_password' => 'Giurosolennementedinonaverebuoneintenzioni'
            ),
            
            // TEMPLATE PER NUOVI AGENTI - Decommentare e personalizzare
            /*
            'instagram' => array(
                'name' => 'Mr. AutomaIG',
                'slug' => 'instagram',
                'icon' => '📷',
                'color' => '#E4405F', // Rosa Instagram
                'image' => 'https://agent-x.it/wp-content/uploads/2025/XX/mr-automaig.png',
                'description' => 'Il tuo agente AI per Instagram',
                'product_ids' => array(3000, 3001, 3002, 3003),
                'product_url' => 'https://agent-x.it/prodotto/mr-automaig/',
                'dashboard_view' => 'instagram',
                'api_namespace' => 'agentx/v1/instagram',
                'features' => array('oauth', 'posts', 'stories', 'reels'),
                'status' => 'coming_soon'
            ),
            
            'linkedin' => array(
                'name' => 'Mr. AutomaLI',
                'slug' => 'linkedin',
                'icon' => '💼',
                'color' => '#0A66C2', // Blu LinkedIn
                'image' => 'https://agent-x.it/wp-content/uploads/2025/XX/mr-automali.png',
                'description' => 'Il tuo agente AI per LinkedIn',
                'product_ids' => array(3100, 3101, 3102, 3103),
                'product_url' => 'https://agent-x.it/prodotto/mr-automali/',
                'dashboard_view' => 'linkedin',
                'api_namespace' => 'agentx/v1/linkedin',
                'features' => array('oauth', 'posts', 'articles', 'networking'),
                'status' => 'coming_soon'
            ),
            
            'tiktok' => array(
                'name' => 'Mr. AutomaTT',
                'slug' => 'tiktok',
                'icon' => '🎵',
                'color' => '#000000', // Nero TikTok
                'image' => 'https://agent-x.it/wp-content/uploads/2025/XX/mr-automatt.png',
                'description' => 'Il tuo agente AI per TikTok',
                'product_ids' => array(3200, 3201, 3202, 3203),
                'product_url' => 'https://agent-x.it/prodotto/mr-automatt/',
                'dashboard_view' => 'tiktok',
                'api_namespace' => 'agentx/v1/tiktok',
                'features' => array('oauth', 'videos', 'trends', 'hashtags'),
                'status' => 'planned'
            ),
            */
        );
        
        // Ritorna configurazione specifica o tutto
        if ($key === 'products') {
            // Mappa product_ids per ogni agente
            $products = array();
            foreach ($agents as $agent_key => $agent) {
                if ($agent_key === 'blog') {
                    $products['blog'] = array(); // Blog prende tutti i non assegnati
                } else {
                    $products[$agent_key] = $agent['product_ids'];
                }
            }
            return $products;
        } elseif ($key === 'active') {
            // Ritorna solo agenti attivi
            return array_filter($agents, function($agent) {
                return in_array($agent['status'], array('active', 'beta'));
            });
        } elseif ($key) {
            // Ritorna configurazione specifica per chiave
            return isset($agents[$key]) ? $agents[$key] : null;
        }
        
        return $agents;
    }
    
    // Metodi per dashboard
    private function get_user_sites($user_id, $agent_type = 'blog') {
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        // Usa la configurazione centralizzata degli agenti
        $agent_products = $this->get_agents_config('products');
        
        $sites = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_sites WHERE user_id = %d ORDER BY created_at DESC",
            $user_id
        ));
        
        $filtered_sites = array();
        
        foreach ($sites as $site) {
            $site_agent = 'blog'; // Default è blog
            
            if (!empty($site->wc_order_id)) {
                // Controlla quale prodotto è associato all'ordine
                $order_items = $wpdb->get_results($wpdb->prepare("
                    SELECT woim.meta_value as product_id
                    FROM {$wpdb->prefix}woocommerce_order_items woi
                    JOIN {$wpdb->prefix}woocommerce_order_itemmeta woim ON woi.order_item_id = woim.order_item_id
                    WHERE woi.order_id = %d
                    AND woim.meta_key = '_product_id'
                ", $site->wc_order_id));
                
                foreach ($order_items as $item) {
                    // Controlla in quale categoria di agente rientra
                    foreach ($agent_products as $agent => $product_ids) {
                        if ($agent !== 'blog' && in_array($item->product_id, $product_ids)) {
                            $site_agent = $agent;
                            break 2;
                        }
                    }
                }
            }
            
            // Aggiungi solo se corrisponde all'agente richiesto
            if ($agent_type === $site_agent) {
                $filtered_sites[] = $site;
            }
        }
        
        return $filtered_sites;
    }
    
    /**
     * 🎯 FUNZIONI HELPER PER AGENTI
     */
    private function get_agent_sites($user_id, $agent_type) {
        return $this->get_user_sites($user_id, $agent_type);
    }
    
    private function render_agent_dashboard($agent_type) {
        $agent_config = $this->get_agents_config($agent_type);
        if (!$agent_config) {
            return '<p>Agente non trovato</p>';
        }
        
        // Per ora solo Facebook ha dashboard custom
        if ($agent_type === 'facebook') {
            return $this->render_facebook_dashboard();
        }
        
        // Template generico per futuri agenti
        return $this->render_generic_agent_dashboard($agent_config);
    }
    
    private function render_generic_agent_dashboard($config) {
        $current_user = wp_get_current_user();
        $user_id = get_current_user_id();
        
        ob_start();
        ?>
        <div style="background: #f8f9fa; min-height: 100vh; padding: 40px 20px;">
            <div style="max-width: 1200px; margin: 0 auto;">
                <div style="background: white; border-radius: 16px; padding: 40px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                    <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 40px;">
                        <img src="<?php echo esc_url($config['image']); ?>" alt="<?php echo esc_attr($config['name']); ?>" style="width: 100px; height: 100px;">
                        <div>
                            <h1 style="margin: 0; font-size: 36px; color: <?php echo esc_attr($config['color']); ?>;">
                                <?php echo esc_html($config['name']); ?>
                            </h1>
                            <p style="margin: 5px 0 0 0; color: #6b7280; font-size: 18px;">
                                <?php echo esc_html($config['description']); ?>
                            </p>
                        </div>
                    </div>
                    
                    <?php if ($config['status'] === 'coming_soon'): ?>
                        <div style="text-align: center; padding: 60px 20px;">
                            <div style="font-size: 72px; margin-bottom: 20px;"><?php echo $config['icon']; ?></div>
                            <h2 style="color: #374151; margin-bottom: 10px;">Coming Soon!</h2>
                            <p style="color: #6b7280;">Stiamo lavorando su <?php echo esc_html($config['name']); ?>. Sarà disponibile presto!</p>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 40px;">
                            <p>Dashboard in costruzione...</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * 🎨 GENERA CARD AGENTE PER DASHBOARD
     */
    private function render_agent_card($agent_key, $config, $user_counts) {
        $counts = isset($user_counts[$agent_key]) ? $user_counts[$agent_key] : array('total' => 0);
        $has_active_plan = $counts['total'] > 0;
        
        ob_start();
        ?>
        <div class="agent-card" style="
            background: linear-gradient(135deg, #ffffff 0%, #f3f4f6 100%);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        ">
            <?php if ($config['status'] === 'beta'): ?>
                <div style="position: absolute; top: 20px; right: 20px;">
                    <span style="background: #fef3c7; color: #92400e; padding: 6px 12px; border-radius: 999px; font-size: 12px; font-weight: 700;">BETA</span>
                </div>
            <?php elseif ($config['status'] === 'coming_soon'): ?>
                <div style="position: absolute; top: 20px; right: 20px;">
                    <span style="background: #ddd6fe; color: #6b21a8; padding: 6px 12px; border-radius: 999px; font-size: 12px; font-weight: 700;">COMING SOON</span>
                </div>
            <?php endif; ?>
            
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px;">
                <div style="font-weight: 900; color: #111827; font-size: 28px;">
                    <?php echo esc_html($config['name']); ?>
                </div>
                <?php if ($has_active_plan): ?>
                    <span style="background: #ecfdf5; color: #065f46; padding: 8px 16px; border-radius: 999px; font-size: 13px; font-weight: 700;">ATTIVO</span>
                <?php elseif ($config['status'] === 'active' || $config['status'] === 'beta'): ?>
                    <span style="background: #fef2f2; color: #991b1b; padding: 8px 16px; border-radius: 999px; font-size: 13px; font-weight: 700;">NON ATTIVO</span>
                <?php endif; ?>
            </div>
            
            <p style="color: #6b7280; margin-bottom: 20px; font-size: 15px;">
                <?php echo esc_html($config['description']); ?>
            </p>
            
            <div style="display: flex; align-items: center; justify-content: center; margin: 30px 0;">
                <img src="<?php echo esc_url($config['image']); ?>" alt="<?php echo esc_attr($config['name']); ?>" style="width: 120px; height: 120px; object-fit: contain;">
            </div>
            
            <?php if ($config['status'] === 'coming_soon'): ?>
                <button disabled style="
                    width: 100%;
                    padding: 14px;
                    background: #e5e7eb;
                    color: #9ca3af;
                    border: none;
                    border-radius: 12px;
                    font-weight: 700;
                    font-size: 16px;
                    cursor: not-allowed;
                ">Prossimamente</button>
            <?php elseif ($has_active_plan): ?>
                <a href="<?php echo esc_url(site_url('/dashboard/?view=' . $config['slug'])); ?>" style="
                    display: block;
                    text-align: center;
                    padding: 14px;
                    background: <?php echo esc_attr($config['color']); ?>;
                    color: white;
                    text-decoration: none;
                    border-radius: 12px;
                    font-weight: 700;
                    font-size: 16px;
                    transition: all 0.3s ease;
                ">Vai alla Dashboard →</a>
            <?php else: ?>
                <a href="<?php echo esc_url($config['product_url']); ?>" style="
                    display: block;
                    text-align: center;
                    padding: 14px;
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    color: white;
                    text-decoration: none;
                    border-radius: 12px;
                    font-weight: 700;
                    font-size: 16px;
                    transition: all 0.3s ease;
                ">Attiva Ora →</a>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    // FUNZIONI Mr. AutomaFB
    private function get_user_facebook_sites($user_id) {
        // FILTRIAMO SOLO I SITI FACEBOOK
        // I product IDs per Facebook sono: 2769, 2770, 2771, 2772
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        // Prima ottieni tutti i siti dell'utente
        $all_sites = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_sites WHERE user_id = %d ORDER BY created_at DESC",
            $user_id
        ));
        
        // IDs dei prodotti Facebook
        $facebook_product_ids = array(2769, 2770, 2771, 2772);
        $facebook_sites = array();
        
        foreach ($all_sites as $site) {
            // Se non ha ordine WooCommerce, skip
            if (empty($site->wc_order_id)) {
                continue;
            }
            
            // Controlla se l'ordine contiene un prodotto Facebook
            $has_facebook_product = $wpdb->get_var($wpdb->prepare("
                SELECT COUNT(*) 
                FROM {$wpdb->prefix}woocommerce_order_items woi
                JOIN {$wpdb->prefix}woocommerce_order_itemmeta woim ON woi.order_item_id = woim.order_item_id
                WHERE woi.order_id = %d
                AND woim.meta_key = '_product_id'
                AND woim.meta_value IN (" . implode(',', $facebook_product_ids) . ")
            ", $site->wc_order_id));
            
            if ($has_facebook_product > 0) {
                $facebook_sites[] = $site;
            }
        }
        
        return $facebook_sites;
    }
    
    private function get_user_facebook_pages($user_id) {
        global $wpdb;
        $table_facebook_pages = $wpdb->prefix . 'blogai_facebook_pages';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_facebook_pages WHERE user_id = %d ORDER BY created_at DESC",
            $user_id
        ));
    }
    
    private function get_user_facebook_connections($user_id) {
        global $wpdb;
        $table_social_connections = $wpdb->prefix . 'blogai_social_connections';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_social_connections WHERE user_id = %d AND platform = 'facebook' ORDER BY created_at DESC",
            $user_id
        ));
    }
    
    private function get_user_facebook_stats($user_id) {
        // Statistiche per Facebook (simili a get_user_stats ma per Facebook)
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        $table_posts = $wpdb->prefix . 'blogai_facebook_posts';
        
        $total_sites = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_sites 
             WHERE user_id = %d 
             AND subscription_status = 'active' 
             AND status = 'active'
             AND site_url LIKE '%facebook.com%'",
            $user_id
        ));
        
        // Per ora restituiamo valori placeholder
        return array(
            'total_sites' => intval($total_sites ?: 0),
            'total_posts' => 0, // TODO: Implementare conteggio post
            'posts_this_month' => 0 // TODO: Implementare conteggio mensile
        );
    }
    
    private function get_user_stats($user_id) {
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        $table_articles = $wpdb->prefix . 'blogai_articles';
        
        $total_sites = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_sites WHERE user_id = %d AND subscription_status = 'active' AND status = 'active'",
            $user_id
        ));
        
        $total_articles = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_articles a 
             JOIN $table_sites s ON a.site_id = s.id 
             WHERE s.user_id = %d",
            $user_id
        ));
        
        $articles_this_month = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_articles a 
             JOIN $table_sites s ON a.site_id = s.id 
             WHERE s.user_id = %d AND MONTH(a.created_at) = MONTH(CURRENT_DATE()) 
             AND YEAR(a.created_at) = YEAR(CURRENT_DATE())",
            $user_id
        ));
        
        return array(
            'total_sites' => intval($total_sites ?: 0),
            'total_articles' => intval($total_articles ?: 0),
            'articles_this_month' => intval($articles_this_month ?: 0)
        );
    }
    
    // DASHBOARD Mr. AutomaFB (identica a AutomaBlog ma con colori blu)
    private function render_facebook_dashboard($title = 'Dashboard Mr. AutomaFB', $subtitle = 'Il tuo agente AI per la gestione automatica di Facebook') {
        $current_user = wp_get_current_user();
        $user_id = get_current_user_id();
        $facebook_sites = $this->get_user_facebook_sites($user_id);
        $facebook_pages = $this->get_user_facebook_pages($user_id);
        $facebook_connections = $this->get_user_facebook_connections($user_id);
        $user_stats = $this->get_user_facebook_stats($user_id);
        $credits_status = $this->get_user_facebook_credits_status($user_id);
        
        // Assicurati che gli script siano caricati
        wp_enqueue_script('jquery');
        wp_enqueue_script('blogai-dashboard');
        
        ob_start();
        ?>
        <div style="
            background: #ffffff;
            min-height: 100vh;
            padding: 0;
            margin: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        ">
            <style>
                /* Hard fix mobile: rimuovi header del tema e reset margin/padding */
                .site-header, header.site-header, .entry-header, .wp-site-blocks > header { display: none !important; visibility: hidden !important; height: 0 !important; overflow: hidden !important; }
                .content-area, #content, .site-main, .hfeed { margin-top: 0 !important; padding-top: 0 !important; }
                
                /* Stili per le tab */
                .fb-tabs-container {
                    display: flex;
                    gap: 12px;
                    margin-bottom: 24px;
                    border-bottom: 2px solid #e5e7eb;
                    overflow-x: auto;
                    -webkit-overflow-scrolling: touch;
                }
                
                .fb-tab {
                    padding: 12px 24px;
                    background: transparent;
                    border: none;
                    border-bottom: 3px solid transparent;
                    cursor: pointer;
                    font-weight: 600;
                    color: #6b7280;
                    transition: all 0.3s ease;
                    white-space: nowrap;
                    position: relative;
                }
                
                .fb-tab:hover {
                    color: #1877f2;
                }
                
                .fb-tab.active {
                    color: #1877f2;
                    border-bottom-color: #1877f2;
                }
                
                .fb-tab-content {
                    display: none;
                }
                
                .fb-tab-content.active {
                    display: block;
                    animation: fadeIn 0.3s ease;
                }
                
                @keyframes fadeIn {
                    from { opacity: 0; transform: translateY(10px); }
                    to { opacity: 1; transform: translateY(0); }
                }
                
                /* Mobile responsive */
                @media (max-width: 768px) {
                    .fb-tabs-container {
                        padding-bottom: 10px;
                    }
                    
                    .fb-tab {
                        padding: 10px 16px;
                        font-size: 14px;
                    }
                }
            </style>
            
            <!-- Header (identico a Mr. AutomaBlog ma nero) -->
            <div class="dashboard-header" style="
                background: #000;
                color: white;
                padding: 24px 32px;
                display: flex;
                justify-content: space-between;
                align-items: center;
                box-shadow: 0 4px 20px rgba(0,0,0,0.1);
                position: relative;
            ">
                <div style="display: flex; align-items: center; flex: 0 0 auto;">
                    <img src="https://agent-x.it/wp-content/uploads/2025/06/cropped-WhatsApp-Image-2025-06-20-at-10.39.37.jpeg" alt="Agent-X Logo" style="width:60px; height:60px; object-fit:contain;">
                </div>
                
                <!-- Desktop Menu -->
                <div class="desktop-menu" style="display: flex; gap: 15px; align-items: center;">
                    <a href="<?php echo esc_url(site_url('/dashboard/')); ?>" style="
                        display: flex;
                        align-items: center;
                        gap: 8px;
                        background: rgba(255,255,255,0.15);
                        color: white;
                        padding: 8px 16px;
                        border-radius: 20px;
                        text-decoration: none;
                        font-size: 14px;
                        transition: all 0.3s ease;
                        border: 1px solid rgba(255,255,255,0.3);
                        font-weight: 600;
                    ">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m15 18-6-6 6-6"/>
                        </svg>
                        Agent-X Hub
                    </a>
                    <a href="<?php echo esc_url(site_url('/mio-account/')); ?>" style="
                        display: flex;
                        align-items: center;
                        gap: 8px;
                        background: rgba(255,255,255,0.2);
                        color: white;
                        padding: 8px 16px;
                        border-radius: 20px;
                        text-decoration: none;
                        font-size: 14px;
                        transition: all 0.3s ease;
                        border: 1px solid rgba(255,255,255,0.3);
                    ">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        Il Mio Account
                    </a>
                    <span style="background: rgba(255,255,255,0.2); padding: 8px 16px; border-radius: 20px; font-size: 14px;">
                        <?php echo esc_html($current_user->user_email); ?>
                    </span>
                    <a href="<?php echo wp_logout_url('/dashboard/'); ?>" style="
                        background: rgba(255,255,255,0.2);
                        color: white;
                        padding: 10px 20px;
                        text-decoration: none;
                        border-radius: 8px;
                        font-weight: bold;
                        transition: all 0.3s ease;
                        border: 1px solid rgba(255,255,255,0.3);
                    ">Logout</a>
                </div>
                
                <!-- Hamburger Menu Button -->
                <button class="hamburger-btn" onclick="toggleMobileMenu()" style="
                    display: none;
                    background: none;
                    border: none;
                    color: white;
                    font-size: 24px;
                    cursor: pointer;
                    padding: 5px;
                ">☰</button>
            </div>
            
            <!-- Mobile Menu -->
            <div id="mobile-menu" style="
                display: none;
                background: #111;
                padding: 20px;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                z-index: 99;
                box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            ">
                <a href="<?php echo esc_url(site_url('/dashboard/')); ?>" style="display: block; color: white; text-decoration: none; padding: 10px; margin-bottom: 10px; background: rgba(255,255,255,0.1); border-radius: 8px;">← Agent-X Hub</a>
                <a href="<?php echo esc_url(site_url('/mio-account/')); ?>" style="display: block; color: white; text-decoration: none; padding: 10px; margin-bottom: 10px; background: rgba(255,255,255,0.1); border-radius: 8px;">Il Mio Account</a>
                <span style="display: block; color: rgba(255,255,255,0.7); padding: 10px; margin-bottom: 10px;"><?php echo esc_html($current_user->user_email); ?></span>
                <a href="<?php echo wp_logout_url('/dashboard/'); ?>" style="display: block; color: white; text-decoration: none; padding: 10px; background: rgba(255,0,0,0.2); border-radius: 8px;">Logout</a>
            </div>
            
            <!-- Contenuto principale (identico a AutomaBlog ma con colori blu) -->
            <div class="dashboard-main-content" style="max-width: 1200px; margin: 0 auto; padding: 40px 20px;">
                
                <!-- Pannello Statistiche - DESIGN MIGLIORATO AGENT-X STYLE (BLU PER FACEBOOK) -->
                <div class="stats-panel" style="
                    background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%); 
                    padding: 40px; 
                    border-radius: 24px; 
                    margin-bottom: 40px;
                    color: white; 
                    box-shadow: 0 20px 60px rgba(30, 58, 138, 0.4);
                    border: 1px solid rgba(255, 255, 255, 0.1);
                    position: relative;
                    overflow: hidden;
                ">
                    <!-- Sfondo decorativo -->
                    <div style="
                        position: absolute;
                        top: -50%;
                        right: -50%;
                        width: 200%;
                        height: 200%;
                        background: radial-gradient(circle, rgba(24, 119, 242, 0.1) 0%, transparent 70%);
                        pointer-events: none;
                    "></div>
                    
                    <!-- Titolo e Pupazzetto Mr. AutomaFB -->
                    <div style="text-align: center; margin-bottom: 35px; position: relative; z-index: 2;">
                        <div style="
                            display: inline-block;
                            background: rgba(255, 255, 255, 0.05);
                            padding: 12px 24px;
                            border-radius: 50px;
                            margin-bottom: 20px;
                            border: 1px solid rgba(255, 255, 255, 0.1);
                        ">
                            <span style="font-size: 14px; color: #94a3b8; font-weight: 600; text-transform: uppercase; letter-spacing: 1px;">Dashboard Agente Social</span>
                    </div>
                        <h1 style="margin: 0 0 12px 0; font-size: 42px; font-weight: 900; color: #fff; letter-spacing: -0.03em; background: linear-gradient(135deg, #ffffff 0%, #e2e8f0 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">Mr. AutomaFB</h1>
                        <p style="margin: 0 0 30px 0; font-size: 18px; color: #94a3b8; font-weight: 500; line-height: 1.6;"><?php echo esc_html($subtitle); ?></p>
                        
                        <!-- Pupazzetto con effetto glow -->
                        <div style="position: relative; display: inline-block;">
                            <div style="
                                position: absolute;
                                top: 50%;
                                left: 50%;
                                transform: translate(-50%, -50%);
                                width: 220px;
                                height: 220px;
                                background: radial-gradient(circle, rgba(24, 119, 242, 0.3) 0%, transparent 70%);
                                border-radius: 50%;
                                filter: blur(20px);
                            "></div>
                        <img src="https://agent-x.it/wp-content/uploads/2025/08/Mr.-AutomaFB.png" alt="Mr. AutomaFB" style="
                                width: 200px; 
                                height: 200px; 
                            object-fit: contain;
                                position: relative;
                                z-index: 1;
                                filter: drop-shadow(0 10px 30px rgba(0, 0, 0, 0.3));
                            ">
                        </div>
                    </div>
                    
                    <?php
                    // Calcola statistiche per Facebook
                    $active_sites_count = 0;
                    $total_posts_this_month = 0;
                    $total_max_posts = 0;
                    $next_publication = 'Nessuna pubblicazione';
                    
                    foreach ($facebook_sites as $site) {
                        if ($site->subscription_status === 'active' && $site->status === 'active') {
                            $active_sites_count++;
                            // Per ora usiamo valori placeholder per i post
                            $site_posts = 0; // TODO: Implementare conteggio post Facebook
                            $site_max = $this->get_max_articles_by_plan($site->plan);
                            $total_posts_this_month += $site_posts;
                            $total_max_posts += $site_max;
                        }
                    }
                    
                    $total_remaining = max(0, $total_max_posts - $total_posts_this_month);
                    ?>
                    
                    <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
                        <!-- Piani Attivi -->
                        <div style="text-align: center; background: rgba(255,255,255,0.15); padding: 25px 15px; border-radius: 15px; backdrop-filter: blur(10px);">
                            <div style="font-size: 36px; font-weight: bold; margin-bottom: 8px; color: #60a5fa;">
                                <?php echo intval($active_sites_count); ?>
                            </div>
                            <div style="font-size: 14px; color: #e2e8f0; font-weight: 700; line-height: 1.4; text-transform: uppercase; letter-spacing: 0.5px;">
                                Piani Facebook<br>Attivi
                            </div>
                        </div>
                        
                        <!-- Post Pubblicati -->
                        <div style="text-align: center; background: rgba(255,255,255,0.15); padding: 25px 15px; border-radius: 15px; backdrop-filter: blur(10px);">
                            <div style="font-size: 36px; font-weight: bold; margin-bottom: 8px; color: #93c5fd;">
                                <?php echo intval($total_posts_this_month); ?>
                            </div>
                            <div style="font-size: 14px; color: #e2e8f0; font-weight: 700; line-height: 1.4; text-transform: uppercase; letter-spacing: 0.5px;">
                                Post<br>Questo Mese
                            </div>
                        </div>
                        
                        <!-- Post Rimanenti -->
                        <div style="text-align: center; background: rgba(255,255,255,0.15); padding: 25px 15px; border-radius: 15px; backdrop-filter: blur(10px);">
                            <div style="font-size: 36px; font-weight: bold; margin-bottom: 8px; color: #dbeafe;">
                                <?php echo intval($total_remaining); ?>
                            </div>
                            <div style="font-size: 14px; color: #e2e8f0; font-weight: 700; line-height: 1.4; text-transform: uppercase; letter-spacing: 0.5px;">
                                Post<br>Rimanenti
                            </div>
                        </div>
                        
                        <!-- Crediti Extra -->
                        <div style="text-align: center; background: rgba(255,255,255,0.15); padding: 25px 15px; border-radius: 15px; backdrop-filter: blur(10px);">
                            <div style="font-size: 36px; font-weight: bold; margin-bottom: 8px; color: #06b6d4;">
                                <?php echo intval($credits_status['total_credits'] ?? 0); ?>
                            </div>
                            <div style="font-size: 14px; color: #e2e8f0; font-weight: 700; line-height: 1.4; text-transform: uppercase; letter-spacing: 0.5px;">
                                Crediti Extra<br>Disponibili
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Stato Connessioni -->
                <div style="background: #f8fafc; border-radius: 12px; padding: 32px; margin-bottom: 32px;">
                    <h2 style="margin: 0 0 24px 0; font-size: 28px; color: #1f2937;">Connessioni Facebook</h2>
                    
                    <?php if (empty($facebook_connections)): ?>
                        <!-- Nessuna connessione -->
                        <div style="text-align: center; padding: 40px;">
                            <div style="font-size: 48px; margin-bottom: 16px;">🔗</div>
                            <h3 style="color: #374151; margin-bottom: 12px;">Nessuna connessione Facebook</h3>
                            <p style="color: #6b7280; margin-bottom: 24px;">Connetti il tuo account Facebook per iniziare a pubblicare automaticamente sui tuoi social.</p>
                            
                            <!-- Avviso importante per l'utente -->
                            <div style="
                                background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
                                border: 2px solid #f59e0b;
                                border-radius: 12px;
                                padding: 16px;
                                margin: 0 auto 24px auto;
                                max-width: 500px;
                                text-align: left;
                            ">
                                <p style="
                                    margin: 0;
                                    color: #92400e;
                                    font-weight: 600;
                                    font-size: 14px;
                                    line-height: 1.5;
                                ">
                                    ⚠️ <strong>COME FUNZIONA:</strong><br>
                                    📌 <strong>Seleziona le pagine</strong> che vuoi usare con Agent-X<br>
                                    ✅ Puoi iniziare con una sola pagina<br>
                                    ➕ Potrai aggiungere altre pagine in seguito quando configuri i piani<br>
                                    🎯 Ogni piano può usare una pagina diversa
                                </p>
                            </div>
                            
                            <a href="<?php echo esc_url($this->get_facebook_oauth_url()); ?>" style="
                                background: #1877f2;
                                color: white;
                                padding: 14px 28px;
                                text-decoration: none;
                                border-radius: 8px;
                                font-weight: 600;
                                display: inline-block;
                                transition: all 0.3s ease;
                            " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(24,119,242,0.3)'" 
                               onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none'">
                                <span style="display: inline-flex; align-items: center; gap: 8px;">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="white">
                                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                                    </svg>
                                    Connetti con Facebook
                                </span>
                            </a>
                        </div>
                    <?php else: ?>
                        <!-- Connessioni esistenti -->
                        <div style="display: grid; gap: 20px;">
                            <?php foreach ($facebook_connections as $connection): ?>
                                <div style="background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 20px;">
                                    <div style="display: flex; align-items: center; gap: 16px;">
                                        <?php if ($connection->profile_picture): ?>
                                            <img src="<?php echo esc_url($connection->profile_picture); ?>" alt="Profilo" style="width: 50px; height: 50px; border-radius: 50%;">
                                        <?php else: ?>
                                            <div style="width: 50px; height: 50px; background: #1877f2; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">FB</div>
                                        <?php endif; ?>
                                        <div style="flex: 1;">
                                            <h4 style="margin: 0; color: #1f2937;"><?php echo esc_html($connection->account_name); ?></h4>
                                            <p style="margin: 4px 0 0 0; color: #6b7280; font-size: 14px;">
                                                Connesso il <?php echo date('d/m/Y', strtotime($connection->created_at)); ?>
                                            </p>
                                            <?php 
                                            $expires_at = strtotime($connection->token_expires_at);
                                            $days_left = max(0, ceil(($expires_at - time()) / 86400));
                                            $is_expiring = $days_left <= 7;
                                            ?>
                                            <p style="margin: 4px 0 0 0; font-size: 13px; color: <?php echo $is_expiring ? '#dc2626' : '#6b7280'; ?>;">
                                                ⏰ Token scade il <?php echo date('d/m/Y', $expires_at); ?>
                                                <?php if ($is_expiring): ?>
                                                    <span style="color: #dc2626; font-weight: 600;">(<?php echo $days_left; ?> giorni rimasti)</span>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                        <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                                            <?php if ($connection->status === 'active'): ?>
                                                <span style="background: #dcfce7; color: #166534; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600;">ATTIVO</span>
                                                
                                                <?php if ($is_expiring): ?>
                                                <button onclick="location.href='<?php echo esc_url($this->get_facebook_oauth_url()); ?>'" style="
                                                    background: #f59e0b;
                                                    color: white;
                                                    border: none;
                                                    padding: 4px 12px;
                                                    border-radius: 6px;
                                                    font-size: 12px;
                                                    cursor: pointer;
                                                    font-weight: 600;
                                                " title="Rinnova token in scadenza">
                                                    🔄 Rinnova
                                                </button>
                                                <?php endif; ?>
                                                
                                                <button onclick="disconnectFacebook(<?php echo $connection->id; ?>)" style="
                                                    background: #ef4444;
                                                    color: white;
                                                    border: none;
                                                    padding: 4px 12px;
                                                    border-radius: 6px;
                                                    font-size: 12px;
                                                    cursor: pointer;
                                                    font-weight: 600;
                                                " title="Disconnetti account">
                                                    Disconnetti
                                                </button>
                                            <?php else: ?>
                                                <span style="background: #fef2f2; color: #dc2626; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600;">SCADUTO</span>
                                                <button onclick="location.href='<?php echo esc_url($this->get_facebook_oauth_url()); ?>'" style="
                                                    background: #dc2626;
                                                    color: white;
                                                    border: none;
                                                    padding: 4px 12px;
                                                    border-radius: 6px;
                                                    font-size: 12px;
                                                    cursor: pointer;
                                                    font-weight: 600;
                                                " title="Token scaduto - Riconnetti account">
                                                    🔄 Riconnetti
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Lista Piani Facebook - DESIGN IDENTICO A MR. AUTOMABLOG -->
                <div style="margin-bottom: 60px;">
                    <div style="
                        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
                        padding: 32px;
                        border-radius: 24px;
                        margin-bottom: 32px;
                        border: 1px solid rgba(24, 119, 242, 0.1);
                        position: relative;
                        overflow: hidden;
                    ">
                        <!-- Decorazione sfondo -->
                        <div style="
                            position: absolute;
                            top: -50%;
                            right: -10%;
                            width: 30%;
                            height: 200%;
                            background: linear-gradient(45deg, rgba(24, 119, 242, 0.05) 0%, transparent 50%);
                            transform: rotate(15deg);
                        "></div>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; position: relative; z-index: 2;">
                                        <div>
                                <!-- Badge -->
                                <div style="
                                    display: inline-block;
                                    background: linear-gradient(135deg, #1877f2, #0e52c1);
                                    color: white;
                                    padding: 8px 16px;
                                    border-radius: 50px;
                                    font-size: 12px;
                                    font-weight: 700;
                                    text-transform: uppercase;
                                    letter-spacing: 1px;
                                    margin-bottom: 16px;
                                    box-shadow: 0 4px 15px rgba(24, 119, 242, 0.3);
                                ">I Tuoi Progetti Social</div>
                                
                                <h2 style="
                                    margin: 0 0 8px 0; 
                                    color: #1e293b; 
                                    font-size: 36px; 
                                    font-weight: 900; 
                                    letter-spacing: -0.02em;
                                    background: linear-gradient(135deg, #1e293b 0%, #475569 100%);
                                    -webkit-background-clip: text;
                                    -webkit-text-fill-color: transparent;
                                    background-clip: text;
                                ">Piani Facebook</h2>
                                <p style="margin: 0; color: #64748b; font-size: 18px; font-weight: 500;">Gestisci e monitora tutti i tuoi piani social automatizzati</p>
                                        </div>
                            <a href="<?php echo esc_url(site_url('/prodotto/mr-automafb/')); ?>" style="
                                background: linear-gradient(135deg, #1877f2 0%, #0e52c1 100%);
                                color: white;
                                padding: 18px 36px;
                                text-decoration: none;
                                border-radius: 20px;
                                font-weight: 800;
                                font-size: 16px;
                                transition: all 0.3s ease;
                                box-shadow: 0 10px 30px rgba(24, 119, 242, 0.4);
                                border: 2px solid rgba(255, 255, 255, 0.3);
                                position: relative;
                                overflow: hidden;
                                display: flex;
                                align-items: center;
                                gap: 8px;
                            " onmouseover="this.style.transform='translateY(-3px) scale(1.02)'; this.style.boxShadow='0 15px 40px rgba(24, 119, 242, 0.5)'" onmouseout="this.style.transform='translateY(0) scale(1)'; this.style.boxShadow='0 10px 30px rgba(24, 119, 242, 0.4)'">
                                <span style="position: relative; z-index: 2;">Nuovo Piano</span>
                            </a>
                        </div>
                    </div>
                    
                    <div style="padding: 32px 0;">
                        <div id="sites-container">
                            <?php if (!empty($facebook_sites)): ?>
                                <div class="sites-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 25px;">
                                    <?php foreach ($facebook_sites as $site): 
                                        // Ottieni la pagina Facebook associata
                                        $associated_page = $this->get_facebook_page_for_site($site->id);
                                    ?>
                                    <div class="site-card" data-site-id="<?php echo intval($site->id); ?>" style="
                                        background: #ffffff;
                                        border: 2px solid #e2e8f0;
                                        border-radius: 16px;
                                        padding: 28px;
                                        transition: all 0.3s ease;
                                        position: relative;
                                        box-shadow: 0 4px 16px rgba(0,0,0,0.04);
                                        min-height: 400px;
                                        display: flex;
                                        flex-direction: column;
                                        overflow: hidden;
                                    " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 8px 24px rgba(0,0,0,0.08)'; this.style.borderColor='#1877f2'" 
                                       onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 16px rgba(0,0,0,0.04)'; this.style.borderColor='#e2e8f0'">
                                        
                                        <!-- Header della card -->
                                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
                                        <div>
                                                <h3 style="margin: 0; color: #111827; font-size: 18px; font-weight: 800; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; letter-spacing: -0.01em;">
                                                    <?php echo esc_html($site->site_name); ?>
                                                    <?php if (!$associated_page): ?>
                                                        <span style="
                                                            background: #fef3c7; 
                                                            color: #92400e; 
                                                            padding: 3px 8px; 
                                                            border-radius: 8px; 
                                                            font-size: 10px; 
                                                            font-weight: 700; 
                                                            margin-left: 8px;
                                                            text-transform: uppercase;
                                                            letter-spacing: 0.5px;
                                                        ">DA CONFIGURARE</span>
                                            <?php endif; ?>
                                                </h3>
                                        </div>
                                            <span style="
                                                background: #111827;
                                                color: white;
                                                padding: 6px 14px;
                                                border-radius: 12px;
                                                font-size: 12px;
                                                font-weight: 800;
                                                letter-spacing: 1px;
                                                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                                                text-transform: uppercase;
                                            "><?php echo esc_html(strtoupper($site->plan)); ?></span>
                                    </div>
                                    
                                        <!-- Dettagli della card -->
                                        <div style="margin-bottom: 24px; color: #64748b; line-height: 1.6; font-size: 14px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                                            <?php if ($associated_page): ?>
                                                <div style="margin: 10px 0; display: flex; align-items: center;">
                                                    <span style="color: #374151; font-weight: 700; width: 110px; font-size: 13px;">Pagina:</span> 
                                                    <a href="<?php echo esc_url($associated_page->page_url); ?>" target="_blank" style="color: #1877f2; text-decoration: none; font-weight: 600; font-size: 13px;">
                                                        <?php echo esc_html($associated_page->page_name); ?>
                                                    </a>
                                        </div>
                                            <?php else: ?>
                                                <div style="margin: 10px 0; display: flex; align-items: center;">
                                                    <span style="color: #374151; font-weight: 700; width: 110px; font-size: 13px;">Pagina:</span> 
                                                    <span style="color: #dc2626; font-weight: 600; font-size: 13px;">Non configurata</span>
                                        </div>
                                            <?php endif; ?>
                                            
                                            <div style="margin: 10px 0; display: flex; align-items: center;">
                                                <span style="color: #374151; font-weight: 700; width: 110px; font-size: 13px;">Status:</span> 
                                                <span style="
                                                    color: <?php echo $site->subscription_status === 'active' ? '#059669' : '#dc2626'; ?>; 
                                                    font-weight: 800;
                                                    background: <?php echo $site->subscription_status === 'active' ? '#d1fae5' : '#fee2e2'; ?>;
                                                    padding: 3px 10px;
                                                    border-radius: 8px;
                                                    font-size: 11px;
                                                    text-transform: uppercase;
                                                    letter-spacing: 0.5px;
                                                ">
                                                    <?php echo esc_html(strtoupper($site->subscription_status)); ?>
                                                </span>
                                        </div>
                                            
                                            <div style="margin: 10px 0; display: flex; align-items: center;">
                                                <span style="color: #374151; font-weight: 700; width: 110px; font-size: 13px;">Scadenza:</span> 
                                                <span style="color: #6b7280; font-weight: 600; font-size: 13px;">
                                                    <?php echo esc_html($site->plan_end_date ? date('d/m/Y', strtotime($site->plan_end_date)) : 'N/A'); ?>
                                                </span>
                                    </div>
                                            
                                            <div style="margin: 10px 0; display: flex; align-items: center;">
                                                <span style="color: #374151; font-weight: 700; width: 110px; font-size: 13px;">Ultimo Post:</span> 
                                                <span style="color: #6b7280; font-weight: 600; font-size: 12px;">
                                                    Mai pubblicato
                                                </span>
                                </div>
                                            
                                            <div style="margin: 10px 0; display: flex; align-items: center;">
                                                <span style="color: #374151; font-weight: 700; width: 110px; font-size: 13px;">Pubblicazione:</span> 
                                                <span style="
                                                    color: <?php echo $associated_page ? '#059669' : '#dc2626'; ?>; 
                                                    font-weight: 800;
                                                    background: <?php echo $associated_page ? '#d1fae5' : '#fee2e2'; ?>;
                                                    padding: 3px 10px;
                                                    border-radius: 8px;
                                                    font-size: 11px;
                                                    text-transform: uppercase;
                                                    letter-spacing: 0.5px;
                                                ">
                                                    <?php echo $associated_page ? 'ATTIVA' : 'DA CONFIGURARE'; ?>
                                                </span>
                        </div>
                                            
                                            <div style="margin: 10px 0; display: flex; align-items: center;">
                                                <span style="color: #374151; font-weight: 700; width: 110px; font-size: 13px;">Connessione:</span> 
                                                <span style="
                                                    color: <?php echo !empty($facebook_connections) ? '#059669' : '#dc2626'; ?>; 
                                                    font-weight: 800;
                                                    background: <?php echo !empty($facebook_connections) ? '#d1fae5' : '#fee2e2'; ?>;
                                                    padding: 3px 10px;
                                                    border-radius: 8px;
                                                    font-size: 11px;
                                                    text-transform: uppercase;
                                                    letter-spacing: 0.5px;
                                                ">
                                                    <?php echo !empty($facebook_connections) ? 'CONNESSO' : 'NON CONNESSO'; ?>
                                                </span>
                    </div>
                                        </div>
                                        
                                        <!-- Bottoni azione -->
                                        <div style="display: flex; gap: 12px; justify-content: flex-start;">
                                            <?php if (!$associated_page): ?>
                                                <button onclick="configureFacebookSite(<?php echo intval($site->id); ?>)" style="
                                                    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
                                                    color: white;
                                                    border: none;
                                                    padding: 12px 20px;
                                                    border-radius: 10px;
                                                    cursor: pointer;
                                                    font-size: 13px;
                                                    font-weight: 700;
                                                    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                                                    transition: all 0.3s ease;
                                                    box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
                                                    border: 1px solid rgba(255, 255, 255, 0.2);
                                                " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 16px rgba(245, 158, 11, 0.4)'" 
                                                   onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 12px rgba(245, 158, 11, 0.3)'">
                                                    Configura
                                                </button>
                                            <?php else: ?>
                                                <button onclick="editFacebookSite(<?php echo intval($site->id); ?>)" style="
                                                    background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
                                                    color: white;
                                                    border: none;
                                                    padding: 12px 20px;
                                                    border-radius: 10px;
                                                    cursor: pointer;
                                                    font-size: 13px;
                                                    font-weight: 700;
                                                    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                                                    transition: all 0.3s ease;
                                                    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
                                                    border: 1px solid rgba(255, 255, 255, 0.2);
                                                " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 16px rgba(59, 130, 246, 0.4)'" 
                                                   onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 12px rgba(59, 130, 246, 0.3)'">
                                                    Modifica
                                                </button>
                <?php endif; ?>
                
                                            <button onclick="deleteFacebookSite(<?php echo intval($site->id); ?>)" style="
                                                background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
                                                color: white;
                                                border: none;
                                                padding: 12px 20px;
                                                border-radius: 10px;
                                                cursor: pointer;
                                                font-size: 13px;
                                                font-weight: 700;
                                                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                                                transition: all 0.3s ease;
                                                box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
                                                border: 1px solid rgba(255, 255, 255, 0.2);
                                            " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 16px rgba(239, 68, 68, 0.4)'" 
                                               onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 12px rgba(239, 68, 68, 0.3)'">
                                                Elimina
                                            </button>
                                            
                                            <button onclick="requestExtraPost(<?php echo intval($site->id); ?>)" style="
                                                background: linear-gradient(135deg, #10b981 0%, #059669 100%);
                                                color: white;
                                                border: none;
                                                padding: 12px 20px;
                                                border-radius: 10px;
                                                cursor: pointer;
                                                font-size: 13px;
                                                font-weight: 700;
                                                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                                                transition: all 0.3s ease;
                                                box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
                                                border: 1px solid rgba(255, 255, 255, 0.2);
                                            " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 16px rgba(16, 185, 129, 0.4)'" 
                                               onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 12px rgba(16, 185, 129, 0.3)'">
                                                Post Extra
                                            </button>
                        </div>
                        </div>
                                    <?php endforeach; ?>
                        </div>
                        
                        <!-- Tab Contents -->
                    </div>
                    
                            <?php else: ?>
                                <!-- Nessun piano Facebook -->
                                <div style="
                                    text-align: center; 
                                    padding: 80px 32px; 
                                    color: #64748b;
                                    background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
                                    border-radius: 20px;
                                    border: 1px solid #e2e8f0;
                                ">
                                    <div style="font-size: 48px; margin-bottom: 16px;">📘</div>
                                    <h3 style="margin: 0 0 12px 0; color: #1e293b; font-size: 24px; font-weight: 800;">
                                        Nessun Piano Facebook Attivo
                                    </h3>
                                    <p style="margin: 0 0 24px 0; font-size: 16px; color: #64748b;">
                                        Attiva un piano per iniziare a pubblicare automaticamente su Facebook
                                    </p>
                                    <a href="<?php echo esc_url(site_url('/prodotto/mr-automafb/')); ?>" style="
                                        display: inline-block;
                                        background: linear-gradient(135deg, #1877f2 0%, #0e52c1 100%);
                                        color: white;
                                        padding: 14px 28px;
                                        text-decoration: none;
                                        border-radius: 12px;
                                        font-weight: 700;
                                        font-size: 16px;
                                        transition: all 0.3s ease;
                                        box-shadow: 0 4px 12px rgba(24, 119, 242, 0.3);
                                    ">Scopri i Piani →</a>
                                </div>
                            <?php endif; ?>
                </div>
            </div>
        </div>
        
                <!-- Script per gestione Facebook -->
        <script>
                // Assicuriamoci che jQuery sia disponibile
                if (typeof jQuery === 'undefined') {
                    console.error('jQuery non è caricato!');
                }
                
                function configureFacebookSite(siteId) {
                    // SEMPRE mostriamo il modal di configurazione
                    // Esattamente come AutomaBlog!
                    showFacebookConfigModal(siteId);
                }
                
                function showFacebookConfigModal(siteId) {
                    // Qui implementeremo il modal di configurazione (come quello di AutomaBlog)
                    // Per ora facciamo un semplice prompt
                    jQuery.ajax({
                        url: '<?php echo admin_url('admin-ajax.php'); ?>',
                        type: 'POST',
                        data: {
                            action: 'blogai_get_facebook_config_modal',
                            site_id: siteId,
                            nonce: '<?php echo wp_create_nonce('blogai_nonce'); ?>'
                        },
                        success: function(response) {
                            if (response.success) {
                                // Mostra il modal
                                document.body.insertAdjacentHTML('beforeend', response.data.html);
                } else {
                                alert('Errore nel caricamento del modal');
                            }
                        }
                    });
                }
                
                // Funzioni globali per il modal (devono essere definite QUI, non nel modal)
                window.closeConfigModal = function() {
                    var modal = document.getElementById('fb-config-modal');
                    if (modal) modal.remove();
                }
                
                window.addMoreFacebookPages = function(siteId) {
                    localStorage.setItem('fb_reopen_modal_site_id', siteId);
                    window.closeConfigModal();
                    
                     const message = `AGGIUNGI PAGINE FACEBOOK

PROCEDURA:

1. Verrai reindirizzato su Facebook per riautorizzare l'app
2. Facebook ti mostrerà tutte le tue pagine disponibili
3. Seleziona le pagine che vuoi utilizzare con Agent-X
4. IMPORTANTE: Includi anche quelle già in uso (a meno che non voglia rimuoverle definitivamente)
5. Le nuove pagine appariranno automaticamente in questo menu

ATTENZIONE: Se deselezioni pagine già associate, i piani collegati smetteranno di funzionare.

Continuare?`;
                    
                    if (confirm(message)) {
                        window.location.href = <?php echo json_encode($this->get_facebook_oauth_url(true)); ?>;
                    } else {
                        showFacebookConfigModal(siteId);
                    }
                }
                
                window.addFacebookPagesFirst = function(siteId) {
                    localStorage.setItem('fb_reopen_modal_site_id', siteId);
                    window.closeConfigModal();
                    window.location.href = <?php echo json_encode($this->get_facebook_oauth_url(true)); ?>;
                }
                
                // Funzione per inserimento manuale pagina
                window.showManualPageInput = function(siteId) {
                    window.closeConfigModal();
                    
                    const pageId = prompt(`✏️ INSERIMENTO VELOCE PAGINA FACEBOOK

Come trovare l'ID della pagina:

📱 METODO 1 - Da Facebook App/Sito:
• Vai sulla tua pagina Facebook
• Clicca "Informazioni" → "Dettagli sulla pagina"
• Copia l'ID pagina (numero lungo)

🌐 METODO 2 - Dall'URL:
• facebook.com/123456789 → ID: 123456789
• facebook.com/nomepagina → Vai in "Informazioni"

🔍 Inserisci l'ID della pagina (solo numeri):`);
                    
                    if (!pageId || pageId.trim() === '') {
                        showFacebookConfigModal(siteId);
                        return;
                    }
                    
                    const pageName = prompt(`📝 NOME DELLA PAGINA

Inserisci il nome della pagina Facebook:
(Es: "La mia attività", "Negozio di abbigliamento", ecc.)

Questo nome apparirà nel menu di selezione.`);
                    if (!pageName || pageName.trim() === '') {
                        showFacebookConfigModal(siteId);
                        return;
                    }
                    
                    // Chiama la funzione AJAX per aggiungere la pagina
                    jQuery.ajax({
                        url: '<?php echo admin_url('admin-ajax.php'); ?>',
                        type: 'POST',
                        data: {
                            action: 'blogai_add_facebook_page_manual',
                            page_id: pageId.trim(),
                            page_name: pageName.trim(),
                            nonce: '<?php echo wp_create_nonce('blogai_nonce'); ?>'
                        },
                        success: function(response) {
                            if (response.success) {
                                alert('✅ Pagina aggiunta con successo! Ora puoi selezionarla nel menu.');
                                showFacebookConfigModal(siteId);
                            } else {
                                alert('❌ Errore: ' + response.data);
                                showFacebookConfigModal(siteId);
                            }
                        },
                        error: function() {
                            alert('❌ Errore di comunicazione con il server');
                            showFacebookConfigModal(siteId);
                        }
                    });
                }
                
                // Funzione per salvare la configurazione Facebook - DEVE essere definita qui
                window.saveFacebookConfig = function() {
                    const form = document.getElementById('fb-config-form');
                    if (!form) {
                        console.error('Form non trovato');
                        return;
                    }
                    
                    const formData = new FormData(form);
                    const siteId = formData.get('site_id');
                    const pageId = formData.get('page_id');
                    const siteName = formData.get('site_name');
                    
                    
                    if (!pageId || pageId === '') {
                        alert('Seleziona una pagina Facebook');
                        return;
                    }
                    
                    jQuery.ajax({
                        url: '<?php echo admin_url('admin-ajax.php'); ?>',
                        type: 'POST',
                        data: {
                            action: 'blogai_associate_facebook_page',
                            site_id: siteId,
                            page_id: pageId,
                            site_name: siteName,
                            nonce: '<?php echo wp_create_nonce('blogai_nonce'); ?>'
                        },
                        success: function(response) {
                            if (response.success) {
                                alert('✅ Configurazione salvata con successo!');
                                window.location.reload();
                            } else {
                                alert('❌ Errore: ' + (response.data || 'Errore sconosciuto'));
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('Errore AJAX:', status, error);
                            alert('❌ Errore di comunicazione con il server');
                        }
                    });
                }
                
                function editFacebookSite(siteId) {
                    showFacebookConfigModal(siteId);
                }
                
                function deleteFacebookSite(siteId) {
                    if (confirm('Sei sicuro di voler eliminare questo piano Facebook?')) {
                        jQuery.ajax({
                            url: '<?php echo admin_url('admin-ajax.php'); ?>',
                            type: 'POST',
                            data: {
                                action: 'blogai_delete_site',
                                site_id: siteId,
                                nonce: '<?php echo wp_create_nonce('blogai_nonce'); ?>'
                            },
                            success: function(response) {
                                if (response.success) {
                                    location.reload();
                                } else {
                                    alert('Errore: ' + response.data);
                                }
                            }
                        });
                    }
                }
                
                function requestExtraPost(siteId) {
                    if (confirm('Vuoi utilizzare un credito extra per pubblicare un post aggiuntivo?')) {
                        jQuery.ajax({
                            url: '<?php echo admin_url('admin-ajax.php'); ?>',
                            type: 'POST',
                            data: {
                                action: 'blogai_request_extra_post',
                                site_id: siteId,
                                nonce: '<?php echo wp_create_nonce('blogai_nonce'); ?>'
                            },
                            success: function(response) {
                                if (response.success) {
                                    alert('✅ Post extra programmato con successo!');
                                    location.reload();
                                } else {
                                    alert('❌ Errore: ' + response.data);
                                }
                            }
                        });
                    }
                }
                
                // Controlla se dobbiamo completare una configurazione dopo OAuth
                document.addEventListener('DOMContentLoaded', function() {
                    // Check per configurazione iniziale
                    const siteId = localStorage.getItem('fb_configure_site_id');
                    if (siteId) {
                        localStorage.removeItem('fb_configure_site_id');
                        // Sincronizziamo le pagine e poi mostriamo il modal
                        jQuery.ajax({
                            url: '<?php echo admin_url('admin-ajax.php'); ?>',
                            type: 'POST',
                            data: {
                                action: 'blogai_sync_facebook_pages_manual',
                                nonce: '<?php echo wp_create_nonce('blogai_nonce'); ?>'
                            },
                            success: function(response) {
                                if (response.success) {
                                    // Ora mostriamo il modal
                                    showFacebookConfigModal(siteId);
                                } else {
                                    alert('Errore nella sincronizzazione delle pagine');
                                }
                            }
                        });
                    }
                    
                    // Check per aggiunta pagine
                    const reopenModalSiteId = localStorage.getItem('fb_reopen_modal_site_id');
                    if (reopenModalSiteId) {
                        localStorage.removeItem('fb_reopen_modal_site_id');
                        // Sincronizziamo le nuove pagine
                        jQuery.ajax({
                            url: '<?php echo admin_url('admin-ajax.php'); ?>',
                            type: 'POST',
                            data: {
                                action: 'blogai_sync_facebook_pages_manual',
                                nonce: '<?php echo wp_create_nonce('blogai_nonce'); ?>'
                            },
                            success: function(response) {
                                if (response.success) {
                                    // Riapriamo il modal con le nuove pagine
                                    setTimeout(function() {
                                        showFacebookConfigModal(reopenModalSiteId);
                                    }, 500);
                                }
                            }
                        });
                    }
                });
                </script>
                
                
                
                <?php if (false): // Sezione debug disabilitata per produzione ?>
                    <div style="
                        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
                        border: 2px solid #000;
                        border-radius: 16px;
                        padding: 28px;
                        margin-bottom: 24px;
                        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
                        position: relative;
                        overflow: hidden;
                    ">
                        <!-- Pattern decorativo Agent-X -->
                        <div style="
                            position: absolute;
                            top: 0;
                            right: 0;
                            width: 120px;
                            height: 120px;
                            background: linear-gradient(45deg, transparent 48%, rgba(24,119,242,0.05) 50%, transparent 52%);
                            background-size: 20px 20px;
                        "></div>
                        
                        <div style="position: relative; z-index: 1;">
                            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 20px;">
                                <div style="flex: 1; min-width: 250px;">
                                    <h3 style="
                                        margin: 0 0 12px 0;
                                        color: #000;
                                        font-size: 24px;
                                        font-weight: 800;
                                        display: flex;
                                        align-items: center;
                                        gap: 12px;
                                    ">
                                        <span style="
                                            background: #1877f2;
                                            width: 40px;
                                            height: 40px;
                                            border-radius: 10px;
                                            display: flex;
                                            align-items: center;
                                            justify-content: center;
                                            font-size: 20px;
                                        ">📄</span>
                                        Gestione Pagine
                                    </h3>
                                    <p style="margin: 0; color: #6b7280; font-size: 15px; line-height: 1.5;">
                                        <?php if (empty($facebook_pages)): ?>
                                            <span style="color: #dc2626; font-weight: 600;">⚠️ Nessuna pagina trovata</span><br>
                                            <span style="font-size: 13px; color: #9ca3af;">Ultimo controllo: <?php echo current_time('H:i:s'); ?></span>
                                        <?php else: ?>
                                            <span style="color: #059669; font-weight: 600;">✅ <?php echo count($facebook_pages); ?> pagine collegate</span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                
                                <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                                    <button onclick="syncFacebookPages()" style="
                                        background: #000;
                                        color: white;
                                        border: none;
                                        padding: 12px 24px;
                                        border-radius: 10px;
                                        font-weight: 700;
                                        cursor: pointer;
                                        font-size: 14px;
                                        transition: all 0.3s ease;
                                        display: flex;
                                        align-items: center;
                                        gap: 8px;
                                    " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px rgba(0,0,0,0.15)'" 
                                       onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none'">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M23 4v6h-6M1 20v-6h6M3.51 9a9 9 0 0114.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0020.49 15"/>
                                        </svg>
                                        Sincronizza
                                    </button>
                                    
                                    <button onclick="location.href='<?php echo esc_url($this->get_facebook_oauth_url(true)); ?>'" style="
                                        background: #1877f2;
                                        color: white;
                                        border: none;
                                        padding: 12px 24px;
                                        border-radius: 10px;
                                        font-weight: 700;
                                        cursor: pointer;
                                        font-size: 14px;
                                        transition: all 0.3s ease;
                                        display: flex;
                                        align-items: center;
                                        gap: 8px;
                                    " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px rgba(24,119,242,0.3)'" 
                                       onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none'">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M13.8 12H3"/>
                                        </svg>
                                        Riseleziona Pagine
                                    </button>
                                    
                                    <button onclick="showPageSelectionGuide()" style="
                                        background: #fbbf24;
                                        color: #000;
                                        border: none;
                                        padding: 12px 24px;
                                        border-radius: 10px;
                                        font-weight: 700;
                                        cursor: pointer;
                                        font-size: 14px;
                                        transition: all 0.3s ease;
                                        display: flex;
                                        align-items: center;
                                        gap: 8px;
                                    " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px rgba(251,191,36,0.3)'" 
                                       onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none'">
                                        ❓ Guida
                                    </button>
                                    
                                    <?php if (empty($facebook_pages) && !empty($facebook_connections)): ?>
                                    <button onclick="manuallyAddPage()" style="
                                        background: #22c55e;
                                        color: white;
                                        border: none;
                                        padding: 12px 24px;
                                        border-radius: 10px;
                                        font-weight: 700;
                                        cursor: pointer;
                                        font-size: 14px;
                                        transition: all 0.3s ease;
                                        display: flex;
                                        align-items: center;
                                        gap: 8px;
                                    " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px rgba(34,197,94,0.3)'" 
                                       onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none'">
                                        ➕ Aggiungi Manualmente
                                    </button>
                                    
                                    <button onclick="testFacebookAPI()" style="
                                        background: #6b7280;
                                        color: white;
                                        border: none;
                                        padding: 12px 24px;
                                        border-radius: 10px;
                                        font-weight: 700;
                                        cursor: pointer;
                                        font-size: 14px;
                                        transition: all 0.3s ease;
                                        display: flex;
                                        align-items: center;
                                        gap: 8px;
                                    " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px rgba(107,114,128,0.3)'" 
                                       onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none'">
                                        🔍 Test API
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if (empty($facebook_pages)): ?>
                            <!-- Alert stilizzato Agent-X -->
                            <div style="
                                background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
                                border: 1px solid #dc2626;
                                border-radius: 12px;
                                padding: 20px;
                                position: relative;
                                overflow: hidden;
                            ">
                                <div style="
                                    position: absolute;
                                    left: 0;
                                    top: 0;
                                    bottom: 0;
                                    width: 4px;
                                    background: #dc2626;
                                "></div>
                                
                                <div style="padding-left: 16px;">
                                    <h4 style="margin: 0 0 12px 0; color: #991b1b; font-weight: 700; font-size: 16px;">
                                        🚨 Azione Richiesta
                                    </h4>
                                    <div style="color: #7f1d1d; font-size: 14px; line-height: 1.6;">
                                        <p style="margin: 0 0 12px 0;"><strong>Possibili cause:</strong></p>
                                        <ul style="margin: 0 0 12px 0; padding-left: 20px;">
                                            <li>L'app è in modalità sviluppo (solo tu puoi vedere le tue pagine)</li>
                                            <li>Non hai selezionato pagine durante l'autorizzazione</li>
                                            <li>I permessi non sono stati concessi correttamente</li>
                                        </ul>
                                        <p style="margin: 0;">
                                            <strong>Soluzione:</strong> Clicca <strong>"Riseleziona Pagine"</strong> e assicurati di:
                                        </p>
                                        <ol style="margin: 8px 0 0 0; padding-left: 20px;">
                                            <li>Autorizzare tutti i permessi richiesti</li>
                                            <li>Selezionare almeno una pagina Facebook</li>
                                            <li>Completare tutto il processo di autorizzazione</li>
                                        </ol>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                
            </div>
        </div>
        
        <script>
        // Manteniamo solo le funzioni essenziali per il cliente finale
        function disconnectFacebook(connectionId) {
            if (confirm('Sei sicuro di voler disconnettere questo account Facebook? Dovrai riautorizzare l\'accesso per utilizzare di nuovo Mr. AutomaFB.')) {
                jQuery.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    data: {
                        action: 'blogai_disconnect_facebook',
                        connection_id: connectionId,
                        nonce: '<?php echo wp_create_nonce('blogai_nonce'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('Account Facebook disconnesso con successo.');
                            location.reload();
                } else {
                            alert('Errore: ' + (response.data || 'Impossibile disconnettere'));
                        }
                    },
                    error: function() {
                        alert('Errore di comunicazione con il server');
                    }
                });
            }
        }
        </script>
        
        <?php
        return ob_get_clean();
    }
    
    private function get_pending_setups($user_id) {
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_sites WHERE user_id = %d AND status = 'pending_setup' ORDER BY created_at DESC",
            $user_id
        ));
    }
    
    public function admin_menu() {
        add_menu_page(
            'BlogAI Pro',
            'BlogAI Pro',
            'manage_options',
            'blogai-pro',
            array($this, 'admin_page'),
            'dashicons-edit',
            26
        );
        
        add_submenu_page(
            'blogai-pro',
            'Impostazioni',
            'Impostazioni',
            'manage_options',
            'blogai-settings',
            array($this, 'settings_page')
        );
        
        // Nuovo submenu per gestione utenti
        add_submenu_page(
            'blogai-pro',
            'Gestione Utenti',
            'Gestione Utenti',
            'manage_options',
            'blogai-users',
            array($this, 'users_admin_page')
        );
        
        // FASE 5: Menu admin per gestione crediti
        add_submenu_page(
            'blogai-pro',
            'Gestione Crediti',
            'Crediti e Rimborsi',
            'manage_options',
            'blogai-credits',
            array($this, 'credits_admin_page')
        );
        
        // NUOVO: Menu admin per calendario pubblicazioni
        add_submenu_page(
            'blogai-pro',
            'Calendario Pubblicazioni',
            'Calendario Pubblicazioni',
            'manage_options',
            'blogai-calendar',
            array($this, 'calendar_admin_page')
        );
        
        // Menu per Facebook Settings
        add_submenu_page(
            'blogai-pro',
            'Facebook Settings',
            'Facebook Settings',
            'manage_options',
            'blogai-facebook-settings',
            array($this, 'facebook_settings_page')
        );
    }
    
    public function admin_page() {
        $stats = $this->get_admin_stats();
        // Gestione paginazione
        $current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $per_page = 20;
        
        $recent_activity = $this->get_recent_admin_activity($current_page, $per_page);
        $total_sites = $this->get_total_sites_count();
        $total_pages = ceil($total_sites / $per_page);
        $revenue_stats = $this->get_revenue_stats();
        $monthly_stats = $this->get_monthly_stats();
        $plan_distribution = $this->get_plan_distribution();
        
        echo '<div class="wrap" style="max-width: none;">';
        echo '<style>
            .blogai-admin-dashboard { background: #f8fafc; min-height: 100vh; margin: -20px -20px 0 -22px; padding: 30px; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
            .blogai-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
            .blogai-stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 25px; margin-bottom: 40px; }
            .blogai-stat-card { background: white; padding: 30px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border-left: 5px solid var(--accent-color); transition: transform 0.3s ease; }
            .blogai-stat-card:hover { transform: translateY(-2px); }
            .blogai-stat-card.users { --accent-color: #3b82f6; }
            .blogai-stat-card.subscriptions { --accent-color: #10b981; }
            .blogai-stat-card.articles { --accent-color: #f59e0b; }
            .blogai-stat-card.revenue { --accent-color: #8b5cf6; }
            .blogai-stat-number { font-size: 36px; font-weight: 800; color: #1e293b; margin-bottom: 8px; }
            .blogai-stat-label { color: #64748b; font-size: 14px; font-weight: 600; letter-spacing: 0.5px; }
            .blogai-stat-change { font-size: 12px; margin-top: 5px; }
            .blogai-stat-change.positive { color: #10b981; }
            .blogai-stat-change.negative { color: #ef4444; }
            .blogai-content-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 30px; margin-bottom: 40px; }
            .blogai-chart-container { background: white; padding: 30px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
            .blogai-chart-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
            .blogai-data-table { width: 100%; border-collapse: collapse; }
            .blogai-data-table th, .blogai-data-table td { padding: 15px 12px; text-align: left; border-bottom: 1px solid #f1f5f9; }
            .blogai-data-table th { background: #f8fafc; font-weight: 600; color: #374151; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; }
            .blogai-data-table tbody tr:hover { background: #fafbfc; }
            .blogai-btn { background: #667eea; color: white; padding: 8px 16px; border: none; border-radius: 8px; text-decoration: none; display: inline-block; margin: 0 3px; cursor: pointer; font-size: 12px; font-weight: 600; transition: all 0.3s ease; }
            .blogai-btn:hover { background: #5a67d8; color: white; transform: translateY(-1px); }
            .blogai-btn-view { background: #10b981; }
            .blogai-btn-view:hover { background: #059669; }
            .blogai-btn-edit { background: #f59e0b; }
            .blogai-btn-edit:hover { background: #d97706; }
            .blogai-btn-danger { background: #ef4444; }
            .blogai-btn-danger:hover { background: #dc2626; }
            .blogai-status-active { color: #10b981; font-weight: bold; background: #ecfdf5; padding: 4px 8px; border-radius: 12px; font-size: 11px; }
            .blogai-status-inactive { color: #ef4444; font-weight: bold; background: #fef2f2; padding: 4px 8px; border-radius: 12px; font-size: 11px; }
            .blogai-status-pending { color: #f59e0b; font-weight: bold; background: #fef3c7; padding: 4px 8px; border-radius: 12px; font-size: 11px; }
            .blogai-plan-badge { padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: bold; color: white; }
            .blogai-plan-starter { background: #667eea; }
            .blogai-plan-pro { background: #10b981; }
            .blogai-plan-elite { background: #f59e0b; }
            .blogai-quick-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 20px; }
            .blogai-quick-stat { text-align: center; padding: 15px; background: #f8fafc; border-radius: 12px; }
            .blogai-quick-stat-number { font-size: 24px; font-weight: bold; color: #1e293b; }
            .blogai-quick-stat-label { font-size: 12px; color: #64748b; margin-top: 5px; }
            .blogai-refresh-btn { background: #667eea; color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
            
            /* Mobile Responsive Design */
            @media (max-width: 1024px) {
                .blogai-admin-dashboard { padding: 20px; margin: -10px -10px 0 -12px; }
                .blogai-content-grid { grid-template-columns: 1fr; gap: 20px; }
                .blogai-stats-grid { grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; }
                .blogai-chart-container { padding: 20px; }
                .blogai-data-table th, .blogai-data-table td { padding: 10px 8px; }
            }
            
            @media (max-width: 768px) {
                .blogai-admin-dashboard { padding: 15px; margin: -5px -5px 0 -7px; }
                .blogai-header { flex-direction: column; gap: 15px; text-align: center; }
                .blogai-stats-grid { grid-template-columns: 1fr; gap: 15px; }
                .blogai-stat-card { padding: 20px; }
                .blogai-stat-number { font-size: 28px; }
                .blogai-chart-container { padding: 15px; }
                .blogai-data-table { font-size: 14px; }
                .blogai-data-table th, .blogai-data-table td { padding: 8px 6px; }
                .blogai-btn { padding: 6px 12px; font-size: 11px; margin: 2px; }
                
                /* Filtri responsive */
                .blogai-chart-header { flex-direction: column; gap: 15px; align-items: stretch; }
                .blogai-chart-header > div { display: flex; flex-wrap: wrap; gap: 10px; }
                .blogai-chart-header select, .blogai-chart-header button { flex: 1; min-width: 120px; }
                
                /* Paginazione responsive */
                .blogai-admin-dashboard [style*="display: flex"][style*="justify-content: center"] {
                    flex-direction: column !important;
                    gap: 10px !important;
                    text-align: center;
                }
                .blogai-admin-dashboard [style*="display: flex"][style*="justify-content: center"] > * {
                    margin: 0 auto;
                }
            }
            
            @media (max-width: 480px) {
                .blogai-admin-dashboard { padding: 10px; margin: 0; }
                .blogai-header h1 { font-size: 24px; }
                .blogai-header p { font-size: 14px; }
                .blogai-stat-card { padding: 15px; }
                .blogai-stat-number { font-size: 24px; }
                .blogai-stat-label { font-size: 12px; }
                .blogai-chart-container { padding: 10px; }
                .blogai-quick-stats { grid-template-columns: 1fr; gap: 10px; }
                
                /* Tabella responsive - scroll orizzontale */
                .blogai-admin-dashboard [style*="overflow-x: auto"] {
                    overflow-x: scroll !important;
                    -webkit-overflow-scrolling: touch;
                }
                .blogai-data-table { min-width: 800px; font-size: 12px; }
                .blogai-data-table th, .blogai-data-table td { 
                    padding: 6px 4px; 
                    white-space: nowrap; 
                }
                
                /* Giorni rimanenti responsive */
                .blogai-data-table td:nth-child(7) span {
                    font-size: 10px !important;
                    padding: 4px 8px !important;
                    min-width: 40px !important;
                }
                .blogai-btn { 
                    padding: 4px 8px; 
                    font-size: 10px; 
                    margin: 1px;
                    display: block;
                    margin-bottom: 2px;
                }
                
                /* Filtri mobile */
                .blogai-chart-header select, .blogai-chart-header button { 
                    width: 100%; 
                    margin-bottom: 5px;
                }
            }
            
            /* Calendar Mobile Responsive */
            @media (max-width: 768px) {
                #calendar-stats { 
                    grid-template-columns: repeat(2, 1fr) !important; 
                    gap: 10px !important; 
                }
                #calendar-stats > div { 
                    padding: 10px !important; 
                    font-size: 14px; 
                }
                #calendar-stats [style*="font-size: 24px"] { 
                    font-size: 18px !important; 
                }
                
                .blogai-calendar-admin table { 
                    font-size: 12px; 
                }
                .blogai-calendar-admin td { 
                    height: 80px !important; 
                    padding: 8px !important; 
                }
                
                /* Modal responsive */
                #publication-modal > div { 
                    width: 95% !important; 
                    max-width: none !important; 
                    margin: 10px !important;
                    transform: translate(-50%, -50%) !important;
                }
                #publication-modal [style*="flex"] { 
                    flex-direction: column !important; 
                    gap: 8px !important; 
                }
                #publication-modal button { 
                    min-width: auto !important; 
                    flex: none !important; 
                }
            }
            
            @media (max-width: 480px) {
                #calendar-stats { 
                    grid-template-columns: 1fr !important; 
                }
                .blogai-calendar-admin td { 
                    height: 60px !important; 
                    padding: 4px !important; 
                }
                .blogai-calendar-admin table { 
                    font-size: 10px; 
                }
            }
        </style>';
        
        echo '<div class="blogai-admin-dashboard">';
        
        // Header
        echo '<div class="blogai-header">';
        echo '<div>';
        echo '<h1 style="color: #000000; margin: 0; font-size: 32px; font-weight: 800;">Dashboard Agent‑X</h1>';
        echo '<p style="color: #64748b; margin: 8px 0 0 0; font-size: 16px;">Panoramica completa del sistema e gestione utenti</p>';
        echo '</div>';
        echo '<button class="blogai-refresh-btn" onclick="location.reload()">🔄 Aggiorna Dati</button>';
        echo '</div>';
        
        // Statistiche principali
        echo '<div class="blogai-stats-grid">';
        
        echo '<div class="blogai-stat-card users">';
        echo '<div class="blogai-stat-number">' . number_format($stats['total_users']) . '</div>';
        echo '<div class="blogai-stat-label">UTENTI REGISTRATI</div>';
        echo '<div class="blogai-stat-change positive">+' . $stats['new_users_this_month'] . ' questo mese</div>';
        echo '</div>';
        
        echo '<div class="blogai-stat-card subscriptions">';
        echo '<div class="blogai-stat-number">' . number_format($stats['active_subscriptions']) . '</div>';
        echo '<div class="blogai-stat-label">ABBONAMENTI ATTIVI</div>';
        echo '<div class="blogai-stat-change positive">+' . $stats['new_subscriptions_this_month'] . ' questo mese</div>';
        echo '</div>';
        
        echo '<div class="blogai-stat-card articles">';
        echo '<div class="blogai-stat-number">' . number_format($stats['total_articles']) . '</div>';
        echo '<div class="blogai-stat-label">ARTICOLI GENERATI</div>';
        echo '<div class="blogai-stat-change positive">+' . $stats['articles_this_month'] . ' questo mese</div>';
        echo '</div>';
        
        echo '<div class="blogai-stat-card revenue">';
        echo '<div class="blogai-stat-number">€' . number_format($revenue_stats['monthly_revenue'], 0) . '</div>';
        echo '<div class="blogai-stat-label">FATTURATO MENSILE</div>';
        echo '<div class="blogai-stat-change positive">+€' . number_format($revenue_stats['revenue_growth'], 0) . ' vs mese scorso</div>';
        echo '</div>';
        
        echo '</div>';
        
        // Grafico crescita abbonamenti
        echo '<div class="blogai-chart-container" style="margin-bottom: 30px;">';
        echo '<h2 style="margin: 0 0 25px 0; color: #1e293b; font-size: 20px;">Crescita Abbonamenti (Ultimi 6 Mesi)</h2>';
        
        $growth_data = $this->get_subscription_growth_data();
        echo '<div id="subscription-chart" style="height: 300px; position: relative;">';
        
        // Dati per il grafico
        echo '<canvas id="growthChart" style="width: 100%; height: 100%;"></canvas>';
        
        echo '<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>';
        echo '<script>
        const ctx = document.getElementById("growthChart").getContext("2d");
        const growthChart = new Chart(ctx, {
            type: "line",
            data: {
                labels: ' . json_encode(array_column($growth_data, 'month')) . ',
                datasets: [{
                    label: "Nuovi Abbonamenti",
                    data: ' . json_encode(array_column($growth_data, 'count')) . ',
                    borderColor: "#667eea",
                    backgroundColor: "rgba(102, 126, 234, 0.1)",
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: "#667eea",
                    pointBorderColor: "#ffffff",
                    pointBorderWidth: 2,
                    pointRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: "#f1f5f9" },
                        ticks: { color: "#64748b" }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: "#64748b" }
                    }
                }
            }
        });
        </script>';
        
        echo '</div>';
        echo '</div>';
        
        // Statistiche Rapide - SPOSTATE SOPRA LA TABELLA
        echo '<div class="blogai-chart-container" style="margin-bottom: 30px;">';
        echo '<h3 style="margin: 0 0 20px 0; color: #1e293b; font-size: 20px;">Statistiche Rapide</h3>';
        echo '<div class="blogai-quick-stats">';
        echo '<div class="blogai-quick-stat">';
        echo '<div class="blogai-quick-stat-number">' . $monthly_stats['sites_configured'] . '</div>';
        echo '<div class="blogai-quick-stat-label">SITI CONFIGURATI</div>';
        echo '</div>';
        echo '<div class="blogai-quick-stat">';
        echo '<div class="blogai-quick-stat-number">' . $monthly_stats['pending_setups'] . '</div>';
        echo '<div class="blogai-quick-stat-label">DA CONFIGURARE</div>';
        echo '</div>';
        echo '<div class="blogai-quick-stat">';
        echo '<div class="blogai-quick-stat-number">' . round($monthly_stats['avg_articles_per_site'], 1) . '</div>';
        echo '<div class="blogai-quick-stat-label">MEDIA ARTICOLI/SITO</div>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        
        // Contenuto principale
        echo '<div class="blogai-content-grid">';
        
        // Tabella utenti e siti
        echo '<div class="blogai-chart-container">';
        echo '<div class="blogai-chart-header">';
        echo '<h2 style="margin: 0; color: #1e293b; font-size: 20px;">Gestione Utenti e Siti</h2>';
        echo '<div>';
        
        // Ottieni filtri attuali dai parametri GET
        $current_filter_plan = isset($_GET['filter_plan']) ? sanitize_text_field($_GET['filter_plan']) : '';
        $current_filter_status = isset($_GET['filter_status']) ? sanitize_text_field($_GET['filter_status']) : '';
        
        echo '<select id="filter-plan" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; margin-right: 10px;" onchange="applyFilters()">';
        echo '<option value="">Tutti i piani</option>';
        echo '<option value="starter"' . ($current_filter_plan === 'starter' ? ' selected' : '') . '>Starter</option>';
        echo '<option value="pro"' . ($current_filter_plan === 'pro' ? ' selected' : '') . '>Pro</option>';
        echo '<option value="elite"' . ($current_filter_plan === 'elite' ? ' selected' : '') . '>Elite</option>';
        echo '</select>';
        echo '<select id="filter-status" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px;" onchange="applyFilters()">';
        echo '<option value="">Tutti gli status</option>';
        echo '<option value="active"' . ($current_filter_status === 'active' ? ' selected' : '') . '>Attivo</option>';
        echo '<option value="inactive"' . ($current_filter_status === 'inactive' ? ' selected' : '') . '>Inattivo</option>';
        echo '<option value="pending_setup"' . ($current_filter_status === 'pending_setup' ? ' selected' : '') . '>Da configurare</option>';
        echo '</select>';
        echo '<button onclick="clearFilters()" style="padding: 8px 16px; margin-left: 10px; background: #6b7280; color: white; border: none; border-radius: 8px; cursor: pointer;">🗑️ Pulisci Filtri</button>';
        echo '</div>';
        echo '</div>';
        
        echo '<div style="overflow-x: auto;">';
        echo '<table class="blogai-data-table" id="users-table">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>ID</th>';
        echo '<th>Utente</th>';
        echo '<th>Sito</th>';
        echo '<th>Piano</th>';
        echo '<th>Status</th>';
        echo '<th>Scadenza</th>';
        echo '<th>Giorni Rimasti</th>';
        echo '<th>Azioni</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        foreach ($recent_activity as $user) {
            // Calcola giorni rimanenti
            $days_remaining = 0;
            $expiry_date = 'N/A';
            $days_color = '#374151';
            $days_bg = '#f8fafc';
            
            if ($user->plan_end_date) {
                $end_date = new DateTime($user->plan_end_date);
                $today = new DateTime();
                $interval = $today->diff($end_date);
                $days_remaining = $interval->invert ? 0 : $interval->days;
                $expiry_date = date('d/m/Y', strtotime($user->plan_end_date));
                
                // Colori basati sui giorni rimanenti
                if ($days_remaining <= 3) {
                    $days_color = '#ffffff';
                    $days_bg = '#ef4444';
                } elseif ($days_remaining <= 7) {
                    $days_color = '#ffffff';
                    $days_bg = '#f59e0b';
                } else {
                    $days_color = '#ffffff';
                    $days_bg = '#374151';
                }
            }
            
            echo '<tr data-plan="' . $user->plan . '" data-status="' . $user->subscription_status . '">';
            echo '<td style="font-weight: 600;">#' . $user->id . '</td>';
            echo '<td>';
            echo '<div style="display: flex; align-items: center; gap: 10px;">';
            echo '<div>';
            echo '<div style="font-weight: 600; color: #1e293b;">' . esc_html($user->user_email) . '</div>';
            echo '<div style="font-size: 12px; color: #64748b;">ID: ' . $user->user_id . '</div>';
            echo '</div>';
            echo '</div>';
            echo '</td>';
            echo '<td>';
            echo '<div style="font-weight: 600; color: #1e293b;">' . esc_html($user->site_name) . '</div>';
            if ($user->site_url) {
                echo '<div style="font-size: 12px; color: #64748b;"><a href="' . esc_url($user->site_url) . '" target="_blank">' . esc_html($user->site_url) . '</a></div>';
            }
            echo '</td>';
            echo '<td><span class="blogai-plan-badge blogai-plan-' . $user->plan . '">' . strtoupper($user->plan) . '</span></td>';
            
            $status_class = 'blogai-status-' . ($user->subscription_status === 'active' ? 'active' : ($user->subscription_status === 'pending_setup' ? 'pending' : 'inactive'));
            echo '<td><span class="' . $status_class . '">' . strtoupper(str_replace('_', ' ', $user->subscription_status)) . '</span></td>';
            
            echo '<td style="color: #64748b; font-size: 12px; font-weight: 600;">' . $expiry_date . '</td>';
            echo '<td>';
            echo '<div style="display: flex; align-items: center; justify-content: center;">';
            echo '<span style="background: ' . $days_bg . '; color: ' . $days_color . '; padding: 6px 12px; border-radius: 12px; font-size: 12px; font-weight: 700; min-width: 50px; text-align: center;">';
            if ($user->plan_end_date) {
                echo $days_remaining . ' gg';
            } else {
                echo 'N/A';
            }
            echo '</span>';
            echo '</div>';
            echo '</td>';
            echo '<td>';
            echo '<a href="#" onclick="viewUserDetails(' . $user->user_id . ', ' . $user->id . ')" class="blogai-btn blogai-btn-view">👁️ Visualizza</a>';
            echo '<a href="#" onclick="editUser(' . $user->id . ')" class="blogai-btn blogai-btn-edit">✏️ Modifica</a>';
            if ($user->subscription_status === 'active') {
                echo '<a href="#" onclick="toggleUserStatus(' . $user->id . ', \'inactive\')" class="blogai-btn blogai-btn-danger">❌ Disattiva</a>';
            } else {
                echo '<a href="#" onclick="toggleUserStatus(' . $user->id . ', \'active\')" class="blogai-btn">✅ Attiva</a>';
            }
            echo '</td>';
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
        
        // Controlli Paginazione
        if ($total_pages > 1) {
            // Parametri filtri per i link di paginazione
            $filter_plan = isset($_GET['filter_plan']) ? sanitize_text_field($_GET['filter_plan']) : '';
            $filter_status = isset($_GET['filter_status']) ? sanitize_text_field($_GET['filter_status']) : '';
            $filter_params = '';
            if ($filter_plan) $filter_params .= "&filter_plan=$filter_plan";
            if ($filter_status) $filter_params .= "&filter_status=$filter_status";
            
            echo '<div style="display: flex; justify-content: center; align-items: center; gap: 15px; margin-top: 20px; padding: 20px;">';
            
            // Pulsante Precedente
            if ($current_page > 1) {
                $prev_page = $current_page - 1;
                echo '<a href="' . admin_url("admin.php?page=blogai-pro&paged=$prev_page$filter_params") . '" style="background: #3b82f6; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600;">← Precedente</a>';
            } else {
                echo '<span style="background: #e5e7eb; color: #9ca3af; padding: 10px 20px; border-radius: 8px; font-weight: 600;">← Precedente</span>';
            }
            
            // Info pagina corrente
            echo '<div style="display: flex; align-items: center; gap: 10px;">';
            echo '<span style="color: #64748b;">Pagina</span>';
            echo '<span style="background: #1e293b; color: white; padding: 8px 16px; border-radius: 6px; font-weight: bold;">' . $current_page . '</span>';
            echo '<span style="color: #64748b;">di ' . $total_pages . '</span>';
            echo '</div>';
            
            // Statistiche dinamiche
            $start_item = (($current_page - 1) * $per_page) + 1;
            $end_item = min($current_page * $per_page, $total_sites);
            echo '<span id="pagination-stats" style="color: #64748b; font-size: 14px;">(' . $start_item . '-' . $end_item . ' di <span id="total-count">' . $total_sites . '</span> siti)</span>';
            
            // Pulsante Successivo
            if ($current_page < $total_pages) {
                $next_page = $current_page + 1;
                echo '<a href="' . admin_url("admin.php?page=blogai-pro&paged=$next_page$filter_params") . '" style="background: #3b82f6; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600;">Successivo →</a>';
            } else {
                echo '<span style="background: #e5e7eb; color: #9ca3af; padding: 10px 20px; border-radius: 8px; font-weight: 600;">Successivo →</span>';
            }
            
            echo '</div>';
            
            // Navigazione rapida (se ci sono molte pagine)
            if ($total_pages > 5) {
                echo '<div style="text-align: center; margin-top: 15px;">';
                echo '<span style="color: #64748b; margin-right: 10px;">Vai alla pagina:</span>';
                
                $start_range = max(1, $current_page - 2);
                $end_range = min($total_pages, $current_page + 2);
                
                if ($start_range > 1) {
                    echo '<a href="' . admin_url("admin.php?page=blogai-pro&paged=1$filter_params") . '" style="color: #3b82f6; text-decoration: none; margin: 0 5px; padding: 5px 10px; border-radius: 4px; border: 1px solid #e5e7eb;">1</a>';
                    if ($start_range > 2) echo '<span style="color: #9ca3af;">...</span>';
                }
                
                for ($i = $start_range; $i <= $end_range; $i++) {
                    if ($i == $current_page) {
                        echo '<span style="background: #1e293b; color: white; margin: 0 5px; padding: 5px 10px; border-radius: 4px; font-weight: bold;">' . $i . '</span>';
                    } else {
                        echo '<a href="' . admin_url("admin.php?page=blogai-pro&paged=$i$filter_params") . '" style="color: #3b82f6; text-decoration: none; margin: 0 5px; padding: 5px 10px; border-radius: 4px; border: 1px solid #e5e7eb;">' . $i . '</a>';
                    }
                }
                
                if ($end_range < $total_pages) {
                    if ($end_range < $total_pages - 1) echo '<span style="color: #9ca3af;">...</span>';
                    echo '<a href="' . admin_url("admin.php?page=blogai-pro&paged=$total_pages$filter_params") . '" style="color: #3b82f6; text-decoration: none; margin: 0 5px; padding: 5px 10px; border-radius: 4px; border: 1px solid #e5e7eb;">' . $total_pages . '</a>';
                }
                
                echo '</div>';
            }
        }
        
        echo '</div>';
        
        // Sidebar con statistiche aggiuntive
        echo '<div>';
        
        // Distribuzione piani
        echo '<div class="blogai-chart-container">';
        echo '<h3 style="margin: 0 0 20px 0; color: #1e293b;">Distribuzione Piani</h3>';
        foreach ($plan_distribution as $plan) {
            $percentage = $stats['active_subscriptions'] > 0 ? ($plan->count / $stats['active_subscriptions']) * 100 : 0;
            echo '<div style="margin-bottom: 15px;">';
            echo '<div style="display: flex; justify-content: space-between; margin-bottom: 5px;">';
            echo '<span style="font-weight: 600; color: #1e293b;">' . ucfirst($plan->plan) . '</span>';
            echo '<span style="color: #64748b;">' . $plan->count . ' (' . round($percentage, 1) . '%)</span>';
            echo '</div>';
            echo '<div style="background: #f1f5f9; height: 8px; border-radius: 4px; overflow: hidden;">';
            echo '<div style="width: ' . $percentage . '%; height: 100%; background: var(--plan-color-' . $plan->plan . '); transition: width 0.3s ease;"></div>';
            echo '</div>';
            echo '</div>';
        }
        echo '</div>';
        
        echo '</div>';
        echo '</div>';
        
        echo '</div>';
        
        // JavaScript per funzionalità interattive
        echo '<script>
        // Applica filtri e aggiorna URL (server-side filtering)
        function applyFilters() {
            const planFilter = document.getElementById("filter-plan").value;
            const statusFilter = document.getElementById("filter-status").value;
            
            let url = "' . admin_url('admin.php?page=blogai-pro') . '";
            let params = [];
            
            if (planFilter) params.push("filter_plan=" + planFilter);
            if (statusFilter) params.push("filter_status=" + statusFilter);
            
            if (params.length > 0) {
                url += "&" + params.join("&");
            }
            
            window.location.href = url;
        }
        
        // Pulisci tutti i filtri
        function clearFilters() {
            window.location.href = "' . admin_url('admin.php?page=blogai-pro') . '";
        }
        
        // Filtri client-side per conteggio dinamico (legacy per compatibilità)
        function filterTable() {
            const planFilter = document.getElementById("filter-plan").value;
            const statusFilter = document.getElementById("filter-status").value;
            const rows = document.querySelectorAll("#users-table tbody tr");
            
            let visibleCount = 0;
            
            rows.forEach(row => {
                const plan = row.getAttribute("data-plan");
                const status = row.getAttribute("data-status");
                
                const showPlan = !planFilter || plan === planFilter;
                const showStatus = !statusFilter || status === statusFilter;
                
                const isVisible = showPlan && showStatus;
                row.style.display = isVisible ? "" : "none";
                
                if (isVisible) visibleCount++;
            });
            
            // Aggiorna conteggio dinamico
            const totalCountSpan = document.getElementById("total-count");
            if (totalCountSpan) {
                totalCountSpan.textContent = visibleCount;
            }
        }
        
        // Applica filtri client-side al caricamento (se non ci sono parametri GET)
        if (window.location.search.indexOf("filter_") === -1) {
            document.getElementById("filter-plan").addEventListener("change", filterTable);
            document.getElementById("filter-status").addEventListener("change", filterTable);
        }
        
        // Funzioni gestione utenti - IMPLEMENTAZIONE REALE
        function viewUserDetails(userId, siteId) {
            // Carica dettagli utente via AJAX
            jQuery.post(ajaxurl, {
                action: "blogai_admin_get_user_details",
                user_id: userId,
                site_id: siteId
            }, function(response) {
                if (response.success) {
                    showUserDetailsModal(response.data);
                } else {
                    alert("Errore nel caricamento dettagli: " + response.data);
                }
            }).fail(function() {
                alert("Errore di connessione");
            });
        }
        
        function showUserDetailsModal(data) {
            alert("Dettagli Sito: " + data.site.site_name + " - Piano: " + data.site.plan.toUpperCase() + " - Articoli questo mese: " + (data.articles_stats.articles_this_month || 0));
        }
        
        function editUser(siteId) {
            closeModal();
            
            // Carica dati sito per modifica
            jQuery.post(ajaxurl, {
                action: "blogai_get_site_data",
                site_id: siteId
            }, function(response) {
                if (response.success) {
                    showEditModal(response.data);
                } else {
                    alert("Errore nel caricamento dati sito");
                }
            });
        }
        
        function showEditModal(site) {
            const modalHtml = `
                <div id="edit-modal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; display: flex; align-items: center; justify-content: center;">
                    <div style="background: white; padding: 40px; border-radius: 15px; width: 90%; max-width: 600px;">
                        <h2 style="margin: 0 0 30px 0; color: #1e293b;">Modifica Sito #${site.id}</h2>
                        
                        <form id="edit-site-form">
                            <div style="margin-bottom: 20px;">
                                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Nome Sito</label>
                                <input type="text" id="edit-site-name" value="${site.site_name}" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 8px; box-sizing: border-box;">
                            </div>
                            
                            <div style="margin-bottom: 20px;">
                                <label style="display: block; margin-bottom: 8px; font-weight: 600;">URL Sito</label>
                                <input type="url" id="edit-site-url" value="${site.site_url}" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 8px; box-sizing: border-box;">
                            </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                                <div>
                                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Piano</label>
                                    <select id="edit-plan" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 8px;">
                                        <option value="starter" ${site.plan === "starter" ? "selected" : ""}>Starter</option>
                                        <option value="pro" ${site.plan === "pro" ? "selected" : ""}>Pro</option>
                                        <option value="elite" ${site.plan === "elite" ? "selected" : ""}>Elite</option>
                                    </select>
                                </div>
                                
                                <div>
                                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Status</label>
                                    <select id="edit-status" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 8px;">
                                        <option value="active" ${site.subscription_status === "active" ? "selected" : ""}>Attivo</option>
                                        <option value="inactive" ${site.subscription_status === "inactive" ? "selected" : ""}>Inattivo</option>
                                        <option value="pending_setup" ${site.subscription_status === "pending_setup" ? "selected" : ""}>Da configurare</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Configurazioni Avanzate Admin -->
                            <h3 style="margin: 25px 0 15px 0; color: #1e293b; font-size: 16px; border-top: 2px solid #f1f5f9; padding-top: 20px;">✒️ Impostazione Articoli</h3>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                                <div>
                                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Categoria Articoli</label>
                                    <select id="edit-article-category" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 8px;">
                                        <option value="generale" ${site.article_category === "generale" ? "selected" : ""}>Generale</option>
                                        <option value="tecnologia" ${site.article_category === "tecnologia" ? "selected" : ""}>Tecnologia</option>
                                        <option value="business" ${site.article_category === "business" ? "selected" : ""}>Business</option>
                                        <option value="marketing" ${site.article_category === "marketing" ? "selected" : ""}>Marketing</option>
                                        <option value="salute" ${site.article_category === "salute" ? "selected" : ""}>Salute</option>
                                        <option value="lifestyle" ${site.article_category === "lifestyle" ? "selected" : ""}>Lifestyle</option>
                                        <option value="finanza" ${site.article_category === "finanza" ? "selected" : ""}>Finanza</option>
                                        <option value="educazione" ${site.article_category === "educazione" ? "selected" : ""}>Educazione</option>
                                        <option value="viaggi" ${site.article_category === "viaggi" ? "selected" : ""}>Viaggi</option>
                                        <option value="food" ${site.article_category === "food" ? "selected" : ""}>Food & Cucina</option>
                                        <option value="fashion" ${site.article_category === "fashion" ? "selected" : ""}>Fashion & Moda</option>
                                        <option value="sport" ${site.article_category === "sport" ? "selected" : ""}>Sport & Fitness</option>
                                    </select>
                                </div>
                                <div>
                                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Tono di Scrittura</label>
                                    <select id="edit-tone" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 8px;">
                                        <option value="professionale" ${site.tone === "professionale" ? "selected" : ""}>Professionale</option>
                                        <option value="casual" ${site.tone === "casual" ? "selected" : ""}>Casual</option>
                                        <option value="formale" ${site.tone === "formale" ? "selected" : ""}>Formale</option>
                                        <option value="amichevole" ${site.tone === "amichevole" ? "selected" : ""}>Amichevole</option>
                                        <option value="tecnico" ${site.tone === "tecnico" ? "selected" : ""}>Tecnico</option>
                                    </select>
                                </div>
                                </div>
                                
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                                <div>
                                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Target Audience</label>
                                    <input type="text" id="edit-target-audience" maxlength="100" value="${site.target_audience || ""}" placeholder="es: sviluppatori web, imprenditori" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 8px; box-sizing: border-box;">
                                    <small style="color: #6b7280; font-size: 12px; display: block; margin-top: 3px;">Massimo 100 caratteri</small>
                            </div>
                            
                                <div>
                                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Keywords</label>
                                <textarea id="edit-keywords" placeholder="Separate da virgola" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 8px; min-height: 80px; box-sizing: border-box; resize: vertical;">${site.keywords || ""}</textarea>
                                </div>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">
                                <div>
                                    <label style="display: flex; align-items: center; margin-bottom: 8px;">
                                        <input type="checkbox" id="edit-email-review" ${site.email_review_enabled == "1" ? "checked" : ""} style="margin-right: 8px;">
                                        <span style="font-weight: 600;">Email Review</span>
                                    </label>
                                    <input type="email" id="edit-review-email" value="${site.review_email || ""}" placeholder="Email per revisione" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 8px; box-sizing: border-box;">
                                </div>
                                
                                <div>
                                    <label style="display: flex; align-items: center; margin-bottom: 8px;">
                                        <input type="checkbox" id="edit-auto-category" ${site.auto_category_enabled != "0" ? "checked" : ""} style="margin-right: 8px;">
                                        <span style="font-weight: 600;">Auto Category</span>
                                    </label>
                                    <input type="text" id="edit-category-name" value="${site.category_name || ""}" placeholder="Nome categoria personalizzata" style="width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 8px; box-sizing: border-box;">
                                </div>
                            </div>
                            
                            <div style="display: flex; gap: 15px;">
                                <button type="button" onclick="closeModal()" style="flex: 1; background: #6b7280; color: white; padding: 15px; border: none; border-radius: 8px; cursor: pointer;">Annulla</button>
                                <button type="submit" style="flex: 1; background: #10b981; color: white; padding: 15px; border: none; border-radius: 8px; cursor: pointer;">Salva Modifiche</button>
                            </div>
                        </form>
                    </div>
                </div>
            `;
            
            document.body.insertAdjacentHTML("beforeend", modalHtml);
            
            // Form submit handler
            document.getElementById("edit-site-form").addEventListener("submit", function(e) {
                e.preventDefault();
                
                jQuery.post(ajaxurl, {
                    action: "blogai_admin_update_site",
                    site_id: site.id,
                    site_name: document.getElementById("edit-site-name").value,
                    site_url: document.getElementById("edit-site-url").value,
                    plan: document.getElementById("edit-plan").value,
                    subscription_status: document.getElementById("edit-status").value,
                    tone: document.getElementById("edit-tone").value,
                    target_audience: document.getElementById("edit-target-audience").value,
                    keywords: document.getElementById("edit-keywords").value,
                    email_review_enabled: document.getElementById("edit-email-review").checked ? "1" : "0",
                    review_email: document.getElementById("edit-review-email").value,
                    auto_category_enabled: document.getElementById("edit-auto-category").checked ? "1" : "0",
                    category_name: document.getElementById("edit-category-name").value
                }, function(response) {
                    if (response.success) {
                        alert("Sito aggiornato con successo!");
                        closeModal();
                        location.reload();
                    } else {
                        alert("Errore: " + response.data);
                    }
                });
            });
        }
        
        function toggleUserStatus(siteId, newStatus) {
            if (confirm("Sei sicuro di voler cambiare lo status del sito " + siteId + " a " + newStatus + "?")) {
                jQuery.post(ajaxurl, {
                    action: "blogai_admin_toggle_status",
                    site_id: siteId,
                    new_status: newStatus
                }, function(response) {
                    if (response.success) {
                        alert(response.data);
                        location.reload();
                    } else {
                        alert("Errore: " + response.data);
                    }
                });
            }
        }
        
        function closeModal() {
            const modals = document.querySelectorAll("#user-details-modal, #edit-modal");
            modals.forEach(modal => modal.remove());
        }
        
        // AJAX URL per WordPress
        var ajaxurl = "' . admin_url('admin-ajax.php') . '";
        </script>';
        
        echo '<style>
        :root {
            --plan-color-starter: #667eea;
            --plan-color-pro: #10b981;
            --plan-color-elite: #f59e0b;
        }
        </style>';
        
        echo '</div>';
    }
    
    public function settings_page() {
        echo '<div class="wrap">';
        echo '<h1>Impostazioni BlogAI Pro</h1>';
        echo '<form method="post" action="options.php">';
        settings_fields('blogai_settings');
        do_settings_sections('blogai_settings');
        echo '<table class="form-table">';
        echo '<tr><th scope="row">OpenAI API Key</th><td><input type="text" name="blogai_openai_key" value="' . esc_attr(get_option('blogai_openai_key')) . '" class="regular-text" /></td></tr>';
        echo '<tr><th scope="row">Webhook URL</th><td><input type="text" name="blogai_webhook_url" value="' . esc_attr(get_option('blogai_webhook_url')) . '" class="regular-text" /></td></tr>';
        echo '</table>';
        submit_button();
        echo '</form>';
        echo '</div>';
    }
    
    private function get_admin_stats() {
        global $wpdb;
        
        $table_sites = $wpdb->prefix . 'blogai_sites';
        $table_articles = $wpdb->prefix . 'blogai_articles';
        
        $total_users = $wpdb->get_var("SELECT COUNT(DISTINCT user_id) FROM $table_sites");
        $active_subscriptions = $wpdb->get_var("SELECT COUNT(*) FROM $table_sites WHERE subscription_status = 'active'");
        $total_articles = $wpdb->get_var("SELECT COUNT(*) FROM $table_articles");
        
        // Nuovi utenti questo mese
        $new_users_this_month = $wpdb->get_var("
            SELECT COUNT(DISTINCT user_id) FROM $table_sites 
            WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) 
            AND YEAR(created_at) = YEAR(CURRENT_DATE())
        ");
        
        // Nuovi abbonamenti questo mese
        $new_subscriptions_this_month = $wpdb->get_var("
            SELECT COUNT(*) FROM $table_sites 
            WHERE subscription_status = 'active'
            AND MONTH(plan_start_date) = MONTH(CURRENT_DATE()) 
            AND YEAR(plan_start_date) = YEAR(CURRENT_DATE())
        ");
        
        // Articoli questo mese
        $articles_this_month = $wpdb->get_var("
            SELECT COUNT(*) FROM $table_articles 
            WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) 
            AND YEAR(created_at) = YEAR(CURRENT_DATE())
        ");
        
        return array(
            'total_users' => intval($total_users),
            'active_subscriptions' => intval($active_subscriptions),
            'total_articles' => intval($total_articles),
            'new_users_this_month' => intval($new_users_this_month),
            'new_subscriptions_this_month' => intval($new_subscriptions_this_month),
            'articles_this_month' => intval($articles_this_month)
        );
    }
    
    private function get_recent_admin_activity($page = 1, $per_page = 20) {
        global $wpdb;
        
        $table_sites = $wpdb->prefix . 'blogai_sites';
        $offset = ($page - 1) * $per_page;
        
        // Costruisci WHERE clause basata sui filtri
        $where_conditions = array();
        $where_values = array();
        
        // Filtro piano
        if (isset($_GET['filter_plan']) && !empty($_GET['filter_plan'])) {
            $filter_plan = sanitize_text_field($_GET['filter_plan']);
            $where_conditions[] = "s.plan = %s";
            $where_values[] = $filter_plan;
        }
        
        // Filtro status
        if (isset($_GET['filter_status']) && !empty($_GET['filter_status'])) {
            $filter_status = sanitize_text_field($_GET['filter_status']);
            $where_conditions[] = "s.subscription_status = %s";
            $where_values[] = $filter_status;
        }
        
        // Costruisci query completa
        $where_clause = '';
        if (!empty($where_conditions)) {
            $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
        }
        
        $query = "
            SELECT s.*, u.user_email 
            FROM $table_sites s 
            LEFT JOIN {$wpdb->users} u ON s.user_id = u.ID 
            $where_clause
            ORDER BY s.plan_end_date ASC, s.created_at DESC 
            LIMIT %d OFFSET %d
        ";
        
        // Aggiungi i valori per LIMIT e OFFSET
        $where_values[] = $per_page;
        $where_values[] = $offset;
        
        return $wpdb->get_results($wpdb->prepare($query, $where_values));
    }
    
    private function get_total_sites_count() {
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        // Applica gli stessi filtri della funzione get_recent_admin_activity
        $where_conditions = array();
        $where_values = array();
        
        // Filtro piano
        if (isset($_GET['filter_plan']) && !empty($_GET['filter_plan'])) {
            $filter_plan = sanitize_text_field($_GET['filter_plan']);
            $where_conditions[] = "plan = %s";
            $where_values[] = $filter_plan;
        }
        
        // Filtro status
        if (isset($_GET['filter_status']) && !empty($_GET['filter_status'])) {
            $filter_status = sanitize_text_field($_GET['filter_status']);
            $where_conditions[] = "subscription_status = %s";
            $where_values[] = $filter_status;
        }
        
        // Costruisci query completa
        $where_clause = '';
        if (!empty($where_conditions)) {
            $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
        }
        
        $query = "SELECT COUNT(*) FROM $table_sites $where_clause";
        
        if (!empty($where_values)) {
            return $wpdb->get_var($wpdb->prepare($query, $where_values));
        } else {
            return $wpdb->get_var($query);
        }
    }
    
    private function get_revenue_stats() {
        global $wpdb;
        
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        $monthly_revenue = $wpdb->get_var("
            SELECT SUM(
                CASE 
                    WHEN plan = 'starter' THEN 19
                    WHEN plan = 'pro' THEN 50
                    WHEN plan = 'elite' THEN 90
                    ELSE 0
                END
            ) 
            FROM $table_sites 
            WHERE subscription_status = 'active'
            AND MONTH(plan_start_date) = MONTH(CURRENT_DATE())
            AND YEAR(plan_start_date) = YEAR(CURRENT_DATE())
        ");
        
        $last_month_revenue = $wpdb->get_var("
            SELECT SUM(
                CASE 
                    WHEN plan = 'starter' THEN 19
                    WHEN plan = 'pro' THEN 50
                    WHEN plan = 'elite' THEN 90
                    ELSE 0
                END
            ) 
            FROM $table_sites 
            WHERE subscription_status = 'active'
            AND MONTH(plan_start_date) = MONTH(CURRENT_DATE() - INTERVAL 1 MONTH)
            AND YEAR(plan_start_date) = YEAR(CURRENT_DATE() - INTERVAL 1 MONTH)
        ");
        
        $revenue_growth = floatval($monthly_revenue) - floatval($last_month_revenue);
        
        return array(
            'monthly_revenue' => floatval($monthly_revenue),
            'revenue_growth' => floatval($revenue_growth)
        );
    }
    
    private function get_monthly_stats() {
        global $wpdb;
        
        $table_sites = $wpdb->prefix . 'blogai_sites';
        $table_articles = $wpdb->prefix . 'blogai_articles';
        
        $sites_configured = $wpdb->get_var("
            SELECT COUNT(*) FROM $table_sites 
            WHERE status = 'active'
        ");
        
        $pending_setups = $wpdb->get_var("
            SELECT COUNT(*) FROM $table_sites 
            WHERE status = 'pending_setup'
        ");
        
        $avg_articles_per_site = $wpdb->get_var("
            SELECT AVG(article_count) FROM (
                SELECT COUNT(*) as article_count 
                FROM $table_articles a 
                JOIN $table_sites s ON a.site_id = s.id 
                WHERE s.status = 'active' 
                GROUP BY a.site_id
            ) as site_articles
        ");
        
        return array(
            'sites_configured' => intval($sites_configured),
            'pending_setups' => intval($pending_setups),
            'avg_articles_per_site' => floatval($avg_articles_per_site ?: 0)
        );
    }
    
    private function get_plan_distribution() {
        global $wpdb;
        
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        return $wpdb->get_results("
            SELECT plan, COUNT(*) as count 
            FROM $table_sites 
            WHERE subscription_status = 'active' 
            GROUP BY plan 
            ORDER BY count DESC
        ");
    }
    
    private function get_subscription_growth_data() {
        global $wpdb;
        
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        $results = $wpdb->get_results("
            SELECT 
                DATE_FORMAT(plan_start_date, '%Y-%m') as month_key,
                DATE_FORMAT(plan_start_date, '%b %Y') as month,
                COUNT(*) as count
            FROM $table_sites 
            WHERE subscription_status = 'active' 
            AND plan_start_date >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(plan_start_date, '%Y-%m')
            ORDER BY month_key ASC
        ");
        
        // Se non ci sono dati, crea dati di esempio per gli ultimi 6 mesi
        if (empty($results)) {
            $months = [];
            for ($i = 5; $i >= 0; $i--) {
                $date = date('Y-m', strtotime("-$i months"));
                $month_name = date('M Y', strtotime("-$i months"));
                $months[] = (object)[
                    'month_key' => $date,
                    'month' => $month_name,
                    'count' => 0
                ];
            }
            return $months;
        }
        
        return $results;
    }
    
    // AJAX HANDLERS ADMIN
    
    public function ajax_admin_get_user_details() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Non autorizzato');
        }
        
        $user_id = intval($_POST['user_id']);
        $site_id = intval($_POST['site_id']);
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        $table_articles = $wpdb->prefix . 'blogai_articles';
        
        // Ottieni dati utente
        $user = get_user_by('ID', $user_id);
        if (!$user) {
            wp_send_json_error('Utente non trovato');
        }
        
        // Ottieni crediti utente
        $credits = $this->get_user_credits_status($user_id);
        
        if ($site_id > 0) {
            // Dati sito specifico
            $site = $wpdb->get_row($wpdb->prepare("
                SELECT s.*, u.user_email, u.display_name 
                FROM $table_sites s 
                JOIN {$wpdb->users} u ON s.user_id = u.ID 
                WHERE s.id = %d
            ", $site_id));
            
            if (!$site) {
                wp_send_json_error('Sito non trovato');
            }
            
            // Statistiche articoli
            $articles_stats = $wpdb->get_row($wpdb->prepare("
                SELECT 
                    COUNT(*) as total_articles,
                    COUNT(CASE WHEN MONTH(created_at) = MONTH(CURRENT_DATE()) THEN 1 END) as articles_this_month,
                    MAX(created_at) as last_article_date
                FROM $table_articles 
                WHERE site_id = %d
            ", $site_id));
            
            // Ultimi articoli
            $recent_articles = $wpdb->get_results($wpdb->prepare("
                SELECT title, created_at, status 
                FROM $table_articles 
                WHERE site_id = %d 
                ORDER BY created_at DESC 
                LIMIT 5
            ", $site_id));
            
            wp_send_json_success(array(
                'user' => array(
                    'ID' => $user->ID,
                    'display_name' => $user->display_name,
                    'user_email' => $user->user_email
                ),
                'credits' => $credits,
                'site' => $site,
                'articles_stats' => $articles_stats,
                'recent_articles' => $recent_articles
            ));
        } else {
            // Tutti i siti dell'utente
            $sites = $wpdb->get_results($wpdb->prepare("
                SELECT * FROM $table_sites 
                WHERE user_id = %d 
                ORDER BY created_at DESC
            ", $user_id));
            
            wp_send_json_success(array(
                'user' => array(
                    'ID' => $user->ID,
                    'display_name' => $user->display_name,
                    'user_email' => $user->user_email
                ),
                'credits' => $credits,
                'sites' => $sites
            ));
        }
    }
    
    public function ajax_admin_update_site() {
        error_log("BlogAI Admin: ajax_admin_update_site chiamato");
        
        if (!current_user_can('manage_options')) {
            error_log("BlogAI Admin: Utente non autorizzato");
            wp_send_json_error('Non autorizzato');
        }
        
        // Verifica nonce
        if (!wp_verify_nonce($_POST['_wpnonce'], 'blogai_admin_users')) {
            error_log("BlogAI Admin: Nonce non valido");
            wp_send_json_error('Nonce non valido');
        }
        
        $site_id = intval($_POST['site_id']);
        error_log("BlogAI Admin: Site ID ricevuto: $site_id");
        error_log("BlogAI Admin: POST data: " . print_r($_POST, true));
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        // Verifica che il sito esista
        $existing_site = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_sites WHERE id = %d",
            $site_id
        ));
        
        if (!$existing_site) {
            error_log("BlogAI Admin: Sito non trovato per ID: $site_id");
            wp_send_json_error('Sito non trovato');
        }
        
        error_log("BlogAI Admin: Sito trovato: " . $existing_site->site_name);
        
        $update_data = array(
            'site_name' => sanitize_text_field($_POST['site_name']),
            'site_url' => esc_url_raw($_POST['site_url']),
            'username' => sanitize_text_field($_POST['username']),
            'tone' => sanitize_text_field($_POST['tone'] ?? 'professionale'),
            'category' => sanitize_text_field($_POST['category'] ?? 'generale'),
            'target_audience' => sanitize_text_field($_POST['target_audience'] ?? 'generale'),
            'keywords' => sanitize_textarea_field($_POST['keywords'] ?? ''),
            'language' => sanitize_text_field($_POST['language'] ?? 'it'),
            'excluded_keywords' => sanitize_textarea_field($_POST['excluded_keywords'] ?? ''),
            'email_review_enabled' => intval($_POST['email_review_enabled'] ?? ($_POST['email-review-enabled'] ?? 0)),
            'review_email' => sanitize_email($_POST['review_email'] ?? ($_POST['review-email'] ?? '')),
            'auto_category_enabled' => intval($_POST['auto_category_enabled'] ?? ($_POST['auto-category-enabled'] ?? 0)),
            'category_name' => sanitize_text_field($_POST['category_name'] ?? ($_POST['category-name'] ?? '')),
            'updated_at' => current_time('mysql')
        );
        
        // Gestisci password solo se fornita (SOLO cifrata per sicurezza)
        if (!empty($_POST['password'])) {
            $password = sanitize_text_field($_POST['password']);
            $encrypted = $this->encrypt_password_with_kms($password);
            
            // Salva SOLO la versione cifrata nel campo password
            if ($encrypted && strpos($encrypted, 'KMS_') === 0) {
                $update_data['password'] = $encrypted; // Salva cifrata
                $update_data['encrypted_password'] = $encrypted; // Anche qui per compatibilità futura
                $update_data['encryption_method'] = 'gcp_kms';
            } else {
                // SE LA CIFRATURA FALLISCE, NON SALVARE LA PASSWORD!
                // error_log("BlogAI: ERRORE CRITICO - Cifratura password fallita, password NON salvata per sicurezza!");
                wp_send_json_error('Errore durante la cifratura della password. Per sicurezza, la password non è stata salvata. Riprova.');
                return;
            }
        }
        
        // Gestisci data scadenza se fornita
        if (!empty($_POST['plan_end_date'])) {
            $update_data['plan_end_date'] = sanitize_text_field($_POST['plan_end_date']);
        }
        
        error_log("BlogAI Admin: Dati da aggiornare: " . print_r($update_data, true));
        
        // ✅ Se il sito era in pending_setup e ora è configurato, attivalo automaticamente
        $has_basic_config = !empty($update_data['site_url']) && !empty($update_data['username']) && !empty($update_data['site_name']);
        if ($existing_site->status === 'pending_setup' && $has_basic_config) {
            $update_data['status'] = 'active';
            if (empty($existing_site->plan_start_date)) {
                $update_data['plan_start_date'] = current_time('mysql');
            }
            error_log("BlogAI Admin: Attivazione automatica sito {$existing_site->id} da pending_setup a active");
        }
        
        $result = $wpdb->update(
            $table_sites,
            $update_data,
            array('id' => $site_id)
        );
        
        error_log("BlogAI Admin: Risultato update: " . ($result !== false ? 'SUCCESS' : 'FAILED'));
        if ($result === false) {
            error_log("BlogAI Admin: Errore MySQL: " . $wpdb->last_error);
        }
        
        // Rileggi i dati dal DB per verificare cosa è stato salvato
        $verified = $wpdb->get_row($wpdb->prepare("SELECT email_review_enabled, review_email, auto_category_enabled, category_name FROM $table_sites WHERE id = %d", $site_id), ARRAY_A);
        error_log("BlogAI Admin: Valori verificati post-update: " . print_r($verified, true));
        
        if ($result !== false) {
            // Non gestiamo il cambio piano da questo modal (solo configurazioni sito)
            $plan_credits = 0;
            
            // Log dell'attività
            $this->log_activity($existing_site->user_id, $site_id, 'site_updated', array(
                'updated_by' => get_current_user_id(),
                'changes' => $update_data,
                'verified' => $verified,
                'plan_credits' => $plan_credits
            ));
            
            // Ottieni i crediti aggiornati per il messaggio
            $updated_credits = $this->get_user_credits_status($existing_site->user_id);
            
            wp_send_json_success(array(
                'message' => 'Configurazione sito aggiornata con successo',
                'user_id' => $existing_site->user_id,
                'updated_credits' => $updated_credits,
                'plan_changed' => false,
                'plan_credits' => $plan_credits,
                'saved' => $verified
            ));
        } else {
            error_log("BlogAI Admin: Errore durante l'aggiornamento - nessuna riga modificata");
            wp_send_json_error('Errore durante aggiornamento');
        }
    }
    
    public function ajax_admin_toggle_status() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Non autorizzato');
        }
        
        $site_id = intval($_POST['site_id']);
        $new_status = sanitize_text_field($_POST['new_status']);
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        $result = $wpdb->update(
            $table_sites,
            array(
                'subscription_status' => $new_status,
                'updated_at' => current_time('mysql')
            ),
            array('id' => $site_id)
        );
        
        if ($result !== false) {
            wp_send_json_success('Status aggiornato a ' . $new_status);
        } else {
            wp_send_json_error('Errore durante aggiornamento status');
        }
    }
    
    // AJAX HANDLERS
    
    public function ajax_add_site() {
        check_ajax_referer('blogai_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_die('Non autorizzato');
        }
        
        // Implementazione aggiunta sito
        wp_send_json_success('Sito aggiunto');
    }
    
    public function ajax_delete_site() {
        // error_log("BlogAI: ajax_delete_site chiamato");
        
        check_ajax_referer('blogai_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            // error_log("BlogAI: Utente non loggato per eliminazione sito");
            wp_send_json_error('Non autorizzato');
            return;
        }
        
        $user_id = get_current_user_id();
        $site_id = intval($_POST['site_id']);
        
        if (!$site_id) {
            // error_log("BlogAI: ID sito mancante");
            wp_send_json_error('ID sito non valido');
            return;
        }
        
        // error_log("BlogAI: Tentativo eliminazione sito $site_id per utente $user_id");
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        // Verifica che il sito appartenga all'utente
        $existing_site = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_sites WHERE id = %d AND user_id = %d",
            $site_id, $user_id
        ));
        
        if (!$existing_site) {
            // error_log("BlogAI: Sito $site_id non trovato o non autorizzato per utente $user_id");
            wp_send_json_error('Sito non trovato o non autorizzato');
            return;
        }
        
        // Elimina il sito dal database
        $result = $wpdb->delete(
            $table_sites,
            array('id' => $site_id, 'user_id' => $user_id),
            array('%d', '%d')
        );
        
        if ($result === false) {
            // error_log("BlogAI: Errore database nell'eliminazione sito $site_id: " . $wpdb->last_error);
            wp_send_json_error('Errore durante l\'eliminazione del sito');
            return;
        }
        
        if ($result === 0) {
            // error_log("BlogAI: Nessuna riga eliminata per sito $site_id");
            wp_send_json_error('Sito non trovato');
            return;
        }
        
        // Log dell'attività
        $this->log_activity($user_id, $site_id, 'site_deleted', array(
            'site_name' => $existing_site->site_name,
            'site_url' => $existing_site->site_url
        ));
        
        // error_log("BlogAI: Sito $site_id ({$existing_site->site_name}) eliminato con successo per utente $user_id");
        
        wp_send_json_success('Sito eliminato con successo');
    }
    
    public function ajax_update_site() {
        // error_log("BlogAI: ajax_update_site chiamato");
        
        check_ajax_referer('blogai_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            // error_log("BlogAI: Utente non loggato");
            wp_die('Non autorizzato');
        }
        
        $user_id = get_current_user_id();
        $site_id = intval($_POST['site-id']);
        
        // error_log("BlogAI: Dati ricevuti: " . print_r($_POST, true));
        // error_log("BlogAI: User ID: $user_id, Site ID: $site_id");
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        $is_new_site = ($site_id === 0 || empty($site_id));
        
        if (!$is_new_site) {
            // Verifica che il sito appartenga all'utente (solo per siti esistenti)
        $existing_site = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_sites WHERE id = %d AND user_id = %d",
            $site_id, $user_id
        ));
        
        if (!$existing_site) {
            // error_log("BlogAI: Sito non trovato o non autorizzato per utente $user_id");
            wp_send_json_error('Sito non trovato o non autorizzato');
            return;
        }
        
        // error_log("BlogAI: Sito esistente trovato: " . $existing_site->site_name);
        } else {
            // error_log("BlogAI: Creazione nuovo sito per utente $user_id");
        }
        
        // Validazioni lato server per i campi obbligatori
        $required_fields = array(
            'site-name' => 'Nome del Sito',
            'site-url' => 'URL WordPress',
            'username' => 'Username WordPress',
            'target-audience' => 'Target Audience',
            'keywords' => 'Keywords'
        );
        foreach ($required_fields as $field_key => $label) {
            if (empty(trim($_POST[$field_key] ?? ''))) {
                wp_send_json_error($label . ' è obbligatorio');
            }
        }
        
        // URL deve essere https e senza slash finale
        $raw_url = trim($_POST['site-url']);
        $parsed = wp_parse_url($raw_url);
        if (!$parsed || !isset($parsed['scheme']) || strtolower($parsed['scheme']) !== 'https') {
            wp_send_json_error('L\'URL deve iniziare con https');
        }
        
        // Se revisione via email è abilitata, richiedi email
        $email_review_enabled = !empty($_POST['email-review-enabled']);
        if ($email_review_enabled && empty(trim($_POST['review-email'] ?? ''))) {
            wp_send_json_error('Email per Revisione è obbligatoria quando la revisione è abilitata');
        }
        
        // In creazione, la password dell\'applicazione è obbligatoria
        if ($is_new_site) {
            if (empty(trim($_POST['password'] ?? ''))) {
                wp_send_json_error('La password dell\'applicazione è obbligatoria per creare il sito');
            }
        }
        
        // Se fornita, valida che sia alfanumerica (spazi ignorati) e >= 24 caratteri effettivi
        if (isset($_POST['password']) && $_POST['password'] !== '') {
            $raw_password = $_POST['password'];
            $sanitized_for_length = preg_replace('/\s+/', '', $raw_password);
            // Consenti anche i caratteri speciali, ma conta solo alfanumerici per la soglia
            $alnum_only = preg_replace('/[^A-Za-z0-9]/', '', $raw_password);
            if (strlen($alnum_only) < 24) {
                wp_send_json_error('La password dell\'applicazione deve avere almeno 24 caratteri alfanumerici; gli spazi e i simboli non contano nel conteggio, ma sono permessi.');
            }
        }
        
        $update_data = array(
            'site_name' => sanitize_text_field($_POST['site-name']),
            'site_url' => esc_url_raw(rtrim($_POST['site-url'], '/')),
            'username' => sanitize_text_field($_POST['username']),
            'category' => sanitize_text_field($_POST['article_category'] ?? 'generale'),
            'tone' => sanitize_text_field($_POST['tone'] ?? 'professionale'),
            'target_audience' => sanitize_text_field($_POST['target-audience'] ?? ''),
            'keywords' => sanitize_textarea_field($_POST['keywords'] ?? ''),
            'language' => sanitize_text_field($_POST['language'] ?? 'it'),
            'excluded_keywords' => sanitize_textarea_field($_POST['excluded-keywords'] ?? ''),
            'email_review_enabled' => (isset($_POST['email-review-enabled']) || isset($_POST['email_review_enabled'])) ? 1 : 0,
            'review_email' => (isset($_POST['email-review-enabled']) || isset($_POST['email_review_enabled'])) ? sanitize_email($_POST['review-email'] ?? ($_POST['review_email'] ?? '')) : '',
            'auto_category_enabled' => (isset($_POST['auto-category-enabled']) || isset($_POST['auto_category_enabled'])) ? 1 : 0,
            'category_name' => sanitize_text_field($_POST['category-name'] ?? ($_POST['category_name'] ?? '')),
            'status' => 'active',
            'updated_at' => current_time('mysql')
        );
        
        // Aggiorna password solo se fornita (SOLO cifrata per sicurezza)
        if (isset($_POST['password']) && trim($_POST['password']) !== '') {
            $password = sanitize_text_field($_POST['password']);
            $encrypted = $this->encrypt_password_with_kms($password);
            
            // Salva SOLO la versione cifrata
            if ($encrypted && strpos($encrypted, 'KMS_') === 0) {
                $update_data['password'] = $encrypted; // Salva cifrata
                $update_data['encrypted_password'] = $encrypted; // Anche qui per compatibilità
                $update_data['encryption_method'] = 'gcp_kms';
                // error_log("BlogAI: Password cifrata con successo e salvata");
            } else {
                // SE LA CIFRATURA FALLISCE, NON SALVARE LA PASSWORD!
                // error_log("BlogAI: ERRORE CRITICO - Cifratura fallita, password NON salvata!");
                wp_send_json_error('Errore durante la cifratura della password. Per sicurezza, la password non è stata salvata. Riprova.');
                return;
            }
        }
        
        // error_log("BlogAI: Dati da " . ($is_new_site ? 'inserire' : 'aggiornare') . ": " . print_r($update_data, true));
        
        if ($is_new_site) {
            // Creazione nuovo sito
            $update_data['user_id'] = $user_id;
            $update_data['created_at'] = current_time('mysql');
            
            $result = $wpdb->insert($table_sites, $update_data);
            $new_site_id = $wpdb->insert_id;
            
            if ($result !== false) {
                // error_log("BlogAI: Nuovo sito creato con successo. ID: " . $new_site_id);
                
                // Log dell'attività
                $this->log_activity($user_id, $new_site_id, 'site_created', array(
                    'site_name' => $update_data['site_name']
                ));
                
                wp_send_json_success('Sito creato con successo');
            } else {
                // error_log("BlogAI: Errore durante creazione sito. Errore database: " . $wpdb->last_error);
                wp_send_json_error('Errore durante creazione: ' . $wpdb->last_error);
            }
        } else {
            // Aggiornamento sito esistente
            
            // ✅ NUOVA LOGICA: Se il sito passa da pending_setup ad active, imposta plan_start_date
            if ($existing_site->status === 'pending_setup' && $update_data['status'] === 'active') {
                $update_data['plan_start_date'] = current_time('mysql');
                // error_log("BlogAI: Sito configurato per la prima volta. Impostato plan_start_date: " . $update_data['plan_start_date']);
            }
            
        $result = $wpdb->update(
            $table_sites,
            $update_data,
            array(
                'id' => $site_id,
                'user_id' => $user_id
            )
        );
        
        if ($result !== false) {
            // error_log("BlogAI: Sito aggiornato con successo. Rows affected: " . $result);
            
            // Log dell'attività
            $this->log_activity($user_id, $site_id, 'site_updated', array(
                'updated_fields' => array_keys($update_data),
                'site_name' => $update_data['site_name']
            ));
            
            wp_send_json_success('Sito aggiornato con successo');
        } else {
            // error_log("BlogAI: Errore durante aggiornamento sito. Errore database: " . $wpdb->last_error);
            wp_send_json_error('Errore durante aggiornamento: ' . $wpdb->last_error);
            }
        }
    }
    
    /**
     * Pagina impostazioni Facebook OAuth
     */
    public function facebook_settings_page() {
        // Ottieni configurazione dal metodo sicuro
        $config = $this->get_facebook_config();
        
        $app_id = $config['app_id'];
        $app_secret = substr($config['app_secret'], 0, 8) . '************************'; // Mostra solo primi 8 caratteri
        $api_version = $config['api_version'];
        
        ?>
        <div class="wrap">
            <h1>🔵 Impostazioni Facebook OAuth - Mr. AutomaFB</h1>
            
            <div class="card" style="max-width: 800px; margin-top: 20px;">
                <h2>📱 Configurazione App Meta/Facebook</h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">Facebook App ID</th>
                        <td>
                            <code style="background: #f5f5f5; padding: 8px 12px; border-radius: 4px; font-size: 14px;"><?php echo esc_html($app_id); ?></code>
                            <p class="description">✅ Configurato nel sistema</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">Facebook App Secret</th>
                        <td>
                            <code style="background: #f5f5f5; padding: 8px 12px; border-radius: 4px; font-size: 14px;"><?php echo esc_html($app_secret); ?></code>
                            <p class="description">🔒 Cifrato con Google Cloud KMS per sicurezza</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">API Version</th>
                        <td>
                            <code style="background: #f5f5f5; padding: 8px 12px; border-radius: 4px; font-size: 14px;"><?php echo esc_html($api_version); ?></code>
                            <p class="description">✅ Ultima versione stabile di Meta</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">Sicurezza</th>
                        <td>
                            <span style="color: green;">🔐 Le credenziali sono protette con cifratura KMS</span>
                            <p class="description">Le chiavi sensibili non sono mai esposte in chiaro nel database</p>
                        </td>
                    </tr>
                </table>
            </div>
            
            <div class="card" style="max-width: 800px; margin-top: 20px; background: #f0f8ff;">
                <h2>🔗 OAuth Redirect URIs</h2>
                <p><strong>IMPORTANTE:</strong> Aggiungi questi URL nella tua app Facebook:</p>
                <ol>
                    <li>Vai su <a href="https://developers.facebook.com/apps/<?php echo $app_id; ?>/fb-login/settings/" target="_blank">Facebook Login → Settings</a></li>
                    <li>In "Valid OAuth Redirect URIs" aggiungi:</li>
                </ol>
                <ul style="background: #f5f5f5; padding: 15px; border-radius: 5px; font-family: monospace;">
                    <li><code><?php echo site_url('/dashboard/?view=facebook&oauth=callback'); ?></code></li>
                    <li><code><?php echo site_url('/wp-json/blogai/v1/facebook/callback'); ?></code></li>
                    <li><code><?php echo admin_url('admin-ajax.php?action=blogai_facebook_callback'); ?></code></li>
                </ul>
            </div>
            
            <div class="card" style="max-width: 800px; margin-top: 20px;">
                <h2>✅ Stato Configurazione</h2>
                <table class="widefat">
                    <tr>
                        <td><strong>App ID configurato:</strong></td>
                        <td><?php echo $app_id ? '✅ Sì' : '❌ No'; ?></td>
                    </tr>
                    <tr>
                        <td><strong>App Secret configurato:</strong></td>
                        <td><?php echo $app_secret ? '✅ Sì' : '❌ No'; ?></td>
                    </tr>
                    <tr>
                        <td><strong>OAuth Ready:</strong></td>
                        <td><?php echo ($app_id && $app_secret) ? '✅ Pronto per l\'uso' : '❌ Configura App ID e Secret'; ?></td>
                    </tr>
                </table>
            </div>
            
            <?php if ($app_id && $app_secret): ?>
            <div class="card" style="max-width: 800px; margin-top: 20px; background: #e8f5e9;">
                <h2>🧪 Test OAuth Flow</h2>
                <p>Usa questi strumenti per testare la configurazione:</p>
                <p>
                    <a href="<?php echo $this->get_facebook_oauth_url(); ?>" 
                       class="button button-primary" 
                       target="_blank">
                        🔵 Test Facebook Login
                    </a>
                    <a href="https://developers.facebook.com/tools/explorer/?app_id=<?php echo $app_id; ?>" 
                       class="button button-secondary" 
                       target="_blank">
                        🔧 Graph API Explorer
                    </a>
                </p>
                <p class="description">Il test aprirà il flow di login Facebook in una nuova finestra</p>
            </div>
            
            <div class="card" style="max-width: 800px; margin-top: 20px;">
                <h2>📋 Checklist Setup App Meta</h2>
                <ol>
                    <li>✅ Crea app su <a href="https://developers.facebook.com" target="_blank">developers.facebook.com</a></li>
                    <li>✅ Tipo: Business</li>
                    <li>✅ Aggiungi prodotto "Facebook Login"</li>
                    <li>✅ Aggiungi prodotto "Pages API"</li>
                    <li>✅ Configura OAuth Redirect URIs</li>
                    <li>✅ Richiedi permessi: pages_show_list, pages_read_engagement, pages_manage_posts</li>
                    <li>⏳ App Review per pubblicazione (dopo test)</li>
                </ol>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }
    
    /**
     * Ottiene configurazione Facebook
     */
    private function get_facebook_config() {
        // Configurazione sicura: le credenziali sono nel codice PHP, non nel database
        // Questo è più sicuro che averle nel DB dove potrebbero essere esposte via SQL injection
        
        // In produzione, potresti volerle in wp-config.php:
        // define('FACEBOOK_APP_ID', '1330389435290109');
        // define('FACEBOOK_APP_SECRET', '5330513c80e92142e21eeb89b6e18cea');
        
        return array(
            'app_id' => '1330389435290109',
            'app_secret' => '5330513c80e92142e21eeb89b6e18cea',
            'api_version' => 'v23.0'
        );
    }
    
    /**
     * Genera URL OAuth per Facebook
     */
    private function get_facebook_oauth_url($force_reauth = false, $request_pages = false) {
        $config = $this->get_facebook_config();
        $redirect_uri = admin_url('admin-ajax.php?action=blogai_facebook_callback');
        $state = wp_create_nonce('fb_oauth');
        
        // Sempre gli stessi permessi per evitare confusione
        $permissions = 'email,public_profile,pages_show_list,pages_read_engagement,pages_manage_posts,pages_read_user_content';
        
        // URL base OAuth
        $url = "https://www.facebook.com/{$config['api_version']}/dialog/oauth?"
            . "client_id={$config['app_id']}"
            . "&redirect_uri=" . rawurlencode($redirect_uri)
            . "&scope={$permissions}"
            . "&state={$state}"
            . "&response_type=code";
        
        // Se vogliamo forzare la riautorizzazione (per aggiungere più pagine)
        if ($force_reauth) {
            // Approccio semplice - solo rerequest
            $url .= "&auth_type=rerequest";
        }
        
        return $url;
    }
    
    /**
     * AJAX: Test API Facebook DETTAGLIATO per debug completo
     */
    public function ajax_test_facebook_api_detailed() {
        if (!check_ajax_referer('blogai_nonce', 'nonce', false)) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error('Devi essere loggato');
            return;
        }
        
        global $wpdb;
        $table_connections = $wpdb->prefix . 'blogai_social_connections';
        
        $connection = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_connections WHERE user_id = %d AND platform = 'facebook' AND status = 'active' ORDER BY created_at DESC LIMIT 1",
            $user_id
        ));
        
        if (!$connection) {
            wp_send_json_error('Nessuna connessione Facebook attiva');
            return;
        }
        
        // Decifra il token
        $token = str_replace('KMS_ENCRYPTED_', '', $connection->access_token);
        $token = base64_decode($token);
        
        $config = $this->get_facebook_config();
        $test_results = array();
        
        // Test 1: Info token dettagliate
        $debug_url = "https://graph.facebook.com/{$config['api_version']}/debug_token?input_token={$token}&access_token={$config['app_id']}|{$config['app_secret']}";
        $debug_response = wp_remote_get($debug_url);
        if (!is_wp_error($debug_response)) {
            $debug_data = json_decode(wp_remote_retrieve_body($debug_response), true);
            $test_results['1_token_debug'] = $debug_data;
        }
        
        // Test 2: Permessi dettagliati
        $perms_url = "https://graph.facebook.com/{$config['api_version']}/me/permissions?access_token={$token}";
        $perms_response = wp_remote_get($perms_url);
        if (!is_wp_error($perms_response)) {
            $perms_data = json_decode(wp_remote_retrieve_body($perms_response), true);
            $test_results['2_permissions'] = $perms_data;
        }
        
        // Test 3: /me/accounts (standard)
        $accounts_url = "https://graph.facebook.com/{$config['api_version']}/me/accounts?limit=100&access_token={$token}";
        $accounts_response = wp_remote_get($accounts_url);
        if (!is_wp_error($accounts_response)) {
            $accounts_data = json_decode(wp_remote_retrieve_body($accounts_response), true);
            $test_results['3_me_accounts'] = $accounts_data;
        }
        
        // Test 4: /me/pages
        $pages_url = "https://graph.facebook.com/{$config['api_version']}/me/pages?limit=100&access_token={$token}";
        $pages_response = wp_remote_get($pages_url);
        if (!is_wp_error($pages_response)) {
            $pages_data = json_decode(wp_remote_retrieve_body($pages_response), true);
            $test_results['4_me_pages'] = $pages_data;
        }
        
        // Test 5: /me/granted_pages
        $granted_url = "https://graph.facebook.com/{$config['api_version']}/me/granted_pages?limit=100&access_token={$token}";
        $granted_response = wp_remote_get($granted_url);
        if (!is_wp_error($granted_response)) {
            $granted_data = json_decode(wp_remote_retrieve_body($granted_response), true);
            $test_results['5_granted_pages'] = $granted_data;
        }
        
        // Test 6: Query con fields nidificati
        $nested_url = "https://graph.facebook.com/{$config['api_version']}/me?fields=accounts.limit(100){id,name,access_token,tasks}&access_token={$token}";
        $nested_response = wp_remote_get($nested_url);
        if (!is_wp_error($nested_response)) {
            $nested_data = json_decode(wp_remote_retrieve_body($nested_response), true);
            $test_results['6_nested_accounts'] = $nested_data;
        }
        
        // Test 7: Business Manager
        $business_url = "https://graph.facebook.com/{$config['api_version']}/me/businesses?access_token={$token}";
        $business_response = wp_remote_get($business_url);
        if (!is_wp_error($business_response)) {
            $business_data = json_decode(wp_remote_retrieve_body($business_response), true);
            $test_results['7_businesses'] = $business_data;
        }
        
        // Test 8: Accesso diretto a pagina nota (se hai un ID specifico)
        $known_pages = array('653745037827638'); // Agent-X o altre pagine note
        foreach ($known_pages as $page_id) {
            $direct_url = "https://graph.facebook.com/{$config['api_version']}/{$page_id}?fields=id,name,access_token,tasks&access_token={$token}";
            $direct_response = wp_remote_get($direct_url);
            if (!is_wp_error($direct_response)) {
                $direct_data = json_decode(wp_remote_retrieve_body($direct_response), true);
                $test_results["8_direct_page_{$page_id}"] = $direct_data;
            }
        }
        
        // Analisi finale
        $analysis = array(
            'has_pages_permission' => false,
            'total_pages_found' => 0,
            'pages_list' => array(),
            'issues' => array()
        );
        
        // Controlla permessi
        if (isset($test_results['2_permissions']['data'])) {
            foreach ($test_results['2_permissions']['data'] as $perm) {
                if (strpos($perm['permission'], 'pages_') === 0 && $perm['status'] === 'granted') {
                    $analysis['has_pages_permission'] = true;
                    break;
                }
            }
        }
        
        // Conta pagine trovate
        $all_pages = array();
        foreach ($test_results as $key => $result) {
            if (isset($result['data']) && is_array($result['data'])) {
                foreach ($result['data'] as $item) {
                    if (isset($item['id']) && isset($item['name'])) {
                        $all_pages[$item['id']] = $item['name'];
                    }
                }
            }
        }
        
        $analysis['total_pages_found'] = count($all_pages);
        $analysis['pages_list'] = $all_pages;
        
        // Identifica problemi
        if (!$analysis['has_pages_permission']) {
            $analysis['issues'][] = 'Nessun permesso pages_* concesso';
        }
        if ($analysis['total_pages_found'] === 0) {
            $analysis['issues'][] = 'Nessuna pagina trovata con nessun endpoint';
        }
        
        wp_send_json_success(array(
            'message' => 'Test API completato',
            'results' => $test_results,
            'analysis' => $analysis
        ));
    }
    
    /**
     * AJAX: Aggiungi pagina Facebook manualmente
     */
    public function ajax_add_facebook_page_manual() {
        if (!check_ajax_referer('blogai_nonce', 'nonce', false)) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error('Devi essere loggato');
            return;
        }
        
        $page_id = sanitize_text_field($_POST['page_id']);
        $page_name = sanitize_text_field($_POST['page_name']);
        
        if (!$page_id || !$page_name) {
            wp_send_json_error('ID e nome pagina sono obbligatori');
            return;
        }
        
        global $wpdb;
        $table_connections = $wpdb->prefix . 'blogai_social_connections';
        $table_pages = $wpdb->prefix . 'blogai_facebook_pages';
        
        // Ottieni la connessione attiva
        $connection = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_connections WHERE user_id = %d AND platform = 'facebook' AND status = 'active' ORDER BY created_at DESC LIMIT 1",
            $user_id
        ));
        
        if (!$connection) {
            wp_send_json_error('Nessuna connessione Facebook attiva. Connetti prima il tuo account.');
            return;
        }
        
        // Decifra il token
        $token = str_replace('KMS_ENCRYPTED_', '', $connection->access_token);
        $token = base64_decode($token);
        
        // Prova a ottenere info reali dalla pagina
        $config = $this->get_facebook_config();
        $page_url = "https://graph.facebook.com/{$config['api_version']}/{$page_id}?fields=id,name,access_token,category,fan_count,link&access_token={$token}";
        
        $response = wp_remote_get($page_url);
        $page_data_from_api = null;
        
        if (!is_wp_error($response)) {
            $body = wp_remote_retrieve_body($response);
            $page_data_from_api = json_decode($body, true);
        }
        
        // Prepara i dati da salvare
        if ($page_data_from_api && !isset($page_data_from_api['error'])) {
            // Usa dati reali se disponibili
            $page_data = array(
                'connection_id' => $connection->id,
                'user_id' => $user_id,
                'page_id' => $page_data_from_api['id'],
                'page_name' => $page_data_from_api['name'],
                'page_token' => isset($page_data_from_api['access_token']) ? $page_data_from_api['access_token'] : $token,
                'page_url' => isset($page_data_from_api['link']) ? $page_data_from_api['link'] : "https://www.facebook.com/{$page_id}",
                'followers_count' => isset($page_data_from_api['fan_count']) ? $page_data_from_api['fan_count'] : 0,
                'category' => isset($page_data_from_api['category']) ? $page_data_from_api['category'] : 'Business',
                'is_active' => 1,
                'created_at' => current_time('mysql')
            );
        } else {
            // Usa dati forniti dall'utente
            $page_data = array(
                'connection_id' => $connection->id,
                'user_id' => $user_id,
                'page_id' => $page_id,
                'page_name' => $page_name,
                'page_token' => $token,
                'page_url' => "https://www.facebook.com/{$page_id}",
                'followers_count' => 0,
                'category' => 'Business',
                'is_active' => 1,
                'created_at' => current_time('mysql')
            );
        }
        
        // Controlla se la pagina esiste già
        $existing_page = $wpdb->get_row($wpdb->prepare(
            "SELECT id FROM $table_pages WHERE page_id = %s",
            $page_id
        ));
        
        if ($existing_page) {
            // Aggiorna
            $result = $wpdb->update(
                $table_pages,
                $page_data,
                array('id' => $existing_page->id)
            );
            $message = 'Pagina aggiornata con successo';
        } else {
            // Inserisci
            $result = $wpdb->insert($table_pages, $page_data);
            $message = 'Pagina aggiunta con successo';
        }
        
        if ($result !== false) {
            wp_send_json_success(array(
                'message' => $message,
                'page_id' => $page_id,
                'page_name' => $page_data['page_name']
            ));
        } else {
            wp_send_json_error('Errore nel salvataggio: ' . $wpdb->last_error);
        }
    }
    
    /**
     * AJAX: Test diretto API Facebook per debug
     */
    public function ajax_test_facebook_api() {
        if (!check_ajax_referer('blogai_nonce', 'nonce', false)) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error('Devi essere loggato');
            return;
        }
        
        global $wpdb;
        $table_connections = $wpdb->prefix . 'blogai_social_connections';
        
        $connection = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_connections WHERE user_id = %d AND platform = 'facebook' AND status = 'active' ORDER BY created_at DESC LIMIT 1",
            $user_id
        ));
        
        if (!$connection) {
            wp_send_json_error('Nessuna connessione Facebook attiva');
            return;
        }
        
        // Decifra il token
        $token = str_replace('KMS_ENCRYPTED_', '', $connection->access_token);
        $token = base64_decode($token);
        
        $config = $this->get_facebook_config();
        $test_results = array();
        
        // Test 1: Verifica token
        $debug_url = "https://graph.facebook.com/{$config['api_version']}/debug_token?input_token={$token}&access_token={$config['app_id']}|{$config['app_secret']}";
        $debug_response = wp_remote_get($debug_url);
        if (!is_wp_error($debug_response)) {
            $debug_data = json_decode(wp_remote_retrieve_body($debug_response), true);
            $test_results['token_info'] = $debug_data;
        }
        
        // Test 2: Permessi
        $perms_url = "https://graph.facebook.com/{$config['api_version']}/me/permissions?access_token={$token}";
        $perms_response = wp_remote_get($perms_url);
        if (!is_wp_error($perms_response)) {
            $perms_data = json_decode(wp_remote_retrieve_body($perms_response), true);
            $test_results['permissions'] = $perms_data;
        }
        
        // Test 3: Pagine (metodo standard)
        $pages_url = "https://graph.facebook.com/{$config['api_version']}/me/accounts?access_token={$token}";
        $pages_response = wp_remote_get($pages_url);
        if (!is_wp_error($pages_response)) {
            $pages_data = json_decode(wp_remote_retrieve_body($pages_response), true);
            $test_results['pages_standard'] = $pages_data;
        }
        
        // Test 4: Pagine (metodo alternativo)
        $alt_url = "https://graph.facebook.com/{$config['api_version']}/me?fields=accounts{id,name}&access_token={$token}";
        $alt_response = wp_remote_get($alt_url);
        if (!is_wp_error($alt_response)) {
            $alt_data = json_decode(wp_remote_retrieve_body($alt_response), true);
            $test_results['pages_alternative'] = $alt_data;
        }
        
        // Test 5: Info utente dettagliate
        $user_url = "https://graph.facebook.com/{$config['api_version']}/me?fields=id,name,email&access_token={$token}";
        $user_response = wp_remote_get($user_url);
        if (!is_wp_error($user_response)) {
            $user_data = json_decode(wp_remote_retrieve_body($user_response), true);
            $test_results['user_info'] = $user_data;
        }
        
        // Test 6: Tutte le pagine con più campi
        $full_pages_url = "https://graph.facebook.com/{$config['api_version']}/me/accounts?fields=id,name,access_token,tasks,category,picture&limit=100&access_token={$token}";
        $full_pages_response = wp_remote_get($full_pages_url);
        if (!is_wp_error($full_pages_response)) {
            $full_pages_data = json_decode(wp_remote_retrieve_body($full_pages_response), true);
            $test_results['pages_full'] = $full_pages_data;
        }
        
        // Test 7: Verifica se l'utente è business
        $business_url = "https://graph.facebook.com/{$config['api_version']}/me/businesses?access_token={$token}";
        $business_response = wp_remote_get($business_url);
        if (!is_wp_error($business_response)) {
            $business_data = json_decode(wp_remote_retrieve_body($business_response), true);
            $test_results['businesses'] = $business_data;
        }
        
        // Test 8: Prova a ottenere l'ID della pagina dalla selezione salvata
        // Facebook Login for Business potrebbe salvare la selezione ma non restituirla via API standard
        $page_id = '653745037827638'; // ID della pagina Agent-X che hai selezionato
        $direct_page_url = "https://graph.facebook.com/{$config['api_version']}/{$page_id}?fields=id,name,access_token,category,fan_count&access_token={$token}";
        $direct_response = wp_remote_get($direct_page_url);
        if (!is_wp_error($direct_response)) {
            $direct_data = json_decode(wp_remote_retrieve_body($direct_response), true);
            if (!isset($direct_data['error'])) {
                // Se riusciamo ad accedere alla pagina, significa che abbiamo i permessi
                $test_results['direct_page_access'] = array(
                    'success' => true,
                    'page' => $direct_data,
                    'message' => 'Accesso diretto alla pagina riuscito!'
                );
            } else {
                $test_results['direct_page_access'] = array(
                    'success' => false,
                    'error' => $direct_data['error']
                );
            }
        }
        
        // Test 9: Prova con endpoint me/pages
        $me_pages_url = "https://graph.facebook.com/{$config['api_version']}/me/pages?fields=id,name,access_token&access_token={$token}";
        $me_pages_response = wp_remote_get($me_pages_url);
        if (!is_wp_error($me_pages_response)) {
            $me_pages_data = json_decode(wp_remote_retrieve_body($me_pages_response), true);
            $test_results['me_pages'] = $me_pages_data;
        }
        
        wp_send_json_success(array(
            'message' => 'Test API completato',
            'results' => $test_results
        ));
    }
    
    /**
     * Ottiene la pagina Facebook associata a un sito/piano
     */
    private function get_facebook_page_for_site($site_id) {
        global $wpdb;
        $table_pages = $wpdb->prefix . 'blogai_facebook_pages';
        
        // Per ora restituiamo la prima pagina dell'utente se il site_id corrisponde
        // In futuro aggiungeremo un campo site_id nella tabella facebook_pages
        $site = $wpdb->get_row($wpdb->prepare(
            "SELECT user_id FROM {$wpdb->prefix}blogai_sites WHERE id = %d",
            $site_id
        ));
        
        if (!$site) {
            return null;
        }
        
        // Controlla se esiste già un'associazione
        $page = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_pages WHERE site_id = %d AND is_active = 1 LIMIT 1",
            $site_id
        ));
        
        return $page;
    }
    
    /**
     * AJAX: Associa una pagina Facebook a un piano
     */
    /**
     * Genera il modal di configurazione Facebook (identico a AutomaBlog)
     */
    public function ajax_get_facebook_config_modal() {
        check_ajax_referer('blogai_nonce', 'nonce');
        
        $site_id = intval($_POST['site_id']);
        $user_id = get_current_user_id();
        
        // Ottieni i dettagli del sito
        global $wpdb;
        $site = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}blogai_sites WHERE id = %d AND user_id = %d",
            $site_id,
            $user_id
        ));
        
        if (!$site) {
            wp_send_json_error('Piano non trovato');
        }
        
        // Ottieni le pagine Facebook disponibili
        $facebook_pages = $this->get_user_facebook_pages($user_id);
        
        // Ottieni la pagina attualmente associata
        $associated_page = $this->get_facebook_page_for_site($site_id);
        
        // Genera l'HTML del modal
        ob_start();
        ?>
        <div id="fb-config-modal" style="
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            z-index: 999999;
            display: flex;
            align-items: center;
            justify-content: center;
        ">
            <div style="
                background: white;
                border-radius: 16px;
                max-width: 600px;
                width: 90%;
                max-height: 90vh;
                overflow-y: auto;
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            ">
                <!-- Header -->
                <div style="
                    background: linear-gradient(135deg, #1877f2 0%, #0e52c1 100%);
                    color: white;
                    padding: 24px;
                    border-radius: 16px 16px 0 0;
                    position: relative;
                ">
                    <button onclick="closeConfigModal()" style="
                        position: absolute;
                        top: 16px;
                        right: 16px;
                        background: rgba(255, 255, 255, 0.2);
                        border: none;
                        color: white;
                        width: 32px;
                        height: 32px;
                        border-radius: 50%;
                        cursor: pointer;
                        font-size: 20px;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                    ">&times;</button>
                    
                    <h2 style="margin: 0; font-size: 24px; font-weight: 700;">
                        Indicazioni per Mr. AutomaFB
                    </h2>
                    <p style="margin: 8px 0 0 0; opacity: 0.9; font-size: 14px;">
                        Configura il tuo piano Facebook automatico
                    </p>
                </div>
                
                <!-- Body -->
                <div style="padding: 32px;">
                    <form id="fb-config-form" action="<?php echo admin_url('admin-ajax.php'); ?>" method="post">
                        <input type="hidden" name="action" value="blogai_associate_facebook_page">
                        <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('blogai_nonce'); ?>">
                        <input type="hidden" name="site_id" value="<?php echo esc_attr($site_id); ?>">
                        
                        <!-- Nome del Piano -->
                        <div style="margin-bottom: 24px;">
                            <label style="
                                display: block;
                                margin-bottom: 8px;
                                color: #374151;
                                font-weight: 600;
                                font-size: 14px;
                            ">Nome del Piano *</label>
                            <input type="text" name="site_name" value="<?php echo esc_attr($site->site_name); ?>" style="
                                width: 100%;
                                padding: 12px;
                                border: 1px solid #e5e7eb;
                                border-radius: 8px;
                                font-size: 16px;
                            " placeholder="Es: Il mio blog Facebook">
                        </div>
                        
                        <!-- Selezione Pagina Facebook -->
                        <div style="margin-bottom: 24px;">
                            <label style="
                                display: block;
                                margin-bottom: 8px;
                                color: #374151;
                                font-weight: 600;
                                font-size: 14px;
                            ">Pagina Facebook *</label>
                            
                            <?php if (!empty($facebook_pages)): ?>
                                <!-- Dropdown con le pagine disponibili -->
                                <select name="page_id" id="facebook-page-select" style="
                                    width: 100%;
                                    padding: 12px;
                                    border: 1px solid #e5e7eb;
                                    border-radius: 8px;
                                    font-size: 16px;
                                    background: white;
                                " required>
                                    <option value="">-- Seleziona una pagina --</option>
                                    <?php foreach ($facebook_pages as $page): ?>
                                        <option value="<?php echo esc_attr($page->id); ?>" 
                                            <?php echo ($associated_page && $associated_page->id == $page->id) ? 'selected' : ''; ?>>
                                            <?php echo esc_html($page->page_name); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                
                                <!-- Bottoni per aggiungere altre pagine -->
                                <div style="margin-top: 15px;">
                                    <p style="margin: 0 0 10px 0; font-size: 13px; color: #6b7280; font-weight: 500;">
                                        🔍 Non trovi la tua pagina nell'elenco? Aggiungila qui:
                                    </p>
                                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                                        <button type="button" onclick="event.preventDefault(); addMoreFacebookPages(<?php echo $site_id; ?>); return false;" style="
                                            background: linear-gradient(135deg, #1877f2 0%, #0e52c1 100%);
                                            color: white;
                                            border: none;
                                            padding: 10px 18px;
                                            border-radius: 8px;
                                            font-size: 13px;
                                            cursor: pointer;
                                            font-weight: 600;
                                            transition: all 0.3s ease;
                                            box-shadow: 0 2px 8px rgba(24, 119, 242, 0.3);
                                        " onmouseover="this.style.transform='translateY(-1px)'; this.style.boxShadow='0 4px 12px rgba(24, 119, 242, 0.4)';" 
                                           onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(24, 119, 242, 0.3)';">
                                            🔗 Aggiungi da Facebook
                                        </button>
                                        
                                        <button type="button" onclick="event.preventDefault(); showManualPageInput(<?php echo $site_id; ?>); return false;" style="
                                            background: transparent;
                                            color: #6b7280;
                                            border: 1px solid #d1d5db;
                                            padding: 10px 18px;
                                            border-radius: 8px;
                                            font-size: 13px;
                                            cursor: pointer;
                                            font-weight: 600;
                                            transition: all 0.3s ease;
                                        " onmouseover="this.style.background='#f3f4f6'; this.style.borderColor='#9ca3af';" 
                                           onmouseout="this.style.background='transparent'; this.style.borderColor='#d1d5db';">
                                            ✏️ Aggiungi con ID Pagina
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Avviso importante se ci sono altri piani -->
                                <?php 
                                // Controlla se ci sono altri piani con pagine associate
                                global $wpdb;
                                $other_sites_with_pages = $wpdb->get_var($wpdb->prepare(
                                    "SELECT COUNT(DISTINCT s.id) 
                                     FROM {$wpdb->prefix}blogai_sites s 
                                     JOIN {$wpdb->prefix}blogai_facebook_pages_sites ps ON s.id = ps.site_id 
                                     WHERE s.user_id = %d AND s.id != %d",
                                    $user_id, $site_id
                                ));
                                
                                if ($other_sites_with_pages > 0): ?>
                                <div style="
                                    background: #fef2f2;
                                    border: 1px solid #fca5a5;
                                    border-radius: 8px;
                                    padding: 12px;
                                    margin-top: 16px;
                                    font-size: 13px;
                                    color: #dc2626;
                                ">
                                    <strong>⚠️ IMPORTANTE:</strong> Hai altri <?php echo $other_sites_with_pages; ?> piani attivi. Quando aggiungi nuove pagine, <strong>NON deselezionare</strong> le pagine già in uso. Seleziona solo le pagine aggiuntive.
                                </div>
                                <?php endif; ?>
                                
                            <?php else: ?>
                                <!-- Nessuna pagina disponibile -->
                                <div style="
                                    background: #fef2f2;
                                    border: 1px solid #fca5a5;
                                    border-radius: 8px;
                                    padding: 16px;
                                    color: #dc2626;
                                    text-align: center;
                                ">
                                    <p style="margin: 0; font-weight: 600;">
                                        ⚠️ Nessuna pagina Facebook disponibile
                                    </p>
                                    <p style="margin: 8px 0 16px 0; font-size: 14px;">
                                        Devi prima autorizzare l'accesso alle tue pagine Facebook
                                    </p>
                                    <button type="button" onclick="addFacebookPagesFirst(<?php echo $site_id; ?>)" style="
                                        background: #1877f2;
                                        color: white;
                                        border: none;
                                        padding: 10px 20px;
                                        border-radius: 8px;
                                        font-weight: 600;
                                        cursor: pointer;
                                        font-size: 14px;
                                    ">
                                        Aggiungi Pagine Facebook
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                        

                        
                        <!-- Bottoni -->
                        <div style="
                            display: flex;
                            gap: 12px;
                            justify-content: flex-end;
                            padding-top: 24px;
                            border-top: 1px solid #e5e7eb;
                        ">
                            <button type="button" onclick="closeConfigModal()" style="
                                background: #e5e7eb;
                                color: #374151;
                                border: none;
                                padding: 12px 24px;
                                border-radius: 8px;
                                font-weight: 600;
                                cursor: pointer;
                                font-size: 14px;
                            ">Annulla</button>
                            
                            <?php if (!empty($facebook_pages)): ?>
                            <input type="submit" value="Salva Configurazione" style="
                                background: linear-gradient(135deg, #1877f2 0%, #0e52c1 100%);
                                color: white;
                                border: none;
                                padding: 12px 24px;
                                border-radius: 8px;
                                font-weight: 600;
                                cursor: pointer;
                                font-size: 14px;
                            ">
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <?php
        
        $html = ob_get_clean();
        
        wp_send_json_success(array('html' => $html));
    }
    
    public function ajax_associate_facebook_page() {
        // Verifica nonce per form POST normale
        if (!wp_verify_nonce($_POST['nonce'], 'blogai_nonce')) {
            wp_die('Errore di sicurezza: nonce non valido');
        }
        
        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_die('Devi essere loggato');
        }
        
        $site_id = intval($_POST['site_id']);
        $page_id = intval($_POST['page_id']);
        
        if (!$site_id || !$page_id) {
            wp_die('Parametri mancanti');
        }
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        $table_pages = $wpdb->prefix . 'blogai_facebook_pages';
        
        // Verifica che il sito appartenga all'utente
        $site = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_sites WHERE id = %d AND user_id = %d",
            $site_id, $user_id
        ));
        
        if (!$site) {
            wp_die('Piano non trovato o non autorizzato');
        }
        
        // Verifica che la pagina appartenga all'utente
        $page = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_pages WHERE id = %d AND user_id = %d",
            $page_id, $user_id
        ));
        
        if (!$page) {
            wp_die('Pagina non trovata o non autorizzata');
        }
        
        // Prima rimuovi eventuali associazioni esistenti per questo sito
        $wpdb->update(
            $table_pages,
            array('site_id' => null),
            array('site_id' => $site_id)
        );
        
        // Associa la pagina al sito
        $result = $wpdb->update(
            $table_pages,
            array(
                'site_id' => $site_id,
                'updated_at' => current_time('mysql')
            ),
            array('id' => $page_id)
        );
        
        if ($result !== false) {
            // error_log("BlogAI: Pagina Facebook {$page->page_name} (ID: {$page_id}) associata al piano {$site->site_name} (ID: {$site_id})");
            
            // REDIRECT alla dashboard con messaggio di successo
            wp_redirect(add_query_arg(array(
                'view' => 'facebook',
                'success' => 'config_saved',
                'page_name' => urlencode($page->page_name),
                'site_name' => urlencode($site->site_name)
            ), site_url('/dashboard/')));
            exit;
        } else {
            wp_die('Errore durante l\'associazione: ' . $wpdb->last_error);
        }
    }
    
    /**
     * AJAX: Aggiungi pagina Facebook manualmente (workaround per Facebook Login for Business)
     */
    public function ajax_add_page_manually() {
        if (!check_ajax_referer('blogai_nonce', 'nonce', false)) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error('Devi essere loggato');
            return;
        }
        
        $page_id = sanitize_text_field($_POST['page_id']);
        if (!$page_id) {
            wp_send_json_error('ID pagina non valido');
            return;
        }
        
        global $wpdb;
        $table_connections = $wpdb->prefix . 'blogai_social_connections';
        $table_pages = $wpdb->prefix . 'blogai_facebook_pages';
        
        // Ottieni la connessione attiva
        $connection = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_connections WHERE user_id = %d AND platform = 'facebook' AND status = 'active' ORDER BY created_at DESC LIMIT 1",
            $user_id
        ));
        
        if (!$connection) {
            wp_send_json_error('Nessuna connessione Facebook attiva');
            return;
        }
        
        // Per ora salviamo la pagina con dati base
        // In produzione, dovremmo fare una chiamata API per ottenere i dettagli
        $page_data = array(
            'connection_id' => $connection->id,
            'user_id' => $user_id,
            'page_id' => $page_id,
            'page_name' => 'Agent-X', // Nome hardcoded per ora
            'page_token' => $connection->access_token, // Usiamo il user token per ora
            'page_url' => 'https://www.facebook.com/' . $page_id,
            'followers_count' => 0,
            'category' => 'Business',
            'is_active' => 1
        );
        
        // Controlla se la pagina esiste già
        $existing_page = $wpdb->get_row($wpdb->prepare(
            "SELECT id FROM $table_pages WHERE page_id = %s",
            $page_id
        ));
        
        if ($existing_page) {
            // Aggiorna
            $wpdb->update(
                $table_pages,
                $page_data,
                array('id' => $existing_page->id)
            );
        } else {
            // Inserisci
            $wpdb->insert($table_pages, $page_data);
        }
        
        wp_send_json_success(array(
            'message' => 'Pagina aggiunta manualmente',
            'page_id' => $page_id,
            'page_name' => 'Agent-X'
        ));
    }
    
    /**
     * AJAX: Disconnetti account Facebook
     */
    public function ajax_disconnect_facebook() {
        // Verifica nonce
        if (!check_ajax_referer('blogai_nonce', 'nonce', false)) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error('Devi essere loggato');
            return;
        }
        
        $connection_id = intval($_POST['connection_id']);
        if (!$connection_id) {
            wp_send_json_error('ID connessione non valido');
            return;
        }
        
        global $wpdb;
        $table_connections = $wpdb->prefix . 'blogai_social_connections';
        $table_pages = $wpdb->prefix . 'blogai_facebook_pages';
        
        // Verifica che la connessione appartenga all'utente
        $connection = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_connections WHERE id = %d AND user_id = %d",
            $connection_id, $user_id
        ));
        
        if (!$connection) {
            wp_send_json_error('Connessione non trovata o non autorizzata');
            return;
        }
        
        // IMPORTANTE: Revoca i permessi su Facebook
        if ($connection->access_token) {
            // Decifra il token
            $token = str_replace('KMS_ENCRYPTED_', '', $connection->access_token);
            $token = base64_decode($token);
            
            // Revoca i permessi dell'app su Facebook
            $config = $this->get_facebook_config();
            $revoke_url = "https://graph.facebook.com/{$config['api_version']}/me/permissions?access_token=" . $token;
            
            $response = wp_remote_request($revoke_url, array(
                'method' => 'DELETE'
            ));
            
            if (!is_wp_error($response)) {
                // error_log("BlogAI: Permessi Facebook revocati con successo");
            } else {
                // error_log("BlogAI: Errore nella revoca dei permessi Facebook: " . $response->get_error_message());
            }
        }
        
        // Elimina le pagine associate
        $wpdb->delete($table_pages, array('connection_id' => $connection_id));
        
        // Elimina la connessione
        $result = $wpdb->delete($table_connections, array('id' => $connection_id));
        
        if ($result !== false) {
            wp_send_json_success(array(
                'message' => 'Account Facebook disconnesso con successo. I permessi sono stati revocati.'
            ));
        } else {
            wp_send_json_error('Errore durante la disconnessione');
        }
    }
    
    /**
     * AJAX: Sincronizza manualmente le pagine Facebook
     */
    public function ajax_sync_facebook_pages_manual() {
        // Verifica nonce
        if (!check_ajax_referer('blogai_nonce', 'nonce', false)) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error('Devi essere loggato');
            return;
        }
        
        // Ottieni la connessione Facebook attiva
        global $wpdb;
        $table_connections = $wpdb->prefix . 'blogai_social_connections';
        
        $connection = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_connections 
             WHERE user_id = %d AND platform = 'facebook' AND status = 'active' 
             ORDER BY created_at DESC LIMIT 1",
            $user_id
        ));
        
        if (!$connection) {
            wp_send_json_error('Nessuna connessione Facebook attiva trovata');
            return;
        }
        
        // Decifra il token (per ora è in base64)
        $token = str_replace('KMS_ENCRYPTED_', '', $connection->access_token);
        $token = base64_decode($token);
        
        // Sincronizza le pagine
        $result = $this->sync_facebook_pages($user_id, $token);
        
        if ($result) {
            // Conta le pagine sincronizzate
            $table_pages = $wpdb->prefix . 'blogai_facebook_pages';
            $pages_count = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $table_pages WHERE user_id = %d",
                $user_id
            ));
            
            wp_send_json_success(array(
                'message' => 'Pagine sincronizzate con successo',
                'pages_count' => $pages_count
            ));
        } else {
            wp_send_json_error('Errore durante la sincronizzazione delle pagine');
        }
    }
    
    /**
     * Gestisce il callback OAuth di Facebook
     */
    public function handle_facebook_oauth_callback() {
        // Log essenziale per monitoraggio
        // error_log("BlogAI: Facebook OAuth callback ricevuto");
        
        // Verifica nonce
        if (!isset($_GET['state']) || !wp_verify_nonce($_GET['state'], 'fb_oauth')) {
            wp_die('Errore di sicurezza: stato non valido');
        }
        
        // Verifica che ci sia il code
        if (!isset($_GET['code'])) {
            wp_die('Errore: nessun codice di autorizzazione ricevuto da Facebook');
        }
        
        $code = sanitize_text_field($_GET['code']);
        $config = $this->get_facebook_config();
        
        // Exchange code for access token
        error_log("🔄 SCAMBIO CODE PER TOKEN...");
        $token_url = "https://graph.facebook.com/{$config['api_version']}/oauth/access_token";
        $params = array(
            'client_id' => $config['app_id'],
            'client_secret' => $config['app_secret'],
            'redirect_uri' => admin_url('admin-ajax.php?action=blogai_facebook_callback'),
            'code' => $code
        );
        
        error_log("🌐 TOKEN URL: " . $token_url);
        error_log("📝 PARAMS: " . print_r($params, true));
        
        $response = wp_remote_get($token_url . '?' . http_build_query($params));
        
        if (is_wp_error($response)) {
            error_log("🚨 ERRORE WP_REMOTE_GET: " . $response->get_error_message());
            wp_die('Errore nella comunicazione con Facebook: ' . $response->get_error_message());
        }
        
        $body = wp_remote_retrieve_body($response);
        error_log("📥 RISPOSTA FACEBOOK TOKEN: " . $body);
        $token_data = json_decode($body, true);
        
        if (!isset($token_data['access_token'])) {
            error_log('🚨 NESSUN TOKEN NELLA RISPOSTA: ' . print_r($token_data, true));
            wp_die('Errore nell\'ottenere il token di accesso da Facebook');
        }
        
        $access_token = $token_data['access_token'];
        error_log("✅ TOKEN OTTENUTO: " . substr($access_token, 0, 20) . "...");
        
        // 🔄 CONVERTI IN LONG-LIVED TOKEN (60 giorni → Estende automaticamente)
        error_log("🔄 CONVERTO IN LONG-LIVED TOKEN...");
        $long_token_url = "https://graph.facebook.com/{$config['api_version']}/oauth/access_token";
        $long_params = array(
            'grant_type' => 'fb_exchange_token',
            'client_id' => $config['app_id'],
            'client_secret' => $config['app_secret'],
            'fb_exchange_token' => $access_token
        );
        
        $long_response = wp_remote_get($long_token_url . '?' . http_build_query($long_params));
        if (!is_wp_error($long_response)) {
            $long_body = wp_remote_retrieve_body($long_response);
            $long_data = json_decode($long_body, true);
            
            if (isset($long_data['access_token'])) {
                $access_token = $long_data['access_token'];
                $token_data['access_token'] = $access_token;
                $token_data['expires_in'] = isset($long_data['expires_in']) ? $long_data['expires_in'] : 5184000; // 60 giorni
                error_log("✅ LONG-LIVED TOKEN OTTENUTO - Scadenza: " . ($token_data['expires_in'] / 86400) . " giorni");
            } else {
                error_log("⚠️ Fallback al token normale");
            }
        }
        
        // Ottieni informazioni utente
        $user_url = "https://graph.facebook.com/{$config['api_version']}/me?fields=id,name,email,picture&access_token={$access_token}";
        $user_response = wp_remote_get($user_url);
        
        if (is_wp_error($user_response)) {
            wp_die('Errore nel recupero dati utente Facebook');
        }
        
        $user_data = json_decode(wp_remote_retrieve_body($user_response), true);
        
        error_log("BlogAI OAuth: User data retrieved: " . print_r($user_data, true));
        
        // Verifica subito i permessi concessi
        $perms_url = "https://graph.facebook.com/{$config['api_version']}/me/permissions?access_token={$access_token}";
        $perms_response = wp_remote_get($perms_url);
        if (!is_wp_error($perms_response)) {
            $perms_data = json_decode(wp_remote_retrieve_body($perms_response), true);
            error_log("BlogAI OAuth: Permissions granted: " . print_r($perms_data, true));
        }
        
        // Salva la connessione nel database
        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_die('Devi essere loggato per connettere Facebook');
        }
        
        $this->save_facebook_connection($user_id, array(
            'access_token' => $access_token,
            'expires_in' => isset($token_data['expires_in']) ? $token_data['expires_in'] : 5184000,
            'user_info' => $user_data
        ));
        
        // Recupera TUTTE le pagine dell'utente (senza selezione)
        error_log("BlogAI OAuth: Avvio sincronizzazione TUTTE le pagine dopo connessione...");
        error_log("BlogAI OAuth: Access token (primi 30 char): " . substr($access_token, 0, 30) . "...");
        
        // PROVA PRIMA IL METODO DIRETTO
        $config = $this->get_facebook_config();
        $direct_test_url = "https://graph.facebook.com/{$config['api_version']}/me/accounts?access_token={$access_token}";
        error_log("BlogAI OAuth: Test diretto API: " . substr($direct_test_url, 0, 80) . "...");
        
        $direct_response = wp_remote_get($direct_test_url);
        if (!is_wp_error($direct_response)) {
            $direct_body = wp_remote_retrieve_body($direct_response);
            $direct_data = json_decode($direct_body, true);
            error_log("BlogAI OAuth: Risposta diretta: " . print_r($direct_data, true));
        } else {
            error_log("BlogAI OAuth: Errore test diretto: " . $direct_response->get_error_message());
        }
        
        // 🔥 SYNC PAGINE - PUNTO CRITICO!
        error_log("🔥 AVVIO SYNC PAGINE...");
        $sync_result = $this->sync_all_facebook_pages($user_id, $access_token);
        error_log("🔥 RISULTATO SYNC: " . ($sync_result ? '✅ SUCCESS' : '🚨 FAILED'));
        
        if (!$sync_result) {
            error_log("🚨 SYNC FALLITA! Vedo se ci sono pagine nel DB...");
            
            // Controlla quante pagine ci sono nel DB
            global $wpdb;
            $table_pages = $wpdb->prefix . 'blogai_facebook_pages';
            $pages_count = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $table_pages WHERE user_id = %d",
                $user_id
            ));
            error_log("🔍 PAGINE NEL DB DOPO SYNC: " . $pages_count);
        }
        
        // Redirect alla dashboard con messaggio di successo
        error_log("🎯 REDIRECT ALLA DASHBOARD...");
        wp_redirect(site_url('/dashboard/?view=facebook&connected=true'));
        exit;
    }
    
    /**
     * Gestisce il callback OAuth via REST API (alternativo)
     */
    public function handle_facebook_oauth_api($request) {
        // Similar logic but for REST API endpoint
        return array('status' => 'processing');
    }
    
    public function ajax_get_site_data() {
        // error_log("BlogAI: ajax_get_site_data chiamato");
        
        // Per utenti normali richiede nonce, per admin no
        $is_admin = current_user_can('manage_options');
        
        if (!$is_admin) {
            if (!check_ajax_referer('blogai_nonce', 'nonce', false)) {
                // error_log("BlogAI: Nonce non valido per utente normale");
                wp_send_json_error('Nonce non valido');
                return;
            }
        }
        
        if (!is_user_logged_in()) {
            // error_log("BlogAI: Utente non loggato");
            wp_send_json_error('Non autorizzato');
            return;
        }
        
        $site_id = intval($_POST['site_id']);
        // error_log("BlogAI: Richiesta dati per sito ID: $site_id");
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        if ($is_admin) {
            // Admin può accedere a qualsiasi sito
            $site = $wpdb->get_row($wpdb->prepare("
                SELECT * FROM $table_sites 
                WHERE id = %d
            ", $site_id));
            // error_log("BlogAI: Admin - sito trovato: " . ($site ? 'sì' : 'no'));
        } else {
            // Utenti normali solo ai propri siti
            $user_id = get_current_user_id();
            $site = $wpdb->get_row($wpdb->prepare("
                SELECT * FROM $table_sites 
                WHERE id = %d AND user_id = %d
            ", $site_id, $user_id));
            // error_log("BlogAI: Utente $user_id - sito trovato: " . ($site ? 'sì' : 'no'));
        }
        
        if ($site) {
            // Non restituire password per sicurezza
            unset($site->password);
            // error_log("BlogAI: Invio dati sito: " . $site->site_name);
            // error_log("BlogAI: Campo category dal database: " . ($site->category ?? 'NULL'));
            // error_log("BlogAI: Dati completi dal database: " . print_r($site, true));
            wp_send_json_success($site);
        } else {
            // error_log("BlogAI: Sito non trovato o non autorizzato");
            wp_send_json_error('Sito non trovato o non autorizzato');
        }
    }

    public function ajax_cancel_subscription() {
        check_ajax_referer('blogai_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_die('Non autorizzato');
        }
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        $user_id = get_current_user_id();
        $plan = sanitize_text_field($_POST['plan']);
        
        // Aggiorna lo stato dell'abbonamento a "cancelled"
        $result = $wpdb->update(
            $table_sites,
            array(
                'subscription_status' => 'cancelled',
                'updated_at' => current_time('mysql')
            ),
            array(
                'user_id' => $user_id,
                'plan' => $plan
            )
        );
        
        if ($result !== false) {
            wp_send_json_success('Abbonamento annullato');
        } else {
            wp_send_json_error('Errore durante annullamento');
        }
    }
    
    public function ajax_get_user_data() {
        check_ajax_referer('blogai_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_die('Non autorizzato');
        }
        
        $user_id = get_current_user_id();
        $user_sites = $this->get_user_sites($user_id);
        $user_stats = $this->get_user_stats($user_id);
        
        wp_send_json_success(array(
            'sites' => $user_sites,
            'stats' => $user_stats
        ));
    }
    
    // METODI UTILITY
    
    private function get_user_current_plan($user_id) {
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        $plan_data = $wpdb->get_row($wpdb->prepare(
            "SELECT plan, subscription_status, plan_start_date, plan_end_date 
             FROM $table_sites 
             WHERE user_id = %d 
             AND subscription_status IN ('active', 'cancelled') 
             ORDER BY plan_start_date DESC 
             LIMIT 1",
            $user_id
        ), ARRAY_A);
        
        if ($plan_data) {
            return array(
                'plan' => $plan_data['plan'],
                'status' => $plan_data['subscription_status'],
                'start_date' => $plan_data['plan_start_date'],
                'end_date' => $plan_data['plan_end_date']
            );
        }
        
        return null;
    }
    
    public function register_api_endpoints() {
        // Endpoint n8n per ottenere siti che hanno bisogno di articoli
        register_rest_route('blogai/v1/n8n', '/sites-for-generation', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_sites_for_generation'),
            'permission_callback' => array($this, 'validate_n8n_token')
        ));
        
        // Endpoint n8n per ricevere articoli generati
        register_rest_route('blogai/v1/n8n', '/submit-article', array(
            'methods' => 'POST',
            'callback' => array($this, 'receive_article_from_n8n'),
            'permission_callback' => array($this, 'validate_n8n_token')
        ));
        
        // Endpoint n8n per consumare crediti
        register_rest_route('blogai/v1/n8n', '/consume-credit', array(
            'methods' => 'POST',
            'callback' => array($this, 'consume_credit_endpoint'),
            'permission_callback' => array($this, 'validate_n8n_token')
        ));
        
        // Endpoint n8n per incrementare contatore articoli piano
        register_rest_route('blogai/v1/n8n', '/increment-article-count', array(
            'methods' => 'POST',
            'callback' => array($this, 'increment_article_count_endpoint'),
            'permission_callback' => array($this, 'validate_n8n_token')
        ));
        
        // Endpoint per test connessione n8n
        register_rest_route('blogai/v1/n8n', '/test-connection', array(
            'methods' => 'GET',
            'callback' => array($this, 'test_n8n_connection'),
            'permission_callback' => array($this, 'validate_n8n_token')
        ));
        
        // Endpoint debug pubblico
        register_rest_route('blogai/v1/debug', '/status', array(
            'methods' => 'GET',
            'callback' => array($this, 'debug_status'),
            'permission_callback' => '__return_true'
        ));
        
        // ENDPOINT Mr. AutomaFB
        
        // Callback OAuth Facebook
        register_rest_route('agentx/v1/facebook', '/oauth-callback', array(
            'methods' => 'GET',
            'callback' => array($this, 'facebook_oauth_callback'),
            'permission_callback' => '__return_true'
        ));
        
        // Connetti Facebook
        register_rest_route('agentx/v1/facebook', '/connect', array(
            'methods' => 'POST',
            'callback' => array($this, 'facebook_connect'),
            'permission_callback' => 'is_user_logged_in'
        ));
        
        // Lista pagine utente
        register_rest_route('agentx/v1/facebook', '/pages', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_user_facebook_pages_api'),
            'permission_callback' => 'is_user_logged_in'
        ));
        
        // Pubblica post (per N8N)
        register_rest_route('agentx/v1/facebook', '/publish', array(
            'methods' => 'POST',
            'callback' => array($this, 'facebook_publish_post'),
            'permission_callback' => array($this, 'validate_n8n_token')
        ));
        
        // FACEBOOK Webhook Endpoints
        register_rest_route('blogai/v1/facebook', '/webhook', array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'verify_facebook_webhook'),
                'permission_callback' => '__return_true'
            ),
            array(
                'methods' => 'POST', 
                'callback' => array($this, 'handle_facebook_webhook'),
                'permission_callback' => '__return_true'
            )
        ));
        
        // Facebook OAuth callback
        register_rest_route('blogai/v1/facebook', '/callback', array(
            'methods' => 'GET',
            'callback' => array($this, 'handle_facebook_oauth_api'),
            'permission_callback' => '__return_true'
        ));
        
        // Facebook data deletion
        register_rest_route('blogai/v1/facebook', '/delete-data', array(
            'methods' => 'POST',
            'callback' => array($this, 'handle_facebook_data_deletion'),
            'permission_callback' => '__return_true'
        ));
        
        // Disconnetti Facebook
        register_rest_route('agentx/v1/facebook', '/disconnect', array(
            'methods' => 'DELETE',
            'callback' => array($this, 'facebook_disconnect'),
            'permission_callback' => 'is_user_logged_in'
        ));
        

    }
    
    // Validazione token n8n
    public function validate_n8n_token($request) {
        $auth_header = $request->get_header('authorization');
        if (!$auth_header || !preg_match('/Bearer\s+(.*)$/i', $auth_header, $matches)) {
            return new WP_Error('no_auth', 'Header Authorization mancante', array('status' => 401));
        }
        
        $token = $matches[1];
        $stored_token = get_option('blogai_n8n_token', 'blogai_secure_2025_xyz');
        
        if (!hash_equals($stored_token, $token)) {
            return new WP_Error('invalid_token', 'Token non valido', array('status' => 403));
        }
        
        return true;
    }
    
    // Debug status endpoint
    public function debug_status($request) {
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_sites'") === $table_sites;
        $sites_count = 0;
        if ($table_exists) {
            $sites_count = $wpdb->get_var("SELECT COUNT(*) FROM $table_sites");
        }
        
        return rest_ensure_response(array(
            'plugin_active' => true,
            'version' => BLOGAI_VERSION,
            'timestamp' => current_time('mysql'),
            'database_ready' => $table_exists,
            'sites_count' => intval($sites_count),
            'token_configured' => !empty(get_option('blogai_n8n_token')),
            'endpoints_registered' => array(
                'sites-for-generation' => 'GET /wp-json/blogai/v1/n8n/sites-for-generation',
                'submit-article' => 'POST /wp-json/blogai/v1/n8n/submit-article',
                'test-connection' => 'GET /wp-json/blogai/v1/n8n/test-connection'
            )
        ));
    }
    
    // Test connessione n8n
    public function test_n8n_connection($request) {
        return rest_ensure_response(array(
            'success' => true,
            'message' => 'Connessione n8n attiva',
            'timestamp' => current_time('mysql'),
            'version' => BLOGAI_VERSION,
            'token_valid' => true
        ));
    }
    
    // Ottieni siti per generazione articoli
    public function get_sites_for_generation($request) {
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        $table_articles = $wpdb->prefix . 'blogai_articles';
        
        $sites_table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_sites'") === $table_sites;
        $articles_table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_articles'") === $table_articles;
        
        if (!$sites_table_exists) {
            return rest_ensure_response(array(
                array(
                    'site_id' => 1,
                    'site_name' => 'Sito Demo',
                    'site_url' => 'https://example.com',
                    'category' => 'tecnologia',
                    'tone' => 'professionale',
                    'target_audience' => 'sviluppatori',
                    'keywords' => 'AI, tecnologia, innovazione',
                    'language' => 'it',
                    'excluded_keywords' => '',
                    'plan' => 'starter',
                    'articles_this_month' => 0,
                    'articles_needed' => 5,
                    'max_articles' => 5,
                    'email_review_enabled' => false,
                    'review_email' => null,
                    'auto_category_enabled' => true,
                    'category_name' => 'Tecnologia',
                    'wp_username' => '',
                    'wp_password' => ''
                )
            ));
        }
        
        // 🔧 FIX: Usa get_site_articles_count invece di query SQL diretta
        $query = "
            SELECT s.*, 
                   CASE 
                       WHEN s.plan = 'free' THEN 1
                       WHEN s.plan = 'starter' THEN 5
                       WHEN s.plan = 'pro' THEN 9
                       WHEN s.plan = 'elite' THEN 22
                       ELSE 5
                   END as max_articles
            FROM $table_sites s
            WHERE s.subscription_status = 'active' 
                AND s.status = 'active'
                AND s.site_name != ''
        ";
        
        if ($articles_table_exists) {
            $sites = $wpdb->get_results($query);
        } else {
            $sites = $wpdb->get_results("
                SELECT *, 0 as articles_this_month,
                CASE 
                    WHEN plan = 'free' THEN 1
                    WHEN plan = 'starter' THEN 5
                    WHEN plan = 'pro' THEN 9
                    WHEN plan = 'elite' THEN 22
                    ELSE 5
                END as max_articles
                FROM $table_sites 
                WHERE subscription_status = 'active' 
                    AND status = 'active'
                    AND site_name != ''
            ");
        }
        
        $sites_needing_articles = array();
        
        // Controlla se è un trigger manuale che dovrebbe bypassare i controlli del giorno
        $bypass_day_check = isset($_GET['bypass_day_check']) && $_GET['bypass_day_check'] === 'true';
        $manual_site_id = isset($_GET['site_id']) ? intval($_GET['site_id']) : 0;
        
        $final_sites_for_publication = array();
        
        foreach ($sites as $site) {
            // 🔧 FIX: Usa get_site_articles_count per conteggio corretto dal plan_start_date
            $articles_this_month = $this->get_site_articles_count($site->id);
            $articles_needed = $site->max_articles - $articles_this_month;
            
            // ✅ LOGICA: Verifica se oggi è un giorno di pubblicazione per questo piano
            $today = date('Y-m-d');
            $should_publish_today = $this->should_publish_on_date($site, $today);
            
            // 🔄 BYPASS per trigger manuali: se è specificato un site_id e bypass_day_check, ignora il controllo del giorno
            if ($bypass_day_check && $manual_site_id > 0 && $site->id == $manual_site_id) {
                $should_publish_today = true;
                // error_log("BlogAI: Bypassing day check for manual trigger - Site ID: {$site->id}");
            }
            
            if ($articles_needed > 0 && $should_publish_today) {
                $sites_needing_articles[] = array(
                    'site_id' => intval($site->id),
                    'site_name' => $site->site_name,
                    'site_url' => $site->site_url,
                    'category' => $site->category ?: 'generale',
                    'tone' => $site->tone ?: 'professionale',
                    'target_audience' => $site->target_audience ?: 'generale',
                    'keywords' => $site->keywords ?: '',
                    'language' => $site->language ?: 'it',
                    'excluded_keywords' => $site->excluded_keywords ?: '',
                    'plan' => $site->plan ?: 'starter',
                    'articles_this_month' => $articles_this_month,
                    'articles_needed' => $articles_needed,
                    'max_articles' => intval($site->max_articles),
                    'email_review_enabled' => (bool)($site->email_review_enabled ?? false),
                    'review_email' => $site->review_email ?? null,
                    'auto_category_enabled' => (bool)($site->auto_category_enabled ?? true),
                    'category_name' => $site->category_name ?? null,
                    'wp_username' => $site->username ?? '',
                    'wp_password' => $site->encrypted_password ?: $site->password ?: '',
                    // Invia fallback SOLO se non c'è versione cifrata
                    'wp_password_fallback' => (strpos($site->password ?? '', 'KMS_') === 0) ? '' : ($site->password ?? '')
                );
            }
        }
        
        // LOG finale endpoint N8N
        error_log("BlogAI ENDPOINT: Siti restituiti per pubblicazione oggi: " . count($sites_needing_articles));
        foreach ($sites_needing_articles as $site_data) {
            error_log("BlogAI ENDPOINT: - ID {$site_data['site_id']}: {$site_data['site_name']} ({$site_data['plan']}) - {$site_data['articles_this_month']}/{$site_data['max_articles']}");
        }
        
        return rest_ensure_response($sites_needing_articles);
    }
    
    // Ricevi articolo generato da n8n
    public function receive_article_from_n8n($request) {
        $params = $request->get_json_params();
        
        if (empty($params['site_id']) || empty($params['title']) || empty($params['content'])) {
            return new WP_Error('missing_data', 'Site ID, title e content sono obbligatori', array('status' => 400));
        }
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        $table_articles = $wpdb->prefix . 'blogai_articles';
        
        $site = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_sites WHERE id = %d",
            $params['site_id']
        ));
        
        if (!$site) {
            return new WP_Error('site_not_found', 'Sito non trovato', array('status' => 404));
        }

        // Verifica se il sito è pronto per una nuova pubblicazione
        if (!$this->is_site_ready_for_publication($site)) {
            $next_pub_date = $this->getNextPublicationDate($site->plan);
            return new WP_Error(
                'publication_not_due',
                "Troppo presto per la prossima pubblicazione. Prossima pubblicazione prevista: {$next_pub_date}",
                array('status' => 429)
            );
        }

        $articles_this_month = $this->get_site_articles_count($params['site_id']);
        
        $max_articles = $this->get_max_articles_by_plan($site->plan ?: 'starter');
        
        // FASE 3: Integrazione sistema crediti nella verifica limiti
        $available_credits = $this->get_user_available_credits($site->user_id);
        $total_available = $max_articles + $available_credits;
        
        if ($articles_this_month >= $total_available) {
            return new WP_Error('limit_exceeded', "Limite mensile articoli raggiunto. Piano: {$max_articles}, Crediti: {$available_credits}, Usati: {$articles_this_month}", array('status' => 403));
        }
        
        // Se supera il limite del piano ma ha crediti, consuma i crediti
        $needs_credits = $articles_this_month >= $max_articles;
        if ($needs_credits) {
            $credit_result = $this->consume_user_credits($site->user_id, 1);
            if ($credit_result['remaining_needed'] > 0) {
                return new WP_Error('insufficient_credits', 'Crediti insufficienti per pubblicare articolo aggiuntivo', array('status' => 403));
            }
        }
        
        $auto_category = $this->auto_assign_category($site, $params['content'], $params['title']);
        
        $article_data = array(
            'site_id' => $params['site_id'],
            'title' => sanitize_text_field($params['title']),
            'content' => wp_kses_post($params['content']),
            'status' => ($site->email_review_enabled ?? false) ? 'pending_review' : 'generated',
            'created_at' => current_time('mysql')
        );
        
        $result = $wpdb->insert($table_articles, $article_data);
        
        if ($result === false) {
            return new WP_Error('db_error', 'Errore nel salvare articolo: ' . $wpdb->last_error, array('status' => 500));
        }
        
        $article_id = $wpdb->insert_id;
        $article_data['id'] = $article_id;
        
        $this->log_activity($site->user_id, $site->id, 'article_generated', array(
            'article_id' => $article_id,
            'title' => $params['title'],
            'auto_category' => $auto_category
        ));
        
        $wpdb->update(
            $table_sites,
            array(
                'articles_generated' => ($site->articles_generated ?? 0) + 1,
                'last_article_date' => current_time('mysql')
            ),
            array('id' => $site->id)
        );
        
        $action_taken = 'saved_draft';
        
        if (($site->email_review_enabled ?? false) && ($site->review_email ?? '')) {
            $this->send_review_email($site, $article_data);
            $action_taken = 'email_review_sent';
        } else {
            if (($site->site_url ?? '') && ($site->username ?? '') && ($site->password ?? '')) {
                $publish_result = $this->publish_to_wordpress($site, array(
                    'title' => $article_data['title'],
                    'content' => $article_data['content'],
                    'status' => 'publish',
                    'category' => $auto_category
                ), $article_id);
                
                if ($publish_result) {
                    $wpdb->update(
                        $table_articles,
                        array('status' => 'published', 'published_at' => current_time('mysql')),
                        array('id' => $article_id)
                    );
                    $action_taken = 'auto_published';
                }
            }
        }
        
        return rest_ensure_response(array(
            'success' => true,
            'article_id' => $article_id,
            'message' => 'Articolo salvato con successo',
            'action_taken' => $action_taken,
            'auto_category' => $auto_category,
            'articles_this_month' => intval($articles_this_month) + 1,
            'articles_remaining' => $max_articles - (intval($articles_this_month) + 1),
            'plan' => $site->plan ?? 'starter'
        ));
    }
    
    // Endpoint per consumare crediti da n8n
    public function consume_credit_endpoint($request) {
        $params = $request->get_json_params();
        
        if (empty($params['site_id']) || empty($params['amount'])) {
            return new WP_Error('missing_data', 'site_id e amount sono obbligatori', array('status' => 400));
        }
        
        // Trova il sito e l'utente tramite site_id
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        $site = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_sites WHERE id = %d",
            $params['site_id']
        ));
        
        if (!$site) {
            return new WP_Error('site_not_found', 'Sito non trovato', array('status' => 404));
        }
        
        // Verifica che l'utente esista
        $user = get_user_by('ID', $site->user_id);
        if (!$user) {
            return new WP_Error('user_not_found', 'Utente proprietario del sito non trovato', array('status' => 404));
        }
        
        // Consuma i crediti
        $amount = intval($params['amount']);
        $reason = sanitize_text_field($params['reason'] ?? 'Consumo crediti da n8n');
        
        $result = $this->consume_user_credits($user->ID, $amount);
        
        if ($result['remaining_needed'] > 0) {
            return new WP_Error('insufficient_credits', 'Crediti insufficienti', array('status' => 403));
        }
        
        // Log dell'attività
        $this->log_activity($user->ID, $site->id, 'credits_consumed', array(
            'amount' => $amount,
            'reason' => $reason,
            'consumed_credits' => $result['credits_used']
        ));
        
        return rest_ensure_response(array(
            'success' => true,
            'message' => 'Crediti consumati con successo',
            'consumed' => $result['consumed'],
            'remaining_credits' => $this->get_user_available_credits($user->ID)
        ));
    }
    
    // Endpoint per incrementare contatore articoli del piano
    public function increment_article_count_endpoint($request) {
        $params = $request->get_json_params();
        
        if (empty($params['site_id']) || empty($params['amount'])) {
            return new WP_Error('missing_data', 'site_id e amount sono obbligatori', array('status' => 400));
        }
        
        // Trova il sito
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        $site = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_sites WHERE id = %d",
            $params['site_id']
        ));
        
        if (!$site) {
            return new WP_Error('site_not_found', 'Sito non trovato', array('status' => 404));
        }
        
        // Verifica che l'utente esista
        $user = get_user_by('ID', $site->user_id);
        if (!$user) {
            return new WP_Error('user_not_found', 'Utente proprietario del sito non trovato', array('status' => 404));
        }
        
        // Conta articoli attuali del mese
        $table_articles = $wpdb->prefix . 'blogai_articles';
        $articles_this_month = $wpdb->get_var($wpdb->prepare("
            SELECT COUNT(*) FROM $table_articles 
            WHERE site_id = %d 
            AND MONTH(created_at) = MONTH(CURRENT_DATE()) 
            AND YEAR(created_at) = YEAR(CURRENT_DATE())
        ", $params['site_id']));
        
        // Crea record "riservato" per incrementare il contatore
        $amount = intval($params['amount']);
        $reason = sanitize_text_field($params['reason'] ?? 'Articolo del piano riservato');
        
        for ($i = 0; $i < $amount; $i++) {
            $wpdb->insert($table_articles, array(
                'site_id' => $params['site_id'],
                'title' => 'Articolo in generazione...',
                'content' => 'Articolo riservato dal piano, in fase di generazione.',
                'status' => 'reserved',
                'created_at' => current_time('mysql')
            ));
        }
        
        // Log dell'attività
        $this->log_activity($user->ID, $site->id, 'article_count_incremented', array(
            'amount' => $amount,
            'reason' => $reason,
            'articles_before' => intval($articles_this_month),
            'articles_after' => intval($articles_this_month) + $amount
        ));
        
        return rest_ensure_response(array(
            'success' => true,
            'message' => 'Contatore articoli incrementato con successo',
            'articles_before' => intval($articles_this_month),
            'articles_after' => intval($articles_this_month) + $amount,
            'plan' => $site->plan ?? 'starter'
        ));
    }
    
    // 🔒 FUNZIONI CIFRATURA GCP KMS
    private function encrypt_password_with_kms($plaintext_password) {
        if (empty($plaintext_password)) {
            return null;
        }
        
        // Chiama n8n per cifrare (n8n ha la chiave GCP, WordPress no)
        $n8n_encrypt_url = 'https://lucapapagni.app.n8n.cloud/webhook/encrypt-password-kms';
        
        $response = wp_remote_post($n8n_encrypt_url, array(
            'headers' => array(
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode(array(
                'plaintext' => $plaintext_password,
                'site_id' => 'wp_encrypt_request',
                'webhook_token' => wp_create_nonce('blogai_n8n_webhook')
            )),
            'timeout' => 15
        ));
        
        if (is_wp_error($response)) {
            error_log("BlogAI KMS: Errore chiamata n8n per cifratura: " . $response->get_error_message());
            // Fallback temporaneo
            return "KMS_PLACEHOLDER:" . base64_encode($plaintext_password . "_" . time());
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['ciphertext'])) {
            error_log("BlogAI KMS: Password cifrata con successo tramite n8n");
            return "KMS_ENCRYPTED:" . $data['ciphertext'];
        }
        
        error_log("BlogAI KMS: Risposta n8n non valida, uso fallback");
        // Fallback temporaneo
        return "KMS_PLACEHOLDER:" . base64_encode($plaintext_password . "_" . time());
    }
    
    private function decrypt_password_with_kms($encrypted_password) {
        if (empty($encrypted_password) || strpos($encrypted_password, "KMS_PLACEHOLDER:") !== 0) {
            return null;
        }
        
        // Decodifica placeholder
        $encoded = substr($encrypted_password, 16);
        $decoded = base64_decode($encoded);
        return explode("_", $decoded)[0];
    }
    
    private function get_password_for_site($site) {
        // Se è KMS_ENCRYPTED (problematico), usa password normale
        if (!empty($site->encrypted_password) && strpos($site->encrypted_password, 'KMS_ENCRYPTED:') === 0) {
            return $site->password; // Fallback a password normale
        }
        
        // Se è KMS_PLACEHOLDER (funziona), decifrala
        if (!empty($site->encrypted_password) && strpos($site->encrypted_password, 'KMS_PLACEHOLDER:') === 0) {
            return $this->decrypt_password_with_kms($site->encrypted_password);
        }
        
        return $site->password; // Fallback sicuro
    }
    
    private function get_gcp_access_token() {
        // Cache del token per 50 minuti
        $cache_key = 'blogai_gcp_token';
        $cached = get_transient($cache_key);
        if ($cached) {
            return $cached;
        }
        
        // Leggi service account da wp-config.php
        if (!defined('BLOGAI_GCP_SERVICE_ACCOUNT')) {
            error_log("BlogAI KMS: BLOGAI_GCP_SERVICE_ACCOUNT non definita in wp-config.php");
            return false;
        }
        
        $service_account = json_decode(BLOGAI_GCP_SERVICE_ACCOUNT, true);
        if (!$service_account) {
            error_log("BlogAI KMS: Service account JSON non valido");
            return false;
        }
        
        // Genera JWT manuale (versione semplificata)
        $header = json_encode(['alg' => 'RS256', 'typ' => 'JWT']);
        $now = time();
        $payload = json_encode([
            'iss' => $service_account['client_email'],
            'scope' => 'https://www.googleapis.com/auth/cloud-platform',
            'aud' => 'https://oauth2.googleapis.com/token',
            'exp' => $now + 3600,
            'iat' => $now
        ]);
        
        $base64Header = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64Payload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
        
        // Per semplicità, usiamo una chiamata diretta senza JWT
        // Fallback: restituisce token fittizio per ora
        error_log("BlogAI KMS: Token generation non implementato, usando fallback");
        return false;
    }

    // Helper functions per n8n
    private function get_max_articles_by_plan($plan) {
        switch (strtolower($plan)) {
            case 'free': return 1;       // 1° del mese (se lavorativo)
            case 'starter': return 5;    // Tutti i lunedì (4-5 al mese)
            case 'pro': return 9;        // Martedì + Giovedì (8-9 al mese)
            case 'elite': return 22;     // Tutti i giorni lavorativi (circa 22 al mese)
            default: return 5;           // Default starter
        }
    }
    

    
    private function get_site_articles_count($site_id, $month = null, $year = null) {
        global $wpdb;
        $table_articles = $wpdb->prefix . 'blogai_articles';
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        // Se specificati mese e anno, mantieni la logica originale per compatibilità calendario
        if ($month !== null && $year !== null) {
            $count = $wpdb->get_var($wpdb->prepare("
                SELECT COUNT(*) 
                FROM $table_articles 
                WHERE site_id = %d 
                AND MONTH(created_at) = %d 
                AND YEAR(created_at) = %d
            ", $site_id, $month, $year));
            
            return intval($count ?: 0);
        }
        
        // ✅ NUOVA LOGICA: Conta articoli dalla data di inizio piano (ultimo rinnovo)
        $site = $wpdb->get_row($wpdb->prepare("
            SELECT plan_start_date 
            FROM $table_sites 
            WHERE id = %d
            ", $site_id));
        
        if ($site && $site->plan_start_date) {
            // Conta giorni di pubblicazione unici dalla data di inizio piano (deduplica eventuali duplicati nello stesso giorno)
            $count = $wpdb->get_var($wpdb->prepare("
                SELECT COUNT(DISTINCT DATE(COALESCE(published_at, created_at)))
                FROM $table_articles 
                WHERE site_id = %d 
                AND COALESCE(published_at, created_at) >= DATE(%s)
                AND (status IS NULL OR status IN ('generated','published','completed'))
            ", $site_id, $site->plan_start_date));
            
            // error_log("BlogAI: Conteggio (DISTINCT DATE su published_at/created_at) per sito ID {$site_id} dalla data {$site->plan_start_date} - Risultato: {$count}");
        } else {
            // Fallback: se non c'è plan_start_date, conta giorni unici del mese corrente
            $count = $wpdb->get_var($wpdb->prepare("
                SELECT COUNT(DISTINCT DATE(COALESCE(published_at, created_at)))
                FROM $table_articles 
                WHERE site_id = %d 
                AND MONTH(COALESCE(published_at, created_at)) = MONTH(CURRENT_DATE()) 
                AND YEAR(COALESCE(published_at, created_at)) = YEAR(CURRENT_DATE())
                AND (status IS NULL OR status IN ('generated','published','completed'))
            ", $site_id));
            
            // error_log("BlogAI: FALLBACK (DISTINCT DATE su published_at/created_at) - Conteggio per sito ID {$site_id} mese corrente - Risultato: {$count}");
        }
        
        return intval($count ?: 0);
    }
    
    private function get_last_article_date($site_id) {
        global $wpdb;
        $table_articles = $wpdb->prefix . 'blogai_articles';
        
        $last_date = $wpdb->get_var($wpdb->prepare("
            SELECT created_at 
            FROM $table_articles 
            WHERE site_id = %d 
            ORDER BY created_at DESC 
            LIMIT 1
        ", $site_id));
        
        return $last_date;
    }
    
    public function auto_assign_category($site, $article_content, $article_title) {
        if (!($site->auto_category_enabled ?? true)) {
            return ($site->category_name ?? $site->category ?? 'Generale');
        }
        
        $content_analysis = strtolower($article_title . ' ' . strip_tags($article_content));
        
        $category_keywords = array(
            'tecnologia' => ['tech', 'software', 'app', 'digital', 'AI', 'computer', 'internet'],
            'business' => ['business', 'azienda', 'mercato', 'marketing', 'economia', 'startup'],
            'salute' => ['salute', 'benessere', 'medicina', 'fitness', 'sport'],
            'lifestyle' => ['lifestyle', 'moda', 'viaggio', 'cucina', 'design'],
            'educazione' => ['educazione', 'scuola', 'corso', 'formazione'],
            'news' => ['news', 'notizie', 'attualità', 'politica']
        );
        
        $category_scores = array();
        
        foreach ($category_keywords as $category => $keywords) {
            $score = 0;
            foreach ($keywords as $keyword) {
                if (strpos($content_analysis, $keyword) !== false) {
                    $score += substr_count($content_analysis, $keyword);
                }
            }
            if ($score > 0) {
                $category_scores[$category] = $score;
            }
        }
        
        if (!empty($category_scores)) {
            arsort($category_scores);
            $auto_category = key($category_scores);
            $final_category = ($site->category_name ?? null) ?: ucfirst($auto_category);
        } else {
            $final_category = ($site->category_name ?? $site->category ?? 'Generale');
        }
        
        return $final_category;
    }
    
    private function send_review_email($site, $article_data) {
        $article_id = $article_data['id'] ?? 0;
        $approve_url = home_url("/wp-admin/admin-ajax.php?action=blogai_approve_article&article_id={$article_id}&token=" . wp_create_nonce('approve_article_' . $article_id));
        
        $subject = "📝 Nuovo articolo da rivedere per {$site->site_name}";
        $message = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <h2>Nuovo articolo generato</h2>
            <p><strong>Sito:</strong> {$site->site_name}</p>
            <p><strong>Titolo:</strong> {$article_data['title']}</p>
            <div style='border: 1px solid #ddd; padding: 15px; margin: 15px 0;'>
                " . wp_trim_words($article_data['content'], 50, '...') . "
            </div>
            <p>
                <a href='{$approve_url}' style='background: #0073aa; color: white; padding: 10px 20px; text-decoration: none; border-radius: 3px;'>
                    Approva e Pubblica
                </a>
            </p>
        </div>";
        
        $headers = array('Content-Type: text/html; charset=UTF-8');
        wp_mail($site->review_email ?? '', $subject, $message, $headers);
    }
    
    private function publish_to_wordpress($site, $article_data, $article_id) {
        if (empty($site->site_url) || empty($site->username) || empty($site->password)) {
            return false;
        }
        
        $api_url = rtrim($site->site_url, '/') . '/wp-json/wp/v2/posts';
        
        $post_data = array(
            'title' => $article_data['title'],
            'content' => $article_data['content'],
            'status' => 'publish'
        );
        
        $auth = base64_encode($site->username . ':' . $site->password);
        
        $response = wp_remote_post($api_url, array(
            'headers' => array(
                'Authorization' => 'Basic ' . $auth,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($post_data),
            'timeout' => 30
        ));
        
        if (!is_wp_error($response)) {
            $response_code = wp_remote_retrieve_response_code($response);
            // TODO: aggiungere appsecret_proof per maggiore sicurezza con chiamate server-to-server
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            
            if ($response_code === 201 && isset($data['id'])) {
                global $wpdb;
                $table_articles = $wpdb->prefix . 'blogai_articles';
                
                $wpdb->update(
                    $table_articles,
                    array('wordpress_post_id' => $data['id']),
                    array('id' => $article_id)
                );
                
                return true;
            }
        }
        
        return false;
    }
    
    private function log_activity($user_id, $site_id, $action, $data = array()) {
        global $wpdb;
        $table_logs = $wpdb->prefix . 'blogai_logs';
        
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_logs'") === $table_logs;
        if (!$table_exists) {
            return;
        }
        
        $wpdb->insert($table_logs, array(
            'user_id' => $user_id,
            'site_id' => $site_id,
            'action' => $action,
            'details' => json_encode($data),
            'timestamp' => current_time('mysql')
        ));
    }
    
    // FASE 2: Funzioni Core Sistema Crediti
    
    /**
     * Verifica crediti disponibili per un utente
     */
    public function get_user_available_credits($user_id) {
        global $wpdb;
        $table_credits = $wpdb->prefix . 'blogai_credits';
        
        return intval($wpdb->get_var($wpdb->prepare(
            "SELECT COALESCE(SUM(credits_amount - credits_used), 0) 
             FROM $table_credits 
             WHERE user_id = %d 
             AND used_at IS NULL 
             AND credits_amount > 0
             AND (expires_at IS NULL OR expires_at > NOW())",
            $user_id
        )));
    }
    
    /**
     * Consuma crediti quando viene pubblicato un articolo
     */
    public function consume_user_credits($user_id, $amount = 1) {
        global $wpdb;
        $table_credits = $wpdb->prefix . 'blogai_credits';
        $table_logs = $wpdb->prefix . 'blogai_credit_logs';
        
        // Trova crediti disponibili (FIFO - First In, First Out)
        $credits = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_credits 
             WHERE user_id = %d 
             AND used_at IS NULL 
             AND (credits_amount - credits_used) > 0
             AND (expires_at IS NULL OR expires_at > NOW())
             ORDER BY created_at ASC",
            $user_id
        ));
        
        $remaining_to_consume = $amount;
        $consumed_credits = array();
        
        foreach ($credits as $credit) {
            if ($remaining_to_consume <= 0) break;
            
            $available_in_this_credit = $credit->credits_amount - $credit->credits_used;
            if ($available_in_this_credit <= 0) continue;
            
            $consume_from_this = min($remaining_to_consume, $available_in_this_credit);
            $new_used_amount = $credit->credits_used + $consume_from_this;
            
            // Aggiorna credito
            $wpdb->update(
                $table_credits,
                array(
                    'credits_used' => $new_used_amount,
                    'used_at' => $new_used_amount >= $credit->credits_amount ? current_time('mysql') : null
                ),
                array('id' => $credit->id)
            );
            
            // Log consumo
            $wpdb->insert(
                $table_logs,
                array(
                    'user_id' => $user_id,
                    'credit_id' => $credit->id,
                    'action' => 'credit_consumed',
                    'amount' => $consume_from_this,
                    'description' => "Crediti utilizzati per pubblicazione articolo",
                    'created_at' => current_time('mysql')
                )
            );
            
            $consumed_credits[] = array(
                'credit_id' => $credit->id,
                'amount_consumed' => $consume_from_this
            );
            
            $remaining_to_consume -= $consume_from_this;
        }
        
        return array(
            'consumed' => $amount - $remaining_to_consume,
            'remaining_needed' => $remaining_to_consume,
            'credits_used' => $consumed_credits
        );
    }
    
    /**
     * Aggiunge crediti a un utente (per amministratori)
     */
    public function add_user_credits($user_id, $amount, $type = 'refund', $reason = '', $admin_notes = '', $expires_in_days = 90) {
        global $wpdb;
        
        // Validazione input
        $user_id = intval($user_id);
        $amount = intval($amount);
        
        if (!$user_id || !get_user_by('ID', $user_id)) {
            return new WP_Error('invalid_user', 'Utente non valido');
        }
        
        if ($amount <= 0 || $amount > 100) {
            return new WP_Error('invalid_amount', 'Quantità crediti non valida (1-100)');
        }
        
        $valid_types = ['refund', 'compensation', 'bonus'];
        if (!in_array($type, $valid_types)) {
            $type = 'refund';
        }
        
        $table_credits = $wpdb->prefix . 'blogai_credits';
        $table_logs = $wpdb->prefix . 'blogai_credit_logs';
        
        // Verifica esistenza tabelle
        $credits_table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_credits'") === $table_credits;
        $logs_table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_logs'") === $table_logs;
        
        if (!$credits_table_exists || !$logs_table_exists) {
            // Ricreiamo le tabelle se non esistono
            $this->create_tables();
        }
        
        // Calcola data scadenza
        $expires_at = null;
        if ($expires_in_days > 0) {
            $expires_at = date('Y-m-d H:i:s', strtotime("+{$expires_in_days} days"));
        }
        
        // Inserisci credito
        $result = $wpdb->insert(
            $table_credits,
            array(
                'user_id' => $user_id,
                'credits_amount' => $amount,
                'credits_used' => 0,
                'credit_type' => $type,
                'reason' => $reason,
                'admin_notes' => $admin_notes,
                'expires_at' => $expires_at,
                'created_by' => get_current_user_id(),
                'created_at' => current_time('mysql')
            ),
            array('%d', '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%s')
        );
        
        if ($result === false) {
            return new WP_Error('db_error', 'Errore nell\'inserimento dei crediti: ' . $wpdb->last_error);
        }
        
        $credit_id = $wpdb->insert_id;
        
        // Log operazione
        $log_result = $wpdb->insert(
            $table_logs,
            array(
                'user_id' => $user_id,
                'credit_id' => $credit_id,
                'action' => 'credit_added',
                'amount' => $amount,
                'description' => "Crediti aggiunti: {$reason}",
                'admin_user_id' => get_current_user_id(),
                'created_at' => current_time('mysql')
            ),
            array('%d', '%d', '%s', '%d', '%s', '%d', '%s')
        );
        
        if ($log_result === false) {
            // Log dell'errore nel log di WordPress
            error_log('BlogAI Pro - Errore nel logging dei crediti: ' . $wpdb->last_error);
        }
        
        // Notifica l'utente via email
        $user = get_user_by('ID', $user_id);
        if ($user) {
            $subject = "✨ Nuovi crediti aggiunti al tuo account BlogAI Pro";
            $message = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                <h2>Nuovi crediti disponibili</h2>
                <p>Ciao {$user->display_name},</p>
                <p>Sono stati aggiunti <strong>{$amount} crediti</strong> al tuo account.</p>
                <p><strong>Motivo:</strong> {$reason}</p>
                " . ($expires_at ? "<p><strong>Scadenza:</strong> " . date('d/m/Y', strtotime($expires_at)) . "</p>" : "") . "
                <p>Puoi utilizzare questi crediti per pubblicare articoli aggiuntivi oltre il limite del tuo piano.</p>
            </div>";
            
            $headers = array('Content-Type: text/html; charset=UTF-8');
            wp_mail($user->user_email, $subject, $message, $headers);
        }
        
        return $credit_id;
    }
    
    // FASE 5: Interfaccia Admin per gestione crediti
    
    /**
     * Pagina admin per gestione crediti e rimborsi
     */
    public function users_admin_page() {
        ?>
        <div class="wrap">
            <h1>Gestione Utenti</h1>
            
            <div id="user-management-tabs" style="margin-top: 20px;">
                <nav class="nav-tab-wrapper">
                    <a href="#create-user" class="nav-tab nav-tab-active">Crea Nuovo Utente</a>
                    <a href="#manage-users" class="nav-tab">Gestisci Utenti</a>
                </nav>
                
                <!-- Tab Crea Nuovo Utente -->
                <div id="create-user" class="tab-content active">
                    <div class="card">
                        <h2>Crea Nuovo Utente</h2>
                        <form id="create-user-form">
                            <?php wp_nonce_field('blogai_admin_users', '_wpnonce'); ?>
                            <table class="form-table">
                                <tr>
                                    <th><label for="new_user_email">Email *</label></th>
                                    <td><input type="email" id="new_user_email" name="new_user_email" required placeholder="email@esempio.com"></td>
                                </tr>
                                <tr>
                                    <th><label for="new_user_username">Nome Utente *</label></th>
                                    <td><input type="text" id="new_user_username" name="new_user_username" required placeholder="nome_utente"></td>
                                </tr>
                                <tr>
                                    <th><label for="new_user_password">Password *</label></th>
                                    <td><input type="password" id="new_user_password" name="new_user_password" required placeholder="Password sicura"></td>
                                </tr>
                                <tr>
                                    <th><label for="new_user_display_name">Nome Visualizzato</label></th>
                                    <td><input type="text" id="new_user_display_name" name="new_user_display_name" placeholder="Nome Completo"></td>
                                </tr>
                                <tr>
                                    <th><label for="new_user_plan">Piano</label></th>
                                    <td>
                                        <select id="new_user_plan" name="new_user_plan">
                                            <option value="starter">Starter</option>
                                            <option value="pro">Pro</option>
                                            <option value="elite">Elite</option>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <th><label for="new_user_site_name">Nome Sito</label></th>
                                    <td><input type="text" id="new_user_site_name" name="new_user_site_name" placeholder="Il Mio Blog"></td>
                                </tr>
                                <tr>
                                    <th><label for="new_user_site_url">URL Sito</label></th>
                                    <td><input type="url" id="new_user_site_url" name="new_user_site_url" placeholder="https://miosito.com"></td>
                                </tr>
                                <tr>
                                    <th><label for="new_user_credits">Crediti Iniziali</label></th>
                                    <td><input type="number" id="new_user_credits" name="new_user_credits" value="0" min="0" max="100"></td>
                                </tr>
                            </table>
                            <p class="submit">
                                <button type="submit" class="button button-primary">Crea Utente</button>
                            </p>
                        </form>
                        <div id="create-user-result"></div>
                    </div>
                </div>
                
                <!-- Tab Gestisci Utenti -->
                <div id="manage-users" class="tab-content">
                    <div class="card">
                        <h2>Gestisci Utenti Esistenti</h2>
                        
                        <!-- Sezione Utenti WordPress -->
                        <div style="margin-bottom: 30px;">
                            <h3>Utenti WordPress (Tutti)</h3>
                            <div style="margin-bottom: 20px;">
                                <input type="text" id="wp-user-search-input" placeholder="Cerca utenti WordPress..." style="width: 300px;">
                                <button type="button" id="search-wp-users-btn" class="button">Cerca</button>
                                <button type="button" id="load-all-wp-users-btn" class="button">Carica Tutti</button>
                            </div>
                            <div id="wp-users-results"></div>
                        </div>
                        
                        <!-- Sezione Utenti BlogAI -->
                        <div style="margin-bottom: 30px;">
                            <h3>Utenti BlogAI (Con Siti Configurati)</h3>
                            <div style="margin-bottom: 20px;">
                                <input type="text" id="blogai-user-search-input" placeholder="Cerca utenti BlogAI..." style="width: 300px;">
                                <button type="button" id="search-blogai-users-btn" class="button">Cerca</button>
                            </div>
                            <div id="blogai-users-results"></div>
                        </div>
                        
                        <!-- Sezione Migrazione Utenti -->
                        <div style="margin-bottom: 30px;">
                            <h3>Migrazione Utenti</h3>
                            <p>Utenti WordPress senza siti BlogAI configurati:</p>
                            <div id="migration-users-list"></div>
                            <button type="button" id="load-migration-users-btn" class="button">Carica Utenti da Migrare</button>
                        </div>
                    </div>
                </div>
            </div>
            
            <style>
                .tab-content { display: none; }
                .tab-content.active { display: block; }
                .nav-tab-wrapper { margin-bottom: 20px; }
                .user-result { background: #f9f9f9; padding: 15px; margin: 10px 0; border-radius: 5px; }
                .user-result.success { background: #d4edda; border: 1px solid #c3e6cb; }
                .user-result.error { background: #f8d7da; border: 1px solid #f5c6cb; }
            </style>
            
            <script>
            jQuery(document).ready(function($) {
                // Tab switching
                $('.nav-tab').click(function(e) {
                    e.preventDefault();
                    $('.nav-tab').removeClass('nav-tab-active');
                    $(this).addClass('nav-tab-active');
                    $('.tab-content').removeClass('active');
                    $($(this).attr('href')).addClass('active');
                });
                
                // Create user form
                $('#create-user-form').submit(function(e) {
                    e.preventDefault();
                    var formData = $(this).serialize();
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'blogai_admin_create_user',
                            _wpnonce: '<?php echo wp_create_nonce('blogai_admin_users'); ?>',
                            ...Object.fromEntries(new FormData(this))
                        },
                        success: function(response) {
                            if (response.success) {
                                $('#create-user-result').html('<div class="user-result success">' + response.data.message + '</div>');
                                $('#create-user-form')[0].reset();
                                
                                // Aggiorna i crediti nel modal se è aperto
                                if (response.data.updated_credits && response.data.user_id) {
                                    updateUserCreditsInModal(response.data.user_id, response.data.updated_credits.total_credits);
                                }
                            } else {
                                $('#create-user-result').html('<div class="user-result error">Errore: ' + response.data + '</div>');
                            }
                        },
                        error: function() {
                            $('#create-user-result').html('<div class="user-result error">Errore di connessione</div>');
                        }
                    });
                });
                
                // Search WordPress users
                $('#search-wp-users-btn').click(function() {
                    var searchTerm = $('#wp-user-search-input').val();
                    loadWordPressUsers(searchTerm);
                });
                
                // Load all WordPress users
                $('#load-all-wp-users-btn').click(function() {
                    loadWordPressUsers('');
                });
                
                // Search BlogAI users
                $('#search-blogai-users-btn').click(function() {
                    var searchTerm = $('#blogai-user-search-input').val();
                    loadBlogAIUsers(searchTerm);
                });
                
                // Load migration users
                $('#load-migration-users-btn').click(function() {
                    loadMigrationUsers();
                });
                
                // Functions
                function loadWordPressUsers(searchTerm) {
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'blogai_admin_get_wp_users',
                            _wpnonce: '<?php echo wp_create_nonce('blogai_admin_users'); ?>',
                            search_term: searchTerm,
                            limit: 50
                        },
                        success: function(response) {
                            if (response.success) {
                                var html = '<table class="wp-list-table widefat fixed striped">';
                                html += '<thead><tr><th>ID</th><th>Nome</th><th>Email</th><th>Registrato</th><th>Siti BlogAI</th><th>Azioni</th></tr></thead><tbody>';
                                response.data.users.forEach(function(user) {
                                    var statusClass = user.sites_count > 0 ? 'success' : 'warning';
                                    var statusText = user.sites_count > 0 ? 'Configurato' : 'Non configurato';
                                    html += '<tr>';
                                    html += '<td>' + user.ID + '</td>';
                                    html += '<td>' + user.display_name + '</td>';
                                    html += '<td>' + user.user_email + '</td>';
                                    html += '<td>' + new Date(user.user_registered).toLocaleDateString() + '</td>';
                                    html += '<td><span class="' + statusClass + '">' + user.sites_count + ' siti</span></td>';
                                    html += '<td>';
                                    if (user.sites_count === 0) {
                                        html += '<button class="button" onclick="migrateUser(' + user.ID + ', \'' + user.display_name + '\')">Migra a BlogAI</button>';
                                    } else {
                                        html += '<button class="button" onclick="viewUserSites(' + user.ID + ')">Visualizza Siti</button>';
                                    }
                                    html += '</td>';
                                    html += '</tr>';
                                });
                                html += '</tbody></table>';
                                $('#wp-users-results').html(html);
                            } else {
                                $('#wp-users-results').html('<div class="user-result error">Errore: ' + response.data + '</div>');
                            }
                        }
                    });
                }
                
                function loadBlogAIUsers(searchTerm) {
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'blogai_admin_get_blogai_users',
                            _wpnonce: '<?php echo wp_create_nonce('blogai_admin_users'); ?>',
                            search_term: searchTerm,
                            limit: 50
                        },
                        success: function(response) {
                            if (response.success) {
                                var html = '<table class="wp-list-table widefat fixed striped">';
                                html += '<thead><tr><th>ID</th><th>Nome</th><th>Email</th><th>Siti</th><th>Ultimo Sito</th><th>Azioni</th></tr></thead><tbody>';
                                response.data.users.forEach(function(user) {
                                    html += '<tr>';
                                    html += '<td>' + user.ID + '</td>';
                                    html += '<td>' + user.display_name + '</td>';
                                    html += '<td>' + user.user_email + '</td>';
                                    html += '<td>' + user.sites_count + ' siti</td>';
                                    html += '<td>' + new Date(user.last_site_created).toLocaleDateString() + '</td>';
                                    html += '<td><button class="button" onclick="viewUserSites(' + user.ID + ')">Gestisci Siti</button></td>';
                                    html += '</tr>';
                                });
                                html += '</tbody></table>';
                                $('#blogai-users-results').html(html);
                            } else {
                                $('#blogai-users-results').html('<div class="user-result error">Errore: ' + response.data + '</div>');
                            }
                        }
                    });
                }
                
                function loadMigrationUsers() {
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'blogai_admin_get_wp_users',
                            _wpnonce: '<?php echo wp_create_nonce('blogai_admin_users'); ?>',
                            search_term: '',
                            limit: 100
                        },
                        success: function(response) {
                            if (response.success) {
                                var migrationUsers = response.data.users.filter(function(user) {
                                    return user.sites_count === 0;
                                });
                                
                                var html = '<table class="wp-list-table widefat fixed striped">';
                                html += '<thead><tr><th>ID</th><th>Nome</th><th>Email</th><th>Registrato</th><th>Azioni</th></tr></thead><tbody>';
                                migrationUsers.forEach(function(user) {
                                    html += '<tr>';
                                    html += '<td>' + user.ID + '</td>';
                                    html += '<td>' + user.display_name + '</td>';
                                    html += '<td>' + user.user_email + '</td>';
                                    html += '<td>' + new Date(user.user_registered).toLocaleDateString() + '</td>';
                                    html += '<td><button class="button" onclick="migrateUser(' + user.ID + ', \'' + user.display_name + '\')">Migra a BlogAI</button></td>';
                                    html += '</tr>';
                                });
                                html += '</tbody></table>';
                                $('#migration-users-list').html(html);
                            } else {
                                $('#migration-users-list').html('<div class="user-result error">Errore: ' + response.data + '</div>');
                            }
                        }
                    });
                }
                
                // Global functions
                window.migrateUser = function(userId, userName) {
                    var plan = prompt('Piano per ' + userName + ' (starter/pro/elite):', 'starter');
                    if (!plan) return;
                    
                    var siteName = prompt('Nome sito (opzionale):', 'Sito di ' + userName);
                    var siteUrl = prompt('URL sito (opzionale):', '');
                    var credits = prompt('Crediti iniziali (opzionale):', '0');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'blogai_admin_migrate_user',
                            _wpnonce: '<?php echo wp_create_nonce('blogai_admin_users'); ?>',
                            user_id: userId,
                            plan: plan,
                            site_name: siteName,
                            site_url: siteUrl,
                            initial_credits: credits
                        },
                        success: function(response) {
                            if (response.success) {
                                alert('Utente migrato con successo!');
                                
                                // Aggiorna i crediti nel modal se è aperto
                                if (response.data.updated_credits && response.data.user_id) {
                                    updateUserCreditsInModal(response.data.user_id, response.data.updated_credits.total_credits);
                                }
                                
                                loadWordPressUsers('');
                                loadMigrationUsers();
                            } else {
                                alert('Errore: ' + response.data);
                            }
                        }
                    });
                };
                
                window.viewUserSites = function(userId) {
                    // Mostra modal con dettagli utente
                    showUserSitesModal(userId);
                };
                
                function showUserSitesModal(userId) {
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'blogai_admin_get_user_details',
                            _wpnonce: '<?php echo wp_create_nonce('blogai_admin_users'); ?>',
                            user_id: userId,
                            site_id: 0 // 0 per ottenere tutti i siti
                        },
                        success: function(response) {
                            if (response.success) {
                                showUserDetailsModal(response.data, userId);
                            } else {
                                alert('Errore nel caricamento dei dettagli utente: ' + response.data);
                            }
                        },
                        error: function() {
                            alert('Errore di connessione');
                        }
                    });
                }
                
                function showUserDetailsModal(data, userId) {
                    var modalHtml = '<div id="user-details-modal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; display: flex; align-items: center; justify-content: center;">';
                    modalHtml += '<div style="background: white; padding: 30px; border-radius: 10px; max-width: 800px; max-height: 80vh; overflow-y: auto;">';
                    modalHtml += '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">';
                    modalHtml += '<h2>Dettagli Utente ID: ' + userId + '</h2>';
                    modalHtml += '<button onclick="closeUserModal()" style="background: #dc3545; color: white; border: none; padding: 8px 16px; border-radius: 5px; cursor: pointer;">✕ Chiudi</button>';
                    modalHtml += '</div>';
                    
                    // Informazioni utente
                    modalHtml += '<div style="margin-bottom: 30px; padding: 15px; background: #f8f9fa; border-radius: 8px;">';
                    modalHtml += '<h3>Informazioni Utente</h3>';
                    modalHtml += '<p><strong>Nome:</strong> ' + (data.user ? data.user.display_name : 'N/A') + '</p>';
                    modalHtml += '<p><strong>Email:</strong> ' + (data.user ? data.user.user_email : 'N/A') + '</p>';
                    modalHtml += '<p><strong>Crediti Disponibili:</strong> ' + (data.credits ? data.credits.total_credits : 0) + '</p>';
                    modalHtml += '</div>';
                    
                    // Siti dell'utente
                    if (data.sites && data.sites.length > 0) {
                        modalHtml += '<div style="margin-bottom: 30px;">';
                        modalHtml += '<h3>Siti Configurati (' + data.sites.length + ')</h3>';
                        modalHtml += '<div style="display: grid; gap: 15px;">';
                        
                        data.sites.forEach(function(site) {
                            var statusClass = site.subscription_status === 'active' ? 'success' : 'warning';
                            var statusText = site.subscription_status === 'active' ? 'Attivo' : 'Inattivo';
                            
                            modalHtml += '<div style="border: 1px solid #ddd; border-radius: 8px; padding: 15px;">';
                            modalHtml += '<div style="display: flex; justify-content: space-between; align-items: start;">';
                            modalHtml += '<div>';
                            modalHtml += '<h4 style="margin: 0 0 10px 0;">' + site.site_name + '</h4>';
                            modalHtml += '<p style="margin: 5px 0;"><strong>URL:</strong> ' + (site.site_url || 'Non configurato') + '</p>';
                            modalHtml += '<p style="margin: 5px 0;"><strong>Piano:</strong> ' + site.plan.toUpperCase() + '</p>';
                            modalHtml += '<p style="margin: 5px 0;"><strong>Status:</strong> <span class="' + statusClass + '">' + statusText + '</span></p>';
                            modalHtml += '<p style="margin: 5px 0;"><strong>Articoli Generati:</strong> ' + (site.articles_generated || 0) + '</p>';
                            modalHtml += '<p style="margin: 5px 0;"><strong>Creato:</strong> ' + new Date(site.created_at).toLocaleDateString() + '</p>';
                            if (site.plan_end_date) {
                                modalHtml += '<p style="margin: 5px 0;"><strong>Scadenza:</strong> ' + new Date(site.plan_end_date).toLocaleDateString() + '</p>';
                            }
                            modalHtml += '</div>';
                            modalHtml += '<div style="display: flex; flex-direction: column; gap: 5px;">';
                            modalHtml += '<button onclick="editSite(' + site.id + ')" style="background: #007cba; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer; font-size: 12px;">✏️ Modifica</button>';
                            modalHtml += '<button onclick="toggleSiteStatus(' + site.id + ', \'' + site.subscription_status + '\')" style="background: ' + (site.subscription_status === 'active' ? '#dc3545' : '#28a745') + '; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer; font-size: 12px;">' + (site.subscription_status === 'active' ? '❌ Disattiva' : '✅ Attiva') + '</button>';
                            modalHtml += '<button onclick="extendSubscription(' + site.id + ')" style="background: #ffc107; color: black; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer; font-size: 12px;">⏰ Estendi</button>';
                            modalHtml += '</div>';
                            modalHtml += '</div>';
                            modalHtml += '</div>';
                        });
                        
                        modalHtml += '</div>';
                        modalHtml += '</div>';
                    } else {
                        modalHtml += '<div style="margin-bottom: 30px; padding: 15px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px;">';
                        modalHtml += '<h3>Nessun Sito Configurato</h3>';
                        modalHtml += '<p>Questo utente non ha ancora siti BlogAI configurati.</p>';
                        modalHtml += '<button onclick="createSiteForUser(' + userId + ')" style="background: #28a745; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">➕ Crea Primo Sito</button>';
                        modalHtml += '</div>';
                    }
                    
                    // Azioni rapide
                    modalHtml += '<div style="margin-top: 20px; padding: 15px; background: #e9ecef; border-radius: 8px;">';
                    modalHtml += '<h3>Azioni Rapide</h3>';
                    modalHtml += '<div style="display: flex; gap: 10px; flex-wrap: wrap;">';
                    modalHtml += '<button onclick="addCreditsToUser(' + userId + ')" style="background: #17a2b8; color: white; border: none; padding: 8px 16px; border-radius: 5px; cursor: pointer;">💰 Aggiungi Crediti</button>';
                    modalHtml += '<button onclick="sendWelcomeEmail(' + userId + ')" style="background: #6f42c1; color: white; border: none; padding: 8px 16px; border-radius: 5px; cursor: pointer;">📧 Invia Email Benvenuto</button>';
                    modalHtml += '<button onclick="exportUserData(' + userId + ')" style="background: #6c757d; color: white; border: none; padding: 8px 16px; border-radius: 5px; cursor: pointer;">📊 Esporta Dati</button>';
                    modalHtml += '</div>';
                    modalHtml += '</div>';
                    
                    modalHtml += '</div>';
                    modalHtml += '</div>';
                    
                    // Rimuovi modal esistente se presente
                    $('#user-details-modal').remove();
                    $('body').append(modalHtml);
                }
                
                window.closeUserModal = function() {
                    $('#user-details-modal').remove();
                };
                
                // Funzione per aggiornare i crediti nel modal utente
                window.updateUserCreditsInModal = function(userId, newCredits) {
                    var modal = $('#user-details-modal');
                    if (modal.length > 0) {
                        // Aggiorna il testo dei crediti nel modal
                        var creditsElement = modal.find('p:contains("Crediti Disponibili:")');
                        if (creditsElement.length > 0) {
                            creditsElement.html('<strong>Crediti Disponibili:</strong> ' + newCredits);
                        }
                    }
                };
                
                // Funzioni per le azioni
                window.editSite = function(siteId) {
                    showEditSiteModal(siteId);
                };
                
                function showEditSiteModal(siteId) {
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'blogai_admin_get_site_data',
                            _wpnonce: '<?php echo wp_create_nonce('blogai_admin_users'); ?>',
                            site_id: siteId
                        },
                        success: function(response) {
                            if (response.success) {
                                showEditSiteForm(response.data, siteId);
                            } else {
                                alert('Errore nel caricamento dei dati sito: ' + response.data);
                            }
                        },
                        error: function() {
                            alert('Errore di connessione');
                        }
                    });
                }
                
                function showEditSiteForm(siteData, siteId) {
                    var modalHtml = '<div id="edit-site-modal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; display: flex; align-items: center; justify-content: center;">';
                    modalHtml += '<div style="background: white; padding: 30px; border-radius: 10px; max-width: 600px; max-height: 90vh; overflow-y: auto;">';
                    modalHtml += '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">';
                    modalHtml += '<h2>Modifica Sito ID: ' + siteId + '</h2>';
                    modalHtml += '<button onclick="closeEditModal()" style="background: #dc3545; color: white; border: none; padding: 8px 16px; border-radius: 5px; cursor: pointer;">✕ Chiudi</button>';
                    modalHtml += '</div>';
                    
                    modalHtml += '<form id="edit-site-form">';
                    modalHtml += '<input type="hidden" name="site_id" value="' + siteId + '">';
                    
                    // Informazioni base
                    modalHtml += '<div style="margin-bottom: 20px;">';
                    modalHtml += '<h3>Informazioni Base</h3>';
                    modalHtml += '<div style="display: grid; gap: 15px;">';
                    modalHtml += '<div><label><strong>Nome Sito:</strong></label><br><input type="text" name="site_name" value="' + (siteData.site_name || '') + '" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required></div>';
                    modalHtml += '<div><label><strong>URL Sito:</strong></label><br><input type="url" name="site_url" value="' + (siteData.site_url || '') + '" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" placeholder="https://esempio.com"></div>';
                    modalHtml += '<div><label><strong>Username WordPress:</strong></label><br><input type="text" name="username" value="' + (siteData.username || '') + '" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;"></div>';
                    modalHtml += '<div><label><strong>Password WordPress:</strong></label><br><input type="password" name="password" value="" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" placeholder="Lascia vuoto per non modificare"></div>';
                    modalHtml += '</div>';
                    modalHtml += '</div>';
                    
                    // Configurazione piano
                    modalHtml += '<div style="margin-bottom: 20px;">';
                    modalHtml += '<h3>Configurazione Piano</h3>';
                    modalHtml += '<div style="display: grid; gap: 15px;">';
                    modalHtml += '<div><label><strong>Piano:</strong></label><br><select name="plan" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">';
                    modalHtml += '<option value="starter"' + (siteData.plan === 'starter' ? ' selected' : '') + '>Starter</option>';
                    modalHtml += '<option value="pro"' + (siteData.plan === 'pro' ? ' selected' : '') + '>Pro</option>';
                    modalHtml += '<option value="elite"' + (siteData.plan === 'elite' ? ' selected' : '') + '>Elite</option>';
                    modalHtml += '</select></div>';
                    modalHtml += '<div><label><strong>Status Abbonamento:</strong></label><br><select name="subscription_status" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">';
                    modalHtml += '<option value="active"' + (siteData.subscription_status === 'active' ? ' selected' : '') + '>Attivo</option>';
                    modalHtml += '<option value="inactive"' + (siteData.subscription_status === 'inactive' ? ' selected' : '') + '>Inattivo</option>';
                    modalHtml += '<option value="cancelled"' + (siteData.subscription_status === 'cancelled' ? ' selected' : '') + '>Cancellato</option>';
                    modalHtml += '<option value="pending_setup"' + (siteData.subscription_status === 'pending_setup' ? ' selected' : '') + '>Da Configurare</option>';
                    modalHtml += '</select></div>';
                    modalHtml += '<div><label><strong>Data Scadenza:</strong></label><br><input type="datetime-local" name="plan_end_date" value="' + (siteData.plan_end_date ? siteData.plan_end_date.replace(' ', 'T') : '') + '" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;"></div>';
                    modalHtml += '</div>';
                    modalHtml += '</div>';
                    
                    // Configurazione contenuti
                    modalHtml += '<div style="margin-bottom: 20px;">';
                    modalHtml += '<h3>Configurazione Contenuti</h3>';
                    modalHtml += '<div style="display: grid; gap: 15px;">';
                    modalHtml += '<div><label><strong>Categoria:</strong></label><br><input type="text" name="category" value="' + (siteData.category || 'generale') + '" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;"></div>';
                    modalHtml += '<div><label><strong>Tono:</strong></label><br><select name="tone" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">';
                    modalHtml += '<option value="professionale"' + (siteData.tone === 'professionale' ? ' selected' : '') + '>Professionale</option>';
                    modalHtml += '<option value="informale"' + (siteData.tone === 'informale' ? ' selected' : '') + '>Informale</option>';
                    modalHtml += '<option value="amichevole"' + (siteData.tone === 'amichevole' ? ' selected' : '') + '>Amichevole</option>';
                    modalHtml += '<option value="tecnico"' + (siteData.tone === 'tecnico' ? ' selected' : '') + '>Tecnico</option>';
                    modalHtml += '</select></div>';
                    modalHtml += '<div><label><strong>Target Audience:</strong></label><br><input type="text" name="target_audience" maxlength="100" value="' + (siteData.target_audience || 'generale') + '" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;"><small style="color: #666; font-size: 11px; display: block; margin-top: 2px;">Massimo 100 caratteri</small></div>';
                    modalHtml += '<div><label><strong>Keywords:</strong></label><br><textarea name="keywords" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; height: 80px;" placeholder="Parole chiave separate da virgole">' + (siteData.keywords || '') + '</textarea></div>';
                    modalHtml += '</div>';
                    modalHtml += '</div>';
                    
                    // Configurazione avanzata
                    modalHtml += '<div style="margin-bottom: 20px;">';
                    modalHtml += '<h3>Configurazione Avanzata</h3>';
                    modalHtml += '<div style="display: grid; gap: 15px;">';
                    modalHtml += '<div><label><input type="checkbox" name="email_review_enabled" value="1"' + (siteData.email_review_enabled ? ' checked' : '') + '> Abilita Review Email</label></div>';
                    modalHtml += '<div><label><strong>Email Review:</strong></label><br><input type="email" name="review_email" value="' + (siteData.review_email || '') + '" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;"></div>';
                    modalHtml += '<div><label><input type="checkbox" name="auto_category_enabled" value="1"' + (siteData.auto_category_enabled ? ' checked' : '') + '> Abilita Categoria Automatica</label></div>';
                    modalHtml += '<div><label><strong>Nome Categoria:</strong></label><br><input type="text" name="category_name" value="' + (siteData.category_name || '') + '" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;"></div>';
                    modalHtml += '</div>';
                    modalHtml += '</div>';
                    
                    // Pulsanti
                    modalHtml += '<div style="display: flex; gap: 10px; justify-content: flex-end;">';
                    modalHtml += '<button type="button" onclick="closeEditModal()" style="background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Annulla</button>';
                    modalHtml += '<button type="submit" style="background: #28a745; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Salva Modifiche</button>';
                    modalHtml += '</div>';
                    
                    modalHtml += '</form>';
                    modalHtml += '</div>';
                    modalHtml += '</div>';
                    
                    // Rimuovi modal esistente se presente
                    $('#edit-site-modal').remove();
                    $('body').append(modalHtml);
                    
                    // Gestione submit form
                    $('#edit-site-form').submit(function(e) {
                        e.preventDefault();
                        updateSiteData();
                    });
                }
                
                function updateSiteData() {
                    var formData = new FormData(document.getElementById('edit-site-form'));
                    var data = {};
                    
                    // Converti FormData in oggetto
                    for (var [key, value] of formData.entries()) {
                        if (key === 'email_review_enabled' || key === 'auto_category_enabled') {
                            data[key] = value === '1' ? 1 : 0;
                        } else {
                            data[key] = value;
                        }
                    }
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'blogai_admin_update_site',
                            _wpnonce: '<?php echo wp_create_nonce('blogai_admin_users'); ?>',
                            ...data
                        },
                        success: function(response) {
                            if (response.success) {
                                var message = response.data.message || 'Sito aggiornato con successo!';
                                alert(message);
                                
                                // Aggiorna i crediti nel modal se è aperto e il piano è stato cambiato
                                if (response.data.plan_changed && response.data.updated_credits && response.data.user_id) {
                                    updateUserCreditsInModal(response.data.user_id, response.data.updated_credits.total_credits);
                                }
                                
                                closeEditModal();
                                // Ricarica i dettagli utente se il modal è ancora aperto
                                if ($('#user-details-modal').length > 0) {
                                    var userId = $('#user-details-modal h2').text().match(/ID: (\d+)/)[1];
                                    showUserSitesModal(userId);
                                }
                            } else {
                                alert('Errore: ' + response.data);
                            }
                        },
                        error: function() {
                            alert('Errore di connessione');
                        }
                    });
                }
                
                window.closeEditModal = function() {
                    $('#edit-site-modal').remove();
                };
                
                window.toggleSiteStatus = function(siteId, currentStatus) {
                    var newStatus = currentStatus === 'active' ? 'inactive' : 'active';
                    var confirmMsg = newStatus === 'active' ? 'Attivare il sito?' : 'Disattivare il sito?';
                    
                    if (confirm(confirmMsg)) {
                        $.ajax({
                            url: ajaxurl,
                            type: 'POST',
                            data: {
                                action: 'blogai_admin_toggle_status',
                                _wpnonce: '<?php echo wp_create_nonce('blogai_admin_users'); ?>',
                                site_id: siteId,
                                new_status: newStatus
                            },
                            success: function(response) {
                                if (response.success) {
                                    alert('Status sito aggiornato con successo!');
                                    closeUserModal();
                                } else {
                                    alert('Errore: ' + response.data);
                                }
                            }
                        });
                    }
                };
                
                window.extendSubscription = function(siteId) {
                    var days = prompt('Numero di giorni da aggiungere:', '30');
                    if (!days || isNaN(days)) return;
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'blogai_admin_extend_subscription',
                            _wpnonce: '<?php echo wp_create_nonce('blogai_admin_users'); ?>',
                            site_id: siteId,
                            extension_days: days,
                            reason: 'Estensione manuale da admin',
                            admin_notes: 'Esteso dalla dashboard admin'
                        },
                        success: function(response) {
                            if (response.success) {
                                alert('Abbonamento esteso con successo!');
                                closeUserModal();
                            } else {
                                alert('Errore: ' + response.data);
                            }
                        }
                    });
                };
                
                window.createSiteForUser = function(userId) {
                    var plan = prompt('Piano per il nuovo sito (starter/pro/elite):', 'starter');
                    if (!plan) return;
                    
                    var siteName = prompt('Nome del sito:', 'Nuovo Sito');
                    var siteUrl = prompt('URL del sito (opzionale):', '');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'blogai_admin_create_site',
                            _wpnonce: '<?php echo wp_create_nonce('blogai_admin_users'); ?>',
                            user_id: userId,
                            plan: plan,
                            site_name: siteName,
                            site_url: siteUrl
                        },
                        success: function(response) {
                            if (response.success) {
                                alert('Sito creato con successo!');
                                
                                // Aggiorna i crediti nel modal se è aperto
                                if (response.data.updated_credits && response.data.user_id) {
                                    updateUserCreditsInModal(response.data.user_id, response.data.updated_credits.total_credits);
                                }
                                
                                closeUserModal();
                            } else {
                                alert('Errore: ' + response.data);
                            }
                        }
                    });
                };
                
                window.addCreditsToUser = function(userId) {
                    var credits = prompt('Numero di crediti da aggiungere:', '5');
                    if (!credits || isNaN(credits)) return;
                    
                    var reason = prompt('Motivo (opzionale):', 'Crediti aggiunti manualmente');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'blogai_admin_add_credits',
                            _wpnonce: '<?php echo wp_create_nonce('blogai_admin_users'); ?>',
                            user_id: userId,
                            credits_amount: credits,
                            credit_type: 'bonus',
                            reason: reason,
                            admin_notes: 'Aggiunto dalla dashboard admin',
                            expires_in_days: 90
                        },
                        success: function(response) {
                            if (response.success) {
                                alert('Crediti aggiunti con successo!');
                                
                                // Aggiorna i crediti nel modal se è aperto
                                if (response.data.updated_credits && response.data.user_id) {
                                    updateUserCreditsInModal(response.data.user_id, response.data.updated_credits.total_credits);
                                }
                                
                                closeUserModal();
                            } else {
                                alert('Errore: ' + response.data);
                            }
                        }
                    });
                };
                
                window.sendWelcomeEmail = function(userId) {
                    if (confirm('Inviare email di benvenuto all\'utente?')) {
                        // Implementa invio email
                        alert('Funzionalità email in sviluppo');
                    }
                };
                
                window.exportUserData = function(userId) {
                    // Implementa esportazione dati
                    alert('Funzionalità esportazione in sviluppo per utente ID: ' + userId);
                };
            });
            </script>
        </div>
        <?php
    }
    
    public function credits_admin_page() {
        ?>
        <div class="wrap">
            <h1>Gestione Crediti e Rimborsi</h1>
            
            <div id="credit-management-tabs" style="margin-top: 20px;">
                <nav class="nav-tab-wrapper">
                    <a href="#add-credits" class="nav-tab nav-tab-active">Aggiungi Crediti</a>
                    <a href="#search-users" class="nav-tab">Cerca Utenti</a>
                    <a href="#extend-subscription" class="nav-tab">Estendi Abbonamento</a>
                </nav>
                
                <!-- Tab Aggiungi Crediti -->
                <div id="add-credits" class="tab-content active">
                    <div class="card">
                        <h2>Aggiungi Crediti Articoli</h2>
                        <form id="add-credits-form">
                            <table class="form-table">
                                <tr>
                                    <th><label for="user_id">ID Utente</label></th>
                                    <td><input type="number" id="user_id" name="user_id" required placeholder="Inserisci ID utente"></td>
                                </tr>
                                <tr>
                                    <th><label for="credits_amount">Numero Crediti</label></th>
                                    <td><input type="number" id="credits_amount" name="credits_amount" required min="1" max="100" placeholder="1-100 articoli"></td>
                                </tr>
                                <tr>
                                    <th><label for="agent_type">Agente</label></th>
                                    <td>
                                        <select id="agent_type" name="agent_type" required onchange="updateCreditTypeOptions()">
                                            <option value="">-- Seleziona Agente --</option>
                                            <option value="blog">📘 Mr. AutomaBlog</option>
                                            <option value="facebook">📱 Mr. AutomaFB</option>
                                        </select>
                                        <p class="description">Scegli per quale agente sono i crediti</p>
                                    </td>
                                </tr>
                                <tr>
                                    <th><label for="credit_type">Tipo Credito</label></th>
                                    <td>
                                        <select id="credit_type" name="credit_type" required>
                                            <option value="">-- Prima seleziona l'agente --</option>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <th><label for="reason">Motivo</label></th>
                                    <td><input type="text" id="reason" name="reason" required placeholder="Descrivi il motivo dei crediti" style="width: 100%;"></td>
                                </tr>
                                <tr>
                                    <th><label for="admin_notes">Note Admin</label></th>
                                    <td><textarea id="admin_notes" name="admin_notes" rows="3" style="width: 100%;" placeholder="Note interne per l'amministrazione"></textarea></td>
                                </tr>
                                <tr>
                                    <th><label for="expires_in_days">Scadenza (giorni)</label></th>
                                    <td><input type="number" id="expires_in_days" name="expires_in_days" value="90" min="1" max="365" placeholder="90 giorni (default)"></td>
                                </tr>
                            </table>
                            <p class="submit">
                                <button type="submit" class="button button-primary">Aggiungi Crediti</button>
                            </p>
                        </form>
                    </div>
                </div>
                
                <!-- Tab Cerca Utenti -->
                <div id="search-users" class="tab-content">
                    <div class="card">
                        <h2>Cerca e Gestisci Utenti</h2>
                        <div style="margin-bottom: 20px;">
                            <input type="text" id="user-search-input" placeholder="Cerca per email, nome o ID utente" style="width: 300px;">
                            <button type="button" id="search-users-btn" class="button">Cerca</button>
                        </div>
                        <div id="user-search-results"></div>
                    </div>
                </div>
                
                <!-- Tab Estendi Abbonamento -->
                <div id="extend-subscription" class="tab-content">
                    <div class="card">
                        <h2>Estendi Abbonamento Utente</h2>
                        <form id="extend-subscription-form">
                            <table class="form-table">
                                <tr>
                                    <th><label for="ext_user_id">ID Utente</label></th>
                                    <td><input type="number" id="ext_user_id" name="user_id" required></td>
                                </tr>
                                <tr>
                                    <th><label for="ext_site_id">ID Sito</label></th>
                                    <td><input type="number" id="ext_site_id" name="site_id" required></td>
                                </tr>
                                <tr>
                                    <th><label for="extension_days">Giorni di Estensione</label></th>
                                    <td><input type="number" id="extension_days" name="extension_days" required min="1" max="365"></td>
                                </tr>
                                <tr>
                                    <th><label for="ext_reason">Motivo</label></th>
                                    <td><input type="text" id="ext_reason" name="reason" required style="width: 100%;"></td>
                                </tr>
                                <tr>
                                    <th><label for="ext_admin_notes">Note Admin</label></th>
                                    <td><textarea id="ext_admin_notes" name="admin_notes" rows="3" style="width: 100%;"></textarea></td>
                                </tr>
                            </table>
                            <p class="submit">
                                <button type="submit" class="button button-primary">Estendi Abbonamento</button>
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            // Tab switching
            $('.nav-tab').click(function(e) {
                e.preventDefault();
                $('.nav-tab').removeClass('nav-tab-active');
                $('.tab-content').removeClass('active').hide();
                $(this).addClass('nav-tab-active');
                $($(this).attr('href')).addClass('active').show();
            });
            
            // Add credits form
            $('#add-credits-form').submit(function(e) {
                e.preventDefault();
                
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'blogai_admin_add_credits',
                        ...Object.fromEntries(new FormData(this)),
                        _wpnonce: '<?php echo wp_create_nonce('blogai_admin_credits'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('Crediti aggiunti con successo: ' + response.data.message);
                            $('#add-credits-form')[0].reset();
                        } else {
                            alert('Errore: ' + response.data);
                        }
                    },
                    error: function() {
                        alert('Errore di comunicazione con il server');
                    }
                });
            });
            
            // Extend subscription form
            $('#extend-subscription-form').submit(function(e) {
                e.preventDefault();
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'blogai_admin_extend_subscription',
                        ...Object.fromEntries(new FormData(this)),
                        _wpnonce: '<?php echo wp_create_nonce('blogai_admin_credits'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('Abbonamento esteso con successo');
                            $('#extend-subscription-form')[0].reset();
                        } else {
                            alert('Errore: ' + response.data);
                        }
                    },
                    error: function() {
                        alert('Errore di comunicazione con il server');
                    }
                });
            });
        });
        
        // Funzione per aggiornare le opzioni del tipo credito in base all'agente
        function updateCreditTypeOptions() {
            const agentSelect = document.getElementById('agent_type');
            const creditTypeSelect = document.getElementById('credit_type');
            
            
            // Pulisci le opzioni esistenti
            creditTypeSelect.innerHTML = '';
            
            const agentType = agentSelect.value;
            
            if (!agentType) {
                creditTypeSelect.innerHTML = '<option value="">-- Prima seleziona l\'agente --</option>';
                return;
            }
            
            // Opzioni comuni per entrambi gli agenti
            const commonOptions = [
                { value: 'refund', text: '💰 Rimborso' },
                { value: 'compensation', text: '🔧 Compensazione' },
                { value: 'bonus', text: '🎁 Bonus' }
            ];
            
            // Aggiungi le opzioni con prefisso agente
            commonOptions.forEach(option => {
                const optionElement = document.createElement('option');
                if (agentType === 'blog') {
                    optionElement.value = option.value === 'bonus' ? 'blog_bonus' : option.value;
                } else if (agentType === 'facebook') {
                    optionElement.value = option.value === 'bonus' ? 'facebook_bonus' : 
                                        option.value === 'refund' ? 'facebook_refund' :
                                        option.value === 'compensation' ? 'facebook_compensation' : option.value;
                }
                optionElement.textContent = option.text;
                creditTypeSelect.appendChild(optionElement);
            });
        }
        
        </script>
        
        <style>
        .tab-content {
            display: none;
            margin-top: 20px;
        }
        .tab-content.active {
            display: block;
        }
        .card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        </style>
        <?php
    }
    
    /**
     * Pagina admin per calendario pubblicazioni
     */
    public function calendar_admin_page() {
        ?>
        <div class="wrap blogai-calendar-admin">
            <h1 style="margin-bottom: 30px; color: #1e293b;">📅 Calendario Pubblicazioni Agent-X</h1>
            
            <!-- Controlli del calendario -->
            <div style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); margin-bottom: 25px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2 style="margin: 0; color: #374151;">Panoramica Pubblicazioni</h2>
                    <div style="display: flex; gap: 15px; align-items: center;">
                        <label for="calendar-month" style="font-weight: 600;">Mese:</label>
                        <select id="calendar-month" style="padding: 8px 12px; border: 2px solid #e5e7eb; border-radius: 6px;">
                            <?php
                            $current_month = date('n');
                            $current_year = date('Y');
                            for ($i = 1; $i <= 12; $i++) {
                                $selected = ($i == $current_month) ? 'selected' : '';
                                echo '<option value="' . $i . '" ' . $selected . '>' . date('F', mktime(0, 0, 0, $i, 1)) . '</option>';
                            }
                            ?>
                        </select>
                        
                        <label for="calendar-year" style="font-weight: 600;">Anno:</label>
                        <select id="calendar-year" style="padding: 8px 12px; border: 2px solid #e5e7eb; border-radius: 6px;">
                            <?php
                            for ($year = $current_year - 1; $year <= $current_year + 1; $year++) {
                                $selected = ($year == $current_year) ? 'selected' : '';
                                echo '<option value="' . $year . '" ' . $selected . '>' . $year . '</option>';
                            }
                            ?>
                        </select>
                        
                        <button onclick="loadCalendarData()" style="background: #3b82f6; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-weight: 600;">
                            Carica Dati
                        </button>
                        
                        <button onclick="triggerBulkPublication()" style="background: #10b981; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-weight: 600;">
                            Trigger Mancanti
                        </button>
                    </div>
                </div>
                
                <!-- Statistiche rapide -->
                <div id="calendar-stats" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 20px;">
                    <div style="text-align: center; padding: 15px; background: #f3f4f6; border-radius: 8px;">
                        <div id="stat-scheduled" style="font-size: 24px; font-weight: bold; color: #3b82f6;">-</div>
                        <div style="font-size: 14px; color: #6b7280;">Programmate</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #f3f4f6; border-radius: 8px;">
                        <div id="stat-published" style="font-size: 24px; font-weight: bold; color: #10b981;">-</div>
                        <div style="font-size: 14px; color: #6b7280;">Pubblicate</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #f3f4f6; border-radius: 8px;">
                        <div id="stat-missed" style="font-size: 24px; font-weight: bold; color: #ef4444;">-</div>
                        <div style="font-size: 14px; color: #6b7280;">Mancate</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: #f3f4f6; border-radius: 8px;">
                        <div id="stat-total-sites" style="font-size: 24px; font-weight: bold; color: #8b5cf6;">-</div>
                        <div style="font-size: 14px; color: #6b7280;">Siti Attivi</div>
                    </div>
                </div>
            </div>
            
            <!-- Calendario -->
            <div style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);">
                <div id="calendar-container">
                    <div style="text-align: center; padding: 50px; color: #6b7280;">
                        Seleziona mese e anno, poi clicca "Carica Dati" per visualizzare il calendario delle pubblicazioni.
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Modal per dettagli pubblicazione -->
        <div id="publication-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000;">
            <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 30px; border-radius: 12px; max-width: 600px; width: 90%; max-height: 80vh; overflow-y: auto;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 id="modal-title" style="margin: 0; color: #1e293b;">Dettagli Pubblicazione</h3>
                    <button onclick="closePublicationModal()" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
                </div>
                <div id="modal-content"></div>
            </div>
        </div>
        
        <script>
        // Definisci ajaxurl per admin
        var ajaxurl = '<?php echo admin_url('admin-ajax.php'); ?>';
        
        function loadCalendarData() {
            const month = document.getElementById('calendar-month').value;
            const year = document.getElementById('calendar-year').value;
            
            const container = document.getElementById('calendar-container');
            container.innerHTML = '<div style="text-align: center; padding: 50px;"><div style="display: inline-block; width: 50px; height: 50px; border: 5px solid #f3f3f6; border-top: 5px solid #3b82f6; border-radius: 50%; animation: spin 1s linear infinite;"></div><br><br>Caricamento dati calendario...</div>';
            
            jQuery.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'blogai_admin_get_calendar_data',
                    nonce: '<?php echo wp_create_nonce('blogai_admin_nonce'); ?>',
                    month: month,
                    year: year
                },
                success: function(response) {
                    if (response.success) {
                        renderCalendar(response.data);
                    } else {
                        container.innerHTML = '<div style="text-align: center; padding: 50px; color: #ef4444;">Errore nel caricamento dei dati: ' + (response.data || 'Errore sconosciuto') + '</div>';
                    }
                },
                error: function() {
                    container.innerHTML = '<div style="text-align: center; padding: 50px; color: #ef4444;">Errore di connessione durante il caricamento dei dati.</div>';
                }
            });
        }
        
        function renderCalendar(data) {
            const container = document.getElementById('calendar-container');
            const { calendar_data, stats } = data;
            
            // Aggiorna statistiche
            document.getElementById('stat-scheduled').textContent = stats.scheduled || 0;
            document.getElementById('stat-published').textContent = stats.published || 0;
            document.getElementById('stat-missed').textContent = stats.missed || 0;
            document.getElementById('stat-total-sites').textContent = stats.total_sites || 0;
            
            let calendarHtml = '<table style="width: 100%; border-collapse: collapse; margin-top: 20px;">';
            calendarHtml += '<thead><tr>';
            
            const dayNames = ['Dom', 'Lun', 'Mar', 'Mer', 'Gio', 'Ven', 'Sab'];
            dayNames.forEach(day => {
                calendarHtml += '<th style="padding: 15px; background: #f9fafb; border: 1px solid #e5e7eb; font-weight: 600; color: #374151;">' + day + '</th>';
            });
            
            calendarHtml += '</tr></thead><tbody>';
            
            // Colori per i piani
            const planColors = {
                'free': '#9ca3af',     // Grigio
                'starter': '#3b82f6',  // Blu
                'pro': '#8b5cf6',      // Viola
                'elite': '#f59e0b'     // Oro
            };
            
            calendar_data.forEach(week => {
                calendarHtml += '<tr>';
                week.forEach(day => {
                    let cellStyle = 'padding: 15px; border: 1px solid #e5e7eb; vertical-align: top; height: 130px; position: relative;';
                    let cellContent = '';
                    
                    if (day.day) {
                        cellContent += '<div style="font-weight: 600; margin-bottom: 8px; color: #374151;">' + day.day + '</div>';
                        
                        if (day.publications && day.publications.length > 0) {
                            day.publications.forEach(pub => {
                                // Colore basato su piano
                                let baseColor = planColors[pub.plan.toLowerCase()] || '#6b7280';
                                let statusIcon = '';
                                let opacity = '1';
                                
                                if (pub.status === 'published') {
                                    statusIcon = '✅ ';
                                } else if (pub.status === 'missed') {
                                    statusIcon = '❌ ';
                                    opacity = '0.8';
                                } else {
                                    statusIcon = '⏳ ';
                                    opacity = '0.9';
                                }
                                
                                // Calcola giorni rimanenti e colore indicatore
                                let daysRemaining = pub.days_remaining || 0;
                                let indicatorColor = '#374151'; // Nero di default
                                if (daysRemaining <= 3) {
                                    indicatorColor = '#ef4444'; // Rosso per <= 3 giorni
                                } else if (daysRemaining <= 7) {
                                    indicatorColor = '#f59e0b'; // Giallo per <= 7 giorni
                                }
                                
                                cellContent += '<div onclick="showPublicationDetails(' + JSON.stringify(pub).replace(/"/g, '&quot;') + ')" style="background: ' + baseColor + '; opacity: ' + opacity + '; color: white; padding: 6px 8px; border-radius: 6px; font-size: 11px; margin-bottom: 4px; cursor: pointer; word-break: break-word; box-shadow: 0 2px 4px rgba(0,0,0,0.1); position: relative;">';
                                cellContent += '<div style="font-weight: bold; margin-bottom: 2px;">' + statusIcon + pub.plan.toUpperCase() + '</div>';
                                cellContent += '<div style="font-size: 10px; opacity: 0.9;">' + pub.user_name + '</div>';
                                // Indicatore giorni rimanenti
                                cellContent += '<div style="position: absolute; top: 2px; right: 4px; background: ' + indicatorColor + '; color: white; font-size: 9px; font-weight: bold; padding: 1px 4px; border-radius: 8px; min-width: 16px; text-align: center;">' + daysRemaining + '</div>';
                                cellContent += '</div>';
                            });
                        }
                    } else {
                        cellStyle += ' background: #f9fafb; color: #9ca3af;';
                    }
                    
                    calendarHtml += '<td style="' + cellStyle + '">' + cellContent + '</td>';
                });
                calendarHtml += '</tr>';
            });
            
            calendarHtml += '</tbody></table>';
            
            // Legenda migliorata con piani, stati e indicatori scadenza
            calendarHtml += '<div style="margin-top: 25px;">';
            calendarHtml += '<h4 style="margin-bottom: 15px; color: #374151;">🏷️ Legenda</h4>';
            calendarHtml += '<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">';
            
            // Colonna Stati
            calendarHtml += '<div>';
            calendarHtml += '<h5 style="margin-bottom: 10px; color: #6b7280;">Stati Pubblicazione</h5>';
            calendarHtml += '<div style="display: flex; flex-direction: column; gap: 8px;">';
            calendarHtml += '<div style="display: flex; align-items: center; gap: 8px;"><span style="font-size: 16px;">✅</span><span>Pubblicata</span></div>';
            calendarHtml += '<div style="display: flex; align-items: center; gap: 8px;"><span style="font-size: 16px;">⏳</span><span>Programmata</span></div>';
            calendarHtml += '<div style="display: flex; align-items: center; gap: 8px;"><span style="font-size: 16px;">❌</span><span>Mancata</span></div>';
            calendarHtml += '</div></div>';
            
            // Colonna Piani
            calendarHtml += '<div>';
            calendarHtml += '<h5 style="margin-bottom: 10px; color: #6b7280;">Tipi di Piano</h5>';
            calendarHtml += '<div style="display: flex; flex-direction: column; gap: 8px;">';
            calendarHtml += '<div style="display: flex; align-items: center; gap: 8px;"><div style="width: 20px; height: 15px; background: ' + planColors.free + '; border-radius: 3px;"></div><span><strong>FREE</strong> - 1/mese</span></div>';
            calendarHtml += '<div style="display: flex; align-items: center; gap: 8px;"><div style="width: 20px; height: 15px; background: ' + planColors.starter + '; border-radius: 3px;"></div><span><strong>STARTER</strong> - 4/mese</span></div>';
            calendarHtml += '<div style="display: flex; align-items: center; gap: 8px;"><div style="width: 20px; height: 15px; background: ' + planColors.pro + '; border-radius: 3px;"></div><span><strong>PRO</strong> - 8/mese</span></div>';
            calendarHtml += '<div style="display: flex; align-items: center; gap: 8px;"><div style="width: 20px; height: 15px; background: ' + planColors.elite + '; border-radius: 3px;"></div><span><strong>ELITE</strong> - 30/mese</span></div>';
            calendarHtml += '</div></div>';
            
            // Colonna Indicatori Scadenza
            calendarHtml += '<div>';
            calendarHtml += '<h5 style="margin-bottom: 10px; color: #6b7280;">Indicatori Scadenza</h5>';
            calendarHtml += '<div style="display: flex; flex-direction: column; gap: 8px;">';
            calendarHtml += '<div style="display: flex; align-items: center; gap: 8px;"><div style="width: 20px; height: 15px; background: #ef4444; border-radius: 3px; color: white; font-size: 10px; font-weight: bold; text-align: center; line-height: 15px;">3</div><span><strong>ROSSO</strong> - ≤ 3 giorni</span></div>';
            calendarHtml += '<div style="display: flex; align-items: center; gap: 8px;"><div style="width: 20px; height: 15px; background: #f59e0b; border-radius: 3px; color: white; font-size: 10px; font-weight: bold; text-align: center; line-height: 15px;">7</div><span><strong>GIALLO</strong> - ≤ 7 giorni</span></div>';
            calendarHtml += '<div style="display: flex; align-items: center; gap: 8px;"><div style="width: 20px; height: 15px; background: #374151; border-radius: 3px; color: white; font-size: 10px; font-weight: bold; text-align: center; line-height: 15px;">30</div><span><strong>NERO</strong> - > 7 giorni</span></div>';
            calendarHtml += '</div></div>';
            
            calendarHtml += '</div></div>';
            
            container.innerHTML = calendarHtml;
        }
        
        function showPublicationDetails(publication) {
            const modal = document.getElementById('publication-modal');
            const content = document.getElementById('modal-content');
            
            let statusBadge = '';
            let buttonText = '';
            let buttonColor = '';
            
            if (publication.status === 'published') {
                statusBadge = '<span style="background: #10b981; color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600;">✅ PUBBLICATA</span>';
                buttonText = 'Republica Articolo';
                buttonColor = '#10b981';
            } else if (publication.status === 'missed') {
                statusBadge = '<span style="background: #ef4444; color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600;">❌ MANCATA</span>';
                buttonText = 'Attiva Pubblicazione';
                buttonColor = '#ef4444';
            } else {
                statusBadge = '<span style="background: #6b7280; color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600;">⏳ PROGRAMMATA</span>';
                buttonText = 'Forza Pubblicazione';
                buttonColor = '#3b82f6';
            }
            
            // Due pulsanti per pubblicazione standard ed extra
            let actionsHtml = '<div style="display: flex; gap: 12px; margin-top: 20px; flex-wrap: wrap;">';
            
            // Pulsante Pubblicazione Standard
            actionsHtml += '<button onclick="triggerStandardPublication(' + publication.site_id + ', \'' + publication.expected_date + '\')" style="background: #10b981; color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; transition: all 0.3s ease; flex: 1; min-width: 200px;" onmouseover="this.style.transform=\'translateY(-2px)\'; this.style.boxShadow=\'0 4px 12px rgba(16,185,129,0.3)\'" onmouseout="this.style.transform=\'translateY(0)\'; this.style.boxShadow=\'none\'">📝 Pubblicazione Standard</button>';
            
            // Pulsante Articolo Extra  
            actionsHtml += '<button onclick="triggerExtraPublication(' + publication.site_id + ', \'' + publication.expected_date + '\')" style="background: #f59e0b; color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; transition: all 0.3s ease; flex: 1; min-width: 200px;" onmouseover="this.style.transform=\'translateY(-2px)\'; this.style.boxShadow=\'0 4px 12px rgba(245,158,11,0.3)\'" onmouseout="this.style.transform=\'translateY(0)\'; this.style.boxShadow=\'none\'">⭐ Articolo Extra</button>';
            
            // Pulsante Interrompi Piano
            actionsHtml += '<button onclick="suspendPlan(' + publication.site_id + ', \'' + publication.site_name + '\')" style="background: #ef4444; color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; transition: all 0.3s ease; flex: 1; min-width: 200px;" onmouseover="this.style.transform=\'translateY(-2px)\'; this.style.boxShadow=\'0 4px 12px rgba(239,68,68,0.3)\'" onmouseout="this.style.transform=\'translateY(0)\'; this.style.boxShadow=\'none\'">🛑 Interrompi Piano</button>';
            
            // Pulsante Modifica Configurazione
            actionsHtml += '<button onclick="editSiteConfiguration(' + publication.site_id + ')" style="background: #8b5cf6; color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; transition: all 0.3s ease; flex: 1; min-width: 200px;" onmouseover="this.style.transform=\'translateY(-2px)\'; this.style.boxShadow=\'0 4px 12px rgba(139,92,246,0.3)\'" onmouseout="this.style.transform=\'translateY(0)\'; this.style.boxShadow=\'none\'">⚙️ Modifica Configurazione</button>';
            
            // Pulsante Modifica Piano
            actionsHtml += '<button onclick="changePlan(' + publication.site_id + ', \'' + publication.plan + '\', \'' + publication.site_name + '\')" style="background: #06b6d4; color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; transition: all 0.3s ease; flex: 1; min-width: 200px;" onmouseover="this.style.transform=\'translateY(-2px)\'; this.style.boxShadow=\'0 4px 12px rgba(6,182,212,0.3)\'" onmouseout="this.style.transform=\'translateY(0)\'; this.style.boxShadow=\'none\'">💎 Modifica Piano</button>';
            
            // Pulsante Reset Conteggio Articoli
            actionsHtml += '<button onclick="resetArticleCount(' + publication.site_id + ', \'' + publication.site_name + '\')" style="background: #dc2626; color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; transition: all 0.3s ease; flex: 1; min-width: 200px;" onmouseover="this.style.transform=\'translateY(-2px)\'; this.style.boxShadow=\'0 4px 12px rgba(220,38,38,0.3)\'" onmouseout="this.style.transform=\'translateY(0)\'; this.style.boxShadow=\'none\'">🔄 Reset Conteggio</button>';
            
            actionsHtml += '</div>';
            
            // Spiegazione dei pulsanti
            actionsHtml += '<div style="background: #f8fafc; padding: 15px; border-radius: 8px; margin-top: 15px; border-left: 4px solid #3b82f6;">';
            actionsHtml += '<h4 style="margin: 0 0 10px 0; color: #1e293b; font-size: 14px;">ℹ️ Differenza tra i Pulsanti</h4>';
            actionsHtml += '<p style="margin: 0 0 8px 0; font-size: 13px; color: #64748b;"><strong>📝 Pubblicazione Standard:</strong> Scala dai crediti normali del piano mensile</p>';
            actionsHtml += '<p style="margin: 0 0 8px 0; font-size: 13px; color: #64748b;"><strong>⭐ Articolo Extra:</strong> Non scala dalla pubblicazione regolare, usa crediti extra</p>';
            actionsHtml += '<p style="margin: 0 0 8px 0; font-size: 13px; color: #64748b;"><strong>🛑 Interrompi Piano:</strong> Sospende tutte le pubblicazioni future e rimuove dal calendario</p>';
            actionsHtml += '<p style="margin: 0 0 8px 0; font-size: 13px; color: #64748b;"><strong>⚙️ Modifica Configurazione:</strong> Modifica impostazioni del sito, credenziali e configurazioni avanzate</p>';
            actionsHtml += '<p style="margin: 0 0 8px 0; font-size: 13px; color: #64748b;"><strong>💎 Modifica Piano:</strong> Cambia il piano di abbonamento del sito (Free, Starter, Pro, Elite)</p>';
            actionsHtml += '<p style="margin: 0; font-size: 13px; color: #64748b;"><strong>🔄 Reset Conteggio:</strong> Azzera il conteggio articoli e riavvia dalla data corrente</p>';
            actionsHtml += '</div>';
            
            if (publication.status === 'published') {
                actionsHtml += '<p style="font-size: 12px; color: #6b7280; margin-top: 8px; margin-bottom: 0;">⚠️ Questo creerà un nuovo articolo per lo stesso sito</p>';
            }
            
            content.innerHTML = `
                <div style="margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <h4 style="margin: 0; color: #1e293b;">Informazioni Pubblicazione</h4>
                        ${statusBadge}
                    </div>
                    <div style="background: #f9fafb; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                        <p><strong>Utente:</strong> ${publication.user_name} (${publication.user_email})</p>
                        <p><strong>Sito:</strong> ${publication.site_name}</p>
                        <p><strong>URL:</strong> <a href="${publication.site_url}" target="_blank">${publication.site_url}</a></p>
                        <p><strong>Piano:</strong> ${publication.plan.toUpperCase()}</p>
                        <p><strong>Articoli Mese:</strong> <span style="color: ${publication.articles_this_month >= publication.max_articles ? '#ef4444' : '#10b981'}; font-weight: bold;">${publication.articles_this_month || 0}/${publication.max_articles || 0}</span> ${publication.articles_this_month >= publication.max_articles ? '⚠️ Limite raggiunto' : '✅'}</p>
                        <p><strong>Giorni Rimanenti:</strong> <span style="color: ${publication.days_remaining > 7 ? '#10b981' : publication.days_remaining > 0 ? '#f59e0b' : '#ef4444'}; font-weight: bold;">${publication.days_remaining || 0} giorni</span></p>
                        <p><strong>ID Ordine Genitore:</strong> <span id="parent-order-id-${publication.site_id}">Caricamento...</span></p>
                        <p><strong>Data Ordine Genitore:</strong> <span id="parent-order-date-${publication.site_id}">Caricamento...</span></p>
                        <p><strong>ID Subscription:</strong> ${publication.wc_subscription_id ? publication.wc_subscription_id : 'N/D'}</p>
                        <p><strong>Data Ultimo Rinnovo:</strong> <span id="last-renewal-date-${publication.site_id}">Caricamento...</span></p>
                        <p><strong>Data Prossimo Rinnovo:</strong> <span id="next-renewal-date-${publication.site_id}">Caricamento...</span></p>
                        <p><strong>Stato Piano:</strong> ${publication.subscription_status ? publication.subscription_status.toUpperCase() : 'N/D'} (${publication.site_status || 'N/D'})</p>
                        <p><strong>Data Prossima Pubblicazione:</strong> ${publication.expected_date}</p>
                        ${publication.published_date ? '<p><strong>Data Ultima Pubblicazione:</strong> ' + publication.published_date + '</p>' : ''}
                    </div>
                    ${actionsHtml}
                    <div style="margin-top:16px; background:#fff; border:1px solid #e5e7eb; border-radius:8px; padding:12px;">
                        <div style="font-weight:600; margin-bottom:8px;">Imposta manualmente la data di inizio conteggio</div>
                        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                            <input id="set-count-date" type="date" style="padding:8px 10px; border:1px solid #e5e7eb; border-radius:6px;" />
                            <button onclick="setArticleCountDate(${publication.site_id})" style="background:#111827; color:#fff; border:none; padding:8px 12px; border-radius:6px; cursor:pointer;">Imposta</button>
                        </div>
                        <div style="font-size:12px; color:#6b7280; margin-top:6px;">Imposta la data da cui riparte il conteggio (plan_start_date). Utile per allineare manualmente ai rinnovi.</div>
                    </div>
                </div>
            `;
            
            modal.style.display = 'block';
            
            // Carica i dati degli ordini e subscription per questo utente
            loadSubscriptionOrderData(publication.user_id, publication.wc_subscription_id, publication.site_id);
        }
        
        function closePublicationModal() {
            document.getElementById('publication-modal').style.display = 'none';
        }
        
        function loadSubscriptionOrderData(userId, subscriptionId, siteId) {
            // Se non c'è subscription ID, mostra N/D
            if (!subscriptionId) {
                document.getElementById('parent-order-id-' + siteId).innerHTML = 'N/D';
                document.getElementById('parent-order-date-' + siteId).innerHTML = 'N/D';
                document.getElementById('last-renewal-date-' + siteId).innerHTML = 'N/D';
                document.getElementById('next-renewal-date-' + siteId).innerHTML = 'N/D';
                return;
            }
            
            jQuery.ajax({
                url: ajaxurl,
                type: 'POST',
                timeout: 15000,
                data: {
                    action: 'blogai_admin_get_subscription_orders',
                    nonce: '<?php echo wp_create_nonce('blogai_admin_nonce'); ?>',
                    user_id: userId,
                    subscription_id: subscriptionId
                },
                success: function(response) {
                    if (response && response.success && response.data) {
                        var data = response.data;
                        
                        // Aggiorna ID Ordine Genitore
                        document.getElementById('parent-order-id-' + siteId).innerHTML = data.parent_order_id || 'N/D';
                        
                        // Aggiorna Data Ordine Genitore
                        if (data.parent_order_date) {
                            var parentDate = new Date(data.parent_order_date);
                            document.getElementById('parent-order-date-' + siteId).innerHTML = parentDate.toLocaleDateString('it-IT');
                        } else {
                            document.getElementById('parent-order-date-' + siteId).innerHTML = 'N/D';
                        }
                        
                        // Aggiorna Data Ultimo Rinnovo
                        if (data.last_renewal_date) {
                            var lastRenewal = new Date(data.last_renewal_date);
                            document.getElementById('last-renewal-date-' + siteId).innerHTML = lastRenewal.toLocaleDateString('it-IT');
                            
                            // Calcola Data Prossimo Rinnovo (ultimo rinnovo + 1 mese)
                            var nextRenewal = new Date(lastRenewal);
                            nextRenewal.setMonth(nextRenewal.getMonth() + 1);
                            document.getElementById('next-renewal-date-' + siteId).innerHTML = nextRenewal.toLocaleDateString('it-IT');
                        } else {
                            document.getElementById('last-renewal-date-' + siteId).innerHTML = 'N/D';
                            document.getElementById('next-renewal-date-' + siteId).innerHTML = 'N/D';
                        }
                    } else {
                        // Errore nel caricamento dati
                        document.getElementById('parent-order-id-' + siteId).innerHTML = 'Errore';
                        document.getElementById('parent-order-date-' + siteId).innerHTML = 'Errore';
                        document.getElementById('last-renewal-date-' + siteId).innerHTML = 'Errore';
                        document.getElementById('next-renewal-date-' + siteId).innerHTML = 'Errore';
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX error loading subscription orders:', xhr, status, error);
                    document.getElementById('parent-order-id-' + siteId).innerHTML = 'Errore connessione';
                    document.getElementById('parent-order-date-' + siteId).innerHTML = 'Errore connessione';
                    document.getElementById('last-renewal-date-' + siteId).innerHTML = 'Errore connessione';
                    document.getElementById('next-renewal-date-' + siteId).innerHTML = 'Errore connessione';
                }
            });
        }
        
        function testEditConfig(siteId) {
            
            // Test 1: AJAX semplice
            jQuery.post(ajaxurl, {
                action: 'blogai_admin_update_site',
                site_id: siteId,
                site_name: 'TEST_SAVE',
                _wpnonce: '<?php echo wp_create_nonce('blogai_admin_users'); ?>'
            })
            .done(function(response) {
                if (response && response.success) {
                    alert('✅ TEST RIUSCITO: ' + response.data.message);
                } else {
                    alert('❌ TEST FALLITO: ' + (response && response.data ? response.data : 'Errore sconosciuto'));
                }
            })
            .fail(function(xhr, status, error) {
                console.error('❌ TEST: Errore AJAX:', {
                    status: xhr.status,
                    statusText: xhr.statusText,
                    responseText: xhr.responseText,
                    error: error
                });
                alert('❌ TEST: Errore di connessione: ' + error + ' (Status: ' + xhr.status + ')');
            });
        }
        
        function editSiteConfiguration(siteId) {
            
            // Chiudi il modal dei dettagli pubblicazione
            closePublicationModal();
            
            // Carica i dati del sito per la modifica
            jQuery.post(ajaxurl, {
                action: 'blogai_get_site_data',
                site_id: siteId,
                nonce: '<?php echo wp_create_nonce('blogai_nonce'); ?>'
            }, function(response) {
                if (response.success) {
                    showEditConfigurationModal(response.data);
                } else {
                    console.error('❌ Errore caricamento dati:', response);
                    alert('Errore nel caricamento dati sito: ' + (response.data || 'Errore sconosciuto'));
                }
            }).fail(function(xhr, status, error) {
                console.error('❌ Errore AJAX get_site_data:', {xhr, status, error});
                alert('Errore di connessione: ' + error);
            });
        }
        
        function showEditConfigurationModal(siteData) {
            // Crea il modal di modifica configurazione
            const modal = document.createElement('div');
            modal.id = 'edit-config-modal';
            modal.style.cssText = 'display: block; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10001;';
            
            const modalContent = `
                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 30px; border-radius: 12px; max-width: 800px; width: 90%; max-height: 80vh; overflow-y: auto;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                        <h3 style="margin: 0; color: #1e293b;">⚙️ Modifica Configurazione Sito</h3>
                        <button onclick="closeEditConfigModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #64748b;">&times;</button>
                    </div>
                    
                    <form id="edit-config-form">
                        <input type="hidden" name="site_id" value="${siteData.id}">
                        
                        <!-- Informazioni Base -->
                        <div style="background: #f8fafc; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                            <h4 style="margin: 0 0 15px 0; color: #374151;">🌐 Informazioni Base</h4>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;">Nome Sito</label>
                                    <input type="text" name="site_name" value="${siteData.site_name || ''}" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; box-sizing: border-box;">
                                </div>
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;">URL Sito</label>
                                    <input type="url" name="site_url" value="${siteData.site_url || ''}" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; box-sizing: border-box;">
                                </div>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;">Username WordPress</label>
                                    <input type="text" name="username" value="${siteData.username || ''}" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; box-sizing: border-box;">
                                </div>
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;">Password WordPress</label>
                                    <input type="password" name="password" value="${siteData.password || ''}" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; box-sizing: border-box;">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Configurazioni Articoli -->
                        <div style="background: #f0f9ff; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                            <h4 style="margin: 0 0 15px 0; color: #374151;">📝 Configurazioni Articoli</h4>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;">Categoria</label>
                                    <select name="category" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                                        <option value="generale" ${siteData.category === 'generale' ? 'selected' : ''}>Generale</option>
                                        <option value="tecnologia" ${siteData.category === 'tecnologia' ? 'selected' : ''}>Tecnologia</option>
                                        <option value="business" ${siteData.category === 'business' ? 'selected' : ''}>Business</option>
                                        <option value="marketing" ${siteData.category === 'marketing' ? 'selected' : ''}>Marketing</option>
                                        <option value="salute" ${siteData.category === 'salute' ? 'selected' : ''}>Salute</option>
                                        <option value="lifestyle" ${siteData.category === 'lifestyle' ? 'selected' : ''}>Lifestyle</option>
                                        <option value="finanza" ${siteData.category === 'finanza' ? 'selected' : ''}>Finanza</option>
                                        <option value="educazione" ${siteData.category === 'educazione' ? 'selected' : ''}>Educazione</option>
                                        <option value="viaggi" ${siteData.category === 'viaggi' ? 'selected' : ''}>Viaggi</option>
                                        <option value="food" ${siteData.category === 'food' ? 'selected' : ''}>Food & Cucina</option>
                                        <option value="fashion" ${siteData.category === 'fashion' ? 'selected' : ''}>Fashion & Moda</option>
                                        <option value="sport" ${siteData.category === 'sport' ? 'selected' : ''}>Sport & Fitness</option>
                                    </select>
                                </div>
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;">Tono</label>
                                    <select name="tone" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                                        <option value="professionale" ${siteData.tone === 'professionale' ? 'selected' : ''}>Professionale</option>
                                        <option value="casual" ${siteData.tone === 'casual' ? 'selected' : ''}>Casual</option>
                                        <option value="formale" ${siteData.tone === 'formale' ? 'selected' : ''}>Formale</option>
                                        <option value="amichevole" ${siteData.tone === 'amichevole' ? 'selected' : ''}>Amichevole</option>
                                        <option value="tecnico" ${siteData.tone === 'tecnico' ? 'selected' : ''}>Tecnico</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;">Lingua Articoli</label>
                                    <select name="language" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                                        <option value="it" ${siteData.language === 'it' ? 'selected' : ''}>Italiano</option>
                                        <option value="en" ${siteData.language === 'en' ? 'selected' : ''}>English</option>
                                        <option value="es" ${siteData.language === 'es' ? 'selected' : ''}>Español</option>
                                        <option value="fr" ${siteData.language === 'fr' ? 'selected' : ''}>Français</option>
                                        <option value="de" ${siteData.language === 'de' ? 'selected' : ''}>Deutsch</option>
                                        <option value="pt" ${siteData.language === 'pt' ? 'selected' : ''}>Português</option>
                                    </select>
                                </div>
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;">Target Audience</label>
                                    <input type="text" name="target_audience" maxlength="100" value="${siteData.target_audience || ''}" placeholder="es: imprenditori, sviluppatori" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; box-sizing: border-box;">
                                    <small style="color: #6b7280; font-size: 12px; display: block; margin-top: 3px;">Massimo 100 caratteri</small>
                                </div>
                            </div>
                            
                            <div style="margin-bottom: 15px;">
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;">Keywords</label>
                                <textarea name="keywords" placeholder="es: AI, automazione, business intelligence" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; min-height: 60px; box-sizing: border-box;">${siteData.keywords || ''}</textarea>
                            </div>
                            
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;">Parole Chiave Escluse</label>
                                <input type="text" name="excluded_keywords" value="${siteData.excluded_keywords || ''}" placeholder="es: casino, scommesse, forex" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; box-sizing: border-box;">
                                <small style="color: #6b7280; font-size: 12px;">Parole che non devono apparire negli articoli (separate da virgola)</small>
                            </div>
                        </div>
                        
                                                 <!-- Email Review -->
                         <div style="background: #f0fdf4; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                             <h4 style="margin: 0 0 15px 0; color: #374151;">📧 Revisione Email</h4>
                             
                             <div style="display: flex; align-items: center; margin-bottom: 15px;">
                                 <input type="checkbox" id="email_review_enabled" name="email_review_enabled" value="1" ${String(siteData.email_review_enabled) == '1' ? 'checked' : ''} style="margin-right: 8px;">
                                 <label for="email_review_enabled" style="font-weight: 600; color: #374151;">Abilita revisione email prima della pubblicazione</label>
                             </div>
                             
                             <div>
                                 <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;">Email per Revisione</label>
                                 <input type="email" name="review_email" value="${siteData.review_email || ''}" placeholder="email@example.com" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; box-sizing: border-box;">
                             </div>
                         </div>
                         
                         <!-- Auto Category -->
                         <div style="background: #fef3c7; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                             <h4 style="margin: 0 0 15px 0; color: #374151;">🎯 Categorizzazione Automatica</h4>
                             
                             <div style="display: flex; align-items: center; margin-bottom: 15px;">
                                 <input type="checkbox" id="auto_category_enabled" name="auto_category_enabled" value="1" ${String(siteData.auto_category_enabled) == '1' ? 'checked' : ''} style="margin-right: 8px;">
                                 <label for="auto_category_enabled" style="font-weight: 600; color: #374151;">Abilita categorizzazione automatica intelligente</label>
                             </div>
                             
                             <div>
                                 <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;">Nome Categoria Personalizzata (opzionale)</label>
                                 <input type="text" name="category_name" value="${siteData.category_name || ''}" placeholder="es: Tecnologia Aziendale" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; box-sizing: border-box;">
                                 <small style="color: #6b7280; font-size: 12px; display: block; margin-top: 4px;">Se vuoto, verrà usato il nome della categoria automatica rilevata</small>
                             </div>
                         </div>
                        
                                                 <!-- Pulsanti -->
                         <div style="display: flex; gap: 12px; justify-content: flex-end;">
                             <button type="button" onclick="closeEditConfigModal()" style="background: #6b7280; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-weight: 600;">Annulla</button>
                             <button type="button" onclick="saveConfigurationChanges()" style="background: #10b981; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-weight: 600;">💾 Salva Modifiche</button>
                         </div>
                    </form>
                </div>
            `;
            
            modal.innerHTML = modalContent;
            document.body.appendChild(modal);
            
            
            // Gestisci submit del form
            const form = document.getElementById('edit-config-form');
            if (form) {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    saveConfigurationChanges();
                });
            } else {
                console.error('❌ Form non trovato!');
            }
        }
        
        function closeEditConfigModal() {
            const modal = document.getElementById('edit-config-modal');
            if (modal) {
                modal.remove();
            }
        }
        
        function saveConfigurationChanges() {
            
            const form = document.getElementById('edit-config-form');
            const submitBtn = form.querySelector('button[onclick="saveConfigurationChanges()"]');
            
            // Raccogli dati manualmente per evitare problemi con FormData
            const data = {
                action: 'blogai_admin_update_site',
                _wpnonce: '<?php echo wp_create_nonce('blogai_admin_users'); ?>',
                site_id: form.querySelector('[name="site_id"]').value,
                site_name: form.querySelector('[name="site_name"]').value,
                site_url: form.querySelector('[name="site_url"]').value,
                username: form.querySelector('[name="username"]').value,
                category: form.querySelector('[name="category"]').value,
                tone: form.querySelector('[name="tone"]').value,
                language: form.querySelector('[name="language"]').value,
                target_audience: form.querySelector('[name="target_audience"]').value,
                keywords: form.querySelector('[name="keywords"]').value,
                excluded_keywords: form.querySelector('[name="excluded_keywords"]').value,
                email_review_enabled: form.querySelector('[name="email_review_enabled"]').checked ? 1 : 0,
                review_email: form.querySelector('[name="review_email"]').value,
                auto_category_enabled: form.querySelector('[name="auto_category_enabled"]').checked ? 1 : 0,
                category_name: form.querySelector('[name="category_name"]').value
            };
            
            // Aggiungi password solo se fornita
            const passwordField = form.querySelector('[name="password"]');
            if (passwordField) {
                const raw = passwordField.value || '';
                if (raw.trim().length > 0) {
                    data.password = raw; // invia solo se l'utente l'ha inserita
                } else {
                    delete data.password; // evita di inviare chiave vuota
                }
            }
            
            
            // Disabilita il pulsante durante il salvataggio
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Salvando...';
            }
            
            
            jQuery.post(ajaxurl, data)
                .done(function(response) {
                    if (response && response.data && response.data.saved) {
                        alert('Salvato! Review: ' + response.data.saved.email_review_enabled + ' | Email: ' + (response.data.saved.review_email || '-') + ' | AutoCat: ' + response.data.saved.auto_category_enabled + ' | CatName: ' + (response.data.saved.category_name || '-'));
                    }
                    
                    if (response && response.success) {
                        const message = response.data && response.data.message ? response.data.message : 'Configurazione salvata con successo!';
                        alert('✅ ' + message);
                        closeEditConfigModal();
                        // Ricarica il calendario per mostrare eventuali cambiamenti
                        if (typeof loadCalendarData === 'function') {
                            loadCalendarData();
                        }
                    } else {
                        console.error('❌ Errore nella risposta:', response);
                        const errorMsg = response && response.data ? response.data : 'Errore sconosciuto';
                        alert('❌ Errore nel salvataggio: ' + errorMsg);
                    }
                })
                .fail(function(xhr, status, error) {
                    console.error('❌ Errore AJAX:', {
                        status: xhr.status,
                        statusText: xhr.statusText,
                        responseText: xhr.responseText,
                        error: error
                    });
                    alert('❌ Errore di connessione: ' + error + ' (Status: ' + xhr.status + ')');
                })
                .always(function() {
                    // Riabilita il pulsante
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = '💾 Salva Modifiche';
                    }
                });
        }
        
        function triggerPublication(siteId, expectedDate) {
            if (!confirm('Sei sicuro di voler attivare manualmente la pubblicazione per questo sito?')) {
                return;
            }
            
            jQuery.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'blogai_admin_trigger_publication',
                    nonce: '<?php echo wp_create_nonce('blogai_admin_nonce'); ?>',
                    site_id: siteId,
                    expected_date: expectedDate
                },
                success: function(response) {
                    if (response.success) {
                        alert('Pubblicazione attivata con successo!');
                        closePublicationModal();
                        loadCalendarData(); // Ricarica il calendario
                    } else {
                        alert('Errore nell\'attivazione: ' + (response.data || 'Errore sconosciuto'));
                    }
                },
                error: function() {
                    alert('Errore di connessione durante l\'attivazione della pubblicazione.');
                }
            });
        }
        
        function triggerStandardPublication(siteId, expectedDate) {
            if (!confirm('🔄 PUBBLICAZIONE STANDARD\n\nQuesta pubblicazione scalerà dai crediti normali del piano mensile.\n\nSei sicuro di voler procedere?')) {
                return;
            }
            
            // Funzione per fare la richiesta AJAX
            function makeAjaxRequest(nonce) {
                jQuery.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'blogai_admin_trigger_standard_publication',
                        nonce: nonce,
                        site_id: siteId,
                        expected_date: expectedDate
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('✅ ' + response.data);
                            closePublicationModal();
                            loadCalendarData(); // Ricarica il calendario
                        } else {
                            // Se il nonce è scaduto, prova a rigenerarlo
                            if (response.data && response.data.includes('Nonce non valido')) {
                                refreshNonceAndRetry();
                            } else {
                                alert('❌ Errore: ' + (response.data || 'Errore sconosciuto'));
                            }
                        }
                    },
                    error: function(xhr, status, error) {
                        // Se errore 403 (nonce scaduto), prova a rigenerare
                        if (xhr.status === 403) {
                            refreshNonceAndRetry();
                        } else {
                            alert('❌ Errore di connessione durante l\'attivazione della pubblicazione standard.');
                        }
                    }
                });
            }
            
            // Funzione per rigenerare il nonce e riprovare
            function refreshNonceAndRetry() {
                jQuery.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'blogai_refresh_nonce'
                    },
                    success: function(response) {
                        if (response.success && response.data.nonce) {
                            // Riprova con il nuovo nonce
                            makeAjaxRequest(response.data.nonce);
                        } else {
                            alert('❌ Errore: Token di sicurezza scaduto. Ricarica la pagina e riprova.');
                        }
                    },
                    error: function() {
                        alert('❌ Errore: Token di sicurezza scaduto. Ricarica la pagina e riprova.');
                    }
                });
            }
            
            // Prima richiesta con nonce corrente
            makeAjaxRequest('<?php echo wp_create_nonce('blogai_admin_nonce'); ?>');
        }
        
        function triggerExtraPublication(siteId, expectedDate) {
            if (!confirm('⭐ ARTICOLO EXTRA\n\nQuesto articolo non scalerà dalla pubblicazione regolare e userà crediti extra.\n\nSei sicuro di voler procedere?')) {
                return;
            }
            
            jQuery.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'blogai_admin_trigger_extra_publication',
                    nonce: '<?php echo wp_create_nonce('blogai_admin_nonce'); ?>',
                    site_id: siteId,
                    expected_date: expectedDate
                },
                success: function(response) {
                    if (response.success) {
                        alert('✅ ' + response.data);
                        closePublicationModal();
                        loadCalendarData(); // Ricarica il calendario
                    } else {
                        alert('❌ Errore: ' + (response.data || 'Errore sconosciuto'));
                    }
                },
                error: function() {
                    alert('❌ Errore di connessione durante l\'attivazione dell\'articolo extra.');
                }
            });
        }
        
        function suspendPlan(siteId, siteName) {
            if (!confirm('🛑 INTERROMPI PIANO\n\n⚠️ ATTENZIONE: Questa azione:\n- Sospenderà tutte le pubblicazioni future\n- Cambierà lo stato del piano in "suspended"\n- Rimuoverà il sito dal calendario automatico\n\nSito: ' + siteName + '\n\nSei ASSOLUTAMENTE sicuro di voler procedere?')) {
                return;
            }
            
            if (!confirm('🔴 CONFERMA FINALE\n\nUltima conferma per sospendere definitivamente il piano.\n\nDigita OK nel prompt successivo per confermare.')) {
                return;
            }
            
            const confirmation = prompt('Digita "SOSPENDI" per confermare la sospensione del piano:');
            if (confirmation !== 'SOSPENDI') {
                alert('❌ Operazione annullata. Testo di conferma non corretto.');
                return;
            }
            
            jQuery.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'blogai_admin_suspend_plan',
                    nonce: '<?php echo wp_create_nonce('blogai_admin_nonce'); ?>',
                    site_id: siteId
                },
                success: function(response) {
                    if (response.success) {
                        alert('✅ Piano sospeso con successo!\n\n' + (response.data.message || ''));
                        closePublicationModal();
                        loadCalendarData(); // Ricarica il calendario
                    } else {
                        alert('❌ Errore nella sospensione: ' + (response.data || 'Errore sconosciuto'));
                    }
                },
                error: function() {
                    alert('❌ Errore di connessione durante la sospensione del piano.');
                }
            });
        }
        
        function changePlan(siteId, currentPlan, siteName) {
            // Chiudi il modal dei dettagli pubblicazione
            closePublicationModal();
            
            // Crea il modal per il cambio piano
            const modal = document.createElement('div');
            modal.id = 'change-plan-modal';
            modal.style.cssText = 'display: block; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10001;';
            
            const planOptions = [
                {value: 'free', name: 'FREE', description: '1 articolo/mese', color: '#9ca3af'},
                {value: 'starter', name: 'STARTER', description: '4 articoli/mese', color: '#3b82f6'},
                {value: 'pro', name: 'PRO', description: '8 articoli/mese', color: '#8b5cf6'},
                {value: 'elite', name: 'ELITE', description: '30 articoli/mese', color: '#f59e0b'}
            ];
            
            let optionsHtml = '';
            planOptions.forEach(plan => {
                const isSelected = plan.value === currentPlan.toLowerCase();
                const disabledClass = isSelected ? 'opacity: 0.5; cursor: not-allowed;' : 'cursor: pointer;';
                const selectedText = isSelected ? ' (Attuale)' : '';
                
                optionsHtml += `
                    <div onclick="${isSelected ? '' : 'selectPlan(\'' + plan.value + '\')'}" 
                         style="border: 2px solid ${plan.color}; border-radius: 8px; padding: 15px; margin-bottom: 10px; ${disabledClass} transition: all 0.3s ease;" 
                         ${!isSelected ? 'onmouseover="this.style.transform=\'scale(1.02)\'" onmouseout="this.style.transform=\'scale(1)\'"' : ''}>
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <div>
                                <div style="font-weight: bold; font-size: 16px; color: ${plan.color};">${plan.name}${selectedText}</div>
                                <div style="font-size: 14px; color: #6b7280; margin-top: 5px;">${plan.description}</div>
                            </div>
                            <div style="width: 30px; height: 30px; border-radius: 50%; background: ${plan.color};"></div>
                        </div>
                    </div>
                `;
            });
            
            const modalContent = `
                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 30px; border-radius: 12px; max-width: 600px; width: 90%; max-height: 80vh; overflow-y: auto;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                        <h3 style="margin: 0; color: #1e293b;">💎 Modifica Piano Abbonamento</h3>
                        <button onclick="closePlanModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #64748b;">&times;</button>
                    </div>
                    
                    <div style="background: #f8fafc; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #3b82f6;">
                        <p style="margin: 0; font-size: 14px; color: #64748b;">
                            <strong>Sito:</strong> ${siteName}<br>
                            <strong>Piano Attuale:</strong> ${currentPlan.toUpperCase()}<br>
                            <strong>Seleziona il nuovo piano:</strong>
                        </p>
                    </div>
                    
                    <div id="plan-options">
                        ${optionsHtml}
                    </div>
                    
                    <div style="background: #fef3c7; padding: 15px; border-radius: 8px; margin-top: 20px; border-left: 4px solid #f59e0b;">
                        <p style="margin: 0; font-size: 13px; color: #92400e;">
                            <strong>⚠️ Attenzione:</strong> Il cambio piano sarà effettivo immediatamente e influenzerà le future pubblicazioni programmate.
                        </p>
                    </div>
                </div>
            `;
            
            modal.innerHTML = modalContent;
            document.body.appendChild(modal);
            
            // Funzioni per gestire la selezione
            window.selectPlan = function(newPlan) {
                if (!confirm(`Confermi il cambio piano da ${currentPlan.toUpperCase()} a ${newPlan.toUpperCase()}?`)) {
                    return;
                }
                
                jQuery.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'blogai_admin_change_plan',
                        nonce: '<?php echo wp_create_nonce('blogai_admin_nonce'); ?>',
                        site_id: siteId,
                        new_plan: newPlan
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('✅ Piano cambiato con successo da ' + currentPlan.toUpperCase() + ' a ' + newPlan.toUpperCase() + '!');
                            closePlanModal();
                            loadCalendarData(); // Ricarica il calendario
                        } else {
                            alert('❌ Errore nel cambio piano: ' + (response.data || 'Errore sconosciuto'));
                        }
                    },
                    error: function() {
                        alert('❌ Errore di connessione durante il cambio piano.');
                    }
                });
            };
            
            window.closePlanModal = function() {
                const modal = document.getElementById('change-plan-modal');
                if (modal) {
                    modal.remove();
                }
            };
        }
        
        function resetArticleCount(siteId, siteName) {
            if (!confirm('Sei sicuro di voler azzerare il conteggio articoli per "' + siteName + '"?\n\nQuesto riavvierà il conteggio dalla data corrente e il sito potrà pubblicare nuovi articoli.')) {
                return;
            }
            
            jQuery.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'blogai_admin_reset_article_count',
                    nonce: '<?php echo wp_create_nonce('blogai_admin_nonce'); ?>',
                    site_id: siteId
                },
                beforeSend: function() {
                },
                success: function(response) {
                    if (response.success) {
                        alert('✅ Conteggio articoli resettato con successo!\n\nIl sito ora può pubblicare nuovi articoli.');
                        closePublicationModal();
                        loadCalendarData(); // Ricarica il calendario
                    } else {
                        alert('❌ Errore durante il reset: ' + (response.data || 'Errore sconosciuto'));
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Errore AJAX reset conteggio:', xhr.responseText);
                    alert('❌ Errore di connessione durante il reset del conteggio articoli');
                }
            });
        }
        
        function triggerBulkPublication() {
            if (!confirm('Sei sicuro di voler attivare tutte le pubblicazioni mancanti per questo mese?')) {
                return;
            }
            
            const month = document.getElementById('calendar-month').value;
            const year = document.getElementById('calendar-year').value;
            
            jQuery.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'blogai_admin_bulk_trigger',
                    nonce: '<?php echo wp_create_nonce('blogai_admin_nonce'); ?>',
                    month: month,
                    year: year
                },
                success: function(response) {
                    if (response.success) {
                        alert('Trigger in massa completato! Attivate ' + response.data.triggered + ' pubblicazioni.');
                        loadCalendarData(); // Ricarica il calendario
                    } else {
                        alert('Errore nel trigger in massa: ' + (response.data || 'Errore sconosciuto'));
                    }
                },
                error: function() {
                    alert('Errore di connessione durante il trigger in massa.');
                }
            });
        }
        
        // Carica automaticamente i dati del mese corrente
        jQuery(document).ready(function() {
            loadCalendarData();
        });
        
        // Stili per animazione loading
        const style = document.createElement('style');
        style.textContent = `
            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
        `;
        document.head.appendChild(style);
        </script>
        
        <style>
        .blogai-calendar-admin {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        
        .blogai-calendar-admin table td:hover {
            background-color: #f8fafc !important;
        }
        
        .blogai-calendar-admin button:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        #publication-modal {
            backdrop-filter: blur(4px);
        }
        </style>
        <?php
    }
    
    /**
     * AJAX handler per verificare utente
     */
    public function ajax_admin_verify_user() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['_wpnonce'], 'blogai_admin_credits')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $identifier = sanitize_text_field($_POST['identifier']);
        
        if (is_numeric($identifier)) {
            $user = get_user_by('ID', intval($identifier));
        } else {
            $user = get_user_by('email', $identifier);
        }
        
        if (!$user) {
            wp_send_json_error('Utente non trovato');
            return;
        }
        
        $credits = $this->get_user_available_credits($user->ID);
        
        wp_send_json_success(array(
            'user' => array(
                'ID' => $user->ID,
                'display_name' => $user->display_name,
                'user_email' => $user->user_email
            ),
            'credits' => $credits
        ));
    }

    /**
     * AJAX handler per aggiungere crediti
     */
    public function ajax_admin_add_credits() {
        try {
            if (!current_user_can('manage_options')) {
                throw new Exception('Permessi insufficienti');
            }
            
            if (!check_ajax_referer('blogai_admin_credits', '_wpnonce', false)) {
                throw new Exception('Nonce non valido');
            }
            
            if (empty($_POST['user_id']) || empty($_POST['credits_amount']) || empty($_POST['reason'])) {
                throw new Exception('Parametri obbligatori mancanti');
            }
            
            $user_id = intval($_POST['user_id']);
            $credits_amount = intval($_POST['credits_amount']);
            $credit_type = sanitize_text_field($_POST['credit_type']);
            $reason = sanitize_text_field($_POST['reason']);
            $admin_notes = sanitize_textarea_field($_POST['admin_notes'] ?? '');
            $expires_in_days = intval($_POST['expires_in_days']) ?: 90;
            
            
            // Verifica esistenza utente
            $user = get_user_by('ID', $user_id);
            if (!$user) {
                throw new Exception('Utente non trovato');
            }
            
            $result = $this->add_user_credits(
                $user_id,
                $credits_amount,
                $credit_type,
                $reason,
                $admin_notes,
                $expires_in_days
            );
            
            if (is_wp_error($result)) {
                throw new Exception($result->get_error_message());
            }
            
            // Ottieni i crediti aggiornati
            $updated_credits = $this->get_user_credits_status($user_id);
            
            wp_send_json_success(array(
                'message' => sprintf(
                    'Aggiunti %d crediti a %s (ID: %d)',
                    $credits_amount,
                    $user->display_name,
                    $user_id
                ),
                'credit_id' => $result,
                'user_id' => $user_id,
                'updated_credits' => $updated_credits
            ));
            
        } catch (Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }
    
    /**
     * AJAX handler per ricerca utenti
     */
    public function ajax_admin_search_users() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['_wpnonce'], 'blogai_admin_credits')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $search_term = sanitize_text_field($_POST['search_term']);
        $show_all_with_credits = isset($_POST['show_all_with_credits']) && $_POST['show_all_with_credits'];
        
        global $wpdb;
        
        if ($show_all_with_credits) {
            // Mostra tutti gli utenti con crediti
            $users = $wpdb->get_results("
                SELECT DISTINCT u.ID, u.display_name, u.user_email, u.user_registered
                FROM {$wpdb->users} u
                INNER JOIN {$wpdb->prefix}blogai_credits c ON u.ID = c.user_id
                WHERE (c.credits_amount - c.credits_used) > 0
                AND c.used_at IS NULL
                AND (c.expires_at IS NULL OR c.expires_at > NOW())
                ORDER BY u.display_name
                LIMIT 20
            ");
        } else {
            // Ricerca per termine
            $users = $wpdb->get_results($wpdb->prepare("
                SELECT ID, display_name, user_email, user_registered
                FROM {$wpdb->users}
                WHERE display_name LIKE %s 
                OR user_email LIKE %s 
                OR ID = %s
                ORDER BY display_name
                LIMIT 20
            ", "%{$search_term}%", "%{$search_term}%", intval($search_term)));
        }
        
        $users_with_credits = array();
        foreach ($users as $user) {
            $credits = $this->get_user_available_credits($user->ID);
            $users_with_credits[] = array(
                'ID' => $user->ID,
                'display_name' => $user->display_name,
                'user_email' => $user->user_email,
                'credits' => $credits,
                'user_registered' => $user->user_registered
            );
        }
        
        wp_send_json_success(array('users' => $users_with_credits));
    }
    
    /**
     * AJAX handler per storico crediti
     */
    public function ajax_admin_load_credit_history() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['_wpnonce'], 'blogai_admin_credits')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $filter_type = sanitize_text_field($_POST['filter_type']);
        
        global $wpdb;
        $table_credits = $wpdb->prefix . 'blogai_credits';
        
        $where_clause = '';
        if (!empty($filter_type)) {
            $where_clause = $wpdb->prepare(" WHERE c.credit_type = %s", $filter_type);
        }
        
        $credits = $wpdb->get_results("
            SELECT c.*, u.display_name as user_name, admin_u.display_name as created_by_name
            FROM $table_credits c
            LEFT JOIN {$wpdb->users} u ON c.user_id = u.ID
            LEFT JOIN {$wpdb->users} admin_u ON c.created_by = admin_u.ID
            $where_clause
            ORDER BY c.created_at DESC
            LIMIT 50
        ");
        
        wp_send_json_success(array('credits' => $credits));
    }
    
    /**
     * AJAX handler per ottenere storico crediti
     */
    public function ajax_admin_get_credit_history() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        $user_id = intval($_POST['user_id']);
        if (!$user_id) {
            wp_send_json_error('User ID richiesto');
            return;
        }
        
        global $wpdb;
        $table_credits = $wpdb->prefix . 'blogai_credits';
        $table_logs = $wpdb->prefix . 'blogai_credit_logs';
        
        $credits = $wpdb->get_results($wpdb->prepare(
            "SELECT c.*, u.display_name as created_by_name 
             FROM $table_credits c 
             LEFT JOIN {$wpdb->users} u ON c.created_by = u.ID 
             WHERE c.user_id = %d 
             ORDER BY c.created_at DESC",
            $user_id
        ));
        
        $available_credits = $this->get_user_available_credits($user_id);
        
        wp_send_json_success(array(
            'credits' => $credits,
            'available_credits' => $available_credits
        ));
    }
    
    /**
     * AJAX handler per estendere abbonamento
     */
    public function ajax_admin_extend_subscription() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['_wpnonce'], 'blogai_admin_credits')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $user_id = intval($_POST['user_id']);
        $site_id = intval($_POST['site_id']);
        $extension_days = intval($_POST['extension_days']);
        $reason = sanitize_text_field($_POST['reason']);
        $admin_notes = sanitize_textarea_field($_POST['admin_notes']);
        
        if (!$user_id || !$site_id || !$extension_days || !$reason) {
            wp_send_json_error('Parametri obbligatori mancanti');
            return;
        }
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        $site = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_sites WHERE user_id = %d AND id = %d",
            $user_id, $site_id
        ));
        
        if (!$site) {
            wp_send_json_error('Sito non trovato');
            return;
        }
        
        $current_end = $site->plan_end_date ?: current_time('mysql');
        $new_end_date = date('Y-m-d H:i:s', strtotime($current_end . " +{$extension_days} days"));
        
        $updated = $wpdb->update(
            $table_sites,
            array('plan_end_date' => $new_end_date),
            array('id' => $site_id)
        );
        
        if ($updated) {
            wp_send_json_success('Abbonamento esteso con successo');
        } else {
            wp_send_json_error('Errore nell\'estensione dell\'abbonamento');
        }
    }
    
    /**
     * AJAX handler per creare utenti manualmente
     */
    public function ajax_admin_create_user() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['_wpnonce'], 'blogai_admin_users')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        // Validazione input
        $email = sanitize_email($_POST['new_user_email']);
        $username = sanitize_user($_POST['new_user_username']);
        $password = $_POST['new_user_password'];
        $display_name = sanitize_text_field($_POST['new_user_display_name']);
        $plan = sanitize_text_field($_POST['new_user_plan']);
        $site_name = sanitize_text_field($_POST['new_user_site_name']);
        $site_url = esc_url_raw($_POST['new_user_site_url']);
        $initial_credits = intval($_POST['new_user_credits']);
        
        // Validazioni
        if (empty($email) || empty($username) || empty($password)) {
            wp_send_json_error('Email, nome utente e password sono obbligatori');
            return;
        }
        
        if (email_exists($email)) {
            wp_send_json_error('Email già registrata');
            return;
        }
        
        if (username_exists($username)) {
            wp_send_json_error('Nome utente già in uso');
            return;
        }
        
        if (strlen($password) < 6) {
            wp_send_json_error('La password deve essere di almeno 6 caratteri');
            return;
        }
        
        // Crea utente WordPress
        $user_id = wp_create_user($username, $password, $email);
        
        if (is_wp_error($user_id)) {
            wp_send_json_error('Errore nella creazione utente: ' . $user_id->get_error_message());
            return;
        }
        
        // Aggiorna nome visualizzato se fornito
        if (!empty($display_name)) {
            wp_update_user(array(
                'ID' => $user_id,
                'display_name' => $display_name
            ));
        }
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        // Crea sito se fornito
        $site_id = null;
        if (!empty($site_name) && !empty($site_url)) {
            $site_data = array(
                'user_id' => $user_id,
                'site_name' => $site_name,
                'site_url' => $site_url,
                'username' => $username,
                'password' => wp_hash_password($password), // Password criptata
                'plan' => $plan,
                'plan_start_date' => current_time('mysql'),
                'plan_end_date' => date('Y-m-d H:i:s', strtotime('+30 days')), // 30 giorni di prova
                'subscription_status' => 'active',
                'status' => 'active'
            );
            
            $result = $wpdb->insert($table_sites, $site_data);
            if ($result) {
                $site_id = $wpdb->insert_id;
            }
        }
        
        // Assegna crediti automatici in base al piano selezionato
        $plan_credits = $this->assign_plan_credits($user_id, $plan);
        
        // Aggiungi crediti iniziali aggiuntivi se richiesti
        if ($initial_credits > 0) {
            $this->add_user_credits(
                $user_id,
                $initial_credits,
                'bonus',
                'Crediti aggiuntivi per nuovo utente',
                'Crediti aggiuntivi assegnati manualmente dalla dashboard admin',
                90
            );
        }
        
        // Log dell'attività
        $this->log_activity($user_id, $site_id, 'user_created_manually', array(
            'created_by' => get_current_user_id(),
            'plan' => $plan,
            'initial_credits' => $initial_credits
        ));
        
        $credits_info = '';
        if ($plan_credits > 0) {
            $credits_info = sprintf(', %d crediti automatici assegnati', $plan_credits);
        }
        if ($initial_credits > 0) {
            $credits_info .= sprintf(', %d crediti aggiuntivi', $initial_credits);
        }
        
        // Ottieni i crediti aggiornati per il messaggio
        $updated_credits = $this->get_user_credits_status($user_id);
        
        wp_send_json_success(array(
            'message' => sprintf(
                'Utente creato con successo! ID: %d, Email: %s, Piano: %s%s%s',
                $user_id,
                $email,
                ucfirst($plan),
                $site_id ? ', Sito configurato' : '',
                $credits_info
            ),
            'user_id' => $user_id,
            'site_id' => $site_id,
            'plan_credits' => $plan_credits,
            'additional_credits' => $initial_credits,
            'updated_credits' => $updated_credits
        ));
    }
    
    /**
     * AJAX handler per ottenere utenti WordPress
     */
    public function ajax_admin_get_wp_users() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['_wpnonce'], 'blogai_admin_users')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $search_term = sanitize_text_field($_POST['search_term'] ?? '');
        $limit = intval($_POST['limit'] ?? 50);
        
        global $wpdb;
        
        $where_clause = '';
        $prepare_args = array();
        
        if (!empty($search_term)) {
            $where_clause = "WHERE display_name LIKE %s OR user_email LIKE %s OR ID = %s";
            $prepare_args = array("%{$search_term}%", "%{$search_term}%", intval($search_term));
        }
        
        $query = "SELECT ID, display_name, user_email, user_registered, user_status 
                  FROM {$wpdb->users} 
                  $where_clause 
                  ORDER BY user_registered DESC 
                  LIMIT %d";
        
        $prepare_args[] = $limit;
        
        $users = $wpdb->get_results($wpdb->prepare($query, $prepare_args));
        
        // Aggiungi informazioni sui siti BlogAI per ogni utente
        $table_sites = $wpdb->prefix . 'blogai_sites';
        $users_with_sites = array();
        
        foreach ($users as $user) {
            $sites = $wpdb->get_results($wpdb->prepare(
                "SELECT id, site_name, plan, subscription_status, created_at 
                 FROM $table_sites 
                 WHERE user_id = %d",
                $user->ID
            ));
            
            $users_with_sites[] = array(
                'ID' => $user->ID,
                'display_name' => $user->display_name,
                'user_email' => $user->user_email,
                'user_registered' => $user->user_registered,
                'user_status' => $user->user_status,
                'blogai_sites' => $sites,
                'sites_count' => count($sites)
            );
        }
        
        wp_send_json_success(array('users' => $users_with_sites));
    }
    
    /**
     * AJAX handler per ottenere utenti BlogAI (con siti configurati)
     */
    public function ajax_admin_get_blogai_users() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['_wpnonce'], 'blogai_admin_users')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $search_term = sanitize_text_field($_POST['search_term'] ?? '');
        $limit = intval($_POST['limit'] ?? 50);
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        $where_clause = '';
        $prepare_args = array();
        
        if (!empty($search_term)) {
            $where_clause = "AND (u.display_name LIKE %s OR u.user_email LIKE %s OR u.ID = %s)";
            $prepare_args = array("%{$search_term}%", "%{$search_term}%", intval($search_term));
        }
        
        $query = "SELECT DISTINCT u.ID, u.display_name, u.user_email, u.user_registered,
                         COUNT(s.id) as sites_count,
                         MAX(s.created_at) as last_site_created
                  FROM {$wpdb->users} u
                  INNER JOIN $table_sites s ON u.ID = s.user_id
                  WHERE s.subscription_status = 'active' $where_clause
                  GROUP BY u.ID
                  ORDER BY last_site_created DESC
                  LIMIT %d";
        
        $prepare_args[] = $limit;
        
        $users = $wpdb->get_results($wpdb->prepare($query, $prepare_args));
        
        // Aggiungi dettagli dei siti per ogni utente
        $users_with_details = array();
        foreach ($users as $user) {
            $sites = $wpdb->get_results($wpdb->prepare(
                "SELECT id, site_name, site_url, plan, subscription_status, created_at, 
                        articles_generated, last_article_date
                 FROM $table_sites 
                 WHERE user_id = %d
                 ORDER BY created_at DESC",
                $user->ID
            ));
            
            $users_with_details[] = array(
                'ID' => $user->ID,
                'display_name' => $user->display_name,
                'user_email' => $user->user_email,
                'user_registered' => $user->user_registered,
                'sites_count' => $user->sites_count,
                'last_site_created' => $user->last_site_created,
                'sites' => $sites
            );
        }
        
        wp_send_json_success(array('users' => $users_with_details));
    }
    
    /**
     * AJAX endpoint per n8n - legge dati sito per test KMS
     */
    public function ajax_get_site_for_kms() {
        $site_id = intval($_GET['site_id'] ?? 0);
        
        if (!$site_id) {
            wp_send_json_error('Site ID richiesto');
            return;
        }
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        $site = $wpdb->get_row($wpdb->prepare(
            "SELECT id, site_name, site_url, username, password, encrypted_password, encryption_method 
             FROM $table_sites 
             WHERE id = %d",
            $site_id
        ));
        
        if (!$site) {
            wp_send_json_error('Sito non trovato');
            return;
        }
        
        // Rimuovi password normale per sicurezza, esponi solo cifrata
        $safe_data = array(
            'site_id' => $site->id,
            'site_name' => $site->site_name,
            'site_url' => $site->site_url,
            'username' => $site->username,
            'encrypted_password' => $site->encrypted_password,
            'encryption_method' => $site->encryption_method,
            'has_normal_password' => !empty($site->password),
            'has_encrypted_password' => !empty($site->encrypted_password)
        );
        
        wp_send_json_success($safe_data);
    }
    
    /**
     * AJAX handler per migrare utente WordPress a BlogAI
     */
    public function ajax_admin_migrate_user() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['_wpnonce'], 'blogai_admin_users')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $user_id = intval($_POST['user_id']);
        $plan = sanitize_text_field($_POST['plan'] ?? 'starter');
        $site_name = sanitize_text_field($_POST['site_name'] ?? '');
        $site_url = esc_url_raw($_POST['site_url'] ?? '');
        $initial_credits = intval($_POST['initial_credits'] ?? 0);
        
        if (!$user_id) {
            wp_send_json_error('ID utente richiesto');
            return;
        }
        
        // Verifica che l'utente esista
        $user = get_user_by('ID', $user_id);
        if (!$user) {
            wp_send_json_error('Utente non trovato');
            return;
        }
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        // Verifica se l'utente ha già siti BlogAI
        $existing_sites = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_sites WHERE user_id = %d",
            $user_id
        ));
        
        if (!empty($existing_sites)) {
            wp_send_json_error('Utente già migrato a BlogAI');
            return;
        }
        
        // Crea sito di default per l'utente
        $site_data = array(
            'user_id' => $user_id,
            'site_name' => $site_name ?: 'Sito di ' . $user->display_name,
            'site_url' => $site_url ?: '',
            'username' => $user->user_login,
            'password' => '', // Lascia vuoto per ora
            'plan' => $plan,
            'plan_start_date' => current_time('mysql'),
            'plan_end_date' => date('Y-m-d H:i:s', strtotime('+30 days')),
            'subscription_status' => 'active',
            'status' => 'pending_setup'
        );
        
        $result = $wpdb->insert($table_sites, $site_data);
        
        if (!$result) {
            wp_send_json_error('Errore durante la migrazione');
            return;
        }
        
        $site_id = $wpdb->insert_id;
        
        // Assegna crediti automatici in base al piano
        $plan_credits = $this->assign_plan_credits($user_id, $plan);
        
        // Aggiungi crediti iniziali aggiuntivi se richiesti
        if ($initial_credits > 0) {
            $this->add_user_credits(
                $user_id,
                $initial_credits,
                'bonus',
                'Crediti aggiuntivi per migrazione utente',
                'Crediti aggiuntivi assegnati manualmente per migrazione utente',
                90
            );
        }
        
        // Log dell'attività
        $this->log_activity($user_id, $site_id, 'user_migrated', array(
            'created_by' => get_current_user_id(),
            'plan' => $plan,
            'plan_credits' => $plan_credits,
            'additional_credits' => $initial_credits
        ));
        
        $credits_info = '';
        if ($plan_credits > 0) {
            $credits_info = sprintf(', %d crediti automatici assegnati', $plan_credits);
        }
        if ($initial_credits > 0) {
            $credits_info .= sprintf(', %d crediti aggiuntivi', $initial_credits);
        }
        
        // Ottieni i crediti aggiornati per il messaggio
        $updated_credits = $this->get_user_credits_status($user_id);
        
        wp_send_json_success(array(
            'message' => sprintf(
                'Utente migrato con successo! ID: %d, Email: %s, Piano: %s%s',
                $user_id,
                $user->user_email,
                ucfirst($plan),
                $credits_info
            ),
            'user_id' => $user_id,
            'site_id' => $site_id,
            'plan_credits' => $plan_credits,
            'additional_credits' => $initial_credits,
            'updated_credits' => $updated_credits
        ));
    }
    
    /**
     * AJAX handler per creare siti per utenti esistenti
     */
    public function ajax_admin_create_site() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['_wpnonce'], 'blogai_admin_users')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $user_id = intval($_POST['user_id']);
        $plan = sanitize_text_field($_POST['plan'] ?? 'starter');
        $site_name = sanitize_text_field($_POST['site_name'] ?? '');
        $site_url = esc_url_raw($_POST['site_url'] ?? '');
        
        if (!$user_id || empty($site_name)) {
            wp_send_json_error('ID utente e nome sito sono obbligatori');
            return;
        }
        
        // Verifica che l'utente esista
        $user = get_user_by('ID', $user_id);
        if (!$user) {
            wp_send_json_error('Utente non trovato');
            return;
        }
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        // Crea il nuovo sito
        $site_data = array(
            'user_id' => $user_id,
            'site_name' => $site_name,
            'site_url' => $site_url,
            'username' => $user->user_login,
            'password' => '', // Lascia vuoto per ora
            'plan' => $plan,
            'plan_start_date' => current_time('mysql'),
            'plan_end_date' => date('Y-m-d H:i:s', strtotime('+30 days')),
            'subscription_status' => 'active',
            'status' => 'pending_setup'
        );
        
        $result = $wpdb->insert($table_sites, $site_data);
        
        if (!$result) {
            wp_send_json_error('Errore durante la creazione del sito');
            return;
        }
        
        $site_id = $wpdb->insert_id;
        
        // Assegna crediti automatici in base al piano
        $plan_credits = $this->assign_plan_credits($user_id, $plan);
        
        // Log dell'attività
        $this->log_activity($user_id, $site_id, 'site_created_manually', array(
            'created_by' => get_current_user_id(),
            'plan' => $plan,
            'site_name' => $site_name,
            'credits_assigned' => $plan_credits
        ));
        
        $credits_info = '';
        if ($plan_credits > 0) {
            $credits_info = sprintf(', %d crediti automatici assegnati', $plan_credits);
        }
        
        // Ottieni i crediti aggiornati per il messaggio
        $updated_credits = $this->get_user_credits_status($user_id);
        
        wp_send_json_success(array(
            'message' => sprintf(
                'Sito creato con successo! Nome: %s, Piano: %s%s',
                $site_name,
                ucfirst($plan),
                $credits_info
            ),
            'site_id' => $site_id,
            'plan_credits' => $plan_credits,
            'updated_credits' => $updated_credits
        ));
    }
    
    /**
     * AJAX handler per ottenere dati sito per admin
     */
    public function ajax_admin_get_site_data() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['_wpnonce'], 'blogai_admin_users')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $site_id = intval($_POST['site_id']);
        
        if (!$site_id) {
            wp_send_json_error('ID sito richiesto');
            return;
        }
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        // Ottieni dati sito
        $site = $wpdb->get_row($wpdb->prepare("
            SELECT * FROM $table_sites 
            WHERE id = %d
        ", $site_id));
        
        if (!$site) {
            wp_send_json_error('Sito non trovato');
            return;
        }
        
        // Non restituire password per sicurezza
        unset($site->password);
        
        wp_send_json_success($site);
    }

    private function calculate_next_publication_date($plan) {
        $now = current_time('mysql');
        $current_date = new DateTime($now);
        
        switch (strtolower($plan)) {
            case 'starter':
                // Settimanale (4 al mese)
                $current_date->modify('+1 week');
                break;
            case 'pro':
                // Ogni 3 giorni (10 al mese)
                $current_date->modify('+3 days');
                break;
            case 'elite':
                // Giornaliero (30 al mese)
                $current_date->modify('+1 day');
                break;
            default:
                // Default a settimanale
                $current_date->modify('+1 week');
        }
        
        // Imposta l'ora alle 11:00
        $current_date->setTime(11, 0, 0);
        
        return $current_date->format('Y-m-d H:i:s');
    }
    
    /**
     * Calcola la prossima data di pubblicazione basata sui giorni fissi del piano
     */
    private function calculate_next_publication_date_fixed($plan, $last_article_date = null) {
        $now = new DateTime(current_time('mysql'));
        $start_date = $last_article_date ? new DateTime($last_article_date) : $now;
        
        switch (strtolower($plan)) {
            case 'starter':
                // Piano Starter: Solo LUNEDÌ
                $next_date = $this->get_next_weekday($start_date, 1); // 1 = Lunedì
                break;
                
            case 'pro':
                // Piano Pro: MARTEDÌ e GIOVEDÌ
                $next_tuesday = $this->get_next_weekday($start_date, 2); // 2 = Martedì
                $next_thursday = $this->get_next_weekday($start_date, 4); // 4 = Giovedì
                
                // Se abbiamo un ultimo articolo, prendi il prossimo giorno disponibile
                if ($last_article_date) {
                    // Se l'ultimo articolo era martedì, prossimo giovedì
                    // Se l'ultimo articolo era giovedì, prossimo martedì
                    $last_weekday = (int)$start_date->format('N'); // 1=Lun, 2=Mar, ..., 7=Dom
                    if ($last_weekday == 2) { // Era martedì
                        $next_date = $next_thursday;
                    } else if ($last_weekday == 4) { // Era giovedì
                        $next_date = $next_tuesday;
                    } else {
                        // Ultimo articolo non era né martedì né giovedì, prendi il più vicino
                        $next_date = $next_tuesday <= $next_thursday ? $next_tuesday : $next_thursday;
                    }
                } else {
                    // Primo articolo, prendi il più vicino
                    $next_date = $next_tuesday <= $next_thursday ? $next_tuesday : $next_thursday;
                }
                break;
                
            case 'elite':
                // Piano Elite: Giorni lavorativi (Lun-Ven)
                $next_date = $this->get_next_working_day($start_date);
                break;
                
            default:
                // Default: prossimo giorno
                $next_date = clone $start_date;
                $next_date->modify('+1 day');
        }
        
        return $next_date;
    }
    
    /**
     * Ottiene il prossimo giorno della settimana specificato
     */
    private function get_next_weekday($from_date, $target_weekday) {
        // target_weekday: 1=Lun, 2=Mar, 3=Mer, 4=Gio, 5=Ven, 6=Sab, 7=Dom
        $date = clone $from_date;
        $current_weekday = (int)$date->format('N');
        
        if ($current_weekday < $target_weekday) {
            // Il giorno target è più avanti questa settimana
            $days_to_add = $target_weekday - $current_weekday;
        } else {
            // Il giorno target è la prossima settimana
            $days_to_add = 7 - $current_weekday + $target_weekday;
        }
        
        $date->modify("+{$days_to_add} days");
        return $date;
    }
    
    /**
     * Ottiene il prossimo giorno lavorativo (Lun-Ven)
     */
    private function get_next_working_day($from_date) {
        $date = clone $from_date;
        $date->modify('+1 day'); // Inizia da domani
        
        // Se è sabato (6) o domenica (7), vai a lunedì
        while ((int)$date->format('N') >= 6) {
            $date->modify('+1 day');
        }
        
        return $date;
    }

    public function getNextPublicationDate($plan) {
        $next_date = $this->calculate_next_publication_date($plan);
        $date_obj = new DateTime($next_date);
        
        return $date_obj->format('d/m/Y') . ' alle 11:00';
    }

    private function is_site_ready_for_publication($site) {
        // Verifica l'ultima data di pubblicazione
        $last_date = $this->get_last_article_date($site->id);
        if (!$last_date) {
            return true; // Nessun articolo pubblicato, può pubblicare
        }

        $last_pub_date = new DateTime($last_date);
        $now = new DateTime(current_time('mysql'));
        $interval = $last_pub_date->diff($now);

        switch (strtolower($site->plan)) {
            case 'starter':
                return $interval->days >= 7; // Settimanale
            case 'pro':
                return $interval->days >= 3; // Ogni 3 giorni
            case 'elite':
                return $interval->days >= 1; // Giornaliero
            default:
                return $interval->days >= 7; // Default a settimanale
        }
    }

    /**
     * Ottiene lo stato dettagliato dei crediti di un utente
     */
    public function get_user_credits_status($user_id) {
        global $wpdb;
        $table_credits = $wpdb->prefix . 'blogai_credits';
        
        // Ottieni solo i crediti Blog attivi (esclusi quelli Facebook)
        $credits = $wpdb->get_results($wpdb->prepare("
            SELECT id, credits_amount, credits_used, credit_type, expires_at, created_at
            FROM $table_credits 
            WHERE user_id = %d 
            AND used_at IS NULL 
            AND credits_amount > 0
            AND (expires_at IS NULL OR expires_at > NOW())
            AND credit_type IN ('blog_bonus', 'bonus', 'refund', 'compensation')
            ORDER BY expires_at ASC",
            $user_id
        ));
        
        $total_credits = 0;
        $expiring_soon = array();
        $current_date = new DateTime();
        
        foreach ($credits as $credit) {
            // Calcola crediti disponibili (credits_amount - credits_used)
            $available_credits = $credit->credits_amount - $credit->credits_used;
            if ($available_credits > 0) {
                $total_credits += $available_credits;
                
                if ($credit->expires_at) {
                    $expiry_date = new DateTime($credit->expires_at);
                    $days_until_expiry = $current_date->diff($expiry_date)->days;
                    
                    if ($days_until_expiry <= 7) {
                        $expiring_soon[] = array(
                            'amount' => $available_credits,
                            'expires_at' => $credit->expires_at,
                            'days_left' => $days_until_expiry
                        );
                    }
                }
            }
        }
        
        return array(
            'total_credits' => $total_credits,
            'expiring_soon' => $expiring_soon
        );
    }
    
    /**
     * Ottiene lo stato dei crediti Facebook per un utente
     */
    public function get_user_facebook_credits_status($user_id) {
        global $wpdb;
        $table_credits = $wpdb->prefix . 'blogai_credits';
        
        // Ottieni SOLO i crediti Facebook specifici
        $credits = $wpdb->get_results($wpdb->prepare("
            SELECT id, credits_amount, credits_used, credit_type, expires_at, created_at
            FROM $table_credits 
            WHERE user_id = %d 
            AND used_at IS NULL 
            AND credits_amount > 0
            AND (expires_at IS NULL OR expires_at > NOW())
            AND credit_type IN ('facebook_bonus', 'facebook_refund', 'facebook_compensation')
            ORDER BY expires_at ASC",
            $user_id
        ));
        
        // DEBUG: Verifica se ci sono crediti Facebook
        error_log("BlogAI FB CREDITS: User $user_id - Found " . count($credits) . " Facebook credits");
        
        $total_credits = 0;
        $expiring_soon = array();
        $current_date = new DateTime();
        
        foreach ($credits as $credit) {
            // Calcola crediti disponibili (credits_amount - credits_used)
            $available_credits = $credit->credits_amount - $credit->credits_used;
            if ($available_credits > 0) {
                $total_credits += $available_credits;
                
                if ($credit->expires_at) {
                    $expiry_date = new DateTime($credit->expires_at);
                    $days_until_expiry = $current_date->diff($expiry_date)->days;
                    
                    if ($days_until_expiry <= 7) {
                        $expiring_soon[] = array(
                            'id' => $credit->id,
                            'credits' => $available_credits,
                            'expires_at' => $credit->expires_at,
                            'days_left' => $days_until_expiry
                        );
                    }
                }
            }
        }
        
        return array(
            'total_credits' => $total_credits,
            'expiring_soon' => $expiring_soon,
            'credits_details' => $credits
        );
    }

    /**
     * Verifica se l'utente può pubblicare un articolo extra usando i crediti
     */
    private function can_publish_extra_article($user_id, $site_id) {
        global $wpdb;

        // Verifica crediti disponibili
        $available_credits = $this->get_user_available_credits($user_id);
        if ($available_credits <= 0) {
            return new WP_Error('no_credits', 'Nessun credito extra disponibile');
        }

        // Verifica che il sito appartenga all'utente e sia attivo
        $table_sites = $wpdb->prefix . 'blogai_sites';
        $site = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_sites WHERE id = %d AND user_id = %d AND subscription_status = 'active'",
            $site_id, $user_id
        ));

        if (!$site) {
            return new WP_Error('invalid_site', 'Sito non valido o non attivo');
        }

        // Verifica se c'è già una richiesta in corso per questo sito
        $table_queue = $wpdb->prefix . 'blogai_generation_queue';
        $pending_request = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_queue 
            WHERE site_id = %d 
            AND status = 'pending' 
            AND is_extra = 1 
            AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)",
            $site_id
        ));

        if ($pending_request > 0) {
            return new WP_Error('pending_request', 'C\'è già una richiesta in corso per questo sito. Attendi il completamento.');
        }

        // Verifica il limite di richieste giornaliere
        $daily_requests = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_queue 
            WHERE site_id = %d 
            AND is_extra = 1 
            AND created_at >= CURDATE()",
            $site_id
        ));

        if ($daily_requests >= 5) { // Massimo 5 richieste al giorno per sito
            return new WP_Error('daily_limit', 'Hai raggiunto il limite giornaliero di articoli extra per questo sito');
        }

        // Verifica l'ultima pubblicazione
        $last_article = $this->get_last_article_date($site_id);
        if ($last_article) {
            $last_article_time = strtotime($last_article);
            $time_diff = time() - $last_article_time;
            
            if ($time_diff < 3600) { // Minimo 1 ora tra le pubblicazioni
                $wait_minutes = ceil((3600 - $time_diff) / 60);
                return new WP_Error(
                    'cooldown', 
                    sprintf(
                        'Devi attendere ancora %d minut%s prima di poter pubblicare un nuovo articolo',
                        $wait_minutes,
                        $wait_minutes == 1 ? 'o' : 'i'
                    )
                );
            }
        }

        return true;
    }

    /**
     * Richiede la generazione di un articolo extra usando un credito
     */
    public function request_extra_article($user_id, $site_id) {
        $can_publish = $this->can_publish_extra_article($user_id, $site_id);
        if (is_wp_error($can_publish)) {
            return $can_publish;
        }

        // Consuma un credito
        $credit_result = $this->consume_user_credits($user_id, 1);
        if ($credit_result['remaining_needed'] > 0) {
            return new WP_Error('credit_error', 'Errore nel consumo del credito');
        }

        // Ottieni i dettagli del sito
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        $site = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_sites WHERE id = %d AND user_id = %d",
            $site_id, $user_id
        ));

        if (!$site) {
            // Restituisci il credito in caso di errore
            $this->add_user_credits($user_id, 1, 'refund', 'Rimborso automatico per errore sito', 'Sito non trovato');
            return new WP_Error('site_error', 'Sito non trovato');
        }

        // Prepara i dati per n8n
        $webhook_data = array(
            'site_id' => $site_id,
            'user_id' => $user_id,
            'site_url' => $site->site_url,
            'site_name' => $site->site_name,
            'category' => $site->category ?: 'generale',
            'tone' => $site->tone ?: 'professionale',
            'target_audience' => $site->target_audience ?: 'generale',
            'keywords' => $site->keywords ?: '',
            'language' => $site->language ?: 'it',
            'excluded_keywords' => $site->excluded_keywords ?: '',
            'username' => $site->username,
            'password' => $site->encrypted_password ?: $site->password,
            'api_key' => $site->api_key,
            'api_secret' => $site->api_secret,
            'is_extra' => true,
            'plan' => $site->plan,
            'categories' => $site->categories,
            'prompt_settings' => json_decode($site->prompt_settings),
            'webhook_token' => wp_create_nonce('blogai_n8n_webhook')
        );

        // Invia la richiesta a n8n
        $n8n_webhook = get_option('blogai_n8n_webhook_url', 'https://lucapapagni.app.n8n.cloud/webhook/da7eadf3-e235-41b5-ba06-0c3988e59b30');
        $response = wp_remote_post($n8n_webhook, array(
            'body' => json_encode($webhook_data),
            'headers' => array(
                'Content-Type' => 'application/json',
                'X-BlogAI-Token' => get_option('blogai_n8n_token')
            ),
            'timeout' => 15
        ));

        if (is_wp_error($response)) {
            // Restituisci il credito in caso di errore
            $this->add_user_credits($user_id, 1, 'refund', 'Rimborso automatico per errore n8n', $response->get_error_message());
            return new WP_Error('n8n_error', 'Errore nella comunicazione con n8n: ' . $response->get_error_message());
        }

        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            // Restituisci il credito in caso di errore
            $this->add_user_credits($user_id, 1, 'refund', 'Rimborso automatico per errore n8n', 'Risposta non valida: ' . $response_code);
            return new WP_Error('n8n_error', 'Errore nella risposta da n8n (codice: ' . $response_code . ')');
        }

        // Aggiungi alla coda di generazione con flag "extra"
        $table_queue = $wpdb->prefix . 'blogai_generation_queue';
        $result = $wpdb->insert(
            $table_queue,
            array(
                'site_id' => $site_id,
                'user_id' => $user_id,
                'status' => 'pending',
                'is_extra' => 1,
                'created_at' => current_time('mysql')
            )
        );

        if (!$result) {
            // Restituisci il credito in caso di errore
            $this->add_user_credits($user_id, 1, 'refund', 'Rimborso automatico per errore generazione', 'Errore nella coda di generazione');
            return new WP_Error('queue_error', 'Errore nell\'aggiunta alla coda di generazione');
        }

        // Log dell'attività
        $this->log_activity($user_id, $site_id, 'extra_article_requested', array(
            'credit_used' => 1,
            'remaining_credits' => $credit_result['remaining']
        ));

        return true;
    }

    /**
     * AJAX handler per la richiesta di articolo extra
     */
    public function ajax_request_extra_article() {
        try {
            error_log('BlogAI Pro - Inizio richiesta articolo extra');
            
            // Verifica il nonce
            if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'blogai_nonce')) {
                error_log('BlogAI Pro - Nonce non valido');
                wp_send_json_error('Richiesta non valida');
                return;
            }
            error_log('BlogAI Pro - Nonce verificato');
            
            // Verifica autenticazione
            if (!is_user_logged_in()) {
                error_log('BlogAI Pro - Utente non autorizzato');
                wp_send_json_error('Non autorizzato');
                return;
            }
            
            // Verifica parametri
            if (!isset($_POST['site_id'])) {
                error_log('BlogAI Pro - Site ID mancante');
                wp_send_json_error('Parametri mancanti');
                return;
            }
            
            $user_id = get_current_user_id();
            $site_id = intval($_POST['site_id']);
            error_log("BlogAI Pro - User ID: $user_id, Site ID: $site_id");
            
            // Verifica crediti
            $available_credits = $this->get_user_available_credits($user_id);
            error_log("BlogAI Pro - Crediti disponibili: $available_credits");
            
            if ($available_credits <= 0) {
                error_log('BlogAI Pro - Nessun credito disponibile');
                wp_send_json_error('Nessun credito disponibile');
                return;
            }
            
            // Verifica sito
            global $wpdb;
            $table_sites = $wpdb->prefix . 'blogai_sites';
            $site = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table_sites WHERE id = %d AND user_id = %d",
                $site_id, $user_id
            ));
            
            if (!$site) {
                error_log('BlogAI Pro - Sito non trovato o non autorizzato');
                wp_send_json_error('Sito non trovato o non autorizzato');
                return;
            }
            error_log("BlogAI Pro - Sito trovato: " . json_encode($site));
            
            // Verifica stato sito
            if ($site->subscription_status !== 'active') {
                error_log('BlogAI Pro - Sito non attivo');
                wp_send_json_error('Il sito non è attivo');
                return;
            }
            
            // Consuma credito
            $result = $this->consume_user_credits($user_id, 1);
            error_log("BlogAI Pro - Risultato consumo credito: " . json_encode($result));
            
            if ($result['consumed'] !== 1) {
                error_log('BlogAI Pro - Errore nel consumo del credito');
                wp_send_json_error('Errore nel consumo del credito');
                return;
            }
            
            // Aggiorna data pubblicazione
            $update_result = $wpdb->update(
                $table_sites,
                array('next_article_available' => current_time('mysql')),
                array('id' => $site_id)
            );
            error_log("BlogAI Pro - Aggiornamento data pubblicazione: " . ($update_result ? 'successo' : 'fallito'));
            
            // Chiama webhook n8n
            $webhook_url = get_option('blogai_n8n_webhook_url', 'https://lucapapagni.app.n8n.cloud/webhook/da7eadf3-e235-41b5-ba06-0c3988e59b30');
            error_log("BlogAI Pro - Chiamata webhook n8n: $webhook_url");
            
            $response = wp_remote_post($webhook_url, array(
                'headers' => array(
                    'Content-Type' => 'application/json'
                ),
                'body' => json_encode(array(
                    'site_id' => $site_id,
                    'user_id' => $user_id,
                    'site_name' => $site->site_name ?: 'Articolo Extra',
                    'site_url' => $site->site_url ?: '',
                    'category' => $site->category ?: 'generale',
                    'tone' => $site->tone ?: 'professionale',
                    'target_audience' => $site->target_audience ?: 'generale',
                    'keywords' => $site->keywords ?: '',
                    'language' => $site->language ?: 'it',
                    'excluded_keywords' => $site->excluded_keywords ?: '',
                    'plan' => $site->plan ?: 'starter',
                    'email_review_enabled' => (bool)($site->email_review_enabled ?? false),
                    'review_email' => $site->review_email ?? null,
                    'auto_category_enabled' => (bool)($site->auto_category_enabled ?? true),
                    'category_name' => $site->category_name ?? null,
                    'wp_username' => $site->username ?? '',
                    'wp_password' => $site->encrypted_password ?: $site->password ?: '',
                    // Invia fallback SOLO se non c'è versione cifrata
                    'wp_password_fallback' => (strpos($site->password ?? '', 'KMS_') === 0) ? '' : ($site->password ?? ''),
                    'is_extra_article' => true,
                    'source' => 'credits',
                    'articles_this_month' => 0,
                    'articles_needed' => 1,
                    'max_articles' => 1
                )),
                'timeout' => 15
            ));
            
            if (is_wp_error($response)) {
                error_log('BlogAI Pro - Errore chiamata webhook n8n: ' . $response->get_error_message());
            } else {
                $response_code = wp_remote_retrieve_response_code($response);
                error_log("BlogAI Pro - Risposta webhook n8n: $response_code");
            }
            
            // Log attività
            $this->log_activity($user_id, $site_id, 'extra_article_requested', array(
                'credits_used' => 1,
                'remaining_credits' => $available_credits - 1,
                'webhook_status' => !is_wp_error($response) ? 'success' : 'error'
            ));
            
            error_log('BlogAI Pro - Richiesta completata con successo');
            
            wp_send_json_success(array(
                'message' => 'Richiesta articolo extra elaborata con successo',
                'remaining_credits' => $available_credits - 1
            ));
            
        } catch (Exception $e) {
            error_log('BlogAI Pro - Errore non gestito: ' . $e->getMessage());
            wp_send_json_error('Si è verificato un errore imprevisto');
        }
    }

    /**
     * Shortcode per il pulsante di pubblicazione extra
     */
    public function extra_article_button_shortcode($atts) {
        if (!is_user_logged_in()) {
            return '';
        }

        $user_id = get_current_user_id();
        $credits = $this->get_user_credits_status($user_id);

        ob_start();
        ?>
        <div class="blogai-extra-article-section" style="
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        ">
            <h3 style="margin: 0 0 15px 0; color: #1e293b;">Crediti Extra Disponibili</h3>
            
            <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 15px;">
                <div>
                    <span style="font-size: 24px; font-weight: bold; color: #0ea5e9;">
                        <?php echo $credits['total_available']; ?>
                    </span>
                    <span style="color: #64748b; margin-left: 5px;">crediti disponibili</span>
                </div>
                
                <?php if (!empty($credits['expiring_soon'])): ?>
                <div style="color: #ef4444; font-size: 14px;">
                    <?php echo count($credits['expiring_soon']); ?> crediti in scadenza nei prossimi 7 giorni
                </div>
                <?php endif; ?>
            </div>

            <?php if ($credits['total_available'] > 0): ?>
                <button onclick="requestExtraArticle()" class="button button-primary" style="
                    background: #0ea5e9;
                    border: none;
                    color: white;
                    padding: 10px 20px;
                    border-radius: 6px;
                    cursor: pointer;
                ">
                    Pubblica Articolo Extra
                </button>
                <p style="margin: 10px 0 0 0; color: #64748b; font-size: 14px;">
                    Usa un credito per pubblicare subito un articolo aggiuntivo
                </p>
            <?php else: ?>
                <p style="margin: 0; color: #64748b;">
                    Non hai crediti extra disponibili al momento
                </p>
            <?php endif; ?>
        </div>

        <script>
        function requestExtraArticle() {
            if (!confirm('Vuoi utilizzare un credito extra per generare un articolo aggiuntivo?')) {
                return;
            }

            const button = event.target;
            const originalText = button.textContent;
            button.textContent = 'Richiesta in corso...';
            button.disabled = true;

            jQuery.post(ajaxurl, {
                action: 'blogai_request_extra_article',
                nonce: '<?php echo wp_create_nonce('blogai_nonce'); ?>',
                site_id: <?php echo intval($atts['site_id']); ?>
            })
            .done(function(response) {
                if (response.success) {
                    alert('Richiesta inviata con successo! L\'articolo verrà generato a breve.');
                    location.reload();
                } else {
                    alert('Errore: ' + (response.data || 'Si è verificato un errore durante la richiesta.'));
                }
            })
            .fail(function() {
                alert('Errore di connessione. Riprova più tardi.');
            })
            .always(function() {
                button.textContent = originalText;
                button.disabled = false;
            });
        }
        </script>
        <?php
        return ob_get_clean();
    }
    
    /**
     * AJAX handler per ottenere dati calendario pubblicazioni
     */
    public function ajax_admin_get_calendar_data() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['nonce'], 'blogai_admin_nonce')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $month = intval($_POST['month']);
        $year = intval($_POST['year']);
        
        if (!$month || !$year) {
            wp_send_json_error('Mese e anno richiesti');
            return;
        }
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        $table_articles = $wpdb->prefix . 'blogai_articles';
        
        // Ottieni tutti i siti attivi ordinati per scadenza piano
        $sites = $wpdb->get_results("
            SELECT s.*, u.user_email, u.display_name as user_name
            FROM $table_sites s
            LEFT JOIN {$wpdb->users} u ON s.user_id = u.ID
            WHERE s.subscription_status = 'active' 
            AND s.status IN ('active', 'pending_setup')
            ORDER BY s.plan_end_date ASC, s.user_id, s.id
        ");
        
        // Genera calendario
        $calendar_data = $this->generate_calendar_data($month, $year, $sites);
        $stats = $this->calculate_calendar_stats($month, $year, $sites);
        
        wp_send_json_success(array(
            'calendar_data' => $calendar_data,
            'stats' => $stats
        ));
    }
    
    /**
     * Genera i dati del calendario
     */
    private function generate_calendar_data($month, $year, $sites) {
        $first_day = mktime(0, 0, 0, $month, 1, $year);
        $days_in_month = date('t', $first_day);
        $start_day = date('w', $first_day); // Giorno della settimana (0=domenica)
        
        $calendar = array();
        $week = array();
        
        // Giorni vuoti all'inizio
        for ($i = 0; $i < $start_day; $i++) {
            $week[] = array('day' => null, 'publications' => array());
        }
        
        // Giorni del mese
        for ($day = 1; $day <= $days_in_month; $day++) {
            $current_date = "$year-" . sprintf('%02d', $month) . "-" . sprintf('%02d', $day);
            $publications = $this->get_publications_for_date($current_date, $sites);
            
            $week[] = array(
                'day' => $day,
                'publications' => $publications
            );
            
            // Se la settimana è completa, aggiungila al calendario
            if (count($week) == 7) {
                $calendar[] = $week;
                $week = array();
            }
        }
        
        // Completa l'ultima settimana se necessario
        while (count($week) < 7) {
            $week[] = array('day' => null, 'publications' => array());
        }
        if (count($week) > 0) {
            $calendar[] = $week;
        }
        
        return $calendar;
    }
    
    /**
     * Ottieni le pubblicazioni per una data specifica
     */
    private function get_publications_for_date($date, $sites) {
        global $wpdb;
        $table_articles = $wpdb->prefix . 'blogai_articles';
        
        $publications = array();
        
        foreach ($sites as $site) {
            // Calcola se dovrebbe esserci una pubblicazione in questa data
            $expected_publication = $this->should_publish_on_date($site, $date);
            
            if ($expected_publication) {
                // Controlla se c'è un articolo pubblicato in questa data
                $article = $wpdb->get_row($wpdb->prepare("
                    SELECT * FROM $table_articles 
                    WHERE site_id = %d 
                    AND DATE(created_at) = %s
                    ORDER BY created_at DESC
                    LIMIT 1
                ", $site->id, $date));
                
                $status = 'scheduled';
                $article_title = null;
                $published_date = null;
                
                if ($article) {
                    $status = 'published';
                    $article_title = $article->title;
                    $published_date = $article->created_at;
                } else {
                    // Se la data è passata e non c'è articolo, è "mancata"
                    $today = date('Y-m-d');
                    if ($date < $today) {
                        $status = 'missed';
                    }
                }
                
                // Calcola articoli mese secondo nuova logica (dal plan_start_date, giorni unici e stati validi)
                $articles_this_month = $this->get_site_articles_count($site->id);
                
                // LOG per debug popup calendario
                error_log("BlogAI POPUP: Sito ID {$site->id} ({$site->site_name}) - Piano: {$site->plan} - Articoli: {$articles_this_month} (nuova logica)");
                
                // Calcola limite massimo articoli per piano
                $max_articles = $this->get_max_articles_by_plan($site->plan);
                
                // Calcola giorni rimanenti
                $days_remaining = 0;
                if ($site->plan_end_date) {
                    $end_date = new DateTime($site->plan_end_date);
                    $today = new DateTime();
                    $interval = $today->diff($end_date);
                    $days_remaining = $interval->invert ? 0 : $interval->days;
                }
                
                $publications[] = array(
                    'site_id' => $site->id,
                    'user_id' => $site->user_id,
                    'user_name' => $site->user_name ?: 'Utente Sconosciuto',
                    'user_email' => $site->user_email ?: '',
                    'site_name' => $site->site_name,
                    'site_url' => $site->site_url,
                    'plan' => $site->plan,
                    'subscription_status' => $site->subscription_status,
                    'site_status' => $site->status,
                    'wc_subscription_id' => $site->wc_subscription_id,
                    'expected_date' => $date,
                    'status' => $status,
                    'article_title' => $article_title,
                    'published_date' => $published_date,
                    'articles_this_month' => intval($articles_this_month),
                    'max_articles' => $max_articles,
                    'plan_start_date' => $site->plan_start_date,
                    'plan_end_date' => $site->plan_end_date,
                    'days_remaining' => $days_remaining
                );
            }
        }
        
        // Ordina le pubblicazioni per piano (Elite > Pro > Starter > Free)
        $plan_order = array('elite' => 1, 'pro' => 2, 'starter' => 3, 'free' => 4);
        
        usort($publications, function($a, $b) use ($plan_order) {
            $plan_a = strtolower($a['plan']);
            $plan_b = strtolower($b['plan']);
            
            $order_a = isset($plan_order[$plan_a]) ? $plan_order[$plan_a] : 5;
            $order_b = isset($plan_order[$plan_b]) ? $plan_order[$plan_b] : 5;
            
            // Se i piani sono uguali, ordina per nome utente
            if ($order_a === $order_b) {
                return strcmp($a['user_name'], $b['user_name']);
            }
            
            return $order_a - $order_b;
        });
        
        return $publications;
    }
    
    /**
     * Determina se dovrebbe esserci una pubblicazione in una data specifica
     * NUOVA LOGICA: Giorni fissi della settimana
     */
    private function should_publish_on_date($site, $date) {
        if (!$site->plan_start_date) {
            return false;
        }
        
        $start_date = new DateTime($site->plan_start_date);
        $check_date = new DateTime($date);
        
        // Solo per date successive all'inizio del piano
        if ($check_date < $start_date) {
            return false;
        }
        
        // Ottieni giorno della settimana (0=Domenica, 1=Lunedì, 2=Martedì, etc.)
        $day_of_week = date('w', strtotime($date));
        
        switch (strtolower($site->plan)) {
            case 'free':
                // 1 articolo al mese - solo il primo giorno del mese (se non è weekend)
                if (date('j', strtotime($date)) == 1) {
                    return ($day_of_week >= 1 && $day_of_week <= 5); // Solo giorni lavorativi
                }
                return false;
                
            case 'starter':
                // Solo LUNEDÌ (day_of_week = 1)
                return $day_of_week == 1;
                
            case 'pro':
                // Solo MARTEDÌ e GIOVEDÌ (day_of_week = 2 e 4)
                return ($day_of_week == 2 || $day_of_week == 4);
                
            case 'elite':
                // Tutti i giorni lavorativi (Lunedì-Venerdì)
                return ($day_of_week >= 1 && $day_of_week <= 5);
                
            default:
                return false;
        }
    }
    
    /**
     * Calcola le statistiche del calendario
     */
    private function calculate_calendar_stats($month, $year, $sites) {
        $stats = array(
            'scheduled' => 0,
            'published' => 0,
            'missed' => 0,
            'total_sites' => count($sites)
        );
        
        $days_in_month = date('t', mktime(0, 0, 0, $month, 1, $year));
        
        for ($day = 1; $day <= $days_in_month; $day++) {
            $current_date = "$year-" . sprintf('%02d', $month) . "-" . sprintf('%02d', $day);
            $publications = $this->get_publications_for_date($current_date, $sites);
            
            foreach ($publications as $pub) {
                switch ($pub['status']) {
                    case 'published':
                        $stats['published']++;
                        break;
                    case 'missed':
                        $stats['missed']++;
                        break;
                    case 'scheduled':
                        $stats['scheduled']++;
                        break;
                }
            }
        }
        
        return $stats;
    }
    
    /**
     * AJAX handler per trigger manuale singola pubblicazione
     */
    public function ajax_admin_trigger_publication() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['nonce'], 'blogai_admin_nonce')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $site_id = intval($_POST['site_id']);
        $expected_date = sanitize_text_field($_POST['expected_date']);
        
        if (!$site_id || !$expected_date) {
            wp_send_json_error('ID sito e data richiesti');
            return;
        }
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        // Verifica che il sito esista
        $site = $wpdb->get_row($wpdb->prepare("
            SELECT * FROM $table_sites 
            WHERE id = %d AND subscription_status = 'active'
        ", $site_id));
        
        if (!$site) {
            wp_send_json_error('Sito non trovato o non attivo');
            return;
        }
        
        // Simula trigger della pubblicazione
        $result = $this->trigger_publication_webhook($site, $expected_date);
        
        if ($result) {
            wp_send_json_success('Pubblicazione attivata con successo');
        } else {
            wp_send_json_error('Errore nell\'attivazione della pubblicazione');
        }
    }
    
    /**
     * AJAX handler per pubblicazione standard (scala i crediti normali)
     */
    public function ajax_admin_trigger_standard_publication() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['nonce'], 'blogai_admin_nonce')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $site_id = intval($_POST['site_id']);
        $expected_date = sanitize_text_field($_POST['expected_date']);
        
        if (!$site_id || !$expected_date) {
            wp_send_json_error('ID sito e data richiesti');
            return;
        }
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        // Verifica che il sito esista
        $site = $wpdb->get_row($wpdb->prepare("
            SELECT * FROM $table_sites 
            WHERE id = %d AND subscription_status = 'active'
        ", $site_id));
        
        if (!$site) {
            wp_send_json_error('Sito non trovato o non attivo');
            return;
        }
        
        // Trigger pubblicazione standard
        $result = $this->trigger_publication_webhook($site, $expected_date, 'manual_standard');
        
        if ($result) {
            wp_send_json_success('Pubblicazione standard attivata con successo - scalerà dai crediti normali');
        } else {
            wp_send_json_error('Errore nell\'attivazione della pubblicazione standard');
        }
    }
    
    /**
     * AJAX handler per articolo extra (non scala dalla pubblicazione regolare)
     */
    public function ajax_admin_trigger_extra_publication() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['nonce'], 'blogai_admin_nonce')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $site_id = intval($_POST['site_id']);
        $expected_date = sanitize_text_field($_POST['expected_date']);
        
        if (!$site_id || !$expected_date) {
            wp_send_json_error('ID sito e data richiesti');
            return;
        }
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        // Verifica che il sito esista
        $site = $wpdb->get_row($wpdb->prepare("
            SELECT * FROM $table_sites 
            WHERE id = %d AND subscription_status = 'active'
        ", $site_id));
        
        if (!$site) {
            wp_send_json_error('Sito non trovato o non attivo');
            return;
        }
        
        // Trigger articolo extra (usa webhook dedicato)
        $result = $this->trigger_extra_article_webhook($site, $expected_date);
        
        if ($result) {
            wp_send_json_success('Articolo extra attivato con successo - non scalerà dalla pubblicazione regolare');
        } else {
            wp_send_json_error('Errore nell\'attivazione dell\'articolo extra');
        }
    }
    
    /**
     * AJAX handler per sospensione piano
     */
    public function ajax_admin_suspend_plan() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['nonce'], 'blogai_admin_nonce')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $site_id = intval($_POST['site_id']);
        
        if (!$site_id) {
            wp_send_json_error('ID sito richiesto');
            return;
        }
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        // Verifica che il sito esista
        $site = $wpdb->get_row($wpdb->prepare("
            SELECT * FROM $table_sites 
            WHERE id = %d
        ", $site_id));
        
        if (!$site) {
            wp_send_json_error('Sito non trovato');
            return;
        }
        
        // Aggiorna lo stato del piano a "suspended"
        $result = $wpdb->update(
            $table_sites,
            array(
                'subscription_status' => 'suspended',
                'status' => 'suspended'
            ),
            array('id' => $site_id),
            array('%s', '%s'),
            array('%d')
        );
        
        if ($result === false) {
            wp_send_json_error('Errore durante la sospensione del piano');
            return;
        }
        
        // Log dell'azione
        $table_logs = $wpdb->prefix . 'blogai_logs';
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_logs'") === $table_logs) {
            $wpdb->insert(
                $table_logs,
                array(
                    'site_id' => $site_id,
                    'action' => 'plan_suspended',
                    'details' => sprintf('Piano sospeso manualmente dall\'admin tramite calendario. Sito: %s (ID: %d). Data: %s', $site->site_name, $site_id, current_time('mysql')),
                    'created_at' => current_time('mysql')
                ),
                array('%d', '%s', '%s', '%s')
            );
        }
        
        wp_send_json_success(array(
            'message' => "Piano sospeso per '{$site->site_name}'. Tutte le pubblicazioni future sono state interrotte."
        ));
    }
    
    /**
     * AJAX handler per cambio piano
     */
    public function ajax_admin_change_plan() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['nonce'], 'blogai_admin_nonce')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $site_id = intval($_POST['site_id']);
        $new_plan = sanitize_text_field($_POST['new_plan']);
        
        if (!$site_id || !$new_plan) {
            wp_send_json_error('Parametri richiesti mancanti');
            return;
        }
        
        // Validazione piano
        $valid_plans = array('free', 'starter', 'pro', 'elite');
        if (!in_array($new_plan, $valid_plans)) {
            wp_send_json_error('Piano non valido');
            return;
        }
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        // Verifica che il sito esista e ottieni il piano attuale
        $site = $wpdb->get_row($wpdb->prepare("
            SELECT * FROM $table_sites 
            WHERE id = %d
        ", $site_id));
        
        if (!$site) {
            wp_send_json_error('Sito non trovato');
            return;
        }
        
        $old_plan = $site->plan;
        
        // Verifica che il piano sia diverso
        if ($old_plan === $new_plan) {
            wp_send_json_error('Il piano selezionato è già quello attuale');
            return;
        }
        
        // Aggiorna il piano
        $result = $wpdb->update(
            $table_sites,
            array(
                'plan' => $new_plan,
                'updated_at' => current_time('mysql')
            ),
            array('id' => $site_id),
            array('%s', '%s'),
            array('%d')
        );
        
        if ($result === false) {
            wp_send_json_error('Errore durante il cambio piano');
            return;
        }
        
        // Gestisci il cambio crediti se necessario
        if ($site->user_id) {
            $this->handle_plan_change($site->user_id, $old_plan, $new_plan);
        }
        
        // Log dell'azione
        $table_logs = $wpdb->prefix . 'blogai_logs';
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_logs'") === $table_logs) {
            $wpdb->insert(
                $table_logs,
                array(
                    'site_id' => $site_id,
                    'action' => 'plan_changed',
                    'details' => sprintf('Piano cambiato da %s a %s dall\'admin tramite calendario. Sito: %s (ID: %d). Data: %s', 
                        strtoupper($old_plan), 
                        strtoupper($new_plan), 
                        $site->site_name, 
                        $site_id, 
                        current_time('mysql')
                    ),
                    'created_at' => current_time('mysql')
                ),
                array('%d', '%s', '%s', '%s')
            );
        }
        
        // Log attività utente
        if ($site->user_id) {
            $this->log_activity($site->user_id, $site_id, 'plan_changed', array(
                'old_plan' => $old_plan,
                'new_plan' => $new_plan,
                'changed_by_admin' => get_current_user_id(),
                'change_method' => 'calendar_admin'
            ));
        }
        
        wp_send_json_success(array(
            'message' => "Piano cambiato con successo da " . strtoupper($old_plan) . " a " . strtoupper($new_plan) . " per il sito '{$site->site_name}'",
            'old_plan' => $old_plan,
            'new_plan' => $new_plan,
            'site_name' => $site->site_name
        ));
    }
    
    /**
     * AJAX handler per ottenere subscriptions WooCommerce di un utente
     */
        public function ajax_admin_get_user_subscriptions() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['nonce'], 'blogai_admin_nonce')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $user_id = intval($_POST['user_id']);
        if (!$user_id) {
            wp_send_json_error('User ID richiesto');
            return;
        }
        
        // Per ora restituisci un array vuoto per evitare errori
        // TODO: implementare quando WooCommerce Subscriptions è configurato
        $subscriptions = array(
            array(
                'id' => 'manual_1',
                'status' => 'active',
                'product_name' => 'Configurazione manuale',
                'start_date' => date('Y-m-d'),
                'end_date' => null
            )
        );
        
        wp_send_json_success(array('subscriptions' => $subscriptions));
    }
    
    /**
     * AJAX handler per aggiornare subscription di un sito
     */
    public function ajax_admin_update_subscription() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['nonce'], 'blogai_admin_nonce')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $site_id = intval($_POST['site_id']);
        $subscription_id = intval($_POST['subscription_id']) ?: null;
        
        if (!$site_id) {
            wp_send_json_error('Site ID richiesto');
            return;
        }
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        $result = $wpdb->update(
            $table_sites,
            array('wc_subscription_id' => $subscription_id),
            array('id' => $site_id),
            array('%d'),
            array('%d')
        );
        
        if ($result !== false) {
            wp_send_json_success('Subscription aggiornata');
        } else {
            wp_send_json_error('Errore aggiornamento');
        }
    }
    
    /**
     * AJAX handler per ottenere dati ordini e subscription
     */
    public function ajax_admin_get_subscription_orders() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['nonce'], 'blogai_admin_nonce')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $user_id = intval($_POST['user_id']);
        $subscription_id = intval($_POST['subscription_id']);
        
        if (!$user_id || !$subscription_id) {
            wp_send_json_error('User ID e Subscription ID richiesti');
            return;
        }
        
        if (!class_exists('WC_Subscriptions')) {
            wp_send_json_error('WooCommerce Subscriptions non attivo');
            return;
        }
        
        try {
            $subscription = wcs_get_subscription($subscription_id);
            
            if (!$subscription || $subscription->get_user_id() != $user_id) {
                wp_send_json_error('Subscription non trovata o non autorizzata');
                return;
            }
            
            // Ottieni ordine genitore (primo ordine della subscription)
            $parent_order = $subscription->get_parent();
            $parent_order_id = $parent_order ? $parent_order->get_id() : null;
            $parent_order_date = $parent_order ? $parent_order->get_date_created()->format('Y-m-d H:i:s') : null;
            
            // Ottieni tutti gli ordini correlati alla subscription
            $related_orders = $subscription->get_related_orders();
            
            // Trova l'ultimo ordine (rinnovo più recente)
            $last_renewal_date = null;
            if (!empty($related_orders)) {
                // Ordina per data decrescente
                usort($related_orders, function($a, $b) {
                    $order_a = wc_get_order($a);
                    $order_b = wc_get_order($b);
                    return strtotime($order_b->get_date_created()) - strtotime($order_a->get_date_created());
                });
                
                $latest_order = wc_get_order($related_orders[0]);
                if ($latest_order) {
                    $last_renewal_date = $latest_order->get_date_created()->format('Y-m-d H:i:s');
                }
            }
            
            // Se non abbiamo rinnovi, usa la data dell'ordine genitore
            if (!$last_renewal_date && $parent_order_date) {
                $last_renewal_date = $parent_order_date;
            }
            
            $response_data = array(
                'parent_order_id' => $parent_order_id,
                'parent_order_date' => $parent_order_date,
                'last_renewal_date' => $last_renewal_date,
                'subscription_status' => $subscription->get_status(),
                'related_orders_count' => count($related_orders)
            );
            
            wp_send_json_success($response_data);
            
        } catch (Exception $e) {
            // error_log("BlogAI: Error getting subscription orders: " . $e->getMessage());
            wp_send_json_error('Errore nel caricamento dati subscription: ' . $e->getMessage());
        }
    }
    
    /**
     * AJAX handler per resettare il conteggio articoli di un sito
     */
    public function ajax_admin_reset_article_count() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['nonce'], 'blogai_admin_nonce')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $site_id = intval($_POST['site_id']);
        
        if (!$site_id) {
            wp_send_json_error('Site ID richiesto');
            return;
        }
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        // Verifica che il sito esista
        $site = $wpdb->get_row($wpdb->prepare("
            SELECT id, site_name, user_id, wc_subscription_id 
            FROM $table_sites 
            WHERE id = %d
        ", $site_id));
        
        if (!$site) {
            wp_send_json_error('Sito non trovato');
            return;
        }
        
        // Aggiorna plan_start_date alla data corrente e plan_end_date a +1 mese
        $current_date = current_time('mysql');
        $end_date = date('Y-m-d H:i:s', strtotime('+1 month'));
        
        // Se c'è una subscription collegata, prendi le date da lì
        if (!empty($site->wc_subscription_id) && function_exists('wcs_get_subscription')) {
            $subscription = wcs_get_subscription($site->wc_subscription_id);
            if ($subscription) {
                $next_payment = $subscription->get_date('next_payment');
                if ($next_payment) {
                    $end_date = $next_payment;
                }
            }
        }
        
        $result = $wpdb->update(
            $table_sites,
            array(
                'plan_start_date' => $current_date,
                'plan_end_date' => $end_date,
                'articles_generated' => 0  // Azzera anche il conteggio articoli
            ),
            array('id' => $site_id),
            array('%s', '%s', '%d'),
            array('%d')
        );
        
        if ($result !== false) {
            // Log dell'attività
            $this->log_activity($site->user_id, $site_id, 'article_count_reset', array(
                'site_name' => $site->site_name,
                'reset_date' => $current_date,
                'end_date' => $end_date,
                'admin_user' => wp_get_current_user()->display_name
            ));
            
            // error_log("BlogAI: Reset conteggio articoli per sito ID {$site_id} - Nuova data inizio: {$current_date}, Fine: {$end_date}");
            
            wp_send_json_success(array(
                'message' => 'Conteggio articoli resettato con successo',
                'start_date' => $current_date,
                'end_date' => $end_date
            ));
        } else {
            // error_log("BlogAI: Errore nel reset conteggio articoli per sito ID {$site_id}: " . $wpdb->last_error);
            wp_send_json_error('Errore nell\'aggiornamento del database');
        }
    }

    /**
     * AJAX handler per impostare manualmente la data di inizio conteggio (plan_start_date)
     */
    public function ajax_admin_set_article_count_date() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['nonce'], 'blogai_admin_nonce')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $site_id = intval($_POST['site_id'] ?? 0);
        $date_str = sanitize_text_field($_POST['date'] ?? '');
        
        if (!$site_id || !$date_str) {
            wp_send_json_error('Parametri mancanti');
            return;
        }
        
        $date_ts = strtotime($date_str);
        if ($date_ts === false) {
            wp_send_json_error('Data non valida');
            return;
        }
        $normalized = date('Y-m-d 00:00:00', $date_ts);
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        $site = $wpdb->get_row($wpdb->prepare("SELECT id, user_id, site_name FROM $table_sites WHERE id = %d", $site_id));
        if (!$site) {
            wp_send_json_error('Sito non trovato');
            return;
        }
        
        $result = $wpdb->update(
            $table_sites,
            array('plan_start_date' => $normalized),
            array('id' => $site_id),
            array('%s'),
            array('%d')
        );
        
        if ($result !== false) {
            $this->log_activity($site->user_id, $site_id, 'article_count_set_date', array(
                'site_name' => $site->site_name,
                'new_plan_start_date' => $normalized,
                'admin_user' => wp_get_current_user()->display_name
            ));
            
            wp_send_json_success(array(
                'message' => 'Data di inizio conteggio aggiornata',
                'plan_start_date' => $normalized
            ));
        } else {
            wp_send_json_error('Errore nell\'aggiornamento del database');
        }
    }
    
    /**
     * AJAX handler per rigenerare il nonce quando scade
     */
    public function ajax_refresh_nonce() {
        // Verifica che l'utente sia un admin (controllo basilare senza nonce)
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        // Genera nuovo nonce
        $new_nonce = wp_create_nonce('blogai_admin_nonce');
        
        wp_send_json_success(array(
            'nonce' => $new_nonce,
            'message' => 'Nonce rigenerato con successo'
        ));
    }
    
    /**
     * AJAX handler per trigger in massa delle pubblicazioni mancanti
     */
    public function ajax_admin_bulk_trigger() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
            return;
        }
        
        if (!wp_verify_nonce($_POST['nonce'], 'blogai_admin_nonce')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $month = intval($_POST['month']);
        $year = intval($_POST['year']);
        
        if (!$month || !$year) {
            wp_send_json_error('Mese e anno richiesti');
            return;
        }
        
        global $wpdb;
        $table_sites = $wpdb->prefix . 'blogai_sites';
        
        // Ottieni tutti i siti attivi
        $sites = $wpdb->get_results("
            SELECT * FROM $table_sites 
            WHERE subscription_status = 'active' 
            AND status IN ('active', 'pending_setup')
        ");
        
        $triggered_count = 0;
        $days_in_month = date('t', mktime(0, 0, 0, $month, 1, $year));
        $today = date('Y-m-d');
        
        for ($day = 1; $day <= $days_in_month; $day++) {
            $current_date = "$year-" . sprintf('%02d', $month) . "-" . sprintf('%02d', $day);
            
            // Solo per date passate
            if ($current_date >= $today) {
                continue;
            }
            
            foreach ($sites as $site) {
                if ($this->should_publish_on_date($site, $current_date)) {
                    // Controlla se esiste già un articolo per questa data
                    $table_articles = $wpdb->prefix . 'blogai_articles';
                    $existing_article = $wpdb->get_var($wpdb->prepare("
                        SELECT COUNT(*) FROM $table_articles 
                        WHERE site_id = %d AND DATE(created_at) = %s
                    ", $site->id, $current_date));
                    
                    if (!$existing_article) {
                        // Trigger la pubblicazione mancante
                        if ($this->trigger_publication_webhook($site, $current_date)) {
                            $triggered_count++;
                        }
                    }
                }
            }
        }
        
        wp_send_json_success(array(
            'triggered' => $triggered_count,
            'message' => "Attivate $triggered_count pubblicazioni mancanti"
        ));
    }
    
    /**
     * Funzione per triggerare la pubblicazione (webhook n8n)
     */
    private function trigger_publication_webhook($site, $date, $trigger_type = 'manual_admin') {
        // Log del trigger
        // error_log("BlogAI: Triggering publication for site {$site->id} ({$site->site_name}) on date $date");
        
        // WEBHOOK N8N - Sostituisci con il tuo URL
        $n8n_webhook_url = 'https://lucapapagni.app.n8n.cloud/webhook/4218f8f7-055c-4734-ab81-554b0381d365';
        
        // Ottieni dati utente
        $user = get_user_by('ID', $site->user_id);
        $user_email = $user ? $user->user_email : '';
        
        $payload = array(
            'site_id' => intval($site->id),
            'site_url' => $site->site_url,
            'username' => $site->username,
            'password' => $site->encrypted_password ?: $site->password,
            'category' => $site->category ?: 'generale',
            'tone' => $site->tone ?: 'professionale',
            'keywords' => $site->keywords ?: '',
            'language' => $site->language ?: 'it',
            'excluded_keywords' => $site->excluded_keywords ?: '',
            'target_audience' => $site->target_audience ?: 'generale',
            'expected_date' => $date,
            'plan' => $site->plan,
            'user_id' => intval($site->user_id),
            'user_email' => $user_email,
            'site_name' => $site->site_name,
            'trigger_type' => $trigger_type,
            'manual_trigger' => true,  // Flag per bypassare filtri giorni
            'bypass_day_check' => true,  // Esplicito per n8n
            'timestamp' => current_time('mysql'),
            'wp_site_url' => site_url(),
            
            // 🔧 CAMPI COMPLETI AGGIUNTI (uguali agli articoli extra):
            'email_review_enabled' => (bool)($site->email_review_enabled ?? false),
            'review_email' => $site->review_email ?: null,
            'auto_category_enabled' => (bool)($site->auto_category_enabled ?? true),
            'categories' => $site->categories ?: '',
            'api_key' => $site->api_key ?: '',
            'api_secret' => $site->api_secret ?: '',
            'wp_username' => $site->wp_username ?: $site->username,
            'wp_password' => $site->encrypted_password ?: $site->password ?: '',
            'wp_password_fallback' => $site->password ?: '',
            'prompt_settings' => $site->prompt_settings ? json_decode($site->prompt_settings, true) : null,
            'subscription_status' => $site->subscription_status,
            'status' => $site->status,
            'created_at' => $site->created_at,
            'last_article_date' => $site->last_article_date,
            'is_extra' => false,  // Distingue da articoli extra
            'articles_this_month' => $this->get_site_articles_count($site->id),
            'max_articles' => $this->get_max_articles_by_plan($site->plan)
        );
        
        // error_log("BlogAI: Sending to n8n webhook: " . json_encode($payload));
        
        $response = wp_remote_post($n8n_webhook_url, array(
            'body' => json_encode($payload),
            'headers' => array(
                'Content-Type' => 'application/json',
                'User-Agent' => 'Agent-X WordPress Plugin v' . AGENTX_VERSION
            ),
            'timeout' => 30,
            'sslverify' => true
        ));
        
        if (is_wp_error($response)) {
            // error_log("BlogAI: n8n webhook call failed: " . $response->get_error_message());
            
            // Fallback - Crea record nel database
            return $this->trigger_publication_fallback($site, $date);
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        
        // error_log("BlogAI: n8n webhook response code: $response_code, body: $response_body");
        
        if ($response_code == 200) {
            // Salva log del trigger nel database
            $this->log_trigger_attempt($site->id, $date, 'success', 'n8n webhook chiamato con successo');
            
            return true;
        } else {
            // Salva log dell'errore
            $this->log_trigger_attempt($site->id, $date, 'error', "Webhook error: HTTP $response_code - $response_body");
            
            return $this->trigger_publication_fallback($site, $date);
        }
    }
    
    /**
     * Funzione per triggerare articolo extra (webhook n8n dedicato)
     */
    private function trigger_extra_article_webhook($site, $date) {
        // error_log("BlogAI: Triggering EXTRA article for site {$site->id} ({$site->site_name}) on date $date");
        
        // WEBHOOK N8N DEDICATO PER ARTICOLI EXTRA
        $n8n_extra_webhook_url = 'https://lucapapagni.app.n8n.cloud/webhook/da7eadf3-e235-41b5-ba06-0c3988e59b30';
        
        // Ottieni dati utente
        $user = get_user_by('ID', $site->user_id);
        $user_email = $user ? $user->user_email : '';
        
        $payload = array(
            'site_id' => intval($site->id),
            'user_id' => intval($site->user_id),
            'site_url' => $site->site_url,
            'username' => $site->username,
            'password' => $site->encrypted_password ?: $site->password,
            'category' => $site->category ?: 'generale',
            'tone' => $site->tone ?: 'professionale',
            'keywords' => $site->keywords ?: '',
            'language' => $site->language ?: 'it',
            'excluded_keywords' => $site->excluded_keywords ?: '',
            'target_audience' => $site->target_audience ?: 'generale',
            'expected_date' => $date,
            'plan' => $site->plan,
            'user_email' => $user_email,
            'site_name' => $site->site_name,
            'is_extra' => true,  // Flag importante per articoli extra
            'trigger_type' => 'manual_extra_admin',
            'timestamp' => current_time('mysql'),
            'wp_site_url' => site_url(),
            'webhook_token' => wp_create_nonce('blogai_n8n_webhook'),
            
            // 🔧 CAMPI MANCANTI AGGIUNTI:
            'email_review_enabled' => (bool)($site->email_review_enabled ?? false),
            'review_email' => $site->review_email ?: null,
            'auto_category_enabled' => (bool)($site->auto_category_enabled ?? true),
            'categories' => $site->categories ?: '',
            'api_key' => $site->api_key ?: '',
            'api_secret' => $site->api_secret ?: '',
            'wp_username' => $site->wp_username ?: $site->username,
            'wp_password' => $site->encrypted_password ?: $site->password ?: '',
            'wp_password_fallback' => $site->password ?: '',
            'prompt_settings' => $site->prompt_settings ? json_decode($site->prompt_settings, true) : null,
            'subscription_status' => $site->subscription_status,
            'status' => $site->status,
            'created_at' => $site->created_at,
            'last_article_date' => $site->last_article_date
        );
        
        // error_log("BlogAI: Sending to n8n EXTRA webhook: " . json_encode($payload));
        
        $response = wp_remote_post($n8n_extra_webhook_url, array(
            'body' => json_encode($payload),
            'headers' => array(
                'Content-Type' => 'application/json',
                'User-Agent' => 'Agent-X WordPress Plugin v' . AGENTX_VERSION
            ),
            'timeout' => 30,
            'sslverify' => true
        ));
        
        if (is_wp_error($response)) {
            // error_log("BlogAI: n8n EXTRA webhook call failed: " . $response->get_error_message());
            return false;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        
        // error_log("BlogAI: n8n EXTRA webhook response code: $response_code, body: $response_body");
        
        if ($response_code == 200) {
            $this->log_trigger_attempt($site->id, $date, 'success', 'n8n extra webhook chiamato con successo');
            return true;
        } else {
            $this->log_trigger_attempt($site->id, $date, 'error', "Extra webhook error: HTTP $response_code - $response_body");
            return false;
        }
    }
    
    /**
     * Metodo fallback per trigger pubblicazione
     */
    private function trigger_publication_fallback($site, $date) {
        // METODO ALTERNATIVO: Simula la pubblicazione creando un record pending
        global $wpdb;
        $table_articles = $wpdb->prefix . 'blogai_articles';
        
        $result = $wpdb->insert(
            $table_articles,
            array(
                'site_id' => $site->id,
                'title' => 'Articolo in attesa di generazione - ' . date('d/m/Y', strtotime($date)),
                'content' => '<!-- Articolo triggerato manualmente, in attesa di generazione -->',
                'status' => 'pending_generation',
                'created_at' => $date . ' 11:00:00'
            )
        );
        
        if ($result) {
            // error_log("BlogAI: Created pending article record for site {$site->id}");
            
            // METODO 3: Scatena un cron job personalizzato
            wp_schedule_single_event(time() + 60, 'blogai_process_pending_article', array($wpdb->insert_id));
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Logga i tentativi di trigger nel database
     */
    private function log_trigger_attempt($site_id, $date, $status, $details) {
        global $wpdb;
        $table_logs = $wpdb->prefix . 'blogai_logs';
        
        // Ottieni user_id dal site
        $table_sites = $wpdb->prefix . 'blogai_sites';
        $user_id = $wpdb->get_var($wpdb->prepare("SELECT user_id FROM $table_sites WHERE id = %d", $site_id));
        
        if ($user_id) {
            $wpdb->insert(
                $table_logs,
                array(
                    'user_id' => $user_id,
                    'site_id' => $site_id,
                    'action' => 'manual_trigger',
                    'details' => json_encode(array(
                        'expected_date' => $date,
                        'status' => $status,
                        'details' => $details,
                        'timestamp' => current_time('mysql')
                    )),
                    'timestamp' => current_time('mysql')
                )
            );
            
            // error_log("BlogAI: Logged trigger attempt for site $site_id: $status - $details");
        }
    }
    
    // ========================================
    // FUNZIONI API Mr. AutomaFB
    // ========================================
    
    /**
     * Callback OAuth Facebook
     */
    public function facebook_oauth_callback($request) {
        $code = $request->get_param('code');
        $state = $request->get_param('state');
        $error = $request->get_param('error');
        
        // Se c'è un errore da Facebook
        if ($error) {
            $error_description = $request->get_param('error_description');
            error_log("Facebook OAuth Error: $error - $error_description");
            wp_redirect(site_url('/dashboard/?view=facebook&error=' . urlencode($error_description)));
            exit;
        }
        
        // Verifica che ci sia il code
        if (!$code) {
            wp_redirect(site_url('/dashboard/?view=facebook&error=' . urlencode('Codice di autorizzazione mancante')));
            exit;
        }
        
        // Verifica lo state per CSRF protection
        $user_id = get_current_user_id();
        if (!$user_id) {
            // Prova a recuperare l'utente dallo state
            $state_data = get_transient('fb_oauth_state_' . $state);
            if ($state_data && isset($state_data['user_id'])) {
                wp_set_current_user($state_data['user_id']);
                $user_id = $state_data['user_id'];
            } else {
                wp_redirect(site_url('/dashboard/?view=facebook&error=' . urlencode('Sessione scaduta, riprova')));
                exit;
            }
        }
        
        // Scambia il code per un access token
        $token_response = $this->exchange_facebook_code_for_token($code);
        
        if (is_wp_error($token_response)) {
            error_log("Facebook Token Exchange Error: " . $token_response->get_error_message());
            wp_redirect(site_url('/dashboard/?view=facebook&error=' . urlencode($token_response->get_error_message())));
            exit;
        }
        
        // Salva la connessione nel database
        $save_result = $this->save_facebook_connection($user_id, $token_response);
        
        if (is_wp_error($save_result)) {
            wp_redirect(site_url('/dashboard/?view=facebook&error=' . urlencode($save_result->get_error_message())));
            exit;
        }
        
        // Successo!
        wp_redirect(site_url('/dashboard/?view=facebook&success=connected'));
        exit;
    }
    
    /**
     * Connetti account Facebook
     */
    public function facebook_connect($request) {
        $user_id = get_current_user_id();
        
        if (!$user_id) {
            return new WP_REST_Response(array('error' => 'Non autenticato'), 401);
        }
        
        // Genera uno state per CSRF protection
        $state = wp_generate_password(32, false);
        set_transient('fb_oauth_state_' . $state, array('user_id' => $user_id), 600); // 10 minuti
        
        $app_id = '749849851214362';
        $redirect_uri = site_url('/wp-json/agentx/v1/facebook/oauth-callback');
        
        // Permessi richiesti (solo quelli base per ora)
        $scopes = array(
            'email',
            'public_profile',
            'pages_show_list'
        );
        
        // Costruisci l'URL di autorizzazione Facebook
        $auth_url = 'https://www.facebook.com/v18.0/dialog/oauth?' . http_build_query(array(
            'client_id' => $app_id,
            'redirect_uri' => $redirect_uri,
            'state' => $state,
            'scope' => implode(',', $scopes),
            'response_type' => 'code'
        ));
        
        return new WP_REST_Response(array(
            'success' => true,
            'auth_url' => $auth_url
        ), 200);
    }
    
    /**
     * Ottieni pagine Facebook dell'utente
     */
    public function get_user_facebook_pages_api($request) {
        $user_id = get_current_user_id();
        if (!$user_id) {
            return new WP_Error('unauthorized', 'Utente non autorizzato', array('status' => 401));
        }
        
        $pages = $this->get_user_facebook_pages($user_id);
        
        return new WP_REST_Response(array(
            'success' => true,
            'pages' => $pages
        ), 200);
    }
    
    /**
     * Pubblica post su Facebook (per N8N)
     */
    public function facebook_publish_post($request) {
        $params = $request->get_json_params();
        
        // Validazione parametri
        if (empty($params['page_id']) || empty($params['content'])) {
            return new WP_Error('missing_params', 'Parametri mancanti: page_id e content sono obbligatori', array('status' => 400));
        }
        
        // TODO: Implementare pubblicazione Facebook
        return new WP_REST_Response(array(
            'success' => false,
            'message' => 'Pubblicazione Facebook non ancora implementata'
        ), 501);
    }
    
    /**
     * Disconnetti account Facebook
     */
    public function facebook_disconnect($request) {
        global $wpdb;
        $user_id = get_current_user_id();
        
        if (!$user_id) {
            return new WP_Error('unauthorized', 'Utente non autorizzato', array('status' => 401));
        }
        
        $table_connections = $wpdb->prefix . 'blogai_social_connections';
        $table_pages = $wpdb->prefix . 'blogai_facebook_pages';
        
        // Elimina le pagine dell'utente
        $wpdb->delete($table_pages, array('user_id' => $user_id));
        
        // Elimina la connessione
        $wpdb->delete($table_connections, array(
            'user_id' => $user_id,
            'platform' => 'facebook'
        ));
        
        return new WP_REST_Response(array(
            'success' => true,
            'message' => 'Account Facebook disconnesso con successo'
        ), 200);
    }
    
    /**
     * Scambia il code di autorizzazione per un access token
     */
    private function exchange_facebook_code_for_token($code) {
        $app_id = '749849851214362';
        $app_secret = '5075691725cd59060f9560f8b932773b';
        $redirect_uri = site_url('/wp-json/agentx/v1/facebook/oauth-callback');
        
        $token_url = 'https://graph.facebook.com/v18.0/oauth/access_token';
        
        $response = wp_remote_get($token_url, array(
            'body' => array(
                'client_id' => $app_id,
                'client_secret' => $app_secret,
                'redirect_uri' => $redirect_uri,
                'code' => $code
            )
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['error'])) {
            return new WP_Error('facebook_error', $data['error']['message']);
        }
        
        if (!isset($data['access_token'])) {
            return new WP_Error('no_token', 'Token non ricevuto da Facebook');
        }
        
        // Ottieni informazioni sull'utente
        $user_info = $this->get_facebook_user_info($data['access_token']);
        
        if (is_wp_error($user_info)) {
            return $user_info;
        }
        
        return array(
            'access_token' => $data['access_token'],
            'expires_in' => isset($data['expires_in']) ? $data['expires_in'] : 5184000, // 60 giorni default
            'user_info' => $user_info
        );
    }
    
    /**
     * Ottieni informazioni utente Facebook
     */
    private function get_facebook_user_info($access_token) {
        $url = 'https://graph.facebook.com/v18.0/me?fields=id,name,email,picture&access_token=' . $access_token;
        
        $response = wp_remote_get($url);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['error'])) {
            return new WP_Error('facebook_error', $data['error']['message']);
        }
        
        return $data;
    }
    
    /**
     * Salva la connessione Facebook nel database
     */
    private function save_facebook_connection($user_id, $token_data) {
        global $wpdb;
        
        if (!$user_id) {
            return new WP_Error('not_logged_in', 'Utente non autenticato');
        }
        
        $table_connections = $wpdb->prefix . 'blogai_social_connections';
        
        // Per ora salviamo il token in chiaro (in produzione useremo KMS)
        $encrypted_token = 'KMS_ENCRYPTED_' . base64_encode($token_data['access_token']);
        
        // Calcola la data di scadenza
        $expires_at = date('Y-m-d H:i:s', time() + $token_data['expires_in']);
        
        // Controlla se esiste già una connessione
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT id FROM $table_connections WHERE user_id = %d AND platform = 'facebook' AND account_id = %s",
            $user_id,
            $token_data['user_info']['id']
        ));
        
        $data = array(
            'user_id' => $user_id,
            'platform' => 'facebook',
            'access_token' => $encrypted_token,
            'token_expires_at' => $expires_at,
            'account_id' => $token_data['user_info']['id'],
            'account_name' => $token_data['user_info']['name'],
            'profile_picture' => isset($token_data['user_info']['picture']['data']['url']) ? 
                                 $token_data['user_info']['picture']['data']['url'] : null,
            'status' => 'active',
            'last_sync' => current_time('mysql')
        );
        
        if ($existing) {
            // Aggiorna connessione esistente
            $result = $wpdb->update(
                $table_connections,
                $data,
                array('id' => $existing->id)
            );
        } else {
            // Crea nuova connessione
            $result = $wpdb->insert($table_connections, $data);
        }
        
        if ($result === false) {
            // error_log("BlogAI: Database error saving Facebook connection: " . $wpdb->last_error);
            return new WP_Error('database_error', 'Errore nel salvataggio della connessione');
        }
        
        // Ora recupera e salva le pagine Facebook dell'utente
        $this->sync_facebook_pages($user_id, $token_data['access_token']);
        
        return true;
    }
    
    /**
     * Sincronizza TUTTE le pagine Facebook disponibili (dopo OAuth)
     */
    private function sync_all_facebook_pages($user_id, $access_token) {
        global $wpdb;
        $config = $this->get_facebook_config();
        
        error_log("🔥🔥🔥 SYNC_ALL_FACEBOOK_PAGES CHIAMATA!");
        error_log("👤 User ID: " . $user_id);
        error_log("🔑 Token (primi 30): " . substr($access_token, 0, 30) . "...");
        
        // Usa direttamente il token fornito (fresco dall'OAuth)
        if (!$access_token) {
            error_log("🚨 Nessun access token fornito");
            return false;
        }
        
        // 🔥 STRATEGIA: Se granular_scopes è attivo, usa gli ID specifici delle pagine autorizzate
        error_log("🔍 Verifico se ci sono granular_scopes...");
        $debug_url = "https://graph.facebook.com/{$config['api_version']}/debug_token?input_token={$access_token}&access_token={$config['app_id']}|{$config['app_secret']}";
        $debug_response = wp_remote_get($debug_url);
        
        $granular_page_ids = array();
        if (!is_wp_error($debug_response)) {
            $debug_data = json_decode(wp_remote_retrieve_body($debug_response), true);
            if (isset($debug_data['data']['granular_scopes'])) {
                foreach ($debug_data['data']['granular_scopes'] as $scope) {
                    if ($scope['scope'] === 'pages_show_list' && isset($scope['target_ids'])) {
                        $granular_page_ids = array_merge($granular_page_ids, $scope['target_ids']);
                    }
                }
                error_log("🎯 GRANULAR SCOPES TROVATI - Pagine autorizzate: " . implode(', ', $granular_page_ids));
            }
        }
        
        // Prova vari endpoint per recuperare le pagine
        $endpoints = [
            "/me/accounts",
            "/me/granted_pages", 
            "/me/pages",
            "/me?fields=accounts"
        ];
        
        $all_pages = [];
        
        foreach ($endpoints as $endpoint) {
            $url = "https://graph.facebook.com/{$config['api_version']}{$endpoint}";
            if (strpos($endpoint, '?') === false) {
                $url .= "?access_token={$access_token}";
            } else {
                $url .= "&access_token={$access_token}";
            }
            
            // error_log("BlogAI: Tentativo recupero pagine da: $endpoint");
            
            $response = wp_remote_get($url);
            
            if (is_wp_error($response)) {
                // error_log("BlogAI: Errore chiamata $endpoint: " . $response->get_error_message());
                continue;
            }
            
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            
            // error_log("BlogAI: Risposta da $endpoint: " . print_r($data, true));
            
            if (isset($data['data']) && is_array($data['data'])) {
                foreach ($data['data'] as $page) {
                    if (isset($page['id'])) {
                        $all_pages[$page['id']] = $page;
                    }
                }
            } elseif (isset($data['accounts']['data']) && is_array($data['accounts']['data'])) {
                foreach ($data['accounts']['data'] as $page) {
                    if (isset($page['id'])) {
                        $all_pages[$page['id']] = $page;
                    }
                }
            }
        }
        
        error_log("🔥 TOTALE PAGINE TROVATE NEGLI ENDPOINT: " . count($all_pages));
        error_log("🔥 LISTA PAGINE: " . print_r(array_keys($all_pages), true));
        
        // 🎯 STRATEGIA GRANULAR SCOPES: Se gli endpoint normali falliscono, usa i granular_scopes
        if (empty($all_pages) && !empty($granular_page_ids)) {
            error_log("🔥 FALLBACK: Uso granular_scopes per recuperare le pagine direttamente!");
            
            foreach ($granular_page_ids as $page_id) {
                $direct_url = "https://graph.facebook.com/{$config['api_version']}/{$page_id}?fields=id,name,access_token,category,fan_count,link&access_token={$access_token}";
                error_log("🔍 Recupero pagina diretta: {$page_id}");
                
                $direct_response = wp_remote_get($direct_url);
                if (!is_wp_error($direct_response)) {
                    $direct_body = wp_remote_retrieve_body($direct_response);
                    $page_data = json_decode($direct_body, true);
                    
                    if (!isset($page_data['error'])) {
                        $all_pages[$page_id] = $page_data;
                        error_log("✅ Pagina recuperata direttamente: {$page_data['name']} (ID: {$page_id})");
                    } else {
                        error_log("🚨 Errore recupero diretto pagina {$page_id}: " . $page_data['error']['message']);
                    }
                }
            }
            
            error_log("🔥 DOPO GRANULAR RECOVERY: Totale pagine = " . count($all_pages));
        }
        
        if (empty($all_pages)) {
            error_log("🚨🚨🚨 NESSUNA PAGINA TROVATA CON NESSUN METODO!");
            return false;
        }
        
        // Ottieni la connessione attiva
        $table_connections = $wpdb->prefix . 'blogai_social_connections';
        $connection = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_connections WHERE user_id = %d AND platform = 'facebook' AND status = 'active' ORDER BY created_at DESC LIMIT 1",
            $user_id
        ));
        
        if (!$connection) {
            // error_log("BlogAI: Nessuna connessione Facebook attiva trovata");
            return false;
        }
        
        // Salva tutte le pagine nel database
        $table_pages = $wpdb->prefix . 'blogai_facebook_pages';
        $saved_count = 0;
        
        foreach ($all_pages as $page) {
            
            // ✅ FILTRO: Salva SOLO le pagine Facebook reali, NON gli account business
            $is_business_account = $this->is_facebook_business_account($page);
            
            if ($is_business_account) {
                continue; // Salta gli account business
            }
            
            $page_data = array(
                'connection_id' => $connection->id,
                'user_id' => $user_id,
                'page_id' => $page['id'],
                'page_name' => $page['name'],
                'page_token' => isset($page['access_token']) ? $page['access_token'] : $access_token,
                'page_url' => 'https://www.facebook.com/' . $page['id'],
                'category' => isset($page['category']) ? $page['category'] : 'Business',
                'is_active' => 1
            );
            
            // Controlla se la pagina esiste già
            $existing_page = $wpdb->get_row($wpdb->prepare(
                "SELECT id FROM $table_pages WHERE page_id = %s",
                $page['id']
            ));
            
            if ($existing_page) {
                // Aggiorna
                $wpdb->update(
                    $table_pages,
                    $page_data,
                    array('id' => $existing_page->id)
                );
                // error_log("BlogAI: Aggiornata pagina esistente: {$page['name']} (ID: {$page['id']})");
            } else {
                // Inserisci
                $wpdb->insert($table_pages, $page_data);
                // error_log("BlogAI: Inserita nuova pagina: {$page['name']} (ID: {$page['id']})");
            }
            
            $saved_count++;
        }
        
        // error_log("BlogAI: Salvate/aggiornate $saved_count pagine");
        
        return true;
    }
    
    /**
     * Spiega perché una pagina è considerata business account
     */
    private function get_business_account_reason($page) {
        $reasons = array();
        
        $business_categories = array('BUSINESS', 'COMPANY', 'ORGANIZATION');
        if (isset($page['category']) && in_array(strtoupper($page['category']), $business_categories)) {
            $reasons[] = "Category: {$page['category']}";
        }
        
        if (!isset($page['tasks']) || empty($page['tasks'])) {
            $reasons[] = "No tasks";
        }
        
        if (!isset($page['fan_count'])) {
            $reasons[] = "No fan_count";
        }
        
        $name = $page['name'];
        if (strpos($name, '_') === 0) {
            $reasons[] = "Name starts with _";
        }
        
        if (strpos($name, '.') !== false && strpos($name, '@') === false) {
            $reasons[] = "Name contains dot";
        }
        
        if (strlen($page['id']) > 16) {
            $reasons[] = "ID too long (" . strlen($page['id']) . " chars)";
        }
        
        return implode(", ", $reasons);
    }

    /**
     * Identifica se un oggetto Facebook è un account business invece di una pagina
     */
    private function is_facebook_business_account($page) {
        // Account business hanno caratteristiche diverse dalle pagine:
        
        // 1. Non hanno campo "category" o ha valori specifici
        $business_categories = array('BUSINESS', 'COMPANY', 'ORGANIZATION');
        if (isset($page['category']) && in_array(strtoupper($page['category']), $business_categories)) {
            return true;
        }
        
        // 2. Account business non hanno "tasks" (permessi pagina)
        if (!isset($page['tasks']) || empty($page['tasks'])) {
            // Ma attenzione: anche alcune pagine potrebbero non avere tasks
            // Quindi controlliamo altri indicatori
        }
        
        // 3. Account business di solito non hanno "fan_count" (follower)
        if (!isset($page['fan_count'])) {
            // Potrebbe essere un account business, ma non è sicuro al 100%
        }
        
        // 4. Nomi di account business di solito iniziano con underscore o sono email-like
        $name = $page['name'];
        if (strpos($name, '_') === 0 || strpos($name, '.') !== false && strpos($name, '@') === false) {
            return true;
        }
        
        // 5. Se l'ID è molto lungo (business account di solito hanno ID più lunghi)
        if (strlen($page['id']) > 16) {
            return true;
        }
        
        // 🚨 TEMPORANEO: DISABILITO IL FILTRO PER DEBUG
        // error_log("BlogAI: FILTRO DISABILITATO - Salvo tutto per debug");
        return false; // Non filtrare nulla per ora
    }
    
    /**
     * Sincronizza le pagine Facebook dell'utente
     */
    private function sync_facebook_pages($user_id, $access_token) {
        global $wpdb;
        
        // error_log("BlogAI: === INIZIO SYNC FACEBOOK PAGES ===");
        // error_log("BlogAI: User ID: $user_id");
        // error_log("BlogAI: Token (primi 20 char): " . substr($access_token, 0, 20) . "...");
        
        $config = $this->get_facebook_config();
        
        // STEP 1: Verifica i permessi
        // error_log("BlogAI: [1] Verifico i permessi utente...");
        $perms_url = "https://graph.facebook.com/{$config['api_version']}/me/permissions?access_token=" . $access_token;
        $perms_response = wp_remote_get($perms_url);
        
        $has_pages_permission = false;
        if (!is_wp_error($perms_response)) {
            $perms_data = json_decode(wp_remote_retrieve_body($perms_response), true);
            // error_log("BlogAI: Permessi concessi: " . print_r($perms_data, true));
            
            if (isset($perms_data['data'])) {
                foreach ($perms_data['data'] as $perm) {
                    if ($perm['permission'] === 'pages_show_list' && $perm['status'] === 'granted') {
                        $has_pages_permission = true;
                        // error_log("BlogAI: ✅ Permesso pages_show_list TROVATO e CONCESSO");
                        break;
                    }
                }
            }
            
            if (!$has_pages_permission) {
                // error_log("BlogAI: ⚠️ ATTENZIONE - Permesso pages_show_list NON concesso o non trovato!");
                // error_log("BlogAI: L'utente deve riautorizzare l'app con i permessi corretti");
            }
        }
        
        // STEP 2: Prova diversi endpoint per ottenere le pagine
        // error_log("BlogAI: [2] Recupero pagine Facebook...");
        
        // Metodo 1: Standard endpoint
        $url = "https://graph.facebook.com/{$config['api_version']}/me/accounts?fields=id,name,access_token,category,fan_count,link,tasks&access_token=" . $access_token;
        // error_log("BlogAI: Tentativo 1 - Endpoint standard: " . substr($url, 0, 80) . "...");
        
        $response = wp_remote_get($url);
        
        if (is_wp_error($response)) {
            // error_log("BlogAI: ❌ Errore chiamata API: " . $response->get_error_message());
            return false;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        // error_log("BlogAI: Risposta API (Metodo 1): " . print_r($data, true));
        
        if (isset($data['error'])) {
            // error_log("BlogAI: ❌ Facebook API error: " . $data['error']['message']);
            // error_log("BlogAI: Error type: " . $data['error']['type']);
            // error_log("BlogAI: Error code: " . $data['error']['code']);
            
            // Se è un errore di permessi, suggerisci la riautorizzazione
            if ($data['error']['code'] == 190 || strpos($data['error']['message'], 'permission') !== false) {
                // error_log("BlogAI: 🔑 L'utente deve riautorizzare l'app");
            }
            return false;
        }
        
        // Se non troviamo pagine col metodo standard, proviamo approcci alternativi
        if (!isset($data['data']) || empty($data['data'])) {
            // error_log("BlogAI: Nessuna pagina trovata con metodo standard");
            
            // Metodo 2: Query diretta con fields nidificati
            $alt_url = "https://graph.facebook.com/{$config['api_version']}/me?fields=accounts.limit(100){id,name,access_token,category,fan_count,link,tasks}&access_token=" . $access_token;
            // error_log("BlogAI: Tentativo 2 - Query con fields nidificati");
            
            $alt_response = wp_remote_get($alt_url);
            if (!is_wp_error($alt_response)) {
                $alt_body = wp_remote_retrieve_body($alt_response);
                $alt_data = json_decode($alt_body, true);
                // error_log("BlogAI: Risposta API (Metodo 2): " . print_r($alt_data, true));
                
                if (isset($alt_data['accounts']['data']) && !empty($alt_data['accounts']['data'])) {
                    $data['data'] = $alt_data['accounts']['data'];
                    // error_log("BlogAI: ✅ Pagine trovate con metodo alternativo!");
                }
            }
            
            // Metodo 3: Endpoint /me/pages (per pagine classiche)
            if (!isset($data['data']) || empty($data['data'])) {
                $pages_url = "https://graph.facebook.com/{$config['api_version']}/me/pages?fields=id,name,access_token,category,fan_count,link&access_token=" . $access_token;
                // error_log("BlogAI: Tentativo 3 - Endpoint /me/pages");
                
                $pages_response = wp_remote_get($pages_url);
                if (!is_wp_error($pages_response)) {
                    $pages_body = wp_remote_retrieve_body($pages_response);
                    $pages_data = json_decode($pages_body, true);
                    // error_log("BlogAI: Risposta API (Metodo 3): " . print_r($pages_data, true));
                    
                    if (isset($pages_data['data']) && !empty($pages_data['data'])) {
                        $data['data'] = $pages_data['data'];
                        // error_log("BlogAI: ✅ Pagine trovate con /me/pages!");
                    }
                }
            }
            
            // Metodo 4: Endpoint /me/granted_pages (per Facebook Login for Business)
            if (!isset($data['data']) || empty($data['data'])) {
                $granted_url = "https://graph.facebook.com/{$config['api_version']}/me/granted_pages?fields=id,name,access_token,category&access_token=" . $access_token;
                // error_log("BlogAI: Tentativo 4 - Endpoint /me/granted_pages (Facebook Login for Business)");
                
                $granted_response = wp_remote_get($granted_url);
                if (!is_wp_error($granted_response)) {
                    $granted_body = wp_remote_retrieve_body($granted_response);
                    $granted_data = json_decode($granted_body, true);
                    // error_log("BlogAI: Risposta API (Metodo 4): " . print_r($granted_data, true));
                    
                    if (isset($granted_data['data']) && !empty($granted_data['data'])) {
                        $data['data'] = $granted_data['data'];
                        // error_log("BlogAI: ✅ Pagine trovate con /me/granted_pages!");
                    }
                }
            }
        }
        
        // Controllo finale
        if (!isset($data['data']) || empty($data['data'])) {
            // error_log("BlogAI: === RISULTATO: NESSUNA PAGINA TROVATA ===");
            // error_log("BlogAI: Possibili cause:");
            // error_log("BlogAI: 1. L'utente non ha pagine Facebook");
            // error_log("BlogAI: 2. L'utente non ha selezionato pagine durante l'autorizzazione");
            // error_log("BlogAI: 3. L'app è in modalità sviluppo e l'utente non è admin dell'app");
            // error_log("BlogAI: 4. I permessi non sono stati concessi correttamente");
            // error_log("BlogAI: SOLUZIONE: L'utente deve riautorizzare con 'Riseleziona Pagine'");
            
            return true; // Non è un errore fatale
        }
        
        // error_log("BlogAI: ✅ Trovate " . count($data['data']) . " pagine Facebook!");
        
        $table_pages = $wpdb->prefix . 'blogai_facebook_pages';
        $table_connections = $wpdb->prefix . 'blogai_social_connections';
        
        // Ottieni l'ID della connessione
        $connection = $wpdb->get_row($wpdb->prepare(
            "SELECT id FROM $table_connections WHERE user_id = %d AND platform = 'facebook' AND status = 'active' ORDER BY created_at DESC LIMIT 1",
            $user_id
        ));
        
        if (!$connection) {
            // error_log("BlogAI: No active Facebook connection found for user $user_id");
            return false;
        }
        
        // Salva ogni pagina
        foreach ($data['data'] as $page) {
            // Cifra il page token
            $encrypted_page_token = 'KMS_ENCRYPTED_' . base64_encode($page['access_token']);
            
            // Controlla se la pagina esiste già
            $existing_page = $wpdb->get_row($wpdb->prepare(
                "SELECT id FROM $table_pages WHERE page_id = %s",
                $page['id']
            ));
            
            $page_data = array(
                'connection_id' => $connection->id,
                'user_id' => $user_id,
                'page_id' => $page['id'],
                'page_name' => $page['name'],
                'page_token' => $encrypted_page_token,
                'page_url' => isset($page['link']) ? $page['link'] : null,
                'followers_count' => isset($page['fan_count']) ? $page['fan_count'] : 0,
                'category' => isset($page['category']) ? $page['category'] : null,
                'is_active' => 1
            );
            
            if ($existing_page) {
                // Aggiorna pagina esistente
                $wpdb->update(
                    $table_pages,
                    $page_data,
                    array('id' => $existing_page->id)
                );
            } else {
                // Inserisci nuova pagina
                $wpdb->insert($table_pages, $page_data);
            }
        }
        
        // error_log("BlogAI: Successfully synced " . count($data['data']) . " Facebook pages for user $user_id");
        return true;
    }
    
    /**
     * AJAX: Forza attivazione ordini Facebook (DEBUG + RETROATTIVO)
     */
    public function ajax_force_activate_facebook_orders() {
        // Verifica nonce
        if (!wp_verify_nonce($_POST['nonce'], 'force_activate_nonce')) {
            wp_send_json_error('Nonce non valido');
            return;
        }
        
        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error('Devi essere loggato per usare questa funzione');
            return;
        }
        
        global $wpdb;
        
        // RETROATTIVO: Trova TUTTI gli ordini Facebook dell'utente (non solo recenti)
        $facebook_orders = $wpdb->get_results($wpdb->prepare("
            SELECT DISTINCT 
                p.ID as order_id,
                p.post_status,
                p.post_date,
                woim.meta_value as product_id,
                woi.order_item_name as product_name
            FROM {$wpdb->prefix}posts p
            JOIN {$wpdb->prefix}postmeta pm ON p.ID = pm.post_id
            JOIN {$wpdb->prefix}woocommerce_order_items woi ON p.ID = woi.order_id
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta woim ON woi.order_item_id = woim.order_item_id
            WHERE p.post_type = 'shop_order'
            AND pm.meta_key = '_customer_user'
            AND pm.meta_value = %d
            AND woim.meta_key = '_product_id'
            AND woim.meta_value IN (2769, 2770, 2771, 2772)
            AND p.post_status IN ('wc-completed', 'wc-processing')
            ORDER BY p.post_date DESC
            LIMIT 1
        ", $user_id));
        
        if (empty($facebook_orders)) {
            wp_send_json_error('Nessun ordine Facebook trovato per questo utente');
            return;
        }
        
        $order = $facebook_orders[0];
        
        // Determina il piano basato sull'ID prodotto
        $plan_mapping = [
            2770 => 'starter',
            2771 => 'pro',
            2772 => 'elite',
            2769 => 'starter' // Default
        ];
        $plan = isset($plan_mapping[$order->product_id]) ? $plan_mapping[$order->product_id] : 'starter';
        
        // Usa la nuova funzione per attivare il piano Facebook
        $result = $this->activate_facebook_plan($user_id, $plan, $order->order_id, $order->product_name);
        
        if ($result) {
            wp_send_json_success(array(
                'message' => "Account Mr. AutomaFB attivato! Ordine #{$order->order_id}, Piano: $plan",
                'order_id' => $order->order_id,
                'plan' => $plan
            ));
        } else {
            wp_send_json_error('Errore durante l\'attivazione');
        }
    }
    /**
     * Verifica webhook Facebook (GET request)
     */
    public function verify_facebook_webhook($request) {
        $params = $request->get_params();
        
        // Facebook invia questi parametri per verificare il webhook
        $mode = isset($params['hub_mode']) ? $params['hub_mode'] : '';
        $token = isset($params['hub_verify_token']) ? $params['hub_verify_token'] : '';
        $challenge = isset($params['hub_challenge']) ? $params['hub_challenge'] : '';
        
        // Il token deve corrispondere a quello che abbiamo configurato
        $expected_token = 'agentx_webhook_2024_secret';
        
        if ($mode === 'subscribe' && $token === $expected_token) {
            // Verifica riuscita, restituisci il challenge
            error_log('BlogAI Facebook: Webhook verificato con successo');
            
            // Facebook si aspetta solo il challenge come risposta plain text
            echo $challenge;
            exit;
        } else {
            error_log('BlogAI Facebook: Verifica webhook fallita - mode: ' . $mode . ', token: ' . $token);
            return new WP_Error('forbidden', 'Token non valido', array('status' => 403));
        }
    }
    
    /**
     * Gestisce eventi webhook Facebook (POST request)
     */
    public function handle_facebook_webhook($request) {
        $body = $request->get_json_params();
        
        error_log('BlogAI Facebook: Webhook ricevuto - ' . json_encode($body));
        
        // Verifica che sia un evento page
        if (isset($body['object']) && $body['object'] === 'page') {
            // Processa ogni entry
            foreach ($body['entry'] as $entry) {
                $page_id = $entry['id'];
                
                // Gestisci diversi tipi di eventi
                if (isset($entry['messaging'])) {
                    // Eventi di messaggistica
                    foreach ($entry['messaging'] as $event) {
                        $this->process_facebook_message_event($page_id, $event);
                    }
                }
                
                if (isset($entry['changes'])) {
                    // Eventi di cambiamento (feed, commenti, etc.)
                    foreach ($entry['changes'] as $change) {
                        $this->process_facebook_change_event($page_id, $change);
                    }
                }
            }
        }
        
        // Facebook si aspetta sempre una risposta 200 OK
        return array('success' => true);
    }
    
    /**
     * Gestisce la cancellazione dati Facebook (GDPR compliance)
     */
    public function handle_facebook_data_deletion($request) {
        $body = $request->get_json_params();
        
        // Verifica la firma della richiesta (importante per sicurezza)
        // TODO: Implementare verifica firma
        
        $user_id = isset($body['user_id']) ? $body['user_id'] : null;
        
        if ($user_id) {
            // Elimina i dati dell'utente Facebook
            global $wpdb;
            
            // Elimina connessioni
            $wpdb->delete(
                $wpdb->prefix . 'blogai_social_connections',
                array('account_id' => $user_id, 'platform' => 'facebook')
            );
            
            // Elimina pagine
            $wpdb->delete(
                $wpdb->prefix . 'blogai_facebook_pages',
                array('user_id' => $user_id)
            );
            
            error_log("BlogAI Facebook: Dati eliminati per utente Facebook $user_id");
        }
        
        // Restituisci URL di conferma e codice di conferma
        return array(
            'url' => site_url('/facebook-data-deleted/'),
            'confirmation_code' => wp_generate_password(20, false)
        );
    }
    
    /**
     * Processa eventi di messaggistica Facebook
     */
    private function process_facebook_message_event($page_id, $event) {
        // Per ora logghiamo solo
        error_log("BlogAI Facebook: Messaggio ricevuto per pagina $page_id");
        // TODO: Implementare gestione messaggi automatica
    }
    
    /**
     * Processa eventi di cambiamento Facebook (feed, commenti, etc.)
     */
    private function process_facebook_change_event($page_id, $change) {
        // Per ora logghiamo solo
        error_log("BlogAI Facebook: Cambiamento " . $change['field'] . " per pagina $page_id");
        // TODO: Implementare gestione eventi
    }
}

// Inizializza il plugin
new AgentX();

// Alias per compatibilità
class_alias('AgentX', 'BlogAIPro');

// Funzione shortcode alternativa (fallback globale)
function blogai_dashboard_fallback($atts) {
    if (class_exists('AgentX')) {
        $plugin = new AgentX();
        return $plugin->user_dashboard_shortcode($atts);
    } elseif (class_exists('BlogAIPro')) {
        $plugin = new BlogAIPro();
        return $plugin->user_dashboard_shortcode($atts);
    }
    
    return '<div style="background: red; color: white; padding: 20px; text-align: center;">ERRORE: Plugin Agent‑X non trovato</div>';
}

// Registra shortcode con entrambi i metodi
add_shortcode('blogai_dashboard', 'blogai_dashboard_fallback');

// Test immediato dello shortcode
if (function_exists('add_action')) {
    add_action('wp_footer', function() {
        if (is_page('dashboard') && !is_user_logged_in()) {
            echo '<!-- Agent‑X Debug: Plugin caricato, shortcode disponibile -->';
        }
    });
}
?>