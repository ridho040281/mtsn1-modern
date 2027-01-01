<?php
/**
 * Pengaturan Metadata & Meta Box Peraih Prestasi untuk Post Type Prestasi
 * Memudahkan Admin untuk melihat dan mengedit nama peraih prestasi serta tingkat kejuaraan
 * langsung dari halaman editor maupun daftar postingan Prestasi di WP-Admin.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 0. Daftarkan Meta ke REST API untuk Gutenberg & Hapus Metabox Bentrok dari Plugin
 */
add_action( 'init', 'mtsn1_register_prestasi_meta_rest', 10 );
function mtsn1_register_prestasi_meta_rest() {
    register_post_meta( 'prestasi', '_peraih', array(
        'show_in_rest'  => true,
        'single'        => true,
        'type'          => 'string',
        'auth_callback' => function() { return current_user_can( 'edit_posts' ); }
    ) );
    register_post_meta( 'prestasi', '_nama_siswa', array(
        'show_in_rest'  => true,
        'single'        => true,
        'type'          => 'string',
        'auth_callback' => function() { return current_user_can( 'edit_posts' ); }
    ) );
    register_post_meta( 'prestasi', '_tingkat', array(
        'show_in_rest'  => true,
        'single'        => true,
        'type'          => 'string',
        'auth_callback' => function() { return current_user_can( 'edit_posts' ); }
    ) );

    // Hapus hook save_post dari plugin sekolahpro agar tidak menimpa data menjadi kosong
    remove_action( 'save_post', 'pres_meta', 1 );
}

// Hapus metabox duplikat lama dari plugin sekolahpro (Achiever / presstutorial)
add_action( 'add_meta_boxes', 'mtsn1_remove_conflicting_prestasi_metaboxes', 999 );
function mtsn1_remove_conflicting_prestasi_metaboxes() {
    remove_meta_box( 'sch_pres', 'prestasi', 'normal' );
    remove_meta_box( 'presstutorial', 'prestasi', 'normal' );
}

/**
 * 1. Tambahkan Meta Box di Editor Postingan Prestasi
 */
add_action( 'add_meta_boxes', 'mtsn1_add_prestasi_meta_box' );
function mtsn1_add_prestasi_meta_box() {
    add_meta_box(
        'mtsn1_prestasi_detail_box',
        '🏆 Detail Peraih Prestasi & Tingkat Kejuaraan',
        'mtsn1_render_prestasi_meta_box',
        'prestasi',
        'normal',
        'high'
    );
}

