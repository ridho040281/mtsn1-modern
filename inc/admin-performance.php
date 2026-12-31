<?php
/**
 * Modul Optimasi Performa & Kecepatan WP-Admin + Frontend (Local & cPanel Hosting)
 * MTsN 1 Blitar Modern Theme — Turbo Speed v3
 *
 * Optimasi WP-Admin (Super Ringan):
 * 1. Memblokir cURL / HTTP eksternal non-esensial (api.wordpress.org, ciuss.com, telemetry Spectra/BSF/ZipWP).
 * 2. Membekukan update transient (site_transient_update_*) & mencabut _maybe_update_* saat navigasi biasa.
 * 3. Mematikan 20 Metabox Video Tutorial YouTube bawaan SekolahPro (menghilangkan wp_oembed_get & iframe ~800 KB di setiap editor).
 * 4. Mencabut modul berat Spectra/BSF/ZipWP/Onboarding di seluruh layar WP-Admin (instance-safe hook remover):
 *    menghilangkan zipwp-images (184 KB), Design Library/gutenberg-templates (1.02 MB), ZipAI (210 KB),
 *    One Onboarding (302 KB + 124 KB CSS), NPS Survey, UTM Analytics, & Deactivation Survey.
 * 5. Menonaktifkan Block Editor & 5.85 MB Spectra blocks.min.js pada CPT form data-entry (GTK, Prestasi, Galeri, Video, Slider, dll.)
 *    — tetap dapat dibuka dengan ?editor=block kapan saja bila perlu.
 * 6. Menghapus full-table scan query `postcustom` di editor, Command Palette JS/CSS di halaman admin biasa,
 *    sekolahpro-admin.js kosong & @import Google Fonts Roboto, serta mengoptimalkan Heartbeat & Dashboard.
 *
 * Optimasi Frontend (Website Publik):
 * 7. Mematikan WordPress Core Speculation Rules agar pengunjung tidak memicu beban request PHP ganda di server.
 * 8. Menghapus aset plugin legacy tidak terpakai (~250 KB+ CSS/JS: Owl Carousel, SekolahPro public CSS/JS, Dashicons & jQuery tamu).
 * 9. Menghapus bloat head WordPress + preconnect + non-blocking Font Awesome 6.
 *
 * @package MTsN1_Modern
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Helper: cek apakah admin sedang membuka layar Update resmi WordPress
 */
function mtsn1_is_wp_update_screen() {
    if ( ! is_admin() ) {
        return false;
    }
    global $pagenow;
    return in_array( $pagenow, array( 'update-core.php', 'update.php', 'plugin-install.php', 'theme-install.php' ), true );
}

/**
 * Helper: cek apakah admin sedang membuka halaman pengaturan Spectra sendiri
 */
function mtsn1_is_spectra_settings_page() {
    if ( ! is_admin() ) {
        return false;
    }
    $page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
    return ( '' !== $page && ( strpos( $page, 'spectra' ) !== false || strpos( $page, 'uag' ) !== false ) );
}

/**
 * Helper: cabut callback berbasis instance object berdasarkan nama class (dan opsional nama method)
 */
function mtsn1_remove_class_hook( $hook_name, $class_substring, $method_name = '', $priority = null ) {
    global $wp_filter;
    if ( empty( $wp_filter[ $hook_name ] ) || empty( $wp_filter[ $hook_name ]->callbacks ) ) {
        return;
    }

    $priorities = ( null !== $priority ) ? array( $priority ) : array_keys( $wp_filter[ $hook_name ]->callbacks );
    foreach ( $priorities as $prio ) {
        if ( empty( $wp_filter[ $hook_name ]->callbacks[ $prio ] ) ) {
            continue;
        }
        foreach ( $wp_filter[ $hook_name ]->callbacks[ $prio ] as $key => $cb ) {
            $fn = $cb['function'];
            if ( ! is_array( $fn ) || count( $fn ) < 2 ) {
                continue;
            }
            $cls = is_object( $fn[0] ) ? get_class( $fn[0] ) : (string) $fn[0];
            $mth = (string) $fn[1];
            if ( stripos( $cls, $class_substring ) !== false && ( '' === $method_name || $mth === $method_name ) ) {
                unset( $wp_filter[ $hook_name ]->callbacks[ $prio ][ $key ] );
            }
        }
    }
}

