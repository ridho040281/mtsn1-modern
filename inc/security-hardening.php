<?php
/**
 * MTsN 1 Blitar — Modul Keamanan & Anti-Spam Terpadu (Security Shield v1.0)
 *
 * Perlindungan berlapis tanpa plugin berat (Zero External Dependencies, Kompatibel LiteSpeed Cache):
 * 1. Lightweight WAF (Web Application Firewall): blokir SQLi, XSS, LFI/RFI, PHP wrapper, & scanner berbahaya
 *    (aman bagi admin/editor yang sedang menulis berita di WP-Admin).
 * 2. Brute-Force Login Shield: pembatasan percobaan login gagal per IP + lockout otomatis + honeypot login +
 *    pesan error generik anti-tebak username.
 * 3. Multi-Layer Anti-Spam: blokir direct POST bot, honeypot + token waktu submit, filter kata kunci spam
 *    (judol/slot/casino/pharma/link berlebihan/HTML berbahaya), rate limit komentar per IP, blokir trackback/pingback,
 *    & opsi tutup total komentar publik.
 * 4. Anti-Enumerasi & Hardening Core: matikan total XML-RPC, blokir /wp-json/wp/v2/users untuk tamu,
 *    blokir ?author=N scan, hapus sitemap user, sembunyikan versi WordPress, & kirim Security HTTP Headers.
 * 5. Upload Security Shield: tolak ekstensi ganda berbahaya (*.php.jpg, .phtml, .phar, dll.) & validasi MIME asli.
 * 6. Runtime Patch SekolahPro: tutup celah unauthenticated CSV export/import pada plugin sekolahpro bila masih aktif.
 * 7. Panel Monitor & Kontrol Keamanan di WP-Admin (khusus Administrator): skor keamanan, log serangan real-time,
 *    daftar IP terkunci dengan tombol buka blokir 1 klik, dan pengaturan modul.
 *
 * @package MTsN1_Modern
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'MTSN1_SECURITY_VERSION', '1.0.0' );
define( 'MTSN1_SECURITY_OPT_SETTINGS', 'mtsn1_security_settings_v1' );
define( 'MTSN1_SECURITY_OPT_LOG', 'mtsn1_security_event_log_v1' );
define( 'MTSN1_SECURITY_OPT_STATS', 'mtsn1_security_stats_v1' );
define( 'MTSN1_SECURITY_OPT_LOCKED', 'mtsn1_security_locked_ips_v1' );

/**
 * =============================================================================
 * 1. PENGATURAN DEFAULT & HELPER IP / LOGGING
 * =============================================================================
 */
function mtsn1_sec_default_settings() {
    return array(
        'enable_waf'             => 1,
        'enable_login_limit'     => 1,
        'max_login_attempts'     => 5,
        'login_window_minutes'   => 15,
        'lockout_minutes'        => 30,
        'enable_login_honeypot'  => 1,
        'enable_antispam'        => 1,
        'close_public_comments'  => 1, // Tema mtsn1-modern tidak menampilkan form komentar publik; dapat dibuka kapan saja
        'disable_xmlrpc'         => 1,
        'block_user_enumeration' => 1,
        'enable_upload_shield'   => 1,
        'enable_security_headers'=> 1,
    );
}

function mtsn1_sec_get_settings() {
    static $cached = null;
    if ( null !== $cached ) {
        return $cached;
    }
    $saved  = get_option( MTSN1_SECURITY_OPT_SETTINGS, array() );
    $cached = wp_parse_args( is_array( $saved ) ? $saved : array(), mtsn1_sec_default_settings() );
    return $cached;
}

function mtsn1_sec_reset_settings_cache() {
    // Helper untuk pembaruan dalam satu request menggunakan option terbaru
    return wp_parse_args( (array) get_option( MTSN1_SECURITY_OPT_SETTINGS, array() ), mtsn1_sec_default_settings() );
}

/**
 * Ambil alamat IP klien secara aman (mendukung Cloudflare / Reverse Proxy tanpa mudah dipalsukan)
 */
function mtsn1_sec_get_client_ip() {
    $candidates = array();

    // Prioritaskan CF-Connecting-IP hanya jika request memang melewati Cloudflare
    if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) && ! empty( $_SERVER['HTTP_CF_RAY'] ) ) {
        $candidates[] = trim( (string) $_SERVER['HTTP_CF_CONNECTING_IP'] );
    }

    // REMOTE_ADDR adalah sumber paling dapat dipercaya di Apache/LiteSpeed cPanel
    if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
        $candidates[] = trim( (string) $_SERVER['REMOTE_ADDR'] );
    }

    foreach ( $candidates as $ip ) {
        if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
            return $ip;
        }
    }

    return '0.0.0.0';
}

function mtsn1_sec_is_loopback_ip( $ip ) {
    return in_array( $ip, array( '127.0.0.1', '::1', '0.0.0.0' ), true );
}

/**
 * Catat kejadian keamanan (maksimal 50 entri terakhir agar database tetap ringan)
 */
function mtsn1_sec_log_event( $category, $reason, $extra = '' ) {
    $ip  = mtsn1_sec_get_client_ip();
    $uri = isset( $_SERVER['REQUEST_URI'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), 0, 220 ) : '/';
    $ua  = isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 140 ) : '-';

    // 1. Update counter statistik
    $stats = get_option( MTSN1_SECURITY_OPT_STATS, array() );
    if ( ! is_array( $stats ) ) {
        $stats = array();
    }
    $valid_cats = array( 'waf', 'bruteforce', 'spam', 'enumeration', 'upload', 'patch' );
    $cat_key    = in_array( $category, $valid_cats, true ) ? $category : 'waf';
    $stats[ $cat_key ] = isset( $stats[ $cat_key ] ) ? (int) $stats[ $cat_key ] + 1 : 1;
    $stats['total']    = isset( $stats['total'] ) ? (int) $stats['total'] + 1 : 1;
    $stats['last_at']  = current_time( 'mysql' );
    update_option( MTSN1_SECURITY_OPT_STATS, $stats, false );

    // 2. Simpan ringkasan log 50 kejadian terbaru
    $logs = get_option( MTSN1_SECURITY_OPT_LOG, array() );
    if ( ! is_array( $logs ) ) {
        $logs = array();
    }
    array_unshift( $logs, array(
        'time'     => current_time( 'mysql' ),
        'category' => $cat_key,
        'ip'       => $ip,
        'reason'   => substr( (string) $reason, 0, 160 ),
        'uri'      => $uri,
        'ua'       => $ua,
        'extra'    => substr( (string) $extra, 0, 120 ),
    ) );
    $logs = array_slice( $logs, 0, 50 );
    update_option( MTSN1_SECURITY_OPT_LOG, $logs, false );
}

/**
 * Helper blokir HTTP dengan kode 403/429 yang bersih & tidak membocorkan info server
 */
function mtsn1_sec_deny_request( $status_code = 403, $message = 'Akses ditolak oleh sistem keamanan.' ) {
    if ( ! headers_sent() ) {
        status_header( (int) $status_code );
        nocache_headers();
        header( 'Content-Type: text/plain; charset=UTF-8' );
    }
    echo esc_html( $message );
    exit;
}

/**
 * =============================================================================
 * 2. RUNTIME PATCH KERENTANAN PLUGIN SEKOLAHPRO (UNAUTHENTICATED CSV EXPORT/IMPORT)
 * =============================================================================
 * Plugin legacy sekolahpro mendaftarkan export_siswa & import_data_siswa pada hook
 * admin_init tanpa cek hak akses & nonce. Karena wp-admin/admin-ajax.php dan
 * admin-post.php menjalankan admin_init untuk tamu, endpoint tersebut dapat dieksploitasi.
 */
add_action( 'admin_init', 'mtsn1_sec_guard_sekolahpro_admin_init', 0 );
function mtsn1_sec_guard_sekolahpro_admin_init() {
    $is_ajax_or_guest = ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || ! is_user_logged_in() || ! current_user_can( 'manage_options' );

    if ( $is_ajax_or_guest ) {
        if ( has_action( 'admin_init', 'export_siswa' ) ) {
            remove_action( 'admin_init', 'export_siswa' );
        }
        if ( has_action( 'admin_init', 'import_data_siswa' ) ) {
            remove_action( 'admin_init', 'import_data_siswa' );
        }

        if ( isset( $_POST['export_siswa'] ) || isset( $_FILES['csv_file'] ) ) {
            mtsn1_sec_log_event( 'patch', 'Percobaan akses ilegal export/import CSV SekolahPro diblokir' );
            mtsn1_sec_deny_request( 403, 'Akses ditolak: izin administrator diperlukan.' );
        }
    }
}