function mtsn1_render_prestasi_meta_box( $post ) {
    wp_nonce_field( 'mtsn1_prestasi_nonce_action', 'mtsn1_prestasi_nonce' );

    $peraih = get_post_meta( $post->ID, '_peraih', true );
    if ( empty( $peraih ) ) {
        $peraih = get_post_meta( $post->ID, '_nama_siswa', true );
    }
    if ( empty( $peraih ) ) {
        $peraih = get_post_meta( $post->ID, 'peraih', true );
    }

    $tingkat = get_post_meta( $post->ID, '_tingkat', true );
    if ( empty( $tingkat ) ) {
        $tingkat = 'Kabupaten/Kota';
    }

    $daftar_tingkat = [
        'Kecamatan'      => 'Tingkat Kecamatan',
        'Kabupaten/Kota' => 'Tingkat Kabupaten / Kota',
        'Karesidenan'    => 'Tingkat Karesidenan',
        'Provinsi'       => 'Tingkat Provinsi',
        'Nasional'       => 'Tingkat Nasional',
        'Internasional'  => 'Tingkat Internasional',
    ];
    ?>
    <div style="display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(240px, 1fr); gap: 16px 20px; padding: 10px 6px 12px; align-items: start;">
        <div>
            <label for="mtsn1_peraih_prestasi" style="font-weight: 700; font-size: 12.5px; display: block; margin-bottom: 6px; color: #334155;">
                Nama Siswa / Tim Peraih Prestasi
            </label>
            <input type="text" 
                   id="mtsn1_peraih_prestasi" 
                   name="mtsn1_peraih" 
                   value="<?php echo esc_attr( $peraih ); ?>" 
                   placeholder="Contoh: Ihabillah Akmal Ramadhani / Tim Robotik MTsN 1 Blitar" 
                   style="width: 100%; min-height: 40px; padding: 8px 12px; font-size: 13.5px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-weight: 600; color: #0f172a; background: #f8fafc;">
            <input type="hidden" name="_peraih" value="<?php echo esc_attr( $peraih ); ?>" id="hidden_peraih_sync">
            <p style="color: #64748b; font-size: 11.5px; margin: 6px 0 0;">
                Otomatis tampil pada kartu prestasi beranda, halaman detail, dan tabel Rekap Prestasi.
            </p>
        </div>

        <div>
            <label for="mtsn1_tingkat_prestasi" style="font-weight: 700; font-size: 12.5px; display: block; margin-bottom: 6px; color: #334155;">
                Tingkat Kejuaraan
            </label>
            <select id="mtsn1_tingkat_prestasi" 
                    name="mtsn1_tingkat" 
                    style="width: 100%; min-height: 40px; padding: 8px 12px; font-size: 13px; font-weight: 600; border: 1.5px solid #cbd5e1; border-radius: 10px; color: #0f172a; background: #f8fafc;">
                <?php foreach ( $daftar_tingkat as $key => $label ) : ?>
                    <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $tingkat, $key ); ?>>
                        <?php echo esc_html( $label ); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <?php
    $ai_nonce    = wp_create_nonce( 'mtsn1_scan_flyer_ai_nonce' );
    $ig_settings = function_exists( 'mtsn1_get_ig_sync_settings' ) ? mtsn1_get_ig_sync_settings() : array();
    $has_ai_key  = ! empty( $ig_settings['ai_api_key'] );
    $ig_sync_url = admin_url( 'edit.php?post_type=prestasi&page=mtsn1-ig-sync' );
    ?>
    <div style="margin: 4px 6px 6px; padding: 12px 14px; background: #f0fdf4; border: 1px dashed #86efac; border-radius: 10px;">
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;">
            <div>
                <div style="font-weight: 700; font-size: 12.5px; color: #166534;">
                    🤖 Pembaca Flyer Otomatis (Gemini AI Vision)
                </div>
                <div style="font-size: 11.5px; color: #15803d; margin-top: 2px;">
                    Klik tombol di samping untuk membaca Nama Siswa, semua Juara (termasuk 1 anak 2 juara), &amp; Tingkat Kejuaraan langsung dari Gambar Unggulan flyer.
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <button type="button" id="mtsn1_scan_flyer_ai_btn" class="button button-secondary" style="font-weight: 700; border-color: #16a34a; color: #15803d; background: #ffffff;">
                    🤖 Baca Info dari Gambar Flyer (AI)
                </button>
                <?php if ( ! $has_ai_key ) : ?>
                    <a href="<?php echo esc_url( $ig_sync_url ); ?>" style="font-size: 11.5px; color: #b45309; font-weight: 600; text-decoration: underline;">
                        Isi Gemini API Key &rarr;
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <div id="mtsn1_scan_ai_status" style="display: none; margin-top: 10px; padding: 10px 12px; border-radius: 8px; font-size: 12px; background: #ffffff; border: 1px solid #cbd5e1;"></div>
    </div>

    <script>
    (function() {
        var inp = document.getElementById('mtsn1_peraih_prestasi');
        var hid = document.getElementById('hidden_peraih_sync');
        if (inp && hid) {
            inp.addEventListener('input', function() {
                hid.value = this.value;
            });
        }

        var btn = document.getElementById('mtsn1_scan_flyer_ai_btn');
        var statusBox = document.getElementById('mtsn1_scan_ai_status');
        if (!btn || !statusBox) {
            return;
        }

        var getEditorTitle = function() {
            if (window.wp && window.wp.data && window.wp.data.select && window.wp.data.select('core/editor')) {
                return window.wp.data.select('core/editor').getEditedPostAttribute('title') || '';
            }
            var classicTitle = document.getElementById('title');
            return classicTitle ? (classicTitle.value || '') : '';
        };

        var applyEditorTitle = function(newTitle) {
            if (!newTitle) {
                return;
            }
            if (window.wp && window.wp.data && window.wp.data.dispatch && window.wp.data.dispatch('core/editor')) {
                window.wp.data.dispatch('core/editor').editPost({ title: newTitle });
            }
            var classicTitle = document.getElementById('title');
            if (classicTitle) {
                classicTitle.value = newTitle;
                classicTitle.dispatchEvent(new Event('input', { bubbles: true }));
                classicTitle.dispatchEvent(new Event('change', { bubbles: true }));
                var promptText = document.getElementById('title-prompt-text');
                if (promptText) {
                    promptText.classList.add('screen-reader-text');
                }
            }
        };

        var getThumbnailId = function() {
            if (window.wp && window.wp.data && window.wp.data.select && window.wp.data.select('core/editor')) {
                var fm = window.wp.data.select('core/editor').getEditedPostAttribute('featured_media');
                if (fm && parseInt(fm, 10) > 0) {
                    return parseInt(fm, 10);
                }
            }
            var classicThumb = document.getElementById('_thumbnail_id');
            if (classicThumb && parseInt(classicThumb.value, 10) > 0) {
                return parseInt(classicThumb.value, 10);
            }
            return 0;
        };

        var getCaptionHint = function() {
            var content = '';
            if (window.wp && window.wp.data && window.wp.data.select && window.wp.data.select('core/editor')) {
                content = window.wp.data.select('core/editor').getEditedPostAttribute('content') || '';
            } else {
                var classicContent = document.getElementById('content');
                if (classicContent) {
                    content = classicContent.value || '';
                }
            }
            return (getEditorTitle() + '\n' + content).trim();
        };

        var showStatusMessage = function(isError, titleText) {
            statusBox.style.display = 'block';
            statusBox.style.borderColor = isError ? '#fca5a5' : '#86efac';
            statusBox.style.background = isError ? '#fef2f2' : '#ffffff';
            statusBox.style.color = isError ? '#991b1b' : '#0f172a';
            statusBox.textContent = '';
            var strong = document.createElement('div');
            strong.style.fontWeight = '700';
            strong.textContent = titleText;
            statusBox.appendChild(strong);
            return strong;
        };

        btn.addEventListener('click', function() {
            var postId = <?php echo (int) $post->ID; ?>;
            var thumbId = getThumbnailId();
            var captionHint = getCaptionHint();
            var endpoint = (typeof ajaxurl !== 'undefined' && ajaxurl) ? ajaxurl : '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>';

            btn.disabled = true;
            var originalLabel = btn.textContent;
            btn.textContent = '⏳ Membaca gambar flyer...';
            showStatusMessage(false, '⏳ Menghubungi Gemini AI Vision untuk membaca flyer...');

            var body = new URLSearchParams();
            body.append('action', 'mtsn1_scan_prestasi_flyer_ai');
            body.append('nonce', '<?php echo esc_js( $ai_nonce ); ?>');
            body.append('post_id', String(postId));
            body.append('thumbnail_id', String(thumbId));
            body.append('caption', captionHint);

            fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                body: body.toString()
            })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                btn.disabled = false;
                btn.textContent = originalLabel;

                if (!res || !res.success || !res.data) {
                    var errMsg = (res && res.data && res.data.message) ? res.data.message : 'Gagal menganalisis flyer.';
                    showStatusMessage(true, '❌ ' + errMsg);
                    if (!<?php echo $has_ai_key ? 'true' : 'false'; ?>) {
                        var link = document.createElement('a');
                        link.href = '<?php echo esc_url( $ig_sync_url ); ?>';
                        link.style.display = 'inline-block';
                        link.style.marginTop = '6px';
                        link.style.fontWeight = '700';
                        link.textContent = 'Buka Pengaturan Sinkronisasi IG untuk mengisi Gemini API Key →';
                        statusBox.appendChild(link);
                    }
                    return;
                }

                var d = res.data;
                if (d.peraih && inp) {
                    inp.value = d.peraih;
                    if (hid) {
                        hid.value = d.peraih;
                    }
                    inp.dispatchEvent(new Event('input', { bubbles: true }));
                }

                var tingkatSelect = document.getElementById('mtsn1_tingkat_prestasi');
                if (d.tingkat && tingkatSelect) {
                    tingkatSelect.value = d.tingkat;
                    tingkatSelect.dispatchEvent(new Event('change', { bubbles: true }));
                }

                showStatusMessage(false, '✅ Flyer berhasil dibaca AI (' + (d.model || 'Gemini Flash') + ')' + (d.tingkat ? ' — Tingkat: ' + d.tingkat : ''));

                if (Array.isArray(d.achievements) && d.achievements.length > 0) {
                    var ul = document.createElement('ul');
                    ul.style.margin = '6px 0 8px 18px';
                    ul.style.listStyleType = 'disc';
                    d.achievements.forEach(function(it) {
                        var li = document.createElement('li');
                        li.style.marginBottom = '3px';
                        li.textContent = (it.title || ((it.peringkat || '') + ' ' + (it.cabang || ''))) + (it.peraih ? ' — Peraih: ' + it.peraih : '');
                        ul.appendChild(li);
                    });
                    statusBox.appendChild(ul);
                    if (d.achievements.length > 1) {
                        var note = document.createElement('div');
                        note.style.fontSize = '11.5px';
                        note.style.color = '#0369a1';
                        note.style.marginBottom = '6px';
                        note.textContent = 'ℹ️ Terdeteksi ' + d.achievements.length + ' juara pada flyer ini. Saat disimpan dengan judul gabungan, kartu website otomatis menampilkan multi-badge juara.';
                        statusBox.appendChild(note);
                    }
                }

                if (d.suggested_title) {
                    var currentTitle = getEditorTitle().trim();
                    var isGenericTitle = !currentTitle || /^auto draft$/i.test(currentTitle) || /^selamat\s*(?:&|dan)\s*sukses[\s!.,-]*$/i.test(currentTitle);

                    var titleRow = document.createElement('div');
                    titleRow.style.display = 'flex';
                    titleRow.style.flexWrap = 'wrap';
                    titleRow.style.alignItems = 'center';
                    titleRow.style.gap = '8px';
                    titleRow.style.paddingTop = '6px';
                    titleRow.style.borderTop = '1px solid #e2e8f0';

                    var labelSpan = document.createElement('span');
                    labelSpan.style.fontWeight = '600';

                    if (isGenericTitle) {
                        applyEditorTitle(d.suggested_title);
                        labelSpan.style.color = '#15803d';
                        labelSpan.textContent = '✨ Judul otomatis diisi: "' + d.suggested_title + '" (klik Update/Publish untuk menyimpan)';
                        titleRow.appendChild(labelSpan);
                    } else {
                        labelSpan.textContent = 'Saran Judul: "' + d.suggested_title + '"';
                        var applyBtn = document.createElement('button');
                        applyBtn.type = 'button';
                        applyBtn.className = 'button button-small';
                        applyBtn.textContent = 'Terapkan ke Judul Postingan';
                        applyBtn.addEventListener('click', function() {
                            applyEditorTitle(d.suggested_title);
                            applyBtn.textContent = '✅ Judul Diterapkan';
                            applyBtn.disabled = true;
                        });
                        titleRow.appendChild(labelSpan);
                        titleRow.appendChild(applyBtn);
                    }
                    statusBox.appendChild(titleRow);
                }
            })
            .catch(function() {
                btn.disabled = false;
                btn.textContent = originalLabel;
                showStatusMessage(true, '❌ Gagal terhubung ke server AJAX WordPress.');
            });
        });
    })();
    </script>
    <?php
}

