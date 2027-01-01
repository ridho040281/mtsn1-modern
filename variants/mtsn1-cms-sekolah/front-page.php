<?php
/**
 * Homepage Layout: CMS Sekolah Style (https://demo.cmssekolah.id/)
 * 11 alternating sections powered 100% by MTsN 1 Blitar data.
 */
get_header();
$hp          = function_exists( 'mtsn1_get_homepage_bundle' ) ? mtsn1_get_homepage_bundle() : array();
$slides      = $hp['slides'] ?? array();
$first_slide = $slides[0] ?? array( 'img' => '', 'title' => 'Sekolah Berwawasan Global & Berkarakter Qurani', 'desc' => '' );
$editorial   = $hp['editorial'] ?? array();
$news        = $hp['news'] ?? array();
$prestasi    = $hp['prestasi'] ?? array();
$agenda      = $hp['agenda'] ?? array();
$videos      = $hp['videos'] ?? array();
$galeri      = $hp['galeri'] ?? array();
$layanan     = $hp['layanan'] ?? array();
$ekskul      = $hp['ekskul'] ?? array();
$quotes      = $hp['quotes'] ?? array();
$medsos      = $hp['medsos'] ?? array();
?>

  <!-- 1. FULL-BLEED CENTERED HERO SLIDER -->
  <section class="cs-hero">
    <img id="mainSliderImg" src="<?php echo esc_url( $first_slide['img'] ); ?>" alt="Banner MTsN 1 Blitar" class="cs-hero-bg" fetchpriority="high" decoding="async">
    <div class="cs-hero-overlay"></div>
    <div class="cs-hero-content">
      <div class="cs-hero-pill">
        <span style="width:8px; height:8px; border-radius:999px; background:#fbbf24; display:inline-block;"></span>
        <span>Akreditasi A Unggul Nasional &bull; MTsN 1 Blitar</span>
      </div>
      <h1 id="mainSliderTitle" class="cs-hero-h1"><?php echo esc_html( $first_slide['title'] ); ?></h1>
      <p id="mainSliderDesc" class="cs-hero-sub"><?php echo esc_html( $first_slide['desc'] ); ?></p>
      <div class="cs-hero-btns">
        <a href="https://ppdb.mtsn1blitar.sch.id" target="_blank" rel="noopener noreferrer" class="cs-btn-gold">
          <span>Daftar SPMB Sekarang</span> <i class="fa-solid fa-arrow-right"></i>
        </a>
        <a href="<?php echo esc_url( home_url( '/prestasi' ) ); ?>" class="cs-btn-glass">
          <span>Lihat Prestasi Siswa</span>
        </a>
      </div>
    </div>
    <div class="cs-hero-dots">
      <?php foreach ( $slides as $idx => $s ) : ?>
        <span id="dot<?php echo (int) $idx; ?>" class="cs-dot <?php echo 0 === $idx ? 'is-active' : ''; ?>"></span>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- 2. SAMBUTAN KEPALA MADRASAH (5:7 PORTRAIT FRAME + OVERLAPPING BADGE) -->
  <section class="cs-sec-white">
    <div class="cs-wrap">
      <div class="cs-sambutan-grid">
        <div>
          <div class="cs-portrait-wrap">
            <div class="cs-portrait-inner">
              <img src="<?php echo esc_url( $editorial['img'] ?? '' ); ?>" alt="<?php echo esc_attr( $editorial['kepala'] ?? '' ); ?>" loading="lazy">
            </div>
            <div class="cs-portrait-badge">
              <div style="font-size:10px; text-transform:uppercase; letter-spacing:0.06em; color:#bfdbfe; font-weight:700;">Pimpinan Madrasah</div>
              <strong style="font-size:14px;">Kepala Madrasah</strong>
            </div>
          </div>
        </div>

        <div>
          <span class="cs-eyebrow"><?php echo esc_html( $editorial['title'] ?? 'Sambutan Kepala Madrasah' ); ?></span>
          <h2 class="cs-h2" style="margin-bottom:18px;">"<?php echo esc_html( trim( $editorial['headline'] ?? '', "\"'“”" ) ); ?>"</h2>
          <p style="font-size:15.5px; color:#475569; line-height:1.75; margin:0 0 22px;">
            Selamat datang di portal resmi <strong>MTsN 1 Blitar</strong>. Kami memadukan kurikulum berbasis riset sains &amp; teknologi, pembinaan karakter Qur'ani, program tahfidz, serta lingkungan madrasah adiwiyata demi mencetak generasi yang beradab mulia dan berdaya saing global.
          </p>
          <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:14px; padding-top:18px; border-top:1px solid #e2e8f0;">
            <div style="display:flex; align-items:center; gap:12px;">
              <div style="width:5px; height:44px; border-radius:999px; background:linear-gradient(180deg, #2563eb, #f59e0b);"></div>
              <div>
                <strong style="display:block; font-size:17px; color:#0f172a;"><?php echo esc_html( $editorial['kepala'] ?? 'Drs. SIHABBUDIN' ); ?></strong>
                <span style="font-size:13px; color:#2563eb; font-weight:700;">Kepala MTsN 1 Blitar</span>
              </div>
            </div>
            <a href="<?php echo esc_url( $editorial['link'] ?? '#' ); ?>" style="font-size:13.5px; font-weight:800; color:#2563eb; text-decoration:none;">Baca Selengkapnya &rarr;</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 3. BERITA TERBARU (2 COLS HORIZONTAL) & AGENDA SEKOLAH (1 COL) -->
  <section id="berita" class="cs-sec-slate">
    <div class="cs-wrap">
      <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-end; gap:12px; margin-bottom:28px;">
        <div>
          <span class="cs-eyebrow">Informasi</span>
          <h2 class="cs-h2">Berita Terbaru</h2>
        </div>
        <a href="<?php echo esc_url( home_url( '/berita' ) ); ?>" style="padding:9px 16px; border-radius:12px; border:1px solid #cbd5e1; background:#fff; color:#0f172a; font-size:13px; font-weight:700; text-decoration:none;">Lihat Semua Berita &rarr;</a>
      </div>

      <div class="cs-berita-grid">
        <div>
          <div class="cs-news-slider-track">
            <?php foreach ( array_slice( $news, 0, 2 ) as $nw ) : ?>
              <article class="cs-card" style="overflow:hidden; display:flex; flex-direction:column; justify-content:space-between;">
                <div>
                  <a href="<?php echo esc_url( $nw['link'] ); ?>" style="display:block; aspect-ratio:16/10; background:#e2e8f0; overflow:hidden;">
                    <img src="<?php echo esc_url( $nw['thumb'] ); ?>" alt="<?php echo esc_attr( $nw['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
                  </a>
                  <div style="padding:20px;">
                    <div style="display:flex; align-items:center; gap:8px; font-size:11.5px; color:#64748b; margin-bottom:8px;">
                      <span style="background:#eff6ff; color:#2563eb; padding:3px 10px; border-radius:999px; font-weight:800;"><?php echo esc_html( $nw['cat'] ); ?></span>
                      <span><?php echo esc_html( $nw['date'] ); ?></span>
                    </div>
                    <h3 style="font-size:17px; font-weight:800; line-height:1.35; margin:0 0 8px;">
                      <a href="<?php echo esc_url( $nw['link'] ); ?>" style="color:#0f172a; text-decoration:none;"><?php echo esc_html( $nw['title'] ); ?></a>
                    </h3>
                    <p style="font-size:13px; color:#475569; line-height:1.55; margin:0;" class="line-clamp-3"><?php echo esc_html( $nw['excerpt'] ); ?></p>
                  </div>
                </div>
                <div style="padding:0 20px 18px;">
                  <a href="<?php echo esc_url( $nw['link'] ); ?>" style="font-size:13px; font-weight:800; color:#2563eb; text-decoration:none;">Baca Selengkapnya &rarr;</a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
          <?php if ( count( $news ) > 2 ) : ?>
            <div style="margin-top:16px; display:grid; grid-template-columns:repeat(2,1fr); gap:14px;">
              <?php foreach ( array_slice( $news, 2, 2 ) as $nw2 ) : ?>
                <a href="<?php echo esc_url( $nw2['link'] ); ?>" class="cs-card" style="padding:14px; display:flex; gap:12px; align-items:center; text-decoration:none; color:inherit;">
                  <img src="<?php echo esc_url( $nw2['thumb'] ); ?>" alt="<?php echo esc_attr( $nw2['title'] ); ?>" loading="lazy" style="width:68px; height:54px; border-radius:12px; object-fit:cover; flex-shrink:0;">
                  <div style="min-width:0;">
                    <span style="font-size:10.5px; font-weight:800; color:#2563eb;"><?php echo esc_html( $nw2['date'] ); ?></span>
                    <div style="font-size:13px; font-weight:800; color:#0f172a;" class="line-clamp-2"><?php echo esc_html( $nw2['title'] ); ?></div>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <div id="agenda">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <h3 style="font-size:20px; font-weight:900; color:#0f172a; margin:0;">Agenda Sekolah</h3>
          </div>
          <div style="display:flex; flex-direction:column; gap:12px;">
            <?php foreach ( array_slice( $agenda, 0, 4 ) as $ag ) : ?>
              <a href="<?php echo esc_url( $ag['link'] ); ?>" class="cs-card" style="padding:14px; display:flex; align-items:center; gap:14px; text-decoration:none; color:inherit;">
                <div style="width:54px; height:54px; border-radius:14px; background:#2563eb; color:#fff; display:flex; flex-direction:column; align-items:center; justify-content:center; flex-shrink:0;">
                  <strong style="font-size:17px; line-height:1;"><?php echo esc_html( $ag['day'] ); ?></strong>
                  <span style="font-size:9.5px; font-weight:800; text-transform:uppercase; color:#dbeafe;"><?php echo esc_html( $ag['month'] ); ?></span>
                </div>
                <div style="min-width:0;">
                  <h4 style="font-size:14px; font-weight:800; color:#0f172a; margin:0 0 3px;" class="line-clamp-2"><?php echo esc_html( $ag['title'] ); ?></h4>
                  <div style="font-size:11.5px; color:#64748b;"><i class="fa-solid fa-location-dot text-blue-600 mr-1"></i><?php echo esc_html( $ag['lokasi'] . ' • ' . $ag['jam'] ); ?></div>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
          <div style="margin-top:14px;">
            <a href="<?php echo esc_url( get_post_type_archive_link( 'agenda' ) ?: home_url( '/agenda' ) ); ?>" style="display:inline-flex; align-items:center; gap:6px; padding:9px 16px; border-radius:999px; background:#eff6ff; color:#2563eb; font-size:12.5px; font-weight:800; text-decoration:none;">Lihat Semua Agenda &rarr;</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 4. PROGRAM UNGGULAN & LAYANAN PORTAL DIGITAL -->
  <section class="cs-sec-white">
    <div class="cs-wrap" style="text-align:center;">
      <span class="cs-eyebrow">Keunggulan Kami</span>
      <h2 class="cs-h2">Program Unggulan</h2>
      <div class="cs-prog-grid">
        <div class="cs-card cs-prog-card">
          <div style="width:52px; height:52px; border-radius:16px; background:#fef3c7; color:#d97706; display:flex; align-items:center; justify-content:center; font-size:22px; margin-bottom:16px;"><i class="fa-solid fa-language"></i></div>
          <h3 style="font-size:18px; font-weight:800; margin:0 0 8px;">Program Bilingual &amp; Literasi</h3>
          <p style="font-size:13.5px; color:#475569; line-height:1.6; margin:0;">Penguasaan Bahasa Arab, Inggris, serta budaya literasi guru &amp; siswa melalui rubrik Al-Qalam.</p>
        </div>
        <div class="cs-card cs-prog-card">
          <div style="width:52px; height:52px; border-radius:16px; background:#dcfce7; color:#16a34a; display:flex; align-items:center; justify-content:center; font-size:22px; margin-bottom:16px;"><i class="fa-solid fa-book-quran"></i></div>
          <h3 style="font-size:18px; font-weight:800; margin:0 0 8px;">Tahfidz Al-Qur'an</h3>
          <p style="font-size:13.5px; color:#475569; line-height:1.6; margin:0;">Pembinaan hafalan Al-Qur'an mutqin bersanad yang membentuk karakter islami dan berakhlak karimah.</p>
        </div>
        <div class="cs-card cs-prog-card">
          <div style="width:52px; height:52px; border-radius:16px; background:#f3e8ff; color:#9333ea; display:flex; align-items:center; justify-content:center; font-size:22px; margin-bottom:16px;"><i class="fa-solid fa-robot"></i></div>
          <h3 style="font-size:18px; font-weight:800; margin:0 0 8px;">STEM &amp; Robotik</h3>
          <p style="font-size:13.5px; color:#475569; line-height:1.6; margin:0;">Madrasah riset sains, teknologi AI, dan tim robotika peraih medali kompetisi nasional &amp; internasional.</p>
        </div>
      </div>

      <div class="cs-portal-mini-grid">
        <?php foreach ( $layanan as $item ) : if ( empty( $item['active'] ) ) continue;
            $url = ! empty( $item['url'] ) ? esc_url( $item['url'] ) : '#';
            $target = ( isset( $item['target'] ) && '_blank' === $item['target'] && '#' !== $url ) ? ' target="_blank" rel="noopener noreferrer"' : '';
        ?>
          <a href="<?php echo $url; ?>"<?php echo $target; ?> class="cs-card" style="padding:14px 10px; text-decoration:none; color:inherit; text-align:center;">
            <div style="width:40px; height:40px; margin:0 auto 8px; border-radius:12px; background:#eff6ff; color:#2563eb; display:flex; align-items:center; justify-content:center; font-size:16px;">
              <i class="<?php echo esc_attr( $item['icon'] ?? 'fa-solid fa-link' ); ?>"></i>
            </div>
            <strong style="display:block; font-size:12px; color:#0f172a;" class="truncate"><?php echo esc_html( $item['title'] ); ?></strong>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 5. STATISTIK SEKOLAH (BLUE GRADIENT BAND) -->
  <section class="cs-stats-band">
    <div class="cs-wrap">
      <div class="cs-stats-grid">
        <div>
          <strong style="display:block; font-size:38px; font-weight:900; color:#fff;">1.250+</strong>
          <span style="font-size:13px; font-weight:700; color:#bfdbfe;">Total Siswa Aktif</span>
        </div>
        <div>
          <strong style="display:block; font-size:38px; font-weight:900; color:#fbbf24;">77+</strong>
          <span style="font-size:13px; font-weight:700; color:#bfdbfe;">Tenaga Pendidik (GTK)</span>
        </div>
        <div>
          <strong style="display:block; font-size:38px; font-weight:900; color:#fff;">A</strong>
          <span style="font-size:13px; font-weight:700; color:#bfdbfe;">Akreditasi Unggul</span>
        </div>
        <div>
          <strong style="display:block; font-size:38px; font-weight:900; color:#fbbf24;"><?php echo (int) ( $hp['stat_count'] ?? 180 ); ?>+</strong>
          <span style="font-size:13px; font-weight:700; color:#bfdbfe;">Prestasi Membanggakan</span>
        </div>
      </div>
    </div>
  </section>

  <!-- 6. PRESTASI MEMBANGGAKAN (4-COL GRID) -->
  <section id="prestasi" class="cs-sec-white">
    <div class="cs-wrap">
      <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-end; gap:12px; margin-bottom:28px;">
        <div>
          <span class="cs-eyebrow">Achievement Center</span>
          <h2 class="cs-h2">Prestasi Membanggakan</h2>
        </div>
        <a href="<?php echo esc_url( home_url( '/prestasi' ) ); ?>" style="padding:9px 16px; border-radius:12px; border:1px solid #cbd5e1; background:#fff; color:#0f172a; font-size:13px; font-weight:700; text-decoration:none;">Lihat Semua Prestasi &rarr;</a>
      </div>

      <div class="cs-grid-4">
        <?php foreach ( array_slice( $prestasi, 0, 4 ) as $pr ) : ?>
          <article class="cs-card" style="padding:16px; display:flex; flex-direction:column; justify-content:space-between;">
            <div>
              <div style="display:flex; justify-content:space-between; align-items:center; gap:6px; margin-bottom:10px;">
                <?php echo $pr['badge_rank']; ?>
                <div class="shrink-0"><?php echo $pr['badge_level']; ?></div>
              </div>
              <a href="<?php echo esc_url( $pr['link'] ); ?>" style="display:block; aspect-ratio:4/5; border-radius:16px; overflow:hidden; margin-bottom:12px; background:#eff6ff;">
                <img src="<?php echo esc_url( $pr['thumb'] ); ?>" alt="<?php echo esc_attr( $pr['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
              </a>
              <h3 style="font-size:14px; font-weight:800; line-height:1.35; margin:0 0 6px;" class="line-clamp-2">
                <a href="<?php echo esc_url( $pr['link'] ); ?>" style="color:#0f172a; text-decoration:none;"><?php echo esc_html( $pr['title'] ); ?></a>
              </h3>
              <?php if ( ! empty( $pr['peraih'] ) ) : ?>
                <div style="font-size:11.5px; font-weight:700; color:#2563eb;"><i class="fa-solid fa-user-graduate mr-1"></i><?php echo esc_html( $pr['peraih'] ); ?></div>
              <?php endif; ?>
            </div>
            <div style="margin-top:8px; font-size:11px; color:#94a3b8;"><?php echo esc_html( $pr['date'] ); ?></div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 7. EKSTRAKURIKULER -->
  <section class="cs-sec-slate">
    <div class="cs-wrap" style="text-align:center;">
      <span class="cs-eyebrow">Pengembangan Diri</span>
      <h2 class="cs-h2">Ekstrakurikuler Siswa</h2>
      <div class="cs-ekskul-grid">
        <?php foreach ( array_slice( $ekskul, 0, 6 ) as $ek ) : ?>
          <a href="<?php echo esc_url( $ek['link'] ?? '#' ); ?>" class="cs-card" style="padding:20px 14px; text-decoration:none; color:inherit; display:flex; flex-direction:column; align-items:center; gap:10px;">
            <?php if ( ! empty( $ek['thumb'] ) ) : ?>
              <img src="<?php echo esc_url( $ek['thumb'] ); ?>" alt="<?php echo esc_attr( $ek['title'] ); ?>" style="width:52px; height:52px; border-radius:14px; object-fit:cover;">
            <?php else : ?>
              <span style="font-size:32px; line-height:1;"><?php echo esc_html( $ek['emoji'] ?? '🏅' ); ?></span>
            <?php endif; ?>
            <strong style="font-size:13px; color:#0f172a;"><?php echo esc_html( $ek['title'] ); ?></strong>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 8. GALERI KEGIATAN -->
  <section id="galeri" class="cs-sec-white">
    <div class="cs-wrap" style="text-align:center;">
      <span class="cs-eyebrow">Dokumentasi</span>
      <h2 class="cs-h2" style="margin-bottom:28px;">Galeri Kegiatan</h2>
      <div class="cs-grid-4">
        <?php foreach ( array_slice( $galeri, 0, 4 ) as $gl ) : ?>
          <a href="<?php echo esc_url( $gl['link'] ); ?>" style="position:relative; display:block; aspect-ratio:4/5; border-radius:24px; overflow:hidden; box-shadow:0 8px 30px rgba(0,0,0,0.06);">
            <img src="<?php echo esc_url( $gl['thumb'] ); ?>" alt="<?php echo esc_attr( $gl['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
            <div style="position:absolute; inset:0; background:linear-gradient(to top, rgba(23,37,84,0.92) 0%, transparent 55%); display:flex; align-items:flex-end; padding:18px; text-align:left;">
              <strong style="color:#fff; font-size:14.5px; line-height:1.3;"><?php echo esc_html( $gl['title'] ); ?></strong>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
      <div style="margin-top:28px;">
        <a href="<?php echo esc_url( get_post_type_archive_link( 'galeri' ) ?: '#' ); ?>" class="cs-btn-dark">Lihat Semua Galeri &rarr;</a>
      </div>
    </div>
  </section>

  <!-- 9. GALERI VIDEO -->
  <section class="cs-sec-slate" style="border-top:1px solid #f1f5f9;">
    <div class="cs-wrap" style="text-align:center;">
      <span class="cs-eyebrow">Dokumentasi</span>
      <h2 class="cs-h2" style="margin-bottom:28px;">Galeri Video</h2>
      <div id="mainVideoWrap" style="margin-bottom:16px;"></div>
      <div class="cs-grid-4">
        <?php foreach ( array_slice( $videos, 0, 4 ) as $vd ) : ?>
          <div class="cs-card" style="overflow:hidden; text-align:left; cursor:pointer;" onclick="loadMainYouTube('<?php echo esc_js( $vd['yt_id'] ); ?>', '<?php echo esc_js( $vd['title'] ); ?>')">
            <div style="position:relative; aspect-ratio:16/9; background:#0f172a;">
              <img src="https://i.ytimg.com/vi/<?php echo esc_attr( $vd['yt_id'] ); ?>/hqdefault.jpg" alt="<?php echo esc_attr( $vd['title'] ); ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
              <span style="position:absolute; top:10px; right:10px; background:rgba(255,255,255,0.92); color:#0f172a; font-size:10px; font-weight:800; padding:3px 8px; border-radius:999px;"><i class="fa-brands fa-youtube text-red-600 mr-1"></i>YouTube</span>
              <span style="position:absolute; inset:0; display:flex; align-items:center; justify-content:center; background:rgba(15,23,42,0.25);">
                <i class="fa-solid fa-play" style="width:44px; height:44px; border-radius:999px; background:#1e3a8a; color:#fff; display:flex; align-items:center; justify-content:center; padding-left:3px;"></i>
              </span>
            </div>
            <div style="padding:14px;">
              <strong style="display:block; font-size:13.5px; color:#0f172a; line-height:1.35;" class="line-clamp-2"><?php echo esc_html( $vd['title'] ); ?></strong>
              <span style="display:block; font-size:11px; color:#64748b; margin-top:4px;"><?php echo esc_html( $vd['date'] ); ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 10. CTA PENDAFTARAN -->
  <section class="cs-cta-band">
    <div class="cs-wrap" style="max-width:760px;">
      <span style="display:inline-block; background:rgba(251,191,36,0.18); border:1px solid rgba(251,191,36,0.4); color:#fcd34d; padding:5px 14px; border-radius:999px; font-size:12px; font-weight:800; margin-bottom:14px;">Pendaftaran Dibuka</span>
      <h2 style="font-size:clamp(1.75rem,3.5vw,2.6rem); font-weight:900; color:#fff; margin:0 0 12px; line-height:1.2;">Bergabunglah dengan Keluarga Besar MTsN 1 Blitar</h2>
      <p style="font-size:15px; color:#bfdbfe; margin:0 0 26px; line-height:1.6;">Jadilah bagian dari madrasah adiwiyata, riset, tahfidz, dan berprestasi nasional maupun internasional.</p>
      <div style="display:flex; flex-wrap:wrap; justify-content:center; gap:12px;">
        <a href="https://ppdb.mtsn1blitar.sch.id" target="_blank" rel="noopener noreferrer" class="cs-btn-gold">Daftar SPMB Online &rarr;</a>
        <a href="https://wa.me/<?php echo esc_attr( preg_replace( '/[^0-9]/', '', $medsos['whatsapp'] ?? '6281234567890' ) ); ?>" target="_blank" rel="noopener noreferrer" class="cs-btn-glass">Hubungi Kami</a>
      </div>
    </div>
  </section>

  <!-- 11. TESTIMONI & KATA MEREKA -->
  <section id="inspirasi-opini" class="cs-sec-slate">
    <div class="cs-wrap" style="text-align:center;">
      <span class="cs-eyebrow">Testimoni</span>
      <h2 class="cs-h2">Apa Kata Mereka?</h2>
      <div class="cs-grid-3">
        <?php foreach ( array_slice( $quotes, 0, 3 ) as $qt ) : ?>
          <div class="cs-card" style="padding:26px; text-align:left; display:flex; flex-direction:column; justify-content:space-between;">
            <div>
              <div style="color:#fbbf24; font-size:13px; margin-bottom:12px;"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></div>
              <p style="font-size:13.5px; font-style:italic; color:#475569; line-height:1.65; margin:0 0 18px;">"<?php echo esc_html( $qt['text'] ); ?>"</p>
            </div>
            <div style="padding-top:14px; border-top:1px solid #f1f5f9; display:flex; align-items:center; gap:12px;">
              <div style="width:40px; height:40px; border-radius:999px; background:#eff6ff; color:#2563eb; display:flex; align-items:center; justify-content:center; font-weight:900; font-size:14px;"><?php echo esc_html( mb_substr( $qt['name'], 0, 1 ) ); ?></div>
              <div>
                <strong style="display:block; font-size:13.5px; color:#0f172a;"><?php echo esc_html( $qt['name'] ); ?></strong>
                <span style="font-size:11.5px; color:#64748b;"><?php echo esc_html( $qt['role'] ); ?></span>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <script>
    function loadMainYouTube(ytId, title) {
      var wrap = document.getElementById('mainVideoWrap');
      if (!wrap) return;
      wrap.innerHTML = '<div style="max-width:760px; margin:0 auto 24px; aspect-ratio:16/9; border-radius:20px; overflow:hidden; box-shadow:0 20px 50px rgba(0,0,0,0.2);"><iframe class="w-full h-full" src="https://www.youtube.com/embed/' + encodeURIComponent(ytId) + '?autoplay=1&rel=0" title="' + String(title || '').replace(/"/g, '&quot;') + '" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe></div>';
      wrap.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    document.addEventListener('DOMContentLoaded', function() {
      if (typeof mtsn1InitHeroSlider === 'function') {
        mtsn1InitHeroSlider(<?php echo wp_json_encode( $slides ); ?>);
      }
    });
  </script>

<?php get_footer(); ?>