/**
 * =============================================================================
 * 3. LIGHTWEIGHT WEB APPLICATION FIREWALL (WAF)
 * =============================================================================
 */
function mtsn1_sec_inspect_waf_payload( $uri, $query_string, $user_agent ) {
    $ua_lower = strtolower( (string) $user_agent );

    // 3a. Blokir User-Agent scanner/exploit tool otomatis yang dikenal berbahaya
    $bad_agents = array(
        'sqlmap', 'nikto', 'acunetix', 'nessus', 'openvas', 'wpscan', 'havij',
        'dirbuster', 'gobuster', 'ffuf', 'masscan', 'zgrab', 'nuclei', 'netsparker',
        'w3af', 'arachni', 'morfeus', 'jaascois', 'zmeu', 'jorgee', 'python-requests/2.',
        'libwww-perl', 'lwp-trivial', 'winhttp', 'clshttp', 'archiver', 'loader',
    );
    foreach ( $bad_agents as $agent ) {
        if ( '' !== $ua_lower && strpos( $ua_lower, $agent ) !== false ) {
            return array( 'category' => 'waf', 'reason' => 'Scanner/Bot Berbahaya: ' . $agent );
        }
    }

    // Dekode URL berlapis (maks 2 kali) untuk menangkap payload yang di-encode penyerang
    $decoded_uri   = rawurldecode( rawurldecode( (string) $uri ) );
    $decoded_query = rawurldecode( rawurldecode( (string) $query_string ) );
    $target        = $decoded_uri . ' ' . $decoded_query;

    // 3b. Blokir probe file sensitif & webshell umum
    $probe_patterns = array(
        '/(?:\.\.\/|\.\.\\\\){2,}/i'                                                     => 'Path Traversal (../)',
        '/\/(?:\.env|\.git\/|wp-config\.php|wp-config-hosting-sample\.php|etc\/passwd)/i' => 'Probe File Sensitif',
        '/\/(?:eval-stdin\.php|alfa\.php|wso\.php|c99\.php|r57\.php|shell\.php|b374k|adminer\.php|phpmyadmin)/i' => 'Probe Webshell / Exploit',
        '/(?:php|expect|input|data|phar|zip):\/\//i'                                     => 'PHP Stream Wrapper Injection',
    );
    foreach ( $probe_patterns as $regex => $label ) {
        if ( preg_match( $regex, $target ) ) {
            return array( 'category' => 'waf', 'reason' => $label );
        }
    }

    // 3c. Inspeksi Query String terhadap SQL Injection & Reflected XSS
    if ( '' !== trim( $decoded_query ) ) {
        $sqli_xss_patterns = array(
            '/\bunion\b.{1,30}\bselect\b/is'                                             => 'SQL Injection (UNION SELECT)',
            '/\b(?:information_schema|load_file\s*\(|into\s+outfile|into\s+dumpfile)\b/i'=> 'SQL Injection (Schema/File)',
            '/\b(?:benchmark|sleep|waitfor\s+delay|pg_sleep)\s*\(/i'                     => 'SQL Injection (Time-Based)',
            '/(?:concat|group_concat|char)\s*\(.{0,80}(?:user_pass|wp_users|0x)/i'       => 'SQL Injection (Credential Dump)',
            '/<\s*script\b|javascript\s*:|vbscript\s*:|on(?:error|load|click|mouseover)\s*=/i' => 'XSS Payload di Query String',
            '/(?:base64_decode|eval|system|passthru|shell_exec|assert)\s*\(/i'           => 'Remote Code Execution Payload',
            '/(?:GLOBALS|_REQUEST|_SERVER|_FILES|DOCUMENT_ROOT)\s*\[/i'                  => 'PHP Superglobal Manipulation',
        );
        foreach ( $sqli_xss_patterns as $regex => $label ) {
            if ( preg_match( $regex, $decoded_query ) ) {
                return array( 'category' => 'waf', 'reason' => $label );
            }
        }
    }

    return false;
}

add_action( 'init', 'mtsn1_sec_run_waf', 1 );
function mtsn1_sec_run_waf() {
    if ( defined( 'WP_CLI' ) && WP_CLI ) {
        return;
    }

    $settings = mtsn1_sec_get_settings();
    if ( empty( $settings['enable_waf'] ) ) {
        return;
    }

    // Jangan pernah menghalangi editor/admin yang sudah login saat bekerja di WP-Admin atau REST editor
    if ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
        if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
            return;
        }
    }

    $uri   = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
    $query = isset( $_SERVER['QUERY_STRING'] ) ? (string) $_SERVER['QUERY_STRING'] : '';
    $ua    = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';

    $hit = mtsn1_sec_inspect_waf_payload( $uri, $query, $ua );
    if ( is_array( $hit ) ) {
        mtsn1_sec_log_event( $hit['category'], $hit['reason'] );
        mtsn1_sec_deny_request( 403, 'Permintaan diblokir oleh MTsN 1 Blitar Security Shield.' );
    }
}

/**
 * =============================================================================
 * 4. BRUTE-FORCE LOGIN PROTECTION, HONEYPOT & ANTI-ENUMERASI LOGIN
 * =============================================================================
 */
function mtsn1_sec_get_lock_key( $ip ) {
    return 'mtsn1_sec_lock_' . md5( $ip );
}

function mtsn1_sec_get_fail_key( $ip ) {
    return 'mtsn1_sec_fail_' . md5( $ip );
}

function mtsn1_sec_get_locked_ips() {
    $locked = get_option( MTSN1_SECURITY_OPT_LOCKED, array() );
    if ( ! is_array( $locked ) ) {
        return array();
    }
    $now     = time();
    $changed = false;
    foreach ( $locked as $ip => $info ) {
        if ( empty( $info['until'] ) || (int) $info['until'] <= $now ) {
            unset( $locked[ $ip ] );
            $changed = true;
        }
    }
    if ( $changed ) {
        update_option( MTSN1_SECURITY_OPT_LOCKED, $locked, false );
    }
    return $locked;
}

function mtsn1_sec_is_ip_locked( $ip ) {
    $until = (int) get_transient( mtsn1_sec_get_lock_key( $ip ) );
    if ( $until > time() ) {
        return $until;
    }
    return 0;
}

function mtsn1_sec_lock_ip( $ip, $duration_seconds, $username = '' ) {
    $until = time() + (int) $duration_seconds;
    set_transient( mtsn1_sec_get_lock_key( $ip ), $until, (int) $duration_seconds );

    $locked = mtsn1_sec_get_locked_ips();
    $locked[ $ip ] = array(
        'until'    => $until,
        'locked_at'=> current_time( 'mysql' ),
        'username' => sanitize_user( (string) $username ),
        'minutes'  => (int) ceil( $duration_seconds / 60 ),
    );
    update_option( MTSN1_SECURITY_OPT_LOCKED, $locked, false );
}

function mtsn1_sec_unlock_ip( $ip ) {
    delete_transient( mtsn1_sec_get_lock_key( $ip ) );
    delete_transient( mtsn1_sec_get_fail_key( $ip ) );

    $locked = get_option( MTSN1_SECURITY_OPT_LOCKED, array() );
    if ( is_array( $locked ) && isset( $locked[ $ip ] ) ) {
        unset( $locked[ $ip ] );
        update_option( MTSN1_SECURITY_OPT_LOCKED, $locked, false );
    }
}

/**
 * 4a. Cek status lockout & honeypot SEBELUM autentikasi WordPress berjalan
 */