/**
 * AJAX Handler Editor: Pindai Gambar Unggulan Flyer Prestasi dengan Gemini AI Vision
 */
add_action( 'wp_ajax_mtsn1_scan_prestasi_flyer_ai', 'mtsn1_ajax_scan_prestasi_flyer_ai' );
function mtsn1_ajax_scan_prestasi_flyer_ai() {
    check_ajax_referer( 'mtsn1_scan_flyer_ai_nonce', 'nonce' );

    $post_id = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
    if ( $post_id > 0 ) {
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            wp_send_json_error( array( 'message' => 'Izin ditolak untuk mengedit postingan ini.' ), 403 );
        }
    } elseif ( ! current_user_can( 'edit_posts' ) ) {
        wp_send_json_error( array( 'message' => 'Izin ditolak.' ), 403 );
    }

    if ( ! function_exists( 'mtsn1_analyze_flyer_with_gemini_vision' ) || ! function_exists( 'mtsn1_get_ig_sync_settings' ) ) {
        wp_send_json_error( array( 'message' => 'Modul AI Vision tidak ditemukan pada tema.' ), 500 );
    }

    $settings = mtsn1_get_ig_sync_settings();
    if ( empty( $settings['ai_api_key'] ) ) {
        wp_send_json_error( array( 'message' => 'Gemini API Key belum diisi. Silakan isi di menu Prestasi -> ⚡ Sinkronisasi IG.' ), 400 );
    }

    $thumb_id = isset( $_POST['thumbnail_id'] ) ? absint( wp_unslash( $_POST['thumbnail_id'] ) ) : 0;
    if ( $thumb_id <= 0 && $post_id > 0 ) {
        $thumb_id = (int) get_post_thumbnail_id( $post_id );
    }
    if ( $thumb_id <= 0 || get_post_type( $thumb_id ) !== 'attachment' || ! wp_attachment_is_image( $thumb_id ) ) {
        wp_send_json_error( array( 'message' => 'Silakan pasang Gambar Unggulan (Featured Image) flyer terlebih dahulu sebelum memindai dengan AI.' ), 400 );
    }

    $image_path = get_attached_file( $thumb_id );
    if ( empty( $image_path ) || ! file_exists( $image_path ) ) {
        wp_send_json_error( array( 'message' => 'File gambar flyer tidak ditemukan di server.' ), 404 );
    }

    $caption = isset( $_POST['caption'] ) ? sanitize_textarea_field( wp_unslash( $_POST['caption'] ) ) : '';
    $ai_res  = mtsn1_analyze_flyer_with_gemini_vision( $image_path, $caption, $settings );
    if ( is_wp_error( $ai_res ) ) {
        wp_send_json_error( array( 'message' => $ai_res->get_error_message() ), 502 );
    }

    $merged = function_exists( 'mtsn1_merge_ai_achievements_to_single_entry' )
        ? mtsn1_merge_ai_achievements_to_single_entry( $ai_res )
        : array(
            'title'   => $ai_res['achievements'][0]['title'] ?? '',
            'peraih'  => $ai_res['achievements'][0]['peraih'] ?? '',
            'tingkat' => $ai_res['tingkat'] ?? 'Kabupaten/Kota',
        );

    wp_send_json_success(
        array(
            'model'           => $ai_res['model'] ?? '',
            'event_name'      => $ai_res['event_name'] ?? '',
            'tingkat'         => $merged['tingkat'] ?? ( $ai_res['tingkat'] ?? 'Kabupaten/Kota' ),
            'peraih'          => $merged['peraih'] ?? '',
            'suggested_title' => $merged['title'] ?? '',
            'achievements'    => $ai_res['achievements'] ?? array(),
        )
    );
}

