<?php
/**
 * Modul Halaman Visi & Misi Madrasah (Versi Tailwind Modern)
 * Menggantikan tampilan poster JPG statis pada halaman Visi, Misi Madrasah
 * menjadi tata letak responsif Tailwind CSS sekaligus menyediakan editor terpadu di WP-Admin.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Nilai bawaan Visi, Misi, & Identitas Pimpinan MTsN 1 Blitar.
 */
function mtsn1_get_visi_misi_defaults() {
    $kepala_nama = function_exists( 'get_theme_mod' ) ? get_theme_mod( 'kepala_sekolah', 'Drs. SIHABBUDIN' ) : 'Drs. SIHABBUDIN';
    $foto_kepala = '';

    // Cari potret pimpinan dari CPT editorial bila tersedia
    if ( class_exists( 'WP_Query' ) ) {
        $ed_q = new WP_Query( array(
            'post_type'      => 'editorial',
            'posts_per_page' => 1,
            'post_status'    => 'publish',
            'no_found_rows'  => true,
        ) );
        if ( $ed_q->have_posts() ) {
            while ( $ed_q->have_posts() ) {
                $ed_q->the_post();
                $custom_foto = get_post_meta( get_the_ID(), '_foto_kepala_depan', true );
                if ( ! empty( $custom_foto ) ) {
                    $foto_kepala = $custom_foto;
                } elseif ( has_post_thumbnail() ) {
                    $foto_kepala = get_the_post_thumbnail_url( get_the_ID(), 'full' );
                }
            }
            wp_reset_postdata();
        }
    }

    if ( empty( $foto_kepala ) || strpos( $foto_kepala, 'DSC05956' ) !== false || strpos( $foto_kepala, 'sihab-web-copy' ) !== false ) {
        $foto_kepala = get_template_directory_uri() . '/assets/img/kepala-madrasah.webp';
    }

    return array(
        'visi'           => 'Terwujudnya Generasi Unggul dalam Mutu, Berpijak pada Iman & Taqwa, dengan Berwawasan Pada Lingkungan Sehat dan ASRI',
        'visi_sub'       => 'Arah kebijakan dan komitmen bersama seluruh sivitas akademika MTsN 1 Blitar dalam menyelenggarakan pendidikan bermutu, berkarakter Islami, serta peduli lingkungan.',
        'misi'           => array(
            'Mengembangkan kurikulum dengan mengoptimalkan proses belajar mengajar secara disiplin, efektif dan efisien.',
            'Mengupayakan terlaksananya ilmu amaliyah dan amal ilmiah.',
            'Menambah wacana pengembangan diri dengan mengoptimalkan proses ekstrakurikuler.',
            'Mengembangkan kualitas tenaga pendidik dan kependidikan.',
            'Meningkatkan dan mengoptimalkan mutu lulusan.',
            'Meningkatkan kegiatan ibadah dilandasi iman dan taqwa.',
            'Menciptakan suasana kekeluargaan antara Guru karyawan/i dan peserta didik.',
            'Menciptakan suasana berwawasan lingkungan yang sehat dan asri.',
            'Menggalang partisipasi masyarakat dalam peningkatan mutu madrasah baik fisik maupun non fisik.',
        ),
        'tujuan'         => 'Membentuk peserta didik yang beriman dan bertakwa kepada Allah SWT, berakhlakul karimah, berprestasi di bidang akademik maupun non-akademik, menguasai IPTEK, serta membudayakan pola hidup sehat dan peduli kelestarian lingkungan madrasah.',
        'kepala_nama'    => $kepala_nama,
        'kepala_jabatan' => 'Kepala MTsN 1 Blitar',
        'kepala_foto'    => $foto_kepala,
    );
}

/**
 * Normalisasi baris teks misi menjadi array bersih.
 */
function mtsn1_parse_misi_lines( $raw_text ) {
    if ( is_array( $raw_text ) ) {
        $lines = $raw_text;
    } else {
        $lines = preg_split( '/\r\n|\r|\n/', (string) $raw_text );
    }

    $clean = array();
    foreach ( (array) $lines as $line ) {
        $line = trim( preg_replace( '/^\s*\d+[\.\)]\s*/', '', (string) $line ) );
        if ( '' !== $line ) {
            $clean[] = $line;
        }
    }
    return $clean;
}

/**
 * Ambil data Visi & Misi aktif (prioritas: post meta halaman -> option global -> bawaan).
 */
