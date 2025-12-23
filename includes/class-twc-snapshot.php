<?php
/**
 * Snapshot: chụp/khôi phục trạng thái plugin vào CPT twc_snapshot.
 */
if (!defined('ABSPATH')) { exit; }

class TWC_Snapshot {
    public static function init() {}

    /**
     * Tạo snapshot trạng thái plugin
     * Lưu danh sách plugin đang active và thông tin user tạo snapshot
     * @return int Post ID của snapshot, hoặc 0 nếu thất bại
     */
    public static function create_snapshot() {
        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php'; // import get_plugins()
        }
        $all_plugins = get_plugins();
        $active_plugins = get_option('active_plugins', []);

        $all_plugins_compact = [];
        foreach ($all_plugins as $file => $info) {
            $all_plugins_compact[] = [
                'file' => $file,
                'version' => isset($info['Version']) ? $info['Version'] : '',
                'name' => isset($info['Name']) ? $info['Name'] : '',
            ];
        }

        // Lấy thông tin user tạo snapshot
        $user_id = get_current_user_id();
        $user = get_userdata($user_id);
        $username = $user ? $user->user_login : 'unknown';
        $roles = $user && !empty($user->roles) ? $user->roles : ['guest'];
        $role = $roles[0];

        $data = [
            'active_plugins' => $active_plugins,
            'all_plugins' => $all_plugins_compact,
            'timestamp' => current_time('mysql'),
            'site' => get_site_url(),
            'created_by' => [
                'user_id' => $user_id,
                'username' => $username,
                'role' => $role,
            ],
        ];

        $post_id = wp_insert_post([
            'post_type' => 'twc_snapshot',
            'post_title' => 'Snapshot ' . date('Y-m-d H:i:s') . ' by ' . $username,
            'post_content' => wp_json_encode($data, JSON_UNESCAPED_UNICODE),
            'post_status' => 'publish',
        ], true);

        return is_wp_error($post_id) ? 0 : $post_id;
    }

    public static function list_snapshots($limit = 50) {
        $q = new WP_Query([
            'post_type' => 'twc_snapshot',
            'posts_per_page' => $limit,
            'orderby' => 'date',
            'order' => 'DESC',
            'fields' => 'ids',
        ]);
        return $q->posts;
    }

    public static function restore_snapshot($snapshot_id) {
        $post = get_post($snapshot_id);
        if (!$post || $post->post_type !== 'twc_snapshot') { return false; }
        $data = json_decode($post->post_content, true);
        if (!is_array($data) || !isset($data['active_plugins'])) { return false; }
        update_option('active_plugins', $data['active_plugins'], false);
        return true;
    }
}