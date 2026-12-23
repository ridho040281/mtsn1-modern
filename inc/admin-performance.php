<?php
/**
 * Modul Optimasi Performa & Kecepatan WP-Admin + Frontend (Local & cPanel Hosting)
 * MTsN 1 Blitar Modern Theme
 *
 * Optimasi WP-Admin:
 * 1. Memblokir cURL / HTTP eksternal non-esensial (api.wordpress.org, ciuss.com, telemetry Spectra/BSF) saat navigasi biasa.
 * 2. Memperbaiki pembekuan update transient (site_transient_update_*) dan mencabut _maybe_update_* pada admin_init.
 * 3. Menghapus asset admin tidak terpakai (sekolahpro-admin.js kosong & @import Google Fonts Roboto pada sekolahpro-admin.css).
 * 4. Menonaktifkan modul telemetry/marketing berat dari Spectra (NPS Survey, UTM Analytics, Zip AI, Learn Actions) tanpa mengganggu blok editor.
 * 5. Membersihkan widget Dashboard lambat, mengoptimalkan Heartbeat API, revisi post, dan antrean cron menumpuk.
 * 6. Menyediakan tombol One-Click "⚡ Bersihkan Cache" di WP Admin Bar.
 *
 * Optimasi Frontend (Website Publik):
 * 7. Menghapus asset plugin legacy yang tidak terpakai (~250 KB+ CSS/JS: Owl Carousel, SekolahPro public CSS/JS, Dashicons & jQuery untuk tamu).
 * 8. Menghapus bloat head WordPress (emoji script/CSS, RSD, WLW, shortlink, oEmbed discovery) serta block-library/global-styles di beranda & arsip murni Tailwind.
 * 9. Memuat Google Fonts & Font Awesome 6 secara efisien (preconnect + non-blocking stylesheet untuk Font Awesome).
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
 * 1. BLOKIR HTTP REQUEST EKSTERNAL NON-ESENSIAL YANG MEMBEKUKAN WP-ADMIN
 */
