<?php
$foot_medsos    = function_exists( 'mtsn1_get_medsos' ) ? mtsn1_get_medsos() : array();
$footer_layanan = function_exists( 'mtsn1_get_portal_layanan' ) ? mtsn1_get_portal_layanan() : array();
$foot_alamat    = ! empty( $foot_medsos['alamat'] ) ? $foot_medsos['alamat'] : 'Jl. Raya Kunir No. 01, Wonodadi, Blitar, Jatim';
?>
  <div class="ac-prefooter">
    <div class="ac-wrap" style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:14px;">
      <div>
        <strong style="font-size:19px; display:block;">Penerimaan Peserta Didik Baru (SPMB) MTsN 1 Blitar</strong>
        <span style="font-size:12.5px; opacity:.9;">Bergabunglah menjadi generasi Qur'ani, literat, dan unggul sains teknologi.</span>
      </div>
      <a href="https://ppdb.mtsn1blitar.sch.id" target="_blank" rel="noopener noreferrer" style="background:#ffffff; color:#082f49; padding:10px 18px; border-radius:999px; font-weight:900; font-size:12.5px; text-decoration:none; box-shadow:0 8px 20px rgba(0,0,0,0.2);">
        <i class="fa-solid fa-graduation-cap mr-1"></i> Daftar SPMB Sekarang &rarr;
      </a>
    </div>
  </div>

  <footer class="ac-footer">
    <div class="ac-wrap">
      <div class="ac-footer-grid">
        <div>
          <strong style="color:#fff; font-size:18px; display:block;">MTsN 1 BLITAR</strong>
          <span style="color:#67e8f9; font-size:11px; font-weight:800;">Aurora Cyber STEM Edition</span>
          <p style="font-size:12.5px; margin:10px 0; line-height:1.6;">Portal digital terpadu Madrasah Tsanawiyah Negeri 1 Blitar.</p>
          <p style="font-size:12px;"><i class="fa-solid fa-location-dot text-cyan-400 mr-1"></i><?php echo esc_html( $foot_alamat ); ?></p>
        </div>
        <div>
          <h5>Navigasi</h5>
          <ul style="list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:7px;">
            <li><a href="<?php echo esc_url( home_url( '/profil' ) ); ?>">Profil Lembaga</a></li>
            <li><a href="<?php echo esc_url( home_url( '/prestasi' ) ); ?>">Hall of Fame Prestasi</a></li>
            <li><a href="<?php echo esc_url( home_url( '/berita' ) ); ?>">Berita Terkini</a></li>
            <li><a href="<?php echo esc_url( home_url( '/gtk' ) ); ?>">Direktori GTK</a></li>
          </ul>
        </div>
        <div>
          <h5>Layanan Digital</h5>
          <ul style="list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:7px;">
            <?php foreach ( array_slice( $footer_layanan, 0, 5 ) as $fl ) : if ( empty( $fl['active'] ) ) continue; ?>
              <li><a href="<?php echo esc_url( $fl['url'] ?: '#' ); ?>"<?php echo ( ( $fl['target'] ?? '' ) === '_blank' ) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html( $fl['title'] ); ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div>
          <h5>Kanal Resmi</h5>
          <p style="font-size:12px; margin:0 0 10px;">Senin–Kamis 07.00–14.30 WIB • Jum'at 07.00–11.00 WIB</p>
          <div style="display:flex; gap:8px;">
            <?php if ( ! empty( $foot_medsos['youtube'] ) ) : ?><a href="<?php echo esc_url( $foot_medsos['youtube'] ); ?>" target="_blank" rel="noopener noreferrer" style="padding:7px 11px; border-radius:8px; background:rgba(255,255,255,0.08);">YT</a><?php endif; ?>
            <?php if ( ! empty( $foot_medsos['instagram'] ) ) : ?><a href="<?php echo esc_url( $foot_medsos['instagram'] ); ?>" target="_blank" rel="noopener noreferrer" style="padding:7px 11px; border-radius:8px; background:rgba(255,255,255,0.08);">IG</a><?php endif; ?>
            <?php if ( ! empty( $foot_medsos['facebook'] ) ) : ?><a href="<?php echo esc_url( $foot_medsos['facebook'] ); ?>" target="_blank" rel="noopener noreferrer" style="padding:7px 11px; border-radius:8px; background:rgba(255,255,255,0.08);">FB</a><?php endif; ?>
          </div>
        </div>
      </div>
      <div style="padding-top:18px; border-top:1px solid rgba(148,163,184,0.16); display:flex; flex-wrap:wrap; justify-content:space-between; font-size:12px; color:#64748b;">
        <span>&copy; <?php echo esc_html( date( 'Y' ) ); ?> MTsN 1 Blitar.</span>
        <span style="color:#67e8f9; font-weight:700;">Aurora Cyber STEM</span>
      </div>
    </div>
  </footer>
  <?php if ( function_exists( 'mtsn1_render_footer_runtime_scripts' ) ) { mtsn1_render_footer_runtime_scripts( $foot_medsos ); } ?>
  <?php wp_footer(); ?>
</body>
</html>
