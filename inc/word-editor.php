<?php
/**
 * MTsN 1 Blitar - Microsoft Word Style Editor for Articles
 *
 * Mengubah halaman editor artikel/berita menjadi Word Editor lengkap
 * dengan menu layout teks (Font, Ukuran, Rata Kiri-Kanan/Justify, Tabel,
 * Warna Teks, Highlight, Indent, Line Height, Simbol, dan Kertas Dokumen Word).
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Helper: Daftar post type yang menggunakan Word Editor
 */
function mtsn1_word_editor_supported_post_types() {
    return apply_filters( 'mtsn1_word_editor_post_types', array( 'post', 'editorial', 'pengumuman', 'agenda', 'blog', 'download', 'page' ) );
}

/**
 * 1. Tentukan apakah menggunakan Word Editor (Classic TinyMCE) atau Block Editor
 */
add_filter( 'use_block_editor_for_post', 'mtsn1_word_editor_toggle_editor', 20, 2 );
function mtsn1_word_editor_toggle_editor( $use_block_editor, $post ) {
    if ( ! $post ) {
        return $use_block_editor;
    }

    // Override langsung melalui parameter URL: ?editor=classic atau ?editor=block
    if ( isset( $_GET['editor'] ) ) {
        if ( $_GET['editor'] === 'classic' || $_GET['editor'] === 'word' ) {
            return false;
        }
        if ( $_GET['editor'] === 'block' || $_GET['editor'] === 'gutenberg' ) {
            return true;
        }
    }
    if ( isset( $_GET['classic-editor'] ) ) {
        return false;
    }

    // Untuk post type yang didukung (post, editorial, blog): Default ke Word Editor
    $supported = mtsn1_word_editor_supported_post_types();
    if ( in_array( $post->post_type, $supported, true ) ) {
        $disabled = get_option( 'mtsn1_disable_word_editor', false );
        if ( $disabled ) {
            return true;
        }
        return false; // Aktifkan Word Editor (Classic WYSIWYG)
    }

    return $use_block_editor;
}

add_filter( 'use_block_editor_for_post_type', 'mtsn1_word_editor_toggle_by_post_type', 20, 2 );
function mtsn1_word_editor_toggle_by_post_type( $use_block_editor, $post_type ) {
    if ( isset( $_GET['editor'] ) ) {
        if ( $_GET['editor'] === 'classic' || $_GET['editor'] === 'word' ) {
            return false;
        }
        if ( $_GET['editor'] === 'block' || $_GET['editor'] === 'gutenberg' ) {
            return true;
        }
    }
    if ( isset( $_GET['classic-editor'] ) ) {
        return false;
    }

    $supported = mtsn1_word_editor_supported_post_types();
    if ( in_array( $post_type, $supported, true ) ) {
        $disabled = get_option( 'mtsn1_disable_word_editor', false );
        if ( $disabled ) {
            return true;
        }
        return false;
    }

    return $use_block_editor;
}

/**
 * 2. Daftarkan Plugin Eksternal TinyMCE (Table, Search-Replace, Code, dll.)
 */
add_filter( 'mce_external_plugins', 'mtsn1_word_editor_register_plugins', 9999 );
function mtsn1_word_editor_register_plugins( $plugins ) {
    $theme_dir = get_template_directory() . '/assets/tinymce/';
    $theme_uri = get_template_directory_uri() . '/assets/tinymce/';

    $needed = array(
        'table'          => 'table/plugin.min.js',
        'searchreplace'  => 'searchreplace/plugin.min.js',
        'code'           => 'code/plugin.min.js',
        'insertdatetime' => 'insertdatetime/plugin.min.js',
        'nonbreaking'    => 'nonbreaking/plugin.min.js',
        'print'          => 'print/plugin.min.js',
        'visualblocks'   => 'visualblocks/plugin.min.js',
        'visualchars'    => 'visualchars/plugin.min.js',
        'advlist'        => 'advlist/plugin.min.js',
        'wptadv'         => 'wptadv/plugin.min.js',
        'contextmenu'    => 'contextmenu/plugin.min.js',
    );

    foreach ( $needed as $name => $rel ) {
        if ( ! isset( $plugins[ $name ] ) && file_exists( $theme_dir . $rel ) ) {
            $plugins[ $name ] = $theme_uri . $rel;
        }
    }

    // Plugin Tata Letak & Pengaturan Gambar ala Microsoft Word
    $plugins['mtsn1_word_img'] = $theme_uri . 'mtsn1_word_img/plugin.js';

    return $plugins;
}

