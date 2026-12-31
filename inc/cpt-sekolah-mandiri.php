<?php
/**
 * MTsN 1 Blitar - Modul Mandiri Pengganti Plugin SekolahPro
 *
 * Mendaftarkan seluruh Custom Post Types (16 CPT), Taksonomi (9 Taksonomi),
 * dan Meta Box data sekolah secara mandiri, ultra-ringan, tanpa lisensi,
 * tanpa koneksi eksternal (ciuss.com), tanpa CSS/JS legacy, dan 100% kompatibel
 * dengan seluruh data, gambar, meta key, serta permalink yang sudah ada di database.
 *
 * Keamanan Transisi:
 * - Saat plugin SekolahPro masih aktif: modul ini otomatis menahan diri (zero conflict).
 * - Begitu plugin SekolahPro dinonaktifkan/dihapus: modul ini langsung mengambil alih
 *   100% menu, data, gambar, taksonomi, metabox, dan permalink secara otomatis.
 *
 * @package MTsN1_Modern
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 1. Daftarkan 16 Custom Post Types (Hanya jika belum terdaftar oleh plugin)
 */
add_action( 'init', 'mtsn1_register_standalone_cpts', 15 );
function mtsn1_register_standalone_cpts() {
    $cpts = array(
        'slider' => array(
            'name'     => 'Slide Gambar',
            'singular' => 'Slide Gambar',
            'icon'     => 'dashicons-images-alt2',
            'supports' => array( 'title', 'editor', 'thumbnail' ),
        ),
        'agenda' => array(
            'name'     => 'Agenda',
            'singular' => 'Agenda',
            'icon'     => 'dashicons-calendar-alt',
            'supports' => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
        ),
        'pengumuman' => array(
            'name'     => 'Pengumuman',
            'singular' => 'Pengumuman',
            'icon'     => 'dashicons-format-aside',
            'supports' => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
        ),
        'editorial' => array(
            'name'     => 'Editorial',
            'singular' => 'Editorial',
            'icon'     => 'dashicons-index-card',
            'supports' => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
        ),
        'blog' => array(
            'name'     => 'Blog',
            'singular' => 'Blog',
            'icon'     => 'dashicons-format-status',
            'supports' => array( 'title', 'editor', 'thumbnail', 'comments', 'author' ),
        ),
        'quotes' => array(
            'name'     => 'Quotes / Kutipan',
            'singular' => 'Quote',
            'icon'     => 'dashicons-format-chat',
            'supports' => array( 'title', 'editor' ),
        ),
        'fasilitas' => array(
            'name'     => 'Fasilitas',
            'singular' => 'Fasilitas',
            'icon'     => 'dashicons-clipboard',
            'supports' => array( 'title', 'editor', 'thumbnail' ),
        ),
        'ekskul' => array(
            'name'     => 'Ekskul',
            'singular' => 'Ekskul',
            'icon'     => 'dashicons-feedback',
            'supports' => array( 'title', 'editor', 'thumbnail' ),
        ),
        'prestasi' => array(
            'name'     => 'Prestasi',
            'singular' => 'Prestasi',
            'icon'     => 'dashicons-awards',
            'supports' => array( 'title', 'editor', 'thumbnail' ),
        ),
        'gtk' => array(
            'name'           => 'GTK',
            'singular'       => 'GTK',
            'icon'           => 'dashicons-businessman',
            'supports'       => array( 'title', 'thumbnail', 'author' ),
            'featured_image' => 'Foto GTK (300 x 400)',
        ),
        'siswa' => array(
            'name'           => 'Siswa',
            'singular'       => 'Siswa',
            'icon'           => 'dashicons-groups',
            'supports'       => array( 'title', 'thumbnail', 'editor' ),
            'featured_image' => 'Foto Siswa',
        ),
        'alumni' => array(
            'name'           => 'Alumni',
            'singular'       => 'Alumni',
            'icon'           => 'dashicons-welcome-learn-more',
            'supports'       => array( 'title', 'thumbnail', 'editor', 'author' ),
            'featured_image' => 'Foto Alumni',
        ),
        'download' => array(
            'name'     => 'Download',
            'singular' => 'File Download',
            'icon'     => 'dashicons-arrow-down-alt2',
            'supports' => array( 'title', 'editor', 'author' ),
        ),
        'galeri' => array(
            'name'     => 'Galeri',
            'singular' => 'Galeri',
            'icon'     => 'dashicons-format-gallery',
            'supports' => array( 'title', 'editor', 'thumbnail' ),
        ),
        'video' => array(
            'name'     => 'Video',
            'singular' => 'Video',
            'icon'     => 'dashicons-video-alt3',
            'supports' => array( 'title', 'editor', 'thumbnail' ),
        ),
        'materi' => array(
            'name'     => 'Materi + Tugas',
            'singular' => 'Materi + Tugas',
            'icon'     => 'dashicons-book-alt',
            'supports' => array( 'title', 'editor' ),
        ),
    );

    foreach ( $cpts as $slug => $cfg ) {
        if ( post_type_exists( $slug ) ) {
            continue;
        }

        $labels = array(
            'name'               => $cfg['name'],
            'singular_name'      => $cfg['singular'],
            'menu_name'          => $cfg['name'],
            'add_new'            => 'Tambah Baru',
            'add_new_item'       => 'Tambah ' . $cfg['singular'] . ' Baru',
            'edit_item'          => 'Edit ' . $cfg['singular'],
            'new_item'           => $cfg['singular'] . ' Baru',
            'view_item'          => 'Lihat ' . $cfg['singular'],
            'search_items'       => 'Cari ' . $cfg['name'],
            'not_found'          => 'Data tidak ditemukan',
            'not_found_in_trash' => 'Tidak ada data di Sampah',
        );

        if ( ! empty( $cfg['featured_image'] ) ) {
            $labels['featured_image'] = $cfg['featured_image'];
        }

        register_post_type(
            $slug,
            array(
                'labels'              => $labels,
                'menu_icon'           => $cfg['icon'],
                'public'              => true,
                'has_archive'         => true,
                'publicly_queryable'  => true,
                'show_ui'             => true,
                'show_in_menu'        => true,
                'show_in_rest'        => true,
                'exclude_from_search' => false,
                'capability_type'     => 'post',
                'map_meta_cap'        => true,
                'supports'            => $cfg['supports'],
                'rewrite'             => array(
                    'slug'       => $slug,
                    'with_front' => true,
                ),
            )
        );
    }
}

