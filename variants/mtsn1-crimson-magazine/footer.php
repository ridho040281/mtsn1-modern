<?php
$foot_medsos    = function_exists( 'mtsn1_get_medsos' ) ? mtsn1_get_medsos() : array();
$footer_layanan = function_exists( 'mtsn1_get_portal_layanan' ) ? mtsn1_get_portal_layanan() : array();
$foot_alamat    = ! empty( $foot_medsos['alamat'] ) ? $foot_medsos['alamat'] : 'Jl. Raya Kunir No. 01, Wonodadi, Blitar, Jatim';
?>
  <footer class="cm-footer">
    <div class="cm-wrap">
      <div class="cm-footer-grid">
        <div>
          <strong style="color:#fff; font-size:18px; display:block;">MTsN 1 BLITAR</strong>
          <span style="font-size:10.5px; font-weight:900; color:#fda4af; text-transform:uppercase;">Redaksi Crimson Magazine</span>
          <p style="font-size:12.5px; color:#a1a1aa; margin:10px 0; line-height:1.6;">Portal berita resmi, dokumentasi prestasi siswa, dan pusat publikasi akademik MTsN 1 Blitar.</p>
          <p style="font-size:12px; color:#d4d4d8;"><i class="fa-solid fa-location-dot text-rose-500 mr-1"></i><?php echo esc_html( $foot_alamat ); ?></p>
        </div>
        <div>
          <h5>Rubrik &amp; Profil</h5>
          <ul style="list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:7px;">
            <li><a href="<?php echo esc_url( home_url( '/berita' ) ); ?>">Kabar Berita</a></li>
            <li><a href="<?php echo esc_url( home_url( '/prestasi' ) ); ?>">Hall of Fame Prestasi</a></li>
            <li><a href="<?php echo esc_url( home_url( '/agenda' ) ); ?>">Kalender Agenda</a></li>
            <li><a href="<?php echo esc_url( home_url( '/gtk' ) ); ?>">Direktori GTK</a></li>
          </ul>
        </div>
        <div>
          <h5>Aplikasi Digital</h5>
          <ul style="list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:7px;">
            <?php foreach ( array_slice( $footer_layanan, 0, 5 ) as $fl ) : if ( empty( $fl['active'] ) ) continue; ?>
              <li><a href="<?php echo esc_url( $fl['url'] ?: '#' ); ?>"<?php echo ( ( $fl['target'] ?? '' ) === '_blank' ) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html( $fl['title'] ); ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div>
          <h5>Pendaftaran &amp; Kontak</h5>
          <p style="font-size:12px; color:#a1a1aa; margin:0 0 12px;">Pelayanan Kantor: Senin–Kamis 07.00–14.30 WIB, Jum'at 07.00–11.00 WIB.</p>
          <a href="https://ppdb.mtsn1blitar.sch.id" target="_blank" rel="noopener noreferrer" class="cm-btn-red"><i class="fa-solid fa-graduation-cap"></i> SPMB 2026-2027</a>
        </div>
      </div>
      <div style="padding-top:18px; border-top:1px solid #27272a; display:flex; flex-wrap:wrap; justify-content:space-between; font-size:12px; color:#71717a;">
        <span>&copy; <?php echo esc_html( date( 'Y' ) ); ?> MTsN 1 Blitar.</span>
        <span style="color:#fda4af; font-weight:700;">Redaksi Crimson Magazine</span>
      </div>
    </div>
  </footer>
  <?php if ( function_exists( 'mtsn1_render_footer_runtime_scripts' ) ) { mtsn1_render_footer_runtime_scripts( $foot_medsos ); } ?>
  <?php wp_footer(); ?>
</body>
</html>
