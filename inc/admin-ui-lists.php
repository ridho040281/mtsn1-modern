<?php
/**
 * MTsN 1 Blitar — Tahap 2 & 3 Tailwind Admin
 *
 * 1. Daftar Data (edit.php): kolom thumbnail otomatis (foto andalan / gambar pertama
 *    di konten / thumbnail YouTube) + inisial cadangan yang rapi.
 * 2. Halaman Pengguna (users.php): badge peran berwarna.
 * 3. Halaman Tulis/Edit Klasik & Word Editor (post.php / post-new.php): tombol
 *    Simpan/Perbarui melayang yang muncul otomatis saat kotak Publish tidak terlihat.
 *
 * Seluruh fitur hanya aktif saat Mode Tailwind aktif (sakelar Mode Klasik tetap aman).
 *
 * @package MTsN1_Modern
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function mtsn1_lists_ui_enabled() {
    return function_exists( 'mtsn1_is_tailwind_admin_enabled' ) && mtsn1_is_tailwind_admin_enabled();
}

/**
 * Post type yang mendapat kolom thumbnail di daftar data
 */
function mtsn1_lists_thumb_post_types() {
    return array( 'post', 'prestasi', 'gtk', 'pengumuman', 'agenda', 'blog', 'editorial', 'galeri', 'slider', 'video', 'fasilitas', 'ekskul', 'alumni', 'siswa' );
}

/**
 * 1a. Sisipkan kolom thumbnail tepat sebelum kolom Judul
 */
add_filter( 'manage_posts_columns', 'mtsn1_lists_add_thumb_column', 20, 2 );
function mtsn1_lists_add_thumb_column( $columns, $post_type = 'post' ) {
    if ( ! mtsn1_lists_ui_enabled() || ! in_array( $post_type, mtsn1_lists_thumb_post_types(), true ) ) {
        return $columns;
    }
    $new = array();
    foreach ( $columns as $key => $label ) {
        if ( 'title' === $key ) {
            $new['mtsn1_thumb'] = '<span class="screen-reader-text">Foto</span>';
        }
        $new[ $key ] = $label;
    }
    if ( ! isset( $new['mtsn1_thumb'] ) ) {
        $new = array_merge( array( 'mtsn1_thumb' => '<span class="screen-reader-text">Foto</span>' ), $new );
    }
    return $new;
}

/**
 * 1b. Render isi kolom thumbnail (hemat query: cache thumbnail dipanaskan sekali)
 */
add_action( 'manage_posts_custom_column', 'mtsn1_lists_render_thumb_column', 5, 2 );
function mtsn1_lists_render_thumb_column( $column, $post_id ) {
    if ( 'mtsn1_thumb' !== $column ) {
        return;
    }

    static $primed = false;
    if ( ! $primed ) {
        $primed = true;
        global $wp_query;
        if ( $wp_query instanceof WP_Query && function_exists( 'update_post_thumbnail_cache' ) ) {
            update_post_thumbnail_cache( $wp_query );
        }
    }

    $post  = get_post( $post_id );
    $title = $post ? wp_strip_all_tags( $post->post_title ) : '';
    $src   = '';

    // 1. Foto Andalan (ukuran thumbnail kecil)
    $thumb_id = get_post_thumbnail_id( $post_id );
    if ( $thumb_id ) {
        $img = wp_get_attachment_image_src( $thumb_id, 'thumbnail' );
        if ( $img ) {
            $src = $img[0];
        }
    }

    // 2. Gambar pertama di konten (prioritaskan lampiran Media Library agar ringan, lalu fallback src)
    if ( '' === $src && $post && ! empty( $post->post_content ) ) {
        if ( preg_match( '/wp-image-(\d+)/', $post->post_content, $m ) ) {
            $img = wp_get_attachment_image_src( (int) $m[1], 'thumbnail' );
            if ( $img ) {
                $src = $img[0];
            }
        }
        if ( '' === $src && preg_match( '/<img[^>]+src=[\'"]([^\'"]+)[\'"]/i', $post->post_content, $m ) ) {
            $src = $m[1];
        }
    }

    // 3. Thumbnail YouTube untuk CPT Video
    if ( '' === $src && $post && 'video' === $post->post_type && function_exists( 'mtsn1_extract_youtube_id' ) ) {
        $embed = get_post_meta( $post_id, 'video_embed', true );
        if ( '' === $embed ) {
            $embed = get_post_meta( $post_id, '_vidembed', true );
        }
        $yt = mtsn1_extract_youtube_id( (string) $embed );
        if ( $yt ) {
            $src = 'https://img.youtube.com/vi/' . rawurlencode( $yt ) . '/default.jpg';
        }
    }

    $edit_link = get_edit_post_link( $post_id );
    $classes   = 'mtsn1-lt-thumb' . ( $post && 'gtk' === $post->post_type ? ' is-portrait' : '' );

    echo '<a href="' . esc_url( $edit_link ? $edit_link : '#' ) . '" class="mtsn1-lt-thumb-link" tabindex="-1" aria-hidden="true">';
    if ( '' !== $src ) {
        echo '<img src="' . esc_url( $src ) . '" alt="" loading="lazy" decoding="async" class="' . esc_attr( $classes ) . '">';
    } else {
        $initial = '' !== $title ? mb_strtoupper( mb_substr( $title, 0, 1, 'UTF-8' ), 'UTF-8' ) : '•';
        echo '<span class="mtsn1-lt-thumb mtsn1-lt-thumb-ph">' . esc_html( $initial ) . '</span>';
    }
    echo '</a>';
}

