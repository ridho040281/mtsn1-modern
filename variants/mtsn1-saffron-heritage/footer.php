<?php
$foot_medsos    = function_exists( 'mtsn1_get_medsos' ) ? mtsn1_get_medsos() : array();
$footer_layanan = function_exists( 'mtsn1_get_portal_layanan' ) ? mtsn1_get_portal_layanan() : array();
$foot_alamat    = ! empty( $foot_medsos['alamat'] ) ? $foot_medsos['alamat'] : 'Jl. Raya Kunir No. 01, Wonodadi, Blitar, Jatim';
?>
  <footer class="sf-footer">
    <div class="sf-wrap">
      <div class="sf-footer-grid">
        <div>
          <strong style="color:#fde68a; font-size:18px; display:block; margin-bottom:6px;">MTsN 1 BLITAR</strong>
          <p style="font-size:12.5px; line-height:1.65; color:#d6bfae;">Madrasah Beradab &amp; Berwawasan Nusantara — Memadukan nilai Al-Qur'an, literasi, dan sains teknologi.</p>
          <p style="font-size:12px; color:#fde68a; margin-top:10px;"><i class="fa-solid fa-location-dot mr-1"></i> <?php echo esc_html( $foot_alamat ); ?></p>
        </div>
        <div>
          <h5>Profil &amp; Berita</h5>
          <ul style="list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:7px;">
            <li><a href="<?php echo esc_url( home_url( '/profil' ) ); ?>">Profil Lembaga</a></li>
            <li><a href="<?php echo esc_url( home_url( '/prestasi' ) ); ?>">Galeri Prestasi</a></li>
            <li><a href="<?php echo esc_url( home_url( '/berita' ) ); ?>">Berita Madrasah</a></li>
            <li><a href="<?php echo esc_url( home_url( '/gtk' ) ); ?>">Direktori GTK</a></li>
          </ul>
        </div>
        <div>
          <h5>Layanan Siswa</h5>
          <ul style="list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:7px;">
            <?php foreach ( array_slice( $footer_layanan, 0, 5 ) as $fl ) : if ( empty( $fl['active'] ) ) continue; ?>
              <li><a href="<?php echo esc_url( $fl['url'] ?: '#' ); ?>"<?php echo ( ( $fl['target'] ?? '' ) === '_blank' ) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html( $fl['title'] ); ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div>
          <h5>Kanal Sosial</h5>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <?php if ( ! empty( $foot_medsos['youtube'] ) ) : ?><a href="<?php echo esc_url( $foot_medsos['youtube'] ); ?>" target="_blank" rel="noopener noreferrer" style="padding:8px 12px; border-radius:10px; background:rgba(255,255,255,0.08);">YouTube</a><?php endif; ?>
            <?php if ( ! empty( $foot_medsos['instagram'] ) ) : ?><a href="<?php echo esc_url( $foot_medsos['instagram'] ); ?>" target="_blank" rel="noopener noreferrer" style="padding:8px 12px; border-radius:10px; background:rgba(255,255,255,0.08);">Instagram</a><?php endif; ?>
            <?php if ( ! empty( $foot_medsos['facebook'] ) ) : ?><a href="<?php echo esc_url( $foot_medsos['facebook'] ); ?>" target="_blank" rel="noopener noreferrer" style="padding:8px 12px; border-radius:10px; background:rgba(255,255,255,0.08);">Facebook</a><?php endif; ?>
          </div>
        </div>
      </div>
      <div style="padding-top:18px; border-top:1px solid rgba(253,230,138,0.16); display:flex; flex-wrap:wrap; justify-content:space-between; font-size:12px; color:#b89c86;">
        <span>&copy; <?php echo esc_html( date( 'Y' ) ); ?> MTsN 1 Blitar.</span>
        <span style="color:#fbbf24; font-weight:700;">Saffron Nusantara Edition</span>
      </div>
    </div>
  </footer>
  <?php if ( function_exists( 'mtsn1_render_footer_runtime_scripts' ) ) { mtsn1_render_footer_runtime_scripts( $foot_medsos ); } ?>
  <?php wp_footer(); ?>
</body>
</html>