/**
 * 3. Konfigurasi Toolbar TinyMCE Minimalis (1 Baris Esensial Bersih)
 *    Tombol tambahan (Font, Ukuran, Highlight, Simbol, dll.) disembunyikan rapi
 *    di balik tombol toggle "Alat Lainnya" (wp_adv) agar tampilan tetap lega.
 */
add_filter( 'mce_buttons', 'mtsn1_word_editor_buttons_row_1', 9999, 2 );
function mtsn1_word_editor_buttons_row_1( $buttons, $editor_id = 'content' ) {
    return array(
        'mtsn1_add_media',     // + Media (ringkas)
        'mtsn1_image_layout',  // Tata Letak Gambar
        'formatselect',        // Paragraf / Heading
        'bold',                // Tebal
        'italic',              // Miring
        'underline',           // Garis Bawah
        'forecolor',           // Warna Teks
        'alignleft',           // Rata Kiri
        'aligncenter',         // Rata Tengah
        'alignright',          // Rata Kanan
        'alignjustify',        // Rata Kiri-Kanan (Justify)
        'bullist',             // Daftar Poin
        'numlist',             // Daftar Angka
        'blockquote',          // Kutipan
        'link',                // Tautan
        'table',               // Tabel
        'removeformat',        // Hapus Format
        'undo',                // Undo
        'redo',                // Redo
        'wp_adv',              // Toggle Baris Tambahan (Tersembunyi Default)
    );
}

/**
 * 4. Baris 2 (Tersembunyi Secara Default — Muncul Hanya Saat Klik Tombol "Alat Lainnya")
 */
add_filter( 'mce_buttons_2', 'mtsn1_word_editor_buttons_row_2', 9999, 2 );
function mtsn1_word_editor_buttons_row_2( $buttons, $editor_id = 'content' ) {
    return array(
        'fontselect',
        'fontsizeselect',
        'strikethrough',
        'backcolor',
        'outdent',
        'indent',
        'hr',
        'unlink',
        'subscript',
        'superscript',
        'charmap',
        'searchreplace',
        'fullscreen',
    );
}

add_filter( 'mce_buttons_3', 'mtsn1_word_editor_buttons_row_3', 9999, 2 );
function mtsn1_word_editor_buttons_row_3( $buttons, $editor_id = 'content' ) {
    return array();
}

/**
 * 5. Konfigurasi TinyMCE Minimalis: Tanpa Menubar Kaku, Baris 2 Terlipat, Klik Kanan Tetap Lengkap
 */