/**
 * 2. Simpan Data Metadata Saat Postingan Prestasi Disimpan (Robust Support Classic & Gutenberg)
 */
add_action( 'save_post_prestasi', 'mtsn1_save_prestasi_meta', 10, 2 );
add_action( 'save_post', 'mtsn1_save_prestasi_meta', 10, 2 );
function mtsn1_save_prestasi_meta( $post_id, $post = null ) {
    // 1. Cegah autosave
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    // 2. Jika ini adalah revisi, ambil ID induk utama
    if ( $parent_id = wp_is_post_revision( $post_id ) ) {
        $post_id = $parent_id;
    }

    // 3. Pastikan post type adalah 'prestasi'
    if ( get_post_type( $post_id ) !== 'prestasi' ) {
        return;
    }

    // 4. Cek izin pengguna
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    // 5. Verifikasi nonce jika ada (form submission standar)
    if ( isset( $_POST['mtsn1_prestasi_nonce'] ) ) {
        if ( ! wp_verify_nonce( $_POST['mtsn1_prestasi_nonce'], 'mtsn1_prestasi_nonce_action' ) ) {
            return;
        }
    }

    // 6. Ambil nama peraih dari berbagai kemungkinan input name
    $peraih_input = null;
    if ( isset( $_POST['mtsn1_peraih'] ) ) {
        $peraih_input = sanitize_text_field( wp_unslash( $_POST['mtsn1_peraih'] ) );
    } elseif ( isset( $_POST['_peraih'] ) ) {
        $peraih_input = sanitize_text_field( wp_unslash( $_POST['_peraih'] ) );
    } elseif ( isset( $_POST['peraih'] ) ) {
        $peraih_input = sanitize_text_field( wp_unslash( $_POST['peraih'] ) );
    }

    // Simpan hanya jika ada data yang dikirim
    if ( $peraih_input !== null ) {
        update_post_meta( $post_id, '_peraih', $peraih_input );
        update_post_meta( $post_id, '_nama_siswa', $peraih_input );
    }

    // 7. Ambil tingkat kejuaraan
    $tingkat_input = null;
    if ( isset( $_POST['mtsn1_tingkat'] ) ) {
        $tingkat_input = sanitize_text_field( wp_unslash( $_POST['mtsn1_tingkat'] ) );
    } elseif ( isset( $_POST['_tingkat'] ) ) {
        $tingkat_input = sanitize_text_field( wp_unslash( $_POST['_tingkat'] ) );
    }

    if ( $tingkat_input !== null && ! empty( $tingkat_input ) ) {
        update_post_meta( $post_id, '_tingkat', $tingkat_input );
    }
}

/**
 * 3. Tampilkan Kolom "Peraih Prestasi" & "Tingkat" di Tabel Daftar Prestasi WP-Admin
 */
add_filter( 'manage_prestasi_posts_columns', 'mtsn1_add_prestasi_admin_columns' );
function mtsn1_add_prestasi_admin_columns( $columns ) {
    $new_columns = [];
    foreach ( $columns as $key => $title ) {
        $new_columns[ $key ] = $title;
        if ( 'title' === $key ) {
            $new_columns['peraih']  = '🏆 Peraih Prestasi';
            $new_columns['tingkat'] = '🏅 Tingkat';
        }
    }
    return $new_columns;
}