/**
 * 1. MATIKAN 20 METABOX VIDEO TUTORIAL YOUTUBE BAWAAN SEKOLAHPRO
 *    Mencegah wp_oembed_get() (cURL ke YouTube) dan iframe YouTube (~800 KB JS) di setiap layar edit CPT.
 */
add_filter( 'theme_mod_hide_tutor', function() {
    return 'off';
} );

/**
 * 2. MATIKAN BLOCK EDITOR & 5.85 MB SPECTRA ASSETS PADA CPT FORM DATA-ENTRY
 *    CPT seperti GTK, Prestasi, Galeri, Video, Slider, Siswa, Alumni, Fasilitas, Ekskul, Quotes
 *    hanya memakai form metadata/foto (0 post memakai blok Spectra). Membuka editor menjadi ~10x lebih cepat.
 *    (Tetap bisa dipaksa ke Block Editor kapan saja dengan menambahkan ?editor=block di URL.)
 */
function mtsn1_fast_classic_data_cpts() {
    return array( 'gtk', 'prestasi', 'slider', 'galeri', 'video', 'fasilitas', 'ekskul', 'quotes', 'siswa', 'alumni' );
}

add_filter( 'exclude_uagb_assets_for_cpts', function( $cpts ) {
    if ( ! is_array( $cpts ) ) {
        $cpts = array();
    }
    return array_values( array_unique( array_merge( $cpts, mtsn1_fast_classic_data_cpts() ) ) );
} );

add_filter( 'use_block_editor_for_post_type', function( $use_block_editor, $post_type ) {
    if ( isset( $_GET['editor'] ) && in_array( $_GET['editor'], array( 'block', 'gutenberg' ), true ) ) {
        return true;
    }
    if ( in_array( $post_type, mtsn1_fast_classic_data_cpts(), true ) ) {
        return false;
    }
    return $use_block_editor;
}, 25, 2 );

add_filter( 'use_block_editor_for_post', function( $use_block_editor, $post ) {
    if ( isset( $_GET['editor'] ) && in_array( $_GET['editor'], array( 'block', 'gutenberg' ), true ) ) {
        return true;
    }
    if ( $post && in_array( $post->post_type, mtsn1_fast_classic_data_cpts(), true ) ) {
        return false;
    }
    return $use_block_editor;
}, 25, 2 );

/**
 * 3. BLOKIR HTTP REQUEST EKSTERNAL NON-ESENSIAL YANG MEMBEKUKAN WP-ADMIN
 */
