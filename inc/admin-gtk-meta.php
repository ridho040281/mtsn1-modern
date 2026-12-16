<?php
/**
 * Pengaturan Metadata, Meta Box Biodata, dan Kolom Admin untuk Post Type GTK
 *
 * Menggantikan meta box Biodata bawaan plugin SekolahPro pada post type `gtk`:
 * - Menghapus kolom input "Agama" (_rel) yang sudah tidak digunakan
 * - Menonjolkan kolom "Alamat" (_add) dalam Bahasa Indonesia yang rapi
 * - Menambahkan input "Pendidikan Terakhir" (_pen) agar dapat diedit langsung di WP-Admin
 * - Menampilkan kolom NIP dan Alamat pada daftar tabel GTK di WP-Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 1. Hapus Meta Box Biodata bawaan plugin SekolahPro pada post type GTK
 */
add_action( 'admin_init', 'mtsn1_detach_legacy_gtk_metabox', 0 );
function mtsn1_detach_legacy_gtk_metabox() {
    remove_action( 'admin_init', 'guru', 1 );
}

add_action( 'add_meta_boxes', 'mtsn1_register_gtk_biodata_metabox', 99 );
function mtsn1_register_gtk_biodata_metabox() {
    remove_meta_box( 'guru_data', 'gtk', 'normal' );

    add_meta_box(
        'mtsn1_gtk_biodata_box',
        'Biodata Pendidik & Tenaga Kependidikan (GTK)',
        'mtsn1_render_gtk_biodata_metabox',
        'gtk',
        'normal',
        'high'
    );
}

/**
 * 2. Render Form Meta Box Biodata GTK (Tanpa Kolom Agama, Fokus Alamat & Biodata Lengkap)
 */
