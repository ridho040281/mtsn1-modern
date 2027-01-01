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
  <?php if ( function_exists( 'mtsn1_render_head_meta' ) ) { mtsn1_render_head_meta( '#9f1239' ); } ?>
</head>
<body <?php body_class( 'font-sans antialiased' ); ?>>
<?php wp_body_open(); ?>

  <!-- TOP BREAKING TICKER STRIP (PERTAMA DI ATAS) -->
  <div class="cm-breaking">
    <div class="cm-wrap" style="display:flex; align-items:center; gap:10px; overflow:hidden;">
      <span class="cm-breaking-tag"><i class="fa-solid fa-bolt"></i> Kilas Info</span>
      <div style="flex:1; min-width:0; overflow:hidden;">
        <marquee onmouseover="this.stop();" onmouseout="this.start();" scrollamount="6">
          <span style="display:inline-flex; gap:28px; white-space:nowrap; font-weight:600;">
            <?php
            if ( ! empty( $ticker_items ) ) {
                foreach ( $ticker_items as $ti ) {
                    echo '<a href="' . esc_url( $ti['url'] ) . '" style="color:#fff; text-decoration:none;">▪ ' . esc_html( $ti['title'] ) . '</a>';
                }
            } else {
                echo '<span>▪ Portal Berita &amp; Prestasi Resmi MTsN 1 Blitar.</span>';
            }
            ?>
          </span>
        </marquee>
      </div>
      <div class="hidden md:flex items-center gap-2 text-[11px] shrink-0" style="color:#ffe4e6;">
        <span><?php echo esc_html( mtsn1_indonesian_date() ); ?></span>
      </div>
    </div>
  </div>

  <!-- NEWSROOM MASTHEAD -->
  <div class="cm-masthead">
    <div class="cm-wrap cm-masthead-inner">
      <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="cm-mast-brand">
        <img src="<?php echo esc_url( home_url( '/wp-content/uploads/2024/01/ikon_mtsn1blitar.png' ) ); ?>" alt="Logo MTsN 1 Blitar" onerror="this.onerror=null; this.src='<?php echo esc_url( get_template_directory_uri() . '/screenshot.png' ); ?>';">
        <div>
          <span style="display:block; font-size:21px; font-weight:900; color:#09090b; line-height:1.1; letter-spacing:-0.02em;">MTsN 1 BLITAR</span>
          <span style="display:inline-block; font-size:10px; font-weight:900; color:#fff; background:#9f1239; padding:2px 8px; border-radius:4px; text-transform:uppercase; letter-spacing:0.06em; margin-top:2px;">Redaksi &amp; Portal Digital</span>
        </div>
      </a>

      <div class="cm-mast-meta">
        <span><i class="fa-solid fa-moon text-rose-700 mr-1"></i><?php echo esc_html( mtsn1_hijri_date() ); ?></span>
        <?php if ( ! empty( $top_medsos['npsn'] ) ) : ?><span><i class="fa-solid fa-shield-halved text-rose-700 mr-1"></i><?php echo esc_html( $top_medsos['npsn'] ); ?></span><?php endif; ?>
        <form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="cm-search-box">
          <input type="search" name="s" placeholder="Cari berita / siswa...">
          <button type="submit">CARI</button>
        </form>
        <a href="https://ppdb.mtsn1blitar.sch.id" target="_blank" rel="noopener noreferrer" style="background:#09090b; color:#fff; padding:8px 14px; border-radius:8px; font-size:12px; font-weight:900; text-decoration:none; border-bottom:2px solid #e11d48;">
          <i class="fa-solid fa-graduation-cap text-rose-400 mr-1"></i> SPMB 2026-2027
        </a>
      </div>

      <div style="display:flex; align-items:center; gap:8px;" class="xl:hidden">
        <button onclick="document.getElementById('searchModal').classList.toggle('hidden')" class="w-9 h-9 rounded-lg bg-zinc-100 text-zinc-800 flex items-center justify-center border border-zinc-300" aria-label="Cari"><i class="fa-solid fa-magnifying-glass text-xs"></i></button>
        <button onclick="document.getElementById('mobileMenu').classList.toggle('hidden')" class="w-9 h-9 rounded-lg text-white flex items-center justify-center" style="background:#9f1239;" aria-label="Menu"><i class="fa-solid fa-bars text-sm"></i></button>
      </div>
    </div>
  </div>

  <!-- STICKY OBSIDIAN NAVBAR -->
  <header class="cm-navbar">
    <div class="cm-wrap" style="display:flex; align-items:center; justify-content:space-between; min-height:46px;">
      <nav aria-label="Navigasi Utama">
        <ul class="cm-nav-list">
          <?php if ( function_exists( 'mtsn1_render_primary_nav_markup' ) ) { mtsn1_render_primary_nav_markup(); } ?>
        </ul>
      </nav>
      <div class="flex xl:hidden items-center justify-between w-full py-2 text-xs font-bold text-white">
        <span><i class="fa-solid fa-newspaper text-rose-400 mr-1"></i> Edisi Portal MTsN 1 Blitar</span>
        <a href="https://ppdb.mtsn1blitar.sch.id" target="_blank" rel="noopener noreferrer" style="background:#e11d48; color:#fff; padding:4px 10px; border-radius:6px; text-decoration:none; font-size:11px;">SPMB Online</a>
      </div>
    </div>
    <?php if ( function_exists( 'mtsn1_render_mobile_drawer_and_modal' ) ) { mtsn1_render_mobile_drawer_and_modal(); } ?>
  </header>