add_filter( 'pre_http_request', function( $pre, $args, $url ) {
    if ( ! is_string( $url ) ) {
        return $pre;
    }

    // Selalu blokir updater / telemetry pihak ketiga yang lambat atau timeout
    $blocked_hosts = array(
        'update.ciuss.com',
        'planet.wordpress.org',
        'analytics.bsf.io',
        'wpspectra.com',
        'websitedemos.net',
        'zipwp.com',
        'store.brainstormforce.com',
        'ideas.brainstormforce.com',
    );
    foreach ( $blocked_hosts as $host ) {
        if ( strpos( $url, $host ) !== false ) {
            return new WP_Error( 'http_request_blocked', 'External check bypassed for server speed' );
        }
    }

    // Blokir ping lisensi ciuss.com latar belakang kecuali admin sedang klik tombol Aktivasi/Deaktivasi
    if ( strpos( $url, 'ciuss.com' ) !== false && empty( $_POST['__activate'] ) ) {
        return new WP_Error( 'http_request_blocked', 'Background license ping bypassed for admin speed' );
    }

    // Di area Admin (selain halaman Update resmi): cegah panggilan remote ke api.wordpress.org
    if ( is_admin() && ! mtsn1_is_wp_update_screen() ) {
        if ( strpos( $url, 'api.wordpress.org/core/browse-happy' ) !== false || strpos( $url, 'api.wordpress.org/core/serve-happy' ) !== false ) {
            return array(
                'headers'  => array(),
                'response' => array( 'code' => 200, 'message' => 'OK' ),
                'body'     => wp_json_encode( array(
                    'platform'        => '',
                    'name'            => '',
                    'version'         => '',
                    'current_version' => '',
                    'upgrade'         => false,
                    'insecure'        => false,
                ) ),
                'cookies'  => array(),
                'filename' => null,
            );
        }

        if ( strpos( $url, 'api.wordpress.org/events' ) !== false ) {
            return array(
                'headers'  => array(),
                'response' => array( 'code' => 200, 'message' => 'OK' ),
                'body'     => wp_json_encode( array( 'events' => array() ) ),
                'cookies'  => array(),
                'filename' => null,
            );
        }

        if ( strpos( $url, 'api.wordpress.org/translations' ) !== false ) {
            return array(
                'headers'  => array(),
                'response' => array( 'code' => 200, 'message' => 'OK' ),
                'body'     => wp_json_encode( array( 'translations' => array() ) ),
                'cookies'  => array(),
                'filename' => null,
            );
        }

        if (
            strpos( $url, 'api.wordpress.org/plugins/update-check' ) !== false ||
            strpos( $url, 'api.wordpress.org/themes/update-check' ) !== false ||
            strpos( $url, 'api.wordpress.org/core/version-check' ) !== false
        ) {
            return new WP_Error( 'http_request_blocked', 'Background WP.org update check deferred to update-core.php' );
        }
    }

    return $pre;
}, 10, 3 );

/**
 * 4. BATASI TIMEOUT HTTP REQUEST MENJADI MAKSIMAL 3 DETIK DI WP-ADMIN
 */
add_filter( 'http_request_args', function( $args ) {
    if ( is_admin() && ! mtsn1_is_wp_update_screen() ) {
        $args['timeout'] = min( isset( $args['timeout'] ) ? (int) $args['timeout'] : 3, 3 );
    }
    return $args;
}, 999 );

/**
 * 5. BEKUKAN PENGECEKAN UPDATE DI LATAR BELAKANG SAAT NAVIGASI ADMIN BIASA
 */
add_filter( 'site_transient_update_plugins', 'mtsn1_fast_admin_filter_update_transient', 1 );
add_filter( 'site_transient_update_themes', 'mtsn1_fast_admin_filter_update_transient', 1 );
add_filter( 'site_transient_update_core', 'mtsn1_fast_admin_filter_update_transient', 1 );

function mtsn1_fast_admin_filter_update_transient( $transient ) {
    if ( ! is_admin() || mtsn1_is_wp_update_screen() ) {
        return $transient;
    }

    if ( is_object( $transient ) ) {
        $transient->last_checked = time();
        return $transient;
    }

    return $transient;
}

/**
 * 6. MATIKAN CALLBACK UPDATE, TELEMETRY, ONBOARDING, DESIGN LIBRARY, & ZIPWP AI DI ADMIN
 */
add_filter( 'bsf_allow_beta_updates', '__return_false' );
add_filter( 'uagb_enable_quick_action_sidebar', '__return_false' );
add_filter( 'pre_option_uag_enable_templates_button', function() {
    return 'no';
} );