/**
 * 1c. Pindahkan Row Actions (Edit, Word/Block Editor, Quick Edit, Lihat, Cetak, Hapus)
 *     ke kolom paling kanan ("Aksi") dalam bentuk tombol ikon berwarna + tooltip.
 */
function mtsn1_lists_captured_actions_store( $post_id = null, $actions = null ) {
    static $store = array();
    if ( null === $post_id ) {
        return $store;
    }
    if ( null !== $actions ) {
        $store[ (int) $post_id ] = $actions;
        return $actions;
    }
    return isset( $store[ (int) $post_id ] ) ? $store[ (int) $post_id ] : array();
}

function mtsn1_lists_capture_row_actions( $actions, $post ) {
    if ( ! mtsn1_lists_ui_enabled() || ! $post instanceof WP_Post ) {
        return $actions;
    }
    if ( ! empty( $actions ) ) {
        mtsn1_lists_captured_actions_store( $post->ID, $actions );
    }
    return array();
}
add_filter( 'post_row_actions', 'mtsn1_lists_capture_row_actions', 999, 2 );
add_filter( 'page_row_actions', 'mtsn1_lists_capture_row_actions', 999, 2 );

function mtsn1_lists_add_actions_column( $columns ) {
    if ( ! mtsn1_lists_ui_enabled() ) {
        return $columns;
    }
    unset( $columns['mtsn1_actions'] );
    $columns['mtsn1_actions'] = 'Aksi';
    return $columns;
}
add_filter( 'manage_posts_columns', 'mtsn1_lists_add_actions_column', 999 );
add_filter( 'manage_pages_columns', 'mtsn1_lists_add_actions_column', 999 );

/**
 * Pastikan kolom "Aksi" selalu tetap di posisi paling kanan walau CPT menambah kolom sendiri
 */
add_action( 'current_screen', function( $screen ) {
    if ( ! mtsn1_lists_ui_enabled() || ! $screen || 'edit' !== $screen->base ) {
        return;
    }
    add_filter( "manage_{$screen->id}_columns", 'mtsn1_lists_add_actions_column', 999 );
} );

/**
 * Ikon SVG tajam 15x15 untuk setiap jenis tombol aksi baris
 */
