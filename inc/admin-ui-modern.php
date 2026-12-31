<?php
/**
 * MTsN 1 Blitar — Tailwind-Character WP-Admin App Shell (Tahap 1)
 *
 * Fitur Tahap 1:
 * 1. Sidebar Putih Modern Berkelompok (UTAMA, PUBLIKASI, PRESTASI & AKADEMIK, MEDIA & GALERI,
 *    HALAMAN & TAMPILAN, dan SISTEM yang dilipat otomatis) dengan ikon SVG tipis & accordion halus.
 * 2. Header Aplikasi Putih Sticky di bawah WP Admin Bar (Breadcrumb + Judul Halaman + Pencarian
 *    Cepat Ctrl+K + Tombol "+ Buat" + Notifikasi + Lihat Web + Opsi Layar + Sakelar Mode Klasik).
 * 3. Filter Menu Sesuai Peran: akun Editor/Penulis (Bu Irma, Bu Nina, Bu Nuzuli, dll.) hanya melihat
 *    menu publikasi & media yang relevan tanpa menu sistem/teknis yang membingungkan.
 * 4. Sakelar Aman 1-Klik "Mode Klasik WP" ↔ "Mode Tailwind" per pengguna.
 * 5. Dashboard Eksekutif Full-Width (Hero Banner, 6 KPI, Aksi Cepat, Berita & Prestasi Terbaru, Status Sistem).
 *
 * @package MTsN1_Modern
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 1. Helper Mode UI (Default: 'modern', bisa beralih ke 'classic' 1 klik per user)
 */
function mtsn1_is_tailwind_admin_enabled() {
    if ( ! is_admin() ) {
        return false;
    }
    $user_id = get_current_user_id();
    if ( ! $user_id ) {
        return true;
    }
    return ( 'classic' !== get_user_meta( $user_id, 'mtsn1_admin_ui_mode', true ) );
}

/**
 * Handler Sakelar Mode Tailwind <-> Klasik WP
 */
add_action( 'admin_init', 'mtsn1_handle_admin_ui_mode_switch', 5 );
function mtsn1_handle_admin_ui_mode_switch() {
    if ( empty( $_GET['mtsn1_admin_ui'] ) || empty( $_GET['_wpnonce'] ) ) {
        return;
    }
    $target = sanitize_key( wp_unslash( $_GET['mtsn1_admin_ui'] ) );
    if ( ! in_array( $target, array( 'modern', 'classic' ), true ) ) {
        return;
    }
    if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'mtsn1_switch_admin_ui' ) ) {
        return;
    }
    $user_id = get_current_user_id();
    if ( $user_id ) {
        update_user_meta( $user_id, 'mtsn1_admin_ui_mode', $target );
    }
    $redirect = remove_query_arg( array( 'mtsn1_admin_ui', '_wpnonce' ) );
    wp_safe_redirect( $redirect );
    exit;
}

/**
 * Jika user sedang di Mode Klasik, tampilkan tombol kembali ke Mode Tailwind di WP Admin Bar
 */
add_action( 'admin_bar_menu', function( $admin_bar ) {
    if ( ! is_admin() || mtsn1_is_tailwind_admin_enabled() ) {
        return;
    }
    $url = wp_nonce_url( add_query_arg( 'mtsn1_admin_ui', 'modern' ), 'mtsn1_switch_admin_ui' );
    $admin_bar->add_node( array(
        'id'    => 'mtsn1-enable-tw-ui',
        'title' => '<span class="ab-label" style="color:#6ee7b7;font-weight:700;">✨ Mode Tailwind</span>',
        'href'  => $url,
        'meta'  => array( 'title' => 'Aktifkan kembali tampilan admin modern bergaya Tailwind' ),
    ) );
}, 105 );

/**
 * 2. Body Class & Enqueue Static Cached CSS (+ Plus Jakarta Sans Ringan)
 */
add_filter( 'admin_body_class', function( $classes ) {
    if ( mtsn1_is_tailwind_admin_enabled() ) {
        $classes .= ' mtsn1-tw-shell-on';
    }
    return $classes;
} );

add_action( 'admin_enqueue_scripts', function() {
    if ( ! mtsn1_is_tailwind_admin_enabled() ) {
        return;
    }
    $css_file = get_template_directory() . '/assets/css/admin-tailwind-ui.css';
    $css_ver  = file_exists( $css_file ) ? filemtime( $css_file ) : '1.0.0';
    wp_enqueue_style(
        'mtsn1-admin-tailwind-ui',
        get_template_directory_uri() . '/assets/css/admin-tailwind-ui.css',
        array(),
        $css_ver
    );
}, 20 );

/**
 * 3. Koleksi Ikon SVG Tipis Gaya Lucide / Heroicons (0 HTTP Request Eksternal)
 */