add_action( 'manage_prestasi_posts_custom_column', 'mtsn1_render_prestasi_admin_columns', 10, 2 );
function mtsn1_render_prestasi_admin_columns( $column, $post_id ) {
    if ( 'peraih' === $column ) {
        $peraih = get_post_meta( $post_id, '_peraih', true );
        if ( ! empty( $peraih ) ) {
            echo '<strong style="color: #0f172a;">' . esc_html( $peraih ) . '</strong>';
        } else {
            echo '<span style="color: #94a3b8; font-style: italic;">(Belum diisi)</span>';
        }
    } elseif ( 'tingkat' === $column ) {
        $tingkat = mtsn1_get_tingkat_prestasi( $post_id );
        if ( ! empty( $tingkat ) ) {
            echo '<span style="background: #fef3c7; color: #92400e; padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: 700;">' . esc_html( $tingkat ) . '</span>';
        } else {
            echo '-';
        }
    }
}

/**
 * Dapatkan Tingkat Kejuaraan (Auto-detect jika belum terisi di meta)
 */
function mtsn1_get_tingkat_prestasi( $post_id ) {
    $tingkat = get_post_meta( $post_id, '_tingkat', true );
    if ( ! empty( $tingkat ) ) {
        $lower = strtolower( trim( $tingkat ) );
        if ( in_array( $lower, [ 'kabupaten', 'kota', 'kabupaten/kota', 'kab/kota', 'blitar' ], true ) ) {
            return 'Kab/Kota';
        }
        if ( in_array( $lower, [ 'karesidenan', 'se-jatim', 'jawa timur', 'jatim', 'regional' ], true ) ) {
            return 'Provinsi';
        }
        if ( in_array( $lower, [ 'kecamatan', 'kec' ], true ) ) {
            return 'Kecamatan';
        }
        if ( in_array( $lower, [ 'nasional', 'national', 'indonesia' ], true ) ) {
            return 'Nasional';
        }
        if ( in_array( $lower, [ 'internasional', 'international', 'world' ], true ) ) {
            return 'Internasional';
        }
        return ucfirst( $tingkat );
    }

    // Auto-detect dari judul dan konten
    $title = get_the_title( $post_id );
    $content = get_post_field( 'post_content', $post_id );
    $text = strtoupper( $title . ' ' . wp_strip_all_tags( $content ) );

    if ( strpos( $text, 'INTERNASIONAL' ) !== false || strpos( $text, 'INTERNATIONAL' ) !== false || strpos( $text, 'WORLD' ) !== false ) {
        return 'Internasional';
    }
    if ( strpos( $text, 'NASIONAL' ) !== false || strpos( $text, 'INDONESIA' ) !== false || strpos( $text, 'SE-INDONESIA' ) !== false ) {
        return 'Nasional';
    }
    if ( strpos( $text, 'PROVINSI' ) !== false || strpos( $text, 'JAWA TIMUR' ) !== false || strpos( $text, 'JATIM' ) !== false || strpos( $text, 'KARESIDENAN' ) !== false || strpos( $text, 'SE-EKS' ) !== false || strpos( $text, 'REGIONAL' ) !== false || strpos( $text, 'SE-JAWA' ) !== false ) {
        return 'Provinsi';
    }
    if ( strpos( $text, 'KECAMATAN' ) !== false || strpos( $text, 'KEC.' ) !== false || strpos( $text, 'WONODADI' ) !== false || strpos( $text, 'SE-KECAMATAN' ) !== false ) {
        return 'Kecamatan';
    }

    return 'Kab/Kota';
}

/**
 * Kamus gaya badge peringkat juara (satu sumber kebenaran untuk badge tunggal & multi-badge).
 */
function mtsn1_get_peringkat_style_map() {
    return array(
        'Juara Harapan 1'   => array( 'Juara Harapan 1', 'fa-solid fa-award', '#ecfdf5', '#064e3b', '#34d399', '#059669' ),
        'Juara Harapan 2'   => array( 'Juara Harapan 2', 'fa-solid fa-award', '#f0fdfa', '#134e4a', '#2dd4bf', '#0d9488' ),
        'Juara Harapan 3'   => array( 'Juara Harapan 3', 'fa-solid fa-award', '#ecfeff', '#164e63', '#22d3ee', '#0891b2' ),
        'Juara Harapan'     => array( 'Juara Harapan', 'fa-solid fa-award', '#ecfdf5', '#064e3b', '#34d399', '#059669' ),
        'Juara 1'           => array( 'Juara 1', 'fa-solid fa-trophy', '#fef3c7', '#78350f', '#f59e0b', '#d97706' ),
        'Gold Medal'        => array( 'Gold Medal', 'fa-solid fa-trophy', '#fef3c7', '#78350f', '#f59e0b', '#d97706' ),
        'Juara 2'           => array( 'Juara 2', 'fa-solid fa-medal', '#f1f5f9', '#1e293b', '#94a3b8', '#64748b' ),
        'Silver Medal'      => array( 'Silver Medal', 'fa-solid fa-medal', '#f1f5f9', '#1e293b', '#94a3b8', '#64748b' ),
        'Juara 3 Bersama'   => array( 'Juara 3 Bersama', 'fa-solid fa-medal', '#ffedd5', '#7c2d12', '#fb923c', '#ea580c' ),
        'Juara 3'           => array( 'Juara 3', 'fa-solid fa-medal', '#ffedd5', '#7c2d12', '#fb923c', '#ea580c' ),
        'Bronze Medal'      => array( 'Bronze Medal', 'fa-solid fa-medal', '#ffedd5', '#7c2d12', '#fb923c', '#ea580c' ),
        'Juara Umum'        => array( 'Juara Umum', 'fa-solid fa-crown', '#faf5ff', '#581c87', '#c084fc', '#9333ea' ),
        'Juara Favorit'     => array( 'Juara Favorit', 'fa-solid fa-heart', '#fff1f2', '#881337', '#fb7185', '#e11d48' ),
        'Honorable Mention' => array( 'Honorable Mention', 'fa-solid fa-award', '#f1f5f9', '#334155', '#94a3b8', '#475569' ),
        'Juara Madya'       => array( 'Juara Madya', 'fa-solid fa-medal', '#f0fdfa', '#134e4a', '#2dd4bf', '#0d9488' ),
        'Juara Utama'       => array( 'Juara Utama', 'fa-solid fa-trophy', '#fef3c7', '#78350f', '#f59e0b', '#d97706' ),
        'Peringkat Terbaik' => array( 'Peringkat Terbaik', 'fa-solid fa-star', '#fef3c7', '#78350f', '#f59e0b', '#d97706' ),
        'Finalis'           => array( 'Finalis', 'fa-solid fa-certificate', '#eff6ff', '#1e3a8a', '#60a5fa', '#2563eb' ),
        'Delegasi'          => array( 'Delegasi', 'fa-solid fa-flag-checkered', '#e0e7ff', '#312e81', '#818cf8', '#4f46e5' ),
        'Penghargaan'       => array( 'Penghargaan', 'fa-solid fa-certificate', '#f8fafc', '#334155', '#cbd5e1', '#64748b' ),
        'Juara'             => array( 'Juara', 'fa-solid fa-trophy', '#fef3c7', '#78350f', '#f59e0b', '#d97706' ),
    );
}

