<?php
/**
 * Pengaturan Media Sosial & Kontak Resmi Madrasah
 * Memberikan halaman admin di WP-Admin untuk mengelola link YouTube, Instagram, Facebook, TikTok, serta Kontak.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Data default Media Sosial & Kontak
 */
function mtsn1_get_default_medsos() {
    return [
        'youtube'   => 'https://www.youtube.com/@mtsn1blitar610',
        'instagram' => 'https://www.instagram.com/mtsn1blitar69/',
        'facebook'  => 'https://www.facebook.com/mtsn1blitar',
        'tiktok'    => '',
        'alamat'    => 'Jl. Raya Kunir No. 01, Wonodadi, Blitar, Jatim',
        'whatsapp'  => '6281234567890',
        'telepon'   => '(0342) 801234',
        'email'     => 'info@mtsn1blitar.sch.id',
        'npsn'      => 'Akreditasi A (Unggul) • NPSN: 20582531',
    ];
}

/**
 * Ambil data media sosial & kontak tersimpan (fallback ke default jika kosong)
 */
function mtsn1_get_medsos() {
    $saved = get_option( 'mtsn1_medsos_settings', [] );
    $defaults = mtsn1_get_default_medsos();
    if ( empty( $saved ) || ! is_array( $saved ) ) {
        return $defaults;
    }
    return wp_parse_args( $saved, $defaults );
}

/**
 * Daftarkan menu khusus di sidebar WP-Admin
 */
add_action( 'admin_menu', 'mtsn1_register_medsos_admin_menu' );
function mtsn1_register_medsos_admin_menu() {
    add_menu_page(
        'Media Sosial & Kontak',
        'Media Sosial',
        'manage_options',
        'mtsn1-medsos',
        'mtsn1_render_medsos_admin_page',
        'dashicons-share',
        27
    );
}

/**
 * Simpan data pengaturan media sosial & kontak
 */
add_action( 'admin_init', 'mtsn1_save_medsos_settings' );
function mtsn1_save_medsos_settings() {
    if ( ! isset( $_POST['mtsn1_medsos_nonce'] ) || ! wp_verify_nonce( $_POST['mtsn1_medsos_nonce'], 'mtsn1_save_medsos' ) ) {
        return;
    }
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $raw = isset( $_POST['medsos'] ) && is_array( $_POST['medsos'] ) ? $_POST['medsos'] : [];
    $sanitized = [];

    $sanitized['youtube']   = ! empty( $raw['youtube'] ) ? esc_url_raw( trim( $raw['youtube'] ) ) : '';
    $sanitized['instagram'] = ! empty( $raw['instagram'] ) ? esc_url_raw( trim( $raw['instagram'] ) ) : '';
    $sanitized['facebook']  = ! empty( $raw['facebook'] ) ? esc_url_raw( trim( $raw['facebook'] ) ) : '';
    $sanitized['tiktok']    = ! empty( $raw['tiktok'] ) ? esc_url_raw( trim( $raw['tiktok'] ) ) : '';
    $sanitized['alamat']    = sanitize_text_field( trim( $raw['alamat'] ?? '' ) );
    $sanitized['whatsapp']  = sanitize_text_field( trim( $raw['whatsapp'] ?? '' ) );
    $sanitized['telepon']   = sanitize_text_field( trim( $raw['telepon'] ?? '' ) );
    $sanitized['email']     = sanitize_email( trim( $raw['email'] ?? '' ) );
    $sanitized['npsn']      = sanitize_text_field( trim( $raw['npsn'] ?? '' ) );

    update_option( 'mtsn1_medsos_settings', $sanitized );

    // Redirect kembali dengan pesan sukses
    wp_safe_redirect( add_query_arg( [ 'page' => 'mtsn1-medsos', 'saved' => '1' ], admin_url( 'admin.php' ) ) );
    exit;
}

/**
 * Helper ikon SVG tajam untuk halaman Pengaturan Media Sosial & Kontak
 */
function mtsn1_medsos_admin_svg( $name ) {
    $svgs = [
        'share'     => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>',
        'globe'     => '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
        'youtube'   => '<rect x="2" y="5" width="20" height="14" rx="4"/><polygon points="10 9 16 12 10 15 10 9" fill="currentColor" stroke="none"/>',
        'instagram' => '<rect x="2" y="2" width="20" height="20" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>',
        'facebook'  => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
        'tiktok'    => '<path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"/>',
        'contact'   => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'pin'       => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'save'      => '<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>',
    ];
    $path = $svgs[ $name ] ?? $svgs['share'];
    return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink:0;">' . $path . '</svg>';
}

/**
 * Tampilan Halaman Pengaturan Media Sosial & Kontak di WP-Admin
 */