/**
 * 2. Daftarkan 9 Taksonomi Sekolah (Identik 100% dengan slug & data database lama)
 */
add_action( 'init', 'mtsn1_register_standalone_taxonomies', 16 );
function mtsn1_register_standalone_taxonomies() {
    $taxonomies = array(
        'blog-kat' => array(
            'label'       => 'Kategori Blog',
            'object_type' => array( 'blog' ),
            'query_var'   => true,
            'rewrite'     => array( 'slug' => 'blog-kat', 'with_front' => true ),
        ),
        'stts' => array(
            'label'       => 'Status Kepegawaian',
            'object_type' => array( 'gtk' ),
            'query_var'   => true,
            'rewrite'     => array( 'slug' => 'stts', 'with_front' => true ),
        ),
        'jab' => array(
            'label'       => 'Jabatan / Mapel',
            'object_type' => array( 'gtk' ),
            'query_var'   => true,
            'rewrite'     => array( 'slug' => 'jab', 'with_front' => true ),
        ),
        'structure' => array(
            'label'       => 'Tingkat Struktur',
            'object_type' => array( 'gtk' ),
            'query_var'   => false,
            'rewrite'     => false,
        ),
        'kelas' => array(
            'label'       => 'Kelas / Rombel',
            'object_type' => array( 'siswa' ),
            'query_var'   => true,
            'rewrite'     => array( 'slug' => 'kelas', 'with_front' => true ),
        ),
        'cat-download' => array(
            'label'       => 'Kategori Download',
            'object_type' => array( 'download' ),
            'query_var'   => true,
            'rewrite'     => array( 'slug' => 'cat-download', 'with_front' => true ),
        ),
        'type-file' => array(
            'label'       => 'Tipe File Download',
            'object_type' => array( 'download' ),
            'query_var'   => true,
            'rewrite'     => array( 'slug' => 'type-file', 'with_front' => true ),
        ),
        'tugas' => array(
            'label'       => 'Kelas Materi',
            'object_type' => array( 'materi' ),
            'query_var'   => true,
            'rewrite'     => array( 'slug' => 'tugas', 'with_front' => true ),
        ),
        'mapel' => array(
            'label'       => 'Mata Pelajaran',
            'object_type' => array( 'materi' ),
            'query_var'   => true,
            'rewrite'     => array( 'slug' => 'mapel', 'with_front' => true ),
        ),
    );

    foreach ( $taxonomies as $slug => $cfg ) {
        if ( taxonomy_exists( $slug ) ) {
            continue;
        }

        register_taxonomy(
            $slug,
            $cfg['object_type'],
            array(
                'hierarchical'      => true,
                'labels'            => array(
                    'name'          => $cfg['label'],
                    'singular_name' => $cfg['label'],
                    'menu_name'     => $cfg['label'],
                    'all_items'     => 'Semua ' . $cfg['label'],
                    'edit_item'     => 'Edit ' . $cfg['label'],
                    'update_item'   => 'Perbarui ' . $cfg['label'],
                    'add_new_item'  => 'Tambah ' . $cfg['label'] . ' Baru',
                    'new_item_name' => 'Nama ' . $cfg['label'] . ' Baru',
                    'search_items'  => 'Cari ' . $cfg['label'],
                ),
                'show_ui'           => true,
                'show_admin_column' => true,
                'show_in_rest'      => true,
                'query_var'         => $cfg['query_var'],
                'rewrite'           => $cfg['rewrite'],
            )
        );
    }
}