add_filter( 'tiny_mce_before_init', 'mtsn1_word_editor_tinymce_init', 9999 );
function mtsn1_word_editor_tinymce_init( $init ) {
    // 1. Sembunyikan Menubar MS Word jadul (File/Edit/View/Insert...) agar jauh lebih minimalis
    $init['menubar'] = false;

    // 2. Context Menu Lengkap saat Klik Kanan pada Gambar atau Tabel
    $init['contextmenu'] = 'mtsn1_menu_wrap_text | mtsn1_menu_edit_picture mtsn1_menu_caption | mtsn1_menu_delete | inserttable cell row column deletetable';

    // 3. Lipat baris tombol lanjutan secara default (tetap bisa dibuka 1 klik)
    $init['wordpress_adv_hidden'] = true;

    // 4. Matikan Autoresize agar tinggi editor terkunci rapi tanpa tembus saat scroll
    $init['wp_autoresize_on'] = false;
    $init['height'] = 520;
    $init['elementpath'] = false;

    // 5. Tambahkan Tombol "+ Media" & "Gambar" Ringkas di Toolbar TinyMCE
    $init['setup'] = 'function(editor) {
        editor.addButton("mtsn1_add_media", {
            text: "Media",
            icon: "image",
            tooltip: "Tambah Media (Foto / Dokumen)",
            onclick: function() {
                var btn = document.getElementById("insert-media-button");
                if (btn) {
                    btn.click();
                }
            }
        });

        editor.addButton("mtsn1_image_layout", {
            type: "menubutton",
            text: "Layout",
            icon: "preview",
            tooltip: "Tata Letak & Wrap Text Gambar",
            menu: [
                {
                    text: "Lebar Penuh Dokumen (100% Full Width)",
                    icon: "line",
                    onclick: function() {
                        var node = editor.selection.getNode();
                        var img = node.nodeName === "IMG" ? node : node.querySelector("img");
                        if (img) {
                            img.className = (img.className || "").replace(/\b(alignleft|alignright|alignnone|aligncenter)\b/g, "").trim() + " aligncenter size-full";
                            img.style.float = "none";
                            img.style.width = "100%";
                            img.style.maxWidth = "100%";
                            img.style.height = "auto";
                            img.style.margin = "20px auto";
                            img.style.display = "block";
                            img.style.clear = "both";
                            img.setAttribute("width", "100%");
                            editor.nodeChanged();
                        } else {
                            editor.windowManager.alert("Silakan klik gambar di dalam dokumen terlebih dahulu.");
                        }
                    }
                },
                {
                    text: "Square - Kanan (Bungkus Teks di Kiri)",
                    icon: "alignright",
                    onclick: function() {
                        var node = editor.selection.getNode();
                        var img = node.nodeName === "IMG" ? node : node.querySelector("img");
                        if (img) {
                            img.className = (img.className || "").replace(/\b(alignleft|alignright|alignnone|aligncenter)\b/g, "").trim() + " alignright";
                            img.style.float = "right";
                            img.style.width = "auto";
                            img.style.maxWidth = "50%";
                            img.style.height = "auto";
                            img.style.margin = "8px 0 16px 24px";
                            img.style.display = "inline";
                            img.style.clear = "right";
                            editor.nodeChanged();
                        } else {
                            editor.windowManager.alert("Silakan klik gambar di dalam dokumen terlebih dahulu.");
                        }
                    }
                },
                {
                    text: "Square - Kiri (Bungkus Teks di Kanan)",
                    icon: "alignleft",
                    onclick: function() {
                        var node = editor.selection.getNode();
                        var img = node.nodeName === "IMG" ? node : node.querySelector("img");
                        if (img) {
                            img.className = (img.className || "").replace(/\b(alignleft|alignright|alignnone|aligncenter)\b/g, "").trim() + " alignleft";
                            img.style.float = "left";
                            img.style.width = "auto";
                            img.style.maxWidth = "50%";
                            img.style.height = "auto";
                            img.style.margin = "8px 24px 16px 0";
                            img.style.display = "inline";
                            img.style.clear = "left";
                            editor.nodeChanged();
                        } else {
                            editor.windowManager.alert("Silakan klik gambar di dalam dokumen terlebih dahulu.");
                        }
                    }
                },
                {
                    text: "Di Tengah (Center Standar)",
                    icon: "aligncenter",
                    onclick: function() {
                        var node = editor.selection.getNode();
                        var img = node.nodeName === "IMG" ? node : node.querySelector("img");
                        if (img) {
                            img.className = (img.className || "").replace(/\b(alignleft|alignright|alignnone|aligncenter)\b/g, "").trim() + " aligncenter";
                            img.style.float = "none";
                            img.style.margin = "20px auto";
                            img.style.display = "block";
                            img.style.clear = "both";
                            editor.nodeChanged();
                        } else {
                            editor.windowManager.alert("Silakan klik gambar di dalam dokumen terlebih dahulu.");
                        }
                    }
                },
                {
                    text: "Sejajar Teks (In Line with Text)",
                    icon: "alignnone",
                    onclick: function() {
                        var node = editor.selection.getNode();
                        var img = node.nodeName === "IMG" ? node : node.querySelector("img");
                        if (img) {
                            img.className = (img.className || "").replace(/\b(alignleft|alignright|alignnone|aligncenter)\b/g, "").trim() + " alignnone";
                            img.style.float = "none";
                            img.style.display = "inline-block";
                            img.style.margin = "8px 12px";
                            editor.nodeChanged();
                        } else {
                            editor.windowManager.alert("Silakan klik gambar di dalam dokumen terlebih dahulu.");
                        }
                    }
                }
            ]
        });
    }';

    // 5. Koleksi Font Populer Microsoft Word & Standar Dokumen
    $init['font_formats'] = 'Calibri=calibri,candara,segoe,segoe ui,optima,arial,sans-serif;' .
                            'Times New Roman=times new roman,times,serif;' .
                            'Arial=arial,helvetica,sans-serif;' .
                            'Segoe UI=segoe ui,arial,sans-serif;' .
                            'Georgia=georgia,palatino,serif;' .
                            'Tahoma=tahoma,arial,helvetica,sans-serif;' .
                            'Trebuchet MS=trebuchet ms,geneva,sans-serif;' .
                            'Verdana=verdana,geneva,sans-serif;' .
                            'Courier New=courier new,courier,monospace;' .
                            'Comic Sans MS=comic sans ms,sans-serif;';

    // 6. Pilihan Ukuran Font Lengkap (pt)
    $init['fontsize_formats'] = '8pt 9pt 10pt 11pt 12pt 13pt 14pt 16pt 18pt 20pt 24pt 28pt 32pt 36pt 48pt 72pt';

    // 7. Muat Stylesheet Kanvas Minimalis ke dalam Editor Iframe (dengan cache-busting otomatis)
    $css_path = get_template_directory() . '/assets/css/word-editor-content.css';
    $css_ver  = file_exists( $css_path ) ? filemtime( $css_path ) : '2.0';
    $css_url  = get_template_directory_uri() . '/assets/css/word-editor-content.css?ver=' . $css_ver;
    if ( ! empty( $init['content_css'] ) ) {
        $init['content_css'] .= ',' . $css_url;
    } else {
        $init['content_css'] = $css_url;
    }

    return $init;
}

