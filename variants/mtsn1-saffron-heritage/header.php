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
  <?php if ( function_exists( 'mtsn1_render_head_meta' ) ) { mtsn1_render_head_meta( '#3b1606' ); } ?>
</head>
<body <?php body_class( 'font-sans antialiased' ); ?>>
<?php wp_body_open(); ?>

  <div class="sf-topstrip">
    <div class="sf-wrap sf-topstrip-inner">
      <div style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
        <span><i class="fa-solid fa-moon"></i> <?php echo esc_html( mtsn1_hijri_date() ); ?></span>
        <span>•</span>
        <span><i class="fa-regular fa-calendar"></i> <?php echo esc_html( mtsn1_indonesian_date() ); ?></span>
      </div>
      <div style="display:flex; align-items:center; gap:12px;">
        <?php if ( ! empty( $top_medsos['npsn'] ) ) : ?><span><i class="fa-solid fa-shield-halved"></i> <?php echo esc_html( $top_medsos['npsn'] ); ?></span><?php endif; ?>
        <?php if ( ! empty( $top_medsos['youtube'] ) ) : ?><a href="<?php echo esc_url( $top_medsos['youtube'] ); ?>" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-youtube"></i></a><?php endif; ?>
        <?php if ( ! empty( $top_medsos['instagram'] ) ) : ?><a href="<?php echo esc_url( $top_medsos['instagram'] ); ?>" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-instagram"></i></a><?php endif; ?>
        <?php if ( ! empty( $top_medsos['facebook'] ) ) : ?><a href="<?php echo esc_url( $top_medsos['facebook'] ); ?>" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-facebook"></i></a><?php endif; ?>
      </div>
    </div>
  </div>

  <!-- CENTERED EMBLEM MASTHEAD -->
  <div class="sf-masthead">
    <div class="sf-wrap sf-masthead-grid">
      <div class="sf-mast-left">
        <strong style="color:#3b1606;"><i class="fa-solid fa-mosque text-amber-700 mr-1"></i> Madrasah Adiwiyata &amp; Riset</strong>
        <span><?php echo esc_html( ! empty( $top_medsos['alamat'] ) ? wp_trim_words( $top_medsos['alamat'], 6, '...' ) : 'Wonodadi, Kabupaten Blitar' ); ?></span>
      </div>

      <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="sf-mast-brand">
        <img src="<?php echo esc_url( home_url( '/wp-content/uploads/2024/01/ikon_mtsn1blitar.png' ) ); ?>" alt="Logo MTsN 1 Blitar" onerror="this.onerror=null; this.src='<?php echo esc_url( get_template_directory_uri() . '/screenshot.png' ); ?>';">
        <div>
          <span style="display:block; font-size:21px; font-weight:900; color:#3b1606; line-height:1.1;">MTsN 1 BLITAR</span>
          <span style="display:block; font-size:10.5px; font-weight:800; color:#b45309; letter-spacing:0.08em; text-transform:uppercase;">Saffron Nusantara Heritage</span>
        </div>
      </a>

      <div class="sf-mast-right">
        <button onclick="document.getElementById('searchModal').classList.toggle('hidden')" style="width:38px; height:38px; border-radius:999px; background:#fef7e6; border:1px solid #f3dfb6; color:#3b1606; cursor:pointer;" aria-label="Pencarian">
          <i class="fa-solid fa-magnifying-glass text-xs"></i>
        </button>
        <a href="https://ppdb.mtsn1blitar.sch.id" target="_blank" rel="noopener noreferrer" class="sf-spmb-btn hidden sm:inline-flex">
          <i class="fa-solid fa-graduation-cap"></i> SPMB 2026-2027
        </a>
        <button onclick="document.getElementById('mobileMenu').classList.toggle('hidden')" class="xl:hidden" style="width:38px; height:38px; border-radius:999px; background:#3b1606; color:#fde68a; border:none; cursor:pointer;" aria-label="Menu">
          <i class="fa-solid fa-bars"></i>
        </button>
      </div>
    </div>
  </div>

  <!-- STICKY CENTERED NAVBAR + MARQUEE TICKER -->
  <header class="sf-navbar">
    <div class="sf-wrap">
      <nav aria-label="Menu Utama">
        <ul class="sf-nav-list">
          <?php if ( function_exists( 'mtsn1_render_primary_nav_markup' ) ) { mtsn1_render_primary_nav_markup(); } ?>
        </ul>
      </nav>
    </div>
    <div style="background:#fef7e6; border-top:1px solid #f3dfb6; padding:5px 0; font-size:11.5px;">
      <div class="sf-wrap" style="display:flex; align-items:center; gap:10px; overflow:hidden;">
        <span style="background:#b45309; color:#fff; padding:2px 9px; border-radius:999px; font-weight:800; font-size:10px; white-space:nowrap;">KABAR TERKINI</span>
        <div style="flex:1; min-width:0; overflow:hidden;">
          <marquee onmouseover="this.stop();" onmouseout="this.start();" scrollamount="5">
            <span style="display:inline-flex; gap:28px; white-space:nowrap;">
              <?php
              if ( ! empty( $ticker_items ) ) {
                  foreach ( $ticker_items as $ti ) {
                      echo '<a href="' . esc_url( $ti['url'] ) . '" style="color:#3b1606; text-decoration:none; font-weight:600;">✦ ' . esc_html( $ti['title'] ) . '</a>';
                  }
              } else {
                  echo '<span>✦ Selamat Datang di Portal MTsN 1 Blitar – Beradab, Literat &amp; Berprestasi.</span>';
              }
              ?>
            </span>
          </marquee>
        </div>
      </div>
    </div>
    <?php if ( function_exists( 'mtsn1_render_mobile_drawer_and_modal' ) ) { mtsn1_render_mobile_drawer_and_modal(); } ?>
  </header>
