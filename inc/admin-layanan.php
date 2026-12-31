<?php
/**
 * Pengaturan Portal Layanan Terpadu (Ekosistem Digital)
 * Memberikan halaman admin di WP-Admin untuk mengelola link, judul, dan ikon layanan madrasah.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Data default layanan
 */
function mtsn1_get_default_portal_layanan() {
    return [
        'cbt' => [
            'title'  => 'CBT Garuda',
            'desc'   => 'Ujian & Asesmen',
            'url'    => home_url( '/cbt' ),
            'icon'   => 'fa-solid fa-laptop-code',
            'color'  => 'emerald',
            'active' => 1,
            'target' => '_blank',
        ],
        'elen' => [
            'title'  => 'E-Learning',
            'desc'   => 'Kelas Daring',
            'url'    => home_url( '/elen' ),
            'icon'   => 'fa-solid fa-book-open-reader',
            'color'  => 'amber',
            'active' => 1,
            'target' => '_blank',
        ],
        'ptsp' => [
            'title'  => 'PTSP Online',
            'desc'   => 'Surat & Ijazah',
            'url'    => home_url( '/ptsp' ),
            'icon'   => 'fa-solid fa-id-card',
            'color'  => 'blue',
            'active' => 1,
            'target' => '_blank',
        ],
        'rdm' => [
            'title'  => 'RDM Kemenag',
            'desc'   => 'Rapor Digital',
            'url'    => '#',
            'icon'   => 'fa-solid fa-chart-pie',
            'color'  => 'purple',
            'active' => 1,
            'target' => '_blank',
        ],
        'pilketos' => [
            'title'  => 'E-Pilketos',
            'desc'   => 'Pemilihan OSIS',
            'url'    => home_url( '/pilketos' ),
            'icon'   => 'fa-solid fa-check-to-slot',
            'color'  => 'rose',
            'active' => 1,
            'target' => '_blank',
        ],
        'spmb' => [
            'title'  => 'SPMB Online',
            'desc'   => 'Pendaftaran Murid',
            'url'    => 'https://spmb.mtsn1blitar.sch.id/',
            'icon'   => 'fa-solid fa-user-graduate',
            'color'  => 'teal',
            'active' => 1,
            'target' => '_blank',
        ],
        'library' => [
            'title'  => 'Digital Library',
            'desc'   => 'Damar Pustaka',
            'url'    => 'https://damarpustaka.mtsn1blitar.sch.id/',
            'icon'   => 'fa-solid fa-book-bookmark',
            'color'  => 'sky',
            'active' => 1,
            'target' => '_blank',
        ],
    ];
}

/**
 * Mengambil data layanan aktif (tersimpan di database atau default)
 */
function mtsn1_get_portal_layanan() {
    $saved = get_option( 'mtsn1_portal_layanan', [] );
    $defaults = mtsn1_get_default_portal_layanan();
    if ( empty( $saved ) || ! is_array( $saved ) ) {
        return $defaults;
    }

    // Auto-sync jika item library belum ada di saved option database
    if ( ! isset( $saved['library'] ) && isset( $defaults['library'] ) ) {
        $saved['library'] = $defaults['library'];
        update_option( 'mtsn1_portal_layanan', $saved );
    }

    $merged = [];
    foreach ( $defaults as $key => $default_item ) {
        if ( isset( $saved[ $key ] ) && is_array( $saved[ $key ] ) ) {
            $merged[ $key ] = wp_parse_args( $saved[ $key ], $default_item );
        } else {
            $merged[ $key ] = $default_item;
        }
    }
    return $merged;
}

/**
 * Daftarkan menu di sidebar WP-Admin
 */
add_action( 'admin_menu', 'mtsn1_register_layanan_admin_menu' );
function mtsn1_register_layanan_admin_menu() {
    add_menu_page(
        'Pengaturan Portal Layanan',
        'Portal Layanan',
        'manage_options',
        'mtsn1-portal-layanan',
        'mtsn1_render_layanan_admin_page',
        'dashicons-grid-view',
        26
    );
}

/**
 * Simpan data pengaturan layanan
 */
