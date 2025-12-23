<?php
/**
 * Content Manager - Quản lý nội dung UX Blocks cho twc_client
 * Kiến trúc:
 * - BlockDetector: Nhận dạng loại block thông minh
 * - BlockSchema: Định nghĩa schema cho từng block type
 * - parse_blocks(): Parse UX Builder → block array
 * - render_editor(): Render UI admin
 * - save_blocks(): Build lại shortcode
 */
if (!defined('ABSPATH')) { exit; }

class TWC_Content_Manager {
    /**
     * Khởi tạo
     */
    public static function init() {
        // Chặn UX Builder cho twc_client
        add_action('admin_init', [__CLASS__, 'block_ux_builder_for_client']);
        
        // Parse và lưu blocks từ pages
        add_action('save_post', [__CLASS__, 'parse_blocks'], 10, 2);
    }

    public static function block_ux_builder_for_client() {
        $current_user = wp_get_current_user();
        
        if (in_array('twc_client', $current_user->roles)) {
            if (isset($_GET['page']) && $_GET['page'] === 'ux_builder') {
                wp_die(__('Bạn không thể sử dụng UX Builder. Vui lòng sửa nội dung qua menu cài đặt của OdoTech "Sửa nội dung".', 'tigoweb-control'));
            }
        }
    }

    private static function detect_block_type($type, $attributes, $inner_content = '') {
        // Các block chắc chắn là IMAGE
        $image_blocks = ['ux_image', 'ux_banner'];
        if (in_array($type, $image_blocks)) {
            return 'image';
        }

        // Các block TEXT
        $text_blocks = ['title', 'text_box', 'button'];
        if (in_array($type, $text_blocks)) {
            return 'text';
        }

        // Section/Row/Col: kiểm tra attribute bg
        if (in_array($type, ['section', 'row', 'col'])) {
            // Nếu có bg/bg_image → image block
            if (isset($attributes['bg']) && !empty($attributes['bg'])) {
                return 'image';
            }
            if (isset($attributes['bg_image']) && !empty($attributes['bg_image'])) {
                return 'image';
            }
            // Nếu có text/heading → text block
            if (isset($attributes['text']) || isset($attributes['heading'])) {
                return 'text';
            }
        }

        // ux_slider: là image block
        if ($type === 'ux_slider') {
            return 'image';
        }

        // Heuristic cho các shortcode UX Builder khác (trang cũ / block mới)
        // Nếu nhận dạng được ảnh hoặc text thì vẫn cho sửa.
        $image_keys = ['image_id', 'src', 'id', 'ids', 'images', 'bg', 'bg_image', 'background', 'img', 'image'];
        foreach ($image_keys as $k) {
            if (isset($attributes[$k]) && $attributes[$k] !== '') {
                return 'image';
            }
        }

        $text_keys = ['content', 'text', 'heading', 'title'];
        foreach ($text_keys as $k) {
            if (isset($attributes[$k]) && $attributes[$k] !== '') {
                return 'text';
            }
        }

        $inner_text = self::extract_text_only($inner_content);
        if (!empty($inner_text)) {
            return 'text';
        }

        // Mặc định: ignore (không cho sửa)
        return 'ignore';
    }

    private static function find_shortcode_tags_in_content($content) {
        $tags = [];
        if (empty($content)) {
            return $tags;
        }

        preg_match_all('/\[(\[?)(\/?)\s*([a-zA-Z_][\w-]*)\b/', $content, $m);
        if (empty($m[3])) {
            return $tags;
        }

        $allowed_base = ['section', 'row', 'col', 'title', 'text_box', 'button'];
        foreach ($m[3] as $name) {
            $name = strtolower($name);
            if (in_array($name, $allowed_base, true) || strpos($name, 'ux_') === 0) {
                $tags[$name] = true;
            }
        }

        return array_keys($tags);
    }

