<?php
$start_scrolled = ! is_front_page();
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> prefix="og: https://ogp.me/ns#">
<head>
  <?php if ( function_exists( 'mtsn1_render_head_meta' ) ) { mtsn1_render_head_meta( '#172554' ); } ?>
</head>
<body <?php body_class( 'font-sans antialiased' ); ?>>
<?php wp_body_open(); ?>

  <header id="csNavbar" class="cs-nav <?php echo $start_scrolled ? 'is-scrolled' : ''; ?>">
    <div class="cs-wrap cs-nav-inner">
      <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="cs-brand">
        <img src="<?php echo esc_url( home_url( '/wp-content/uploads/2024/01/ikon_mtsn1blitar.png' ) ); ?>" alt="Logo MTsN 1 Blitar" onerror="this.onerror=null; this.src='<?php echo esc_url( get_template_directory_uri() . '/screenshot.png' ); ?>';">
        <div style="min-width:0;">
          <span class="cs-brand-title">MTsN 1 Blitar</span>
          <span class="cs-brand-sub">Excellence with Character</span>
        </div>
      </a>

      <nav aria-label="Menu Utama">
        <ul class="cs-nav-list">
          <?php if ( function_exists( 'mtsn1_render_primary_nav_markup' ) ) { mtsn1_render_primary_nav_markup(); } ?>
        </ul>
      </nav>

      <div style="display:flex; align-items:center; gap:8px;" class="xl:hidden">
        <button onclick="document.getElementById('searchModal').classList.toggle('hidden')" class="cs-mobile-search-btn" aria-label="Cari">
          <i class="fa-solid fa-magnifying-glass text-xs"></i>
        </button>
        <button onclick="document.getElementById('mobileMenu').classList.toggle('hidden')" style="width:38px; height:38px; border-radius:10px; background:#fbbf24; color:#172554; border:none; cursor:pointer;" aria-label="Menu">
          <i class="fa-solid fa-bars"></i>
        </button>
      </div>
    </div>
    <?php if ( function_exists( 'mtsn1_render_mobile_drawer_and_modal' ) ) { mtsn1_render_mobile_drawer_and_modal(); } ?>
  </header>

  <?php if ( $start_scrolled ) : ?>
    <div class="cs-fixed-spacer"></div>
  <?php else : ?>
    <script>
      (function() {
        var nav = document.getElementById('csNavbar');
        function syncScrollNav() {
          if (!nav) return;
          nav.classList.toggle('is-scrolled', window.scrollY > 36);
        }
        window.addEventListener('scroll', syncScrollNav, { passive: true });
        syncScrollNav();
      })();
    </script>
  <?php endif; ?>
