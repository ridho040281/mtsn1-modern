<?php
/**
 * Homepage Layout: Glassmorphic STEM Dashboard (Centered Hero + Floating Stats + Elevated Multimedia Hub + Masonry Showcase)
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

  <!-- 1. CENTERED CYBER HERO + INSTANT SEARCH + WIDESCREEN SLIDER -->
  <section class="ac-hero">
    <div class="ac-wrap">
      <span style="display:inline-flex; align-items:center; gap:6px; padding:4px 12px; border-radius:999px; background:rgba(6,182,212,0.18); border:1px solid rgba(103,232,249,0.35); color:#67e8f9; font-size:11px; font-weight:800; text-transform:uppercase; margin-bottom:10px;">
        <i class="fa-solid fa-atom"></i> Madrasah Riset, Robotik &amp; Teknologi Digital
      </span>
      <h1 style="font-size:28px; font-weight:900; line-height:1.2; margin:0 auto; max-width:780px; color:#ffffff;">
        Portal Informasi &amp; Prestasi Digital MTsN 1 Blitar
      </h1>
      <form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="ac-hero-search">
        <input type="search" name="s" placeholder="Cari berita, nama siswa berprestasi, agenda, atau guru...">
        <button type="submit"><i class="fa-solid fa-magnifying-glass mr-1"></i> Telusuri</button>
      </form>

      <div class="ac-wide-slider">
        <img id="mainSliderImg" src="<?php echo esc_url( $first_slide['img'] ); ?>" alt="Banner MTsN 1 Blitar" fetchpriority="high" decoding="async">
        <div style="position:absolute; inset:0; background:linear-gradient(to top, rgba(2,6,23,0.88) 0%, transparent 52%); display:flex; flex-direction:column; justify-content:flex-end; padding:22px; text-align:left;">
          <h2 id="mainSliderTitle" style="font-size:20px; font-weight:900; color:#fff; margin:0; line-height:1.25;"><?php echo esc_html( $first_slide['title'] ); ?></h2>
          <p id="mainSliderDesc" style="font-size:12.5px; color:#cffafe; margin:4px 0 0;"><?php echo esc_html( $first_slide['desc'] ); ?></p>
        </div>
        <button type="button" onclick="prevSlide()" style="position:absolute; left:14px; top:50%; transform:translateY(-50%); width:36px; height:36px; border-radius:999px; background:rgba(2,6,23,0.7); color:#67e8f9; border:1px solid rgba(103,232,249,0.3); cursor:pointer;"><i class="fa-solid fa-chevron-left"></i></button>
        <button type="button" onclick="nextSlide()" style="position:absolute; right:14px; top:50%; transform:translateY(-50%); width:36px; height:36px; border-radius:999px; background:rgba(2,6,23,0.7); color:#67e8f9; border:1px solid rgba(103,232,249,0.3); cursor:pointer;"><i class="fa-solid fa-chevron-right"></i></button>
        <div style="position:absolute; bottom:14px; right:18px; display:flex; gap:6px;">
          <?php foreach ( $slides as $idx => $s ) : ?>
            <span id="dot<?php echo (int) $idx; ?>" class="ac-dot <?php echo 0 === $idx ? 'is-active' : ''; ?>"></span>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- 2. FLOATING OVERLAP STAT CARDS + PORTAL LAYANAN GLASS CARDS -->
  <div class="ac-wrap ac-float-stats-wrap">
    <div class="ac-float-stats">
      <div class="ac-float-card">
        <div style="width:42px; height:42px; border-radius:12px; background:#cffafe; color:#0e7490; display:flex; align-items:center; justify-content:center; font-size:18px;"><i class="fa-solid fa-award"></i></div>
        <div><strong style="display:block; font-size:16px; color:#0f172a;">Akreditasi A</strong><span style="font-size:11px; color:#64748b;">Predikat Unggul</span></div>
      </div>
      <div class="ac-float-card">
        <div style="width:42px; height:42px; border-radius:12px; background:#ede9fe; color:#7c3aed; display:flex; align-items:center; justify-content:center; font-size:18px;"><i class="fa-solid fa-users"></i></div>
        <div><strong style="display:block; font-size:16px; color:#0f172a;">1.250+</strong><span style="font-size:11px; color:#64748b;">Siswa Aktif</span></div>
      </div>
      <div class="ac-float-card">
        <div style="width:42px; height:42px; border-radius:12px; background:#cffafe; color:#0e7490; display:flex; align-items:center; justify-content:center; font-size:18px;"><i class="fa-solid fa-chalkboard-user"></i></div>
        <div><strong style="display:block; font-size:16px; color:#0f172a;">77 GTK</strong><span style="font-size:11px; color:#64748b;">Pendidik &amp; Staf</span></div>
      </div>
      <div class="ac-float-card">
        <div style="width:42px; height:42px; border-radius:12px; background:#fef3c7; color:#d97706; display:flex; align-items:center; justify-content:center; font-size:18px;"><i class="fa-solid fa-trophy"></i></div>
        <div><strong style="display:block; font-size:16px; color:#0f172a;"><?php echo (int) ( $hp['stat_count'] ?? 180 ); ?>+</strong><span style="font-size:11px; color:#64748b;">Prestasi Terdata</span></div>
      </div>
    </div>
  </div>

  <div class="ac-wrap">
    <div class="ac-layanan-grid">
      <?php foreach ( $layanan as $item ) : if ( empty( $item['active'] ) ) continue;
          $url = ! empty( $item['url'] ) ? esc_url( $item['url'] ) : '#';
          $target = ( isset( $item['target'] ) && '_blank' === $item['target'] && '#' !== $url ) ? ' target="_blank" rel="noopener noreferrer"' : '';
      ?>
        <a href="<?php echo $url; ?>"<?php echo $target; ?> class="ac-layanan-card">
          <div style="width:42px; height:42px; margin:0 auto 8px; border-radius:12px; background:#ecfeff; color:#0891b2; display:flex; align-items:center; justify-content:center; font-size:17px;">
            <i class="<?php echo esc_attr( $item['icon'] ?? 'fa-solid fa-link' ); ?>"></i>
          </div>
          <strong style="display:block; font-size:12px; color:#0f172a;" class="truncate"><?php echo esc_html( $item['title'] ); ?></strong>
          <span style="display:block; font-size:10px; color:#64748b;" class="truncate"><?php echo esc_html( $item['desc'] ); ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- 3. ELEVATED DASHBOARD HUB: MULTIMEDIA VIDEO/GALERI (KIRI) + AGENDA & PENGUMUMAN (KANAN) -->
  <section id="galeri" class="ac-sec">
    <div class="ac-wrap">
      <div class="ac-hub-grid">
        <div class="ac-glass-panel" style="background:#082f49; color:#fff; border-color:rgba(103,232,249,0.25);">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h2 style="font-size:18px; font-weight:900; margin:0; color:#fff;"><i class="fa-brands fa-youtube text-cyan-400 mr-1"></i> Video &amp; Galeri Dokumentasi</h2>
            <a href="<?php echo esc_url( get_post_type_archive_link( 'galeri' ) ?: '#' ); ?>" style="font-size:11.5px; font-weight:800; color:#67e8f9; text-decoration:none;">Semua Galeri &rarr;</a>
          </div>
          <?php $active_video = $videos[0]; ?>
          <div id="mainVideoWrap" onclick="loadMainYouTube('<?php echo esc_js( $active_video['yt_id'] ); ?>', '<?php echo esc_js( $active_video['title'] ); ?>')" style="position:relative; aspect-ratio:16/9; border-radius:16px; overflow:hidden; cursor:pointer; background:#000; margin-bottom:12px;">
            <img src="https://i.ytimg.com/vi/<?php echo esc_attr( $active_video['yt_id'] ); ?>/hqdefault.jpg" alt="<?php echo esc_attr( $active_video['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
            <span style="position:absolute; inset:0; display:flex; align-items:center; justify-content:center; background:rgba(0,0,0,0.3);"><i class="fa-solid fa-play" style="width:52px; height:52px; border-radius:999px; background:#06b6d4; color:#020617; display:flex; align-items:center; justify-content:center; padding-left:3px;"></i></span>
          </div>
          <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:8px;">
            <?php foreach ( array_slice( $galeri, 0, 4 ) as $gl ) : ?>
              <a href="<?php echo esc_url( $gl['link'] ); ?>" style="display:block; aspect-ratio:4/3; border-radius:10px; overflow:hidden; border:1px solid rgba(103,232,249,0.28);">
                <img src="<?php echo esc_url( $gl['thumb'] ); ?>" alt="<?php echo esc_attr( $gl['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <div id="informasi-madrasah" class="ac-glass-panel">
          <div id="agenda" style="margin-bottom:16px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
              <h3 style="font-size:15px; font-weight:900; margin:0; color:#082f49;"><i class="fa-solid fa-calendar-check text-cyan-600 mr-1"></i> Agenda Terdekat</h3>
              <a href="<?php echo esc_url( get_post_type_archive_link( 'agenda' ) ?: home_url( '/agenda' ) ); ?>" style="font-size:11px; font-weight:800; color:#0891b2; text-decoration:none;">Semua &rarr;</a>
            </div>
            <?php foreach ( array_slice( $agenda, 0, 3 ) as $ag ) : ?>
              <a href="<?php echo esc_url( $ag['link'] ); ?>" style="display:flex; align-items:center; gap:10px; padding:8px 10px; border-radius:12px; background:#f0f9ff; border:1px solid #bae6fd; margin-bottom:8px; text-decoration:none; color:inherit;">
                <div style="width:44px; height:44px; border-radius:10px; background:linear-gradient(135deg,#0891b2,#7c3aed); color:#fff; display:flex; flex-direction:column; align-items:center; justify-content:center; flex-shrink:0;">
                  <span style="font-size:9px; font-weight:800; text-transform:uppercase;"><?php echo esc_html( $ag['month'] ); ?></span>
                  <strong style="font-size:14px; line-height:1;"><?php echo esc_html( $ag['day'] ); ?></strong>
                </div>
                <div style="min-width:0;">
                  <div style="font-size:12.5px; font-weight:800; color:#0f172a;" class="line-clamp-1"><?php echo esc_html( $ag['title'] ); ?></div>
                  <div style="font-size:10.5px; color:#475569;"><?php echo esc_html( $ag['lokasi'] . ' • ' . $ag['jam'] ); ?></div>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
          <div id="pengumuman" style="padding-top:12px; border-top:1px solid #e0f2fe;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
              <h3 style="font-size:15px; font-weight:900; margin:0; color:#082f49;"><i class="fa-solid fa-bullhorn text-violet-600 mr-1"></i> Edaran Resmi</h3>
              <a href="<?php echo esc_url( get_post_type_archive_link( 'pengumuman' ) ?: home_url( '/pengumuman' ) ); ?>" style="font-size:11px; font-weight:800; color:#7c3aed; text-decoration:none;">Semua &rarr;</a>
            </div>
            <?php foreach ( array_slice( $pengumuman, 0, 3 ) as $pg ) : ?>
              <a href="<?php echo esc_url( $pg['link'] ); ?>" style="display:block; padding:7px 0; border-bottom:1px solid #f1f5f9; font-size:12px; font-weight:700; color:#0f172a; text-decoration:none;" class="line-clamp-1">
                &bull; <?php echo esc_html( $pg['title'] ); ?>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 4. PRESTASI SISWA SHOWCASE (4-COLUMN GLASS CARDS) -->
  <section id="prestasi" class="ac-sec" style="background:#ffffff;">
    <div class="ac-wrap">
      <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-end; gap:10px; margin-bottom:20px;">
        <div>
          <span style="font-size:11px; font-weight:900; color:#0891b2; text-transform:uppercase;">Hall of Fame Siswa</span>
          <h2 style="font-size:23px; font-weight:900; color:#082f49; margin:2px 0 0;">Capaian Prestasi &amp; Kejuaraan</h2>
        </div>
        <a href="<?php echo esc_url( home_url( '/prestasi' ) ); ?>" class="ac-btn-cyber">Lihat Galeri Prestasi &rarr;</a>
      </div>
      <div class="ac-grid-4">
        <?php foreach ( array_slice( $prestasi, 0, 4 ) as $pr ) : ?>
          <article class="ac-glass-panel" style="padding:14px; display:flex; flex-direction:column; justify-content:space-between;">
            <div>
              <div style="display:flex; justify-content:space-between; align-items:center; gap:6px; margin-bottom:10px;">
                <?php echo $pr['badge_rank']; ?>
                <div class="shrink-0"><?php echo $pr['badge_level']; ?></div>
              </div>
              <a href="<?php echo esc_url( $pr['link'] ); ?>" style="display:block; aspect-ratio:4/5; border-radius:14px; overflow:hidden; margin-bottom:10px;">
                <img src="<?php echo esc_url( $pr['thumb'] ); ?>" alt="<?php echo esc_attr( $pr['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
              </a>
              <?php if ( ! empty( $pr['peraih'] ) ) : ?>
                <div style="font-size:11px; font-weight:800; color:#0e7490; margin-bottom:4px;"><i class="fa-solid fa-user-graduate mr-1"></i><?php echo esc_html( $pr['peraih'] ); ?></div>
              <?php endif; ?>
              <h3 style="font-size:13.5px; font-weight:800; line-height:1.35; margin:0;" class="line-clamp-2">
                <a href="<?php echo esc_url( $pr['link'] ); ?>" style="color:#0f172a; text-decoration:none;"><?php echo esc_html( $pr['title'] ); ?></a>
              </h3>
            </div>
            <div style="margin-top:8px; font-size:11px; color:#64748b;"><?php echo esc_html( $pr['date'] ); ?></div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 5. KABAR BERITA & DARK GLASS SAMBUTAN KEPALA MADRASAH -->
  <section id="berita" class="ac-sec">
    <div class="ac-wrap">
      <div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:18px;">
        <div>
          <span style="font-size:11px; font-weight:900; color:#7c3aed; text-transform:uppercase;">Warta Cyber Madrasah</span>
          <h2 style="font-size:23px; font-weight:900; color:#082f49; margin:2px 0 0;">Kabar Berita &amp; Opini GTK</h2>
        </div>
        <a href="<?php echo esc_url( home_url( '/berita' ) ); ?>" class="ac-btn-cyber">Semua Berita &rarr;</a>
      </div>
      <div class="ac-grid-3" style="margin-bottom:32px;">
        <?php foreach ( array_slice( $news, 0, 3 ) as $nw ) : ?>
          <article class="ac-glass-panel" style="padding:16px; display:flex; flex-direction:column; justify-content:space-between;">
            <div>
              <a href="<?php echo esc_url( $nw['link'] ); ?>" style="display:block; aspect-ratio:16/10; border-radius:14px; overflow:hidden; margin-bottom:12px;">
                <img src="<?php echo esc_url( $nw['thumb'] ); ?>" alt="<?php echo esc_attr( $nw['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
              </a>
              <span style="font-size:10px; font-weight:800; color:#0891b2; text-transform:uppercase;"><?php echo esc_html( $nw['cat'] . ' • ' . $nw['date'] ); ?></span>
              <h3 style="font-size:15.5px; font-weight:800; line-height:1.35; margin:4px 0 8px;">
                <a href="<?php echo esc_url( $nw['link'] ); ?>" style="color:#0f172a; text-decoration:none;"><?php echo esc_html( $nw['title'] ); ?></a>
              </h3>
              <p style="font-size:12.5px; color:#475569; margin:0;" class="line-clamp-3"><?php echo esc_html( $nw['excerpt'] ); ?></p>
            </div>
            <a href="<?php echo esc_url( $nw['link'] ); ?>" style="margin-top:12px; font-size:12px; font-weight:800; color:#0891b2; text-decoration:none;">Baca Artikel &rarr;</a>
          </article>
        <?php endforeach; ?>
      </div>

      <div class="ac-editorial-dark" style="margin-bottom:32px;">
        <img src="<?php echo esc_url( $editorial['img'] ?? '' ); ?>" alt="<?php echo esc_attr( $editorial['kepala'] ?? '' ); ?>" loading="lazy" style="width:210px; height:245px; object-fit:cover; object-position:top; border-radius:18px; border:2px solid #06b6d4; margin:0 auto;">
        <div>
          <span style="font-size:10.5px; font-weight:900; color:#67e8f9; text-transform:uppercase;"><?php echo esc_html( $editorial['title'] ?? 'Sambutan Kepala Madrasah' ); ?></span>
          <h3 style="font-size:24px; font-weight:900; color:#fff; margin:6px 0 10px; line-height:1.25;">"<?php echo esc_html( trim( $editorial['headline'] ?? '', "\"'“”" ) ); ?>"</h3>
          <p style="font-size:13px; color:#cffafe; margin:0 0 16px;"><strong><?php echo esc_html( $editorial['kepala'] ?? 'Drs. SIHABBUDIN' ); ?></strong> &mdash; Kepala MTsN 1 Blitar</p>
          <a href="<?php echo esc_url( $editorial['link'] ?? '#' ); ?>" class="ac-btn-cyber">Baca Sambutan Lengkap &rarr;</a>
        </div>
      </div>

      <div id="inspirasi-opini" style="display:grid; grid-template-columns:1fr; gap:22px;" class="lg:grid-cols-12">
        <div class="lg:col-span-6 ac-glass-panel">
          <div style="display:flex; justify-content:space-between; margin-bottom:12px;">
            <h3 style="font-size:16px; font-weight:900; margin:0; color:#082f49;">AL QALAM &bull; Tulisan GTK</h3>
            <a href="<?php echo esc_url( get_post_type_archive_link( 'blog' ) ?: home_url( '/blog' ) ); ?>" style="font-size:11.5px; font-weight:800; color:#0891b2; text-decoration:none;">Arsip &rarr;</a>
          </div>
          <?php foreach ( array_slice( $blog, 0, 3 ) as $bl ) : ?>
            <a href="<?php echo esc_url( $bl['link'] ); ?>" style="display:flex; gap:10px; align-items:center; padding:8px 0; border-bottom:1px solid #f1f5f9; text-decoration:none; color:inherit;">
              <img src="<?php echo esc_url( $bl['author_photo'] ); ?>" alt="<?php echo esc_attr( $bl['author_name'] ); ?>" style="width:42px; height:42px; border-radius:999px; object-fit:cover; object-position:top;">
              <div style="min-width:0;">
                <div style="font-size:12.5px; font-weight:800; color:#0f172a;" class="line-clamp-1"><?php echo esc_html( $bl['title'] ); ?></div>
                <div style="font-size:10.5px; color:#64748b;"><?php echo esc_html( $bl['author_name'] . ' • ' . $bl['cat'] ); ?></div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
        <div class="lg:col-span-6 ac-glass-panel">
          <div style="display:flex; justify-content:space-between; margin-bottom:12px;">
            <h3 style="font-size:16px; font-weight:900; margin:0; color:#082f49;">Direktori Pendidik (GTK)</h3>
            <a href="<?php echo esc_url( get_post_type_archive_link( 'gtk' ) ?: home_url( '/gtk' ) ); ?>" style="font-size:11.5px; font-weight:800; color:#0891b2; text-decoration:none;">Direktori &rarr;</a>
          </div>
          <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:10px;">
            <?php foreach ( $gtk as $g ) : ?>
              <a href="<?php echo esc_url( $g['link'] ); ?>" style="text-align:center; padding:10px; border-radius:14px; background:#f0f9ff; border:1px solid #bae6fd; text-decoration:none; color:inherit;">
                <div style="width:44px; height:44px; border-radius:999px; overflow:hidden; margin:0 auto 6px; border:2px solid #06b6d4; background:#cffafe; display:flex; align-items:center; justify-content:center;">
                  <?php if ( ! empty( $g['thumb'] ) ) : ?><img src="<?php echo esc_url( $g['thumb'] ); ?>" alt="<?php echo esc_attr( $g['title'] ); ?>" style="width:100%; height:100%; object-fit:cover;"><?php else : ?><i class="fa-solid fa-user-tie text-cyan-700"></i><?php endif; ?>
                </div>
                <div style="font-size:11px; font-weight:800;" class="line-clamp-1"><?php echo esc_html( $g['title'] ); ?></div>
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