function mtsn1_get_visi_misi_data( $post_id = 0 ) {
    $defaults = mtsn1_get_visi_misi_defaults();
    $saved    = get_option( 'mtsn1_visi_misi_settings', array() );
    if ( ! is_array( $saved ) ) {
        $saved = array();
    }

    $data = array(
        'visi'           => ! empty( $saved['visi'] ) ? $saved['visi'] : $defaults['visi'],
        'visi_sub'       => ! empty( $saved['visi_sub'] ) ? $saved['visi_sub'] : $defaults['visi_sub'],
        'misi'           => ! empty( $saved['misi'] ) ? mtsn1_parse_misi_lines( $saved['misi'] ) : $defaults['misi'],
        'tujuan'         => ! empty( $saved['tujuan'] ) ? $saved['tujuan'] : $defaults['tujuan'],
        'kepala_nama'    => ! empty( $saved['kepala_nama'] ) ? $saved['kepala_nama'] : $defaults['kepala_nama'],
        'kepala_jabatan' => ! empty( $saved['kepala_jabatan'] ) ? $saved['kepala_jabatan'] : $defaults['kepala_jabatan'],
        'kepala_foto'    => ! empty( $saved['kepala_foto'] ) ? $saved['kepala_foto'] : $defaults['kepala_foto'],
    );

    if ( $post_id > 0 ) {
        $meta_visi = get_post_meta( $post_id, '_mtsn1_visi_text', true );
        if ( '' !== trim( (string) $meta_visi ) ) {
            $data['visi'] = trim( (string) $meta_visi );
        }
        $meta_sub = get_post_meta( $post_id, '_mtsn1_visi_sub', true );
        if ( '' !== trim( (string) $meta_sub ) ) {
            $data['visi_sub'] = trim( (string) $meta_sub );
        }
        $meta_misi = get_post_meta( $post_id, '_mtsn1_misi_lines', true );
        $parsed_m  = mtsn1_parse_misi_lines( $meta_misi );
        if ( ! empty( $parsed_m ) ) {
            $data['misi'] = $parsed_m;
        }
        $meta_tujuan = get_post_meta( $post_id, '_mtsn1_visi_tujuan', true );
        if ( '' !== trim( (string) $meta_tujuan ) ) {
            $data['tujuan'] = trim( (string) $meta_tujuan );
        }
        $meta_k_nama = get_post_meta( $post_id, '_mtsn1_kepala_nama', true );
        if ( '' !== trim( (string) $meta_k_nama ) ) {
            $data['kepala_nama'] = trim( (string) $meta_k_nama );
        }
        $meta_k_foto = get_post_meta( $post_id, '_mtsn1_kepala_foto', true );
        if ( '' !== trim( (string) $meta_k_foto ) ) {
            $data['kepala_foto'] = trim( (string) $meta_k_foto );
        }
    }

    if ( empty( $data['misi'] ) ) {
        $data['misi'] = $defaults['misi'];
    }

    return $data;
}

/**
 * Format teks Visi dengan sorotan tipografi modern secara aman.
 */
function mtsn1_format_visi_headline_html( $visi_text ) {
    $safe = esc_html( (string) $visi_text );

    $replacements = array(
        '/(Terwujudnya\s+Generasi)/i'             => '<span class="vm-hl-gen">$1</span>',
        '/(Unggul\s+dalam\s+Mutu)/i'              => '<span class="vm-hl-mutu">$1</span>',
        '/(Iman\s*(?:&amp;|&)\s*Taqwa)/i'         => '<span class="vm-hl-iman">$1</span>',
        '/(Lingkungan\s+Sehat\s+dan\s+ASRI)/i'    => '<span class="vm-hl-asri">$1</span>',
    );

    foreach ( $replacements as $pattern => $rep ) {
        $safe = preg_replace( $pattern, $rep, $safe, 1 );
    }

    return $safe;
}

/**
 * Router template otomatis agar URL /visi-misi dan /visi-misi-madrasah memakai layout Tailwind modern.
 */