/**
 * 3. Pertahankan Shortcode [spasi] untuk kompatibilitas konten lama
 */
add_action( 'init', function() {
    if ( ! shortcode_exists( 'spasi' ) ) {
        add_shortcode( 'spasi', function() {
            return '<span class="spasi"></span>';
        } );
    }
}, 20 );

/**
 * 4. Flush Rewrite Rules otomatis 1x saat SekolahPro baru saja dinonaktifkan
 *    agar seluruh permalink (/gtk/, /prestasi/, /agenda/, dll.) langsung aktif tanpa 404.
 */
add_action( 'init', function() {
    if ( defined( 'SEKOLAHPRO_VERSION' ) ) {
        return;
    }
    if ( 'done' !== get_option( 'mtsn1_standalone_cpt_flushed_v1' ) ) {
        flush_rewrite_rules( false );
        update_option( 'mtsn1_standalone_cpt_flushed_v1', 'done', true );
    }
}, 99 );

/**
 * 5. META BOX MANDIRI UNTUK CPT SEKOLAH
 *    Aktif otomatis hanya ketika plugin SekolahPro sudah dinonaktifkan (zero duplicate box).
 *    Menggunakan meta key 100% sama persis dengan database lama agar data lama langsung tampil.
 */
add_action( 'add_meta_boxes', 'mtsn1_register_standalone_cpt_metaboxes', 20 );
function mtsn1_register_standalone_cpt_metaboxes() {
    if ( defined( 'SEKOLAHPRO_VERSION' ) ) {
        return;
    }

    add_meta_box( 'mtsn1_agenda_box', 'Detail Jadwal & Lokasi Agenda', 'mtsn1_render_agenda_metabox', 'agenda', 'normal', 'high' );
    add_meta_box( 'mtsn1_video_box', 'Tautan Video (YouTube / Vimeo)', 'mtsn1_render_video_metabox', 'video', 'normal', 'high' );
    add_meta_box( 'mtsn1_download_box', 'Berkas / Tautan File Download', 'mtsn1_render_download_metabox', 'download', 'normal', 'high' );
    add_meta_box( 'mtsn1_slider_box', 'Tautan Tujuan Slide (Opsional)', 'mtsn1_render_slider_metabox', 'slider', 'normal', 'high' );
    add_meta_box( 'mtsn1_siswa_box', 'Biodata Siswa', 'mtsn1_render_siswa_metabox', 'siswa', 'normal', 'high' );
    add_meta_box( 'mtsn1_alumni_box', 'Data Alumni', 'mtsn1_render_alumni_metabox', 'alumni', 'normal', 'high' );
    add_meta_box( 'mtsn1_gtk_edu_box', 'Riwayat Pendidikan GTK', 'mtsn1_render_gtk_edu_metabox', 'gtk', 'normal', 'default' );
    add_meta_box( 'mtsn1_gtk_his_box', 'Riwayat Karir & Pengalaman GTK', 'mtsn1_render_gtk_his_metabox', 'gtk', 'normal', 'default' );
    add_meta_box( 'mtsn1_materi_box', 'Jadwal Tayang Materi + Tugas', 'mtsn1_render_materi_metabox', 'materi', 'normal', 'default' );
}

/**
 * Styling ringan bersama bergaya Tailwind untuk meta box mandiri (Agenda, Video, Download, Siswa, Alumni, GTK, Materi)
 */