add_action( 'init', function() {
    if ( is_admin() && ! mtsn1_is_wp_update_screen() ) {
        remove_action( 'init', 'wp_schedule_update_checks' );
    }

    // Pastikan transient updater sekolahpro selalu terisi agar tidak memicu wp_remote_get
    if ( is_admin() && ! get_transient( 'sekolahpro_updater' ) ) {
        set_transient( 'sekolahpro_updater', wp_json_encode( array(
            'version'      => defined( 'SEKOLAHPRO_VERSION' ) ? SEKOLAHPRO_VERSION : '3.1.5.9',
            'requires'     => '5.0',
            'requires_php' => '7.4',
            'download_url' => '',
            'name'         => 'Sekolah Pro',
            'slug'         => 'sekolahpro',
        ) ), 30 * DAY_IN_SECONDS );
    }

    if ( function_exists( 'theme_pre_set_transient_update_mading' ) ) {
        remove_filter( 'pre_set_site_transient_update_themes', 'theme_pre_set_transient_update_mading' );
    }

    // Cabut modul non-esensial Spectra/BSF/ZipWP/Onboarding secara instance-safe di semua layar selain pengaturan Spectra
    if ( is_admin() && ! mtsn1_is_spectra_settings_page() ) {
        mtsn1_remove_class_hook( 'init', 'One_Onboarding\\Loader', 'load_onboarding', 5 );
        mtsn1_remove_class_hook( 'init', 'BSF_Analytics_Loader', 'load_analytics', 10 );
        mtsn1_remove_class_hook( 'init', 'UAGB_Zipwp_Images', 'load', 10 );
        mtsn1_remove_class_hook( 'init', 'UAGB_Onboarding', 'register_onboarding', 15 );
        mtsn1_remove_class_hook( 'init', 'BSF_Analytics', 'maybe_track_analytics', 99 );
        mtsn1_remove_class_hook( 'init', 'UAGB_Nps_Survey', 'load', 999 );
        mtsn1_remove_class_hook( 'init', 'UAGB_Utm_Analytics', 'load', 999 );
        mtsn1_remove_class_hook( 'init', 'UAGB_Ast_Block_Templates', 'load', 999 );
        mtsn1_remove_class_hook( 'init', 'UAGB_Block_Analytics', 'maybe_start_first_run_collection', 10 );
    }
}, 1 );

add_action( 'admin_init', function() {
    if ( ! mtsn1_is_wp_update_screen() ) {
        remove_action( 'admin_init', '_maybe_update_core' );
        remove_action( 'admin_init', '_maybe_update_plugins' );
        remove_action( 'admin_init', '_maybe_update_themes' );
        remove_action( 'admin_init', 'wp_version_check' );
        remove_action( 'admin_init', 'wp_update_plugins' );
        remove_action( 'admin_init', 'wp_update_themes' );
        remove_action( 'admin_init', 'wp_maybe_auto_update' );
        remove_action( 'load-plugins.php', 'wp_update_plugins' );
        remove_action( 'load-themes.php', 'wp_update_themes' );
    }

    // Hapus notice update tema lama Mading & tutorial metabox pos bawaan SekolahPro
    remove_action( 'admin_notices', 'theme_admin_notice_wp_mading_update' );
    remove_action( 'admin_init', 'pos_tutorial', 1 );

    // Cabut hook admin berat dari Spectra / BSF / ZipAI / Gutenberg Templates di layar admin normal
    if ( ! mtsn1_is_spectra_settings_page() ) {
        mtsn1_remove_class_hook( 'admin_init', 'UAGB_Analytics_Event_Tracker' );
        mtsn1_remove_class_hook( 'admin_init', 'Spectra_Migrate_Blocks', 'query_migrate_to_new' );
        mtsn1_remove_class_hook( 'admin_init', 'ZipAI\\Classes\\Admin_Configurations' );
        mtsn1_remove_class_hook( 'admin_init', 'BSF_Analytics' );
        mtsn1_remove_class_hook( 'admin_init', 'Gutenberg_Templates\\Inc\\Importer\\Updater' );
        mtsn1_remove_class_hook( 'admin_init', 'Gutenberg_Templates\\Inc\\Importer\\Plugin' );

        mtsn1_remove_class_hook( 'admin_enqueue_scripts', 'UAGB_Learn_Actions' );
        mtsn1_remove_class_hook( 'admin_enqueue_scripts', 'UAGB_Astra_Settings_Auto_Open' );
        mtsn1_remove_class_hook( 'admin_enqueue_scripts', 'BSF_Admin_Notices' );
        mtsn1_remove_class_hook( 'admin_enqueue_scripts', 'UAGB_Admin', 'notice_styles_scripts_upgrade_pro' );
        mtsn1_remove_class_hook( 'admin_enqueue_scripts', 'UAGB_Admin', 'notice_styles_scripts' );
        mtsn1_remove_class_hook( 'admin_enqueue_scripts', 'UAGB_Admin', 'reload_on_migration_complete' );
        mtsn1_remove_class_hook( 'admin_enqueue_scripts', 'One_Onboarding\\Admin\\Admin' );
        mtsn1_remove_class_hook( 'admin_enqueue_scripts', 'Deactivation_Survey_Feedback' );
        mtsn1_remove_class_hook( 'admin_enqueue_scripts', 'ZipWP_Images\\Classes\\Zipwp_Images_Script' );

        mtsn1_remove_class_hook( 'admin_footer', 'BSF_Analytics' );
        mtsn1_remove_class_hook( 'admin_footer', 'UAGB_NPS_Notice' );
        mtsn1_remove_class_hook( 'admin_notices', 'UAGB_Admin', 'register_notices' );
        mtsn1_remove_class_hook( 'admin_notices', 'BSF_Admin_Notices', 'show_notices' );
    }
}, 0 );