function mtsn1_lists_action_svg( $variant ) {
    $svgs = array(
        'word'    => '<path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        'edit'    => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        'block'   => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
        'quick'   => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
        'view'    => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'print'   => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'trash'   => '<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/>',
        'restore' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><polyline points="3 3 3 8 8 8"/>',
        'other'   => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>',
    );
    $path = isset( $svgs[ $variant ] ) ? $svgs[ $variant ] : $svgs['other'];
    return '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

/**
 * Ubah setiap item row action WordPress menjadi tombol ikon berwarna tanpa menghilangkan nonce/class
 */
function mtsn1_lists_format_action_icon( $key, $html ) {
    $raw_label = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( html_entity_decode( (string) $html, ENT_QUOTES, 'UTF-8' ) ) ) );

    $variant = 'other';
    $tip     = $raw_label;

    if ( 'edit_word' === $key ) {
        $variant = 'word';
        $tip     = 'Word Editor';
    } elseif ( 'edit' === $key ) {
        $variant = 'edit';
        $tip     = 'Edit';
    } elseif ( 'edit_block' === $key ) {
        $variant = 'block';
        $tip     = 'Block Editor';
    } elseif ( 0 === strpos( (string) $key, 'inline' ) ) {
        $variant = 'quick';
        $tip     = 'Edit Cepat';
    } elseif ( 'view' === $key ) {
        $variant = 'view';
        $lower   = strtolower( $raw_label );
        if ( 'view' === $lower || '' === $lower ) {
            $tip = 'Lihat';
        } elseif ( 'preview' === $lower ) {
            $tip = 'Pratinjau';
        } else {
            $tip = $raw_label;
        }
    } elseif ( 'print_berita' === $key ) {
        $variant = 'print';
        $tip     = 'Cetak Berita (A4)';
    } elseif ( 'trash' === $key ) {
        $variant = 'trash';
        $tip     = 'Buang ke Sampah';
    } elseif ( 'delete' === $key ) {
        $variant = 'trash';
        $tip     = 'Hapus Permanen';
    } elseif ( 'untrash' === $key ) {
        $variant = 'restore';
        $tip     = 'Pulihkan';
    }

    if ( ! preg_match( '/^\s*<(a|button)\b([^>]*)>(.*?)<\/\1>\s*$/is', (string) $html, $m ) ) {
        return '<span class="mtsn1-act-fallback">' . $html . '</span>';
    }

    $tag   = strtolower( $m[1] );
    $attrs = $m[2];

    // Bersihkan inline style & title lama agar tidak bentrok dengan tampilan ikon
    $attrs = preg_replace( '/\s+style\s*=\s*(["\']).*?\1/is', '', $attrs );
    $attrs = preg_replace( '/\s+title\s*=\s*(["\']).*?\1/is', '', $attrs );

    $extra_cls = 'mtsn1-act-btn is-' . sanitize_html_class( $variant );
    if ( preg_match( '/\bclass\s*=\s*(["\'])(.*?)\1/is', $attrs ) ) {
        $attrs = preg_replace(
            '/\bclass\s*=\s*(["\'])(.*?)\1/is',
            'class=$1$2 ' . esc_attr( $extra_cls ) . '$1',
            $attrs,
            1
        );
    } else {
        $attrs .= ' class="' . esc_attr( $extra_cls ) . '"';
    }

    $attrs .= ' title="' . esc_attr( $tip ) . '" data-tip="' . esc_attr( $tip ) . '"';

    return '<' . $tag . $attrs . '>'
        . mtsn1_lists_action_svg( $variant )
        . '<span class="screen-reader-text">' . esc_html( $tip ) . '</span>'
        . '</' . $tag . '>';
}

function mtsn1_lists_render_actions_column( $column, $post_id ) {
    if ( 'mtsn1_actions' !== $column ) {
        return;
    }
    $actions = mtsn1_lists_captured_actions_store( $post_id );
    if ( empty( $actions ) ) {
        return;
    }

    // Urutan ergonomis: Edit/Word -> Block -> Quick Edit -> Lihat -> Cetak -> Pulihkan -> Hapus
    $priority = array(
        'edit_word'             => 10,
        'edit'                  => 15,
        'edit_block'            => 20,
        'inline hide-if-no-js'  => 30,
        'view'                  => 40,
        'print_berita'          => 50,
        'untrash'               => 60,
        'trash'                 => 90,
        'delete'                => 95,
    );
    uksort( $actions, function( $a, $b ) use ( $priority ) {
        $pa = isset( $priority[ $a ] ) ? $priority[ $a ] : 70;
        $pb = isset( $priority[ $b ] ) ? $priority[ $b ] : 70;
        return $pa <=> $pb;
    } );

    echo '<div class="mtsn1-row-act-icons">';
    foreach ( $actions as $key => $html ) {
        echo mtsn1_lists_format_action_icon( $key, $html );
    }
    echo '</div>';
}
add_action( 'manage_posts_custom_column', 'mtsn1_lists_render_actions_column', 20, 2 );
add_action( 'manage_pages_custom_column', 'mtsn1_lists_render_actions_column', 20, 2 );

