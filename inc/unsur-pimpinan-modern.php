<?php
/**
 * Modul Halaman Unsur Pimpinan Madrasah (Versi Tailwind Modern)
 * Menggantikan poster JPG statis pada halaman Unsur Pimpinan
 * dengan tata letak hierarki piramida 1 -> 3 -> 2 responsif berbasis Tailwind CSS
 * serta editor WP-Admin & pencocokan foto otomatis dari direktori GTK.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Daftar bawaan 6 Unsur Pimpinan MTsN 1 Blitar (sesuai poster struktur resmi).
 */
function mtsn1_get_unsur_pimpinan_defaults() {
    $kepala_foto = get_template_directory_uri() . '/assets/img/kepala-madrasah.webp';

    return array(
        'title'    => 'Unsur Pimpinan MTsN 1 Blitar',
        'subtitle' => 'Sinergi kepemimpinan kepala madrasah, kepala tata usaha, dan para wakil kepala madrasah dalam menggerakkan layanan pendidikan bermutu.',
        'leaders'  => array(
            array(
                'role_key' => 'kepala',
                'jabatan'  => 'Kepala Madrasah',
                'nama'     => 'Drs. SIHABBUDIN',
                'tugas'    => 'Penanggung jawab utama kebijakan strategis, mutu pendidikan, supervisi akademik, dan pengembangan madrasah.',
                'foto'     => $kepala_foto,
            ),
            array(
                'role_key' => 'tu',
                'jabatan'  => 'Kepala Tata Usaha',
                'nama'     => 'Assad Ridlodin, S.Sos, M.M.',
                'tugas'    => 'Koordinator layanan ketatausahaan, kepegawaian, keuangan, serta administrasi persuratan dan arsip madrasah.',
                'foto'     => '',
            ),
            array(
                'role_key' => 'kurikulum',
                'jabatan'  => 'Waka Kurikulum',
                'nama'     => 'KHOIRUL ANWAR, M.Pd',
                'tugas'    => 'Pengelola perangkat pembelajaran, jadwal akademik, asesmen madrasah, serta inovasi kurikulum dan riset.',
                'foto'     => '',
            ),
            array(
                'role_key' => 'kesiswaan',
                'jabatan'  => 'Waka Kesiswaan',
                'nama'     => 'AGUS SYAIFUDIN Z., M.Pd',
                'tugas'    => 'Pembina kedisiplinan, OSIM, pembiasaan karakter Islami, ekstrakurikuler, serta pembinaan prestasi siswa.',
                'foto'     => '',
            ),
            array(
                'role_key' => 'humas',
                'jabatan'  => 'Waka Humas',
                'nama'     => 'ITA PRADITA, S.E., M.Pd.I',
                'tugas'    => 'Koordinator komunikasi publik, kemitraan komite dan masyarakat, layanan informasi, serta publikasi madrasah.',
                'foto'     => '',
            ),
            array(
                'role_key' => 'sarpras',
                'jabatan'  => 'Waka Sarpras',
                'nama'     => 'NADA FIRMANA, M.Pd',
                'tugas'    => 'Pengelola sarana prasarana pembelajaran, laboratorium, infrastruktur digital, dan lingkungan sehat ASRI.',
                'foto'     => '',
            ),
        ),
    );
}

/**
 * Cari profil & foto asli dari CPT GTK berdasarkan kesamaan nama inti (tanpa gelar).
 */