add_action( 'admin_init', 'mtsn1_save_portal_layanan_settings' );
function mtsn1_save_portal_layanan_settings() {
    if ( ! isset( $_POST['mtsn1_layanan_nonce'] ) || ! wp_verify_nonce( $_POST['mtsn1_layanan_nonce'], 'mtsn1_save_layanan' ) ) {
        return;
    }
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $raw = isset( $_POST['layanan'] ) && is_array( $_POST['layanan'] ) ? $_POST['layanan'] : [];
    $sanitized = [];
    $defaults = mtsn1_get_default_portal_layanan();

    foreach ( $defaults as $key => $def ) {
        if ( isset( $raw[ $key ] ) && is_array( $raw[ $key ] ) ) {
            $url_val = trim( $raw[ $key ]['url'] ?? '' );
            // Allow '#' or valid URLs
            $clean_url = ( $url_val === '#' || empty( $url_val ) ) ? $url_val : esc_url_raw( $url_val );

            $sanitized[ $key ] = [
                'title'  => sanitize_text_field( $raw[ $key ]['title'] ?? $def['title'] ),
                'desc'   => sanitize_text_field( $raw[ $key ]['desc'] ?? $def['desc'] ),
                'url'    => $clean_url,
                'icon'   => sanitize_text_field( $raw[ $key ]['icon'] ?? $def['icon'] ),
                'color'  => sanitize_key( $raw[ $key ]['color'] ?? $def['color'] ),
                'active' => isset( $raw[ $key ]['active'] ) ? 1 : 0,
                'target' => isset( $raw[ $key ]['target'] ) ? '_blank' : '_self',
            ];
        } else {
            $sanitized[ $key ] = $def;
        }
    }

    update_option( 'mtsn1_portal_layanan', $sanitized );
    wp_safe_redirect( add_query_arg( [ 'page' => 'mtsn1-portal-layanan', 'saved' => '1' ], admin_url( 'admin.php' ) ) );
    exit;
}

/**
 * Helper ikon SVG tajam untuk preview kartu Portal Layanan di WP-Admin
 */