add_filter( 'template_include', function( $template ) {
    $obj          = is_page() ? get_queried_object() : null;
    $title_lower  = ( $obj && isset( $obj->post_title ) ) ? strtolower( (string) $obj->post_title ) : '';
    $slug_lower   = ( $obj && isset( $obj->post_name ) ) ? strtolower( (string) $obj->post_name ) : '';
    $uri          = trim( parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
    $is_visi_page = is_page( array( 'visi-misi', 'visi-misi-madrasah' ) )
        || is_page_template( 'page-visi-misi.php' )
        || ( $obj && ( ( false !== strpos( $title_lower, 'visi' ) && false !== strpos( $title_lower, 'misi' ) ) || false !== strpos( $slug_lower, 'visi-misi' ) ) )
        || (bool) preg_match( '#visi-misi(?:-madrasah)?/?$#i', $uri );

    if ( $is_visi_page ) {
        $located = locate_template( array( 'page-visi-misi.php' ) );
        if ( ! empty( $located ) && file_exists( $located ) ) {
            return $located;
        }
        $fallback = get_template_directory() . '/page-visi-misi.php';
        if ( file_exists( $fallback ) ) {
            return $fallback;
        }
    }

    return $template;
}, 999 );

/**
 * Shortcode [mtsn1_visi_misi] bila ingin disisipkan pada halaman statis mana pun.
 */
add_shortcode( 'mtsn1_visi_misi', function() {
    ob_start();
    mtsn1_render_visi_misi_markup( get_the_ID() );
    return ob_get_clean();
} );

/**
 * Render markup modern Tailwind Visi & Misi Madrasah.
 */
function mtsn1_render_visi_misi_markup( $post_id = 0 ) {
    $vm      = mtsn1_get_visi_misi_data( $post_id );
    $pilars  = array(
        array(
            'no'    => '01',
            'title' => 'Generasi Unggul',
            'desc'  => 'Mencetak insan cendekia yang adaptif, berdaya saing global, dan berakhlak mulia.',
            'icon'  => 'fa-solid fa-crown',
            'bg'    => '#fef3c7',
            'fg'    => '#b45309',
        ),
        array(
            'no'    => '02',
            'title' => 'Unggul dalam Mutu',
            'desc'  => 'Optimalisasi pembelajaran aktif, riset sains, dan pencapaian prestasi akademik maupun non-akademik.',
            'icon'  => 'fa-solid fa-award',
            'bg'    => '#dbeafe',
            'fg'    => '#1d4ed8',
        ),
        array(
            'no'    => '03',
            'title' => 'Iman & Taqwa',
            'desc'  => 'Landasan spiritual melalui ilmu amaliyah, amal ilmiah, dan pembiasaan ibadah setiap hari.',
            'icon'  => 'fa-solid fa-mosque',
            'bg'    => '#d1fae5',
            'fg'    => '#047857',
        ),
        array(
            'no'    => '04',
            'title' => 'Lingkungan Sehat & ASRI',
            'desc'  => 'Budaya madrasah Adiwiyata yang bersih, hijau, sehat, kekeluargaan, dan nyaman untuk belajar.',
            'icon'  => 'fa-solid fa-leaf',
            'bg'    => '#ccfbf1',
            'fg'    => '#0f766e',
        ),
    );
    ?>
    <style>
      .vm-page-shell { background: #f1f5f9; padding: 34px 0 64px; min-height: 80vh; }
      .vm-container { max-width: 1200px; margin: 0 auto; padding: 0 16px; }
      @media (min-width: 640px) { .vm-container { padding: 0 24px; } }
      .vm-hero-card {
        position: relative; overflow: hidden; border-radius: 28px;
        background: linear-gradient(135deg, #064e3b 0%, #0f766e 52%, #134e4a 100%);
        color: #ffffff; padding: 30px 24px; box-shadow: 0 24px 55px rgba(6, 78, 59, 0.24);
        border: 1px solid rgba(167, 243, 208, 0.25);
      }
      @media (min-width: 768px) { .vm-hero-card { padding: 46px 48px; } }
      .vm-hex-bg {
        position: absolute; top: -40px; left: -30px; width: 320px; height: 320px; opacity: 0.14; pointer-events: none;
      }
      .vm-hero-grid { display: grid; grid-template-columns: 1fr; gap: 28px; align-items: center; position: relative; z-index: 2; }
      @media (min-width: 1024px) { .vm-hero-grid { grid-template-columns: minmax(0, 7fr) minmax(0, 5fr); gap: 36px; } }
      .vm-visi-headline {
        font-size: clamp(1.55rem, 3.1vw, 2.55rem); font-weight: 900; line-height: 1.28; color: #ffffff; margin: 14px 0 16px;
      }
      .vm-hl-gen { color: #fef08a; }
      .vm-hl-mutu {
        display: inline-block; background: linear-gradient(90deg, #f97316, #f59e0b); color: #ffffff;
        padding: 1px 10px; border-radius: 10px; box-shadow: 0 6px 16px rgba(245, 158, 11, 0.28);
      }
      .vm-hl-iman { color: #6ee7b7; text-decoration: underline; text-decoration-color: #fbbf24; text-underline-offset: 6px; }
      .vm-hl-asri { color: #fde68a; font-weight: 900; }
      .vm-portrait-box {
        position: relative; max-width: 340px; margin: 0 auto; background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.22); border-radius: 26px; padding: 14px 14px 0; backdrop-filter: blur(8px);
      }
      .vm-portrait-box img {
        width: 100%; max-height: 390px; object-fit: contain; object-position: bottom; display: block; margin: 0 auto;
        filter: drop-shadow(0 16px 28px rgba(0, 0, 0, 0.35));
      }
      .vm-portrait-badge {
        position: relative; margin: -24px 8px 14px; background: #ffffff; color: #0f172a;
        border-radius: 16px; padding: 11px 16px; box-shadow: 0 12px 26px rgba(6, 78, 59, 0.28); text-align: center;
      }
      .vm-pilars-grid { display: grid; grid-template-columns: 1fr; gap: 16px; margin-top: 24px; }
      @media (min-width: 640px) { .vm-pilars-grid { grid-template-columns: repeat(2, 1fr); } }
      @media (min-width: 1024px) { .vm-pilars-grid { grid-template-columns: repeat(4, 1fr); } }
      .vm-pilar-card {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 22px; padding: 20px;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04); transition: transform .2s, box-shadow .2s;
      }
      .vm-pilar-card:hover { transform: translateY(-3px); box-shadow: 0 14px 28px rgba(6, 78, 59, 0.1); border-color: #6ee7b7; }
      .vm-misi-section { margin-top: 38px; }
      .vm-misi-grid { display: grid; grid-template-columns: 1fr; gap: 16px; }
      @media (min-width: 768px) { .vm-misi-grid { grid-template-columns: repeat(2, 1fr); } }
      @media (min-width: 1024px) { .vm-misi-grid { grid-template-columns: repeat(3, 1fr); } }
      .vm-misi-card {
        background: #ffffff; border: 1px solid #e2e8f0; border-top: 4px solid #059669; border-radius: 20px; padding: 20px;
        display: flex; align-items: flex-start; gap: 14px; box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04); transition: all .2s;
      }
      .vm-misi-card:hover { border-top-color: #f59e0b; box-shadow: 0 14px 28px rgba(6, 78, 59, 0.1); transform: translateY(-2px); }
      .vm-misi-num {
        width: 38px; height: 38px; border-radius: 12px; background: linear-gradient(135deg, #065f46, #0d9488);
        color: #ffffff; font-size: 14px; font-weight: 900; display: flex; align-items: center; justify-content: center; flex-shrink: 0;
      }
      .vm-tujuan-card {
        margin-top: 34px; background: linear-gradient(135deg, #ffffff 0%, #ecfdf5 100%);
        border: 1.5px solid #a7f3d0; border-radius: 24px; padding: 26px 28px;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 20px;
      }
    </style>

    <div class="vm-page-shell">
      <div class="vm-container">

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-slate-500 mb-6 flex-wrap">
          <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="hover:text-emerald-700">Beranda</a>
          <span>/</span>
          <span class="text-slate-600">Profil Madrasah</span>
          <span>/</span>
          <span class="text-emerald-700 font-bold">Visi, Misi &amp; Tujuan</span>
        </nav>

        <!-- HERO VISI MADRASAH -->
        <section class="vm-hero-card">
          <svg class="vm-hex-bg" viewBox="0 0 200 200" fill="none" stroke="currentColor" stroke-width="2">
            <polygon points="50,10 90,32 90,78 50,100 10,78 10,32" />
            <polygon points="130,10 170,32 170,78 130,100 90,78 90,32" />
            <polygon points="90,78 130,100 130,146 90,168 50,146 50,100" />
          </svg>

          <div class="vm-hero-grid">
            <div>
              <div style="display:inline-flex; align-items:center; gap:8px; padding:6px 14px; border-radius:999px; background:rgba(255,255,255,0.14); border:1px solid rgba(255,255,255,0.22); font-size:11.5px; font-weight:800; letter-spacing:0.06em; text-transform:uppercase; color:#fde68a;">
                <i class="fa-solid fa-compass"></i> Visi Resmi MTsN 1 Blitar
              </div>

              <h1 class="vm-visi-headline">
                &ldquo;<?php echo mtsn1_format_visi_headline_html( $vm['visi'] ); ?>&rdquo;
              </h1>

              <p style="font-size:14.5px; line-height:1.7; color:#d1fae5; max-width:620px; margin:0 0 22px;">
                <?php echo esc_html( $vm['visi_sub'] ); ?>
              </p>

              <div style="display:flex; flex-wrap:wrap; gap:10px;">
                <a href="#misi-madrasah" style="display:inline-flex; align-items:center; gap:8px; padding:10px 18px; border-radius:12px; background:#fbbf24; color:#064e3b; font-size:13px; font-weight:900; text-decoration:none; box-shadow:0 8px 20px rgba(251,191,36,0.3);">
                  <i class="fa-solid fa-list-check"></i> Lihat <?php echo count( $vm['misi'] ); ?> Misi Madrasah
                </a>
                <a href="<?php echo esc_url( home_url( '/prestasi' ) ); ?>" style="display:inline-flex; align-items:center; gap:8px; padding:10px 18px; border-radius:12px; background:rgba(255,255,255,0.14); border:1px solid rgba(255,255,255,0.26); color:#ffffff; font-size:13px; font-weight:800; text-decoration:none;">
                  <i class="fa-solid fa-trophy text-amber-300"></i> Bukti Capaian Prestasi
                </a>
              </div>
            </div>

            <div>
              <div class="vm-portrait-box">
                <img src="<?php echo esc_url( $vm['kepala_foto'] ); ?>"
                     alt="<?php echo esc_attr( $vm['kepala_nama'] . ' - ' . $vm['kepala_jabatan'] ); ?>"
                     loading="eager"
                     onerror="this.onerror=null; this.src='<?php echo esc_url( get_template_directory_uri() . '/assets/img/kepala-madrasah.webp' ); ?>';">
                <div class="vm-portrait-badge">
                  <strong style="display:block; font-size:15px; font-weight:900; color:#064e3b;"><?php echo esc_html( $vm['kepala_nama'] ); ?></strong>
                  <span style="display:block; font-size:11.5px; font-weight:700; color:#0d9488;"><?php echo esc_html( $vm['kepala_jabatan'] ); ?></span>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- 4 PILAR UTAMA VISI -->
        <div class="vm-pilars-grid">
          <?php foreach ( $pilars as $pl ) : ?>
            <div class="vm-pilar-card">
              <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:12px;">
                <div style="width:44px; height:44px; border-radius:14px; background:<?php echo esc_attr( $pl['bg'] ); ?>; color:<?php echo esc_attr( $pl['fg'] ); ?>; display:flex; align-items:center; justify-content:center; font-size:18px;">
                  <i class="<?php echo esc_attr( $pl['icon'] ); ?>"></i>
                </div>
                <span style="font-size:11px; font-weight:900; color:#94a3b8;"><?php echo esc_html( $pl['no'] ); ?></span>
              </div>
              <h2 style="font-size:16px; font-weight:900; color:#0f172a; margin:0 0 6px;"><?php echo esc_html( $pl['title'] ); ?></h2>
              <p style="font-size:12.5px; color:#475569; line-height:1.6; margin:0;"><?php echo esc_html( $pl['desc'] ); ?></p>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- MISI MADRASAH (9 POIN KARTU BERNOMOR) -->
        <section id="misi-madrasah" class="vm-misi-section">
          <div style="display:flex; flex-wrap:wrap; align-items:flex-end; justify-content:space-between; gap:12px; margin-bottom:22px;">
            <div>
              <span style="display:inline-block; font-size:11px; font-weight:900; text-transform:uppercase; letter-spacing:0.08em; color:#047857; background:#d1fae5; padding:4px 12px; border-radius:999px;">Langkah Strategis Madrasah</span>
              <h2 style="font-size:26px; font-weight:900; color:#0f172a; margin:8px 0 0;">Misi MTsN 1 Blitar</h2>
            </div>
            <span style="font-size:12.5px; font-weight:700; color:#64748b;"><?php echo count( $vm['misi'] ); ?> Butir Misi Utama</span>
          </div>

          <div class="vm-misi-grid">
            <?php foreach ( $vm['misi'] as $idx => $misi_text ) : ?>
              <div class="vm-misi-card">
                <div class="vm-misi-num"><?php echo (int) ( $idx + 1 ); ?></div>
                <p style="font-size:13.5px; font-weight:600; color:#1e293b; line-height:1.65; margin:0;">
                  <?php echo esc_html( $misi_text ); ?>
                </p>
              </div>
            <?php endforeach; ?>
          </div>
        </section>

        <!-- TUJUAN & AKSI CEPAT -->
        <div class="vm-tujuan-card">
          <div style="flex:1; min-width:260px;">
            <span style="font-size:11px; font-weight:900; text-transform:uppercase; letter-spacing:0.07em; color:#047857;">Orientasi &amp; Tujuan Pendidikan</span>
            <h3 style="font-size:19px; font-weight:900; color:#0f172a; margin:4px 0 8px;">Komitmen Mutu MTsN 1 Blitar</h3>
            <p style="font-size:13.5px; color:#334155; line-height:1.65; margin:0;">
              <?php echo esc_html( $vm['tujuan'] ); ?>
            </p>
          </div>
          <div style="display:flex; flex-wrap:wrap; gap:10px; flex-shrink:0;">
            <a href="<?php echo esc_url( home_url( '/profil' ) ); ?>" style="display:inline-flex; align-items:center; gap:6px; padding:10px 16px; border-radius:12px; background:#065f46; color:#ffffff; font-size:12.5px; font-weight:800; text-decoration:none;">
              <i class="fa-solid fa-school"></i> Profil Madrasah
            </a>
            <a href="<?php echo esc_url( home_url( '/gtk' ) ); ?>" style="display:inline-flex; align-items:center; gap:6px; padding:10px 16px; border-radius:12px; background:#ffffff; border:1.5px solid #cbd5e1; color:#0f172a; font-size:12.5px; font-weight:800; text-decoration:none;">
              <i class="fa-solid fa-chalkboard-user text-emerald-700"></i> Direktori GTK
            </a>
          </div>
        </div>

      </div>
    </div>
    <?php
}

/**
 * Meta Box langsung di Halaman Edit "Visi, Misi Madrasah" (WP-Admin -> Halaman & Tampilan -> Halaman).
 */
add_action( 'add_meta_boxes', function() {
    global $post;
    if ( ! $post || 'page' !== $post->post_type ) {
        return;
    }
    $slug  = strtolower( (string) $post->post_name );
    $title = strtolower( (string) $post->post_title );
    $tpl   = get_page_template_slug( $post->ID );

    if ( strpos( $slug, 'visi' ) !== false || strpos( $title, 'visi' ) !== false || 'page-visi-misi.php' === $tpl ) {
        add_meta_box(
            'mtsn1_visi_misi_box',
            '✨ Editor Modern Visi & Misi Madrasah (Versi Tailwind)',
            'mtsn1_render_visi_misi_metabox',
            'page',
            'normal',
            'high'
        );
    }
} );

function mtsn1_render_visi_misi_metabox( $post ) {
    wp_nonce_field( 'mtsn1_visi_misi_meta_action', 'mtsn1_visi_misi_meta_nonce' );
    $vm = mtsn1_get_visi_misi_data( $post->ID );
    ?>
    <div style="padding:8px 4px; display:flex; flex-direction:column; gap:14px;">
      <div style="padding:10px 14px; border-radius:10px; background:#ecfdf5; border:1px solid #6ee7b7; color:#065f46; font-size:12.5px;">
        <strong>Info Tampilan:</strong> Halaman ini otomatis menggunakan tata letak <strong>Tailwind Modern</strong> menggantikan poster gambar statis. Ubah teks Visi, 9 Misi, atau Foto Pimpinan di bawah lalu klik <strong>Update</strong>.
      </div>
      <div>
        <label for="mtsn1_visi_text" style="font-weight:700; display:block; margin-bottom:6px;">Rumusan Visi Madrasah</label>
        <textarea id="mtsn1_visi_text" name="mtsn1_visi_text" rows="2" style="width:100%; padding:10px; border-radius:10px; border:1.5px solid #cbd5e1; font-size:14px; font-weight:600;"><?php echo esc_textarea( $vm['visi'] ); ?></textarea>
      </div>
      <div>
        <label for="mtsn1_visi_sub" style="font-weight:700; display:block; margin-bottom:6px;">Keterangan Singkat di Bawah Visi</label>
        <input type="text" id="mtsn1_visi_sub" name="mtsn1_visi_sub" value="<?php echo esc_attr( $vm['visi_sub'] ); ?>" style="width:100%; padding:9px 12px; border-radius:10px; border:1.5px solid #cbd5e1;">
      </div>
      <div>
        <label for="mtsn1_misi_lines" style="font-weight:700; display:block; margin-bottom:6px;">Daftar Misi Madrasah (1 poin per baris)</label>
        <textarea id="mtsn1_misi_lines" name="mtsn1_misi_lines" rows="9" style="width:100%; padding:10px; border-radius:10px; border:1.5px solid #cbd5e1; font-size:13px; line-height:1.6;"><?php echo esc_textarea( implode( "\n", $vm['misi'] ) ); ?></textarea>
      </div>
      <div>
        <label for="mtsn1_visi_tujuan" style="font-weight:700; display:block; margin-bottom:6px;">Tujuan &amp; Komitmen Mutu</label>
        <textarea id="mtsn1_visi_tujuan" name="mtsn1_visi_tujuan" rows="3" style="width:100%; padding:10px; border-radius:10px; border:1.5px solid #cbd5e1; font-size:13px;"><?php echo esc_textarea( $vm['tujuan'] ); ?></textarea>
      </div>
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
        <div>
          <label for="mtsn1_kepala_nama" style="font-weight:700; display:block; margin-bottom:6px;">Nama Kepala Madrasah</label>
          <input type="text" id="mtsn1_kepala_nama" name="mtsn1_kepala_nama" value="<?php echo esc_attr( $vm['kepala_nama'] ); ?>" style="width:100%; padding:8px 12px; border-radius:10px; border:1.5px solid #cbd5e1;">
        </div>
        <div>
          <label for="mtsn1_kepala_foto" style="font-weight:700; display:block; margin-bottom:6px;">URL Foto Kepala Madrasah (Opsional)</label>
          <input type="text" id="mtsn1_kepala_foto" name="mtsn1_kepala_foto" value="<?php echo esc_attr( $vm['kepala_foto'] ); ?>" style="width:100%; padding:8px 12px; border-radius:10px; border:1.5px solid #cbd5e1;">
        </div>
      </div>
    </div>
    <?php
}

add_action( 'save_post_page', function( $post_id ) {
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( ! isset( $_POST['mtsn1_visi_misi_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mtsn1_visi_misi_meta_nonce'] ) ), 'mtsn1_visi_misi_meta_action' ) ) {
        return;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $visi        = isset( $_POST['mtsn1_visi_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['mtsn1_visi_text'] ) ) : '';
    $visi_sub    = isset( $_POST['mtsn1_visi_sub'] ) ? sanitize_text_field( wp_unslash( $_POST['mtsn1_visi_sub'] ) ) : '';
    $misi_raw    = isset( $_POST['mtsn1_misi_lines'] ) ? sanitize_textarea_field( wp_unslash( $_POST['mtsn1_misi_lines'] ) ) : '';
    $tujuan      = isset( $_POST['mtsn1_visi_tujuan'] ) ? sanitize_textarea_field( wp_unslash( $_POST['mtsn1_visi_tujuan'] ) ) : '';
    $kepala_nama = isset( $_POST['mtsn1_kepala_nama'] ) ? sanitize_text_field( wp_unslash( $_POST['mtsn1_kepala_nama'] ) ) : '';
    $kepala_foto = isset( $_POST['mtsn1_kepala_foto'] ) ? esc_url_raw( wp_unslash( $_POST['mtsn1_kepala_foto'] ) ) : '';

    update_post_meta( $post_id, '_mtsn1_visi_text', $visi );
    update_post_meta( $post_id, '_mtsn1_visi_sub', $visi_sub );
    update_post_meta( $post_id, '_mtsn1_misi_lines', $misi_raw );
    update_post_meta( $post_id, '_mtsn1_visi_tujuan', $tujuan );
    update_post_meta( $post_id, '_mtsn1_kepala_nama', $kepala_nama );
    update_post_meta( $post_id, '_mtsn1_kepala_foto', $kepala_foto );

    // Sinkronkan juga ke option global agar selalu selaras
    update_option( 'mtsn1_visi_misi_settings', array(
        'visi'           => $visi,
        'visi_sub'       => $visi_sub,
        'misi'           => mtsn1_parse_misi_lines( $misi_raw ),
        'tujuan'         => $tujuan,
        'kepala_nama'    => $kepala_nama,
        'kepala_jabatan' => 'Kepala MTsN 1 Blitar',
        'kepala_foto'    => $kepala_foto,
    ) );
} );

/**
 * Submenu Pintasan WP-Admin: HALAMAN & TAMPILAN -> Visi & Misi
 */
add_action( 'admin_menu', function() {
    add_submenu_page(
        'edit.php?post_type=page',
        'Editor Visi & Misi Madrasah',
        'Visi & Misi',
        'edit_pages',
        'mtsn1-visi-misi',
        'mtsn1_render_visi_misi_admin_page'
    );
} );

function mtsn1_render_visi_misi_admin_page() {
    if ( ! current_user_can( 'edit_pages' ) ) {
        return;
    }

    $notice = '';
    if ( isset( $_POST['mtsn1_save_vm_page'] ) && check_admin_referer( 'mtsn1_vm_admin_action', 'mtsn1_vm_admin_nonce' ) ) {
        $visi        = sanitize_textarea_field( wp_unslash( $_POST['visi'] ?? '' ) );
        $visi_sub    = sanitize_text_field( wp_unslash( $_POST['visi_sub'] ?? '' ) );
        $misi_raw    = sanitize_textarea_field( wp_unslash( $_POST['misi_lines'] ?? '' ) );
        $tujuan      = sanitize_textarea_field( wp_unslash( $_POST['tujuan'] ?? '' ) );
        $kepala_nama = sanitize_text_field( wp_unslash( $_POST['kepala_nama'] ?? '' ) );
        $kepala_foto = esc_url_raw( wp_unslash( $_POST['kepala_foto'] ?? '' ) );

        update_option( 'mtsn1_visi_misi_settings', array(
            'visi'           => $visi,
            'visi_sub'       => $visi_sub,
            'misi'           => mtsn1_parse_misi_lines( $misi_raw ),
            'tujuan'         => $tujuan,
            'kepala_nama'    => $kepala_nama,
            'kepala_jabatan' => 'Kepala MTsN 1 Blitar',
            'kepala_foto'    => $kepala_foto,
        ) );

        // Sinkronkan juga ke halaman statis visi-misi bila ada
        foreach ( array( 'visi-misi', 'visi-misi-madrasah' ) as $slug ) {
            $pg = get_page_by_path( $slug );
            if ( $pg && ! empty( $pg->ID ) ) {
                update_post_meta( $pg->ID, '_mtsn1_visi_text', $visi );
                update_post_meta( $pg->ID, '_mtsn1_visi_sub', $visi_sub );
                update_post_meta( $pg->ID, '_mtsn1_misi_lines', $misi_raw );
                update_post_meta( $pg->ID, '_mtsn1_visi_tujuan', $tujuan );
                update_post_meta( $pg->ID, '_mtsn1_kepala_nama', $kepala_nama );
                update_post_meta( $pg->ID, '_mtsn1_kepala_foto', $kepala_foto );
            }
        }

        if ( function_exists( 'do_action' ) ) {
            do_action( 'litespeed_purge_all' );
        }
        $notice = 'Perubahan Visi & Misi berhasil disimpan dan langsung aktif di halaman website!';
    }

    $target_page_id = 0;
    foreach ( array( 'visi-misi', 'visi-misi-madrasah' ) as $slug ) {
        $pg = get_page_by_path( $slug );
        if ( $pg && ! empty( $pg->ID ) ) {
            $target_page_id = (int) $pg->ID;
            break;
        }
    }
    $vm = mtsn1_get_visi_misi_data( $target_page_id );
    ?>
    <div class="wrap" style="max-width:960px; margin-top:16px;">
      <h1 style="font-size:22px; font-weight:800; margin-bottom:6px;">Editor Visi &amp; Misi Madrasah (Versi Tailwind Modern)</h1>
      <p style="color:#475569; margin-top:0;">Kelola teks Visi, 9 butir Misi, Tujuan, dan Profil Kepala Madrasah yang menggantikan gambar poster JPG di halaman <a href="<?php echo esc_url( home_url( '/visi-misi/' ) ); ?>" target="_blank">/visi-misi/</a>.</p>

      <?php if ( $notice ) : ?>
        <div class="notice notice-success is-dismissible"><p><strong><?php echo esc_html( $notice ); ?></strong></p></div>
      <?php endif; ?>

      <form method="post" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:16px; padding:22px; display:flex; flex-direction:column; gap:16px;">
        <?php wp_nonce_field( 'mtsn1_vm_admin_action', 'mtsn1_vm_admin_nonce' ); ?>
        <div>
          <label for="vm_visi" style="font-weight:700; display:block; margin-bottom:6px;">Rumusan Visi Madrasah</label>
          <textarea id="vm_visi" name="visi" rows="2" style="width:100%; padding:10px; border-radius:10px; border:1.5px solid #cbd5e1; font-size:14px; font-weight:600;"><?php echo esc_textarea( $vm['visi'] ); ?></textarea>
        </div>
        <div>
          <label for="vm_visi_sub" style="font-weight:700; display:block; margin-bottom:6px;">Keterangan Singkat Visi</label>
          <input type="text" id="vm_visi_sub" name="visi_sub" value="<?php echo esc_attr( $vm['visi_sub'] ); ?>" style="width:100%; padding:9px 12px; border-radius:10px; border:1.5px solid #cbd5e1;">
        </div>
        <div>
          <label for="vm_misi_lines" style="font-weight:700; display:block; margin-bottom:6px;">Daftar Misi Madrasah (1 poin per baris)</label>
          <textarea id="vm_misi_lines" name="misi_lines" rows="9" style="width:100%; padding:10px; border-radius:10px; border:1.5px solid #cbd5e1; font-size:13px; line-height:1.6;"><?php echo esc_textarea( implode( "\n", $vm['misi'] ) ); ?></textarea>
        </div>
        <div>
          <label for="vm_tujuan" style="font-weight:700; display:block; margin-bottom:6px;">Tujuan &amp; Komitmen Mutu</label>
          <textarea id="vm_tujuan" name="tujuan" rows="3" style="width:100%; padding:10px; border-radius:10px; border:1.5px solid #cbd5e1;"><?php echo esc_textarea( $vm['tujuan'] ); ?></textarea>
        </div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
          <div>
            <label for="vm_k_nama" style="font-weight:700; display:block; margin-bottom:6px;">Nama Kepala Madrasah</label>
            <input type="text" id="vm_k_nama" name="kepala_nama" value="<?php echo esc_attr( $vm['kepala_nama'] ); ?>" style="width:100%; padding:8px 12px; border-radius:10px; border:1.5px solid #cbd5e1;">
          </div>
          <div>
            <label for="vm_k_foto" style="font-weight:700; display:block; margin-bottom:6px;">URL Foto Kepala Madrasah</label>
            <input type="text" id="vm_k_foto" name="kepala_foto" value="<?php echo esc_attr( $vm['kepala_foto'] ); ?>" style="width:100%; padding:8px 12px; border-radius:10px; border:1.5px solid #cbd5e1;">
          </div>
        </div>
        <div>
          <button type="submit" name="mtsn1_save_vm_page" value="1" class="button button-primary button-large" style="background:#059669; border-color:#059669; font-weight:700;">
            💾 Simpan Visi &amp; Misi
          </button>
          <a href="<?php echo esc_url( home_url( '/visi-misi/' ) ); ?>" target="_blank" class="button button-large" style="margin-left:8px;">Lihat Halaman Publik &rarr;</a>
        </div>
      </form>
    </div>
    <?php
}
