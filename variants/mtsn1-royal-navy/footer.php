<?php
$foot_medsos    = function_exists( 'mtsn1_get_medsos' ) ? mtsn1_get_medsos() : array();
$footer_layanan = function_exists( 'mtsn1_get_portal_layanan' ) ? mtsn1_get_portal_layanan() : array();
$foot_alamat    = ! empty( $foot_medsos['alamat'] ) ? $foot_medsos['alamat'] : 'Jl. Raya Kunir No. 01, Wonodadi, Blitar, Jatim';
?>
  <footer class="rn-footer">
    <div class="rn-wrap">
      <div class="rn-footer-grid">
        <div>
          <div style="display:flex; align-items:center; gap:12px; margin-bottom:14px;">
            <img src="<?php echo esc_url( home_url( '/wp-content/uploads/2024/01/ikon_mtsn1blitar.png' ) ); ?>" alt="Logo MTsN 1 Blitar" width="44" height="44" style="object-fit:contain;">
            <div>
              <strong style="color:#fff; font-size:17px; display:block;">MTsN 1 BLITAR</strong>
              <span style="color:#fcd34d; font-size:11px; font-weight:700;">Royal Navy Academic Edition</span>
            </div>
          </div>
          <p style="font-size:12.5px; line-height:1.65; color:#94a3b8;">
            Madrasah Tsanawiyah Negeri 1 Blitar — Menyelenggarakan pendidikan berkarakter Islami, unggul dalam riset &amp; sains teknologi, serta berdaya saing global.
          </p>
          <p style="font-size:12px; margin-top:10px;"><i class="fa-solid fa-location-dot text-amber-400 mr-1"></i> <?php echo esc_html( $foot_alamat ); ?></p>
        </div>

        <div>
          <h5>Navigasi Madrasah</h5>
          <ul style="list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:8px;">
            <li><a href="<?php echo esc_url( home_url( '/profil' ) ); ?>">Profil &amp; Sejarah</a></li>
            <li><a href="<?php echo esc_url( home_url( '/gtk' ) ); ?>">Dewan Guru (GTK)</a></li>
            <li><a href="<?php echo esc_url( home_url( '/prestasi' ) ); ?>">Hall of Fame Prestasi</a></li>
            <li><a href="<?php echo esc_url( home_url( '/berita' ) ); ?>">Kabar Berita</a></li>
            <li><a href="<?php echo esc_url( home_url( '/agenda' ) ); ?>">Agenda Akademik</a></li>
          </ul>
        </div>

        <div>
          <h5>Portal Layanan</h5>
          <ul style="list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:8px;">
            <?php foreach ( array_slice( $footer_layanan, 0, 6 ) as $fl ) : if ( empty( $fl['active'] ) ) continue; ?>
              <li><a href="<?php echo esc_url( $fl['url'] ?: '#' ); ?>"<?php echo ( ( $fl['target'] ?? '' ) === '_blank' ) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html( $fl['title'] ); ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div>
          <h5>Layanan SPMB &amp; Jam Kerja</h5>
          <div style="background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.12); border-radius:16px; padding:14px; font-size:12px;">
            <p style="margin:0 0 6px; color:#fff; font-weight:800;"><i class="fa-regular fa-clock text-amber-400 mr-1"></i> Senin – Kamis : 07.00 – 14.30 WIB</p>
            <p style="margin:0 0 12px; color:#cbd5e1;">Jum'at : 07.00 – 11.00 WIB</p>
            <a href="https://ppdb.mtsn1blitar.sch.id" target="_blank" rel="noopener noreferrer" style="display:inline-flex; align-items:center; gap:6px; background:#f59e0b; color:#091736; padding:8px 14px; border-radius:10px; font-weight:900; font-size:12px;">
              <i class="fa-solid fa-graduation-cap"></i> Daftar SPMB Online
            </a>
          </div>
        </div>
      </div>

      <div style="padding-top:20px; border-top:1px solid rgba(255,255,255,0.1); display:flex; flex-wrap:wrap; justify-content:space-between; gap:10px; font-size:12px; color:#94a3b8;">
        <span>&copy; <?php echo esc_html( date( 'Y' ) ); ?> MTsN 1 Blitar. Seluruh hak cipta dilindungi.</span>
        <span style="color:#fcd34d; font-weight:700;">Royal Navy Academic • Mandiri Berprestasi</span>
      </div>
    </div>
  </footer>

  <?php if ( function_exists( 'mtsn1_render_footer_runtime_scripts' ) ) { mtsn1_render_footer_runtime_scripts( $foot_medsos ); } ?>
  <?php wp_footer(); ?>
</body>
</html>