function mtsn1_render_gtk_biodata_metabox( $post ) {
    wp_nonce_field( 'mtsn1_gtk_biodata_save', 'mtsn1_gtk_biodata_nonce' );

    $nik      = get_post_meta( $post->ID, '_nik', true );
    $nip      = get_post_meta( $post->ID, '_nip', true );
    $nuptk    = get_post_meta( $post->ID, '_nuptk', true );
    $pen      = get_post_meta( $post->ID, '_pen', true );
    $mas      = get_post_meta( $post->ID, '_mas', true );
    $sex      = get_post_meta( $post->ID, '_sex', true );
    $tmpt     = get_post_meta( $post->ID, '_tmpt', true );
    $tgl      = get_post_meta( $post->ID, '_tgl', true );
    $add      = get_post_meta( $post->ID, '_add', true );
    $telp     = get_post_meta( $post->ID, '_telp', true );
    $waguru   = get_post_meta( $post->ID, '_waguru', true );
    $mail     = get_post_meta( $post->ID, '_mail', true );
    if ( '' === $mail ) {
        $mail = get_post_meta( $post->ID, '_email', true );
    }
    $madingfb = get_post_meta( $post->ID, '_madingfb', true );
    $madingtw = get_post_meta( $post->ID, '_madingtw', true );
    $madingig = get_post_meta( $post->ID, '_madingig', true );
    ?>
    <style>
        .mtsn1-gtk-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px 18px;
            padding: 8px 4px 10px;
        }
        .mtsn1-gtk-field {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .mtsn1-gtk-field.full {
            grid-column: 1 / -1;
        }
        .mtsn1-gtk-field label {
            font-weight: 700;
            font-size: 12.5px;
            color: #1e293b;
        }
        .mtsn1-gtk-field input[type="text"],
        .mtsn1-gtk-field input[type="date"],
        .mtsn1-gtk-field input[type="email"],
        .mtsn1-gtk-field textarea {
            width: 100%;
            padding: 7px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 13px;
            color: #0f172a;
            background: #ffffff;
        }
        .mtsn1-gtk-field textarea {
            min-height: 68px;
            resize: vertical;
        }
        .mtsn1-gtk-field .hint {
            font-size: 11.5px;
            color: #64748b;
            margin: 0;
        }
        .mtsn1-gtk-radio-group {
            display: flex;
            align-items: center;
            gap: 18px;
            padding: 6px 0;
        }
        .mtsn1-gtk-radio-group label {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 600;
            cursor: pointer;
        }
        .mtsn1-gtk-section {
            grid-column: 1 / -1;
            margin: 6px 0 0;
            padding-top: 10px;
            border-top: 1px solid #e2e8f0;
            font-size: 11.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #047857;
        }
        @media (max-width: 782px) {
            .mtsn1-gtk-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="mtsn1-gtk-grid">
        <div class="mtsn1-gtk-field">
            <label for="mtsn1_gtk_nip">Nomor Induk Pegawai (NIP)</label>
            <input type="text" id="mtsn1_gtk_nip" name="_nip" value="<?php echo esc_attr( $nip ); ?>" placeholder="Contoh: 198409092025212013" />
        </div>

        <div class="mtsn1-gtk-field">
            <label for="mtsn1_gtk_nuptk">NUPTK</label>
            <input type="text" id="mtsn1_gtk_nuptk" name="_nuptk" value="<?php echo esc_attr( $nuptk ); ?>" placeholder="Nomor Unik Pendidik dan Tenaga Kependidikan" />
        </div>

        <div class="mtsn1-gtk-field">
            <label for="mtsn1_gtk_nik">NIK</label>
            <input type="text" id="mtsn1_gtk_nik" name="_nik" value="<?php echo esc_attr( $nik ); ?>" placeholder="Nomor Induk Kependudukan (opsional)" />
        </div>

        <div class="mtsn1-gtk-field">
            <label for="mtsn1_gtk_pen">Pendidikan Terakhir</label>
            <input type="text" id="mtsn1_gtk_pen" name="_pen" value="<?php echo esc_attr( $pen ); ?>" placeholder="Contoh: S1, S2, D3, SMA/MA" />
        </div>

        <div class="mtsn1-gtk-field">
            <label for="mtsn1_gtk_mas">Mulai Mengabdi</label>
            <input type="date" id="mtsn1_gtk_mas" name="_mas" value="<?php echo esc_attr( $mas ); ?>" />
        </div>

        <div class="mtsn1-gtk-field">
            <label>Jenis Kelamin</label>
            <div class="mtsn1-gtk-radio-group">
                <label>
                    <input type="radio" name="_sex" value="Laki-Laki" <?php checked( $sex, 'Laki-Laki' ); ?> />
                    Laki-Laki
                </label>
                <label>
                    <input type="radio" name="_sex" value="Perempuan" <?php checked( $sex, 'Perempuan' ); ?> />
                    Perempuan
                </label>
            </div>
        </div>

        <div class="mtsn1-gtk-field">
            <label for="mtsn1_gtk_tmpt">Tempat Lahir</label>
            <input type="text" id="mtsn1_gtk_tmpt" name="_tmpt" value="<?php echo esc_attr( $tmpt ); ?>" placeholder="Contoh: Blitar" />
        </div>

        <div class="mtsn1-gtk-field">
            <label for="mtsn1_gtk_tgl">Tanggal Lahir</label>
            <input type="date" id="mtsn1_gtk_tgl" name="_tgl" value="<?php echo esc_attr( $tgl ); ?>" />
        </div>

        <div class="mtsn1-gtk-field full">
            <label for="mtsn1_gtk_add">Alamat</label>
            <textarea id="mtsn1_gtk_add" name="_add" placeholder="Contoh: Desa Kunir, Kec. Wonodadi, Kab. Blitar"><?php echo esc_textarea( $add ); ?></textarea>
            <p class="hint">Ditampilkan pada kolom Alamat di halaman profil publik GTK.</p>
        </div>

        <div class="mtsn1-gtk-section">Kontak &amp; Media Sosial</div>

        <div class="mtsn1-gtk-field">
            <label for="mtsn1_gtk_telp">Telepon</label>
            <input type="text" id="mtsn1_gtk_telp" name="_telp" value="<?php echo esc_attr( $telp ); ?>" placeholder="Contoh: 0812xxxxxxxx" />
        </div>

        <div class="mtsn1-gtk-field">
            <label for="mtsn1_gtk_wa">WhatsApp</label>
            <input type="text" id="mtsn1_gtk_wa" name="_waguru" value="<?php echo esc_attr( $waguru ); ?>" placeholder="628xxxxxxxxxx" />
        </div>

        <div class="mtsn1-gtk-field">
            <label for="mtsn1_gtk_mail">Email</label>
            <input type="email" id="mtsn1_gtk_mail" name="_mail" value="<?php echo esc_attr( $mail ); ?>" placeholder="nama@email.com" />
        </div>

        <div class="mtsn1-gtk-field">
            <label for="mtsn1_gtk_fb">Facebook</label>
            <input type="text" id="mtsn1_gtk_fb" name="_madingfb" value="<?php echo esc_attr( $madingfb ); ?>" placeholder="https://facebook.com/..." />
        </div>

        <div class="mtsn1-gtk-field">
            <label for="mtsn1_gtk_tw">Twitter / X</label>
            <input type="text" id="mtsn1_gtk_tw" name="_madingtw" value="<?php echo esc_attr( $madingtw ); ?>" placeholder="https://x.com/..." />
        </div>

        <div class="mtsn1-gtk-field">
            <label for="mtsn1_gtk_ig">Instagram</label>
            <input type="text" id="mtsn1_gtk_ig" name="_madingig" value="<?php echo esc_attr( $madingig ); ?>" placeholder="https://instagram.com/..." />
        </div>
    </div>
    <?php
}

/**
 * 3. Simpan Metadata Biodata GTK
 */
add_action( 'save_post_gtk', 'mtsn1_save_gtk_biodata_meta', 10, 2 );
function mtsn1_save_gtk_biodata_meta( $post_id, $post ) {
    if ( ! isset( $_POST['mtsn1_gtk_biodata_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mtsn1_gtk_biodata_nonce'] ) ), 'mtsn1_gtk_biodata_save' ) ) {
        return;
    }
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( wp_is_post_revision( $post_id ) ) {
        return;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $text_fields = array(
        '_nik',
        '_nip',
        '_nuptk',
        '_pen',
        '_mas',
        '_sex',
        '_tmpt',
        '_tgl',
        '_telp',
        '_waguru',
        '_mail',
        '_madingfb',
        '_madingtw',
        '_madingig',
    );

    foreach ( $text_fields as $key ) {
        $val = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
        if ( '' !== $val ) {
            update_post_meta( $post_id, $key, $val );
        } else {
            delete_post_meta( $post_id, $key );
        }
    }

    // Alamat disimpan sebagai textarea yang dibersihkan rapi
    $alamat = isset( $_POST['_add'] ) ? sanitize_textarea_field( wp_unslash( $_POST['_add'] ) ) : '';
    if ( '' !== trim( $alamat ) ) {
        update_post_meta( $post_id, '_add', trim( $alamat ) );
    } else {
        delete_post_meta( $post_id, '_add' );
    }

    // Sinkronkan kunci legacy _email jika sebelumnya terisi
    if ( metadata_exists( 'post', $post_id, '_email' ) ) {
        $mail_val = isset( $_POST['_mail'] ) ? sanitize_text_field( wp_unslash( $_POST['_mail'] ) ) : '';
        if ( '' !== $mail_val ) {
            update_post_meta( $post_id, '_email', $mail_val );
        } else {
            delete_post_meta( $post_id, '_email' );
        }
    }
}