/**
 * 6. Nonaktifkan Skrip editor-expand yang Membuat Toolbar Lepas / Tembus
 */
add_action( 'admin_enqueue_scripts', 'mtsn1_word_editor_disable_expand', 999 );
function mtsn1_word_editor_disable_expand( $hook ) {
    if ( in_array( $hook, array( 'post.php', 'post-new.php' ) ) ) {
        wp_dequeue_script( 'editor-expand' );
    }
}

/**
 * 7. Styling Admin: Tata Letak Kompak, Berderet, Solid (100% Anti-Tembus saat Scroll)
 */
add_action( 'admin_head-post.php', 'mtsn1_word_editor_admin_styles' );
add_action( 'admin_head-post-new.php', 'mtsn1_word_editor_admin_styles' );
function mtsn1_word_editor_admin_styles() {
    global $post, $typenow;
    $post_type = $post ? $post->post_type : ( isset( $typenow ) ? $typenow : ( isset( $_GET['post_type'] ) ? sanitize_text_field( $_GET['post_type'] ) : 'post' ) );

    $supported = mtsn1_word_editor_supported_post_types();
    if ( ! in_array( $post_type, $supported, true ) ) {
        return;
    }

    if ( $post && use_block_editor_for_post( $post ) ) {
        return;
    }
    ?>
    <style>
        /* Sembunyikan bar tombol media lama karena sudah menyatu langsung di dalam toolbar */
        #wp-content-media-buttons {
            display: none !important;
        }

        /* Frame Editor Minimalis Bergaya Tailwind */
        #wp-content-wrap {
            position: relative !important;
            background: #ffffff !important;
            border-radius: 14px !important;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05) !important;
        }
        #wp-content-editor-container {
            border: none !important;
            background: transparent !important;
        }

        /* Segmented Pill [Visual | Code] Rapi di Sudut Kanan Atas Toolbar */
        #wp-content-editor-tools {
            position: absolute !important;
            top: 8px !important;
            right: 10px !important;
            z-index: 30 !important;
            padding: 0 !important;
            margin: 0 !important;
            background: transparent !important;
            border: none !important;
            height: auto !important;
            line-height: 1 !important;
            display: inline-flex !important;
            justify-content: flex-end !important;
            align-items: center !important;
            pointer-events: auto !important;
        }

        .wp-editor-tabs {
            float: none !important;
            margin: 0 !important;
            background: #f1f5f9 !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 9999px !important;
            padding: 2px !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 2px !important;
            box-shadow: none !important;
        }
        .wp-editor-tabs .wp-switch-editor {
            float: none !important;
            position: static !important;
            top: auto !important;
            margin: 0 !important;
            border: none !important;
            background: transparent !important;
            color: #64748b !important;
            font-size: 11px !important;
            font-weight: 700 !important;
            letter-spacing: 0.02em !important;
            padding: 0 10px !important;
            height: 24px !important;
            line-height: 24px !important;
            border-radius: 9999px !important;
            cursor: pointer !important;
            transition: all 0.14s ease !important;
            box-shadow: none !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            box-sizing: border-box !important;
            outline: none !important;
            text-decoration: none !important;
        }
        .wp-editor-tabs #content-tmce::before,
        .wp-editor-tabs #content-html::before {
            display: none !important;
            content: none !important;
        }
        .wp-editor-tabs .wp-switch-editor:hover {
            color: #0f172a !important;
            background: rgba(255, 255, 255, 0.85) !important;
        }
        .wp-editor-tabs .wp-switch-editor.html-active,
        .wp-editor-tabs .wp-switch-editor.tmce-active {
            background: #059669 !important;
            color: #ffffff !important;
            box-shadow: 0 1px 3px rgba(5, 150, 105, 0.3) !important;
        }

        /* TinyMCE Shell Minimalis */
        #wp-content-wrap .mce-tinymce {
            border: 1px solid #e2e8f0 !important;
            border-radius: 14px !important;
            background: #ffffff !important;
            position: static !important;
            overflow: hidden !important;
            box-shadow: none !important;
        }
        #wp-content-wrap .mce-top-part {
            background: #ffffff !important;
            position: static !important;
        }
        #wp-content-wrap .mce-menubar {
            display: none !important;
        }

        /* Toolbar Minimalis 1 Baris Bersih dengan Ruang Pill [Visual | Code] di Kanan */
        #wp-content-wrap .mce-toolbar-grp {
            background: #f8fafc !important;
            border-bottom: 1px solid #e2e8f0 !important;
            padding: 6px 136px 6px 10px !important;
            position: static !important;
        }
        #wp-content-wrap .mce-toolbar-grp .mce-toolbar {
            display: flex !important;
            flex-wrap: wrap !important;
            align-items: center !important;
            gap: 2px !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        #wp-content-wrap .mce-toolbar-grp .mce-toolbar + .mce-toolbar {
            margin-top: 5px !important;
            padding-top: 5px !important;
            border-top: 1px dashed #e2e8f0 !important;
        }
        #wp-content-wrap .mce-toolbar .mce-btn-group {
            display: inline-flex !important;
            align-items: center !important;
            padding: 0 4px 0 0 !important;
            margin: 0 2px 0 0 !important;
            border-right: none !important;
        }
        #wp-content-wrap .mce-btn {
            border-radius: 7px !important;
            border: 1px solid transparent !important;
            background: transparent !important;
            margin: 1px !important;
            transition: background-color 0.12s ease, border-color 0.12s ease !important;
        }
        #wp-content-wrap .mce-btn button {
            padding: 3px 5px !important;
        }
        #wp-content-wrap .mce-btn:hover {
            background: #e2e8f0 !important;
            border-color: transparent !important;
        }
        #wp-content-wrap .mce-btn.mce-active {
            background: #ecfdf5 !important;
            border-color: #a7f3d0 !important;
        }
        #wp-content-wrap .mce-btn.mce-active .mce-ico {
            color: #047857 !important;
        }
        #wp-content-wrap .mce-listbox {
            background: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 7px !important;
        }
        #wp-content-wrap .mce-listbox button {
            font-size: 12px !important;
            font-weight: 600 !important;
            color: #334155 !important;
            padding: 3px 18px 3px 8px !important;
        }

        /* Tombol Media Minimalis (Hijau Emerald) */
        #wp-content-wrap .mce-btn[aria-label*="Tambah Media"] {
            background: #059669 !important;
            border: 1px solid #047857 !important;
            border-radius: 8px !important;
            margin-right: 4px !important;
        }
        #wp-content-wrap .mce-btn[aria-label*="Tambah Media"] .mce-ico,
        #wp-content-wrap .mce-btn[aria-label*="Tambah Media"] .mce-txt {
            color: #ffffff !important;
        }
        #wp-content-wrap .mce-btn[aria-label*="Tambah Media"] .mce-txt {
            font-weight: 700 !important;
            font-size: 12px !important;
            padding-left: 3px !important;
        }
        #wp-content-wrap .mce-btn[aria-label*="Tambah Media"]:hover {
            background: #047857 !important;
        }

        /* Tombol Layout Gambar Minimalis */
        #wp-content-wrap .mce-btn[aria-label*="Tata Letak"] {
            background: #ecfdf5 !important;
            border: 1px solid #a7f3d0 !important;
            border-radius: 8px !important;
            margin-right: 4px !important;
        }
        #wp-content-wrap .mce-btn[aria-label*="Tata Letak"] .mce-ico {
            color: #059669 !important;
        }
        #wp-content-wrap .mce-btn[aria-label*="Tata Letak"] .mce-txt {
            color: #065f46 !important;
            font-weight: 700 !important;
            font-size: 12px !important;
            padding-left: 2px !important;
        }
        #wp-content-wrap .mce-btn[aria-label*="Tata Letak"]:hover {
            background: #d1fae5 !important;
            border-color: #6ee7b7 !important;
        }

        /* Toolbar Mengambang Gambar (Inline Floating Toolbar) */
        .mce-toolbar-grp.inline-toolbar-grp {
            background: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 10px !important;
            box-shadow: 0 8px 22px rgba(15, 23, 42, 0.14) !important;
            padding: 3px 4px !important;
            z-index: 99999 !important;
        }
        .inline-toolbar-grp .mce-btn {
            border-radius: 6px !important;
            margin: 1px !important;
            background: transparent !important;
            border: 1px solid transparent !important;
            transition: all 0.14s ease !important;
        }
        .inline-toolbar-grp .mce-btn:hover {
            background: #f1f5f9 !important;
            border-color: #cbd5e1 !important;
        }
        .inline-toolbar-grp .mce-btn.mce-active {
            background: #059669 !important;
            border-color: #047857 !important;
        }
        .inline-toolbar-grp .mce-btn.mce-active .dashicons,
        .inline-toolbar-grp .mce-btn.mce-active .mce-ico {
            color: #ffffff !important;
        }
        .inline-toolbar-grp .mce-btn[aria-label*="Edit"] {
            background: #ecfdf5 !important;
            border-color: #a7f3d0 !important;
        }
        .inline-toolbar-grp .mce-btn[aria-label*="Edit"] .dashicons,
        .inline-toolbar-grp .mce-btn[aria-label*="Edit"] .mce-ico {
            color: #047857 !important;
        }
        .inline-toolbar-grp .mce-btn[aria-label*="Hapus"],
        .inline-toolbar-grp .mce-btn[aria-label*="Remove"] {
            background: #fef2f2 !important;
            border-color: #fecaca !important;
        }
        .inline-toolbar-grp .mce-btn[aria-label*="Hapus"] .dashicons,
        .inline-toolbar-grp .mce-btn[aria-label*="Remove"] .dashicons {
            color: #dc2626 !important;
        }

        /* Statusbar Minimalis (Tanpa Teks Path "p") */
        #wp-content-wrap .mce-statusbar {
            background: #ffffff !important;
            border-top: 1px solid #f1f5f9 !important;
            border-radius: 0 0 14px 14px !important;
        }
        #wp-content-wrap .mce-statusbar .mce-path {
            display: none !important;
        }
        #post-status-info {
            border: 0 !important;
            background: transparent !important;
            box-shadow: none !important;
            color: #64748b !important;
            font-size: 11.5px !important;
        }

        /* Area Tulis Putih Bersih Penuh */
        #content_ifr {
            background: #ffffff !important;
            height: 520px !important;
            min-height: 400px !important;
            display: block !important;
        }

        /* Mode Code (HTML / Quicktags) Minimalis */
        .quicktags-toolbar {
            background: #f8fafc !important;
            border: 1px solid #e2e8f0 !important;
            border-bottom: 1px solid #e2e8f0 !important;
            border-radius: 14px 14px 0 0 !important;
            padding: 7px 136px 7px 10px !important;
            min-height: 42px !important;
            box-sizing: border-box !important;
            position: static !important;
        }
        .quicktags-toolbar input.button {
            background: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 7px !important;
            color: #334155 !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            padding: 2px 9px !important;
            height: 28px !important;
            line-height: 24px !important;
            margin: 1px 2px !important;
            cursor: pointer !important;
            box-shadow: none !important;
        }
        .quicktags-toolbar input.button:hover {
            background: #ecfdf5 !important;
            border-color: #a7f3d0 !important;
            color: #047857 !important;
        }
        #wp-content-wrap.html-active textarea#content {
            border-radius: 0 0 14px 14px !important;
            border: 1px solid #e2e8f0 !important;
            border-top: none !important;
            font-family: Consolas, Monaco, 'Courier New', monospace !important;
            font-size: 13px !important;
            line-height: 1.65 !important;
            padding: 18px 20px !important;
            background: #ffffff !important;
            height: 520px !important;
            box-sizing: border-box !important;
        }

        /* Responsif Tablet / Ponsel */
        @media screen and (max-width: 782px) {
            #wp-content-editor-tools {
                position: static !important;
                background: #f8fafc !important;
                border-bottom: 1px solid #e2e8f0 !important;
                padding: 6px 10px !important;
                border-radius: 14px 14px 0 0 !important;
            }
            #wp-content-wrap .mce-toolbar-grp,
            .quicktags-toolbar {
                padding-right: 10px !important;
            }
        }
    </style>
    <?php
}