function mtsn1_standalone_metabox_css() {
    static $printed = false;
    if ( $printed ) {
        return;
    }
    $printed = true;
    ?>
    <style>
        .mtsn1-mb-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 18px; padding: 8px 4px 10px; }
        .mtsn1-mb-field { display: flex; flex-direction: column; gap: 6px; }
        .mtsn1-mb-field.full { grid-column: 1 / -1; }
        .mtsn1-mb-field label { font-weight: 700; font-size: 12.5px; color: #334155; letter-spacing: -0.005em; }
        .mtsn1-mb-field input[type="text"],
        .mtsn1-mb-field input[type="date"],
        .mtsn1-mb-field input[type="time"],
        .mtsn1-mb-field input[type="email"],
        .mtsn1-mb-field input[type="url"],
        .mtsn1-mb-field select,
        .mtsn1-mb-field textarea {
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
        .mtsn1-mb-field textarea { min-height: 76px; resize: vertical; }
        .mtsn1-mb-field :is(input, select, textarea):focus {
            background: #ffffff;
            border-color: #059669;
            box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.14);
            outline: none;
        }
        .mtsn1-mb-radio-row { display: flex; flex-wrap: wrap; gap: 10px; padding: 2px 0; }
        .mtsn1-mb-radio-pill {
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
        .mtsn1-mb-radio-pill:has(input:checked) {
            background: #ecfdf5;
            border-color: #059669;
            color: #065f46;
        }
        .mtsn1-mb-repeater-head {
            display: grid;
            grid-template-columns: 1fr 160px 76px;
            gap: 10px;
            padding: 0 4px 6px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
        }
        .mtsn1-mb-repeater-row {
            display: grid;
            grid-template-columns: 1fr 160px 76px;
            gap: 10px;
            margin-bottom: 10px;
            align-items: center;
        }
        .mtsn1-mb-repeater-row input[type="text"] {
            width: 100%;
            min-height: 38px;
            padding: 7px 12px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            font-size: 13px;
            color: #0f172a;
            background: #f8fafc;
            box-shadow: none;
        }
        .mtsn1-mb-repeater-row input[type="text"]:focus {
            background: #ffffff;
            border-color: #059669;
            box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.14);
            outline: none;
        }
        .mtsn1-mb-repeater-row .mtsn1-rm-row {
            height: 38px !important;
            border-radius: 10px !important;
            border-color: #fecaca !important;
            background: #fef2f2 !important;
            color: #b91c1c !important;
            font-weight: 700 !important;
            font-size: 12px !important;
        }
        .mtsn1-mb-repeater-row .mtsn1-rm-row:hover {
            background: #fee2e2 !important;
            border-color: #fca5a5 !important;
            color: #991b1b !important;
        }
        .mtsn1-mb-add-btn {
            margin-top: 4px !important;
            height: 36px !important;
            padding: 0 14px !important;
            border-radius: 10px !important;
            border-color: #a7f3d0 !important;
            background: #ecfdf5 !important;
            color: #047857 !important;
            font-weight: 700 !important;
            font-size: 12.5px !important;
        }
        .mtsn1-mb-add-btn:hover {
            background: #d1fae5 !important;
            border-color: #059669 !important;
            color: #065f46 !important;
        }
        @media (max-width: 782px) {
            .mtsn1-mb-repeater-head { display: none; }
            .mtsn1-mb-grid, .mtsn1-mb-repeater-row { grid-template-columns: 1fr; }
        }
    </style>
    <?php
}

/**
 * 5a. Agenda Metabox (_tevent, _jam, _lokasi, _roomaps, _contper, _contwa, _minus)
 */
function mtsn1_render_agenda_metabox( $post ) {
    mtsn1_standalone_metabox_css();
    wp_nonce_field( 'mtsn1_save_standalone_meta', 'mtsn1_standalone_meta_nonce' );
    $tevent  = get_post_meta( $post->ID, '_tevent', true );
    $jam     = get_post_meta( $post->ID, '_jam', true );
    $lokasi  = get_post_meta( $post->ID, '_lokasi', true );
    $roomaps = get_post_meta( $post->ID, '_roomaps', true );
    $contper = get_post_meta( $post->ID, '_contper', true );
    $contwa  = get_post_meta( $post->ID, '_contwa', true );
    ?>
    <div class="mtsn1-mb-grid">
        <div class="mtsn1-mb-field">
            <label for="mtsn1_tevent">Tanggal Kegiatan</label>
            <input type="date" id="mtsn1_tevent" name="_tevent" value="<?php echo esc_attr( $tevent ); ?>">
        </div>
        <div class="mtsn1-mb-field">
            <label for="mtsn1_jam">Waktu / Jam</label>
            <input type="time" id="mtsn1_jam" name="_jam" value="<?php echo esc_attr( $jam ); ?>">
        </div>
        <div class="mtsn1-mb-field full">
            <label for="mtsn1_lokasi">Lokasi / Tempat</label>
            <input type="text" id="mtsn1_lokasi" name="_lokasi" value="<?php echo esc_attr( $lokasi ); ?>" placeholder="Contoh: Aula MTsN 1 Blitar">
        </div>
        <div class="mtsn1-mb-field">
            <label for="mtsn1_contper">Koordinator / Narahubung</label>
            <input type="text" id="mtsn1_contper" name="_contper" value="<?php echo esc_attr( $contper ); ?>">
        </div>
        <div class="mtsn1-mb-field">
            <label for="mtsn1_contwa">Nomor WhatsApp (62...)</label>
            <input type="text" id="mtsn1_contwa" name="_contwa" value="<?php echo esc_attr( $contwa ); ?>" placeholder="628xxxxxxxxxx">
        </div>
        <div class="mtsn1-mb-field full">
            <label for="mtsn1_roomaps">Embed Google Maps (Opsional)</label>
            <textarea id="mtsn1_roomaps" name="_roomaps" rows="3"><?php echo esc_textarea( $roomaps ); ?></textarea>
        </div>
    </div>
    <?php
}