/**
 * 7. HAPUS FULL-TABLE SCAN QUERY `postcustom` DI LAYAR EDIT CLASSIC/WORD EDITOR
 *    Mencegah query `SELECT DISTINCT meta_key FROM wp_postmeta` (11.000+ baris) di setiap layar edit.
 */
add_filter( 'postmeta_form_keys', '__return_empty_array' );
add_action( 'add_meta_boxes', function() {
    $post_types = get_post_types( array( 'show_ui' => true ) );
    foreach ( $post_types as $pt ) {
        remove_meta_box( 'postcustom', $pt, 'normal' );
    }
}, 99 );

/**
 * 8. RINGANKAN SCRIPT & CSS WP-ADMIN (DEQUEUE ASET BERAT & NON-ESENSIAL)
 */
add_action( 'admin_enqueue_scripts', function( $hook ) {
    // 1. Matikan Heartbeat jika bukan di halaman edit postingan
    if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
        wp_deregister_script( 'heartbeat' );
    }

    // 2. Matikan Command Palette (Ctrl+K React bundle) & Auth Check AJAX di halaman daftar/dashboard biasa
    if ( ! in_array( $hook, array( 'site-editor.php', 'post.php', 'post-new.php' ), true ) ) {
        wp_dequeue_script( 'wp-commands' );
        wp_dequeue_script( 'wp-core-commands' );
        wp_dequeue_style( 'wp-commands' );
        wp_dequeue_script( 'wp-auth-check' );
        wp_dequeue_style( 'wp-auth-check' );
    }

    // 3. Dequeue ZipWP Images (184 KB JS + CSS + Figtree font) di seluruh layar admin
    if ( ! mtsn1_is_spectra_settings_page() ) {
        wp_dequeue_script( 'zipwp-images-script' );
        wp_dequeue_style( 'zipwp-images-style' );
        wp_dequeue_style( 'zipwp-images-fonts' );
    }

    // 4. Dequeue sekolahpro-admin.js (hanya komentar kosong) di semua layar admin
    wp_dequeue_script( 'sekolahpro' );
    wp_deregister_script( 'sekolahpro' );

    // 5. Dequeue sekolahpro-admin.css (@import Google Fonts Roboto render-blocking!)
    //    kecuali pada layar lisensi SekolahPro atau edit CPT legacy tertentu
    $keep_sekolahpro_css = false;
    if ( isset( $_GET['page'] ) && strpos( (string) $_GET['page'], 'sekolahpro' ) !== false ) {
        $keep_sekolahpro_css = true;
    } elseif ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( $screen && in_array( $screen->post_type, array( 'siswa', 'alumni', 'download', 'agenda', 'slider', 'video', 'galeri', 'ppdb', 'materi' ), true ) ) {
            $keep_sekolahpro_css = true;
        }
    }
    if ( ! $keep_sekolahpro_css ) {
        wp_dequeue_style( 'sekolahpro' );
    }
}, 999 );

add_filter( 'heartbeat_settings', function( $settings ) {
    // Di halaman edit, perlambat interval heartbeat dari default 15 detik menjadi 60 detik
    $settings['interval'] = 60;
    return $settings;
} );

