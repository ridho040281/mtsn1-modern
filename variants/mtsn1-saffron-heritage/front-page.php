<?php
/**
 * Homepage Layout: Warm Editorial Bento Heritage (Sambutan Pimpinan First + Arch Slider + Bento Prestasi + Horizontal News)
 */
get_header();
$hp          = function_exists( 'mtsn1_get_homepage_bundle' ) ? mtsn1_get_homepage_bundle() : array();
$slides      = $hp['slides'] ?? array();
$first_slide = $slides[0] ?? array( 'img' => '', 'title' => 'MTsN 1 Blitar', 'desc' => '' );
$editorial   = $hp['editorial'] ?? array();
$news        = $hp['news'] ?? array();
$prestasi    = $hp['prestasi'] ?? array();
$pengumuman  = $hp['pengumuman'] ?? array();
$agenda      = $hp['agenda'] ?? array();
$gtk         = $hp['gtk'] ?? array();
$blog        = $hp['blog'] ?? array();
$videos      = $hp['videos'] ?? array();
$galeri      = $hp['galeri'] ?? array();
$layanan     = $hp['layanan'] ?? array();
$medsos      = $hp['medsos'] ?? array();
?>

  <!-- 1. HERO HANGAT PARCHMENT: SAMBUTAN KEPALA MADRASAH (KIRI) + ARCH SLIDER & KPI (KANAN) -->
  <section class="sf-hero">
    <div class="sf-wrap">
      <div class="sf-hero-grid">
        <div class="sf-editorial-hero-card">
          <span style="display:inline-flex; align-items:center; gap:6px; background:#fef7e6; border:1px solid #f3dfb6; color:#b45309; padding:4px 12px; border-radius:999px; font-size:10.5px; font-weight:900; text-transform:uppercase; margin-bottom:12px;">
            <i class="fa-solid fa-feather-pointed"></i> <?php echo esc_html( $editorial['title'] ?? 'Sekapur Sirih' ); ?>
          </span>
          <h1 style="font-size:23px; font-weight:900; line-height:1.25; color:#3b1606; margin:0 0 14px;">
            "<?php echo esc_html( trim( $editorial['headline'] ?? '', "\"'“”" ) ); ?>"
          </h1>
          <div style="display:flex; align-items:center; gap:14px; padding:12px; border-radius:18px; background:#fef7e6; border:1px solid #f3dfb6; margin-bottom:14px;">
            <img src="<?php echo esc_url( $editorial['img'] ?? '' ); ?>" alt="<?php echo esc_attr( $editorial['kepala'] ?? '' ); ?>" style="width:74px; height:86px; border-radius:14px; object-fit:cover; object-position:top; border:2px solid #d97706; background:#3b1606; flex-shrink:0;">
            <div>
              <strong style="display:block; font-size:15px; color:#3b1606;"><?php echo esc_html( $editorial['kepala'] ?? 'Drs. SIHABBUDIN' ); ?></strong>
              <span style="font-size:11.5px; font-weight:700; color:#b45309;">Kepala MTsN 1 Blitar</span>
              <p style="font-size:11.5px; color:#6b5344; margin:4px 0 0; line-height:1.45;">Menyinergikan akhlak Qur'ani, literasi Nusantara, dan kecakapan riset digital.</p>
            </div>
          </div>
          <div style="display:flex; flex-wrap:wrap; gap:8px;">
            <a href="<?php echo esc_url( $editorial['link'] ?? '#' ); ?>" class="sf-btn">Baca Sambutan Lengkap <i class="fa-solid fa-arrow-right"></i></a>
            <a href="<?php echo esc_url( home_url( '/profil' ) ); ?>" style="display:inline-flex; align-items:center; gap:6px; padding:8px 14px; border-radius:999px; border:1.5px solid #b45309; color:#b45309; font-size:12px; font-weight:800; text-decoration:none;">Profil Madrasah</a>
          </div>
        </div>

        <div>
          <div class="sf-arch-slider">
            <img id="mainSliderImg" src="<?php echo esc_url( $first_slide['img'] ); ?>" alt="Slide MTsN 1 Blitar" fetchpriority="high" decoding="async">
            <div style="position:absolute; inset:0; background:linear-gradient(to top, rgba(34,12,3,0.9) 0%, transparent 55%); display:flex; flex-direction:column; justify-content:flex-end; padding:22px;">
              <h2 id="mainSliderTitle" style="font-size:20px; font-weight:900; color:#fff; margin:0; line-height:1.25;"><?php echo esc_html( $first_slide['title'] ); ?></h2>
              <p id="mainSliderDesc" style="font-size:12.5px; color:#fde68a; margin:4px 0 0;"><?php echo esc_html( $first_slide['desc'] ); ?></p>
            </div>
            <button type="button" onclick="prevSlide()" style="position:absolute; left:14px; top:50%; transform:translateY(-50%); width:36px; height:36px; border-radius:999px; background:rgba(59,22,6,0.75); color:#fde68a; border:1px solid rgba(253,230,138,0.3); cursor:pointer;"><i class="fa-solid fa-chevron-left"></i></button>
            <button type="button" onclick="nextSlide()" style="position:absolute; right:14px; top:50%; transform:translateY(-50%); width:36px; height:36px; border-radius:999px; background:rgba(59,22,6,0.75); color:#fde68a; border:1px solid rgba(253,230,138,0.3); cursor:pointer;"><i class="fa-solid fa-chevron-right"></i></button>
            <div style="position:absolute; bottom:14px; right:18px; display:flex; gap:6px;">
              <?php foreach ( $slides as $idx => $s ) : ?>
                <span id="dot<?php echo (int) $idx; ?>" class="sf-dot <?php echo 0 === $idx ? 'is-active' : ''; ?>"></span>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="sf-kpi-row">
            <div class="sf-kpi-pill"><i class="fa-solid fa-award text-amber-600 text-lg"></i><div><strong style="display:block; font-size:13.5px;">Akreditasi A</strong><span style="font-size:10px; color:#6b5344;">Unggul</span></div></div>
            <div class="sf-kpi-pill"><i class="fa-solid fa-users text-amber-600 text-lg"></i><div><strong style="display:block; font-size:13.5px;">1.250+</strong><span style="font-size:10px; color:#6b5344;">Siswa Aktif</span></div></div>
            <div class="sf-kpi-pill"><i class="fa-solid fa-chalkboard-user text-teal-700 text-lg"></i><div><strong style="display:block; font-size:13.5px;">77 GTK</strong><span style="font-size:10px; color:#6b5344;">Pendidik</span></div></div>
            <div class="sf-kpi-pill"><i class="fa-solid fa-trophy text-amber-600 text-lg"></i><div><strong style="display:block; font-size:13.5px;"><?php echo (int) ( $hp['stat_count'] ?? 180 ); ?>+</strong><span style="font-size:10px; color:#6b5344;">Prestasi</span></div></div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 2. BENTO SHOWCASE: PRESTASI UNGGULAN (7 COLS) + PORTAL LAYANAN & KONTAK (5 COLS) -->
  <section id="prestasi" class="sf-bento-sec">
    <div class="sf-wrap">
      <div class="sf-bento-grid">
        <div>
          <div style="display:flex; align-items:flex-end; justify-content:space-between; margin-bottom:16px;">
            <div>
              <span style="font-size:11px; font-weight:900; color:#b45309; text-transform:uppercase; letter-spacing:0.06em;">Jejak Juara Siswa</span>
              <h2 style="font-size:22px; font-weight:900; color:#3b1606; margin:2px 0 0;">Galeri Prestasi &amp; Medali</h2>
            </div>
            <a href="<?php echo esc_url( home_url( '/prestasi' ) ); ?>" class="sf-btn">Semua Prestasi &rarr;</a>
          </div>
          <div class="sf-prestasi-2col">
            <?php foreach ( array_slice( $prestasi, 0, 4 ) as $pr ) : ?>
              <article class="sf-card" style="display:flex; flex-direction:column; justify-content:space-between;">
                <div>
                  <div style="display:flex; justify-content:space-between; align-items:center; gap:6px; margin-bottom:10px;">
                    <?php echo $pr['badge_rank']; ?>
                    <div class="shrink-0"><?php echo $pr['badge_level']; ?></div>
                  </div>
                  <a href="<?php echo esc_url( $pr['link'] ); ?>" style="display:block; aspect-ratio:4/5; border-radius:14px; overflow:hidden; margin-bottom:10px;">
                    <img src="<?php echo esc_url( $pr['thumb'] ); ?>" alt="<?php echo esc_attr( $pr['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
                  </a>
                  <?php if ( ! empty( $pr['peraih'] ) ) : ?>
                    <div style="font-size:11px; font-weight:800; color:#b45309; margin-bottom:4px;"><i class="fa-solid fa-medal mr-1"></i><?php echo esc_html( $pr['peraih'] ); ?></div>
                  <?php endif; ?>
                  <h3 style="font-size:13.5px; font-weight:800; line-height:1.35; margin:0;" class="line-clamp-2">
                    <a href="<?php echo esc_url( $pr['link'] ); ?>" style="color:#29180d; text-decoration:none;"><?php echo esc_html( $pr['title'] ); ?></a>
                  </h3>
                </div>
                <div style="margin-top:8px; font-size:11px; color:#6b5344;"><?php echo esc_html( $pr['date'] ); ?></div>
              </article>
            <?php endforeach; ?>
          </div>
        </div>

        <div style="display:flex; flex-direction:column; gap:18px;">
          <div style="background:#ffffff; border:1.5px solid #f3dfb6; border-radius:24px; padding:20px;">
            <span style="font-size:11px; font-weight:900; color:#0f766e; text-transform:uppercase;">Layanan Terpadu</span>
            <h3 style="font-size:19px; font-weight:900; color:#3b1606; margin:2px 0 14px;">Portal Aplikasi Digital</h3>
            <div class="sf-layanan-bento">
              <?php foreach ( $layanan as $item ) : if ( empty( $item['active'] ) ) continue;
                  $url = ! empty( $item['url'] ) ? esc_url( $item['url'] ) : '#';
                  $target = ( isset( $item['target'] ) && '_blank' === $item['target'] && '#' !== $url ) ? ' target="_blank" rel="noopener noreferrer"' : '';
              ?>
                <a href="<?php echo $url; ?>"<?php echo $target; ?> class="sf-layanan-tile">
                  <div style="width:36px; height:36px; border-radius:10px; background:#fff; color:#b45309; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                    <i class="<?php echo esc_attr( $item['icon'] ?? 'fa-solid fa-link' ); ?>"></i>
                  </div>
                  <div style="min-width:0;">
                    <strong style="display:block; font-size:12px;" class="truncate"><?php echo esc_html( $item['title'] ); ?></strong>
                    <span style="display:block; font-size:10px; color:#6b5344;" class="truncate"><?php echo esc_html( $item['desc'] ); ?></span>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
          </div>

          <div style="background:linear-gradient(135deg, #0f766e, #115e59); color:#fff; border-radius:24px; padding:22px;">
            <span style="font-size:10.5px; font-weight:900; color:#fde68a; text-transform:uppercase;"><i class="fa-regular fa-clock mr-1"></i> Pelayanan Terpadu Satu Pintu</span>
            <h4 style="font-size:18px; font-weight:900; margin:6px 0 8px;">Jam Layanan Kantor Madrasah</h4>
            <p style="font-size:12.5px; color:#ccfbf1; margin:0 0 14px; line-height:1.55;">Senin – Kamis : 07.00 – 14.30 WIB &bull; Jum'at : 07.00 – 11.00 WIB</p>
            <a href="https://ppdb.mtsn1blitar.sch.id" target="_blank" rel="noopener noreferrer" style="display:inline-flex; align-items:center; gap:8px; background:#f59e0b; color:#29180d; padding:9px 16px; border-radius:999px; font-weight:900; font-size:12px; text-decoration:none;">
              <i class="fa-solid fa-graduation-cap"></i> Informasi SPMB 2026-2027
            </a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 3. HORIZONTAL NEWSPAPER LIST BERITA -->
  <section id="berita" class="sf-news-sec">
    <div class="sf-wrap">
      <div style="display:flex; flex-wrap:wrap; align-items:flex-end; justify-content:space-between; gap:10px; margin-bottom:20px;">
        <div>
          <span style="font-size:11px; font-weight:900; color:#b45309; text-transform:uppercase;">Warta Harian Madrasah</span>
          <h2 style="font-size:24px; font-weight:900; color:#3b1606; margin:2px 0 0;">Kabar &amp; Berita Terbaru</h2>
        </div>
        <a href="<?php echo esc_url( home_url( '/berita' ) ); ?>" class="sf-btn">Arsip Berita &rarr;</a>
      </div>

      <div class="sf-news-row-list">
        <?php foreach ( array_slice( $news, 0, 3 ) as $nw ) : ?>
          <article class="sf-news-hcard">
            <a href="<?php echo esc_url( $nw['link'] ); ?>" style="display:block; aspect-ratio:16/10; border-radius:16px; overflow:hidden;">
              <img src="<?php echo esc_url( $nw['thumb'] ); ?>" alt="<?php echo esc_attr( $nw['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
            </a>
            <div>
              <div style="display:flex; flex-wrap:wrap; align-items:center; gap:10px; font-size:11px; color:#6b5344; margin-bottom:8px;">
                <span style="background:#b45309; color:#fff; padding:3px 10px; border-radius:999px; font-weight:800; font-size:10px;"><?php echo esc_html( $nw['cat'] ); ?></span>
                <span><i class="fa-regular fa-calendar"></i> <?php echo esc_html( $nw['date'] ); ?></span>
                <span><i class="fa-regular fa-user"></i> <?php echo esc_html( $nw['author'] ); ?></span>
              </div>
              <h3 style="font-size:19px; font-weight:900; line-height:1.3; margin:0 0 8px;">
                <a href="<?php echo esc_url( $nw['link'] ); ?>" style="color:#3b1606; text-decoration:none;"><?php echo esc_html( $nw['title'] ); ?></a>
              </h3>
              <p style="font-size:13px; color:#6b5344; line-height:1.6; margin:0 0 12px;"><?php echo esc_html( $nw['excerpt'] ); ?></p>
              <a href="<?php echo esc_url( $nw['link'] ); ?>" style="font-size:12.5px; font-weight:900; color:#b45309; text-decoration:none;">Baca Berita Lengkap &rarr;</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 4. TABBED PENGUMUMAN / AGENDA + GTK STRIP -->
  <section id="informasi-madrasah" class="sf-info-sec">
    <div class="sf-wrap">
      <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:14px; margin-bottom:18px;">
        <div>
          <span style="font-size:11px; font-weight:900; color:#0f766e; text-transform:uppercase;">Pusat Pengumuman &amp; Kalender</span>
          <h2 style="font-size:22px; font-weight:900; color:#3b1606; margin:2px 0 0;">Papan Edaran &amp; Agenda Kegiatan</h2>
        </div>
        <div class="sf-board-tabs">
          <button type="button" id="sfTabAgendaBtn" onclick="sfSwitchBoard('agenda')" class="sf-tab-pill is-active">Kalender Agenda</button>
          <button type="button" id="sfTabPengumumanBtn" onclick="sfSwitchBoard('pengumuman')" class="sf-tab-pill">Pengumuman Resmi</button>
        </div>
      </div>

      <div id="sfBoardAgenda" class="sf-grid-2">
        <?php foreach ( $agenda as $ag ) : ?>
          <a href="<?php echo esc_url( $ag['link'] ); ?>" class="sf-card" style="display:flex; align-items:center; gap:14px; text-decoration:none; color:inherit;">
            <div style="width:56px; height:56px; border-radius:16px; background:linear-gradient(135deg,#b45309,#f59e0b); color:#fff; display:flex; flex-direction:column; align-items:center; justify-content:center; flex-shrink:0;">
              <span style="font-size:10px; font-weight:800; text-transform:uppercase;"><?php echo esc_html( $ag['month'] ); ?></span>
              <strong style="font-size:18px; line-height:1;"><?php echo esc_html( $ag['day'] ); ?></strong>
            </div>
            <div style="min-width:0;">
              <div style="font-size:10.5px; font-weight:800; color:#0f766e;"><?php echo esc_html( $ag['kategori'] ?: 'Agenda Madrasah' ); ?></div>
              <h4 style="font-size:14px; font-weight:800; color:#3b1606; margin:2px 0;" class="line-clamp-1"><?php echo esc_html( $ag['title'] ); ?></h4>
              <div style="font-size:11px; color:#6b5344;"><?php echo esc_html( $ag['lokasi'] . ' • ' . $ag['jam'] ); ?></div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>

      <div id="sfBoardPengumuman" class="sf-grid-2" style="display:none;">
        <?php foreach ( $pengumuman as $pg ) : ?>
          <a href="<?php echo esc_url( $pg['link'] ); ?>" class="sf-card" style="text-decoration:none; color:inherit;">
            <div style="display:flex; justify-content:space-between; font-size:10.5px; font-weight:800; color:#b45309; margin-bottom:4px;">
              <span>SURAT EDARAN</span><span style="color:#6b5344;"><?php echo esc_html( $pg['date'] ); ?></span>
            </div>
            <h4 style="font-size:14px; font-weight:800; color:#3b1606; margin:0;" class="line-clamp-2"><?php echo esc_html( $pg['title'] ); ?></h4>
          </a>
        <?php endforeach; ?>
      </div>

      <div style="margin-top:34px; padding-top:26px; border-top:1px dashed #f3dfb6;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
          <h3 style="font-size:18px; font-weight:900; color:#3b1606; margin:0;">Dewan Guru &amp; Tenaga Kependidikan</h3>
          <a href="<?php echo esc_url( get_post_type_archive_link( 'gtk' ) ?: home_url( '/gtk' ) ); ?>" style="font-size:12px; font-weight:800; color:#b45309; text-decoration:none;">Lihat Direktori GTK &rarr;</a>
        </div>
        <div class="sf-gtk-strip">
          <?php foreach ( $gtk as $g ) : ?>
            <a href="<?php echo esc_url( $g['link'] ); ?>" class="sf-card" style="text-align:center; text-decoration:none; color:inherit;">
              <div style="width:60px; height:60px; border-radius:999px; overflow:hidden; border:2px solid #d97706; margin:0 auto 8px; background:#fef7e6; display:flex; align-items:center; justify-content:center;">
                <?php if ( ! empty( $g['thumb'] ) ) : ?>
                  <img src="<?php echo esc_url( $g['thumb'] ); ?>" alt="<?php echo esc_attr( $g['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
                <?php else : ?>
                  <i class="fa-solid fa-user-tie text-amber-700"></i>
                <?php endif; ?>
              </div>
              <div style="font-size:12px; font-weight:800; color:#3b1606;" class="line-clamp-1"><?php echo esc_html( $g['title'] ); ?></div>
              <div style="font-size:10px; color:#6b5344;" class="line-clamp-1"><?php echo esc_html( $g['sub'] ); ?></div>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- 5. DARK ESPRESSO BAND: AL-QALAM GTK + MULTIMEDIA -->
  <section id="galeri" class="sf-dark-band">
    <div class="sf-wrap">
      <div class="sf-dark-grid">
        <div>
          <span style="font-size:10.5px; font-weight:900; color:#fbbf24; text-transform:uppercase;">Pojok Literasi Guru</span>
          <h3 style="font-size:22px; font-weight:900; color:#fff; margin:2px 0 16px;">AL QALAM &bull; Inspirasi &amp; Opini</h3>
          <div style="display:flex; flex-direction:column; gap:12px;">
            <?php foreach ( array_slice( $blog, 0, 3 ) as $bl ) : ?>
              <a href="<?php echo esc_url( $bl['link'] ); ?>" style="display:flex; gap:12px; align-items:center; background:rgba(255,255,255,0.07); border:1px solid rgba(253,230,138,0.2); border-radius:16px; padding:12px; text-decoration:none; color:#fff;">
                <img src="<?php echo esc_url( $bl['author_photo'] ); ?>" alt="<?php echo esc_attr( $bl['author_name'] ); ?>" loading="lazy" style="width:54px; height:64px; border-radius:12px; object-fit:cover; object-position:top; flex-shrink:0;">
                <div style="min-width:0;">
                  <span style="font-size:10px; font-weight:800; color:#fbbf24;"><?php echo esc_html( $bl['cat'] . ' • ' . $bl['author_name'] ); ?></span>
                  <h4 style="font-size:14px; font-weight:800; margin:2px 0; color:#fff;" class="line-clamp-2"><?php echo esc_html( $bl['title'] ); ?></h4>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <div>
          <span style="font-size:10.5px; font-weight:900; color:#fbbf24; text-transform:uppercase;">Dokumentasi Visual</span>
          <h3 style="font-size:22px; font-weight:900; color:#fff; margin:2px 0 16px;">Video YouTube &amp; Galeri Foto</h3>
          <?php $active_video = $videos[0]; ?>
          <div id="mainVideoWrap" onclick="loadMainYouTube('<?php echo esc_js( $active_video['yt_id'] ); ?>', '<?php echo esc_js( $active_video['title'] ); ?>')" style="position:relative; aspect-ratio:16/9; border-radius:18px; overflow:hidden; cursor:pointer; background:#000; border:2px solid rgba(251,191,36,0.35); margin-bottom:12px;">
            <img src="https://i.ytimg.com/vi/<?php echo esc_attr( $active_video['yt_id'] ); ?>/hqdefault.jpg" alt="<?php echo esc_attr( $active_video['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
            <span style="position:absolute; inset:0; display:flex; align-items:center; justify-content:center; background:rgba(0,0,0,0.3);">
              <i class="fa-solid fa-play" style="width:52px; height:52px; border-radius:999px; background:#dc2626; color:#fff; display:flex; align-items:center; justify-content:center; padding-left:3px;"></i>
            </span>
          </div>
          <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:8px;">
            <?php foreach ( array_slice( $galeri, 0, 4 ) as $gl ) : ?>
              <a href="<?php echo esc_url( $gl['link'] ); ?>" style="display:block; aspect-ratio:1/1; border-radius:12px; overflow:hidden; border:2px solid rgba(255,255,255,0.2);">
                <img src="<?php echo esc_url( $gl['thumb'] ); ?>" alt="<?php echo esc_attr( $gl['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </section>

  <script>
    function sfSwitchBoard(tab) {
      var a = document.getElementById('sfBoardAgenda');
      var p = document.getElementById('sfBoardPengumuman');
      var ba = document.getElementById('sfTabAgendaBtn');
      var bp = document.getElementById('sfTabPengumumanBtn');
      if (!a || !p) return;
      a.style.display = tab === 'agenda' ? 'grid' : 'none';
      p.style.display = tab === 'pengumuman' ? 'grid' : 'none';
      if (ba) ba.classList.toggle('is-active', tab === 'agenda');
      if (bp) bp.classList.toggle('is-active', tab === 'pengumuman');
    }
    document.addEventListener('DOMContentLoaded', function() {
      if (typeof mtsn1InitHeroSlider === 'function') {
        mtsn1InitHeroSlider(<?php echo wp_json_encode( $slides ); ?>);
      }
    });
  </script>

<?php get_footer(); ?>