/**
 * 5b. Video Metabox (video_embed)
 */
function mtsn1_render_video_metabox( $post ) {
    mtsn1_standalone_metabox_css();
    wp_nonce_field( 'mtsn1_save_standalone_meta', 'mtsn1_standalone_meta_nonce' );
    $video_embed = get_post_meta( $post->ID, 'video_embed', true );
    if ( '' === $video_embed ) {
        $video_embed = get_post_meta( $post->ID, '_vidembed', true );
    }
    ?>
    <div class="mtsn1-mb-grid">
        <div class="mtsn1-mb-field full">
            <label for="mtsn1_video_embed">Tautan Video YouTube / Vimeo</label>
            <input type="text" id="mtsn1_video_embed" name="video_embed" value="<?php echo esc_attr( $video_embed ); ?>" placeholder="https://www.youtube.com/watch?v=...">
        </div>
    </div>
    <?php
}

/**
 * 5c. Download Metabox (podcast_file, size_file)
 */
function mtsn1_render_download_metabox( $post ) {
    mtsn1_standalone_metabox_css();
    wp_nonce_field( 'mtsn1_save_standalone_meta', 'mtsn1_standalone_meta_nonce' );
    wp_enqueue_media();
    $file_url  = get_post_meta( $post->ID, 'podcast_file', true );
    $file_size = get_post_meta( $post->ID, 'size_file', true );
    ?>
    <div class="mtsn1-mb-grid">
        <div class="mtsn1-mb-field full">
            <label for="mtsn1_podcast_file">URL File (Unggah dari Media Library atau tempel link Google Drive / dokumen eksternal)</label>
            <div style="display:flex; gap:8px;">
                <input type="text" id="mtsn1_podcast_file" name="podcast_file" value="<?php echo esc_attr( $file_url ); ?>" placeholder="https://...">
                <button type="button" id="mtsn1_pick_download_btn" class="button button-primary">Pilih / Unggah File</button>
            </div>
        </div>
        <div class="mtsn1-mb-field">
            <label for="mtsn1_size_file">Ukuran File (Opsional)</label>
            <input type="text" id="mtsn1_size_file" name="size_file" value="<?php echo esc_attr( $file_size ); ?>" placeholder="Contoh: 1.2 MB">
        </div>
    </div>
    <script>
    jQuery(function($){
        var frame;
        $('#mtsn1_pick_download_btn').on('click', function(e){
            e.preventDefault();
            if (frame) { frame.open(); return; }
            frame = wp.media({ title: 'Pilih File Download', button: { text: 'Gunakan File Ini' }, multiple: false });
            frame.on('select', function(){
                var att = frame.state().get('selection').first().toJSON();
                $('#mtsn1_podcast_file').val(att.url || '');
                if (att.filesizeHumanReadable) { $('#mtsn1_size_file').val(att.filesizeHumanReadable); }
            });
            frame.open();
        });
    });
    </script>
    <?php
}

/**
 * 5d. Slider Metabox (_extlink)
 */
function mtsn1_render_slider_metabox( $post ) {
    mtsn1_standalone_metabox_css();
    wp_nonce_field( 'mtsn1_save_standalone_meta', 'mtsn1_standalone_meta_nonce' );
    $extlink = get_post_meta( $post->ID, '_extlink', true );
    ?>
    <div class="mtsn1-mb-grid">
        <div class="mtsn1-mb-field full">
            <label for="mtsn1_extlink">Tautan Halaman / Website Tujuan saat Slide Diklik</label>
            <input type="text" id="mtsn1_extlink" name="_extlink" value="<?php echo esc_attr( $extlink ); ?>" placeholder="https://...">
        </div>
    </div>
    <?php
}

/**
 * 5e. Siswa Metabox
 */