/**
 * Ekstrak seluruh peringkat / juara dari teks secara berurutan tanpa tumpang-tindih.
 * Mendukung multi-juara ("Juara 1 Sumo & Juara 3 Soccer", "Juara 1 & 3"), menjaga "Juara Umum 2" tetap 1 badge.
 */
function mtsn1_extract_all_peringkat_from_text( $text ) {
    $text = (string) $text;
    if ( '' === trim( $text ) ) {
        return array();
    }

    $styles      = mtsn1_get_peringkat_style_map();
    $to_badge    = function( $key ) use ( $styles ) {
        $r = $styles[ $key ];
        return array(
            'label'      => $r[0],
            'icon'       => $r[1],
            'bg'         => $r[2],
            'color'      => $r[3],
            'border'     => $r[4],
            'icon_color' => $r[5],
        );
    };

    $occupied    = array();
    $hits        = array(); // [ byte_offset => badge ]
    $overlaps    = function( $start, $end ) use ( &$occupied ) {
        foreach ( $occupied as $span ) {
            if ( $start < $span[1] && $end > $span[0] ) {
                return true;
            }
        }
        return false;
    };
    $normalize_rank_token = function( $tok ) {
        $u = strtoupper( trim( $tok ) );
        if ( 'I' === $u || '1' === $u ) {
            return '1';
        }
        if ( 'II' === $u || '2' === $u ) {
            return '2';
        }
        if ( 'III' === $u || '3' === $u ) {
            return '3';
        }
        return '';
    };

    // 0. Shorthand multi-rank ("Juara Harapan 1 & 2", "Juara 1 & 3", "Juara 1, 2 & 3")
    $shorthand_patterns = array(
        '/Juara\s+Harapan\s*[:\-]?\s*((?:1|2|3|III|II|I)(?:\s*(?:,|&|\/|\bdan\b)\s*(?:1|2|3|III|II|I)\b(?!(?:\s*(?:kg|gr|gram|cm|mm|m|km|detik|menit|jam|tahun)\b)))+)/i' => 'Juara Harapan ',
        '/\bJuara\s*[:\-]?\s*((?:1|2|3|III|II|I)(?:\s*(?:,|&|\/|\bdan\b)\s*(?:1|2|3|III|II|I)\b(?!(?:\s*(?:kg|gr|gram|cm|mm|m|km|detik|menit|jam|tahun)\b)))+)/i'          => 'Juara ',
    );

    foreach ( $shorthand_patterns as $pattern => $prefix ) {
        if ( preg_match_all( $pattern, $text, $matches, PREG_OFFSET_CAPTURE ) ) {
            foreach ( $matches[0] as $idx => $full_match ) {
                $start = (int) $full_match[1];
                $end   = $start + strlen( $full_match[0] );
                if ( $overlaps( $start, $end ) ) {
                    continue;
                }
                $list_str    = $matches[1][ $idx ][0];
                $list_offset = (int) $matches[1][ $idx ][1];
                if ( preg_match_all( '/\b(III|II|I|1|2|3)\b/i', $list_str, $num_matches, PREG_OFFSET_CAPTURE ) ) {
                    $added = false;
                    foreach ( $num_matches[1] as $nm ) {
                        $n = $normalize_rank_token( $nm[0] );
                        $key = $prefix . $n;
                        if ( '' !== $n && isset( $styles[ $key ] ) ) {
                            $hits[ $list_offset + (int) $nm[1] ] = $to_badge( $key );
                            $added = true;
                        }
                    }
                    if ( $added ) {
                        $occupied[] = array( $start, $end );
                    }
                }
            }
        }
    }

    // 1. Aturan peringkat spesifik / medali (prioritas tinggi)
    $concrete_rules = array(
        '/Juara\s+Harapan\s*[:\-]?\s*(?:1|I)\b|Harapan\s*[:\-]?\s*1\b/i'                            => 'Juara Harapan 1',
        '/Juara\s+Harapan\s*[:\-]?\s*(?:2|II)\b|Harapan\s*[:\-]?\s*2\b/i'                           => 'Juara Harapan 2',
        '/Juara\s+Harapan\s*[:\-]?\s*(?:3|III)\b|Harapan\s*[:\-]?\s*3\b/i'                          => 'Juara Harapan 3',
        '/Juara\s+Harapan\b|\bHarapan\b/i'                                                          => 'Juara Harapan',
        '/Juara\s+Umum(?:\s*[:\-]?\s*(?:1|2|3|III|II|I))?\b|Borong\s+Prestasi|Borong\s+Juara/i'     => 'Juara Umum',
        '/Juara\s*[:\-]?\s*(?:1|I|Pertama)\b|Peringkat\s*[:\-]?\s*1\b/i'                             => 'Juara 1',
        '/Gold\s+Medals?|Medali\s+Emas/i'                                                           => 'Gold Medal',
        '/Juara\s*[:\-]?\s*(?:2|II|Kedua)\b|Peringkat\s*[:\-]?\s*2\b/i'                              => 'Juara 2',
        '/Silver\s+Medals?|Medali\s+Perak/i'                                                        => 'Silver Medal',
        '/Juara\s*[:\-]?\s*3\s+Bersama\b/i'                                                         => 'Juara 3 Bersama',
        '/Juara\s*[:\-]?\s*(?:3|III|Ketiga)\b|Peringkat\s*[:\-]?\s*3\b/i'                            => 'Juara 3',
        '/Bronze\s+Medals?|Medali\s+Perunggu/i'                                                     => 'Bronze Medal',
        '/Favorit/i'                                                                                => 'Juara Favorit',
        '/Honorable\s+Mention/i'                                                                    => 'Honorable Mention',
        '/Juara\s+Madya/i'                                                                          => 'Juara Madya',
        '/Juara\s+Utama/i'                                                                          => 'Juara Utama',
        '/Peringkat\s+Terbaik/i'                                                                    => 'Peringkat Terbaik',
    );

    foreach ( $concrete_rules as $pattern => $key ) {
        if ( preg_match_all( $pattern, $text, $matches, PREG_OFFSET_CAPTURE ) ) {
            foreach ( $matches[0] as $m ) {
                $start = (int) $m[1];
                $end   = $start + strlen( $m[0] );
                if ( $overlaps( $start, $end ) ) {
                    continue;
                }
                $occupied[]     = array( $start, $end );
                $hits[ $start ] = $to_badge( $key );
            }
        }
    }

    // 2. Fallback peringkat generik (hanya dipakai jika tidak ada medali/peringkat konkret, agar "Gold Medals & Best Expo" tetap 1 badge Gold Medal)
    if ( empty( $hits ) ) {
        $fallback_rules = array(
            '/Finalis|Top\s+\d+|Best|Lolos\s+Seleksi|Lolos\s+\d+\s+Besar/i' => 'Finalis',
            '/Delegasi|Kontingen|Mewakili/i'                                => 'Delegasi',
            '/Penghargaan|Piagam/i'                                         => 'Penghargaan',
            '/\bJuara\b/i'                                                  => 'Juara',
        );
        foreach ( $fallback_rules as $pattern => $key ) {
            if ( preg_match_all( $pattern, $text, $matches, PREG_OFFSET_CAPTURE ) ) {
                foreach ( $matches[0] as $m ) {
                    $start = (int) $m[1];
                    $end   = $start + strlen( $m[0] );
                    if ( $overlaps( $start, $end ) ) {
                        continue;
                    }
                    $occupied[]     = array( $start, $end );
                    $hits[ $start ] = $to_badge( $key );
                }
            }
        }
    }

    ksort( $hits );
    return array_values( $hits );
}

