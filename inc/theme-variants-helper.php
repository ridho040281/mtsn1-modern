<?php
/**
 * Helper bersama untuk tema induk dan seluruh tema turunan (Child Themes) MTsN 1 Blitar.
 * Menghindari duplikasi query WP_Query, skrip PWA, modal pencarian, dan navigasi bawah mobile.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'mtsn1_get_homepage_bundle' ) ) {
    /**
     * Kumpulkan seluruh dataset beranda sekali per request agar seluruh variasi tata letak tema
     * memakai data asli madrasah tanpa duplikasi logika WP_Query.
     */
    function mtsn1_get_homepage_bundle() {
        static $cached = null;
        if ( null !== $cached ) {
            return $cached;
        }

        // 1. Slides
        $slides_data  = array();
        $slider_query = new WP_Query( array(
            'post_type'              => 'slider',
            'posts_per_page'         => 5,
            'post_status'            => 'publish',
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
        ) );
        if ( $slider_query->have_posts() ) {
            while ( $slider_query->have_posts() ) {
                $slider_query->the_post();
                $thumb = mtsn1_get_post_thumbnail_url( get_the_ID(), 'full' );
                if ( ! $thumb || strpos( $thumb, 'santri.jpg' ) !== false ) {
                    $thumb = home_url( '/wp-content/uploads/2026/07/Slide-Website.webp' );
                }
                $slides_data[] = array(
                    'title' => get_the_title(),
                    'desc'  => wp_trim_words( get_the_excerpt() ? get_the_excerpt() : get_the_content(), 18, '...' ),
                    'img'   => $thumb,
                    'link'  => get_permalink(),
                );
            }
            wp_reset_postdata();
        }
        if ( empty( $slides_data ) ) {
            $slides_data = array(
                array(
                    'title' => 'Ekstrakurikuler Robotik & Sains Terpadu MTsN 1 Blitar',
                    'desc'  => 'Mempersiapkan generasi muslim berdaya saing global melalui penguasaan teknologi terbarukan, AI, dan sains terapan.',
                    'img'   => home_url( '/wp-content/uploads/2026/07/Slide-Website.webp' ),
                    'link'  => '#',
                ),
                array(
                    'title' => "Program Unggulan Tahfidzul Qur'an & Pendalaman Kitab Kuning",
                    'desc'  => "Mencetak penghafal Al-Qur'an mutqin yang beradab luhur dan berwawasan moderasi beragama.",
                    'img'   => home_url( '/wp-content/uploads/2026/07/Slide-Website-1.webp' ),
                    'link'  => '#',
                ),
                array(
                    'title' => 'Milad MTsN 1 Blitar: Penggalang Mandiri Berprestasi',
                    'desc'  => 'Ajang kreasi, kompetisi keterampilan, dan unjuk bakat siswa madrasah berprestasi.',
                    'img'   => home_url( '/wp-content/uploads/2026/07/Slide-Website-2.webp' ),
                    'link'  => '#',
                ),
            );
        }

        // 2. Editorial Kepala Madrasah
        $editorial = array(
            'title'    => 'Sekapur Sirih Pimpinan',
            'link'     => home_url( '/sambutan-kepala-madrasah' ),
            'img'      => '',
            'content'  => '',
            'headline' => 'Mendidik Generasi Beradab, Unggul dalam Prestasi, dan Cakap Digital',
            'kepala'   => get_theme_mod( 'kepala_sekolah', 'Drs. SIHABBUDIN' ),
        );
        $editorial_q = new WP_Query( array(
            'post_type'              => 'editorial',
            'posts_per_page'         => 1,
            'post_status'            => 'publish',
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
        ) );
        if ( $editorial_q->have_posts() ) {
            while ( $editorial_q->have_posts() ) {
                $editorial_q->the_post();
                $editorial['title']   = get_the_title();
                $editorial['link']    = get_permalink();
                $editorial['content'] = get_the_content();
                $custom_headline      = get_post_meta( get_the_ID(), '_editorial_headline', true );
                if ( ! empty( $custom_headline ) ) {
                    $editorial['headline'] = $custom_headline;
                } elseif ( has_excerpt() ) {
                    $editorial['headline'] = get_the_excerpt();
                }
                $custom_foto_depan = get_post_meta( get_the_ID(), '_foto_kepala_depan', true );
                if ( ! empty( $custom_foto_depan ) ) {
                    $editorial['img'] = $custom_foto_depan;
                } elseif ( has_post_thumbnail() ) {
                    $editorial['img'] = get_the_post_thumbnail_url( get_the_ID(), 'full' );
                }
            }
            wp_reset_postdata();
        }
        if ( empty( $editorial['img'] ) ) {
            $editorial['img'] = get_theme_mod( 'foto_kepala' ) ? get_theme_mod( 'foto_kepala' ) : ( get_template_directory_uri() . '/assets/img/kepala-madrasah.webp' );
        }
        if ( strpos( $editorial['img'], 'DSC05956' ) !== false || strpos( $editorial['img'], 'sihab-web-copy' ) !== false ) {
            $editorial['img'] = get_template_directory_uri() . '/assets/img/kepala-madrasah.webp';
        }

        // 3. Berita Terbaru (4 items agar mendukung layout hero + 3 grid atau 4 kolom)
        $news   = array();
        $news_q = new WP_Query( array(
            'post_type'      => 'post',
            'posts_per_page' => 4,
            'post_status'    => 'publish',
            'no_found_rows'  => true,
        ) );
        if ( $news_q->have_posts() ) {
            while ( $news_q->have_posts() ) {
                $news_q->the_post();
                $cats   = get_the_category();
                $news[] = array(
                    'id'       => get_the_ID(),
                    'title'    => get_the_title(),
                    'link'     => get_permalink(),
                    'thumb'    => mtsn1_get_post_thumbnail_url( get_the_ID(), 'medium_large' ),
                    'cat'      => ! empty( $cats ) ? $cats[0]->name : 'Warta',
                    'date'     => get_the_date( 'd M Y' ),
                    'read'     => mtsn1_reading_time(),
                    'excerpt'  => wp_trim_words( get_the_excerpt(), 22, '...' ),
                    'author'   => get_the_author(),
                );
            }
            wp_reset_postdata();
        }

        // 4. Prestasi Siswa Terbaru (4 items untuk showcase kartu flyer 4:5 + multi-badge)
        $prestasi   = array();
        $prestasi_q = new WP_Query( array(
            'post_type'      => 'prestasi',
            'posts_per_page' => 4,
            'post_status'    => 'publish',
            'no_found_rows'  => true,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );
        if ( $prestasi_q->have_posts() ) {
            while ( $prestasi_q->have_posts() ) {
                $prestasi_q->the_post();
                $pid        = get_the_ID();
                $flyer_file = get_post_meta( $pid, '_flyer_ig_filename', true );
                $thumb      = '';
                if ( $flyer_file && file_exists( get_template_directory() . '/assets/images/prestasi_ig/' . $flyer_file ) ) {
                    $thumb = get_template_directory_uri() . '/assets/images/prestasi_ig/' . $flyer_file;
                }
                if ( empty( $thumb ) ) {
                    $thumb = mtsn1_get_post_thumbnail_url( $pid, 'medium_large' );
                }
                $peraih = get_post_meta( $pid, '_peraih', true );
                if ( empty( $peraih ) ) {
                    $peraih = get_post_meta( $pid, '_nama_siswa', true );
                }
                $tingkat    = function_exists( 'mtsn1_get_tingkat_prestasi' ) ? mtsn1_get_tingkat_prestasi( $pid ) : get_post_meta( $pid, '_tingkat', true );
                $prestasi[] = array(
                    'id'          => $pid,
                    'title'       => get_the_title(),
                    'link'        => get_permalink(),
                    'thumb'       => $thumb,
                    'peraih'      => $peraih,
                    'tingkat'     => $tingkat ?: 'Kabupaten/Kota',
                    'date'        => get_the_date( 'd M Y' ),
                    'badge_rank'  => function_exists( 'mtsn1_render_peringkat_badge' ) ? mtsn1_render_peringkat_badge( $pid ) : '',
                    'badge_level' => function_exists( 'mtsn1_render_tingkat_badge' ) ? mtsn1_render_tingkat_badge( $tingkat ?: 'Kabupaten/Kota' ) : '',
                );
            }
            wp_reset_postdata();
        }

        // 5. Pengumuman (4 items)
        $pengumuman   = array();
        $pengumuman_q = new WP_Query( array(
            'post_type'              => 'pengumuman',
            'posts_per_page'         => 4,
            'post_status'            => 'publish',
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ) );
        if ( $pengumuman_q->have_posts() ) {
            while ( $pengumuman_q->have_posts() ) {
                $pengumuman_q->the_post();
                $pengumuman[] = array(
                    'id'    => get_the_ID(),
                    'title' => get_the_title(),
                    'link'  => get_permalink(),
                    'date'  => get_the_date( 'd M Y' ),
                );
            }
            wp_reset_postdata();
        }

        // 6. Agenda Kegiatan (4 items, prioritas agenda mendatang)
        $today    = date( 'Y-m-d' );
        $agenda_q = new WP_Query( array(
            'post_type'              => 'agenda',
            'posts_per_page'         => 4,
            'post_status'            => 'publish',
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
            'meta_key'               => '_tevent',
            'orderby'                => 'meta_value',
            'order'                  => 'ASC',
            'meta_query'             => array(
                array(
                    'key'     => '_tevent',
                    'value'   => $today,
                    'compare' => '>=',
                    'type'    => 'DATE',
                ),
            ),
        ) );
        if ( ! $agenda_q->have_posts() ) {
            $agenda_q = new WP_Query( array(
                'post_type'              => 'agenda',
                'posts_per_page'         => 4,
                'post_status'            => 'publish',
                'no_found_rows'          => true,
                'update_post_term_cache' => false,
                'meta_key'               => '_tevent',
                'orderby'                => 'meta_value',
                'order'                  => 'ASC',
            ) );
        }
        $agenda    = array();
        $id_months = array(
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Ags',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        );
        if ( $agenda_q->have_posts() ) {
            while ( $agenda_q->have_posts() ) {
                $agenda_q->the_post();
                $pid       = get_the_ID();
                $tevent    = get_post_meta( $pid, '_tevent', true );
                $tevent_ts = $tevent ? strtotime( $tevent ) : false;
                $m_num     = $tevent_ts ? (int) date( 'n', $tevent_ts ) : (int) date( 'n' );
                $jam       = get_post_meta( $pid, '_jam', true );
                $agenda[]  = array(
                    'id'       => $pid,
                    'title'    => get_the_title(),
                    'link'     => get_permalink(),
                    'month'    => $id_months[ $m_num ] ?? 'Jan',
                    'day'      => $tevent_ts ? date( 'd', $tevent_ts ) : date( 'd' ),
                    'tgl_teks' => get_post_meta( $pid, '_tgl_teks', true ),
                    'jam'      => ( $jam && '00:00' !== $jam ) ? ( $jam . ' WIB' ) : 'Sesuai Jadwal',
                    'lokasi'   => get_post_meta( $pid, '_lokasi', true ) ?: 'Madrasah',
                    'kategori' => get_post_meta( $pid, '_kategori', true ),
                );
            }
            wp_reset_postdata();
        }

        // 7. GTK Showcase (6 items)
        $gtk   = array();
        $gtk_q = new WP_Query( array(
            'post_type'              => 'gtk',
            'posts_per_page'         => 6,
            'post_status'            => 'publish',
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
        ) );
        if ( $gtk_q->have_posts() ) {
            while ( $gtk_q->have_posts() ) {
                $gtk_q->the_post();
                $pid   = get_the_ID();
                $nip   = get_post_meta( $pid, '_nip', true );
                $gtk[] = array(
                    'id'    => $pid,
                    'title' => get_the_title(),
                    'link'  => get_permalink(),
                    'thumb' => get_the_post_thumbnail_url( $pid, 'mtsn1-avatar' ),
                    'sub'   => $nip ? ( 'NIP. ' . $nip ) : 'Tenaga Pendidik',
                );
            }
            wp_reset_postdata();
        }

        // 8. Blog / Al-Qalam GTK (4 items)
        $blog   = array();
        $blog_q = new WP_Query( array(
            'post_type'      => 'blog',
            'posts_per_page' => 4,
            'post_status'    => 'publish',
            'no_found_rows'  => true,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );
        if ( $blog_q->have_posts() ) {
            while ( $blog_q->have_posts() ) {
                $blog_q->the_post();
                $bid     = get_the_ID();
                $terms   = get_the_terms( $bid, 'blog-kat' );
                $cat     = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : 'Opini';
                $words   = str_word_count( wp_strip_all_tags( get_the_content( null, false, $bid ) ) );
                $author  = function_exists( 'mtsn1_get_blog_author_data' ) ? mtsn1_get_blog_author_data( $bid ) : array(
                    'name'  => get_the_author_meta( 'display_name', get_post_field( 'post_author', $bid ) ),
                    'role'  => 'GTK MTsN 1 Blitar',
                    'photo' => '',
                );
                $photo   = ! empty( $author['photo'] ) ? $author['photo'] : home_url( '/wp-content/uploads/2025/08/WhatsApp-Image-2023-07-20-at-07.43.09-copy-768x1024.png' );
                $blog[]  = array(
                    'id'           => $bid,
                    'title'        => get_the_title(),
                    'link'         => get_permalink(),
                    'date'         => get_the_date( 'd F Y' ),
                    'date_short'   => get_the_date( 'd M Y' ),
                    'cat'          => $cat,
                    'read_minutes' => max( 1, (int) ceil( $words / 200 ) ),
                    'author_name'  => $author['name'],
                    'author_role'  => $author['role'],
                    'author_photo' => $photo,
                    'excerpt'      => wp_trim_words( get_the_excerpt(), 28, '...' ),
                );
            }
            wp_reset_postdata();
        }

        // 9. Video YouTube (5 items)
        $videos  = array();
        $video_q = new WP_Query( array(
            'post_type'              => 'video',
            'posts_per_page'         => 5,
            'post_status'            => 'publish',
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
            'orderby'                => 'date',
            'order'                  => 'DESC',
        ) );
        if ( $video_q->have_posts() ) {
            while ( $video_q->have_posts() ) {
                $video_q->the_post();
                $vid   = get_the_ID();
                $yt_id = '';
                foreach ( array( 'video_embed', '_vidembed', '_embed' ) as $mk ) {
                    $raw = get_post_meta( $vid, $mk, true );
                    if ( $raw && function_exists( 'mtsn1_extract_youtube_id' ) ) {
                        $yt_id = mtsn1_extract_youtube_id( $raw );
                        if ( $yt_id ) {
                            break;
                        }
                    }
                }
                if ( $yt_id && 'N3_85NxwrNk' !== $yt_id ) {
                    $videos[] = array(
                        'id'    => $vid,
                        'title' => get_the_title(),
                        'date'  => get_the_date( 'd M Y' ),
                        'yt_id' => $yt_id,
                    );
                }
            }
            wp_reset_postdata();
        }
        if ( empty( $videos ) ) {
            $videos[] = array(
                'id'    => 0,
                'title' => 'INAGURASI MATSAMA MTsN 1 Blitar',
                'date'  => date( 'd M Y' ),
                'yt_id' => 'xa3ya_v01uM',
            );
        }

        // 10. Galeri Foto (4 items)
        $galeri   = array();
        $galeri_q = new WP_Query( array(
            'post_type'              => 'galeri',
            'posts_per_page'         => 4,
            'post_status'            => 'publish',
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
        ) );
        if ( $galeri_q->have_posts() ) {
            while ( $galeri_q->have_posts() ) {
                $galeri_q->the_post();
                $galeri[] = array(
                    'id'    => get_the_ID(),
                    'title' => get_the_title(),
                    'link'  => get_permalink(),
                    'thumb' => mtsn1_get_post_thumbnail_url( get_the_ID(), 'mtsn1-card' ),
                );
            }
            wp_reset_postdata();
        }
        if ( empty( $galeri ) ) {
            $galeri = array(
                array( 'id' => 0, 'title' => 'Kegiatan Santri', 'link' => home_url( '/galeri' ), 'thumb' => home_url( '/wp-content/uploads/2026/10/santri.jpg' ) ),
                array( 'id' => 0, 'title' => 'Aktivitas Belajar', 'link' => home_url( '/galeri' ), 'thumb' => home_url( '/wp-content/uploads/2026/10/DSC03282-scaled.jpg' ) ),
                array( 'id' => 0, 'title' => 'Prestasi Siswa', 'link' => home_url( '/galeri' ), 'thumb' => home_url( '/wp-content/uploads/2026/10/WhatsApp-Image-2026-10-17-at-08.31.54.jpeg' ) ),
                array( 'id' => 0, 'title' => 'Kegiatan Madrasah', 'link' => home_url( '/galeri' ), 'thumb' => home_url( '/wp-content/uploads/2026/10/DSC_0151-scaled-e1791690209861.jpg' ) ),
            );
        }

        // 11. Ticker Items
        $ticker_items = get_transient( 'mtsn1_header_ticker_v1' );
        if ( false === $ticker_items ) {
            $ticker_items = array();
            $ticker_q     = new WP_Query( array(
                'post_type'              => array( 'pengumuman', 'post' ),
                'posts_per_page'         => 5,
                'post_status'            => 'publish',
                'no_found_rows'          => true,
                'update_post_meta_cache' => false,
                'update_post_term_cache' => false,
            ) );
            if ( $ticker_q->have_posts() ) {
                while ( $ticker_q->have_posts() ) {
                    $ticker_q->the_post();
                    $ticker_items[] = array(
                        'url'   => get_permalink(),
                        'title' => get_the_title(),
                    );
                }
                wp_reset_postdata();
            }
            set_transient( 'mtsn1_header_ticker_v1', $ticker_items, 10 * MINUTE_IN_SECONDS );
        }

        // 12. Ekskul & Quotes (untuk layout sekolah modern)
        $ekskul   = array();
        $ekskul_q = new WP_Query( array(
            'post_type'      => 'ekskul',
            'posts_per_page' => 8,
            'post_status'    => 'publish',
            'no_found_rows'  => true,
        ) );
        if ( $ekskul_q->have_posts() ) {
            while ( $ekskul_q->have_posts() ) {
                $ekskul_q->the_post();
                $ekskul[] = array(
                    'title' => get_the_title(),
                    'link'  => get_permalink(),
                    'thumb' => get_the_post_thumbnail_url( get_the_ID(), 'medium' ),
                );
            }
            wp_reset_postdata();
        }
        if ( empty( $ekskul ) ) {
            $ekskul = array(
                array( 'title' => 'Robotik & AI', 'emoji' => '🤖', 'link' => home_url( '/prestasi' ) ),
                array( 'title' => "Tahfidzul Qur'an", 'emoji' => '📖', 'link' => home_url( '/profil' ) ),
                array( 'title' => 'Pramuka Penggalang', 'emoji' => '⚜️', 'link' => home_url( '/berita' ) ),
                array( 'title' => 'Marching Band', 'emoji' => '🥁', 'link' => home_url( '/prestasi' ) ),
                array( 'title' => 'Pencak Silat', 'emoji' => '🥋', 'link' => home_url( '/prestasi' ) ),
                array( 'title' => 'KIR Sains Riset', 'emoji' => '🔬', 'link' => home_url( '/prestasi' ) ),
                array( 'title' => 'Futsal Putra', 'emoji' => '⚽', 'link' => home_url( '/prestasi' ) ),
                array( 'title' => 'Kaligrafi & Seni', 'emoji' => '🎨', 'link' => home_url( '/galeri' ) ),
            );
        }

        $quotes   = array();
        $quotes_q = new WP_Query( array(
            'post_type'      => 'quotes',
            'posts_per_page' => 5,
            'post_status'    => 'publish',
            'no_found_rows'  => true,
        ) );
        if ( $quotes_q->have_posts() ) {
            while ( $quotes_q->have_posts() ) {
                $quotes_q->the_post();
                $quotes[] = array(
                    'name' => get_the_title(),
                    'role' => 'Keluarga Besar MTsN 1 Blitar',
                    'text' => wp_trim_words( wp_strip_all_tags( get_the_content() ), 32, '...' ),
                );
            }
            wp_reset_postdata();
        }
        if ( empty( $quotes ) ) {
            $quotes = array(
                array(
                    'name' => 'Wali Murid Kelas Unggulan',
                    'role' => 'Orang Tua Siswa',
                    'text' => 'Alhamdulillah pembiasaan ibadah harian, tahfidz, dan pendampingan prestasi akademik di MTsN 1 Blitar sangat terasa manfaatnya bagi putra-putri kami.',
                ),
                array(
                    'name' => 'Tim Robotik & Riset MTsN 1',
                    'role' => 'Siswa Berprestasi Internasional',
                    'text' => 'Dukungan pembina ekskul dan fasilitas laboratorium membuat kami percaya diri bersaing di kompetisi tingkat nasional hingga internasional.',
                ),
                array(
                    'name' => 'Alumni MTsN 1 Blitar',
                    'role' => 'Mahasiswa PTN Negeri',
                    'text' => 'Pondasi adab islami, literasi, dan semangat kompetisi dari madrasah menjadi bekal utama melanjutkan ke jenjang SMA unggulan dan perguruan tinggi.',
                ),
            );
        }

        $cached = array(
            'slides'     => $slides_data,
            'editorial'  => $editorial,
            'news'       => $news,
            'prestasi'   => $prestasi,
            'pengumuman' => $pengumuman,
            'agenda'     => $agenda,
            'gtk'        => $gtk,
            'blog'       => $blog,
            'videos'     => $videos,
            'galeri'     => $galeri,
            'ticker'     => $ticker_items,
            'ekskul'     => $ekskul,
            'quotes'     => $quotes,
            'layanan'    => function_exists( 'mtsn1_get_portal_layanan' ) ? mtsn1_get_portal_layanan() : array(),
            'medsos'     => function_exists( 'mtsn1_get_medsos' ) ? mtsn1_get_medsos() : array(),
            'stat_count' => max( 180, (int) ( wp_count_posts( 'prestasi' )->publish ?? 0 ) ),
        );

        return $cached;
    }
}

if ( ! function_exists( 'mtsn1_render_head_meta' ) ) {
    /**
     * Render meta head standar PWA, OpenGraph, ikon, & clean nav sebelum wp_head().
     */
    function mtsn1_render_head_meta( $theme_color = '#064e3b' ) {
        ?>
        <meta charset="<?php bloginfo( 'charset' ); ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="profile" href="https://gmpg.org/xfn/11">
        <?php if ( function_exists( 'mtsn1_opengraph_meta_tags' ) ) { mtsn1_opengraph_meta_tags(); } ?>
        <link rel="manifest" href="<?php echo esc_url( home_url( '/manifest.json' ) ); ?>">
        <meta name="theme-color" content="<?php echo esc_attr( $theme_color ); ?>">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="MTsN 1 Blitar">
        <link rel="apple-touch-icon" href="<?php echo esc_url( get_template_directory_uri() . '/assets/img/pwa/apple-touch-icon.png' ); ?>">
        <link rel="icon" type="image/png" sizes="32x32" href="<?php echo esc_url( get_template_directory_uri() . '/assets/img/pwa/favicon-32.png' ); ?>">
        <link rel="icon" type="image/png" sizes="16x16" href="<?php echo esc_url( get_template_directory_uri() . '/assets/img/pwa/favicon-16.png' ); ?>">
        <style>
          li[data-menu*="PUBLIKASI"] li:has(a[href*="statistik"]),
          li[data-menu*="PUBLIKASI"] a[href*="statistik"] { display: none !important; }
        </style>
        <script>
          (function() {
            function purgeOldStatMenu() {
              document.querySelectorAll('header nav a, #mobileMenu a').forEach(function(a) {
                if (a.textContent && a.textContent.trim().toLowerCase() === 'statistik publikasi') {
                  var li = a.closest('li');
                  if (li) li.remove(); else a.remove();
                }
              });
            }
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', purgeOldStatMenu);
            else purgeOldStatMenu();
          })();
        </script>
        <?php wp_head();
    }
}

if ( ! function_exists( 'mtsn1_render_primary_nav_markup' ) ) {
    /**
     * Render item menu utama desktop (memakai walker tema induk dengan fallback seragam).
     */
    function mtsn1_render_primary_nav_markup() {
        if ( has_nav_menu( 'primary' ) ) {
            wp_nav_menu( array(
                'theme_location' => 'primary',
                'container'      => false,
                'items_wrap'     => '%3$s',
                'walker'         => new MTSN1_Walker_Nav_Menu(),
                'fallback_cb'    => false,
            ) );
        } else {
            ?>
            <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="mtsn1-nav-link is-active">Beranda</a></li>
            <li><a href="<?php echo esc_url( home_url( '/profil' ) ); ?>" class="mtsn1-nav-link">Profil</a></li>
            <li><a href="<?php echo esc_url( home_url( '/gtk' ) ); ?>" class="mtsn1-nav-link">GTK &amp; Staf</a></li>
            <li><a href="<?php echo esc_url( home_url( '/#berita' ) ); ?>" class="mtsn1-nav-link">Berita</a></li>
            <li><a href="<?php echo esc_url( home_url( '/#pengumuman' ) ); ?>" class="mtsn1-nav-link">Pengumuman</a></li>
            <li><a href="<?php echo esc_url( home_url( '/#agenda' ) ); ?>" class="mtsn1-nav-link">Agenda</a></li>
            <li><a href="<?php echo esc_url( home_url( '/prestasi' ) ); ?>" class="mtsn1-nav-link">Prestasi</a></li>
            <li><a href="<?php echo esc_url( home_url( '/#galeri' ) ); ?>" class="mtsn1-nav-link">Galeri</a></li>
            <li class="relative shrink-0 my-auto ml-1">
              <a href="https://ppdb.mtsn1blitar.sch.id" target="_blank" rel="noopener noreferrer" class="mtsn1-spmb-cta">
                <i class="fa-solid fa-graduation-cap"></i>
                <span>SPMB 2026-2027</span>
                <i class="fa-solid fa-arrow-right"></i>
              </a>
            </li>
            <?php
        }
    }
}

if ( ! function_exists( 'mtsn1_render_mobile_drawer_and_modal' ) ) {
    /**
     * Render drawer navigasi mobile & modal pencarian.
     */
    function mtsn1_render_mobile_drawer_and_modal() {
        ?>
        <div id="mobileMenu" class="hidden xl:hidden bg-white border-t border-slate-200 px-6 py-4 space-y-2 font-bold text-sm shadow-xl max-h-[80vh] overflow-y-auto">
          <?php
          if ( has_nav_menu( 'primary' ) ) :
              wp_nav_menu( array(
                  'theme_location' => 'primary',
                  'container'      => false,
                  'menu_class'     => 'space-y-2 text-slate-800',
                  'fallback_cb'    => false,
              ) );
          else :
              ?>
              <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="block py-2 text-slate-800 border-b border-slate-100">Beranda</a>
              <a href="<?php echo esc_url( home_url( '/profil' ) ); ?>" class="block py-2 text-slate-700 border-b border-slate-100">Profil Madrasah</a>
              <a href="<?php echo esc_url( home_url( '/gtk' ) ); ?>" class="block py-2 text-slate-700 border-b border-slate-100">GTK &amp; Dewan Guru</a>
              <a href="<?php echo esc_url( home_url( '/#berita' ) ); ?>" class="block py-2 text-slate-700 border-b border-slate-100">Kabar Berita</a>
              <a href="<?php echo esc_url( home_url( '/#pengumuman' ) ); ?>" class="block py-2 text-slate-700 border-b border-slate-100">Pengumuman</a>
              <a href="<?php echo esc_url( home_url( '/#agenda' ) ); ?>" class="block py-2 text-slate-700 border-b border-slate-100">Agenda Kegiatan</a>
              <a href="<?php echo esc_url( home_url( '/prestasi' ) ); ?>" class="block py-2 text-slate-700 border-b border-slate-100">Prestasi Siswa</a>
              <a href="<?php echo esc_url( home_url( '/#galeri' ) ); ?>" class="block py-2 text-slate-700 border-b border-slate-100">Galeri &amp; Video</a>
              <?php
          endif;
          ?>
          <a href="https://ppdb.mtsn1blitar.sch.id" target="_blank" rel="noopener noreferrer" class="mtsn1-mobile-spmb">
            <span><i class="fa-solid fa-graduation-cap"></i> SPMB 2026-2027 ONLINE</span>
            <i class="fa-solid fa-arrow-right"></i>
          </a>
        </div>

        <div id="searchModal" class="hidden fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4">
          <div class="bg-white rounded-3xl p-6 w-full max-w-xl shadow-2xl relative">
            <button onclick="document.getElementById('searchModal').classList.add('hidden')" class="absolute top-4 right-4 w-9 h-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center text-sm" aria-label="Tutup Pencarian">
              <i class="fa-solid fa-xmark"></i>
            </button>
            <h3 class="text-lg font-black text-slate-900 mb-3 flex items-center gap-2">
              <i class="fa-solid fa-magnifying-glass"></i> Cari Informasi Madrasah
            </h3>
            <form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex gap-2">
              <input type="search" name="s" placeholder="Ketik kata kunci pencarian..." class="w-full px-4 py-3 rounded-xl border border-slate-300 focus:outline-none text-sm">
              <button type="submit" class="mtsn1-btn-primary px-6 py-3 rounded-xl font-bold text-sm">Cari</button>
            </form>
          </div>
        </div>
        <?php
    }
}

if ( ! function_exists( 'mtsn1_render_footer_runtime_scripts' ) ) {
    /**
     * Render back-to-top, sticky mobile bottom bar, PWA install prompt, dan helper runtime skrip (share/copy/float/embed).
     */
    function mtsn1_render_footer_runtime_scripts( $foot_medsos = array() ) {
        if ( empty( $foot_medsos ) && function_exists( 'mtsn1_get_medsos' ) ) {
            $foot_medsos = mtsn1_get_medsos();
        }
        $wa_clean = preg_replace( '/[^0-9]/', '', $foot_medsos['whatsapp'] ?? '6281234567890' );
        ?>
        <button id="backToTopBtn" onclick="window.scrollTo({top: 0, behavior: 'smooth'})" class="mtsn1-backtotop fixed bottom-20 md:bottom-6 right-5 w-11 h-11 rounded-2xl text-white shadow-xl flex items-center justify-center transition-all duration-300 hover:-translate-y-1 z-40" title="Kembali ke atas">
          <i class="fa-solid fa-arrow-up"></i>
        </button>

        <nav class="md:hidden fixed bottom-0 left-0 right-0 z-50 bg-white/95 backdrop-blur-lg border-t border-slate-200/90 shadow-[0_-4px_25px_rgba(0,0,0,0.08)] py-1.5 px-2">
          <div class="flex items-center justify-around max-w-md mx-auto">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex flex-col items-center justify-center py-1 px-2.5 rounded-xl text-slate-700 text-[10px] font-bold">
              <i class="fa-solid fa-house text-base mb-0.5"></i><span>Beranda</span>
            </a>
            <a href="<?php echo esc_url( home_url( '/prestasi/' ) ); ?>" class="flex flex-col items-center justify-center py-1 px-2.5 rounded-xl text-slate-700 text-[10px] font-bold">
              <i class="fa-solid fa-trophy text-base mb-0.5 text-amber-500"></i><span>Prestasi</span>
            </a>
            <a href="https://ppdb.mtsn1blitar.sch.id" target="_blank" rel="noopener noreferrer" class="flex flex-col items-center justify-center -mt-5">
              <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-amber-500 via-amber-400 to-yellow-300 text-slate-950 flex items-center justify-center text-lg shadow-lg border-2 border-white">
                <i class="fa-solid fa-graduation-cap"></i>
              </div>
              <span class="text-[10px] font-black text-slate-800 mt-0.5">SPMB</span>
            </a>
            <a href="<?php echo esc_url( home_url( '/#berita' ) ); ?>" class="flex flex-col items-center justify-center py-1 px-2.5 rounded-xl text-slate-700 text-[10px] font-bold">
              <i class="fa-solid fa-newspaper text-base mb-0.5"></i><span>Berita</span>
            </a>
            <a href="https://wa.me/<?php echo esc_attr( $wa_clean ); ?>" target="_blank" rel="noopener noreferrer" class="flex flex-col items-center justify-center py-1 px-2.5 rounded-xl text-slate-700 text-[10px] font-bold">
              <i class="fa-brands fa-whatsapp text-lg mb-0.5 text-emerald-600"></i><span>PTSP WA</span>
            </a>
          </div>
        </nav>

        <div id="pwaInstallBanner" class="hidden fixed bottom-20 left-4 right-4 sm:bottom-6 sm:right-6 sm:left-auto sm:max-w-sm z-40 bg-slate-950/95 backdrop-blur-md text-white p-3.5 rounded-2xl shadow-2xl border border-slate-700 flex items-center justify-between gap-3">
          <div class="flex items-center gap-2.5">
            <img src="<?php echo esc_url( home_url( '/pwa-icon-192.png' ) ); ?>" alt="Logo MTsN 1 Blitar" width="36" height="36" loading="lazy" decoding="async" class="w-9 h-9 rounded-xl shadow">
            <div class="leading-tight">
              <h5 class="text-xs font-black text-white">Pasang Aplikasi MTsN 1 Blitar</h5>
              <p class="text-[10px] text-slate-300">Akses cepat dari layar HP</p>
            </div>
          </div>
          <div class="flex items-center gap-1.5 shrink-0">
            <button id="pwaInstallBtn" class="px-3 py-1.5 rounded-xl bg-amber-400 text-slate-950 font-black text-xs shadow-md">Pasang</button>
            <button onclick="document.getElementById('pwaInstallBanner').style.display='none'" class="w-7 h-7 rounded-lg text-slate-400 hover:text-white flex items-center justify-center text-xs"><i class="fa-solid fa-xmark"></i></button>
          </div>
        </div>

        <script>
          if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
              navigator.serviceWorker.register('<?php echo esc_url( home_url( '/sw.js?v=3' ) ); ?>').then(function(reg) { reg.update(); }).catch(function() {});
            });
          }
          var deferredPrompt;
          window.addEventListener('beforeinstallprompt', function(e) {
            e.preventDefault();
            deferredPrompt = e;
            var banner = document.getElementById('pwaInstallBanner');
            if (banner) { banner.classList.remove('hidden'); banner.style.display = 'flex'; }
          });
          var installBtn = document.getElementById('pwaInstallBtn');
          if (installBtn) {
            installBtn.addEventListener('click', function() {
              if (!deferredPrompt) return;
              deferredPrompt.prompt();
              deferredPrompt.userChoice.then(function() {
                deferredPrompt = null;
                document.getElementById('pwaInstallBanner').style.display = 'none';
              });
            });
          }
          function mtsn1CopyLink(btn) {
            var url = btn.getAttribute('data-url') || window.location.href;
            var textSpan = btn.querySelector('.copy-text');
            var originalText = textSpan ? textSpan.innerText : 'Salin Link';
            var done = function() {
              if (textSpan) textSpan.innerText = 'Tersalin!';
              setTimeout(function() { if (textSpan) textSpan.innerText = originalText; }, 2200);
              mtsn1ShowToast('Link berhasil disalin!');
            };
            if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(url).then(done).catch(done);
            else done();
          }
          function mtsn1NativeShare(btn) {
            var title = btn.getAttribute('data-title') || document.title;
            var url = btn.getAttribute('data-url') || window.location.href;
            if (navigator.share) navigator.share({ title: title, url: url }).catch(function() {});
            else mtsn1CopyLink(btn);
          }
          function mtsn1ShowToast(msg) {
            var toast = document.getElementById('mtsn1-share-toast');
            if (!toast) {
              toast = document.createElement('div');
              toast.id = 'mtsn1-share-toast';
              toast.className = 'fixed bottom-24 sm:bottom-8 left-1/2 -translate-x-1/2 z-50 bg-slate-900/95 text-white text-xs sm:text-sm font-bold px-4 py-2.5 rounded-full shadow-2xl flex items-center gap-2 transition-all duration-300 pointer-events-none opacity-0 translate-y-4';
              document.body.appendChild(toast);
            }
            toast.innerHTML = '<i class="fa-solid fa-circle-check text-emerald-400"></i> <span>' + msg + '</span>';
            toast.classList.remove('opacity-0', 'translate-y-4');
            toast.classList.add('opacity-100', 'translate-y-0');
            setTimeout(function() {
              toast.classList.remove('opacity-100', 'translate-y-0');
              toast.classList.add('opacity-0', 'translate-y-4');
            }, 2400);
          }
          function loadMainYouTube(ytId, title) {
            var wrap = document.getElementById('mainVideoWrap');
            if (!wrap) return;
            wrap.onclick = null;
            wrap.classList.remove('cursor-pointer');
            wrap.innerHTML = '<iframe id="mainVideoPlayer" class="w-full h-full" src="https://www.youtube.com/embed/' + encodeURIComponent(ytId) + '?autoplay=1&rel=0" title="' + String(title || '').replace(/"/g, '&quot;') + '" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>';
          }
          function changeMainVideo(ytId, title, btn) {
            var player = document.getElementById('mainVideoPlayer');
            var titleEl = document.getElementById('mainVideoTitle');
            if (player) player.src = 'https://www.youtube.com/embed/' + encodeURIComponent(ytId) + '?autoplay=1&rel=0';
            else loadMainYouTube(ytId, title);
            if (titleEl) titleEl.textContent = title;
            document.querySelectorAll('.video-pill').forEach(function(p) { p.classList.remove('is-active'); });
            if (btn) btn.classList.add('is-active');
          }
          function mtsn1InitHeroSlider(slidesData) {
            var idx = 0;
            var imgEl = document.getElementById('mainSliderImg');
            var titleEl = document.getElementById('mainSliderTitle');
            var descEl = document.getElementById('mainSliderDesc');
            function applySlide() {
              if (!imgEl || !slidesData || !slidesData.length) return;
              imgEl.style.opacity = '0.35';
              setTimeout(function() {
                imgEl.src = slidesData[idx].img;
                if (titleEl) titleEl.textContent = slidesData[idx].title;
                if (descEl) descEl.textContent = slidesData[idx].desc;
                imgEl.style.opacity = '1';
                for (var i = 0; i < slidesData.length; i++) {
                  var dot = document.getElementById('dot' + i);
                  if (dot) dot.classList.toggle('is-active', i === idx);
                }
              }, 180);
            }
            window.nextSlide = function() {
              if (!slidesData || !slidesData.length) return;
              idx = (idx + 1) % slidesData.length;
              applySlide();
            };
            window.prevSlide = function() {
              if (!slidesData || !slidesData.length) return;
              idx = (idx - 1 + slidesData.length) % slidesData.length;
              applySlide();
            };
            if (slidesData && slidesData.length > 1) {
              setInterval(window.nextSlide, 6000);
            }
          }
          (function() {
            var prose = document.querySelectorAll('.prose');
            if (!prose.length) return;
            prose.forEach(function(container) {
              container.querySelectorAll('iframe').forEach(function(iframe) {
                var src = iframe.getAttribute('src') || '';
                var isDoc = src.includes('drive.google.com') || src.includes('docs.google.com') || src.includes('onedrive.live.com') || src.includes('office.com') || src.includes('.pdf');
                var isVid = src.includes('youtube') || src.includes('youtu.be') || src.includes('vimeo') || src.includes('dailymotion');
                if (isDoc || (!isVid && !src.includes('maps') && !src.includes('spotify') && !src.includes('soundcloud'))) {
                  iframe.classList.add('document-embed-fullpage');
                  iframe.setAttribute('allowfullscreen', 'true');
                  iframe.setAttribute('loading', 'lazy');
                }
              });
            });
            function syncImageFloats() {
              if (window.innerWidth <= 640) return;
              document.querySelectorAll('.prose img, .prose figure, .prose .wp-caption, .prose .wp-block-image').forEach(function(el) {
                var isRight = el.classList.contains('alignright') || (el.getAttribute('align') === 'right');
                var isLeft = el.classList.contains('alignleft') || (el.getAttribute('align') === 'left');
                if (isRight || isLeft) {
                  el.style.setProperty('float', isRight ? 'right' : 'left', 'important');
                  el.style.setProperty('clear', isRight ? 'right' : 'left', 'important');
                  el.style.setProperty('margin', isRight ? '0.5rem 0 1.25rem 1.75rem' : '0.5rem 1.75rem 1.25rem 0', 'important');
                  el.style.setProperty('max-width', '50%', 'important');
                }
              });
            }
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', syncImageFloats);
            else syncImageFloats();
          })();
        </script>
        <?php
    }
}