function mtsn1_render_siswa_metabox( $post ) {
    mtsn1_standalone_metabox_css();
    wp_nonce_field( 'mtsn1_save_standalone_meta', 'mtsn1_standalone_meta_nonce' );
    $fields = array(
        '_nisn' => array( 'NISN', 'text' ),
        '_mas'  => array( 'Mulai Masuk / Tahun Ajaran', 'date' ),
        '_tmpt' => array( 'Tempat Lahir', 'text' ),
        '_tgl'  => array( 'Tanggal Lahir', 'date' ),
        '_rel'  => array( 'Agama', 'text' ),
        '_telp' => array( 'Telepon', 'text' ),
        '_mail' => array( 'Email', 'email' ),
        '_anak' => array( 'Anak Ke-', 'text' ),
        '_dari' => array( 'Dari Berapa Bersaudara', 'text' ),
        '_ayah' => array( 'Nama Ayah', 'text' ),
        '_ibu'  => array( 'Nama Ibu', 'text' ),
    );
    $sex  = get_post_meta( $post->ID, '_sex', true );
    $add  = get_post_meta( $post->ID, '_add', true );
    $almt = get_post_meta( $post->ID, '_almt', true );
    ?>
    <div class="mtsn1-mb-grid">
        <div class="mtsn1-mb-field full">
            <label>Jenis Kelamin</label>
            <div class="mtsn1-mb-radio-row">
                <label class="mtsn1-mb-radio-pill"><input type="radio" name="_sex" value="Laki-Laki" <?php checked( $sex, 'Laki-Laki' ); ?>> Laki-Laki</label>
                <label class="mtsn1-mb-radio-pill"><input type="radio" name="_sex" value="Perempuan" <?php checked( $sex, 'Perempuan' ); ?>> Perempuan</label>
            </div>
        </div>
        <?php foreach ( $fields as $k => $info ) : ?>
            <div class="mtsn1-mb-field">
                <label for="mtsn1_s<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $info[0] ); ?></label>
                <input type="<?php echo esc_attr( $info[1] ); ?>" id="mtsn1_s<?php echo esc_attr( $k ); ?>" name="<?php echo esc_attr( $k ); ?>" value="<?php echo esc_attr( get_post_meta( $post->ID, $k, true ) ); ?>">
            </div>
        <?php endforeach; ?>
        <div class="mtsn1-mb-field full">
            <label for="mtsn1_s_add">Alamat Siswa</label>
            <input type="text" id="mtsn1_s_add" name="_add" value="<?php echo esc_attr( $add ); ?>">
        </div>
        <div class="mtsn1-mb-field full">
            <label for="mtsn1_s_almt">Alamat Orang Tua</label>
            <input type="text" id="mtsn1_s_almt" name="_almt" value="<?php echo esc_attr( $almt ); ?>">
        </div>
    </div>
    <?php
}

/**
 * 5f. Alumni Metabox
 */
function mtsn1_render_alumni_metabox( $post ) {
    mtsn1_standalone_metabox_css();
    wp_nonce_field( 'mtsn1_save_standalone_meta', 'mtsn1_standalone_meta_nonce' );
    $fields = array(
        'nomerinduk'    => 'NISN / Nomor Induk',
        'kelasjurusan'  => 'Kelas / Angkatan',
        'tahunlulus'    => 'Tahun Lulus',
        'smalanjut'     => 'Melanjutkan ke SMA / MA / SMK',
        'smajurusan'    => 'Jurusan (SMA / SMK)',
        'lanjutkuliah'  => 'Perguruan Tinggi / Universitas',
        'jurusankuliah' => 'Program Studi',
        'lanjutkerja'   => 'Pekerjaan / Instansi',
        'lokasikerja'   => 'Kota / Lokasi Kerja',
        'waalumni'      => 'WhatsApp (62...)',
        'igalumni'      => 'Instagram',
        'fbalumni'      => 'Facebook',
    );
    ?>
    <div class="mtsn1-mb-grid">
        <?php foreach ( $fields as $k => $lbl ) : ?>
            <div class="mtsn1-mb-field">
                <label for="mtsn1_a_<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $lbl ); ?></label>
                <input type="text" id="mtsn1_a_<?php echo esc_attr( $k ); ?>" name="<?php echo esc_attr( $k ); ?>" value="<?php echo esc_attr( get_post_meta( $post->ID, $k, true ) ); ?>">
            </div>
        <?php endforeach; ?>
    </div>
    <?php
}

/**
 * 5g. GTK Riwayat Pendidikan (edu_guru) & Riwayat Karir (his_guru)
 */
