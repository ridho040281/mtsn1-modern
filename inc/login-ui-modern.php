<?php
/**
 * MTsN 1 Blitar — Elegant Modern Tailwind Login Page (wp-login.php)
 *
 * Merancang ulang layar wp-login.php dengan tata letak Split-Screen bergaya
 * Tailwind Modern (Emerald + Gold + Crisp Slate) yang serasi dengan Dashboard
 * Admin MTsN 1 Blitar, tanpa mengubah field/nonce/mekanisme keamanan inti WordPress.
 *
 * @package MTsN1_Modern
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 1. Tambah body class khusus pada wp-login.php
 */
add_filter( 'login_body_class', function( $classes ) {
    $classes[] = 'mtsn1-tw-login';
    return $classes;
} );

/**
 * 2. Muat Font Plus Jakarta Sans + Static CSS Khusus Halaman Login (0 KB di halaman publik/admin)
 */
add_action( 'login_enqueue_scripts', function() {
    wp_enqueue_style(
        'mtsn1-login-fonts',
        'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap',
        array(),
        null
    );

    $css_file = get_template_directory() . '/assets/css/login-tailwind-ui.css';
    $css_ver  = file_exists( $css_file ) ? filemtime( $css_file ) : '1.0.0';
    wp_enqueue_style(
        'mtsn1-login-tailwind-ui',
        get_template_directory_uri() . '/assets/css/login-tailwind-ui.css',
        array( 'login' ),
        $css_ver
    );
}, 20 );

/**
 * 3. Favicon & Theme Color resmi MTsN 1 Blitar di tab browser halaman login
 */
add_action( 'login_head', function() {
    $theme_uri = get_template_directory_uri();
    ?>
    <meta name="theme-color" content="#064e3b">
    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo esc_url( $theme_uri . '/assets/img/pwa/favicon-32.png' ); ?>">
    <link rel="icon" type="image/png" sizes="16x16" href="<?php echo esc_url( $theme_uri . '/assets/img/pwa/favicon-16.png' ); ?>">
    <link rel="apple-touch-icon" href="<?php echo esc_url( $theme_uri . '/assets/img/pwa/apple-touch-icon.png' ); ?>">
    <?php
} );

/**
 * 4. Ganti Tautan, Logo, Judul Tab & Link Kembali ke Beranda
 */
add_filter( 'login_headerurl', function() {
    return home_url( '/' );
} );

add_filter( 'login_title', function( $login_title, $title ) {
    $action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login';
    if ( 'lostpassword' === $action || 'retrievepassword' === $action ) {
        return 'Reset Kata Sandi — MTsN 1 Blitar';
    }
    if ( 'rp' === $action || 'resetpass' === $action ) {
        return 'Atur Kata Sandi Baru — MTsN 1 Blitar';
    }
    return 'Masuk Panel Admin — MTsN 1 Blitar';
}, 10, 2 );

add_filter( 'login_headertext', function() {
    $logo_url = home_url( '/wp-content/uploads/2024/01/ikon_mtsn1blitar.png' );
    $action   = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login';

    $heading = 'Masuk Panel Admin';
    $subtext = 'Silakan masuk menggunakan akun pengelola MTsN 1 Blitar.';
    if ( 'lostpassword' === $action || 'retrievepassword' === $action ) {
        $heading = 'Reset Kata Sandi';
        $subtext = 'Masukkan username atau email terdaftar untuk pemulihan akses.';
    } elseif ( 'rp' === $action || 'resetpass' === $action ) {
        $heading = 'Kata Sandi Baru';
        $subtext = 'Buat kata sandi baru yang kuat untuk akun Anda.';
    }

    return '<span class="mtsn1-login-card-logo">'
        . '<img src="' . esc_url( $logo_url ) . '" alt="Logo MTsN 1 Blitar">'
        . '</span>'
        . '<span class="mtsn1-login-card-head">'
        . '<span class="mtsn1-login-card-title">' . esc_html( $heading ) . '</span>'
        . '<span class="mtsn1-login-card-sub">' . esc_html( $subtext ) . '</span>'
        . '</span>';
} );

