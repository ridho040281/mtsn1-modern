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
 * 1. Hapus Meta Box Biodata bawaan plugin SekolahPro + hapus editor besar khusus GTK
 *    agar layar Edit GTK langsung menampilkan Nama GTK & form Biodata tanpa kertas kosong.
 */
add_action( 'init', function() {
    if ( post_type_exists( 'gtk' ) ) {
        remove_post_type_support( 'gtk', 'editor' );
    }
}, 99 );

add_filter( 'enter_title_here', function( $placeholder, $post ) {
    if ( $post && 'gtk' === $post->post_type ) {
        return 'Masukkan Nama Lengkap & Gelar GTK (contoh: Drs. H. Ahmad, M.Pd.I)';
    }
    return $placeholder;
}, 10, 2 );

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
            gap: 16px 20px;
            padding: 10px 6px 12px;
        }
        .mtsn1-gtk-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .mtsn1-gtk-field.full {
            grid-column: 1 / -1;
        }
        .mtsn1-gtk-field label {
            font-weight: 700;
            font-size: 12.5px;
            color: #334155;
            letter-spacing: -0.005em;
        }
        .mtsn1-gtk-field input[type="text"],
        .mtsn1-gtk-field input[type="date"],
        .mtsn1-gtk-field input[type="email"],
        .mtsn1-gtk-field textarea {
            width: 100%;
            min-height: 40px;
            padding: 8px 12px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            font-size: 13px;
            color: #0f172a;
            background: #f8fafc;
            box-shadow: none;
            transition: border-color 0.14s ease, background-color 0.14s ease, box-shadow 0.14s ease;
        }
        .mtsn1-gtk-field input:focus,
        .mtsn1-gtk-field textarea:focus {
            background: #ffffff;
            border-color: #059669;
            box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.14);
            outline: none;
        }
        .mtsn1-gtk-field textarea {
            min-height: 76px;
            resize: vertical;
        }
        .mtsn1-gtk-field .hint {
            font-size: 11.5px;
            color: #64748b;
            margin: 0;
        }
        .mtsn1-gtk-radio-group {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            padding: 0;
        }
        .mtsn1-gtk-radio-group label {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 14px;
            border-radius: 10px;
            border: 1.5px solid #cbd5e1;
            background: #f8fafc;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
            transition: all 0.14s ease;
        }
        .mtsn1-gtk-radio-group label:has(input:checked) {
            background: #ecfdf5;
            border-color: #059669;
            color: #065f46;
        }
        .mtsn1-gtk-section {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 8px 0 0;
            padding: 12px 0 4px;
            border-top: 1px solid #e2e8f0;
            font-size: 11.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #047857;
        }
        .mtsn1-gtk-section:first-child {
            margin-top: 0;
            padding-top: 0;
            border-top: 0;
        }
        .mtsn1-gtk-section::before {
            content: '';
            width: 8px;
            height: 8px;
            border-radius: 9999px;
            background: #10b981;
            box-shadow: 0 0 0 3px #d1fae5;
            flex-shrink: 0;
        }
        @media (max-width: 782px) {
            .mtsn1-gtk-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="mtsn1-gtk-grid">
        <div class="mtsn1-gtk-section">Identitas Kepegawaian &amp; Data Pribadi</div>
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

/**
 * 5. Normalisasi Nama Inti GTK untuk Pencocokan NIP yang Akurat
 *    Menghapus gelar depan/belakang, tanda petik/backtick, dan variasi spasi/titik
 *    agar perbedaan penulisan kecil (misal "Hj.", "S.Pd." vs "M.Pd", backtick vs apostrof)
 *    tetap cocok tanpa salah sasaran ke orang lain.
 */
function mtsn1_normalize_gtk_core_name( $raw ) {
    $name = html_entity_decode( (string) $raw, ENT_QUOTES, 'UTF-8' );
    $name = mb_strtolower( trim( $name ), 'UTF-8' );

    // Samakan & hapus karakter petik / backtick (Rofi`ah, Rofi’Ah, A'maliah, Nadi`In, Nisa')
    $name = str_replace( array( "'", "`", "’", "‘", "´", "ʻ" ), '', $name );

    // Potong gelar belakang setelah koma pertama (jika ada)
    if ( strpos( $name, ',' ) !== false ) {
        $parts = explode( ',', $name, 2 );
        $name  = trim( $parts[0] );
    }

    // Hapus gelar belakang yang tidak diawali koma (misal: "Dewi Maria Ulva S.Pd", "Eka Gusstiyani S.SI", "Yuriati SS")
    $suffix_pattern = '/(?:\s+|\.)(?:s\.?\s*pd\.?\s*i?|s\.?\s*ag|s\.?\s*si|s\.?\s*s|ss|s\.?\s*e|se|s\.?\s*kom|s\.?\s*hum|s\.?\s*ip|s\.?\s*sos|s\.?\s*t|m\.?\s*pd\.?\s*i?|m\.?\s*m|m\.?\s*si|a\.?\s*md\.?\s*kep)\.?\s*$/u';
    for ( $i = 0; $i < 3; $i++ ) {
        $cleaned = preg_replace( $suffix_pattern, '', $name );
        if ( $cleaned === $name ) {
            break;
        }
        $name = trim( $cleaned );
    }

    // Hapus gelar/sapaan depan berulang (Drs., Dra., Dr., H., Hj., KH., Prof.)
    $prefix_pattern = '/^(?:prof|drs|dra|dr|kh|hj|h)\.?\s+/u';
    for ( $i = 0; $i < 4; $i++ ) {
        $cleaned = preg_replace( $prefix_pattern, '', $name );
        if ( $cleaned === $name ) {
            break;
        }
        $name = trim( $cleaned );
    }

    // Bersihkan tanda baca & rapikan spasi
    $name = preg_replace( '/[.,\-_]+/', ' ', $name );
    $name = preg_replace( '/\s+/', ' ', trim( $name ) );

    // Alias resmi untuk perbedaan ejaan/singkatan yang sudah terverifikasi
    $aliases = array(
        'achamad saechoni'      => 'achmad saechoni',
        'mainar amalia sasmita' => 'mainar amalia s',
        'wahyu endang lestari'  => 'wahyu endang l',
    );
    if ( isset( $aliases[ $name ] ) ) {
        $name = $aliases[ $name ];
    }

    return $name;
}

/**
 * 6. Sinkronisasi Otomatis NIP GTK Berdasarkan Daftar Resmi (Jalan 1x Otomatis Saat Deploy)
 *    - Hanya mengisi/memperbarui _nip pada GTK yang namanya cocok di website.
 *    - Jika nama di website tidak ada di daftar -> dilewati (tidak diubah).
 *    - Jika nama di daftar tidak ada di website -> dilewati (tidak membuat data baru).
 *    - Dapat dipicu ulang secara manual oleh admin lewat parameter ?mtsn1_sync_gtk_nip=1.
 */
function mtsn1_run_gtk_nip_sync() {
    $daftar_nip = array(
        'Awang Mahaja, S.Pd.'               => '196610262007011017',
        'Cholidya Noor Rahmadina, S.S'      => '20514655194002',
        'Dewi Maria Ulva, M.Pd'             => '197803112005012003',
        'Dhaniar Kumala Dewi, S.Pd'         => '198806192023212038',
        'Dra. Atnawati'                     => '196612011998032001',
        'Dra. Hj. Rofi’Ah, M.Pd.I'          => '196808172003122001',
        'Dra. Ukhti Karomah'                => '196708072007012038',
        'Drs. Achmad Saechoni, M.M'         => '196707041998031002',
        'Drs. Agus Syaifudin'               => '196808161998031001',
        'Drs. Dwi Santoso, M.Si'            => '196712271997031009',
        'Drs. Matroni, M.Pd'                => '196608221998031001',
        'Drs. Mikwan Umami, M.M'            => '196608092005011001',
        'Drs. Sihabbudin'                   => '196804061997031001',
        'Eny Fahliyah, M.Pd'                => '198103072005012003',
        'Fajar Cahyono, S.Pd'               => '198807102019031001',
        'Fatkul Aspar, S.Pd.I'              => '197501242007101001',
        "Fitria Zahrotun Nisa', S.Pd"       => '1997071213242345',
        'Happy Nur Firdausi, S.Pd'          => '198901242019032009',
        'Iis Nadi`In Nuha, S.Pd.I'          => '198011032023212012',
        'Imam Masrukin, M.Pd'               => '197510172007101003',
        'Irma Noor Ilmi, S.Pd'              => '199106142025212006',
        'Irnada Al Anati, S.Pd'             => '20514655189005',
        'Isnaini Fauziyah, S.Pd'            => '199602122023212034',
        'Ita Pradita, SE, M.Pd.I'           => '197807222007102003',
        'Iva Asmaul Khusna, S.Pd'           => '198907142023212053',
        'Khoirul A`maliah, S.Pd.I'          => '198405012019032010',
        'Khoirul Anam, S.Pd'                => '197506172024211004',
        'Khoirul Anwar, M.Pd'               => '198210082011011007',
        'Khoirul Mutaqin, S.Pd.I'           => '198004082023211008',
        'Lia Muafiqul Anjani, S.Pd'         => '199310152025052009',
        'Lilik Wahyuningati, S.Pd'          => '197304302005012001',
        'Mainar Amalia S., S.Pd'            => '199705132023212020',
        "Mali'is Suroya, S.Pd"              => '198506022023212039',
        'Miftahurroifah, S.Ag'              => '197202102006042029',
        'Miqdarur Ridho, S.Pd.I'            => '198104022023211010',
        'Misbahudin, S.Pd'                  => '197711012007101006',
        'Mohamad Jamil, S.Pd.'              => '196811051994031002',
        'Munawaroh, S.Ag'                   => '197410042007102003',
        'Nada Firmana, M.Pd'                => '197805252007101001',
        'Nila Yafie, S.Pd.'                 => '199205302025052004',
        'Nina Nur Aini, S.Pd.'              => '199308022025052001',
        'Nisma Rifqotun Nukma, S.Pd'        => '1997071213242344',
        'Nova Dwi Wahyuni, S.Pd'            => '198911072025212020',
        'Nurul Faridha, S.Pd'               => '197005191997032008',
        'Nuzuli Rohmah, S.Pd'               => '200011052025052008',
        'Peni Yuliana, S.Pd'                => '199707112025212011',
        'Samsuri, S.Ag., M.Pd.I'            => '196908292005011002',
        'Santi Finalia, S.Si'               => '198409092025212013',
        'Setyowati, S.Pd'                   => '196905252023212005',
        'Siti Afidatul Karomah, S.Pd'       => '199904082025052006',
        'Siti Khodijah, S.Pd'               => '196607231994122002',
        'Siti Nining Khoirun Nisa, S.Pd'    => '199604032019032016',
        'Suci Lestari, S.Pd.'               => '197802142005012006',
        'Sugeng Widodo, S.Ag'               => '197407052007011048',
        'Sulistiyowati, S.Pd'               => '197107032005012003',
        'Umi Masyitoh, S.Pd'                => '197106102007102001',
        'Wahyu Endang L., S.Pd.'            => '199002122025212011',
        'Wijiatin, S.Pd.'                   => '198310102023212035',
        'Yuriati, S.Si'                     => '198306062025212015',
        'Zulfatul Hana, S.E.'               => '197304102025212014',
    );

    $map = array();
    foreach ( $daftar_nip as $label => $nip ) {
        $core = mtsn1_normalize_gtk_core_name( $label );
        if ( '' !== $core ) {
            $map[ $core ] = array(
                'label' => $label,
                'nip'   => $nip,
            );
        }
    }

    $gtk_posts = get_posts( array(
        'post_type'      => 'gtk',
        'posts_per_page' => -1,
        'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
    ) );

    $updated   = array();
    $unchanged = array();
    $matched   = array();

    foreach ( $gtk_posts as $post ) {
        $core = mtsn1_normalize_gtk_core_name( $post->post_title );
        if ( ! isset( $map[ $core ] ) ) {
            continue;
        }

        $target_nip   = $map[ $core ]['nip'];
        $current_nip  = trim( (string) get_post_meta( $post->ID, '_nip', true ) );
        $matched[ $core ] = true;

        if ( $current_nip !== $target_nip ) {
            update_post_meta( $post->ID, '_nip', $target_nip );
            $updated[] = array(
                'id'    => $post->ID,
                'title' => $post->post_title,
                'old'   => $current_nip,
                'new'   => $target_nip,
            );
        } else {
            $unchanged[] = array(
                'id'    => $post->ID,
                'title' => $post->post_title,
                'nip'   => $target_nip,
            );
        }
    }

    $not_in_web = array();
    foreach ( $map as $core => $info ) {
        if ( ! isset( $matched[ $core ] ) ) {
            $not_in_web[] = $info['label'];
        }
    }

    update_option( 'mtsn1_gtk_nip_sync_version', 'v1_20261217', false );

    if ( ! empty( $updated ) && function_exists( 'do_action' ) ) {
        do_action( 'litespeed_purge_all' );
    }

    return array(
        'updated'    => $updated,
        'unchanged'  => $unchanged,
        'not_in_web' => $not_in_web,
    );
}

add_action( 'init', 'mtsn1_maybe_auto_sync_gtk_nip', 25 );
function mtsn1_maybe_auto_sync_gtk_nip() {
    $force = isset( $_GET['mtsn1_sync_gtk_nip'] ) && current_user_can( 'manage_options' );
    if ( ! $force && 'v1_20261217' === get_option( 'mtsn1_gtk_nip_sync_version' ) ) {
        return;
    }
    mtsn1_run_gtk_nip_sync();
}