add_filter( 'authenticate', 'mtsn1_sec_check_login_protection', 20, 3 );
function mtsn1_sec_check_login_protection( $user, $username, $password ) {
    if ( '' === (string) $username && '' === (string) $password ) {
        return $user;
    }

    $settings = mtsn1_sec_get_settings();
    $ip       = mtsn1_sec_get_client_ip();

    // Cek Honeypot pada form login wp-login.php (khusus request form POST normal)
    if ( ! empty( $settings['enable_login_honeypot'] ) && isset( $_POST['wp-submit'] ) ) {
        $trap_filled = ! empty( $_POST['mtsn1_hp_website'] );
        $token_ts    = isset( $_POST['mtsn1_hp_ts'] ) ? (int) $_POST['mtsn1_hp_ts'] : 0;
        $token_sig   = isset( $_POST['mtsn1_hp_sig'] ) ? (string) wp_unslash( $_POST['mtsn1_hp_sig'] ) : '';
        $expected    = hash_hmac( 'sha256', 'login|' . $token_ts, wp_salt( 'nonce' ) );
        $elapsed     = time() - $token_ts;

        if ( $trap_filled || $token_ts <= 0 || ! hash_equals( $expected, $token_sig ) || $elapsed < 1 || $elapsed > 14400 ) {
            mtsn1_sec_log_event( 'bruteforce', 'Bot Login Honeypot terdeteksi', 'user=' . sanitize_user( (string) $username ) );
            return new WP_Error(
                'mtsn1_bot_blocked',
                '<strong>Keamanan:</strong> Permintaan login otomatis tidak diizinkan. Silakan muat ulang halaman login dan coba kembali.'
            );
        }
    }

    // Cek apakah IP sedang terkunci akibat brute-force
    if ( ! empty( $settings['enable_login_limit'] ) ) {
        $locked_until = mtsn1_sec_is_ip_locked( $ip );
        if ( $locked_until > 0 ) {
            $remaining_min = max( 1, (int) ceil( ( $locked_until - time() ) / 60 ) );
            mtsn1_sec_log_event( 'bruteforce', 'Percobaan login saat IP masih terkunci', 'user=' . sanitize_user( (string) $username ) );
            return new WP_Error(
                'mtsn1_ip_locked',
                sprintf(
                    '<strong>Akses Login Dibatasi Sementara:</strong> Terlalu banyak percobaan gagal dari jaringan Anda. Silakan coba lagi dalam <strong>%d menit</strong>.',
                    $remaining_min
                )
            );
        }
    }

    return $user;
}

/**
 * 4b. Catat setiap kegagalan login & kunci IP jika melewati ambang batas
 */
add_action( 'wp_login_failed', 'mtsn1_sec_record_login_failure' );
function mtsn1_sec_record_login_failure( $username ) {
    $settings = mtsn1_sec_get_settings();
    if ( empty( $settings['enable_login_limit'] ) ) {
        return;
    }

    $ip            = mtsn1_sec_get_client_ip();
    $max_attempts  = max( 3, (int) $settings['max_login_attempts'] );
    $window_sec    = max( 5, (int) $settings['login_window_minutes'] ) * MINUTE_IN_SECONDS;
    $lockout_sec   = max( 5, (int) $settings['lockout_minutes'] ) * MINUTE_IN_SECONDS;

    $fail_key = mtsn1_sec_get_fail_key( $ip );
    $fails    = (int) get_transient( $fail_key ) + 1;
    set_transient( $fail_key, $fails, $window_sec );

    if ( $fails >= $max_attempts ) {
        // Eskalasi waktu kunci untuk penyerang berulang (maks 2 jam)
        $repeat_key = 'mtsn1_sec_rep_' . md5( $ip );
        $repeats    = (int) get_transient( $repeat_key ) + 1;
        set_transient( $repeat_key, $repeats, DAY_IN_SECONDS );

        $effective_lock = ( $repeats >= 2 ) ? min( 2 * HOUR_IN_SECONDS, $lockout_sec * 2 ) : $lockout_sec;
        mtsn1_sec_lock_ip( $ip, $effective_lock, $username );
        delete_transient( $fail_key );

        mtsn1_sec_log_event(
            'bruteforce',
            sprintf( 'IP dikunci %d menit setelah %d kali gagal login', (int) ceil( $effective_lock / 60 ), $fails ),
            'user=' . sanitize_user( (string) $username )
        );
    } else {
        mtsn1_sec_log_event(
            'bruteforce',
            sprintf( 'Login gagal (%d/%d)', $fails, $max_attempts ),
            'user=' . sanitize_user( (string) $username )
        );
    }
}

/**
 * 4c. Bersihkan catatan gagal login jika login berhasil
 */
add_action( 'wp_login', 'mtsn1_sec_clear_login_failures_on_success', 10, 2 );
function mtsn1_sec_clear_login_failures_on_success( $user_login, $user ) {
    $ip = mtsn1_sec_get_client_ip();
    delete_transient( mtsn1_sec_get_fail_key( $ip ) );
}

/**
 * 4d. Sisipkan field Honeypot & token waktu tersembunyi di wp-login.php
 */
add_action( 'login_form', 'mtsn1_sec_render_login_honeypot' );
function mtsn1_sec_render_login_honeypot() {
    $settings = mtsn1_sec_get_settings();
    if ( empty( $settings['enable_login_honeypot'] ) ) {
        return;
    }
    $ts  = time();
    $sig = hash_hmac( 'sha256', 'login|' . $ts, wp_salt( 'nonce' ) );
    ?>
    <div style="position:absolute;left:-9999px;top:-9999px;width:1px;height:1px;overflow:hidden;" aria-hidden="true">
        <label for="mtsn1_hp_website">Website</label>
        <input type="text" name="mtsn1_hp_website" id="mtsn1_hp_website" value="" tabindex="-1" autocomplete="off">
    </div>
    <input type="hidden" name="mtsn1_hp_ts" value="<?php echo esc_attr( $ts ); ?>">
    <input type="hidden" name="mtsn1_hp_sig" value="<?php echo esc_attr( $sig ); ?>">
    <?php
}

/**
 * 4e. Pesan error login generik agar penyerang tidak bisa menebak apakah username ada
 */
add_filter( 'login_errors', 'mtsn1_sec_generic_login_error' );
function mtsn1_sec_generic_login_error( $error ) {
    // Tetap tampilkan pesan lockout / bot block agar user tahu sisa waktu tunggu
    if ( strpos( (string) $error, 'Dibatasi Sementara' ) !== false || strpos( (string) $error, 'login otomatis' ) !== false ) {
        return $error;
    }
    return '<strong>Login Gagal:</strong> Username atau kata sandi yang Anda masukkan tidak sesuai.';
}

/**
 * 4f. Rate-limit percobaan Reset Password (Lost Password) agar tidak jadi spam email
 */
add_action( 'lostpassword_post', 'mtsn1_sec_rate_limit_lostpassword', 10, 1 );
function mtsn1_sec_rate_limit_lostpassword( $errors ) {
    $ip  = mtsn1_sec_get_client_ip();
    $key = 'mtsn1_sec_lostpw_' . md5( $ip );
    $cnt = (int) get_transient( $key );
    if ( $cnt >= 3 ) {
        mtsn1_sec_log_event( 'spam', 'Rate limit reset password tercapai' );
        $errors->add( 'mtsn1_lostpw_limit', '<strong>Keamanan:</strong> Terlalu banyak permintaan reset sandi. Coba lagi dalam 15 menit.' );
        return;
    }
    set_transient( $key, $cnt + 1, 15 * MINUTE_IN_SECONDS );
}

/**
 * =============================================================================
 * 5. MULTI-LAYER ANTI-SPAM (KOMENTAR, TRACKBACK, PINGBACK, REST COMMENTS)
 * =============================================================================
 */

/**
 * 5a. Opsi tutup total komentar publik & pingback (aman untuk portal sekolah/madrasah)
 */
add_filter( 'comments_open', 'mtsn1_sec_filter_comments_open', 20, 2 );
add_filter( 'pings_open', '__return_false', 20, 2 );
function mtsn1_sec_filter_comments_open( $open, $post_id ) {
    $settings = mtsn1_sec_get_settings();
    if ( ! empty( $settings['close_public_comments'] ) ) {
        return false;
    }
    return $open;
}

/**
 * 5b. Suntikkan Honeypot & Token Waktu jika suatu saat komentar diaktifkan kembali
 */
add_action( 'comment_form_after_fields', 'mtsn1_sec_render_comment_honeypot' );
add_action( 'comment_form_logged_in_after', 'mtsn1_sec_render_comment_honeypot' );
function mtsn1_sec_render_comment_honeypot() {
    $settings = mtsn1_sec_get_settings();
    if ( empty( $settings['enable_antispam'] ) ) {
        return;
    }
    $ts  = time();
    $sig = hash_hmac( 'sha256', 'comment|' . $ts, wp_salt( 'nonce' ) );
    ?>
    <p style="position:absolute;left:-9999px;top:-9999px;width:1px;height:1px;overflow:hidden;" aria-hidden="true">
        <label for="mtsn1_c_url_hp">Jangan isi kolom ini</label>
        <input type="text" name="mtsn1_c_url_hp" id="mtsn1_c_url_hp" value="" tabindex="-1" autocomplete="off">
    </p>
    <input type="hidden" name="mtsn1_c_ts" value="<?php echo esc_attr( $ts ); ?>">
    <input type="hidden" name="mtsn1_c_sig" value="<?php echo esc_attr( $sig ); ?>">
    <?php
}