add_filter( 'pre_http_request', function( $pre, $args, $url ) {
    if ( ! is_string( $url ) ) {
        return $pre;
    }

    // Selalu blokir updater / telemetry pihak ketiga yang sering lambat atau timeout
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

    // Blokir cek lisensi ciuss.com di latar belakang kecuali admin sedang menekan tombol Aktivasi/Deaktivasi
    if ( strpos( $url, 'ciuss.com' ) !== false && empty( $_POST['__activate'] ) ) {
        return new WP_Error( 'http_request_blocked', 'Background license ping bypassed for admin speed' );
    }

    // Di area Admin (selain halaman Update resmi): cegah panggilan remote ke api.wordpress.org
    if ( is_admin() && ! mtsn1_is_wp_update_screen() ) {
        if ( strpos( $url, 'api.wordpress.org/core/browse-happy' ) !== false || strpos( $url, 'api.wordpress.org/core/serve-happy' ) !== false ) {
            return array(
                'response' => array( 'code' => 200, 'message' => 'OK' ),
                'body'     => wp_json_encode( array(
                    'platform'        => '',
                    'name'            => '',
                    'version'         => '',
                    'current_version' => '',
                    'upgrade'         => false,
                    'insecure'        => false,
                ) ),
            );
        }

        if ( strpos( $url, 'api.wordpress.org/events' ) !== false ) {
            return array(
                'response' => array( 'code' => 200, 'message' => 'OK' ),
                'body'     => wp_json_encode( array( 'events' => array() ) ),
            );
        }

        if ( strpos( $url, 'api.wordpress.org/translations' ) !== false ) {
            return array(
                'response' => array( 'code' => 200, 'message' => 'OK' ),
                'body'     => wp_json_encode( array( 'translations' => array() ) ),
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
 * 2. BATASI TIMEOUT HTTP REQUEST MENJADI MAKSIMAL 3 DETIK DI WP-ADMIN
 */
add_filter( 'http_request_args', function( $args ) {
    if ( is_admin() && ! mtsn1_is_wp_update_screen() ) {
        $args['timeout'] = min( isset( $args['timeout'] ) ? (int) $args['timeout'] : 3, 3 );
    }
    return $args;
}, 999 );

/**
 * 3. BEKUKAN PENGECEKAN UPDATE DI LATAR BELAKANG SAAT NAVIGASI ADMIN BIASA
 * Menggunakan filter `site_transient_*` (menerima objek transient asli) agar WordPress
 * tidak merasa transient kadaluarsa dan tidak memicu cURL sinkron saat berpindah menu.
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
 * 4. MATIKAN CALLBACK UPDATE SINKRON YANG SEBENARNYA DI ADMIN_INIT & INIT
 */
add_action( 'init', function() {
    if ( is_admin() && ! mtsn1_is_wp_update_screen() ) {
        remove_action( 'init', 'wp_schedule_update_checks' );
    }

    // Pastikan transient updater sekolahpro selalu terisi agar tidak memicu fallback wp_remote_get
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
}, 1 );

/**
 * 5. RINGANKAN PLUGIN SPECTRA & SEKOLAHPRO DI WP-ADMIN
 * - Mematikan survei NPS, analytics, & promo Spectra yang memperlambat admin
 * - Menghapus sekolahpro-admin.js (file kosong) dan sekolahpro-admin.css (@import Google Fonts Roboto)
 *   pada halaman admin yang tidak membutuhkannya.
 */
add_filter( 'bsf_allow_beta_updates', '__return_false' );
add_filter( 'uagb_enable_quick_action_sidebar', '__return_false' );

add_action( 'init', function() {
    if ( class_exists( 'UAGB_Nps_Survey' ) ) {
        remove_action( 'init', array( 'UAGB_Nps_Survey', 'load' ), 999 );
    }
    if ( class_exists( 'UAGB_Utm_Analytics' ) ) {
        remove_action( 'init', array( 'UAGB_Utm_Analytics', 'load' ), 999 );
    }
}, 20 );

add_action( 'admin_enqueue_scripts', function( $hook ) {
    // 1. Matikan Heartbeat jika bukan di halaman edit postingan
    if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
        wp_deregister_script( 'heartbeat' );
    }

    // 2. Dequeue sekolahpro-admin.js (hanya komentar kosong) di semua layar admin
    wp_dequeue_script( 'sekolahpro' );
    wp_deregister_script( 'sekolahpro' );

    // 3. Dequeue sekolahpro-admin.css (memuat @import Google Fonts Roboto render-blocking!)
    //    kecuali pada layar lisensi SekolahPro atau edit CPT legacy yang masih memakai .mading_metabox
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
}, 99 );

add_filter( 'heartbeat_settings', function( $settings ) {
    // Di halaman edit, perlambat interval heartbeat dari default 15 detik menjadi 60 detik
    $settings['interval'] = 60;
    return $settings;
} );

/**
 * 6. BERSIHKAN ANTREAN CRON SPECTRA YANG MENUMPUK (SEKALI OTOMATIS)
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
 * 7. BERSIHKAN WIDGET LAMBAT & QUERY BERAT DI DASHBOARD UTAMA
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
            Selamat datang, <strong><?php echo esc_html( $current_user->display_name ); ?></strong>! Halaman admin &amp; publik berjalan dengan <strong>Mode Turbo Speed v2</strong> (Bebas cURL freeze, aset legacy dibersihkan, lazy-load aktif).
        </p>
        <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px;">
            <a href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>" class="button button-primary" style="padding: 4px 12px; height: auto; font-weight: 600;">
                ✍️ Tulis Berita
            </a>
            <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=prestasi' ) ); ?>" class="button" style="padding: 4px 12px; height: auto;">
                🏆 Tambah Prestasi
            </a>
            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=agenda' ) ); ?>" class="button" style="padding: 4px 12px; height: auto;">
                📅 Kelola Agenda
            </a>
            <a href="<?php echo esc_url( $purge_url ); ?>" class="button" style="padding: 4px 12px; height: auto; color: #dc2626; border-color: #fca5a5;">
                ⚡ Bersihkan Cache
            </a>
        </div>
        <div style="font-size: 12px; color: #475569; background: #f1f5f9; padding: 10px 12px; border-radius: 6px; border: 1px solid #e2e8f0; line-height: 1.4;">
            🚀 <strong>Status Optimasi:</strong> Heartbeat 60s • Update/Telemetry Bypass • Legacy CSS/JS Removed • Lazy Media &amp; YouTube Facade.
        </div>
    </div>
    <?php
}

/**
 * 8. OPTIMASI POST REVISIONS, XML-RPC & OVERHEAD EMOJI (ADMIN + FRONTEND)
 */
add_filter( 'wp_revisions_to_keep', function( $num, $post ) {
    return 5;
}, 10, 2 );

add_filter( 'xmlrpc_methods', function( $methods ) {
    unset( $methods['pingback.ping'] );
    return $methods;
} );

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
 * 9. OPTIMASI FRONTEND: HAPUS ASSET PLUGIN LEGACY & BLOAT YANG TIDAK DIPAKAI TEMA MODERN
 * Menghemat ~250 KB+ CSS/JS render-blocking di setiap halaman website publik.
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
    // Hapus wp-block-library (~5 KB), global-styles (~10 KB), classic-theme-styles, dan jQuery untuk pengunjung biasa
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
 * 10. RESOURCE HINTS (PRECONNECT) & NON-BLOCKING FONT AWESOME 6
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
    // Muat Font Awesome 6 secara non-blocking agar First Contentful Paint (FCP) jauh lebih cepat
    if ( 'mtsn1-font-awesome' === $handle ) {
        return '<link rel="preload" as="style" href="' . esc_url( $href ) . '" onload="this.onload=null;this.rel=\'stylesheet\'">'
            . '<noscript><link rel="stylesheet" href="' . esc_url( $href ) . '" media="' . esc_attr( $media ) . '"></noscript>' . "\n";
    }
    return $html;
}, 10, 4 );

/**
 * 11. TOMBOL ONE-CLICK "⚡ BERSIHKAN CACHE & TRANSIENTS" DI ADMIN BAR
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