function mtsn1_render_medsos_admin_page() {
    $data = mtsn1_get_medsos();
    ?>
    <div class="wrap mtsn1-custom-settings-wrap" style="max-width: 920px; margin-top: 8px;">
        <h1 style="font-size: 22px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 10px; margin: 0 0 6px;">
            <span style="width: 36px; height: 36px; border-radius: 10px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #059669; display: inline-flex; align-items: center; justify-content: center;">
                <?php echo mtsn1_medsos_admin_svg( 'share' ); ?>
            </span>
            <span>Pengaturan Media Sosial &amp; Kontak Resmi MTsN 1 Blitar</span>
        </h1>
        <p style="font-size: 13.5px; color: #64748b; margin: 0 0 22px;">
            Atur tautan akun media sosial (YouTube, Instagram, Facebook, TikTok) dan kontak telepon/WhatsApp resmi yang tampil di bilah atas (topbar) dan footer website.
        </p>

        <?php if ( isset( $_GET['saved'] ) && $_GET['saved'] === '1' ) : ?>
            <div class="notice notice-success is-dismissible" style="padding: 12px 16px; font-size: 13.5px; font-weight: 600; border-left-color: #059669; background: #ecfdf5; color: #065f46; border-radius: 12px; margin-bottom: 20px;">
                <p style="margin: 0;">✓ Tautan Media Sosial &amp; Kontak Madrasah berhasil diperbarui!</p>
            </div>
        <?php endif; ?>

        <form method="post" action="">
            <?php wp_nonce_field( 'mtsn1_save_medsos', 'mtsn1_medsos_nonce' ); ?>

            <!-- KARTU 1: MEDIA SOSIAL -->
            <div class="mtsn1-admin-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; box-shadow: 0 1px 3px rgba(15,23,42,0.05); margin-bottom: 20px;">
                <h2 style="font-size: 15.5px; font-weight: 800; color: #0f172a; margin: 0 0 16px 0; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; gap: 8px;">
                    <span style="color: #059669; display: inline-flex;"><?php echo mtsn1_medsos_admin_svg( 'globe' ); ?></span>
                    <span>Akun Media Sosial</span>
                </h2>

                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <!-- YouTube -->
                    <div>
                        <label style="display: flex; align-items: center; gap: 7px; font-size: 13px; font-weight: 700; color: #b91c1c; margin-bottom: 6px;">
                            <?php echo mtsn1_medsos_admin_svg( 'youtube' ); ?>
                            <span>Channel YouTube Resmi</span>
                        </label>
                        <input type="url" name="medsos[youtube]" value="<?php echo esc_attr( $data['youtube'] ); ?>" class="widefat" placeholder="https://www.youtube.com/@namachannel" style="border-radius: 10px; border: 1.5px solid #cbd5e1; padding: 8px 12px; font-size: 13px;">
                        <span style="font-size: 11.5px; color: #64748b; display: inline-block; margin-top: 4px;">Contoh: <code>https://www.youtube.com/@mtsn1blitar610</code></span>
                    </div>

                    <!-- Instagram -->
                    <div>
                        <label style="display: flex; align-items: center; gap: 7px; font-size: 13px; font-weight: 700; color: #be185d; margin-bottom: 6px;">
                            <?php echo mtsn1_medsos_admin_svg( 'instagram' ); ?>
                            <span>Akun Instagram Resmi</span>
                        </label>
                        <input type="url" name="medsos[instagram]" value="<?php echo esc_attr( $data['instagram'] ); ?>" class="widefat" placeholder="https://www.instagram.com/username/" style="border-radius: 10px; border: 1.5px solid #cbd5e1; padding: 8px 12px; font-size: 13px;">
                        <span style="font-size: 11.5px; color: #64748b; display: inline-block; margin-top: 4px;">Contoh: <code>https://www.instagram.com/mtsn1blitar69/</code></span>
                    </div>

                    <!-- Facebook -->
                    <div>
                        <label style="display: flex; align-items: center; gap: 7px; font-size: 13px; font-weight: 700; color: #1d4ed8; margin-bottom: 6px;">
                            <?php echo mtsn1_medsos_admin_svg( 'facebook' ); ?>
                            <span>Halaman Facebook Resmi</span>
                        </label>
                        <input type="url" name="medsos[facebook]" value="<?php echo esc_attr( $data['facebook'] ); ?>" class="widefat" placeholder="https://www.facebook.com/halamanresmi" style="border-radius: 10px; border: 1.5px solid #cbd5e1; padding: 8px 12px; font-size: 13px;">
                        <span style="font-size: 11.5px; color: #64748b; display: inline-block; margin-top: 4px;">Contoh: <code>https://www.facebook.com/mtsn1blitar</code></span>
                    </div>

                    <!-- TikTok (Opsional) -->
                    <div>
                        <label style="display: flex; align-items: center; gap: 7px; font-size: 13px; font-weight: 700; color: #0f172a; margin-bottom: 6px;">
                            <?php echo mtsn1_medsos_admin_svg( 'tiktok' ); ?>
                            <span>Akun TikTok Resmi (Opsional)</span>
                        </label>
                        <input type="url" name="medsos[tiktok]" value="<?php echo esc_attr( $data['tiktok'] ); ?>" class="widefat" placeholder="https://www.tiktok.com/@username (kosongkan jika belum ada)" style="border-radius: 10px; border: 1.5px solid #cbd5e1; padding: 8px 12px; font-size: 13px;">
                    </div>
                </div>
            </div>

            <!-- KARTU 2: KONTAK MADRASAH -->
            <div class="mtsn1-admin-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; box-shadow: 0 1px 3px rgba(15,23,42,0.05); margin-bottom: 22px;">
                <h2 style="font-size: 15.5px; font-weight: 800; color: #0f172a; margin: 0 0 16px 0; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; gap: 8px;">
                    <span style="color: #059669; display: inline-flex;"><?php echo mtsn1_medsos_admin_svg( 'contact' ); ?></span>
                    <span>Kontak &amp; Identitas Singkat</span>
                </h2>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <!-- Alamat Lengkap Footer -->
                    <div style="grid-column: 1 / -1;">
                        <label style="display: flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 6px;">
                            <span style="color: #059669; display: inline-flex;"><?php echo mtsn1_medsos_admin_svg( 'pin' ); ?></span>
                            <span>Alamat Lengkap Madrasah (Tampil di Footer)</span>
                        </label>
                        <input type="text" name="medsos[alamat]" value="<?php echo esc_attr( $data['alamat'] ?? 'Jl. Raya Kunir No. 01, Wonodadi, Blitar, Jatim' ); ?>" class="widefat" placeholder="Jl. Raya Kunir No. 01, Wonodadi, Blitar, Jatim" style="border-radius: 10px; border: 1.5px solid #cbd5e1; padding: 8px 12px; font-size: 13px;">
                        <span style="font-size: 11.5px; color: #64748b; display: inline-block; margin-top: 4px;">Alamat resmi yang tampil di footer kolom 1 website.</span>
                    </div>

                    <div>
                        <label style="display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 6px;">Nomor WhatsApp PTSP / CS</label>
                        <input type="text" name="medsos[whatsapp]" value="<?php echo esc_attr( $data['whatsapp'] ); ?>" class="widefat" placeholder="6281234567890" style="border-radius: 10px; border: 1.5px solid #cbd5e1; padding: 8px 12px;">
                        <span style="font-size: 11.5px; color: #64748b; display: inline-block; margin-top: 4px;">Gunakan kode negara tanpa tanda + (cth: 6281234567890)</span>
                    </div>

                    <div>
                        <label style="display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 6px;">Nomor Telepon Kantor</label>
                        <input type="text" name="medsos[telepon]" value="<?php echo esc_attr( $data['telepon'] ); ?>" class="widefat" placeholder="(0342) 801234" style="border-radius: 10px; border: 1.5px solid #cbd5e1; padding: 8px 12px;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 6px;">Email Resmi Madrasah</label>
                        <input type="email" name="medsos[email]" value="<?php echo esc_attr( $data['email'] ); ?>" class="widefat" placeholder="info@mtsn1blitar.sch.id" style="border-radius: 10px; border: 1.5px solid #cbd5e1; padding: 8px 12px;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 6px;">Status Akreditasi / NPSN Topbar</label>
                        <input type="text" name="medsos[npsn]" value="<?php echo esc_attr( $data['npsn'] ); ?>" class="widefat" placeholder="Akreditasi A (Unggul) • NPSN: 20582531" style="border-radius: 10px; border: 1.5px solid #cbd5e1; padding: 8px 12px;">
                    </div>
                </div>
            </div>

            <!-- TOMBOL SIMPAN -->
            <div style="padding-top: 4px;">
                <button type="submit" class="button button-primary button-large" style="display: inline-flex; align-items: center; gap: 8px; background: #059669; border-color: #047857; font-weight: 700; font-size: 13.5px; padding: 8px 22px; border-radius: 11px; height: auto; box-shadow: 0 6px 14px -6px rgba(5,150,105,0.5); cursor: pointer;">
                    <?php echo mtsn1_medsos_admin_svg( 'save' ); ?>
                    <span>Simpan Perubahan Media Sosial &amp; Kontak</span>
                </button>
            </div>
        </form>
    </div>
    <?php
}