/**
 * 5c. Mesin Evaluasi Konten Spam (dapat dipanggil ulang / diuji secara terpisah)
 */
function mtsn1_sec_check_spam_content( $text, $author_url = '' ) {
    $content = (string) $text;
    $lower   = strtolower( $content );

    // 1. Tolak HTML berbahaya (<script>, <iframe>, <object>, <embed>, <a href)
    if ( preg_match( '/<\s*(?:script|iframe|object|embed|form|meta|link|a\s+href)\b/i', $content ) ) {
        return 'Mengandung tag HTML/tautan berbahaya';
    }

    // 2. Tolak jumlah tautan/URL berlebihan (> 2 link)
    $url_count = preg_match_all( '/(?:https?:\/\/|www\.)[^\s<>"]+/i', $content, $m );
    if ( $url_count > 2 ) {
        return 'Terlalu banyak tautan URL (' . $url_count . ')';
    }

    // 3. Filter kata kunci spam judi online, porno, pharma, & spam SEO
    $spam_keywords = array(
        'slot gacor', 'situs slot', 'judi online', 'judol', 'maxwin', 'slot88', 'sbobet',
        'togel online', 'bandar togel', 'pragmatic play', 'zeus slot', 'scatter hitam',
        'deposit pulsa', 'rtp live', 'bocoran slot', 'live casino', 'poker online',
        'agen bola', 'taruhan bola', 'sabung ayam', 'daftar slot', 'link alternatif',
        'viagra', 'cialis', 'levitra', 'buy followers', 'crypto giveaway', 'porn', 'xxx video',
        'pinjol ilegal', 'jasa backlink', 'pbn backlink',
    );
    foreach ( $spam_keywords as $kw ) {
        if ( strpos( $lower, $kw ) !== false ) {
            return 'Terdeteksi kata kunci spam: ' . $kw;
        }
    }

    // 4. Tolak komentar kosong / karakter berulang ekstrem (flood)
    $trimmed = trim( wp_strip_all_tags( $content ) );
    if ( strlen( $trimmed ) < 2 || strlen( $content ) > 4000 ) {
        return 'Panjang konten tidak wajar';
    }

    // 5. Cek URL penulis yang mencurigakan (domain spam judol/redirect)
    if ( '' !== trim( (string) $author_url ) ) {
        $url_lower = strtolower( (string) $author_url );
        if ( preg_match( '/(?:slot|gacor|togel|casino|judi|poker|sbobet|maxwin|bet88|viagra|porn)/i', $url_lower ) ) {
            return 'URL penulis mengandung indikasi spam';
        }
    }

    return false;
}

/**
 * 5d. Validasi ketat setiap kiriman komentar sebelum masuk database
 */
add_filter( 'preprocess_comment', 'mtsn1_sec_filter_incoming_comment', 1 );
function mtsn1_sec_filter_incoming_comment( $commentdata ) {
    // Admin / Editor yang sudah login diizinkan membalas komentar dari dashboard
    if ( is_user_logged_in() && current_user_can( 'moderate_comments' ) ) {
        return $commentdata;
    }

    $settings = mtsn1_sec_get_settings();

    // 1. Blokir Trackback & Pingback secara total (sumber spam terbesar WordPress)
    $ctype = isset( $commentdata['comment_type'] ) ? (string) $commentdata['comment_type'] : '';
    if ( in_array( $ctype, array( 'pingback', 'trackback' ), true ) ) {
        mtsn1_sec_log_event( 'spam', 'Pingback/Trackback spam diblokir' );
        mtsn1_sec_deny_request( 403, 'Pingback dan Trackback dinonaktifkan.' );
    }

    // 2. Jika mode "Tutup Komentar Publik" aktif, tolak semua komentar tamu
    if ( ! empty( $settings['close_public_comments'] ) ) {
        mtsn1_sec_log_event( 'spam', 'Percobaan kirim komentar publik diblokir (komentar ditutup)' );
        mtsn1_sec_deny_request( 403, 'Kolom komentar publik sedang dinonaktifkan.' );
    }

    if ( empty( $settings['enable_antispam'] ) ) {
        return $commentdata;
    }

    // 3. Tolak bot tanpa User-Agent atau Referer asing (Direct POST ke wp-comments-post.php)
    $ua      = isset( $_SERVER['HTTP_USER_AGENT'] ) ? trim( (string) $_SERVER['HTTP_USER_AGENT'] ) : '';
    $referer = isset( $_SERVER['HTTP_REFERER'] ) ? (string) $_SERVER['HTTP_REFERER'] : '';
    $site_host = wp_parse_url( home_url(), PHP_URL_HOST );
    $ref_host  = wp_parse_url( $referer, PHP_URL_HOST );

    if ( '' === $ua || ( ! empty( $site_host ) && strtolower( (string) $ref_host ) !== strtolower( (string) $site_host ) ) ) {
        mtsn1_sec_log_event( 'spam', 'Direct POST bot komentar (Referer/UA tidak valid)' );
        mtsn1_sec_deny_request( 403, 'Permintaan komentar tidak valid.' );
    }

    // 4. Cek Honeypot & Timing Token (minimal 2 detik sejak form dimuat)
    $hp_filled = ! empty( $_POST['mtsn1_c_url_hp'] );
    $c_ts      = isset( $_POST['mtsn1_c_ts'] ) ? (int) $_POST['mtsn1_c_ts'] : 0;
    $c_sig     = isset( $_POST['mtsn1_c_sig'] ) ? (string) wp_unslash( $_POST['mtsn1_c_sig'] ) : '';
    $expected  = hash_hmac( 'sha256', 'comment|' . $c_ts, wp_salt( 'nonce' ) );
    $elapsed   = time() - $c_ts;

    if ( $hp_filled || $c_ts <= 0 || ! hash_equals( $expected, $c_sig ) || $elapsed < 2 || $elapsed > 7200 ) {
        mtsn1_sec_log_event( 'spam', 'Bot spam komentar tertangkap Honeypot/Timing' );
        mtsn1_sec_deny_request( 403, 'Komentar ditolak oleh filter anti-spam otomatis.' );
    }

    // 5. Rate Limit per IP (maksimal 3 komentar per 10 menit)
    $ip       = mtsn1_sec_get_client_ip();
    $rate_key = 'mtsn1_sec_cmt_' . md5( $ip );
    $cnt      = (int) get_transient( $rate_key );
    if ( $cnt >= 3 ) {
        mtsn1_sec_log_event( 'spam', 'Flood komentar dari IP yang sama diblokir' );
        mtsn1_sec_deny_request( 429, 'Anda mengirim komentar terlalu cepat. Silakan tunggu beberapa menit.' );
    }

    // 6. Analisis isi komentar & URL penulis
    $spam_reason = mtsn1_sec_check_spam_content(
        isset( $commentdata['comment_content'] ) ? $commentdata['comment_content'] : '',
        isset( $commentdata['comment_author_url'] ) ? $commentdata['comment_author_url'] : ''
    );
    if ( false !== $spam_reason ) {
        mtsn1_sec_log_event( 'spam', 'Konten komentar spam diblokir: ' . $spam_reason );
        mtsn1_sec_deny_request( 403, 'Komentar Anda ditolak karena terdeteksi sebagai spam.' );
    }

    set_transient( $rate_key, $cnt + 1, 10 * MINUTE_IN_SECONDS );
    return $commentdata;
}

/**
 * 5e. Blokir pengiriman komentar spam lewat REST API (/wp-json/wp/v2/comments) oleh tamu
 */
add_filter( 'rest_pre_dispatch', 'mtsn1_sec_protect_rest_endpoints', 10, 3 );
function mtsn1_sec_protect_rest_endpoints( $result, $server, $request ) {
    if ( is_user_logged_in() ) {
        return $result;
    }

    $settings = mtsn1_sec_get_settings();
    $route    = (string) $request->get_route();
    $method   = strtoupper( (string) $request->get_method() );

    // Blokir enumerasi daftar user via REST API (/wp/v2/users)
    if ( ! empty( $settings['block_user_enumeration'] ) && preg_match( '#^/wp/v2/users(?:/|$)#i', $route ) ) {
        mtsn1_sec_log_event( 'enumeration', 'Akses tamu ke REST API /wp/v2/users diblokir' );
        return new WP_Error( 'rest_forbidden', 'Akses informasi pengguna dibatasi.', array( 'status' => 403 ) );
    }

    // Blokir spam komentar lewat REST API oleh tamu
    if ( ( ! empty( $settings['close_public_comments'] ) || ! empty( $settings['enable_antispam'] ) )
        && 'POST' === $method
        && preg_match( '#^/wp/v2/comments(?:/|$)#i', $route ) ) {
        mtsn1_sec_log_event( 'spam', 'Spam komentar tamu melalui REST API diblokir' );
        return new WP_Error( 'rest_comment_forbidden', 'Pengiriman komentar melalui REST API tidak diizinkan.', array( 'status' => 403 ) );
    }

    return $result;
}