function mtsn1_find_gtk_match_for_leader( $nama ) {
    if ( ! class_exists( 'WP_Query' ) || '' === trim( (string) $nama ) ) {
        return array( 'foto' => '', 'link' => '' );
    }

    $strip_titles = function( $raw ) {
        $s = strtolower( (string) $raw );
        $s = preg_replace( '/\b(drs|dr|prof|hj|h|m\.?\s*pd\.?\s*i?|m\.?\s*m|s\.?\s*sos|s\.?\s*e|s\.?\s*pd\.?\s*i?|s\.?\s*ag|m\.?\s*si|m\.?\s*ag)\b\.?/i', ' ', $s );
        $s = preg_replace( '/[^a-z\s]/', ' ', $s );
        $s = trim( preg_replace( '/\s+/', ' ', $s ) );
        return $s;
    };

    $target_clean = $strip_titles( $nama );
    if ( strlen( $target_clean ) < 3 ) {
        return array( 'foto' => '', 'link' => '' );
    }
    $target_tokens = array_values( array_filter( explode( ' ', $target_clean ), function( $t ) {
        return strlen( $t ) >= 3;
    } ) );

    $gtk_q = new WP_Query( array(
        'post_type'              => 'gtk',
        'posts_per_page'         => 120,
        'post_status'            => 'publish',
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
    ) );

    $match = array( 'foto' => '', 'link' => '' );
    if ( $gtk_q->have_posts() ) {
        foreach ( $gtk_q->posts as $gp ) {
            $g_clean = $strip_titles( $gp->post_title );
            if ( empty( $g_clean ) ) {
                continue;
            }
            $hits = 0;
            foreach ( $target_tokens as $tk ) {
                if ( false !== strpos( $g_clean, $tk ) ) {
                    $hits++;
                }
            }
            $need = count( $target_tokens ) >= 2 ? 2 : 1;
            if ( $hits >= $need ) {
                $thumb = get_the_post_thumbnail_url( $gp->ID, 'medium_large' );
                $match = array(
                    'foto' => $thumb ? $thumb : '',
                    'link' => get_permalink( $gp->ID ),
                );
                break;
            }
        }
    }

    return $match;
}

/**
 * Ambil inisial 1-2 huruf dari nama pimpinan untuk fallback avatar bersih.
 */
function mtsn1_leader_initials( $nama ) {
    $clean = preg_replace( '/\b(Drs|Dr|Prof|H|Hj)\.?\s+/i', '', (string) $nama );
    $clean = trim( explode( ',', $clean )[0] );
    $parts = preg_split( '/\s+/', $clean );
    $init  = '';
    foreach ( $parts as $pt ) {
        if ( '' !== $pt ) {
            $init .= strtoupper( mb_substr( $pt, 0, 1 ) );
            if ( mb_strlen( $init ) >= 2 ) {
                break;
            }
        }
    }
    return '' !== $init ? $init : 'P';
}

/**
 * Ambil data Unsur Pimpinan aktif + perkaya foto/link dari GTK secara otomatis.
 */
function mtsn1_get_unsur_pimpinan_data( $post_id = 0 ) {
    $defaults = mtsn1_get_unsur_pimpinan_defaults();
    $saved    = get_option( 'mtsn1_unsur_pimpinan_settings', array() );
    if ( ! is_array( $saved ) ) {
        $saved = array();
    }

    $title    = ! empty( $saved['title'] ) ? $saved['title'] : $defaults['title'];
    $subtitle = ! empty( $saved['subtitle'] ) ? $saved['subtitle'] : $defaults['subtitle'];
    $leaders  = ! empty( $saved['leaders'] ) && is_array( $saved['leaders'] ) ? $saved['leaders'] : $defaults['leaders'];

    if ( $post_id > 0 ) {
        $meta_data = get_post_meta( $post_id, '_mtsn1_unsur_pimpinan_data', true );
        if ( is_array( $meta_data ) ) {
            if ( ! empty( $meta_data['title'] ) ) {
                $title = $meta_data['title'];
            }
            if ( ! empty( $meta_data['subtitle'] ) ) {
                $subtitle = $meta_data['subtitle'];
            }
            if ( ! empty( $meta_data['leaders'] ) && is_array( $meta_data['leaders'] ) ) {
                $leaders = $meta_data['leaders'];
            }
        }
    }

    // Lengkapi foto & tautan profil dari GTK jika kolom foto manual kosong
    foreach ( $leaders as $idx => $ld ) {
        $gtk_info = mtsn1_find_gtk_match_for_leader( $ld['nama'] ?? '' );
        if ( empty( $ld['foto'] ) && ! empty( $gtk_info['foto'] ) ) {
            $leaders[ $idx ]['foto'] = $gtk_info['foto'];
        }
        if ( empty( $leaders[ $idx ]['foto'] ) && 0 === $idx ) {
            $leaders[ $idx ]['foto'] = get_template_directory_uri() . '/assets/img/kepala-madrasah.webp';
        }
        $leaders[ $idx ]['gtk_link'] = $gtk_info['link'] ?? '';
        $leaders[ $idx ]['initials'] = mtsn1_leader_initials( $ld['nama'] ?? '' );
    }

    return array(
        'title'    => $title,
        'subtitle' => $subtitle,
        'leaders'  => $leaders,
    );
}

