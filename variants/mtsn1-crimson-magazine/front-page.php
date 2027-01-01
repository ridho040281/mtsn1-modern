<?php
/**
 * Homepage Layout: Metro Newsroom Magazine (3-Col Mosaic Hero + Obsidian Prestasi Strip + 4-Col Horizontal Agenda)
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

  <!-- 1. 3-COLUMN FRONTPAGE MOSAIC HERO -->
  <section class="cm-frontpage-hero">
    <div class="cm-wrap">
      <div class="cm-mosaic-grid">

        <!-- COL 1 (5): SLIDER + 4 STAT CHIPS -->
        <div>
          <div class="cm-slider-box">
            <img id="mainSliderImg" src="<?php echo esc_url( $first_slide['img'] ); ?>" alt="Banner Utama" fetchpriority="high" decoding="async">
            <div style="position:absolute; inset:0; background:linear-gradient(to top, rgba(9,9,11,0.92) 0%, transparent 55%); display:flex; flex-direction:column; justify-content:flex-end; padding:18px;">
              <span style="display:inline-block; width:fit-content; background:#e11d48; color:#fff; font-size:9.5px; font-weight:900; padding:2px 8px; border-radius:4px; text-transform:uppercase; margin-bottom:6px;">Liputan Utama</span>
              <h2 id="mainSliderTitle" style="font-size:18px; font-weight:900; color:#fff; margin:0; line-height:1.25;"><?php echo esc_html( $first_slide['title'] ); ?></h2>
              <p id="mainSliderDesc" style="font-size:11.5px; color:#d4d4d8; margin:4px 0 0;" class="line-clamp-2"><?php echo esc_html( $first_slide['desc'] ); ?></p>
            </div>
            <button type="button" onclick="prevSlide()" style="position:absolute; left:10px; top:50%; transform:translateY(-50%); width:32px; height:32px; border-radius:999px; background:rgba(9,9,11,0.7); color:#fff; border:none; cursor:pointer;"><i class="fa-solid fa-chevron-left text-xs"></i></button>
            <button type="button" onclick="nextSlide()" style="position:absolute; right:10px; top:50%; transform:translateY(-50%); width:32px; height:32px; border-radius:999px; background:rgba(9,9,11,0.7); color:#fff; border:none; cursor:pointer;"><i class="fa-solid fa-chevron-right text-xs"></i></button>
            <div style="position:absolute; bottom:12px; right:14px; display:flex; gap:5px;">
              <?php foreach ( $slides as $idx => $s ) : ?>
                <span id="dot<?php echo (int) $idx; ?>" class="cm-dot <?php echo 0 === $idx ? 'is-active' : ''; ?>"></span>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="cm-mini-stats">
            <div class="cm-stat-chip"><strong>Akreditasi A</strong> <span style="color:#52525b;">Unggul</span></div>
            <div class="cm-stat-chip"><strong>1.250+</strong> <span style="color:#52525b;">Siswa Aktif</span></div>
            <div class="cm-stat-chip"><strong>77 GTK</strong> <span style="color:#52525b;">Pendidik</span></div>
            <div class="cm-stat-chip"><strong><?php echo (int) ( $hp['stat_count'] ?? 180 ); ?>+</strong> <span style="color:#52525b;">Prestasi</span></div>
          </div>
        </div>

        <!-- COL 2 (4): BERITA TERKINI HEADLINES -->
        <div id="berita" class="cm-headline-panel">
          <div>
            <div style="display:flex; justify-content:space-between; align-items:center; padding-bottom:8px; border-bottom:2px solid #09090b; margin-bottom:8px;">
              <h3 style="font-size:15px; font-weight:900; text-transform:uppercase; margin:0;"><i class="fa-solid fa-newspaper text-rose-600 mr-1"></i> Berita Terkini</h3>
              <a href="<?php echo esc_url( home_url( '/berita' ) ); ?>" style="font-size:11px; font-weight:800; color:#9f1239; text-decoration:none;">Arsip &rarr;</a>
            </div>
            <?php if ( ! empty( $news ) ) : $top_news = $news[0]; $rest_news = array_slice( $news, 1, 3 ); ?>
              <a href="<?php echo esc_url( $top_news['link'] ); ?>" style="display:block; text-decoration:none; color:inherit; padding-bottom:10px; border-bottom:1px solid #e4e4e7;">
                <div style="aspect-ratio:16/9; border-radius:10px; overflow:hidden; margin-bottom:8px;">
                  <img src="<?php echo esc_url( $top_news['thumb'] ); ?>" alt="<?php echo esc_attr( $top_news['title'] ); ?>" style="width:100%; height:100%; object-fit:cover;">
                </div>
                <span style="font-size:10px; font-weight:900; color:#9f1239; text-transform:uppercase;"><?php echo esc_html( $top_news['cat'] . ' • ' . $top_news['date'] ); ?></span>
                <h4 style="font-size:15px; font-weight:900; color:#09090b; line-height:1.3; margin:3px 0 0;"><?php echo esc_html( $top_news['title'] ); ?></h4>
              </a>
              <?php foreach ( $rest_news as $rn ) : ?>
                <a href="<?php echo esc_url( $rn['link'] ); ?>" class="cm-story-row">
                  <img src="<?php echo esc_url( $rn['thumb'] ); ?>" alt="<?php echo esc_attr( $rn['title'] ); ?>" loading="lazy" style="width:74px; height:54px; border-radius:8px; object-fit:cover; flex-shrink:0;">
                  <div style="min-width:0;">
                    <span style="font-size:9.5px; font-weight:800; color:#9f1239;"><?php echo esc_html( $rn['date'] ); ?></span>
                    <h4 style="font-size:12.5px; font-weight:800; color:#09090b; margin:2px 0 0; line-height:1.3;" class="line-clamp-2"><?php echo esc_html( $rn['title'] ); ?></h4>
                  </div>
                </a>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

        <!-- COL 3 (3): QUICK PORTAL APPS + EDARAN -->
        <div id="pengumuman">
          <div style="padding-bottom:8px; border-bottom:2px solid #9f1239; margin-bottom:10px;">
            <h3 style="font-size:14px; font-weight:900; text-transform:uppercase; margin:0;">Portal &amp; Pengumuman</h3>
          </div>
          <div class="cm-quick-apps">
            <?php foreach ( array_slice( $layanan, 0, 6 ) as $item ) : if ( empty( $item['active'] ) ) continue; ?>
              <a href="<?php echo esc_url( $item['url'] ?: '#' ); ?>"<?php echo ( ( $item['target'] ?? '' ) === '_blank' ) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?> class="cm-app-btn">
                <i class="<?php echo esc_attr( $item['icon'] ?? 'fa-solid fa-link' ); ?> text-rose-600"></i>
                <span class="truncate"><?php echo esc_html( $item['title'] ); ?></span>
              </a>
            <?php endforeach; ?>
          </div>
          <div style="background:#fafafa; border:1px solid #e4e4e7; border-radius:12px; padding:12px;">
            <div style="display:flex; justify-content:space-between; font-size:11px; font-weight:900; color:#9f1239; margin-bottom:8px;">
              <span>PENGUMUMAN RESMI</span>
              <a href="<?php echo esc_url( get_post_type_archive_link( 'pengumuman' ) ?: home_url( '/pengumuman' ) ); ?>" style="color:#09090b; text-decoration:none;">Semua &rarr;</a>
            </div>
            <?php foreach ( array_slice( $pengumuman, 0, 4 ) as $pg ) : ?>
              <a href="<?php echo esc_url( $pg['link'] ); ?>" style="display:block; padding:6px 0; border-top:1px solid #e4e4e7; text-decoration:none; color:#09090b; font-size:11.5px; font-weight:700;" class="line-clamp-2">
                &bull; <?php echo esc_html( $pg['title'] ); ?>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

      </div>
    </div>
  </section>

  <!-- 2. OBSIDIAN DARK SHOWCASE: FLYER PRESTASI SISWA -->
  <section id="prestasi" class="cm-dark-prestasi">
    <div class="cm-wrap">
      <div style="display:flex; flex-wrap:wrap; align-items:flex-end; justify-content:space-between; gap:10px; margin-bottom:22px;">
        <div>
          <span style="font-size:11px; font-weight:900; color:#fda4af; text-transform:uppercase; letter-spacing:0.08em;">Etalase Juara Madrasah</span>
          <h2 style="font-size:24px; font-weight:900; color:#fff; margin:2px 0 0;">Hall of Fame Prestasi Siswa</h2>
        </div>
        <a href="<?php echo esc_url( home_url( '/prestasi' ) ); ?>" class="cm-btn-red">Lihat Semua Prestasi &rarr;</a>
      </div>
      <div class="cm-grid-4">
        <?php foreach ( array_slice( $prestasi, 0, 4 ) as $pr ) : ?>
          <article class="cm-dark-card" style="display:flex; flex-direction:column; justify-content:space-between;">
            <div>
              <div style="display:flex; justify-content:space-between; align-items:center; gap:6px; margin-bottom:10px;">
                <?php echo $pr['badge_rank']; ?>
                <div class="shrink-0"><?php echo $pr['badge_level']; ?></div>
              </div>
              <a href="<?php echo esc_url( $pr['link'] ); ?>" style="display:block; aspect-ratio:4/5; border-radius:10px; overflow:hidden; margin-bottom:10px;">
                <img src="<?php echo esc_url( $pr['thumb'] ); ?>" alt="<?php echo esc_attr( $pr['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
              </a>
              <?php if ( ! empty( $pr['peraih'] ) ) : ?>
                <div style="font-size:11px; font-weight:800; color:#fbbf24; margin-bottom:4px;"><i class="fa-solid fa-award mr-1"></i><?php echo esc_html( $pr['peraih'] ); ?></div>
              <?php endif; ?>
              <h3 style="font-size:13.5px; font-weight:800; line-height:1.35; margin:0;" class="line-clamp-2">
                <a href="<?php echo esc_url( $pr['link'] ); ?>" style="color:#fff; text-decoration:none;"><?php echo esc_html( $pr['title'] ); ?></a>
              </h3>
            </div>
            <div style="margin-top:8px; font-size:11px; color:#a1a1aa;"><?php echo esc_html( $pr['date'] ); ?></div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 3. HORIZONTAL 4-COLUMN AGENDA CARDS -->
  <section id="agenda" class="cm-agenda-sec">
    <div class="cm-wrap">
      <div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:18px;">
        <div>
          <span style="font-size:11px; font-weight:900; color:#9f1239; text-transform:uppercase;">Kalender Akademik</span>
          <h2 style="font-size:22px; font-weight:900; color:#09090b; margin:2px 0 0;">Agenda Kegiatan Mendatang</h2>
        </div>
        <a href="<?php echo esc_url( get_post_type_archive_link( 'agenda' ) ?: home_url( '/agenda' ) ); ?>" class="cm-btn-red">Semua Agenda &rarr;</a>
      </div>
      <div class="cm-grid-4">
        <?php foreach ( array_slice( $agenda, 0, 4 ) as $ag ) : ?>
          <a href="<?php echo esc_url( $ag['link'] ); ?>" class="cm-agenda-card">
            <div>
              <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
                <div style="background:#09090b; color:#fff; padding:6px 10px; border-radius:8px; text-align:center;">
                  <span style="font-size:9px; font-weight:800; color:#fda4af; text-transform:uppercase; display:block;"><?php echo esc_html( $ag['month'] ); ?></span>
                  <strong style="font-size:16px; line-height:1;"><?php echo esc_html( $ag['day'] ); ?></strong>
                </div>
                <span style="font-size:10px; font-weight:800; color:#9f1239; background:#ffe4e6; padding:3px 8px; border-radius:999px;"><?php echo esc_html( $ag['kategori'] ?: 'Agenda' ); ?></span>
              </div>
              <h3 style="font-size:14px; font-weight:800; color:#09090b; line-height:1.35; margin:0 0 8px;" class="line-clamp-2"><?php echo esc_html( $ag['title'] ); ?></h3>
            </div>
            <div style="font-size:11px; color:#52525b; padding-top:8px; border-top:1px solid #e4e4e7;">
              <i class="fa-solid fa-location-dot text-rose-600 mr-1"></i><?php echo esc_html( $ag['lokasi'] ); ?> &bull; <?php echo esc_html( $ag['jam'] ); ?>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 4. SAMBUTAN PIMPINAN DARK-SPLIT + AL-QALAM 4-COLUMN -->
  <section class="cm-editorial-sec">
    <div class="cm-wrap">
      <div class="cm-editorial-card" style="margin-bottom:32px;">
        <img src="<?php echo esc_url( $editorial['img'] ?? '' ); ?>" alt="<?php echo esc_attr( $editorial['kepala'] ?? '' ); ?>" loading="lazy" style="width:200px; height:240px; object-fit:cover; object-position:top; border-radius:16px; border:3px solid #e11d48; margin:0 auto;">
        <div>
          <span style="font-size:10.5px; font-weight:900; color:#fda4af; text-transform:uppercase; letter-spacing:0.06em;"><?php echo esc_html( $editorial['title'] ?? 'Editorial Pimpinan' ); ?></span>
          <h2 style="font-size:24px; font-weight:900; color:#fff; margin:6px 0 10px; line-height:1.25;">"<?php echo esc_html( trim( $editorial['headline'] ?? '', "\"'“”" ) ); ?>"</h2>
          <p style="font-size:13px; color:#d4d4d8; margin:0 0 16px;"><strong><?php echo esc_html( $editorial['kepala'] ?? 'Drs. SIHABBUDIN' ); ?></strong> &mdash; Kepala MTsN 1 Blitar</p>
          <a href="<?php echo esc_url( $editorial['link'] ?? '#' ); ?>" class="cm-btn-red">Baca Sambutan Lengkap &rarr;</a>
        </div>
      </div>

      <div id="inspirasi-opini" style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:16px;">
        <div>
          <span style="font-size:11px; font-weight:900; color:#9f1239; text-transform:uppercase;">Rubrik Literasi GTK</span>
          <h3 style="font-size:21px; font-weight:900; color:#09090b; margin:2px 0 0;">AL QALAM &bull; Opini &amp; Gagasan</h3>
        </div>
        <a href="<?php echo esc_url( get_post_type_archive_link( 'blog' ) ?: home_url( '/blog' ) ); ?>" style="font-size:12px; font-weight:800; color:#9f1239; text-decoration:none;">Semua Tulisan &rarr;</a>
      </div>
      <div class="cm-grid-4">
        <?php foreach ( array_slice( $blog, 0, 4 ) as $bl ) : ?>
          <a href="<?php echo esc_url( $bl['link'] ); ?>" style="background:#fff; border:1px solid #e4e4e7; border-radius:14px; padding:14px; text-decoration:none; color:inherit; display:flex; flex-direction:column; justify-content:space-between;">
            <div>
              <span style="font-size:10px; font-weight:900; color:#9f1239; text-transform:uppercase;"><?php echo esc_html( $bl['cat'] ); ?></span>
              <h4 style="font-size:14px; font-weight:800; color:#09090b; margin:5px 0 10px; line-height:1.35;" class="line-clamp-3"><?php echo esc_html( $bl['title'] ); ?></h4>
            </div>
            <div style="display:flex; align-items:center; gap:8px; padding-top:10px; border-top:1px solid #f4f4f5;">
              <img src="<?php echo esc_url( $bl['author_photo'] ); ?>" alt="<?php echo esc_attr( $bl['author_name'] ); ?>" style="width:32px; height:32px; border-radius:999px; object-fit:cover; object-position:top;">
              <span style="font-size:11px; font-weight:700; color:#52525b;" class="truncate"><?php echo esc_html( $bl['author_name'] ); ?></span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 5. MULTIMEDIA & GTK -->
  <section id="galeri" class="cm-white-sec">
    <div class="cm-wrap">
      <div style="display:grid; grid-template-columns:1fr; gap:24px;" class="lg:grid-cols-12">
        <div class="lg:col-span-6">
          <h3 style="font-size:18px; font-weight:900; margin:0 0 12px;"><i class="fa-brands fa-youtube text-rose-600 mr-1"></i> Video &amp; Galeri Dokumentasi</h3>
          <?php $active_video = $videos[0]; ?>
          <div id="mainVideoWrap" onclick="loadMainYouTube('<?php echo esc_js( $active_video['yt_id'] ); ?>', '<?php echo esc_js( $active_video['title'] ); ?>')" style="position:relative; aspect-ratio:16/9; border-radius:14px; overflow:hidden; cursor:pointer; background:#000; margin-bottom:10px;">
            <img src="https://i.ytimg.com/vi/<?php echo esc_attr( $active_video['yt_id'] ); ?>/hqdefault.jpg" alt="<?php echo esc_attr( $active_video['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
            <span style="position:absolute; inset:0; display:flex; align-items:center; justify-content:center; background:rgba(0,0,0,0.3);"><i class="fa-solid fa-play" style="width:50px; height:50px; border-radius:999px; background:#e11d48; color:#fff; display:flex; align-items:center; justify-content:center; padding-left:3px;"></i></span>
          </div>
          <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:8px;">
            <?php foreach ( array_slice( $galeri, 0, 4 ) as $gl ) : ?>
              <a href="<?php echo esc_url( $gl['link'] ); ?>" style="display:block; aspect-ratio:4/3; border-radius:8px; overflow:hidden;"><img src="<?php echo esc_url( $gl['thumb'] ); ?>" alt="<?php echo esc_attr( $gl['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;"></a>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="lg:col-span-6">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h3 style="font-size:18px; font-weight:900; margin:0;">Dewan Guru &amp; Staf (GTK)</h3>
            <a href="<?php echo esc_url( get_post_type_archive_link( 'gtk' ) ?: home_url( '/gtk' ) ); ?>" style="font-size:12px; font-weight:800; color:#9f1239; text-decoration:none;">Semua GTK &rarr;</a>
          </div>
          <div style="display:grid; grid-template-columns:repeat(2,1fr); gap:10px;" class="sm:grid-cols-3">
            <?php foreach ( $gtk as $g ) : ?>
              <a href="<?php echo esc_url( $g['link'] ); ?>" style="background:#f4f4f5; border:1px solid #e4e4e7; border-radius:12px; padding:12px; text-align:center; text-decoration:none; color:inherit;">
                <div style="width:52px; height:52px; border-radius:999px; overflow:hidden; border:2px solid #9f1239; margin:0 auto 6px; background:#ffe4e6; display:flex; align-items:center; justify-content:center;">
                  <?php if ( ! empty( $g['thumb'] ) ) : ?><img src="<?php echo esc_url( $g['thumb'] ); ?>" alt="<?php echo esc_attr( $g['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;"><?php else : ?><i class="fa-solid fa-user-tie text-rose-700"></i><?php endif; ?>
                </div>
                <div style="font-size:12px; font-weight:800;" class="line-clamp-1"><?php echo esc_html( $g['title'] ); ?></div>
                <div style="font-size:10px; color:#52525b;" class="line-clamp-1"><?php echo esc_html( $g['sub'] ); ?></div>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </section>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      if (typeof mtsn1InitHeroSlider === 'function') {
        mtsn1InitHeroSlider(<?php echo wp_json_encode( $slides ); ?>);
      }
    });
  </script>

<?php get_footer(); ?>
