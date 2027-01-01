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
  <?php if ( function_exists( 'mtsn1_render_head_meta' ) ) { mtsn1_render_head_meta( '#082f49' ); } ?>
</head>
<body <?php body_class( 'font-sans antialiased' ); ?>>
<?php wp_body_open(); ?>

  <div class="ac-topstrip">
    <div class="ac-wrap ac-topstrip-inner">
      <div style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
        <span><i class="fa-solid fa-moon text-cyan-400"></i> <?php echo esc_html( mtsn1_hijri_date() ); ?></span>
        <span>•</span>
        <span><i class="fa-regular fa-calendar text-violet-400"></i> <?php echo esc_html( mtsn1_indonesian_date() ); ?></span>
        <?php if ( ! empty( $top_medsos['npsn'] ) ) : ?><span>• <strong style="color:#67e8f9;"><?php echo esc_html( $top_medsos['npsn'] ); ?></strong></span><?php endif; ?>
      </div>
      <div style="flex:1; max-width:520px; overflow:hidden; margin:0 10px;" class="hidden lg:block">
        <marquee onmouseover="this.stop();" onmouseout="this.start();" scrollamount="5">
          <span style="display:inline-flex; gap:24px; white-space:nowrap;">
            <?php
            if ( ! empty( $ticker_items ) ) {
                foreach ( $ticker_items as $ti ) {
                    echo '<a href="' . esc_url( $ti['url'] ) . '">⚡ ' . esc_html( $ti['title'] ) . '</a>';
                }
            } else {
                echo '<span>⚡ MTsN 1 Blitar • Smart Islamic Digital Madrasah</span>';
            }
            ?>
          </span>
        </marquee>
      </div>
      <div style="display:flex; gap:10px;">
        <?php if ( ! empty( $top_medsos['youtube'] ) ) : ?><a href="<?php echo esc_url( $top_medsos['youtube'] ); ?>" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-youtube"></i></a><?php endif; ?>
        <?php if ( ! empty( $top_medsos['instagram'] ) ) : ?><a href="<?php echo esc_url( $top_medsos['instagram'] ); ?>" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-instagram"></i></a><?php endif; ?>
        <?php if ( ! empty( $top_medsos['facebook'] ) ) : ?><a href="<?php echo esc_url( $top_medsos['facebook'] ); ?>" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-facebook"></i></a><?php endif; ?>
      </div>
    </div>
  </div>

  <!-- FLOATING GLASS PILL STICKY HEADER -->
  <header class="ac-header-wrap">
    <div class="ac-wrap ac-header-inner">
      <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="ac-brand">
        <img src="<?php echo esc_url( home_url( '/wp-content/uploads/2024/01/ikon_mtsn1blitar.png' ) ); ?>" alt="Logo MTsN 1 Blitar" onerror="this.onerror=null; this.src='<?php echo esc_url( get_template_directory_uri() . '/screenshot.png' ); ?>';">
        <div style="min-width:0;">
          <span style="display:block; font-size:18px; font-weight:900; color:#ffffff; line-height:1.1;">MTsN 1 BLITAR</span>
          <span style="display:block; font-size:10px; font-weight:700; color:#67e8f9; letter-spacing:0.06em; text-transform:uppercase;">Aurora Cyber STEM</span>
        </div>
      </a>

      <nav class="ac-nav-pill-box" aria-label="Menu Utama">
        <ul class="ac-nav-list">
          <?php if ( function_exists( 'mtsn1_render_primary_nav_markup' ) ) { mtsn1_render_primary_nav_markup(); } ?>
        </ul>
      </nav>

      <div style="display:flex; align-items:center; gap:8px;">
        <button onclick="document.getElementById('searchModal').classList.toggle('hidden')" style="width:36px; height:36px; border-radius:999px; background:rgba(255,255,255,0.1); border:1px solid rgba(103,232,249,0.3); color:#ecfeff; cursor:pointer;" aria-label="Cari">
          <i class="fa-solid fa-magnifying-glass text-xs"></i>
        </button>
        <button onclick="document.getElementById('mobileMenu').classList.toggle('hidden')" class="xl:hidden" style="width:36px; height:36px; border-radius:999px; background:#06b6d4; color:#020617; border:none; cursor:pointer;" aria-label="Menu">
          <i class="fa-solid fa-bars"></i>
        </button>
      </div>
    </div>
    <?php if ( function_exists( 'mtsn1_render_mobile_drawer_and_modal' ) ) { mtsn1_render_mobile_drawer_and_modal(); } ?>
  </header>
