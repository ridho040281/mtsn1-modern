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