/**
 * =============================================================================
 * 6. XML-RPC SHUTDOWN, ANTI-ENUMERASI USER, VERSION HIDING & SECURITY HEADERS
 * =============================================================================
 */

// 6a. Matikan XML-RPC sepenuhnya (cegah brute-force amplifikasi system.multicall & DDoS pingback)
add_filter( 'xmlrpc_enabled', function( $enabled ) {
    $settings = mtsn1_sec_get_settings();
    return ! empty( $settings['disable_xmlrpc'] ) ? false : $enabled;
}, 99 );

add_filter( 'xmlrpc_methods', function( $methods ) {
    $settings = mtsn1_sec_get_settings();
    return ! empty( $settings['disable_xmlrpc'] ) ? array() : $methods;
}, 99 );

add_filter( 'wp_headers', function( $headers ) {
    $settings = mtsn1_sec_get_settings();
    if ( ! empty( $settings['disable_xmlrpc'] ) && isset( $headers['X-Pingback'] ) ) {
        unset( $headers['X-Pingback'] );
    }
    return $headers;
}, 99 );

// 6b. Blokir scan username melalui ?author=1 / ?author=2
add_action( 'template_redirect', 'mtsn1_sec_block_author_scan', 1 );
function mtsn1_sec_block_author_scan() {
    if ( is_admin() || is_user_logged_in() ) {
        return;
    }
    $settings = mtsn1_sec_get_settings();
    if ( empty( $settings['block_user_enumeration'] ) ) {
        return;
    }
    if ( isset( $_GET['author'] ) && is_numeric( $_GET['author'] ) ) {
        mtsn1_sec_log_event( 'enumeration', 'Scan username ?author=' . absint( $_GET['author'] ) . ' diblokir' );
        wp_safe_redirect( home_url( '/' ), 301 );
        exit;
    }
}

// 6c. Hapus sitemap daftar user (/wp-sitemap-users-1.xml) agar login slug tidak bocor ke publik
add_filter( 'wp_sitemaps_add_provider', function( $provider, $name ) {
    $settings = mtsn1_sec_get_settings();
    if ( ! empty( $settings['block_user_enumeration'] ) && 'users' === $name ) {
        return false;
    }
    return $provider;
}, 10, 2 );

// 6d. Sembunyikan versi WordPress dari generator HTML, RSS feed, & parameter ?ver= inti WP
add_filter( 'the_generator', '__return_empty_string' );
add_filter( 'style_loader_src', 'mtsn1_sec_mask_wp_core_version', 99 );
add_filter( 'script_loader_src', 'mtsn1_sec_mask_wp_core_version', 99 );
function mtsn1_sec_mask_wp_core_version( $src ) {
    if ( is_admin() || ! is_string( $src ) ) {
        return $src;
    }
    global $wp_version;
    if ( ! empty( $wp_version ) && strpos( $src, 'ver=' . $wp_version ) !== false ) {
        $src = remove_query_arg( 'ver', $src );
    }
    return $src;
}

// 6e. Kirim HTTP Security Headers (melengkapi .htaccess termasuk di server Nginx/LiteSpeed)
add_action( 'send_headers', 'mtsn1_sec_send_http_security_headers', 1 );
function mtsn1_sec_send_http_security_headers() {
    if ( headers_sent() ) {
        return;
    }
    $settings = mtsn1_sec_get_settings();
    if ( empty( $settings['enable_security_headers'] ) ) {
        return;
    }

    if ( function_exists( 'header_remove' ) ) {
        @header_remove( 'X-Powered-By' );
        @header_remove( 'X-Pingback' );
    }

    header( 'X-Content-Type-Options: nosniff' );
    header( 'X-Frame-Options: SAMEORIGIN' );
    header( 'Referrer-Policy: strict-origin-when-cross-origin' );
    header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()' );
    header( 'X-Permitted-Cross-Domain-Policies: none' );

    // Kirim HSTS hanya ketika website diakses melalui HTTPS (tidak mengganggu localhost HTTP)
    if ( is_ssl() ) {
        header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains' );
    }
}

/**
 * =============================================================================
 * 7. UPLOAD SECURITY SHIELD (CEGAH UPLOAD WEBSHELL / EKSTENSI GANDA)
 * =============================================================================
 */
function mtsn1_sec_validate_upload_filename( $filename ) {
    $name = strtolower( basename( (string) $filename ) );

    // Tolak file konfigurasi server atau hidden dotfiles
    if ( '' === $name || '.' === $name[0] || in_array( $name, array( '.htaccess', '.htpasswd', '.user.ini', 'web.config', 'php.ini' ), true ) ) {
        return 'Nama berkas sistem/tersembunyi tidak diizinkan.';
    }

    // Tolak ekstensi eksekusi berbahaya baik di akhir maupun sebagai ekstensi ganda (cth: foto.php.jpg)
    if ( preg_match( '/\.(?:php[0-9]?|phtml|phar|phps|pht|shtml|cgi|pl|py|rb|sh|bash|exe|dll|bat|cmd|com|scr|msi|vbs|jsp|jspx|asp|aspx|asa|cer)(?:\.|$)/i', $name ) ) {
        return 'Ekstensi berkas skrip/eksekusi tidak diizinkan demi keamanan server.';
    }

    return true;
}

add_filter( 'wp_handle_upload_prefilter', 'mtsn1_sec_filter_file_upload', 10, 1 );
function mtsn1_sec_filter_file_upload( $file ) {
    $settings = mtsn1_sec_get_settings();
    if ( empty( $settings['enable_upload_shield'] ) || ! is_array( $file ) ) {
        return $file;
    }

    $name = isset( $file['name'] ) ? (string) $file['name'] : '';
    $check = mtsn1_sec_validate_upload_filename( $name );
    if ( true !== $check ) {
        mtsn1_sec_log_event( 'upload', 'Upload berkas berbahaya ditolak: ' . sanitize_file_name( $name ) );
        $file['error'] = 'Keamanan Upload: ' . $check;
        return $file;
    }

    // Non-administrator dilarang mengunggah SVG / HTML (vektor Stored XSS)
    if ( ! current_user_can( 'manage_options' ) && preg_match( '/\.(?:svg|svgz|html?|xhtml|mhtml|js|mjs)$/i', $name ) ) {
        mtsn1_sec_log_event( 'upload', 'Upload SVG/HTML/JS oleh non-admin ditolak: ' . sanitize_file_name( $name ) );
        $file['error'] = 'Keamanan Upload: Format SVG/HTML/JS tidak diizinkan untuk peran akun ini.';
        return $file;
    }

    // Pastikan isi berkas gambar tidak mengandung tag PHP tersembunyi di awal header
    if ( ! empty( $file['tmp_name'] ) && is_readable( $file['tmp_name'] ) ) {
        $head = @file_get_contents( $file['tmp_name'], false, null, 0, 512 );
        if ( is_string( $head ) && preg_match( '/<\?(?:php|=)/i', $head ) ) {
            mtsn1_sec_log_event( 'upload', 'Upload berkas berisi kode PHP ditolak: ' . sanitize_file_name( $name ) );
            $file['error'] = 'Keamanan Upload: Berkas mengandung potongan skrip PHP yang tidak diizinkan.';
            return $file;
        }
    }

    return $file;
}

/**
 * =============================================================================
 * 8. PANEL MONITOR & KONTROL KEAMANAN DI WP-ADMIN (KHUSUS ADMINISTRATOR)
 * =============================================================================
 */
add_action( 'admin_menu', 'mtsn1_sec_register_admin_page', 90 );
function mtsn1_sec_register_admin_page() {
    add_menu_page(
        'Keamanan & Anti-Spam MTsN 1 Blitar',
        'Keamanan Web',
        'manage_options',
        'mtsn1-security',
        'mtsn1_sec_render_admin_page',
        'dashicons-shield-alt',
        81
    );
}

/**
 * Handler aksi form di halaman Keamanan & Anti-Spam
 */
