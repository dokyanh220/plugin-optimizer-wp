<?php
/**
 * Trang Admin cho OdoTech Control
 */
if (!defined('ABSPATH')) { exit; }

class TWC_Admin_Pages {
    /**
     * Tạo nút button có form POST
     * @param string $action Tên action cho admin-post.php
     * @param string $label Nhãn hiển thị trên nút
     * @param string $nonce_action Tên nonce để bảo mật
     * @param array $extra_fields Các field ẩn thêm
     * @return string HTML của button
     */
    private function button($action, $label, $nonce_action, $extra_fields = []) {
        $html = '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline-block;margin-right:8px;">';
        $html .= '<input type="hidden" name="action" value="' . esc_attr($action) . '">';
        $html .= wp_nonce_field($nonce_action, '_wpnonce', true, false);
        foreach ($extra_fields as $name => $val) {
            $html .= '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr($val) . '">';
        }
        $html .= '<button class="button button-primary">' . esc_html($label) . '</button>';
        $html .= '</form>';
        return $html;
    }

    /**
     * Hiển thị trang Presets (Branding & Thông tin)
     * Cho phép KHÁCH và KỸ THUẬT thay đổi:
     * - Title website (blogname)
     * - Email admin
     * - Title header
     * - Logo header (có thể upload trực tiếp)
     * - Favicon (có thể upload trực tiếp)
     * - Màu header (color picker)
     */
    public function render_presets() {
        // Lấy giá trị hiện tại từ database
        $site_title           = get_option('blogname', '');
        $current_admin_email  = get_option('admin_email', '');
        $branding_title       = get_option('twc_branding_title', '');
        $branding_logo        = get_option('twc_branding_logo', '');
        $branding_color       = get_option('twc_branding_color', '#1e1e1e');
        $favicon_url          = get_option('twc_branding_favicon_url', '');
        $hide_plugins_client  = get_option('twc_hide_plugins_client', 1);

        // Thông báo thành công
        if (isset($_GET['applied']) && $_GET['applied'] === 'branding') {
            echo '<div class="notice notice-success is-dismissible"><p>Đã lưu thành công Branding!</p></div>';
        }

        echo '<div class="wrap"><h1>Preset (Branding & Thông tin)</h1>';
        echo '<p class="description">Cấu hình nhanh thông tin website, giao diện admin và favicon.</p>';
        
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" enctype="multipart/form-data">';
        echo '<input type="hidden" name="action" value="twc_apply_preset_branding">';
        wp_nonce_field('twc_apply_preset_branding');

        echo '<table class="form-table"><tbody>';

        // Title website
        echo '<tr><th scope="row">Tiêu đề website</th><td>';
        echo '<input type="text" name="twc_site_title" value="' . esc_attr($site_title) . '" class="regular-text">';
        echo '<p class="description">Tên website hiển thị trên tab trình duyệt và kết quả tìm kiếm.</p>';
        echo '</td></tr>';

        // Email admin
        echo '<tr><th scope="row">Email quản trị</th><td>';
        echo '<input type="email" name="twc_admin_email" value="' . esc_attr($current_admin_email) . '" class="regular-text">';
        echo '<p class="description">Email nhận thông báo hệ thống. WordPress có thể yêu cầu xác nhận.</p>';
        echo '</td></tr>';

        // Ngôn ngữ admin
        $current_locale = get_locale();
        echo '<tr><th scope="row">Ngôn ngữ</th><td>';
        echo '<select name="twc_admin_locale" class="regular-text">';
        $languages = [
            'vi'    => 'Tiếng Việt',
            'en_US' => 'English (United States)',
            'en_GB' => 'English (UK)',
            'ja'    => '日本語 (Japanese)',
            'ko_KR' => '한국어 (Korean)',
            'zh_CN' => '简体中文 (Chinese Simplified)',
            'zh_TW' => '繁體中文 (Chinese Traditional)',
        ];
        foreach ($languages as $code => $name) {
            $selected = ($current_locale === $code) ? ' selected' : '';
            echo '<option value="' . esc_attr($code) . '"' . $selected . '>' . esc_html($name) . '</option>';
        }
        echo '</select>';
        echo '<p class="description">Ngôn ngữ hiển thị trong khu vực quản trị (admin panel).</p>';
        echo '</td></tr>';

        echo '<tr><td colspan="2"><hr><h3>Giao diện Website</h3></td></tr>';

        // Logo website URL
        $custom_logo_id   = get_theme_mod('custom_logo');
        $logo_website_url = get_option('twc_website_logo_url', '');
        if (empty($logo_website_url) && $custom_logo_id) {
            $logo_website_url = wp_get_attachment_image_url($custom_logo_id, 'full');
        }
        echo '<tr><th scope="row">Logo header</th><td>';
        // button chọn Media
        echo '<input type="url" name="twc_website_logo_url" id="twc_website_logo_url" value="' . esc_url($logo_website_url) . '" class="regular-text" placeholder="https://example.com/logo.png">';
        echo ' <button type="button" class="button" id="twc_pick_logo">Chọn ảnh</button>';

        // Ảnh xem trước (gắn id để script cập nhật)
        $preview_style = 'max-height:80px;margin-top:10px;border:1px solid #ddd;padding:5px;';
        if (!empty($logo_website_url)) {
            echo '<br><img id="twc_website_logo_url_preview" src="' . esc_url($logo_website_url) . '" style="' . esc_attr($preview_style) . '">';
        } else {
            echo '<br><img id="twc_website_logo_url_preview" src="" style="' . esc_attr($preview_style . 'display:none;') . '">';
        }

        echo '<p class="description">Dán URL hoặc chọn logo từ Media Library hoặc link bên ngoài.</p>';
        echo '</td></tr>';

        // echo '<input type="url" name="twc_website_logo_url" id="twc_website_logo_url" value="' . esc_url($logo_website_url) . '" class="regular-text" placeholder="https://example.com/logo.png">';
        // if (!empty($logo_website_url)) {
        //     echo '<br><img src="' . esc_url($logo_website_url) . '" style="max-height:80px;margin-top:10px;border:1px solid #ddd;padding:5px;">';
        // }
        // echo '<p class="description">Dán URL logo từ Media Library hoặc link bên ngoài. Tự động tìm thẻ có class "header_logo" hoặc "header-logo".</p>';
        // echo '</td></tr>';

        // Width logo
        $logo_width = get_option('twc_website_logo_width', '');
        echo '<tr><th scope="row">Kích thước logo (width)</th><td>';
        echo '<input type="number" name="twc_website_logo_width" value="' . esc_attr($logo_width) . '" class="small-text" placeholder="150" min="0" step="1"> px';
        echo '<p class="description">Chiều rộng logo header (để trống = tự động). Ví dụ: 150</p>';
        echo '</td></tr>';

        // Favicon
        echo '<tr><th scope="row">Favicon website</th><td>';
        echo '<input type="url" name="twc_branding_favicon_url" id="twc_branding_favicon" value="' . esc_url($favicon_url) . '" class="regular-text" placeholder="https://example.com/favicon.ico">';
        echo ' <button type="button" class="button" id="twc_pick_favicon">Chọn từ Media</button>';

        if (!empty($favicon_url)) {
            echo '<br><img id="twc_branding_favicon_preview" src="' . esc_url($favicon_url) . '" style="max-height:32px;margin-top:10px;">';
        } else {
            echo '<br><img id="twc_branding_favicon_preview" src="" style="max-height:32px;margin-top:10px;display:none;">';
        }

        echo '<p class="description">Dán URL favicon từ Media Library. Chấp nhận .ico/.png/.svg (khuyến nghị 32x32px).</p>';
        echo '</td></tr>';

        // Ẩn menu cho khách
        echo '<tr><th scope="row">Ẩn menu hệ thống</th><td>';
        echo '<label><input type="checkbox" name="hide_plugins_client" value="1" ' . checked(1, $hide_plugins_client, false) . '> ';
        echo 'Ẩn Plugins, Themes, Settings của Client</label>';
        echo '</td></tr>';

        echo '</tbody></table>';
        echo '<p><button type="submit" class="button button-primary">Lưu cài đặt</button></p>';
        echo '</form>';
        echo '</div>';

        // Script chọn logo từ Media Library
        echo '<script>
        document.addEventListener("DOMContentLoaded", function() {
            function attachMediaPicker(btnId, inputId, previewId, opts) {
                var btn = document.getElementById(btnId);
                if (!btn) return;

                var frame;
                btn.addEventListener("click", function(e) {
                    e.preventDefault();

                    if (frame) {
                        frame.open();
                        return;
                    }

                    frame = wp.media({
                        title: opts && opts.title ? opts.title : "Chọn ảnh",
                        button: { text: (opts && opts.buttonText) ? opts.buttonText : "Dùng ảnh này" },
                        library: { type: (opts && opts.libraryType) ? opts.libraryType : "image" },
                        multiple: false
                    });

                    frame.on("select", function() {
                        var attachment = frame.state().get("selection").first().toJSON();
                        var url = attachment && attachment.url ? attachment.url : "";

                        var input = document.getElementById(inputId);
                        if (input) {
                            input.value = url;
                        }

                        var preview = document.getElementById(previewId);
                        if (preview) {
                            if (url) {
                                preview.src = url;
                                preview.style.display = "inline-block";
                            } else {
                                preview.src = "";
                                preview.style.display = "none";
                            }
                        }
                    });

                    frame.open();
                });
            }

            // Gắn cho Logo website
            attachMediaPicker(
                "twc_pick_logo",
                "twc_website_logo_url",
                "twc_website_logo_url_preview",
                { title: "Chọn logo", buttonText: "Dùng logo này", libraryType: "image" }
            );

            // Gắn cho Favicon
            attachMediaPicker(
                "twc_pick_favicon",
                "twc_branding_favicon",
                "twc_branding_favicon_preview",
                { title: "Chọn favicon", buttonText: "Dùng favicon này", libraryType: "image" }
            );
        });
        </script>';
    }