/**
 * Deteksi Peringkat / Juara pertama dari potongan teks (kompatibilitas pemanggil lama)
 */
function mtsn1_match_peringkat_from_text( $text ) {
    $all = mtsn1_extract_all_peringkat_from_text( $text );
    return ! empty( $all ) ? $all[0] : null;
}

/**
 * Deteksi seluruh Peringkat / Juara dari Judul (dan fallback isi caption awal jika judul generik)
 */
function mtsn1_get_all_peringkat_data( $post_id ) {
    $title   = get_the_title( $post_id );
    $matches = mtsn1_extract_all_peringkat_from_text( $title );

    if ( ! empty( $matches ) && ! ( count( $matches ) === 1 && 'Juara' === $matches[0]['label'] ) ) {
        return $matches;
    }

    // Jika judul generik ("Selamat & Sukses"), cek bagian awal konten sebelum hashtag
    $content_raw  = preg_replace( '/#\S+/u', '', wp_strip_all_tags( get_post_field( 'post_content', $post_id ) ) );
    $content_head = mb_substr( trim( $content_raw ), 0, 300 );
    if ( ! empty( $content_head ) ) {
        $content_matches = mtsn1_extract_all_peringkat_from_text( $content_head );
        if ( ! empty( $content_matches ) ) {
            return $content_matches;
        }
    }

    if ( ! empty( $matches ) ) {
        return $matches;
    }

    // Default Fallback
    return array(
        array( 'label' => 'Prestasi', 'icon' => 'fa-solid fa-award', 'bg' => '#ecfdf5', 'color' => '#064e3b', 'border' => '#34d399', 'icon_color' => '#059669' ),
    );
}

/**
 * Hitung jumlah capaian juara/medali dalam 1 postingan prestasi (minimal 1).
 */
function mtsn1_get_prestasi_juara_count( $post_id ) {
    $all = mtsn1_get_all_peringkat_data( $post_id );
    return max( 1, count( $all ) );
}

/**
 * Deteksi Dinamis Peringkat / Juara Berapa dari Judul (peringkat utama)
 */
