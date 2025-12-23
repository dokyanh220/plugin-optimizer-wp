<?php
/**
 * Logger: ghi nhật ký các hành động của plugin vào CPT twc_log.
 */
if (!defined('ABSPATH')) { exit; }

class TWC_Logger {
    public static function init() {}

    /**
     * Ghi nhật ký
     * @param string $action Loại hành động (vd: preset_branding, security_apply)
     * @param string $message Nội dung log
     * @param array $extra Thông tin bổ sung
     */
    public static function log($action, $message, $extra = []) {
        $user_id = get_current_user_id();
        $user = get_userdata($user_id);
        $username = $user ? $user->user_login : 'unknown';
        
        // Lấy role của user
        $roles = $user && !empty($user->roles) ? $user->roles : ['guest'];
        $role = $roles[0];
        
        $title = '[' . sanitize_text_field($action) . '] ' . wp_strip_all_tags($message);
        $content = wp_json_encode([
            'user_id' => $user_id,
            'username' => $username,
            'role' => $role,
            'message' => $message,
            'extra' => $extra,
            'time' => current_time('mysql'),
            'ip' => isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field($_SERVER['REMOTE_ADDR']) : '',
        ], JSON_UNESCAPED_UNICODE);

        $post_id = wp_insert_post([
            'post_type' => 'twc_log',
            'post_title' => $title,
            'post_content' => $content,
            'post_status' => 'publish',
        ], true);

        return !is_wp_error($post_id);
    }

    public static function get_logs($limit = 50) {
        $q = new WP_Query([
            'post_type' => 'twc_log',
            'posts_per_page' => $limit,
            'orderby' => 'date',
            'order' => 'DESC',
        ]);
        return $q->posts;
    }

    public static function clear_logs() {
        $q = new WP_Query([
            'post_type' => 'twc_log',
            'posts_per_page' => -1,
            'fields' => 'ids',
        ]);
        foreach ($q->posts as $pid) {
            wp_delete_post($pid, true);
        }
        return true;
    }
}