function mtsn1_tw_svg_icon( $name, $class = 'mtsn1-sb-ico' ) {
    $icons = array(
        'dashboard'    => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'newspaper'    => '<path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/>',
        'megaphone'    => '<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
        'calendar'     => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'quote-book'   => '<path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/><path d="M8 7h6"/><path d="M8 11h8"/>',
        'pen'          => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        'trophy'       => '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>',
        'users'        => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'graduation'   => '<path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
        'star'         => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'book-open'    => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
        'image'        => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>',
        'images'       => '<path d="M18 22H4a2 2 0 0 1-2-2V6"/><rect x="6" y="2" width="16" height="16" rx="2"/><circle cx="11.5" cy="7.5" r="1.5"/><path d="m22 13-3.5-3.5a2 2 0 0 0-2.8 0L9 16"/>',
        'video'        => '<path d="m22 8-6 4 6 4V8Z"/><rect x="2" y="6" width="14" height="12" rx="2"/>',
        'sliders'      => '<rect x="2" y="4" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 18v3"/>',
        'download'     => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'file'         => '<path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/>',
        'building'     => '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/>',
        'grid'         => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
        'share'        => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>',
        'message'      => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'quote'        => '<path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-1 .008-1 1.031V20c0 1 0 1 1 1z"/><path d="M15 21c3 0 7-1 7-8V5c0-1.25-.757-2.017-2-2h-4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2h.75c0 2.25.25 4-2.75 4v3c0 1 0 1 1 1z"/>',
        'palette'      => '<circle cx="13.5" cy="6.5" r=".5"/><circle cx="17.5" cy="10.5" r=".5"/><circle cx="8.5" cy="7.5" r=".5"/><circle cx="6.5" cy="12.5" r=".5"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/>',
        'plug'         => '<path d="M12 22v-5"/><path d="M9 8V2"/><path d="M15 8V2"/><path d="M18 8v5a4 4 0 0 1-4 4h-4a4 4 0 0 1-4-4V8Z"/>',
        'wrench'       => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
        'settings'     => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'zap'          => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
        'layers'       => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
        'chart'        => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'pie'          => '<path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/>',
        'search'       => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'plus'         => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'chevron'      => '<polyline points="9 18 15 12 9 6"/>',
        'bell'         => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'external'     => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>',
        'logout'       => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'menu'         => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'x'            => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'sliders-h'    => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
        'user'         => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'shield'       => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
    );

    $path = isset( $icons[ $name ] ) ? $icons[ $name ] : $icons['file'];
    return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

/**
 * 4. Helper Resolusi URL Asli Menu/Submenu WordPress (100% Akurat untuk Semua Plugin & CPT)
 */
function mtsn1_resolve_admin_menu_url( $slug, $parent_slug = '' ) {
    $slug        = html_entity_decode( (string) $slug, ENT_QUOTES, 'UTF-8' );
    $parent_slug = html_entity_decode( (string) $parent_slug, ENT_QUOTES, 'UTF-8' );

    if ( '' === $slug ) {
        return admin_url();
    }
    if ( preg_match( '#^https?://#i', $slug ) || 0 === strpos( $slug, '/' ) ) {
        return $slug;
    }

    // Jika slug sudah berupa file .php (edit.php, post-new.php, edit-tags.php?..., upload.php, dll.)
    $slug_base = strtok( $slug, '?' );
    if ( '.php' === substr( $slug_base, -4 ) ) {
        return admin_url( $slug );
    }

    // Jika submenu berada di bawah parent file .php (misal edit.php?post_type=prestasi + mtsn1-rekap-prestasi)
    if ( '' !== $parent_slug ) {
        $parent_base = strtok( $parent_slug, '?' );
        if ( '.php' === substr( $parent_base, -4 ) && file_exists( ABSPATH . 'wp-admin/' . $parent_base ) ) {
            $sep = ( strpos( $parent_slug, '?' ) !== false ) ? '&' : '?';
            return admin_url( $parent_slug . $sep . 'page=' . $slug );
        }
    }

    // Plugin top-level atau submenu dari admin.php?page=...
    return admin_url( 'admin.php?page=' . $slug );
}

/**
 * Bersihkan judul menu WP (pisahkan teks label & angka notifikasi badge jika ada)
 */
function mtsn1_clean_menu_title_and_badge( $raw_title ) {
    $badge = '';
    if ( preg_match( '/<span[^>]*class=["\'][^"\']*(?:pending-count|plugin-count|update-count)[^"\']*["\'][^>]*>([^<]+)<\/span>/i', (string) $raw_title, $m ) ) {
        $num = trim( $m[1] );
        if ( '' !== $num && '0' !== $num ) {
            $badge = $num;
        }
    }
    // Hapus hanya span counter / screen-reader bawaan WP, pertahankan span label biasa milik plugin
    $clean = preg_replace( '/<span[^>]*class=["\'][^"\']*(?:awaiting-mod|update-plugins|pending-count|plugin-count|update-count|screen-reader-text)[^"\']*["\'][^>]*>.*?<\/span>/is', '', (string) $raw_title );
    $clean = trim( wp_strip_all_tags( html_entity_decode( (string) $clean, ENT_QUOTES, 'UTF-8' ) ) );
    return array( $clean, $badge );
}

/**
 * 5. Bangun Struktur Menu Berkelompok Sesuai Peran Pengguna (Berdasarkan $menu & $submenu Asli WP)
 */
function mtsn1_build_grouped_admin_navigation() {
    global $menu, $submenu, $parent_file, $submenu_file, $pagenow;

    $is_admin = current_user_can( 'manage_options' );

    // Menu yang boleh dilihat oleh akun Editor / Penulis (Non-Administrator)
    $editor_allowed_slugs = array(
        'index.php',
        'edit.php',
        'edit.php?post_type=pengumuman',
        'edit.php?post_type=agenda',
        'edit.php?post_type=editorial',
        'edit.php?post_type=blog',
        'edit.php?post_type=prestasi',
        'upload.php',
        'edit.php?post_type=galeri',
        'edit.php?post_type=video',
        'edit.php?post_type=slider',
        'edit.php?post_type=download',
    );

    // Pemetaan Kelompok, Label Bahasa Indonesia yang Rapi, dan Ikon SVG Modern
    $groups_def = array(
        'utama' => array(
            'label'       => 'Utama',
            'collapsible' => false,
            'items'       => array(
                'index.php' => array( 'label' => 'Dashboard', 'icon' => 'dashboard' ),
            ),
        ),
        'publikasi' => array(
            'label'       => 'Publikasi',
            'collapsible' => false,
            'items'       => array(
                'edit.php'                      => array( 'label' => 'Berita', 'icon' => 'newspaper' ),
                'edit.php?post_type=pengumuman' => array( 'label' => 'Pengumuman', 'icon' => 'megaphone' ),
                'edit.php?post_type=agenda'     => array( 'label' => 'Agenda', 'icon' => 'calendar' ),
                'edit.php?post_type=editorial'  => array( 'label' => 'Sambutan / Editorial', 'icon' => 'quote-book' ),
                'edit.php?post_type=blog'       => array( 'label' => 'Al-Qalam (Blog)', 'icon' => 'pen' ),
            ),
        ),
        'prestasi' => array(
            'label'       => 'Prestasi & Akademik',
            'collapsible' => false,
            'items'       => array(
                'edit.php?post_type=prestasi' => array( 'label' => 'Prestasi', 'icon' => 'trophy' ),
                'edit.php?post_type=gtk'      => array( 'label' => 'GTK (Guru & Staf)', 'icon' => 'users' ),
                'edit.php?post_type=siswa'    => array( 'label' => 'Siswa', 'icon' => 'graduation' ),
                'edit.php?post_type=alumni'   => array( 'label' => 'Alumni', 'icon' => 'graduation' ),
                'edit.php?post_type=ekskul'   => array( 'label' => 'Ekskul', 'icon' => 'star' ),
                'edit.php?post_type=materi'   => array( 'label' => 'Materi + Tugas', 'icon' => 'book-open' ),
            ),
        ),
        'media' => array(
            'label'       => 'Media & Galeri',
            'collapsible' => false,
            'items'       => array(
                'upload.php'                  => array( 'label' => 'Media', 'icon' => 'image' ),
                'edit.php?post_type=galeri'   => array( 'label' => 'Galeri', 'icon' => 'images' ),
                'edit.php?post_type=video'    => array( 'label' => 'Video', 'icon' => 'video' ),
                'edit.php?post_type=slider'   => array( 'label' => 'Slide Gambar', 'icon' => 'sliders' ),
                'edit.php?post_type=download' => array( 'label' => 'Download', 'icon' => 'download' ),
            ),
        ),
        'halaman' => array(
            'label'       => 'Halaman & Tampilan',
            'collapsible' => false,
            'items'       => array(
                'edit.php?post_type=page'      => array( 'label' => 'Halaman', 'icon' => 'file' ),
                'edit.php?post_type=fasilitas' => array( 'label' => 'Fasilitas', 'icon' => 'building' ),
                'mtsn1-portal-layanan'         => array( 'label' => 'Portal Layanan', 'icon' => 'grid' ),
                'mtsn1-medsos'                 => array( 'label' => 'Media Sosial', 'icon' => 'share' ),
            ),
        ),
        'sistem' => array(
            'label'       => 'Sistem',
            'collapsible' => true,
            'items'       => array(
                'mtsn1-security'            => array( 'label' => 'Keamanan & Anti-Spam', 'icon' => 'shield' ),
                'edit-comments.php'         => array( 'label' => 'Komentar', 'icon' => 'message' ),
                'edit.php?post_type=quotes' => array( 'label' => 'Quotes / Kutipan', 'icon' => 'quote' ),
                'themes.php'                => array( 'label' => 'Tampilan', 'icon' => 'palette' ),
                'plugins.php'               => array( 'label' => 'Plugin', 'icon' => 'plug' ),
                'users.php'                 => array( 'label' => 'Pengguna', 'icon' => 'users' ),
                'tools.php'                 => array( 'label' => 'Peralatan', 'icon' => 'wrench' ),
                'options-general.php'       => array( 'label' => 'Pengaturan', 'icon' => 'settings' ),
                'spectra'                   => array( 'label' => 'Spectra Legacy', 'icon' => 'layers' ),
                'litespeed'                 => array( 'label' => 'LiteSpeed Cache', 'icon' => 'zap' ),
            ),
        ),
    );

    // Kumpulkan semua menu aktif dari WordPress yang boleh diakses user saat ini
    $wp_menu_by_slug = array();
    if ( is_array( $menu ) ) {
        foreach ( $menu as $m ) {
            if ( empty( $m[2] ) || ( isset( $m[4] ) && strpos( (string) $m[4], 'wp-menu-separator' ) !== false ) ) {
                continue;
            }
            $slug = (string) $m[2];
            $cap  = isset( $m[1] ) ? (string) $m[1] : 'read';
            if ( ! current_user_can( $cap ) ) {
                continue;
            }
            if ( ! $is_admin && ! in_array( $slug, $editor_allowed_slugs, true ) ) {
                continue;
            }
            $wp_menu_by_slug[ $slug ] = $m;
        }
    }

    // Deteksi menu & submenu aktif saat ini
    $cur_parent  = html_entity_decode( (string) $parent_file, ENT_QUOTES, 'UTF-8' );
    $cur_submenu = html_entity_decode( (string) $submenu_file, ENT_QUOTES, 'UTF-8' );
    $cur_page    = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
    if ( '' === $cur_parent && '' !== $cur_page && isset( $wp_menu_by_slug[ $cur_page ] ) ) {
        $cur_parent = $cur_page;
    }

    $result_groups   = array();
    $placed_slugs    = array();
    $active_context  = array( 'group' => 'Utama', 'parent' => 'Dashboard', 'parent_url' => admin_url(), 'sub' => '' );
    $search_index    = array();

    $build_item = function( $slug, $override_cfg, $group_label ) use ( &$wp_menu_by_slug, &$submenu, $cur_parent, $cur_submenu, $cur_page, $pagenow, &$active_context, &$search_index ) {
        $m = $wp_menu_by_slug[ $slug ];
        list( $wp_title, $badge ) = mtsn1_clean_menu_title_and_badge( $m[0] );

        $label = ! empty( $override_cfg['label'] ) ? $override_cfg['label'] : $wp_title;
        $icon  = ! empty( $override_cfg['icon'] ) ? $override_cfg['icon'] : ( stripos( $slug, 'litespeed' ) !== false ? 'zap' : 'layers' );

        $sub_items = array();
        $is_active = ( $cur_parent === $slug ) || ( '' !== $cur_page && $cur_page === $slug );

        if ( ! empty( $submenu[ $slug ] ) && is_array( $submenu[ $slug ] ) ) {
            foreach ( $submenu[ $slug ] as $sub ) {
                $sub_cap = isset( $sub[1] ) ? (string) $sub[1] : 'read';
                if ( ! current_user_can( $sub_cap ) ) {
                    continue;
                }
                $sub_slug = html_entity_decode( (string) $sub[2], ENT_QUOTES, 'UTF-8' );
                list( $sub_label, $sub_badge ) = mtsn1_clean_menu_title_and_badge( $sub[0] );
                $sub_url = mtsn1_resolve_admin_menu_url( $sub_slug, $slug );

                $sub_active = ( $is_active && $cur_submenu === $sub_slug )
                    || ( '' !== $cur_page && $cur_page === $sub_slug )
                    || ( $is_active && '' === $cur_submenu && $pagenow === $sub_slug );

                if ( $sub_active ) {
                    $is_active = true;
                }

                $sub_items[] = array(
                    'slug'   => $sub_slug,
                    'label'  => $sub_label,
                    'url'    => $sub_url,
                    'badge'  => $sub_badge,
                    'active' => $sub_active,
                );

                $search_index[] = array(
                    'title' => $label . ' — ' . $sub_label,
                    'group' => $group_label,
                    'url'   => $sub_url,
                );
            }
        }

        // URL utama parent: ikuti perilaku WP (jika hanya 1 submenu atau top-level plugin, pakai url pertama / sendiri)
        $item_url = mtsn1_resolve_admin_menu_url( $slug );
        if ( ! empty( $sub_items ) && '.php' !== substr( strtok( $slug, '?' ), -4 ) ) {
            $item_url = $sub_items[0]['url'];
        }

        // Jangan tampilkan accordion kalau submenu cuma 1 dan tujuannya persis sama dengan parent
        if ( count( $sub_items ) <= 1 ) {
            $sub_items = array();
        }

        $search_index[] = array(
            'title' => $label,
            'group' => $group_label,
            'url'   => $item_url,
        );

        if ( $is_active ) {
            $active_sub_label = '';
            foreach ( $sub_items as $si ) {
                if ( $si['active'] ) {
                    $active_sub_label = $si['label'];
                    break;
                }
            }
            $active_context = array(
                'group'      => $group_label,
                'parent'     => $label,
                'parent_url' => $item_url,
                'sub'        => $active_sub_label,
            );
        }

        return array(
            'slug'      => $slug,
            'label'     => $label,
            'icon'      => $icon,
            'url'       => $item_url,
            'badge'     => $badge,
            'active'    => $is_active,
            'sub_items' => $sub_items,
        );
    };

    foreach ( $groups_def as $gkey => $gdef ) {
        $items_built  = array();
        $has_active   = false;
        foreach ( $gdef['items'] as $slug => $cfg ) {
            if ( ! isset( $wp_menu_by_slug[ $slug ] ) ) {
                continue;
            }
            $built = $build_item( $slug, $cfg, $gdef['label'] );
            if ( $built['active'] ) {
                $has_active = true;
            }
            $items_built[]         = $built;
            $placed_slugs[ $slug ] = true;
        }

        // Tangkap semua menu plugin lain (seperti LiteSpeed Cache atau plugin masa depan) ke dalam SISTEM
        if ( 'sistem' === $gkey && $is_admin ) {
            foreach ( $wp_menu_by_slug as $slug => $m ) {
                if ( isset( $placed_slugs[ $slug ] ) ) {
                    continue;
                }
                $built = $build_item( $slug, array(), $gdef['label'] );
                if ( $built['active'] ) {
                    $has_active = true;
                }
                $items_built[]         = $built;
                $placed_slugs[ $slug ] = true;
            }
        }

        if ( ! empty( $items_built ) ) {
            $result_groups[ $gkey ] = array(
                'key'         => $gkey,
                'label'       => $gdef['label'],
                'collapsible' => $gdef['collapsible'],
                'has_active'  => $has_active,
                'items'       => $items_built,
            );
        }
    }

    return array(
        'groups'       => $result_groups,
        'active'       => $active_context,
        'search_index' => $search_index,
    );
}

/**
 * 6. Render Tailwind App Shell (Sidebar + Top Header + Command Palette Modal)
 */
add_action( 'in_admin_header', 'mtsn1_render_tailwind_app_shell', 5 );
function mtsn1_render_tailwind_app_shell() {
    if ( ! mtsn1_is_tailwind_admin_enabled() ) {
        return;
    }

    $nav_data = mtsn1_build_grouped_admin_navigation();
    $groups   = $nav_data['groups'];
    $active   = $nav_data['active'];
    $s_index  = $nav_data['search_index'];

    $user         = wp_get_current_user();
    $display_name = ! empty( $user->display_name ) ? $user->display_name : 'Pengguna';
    $role_label   = ! empty( $user->roles ) ? reset( $user->roles ) : 'user';
    $role_map     = array(
        'administrator' => 'Administrator',
        'editor'        => 'Editor Redaksi',
        'author'        => 'Penulis',
        'contributor'   => 'Kontributor',
        'operator'      => 'Operator',
    );
    $role_nice = isset( $role_map[ $role_label ] ) ? $role_map[ $role_label ] : ucfirst( $role_label );

    // Inisial avatar
    $parts = preg_split( '/\s+/', trim( $display_name ) );
    $init  = strtoupper( substr( $parts[0] ?? 'A', 0, 1 ) . ( isset( $parts[1] ) ? substr( $parts[1], 0, 1 ) : '' ) );

    $logo_url    = home_url( '/wp-content/uploads/2024/01/ikon_mtsn1blitar.png' );
    $classic_url = wp_nonce_url( add_query_arg( 'mtsn1_admin_ui', 'classic' ), 'mtsn1_switch_admin_ui' );
    $purge_url   = wp_nonce_url( add_query_arg( 'mtsn1_purge_cache', '1', admin_url() ), 'mtsn1_purge_admin_cache' );

    // Hitung notifikasi ringan (komentar pending + update core/plugin untuk admin)
    $comment_counts  = wp_count_comments();
    $pending_comms   = isset( $comment_counts->moderated ) ? (int) $comment_counts->moderated : 0;
    $updates_total   = 0;
    if ( current_user_can( 'update_core' ) ) {
        $upd           = wp_get_update_data();
        $updates_total = isset( $upd['counts']['total'] ) ? (int) $upd['counts']['total'] : 0;
    }
    $notif_total = $pending_comms + $updates_total;

    // Daftar tombol "+ Buat" sesuai hak akses
    $create_items = array();
    if ( current_user_can( 'edit_posts' ) ) {
        $create_items[] = array( 'label' => 'Berita Baru', 'url' => admin_url( 'post-new.php' ), 'icon' => 'newspaper' );
    }
    if ( post_type_exists( 'prestasi' ) && current_user_can( 'edit_posts' ) ) {
        $create_items[] = array( 'label' => 'Prestasi Baru', 'url' => admin_url( 'post-new.php?post_type=prestasi' ), 'icon' => 'trophy' );
    }
    if ( post_type_exists( 'pengumuman' ) && current_user_can( 'edit_posts' ) ) {
        $create_items[] = array( 'label' => 'Pengumuman Baru', 'url' => admin_url( 'post-new.php?post_type=pengumuman' ), 'icon' => 'megaphone' );
    }
    if ( post_type_exists( 'agenda' ) && current_user_can( 'edit_posts' ) ) {
        $create_items[] = array( 'label' => 'Agenda Baru', 'url' => admin_url( 'post-new.php?post_type=agenda' ), 'icon' => 'calendar' );
    }
    if ( post_type_exists( 'blog' ) && current_user_can( 'edit_posts' ) ) {
        $create_items[] = array( 'label' => 'Artikel Al-Qalam', 'url' => admin_url( 'post-new.php?post_type=blog' ), 'icon' => 'pen' );
    }
    if ( post_type_exists( 'gtk' ) && current_user_can( 'manage_options' ) ) {
        $create_items[] = array( 'label' => 'Data GTK Baru', 'url' => admin_url( 'post-new.php?post_type=gtk' ), 'icon' => 'users' );
    }

    // Tambahkan aksi cepat "+ Buat" ke index pencarian Ctrl+K
    foreach ( $create_items as $ci ) {
        array_unshift( $s_index, array(
            'title' => '+ ' . $ci['label'],
            'group' => 'Buat Baru',
            'url'   => $ci['url'],
        ) );
    }

    // Judul halaman untuk Topbar
    $header_title = ( '' !== $active['sub'] && strtolower( $active['sub'] ) !== strtolower( $active['parent'] ) )
        ? $active['sub']
        : $active['parent'];
    if ( function_exists( 'get_admin_page_title' ) ) {
        $wp_page_title = trim( wp_strip_all_tags( (string) get_admin_page_title() ) );
        if ( '' !== $wp_page_title && 'Dashboard' !== $wp_page_title ) {
            $header_title = $wp_page_title;
        }
    }
    ?>

    <!-- BACKDROP MOBILE -->
    <div id="mtsn1-tw-backdrop" aria-hidden="true"></div>

    <!-- SIDEBAR TAILWIND BERKELOMPOK -->
    <aside id="mtsn1-tw-sidebar" aria-label="Navigasi Panel Admin MTsN 1 Blitar">
        <div class="mtsn1-sb-brand">
            <div class="mtsn1-sb-brand-row">
                <a href="<?php echo esc_url( admin_url() ); ?>" class="mtsn1-sb-brand-link">
                    <span class="mtsn1-sb-logo">
                        <img src="<?php echo esc_url( $logo_url ); ?>" alt="MTsN 1 Blitar">
                    </span>
                    <span class="mtsn1-sb-brand-text">
                        <span class="mtsn1-sb-brand-title">MTsN 1 Blitar</span>
                        <span class="mtsn1-sb-brand-sub">Panel Admin</span>
                    </span>
                </a>
                <button type="button" class="mtsn1-sb-close-mobile" id="mtsn1SbCloseBtn" aria-label="Tutup Menu">
                    <?php echo mtsn1_tw_svg_icon( 'x', 'mtsn1-sb-ico' ); ?>
                </button>
            </div>

            <button type="button" class="mtsn1-sb-search-btn" data-mtsn1-open-cmd="1">
                <span class="mtsn1-sb-search-left">
                    <?php echo mtsn1_tw_svg_icon( 'search', 'mtsn1-sb-ico' ); ?>
                    <span>Cari menu…</span>
                </span>
                <span class="mtsn1-sb-kbd">Ctrl K</span>
            </button>
        </div>

        <nav class="mtsn1-sb-nav">
            <?php foreach ( $groups as $g ) :
                $collapsed = ( $g['collapsible'] && ! $g['has_active'] );
            ?>
                <div class="mtsn1-sb-group <?php echo $collapsed ? 'is-collapsed' : ''; ?>" data-sb-group="<?php echo esc_attr( $g['key'] ); ?>">
                    <?php if ( $g['collapsible'] ) : ?>
                        <button type="button" class="mtsn1-sb-group-head mtsn1-sb-group-toggle" data-sb-group-toggle="<?php echo esc_attr( $g['key'] ); ?>" aria-expanded="<?php echo $collapsed ? 'false' : 'true'; ?>">
                            <span><?php echo esc_html( $g['label'] ); ?></span>
                            <?php echo mtsn1_tw_svg_icon( 'chevron', 'mtsn1-sb-group-chevron' ); ?>
                        </button>
                    <?php else : ?>
                        <div class="mtsn1-sb-group-head"><?php echo esc_html( $g['label'] ); ?></div>
                    <?php endif; ?>

                    <div class="mtsn1-sb-group-items">
                        <?php foreach ( $g['items'] as $item ) :
                            $has_sub = ! empty( $item['sub_items'] );
                            $is_open = ( $has_sub && $item['active'] );
                        ?>
                            <div class="mtsn1-sb-item <?php echo $item['active'] ? 'is-active' : ''; ?> <?php echo $is_open ? 'is-open' : ''; ?>">
                                <div class="mtsn1-sb-row">
                                    <a href="<?php echo esc_url( $item['url'] ); ?>" class="mtsn1-sb-link">
                                        <?php echo mtsn1_tw_svg_icon( $item['icon'], 'mtsn1-sb-ico' ); ?>
                                        <span class="mtsn1-sb-label"><?php echo esc_html( $item['label'] ); ?></span>
                                        <?php if ( '' !== $item['badge'] ) : ?>
                                            <span class="mtsn1-sb-badge"><?php echo esc_html( $item['badge'] ); ?></span>
                                        <?php endif; ?>
                                    </a>
                                    <?php if ( $has_sub ) : ?>
                                        <button type="button" class="mtsn1-sb-chev-btn" data-sb-accordion="1" aria-label="Buka submenu <?php echo esc_attr( $item['label'] ); ?>" aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>">
                                            <?php echo mtsn1_tw_svg_icon( 'chevron', '' ); ?>
                                        </button>
                                    <?php endif; ?>
                                </div>

                                <?php if ( $has_sub ) : ?>
                                    <ul class="mtsn1-sb-sub">
                                        <?php foreach ( $item['sub_items'] as $sub ) : ?>
                                            <li class="<?php echo $sub['active'] ? 'is-current' : ''; ?>">
                                                <a href="<?php echo esc_url( $sub['url'] ); ?>">
                                                    <span><?php echo esc_html( $sub['label'] ); ?></span>
                                                    <?php if ( '' !== $sub['badge'] ) : ?>
                                                        <span class="mtsn1-sb-badge"><?php echo esc_html( $sub['badge'] ); ?></span>
                                                    <?php endif; ?>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </nav>

        <div class="mtsn1-sb-footer">
            <div class="mtsn1-sb-avatar"><?php echo esc_html( $init ); ?></div>
            <a href="<?php echo esc_url( admin_url( 'profile.php' ) ); ?>" class="mtsn1-sb-user" title="Edit Profil Anda">
                <span class="mtsn1-sb-user-name"><?php echo esc_html( $display_name ); ?></span>
                <span class="mtsn1-sb-user-role"><?php echo esc_html( $role_nice ); ?></span>
            </a>
            <a href="<?php echo esc_url( wp_logout_url() ); ?>" class="mtsn1-sb-logout" title="Keluar (Logout)">
                <?php echo mtsn1_tw_svg_icon( 'logout', 'mtsn1-sb-ico' ); ?>
            </a>
        </div>
    </aside>

    <!-- HEADER APLIKASI PUTIH STICKY -->
    <header id="mtsn1-tw-topbar">
        <div class="mtsn1-tb-left">
            <button type="button" class="mtsn1-tb-menu-btn" id="mtsn1TbOpenBtn" aria-label="Buka Menu">
                <?php echo mtsn1_tw_svg_icon( 'menu', 'mtsn1-sb-ico' ); ?>
            </button>
            <div class="mtsn1-tb-crumb-wrap">
                <div class="mtsn1-tb-breadcrumb">
                    <span><?php echo esc_html( $active['group'] ); ?></span>
                    <span>&rsaquo;</span>
                    <a href="<?php echo esc_url( $active['parent_url'] ); ?>"><?php echo esc_html( $active['parent'] ); ?></a>
                    <?php if ( '' !== $active['sub'] && strtolower( $active['sub'] ) !== strtolower( $active['parent'] ) ) : ?>
                        <span>&rsaquo;</span>
                        <span style="color:#047857;"><?php echo esc_html( $active['sub'] ); ?></span>
                    <?php endif; ?>
                </div>
                <div class="mtsn1-tb-title"><?php echo esc_html( $header_title ); ?></div>
            </div>
        </div>

        <div class="mtsn1-tb-right">
            <button type="button" class="mtsn1-tb-search" data-mtsn1-open-cmd="1" title="Pencarian Cepat (Ctrl+K)">
                <?php echo mtsn1_tw_svg_icon( 'search', 'mtsn1-sb-ico' ); ?>
                <span class="mtsn1-tb-search-text">Cari cepat…</span>
                <span class="mtsn1-sb-kbd">Ctrl K</span>
            </button>

            <?php if ( ! empty( $create_items ) ) : ?>
                <div class="mtsn1-dd-wrap" data-mtsn1-dd="create">
                    <button type="button" class="mtsn1-tb-create-btn" data-mtsn1-dd-btn="1">
                        <?php echo mtsn1_tw_svg_icon( 'plus', 'mtsn1-sb-ico' ); ?>
                        <span>Buat</span>
                    </button>
                    <div class="mtsn1-dd-menu">
                        <div class="mtsn1-dd-header">Buat Konten Baru</div>
                        <?php foreach ( $create_items as $ci ) : ?>
                            <a href="<?php echo esc_url( $ci['url'] ); ?>" class="mtsn1-dd-item">
                                <?php echo mtsn1_tw_svg_icon( $ci['icon'], '' ); ?>
                                <span><?php echo esc_html( $ci['label'] ); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Lonceng Notifikasi -->
            <div class="mtsn1-dd-wrap" data-mtsn1-dd="notif">
                <button type="button" class="mtsn1-tb-icon-btn" data-mtsn1-dd-btn="1" title="Notifikasi">
                    <?php echo mtsn1_tw_svg_icon( 'bell', 'mtsn1-sb-ico' ); ?>
                    <?php if ( $notif_total > 0 ) : ?>
                        <span class="mtsn1-tb-dot"><?php echo (int) $notif_total; ?></span>
                    <?php endif; ?>
                </button>
                <div class="mtsn1-dd-menu">
                    <div class="mtsn1-dd-header">Notifikasi</div>
                    <?php if ( $pending_comms > 0 && current_user_can( 'moderate_comments' ) ) : ?>
                        <a href="<?php echo esc_url( admin_url( 'edit-comments.php?comment_status=moderated' ) ); ?>" class="mtsn1-dd-item">
                            <?php echo mtsn1_tw_svg_icon( 'message', '' ); ?>
                            <span><?php echo (int) $pending_comms; ?> Komentar menunggu moderasi</span>
                        </a>
                    <?php endif; ?>
                    <?php if ( $updates_total > 0 && current_user_can( 'update_core' ) ) : ?>
                        <a href="<?php echo esc_url( admin_url( 'update-core.php' ) ); ?>" class="mtsn1-dd-item">
                            <?php echo mtsn1_tw_svg_icon( 'zap', '' ); ?>
                            <span><?php echo (int) $updates_total; ?> Pembaruan tersedia</span>
                        </a>
                    <?php endif; ?>
                    <?php if ( 0 === $notif_total ) : ?>
                        <div style="padding:10px;font-size:12px;color:#64748b;text-align:center;">Semua bersih, tidak ada notifikasi.</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Lihat Website -->
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer" class="mtsn1-tb-icon-btn" title="Lihat Website Publik">
                <?php echo mtsn1_tw_svg_icon( 'external', 'mtsn1-sb-ico' ); ?>
            </a>

            <!-- Opsi Tampilan & Sakelar Mode Klasik -->
            <div class="mtsn1-dd-wrap" data-mtsn1-dd="prefs">
                <button type="button" class="mtsn1-tb-icon-btn" data-mtsn1-dd-btn="1" title="Opsi Tampilan Admin">
                    <?php echo mtsn1_tw_svg_icon( 'sliders-h', 'mtsn1-sb-ico' ); ?>
                </button>
                <div class="mtsn1-dd-menu">
                    <div class="mtsn1-dd-header">Tampilan Admin</div>
                    <button type="button" class="mtsn1-dd-item" id="mtsn1ToggleScreenMetaBtn">
                        <?php echo mtsn1_tw_svg_icon( 'settings', '' ); ?>
                        <span>Tampilkan Opsi Layar &amp; Bantuan</span>
                    </button>
                    <?php if ( current_user_can( 'manage_options' ) ) : ?>
                        <a href="<?php echo esc_url( $purge_url ); ?>" class="mtsn1-dd-item">
                            <?php echo mtsn1_tw_svg_icon( 'zap', '' ); ?>
                            <span>Bersihkan Cache &amp; Transient</span>
                        </a>
                    <?php endif; ?>
                    <div class="mtsn1-dd-sep"></div>
                    <a href="<?php echo esc_url( $classic_url ); ?>" class="mtsn1-dd-item">
                        <?php echo mtsn1_tw_svg_icon( 'layers', '' ); ?>
                        <span>Kembali ke Tampilan Klasik WP</span>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- MODAL PENCARIAN CEPAT (Ctrl+K) -->
    <div id="mtsn1-cmd-modal" role="dialog" aria-modal="true" aria-label="Pencarian Cepat Menu">
        <div class="mtsn1-cmd-box">
            <div class="mtsn1-cmd-input-row">
                <?php echo mtsn1_tw_svg_icon( 'search', '' ); ?>
                <input type="text" id="mtsn1-cmd-input" placeholder="Ketik nama menu, misal: Rekap Prestasi, GTK, Berita, Media…" autocomplete="off">
                <span class="mtsn1-sb-kbd">ESC</span>
            </div>
            <div class="mtsn1-cmd-results" id="mtsn1-cmd-results"></div>
            <div class="mtsn1-cmd-foot">
                <span>Navigasi: ↑ ↓ lalu Enter</span>
                <span>MTsN 1 Blitar • Navigasi Cepat</span>
            </div>
        </div>
    </div>

    <script>
    (function() {
        // 1. Pindahkan Sidebar ke body agar fixed rapi & Topbar tetap di paling atas #wpbody-content
        var sb = document.getElementById('mtsn1-tw-sidebar');
        var bd = document.getElementById('mtsn1-tw-backdrop');
        var md = document.getElementById('mtsn1-cmd-modal');
        if (sb) document.body.appendChild(sb);
        if (bd) document.body.appendChild(bd);
        if (md) document.body.appendChild(md);

        // 2. Accordion Submenu Sidebar
        document.querySelectorAll('[data-sb-accordion="1"]').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var item = btn.closest('.mtsn1-sb-item');
                if (!item) return;
                var open = item.classList.toggle('is-open');
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        });

        // 3. Kelompok Collapsible (SISTEM) + simpan preferensi di localStorage
        document.querySelectorAll('[data-sb-group-toggle]').forEach(function(btn) {
            var key = btn.getAttribute('data-sb-group-toggle');
            var grp = btn.closest('.mtsn1-sb-group');
            if (!grp) return;
            try {
                var saved = localStorage.getItem('mtsn1_sb_grp_' + key);
                if (saved === 'open') {
                    grp.classList.remove('is-collapsed');
                    btn.setAttribute('aria-expanded', 'true');
                }
            } catch (e) {}

            btn.addEventListener('click', function() {
                var isCollapsed = grp.classList.toggle('is-collapsed');
                btn.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
                try {
                    localStorage.setItem('mtsn1_sb_grp_' + key, isCollapsed ? 'closed' : 'open');
                } catch (e) {}
            });
        });

        // 4. Mobile Drawer
        var openBtn  = document.getElementById('mtsn1TbOpenBtn');
        var closeBtn = document.getElementById('mtsn1SbCloseBtn');
        function setMobileMenu(open) {
            document.body.classList.toggle('mtsn1-sb-mobile-open', open);
        }
        if (openBtn)  openBtn.addEventListener('click', function() { setMobileMenu(true); });
        if (closeBtn) closeBtn.addEventListener('click', function() { setMobileMenu(false); });
        if (bd)       bd.addEventListener('click', function() { setMobileMenu(false); });

        // 5. Dropdowns di Topbar
        var ddWraps = document.querySelectorAll('[data-mtsn1-dd]');
        ddWraps.forEach(function(wrap) {
            var btn = wrap.querySelector('[data-mtsn1-dd-btn]');
            if (!btn) return;
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                var wasOpen = wrap.classList.contains('is-open');
                ddWraps.forEach(function(w) { w.classList.remove('is-open'); });
                if (!wasOpen) wrap.classList.add('is-open');
            });
        });
        document.addEventListener('click', function() {
            ddWraps.forEach(function(w) { w.classList.remove('is-open'); });
        });

        // 6. Toggle Screen Options / Help bila dibutuhkan
        var smBtn = document.getElementById('mtsn1ToggleScreenMetaBtn');
        if (smBtn) {
            smBtn.addEventListener('click', function() {
                document.body.classList.toggle('mtsn1-show-screen-meta');
                ddWraps.forEach(function(w) { w.classList.remove('is-open'); });
            });
        }

        // 7. Command Palette (Ctrl+K / Cmd+K)
        var cmdItems   = <?php echo wp_json_encode( $s_index ); ?>;
        var cmdInput   = document.getElementById('mtsn1-cmd-input');
        var cmdResults = document.getElementById('mtsn1-cmd-results');
        var selIdx     = 0;
        var filtered   = [];

        function renderCmdList(query) {
            var q = (query || '').toLowerCase().trim();
            filtered = cmdItems.filter(function(it) {
                if (!q) return true;
                return (it.title + ' ' + it.group).toLowerCase().indexOf(q) !== -1;
            }).slice(0, 14);
            selIdx = 0;

            if (!filtered.length) {
                cmdResults.innerHTML = '<div style="padding:20px;text-align:center;color:#64748b;font-size:13px;">Tidak ada menu yang cocok dengan "<strong>' + q.replace(/</g, '&lt;') + '</strong>".</div>';
                return;
            }
            cmdResults.innerHTML = filtered.map(function(it, i) {
                return '<a href="' + it.url + '" class="mtsn1-cmd-item' + (i === 0 ? ' is-selected' : '') + '">'
                    + '<span>' + it.title.replace(/</g, '&lt;') + '</span>'
                    + '<span class="mtsn1-cmd-group-tag">' + it.group.replace(/</g, '&lt;') + '</span>'
                    + '</a>';
            }).join('');
        }

        function updateSelection() {
            var els = cmdResults.querySelectorAll('.mtsn1-cmd-item');
            els.forEach(function(el, i) {
                el.classList.toggle('is-selected', i === selIdx);
                if (i === selIdx) el.scrollIntoView({ block: 'nearest' });
            });
        }

        function openCmd() {
            if (!md) return;
            md.classList.add('is-open');
            cmdInput.value = '';
            renderCmdList('');
            setTimeout(function() { cmdInput.focus(); }, 30);
        }
        function closeCmd() {
            if (md) md.classList.remove('is-open');
        }

        document.querySelectorAll('[data-mtsn1-open-cmd="1"]').forEach(function(b) {
            b.addEventListener('click', function() {
                setMobileMenu(false);
                openCmd();
            });
        });
        if (md) {
            md.addEventListener('click', function(e) {
                if (e.target === md) closeCmd();
            });
        }
        if (cmdInput) {
            cmdInput.addEventListener('input', function() { renderCmdList(this.value); });
            cmdInput.addEventListener('keydown', function(e) {
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    if (filtered.length) { selIdx = (selIdx + 1) % filtered.length; updateSelection(); }
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (filtered.length) { selIdx = (selIdx - 1 + filtered.length) % filtered.length; updateSelection(); }
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (filtered[selIdx]) window.location.href = filtered[selIdx].url;
                } else if (e.key === 'Escape') {
                    closeCmd();
                }
            });
        }
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                if (md && md.classList.contains('is-open')) closeCmd(); else openCmd();
            } else if (e.key === 'Escape' && md && md.classList.contains('is-open')) {
                closeCmd();
            }
        });
    })();
    </script>
    <?php
}