    private static function extract_class_names($html) {
        $classes = [];
        if (empty($html)) {
            return $classes;
        }

        preg_match_all('/\bclass\s*=\s*["\']([^"\']+)["\']/i', $html, $m);
        if (!empty($m[1])) {
            foreach ($m[1] as $class_str) {
                $parts = preg_split('/\s+/', trim($class_str));
                foreach ($parts as $c) {
                    if ($c !== '') {
                        $classes[$c] = true;
                    }
                }
            }
        }

        // Ưu tiên một số class hay gặp để dễ nhận diện
        foreach (['img-inner', 'banner-link', 'banner', 'image', 'text', 'title', 'button'] as $hint) {
            if (stripos($html, $hint) !== false) {
                $classes[$hint] = true;
            }
        }

        return array_values(array_keys($classes));
    }

    public static function resolve_image_src($value, $size = 'large') {
        if ($value === null) {
            return '';
        }

        $value = is_string($value) ? trim($value) : $value;
        if ($value === '') {
            return '';
        }

        // Numeric ID ("63" hoặc 63)
        if (is_numeric($value)) {
            $id = (int)$value;
            if ($id > 0) {
                $url = wp_get_attachment_image_url($id, $size);
                if (!$url) {
                    $url = wp_get_attachment_url($id);
                }
                return $url ? $url : '';
            }
        }

        // URL
        return is_string($value) ? $value : '';
    }

    private static function get_block_schema($type) {
        $schemas = [
            'ux_image' => [
                'label' => 'Ảnh',
                'image_field' => 'image_id',
                'image_field_alt' => ['src', 'id'],
                'editable_fields' => ['image_id', 'src', 'id', 'alt', 'link'],
            ],
            'ux_banner' => [
                'label' => 'Banner',
                'image_field' => 'bg',
                'image_field_alt' => ['bg_image', 'background'],
                'editable_fields' => ['bg', 'bg_image', 'background', 'height', 'link', 'content'],
            ],
            'title' => [
                'label' => 'Tiêu đề',
                'text_field' => 'content',
                'editable_fields' => ['content', 'size', 'color'],
            ],
            'text_box' => [
                'label' => 'Văn bản',
                'text_field' => 'content',
                'editable_fields' => ['content'],
            ],
            'button' => [
                'label' => 'Nút bấm',
                'text_field' => 'text',
                'editable_fields' => ['text', 'link', 'color'],
            ],
            'section' => [
                'label' => 'Section',
                'image_field' => 'bg',
                'image_field_alt' => ['bg_image', 'background'],
                'text_field' => 'heading',
                'editable_fields' => ['bg', 'bg_image', 'heading', 'text', 'content'],
            ],
            'ux_slider' => [
                'label' => 'Slider',
                'image_field' => 'images',
                'editable_fields' => ['images'],
            ],
        ];

        return isset($schemas[$type]) ? $schemas[$type] : [
            'label' => ucfirst($type),
            'editable_fields' => [],
        ];
    }

    public static function parse_blocks($post_id, $post) {
        // Chỉ xử lý pages
        if ($post->post_type !== 'page') {
            return;
        }

        // Tránh infinite loop
        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
            return;
        }

        $content = $post->post_content;
        $blocks = [];
        $block_counter = 0;