add_filter( 'login_site_html_link', function() {
    return sprintf(
        '<a href="%s">&larr; Kembali ke Website MTsN 1 Blitar</a>',
        esc_url( home_url( '/' ) )
    );
} );

/**
 * 5. Render Panel Kiri Split-Screen (Identitas Resmi MTsN 1 Blitar) tepat setelah <body>
 */
add_action( 'login_header', function() {
    global $interim_login;
    if ( ! empty( $interim_login ) ) {
        return;
    }

    $logo_url   = home_url( '/wp-content/uploads/2024/01/ikon_mtsn1blitar.png' );
    $tgl_masehi = function_exists( 'mtsn1_indonesian_date' ) ? mtsn1_indonesian_date() : wp_date( 'l, j F Y' );
    $tgl_hijri  = function_exists( 'mtsn1_hijri_date' ) ? mtsn1_hijri_date() : '';
    $tahun      = wp_date( 'Y' );
    ?>
    <aside class="mtsn1-login-showcase" aria-label="Identitas Portal MTsN 1 Blitar">
        <div class="mtsn1-login-orb-bottom" aria-hidden="true"></div>
        <div class="mtsn1-login-geo-ring" aria-hidden="true"></div>

        <!-- Bar Atas: Logo + Tanggal -->
        <div class="mtsn1-sc-top">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="mtsn1-sc-brand">
                <span class="mtsn1-sc-logo-box">
                    <img src="<?php echo esc_url( $logo_url ); ?>" alt="MTsN 1 Blitar">
                </span>
                <span class="mtsn1-sc-brand-meta">
                    <span class="mtsn1-sc-brand-name">MTsN 1 Blitar</span>
                    <span class="mtsn1-sc-brand-sub">Kementerian Agama Republik Indonesia</span>
                </span>
            </a>

            <span class="mtsn1-sc-date-pill">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                <span><?php echo esc_html( $tgl_masehi ); ?><?php echo $tgl_hijri ? ' &bull; ' . esc_html( $tgl_hijri ) : ''; ?></span>
            </span>
        </div>

        <!-- Konten Utama Kiri -->
        <div class="mtsn1-sc-body">
            <div class="mtsn1-sc-eyebrow">
                <span class="mtsn1-sc-dot" aria-hidden="true"></span>
                <span>Portal Administrasi Resmi</span>
            </div>

            <h2 class="mtsn1-sc-title">
                Sistem Publikasi &amp; Informasi <span>MTsN 1 Blitar</span>
            </h2>

            <p class="mtsn1-sc-desc">
                Kelola berita madrasah, capaian prestasi siswa, direktori GTK, pengumuman resmi, dan galeri digital secara cepat, rapi, dan terintegrasi.
            </p>

            <div class="mtsn1-sc-features">
                <div class="mtsn1-sc-feat">
                    <span class="mtsn1-sc-feat-ico">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    </span>
                    <div class="mtsn1-sc-feat-text">
                        <strong>Setiap Berita adalah Jejak Kebaikan</strong>
                        <span>Satu kabar positif hari ini menginspirasi siswa, orang tua, dan menjadi amal jariyah digital</span>
                    </div>
                </div>

                <div class="mtsn1-sc-feat">
                    <span class="mtsn1-sc-feat-ico">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
                    </span>
                    <div class="mtsn1-sc-feat-text">
                        <strong>Prestasi Madrasah Layak Dikenal Dunia</strong>
                        <span>Setiap capaian siswa dan guru yang dipublikasikan mengangkat marwah MTsN 1 Blitar</span>
                    </div>
                </div>

                <div class="mtsn1-sc-feat">
                    <span class="mtsn1-sc-feat-ico">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                    </span>
                    <div class="mtsn1-sc-feat-text">
                        <strong>Menulis Hari Ini, Mengabadikan Sejarah</strong>
                        <span>Publikasi yang konsisten merawat rekam jejak prestasi dan keteladanan bagi generasi mendatang</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Kiri -->
        <div class="mtsn1-sc-footer">
            <span>&copy; <?php echo esc_html( $tahun ); ?> MTsN 1 Blitar &bull; Kab. Blitar</span>
            <span class="mtsn1-sc-secure">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                <span>Akses Pengelola</span>
            </span>
        </div>
    </aside>
    <?php
} );