/**
 * 7. Footer Admin Rapi
 */
add_filter( 'admin_footer_text', function() {
    return '<span><strong>MTsN 1 Blitar</strong> &bull; Panel Administrasi Mandiri (Tailwind App Shell &bull; Turbo Speed v3)</span>';
} );

/**
 * 8. Render Dashboard Eksekutif Full-Width Bergaya Tailwind pada wp-admin/index.php
 */
add_action( 'admin_footer-index.php', 'mtsn1_render_tailwind_dashboard_panel' );
function mtsn1_render_tailwind_dashboard_panel() {
    if ( ! mtsn1_is_tailwind_admin_enabled() ) {
        return;
    }

    $current_user = wp_get_current_user();
    $display_name = ! empty( $current_user->display_name ) ? $current_user->display_name : 'Admin';
    $is_admin     = current_user_can( 'manage_options' );
    $logo_url     = home_url( '/wp-content/uploads/2024/01/ikon_mtsn1blitar.png' );

    $tgl_masehi = function_exists( 'mtsn1_indonesian_date' ) ? mtsn1_indonesian_date() : wp_date( 'l, j F Y' );
    $tgl_hijri  = function_exists( 'mtsn1_hijri_date' ) ? mtsn1_hijri_date() : '';

    $purge_url = wp_nonce_url( add_query_arg( 'mtsn1_purge_cache', '1', admin_url() ), 'mtsn1_purge_admin_cache' );

    $cnt_post       = isset( wp_count_posts( 'post' )->publish ) ? (int) wp_count_posts( 'post' )->publish : 0;
    $cnt_prestasi   = post_type_exists( 'prestasi' ) && isset( wp_count_posts( 'prestasi' )->publish ) ? (int) wp_count_posts( 'prestasi' )->publish : 0;
    $cnt_gtk        = post_type_exists( 'gtk' ) && isset( wp_count_posts( 'gtk' )->publish ) ? (int) wp_count_posts( 'gtk' )->publish : 0;
    $cnt_pengumuman = post_type_exists( 'pengumuman' ) && isset( wp_count_posts( 'pengumuman' )->publish ) ? (int) wp_count_posts( 'pengumuman' )->publish : 0;
    $cnt_agenda     = post_type_exists( 'agenda' ) && isset( wp_count_posts( 'agenda' )->publish ) ? (int) wp_count_posts( 'agenda' )->publish : 0;
    $cnt_galeri     = post_type_exists( 'galeri' ) && isset( wp_count_posts( 'galeri' )->publish ) ? (int) wp_count_posts( 'galeri' )->publish : 0;
    $cnt_blog       = post_type_exists( 'blog' ) && isset( wp_count_posts( 'blog' )->publish ) ? (int) wp_count_posts( 'blog' )->publish : 0;
    $cnt_media      = isset( wp_count_posts( 'attachment' )->inherit ) ? (int) wp_count_posts( 'attachment' )->inherit : 0;

    $recent_posts = get_posts( array(
        'post_type'              => 'post',
        'posts_per_page'         => 5,
        'post_status'            => array( 'publish', 'draft' ),
        'no_found_rows'          => true,
        'update_post_term_cache' => false,
    ) );

    $recent_prestasi = post_type_exists( 'prestasi' ) ? get_posts( array(
        'post_type'              => 'prestasi',
        'posts_per_page'         => 4,
        'post_status'            => array( 'publish', 'draft' ),
        'no_found_rows'          => true,
        'update_post_term_cache' => false,
    ) ) : array();

    $is_sekolahpro_off = ! defined( 'SEKOLAHPRO_VERSION' );
    $is_litespeed_on   = defined( 'LSCWP_V' );
    ?>
    <div id="mtsn1-tailwind-dashboard-root" style="display:none;">
        <div class="mtsn1-dash">

            <!-- HERO BANNER -->
            <div class="mtsn1-dash-hero">
                <div class="mtsn1-dash-hero-left">
                    <div class="mtsn1-dash-logo">
                        <img src="<?php echo esc_url( $logo_url ); ?>" alt="Logo MTsN 1 Blitar">
                    </div>
                    <div>
                        <span class="mtsn1-dash-pill">
                            ⚡ Mode Turbo Speed v3 &bull; <?php echo $is_sekolahpro_off ? '100% Mandiri (Bebas Ciuss)' : 'Siap Mandiri'; ?>
                        </span>
                        <h2>Assalamu’alaikum, <?php echo esc_html( $display_name ); ?>!</h2>
                        <p>
                            <?php echo esc_html( $tgl_masehi ); ?>
                            <?php if ( $tgl_hijri ) : ?>
                                &bull; <?php echo esc_html( $tgl_hijri ); ?>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <div class="mtsn1-dash-hero-actions">
                    <a href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>" class="mtsn1-hero-btn mtsn1-hero-btn-gold">
                        <?php echo mtsn1_tw_svg_icon( 'pen', 'mtsn1-sb-ico' ); ?>
                        <span>Tulis Berita</span>
                    </a>
                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer" class="mtsn1-hero-btn mtsn1-hero-btn-glass">
                        <?php echo mtsn1_tw_svg_icon( 'external', 'mtsn1-sb-ico' ); ?>
                        <span>Lihat Website</span>
                    </a>
                    <?php if ( $is_admin ) : ?>
                        <a href="<?php echo esc_url( $purge_url ); ?>" class="mtsn1-hero-btn mtsn1-hero-btn-glass">
                            <?php echo mtsn1_tw_svg_icon( 'zap', 'mtsn1-sb-ico' ); ?>
                            <span>Bersihkan Cache</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 6 KARTU KPI RINGKASAN -->
            <div class="mtsn1-dash-kpis">
                <a href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" class="mtsn1-kpi" style="--kpi-color:#059669;--kpi-bg:#ecfdf5;">
                    <div class="mtsn1-kpi-top">
                        <span class="mtsn1-kpi-icon"><?php echo mtsn1_tw_svg_icon( 'newspaper', '' ); ?></span>
                        <span class="mtsn1-kpi-badge">Terbit</span>
                    </div>
                    <div>
                        <div class="mtsn1-kpi-num"><?php echo esc_html( number_format_i18n( $cnt_post ) ); ?></div>
                        <div class="mtsn1-kpi-lbl">Berita Madrasah</div>
                    </div>
                </a>

                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=prestasi' ) ); ?>" class="mtsn1-kpi" style="--kpi-color:#d97706;--kpi-bg:#fffbeb;">
                    <div class="mtsn1-kpi-top">
                        <span class="mtsn1-kpi-icon"><?php echo mtsn1_tw_svg_icon( 'trophy', '' ); ?></span>
                        <span class="mtsn1-kpi-badge">Kejuaraan</span>
                    </div>
                    <div>
                        <div class="mtsn1-kpi-num"><?php echo esc_html( number_format_i18n( $cnt_prestasi ) ); ?></div>
                        <div class="mtsn1-kpi-lbl">Capaian Prestasi</div>
                    </div>
                </a>

                <a href="<?php echo esc_url( $is_admin ? admin_url( 'edit.php?post_type=gtk' ) : home_url( '/gtk/' ) ); ?>" class="mtsn1-kpi" style="--kpi-color:#2563eb;--kpi-bg:#eff6ff;">
                    <div class="mtsn1-kpi-top">
                        <span class="mtsn1-kpi-icon"><?php echo mtsn1_tw_svg_icon( 'users', '' ); ?></span>
                        <span class="mtsn1-kpi-badge">Aktif</span>
                    </div>
                    <div>
                        <div class="mtsn1-kpi-num"><?php echo esc_html( number_format_i18n( $cnt_gtk ) ); ?></div>
                        <div class="mtsn1-kpi-lbl">Guru &amp; Tendik (GTK)</div>
                    </div>
                </a>

                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=pengumuman' ) ); ?>" class="mtsn1-kpi" style="--kpi-color:#e11d48;--kpi-bg:#fff1f2;">
                    <div class="mtsn1-kpi-top">
                        <span class="mtsn1-kpi-icon"><?php echo mtsn1_tw_svg_icon( 'megaphone', '' ); ?></span>
                        <span class="mtsn1-kpi-badge">Edaran</span>
                    </div>
                    <div>
                        <div class="mtsn1-kpi-num"><?php echo esc_html( number_format_i18n( $cnt_pengumuman ) ); ?></div>
                        <div class="mtsn1-kpi-lbl">Pengumuman</div>
                    </div>
                </a>

                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=agenda' ) ); ?>" class="mtsn1-kpi" style="--kpi-color:#7c3aed;--kpi-bg:#f5f3ff;">
                    <div class="mtsn1-kpi-top">
                        <span class="mtsn1-kpi-icon"><?php echo mtsn1_tw_svg_icon( 'calendar', '' ); ?></span>
                        <span class="mtsn1-kpi-badge">Jadwal</span>
                    </div>
                    <div>
                        <div class="mtsn1-kpi-num"><?php echo esc_html( number_format_i18n( $cnt_agenda ) ); ?></div>
                        <div class="mtsn1-kpi-lbl">Agenda Kegiatan</div>
                    </div>
                </a>

                <a href="<?php echo esc_url( admin_url( 'upload.php' ) ); ?>" class="mtsn1-kpi" style="--kpi-color:#0d9488;--kpi-bg:#f0fdfa;">
                    <div class="mtsn1-kpi-top">
                        <span class="mtsn1-kpi-icon"><?php echo mtsn1_tw_svg_icon( 'images', '' ); ?></span>
                        <span class="mtsn1-kpi-badge"><?php echo (int) $cnt_galeri; ?> Galeri</span>
                    </div>
                    <div>
                        <div class="mtsn1-kpi-num"><?php echo esc_html( number_format_i18n( $cnt_media ) ); ?></div>
                        <div class="mtsn1-kpi-lbl">Media &amp; Foto</div>
                    </div>
                </a>
            </div>

            <!-- GRID UTAMA 2 KOLOM -->
            <div class="mtsn1-dash-grid">
                <div class="mtsn1-dash-col">

                    <!-- Panel Aksi Cepat -->
                    <div class="mtsn1-panel">
                        <div class="mtsn1-panel-head">
                            <h3 class="mtsn1-panel-title">
                                <span class="mtsn1-panel-dot"></span> Aksi Cepat &amp; Menu Utama
                            </h3>
                            <span style="font-size:11.5px; color:#64748b; font-weight:600;">Akses 1 klik atau tekan Ctrl+K</span>
                        </div>
                        <div class="mtsn1-actions-grid">
                            <a href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>" class="mtsn1-action-tile" style="--tile-bg:#d1fae5;--tile-color:#047857;">
                                <span class="mtsn1-action-ico"><?php echo mtsn1_tw_svg_icon( 'pen', '' ); ?></span>
                                <span class="mtsn1-action-name">Tulis Berita</span>
                                <span class="mtsn1-action-desc">Mode Word Editor lengkap</span>
                            </a>
                            <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=prestasi' ) ); ?>" class="mtsn1-action-tile" style="--tile-bg:#fef3c7;--tile-color:#b45309;">
                                <span class="mtsn1-action-ico"><?php echo mtsn1_tw_svg_icon( 'trophy', '' ); ?></span>
                                <span class="mtsn1-action-name">Tambah Prestasi</span>
                                <span class="mtsn1-action-desc">Input juara &amp; flyer baru</span>
                            </a>
                            <a href="<?php echo esc_url( admin_url( 'edit.php?page=mtsn1-rekap-berita' ) ); ?>" class="mtsn1-action-tile" style="--tile-bg:#dbeafe;--tile-color:#1d4ed8;">
                                <span class="mtsn1-action-ico"><?php echo mtsn1_tw_svg_icon( 'chart', '' ); ?></span>
                                <span class="mtsn1-action-name">Rekap Berita</span>
                                <span class="mtsn1-action-desc">Grafik, A4 &amp; Export Excel</span>
                            </a>
                            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=prestasi&page=mtsn1-rekap-prestasi' ) ); ?>" class="mtsn1-action-tile" style="--tile-bg:#f3e8ff;--tile-color:#7c3aed;">
                                <span class="mtsn1-action-ico"><?php echo mtsn1_tw_svg_icon( 'pie', '' ); ?></span>
                                <span class="mtsn1-action-name">Rekap Prestasi</span>
                                <span class="mtsn1-action-desc">Diagram &amp; laporan resmi</span>
                            </a>
                            <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=pengumuman' ) ); ?>" class="mtsn1-action-tile" style="--tile-bg:#ffe4e6;--tile-color:#be123c;">
                                <span class="mtsn1-action-ico"><?php echo mtsn1_tw_svg_icon( 'megaphone', '' ); ?></span>
                                <span class="mtsn1-action-name">Pengumuman</span>
                                <span class="mtsn1-action-desc">Edaran &amp; info resmi</span>
                            </a>
                            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=blog' ) ); ?>" class="mtsn1-action-tile" style="--tile-bg:#ccfbf1;--tile-color:#0f766e;">
                                <span class="mtsn1-action-ico"><?php echo mtsn1_tw_svg_icon( 'book-open', '' ); ?></span>
                                <span class="mtsn1-action-name">Al-Qalam (Blog)</span>
                                <span class="mtsn1-action-desc"><?php echo (int) $cnt_blog; ?> karya tulis guru</span>
                            </a>
                            <?php if ( $is_admin ) : ?>
                                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=gtk' ) ); ?>" class="mtsn1-action-tile" style="--tile-bg:#e0f2fe;--tile-color:#0369a1;">
                                    <span class="mtsn1-action-ico"><?php echo mtsn1_tw_svg_icon( 'users', '' ); ?></span>
                                    <span class="mtsn1-action-name">Direktori GTK</span>
                                    <span class="mtsn1-action-desc">Biodata, NIP &amp; Alamat</span>
                                </a>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=mtsn1-portal-layanan' ) ); ?>" class="mtsn1-action-tile" style="--tile-bg:#f1f5f9;--tile-color:#334155;">
                                    <span class="mtsn1-action-ico"><?php echo mtsn1_tw_svg_icon( 'grid', '' ); ?></span>
                                    <span class="mtsn1-action-name">Portal Layanan</span>
                                    <span class="mtsn1-action-desc">Kartu aplikasi digital</span>
                                </a>
                            <?php else : ?>
                                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=agenda' ) ); ?>" class="mtsn1-action-tile" style="--tile-bg:#f3e8ff;--tile-color:#7c3aed;">
                                    <span class="mtsn1-action-ico"><?php echo mtsn1_tw_svg_icon( 'calendar', '' ); ?></span>
                                    <span class="mtsn1-action-name">Agenda Kegiatan</span>
                                    <span class="mtsn1-action-desc">Jadwal resmi madrasah</span>
                                </a>
                                <a href="<?php echo esc_url( admin_url( 'upload.php' ) ); ?>" class="mtsn1-action-tile" style="--tile-bg:#e0f2fe;--tile-color:#0369a1;">
                                    <span class="mtsn1-action-ico"><?php echo mtsn1_tw_svg_icon( 'image', '' ); ?></span>
                                    <span class="mtsn1-action-name">Pustaka Media</span>
                                    <span class="mtsn1-action-desc">Kelola foto &amp; berkas</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Panel Berita Terbaru -->
                    <div class="mtsn1-panel">
                        <div class="mtsn1-panel-head">
                            <h3 class="mtsn1-panel-title">
                                <span class="mtsn1-panel-dot" style="background:#2563eb;"></span> Berita Terbaru
                            </h3>
                            <a href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" class="mtsn1-panel-link">Lihat Semua Berita &rarr;</a>
                        </div>
                        <div class="mtsn1-list">
                            <?php if ( ! empty( $recent_posts ) ) : ?>
                                <?php foreach ( $recent_posts as $rp ) :
                                    $views    = function_exists( 'mtsn1_get_post_views' ) ? mtsn1_get_post_views( $rp->ID ) : 0;
                                    $is_draft = ( 'draft' === $rp->post_status );
                                ?>
                                    <div class="mtsn1-list-item">
                                        <div class="mtsn1-list-main">
                                            <a href="<?php echo esc_url( get_edit_post_link( $rp->ID ) ); ?>" class="mtsn1-list-title">
                                                <?php echo esc_html( $rp->post_title ? $rp->post_title : '(Tanpa Judul)' ); ?>
                                            </a>
                                            <div class="mtsn1-list-meta">
                                                <span><?php echo esc_html( get_the_date( 'd M Y', $rp->ID ) ); ?></span>
                                                <span class="mtsn1-mini-badge <?php echo $is_draft ? 'mtsn1-mini-badge-amber' : ''; ?>">
                                                    <?php echo $is_draft ? 'Draft' : esc_html( number_format_i18n( $views ) . ' dibaca' ); ?>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="mtsn1-list-btns">
                                            <a href="<?php echo esc_url( get_edit_post_link( $rp->ID ) ); ?>" class="mtsn1-mini-btn">Edit</a>
                                            <?php if ( ! $is_draft ) : ?>
                                                <a href="<?php echo esc_url( get_permalink( $rp->ID ) ); ?>" target="_blank" rel="noopener noreferrer" class="mtsn1-mini-btn">Lihat</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else : ?>
                                <p style="font-size:13px; color:#64748b; margin:0;">Belum ada berita terbit.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>

                <div class="mtsn1-dash-col">

                    <!-- Panel Prestasi Terbaru -->
                    <div class="mtsn1-panel">
                        <div class="mtsn1-panel-head">
                            <h3 class="mtsn1-panel-title">
                                <span class="mtsn1-panel-dot" style="background:#f59e0b;"></span> Prestasi Terbaru
                            </h3>
                            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=prestasi' ) ); ?>" class="mtsn1-panel-link">Semua &rarr;</a>
                        </div>
                        <div class="mtsn1-list">
                            <?php if ( ! empty( $recent_prestasi ) ) : ?>
                                <?php foreach ( $recent_prestasi as $pr ) :
                                    $peraih  = get_post_meta( $pr->ID, '_peraih', true );
                                    $tingkat = function_exists( 'mtsn1_get_tingkat_prestasi' ) ? mtsn1_get_tingkat_prestasi( $pr->ID ) : get_post_meta( $pr->ID, '_tingkat', true );
                                ?>
                                    <div class="mtsn1-list-item">
                                        <div class="mtsn1-list-main">
                                            <a href="<?php echo esc_url( get_edit_post_link( $pr->ID ) ); ?>" class="mtsn1-list-title">
                                                <?php echo esc_html( $pr->post_title ); ?>
                                            </a>
                                            <div class="mtsn1-list-meta">
                                                <?php if ( $tingkat ) : ?>
                                                    <span class="mtsn1-mini-badge mtsn1-mini-badge-amber"><?php echo esc_html( $tingkat ); ?></span>
                                                <?php endif; ?>
                                                <?php if ( $peraih ) : ?>
                                                    <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:170px;"><?php echo esc_html( $peraih ); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="mtsn1-list-btns">
                                            <a href="<?php echo esc_url( get_edit_post_link( $pr->ID ) ); ?>" class="mtsn1-mini-btn">Edit</a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else : ?>
                                <p style="font-size:13px; color:#64748b; margin:0;">Belum ada data prestasi.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Panel Status Sistem -->
                    <div class="mtsn1-panel">
                        <div class="mtsn1-panel-head">
                            <h3 class="mtsn1-panel-title">
                                <span class="mtsn1-panel-dot" style="background:#7c3aed;"></span> Status Sistem &amp; Performa
                            </h3>
                        </div>
                        <div class="mtsn1-status-list">
                            <div class="mtsn1-status-row">
                                <span class="mtsn1-status-key">Tema Aktif</span>
                                <span class="mtsn1-status-val mtsn1-status-ok">MTsN 1 Modern</span>
                            </div>
                            <div class="mtsn1-status-row">
                                <span class="mtsn1-status-key">Kemandirian (Sekolah Pro / Ciuss)</span>
                                <?php if ( $is_sekolahpro_off ) : ?>
                                    <span class="mtsn1-status-val mtsn1-status-ok">100% Mandiri</span>
                                <?php else : ?>
                                    <span class="mtsn1-status-val mtsn1-status-warn">Plugin Masih Aktif</span>
                                <?php endif; ?>
                            </div>
                            <div class="mtsn1-status-row">
                                <span class="mtsn1-status-key">LiteSpeed Cache</span>
                                <?php if ( $is_litespeed_on ) : ?>
                                    <span class="mtsn1-status-val mtsn1-status-ok">Aktif</span>
                                <?php else : ?>
                                    <span class="mtsn1-status-val mtsn1-status-warn">Belum Aktif</span>
                                <?php endif; ?>
                            </div>
                            <div class="mtsn1-status-row">
                                <span class="mtsn1-status-key">WordPress / PHP</span>
                                <span class="mtsn1-status-val mtsn1-status-info">WP <?php echo esc_html( get_bloginfo( 'version' ) ); ?> &bull; PHP <?php echo esc_html( PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION ); ?></span>
                            </div>
                            <div class="mtsn1-status-row">
                                <span class="mtsn1-status-key">Auto WebP Converter</span>
                                <span class="mtsn1-status-val mtsn1-status-ok">Aktif (92%)</span>
                            </div>
                            <?php
                            $sec_stats   = (array) get_option( 'mtsn1_security_stats_v1', array() );
                            $sec_blocked = (int) ( $sec_stats['total'] ?? 0 );
                            ?>
                            <div class="mtsn1-status-row">
                                <span class="mtsn1-status-key">Keamanan &amp; Anti-Spam</span>
                                <span class="mtsn1-status-val mtsn1-status-ok">Aktif (<?php echo esc_html( number_format_i18n( $sec_blocked ) ); ?> diblokir)</span>
                            </div>
                        </div>

                        <?php if ( $is_admin ) : ?>
                            <div style="display:flex; gap:8px; margin-top:14px; flex-wrap:wrap;">
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=mtsn1-security' ) ); ?>" class="mtsn1-mini-btn" style="flex:1; text-align:center; padding:7px 10px; background:#ecfdf5; color:#047857; border-color:#a7f3d0; font-weight:700;">
                                    🛡️ Keamanan Web
                                </a>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=mtsn1-medsos' ) ); ?>" class="mtsn1-mini-btn" style="flex:1; text-align:center; padding:7px 10px;">
                                    Media Sosial &amp; Kontak
                                </a>
                                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=editorial&page=editorial-headline-settings' ) ); ?>" class="mtsn1-mini-btn" style="flex:1; text-align:center; padding:7px 10px;">
                                    Sambutan Kepala
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>
            </div>
        </div>
    </div>
    <script>
    (function() {
        var root = document.getElementById('mtsn1-tailwind-dashboard-root');
        var wrap = document.querySelector('#wpbody-content .wrap');
        if (root && wrap) {
            wrap.appendChild(root.firstElementChild);
            root.remove();
        } else if (root) {
            root.style.display = 'block';
        }
    })();
    </script>
    <?php
}