function mtsn1_get_peringkat_data( $post_id ) {
    $all = mtsn1_get_all_peringkat_data( $post_id );
    return $all[0];
}

/**
 * Render Badge Peringkat Juara Dinamis (mendukung tunggal maupun multi-badge seperti "2× Juara 1" atau "Juara 1" + "Juara 3")
 */
function mtsn1_render_peringkat_badge( $post_id, $extra_class = '' ) {
    $all = mtsn1_get_all_peringkat_data( $post_id );

    // Kelompokkan label kembar (misal "Juara 1 Sumo & Juara 1 Soccer" -> "2× Juara 1")
    $grouped = array();
    foreach ( $all as $item ) {
        $k = $item['label'];
        if ( isset( $grouped[ $k ] ) ) {
            $grouped[ $k ]['count']++;
        } else {
            $item['count']   = 1;
            $grouped[ $k ]   = $item;
        }
    }

    $pills = array();
    foreach ( $grouped as $data ) {
        $label_text = $data['count'] > 1 ? ( $data['count'] . '× ' . $data['label'] ) : $data['label'];
        $pills[]    = sprintf(
            '<span class="shrink-0 %s" style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 9999px; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; line-height: 1.2; background-color: %s; color: %s; border: 1px solid %s; box-shadow: 0 1px 2px rgba(0,0,0,0.06);"><i class="%s" style="font-size: 11px; color: %s;"></i> <span>%s</span></span>',
            esc_attr( $extra_class ),
            esc_attr( $data['bg'] ),
            esc_attr( $data['color'] ),
            esc_attr( $data['border'] ),
            esc_attr( $data['icon'] ),
            esc_attr( $data['icon_color'] ),
            esc_html( $label_text )
        );
    }

    if ( count( $pills ) === 1 ) {
        return $pills[0];
    }

    return '<div class="flex flex-wrap items-center gap-1.5 min-w-0">' . implode( '', $pills ) . '</div>';
}

/**
 * Tentukan apakah konten artikel prestasi merupakan caption mentah IG yang harus disembunyikan
 */
function mtsn1_should_hide_prestasi_ig_caption( $post_id ) {
    $content_plain = trim( wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) ) );
    if ( empty( $content_plain ) ) {
        return true;
    }

    $media_id = trim( (string) get_post_meta( $post_id, '_instagram_media_id', true ) );
    if ( ! empty( $media_id ) && preg_match( '/^\d+$/', $media_id ) ) {
        return true;
    }

    $ig_url          = trim( (string) get_post_meta( $post_id, '_instagram_url', true ) );
    $has_seeder_file = ! empty( get_post_meta( $post_id, '_flyer_ig_filename', true ) );
    if ( ! empty( $ig_url ) && ! $has_seeder_file ) {
        return true;
    }
    if ( ! empty( $ig_url ) && preg_match( '/(?:^|\s)#[a-z0-9_]+/i', $content_plain ) ) {
        return true;
    }

    return false;
}

/**
 * Render Badge Tingkat Kejuaraan (Tampil Jelas, Tajam, dan Kontras Tinggi)
 */
function mtsn1_render_tingkat_badge( $tingkat, $extra_class = '' ) {
    $clean = strtolower( trim( $tingkat ) );

    switch ( $clean ) {
        case 'internasional':
        case 'international':
        case 'world':
            $label      = 'Internasional';
            $icon       = 'fa-solid fa-globe';
            $bg         = '#4c1d95';
            $text       = '#ffffff';
            $border     = '#a855f7';
            $icon_color = '#e9d5ff';
            break;
        case 'nasional':
        case 'national':
            $label      = 'Nasional';
            $icon       = 'fa-solid fa-flag';
            $bg         = '#881337';
            $text       = '#ffffff';
            $border     = '#f43f5e';
            $icon_color = '#fecdd3';
            break;
        case 'provinsi':
        case 'karesidenan':
        case 'se-jatim':
        case 'jawa timur':
        case 'jatim':
            $label      = 'Provinsi';
            $icon       = 'fa-solid fa-award';
            $bg         = '#1e3a8a';
            $text       = '#ffffff';
            $border     = '#3b82f6';
            $icon_color = '#93c5fd';
            break;
        case 'kecamatan':
        case 'kec':
            $label      = 'Kecamatan';
            $icon       = 'fa-solid fa-location-dot';
            $bg         = '#134e4a';
            $text       = '#ffffff';
            $border     = '#14b8a6';
            $icon_color = '#99f6e4';
            break;
        case 'sekolah':
        case 'internal':
            $label      = 'Sekolah';
            $icon       = 'fa-solid fa-school';
            $bg         = '#1e293b';
            $text       = '#ffffff';
            $border     = '#64748b';
            $icon_color = '#cbd5e1';
            break;
        case 'kabupaten':
        case 'kota':
        case 'kab/kota':
        case 'kabupaten/kota':
        default:
            $label      = 'Kab/Kota';
            $icon       = 'fa-solid fa-medal';
            $bg         = '#064e3b';
            $text       = '#ffffff';
            $border     = '#10b981';
            $icon_color = '#6ee7b7';
            break;
    }

    return sprintf(
        '<span class="shrink-0 %s" style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 9999px; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; line-height: 1.2; background-color: %s; color: %s; border: 1px solid %s; box-shadow: 0 1px 2px rgba(0,0,0,0.1);"><i class="%s" style="font-size: 11px; color: %s;"></i> <span>%s</span></span>',
        esc_attr( $extra_class ),
        esc_attr( $bg ),
        esc_attr( $text ),
        esc_attr( $border ),
        esc_attr( $icon ),
        esc_attr( $icon_color ),
        esc_html( $label )
    );
}
