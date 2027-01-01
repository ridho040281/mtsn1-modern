<?php
$foot_medsos    = function_exists( 'mtsn1_get_medsos' ) ? mtsn1_get_medsos() : array();
$footer_layanan = function_exists( 'mtsn1_get_portal_layanan' ) ? mtsn1_get_portal_layanan() : array();
$foot_alamat    = ! empty( $foot_medsos['alamat'] ) ? $foot_medsos['alamat'] : 'Jl. Raya Kunir No. 01, Wonodadi, Blitar, Jatim';
?>
  <footer class="cs-footer">
    <div class="cs-wrap">
      <div class="cs-footer-grid">
        <div>
          <div style="display:flex; align-items:center; gap:10px; margin-bottom:14px;">
            <img src="<?php echo esc_url( home_url( '/wp-content/uploads/2024/01/ikon_mtsn1blitar.png' ) ); ?>" alt="Logo MTsN 1 Blitar" width="42" height="42" style="object-fit:contain;">
            <div>
              <strong style="color:#fff; font-size:18px; display:block;">MTsN 1 Blitar</strong>
              <span style="font-size:11px; color:#bfdbfe;">Excellence with Character</span>
            </div>
          </div>
          <p style="font-size:13.5px; line-height:1.65; margin:0 0 18px;">Madrasah Tsanawiyah Negeri 1 Blitar — Mewujudkan generasi berakhlak Qur'ani, cakap sains &amp; teknologi, serta berprestasi global.</p>
          <div style="display:flex; gap:10px;">
            <?php if ( ! empty( $foot_medsos['facebook'] ) ) : ?><a href="<?php echo esc_url( $foot_medsos['facebook'] ); ?>" target="_blank" rel="noopener noreferrer" class="cs-social-dot" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a><?php endif; ?>
            <?php if ( ! empty( $foot_medsos['instagram'] ) ) : ?><a href="<?php echo esc_url( $foot_medsos['instagram'] ); ?>" target="_blank" rel="noopener noreferrer" class="cs-social-dot" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a><?php endif; ?>
            <?php if ( ! empty( $foot_medsos['youtube'] ) ) : ?><a href="<?php echo esc_url( $foot_medsos['youtube'] ); ?>" target="_blank" rel="noopener noreferrer" class="cs-social-dot" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a><?php endif; ?>
            <?php if ( ! empty( $foot_medsos['tiktok'] ) ) : ?><a href="<?php echo esc_url( $foot_medsos['tiktok'] ); ?>" target="_blank" rel="noopener noreferrer" class="cs-social-dot" aria-label="TikTok"><i class="fa-brands fa-tiktok"></i></a><?php endif; ?>
          </div>
        </div>

        <div>
          <h5>Tautan Cepat</h5>
          <ul style="list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:9px;">
            <li><a href="<?php echo esc_url( home_url( '/profil' ) ); ?>">Profil Madrasah</a></li>
            <li><a href="<?php echo esc_url( home_url( '/gtk' ) ); ?>">Guru &amp; Staf</a></li>
            <li><a href="<?php echo esc_url( get_post_type_archive_link( 'galeri' ) ?: home_url( '/galeri' ) ); ?>">Galeri Kegiatan</a></li>
            <li><a href="<?php echo esc_url( home_url( '/berita' ) ); ?>">Berita Madrasah</a></li>
          </ul>
        </div>

        <div>
          <h5>Pendaftaran</h5>
          <ul style="list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:9px;">
            <li><a href="https://ppdb.mtsn1blitar.sch.id" target="_blank" rel="noopener noreferrer">SPMB Online</a></li>
            <li><a href="<?php echo esc_url( home_url( '/prestasi' ) ); ?>">Prestasi Siswa</a></li>
            <?php foreach ( array_slice( $footer_layanan, 0, 2 ) as $fl ) : if ( empty( $fl['active'] ) ) continue; ?>
              <li><a href="<?php echo esc_url( $fl['url'] ?: '#' ); ?>"<?php echo ( ( $fl['target'] ?? '' ) === '_blank' ) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html( $fl['title'] ); ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div>
          <h5>Hubungi Kami</h5>
          <div style="display:flex; flex-direction:column; gap:10px; font-size:13px;">
            <div><i class="fa-solid fa-location-dot" style="color:#fbbf24; margin-right:8px;"></i><?php echo esc_html( $foot_alamat ); ?></div>
            <?php if ( ! empty( $foot_medsos['telepon'] ) ) : ?><div><i class="fa-solid fa-phone" style="color:#fbbf24; margin-right:8px;"></i><?php echo esc_html( $foot_medsos['telepon'] ); ?></div><?php endif; ?>
            <?php if ( ! empty( $foot_medsos['email'] ) ) : ?><div><i class="fa-solid fa-envelope" style="color:#fbbf24; margin-right:8px;"></i><?php echo esc_html( $foot_medsos['email'] ); ?></div><?php endif; ?>
          </div>
        </div>
      </div>

      <div style="padding-top:26px; border-top:1px solid #1e3a8a; display:flex; flex-wrap:wrap; justify-content:space-between; gap:12px; font-size:13px; color:rgba(255,255,255,0.6);">
        <span>&copy; <?php echo esc_html( date( 'Y' ) ); ?> MTsN 1 Blitar. Hak Cipta Dilindungi.</span>
        <span>CMS Sekolah Style Edition</span>
      </div>
    </div>
  </footer>

  <?php if ( function_exists( 'mtsn1_render_footer_runtime_scripts' ) ) { mtsn1_render_footer_runtime_scripts( $foot_medsos ); } ?>
  <?php wp_footer(); ?>
</body>
</html>