        // Parse shortcode theo đúng thứ tự xuất hiện trong content (hỗ trợ cả self-closing)
        $tagnames = self::find_shortcode_tags_in_content($content);
        if (!empty($tagnames)) {
            $pattern = get_shortcode_regex($tagnames);
            preg_match_all('/' . $pattern . '/s', $content, $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                // $match indices theo get_shortcode_regex:
                // 0: full, 2: tag, 3: attrs, 4: self-closing '/', 5: inner content
                $type = isset($match[2]) ? strtolower($match[2]) : '';
                if ($type === '') {
                    continue;
                }

                // Bỏ qua các shortcode không liên quan
                if (!(strpos($type, 'ux_') === 0 || in_array($type, ['section', 'row', 'col', 'title', 'text_box', 'button'], true))) {
                    continue;
                }

                $attr_string = isset($match[3]) ? $match[3] : '';
                $attributes = self::parse_shortcode_attributes($attr_string);
                $inner_content = isset($match[5]) ? trim($match[5]) : '';
                $has_closing = (strpos($match[0], '[/' . $type . ']') !== false);
                $is_self_closing = !$has_closing;
                $self_closing_style = !empty($match[4]) ? 'slash' : 'noslash';

                // Detect block type
                $block_type = self::detect_block_type($type, $attributes, $inner_content);
                if ($block_type === 'ignore') {
                    continue;
                }

                // Get schema
                $schema = self::get_block_schema($type);

                // Parse content (cho cả text và image blocks)
                $text_content = self::extract_text_only($inner_content);
                $html_elements = self::parse_html_elements($inner_content);
                $class_hints = self::extract_class_names($inner_content);
                if (!empty($attributes['class'])) {
                    $class_hints = array_values(array_unique(array_merge($class_hints, preg_split('/\s+/', trim((string)$attributes['class'])))));
                }

                // Nếu block là image nhưng có text content -> chuyển thành mixed
                if ($block_type === 'image' && !empty($text_content)) {
                    $block_type = 'mixed';
                }

                $blocks[] = [
                    'id' => $block_counter++,
                    'type' => $type,
                    'block_type' => $block_type,
                    'label' => $schema['label'],
                    'schema' => $schema,
                    'attributes' => $attributes,
                    'content' => $inner_content,
                    'text_only' => $text_content,
                    'html_elements' => $html_elements,
                    'class_hints' => $class_hints,
                    'full_shortcode' => $match[0],
                    'self_closing' => $is_self_closing,
                    'self_closing_style' => $self_closing_style,
                ];
            }

            // Bổ sung parse cho shortcode standalone kiểu: [ux_image ...] hoặc [button ...]
            // (không có [/tag] và không có /]) - thường gặp ở data cũ.
            $remaining = preg_replace('/' . $pattern . '/s', ' ', $content);
            $standalone_tags = ['ux_image', 'button'];
            $standalone_regex = '/\[(' . implode('|', array_map('preg_quote', $standalone_tags)) . ')\b([^\]]*)\]/i';
            preg_match_all($standalone_regex, $remaining, $m2, PREG_SET_ORDER);

            foreach ($m2 as $sm) {
                $type = isset($sm[1]) ? strtolower($sm[1]) : '';
                if ($type === '') {
                    continue;
                }
                $attr_string = isset($sm[2]) ? $sm[2] : '';
                $attributes = self::parse_shortcode_attributes($attr_string);

                $inner_content = '';
                $block_type = self::detect_block_type($type, $attributes, $inner_content);
                if ($block_type === 'ignore') {
                    continue;
                }

                $schema = self::get_block_schema($type);
                $blocks[] = [
                    'id' => $block_counter++,
                    'type' => $type,
                    'block_type' => $block_type,
                    'label' => $schema['label'],
                    'schema' => $schema,
                    'attributes' => $attributes,
                    'content' => '',
                    'text_only' => '',
                    'html_elements' => [],
                    'class_hints' => self::extract_class_names($sm[0]),
                    'full_shortcode' => $sm[0],
                    'self_closing' => true,
                    'self_closing_style' => 'noslash',
                ];
            }
        }