/**
 * 9. BERSIHKAN ANTREAN CRON SPECTRA YANG MENUMPUK (SEKALI OTOMATIS)
 */
add_action( 'admin_init', function() {
    if ( 'v1' === get_option( 'mtsn1_cron_spectra_cleaned' ) ) {
        return;
    }
    if ( function_exists( 'wp_unschedule_hook' ) ) {
        wp_unschedule_hook( 'spectra_regenerate_post_assets' );
    }
    update_option( 'mtsn1_cron_spectra_cleaned', 'v1', false );
}, 30 );

/**
 * 10. BERSIHKAN WIDGET LAMBAT & QUERY BERAT DI DASHBOARD UTAMA
 */
add_action( 'wp_dashboard_setup', function() {
    remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
    remove_meta_box( 'dashboard_secondary', 'dashboard', 'side' );
    remove_meta_box( 'dashboard_quick_press', 'dashboard', 'side' );
    remove_meta_box( 'dashboard_site_health', 'dashboard', 'normal' );
    remove_meta_box( 'dashboard_activity', 'dashboard', 'normal' );
    remove_action( 'welcome_panel', 'wp_welcome_panel' );

    wp_add_dashboard_widget(
        'mtsn1_admin_speed_widget',
        '⚡ MTsN 1 Blitar - Pusat Kontrol Cepat & Status',
        'mtsn1_render_speed_dashboard_widget'
    );
}, 999 );

function mtsn1_render_speed_dashboard_widget() {
    $current_user = wp_get_current_user();
    $purge_nonce  = wp_create_nonce( 'mtsn1_purge_admin_cache' );
    $purge_url    = add_query_arg( array( 'mtsn1_purge_cache' => '1', '_wpnonce' => $purge_nonce ), admin_url() );
    ?>
    <div style="padding: 6px 0;">
        <p style="font-size: 13px; margin: 0 0 14px 0; color: #334155; line-height: 1.5;">
            Selamat datang, <strong><?php echo esc_html( $current_user->display_name ); ?></strong>! Halaman admin &amp; publik berjalan dengan <strong>Mode Turbo Speed v3</strong> (Bebas cURL freeze, YouTube tutorial &amp; bloat Spectra/ZipWP dimatikan, editor CPT data ultra-ringan).
        </p>
        <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px;">
            <a href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>" class="button button-primary" style="padding: 4px 12px; height: auto; font-weight: 600;">
                ✍️ Tulis Berita
            </a>
            <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=prestasi' ) ); ?>" class="button" style="padding: 4px 12px; height: auto;">
                🏆 Tambah Prestasi
            </a>
            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=gtk' ) ); ?>" class="button" style="padding: 4px 12px; height: auto;">
                👨‍🏫 Kelola GTK
            </a>
            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=agenda' ) ); ?>" class="button" style="padding: 4px 12px; height: auto;">
                📅 Kelola Agenda
            </a>
            <a href="<?php echo esc_url( $purge_url ); ?>" class="button" style="padding: 4px 12px; height: auto; color: #dc2626; border-color: #fca5a5;">
                ⚡ Bersihkan Cache
            </a>
        </div>
        <div style="font-size: 12px; color: #475569; background: #f1f5f9; padding: 10px 12px; border-radius: 6px; border: 1px solid #e2e8f0; line-height: 1.4;">
            🚀 <strong>Status Optimasi:</strong> Heartbeat 60s • Update/Telemetry/ZipWP Bypass • 20 YouTube Tutor Off • Fast Classic CPT Editor • Speculation Off.
        </div>
    </div>
    <?php
}

/**
 * 11. OPTIMASI POST REVISIONS, XML-RPC, SPECULATION RULES & OVERHEAD EMOJI (ADMIN + FRONTEND)
 */
add_filter( 'wp_revisions_to_keep', function( $num, $post ) {
    return 5;
}, 10, 2 );

add_filter( 'xmlrpc_methods', function( $methods ) {
    unset( $methods['pingback.ping'] );
    return $methods;
} );