/**
 * 8. Tampilkan Tombol Aksi di Daftar Artikel (Word Editor vs Block Editor)
 */
add_filter( 'post_row_actions', 'mtsn1_word_editor_add_row_actions', 10, 2 );
add_filter( 'page_row_actions', 'mtsn1_word_editor_add_row_actions', 10, 2 );
function mtsn1_word_editor_add_row_actions( $actions, $post ) {
    $supported = mtsn1_word_editor_supported_post_types();
    if ( in_array( $post->post_type, $supported, true ) ) {
        $word_url  = admin_url( 'post.php?post=' . $post->ID . '&action=edit&editor=classic' );
        $block_url = admin_url( 'post.php?post=' . $post->ID . '&action=edit&editor=block' );

        $new_actions = array();
        foreach ( $actions as $key => $link ) {
            if ( $key === 'edit' ) {
                $new_actions['edit_word']  = '<a href="' . esc_url( $word_url ) . '" style="color:#047857; font-weight:700;"><span class="dashicons dashicons-media-document" style="font-size:14px; width:14px; height:14px; vertical-align:middle; margin-right:2px;"></span> Word Editor</a>';
                $new_actions['edit_block'] = '<a href="' . esc_url( $block_url ) . '" style="color:#64748b;">Block Editor</a>';
            } else {
                $new_actions[ $key ] = $link;
            }
        }
        return $new_actions;
    }
    return $actions;
}