        // Lưu vào post meta
        update_post_meta($post_id, '_twc_parsed_blocks', $blocks);
        update_post_meta($post_id, '_twc_blocks_last_parsed', time());
    }

    private static function parse_shortcode_attributes($attr_string) {
        $attributes = [];

        if (function_exists('shortcode_parse_atts')) {
            $parsed = shortcode_parse_atts($attr_string);
            if (is_array($parsed)) {
                foreach ($parsed as $k => $v) {
                    if (is_string($k)) {
                        $attributes[$k] = is_scalar($v) ? (string)$v : $v;
                    }
                }
                return $attributes;
            }
        }

        // Fallback: Parse key="value" hoặc key='value'
        preg_match_all('/(\w+)=["\']([^"\']*)["\']/', $attr_string, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $attributes[$match[1]] = $match[2];
        }

        return $attributes;
    }

    private static function replace_first_occurrence($haystack, $needle, $replacement) {
        if ($needle === '') {
            return $haystack;
        }
        $pos = strpos($haystack, $needle);
        if ($pos === false) {
            return $haystack;
        }
        return substr($haystack, 0, $pos) . $replacement . substr($haystack, $pos + strlen($needle));
    }

    private static function parse_html_elements($content) {
        $elements = [];
        
        // Loại bỏ shortcodes trước
        $content = preg_replace('/\[.*?\]/', '', $content);
        $content = trim($content);
        
        if (empty($content)) {
            return $elements;
        }
        
        // Parse HTML với DOMDocument
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $content, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        
        // Traverse DOM tree
        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query('//*[text()]');
        
        foreach ($nodes as $node) {
            if ($node->nodeType === XML_TEXT_NODE) {
                continue;
            }
            
            // Skip nếu node chỉ chứa whitespace
            $text_content = trim($node->textContent);
            if (empty($text_content)) {
                continue;
            }
            
            // Extract style attributes
            $style = $node->hasAttribute('style') ? $node->getAttribute('style') : '';
            $class = $node->hasAttribute('class') ? $node->getAttribute('class') : '';
            
            // Parse style thành array
            $style_props = self::parse_inline_style($style);
            
            $elements[] = [
                'tag' => strtolower($node->nodeName),
                'text' => $text_content,
                'style' => $style_props,
                'class' => $class,
                'raw_html' => $dom->saveHTML($node),
            ];
        }
        
        return $elements;
    }
    
    private static function parse_inline_style($style_string) {
        $styles = [];
        if (empty($style_string)) {
            return $styles;
        }
        
        $parts = explode(';', $style_string);
        foreach ($parts as $part) {
            $part = trim($part);
            if (empty($part)) continue;
            
            if (strpos($part, ':') !== false) {
                list($prop, $value) = explode(':', $part, 2);
                $styles[trim($prop)] = trim($value);
            }
        }
        
        return $styles;
    }
    
    private static function extract_text_only($content) {
        // Loại bỏ shortcodes
        $content = preg_replace('/\[.*?\]/', '', $content);
        
        // Loại bỏ HTML tags
        $content = wp_strip_all_tags($content);
        
        // Trim và collapse whitespace
        $content = trim(preg_replace('/\s+/', ' ', $content));
        
        return $content;
    }

    public static function get_page_blocks($post_id) {
        $blocks = get_post_meta($post_id, '_twc_parsed_blocks', true);

        if (!is_array($blocks)) {
            $post = get_post($post_id);
            if ($post) {
                self::parse_blocks($post_id, $post);
                $blocks = get_post_meta($post_id, '_twc_parsed_blocks', true);
            }
        }
        
        if (!is_array($blocks)) {
            return [];
        }
        
        // Kiểm tra xem có block nào thiếu 'block_type' không (data cũ)
        $needs_reparse = false;
        foreach ($blocks as $block) {
            if (!isset($block['block_type']) || !isset($block['schema'])) {
                $needs_reparse = true;
                break;
            }
        }
        
        // Auto re-parse nếu cần
        if ($needs_reparse && !empty($blocks)) {
            $post = get_post($post_id);
            if ($post) {
                self::parse_blocks($post_id, $post);
                // Lấy lại blocks sau khi re-parse
                $blocks = get_post_meta($post_id, '_twc_parsed_blocks', true);
                $blocks = is_array($blocks) ? $blocks : [];
            }
        }
        
        return $blocks;
    }

    public static function update_block($post_id, $block_id, $new_data) {
        $post = get_post($post_id);
        if (!$post) {
            return false;
        }

        $blocks = self::get_page_blocks($post_id);
        
        // Tìm block theo ID
        $block_index = -1;
        foreach ($blocks as $i => $b) {
            if ($b['id'] == $block_id) {
                $block_index = $i;
                break;
            }
        }

        if ($block_index === -1) {
            return false;
        }

        $block = $blocks[$block_index];
        $content = $post->post_content;

        // Build shortcode mới
        $new_shortcode = self::save_blocks($block, $new_data);

        // Replace trong content (chỉ 1 lần)
        $content = self::replace_first_occurrence($content, $block['full_shortcode'], $new_shortcode);

        // Update post
        remove_action('save_post', [__CLASS__, 'parse_blocks'], 10);
        wp_update_post([
            'ID' => $post_id,
            'post_content' => $content,
        ]);
        add_action('save_post', [__CLASS__, 'parse_blocks'], 10, 2);

        // Re-parse
        self::parse_blocks($post_id, get_post($post_id));

        return true;
    }

    private static function save_blocks($block, $new_data) {
        $type = $block['type'];
        $attributes = $block['attributes'];
        $content = $block['content'];

        $self_closing = !empty($block['self_closing']);
        $self_closing_style = !empty($block['self_closing_style']) ? $block['self_closing_style'] : 'noslash';

        // Update attributes với data mới
        foreach ($new_data as $key => $value) {
            if ($key === 'text_content') {
                // Update content (cho text block). Nếu là self-closing thì bỏ qua để tránh phá shortcode.
                if (!$self_closing) {
                    $content = $value;
                }
            } else {
                // Update attribute
                $attributes[$key] = $value;
            }
        }

        // Build attribute string
        $attr_string = '';
        foreach ($attributes as $key => $value) {
            $attr_string .= ' ' . $key . '="' . esc_attr($value) . '"';
        }

        if ($self_closing) {
            $slash = ($self_closing_style === 'slash') ? ' /' : '';
            return '[' . $type . $attr_string . $slash . ']';
        }

        return '[' . $type . $attr_string . ']' . $content . '[/' . $type . ']';
    }

    public static function get_pages_with_blocks() {
        $pages = get_pages([
            'post_type' => 'page',
            'post_status' => 'publish',
        ]);

        $result = [];
        foreach ($pages as $page) {
            $blocks = self::get_page_blocks($page->ID);
            if (!empty($blocks)) {
                // Preview: ưu tiên ảnh, nếu không có thì lấy trích đoạn text
                $preview_image = '';
                $preview_text = '';
                foreach ($blocks as $b) {
                    if (empty($preview_image) && (isset($b['block_type']) && ($b['block_type'] === 'image' || $b['block_type'] === 'mixed'))) {
                        $schema = isset($b['schema']) ? $b['schema'] : [];
                        $attrs = isset($b['attributes']) ? $b['attributes'] : [];

                        // Slider
                        if (!empty($b['type']) && $b['type'] === 'ux_slider') {
                            $ids_str = '';
                            if (!empty($attrs['ids'])) {
                                $ids_str = $attrs['ids'];
                            } elseif (!empty($attrs['images'])) {
                                $ids_str = $attrs['images'];
                            }
                            if ($ids_str) {
                                $ids = explode(',', $ids_str);
                                foreach ($ids as $id) {
                                    $url = wp_get_attachment_image_url(trim($id), 'thumbnail');
                                    if ($url) {
                                        $preview_image = $url;
                                        break;
                                    }
                                }
                            }
                        } else {
                            $img_val = '';
                            if (!empty($schema['image_field']) && !empty($attrs[$schema['image_field']])) {
                                $img_val = $attrs[$schema['image_field']];
                            } elseif (!empty($schema['image_field_alt']) && is_array($schema['image_field_alt'])) {
                                foreach ($schema['image_field_alt'] as $af) {
                                    if (!empty($attrs[$af])) {
                                        $img_val = $attrs[$af];
                                        break;
                                    }
                                }
                            } else {
                                // fallback heuristic
                                foreach (['image_id', 'src', 'id', 'bg', 'bg_image', 'background', 'image', 'img'] as $k) {
                                    if (!empty($attrs[$k])) {
                                        $img_val = $attrs[$k];
                                        break;
                                    }
                                }
                            }

                            if ($img_val) {
                                if (is_numeric($img_val)) {
                                    $url = wp_get_attachment_image_url($img_val, 'thumbnail');
                                    if ($url) {
                                        $preview_image = $url;
                                    }
                                } else {
                                    $preview_image = $img_val;
                                }
                            }
                        }
                    }

                    if (empty($preview_text)) {
                        $txt = !empty($b['text_only']) ? $b['text_only'] : '';
                        if (!empty($txt)) {
                            $preview_text = $txt;
                        }
                    }

                    if (!empty($preview_image) && !empty($preview_text)) {
                        break;
                    }
                }

                $result[] = [
                    'id' => $page->ID,
                    'title' => $page->post_title,
                    'slug' => $page->post_name,
                    'block_count' => count($blocks),
                    'preview_image' => $preview_image,
                    'preview_text' => $preview_text,
                ];
            }
        }

        return $result;
    }
}