/**
 * 4. Tambah Kolom NIP & Alamat di Daftar Admin GTK (edit.php?post_type=gtk)
 */
add_filter( 'manage_gtk_posts_columns', 'mtsn1_gtk_admin_columns' );
function mtsn1_gtk_admin_columns( $columns ) {
    $new_columns = array();
    foreach ( $columns as $key => $label ) {
        $new_columns[ $key ] = $label;
        if ( 'title' === $key ) {
            $new_columns['mtsn1_gtk_nip']    = 'NIP';
            $new_columns['mtsn1_gtk_alamat'] = 'Alamat';
        }
    }
    return $new_columns;
}

add_action( 'manage_gtk_posts_custom_column', 'mtsn1_gtk_admin_column_content', 10, 2 );
function mtsn1_gtk_admin_column_content( $column, $post_id ) {
    if ( 'mtsn1_gtk_nip' === $column ) {
        $nip = get_post_meta( $post_id, '_nip', true );
        echo $nip ? '<code style="font-size:12px;">' . esc_html( $nip ) . '</code>' : '<span style="color:#94a3b8;">&mdash;</span>';
    } elseif ( 'mtsn1_gtk_alamat' === $column ) {
        $add = get_post_meta( $post_id, '_add', true );
        echo $add ? esc_html( $add ) : '<span style="color:#94a3b8;">&mdash;</span>';
    }
}