    /**
     * Hiển thị trang Security
     * - Phần BASIC: dành cho KHÁCH và KỸ THUẬT
     * - Phần Advanced: chỉ dành cho KỸ THUẬT (manage_options)
     */
    public function render_security() {
        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('Security', 'tigoweb-control') . '</h1>';

        // 1) BASIC – ai có menu Security đều thấy
        $this->render_security_basic();

        // 2) Advanced – chỉ admin/kỹ thuật
        if (current_user_can('manage_options') || current_user_can('twc_manage_security')) {
            $this->render_security_advanced();
        }

        echo '</div>';
    }

    /**
     * Hiển thị phần Security BASIC
     * Cho phép bật/tắt:
     * - Disable XML-RPC
     * - Hide WP Version
     * - Block Author Enumeration
     */
    private function render_security_basic() {
        $basic = get_option('twc_security_basic', []);
        $disable_xmlrpc    = !empty($basic['disable_xmlrpc']);
        $hide_wp_version   = !empty($basic['hide_wp_version']);
        $block_author_enum = !empty($basic['block_author_enum']);

        if (isset($_GET['basic_applied'])) {
            echo '<div class="notice notice-success is-dismissible"><p>' .
                esc_html__('Đã áp dụng Security BASIC.', 'tigoweb-control') .
            '</p></div>';
        }

        echo '<h2>' . esc_html__('Security BASIC', 'tigoweb-control') . '</h2>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="twc_apply_security_basic">';
        wp_nonce_field('twc_apply_security_basic');

        echo '<table class="form-table"><tbody>';

        echo '<tr><th scope="row">' . esc_html__('Disable XML-RPC', 'tigoweb-control') . '</th><td>';
        echo '<label><input type="checkbox" name="disable_xmlrpc" value="1" ' . checked(true, $disable_xmlrpc, false) . '> ' .
            esc_html__('Tắt XML-RPC', 'tigoweb-control') . '</label>';
        echo '</td></tr>';

        echo '<tr><th scope="row">' . esc_html__('Hide WP Version', 'tigoweb-control') . '</th><td>';
        echo '<label><input type="checkbox" name="hide_wp_version" value="1" ' . checked(true, $hide_wp_version, false) . '> ' .
            esc_html__('Ẩn phiên bản WordPress', 'tigoweb-control') . '</label>';
        echo '</td></tr>';

        echo '<tr><th scope="row">' . esc_html__('Block Author Enumeration', 'tigoweb-control') . '</th><td>';
        echo '<label><input type="checkbox" name="block_author_enum" value="1" ' . checked(true, $block_author_enum, false) . '> ' .
            esc_html__('Chặn dò user qua ?author=1', 'tigoweb-control') . '</label>';
        echo '</td></tr>';

        echo '</tbody></table>';

        echo '<p><button class="button button-primary">' . esc_html__('Áp dụng BASIC', 'tigoweb-control') . '</button></p>';
        echo '</form>';
    }

