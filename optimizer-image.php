<?php
/*
Plugin Name: Optimizer-Image
Description: Resize & compress images automatically (PNG, JPEG, WEBP).
Version: 1.2
Author: dokyanh220
*/

if (!defined('ABSPATH')) exit;

define('OPTIMIZER_IMAGE_DIR', plugin_dir_path(__FILE__));

/**
 * Helper ghi log debug
 */
// if (!function_exists('write_log')) {
//     function write_log($msg) {
//         if (defined('WP_DEBUG') && WP_DEBUG === true) {
//             error_log('[Optimizer-Image] ' . (is_array($msg) || is_object($msg) ? print_r($msg, true) : $msg));
//         }
//     }
// }

add_filter('wp_handle_upload', 'optimizer_handle_upload');

function optimizer_handle_upload($upload) {
    if (!isset($upload['file']) || !isset($upload['type'])) {
        // write_log('Upload object thiếu thuộc tính file/type');
        return $upload;
    }

    if (isset($upload['error']) && $upload['error'] != 0) {
        // write_log('Upload có lỗi: ' . $upload['error']);
        return $upload;
    }

    $file = $upload['file'];
    $type = $upload['type'];

    if (!in_array($type, ['image/jpeg', 'image/png', 'image/webp'])) {
        // write_log('File bỏ qua do không phải ảnh hợp lệ: ' . $type);
        return $upload;
    }

    // Đảm bảo file PNG/JPG/WEBP còn tồn tại sau upload
    if (!file_exists($file)) {
        // write_log("Không tìm thấy file upload: $file");
        return $upload;
    }

    $size_before = filesize($file);
    $size_before_kb = round($size_before / 1024, 2);

    // Bỏ qua nếu file quá nhỏ
    if ($size_before_kb <= 60) {
        // write_log("File quá nhỏ, không nén: {$file} ({$size_before_kb}KB)");
        return $upload;
    }

    // Khởi tạo editor
    $editor = wp_get_image_editor($file);
    if (is_wp_error($editor)) {
        // write_log("Không thể khởi tạo editor cho: $file");
        return $upload;
    }

    // Tự động xoay theo EXIF nếu có
    if (method_exists($editor, 'maybe_exif_rotate')) {
        $editor->maybe_exif_rotate();
    }

    // Resize nếu quá lớn
    $size = $editor->get_size();
    if (is_array($size) && isset($size['width']) && $size['width'] > 1920) {
        $editor->resize(1920, null, false);
        $editor->save($file); // Cập nhật file đã resize trước khi nén sâu
        // write_log("Đã resize ảnh xuống 1920px: $file");
    }

    // Nén file
    if ($type === 'image/png') {
        // PNG dùng pngquant
        $result = optimizer_run_pngquant($file);
        if ($result) {
            // write_log("PNG được nén bởi pngquant: $file");
        } else {
            // write_log("PNG KHÔNG được nén bởi pngquant: $file");
        }
    } else {
        // JPEG/WEBP dùng WP Editor
        $editor->set_quality(80);
        $editor->save($file);
        // write_log("Đã nén JPEG/WEBP qua WP Editor: $file");
    }

    // Ghi log kết quả cuối cùng
    clearstatcache();
    $size_after_kb = round(@filesize($file) / 1024, 2);
    // write_log("Tối ưu xong ($type): {$size_before_kb}KB -> {$size_after_kb}KB");

    return $upload;
}

function optimizer_run_pngquant($file) {
    // Chỉ chạy nếu exec tồn tại
    if (!function_exists('exec')) {
        // write_log('PNGQUANT Skip: exec() is disabled on this host');
        return false;
    }

    $is_windows = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN');
    $bin_name = $is_windows ? 'pngquant.exe' : 'pngquant';
    $local_bin = OPTIMIZER_IMAGE_DIR . $bin_name; // plugin_dir_path kết thúc /
    $bin = file_exists($local_bin) ? $local_bin : $bin_name; // fallback PATH
    
    // Kiểm tra tồn tại file thực thi
    if (!file_exists($local_bin)) {
        // write_log("PNGQUANT Error: Thiếu file thực thi $bin_name tại $local_bin");
        return false;
    }
    // Kiểm tra quyền thực thi
    if (!$is_windows && !is_executable($local_bin)) {
        // write_log("PNGQUANT Error: File $local_bin chưa có quyền thực thi (chmod +x)");
        return false;
    }

    // Chuẩn bị lệnh gọi
    if ($is_windows) {
        $cmd = '"' . $bin . '" --speed 3 --force --strip --skip-if-larger --ext .png -- "' . $file . '" 2>&1';
    } else {
        $cmd = escapeshellcmd($bin) . " --speed 3 --force --strip --skip-if-larger --ext .png -- " . escapeshellarg($file) . " 2>&1";
    }

    exec($cmd, $output, $code);

    // Code 0: Thành công, 98: Skip do file nén lớn hơn file gốc
    if ($code === 0 || $code === 98) {
        // write_log("PNGQUANT OK. Lệnh: $cmd | Code: $code | Output: " . implode(', ', $output));
        return true;
    } else {
        // write_log("PNGQUANT FAIL. Lệnh: $cmd | Code: $code | Output: " . implode(', ', $output));
        return false;
    }
}

// Ngăn WordPress tạo thêm ảnh gốc "-scaled" nếu ảnh quá to
add_filter('big_image_size_threshold', '__return_false');