function mtsn1_render_gtk_edu_metabox( $post ) {
    mtsn1_standalone_metabox_css();
    wp_nonce_field( 'mtsn1_save_standalone_meta', 'mtsn1_standalone_meta_nonce' );
    $items = get_post_meta( $post->ID, 'edu_guru', true );
    if ( ! is_array( $items ) || empty( $items ) ) {
        $items = array( array( 'eduname' => '', 'eduyear' => '' ) );
    }
    ?>
    <div class="mtsn1-mb-repeater-head">
        <span>Instansi / Sekolah / Perguruan Tinggi</span>
        <span>Tahun Lulus</span>
        <span></span>
    </div>
    <div id="mtsn1_edu_list">
        <?php foreach ( $items as $row ) : ?>
            <div class="mtsn1-mb-repeater-row">
                <input type="text" name="eduname[]" value="<?php echo esc_attr( $row['eduname'] ?? '' ); ?>" placeholder="Nama Sekolah / Perguruan Tinggi">
                <input type="text" name="eduyear[]" value="<?php echo esc_attr( $row['eduyear'] ?? '' ); ?>" placeholder="Tahun Lulus">
                <button type="button" class="button mtsn1-rm-row">Hapus</button>
            </div>
        <?php endforeach; ?>
    </div>
    <button type="button" class="button button-secondary mtsn1-mb-add-btn" id="mtsn1_add_edu_btn">+ Tambah Riwayat Pendidikan</button>
    <script>
    jQuery(function($){
        $('#mtsn1_add_edu_btn').on('click', function(){
            $('#mtsn1_edu_list').append('<div class="mtsn1-mb-repeater-row"><input type="text" name="eduname[]" placeholder="Nama Sekolah / Perguruan Tinggi"><input type="text" name="eduyear[]" placeholder="Tahun Lulus"><button type="button" class="button mtsn1-rm-row">Hapus</button></div>');
        });
        $('#mtsn1_edu_list').on('click', '.mtsn1-rm-row', function(){ $(this).closest('.mtsn1-mb-repeater-row').remove(); });
    });
    </script>
    <?php
}

function mtsn1_render_gtk_his_metabox( $post ) {
    mtsn1_standalone_metabox_css();
    wp_nonce_field( 'mtsn1_save_standalone_meta', 'mtsn1_standalone_meta_nonce' );
    $items = get_post_meta( $post->ID, 'his_guru', true );
    if ( ! is_array( $items ) || empty( $items ) ) {
        $items = array( array( 'hisname' => '', 'hisyear' => '' ) );
    }
    ?>
    <div class="mtsn1-mb-repeater-head">
        <span>Jabatan / Pengalaman Kerja</span>
        <span>Tahun</span>
        <span></span>
    </div>
    <div id="mtsn1_his_list">
        <?php foreach ( $items as $row ) : ?>
            <div class="mtsn1-mb-repeater-row">
                <input type="text" name="hisname[]" value="<?php echo esc_attr( $row['hisname'] ?? '' ); ?>" placeholder="Jabatan / Pengalaman Kerja">
                <input type="text" name="hisyear[]" value="<?php echo esc_attr( $row['hisyear'] ?? '' ); ?>" placeholder="Tahun">
                <button type="button" class="button mtsn1-rm-row">Hapus</button>
            </div>
        <?php endforeach; ?>
    </div>
    <button type="button" class="button button-secondary mtsn1-mb-add-btn" id="mtsn1_add_his_btn">+ Tambah Riwayat Karir</button>
    <script>
    jQuery(function($){
        $('#mtsn1_add_his_btn').on('click', function(){
            $('#mtsn1_his_list').append('<div class="mtsn1-mb-repeater-row"><input type="text" name="hisname[]" placeholder="Jabatan / Pengalaman Kerja"><input type="text" name="hisyear[]" placeholder="Tahun"><button type="button" class="button mtsn1-rm-row">Hapus</button></div>');
        });
        $('#mtsn1_his_list').on('click', '.mtsn1-rm-row', function(){ $(this).closest('.mtsn1-mb-repeater-row').remove(); });
    });
    </script>
    <?php
}

/**
 * 5h. Materi + Tugas Metabox (matdate, mattime, showdate, showtime)
 */
function mtsn1_render_materi_metabox( $post ) {
    mtsn1_standalone_metabox_css();
    wp_nonce_field( 'mtsn1_save_standalone_meta', 'mtsn1_standalone_meta_nonce' );
    ?>
    <div class="mtsn1-mb-grid">
        <div class="mtsn1-mb-field">
            <label for="mtsn1_matdate">Tanggal Batas Tayang</label>
            <input type="date" id="mtsn1_matdate" name="matdate" value="<?php echo esc_attr( get_post_meta( $post->ID, 'matdate', true ) ); ?>">
        </div>
        <div class="mtsn1-mb-field">
            <label for="mtsn1_mattime">Jam Batas Tayang</label>
            <input type="time" id="mtsn1_mattime" name="mattime" value="<?php echo esc_attr( get_post_meta( $post->ID, 'mattime', true ) ); ?>">
        </div>
        <div class="mtsn1-mb-field">
            <label for="mtsn1_showdate">Tanggal Tampil Kembali</label>
            <input type="date" id="mtsn1_showdate" name="showdate" value="<?php echo esc_attr( get_post_meta( $post->ID, 'showdate', true ) ); ?>">
        </div>
        <div class="mtsn1-mb-field">
            <label for="mtsn1_showtime">Jam Tampil Kembali</label>
            <input type="time" id="mtsn1_showtime" name="showtime" value="<?php echo esc_attr( get_post_meta( $post->ID, 'showtime', true ) ); ?>">
        </div>
    </div>
    <?php
}