/**
 * 9. Metabox Pengalih Mode Editor di Sidebar (Word Editor vs Gutenberg)
 */
add_action( 'add_meta_boxes', 'mtsn1_word_editor_register_metabox' );
function mtsn1_word_editor_register_metabox() {
    $supported = mtsn1_word_editor_supported_post_types();
    foreach ( $supported as $pt ) {
        add_meta_box(
            'mtsn1_editor_mode_box',
            'Pilihan Mode Editor',
            'mtsn1_word_editor_render_metabox',
            $pt,
            'side',
            'high'
        );
    }
}

function mtsn1_word_editor_render_metabox( $post ) {
    $is_block = use_block_editor_for_post( $post );
    if ( $is_block ) {
        $word_url = add_query_arg( 'editor', 'classic', get_edit_post_link( $post->ID, 'url' ) );
        ?>
        <div style="padding: 6px 0;">
            <p style="margin: 0 0 10px 0; font-size: 13px; color: #475569; line-height: 1.4;">
                Saat ini aktif: <strong>Block Editor (Gutenberg)</strong>.
            </p>
            <a href="<?php echo esc_url( $word_url ); ?>" class="button button-primary" style="background: #047857; border-color: #064e3b; display: block; text-align: center; font-weight: 700; padding: 6px 12px; height: auto;">
                <span class="dashicons dashicons-media-document" style="vertical-align: middle; margin-right: 4px;"></span> Beralih ke Word Editor
            </a>
            <p style="margin: 8px 0 0 0; font-size: 11px; color: #64748b; line-height: 1.3;">
                Gunakan Word Editor untuk menulis berita dengan menu font, ukuran, justify (rata kiri-kanan), dan tabel ala Microsoft Word.
            </p>
        </div>
        <?php
    } else {
        $block_url = add_query_arg( 'editor', 'block', get_edit_post_link( $post->ID, 'url' ) );
        ?>
        <div style="padding: 6px 0;">
            <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 8px; color: #047857; font-weight: 700; font-size: 13px;">
                <span class="dashicons dashicons-yes-alt" style="color: #059669;"></span>
                <span>Mode Word Editor Aktif</span>
            </div>
            <p style="margin: 0 0 12px 0; font-size: 12px; color: #475569; line-height: 1.4;">
                Menu layout teks, ukuran font, perataan justify, warna sorotan, dan tabel telah aktif.
            </p>
            <a href="<?php echo esc_url( $block_url ); ?>" class="button" style="display: block; text-align: center; font-size: 12px;">
                Beralih ke Block Editor
            </a>
        </div>
        <?php
    }
}
