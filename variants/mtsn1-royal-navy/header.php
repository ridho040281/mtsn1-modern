<?php
$top_medsos = function_exists( 'mtsn1_get_medsos' ) ? mtsn1_get_medsos() : array();
$ticker_items = get_transient( 'mtsn1_header_ticker_v1' );
if ( false === $ticker_items && function_exists( 'mtsn1_get_homepage_bundle' ) ) {
    $bundle = mtsn1_get_homepage_bundle();
    $ticker_items = $bundle['ticker'] ?? array();
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> prefix="og: https://ogp.me/ns#">
<head>
  <?php if ( function_exists( 'mtsn1_render_head_meta' ) ) { mtsn1_render_head_meta( '#091736' ); } ?>
</head>
<body <?php body_class( 'font-sans antialiased' ); ?>>
<?php wp_body_open(); ?>

  <!-- TIER 1: TOP UTILITY STRIP -->
  <div class="rn-topstrip">
    <div class="rn-wrap rn-topstrip-inner">
      <div style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
        <span><i class="fa-solid fa-moon text-amber-400"></i> <?php echo esc_html( mtsn1_hijri_date() ); ?></span>
        <span style="opacity:.4;">|</span>
        <span><i class="fa-regular fa-calendar text-sky-400"></i> <?php echo esc_html( mtsn1_indonesian_date() ); ?></span>
        <?php if ( ! empty( $top_medsos['npsn'] ) ) : ?>
          <span style="opacity:.4;">|</span>
          <span style="color:#fcd34d; font-weight:700;"><i class="fa-solid fa-shield-halved"></i> <?php echo esc_html( $top_medsos['npsn'] ); ?></span>
        <?php endif; ?>
      </div>
      <div style="display:flex; align-items:center; gap:14px;">
        <?php if ( ! empty( $top_medsos['telepon'] ) ) : ?>
          <a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $top_medsos['telepon'] ) ); ?>"><i class="fa-solid fa-phone text-sky-400"></i> <?php echo esc_html( $top_medsos['telepon'] ); ?></a>
        <?php endif; ?>
        <?php if ( ! empty( $top_medsos['email'] ) ) : ?>
          <a href="mailto:<?php echo esc_attr( $top_medsos['email'] ); ?>"><i class="fa-solid fa-envelope text-sky-400"></i> <?php echo esc_html( $top_medsos['email'] ); ?></a>
        <?php endif; ?>
        <div style="display:flex; gap:10px; padding-left:10px; border-left:1px solid rgba(255,255,255,0.18);">
          <?php if ( ! empty( $top_medsos['youtube'] ) ) : ?><a href="<?php echo esc_url( $top_medsos['youtube'] ); ?>" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-youtube"></i></a><?php endif; ?>
          <?php if ( ! empty( $top_medsos['instagram'] ) ) : ?><a href="<?php echo esc_url( $top_medsos['instagram'] ); ?>" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-instagram"></i></a><?php endif; ?>
          <?php if ( ! empty( $top_medsos['facebook'] ) ) : ?><a href="<?php echo esc_url( $top_medsos['facebook'] ); ?>" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-facebook"></i></a><?php endif; ?>
          <?php if ( ! empty( $top_medsos['tiktok'] ) ) : ?><a href="<?php echo esc_url( $top_medsos['tiktok'] ); ?>" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-tiktok"></i></a><?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- TIER 2: UNIVERSITY CREST MASTHEAD -->
  <div class="rn-crest-bar">
    <div class="rn-wrap rn-crest-inner">
      <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="rn-brand">
        <img src="<?php echo esc_url( home_url( '/wp-content/uploads/2024/01/ikon_mtsn1blitar.png' ) ); ?>" alt="Logo MTsN 1 Blitar" onerror="this.onerror=null; this.src='<?php echo esc_url( get_template_directory_uri() . '/screenshot.png' ); ?>';">
        <div>
          <span class="rn-brand-title">MTsN 1 BLITAR</span>
          <span class="rn-brand-sub">Portal Akademik &amp; Informasi Resmi Madrasah</span>
        </div>
      </a>

      <div class="rn-crest-tools">
        <form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="rn-inline-search">
          <input type="search" name="s" placeholder="Cari berita, prestasi, GTK...">
          <button type="submit"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
        </form>
        <a href="https://ppdb.mtsn1blitar.sch.id" target="_blank" rel="noopener noreferrer" class="rn-spmb-pill">
          <i class="fa-solid fa-graduation-cap"></i>
          <span>SPMB 2026-2027</span>
        </a>
      </div>

      <div style="display:flex; align-items:center; gap:8px;" class="xl:hidden">
        <button onclick="document.getElementById('searchModal').classList.toggle('hidden')" class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center border border-slate-200" aria-label="Cari">
          <i class="fa-solid fa-magnifying-glass text-xs"></i>
        </button>
        <button onclick="document.getElementById('mobileMenu').classList.toggle('hidden')" class="w-9 h-9 rounded-xl text-white flex items-center justify-center shadow" style="background:#0f2554;" aria-label="Menu">
          <i class="fa-solid fa-bars text-sm"></i>
        </button>
      </div>
    </div>
  </div>

  <!-- TIER 3: STICKY ROYAL NAVY NAVIGATION RIBBON -->
  <header class="rn-nav-ribbon">
    <div class="rn-wrap rn-nav-inner">
      <nav aria-label="Navigasi Utama">
        <ul class="rn-nav-list">
          <?php if ( function_exists( 'mtsn1_render_primary_nav_markup' ) ) { mtsn1_render_primary_nav_markup(); } ?>
        </ul>
      </nav>
      <div class="hidden xl:flex items-center gap-2 text-xs font-bold text-amber-300">
        <i class="fa-solid fa-award"></i>
        <span>Akreditasi A Unggul • Kementerian Agama RI</span>
      </div>
      <div class="rn-mobile-bar">
        <span style="color:#fcd34d; font-size:11px; font-weight:800;"><i class="fa-solid fa-compass"></i> Menu Navigasi MTsN 1 Blitar</span>
        <a href="https://ppdb.mtsn1blitar.sch.id" target="_blank" rel="noopener noreferrer" style="background:#f59e0b; color:#091736; font-size:11px; font-weight:900; padding:5px 10px; border-radius:8px; text-decoration:none;">SPMB Online</a>
      </div>
    </div>
    <?php if ( function_exists( 'mtsn1_render_mobile_drawer_and_modal' ) ) { mtsn1_render_mobile_drawer_and_modal(); } ?>
  </header>

  <!-- TICKER -->
  <div class="rn-ticker-bar">
    <div class="rn-wrap" style="display:flex; align-items:center; gap:10px; overflow:hidden;">
      <span class="rn-ticker-pill"><i class="fa-solid fa-bullhorn"></i> Warta Terkini</span>
      <div style="flex:1; min-width:0; overflow:hidden;">
        <marquee onmouseover="this.stop();" onmouseout="this.start();" scrollamount="6" style="display:block;">
          <span style="display:inline-flex; gap:28px; white-space:nowrap; font-weight:600;">
            <?php
            if ( ! empty( $ticker_items ) ) {
                foreach ( $ticker_items as $ti ) {
                    echo '<a href="' . esc_url( $ti['url'] ) . '" style="color:#0f2554; text-decoration:none;">📢 ' . esc_html( $ti['title'] ) . '</a>';
                }
            } else {
                echo '<span>📢 Selamat Datang di Portal Akademik MTsN 1 Blitar (Madrasah Mandiri Berprestasi).</span>';
            }
            ?>
          </span>
        </marquee>
      </div>
    </div>
  </div>