/**
 * 6. Simpan Semua Metadata CPT Mandiri (Hanya aktif jika SekolahPro sudah nonaktif)
 */
add_action( 'save_post', 'mtsn1_save_standalone_cpt_meta', 10, 2 );
function mtsn1_save_standalone_cpt_meta( $post_id, $post ) {
    if ( defined( 'SEKOLAHPRO_VERSION' ) ) {
        return;
    }
    if ( ! isset( $_POST['mtsn1_standalone_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mtsn1_standalone_meta_nonce'] ) ), 'mtsn1_save_standalone_meta' ) ) {
        return;
    }
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $save_text = function( $keys ) use ( $post_id ) {
        foreach ( $keys as $key ) {
            if ( ! array_key_exists( $key, $_POST ) ) {
                continue;
            }
            $val = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
            if ( '' !== $val ) {
                update_post_meta( $post_id, $key, $val );
            } else {
                delete_post_meta( $post_id, $key );
            }
        }
    };

    switch ( $post->post_type ) {
        case 'agenda':
            $save_text( array( '_tevent', '_jam', '_lokasi', '_contper', '_contwa' ) );
            if ( isset( $_POST['_roomaps'] ) ) {
                $maps = trim( wp_unslash( $_POST['_roomaps'] ) );
                if ( '' !== $maps ) {
                    update_post_meta( $post_id, '_roomaps', $maps );
                } else {
                    delete_post_meta( $post_id, '_roomaps' );
                }
            }
            $tevent = sanitize_text_field( wp_unslash( $_POST['_tevent'] ?? '' ) );
            $jam    = sanitize_text_field( wp_unslash( $_POST['_jam'] ?? '' ) );
            if ( '' !== $tevent ) {
                $ts = strtotime( trim( $tevent . ' ' . $jam ) );
                if ( $ts ) {
                    update_post_meta( $post_id, '_minus', $ts );
                }
            }
            break;

        case 'video':
            $save_text( array( 'video_embed' ) );
            break;

        case 'download':
            $save_text( array( 'podcast_file', 'size_file' ) );
            break;

        case 'slider':
            $save_text( array( '_extlink' ) );
            break;

        case 'siswa':
            $save_text( array( '_mas', '_nisn', '_sex', '_tmpt', '_tgl', '_rel', '_add', '_telp', '_mail', '_anak', '_dari', '_ayah', '_ibu', '_almt' ) );
            break;

        case 'alumni':
            $save_text( array( 'nomerinduk', 'kelasjurusan', 'tahunlulus', 'smplanjut', 'smalanjut', 'smajurusan', 'lanjutkuliah', 'jurusankuliah', 'lanjutkerja', 'lokasikerja', 'waalumni', 'fbalumni', 'twalumni', 'igalumni' ) );
            break;

        case 'gtk':
            if ( isset( $_POST['eduname'] ) && is_array( $_POST['eduname'] ) ) {
                $names = wp_unslash( $_POST['eduname'] );
                $years = isset( $_POST['eduyear'] ) && is_array( $_POST['eduyear'] ) ? wp_unslash( $_POST['eduyear'] ) : array();
                $clean = array();
                foreach ( $names as $i => $nm ) {
                    $nm = sanitize_text_field( $nm );
                    $yr = isset( $years[ $i ] ) ? sanitize_text_field( $years[ $i ] ) : '';
                    if ( '' !== $nm ) {
                        $clean[] = array( 'eduname' => $nm, 'eduyear' => $yr );
                    }
                }
                if ( ! empty( $clean ) ) {
                    update_post_meta( $post_id, 'edu_guru', $clean );
                } else {
                    delete_post_meta( $post_id, 'edu_guru' );
                }
            }
            if ( isset( $_POST['hisname'] ) && is_array( $_POST['hisname'] ) ) {
                $names = wp_unslash( $_POST['hisname'] );
                $years = isset( $_POST['hisyear'] ) && is_array( $_POST['hisyear'] ) ? wp_unslash( $_POST['hisyear'] ) : array();
                $clean = array();
                foreach ( $names as $i => $nm ) {
                    $nm = sanitize_text_field( $nm );
                    $yr = isset( $years[ $i ] ) ? sanitize_text_field( $years[ $i ] ) : '';
                    if ( '' !== $nm ) {
                        $clean[] = array( 'hisname' => $nm, 'hisyear' => $yr );
                    }
                }
                if ( ! empty( $clean ) ) {
                    update_post_meta( $post_id, 'his_guru', $clean );
                } else {
                    delete_post_meta( $post_id, 'his_guru' );
                }
            }
            break;

        case 'materi':
            $save_text( array( 'matdate', 'mattime', 'showdate', 'showtime' ) );
            break;
    }
}