/**
 * Cari ID halaman Unsur Pimpinan berdasarkan slug maupun judul halaman ("Unsur Pimpinan").
 */
function mtsn1_find_unsur_pimpinan_page_ids() {
    $ids = array();
    foreach ( array( 'unsur-pimpinan', 'pimpinan' ) as $slug ) {
        $pg = get_page_by_path( $slug );
        if ( $pg && ! empty( $pg->ID ) ) {
            $ids[] = (int) $pg->ID;
        }
    }
    if ( function_exists( 'get_pages' ) ) {
        $pages = get_pages( array( 'post_status' => array( 'publish', 'draft', 'private' ) ) );
        foreach ( (array) $pages as $pg ) {
            if ( isset( $pg->post_title ) && false !== stripos( (string) $pg->post_title, 'pimpinan' ) ) {
                $ids[] = (int) $pg->ID;
            }
        }
    }
    return array_values( array_unique( array_filter( $ids ) ) );
}

/**
 * Router template otomatis agar halaman Unsur Pimpinan (termasuk slug lama seperti /sample-page/) memakai layout Tailwind modern.
 */
add_filter( 'template_include', function( $template ) {
    $obj         = is_page() ? get_queried_object() : null;
    $title_lower = ( $obj && isset( $obj->post_title ) ) ? strtolower( (string) $obj->post_title ) : '';
    $slug_lower  = ( $obj && isset( $obj->post_name ) ) ? strtolower( (string) $obj->post_name ) : '';
    $uri         = trim( parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );

    $matched_obj = $obj && ( false !== strpos( $title_lower, 'pimpinan' ) || false !== strpos( $slug_lower, 'pimpinan' ) );
    $matched_uri = (bool) preg_match( '#(?:unsur-pimpinan|pimpinan)/?$#i', $uri );
    $is_pimpinan = is_page( array( 'unsur-pimpinan', 'pimpinan' ) )
        || is_page_template( 'page-unsur-pimpinan.php' )
        || $matched_obj
        || $matched_uri;

    if ( $is_pimpinan ) {
        if ( $matched_uri && function_exists( 'is_404' ) && is_404() ) {
            status_header( 200 );
            global $wp_query;
            if ( isset( $wp_query ) ) {
                $wp_query->is_404 = false;
            }
        }
        $located = locate_template( array( 'page-unsur-pimpinan.php' ) );
        if ( ! empty( $located ) && file_exists( $located ) ) {
            return $located;
        }
        $fallback = get_template_directory() . '/page-unsur-pimpinan.php';
        if ( file_exists( $fallback ) ) {
            return $fallback;
        }
    }

    return $template;
}, 999 );

/**
 * Shortcode [mtsn1_unsur_pimpinan].
 */
add_shortcode( 'mtsn1_unsur_pimpinan', function() {
    ob_start();
    mtsn1_render_unsur_pimpinan_markup( get_the_ID() );
    return ob_get_clean();
} );

/**
 * Render markup Tailwind modern untuk halaman Unsur Pimpinan.
 */