// Matikan Speculation Rules bawaan WordPress 6.8+/7.x agar pengunjung tidak memicu beban PHP ganda di shared hosting
add_filter( 'wp_speculation_rules_configuration', '__return_null', 999 );

add_action( 'init', function() {
    // Hapus emoji polyfill di frontend & admin (browser modern sudah mendukung emoji native)
    remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
    remove_action( 'wp_print_styles', 'print_emoji_styles' );
    remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
    remove_action( 'admin_print_styles', 'print_emoji_styles' );
    remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
    remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
    remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
    add_filter( 'emoji_svg_url', '__return_false' );

    // Bersihkan meta tag head yang tidak dibutuhkan di frontend
    remove_action( 'wp_head', 'rsd_link' );
    remove_action( 'wp_head', 'wlwmanifest_link' );
    remove_action( 'wp_head', 'wp_generator' );
    remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
    remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
    remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
}, 1 );

/**
 * 12. OPTIMASI FRONTEND: HAPUS ASSET PLUGIN LEGACY & BLOAT YANG TIDAK DIPAKAI TEMA MODERN
 */
add_action( 'wp_enqueue_scripts', function() {
    if ( is_admin() ) {
        return;
    }

    // Hapus Owl Carousel & SekolahPro public CSS/JS (tema mtsn1-modern 100% Tailwind + Vanilla JS)
    $unused_styles = array(
        'owl-style',
        'ani-style',
        'theme-style',
        'sekolahpro',
    );
    foreach ( $unused_styles as $handle ) {
        wp_dequeue_style( $handle );
        wp_deregister_style( $handle );
    }

    $unused_scripts = array(
        'owl-script',
        'sekolahpro',
        'wp-embed',
    );
    foreach ( $unused_scripts as $handle ) {
        wp_dequeue_script( $handle );
        wp_deregister_script( $handle );
    }

    // Dashicons hanya dipakai WP Admin Bar saat admin login
    if ( ! is_user_logged_in() ) {
        wp_dequeue_style( 'dashicons' );
    }

    // Di halaman Beranda, Arsip, dan Pencarian (100% template Tailwind murni):
    if ( is_front_page() || is_home() || is_archive() || is_search() || is_404() ) {
        wp_dequeue_style( 'wp-block-library' );
        wp_dequeue_style( 'wp-block-library-theme' );
        wp_dequeue_style( 'classic-theme-styles' );
        wp_dequeue_style( 'global-styles' );

        if ( ! is_user_logged_in() ) {
            wp_deregister_script( 'jquery' );
            wp_deregister_script( 'jquery-core' );
            wp_deregister_script( 'jquery-migrate' );
        }
    }
}, 999 );

/**
 * 13. RESOURCE HINTS (PRECONNECT) & NON-BLOCKING FONT AWESOME 6
 */
add_action( 'wp_head', function() {
    ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <?php
}, 1 );

add_filter( 'style_loader_tag', function( $html, $handle, $href, $media ) {
    if ( is_admin() ) {
        return $html;
    }
    if ( 'mtsn1-font-awesome' === $handle ) {
        return '<link rel="preload" as="style" href="' . esc_url( $href ) . '" onload="this.onload=null;this.rel=\'stylesheet\'">'
            . '<noscript><link rel="stylesheet" href="' . esc_url( $href ) . '" media="' . esc_attr( $media ) . '"></noscript>' . "\n";
    }
    return $html;
}, 10, 4 );

/**
 * 14. TOMBOL ONE-CLICK "⚡ BERSIHKAN CACHE & TRANSIENTS" DI ADMIN BAR
 */
add_action( 'admin_bar_menu', function( $admin_bar ) {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $purge_nonce = wp_create_nonce( 'mtsn1_purge_admin_cache' );
    $purge_url   = add_query_arg( array( 'mtsn1_purge_cache' => '1', '_wpnonce' => $purge_nonce ), admin_url() );

    $admin_bar->add_node( array(
        'id'    => 'mtsn1-fast-purge',
        'title' => '<span class="ab-icon" style="margin-top:2px;">⚡</span><span class="ab-label">Bersihkan Cache</span>',
        'href'  => $purge_url,
        'meta'  => array(
            'title' => 'Hapus expired transients, cron menumpuk & bersihkan LiteSpeed Cache agar admin dan web selalu cepat',
        ),
    ) );
}, 100 );