    /**
     * Hiển thị phần Security Advanced (Baseline)
     * Chỉ dành cho KỸ THUẬT
     * Một nút bấm để bật toàn bộ cài đặt bảo mật cơ bản
     */
    private function render_security_advanced() {
        echo '<hr>';
        echo '<h2>' . esc_html__('Security (Advanced)', 'tigoweb-control') . '</h2>';

        if (isset($_GET['applied'])) {
            echo '<div class="notice notice-success is-dismissible"><p>' .
                esc_html__('Đã áp dụng Security baseline.', 'tigoweb-control') .
            '</p></div>';
        }

        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="twc_apply_security">';
        wp_nonce_field('twc_apply_security');
        echo '<p><button class="button button-secondary">' .
            esc_html__('Áp dụng Security Baseline', 'tigoweb-control') .
        '</button></p>';
        echo '</form>';
    }


    /**
     * Hiển thị trang Snapshot & Logs
     * Chỉ dành cho KỸ THUẬT
     * Quản lý các snapshot và xem nhật ký hoạt động
     */
    public function render_snapshot_logs() {
        echo '<div class="wrap"><h1>Nhật ký thay đổi & chỉnh sửa (Kỹ thuật)</h1>';
        echo '<p>Tạo snapshot trạng thái plugin và xem nhật ký hoạt động.</p>';
        echo $this->button('twc_create_plugin_snapshot', 'Tạo nhật ký', 'twc_create_snapshot');

        echo '<h2>Danh sách Snapshots</h2>';
        $snap_ids = TWC_Snapshot::list_snapshots(20);
        if (!empty($snap_ids)) {
            echo '<table class="widefat fixed striped"><thead><tr><th>ID</th><th>Ngày tạo</th><th>Khôi phục</th></tr></thead><tbody>';
            foreach ($snap_ids as $sid) {
                $p = get_post($sid);
                echo '<tr>';
                echo '<td>' . intval($sid) . '</td>';
                echo '<td>' . esc_html($p->post_date) . '</td>';
                echo '<td><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
                echo '<input type="hidden" name="action" value="twc_restore_plugin_snapshot">';
                echo '<input type="hidden" name="snapshot_id" value="' . intval($sid) . '">';
                wp_nonce_field('twc_restore_snapshot');
                echo '<button class="button">Khôi phục</button>';
                echo '</form></td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
        } else {
            echo '<p>Chưa có snapshot.</p>';
        }

        echo '<h2>Nhật ký</h2>';
        $logs = TWC_Logger::get_logs(50);
        if (!empty($logs)) {
            echo '<table class="widefat fixed striped"><thead><tr><th>Thời gian</th><th>Nội dung</th></tr></thead><tbody>';
            foreach ($logs as $log) {
                $content = json_decode($log->post_content, true);
                $time    = isset($content['time']) ? $content['time'] : $log->post_date;
                $message = isset($content['message']) ? $content['message'] : $log->post_title;
                echo '<tr><td>' . esc_html($time) . '</td><td>' . esc_html($message) . '</td></tr>';
            }
            echo '</tbody></table>';
        } else {
            echo '<p>Chưa có log.</p>';
        }

        echo '<h3>Xóa nhật ký</h3>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="twc_clear_logs">';
        wp_nonce_field('twc_clear_logs');
        echo '<button class="button">Xóa tất cả logs</button>';
        echo '</form>';

        echo '</div>';
    }

    /**
     * Hiển thị trang Khôi phục
     * Chỉ dành cho KỸ THUẬT
     * Hướng dẫn khôi phục từ snapshot
     */
    public function render_restore() {
        echo '<div class="wrap"><h1>Nhật ký khôi phục (Kỹ thuật)</h1>';
        echo '<p>Khôi phục trạng thái plugin từ snapshot đã tạo trước đó tại mục "Snapshot & Logs".</p>';
        echo '</div>';
    }


    /**
     * Hiển thị trang Sửa nội dung (Content Manager)
     */
    public function render_content_manager() {
        $page_id = isset($_GET['page_id']) ? intval($_GET['page_id']) : 0;
        $block_id = isset($_GET['block']) ? intval($_GET['block']) : -1;
        
        echo '<div class="wrap"><h1>Sửa nội dung trang</h1>';
        
        if ($page_id > 0 && $block_id >= 0) {
            $this->render_edit_block_form($page_id, $block_id);
        } elseif ($page_id > 0) {
            $this->render_page_blocks($page_id);
        } else {
            $this->render_pages_list();
        }
        
        echo '</div>';
    }

    private function render_pages_list() {
        $pages = TWC_Content_Manager::get_pages_with_blocks();
        
        if (empty($pages)) {
            echo '<p>Không có trang nào có nội dung có thể chỉnh sửa.</p>';
            return;
        }
        
        echo '<table class="widefat"><thead><tr><th>Trang</th><th>Preview</th><th>Số blocks</th><th>Thao tác</th></tr></thead><tbody>';
        foreach ($pages as $p) {
            echo '<tr>';
            echo '<td><strong>' . esc_html($p['title']) . '</strong></td>';
            echo '<td>';
            if (!empty($p['preview_image'])) {
                echo '<img src="' . esc_url($p['preview_image']) . '" style="width:35px;height:35px;object-fit:cover;border:1px solid #ddd;border-radius:3px;">';
            } elseif (!empty($p['preview_text'])) {
                $text_preview = wp_trim_words($p['preview_text'], 10, '...');
                echo '<span style="color:#666;font-size:12px;">' . esc_html($text_preview) . '</span>';
            } else {
                echo '<span style="color:#999;">—</span>';
            }
            echo '</td>';
            echo '<td>' . $p['block_count'] . ' blocks</td>';
            echo '<td><a href="' . admin_url('admin.php?page=twc-content&page_id=' . $p['id']) . '" class="button">Sửa nội dung</a></td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
    }

    private function render_page_blocks($page_id) {
        $page = get_post($page_id);
        $blocks = TWC_Content_Manager::get_page_blocks($page_id);
        
        echo '<p><a href="' . admin_url('admin.php?page=twc-content') . '">&larr; Quay lại danh sách</a></p>';
        echo '<h2>' . esc_html($page->post_title) . '</h2>';
        echo '<p class="description">Chọn block để chỉnh sửa nội dung</p>';
        
        echo '<table class="widefat"><thead><tr><th>Block</th><th>Loại / Nội dung</th><th>Thao tác</th></tr></thead><tbody>';
        foreach ($blocks as $index => $block) {
            // Fallback: nếu block không có 'id' (data cũ), dùng index
            $block_id = isset($block['id']) ? $block['id'] : $index;
            $block_type = isset($block['block_type']) ? $block['block_type'] : '';
            
            echo '<tr>';
            echo '<td><strong>' . esc_html($block['label']) . '</strong></td>';
            echo '<td>';
            
            // Label Loại
            if ($block_type === 'image') {
                echo '<div style="margin-bottom:5px;"><span class="dashicons dashicons-format-image"></span> <strong>Ảnh</strong></div>';
            } elseif ($block_type === 'text') {
                echo '<div style="margin-bottom:5px;"><span class="dashicons dashicons-edit"></span> <strong>Văn bản</strong></div>';
            } elseif ($block_type === 'mixed') {
                echo '<div style="margin-bottom:5px;"><span class="dashicons dashicons-align-left"></span> <strong>Hỗn hợp</strong></div>';
            } else {
                echo '<span class="dashicons dashicons-admin-generic"></span> Khác';
            }

            // Preview Ảnh
            if (($block_type === 'image' || $block_type === 'mixed') && isset($block['schema'])) {
                $images_to_show = [];
                $schema = $block['schema'];
                $attrs = isset($block['attributes']) ? $block['attributes'] : [];

                // Xử lý Slider
                if ($block['type'] === 'ux_slider') {
                    $ids_str = '';
                    if (!empty($attrs['ids'])) $ids_str = $attrs['ids'];
                    elseif (!empty($attrs['images'])) $ids_str = $attrs['images'];
                    
                    if ($ids_str) {
                        $ids = explode(',', $ids_str);
                        foreach ($ids as $id) {
                            $url = wp_get_attachment_image_url(trim($id), 'thumbnail');
                            if ($url) $images_to_show[] = $url;
                        }
                    }
                } else {
                    // Single Image / Banner / Section
                    $img_val = '';
                    if (isset($schema['image_field']) && !empty($attrs[$schema['image_field']])) {
                        $img_val = $attrs[$schema['image_field']];
                    } elseif (isset($schema['image_field_alt'])) {
                        foreach ($schema['image_field_alt'] as $af) {
                            if (!empty($attrs[$af])) {
                                $img_val = $attrs[$af];
                                break;
                            }
                        }
                    }

                    if ($img_val) {
                        if (is_numeric($img_val)) {
                            $url = wp_get_attachment_image_url($img_val, 'thumbnail');
                            if ($url) $images_to_show[] = $url;
                        } else {
                            $images_to_show[] = $img_val;
                        }
                    }
                }

                if (!empty($images_to_show)) {
                    echo '<div style="display:flex;flex-wrap:wrap;gap:5px;">';
                    foreach ($images_to_show as $img_url) {
                        echo '<img src="' . esc_url($img_url) . '" style="width:35px;height:35px;object-fit:cover;border:1px solid #ddd;border-radius:3px;">';
                    }
                    echo '</div>';
                }
            }

            // Preview Text
            if (($block_type === 'text' || $block_type === 'mixed') && !empty($block['text_only'])) {
                $text_preview = wp_trim_words($block['text_only'], 15, '...');
                echo '<div style="margin-top:5px;font-style:italic;color:#666;font-size:12px;">' . esc_html($text_preview) . '</div>';
            }

            echo '</td>';
            echo '<td><a href="' . admin_url('admin.php?page=twc-content&page_id=' . $page_id . '&block=' . $block_id) . '" class="button">Chỉnh sửa</a></td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
    }

    private function render_edit_block_form($page_id, $block_id) {
        $blocks = TWC_Content_Manager::get_page_blocks($page_id);
        
        // Tìm block theo ID hoặc index (fallback cho data cũ)
        $block = null;
        foreach ($blocks as $index => $b) {
            $current_id = isset($b['id']) ? $b['id'] : $index;
            if ($current_id == $block_id) {
                $block = $b;
                break;
            }
        }
        
        if (!$block) {
            echo '<p>Không tìm thấy block.</p>';
            return;
        }
        
        // Kiểm tra xem block có schema không (data mới)
        $has_new_format = isset($block['block_type']) && isset($block['schema']);
        
        if (!$has_new_format) {
            // Data cũ - hiển thị thông báo cần re-parse
            echo '<div class="notice notice-warning"><p>Block này sử dụng định dạng cũ. Vui lòng lưu lại trang để cập nhật.</p></div>';
            echo '<p><a href="' . admin_url('admin.php?page=twc-content&page_id=' . $page_id) . '">&larr; Quay lại</a></p>';
            return;
        }
        
        // Xử lý submit
        if (isset($_POST['twc_save']) && wp_verify_nonce($_POST['_wpnonce'], 'twc_edit_block')) {
            $new_data = [];
            
            if ($block['block_type'] === 'image') {
                // Lấy image field từ form (user có thể đã chọn alternative field)
                $image_field = isset($_POST['image_field']) ? sanitize_text_field($_POST['image_field']) : $block['schema']['image_field'];
                if (isset($_POST['image_url'])) {
                    $new_data[$image_field] = sanitize_text_field($_POST['image_url']);
                }
            } elseif ($block['block_type'] === 'text') {
                // Kiểm tra xem có structured elements không
                if (isset($_POST['elements']) && is_array($_POST['elements'])) {
                    // Rebuild HTML từ elements
                    $new_html = $this->rebuild_html_from_elements($_POST['elements']);
                    $new_data['text_content'] = $new_html;
                } elseif (isset($_POST['text_content'])) {
                    // Fallback: plain text
                    $new_data['text_content'] = wp_kses_post($_POST['text_content']);
                }
            }
            
            TWC_Content_Manager::update_block($page_id, $block_id, $new_data);
            echo '<div class="notice notice-success"><p>Đã lưu thành công!</p></div>';
            
            // Reload block data
            $blocks = TWC_Content_Manager::get_page_blocks($page_id);
            foreach ($blocks as $index => $b) {
                $current_id = isset($b['id']) ? $b['id'] : $index;
                if ($current_id == $block_id) {
                    $block = $b;
                    break;
                }
            }
        }
        
        // Render form
        echo '<p><a href="' . admin_url('admin.php?page=twc-content&page_id=' . $page_id) . '">&larr; Quay lại</a></p>';
        echo '<h2>' . esc_html($block['label']) . '</h2>';
        
        echo '<form method="post" class="twc-block-editor">';
        wp_nonce_field('twc_edit_block');
        echo '<input type="hidden" name="twc_save" value="1">';
        
        if ($block['block_type'] === 'image') {
            // IMAGE BLOCK
            $this->render_image_editor($block);
        } elseif ($block['block_type'] === 'text') {
            // TEXT BLOCK
            $this->render_text_editor($block);
        }
        
        echo '<p class="submit"><button type="submit" class="button button-primary button-large">Lưu thay đổi</button></p>';
        echo '</form>';
    }

    /**
     * Render editor cho IMAGE block
     */
    private function render_image_editor($block) {
        $schema = $block['schema'];
        $image_field = $schema['image_field'];
        
        // Tìm field có giá trị (fallback cho nhiều field names)
        $current_image = '';
        $active_field = $image_field;
        
        if (isset($block['attributes'][$image_field]) && !empty($block['attributes'][$image_field])) {
            $current_image = $block['attributes'][$image_field];
        } elseif (isset($schema['image_field_alt'])) {
            // Thử các field alternative
            foreach ($schema['image_field_alt'] as $alt_field) {
                if (isset($block['attributes'][$alt_field]) && !empty($block['attributes'][$alt_field])) {
                    $current_image = $block['attributes'][$alt_field];
                    $active_field = $alt_field;
                    break;
                }
            }
        }
        
        // Determine whether this field should store attachment ID or URL
        $id_fields = ['image_id', 'id', 'bg', 'bg_image', 'ids', 'images'];
        $store_mode = in_array($active_field, $id_fields, true) ? 'id' : 'url';

        $preview_src = TWC_Content_Manager::resolve_image_src($current_image, 'large');

        echo '<div class="twc-image-editor" style="background:#fff;padding:20px;border:1px solid #ccd0d4;border-radius:4px;">';
        echo '<h3>Ảnh hiện tại</h3>';
        echo '<p class="description">Block type: <strong>' . esc_html($block['type']) . '</strong> | Field: <code>' . esc_html($active_field) . '</code></p>';

        // Class hints (để nhận diện đúng banner/phần cần sửa)
        if (!empty($block['class_hints']) && is_array($block['class_hints'])) {
            $hints = array_slice($block['class_hints'], 0, 12);
            echo '<p class="description">Nhận diện (class): <code>' . esc_html(implode(' ', $hints)) . '</code></p>';
        }
        
        echo '<div class="twc-image-preview" style="margin:15px 0;text-align:center;background:#f0f0f1;padding:20px;border-radius:4px;">';
        if (!empty($preview_src)) {
            echo '<img src="' . esc_url($preview_src) . '" style="max-width:100%;max-height:400px;display:inline-block;border:2px solid #ddd;box-shadow:0 2px 8px rgba(0,0,0,0.1);">';
        } else {
            echo '<p style="color:#999;font-size:16px;">Chưa có ảnh</p>';
        }
        echo '</div>';
        
        echo '<input type="hidden" name="image_url" id="twc_image_url" value="' . esc_attr($current_image) . '">';
        echo '<input type="hidden" name="image_field" value="' . esc_attr($active_field) . '">';
        
        echo '<div style="text-align:center;margin-top:20px;">';
        echo '<button type="button" class="button button-large twc-select-image" data-target="twc_image_url" data-store="' . esc_attr($store_mode) . '" style="margin-right:10px;">Chọn ảnh mới</button>';
        echo '<button type="button" class="button twc-remove-image" data-target="twc_image_url">Xóa ảnh</button>';
        echo '</div>';
        
        $label = ($store_mode === 'id') ? 'ID (Media)' : 'URL';
        echo '<p class="description" style="margin-top:15px;">' . esc_html($label) . ': <code id="twc_image_url_display">' . esc_html($current_image) . '</code></p>';
        if (!empty($preview_src) && $store_mode === 'id') {
            echo '<p class="description" style="margin-top:6px;">URL hiển thị: <code>' . esc_html($preview_src) . '</code></p>';
        }
        echo '</div>';
    }

    /**
     * Render editor cho TEXT block
     */
    private function render_text_editor($block) {
        $html_elements = isset($block['html_elements']) ? $block['html_elements'] : [];
        
        echo '<div class="twc-text-editor" style="background:#fff;padding:20px;border:1px solid #ccd0d4;border-radius:4px;">';
        echo '<h3>Nội dung văn bản</h3>';
        
        if (empty($html_elements)) {
            // Fallback: plain text editor
            $text_content = isset($block['text_only']) ? $block['text_only'] : '';
            echo '<p class="description">Nhập nội dung văn bản thuần.</p>';
            echo '<textarea name="text_content" rows="10" class="large-text code" style="width:100%;font-size:14px;padding:12px;border:1px solid #8c8f94;border-radius:4px;">';
            echo esc_textarea($text_content);
            echo '</textarea>';
        } else {
            // Advanced: structured HTML editor
            echo '<p class="description">Chỉnh sửa từng phần văn bản. Mỗi phần có thể điều chỉnh riêng biệt.</p>';
            
            foreach ($html_elements as $index => $element) {
                $tag = strtoupper($element['tag']);
                $text = $element['text'];
                $style = $element['style'];
                $class = isset($element['class']) ? $element['class'] : '';
                
                // Determine element type label
                $type_label = $this->get_element_label($tag);
                
                echo '<div class="twc-text-element" style="margin:15px 0;padding:15px;background:#f9f9f9;border-left:4px solid #2271b1;border-radius:4px;">';
                echo '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">';
                echo '<strong style="color:#2271b1;">' . esc_html($type_label) . '</strong>';
                echo '<code style="background:#fff;padding:2px 8px;border-radius:3px;font-size:11px;">&lt;' . esc_html($tag) . '&gt;</code>';
                echo '</div>';

                if (!empty($class)) {
                    echo '<div style="margin:-4px 0 10px 0;color:#555;font-size:12px;">Class: <code style="background:#fff;padding:2px 6px;border-radius:3px;">' . esc_html($class) . '</code></div>';
                }
                
                // Text content
                echo '<label style="display:block;margin-bottom:5px;font-weight:600;">Nội dung:</label>';
                echo '<textarea name="elements[' . $index . '][text]" rows="3" class="large-text" style="width:100%;font-size:14px;padding:8px;border:1px solid #8c8f94;border-radius:4px;">';
                echo esc_textarea($text);
                echo '</textarea>';
                
                // Style properties
                if (!empty($style)) {
                    echo '<div style="margin-top:10px;padding-top:10px;border-top:1px solid #ddd;">';
                    echo '<label style="display:block;margin-bottom:8px;font-weight:600;">Định dạng:</label>';
                    echo '<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">';
                    
                    // Font size
                    if (isset($style['font-size'])) {
                        echo '<div>';
                        echo '<label style="display:block;margin-bottom:3px;font-size:12px;">Cỡ chữ:</label>';
                        echo '<input type="text" name="elements[' . $index . '][style][font-size]" value="' . esc_attr($style['font-size']) . '" class="regular-text" placeholder="16px">';
                        echo '</div>';
                    }
                    
                    // Font family
                    if (isset($style['font-family'])) {
                        echo '<div>';
                        echo '<label style="display:block;margin-bottom:3px;font-size:12px;">Font chữ:</label>';
                        echo '<input type="text" name="elements[' . $index . '][style][font-family]" value="' . esc_attr($style['font-family']) . '" class="regular-text" placeholder="Arial">';
                        echo '</div>';
                    }
                    
                    // Color
                    if (isset($style['color'])) {
                        echo '<div>';
                        echo '<label style="display:block;margin-bottom:3px;font-size:12px;">Màu chữ:</label>';
                        echo '<input type="color" name="elements[' . $index . '][style][color]" value="' . esc_attr($style['color']) . '">';
                        echo '</div>';
                    }
                    
                    // Font weight
                    if (isset($style['font-weight'])) {
                        echo '<div>';
                        echo '<label style="display:block;margin-bottom:3px;font-size:12px;">Độ đậm:</label>';
                        echo '<select name="elements[' . $index . '][style][font-weight]" class="regular-text">';
                        $weights = ['normal' => 'Bình thường', 'bold' => 'Đậm', '100' => '100', '200' => '200', '300' => '300', '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800', '900' => '900'];
                        foreach ($weights as $val => $label) {
                            $selected = ($style['font-weight'] == $val) ? ' selected' : '';
                            echo '<option value="' . esc_attr($val) . '"' . $selected . '>' . esc_html($label) . '</option>';
                        }
                        echo '</select>';
                        echo '</div>';
                    }
                    
                    echo '</div>';
                    echo '</div>';
                }
                
                // Hidden fields
                echo '<input type="hidden" name="elements[' . $index . '][tag]" value="' . esc_attr($element['tag']) . '">';
                echo '<input type="hidden" name="elements[' . $index . '][class]" value="' . esc_attr($element['class']) . '">';
                
                echo '</div>';
            }
        }
        
        echo '</div>';
    }
    
    /**
     * Get friendly label cho HTML tag
     */
    private function get_element_label($tag) {
        $labels = [
            'H1' => 'Tiêu đề chính (H1)',
            'H2' => 'Tiêu đề lớn (H2)',
            'H3' => 'Tiêu đề vừa (H3)',
            'H4' => 'Tiêu đề nhỏ (H4)',
            'H5' => 'Tiêu đề rất nhỏ (H5)',
            'H6' => 'Tiêu đề siêu nhỏ (H6)',
            'P' => 'Đoạn văn',
            'SPAN' => 'Văn bản inline',
            'DIV' => 'Khối nội dung',
            'STRONG' => 'Văn bản đậm',
            'B' => 'Văn bản đậm',
            'EM' => 'Văn bản nghiêng',
            'I' => 'Văn bản nghiêng',
        ];
        
        return isset($labels[$tag]) ? $labels[$tag] : 'Sửa ' . $tag;
    }
    
    /**
     * Rebuild HTML từ elements array
     * @param array $elements Elements từ form POST
     * @return string HTML content
     */
    private function rebuild_html_from_elements($elements) {
        $html = '';
        
        foreach ($elements as $element) {
            $tag = isset($element['tag']) ? $element['tag'] : 'p';
            $text = isset($element['text']) ? $element['text'] : '';
            $class = isset($element['class']) ? $element['class'] : '';
            $styles = isset($element['style']) ? $element['style'] : [];
            
            // Build style string
            $style_string = '';
            if (!empty($styles)) {
                $style_parts = [];
                foreach ($styles as $prop => $value) {
                    if (!empty($value)) {
                        $style_parts[] = $prop . ': ' . $value;
                    }
                }
                if (!empty($style_parts)) {
                    $style_string = ' style="' . implode('; ', $style_parts) . '"';
                }
            }
            
            // Build class string
            $class_string = !empty($class) ? ' class="' . esc_attr($class) . '"' : '';
            
            // Build HTML element
            $html .= '<' . $tag . $class_string . $style_string . '>' . $text . '</' . $tag . '>' . "\n";
        }
        
        return $html;
    }
}