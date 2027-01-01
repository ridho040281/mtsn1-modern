<?php
/**
 * Homepage Layout: Split Campus Command (7:5 Hero + 8:4 Academic Main & Sticky Sidebar)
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
?>

  <!-- 1. ASYMMETRIC SPLIT HERO: SLIDER (KIRI) + LIVE PENGUMUMAN & AGENDA (KANAN) -->
  <section class="rn-hero">
    <div class="rn-wrap">
      <div class="rn-hero-grid">
        <div>
          <div class="rn-slider-card">
            <img id="mainSliderImg" src="<?php echo esc_url( $first_slide['img'] ); ?>" alt="Banner MTsN 1 Blitar" fetchpriority="high" decoding="async">
            <div class="rn-slider-caption hidden sm:flex">
              <span style="display:inline-block; width:fit-content; padding:4px 10px; border-radius:999px; background:#f59e0b; color:#091736; font-size:10px; font-weight:900; text-transform:uppercase; margin-bottom:8px;">Sorotan Utama</span>
              <h2 id="mainSliderTitle" style="font-size:22px; font-weight:900; color:#fff; margin:0; line-height:1.25;"><?php echo esc_html( $first_slide['title'] ); ?></h2>
              <p id="mainSliderDesc" style="font-size:13px; color:#cbd5e1; margin:6px 0 0;"><?php echo esc_html( $first_slide['desc'] ); ?></p>
            </div>
            <button type="button" onclick="prevSlide()" class="rn-slider-btn prev" aria-label="Slide Sebelumnya"><i class="fa-solid fa-chevron-left"></i></button>
            <button type="button" onclick="nextSlide()" class="rn-slider-btn next" aria-label="Slide Berikutnya"><i class="fa-solid fa-chevron-right"></i></button>
            <div class="rn-dots">
              <?php foreach ( $slides as $idx => $s ) : ?>
                <span id="dot<?php echo (int) $idx; ?>" class="rn-dot <?php echo 0 === $idx ? 'is-active' : ''; ?>"></span>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="rn-hero-stats">
            <div class="rn-stat-box">
              <div class="rn-stat-icon"><i class="fa-solid fa-award"></i></div>
              <div><strong style="display:block; font-size:15px;">Akreditasi A</strong><span style="font-size:11px; color:#94a3b8;">Predikat Unggul</span></div>
            </div>
            <div class="rn-stat-box">
              <div class="rn-stat-icon"><i class="fa-solid fa-users"></i></div>
              <div><strong style="display:block; font-size:15px;">1.250+</strong><span style="font-size:11px; color:#94a3b8;">Siswa Aktif</span></div>
            </div>
            <div class="rn-stat-box">
              <div class="rn-stat-icon"><i class="fa-solid fa-chalkboard-user"></i></div>
              <div><strong style="display:block; font-size:15px;">77 GTK</strong><span style="font-size:11px; color:#94a3b8;">Pendidik &amp; Staf</span></div>
            </div>
            <div class="rn-stat-box">
              <div class="rn-stat-icon"><i class="fa-solid fa-trophy"></i></div>
              <div><strong style="display:block; font-size:15px;"><?php echo (int) ( $hp['stat_count'] ?? 180 ); ?>+</strong><span style="font-size:11px; color:#94a3b8;">Piala Prestasi</span></div>
            </div>
          </div>
        </div>

        <!-- Panel Kanan: Live Tab Pengumuman & Agenda di Atas Lipatan Pertama -->
        <div id="informasi-madrasah" class="rn-hero-panel">
          <div>
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
              <h3 style="font-size:15px; font-weight:900; color:#091736; margin:0;"><i class="fa-solid fa-clipboard-list text-blue-700 mr-1"></i> Papan Informasi Cepat</h3>
              <span style="font-size:10px; font-weight:800; color:#1d4ed8; background:#dbeafe; padding:3px 8px; border-radius:999px;">KEDINASAN</span>
            </div>
            <div class="rn-tabs">
              <button type="button" id="rnTabPengumumanBtn" onclick="rnSwitchNotice('pengumuman')" class="rn-tab-btn is-active">Pengumuman</button>
              <button type="button" id="rnTabAgendaBtn" onclick="rnSwitchNotice('agenda')" class="rn-tab-btn">Agenda Kegiatan</button>
            </div>

            <div id="rnPanelPengumuman">
              <?php if ( ! empty( $pengumuman ) ) : foreach ( $pengumuman as $p ) : ?>
                <a href="<?php echo esc_url( $p['link'] ); ?>" class="rn-notice-item">
                  <div style="display:flex; justify-content:space-between; font-size:10px; font-weight:800; color:#1d4ed8; margin-bottom:3px;">
                    <span>EDARAN RESMI</span>
                    <span style="color:#64748b;"><?php echo esc_html( $p['date'] ); ?></span>
                  </div>
                  <div style="font-size:12.5px; font-weight:800; color:#0f172a; line-height:1.35;" class="line-clamp-2"><?php echo esc_html( $p['title'] ); ?></div>
                </a>
              <?php endforeach; else : ?>
                <p style="font-size:12px; color:#64748b;">Belum ada pengumuman terbaru.</p>
              <?php endif; ?>
            </div>

            <div id="rnPanelAgenda" style="display:none;">
              <?php if ( ! empty( $agenda ) ) : foreach ( $agenda as $ag ) : ?>
                <a href="<?php echo esc_url( $ag['link'] ); ?>" class="rn-notice-item" style="display:flex; align-items:center; gap:10px;">
                  <div style="width:46px; height:46px; border-radius:10px; background:#0f2554; color:#fff; display:flex; flex-direction:column; align-items:center; justify-content:center; flex-shrink:0;">
                    <span style="font-size:9px; font-weight:800; color:#fcd34d; text-transform:uppercase;"><?php echo esc_html( $ag['month'] ); ?></span>
                    <strong style="font-size:15px; line-height:1;"><?php echo esc_html( $ag['day'] ); ?></strong>
                  </div>
                  <div style="min-width:0;">
                    <div style="font-size:12.5px; font-weight:800; color:#0f172a; line-height:1.3;" class="line-clamp-2"><?php echo esc_html( $ag['title'] ); ?></div>
                    <div style="font-size:10.5px; color:#64748b; margin-top:2px;"><?php echo esc_html( $ag['lokasi'] . ' • ' . $ag['jam'] ); ?></div>
                  </div>
                </a>
              <?php endforeach; else : ?>
                <p style="font-size:12px; color:#64748b;">Belum ada jadwal agenda mendatang.</p>
              <?php endif; ?>
            </div>
          </div>

          <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:10px; padding-top:10px; border-top:1px solid #e2e8f0;">
            <a href="<?php echo esc_url( get_post_type_archive_link( 'pengumuman' ) ?: home_url( '/pengumuman' ) ); ?>" class="rn-btn-outline" style="justify-content:center;">Arsip Edaran</a>
            <a href="<?php echo esc_url( get_post_type_archive_link( 'agenda' ) ?: home_url( '/agenda' ) ); ?>" class="rn-btn-outline" style="justify-content:center;">Kalender Agenda</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 2. QUICK PORTAL LAYANAN STRIP -->
  <section class="rn-layanan-strip">
    <div class="rn-wrap">
      <div class="rn-layanan-grid">
        <?php foreach ( $layanan as $item ) : if ( empty( $item['active'] ) ) continue;
            $url = ! empty( $item['url'] ) ? esc_url( $item['url'] ) : '#';
            $target = ( isset( $item['target'] ) && '_blank' === $item['target'] && '#' !== $url ) ? ' target="_blank" rel="noopener noreferrer"' : '';
        ?>
          <a href="<?php echo $url; ?>"<?php echo $target; ?> class="rn-layanan-pill">
            <div class="rn-layanan-ico"><i class="<?php echo esc_attr( $item['icon'] ?? 'fa-solid fa-link' ); ?>"></i></div>
            <div style="min-width:0;">
              <strong style="display:block; font-size:12px; line-height:1.2;" class="truncate"><?php echo esc_html( $item['title'] ); ?></strong>
              <span style="display:block; font-size:10px; color:#64748b;" class="truncate"><?php echo esc_html( $item['desc'] ); ?></span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 3. TWO-COLUMN ACADEMIC CAMPUS BODY (8 COLS MAIN + 4 COLS STICKY SIDEBAR) -->
  <section class="rn-main-section">
    <div class="rn-wrap">
      <div class="rn-campus-grid">

        <!-- KOLOM UTAMA (8 COLS) -->
        <div style="display:flex; flex-direction:column; gap:38px; min-width:0;">

          <!-- Kabar & Berita (1 Featured Besar + 3 Grid Bawah) -->
          <div id="berita">
            <div class="rn-sec-head">
              <div>
                <span class="rn-sec-kicker">Kabar Kampus Madrasah</span>
                <h3 class="rn-sec-title">Berita &amp; Liputan Terbaru</h3>
              </div>
              <a href="<?php echo esc_url( home_url( '/berita' ) ); ?>" class="rn-btn-outline">Semua Berita &rarr;</a>
            </div>

            <?php if ( ! empty( $news ) ) : $lead_news = $news[0]; $sub_news = array_slice( $news, 1, 3 ); ?>
              <article class="rn-card rn-news-featured">
                <a href="<?php echo esc_url( $lead_news['link'] ); ?>" style="display:block; border-radius:14px; overflow:hidden; aspect-ratio:16/10;">
                  <img src="<?php echo esc_url( $lead_news['thumb'] ); ?>" alt="<?php echo esc_attr( $lead_news['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
                </a>
                <div style="display:flex; flex-direction:column; justify-content:space-between;">
                  <div>
                    <div style="display:flex; align-items:center; gap:8px; margin-bottom:8px; font-size:11px; color:#64748b;">
                      <span style="background:#0f2554; color:#fff; padding:3px 9px; border-radius:6px; font-weight:800; font-size:10px; text-transform:uppercase;"><?php echo esc_html( $lead_news['cat'] ); ?></span>
                      <span><i class="fa-regular fa-calendar"></i> <?php echo esc_html( $lead_news['date'] ); ?></span>
                    </div>
                    <h4 style="font-size:19px; font-weight:900; line-height:1.3; margin:0 0 10px;">
                      <a href="<?php echo esc_url( $lead_news['link'] ); ?>" style="color:#091736; text-decoration:none;"><?php echo esc_html( $lead_news['title'] ); ?></a>
                    </h4>
                    <p style="font-size:13px; color:#475569; line-height:1.6; margin:0;"><?php echo esc_html( $lead_news['excerpt'] ); ?></p>
                  </div>
                  <div style="margin-top:14px; padding-top:12px; border-top:1px solid #e2e8f0; display:flex; justify-content:space-between; font-size:12px;">
                    <span style="color:#64748b;"><i class="fa-regular fa-user"></i> <?php echo esc_html( $lead_news['author'] ); ?></span>
                    <a href="<?php echo esc_url( $lead_news['link'] ); ?>" style="color:#1d4ed8; font-weight:800; text-decoration:none;">Baca Artikel &rarr;</a>
                  </div>
                </div>
              </article>

              <?php if ( ! empty( $sub_news ) ) : ?>
                <div class="rn-news-subgrid">
                  <?php foreach ( $sub_news as $nw ) : ?>
                    <article class="rn-card" style="padding:14px; display:flex; flex-direction:column; justify-content:space-between;">
                      <div>
                        <a href="<?php echo esc_url( $nw['link'] ); ?>" style="display:block; aspect-ratio:16/10; border-radius:12px; overflow:hidden; margin-bottom:10px;">
                          <img src="<?php echo esc_url( $nw['thumb'] ); ?>" alt="<?php echo esc_attr( $nw['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
                        </a>
                        <div style="font-size:10.5px; font-weight:700; color:#1d4ed8; margin-bottom:4px;"><?php echo esc_html( $nw['cat'] . ' • ' . $nw['date'] ); ?></div>
                        <h5 style="font-size:14px; font-weight:800; line-height:1.35; margin:0;" class="line-clamp-2">
                          <a href="<?php echo esc_url( $nw['link'] ); ?>" style="color:#0f172a; text-decoration:none;"><?php echo esc_html( $nw['title'] ); ?></a>
                        </h5>
                      </div>
                      <a href="<?php echo esc_url( $nw['link'] ); ?>" style="margin-top:10px; font-size:11.5px; font-weight:800; color:#1d4ed8; text-decoration:none;">Selengkapnya &rarr;</a>
                    </article>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            <?php endif; ?>
          </div>

          <!-- Etalase Prestasi Siswa (Dengan Multi-Badge Juara!) -->
          <div id="prestasi">
            <div class="rn-sec-head">
              <div>
                <span class="rn-sec-kicker">Hall of Fame &amp; Kejuaraan</span>
                <h3 class="rn-sec-title">Etalase Prestasi Siswa</h3>
              </div>
              <a href="<?php echo esc_url( home_url( '/prestasi' ) ); ?>" class="rn-btn-outline">Semua Prestasi &rarr;</a>
            </div>
            <div class="rn-prestasi-grid">
              <?php foreach ( array_slice( $prestasi, 0, 4 ) as $pr ) : ?>
                <article class="rn-card" style="padding:14px; display:flex; flex-direction:column; justify-content:space-between;">
                  <div>
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:10px;">
                      <?php echo $pr['badge_rank']; ?>
                      <div class="shrink-0"><?php echo $pr['badge_level']; ?></div>
                    </div>
                    <a href="<?php echo esc_url( $pr['link'] ); ?>" class="rn-flyer-box">
                      <img src="<?php echo esc_url( $pr['thumb'] ); ?>" alt="<?php echo esc_attr( $pr['title'] ); ?>" loading="lazy">
                    </a>
                    <?php if ( ! empty( $pr['peraih'] ) ) : ?>
                      <div style="margin-top:10px; padding:7px 10px; border-radius:10px; background:#fefce8; border:1px solid #fde68a; font-size:11.5px; font-weight:800; color:#78350f;">
                        <i class="fa-solid fa-user-graduate text-amber-600 mr-1"></i> <?php echo esc_html( $pr['peraih'] ); ?>
                      </div>
                    <?php endif; ?>
                    <h4 style="font-size:14px; font-weight:800; line-height:1.35; margin:10px 0 0;" class="line-clamp-2">
                      <a href="<?php echo esc_url( $pr['link'] ); ?>" style="color:#091736; text-decoration:none;"><?php echo esc_html( $pr['title'] ); ?></a>
                    </h4>
                  </div>
                  <div style="margin-top:10px; padding-top:8px; border-top:1px solid #e2e8f0; display:flex; justify-content:space-between; font-size:11px; color:#64748b;">
                    <span><?php echo esc_html( $pr['date'] ); ?></span>
                    <a href="<?php echo esc_url( $pr['link'] ); ?>" style="color:#1d4ed8; font-weight:800; text-decoration:none;">Detail Flyer &rarr;</a>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Rubrik Al-Qalam Literasi GTK -->
          <div id="inspirasi-opini">
            <div class="rn-sec-head">
              <div>
                <span class="rn-sec-kicker">Rubrik Literasi &amp; Gagasan Pendidik</span>
                <h3 class="rn-sec-title">AL QALAM • Inspirasi Madrasah</h3>
              </div>
              <a href="<?php echo esc_url( get_post_type_archive_link( 'blog' ) ?: home_url( '/blog' ) ); ?>" class="rn-btn-outline">Arsip Al-Qalam &rarr;</a>
            </div>
            <div class="rn-alqalam-grid">
              <?php foreach ( array_slice( $blog, 0, 4 ) as $bl ) : ?>
                <article class="rn-card" style="padding:16px; display:flex; gap:14px; align-items:flex-start;">
                  <img src="<?php echo esc_url( $bl['author_photo'] ); ?>" alt="<?php echo esc_attr( $bl['author_name'] ); ?>" loading="lazy" style="width:68px; height:82px; border-radius:12px; object-fit:cover; object-position:top; border:2px solid #bfdbfe; flex-shrink:0;">
                  <div style="min-width:0;">
                    <span style="font-size:10px; font-weight:900; color:#1d4ed8; text-transform:uppercase;"><?php echo esc_html( $bl['cat'] . ' • ' . $bl['read_minutes'] . ' mnt baca' ); ?></span>
                    <h4 style="font-size:14px; font-weight:800; line-height:1.35; margin:4px 0 6px;" class="line-clamp-2">
                      <a href="<?php echo esc_url( $bl['link'] ); ?>" style="color:#091736; text-decoration:none;"><?php echo esc_html( $bl['title'] ); ?></a>
                    </h4>
                    <div style="font-size:11px; color:#64748b; font-weight:700;"><?php echo esc_html( $bl['author_name'] ); ?></div>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          </div>

        </div>

        <!-- STICKY SIDEBAR KANAN (4 COLS) -->
        <aside class="rn-sidebar">

          <!-- Kartu Sambutan Kepala Madrasah -->
          <div class="rn-card" style="background:linear-gradient(180deg, #ffffff 0%, #eff6ff 100%); padding:22px; text-align:center;">
            <span style="display:inline-block; padding:4px 12px; border-radius:999px; background:#0f2554; color:#fcd34d; font-size:10px; font-weight:900; letter-spacing:0.06em; text-transform:uppercase; margin-bottom:14px;">
              <?php echo esc_html( $editorial['title'] ?? 'Sambutan Pimpinan' ); ?>
            </span>
            <div style="width:170px; height:210px; margin:0 auto 14px; border-radius:18px; overflow:hidden; border:3px solid #f59e0b; background:#091736; box-shadow:0 12px 24px rgba(15,37,84,0.18);">
              <img src="<?php echo esc_url( $editorial['img'] ?? '' ); ?>" alt="<?php echo esc_attr( $editorial['kepala'] ?? '' ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover; object-position:top;">
            </div>
            <h4 style="font-size:16px; font-weight:900; color:#091736; margin:0 0 4px;"><?php echo esc_html( $editorial['kepala'] ?? 'Drs. SIHABBUDIN' ); ?></h4>
            <p style="font-size:11.5px; font-weight:700; color:#1d4ed8; margin:0 0 12px;">Kepala MTsN 1 Blitar</p>
            <blockquote style="font-size:13px; font-style:italic; color:#334155; line-height:1.55; margin:0 0 16px; padding:10px 12px; background:#ffffff; border-left:3px solid #f59e0b; border-radius:8px; text-align:left;">
              "<?php echo esc_html( trim( $editorial['headline'] ?? '', "\"'“”" ) ); ?>"
            </blockquote>
            <a href="<?php echo esc_url( $editorial['link'] ?? '#' ); ?>" style="display:flex; align-items:center; justify-content:center; gap:8px; padding:10px 14px; border-radius:12px; background:#0f2554; color:#fff; font-size:12px; font-weight:800; text-decoration:none;">
              <span>Baca Sambutan Lengkap</span> <i class="fa-solid fa-arrow-right text-amber-400"></i>
            </a>
          </div>

          <!-- Direktori GTK Sidebar -->
          <div class="rn-card" style="padding:18px;">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:12px; padding-bottom:10px; border-bottom:1px solid #e2e8f0;">
              <h4 style="font-size:14px; font-weight:900; color:#091736; margin:0;"><i class="fa-solid fa-chalkboard-user text-blue-700 mr-1"></i> Pendidik &amp; GTK</h4>
              <a href="<?php echo esc_url( get_post_type_archive_link( 'gtk' ) ?: home_url( '/gtk' ) ); ?>" style="font-size:11px; font-weight:800; color:#1d4ed8; text-decoration:none;">Semua &rarr;</a>
            </div>
            <?php foreach ( $gtk as $g ) : ?>
              <a href="<?php echo esc_url( $g['link'] ); ?>" class="rn-gtk-row">
                <div class="rn-gtk-avatar">
                  <?php if ( ! empty( $g['thumb'] ) ) : ?>
                    <img src="<?php echo esc_url( $g['thumb'] ); ?>" alt="<?php echo esc_attr( $g['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
                  <?php else : ?>
                    <i class="fa-solid fa-user-tie text-blue-700"></i>
                  <?php endif; ?>
                </div>
                <div style="min-width:0;">
                  <div style="font-size:12.5px; font-weight:800; color:#0f172a;" class="truncate"><?php echo esc_html( $g['title'] ); ?></div>
                  <div style="font-size:10.5px; color:#64748b;" class="truncate"><?php echo esc_html( $g['sub'] ); ?></div>
                </div>
              </a>
            <?php endforeach; ?>
          </div>

          <!-- Video & Galeri Compact Sidebar -->
          <div id="galeri" class="rn-card" style="background:#091736; color:#fff; padding:18px;">
            <h4 style="font-size:14px; font-weight:900; color:#fff; margin:0 0 12px;"><i class="fa-brands fa-youtube text-red-500 mr-1"></i> Video &amp; Galeri Resmi</h4>
            <?php $active_video = $videos[0]; ?>
            <div id="mainVideoWrap" onclick="loadMainYouTube('<?php echo esc_js( $active_video['yt_id'] ); ?>', '<?php echo esc_js( $active_video['title'] ); ?>')" style="position:relative; aspect-ratio:16/9; border-radius:12px; overflow:hidden; cursor:pointer; background:#000; margin-bottom:10px;">
              <img src="https://i.ytimg.com/vi/<?php echo esc_attr( $active_video['yt_id'] ); ?>/hqdefault.jpg" alt="<?php echo esc_attr( $active_video['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
              <span style="position:absolute; inset:0; display:flex; align-items:center; justify-content:center; background:rgba(0,0,0,0.35);">
                <i class="fa-solid fa-play" style="width:44px; height:44px; border-radius:999px; background:#dc2626; color:#fff; display:flex; align-items:center; justify-content:center; padding-left:3px;"></i>
              </span>
            </div>
            <div id="mainVideoTitle" style="font-size:12px; font-weight:700; color:#e2e8f0; margin-bottom:12px;"><?php echo esc_html( $active_video['title'] ); ?></div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
              <?php foreach ( array_slice( $galeri, 0, 4 ) as $gl ) : ?>
                <a href="<?php echo esc_url( $gl['link'] ); ?>" style="display:block; aspect-ratio:4/3; border-radius:10px; overflow:hidden; border:1px solid rgba(255,255,255,0.14);">
                  <img src="<?php echo esc_url( $gl['thumb'] ); ?>" alt="<?php echo esc_attr( $gl['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
                </a>
              <?php endforeach; ?>
            </div>
          </div>

        </aside>
      </div>
    </div>
  </section>

  <script>
    function rnSwitchNotice(tab) {
      var p1 = document.getElementById('rnPanelPengumuman');
      var p2 = document.getElementById('rnPanelAgenda');
      var b1 = document.getElementById('rnTabPengumumanBtn');
      var b2 = document.getElementById('rnTabAgendaBtn');
      if (!p1 || !p2) return;
      p1.style.display = tab === 'pengumuman' ? 'block' : 'none';
      p2.style.display = tab === 'agenda' ? 'block' : 'none';
      if (b1) b1.classList.toggle('is-active', tab === 'pengumuman');
      if (b2) b2.classList.toggle('is-active', tab === 'agenda');
    }
    document.addEventListener('DOMContentLoaded', function() {
      if (typeof mtsn1InitHeroSlider === 'function') {
        mtsn1InitHeroSlider(<?php echo wp_json_encode( $slides ); ?>);
      }
    });
  </script>

<?php get_footer(); ?>