function mtsn1_layanan_admin_svg( $key ) {
    $svgs = [
        'cbt'      => '<rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>',
        'elen'     => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
        'ptsp'     => '<rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8" cy="12" r="2"/><path d="M14 10h4"/><path d="M14 14h4"/>',
        'rdm'      => '<path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/>',
        'pilketos' => '<path d="m9 12 2 2 4-4"/><rect x="3" y="4" width="18" height="16" rx="2"/>',
        'spmb'     => '<path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
        'library'  => '<path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/><path d="M10 2v7l2.5-1.5L15 9V2"/>',
    ];
    $path = $svgs[ $key ] ?? '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>';
    return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

/**
 * Tampilan halaman admin di WP-Admin
 */
function mtsn1_render_layanan_admin_page() {
    $items = mtsn1_get_portal_layanan();
    $color_options = [
        'emerald' => 'Hijau Emerald (Default)',
        'amber'   => 'Kuning Amber / Emas',
        'blue'    => 'Biru Kemenag',
        'purple'  => 'Ungu Elegan',
        'rose'    => 'Merah Rose / Muda',
        'teal'    => 'Tosca / Teal',
        'sky'     => 'Biru Langit / Sky (Digital Library)',
        'indigo'  => 'Biru Indigo / Modern',
    ];
    $color_accents = [
        'emerald' => [ '#ecfdf5', '#059669', '#a7f3d0' ],
        'amber'   => [ '#fffbeb', '#d97706', '#fde68a' ],
        'blue'    => [ '#eff6ff', '#2563eb', '#bfdbfe' ],
        'purple'  => [ '#f5f3ff', '#7c3aed', '#ddd6fe' ],
        'rose'    => [ '#fff1f2', '#e11d48', '#fecdd3' ],
        'teal'    => [ '#f0fdfa', '#0d9488', '#99f6e4' ],
        'sky'     => [ '#f0f9ff', '#0284c7', '#bae6fd' ],
        'indigo'  => [ '#eef2ff', '#4f46e5', '#c7d2fe' ],
    ];
    ?>
    <div class="wrap mtsn1-custom-settings-wrap" style="max-width: 1140px; margin-top: 8px;">
        <h1 style="font-size: 22px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 10px; margin: 0 0 6px;">
            <span style="width: 36px; height: 36px; border-radius: 10px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #059669; display: inline-flex; align-items: center; justify-content: center;">
                <?php echo mtsn1_layanan_admin_svg( 'default' ); ?>
            </span>
            <span>Pengaturan Portal Layanan Terpadu (Ekosistem Digital)</span>
        </h1>
        <p style="font-size: 13.5px; color: #64748b; margin: 0 0 22px;">
            Kelola tautan (URL), judul, keterangan, dan ikon untuk kartu layanan digital yang tampil di bagian Beranda dan Footer website MTsN 1 Blitar.
        </p>

        <?php if ( isset( $_GET['saved'] ) && $_GET['saved'] === '1' ) : ?>
            <div class="notice notice-success is-dismissible" style="padding: 12px 16px; font-size: 13.5px; font-weight: 600; border-left-color: #059669; background: #ecfdf5; color: #065f46; border-radius: 12px; margin-bottom: 20px;">
                <p style="margin: 0;">✓ Perubahan tautan &amp; data Portal Layanan berhasil disimpan!</p>
            </div>
        <?php endif; ?>

        <form method="post" action="">
            <?php wp_nonce_field( 'mtsn1_save_layanan', 'mtsn1_layanan_nonce' ); ?>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 18px; margin-bottom: 24px;">
                <?php foreach ( $items as $key => $item ) :
                    $accent = $color_accents[ $item['color'] ?? 'emerald' ] ?? $color_accents['emerald'];
                ?>
                    <div class="mtsn1-admin-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px; box-shadow: 0 1px 3px rgba(15,23,42,0.05); position: relative;">
                        <!-- Header Card -->
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div style="width: 38px; height: 38px; border-radius: 11px; background: <?php echo esc_attr( $accent[0] ); ?>; border: 1px solid <?php echo esc_attr( $accent[2] ); ?>; display: flex; align-items: center; justify-content: center; color: <?php echo esc_attr( $accent[1] ); ?>; flex-shrink: 0;">
                                    <?php echo mtsn1_layanan_admin_svg( $key ); ?>
                                </div>
                                <div>
                                    <strong style="font-size: 14.5px; color: #0f172a; display: block;"><?php echo esc_html( $item['title'] ); ?></strong>
                                    <span style="font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700; letter-spacing: 0.04em;">ID: <?php echo esc_html( $key ); ?></span>
                                </div>
                            </div>
                            <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 700; color: #334155; cursor: pointer; margin-left: auto;">
                                <input type="checkbox" name="layanan[<?php echo esc_attr( $key ); ?>][active]" value="1" <?php checked( ! empty( $item['active'] ), true ); ?>>
                                Aktif
                            </label>
                        </div>

                        <!-- Form Fields -->
                        <div style="display: flex; flex-direction: column; gap: 12px;">
                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Judul Layanan</label>
                                <input type="text" name="layanan[<?php echo esc_attr( $key ); ?>][title]" value="<?php echo esc_attr( $item['title'] ); ?>" class="widefat" style="border-radius: 8px; border: 1px solid #cbd5e1; padding: 6px 10px;" required>
                            </div>

                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Keterangan / Subjudul</label>
                                <input type="text" name="layanan[<?php echo esc_attr( $key ); ?>][desc]" value="<?php echo esc_attr( $item['desc'] ); ?>" class="widefat" style="border-radius: 8px; border: 1px solid #cbd5e1; padding: 6px 10px;">
                            </div>

                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 700; color: #059669; margin-bottom: 4px;">
                                    Link / URL Tujuan
                                </label>
                                <input type="text" name="layanan[<?php echo esc_attr( $key ); ?>][url]" value="<?php echo esc_attr( $item['url'] ); ?>" class="widefat" placeholder="https://contoh-link.sch.id atau /cbt" style="border-radius: 8px; border: 1.5px solid #059669; padding: 6px 10px; font-family: monospace; font-size: 12px;">
                                <span style="font-size: 11px; color: #64748b;">Masukkan URL lengkap (cth: <code>https://rdm.mtsn1blitar.sch.id</code>) atau tanda <code>#</code> jika belum aktif.</span>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                                <div>
                                    <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">Ikon (FontAwesome)</label>
                                    <input type="text" name="layanan[<?php echo esc_attr( $key ); ?>][icon]" value="<?php echo esc_attr( $item['icon'] ); ?>" class="widefat" style="border-radius: 8px; border: 1px solid #cbd5e1; font-size: 11px; padding: 5px 8px;">
                                </div>
                                <div>
                                    <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px;">Warna Card</label>
                                    <select name="layanan[<?php echo esc_attr( $key ); ?>][color]" class="widefat" style="border-radius: 8px; border: 1px solid #cbd5e1; font-size: 11px; padding: 5px 8px;">
                                        <?php foreach ( $color_options as $c_val => $c_label ) : ?>
                                            <option value="<?php echo esc_attr( $c_val ); ?>" <?php selected( $item['color'] ?? 'emerald', $c_val ); ?>><?php echo esc_html( $c_label ); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div style="margin-top: 4px;">
                                <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 12px; color: #475569; cursor: pointer;">
                                    <input type="checkbox" name="layanan[<?php echo esc_attr( $key ); ?>][target]" value="_blank" <?php checked( isset( $item['target'] ) && $item['target'] === '_blank', true ); ?>>
                                    Buka di tab baru (<em>target="_blank"</em>)
                                </label>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div style="padding-top: 10px;">
                <button type="submit" class="button button-primary button-large" style="background: #059669; border-color: #047857; font-weight: 700; font-size: 14px; padding: 8px 24px; border-radius: 10px; height: auto; box-shadow: 0 4px 6px -1px rgba(5,150,105,0.3);">
                    <span class="dashicons dashicons-saved" style="margin-top: 4px; margin-right: 4px;"></span> Simpan Perubahan Portal Layanan
                </button>
            </div>
        </form>
    </div>
    <?php
}