/**
 * 2. Badge peran berwarna di daftar Pengguna
 */
add_filter( 'manage_users_columns', function( $columns ) {
    if ( ! mtsn1_lists_ui_enabled() || ! isset( $columns['role'] ) ) {
        return $columns;
    }
    $new = array();
    foreach ( $columns as $key => $label ) {
        if ( 'role' === $key ) {
            $new['mtsn1_role'] = $label;
            continue;
        }
        $new[ $key ] = $label;
    }
    return $new;
}, 20 );

add_filter( 'manage_users_custom_column', function( $output, $column, $user_id ) {
    if ( 'mtsn1_role' !== $column ) {
        return $output;
    }
    $user = get_userdata( $user_id );
    if ( ! $user || empty( $user->roles ) ) {
        return '<span class="mtsn1-role-badge is-none">Tanpa peran</span>';
    }
    $names  = wp_roles()->role_names;
    $badges = array();
    foreach ( (array) $user->roles as $role ) {
        $label    = isset( $names[ $role ] ) ? translate_user_role( $names[ $role ] ) : ucfirst( $role );
        $badges[] = '<span class="mtsn1-role-badge is-' . esc_attr( sanitize_html_class( $role ) ) . '">' . esc_html( $label ) . '</span>';
    }
    return implode( ' ', $badges );
}, 10, 3 );

/**
 * 3. Tombol Simpan / Perbarui melayang di halaman edit Klasik & Word Editor
 */
add_action( 'admin_footer', 'mtsn1_lists_render_floating_save' );
function mtsn1_lists_render_floating_save() {
    if ( ! mtsn1_lists_ui_enabled() ) {
        return;
    }
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( ! $screen || 'post' !== $screen->base ) {
        return;
    }
    if ( method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor() ) {
        return;
    }
    ?>
    <script>
    (function() {
        var pub = document.getElementById('publish');
        if (!pub || !('IntersectionObserver' in window)) return;
        var draft = document.getElementById('save-post');

        var bar = document.createElement('div');
        bar.id = 'mtsn1-float-save';
        bar.setAttribute('role', 'region');
        bar.setAttribute('aria-label', 'Simpan cepat');
        bar.innerHTML =
            '<span class="mtsn1-fs-hint">Simpan perubahan</span>' +
            (draft ? '<button type="button" class="mtsn1-fs-btn mtsn1-fs-secondary" data-act="draft"></button>' : '') +
            '<button type="button" class="mtsn1-fs-btn mtsn1-fs-primary" data-act="publish"></button>' +
            '<button type="button" class="mtsn1-fs-top" data-act="top" title="Kembali ke atas" aria-label="Kembali ke atas">' +
                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="18 15 12 9 6 15"/></svg>' +
            '</button>';
        document.body.appendChild(bar);

        function syncLabels() {
            var p = bar.querySelector('[data-act="publish"]');
            if (p) p.textContent = pub.value || 'Perbarui';
            var d = bar.querySelector('[data-act="draft"]');
            if (d && draft) {
                d.textContent = draft.value || 'Simpan Draf';
                d.style.display = (draft.offsetParent === null) ? 'none' : '';
            }
        }

        bar.addEventListener('click', function(e) {
            var b = e.target.closest('[data-act]');
            if (!b) return;
            var act = b.getAttribute('data-act');
            if (act === 'top') {
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }
            var target = (act === 'draft') ? draft : pub;
            if (target && !target.disabled) {
                if (window.tinymce && window.tinymce.triggerSave) {
                    try { window.tinymce.triggerSave(); } catch (err) {}
                }
                target.click();
            }
        });

        new IntersectionObserver(function(entries) {
            syncLabels();
            bar.classList.toggle('is-visible', !entries[0].isIntersecting);
        }, { threshold: 0 }).observe(pub);
    })();
    </script>
    <?php
}