add_action( 'admin_init', 'mtsn1_sec_handle_admin_actions' );
function mtsn1_sec_handle_admin_actions() {
    if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
        return;
    }

    // 1. Simpan Pengaturan Keamanan
    if ( isset( $_POST['mtsn1_sec_save_settings'] ) ) {
        if ( ! isset( $_POST['mtsn1_sec_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mtsn1_sec_nonce'] ) ), 'mtsn1_sec_admin_action' ) ) {
            wp_die( 'Token keamanan tidak valid.' );
        }

        $new_settings = array(
            'enable_waf'             => ! empty( $_POST['enable_waf'] ) ? 1 : 0,
            'enable_login_limit'     => ! empty( $_POST['enable_login_limit'] ) ? 1 : 0,
            'max_login_attempts'     => max( 3, min( 20, absint( $_POST['max_login_attempts'] ?? 5 ) ) ),
            'login_window_minutes'   => max( 5, min( 120, absint( $_POST['login_window_minutes'] ?? 15 ) ) ),
            'lockout_minutes'        => max( 5, min( 1440, absint( $_POST['lockout_minutes'] ?? 30 ) ) ),
            'enable_login_honeypot'  => ! empty( $_POST['enable_login_honeypot'] ) ? 1 : 0,
            'enable_antispam'        => ! empty( $_POST['enable_antispam'] ) ? 1 : 0,
            'close_public_comments'  => ! empty( $_POST['close_public_comments'] ) ? 1 : 0,
            'disable_xmlrpc'         => ! empty( $_POST['disable_xmlrpc'] ) ? 1 : 0,
            'block_user_enumeration' => ! empty( $_POST['block_user_enumeration'] ) ? 1 : 0,
            'enable_upload_shield'   => ! empty( $_POST['enable_upload_shield'] ) ? 1 : 0,
            'enable_security_headers'=> ! empty( $_POST['enable_security_headers'] ) ? 1 : 0,
        );
        update_option( MTSN1_SECURITY_OPT_SETTINGS, $new_settings, false );

        wp_safe_redirect( add_query_arg( array( 'page' => 'mtsn1-security', 'sec_msg' => 'saved' ), admin_url( 'admin.php' ) ) );
        exit;
    }

    // 2. Buka Blokir 1 IP
    if ( isset( $_POST['mtsn1_sec_unlock_ip'] ) && ! empty( $_POST['target_ip'] ) ) {
        if ( ! isset( $_POST['mtsn1_sec_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mtsn1_sec_nonce'] ) ), 'mtsn1_sec_admin_action' ) ) {
            wp_die( 'Token keamanan tidak valid.' );
        }
        $target_ip = trim( sanitize_text_field( wp_unslash( $_POST['target_ip'] ) ) );
        if ( filter_var( $target_ip, FILTER_VALIDATE_IP ) ) {
            mtsn1_sec_unlock_ip( $target_ip );
        }
        wp_safe_redirect( add_query_arg( array( 'page' => 'mtsn1-security', 'sec_msg' => 'unlocked' ), admin_url( 'admin.php' ) ) );
        exit;
    }

    // 3. Bersihkan Log Keamanan
    if ( isset( $_POST['mtsn1_sec_clear_logs'] ) ) {
        if ( ! isset( $_POST['mtsn1_sec_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mtsn1_sec_nonce'] ) ), 'mtsn1_sec_admin_action' ) ) {
            wp_die( 'Token keamanan tidak valid.' );
        }
        update_option( MTSN1_SECURITY_OPT_LOG, array(), false );
        wp_safe_redirect( add_query_arg( array( 'page' => 'mtsn1-security', 'sec_msg' => 'cleared' ), admin_url( 'admin.php' ) ) );
        exit;
    }
}

/**
 * Hitung Audit Kesehatan Keamanan Real-Time untuk ditampilkan di Admin
 */
function mtsn1_sec_run_health_audit() {
    $settings = mtsn1_sec_reset_settings_cache();
    $upload_dir = wp_upload_dir();
    $uploads_ht = ! empty( $upload_dir['basedir'] ) ? trailingslashit( $upload_dir['basedir'] ) . '.htaccess' : '';

    // Cek keberadaan skrip debug/temp di root ABSPATH
    $debug_candidates = array(
        'fix_krenotek.php', 'run_sync_test.php', 'check_catur.php', 'check_ig_posts.php',
        'check_step_img.php', 'download_all_flyers.php', 'extract_ig_json.php', 'inspect_batch1.php',
        'optimize_flyers.php', 'verify_all_38_posts.php', 'analyze_ig_items.php', 'build_auto_sync_clean.php',
        'subagent_ig_data.json', 'wp-config-hosting-sample.php', 'readme.html',
    );
    $found_debug = array();
    foreach ( $debug_candidates as $f ) {
        if ( file_exists( ABSPATH . $f ) ) {
            $found_debug[] = $f;
        }
    }

    $checks = array(
        array(
            'label'  => 'Firewall WAF & Anti-Scanner',
            'ok'     => ! empty( $settings['enable_waf'] ),
            'detail' => ! empty( $settings['enable_waf'] ) ? 'Aktif memblokir SQLi, XSS, LFI, & bot scanner' : 'Nonaktif — disarankan segera diaktifkan',
        ),
        array(
            'label'  => 'Proteksi Brute-Force & Honeypot Login',
            'ok'     => ! empty( $settings['enable_login_limit'] ) && ! empty( $settings['enable_login_honeypot'] ),
            'detail' => sprintf( 'Maks %d gagal / %d menit → kunci %d menit', (int) $settings['max_login_attempts'], (int) $settings['login_window_minutes'], (int) $settings['lockout_minutes'] ),
        ),
        array(
            'label'  => 'Perisai Anti-Spam Komentar & Trackback',
            'ok'     => ! empty( $settings['enable_antispam'] ) || ! empty( $settings['close_public_comments'] ),
            'detail' => ! empty( $settings['close_public_comments'] ) ? 'Komentar publik ditutup total & pingback dimatikan' : 'Filter konten judol/link + honeypot + rate limit aktif',
        ),
        array(
            'label'  => 'XML-RPC Dinonaktifkan Total',
            'ok'     => ! empty( $settings['disable_xmlrpc'] ),
            'detail' => ! empty( $settings['disable_xmlrpc'] ) ? 'Celah brute-force XML-RPC & pingback DDoS tertutup' : 'XML-RPC masih terbuka',
        ),
        array(
            'label'  => 'Anti-Enumerasi Username (?author & REST)',
            'ok'     => ! empty( $settings['block_user_enumeration'] ),
            'detail' => ! empty( $settings['block_user_enumeration'] ) ? 'Endpoint /wp/v2/users, ?author=N, & user sitemap disembunyikan' : 'Username admin dapat dipindai dari luar',
        ),
        array(
            'label'  => 'Editor File WP-Admin Dimatikan (DISALLOW_FILE_EDIT)',
            'ok'     => defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT,
            'detail' => ( defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT ) ? 'Aktif di wp-config.php (cegah injeksi kode lewat dashboard)' : 'Belum aktif di wp-config.php',
        ),
        array(
            'label'  => 'Blokir Eksekusi PHP di Folder Uploads',
            'ok'     => '' !== $uploads_ht && file_exists( $uploads_ht ),
            'detail' => ( '' !== $uploads_ht && file_exists( $uploads_ht ) ) ? 'File wp-content/uploads/.htaccess terpasang' : 'File wp-content/uploads/.htaccess belum ditemukan',
        ),
        array(
            'label'  => 'Mode Debug Produksi (WP_DEBUG)',
            'ok'     => ! defined( 'WP_DEBUG' ) || ! WP_DEBUG,
            'detail' => ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) ? 'WP_DEBUG mati — pesan error server tidak bocor ke publik' : 'WP_DEBUG masih aktif — matikan di hosting live',
        ),
        array(
            'label'  => 'Pendaftaran Akun Publik Terkunci',
            'ok'     => ! get_option( 'users_can_register' ),
            'detail' => ! get_option( 'users_can_register' ) ? 'Tamu tidak bisa mendaftar akun spam secara bebas' : 'Pendaftaran publik terbuka di Pengaturan -> Umum',
        ),
        array(
            'label'  => 'Kebersihan File Uji/Sample di Root Folder',
            'ok'     => empty( $found_debug ),
            'detail' => empty( $found_debug )
                ? 'Tidak ada file uji/debug tersisa di root folder'
                : sprintf( 'Ditemukan %d file dev/sample di root (sudah diblokir via .htaccess; disarankan hapus di hosting live): %s', count( $found_debug ), implode( ', ', array_slice( $found_debug, 0, 5 ) ) . ( count( $found_debug ) > 5 ? ', ...' : '' ) ),
        ),
    );

    $passed = 0;
    foreach ( $checks as $c ) {
        if ( ! empty( $c['ok'] ) ) {
            $passed++;
        }
    }
    $score = (int) round( ( $passed / max( 1, count( $checks ) ) ) * 100 );

    return array(
        'score'       => $score,
        'passed'      => $passed,
        'total'       => count( $checks ),
        'checks'      => $checks,
        'found_debug' => $found_debug,
    );
}