function mtsn1_render_unsur_pimpinan_markup( $post_id = 0 ) {
    $up      = mtsn1_get_unsur_pimpinan_data( $post_id );
    $leaders = $up['leaders'];
    $head    = $leaders[0] ?? null;
    $row2    = array_slice( $leaders, 1, 3 ); // Kepala TU, Waka Kurikulum, Waka Kesiswaan
    $row3    = array_slice( $leaders, 4 );    // Waka Humas, Waka Sarpras (dan tambahan bila ada)

    $render_card = function( $item, $is_head = false ) {
        $nama     = $item['nama'] ?? '';
        $jabatan  = $item['jabatan'] ?? '';
        $tugas    = $item['tugas'] ?? '';
        $foto     = $item['foto'] ?? '';
        $gtk_link = $item['gtk_link'] ?? '';
        $initials = $item['initials'] ?? 'P';
        ?>
        <div class="up-card <?php echo $is_head ? 'up-card-head' : ''; ?>">
          <div class="up-hex-wrap <?php echo $is_head ? 'up-hex-lg' : ''; ?>">
            <div class="up-hex-inner">
              <?php if ( ! empty( $foto ) ) : ?>
                <img src="<?php echo esc_url( $foto ); ?>"
                     alt="<?php echo esc_attr( $nama . ' - ' . $jabatan ); ?>"
                     loading="lazy"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                <div class="up-initials" style="display:none;"><?php echo esc_html( $initials ); ?></div>
              <?php else : ?>
                <div class="up-initials"><?php echo esc_html( $initials ); ?></div>
              <?php endif; ?>
            </div>
          </div>

          <div class="up-ribbon"><?php echo esc_html( $jabatan ); ?></div>

          <h2 class="up-name <?php echo $is_head ? 'up-name-lg' : ''; ?>">
            <?php echo esc_html( $nama ); ?>
          </h2>

          <?php if ( ! empty( $tugas ) ) : ?>
            <p class="up-tugas"><?php echo esc_html( $tugas ); ?></p>
          <?php endif; ?>

          <?php if ( ! empty( $gtk_link ) ) : ?>
            <a href="<?php echo esc_url( $gtk_link ); ?>" class="up-profile-link">
              <span>Biodata GTK</span>
              <i class="fa-solid fa-arrow-right"></i>
            </a>
          <?php endif; ?>
        </div>
        <?php
    };
    ?>
    <style>
      .up-shell { background: #f1f5f9; padding: 34px 0 64px; min-height: 82vh; }
      .up-container { max-width: 1200px; margin: 0 auto; padding: 0 16px; }
      @media (min-width: 640px) { .up-container { padding: 0 24px; } }
      .up-hero {
        background: linear-gradient(135deg, #064e3b 0%, #0f766e 55%, #0d9488 100%);
        color: #ffffff; border-radius: 28px; padding: 30px 24px; text-align: center;
        position: relative; overflow: hidden; box-shadow: 0 20px 50px rgba(6, 78, 59, 0.22);
        margin-bottom: 34px;
      }
      @media (min-width: 768px) { .up-hero { padding: 40px 44px; } }
      .up-tree-top { display: flex; justify-content: center; position: relative; }
      .up-connector-down {
        display: none; width: 3px; height: 28px; margin: 0 auto;
        background: linear-gradient(180deg, #10b981, #f59e0b);
      }
      .up-connector-bar {
        display: none; max-width: 760px; height: 3px; margin: 0 auto 24px;
        background: linear-gradient(90deg, transparent, #10b981 15%, #f59e0b 50%, #10b981 85%, transparent);
      }
      @media (min-width: 1024px) {
        .up-connector-down { display: block; }
        .up-connector-bar { display: block; }
      }
      .up-card {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 26px; padding: 24px 20px 22px;
        text-align: center; box-shadow: 0 8px 26px rgba(15, 23, 42, 0.05);
        display: flex; flex-direction: column; align-items: center; transition: all .25s ease;
      }
      .up-card:hover { transform: translateY(-4px); border-color: #34d399; box-shadow: 0 18px 36px rgba(6, 78, 59, 0.12); }
      .up-card-head {
        width: 100%; max-width: 440px; border-top: 5px solid #f59e0b;
        background: linear-gradient(180deg, #ffffff 0%, #f0fdf4 100%);
        box-shadow: 0 16px 38px rgba(6, 78, 59, 0.12);
      }
      .up-hex-wrap {
        width: 138px; height: 152px; padding: 5px; margin-bottom: 14px;
        background: linear-gradient(135deg, #059669, #0d9488, #f59e0b);
        clip-path: polygon(50% 0%, 96% 25%, 96% 75%, 50% 100%, 4% 75%, 4% 25%);
        display: flex; align-items: center; justify-content: center;
      }
      .up-hex-lg { width: 162px; height: 178px; }
      .up-hex-inner {
        width: 100%; height: 100%; background: linear-gradient(180deg, #065f46 0%, #0f766e 100%);
        clip-path: polygon(50% 0%, 96% 25%, 96% 75%, 50% 100%, 4% 75%, 4% 25%);
        overflow: hidden; display: flex; align-items: center; justify-content: center;
      }
      .up-hex-inner img { width: 100%; height: 100%; object-fit: cover; object-position: top center; }
      .up-initials {
        width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;
        font-size: 34px; font-weight: 900; color: #fde68a; letter-spacing: 0.04em;
      }
      .up-ribbon {
        display: inline-block; padding: 5px 16px; border-radius: 999px;
        background: linear-gradient(90deg, #ea580c, #f59e0b); color: #ffffff;
        font-size: 11px; font-weight: 900; letter-spacing: 0.04em; text-transform: uppercase;
        box-shadow: 0 4px 12px rgba(234, 88, 12, 0.25); margin-bottom: 10px;
      }
      .up-name { font-size: 16.5px; font-weight: 900; color: #0f172a; margin: 0 0 8px; line-height: 1.3; }
      .up-name-lg { font-size: 20px; color: #064e3b; }
      .up-tugas { font-size: 12.5px; color: #475569; line-height: 1.6; margin: 0 0 12px; max-width: 300px; }
      .up-profile-link {
        margin-top: auto; display: inline-flex; align-items: center; gap: 6px;
        padding: 7px 14px; border-radius: 10px; background: #ecfdf5; border: 1px solid #a7f3d0;
        color: #047857; font-size: 11.5px; font-weight: 800; text-decoration: none; transition: all .2s;
      }
      .up-profile-link:hover { background: #059669; color: #ffffff; }
      .up-grid-3 { display: grid; grid-template-columns: 1fr; gap: 22px; }
      @media (min-width: 768px) { .up-grid-3 { grid-template-columns: repeat(3, 1fr); } }
      .up-grid-2-wrap {
        display: grid; grid-template-columns: 1fr; gap: 22px; max-width: 800px; margin: 24px auto 0;
      }
      @media (min-width: 768px) { .up-grid-2-wrap { grid-template-columns: repeat(2, 1fr); } }
      .up-footer-cta {
        margin-top: 38px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 22px; padding: 22px 26px;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px;
      }
    </style>

    <div class="up-shell">
      <div class="up-container">

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-slate-500 mb-6 flex-wrap">
          <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="hover:text-emerald-700">Beranda</a>
          <span>/</span>
          <span class="text-slate-600">Profil Madrasah</span>
          <span>/</span>
          <span class="text-emerald-700 font-bold">Unsur Pimpinan</span>
        </nav>

        <!-- HERO STRUKTUR PIMPINAN -->
        <section class="up-hero">
          <span style="display:inline-flex; align-items:center; gap:7px; padding:5px 14px; border-radius:999px; background:rgba(255,255,255,0.14); border:1px solid rgba(255,255,255,0.25); color:#fde68a; font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:0.06em;">
            <i class="fa-solid fa-sitemap"></i> Struktur Kepemimpinan Madrasah
          </span>
          <h1 style="font-size:clamp(1.65rem, 3.3vw, 2.5rem); font-weight:900; margin:12px 0 8px; line-height:1.2; color:#ffffff;">
            <?php echo esc_html( $up['title'] ); ?>
          </h1>
          <p style="font-size:14px; color:#d1fae5; max-width:680px; margin:0 auto; line-height:1.65;">
            <?php echo esc_html( $up['subtitle'] ); ?>
          </p>
        </section>

        <!-- TINGKAT 1: KEPALA MADRASAH -->
        <?php if ( $head ) : ?>
          <div class="up-tree-top">
            <?php $render_card( $head, true ); ?>
          </div>
          <div class="up-connector-down"></div>
          <div class="up-connector-bar"></div>
        <?php endif; ?>

        <!-- TINGKAT 2: KEPALA TU, WAKA KURIKULUM, WAKA KESISWAAN (3 KOLOM) -->
        <?php if ( ! empty( $row2 ) ) : ?>
          <div class="up-grid-3">
            <?php foreach ( $row2 as $item ) { $render_card( $item, false ); } ?>
          </div>
        <?php endif; ?>

        <!-- TINGKAT 3: WAKA HUMAS & WAKA SARPRAS (2 KOLOM TERPUSAT) -->
        <?php if ( ! empty( $row3 ) ) : ?>
          <div class="up-grid-2-wrap">
            <?php foreach ( $row3 as $item ) { $render_card( $item, false ); } ?>
          </div>
        <?php endif; ?>

        <!-- TAUTAN KE DIREKTORI GTK & VISI MISI -->
        <div class="up-footer-cta">
          <div>
            <strong style="display:block; font-size:16px; color:#0f172a;">Lihat Seluruh Dewan Guru &amp; Staf Madrasah</strong>
            <span style="font-size:13px; color:#475569;">Jelajahi profil lengkap GTK MTsN 1 Blitar serta arah visi misi lembaga.</span>
          </div>
          <div style="display:flex; flex-wrap:wrap; gap:10px;">
            <a href="<?php echo esc_url( get_post_type_archive_link( 'gtk' ) ?: home_url( '/gtk' ) ); ?>" style="display:inline-flex; align-items:center; gap:7px; padding:10px 16px; border-radius:12px; background:#059669; color:#ffffff; font-size:12.5px; font-weight:800; text-decoration:none;">
              <i class="fa-solid fa-users"></i> Direktori GTK &rarr;
            </a>
            <a href="<?php echo esc_url( home_url( '/visi-misi/' ) ); ?>" style="display:inline-flex; align-items:center; gap:7px; padding:10px 16px; border-radius:12px; background:#f8fafc; border:1.5px solid #cbd5e1; color:#0f172a; font-size:12.5px; font-weight:800; text-decoration:none;">
              <i class="fa-solid fa-compass text-emerald-700"></i> Visi &amp; Misi
            </a>
          </div>
        </div>

      </div>
    </div>
    <?php
}

/**
 * Meta Box langsung di Halaman Edit "Unsur Pimpinan" (WP-Admin -> Halaman & Tampilan -> Halaman).
 */
add_action( 'add_meta_boxes', function() {
    global $post;
    if ( ! $post || 'page' !== $post->post_type ) {
        return;
    }
    $slug  = strtolower( (string) $post->post_name );
    $title = strtolower( (string) $post->post_title );
    $tpl   = get_page_template_slug( $post->ID );

    if ( strpos( $slug, 'pimpinan' ) !== false || strpos( $title, 'pimpinan' ) !== false || 'page-unsur-pimpinan.php' === $tpl ) {
        add_meta_box(
            'mtsn1_unsur_pimpinan_box',
            '✨ Editor Modern Unsur Pimpinan (Versi Tailwind)',
            'mtsn1_render_unsur_pimpinan_metabox',
            'page',
            'normal',
            'high'
        );
    }
} );

function mtsn1_render_unsur_pimpinan_metabox( $post ) {
    if ( function_exists( 'wp_enqueue_media' ) ) {
        wp_enqueue_media();
    }
    wp_nonce_field( 'mtsn1_up_meta_action', 'mtsn1_up_meta_nonce' );
    $up = mtsn1_get_unsur_pimpinan_data( $post->ID );
    ?>
    <div style="padding:8px 4px;">
      <div style="padding:10px 14px; border-radius:10px; background:#ecfdf5; border:1px solid #6ee7b7; color:#065f46; font-size:12.5px; margin-bottom:14px;">
        <strong>Info Tampilan:</strong> Halaman ini otomatis memakai tata letak <strong>Tailwind Modern</strong> menggantikan poster gambar statis. Foto juga otomatis diambil dari data <strong>GTK</strong> bila kolom URL foto dikosongkan.
      </div>
      <?php mtsn1_render_unsur_pimpinan_form_fields( $up ); ?>
    </div>
    <?php
}

/**
 * Helper field form bersama untuk Meta Box & Halaman Submenu Admin Unsur Pimpinan.
 */
function mtsn1_render_unsur_pimpinan_form_fields( $up ) {
    ?>
    <div style="display:grid; grid-template-columns:1fr; gap:12px; margin-bottom:16px;">
      <div>
        <label style="font-weight:700; display:block; margin-bottom:4px;">Judul Bagian</label>
        <input type="text" name="up_title" value="<?php echo esc_attr( $up['title'] ); ?>" style="width:100%; padding:8px 12px; border-radius:10px; border:1.5px solid #cbd5e1;">
      </div>
      <div>
        <label style="font-weight:700; display:block; margin-bottom:4px;">Deskripsi Pengantar</label>
        <input type="text" name="up_subtitle" value="<?php echo esc_attr( $up['subtitle'] ); ?>" style="width:100%; padding:8px 12px; border-radius:10px; border:1.5px solid #cbd5e1;">
      </div>
    </div>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:14px;">
      <?php foreach ( $up['leaders'] as $i => $ld ) : ?>
        <div style="background:#f8fafc; border:1.5px solid #e2e8f0; border-radius:14px; padding:14px;">
          <strong style="display:block; font-size:12px; color:#047857; margin-bottom:8px;">Pejabat #<?php echo (int) ( $i + 1 ); ?></strong>
          <input type="hidden" name="up_leaders[<?php echo (int) $i; ?>][role_key]" value="<?php echo esc_attr( $ld['role_key'] ?? ( 'role_' . $i ) ); ?>">
          <div style="margin-bottom:8px;">
            <label style="font-size:11.5px; font-weight:700; display:block; margin-bottom:3px;">Jabatan</label>
            <input type="text" name="up_leaders[<?php echo (int) $i; ?>][jabatan]" value="<?php echo esc_attr( $ld['jabatan'] ?? '' ); ?>" style="width:100%; padding:7px 10px; border-radius:8px; border:1px solid #cbd5e1;">
          </div>
          <div style="margin-bottom:8px;">
            <label style="font-size:11.5px; font-weight:700; display:block; margin-bottom:3px;">Nama Lengkap &amp; Gelar</label>
            <input type="text" name="up_leaders[<?php echo (int) $i; ?>][nama]" value="<?php echo esc_attr( $ld['nama'] ?? '' ); ?>" style="width:100%; padding:7px 10px; border-radius:8px; border:1px solid #cbd5e1; font-weight:700;">
          </div>
          <div style="margin-bottom:8px;">
            <label style="font-size:11.5px; font-weight:700; display:block; margin-bottom:3px;">Uraian Tugas Singkat</label>
            <textarea name="up_leaders[<?php echo (int) $i; ?>][tugas]" rows="2" style="width:100%; padding:7px 10px; border-radius:8px; border:1px solid #cbd5e1; font-size:12px;"><?php echo esc_textarea( $ld['tugas'] ?? '' ); ?></textarea>
          </div>
          <div>
            <label style="font-size:11.5px; font-weight:700; display:block; margin-bottom:3px;">URL Foto (kosongkan = ambil dari GTK)</label>
            <div style="display:flex; gap:6px;">
              <input type="text" id="up_foto_<?php echo (int) $i; ?>" name="up_leaders[<?php echo (int) $i; ?>][foto]" value="<?php echo esc_attr( $ld['foto'] ?? '' ); ?>" style="flex:1; padding:6px 10px; border-radius:8px; border:1px solid #cbd5e1; font-size:12px;">
              <button type="button" class="button up-pick-media" data-target="up_foto_<?php echo (int) $i; ?>">Pilih Foto</button>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <script>
      document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.up-pick-media').forEach(function(btn) {
          btn.addEventListener('click', function(e) {
            e.preventDefault();
            if (!window.wp || !wp.media) return;
            var targetId = btn.getAttribute('data-target');
            var frame = wp.media({ title: 'Pilih Foto Pimpinan', button: { text: 'Gunakan Foto' }, multiple: false });
            frame.on('select', function() {
              var att = frame.state().get('selection').first().toJSON();
              var inp = document.getElementById(targetId);
              if (inp && att && att.url) inp.value = att.url;
            });
            frame.open();
          });
        });
      });
    </script>
    <?php
}

function mtsn1_sanitize_unsur_pimpinan_post_payload() {
    $title    = sanitize_text_field( wp_unslash( $_POST['up_title'] ?? '' ) );
    $subtitle = sanitize_text_field( wp_unslash( $_POST['up_subtitle'] ?? '' ) );
    $raw      = isset( $_POST['up_leaders'] ) && is_array( $_POST['up_leaders'] ) ? wp_unslash( $_POST['up_leaders'] ) : array();
    $leaders  = array();

    foreach ( $raw as $item ) {
        if ( ! is_array( $item ) ) {
            continue;
        }
        $nama = sanitize_text_field( $item['nama'] ?? '' );
        $jab  = sanitize_text_field( $item['jabatan'] ?? '' );
        if ( '' === $nama && '' === $jab ) {
            continue;
        }
        $leaders[] = array(
            'role_key' => sanitize_key( $item['role_key'] ?? '' ),
            'jabatan'  => $jab,
            'nama'     => $nama,
            'tugas'    => sanitize_textarea_field( $item['tugas'] ?? '' ),
            'foto'     => esc_url_raw( $item['foto'] ?? '' ),
        );
    }

    return array(
        'title'    => $title,
        'subtitle' => $subtitle,
        'leaders'  => $leaders,
    );
}

add_action( 'save_post_page', function( $post_id ) {
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( ! isset( $_POST['mtsn1_up_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mtsn1_up_meta_nonce'] ) ), 'mtsn1_up_meta_action' ) ) {
        return;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $payload = mtsn1_sanitize_unsur_pimpinan_post_payload();
    update_post_meta( $post_id, '_mtsn1_unsur_pimpinan_data', $payload );
    update_option( 'mtsn1_unsur_pimpinan_settings', $payload );
} );

/**
 * Submenu WP-Admin: HALAMAN & TAMPILAN -> Unsur Pimpinan
 */
add_action( 'admin_menu', function() {
    add_submenu_page(
        'edit.php?post_type=page',
        'Editor Unsur Pimpinan Madrasah',
        'Unsur Pimpinan',
        'edit_pages',
        'mtsn1-unsur-pimpinan',
        'mtsn1_render_unsur_pimpinan_admin_page'
    );
} );

function mtsn1_render_unsur_pimpinan_admin_page() {
    if ( ! current_user_can( 'edit_pages' ) ) {
        return;
    }
    if ( function_exists( 'wp_enqueue_media' ) ) {
        wp_enqueue_media();
    }

    $page_ids = mtsn1_find_unsur_pimpinan_page_ids();
    $notice   = '';
    if ( isset( $_POST['mtsn1_save_up_page'] ) && check_admin_referer( 'mtsn1_up_admin_action', 'mtsn1_up_admin_nonce' ) ) {
        $payload = mtsn1_sanitize_unsur_pimpinan_post_payload();
        update_option( 'mtsn1_unsur_pimpinan_settings', $payload );

        foreach ( $page_ids as $pid ) {
            update_post_meta( $pid, '_mtsn1_unsur_pimpinan_data', $payload );
        }
        if ( function_exists( 'do_action' ) ) {
            do_action( 'litespeed_purge_all' );
        }
        $notice = 'Data Unsur Pimpinan berhasil disimpan dan langsung diperbarui di website!';
    }

    $target_page_id = ! empty( $page_ids ) ? (int) $page_ids[0] : 0;
    $public_url     = $target_page_id > 0 ? get_permalink( $target_page_id ) : home_url( '/unsur-pimpinan/' );
    $up             = mtsn1_get_unsur_pimpinan_data( $target_page_id );
    ?>
    <div class="wrap" style="max-width:1100px; margin-top:16px;">
      <h1 style="font-size:22px; font-weight:800; margin-bottom:6px;">Editor Unsur Pimpinan Madrasah (Versi Tailwind Modern)</h1>
      <p style="color:#475569; margin-top:0;">Kelola nama, jabatan, uraian tugas, dan foto pimpinan yang menggantikan poster JPG di halaman <a href="<?php echo esc_url( $public_url ); ?>" target="_blank"><?php echo esc_html( $public_url ); ?></a>.</p>

      <?php if ( $notice ) : ?>
        <div class="notice notice-success is-dismissible"><p><strong><?php echo esc_html( $notice ); ?></strong></p></div>
      <?php endif; ?>

      <form method="post" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:16px; padding:22px;">
        <?php wp_nonce_field( 'mtsn1_up_admin_action', 'mtsn1_up_admin_nonce' ); ?>
        <?php mtsn1_render_unsur_pimpinan_form_fields( $up ); ?>
        <div style="margin-top:18px;">
          <button type="submit" name="mtsn1_save_up_page" value="1" class="button button-primary button-large" style="background:#059669; border-color:#059669; font-weight:700;">
            💾 Simpan Unsur Pimpinan
          </button>
          <a href="<?php echo esc_url( $public_url ); ?>" target="_blank" class="button button-large" style="margin-left:8px;">Lihat Halaman Publik &rarr;</a>
        </div>
      </form>
    </div>
    <?php
}