add_action( 'admin_init', function() {
    if ( isset( $_GET['mtsn1_purge_cache'] ) && isset( $_GET['_wpnonce'] ) ) {
        if ( wp_verify_nonce( $_GET['_wpnonce'], 'mtsn1_purge_admin_cache' ) && current_user_can( 'manage_options' ) ) {
            global $wpdb;

            // 1. Bersihkan transient kadaluarsa dari wp_options
            $wpdb->query( "DELETE a, b FROM {$wpdb->options} a, {$wpdb->options} b
                WHERE a.option_name LIKE '_transient_%'
                AND a.option_name NOT LIKE '_transient_timeout_%'
                AND b.option_name = CONCAT('_transient_timeout_', SUBSTRING(a.option_name, 12))
                AND b.option_value < UNIX_TIMESTAMP()"
            );

            // 2. Bersihkan site transient kadaluarsa
            $wpdb->query( "DELETE a, b FROM {$wpdb->options} a, {$wpdb->options} b
                WHERE a.option_name LIKE '_site_transient_%'
                AND a.option_name NOT LIKE '_site_transient_timeout_%'
                AND b.option_name = CONCAT('_site_transient_timeout_', SUBSTRING(a.option_name, 17))
                AND b.option_value < UNIX_TIMESTAMP()"
            );

            // 3. Bersihkan cache internal tema (ticker & editorial URL)
            delete_transient( 'mtsn1_header_ticker_v1' );
            delete_transient( 'mtsn1_editorial_permalink_v1' );

            // 4. Bersihkan antrean cron spectra yang menumpuk
            if ( function_exists( 'wp_unschedule_hook' ) ) {
                wp_unschedule_hook( 'spectra_regenerate_post_assets' );
            }

            // 5. Purge LiteSpeed Cache jika aktif
            if ( function_exists( 'do_action' ) ) {
                do_action( 'litespeed_purge_all' );
            }

            // 6. Flush WP Object Cache
            if ( function_exists( 'wp_cache_flush' ) ) {
                wp_cache_flush();
            }

            wp_safe_redirect( add_query_arg( array( 'mtsn1_cache_cleared' => '1' ), remove_query_arg( array( 'mtsn1_purge_cache', '_wpnonce' ) ) ) );
            exit;
        }
    }

    if ( isset( $_GET['mtsn1_cache_cleared'] ) ) {
        add_action( 'admin_notices', function() {
            ?>
            <div class="notice notice-success is-dismissible" style="border-left-color: #059669; padding: 10px 14px;">
                <p style="font-size: 13px; font-weight: 600; color: #065f46; margin: 0;">
                    🚀 <strong>Sukses!</strong> Semua cache sistem, transient kadaluarsa, dan antrean cron berlebih berhasil dibersihkan.
                </p>
            </div>
            <?php
        } );
    }
} );

/**
 * 15. PENGAMAN PHP 8.x: CEGAH CRITICAL ERROR SAAT FUNGSI PHP mail() DINONAKTIFKAN HOSTING
 *     Pada PHP 8.0+, pemanggilan mail() yang masuk daftar disable_functions memicu Uncaught Fatal Error
 *     "Call to undefined function PHPMailer\PHPMailer\mail()" ketika WordPress mengirim notifikasi
 *     perubahan password/email (user-edit.php) atau reset sandi tanpa plugin SMTP.
 *     Guard ini otomatis tidak ikut campur jika mail() aktif atau plugin SMTP (phpmailer_init) terpasang.
 */
add_filter( 'pre_wp_mail', function( $return, $atts ) {
    if ( null !== $return ) {
        return $return;
    }
    if ( ! function_exists( 'mail' ) && ! has_action( 'phpmailer_init' ) ) {
        return false;
    }
    return $return;
}, 99, 2 );
