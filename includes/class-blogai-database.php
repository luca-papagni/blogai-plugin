<?php

class BlogAI_Database {
    
    public static function get_user_data($wp_user_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'blogai_users';
        
        $user = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE wp_user_id = %d",
            $wp_user_id
        ));
        
        if (!$user) {
            // Create default user entry
            $wpdb->insert(
                $table,
                array(
                    'wp_user_id' => $wp_user_id,
                    'plan' => 'starter',
                    'is_active' => 1,
                    'created_at' => current_time('mysql'),
                    'updated_at' => current_time('mysql')
                )
            );
            
            return $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table WHERE wp_user_id = %d",
                $wp_user_id
            ));
        }
        
        return $user;
    }
    
    public static function get_user_sites($wp_user_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'blogai_wordpress_sites';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE user_id = %d AND is_active = 1 ORDER BY created_at DESC",
            $wp_user_id
        ));
    }
    
    public static function create_site($wp_user_id, $site_data) {
        global $wpdb;
        $table = $wpdb->prefix . 'blogai_wordpress_sites';
        
        $result = $wpdb->insert(
            $table,
            array(
                'user_id' => $wp_user_id,
                'name' => sanitize_text_field($site_data['name']),
                'url' => esc_url_raw($site_data['url']),
                'username' => sanitize_text_field($site_data['username']),
                'password' => $site_data['password'], // Should be encrypted in production
                'tone' => sanitize_text_field($site_data['tone']),
                'category' => sanitize_text_field($site_data['category']),
                'keywords' => sanitize_textarea_field($site_data['keywords']),
                'target_audience' => sanitize_text_field($site_data['target_audience']),
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            )
        );
        
        if ($result) {
            return $wpdb->insert_id;
        }
        
        return false;
    }
    
    public static function get_user_articles_count($wp_user_id, $month = null, $year = null) {
        global $wpdb;
        $sites_table = $wpdb->prefix . 'blogai_wordpress_sites';
        $articles_table = $wpdb->prefix . 'blogai_articles';
        
        $where_date = '';
        if ($month && $year) {
            $where_date = $wpdb->prepare(" AND MONTH(a.created_at) = %d AND YEAR(a.created_at) = %d", $month, $year);
        }
        
        return $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(a.id) 
             FROM $articles_table a 
             JOIN $sites_table s ON a.site_id = s.id 
             WHERE s.user_id = %d $where_date",
            $wp_user_id
        ));
    }
    
    public static function get_recent_activity($wp_user_id, $limit = 5) {
        global $wpdb;
        $table = $wpdb->prefix . 'blogai_webhook_logs';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE user_id = %d ORDER BY created_at DESC LIMIT %d",
            $wp_user_id,
            $limit
        ));
    }
}