/**
 * Render Halaman Panel Keamanan & Anti-Spam di WP-Admin
 */
function mtsn1_sec_render_admin_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Akses ditolak.' );
    }

    $settings   = mtsn1_sec_reset_settings_cache();
    $stats      = (array) get_option( MTSN1_SECURITY_OPT_STATS, array() );
    $logs       = (array) get_option( MTSN1_SECURITY_OPT_LOG, array() );
    $locked_ips = mtsn1_sec_get_locked_ips();
    $audit      = mtsn1_sec_run_health_audit();
    $sec_msg    = isset( $_GET['sec_msg'] ) ? sanitize_key( wp_unslash( $_GET['sec_msg'] ) ) : '';

    $cat_badges = array(
        'waf'         => array( 'WAF / Exploit', '#fee2e2', '#991b1b' ),
        'bruteforce'  => array( 'Brute-Force', '#ffedd5', '#9a3412' ),
        'spam'        => array( 'Anti-Spam', '#fef3c7', '#92400e' ),
        'enumeration' => array( 'Scan User', '#e0e7ff', '#3730a3' ),
        'upload'      => array( 'Upload Shield', '#fce7f3', '#9d174d' ),
        'patch'       => array( 'Plugin Guard', '#dcfce7', '#166534' ),
    );
    ?>
    <div class="wrap" style="max-width: 1180px;">
        <div style="background: linear-gradient(135deg, #064e3b 0%, #0f172a 100%); color: #fff; border-radius: 16px; padding: 24px 28px; margin: 16px 0 22px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; box-shadow: 0 10px 25px -10px rgba(6, 78, 59, 0.45);">
            <div>
                <div style="display:inline-flex;align-items:center;gap:6px;background:rgba(16,185,129,0.2);border:1px solid rgba(52,211,153,0.4);color:#a7f3d0;padding:4px 12px;border-radius:999px;font-size:11px;font-weight:700;letter-spacing:0.04em;text-transform:uppercase;margin-bottom:8px;">
                    🛡️ MTsN 1 Blitar Security Shield v<?php echo esc_html( MTSN1_SECURITY_VERSION ); ?>
                </div>
                <h1 style="margin:0;color:#fff;font-size:24px;font-weight:800;line-height:1.25;">Pusat Keamanan &amp; Anti-Spam Website</h1>
                <p style="margin:6px 0 0;color:#cbd5e1;font-size:13px;">
                    Perlindungan aktif berlapis untuk mencegah spam komentar, serangan brute-force login, injeksi SQL/XSS, &amp; kebocoran data.
                </p>
            </div>
            <div style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.18); border-radius: 14px; padding: 14px 22px; text-align: center; min-width: 150px;">
                <div style="font-size: 32px; font-weight: 900; line-height: 1; color: <?php echo $audit['score'] >= 90 ? '#6ee7b7' : '#fcd34d'; ?>;">
                    <?php echo esc_html( $audit['score'] ); ?>%
                </div>
                <div style="font-size: 11px; color: #e2e8f0; margin-top: 4px; font-weight: 600;">
                    Skor Proteksi (<?php echo esc_html( $audit['passed'] . '/' . $audit['total'] ); ?>)
                </div>
            </div>
        </div>

        <?php if ( 'saved' === $sec_msg ) : ?>
            <div class="notice notice-success is-dismissible"><p><strong>Berhasil:</strong> Pengaturan keamanan &amp; anti-spam telah diperbarui.</p></div>
        <?php elseif ( 'unlocked' === $sec_msg ) : ?>
            <div class="notice notice-success is-dismissible"><p><strong>Berhasil:</strong> Alamat IP telah dibuka dari daftar kunci sementara.</p></div>
        <?php elseif ( 'cleared' === $sec_msg ) : ?>
            <div class="notice notice-info is-dismissible"><p>Log kejadian keamanan telah dibersihkan.</p></div>
        <?php endif; ?>

        <!-- Kartu Ringkasan Statistik -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:22px;">
            <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:18px;box-shadow:0 1px 3px rgba(15,23,42,0.04);">
                <div style="font-size:12px;font-weight:700;color:#64748b;text-transform:uppercase;">Total Diblokir</div>
                <div style="font-size:28px;font-weight:900;color:#0f172a;margin-top:4px;"><?php echo esc_html( number_format_i18n( (int) ( $stats['total'] ?? 0 ) ) ); ?></div>
                <div style="font-size:11px;color:#059669;margin-top:4px;">Ancaman &amp; spam tertahan</div>
            </div>
            <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:18px;box-shadow:0 1px 3px rgba(15,23,42,0.04);">
                <div style="font-size:12px;font-weight:700;color:#64748b;text-transform:uppercase;">Serangan WAF / Exploit</div>
                <div style="font-size:28px;font-weight:900;color:#dc2626;margin-top:4px;"><?php echo esc_html( number_format_i18n( (int) ( $stats['waf'] ?? 0 ) + (int) ( $stats['patch'] ?? 0 ) ) ); ?></div>
                <div style="font-size:11px;color:#64748b;margin-top:4px;">SQLi, XSS, LFI, scanner</div>
            </div>
            <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:18px;box-shadow:0 1px 3px rgba(15,23,42,0.04);">
                <div style="font-size:12px;font-weight:700;color:#64748b;text-transform:uppercase;">Spam Diblokir</div>
                <div style="font-size:28px;font-weight:900;color:#d97706;margin-top:4px;"><?php echo esc_html( number_format_i18n( (int) ( $stats['spam'] ?? 0 ) ) ); ?></div>
                <div style="font-size:11px;color:#64748b;margin-top:4px;">Bot komentar, judol, pingback</div>
            </div>
            <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:18px;box-shadow:0 1px 3px rgba(15,23,42,0.04);">
                <div style="font-size:12px;font-weight:700;color:#64748b;text-transform:uppercase;">Brute-Force &amp; IP Terkunci</div>
                <div style="font-size:28px;font-weight:900;color:#2563eb;margin-top:4px;"><?php echo esc_html( number_format_i18n( (int) ( $stats['bruteforce'] ?? 0 ) ) ); ?> <span style="font-size:14px;color:#64748b;font-weight:700;">(<?php echo esc_html( count( $locked_ips ) ); ?> aktif)</span></div>
                <div style="font-size:11px;color:#64748b;margin-top:4px;">IP Anda saat ini: <code><?php echo esc_html( mtsn1_sec_get_client_ip() ); ?></code></div>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(360px,1fr));gap:20px;margin-bottom:22px;">
            <!-- Kolom Kiri: Pengaturan Modul Keamanan -->
            <div style="background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:22px;box-shadow:0 1px 4px rgba(15,23,42,0.04);">
                <h2 style="margin:0 0 14px;font-size:16px;font-weight:800;color:#0f172a;">⚙️ Pengaturan Perisai Keamanan</h2>
                <form method="post">
                    <?php wp_nonce_field( 'mtsn1_sec_admin_action', 'mtsn1_sec_nonce' ); ?>
                    <table class="form-table" style="margin-top:0;">
                        <tbody>
                            <tr>
                                <th style="padding:8px 0;width:62%;">Firewall WAF (SQLi/XSS/Scanner)</th>
                                <td style="padding:8px 0;"><label><input type="checkbox" name="enable_waf" value="1" <?php checked( ! empty( $settings['enable_waf'] ) ); ?>> Aktif</label></td>
                            </tr>
                            <tr>
                                <th style="padding:8px 0;">Batasi Login Gagal (Brute-Force)</th>
                                <td style="padding:8px 0;"><label><input type="checkbox" name="enable_login_limit" value="1" <?php checked( ! empty( $settings['enable_login_limit'] ) ); ?>> Aktif</label></td>
                            </tr>
                            <tr>
                                <th style="padding:8px 0;">Ambang Gagal / Kunci IP</th>
                                <td style="padding:8px 0;display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                    <input type="number" name="max_login_attempts" min="3" max="20" value="<?php echo esc_attr( $settings['max_login_attempts'] ); ?>" style="width:60px;"> kali /
                                    <input type="number" name="login_window_minutes" min="5" max="120" value="<?php echo esc_attr( $settings['login_window_minutes'] ); ?>" style="width:60px;"> mnt → kunci
                                    <input type="number" name="lockout_minutes" min="5" max="1440" value="<?php echo esc_attr( $settings['lockout_minutes'] ); ?>" style="width:64px;"> mnt
                                </td>
                            </tr>
                            <tr>
                                <th style="padding:8px 0;">Honeypot Anti-Bot di Form Login</th>
                                <td style="padding:8px 0;"><label><input type="checkbox" name="enable_login_honeypot" value="1" <?php checked( ! empty( $settings['enable_login_honeypot'] ) ); ?>> Aktif</label></td>
                            </tr>
                            <tr>
                                <th style="padding:8px 0;">Mesin Anti-Spam Komentar</th>
                                <td style="padding:8px 0;"><label><input type="checkbox" name="enable_antispam" value="1" <?php checked( ! empty( $settings['enable_antispam'] ) ); ?>> Aktif</label></td>
                            </tr>
                            <tr>
                                <th style="padding:8px 0;">Tutup Total Komentar Publik</th>
                                <td style="padding:8px 0;">
                                    <label><input type="checkbox" name="close_public_comments" value="1" <?php checked( ! empty( $settings['close_public_comments'] ) ); ?>> Tutup (Direkomendasikan)</label>
                                </td>
                            </tr>
                            <tr>
                                <th style="padding:8px 0;">Matikan Total XML-RPC</th>
                                <td style="padding:8px 0;"><label><input type="checkbox" name="disable_xmlrpc" value="1" <?php checked( ! empty( $settings['disable_xmlrpc'] ) ); ?>> Aktif</label></td>
                            </tr>
                            <tr>
                                <th style="padding:8px 0;">Blokir Scan Username (?author &amp; REST)</th>
                                <td style="padding:8px 0;"><label><input type="checkbox" name="block_user_enumeration" value="1" <?php checked( ! empty( $settings['block_user_enumeration'] ) ); ?>> Aktif</label></td>
                            </tr>
                            <tr>
                                <th style="padding:8px 0;">Upload Shield (Anti-Webshell)</th>
                                <td style="padding:8px 0;"><label><input type="checkbox" name="enable_upload_shield" value="1" <?php checked( ! empty( $settings['enable_upload_shield'] ) ); ?>> Aktif</label></td>
                            </tr>
                            <tr>
                                <th style="padding:8px 0;">HTTP Security Headers</th>
                                <td style="padding:8px 0;"><label><input type="checkbox" name="enable_security_headers" value="1" <?php checked( ! empty( $settings['enable_security_headers'] ) ); ?>> Aktif</label></td>
                            </tr>
                        </tbody>
                    </table>
                    <p style="margin:14px 0 0;">
                        <button type="submit" name="mtsn1_sec_save_settings" value="1" class="button button-primary" style="background:#047857;border-color:#047857;font-weight:700;padding:4px 16px;">
                            Simpan Pengaturan Keamanan
                        </button>
                    </p>
                </form>
            </div>

            <!-- Kolom Kanan: Audit Kesehatan Keamanan -->
            <div style="background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:22px;box-shadow:0 1px 4px rgba(15,23,42,0.04);">
                <h2 style="margin:0 0 14px;font-size:16px;font-weight:800;color:#0f172a;">🩺 Daftar Periksa Keamanan Server</h2>
                <div style="display:flex;flex-direction:column;gap:9px;">
                    <?php foreach ( $audit['checks'] as $chk ) : ?>
                        <div style="display:flex;align-items:flex-start;gap:10px;padding:9px 12px;border-radius:10px;background:<?php echo $chk['ok'] ? '#f0fdf4' : '#fffbeb'; ?>;border:1px solid <?php echo $chk['ok'] ? '#bbf7d0' : '#fde68a'; ?>;">
                            <span style="font-size:14px;line-height:1.2;"><?php echo $chk['ok'] ? '✅' : '⚠️'; ?></span>
                            <div style="font-size:12px;line-height:1.4;">
                                <strong style="color:#0f172a;display:block;"><?php echo esc_html( $chk['label'] ); ?></strong>
                                <span style="color:#475569;"><?php echo esc_html( $chk['detail'] ); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Daftar IP Terkunci -->
        <div style="background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:22px;margin-bottom:22px;box-shadow:0 1px 4px rgba(15,23,42,0.04);">
            <h2 style="margin:0 0 12px;font-size:16px;font-weight:800;color:#0f172a;">🔒 IP Sedang Terkunci Sementara (<?php echo esc_html( count( $locked_ips ) ); ?>)</h2>
            <?php if ( empty( $locked_ips ) ) : ?>
                <p style="margin:0;color:#64748b;font-size:13px;">Tidak ada alamat IP yang sedang dikunci saat ini.</p>
            <?php else : ?>
                <table class="widefat striped" style="border-radius:8px;overflow:hidden;">
                    <thead>
                        <tr>
                            <th>Alamat IP</th>
                            <th>Target Username</th>
                            <th>Dikunci Pada</th>
                            <th>Sisa Waktu</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $locked_ips as $ip_addr => $info ) :
                            $rem = max( 1, (int) ceil( ( (int) $info['until'] - time() ) / 60 ) );
                        ?>
                            <tr>
                                <td><code><?php echo esc_html( $ip_addr ); ?></code></td>
                                <td><?php echo esc_html( $info['username'] ?: '-' ); ?></td>
                                <td><?php echo esc_html( $info['locked_at'] ?? '-' ); ?></td>
                                <td><strong><?php echo esc_html( $rem ); ?> menit</strong></td>
                                <td>
                                    <form method="post" style="margin:0;">
                                        <?php wp_nonce_field( 'mtsn1_sec_admin_action', 'mtsn1_sec_nonce' ); ?>
                                        <input type="hidden" name="target_ip" value="<?php echo esc_attr( $ip_addr ); ?>">
                                        <button type="submit" name="mtsn1_sec_unlock_ip" value="1" class="button button-small">Buka Blokir</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Log Kejadian Keamanan -->
        <div style="background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:22px;box-shadow:0 1px 4px rgba(15,23,42,0.04);">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;">
                <h2 style="margin:0;font-size:16px;font-weight:800;color:#0f172a;">📋 Log Serangan &amp; Spam Terbaru (50 Terakhir)</h2>
                <?php if ( ! empty( $logs ) ) : ?>
                    <form method="post" style="margin:0;">
                        <?php wp_nonce_field( 'mtsn1_sec_admin_action', 'mtsn1_sec_nonce' ); ?>
                        <button type="submit" name="mtsn1_sec_clear_logs" value="1" class="button button-small" onclick="return confirm('Kosongkan semua log keamanan?');">Bersihkan Log</button>
                    </form>
                <?php endif; ?>
            </div>
            <?php if ( empty( $logs ) ) : ?>
                <p style="margin:0;color:#64748b;font-size:13px;">Belum ada ancaman atau spam yang tercatat. Perisai keamanan sedang berjaga.</p>
            <?php else : ?>
                <div style="overflow-x:auto;">
                    <table class="widefat striped" style="border-radius:8px;overflow:hidden;">
                        <thead>
                            <tr>
                                <th style="width:150px;">Waktu</th>
                                <th style="width:120px;">Kategori</th>
                                <th style="width:130px;">Alamat IP</th>
                                <th>Keterangan</th>
                                <th>URL / Target</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $logs as $row ) :
                                $c  = isset( $row['category'] ) ? $row['category'] : 'waf';
                                $cb = isset( $cat_badges[ $c ] ) ? $cat_badges[ $c ] : array( strtoupper( $c ), '#f1f5f9', '#334155' );
                            ?>
                                <tr>
                                    <td style="font-size:12px;white-space:nowrap;"><?php echo esc_html( $row['time'] ?? '-' ); ?></td>
                                    <td>
                                        <span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:<?php echo esc_attr( $cb[1] ); ?>;color:<?php echo esc_attr( $cb[2] ); ?>;">
                                            <?php echo esc_html( $cb[0] ); ?>
                                        </span>
                                    </td>
                                    <td><code><?php echo esc_html( $row['ip'] ?? '-' ); ?></code></td>
                                    <td style="font-size:12px;">
                                        <strong><?php echo esc_html( $row['reason'] ?? '-' ); ?></strong>
                                        <?php if ( ! empty( $row['extra'] ) ) : ?>
                                            <div style="color:#64748b;font-size:11px;"><?php echo esc_html( $row['extra'] ); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size:11px;color:#475569;word-break:break-all;"><?php echo esc_html( $row['uri'] ?? '/' ); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
}
