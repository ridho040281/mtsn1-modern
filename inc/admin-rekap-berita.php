<?php
/**
 * MTsN 1 Blitar - Modul Submenu Admin "Rekap Berita"
 *
 * Menambahkan submenu "Rekap Berita" di bawah menu Posts (wp-admin/edit.php).
 * Fitur:
 * - Filter Per Bulan, Per Tahun, atau Semua Tahun (Lintas Tahun)
 * - Pilihan Jenis Konten: Berita Madrasah (post), Artikel Guru (blog), atau Gabungan
 * - Filter Penulis / Tim Redaksi dan Kategori
 * - Kartu Statistik Ringkasan (KPI): Total Terbit, Total Pembaca, Rata-rata, Penulis Teraktif
 * - Grafik Interaktif (Chart.js): Tren Publikasi & Pembaca, Top Penulis, Distribusi Kategori
 * - Cetak Laporan Resmi Format A4 (Kop Surat Kemenag RI MTsN 1 Blitar + Grafik Tajam + Tabel + Blok TTD)
 * - Export Data ke Excel (.xls) rapi langsung siap olah
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 1. Daftarkan Submenu "Rekap Berita" di Bawah Menu Induk "Posts"
 */
add_action( 'admin_menu', 'mtsn1_register_rekap_berita_submenu', 20 );
function mtsn1_register_rekap_berita_submenu() {
    add_submenu_page(
        'edit.php',
        'Rekapitulasi & Grafik Berita - MTsN 1 Blitar',
        'Rekap Berita',
        'edit_posts',
        'mtsn1-rekap-berita',
        'mtsn1_render_admin_rekap_berita_page'
    );
}

/**
 * 2. Muat Chart.js Khusus di Halaman Rekap Berita
 */
add_action( 'admin_enqueue_scripts', 'mtsn1_rekap_berita_enqueue_assets' );
function mtsn1_rekap_berita_enqueue_assets( $hook ) {
    if ( 'posts_page_mtsn1-rekap-berita' !== $hook ) {
        return;
    }
    wp_enqueue_script(
        'mtsn1-chartjs',
        'https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js',
        array(),
        '4.4.4',
        true
    );
}

/**
 * Helper: Daftar Nama Bulan Bahasa Indonesia
 */
function mtsn1_rekap_get_months_id() {
    return array(
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    );
}

/**
 * Helper: Nama Singkat Bulan
 */
function mtsn1_rekap_get_months_short() {
    return array(
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    );
}

/**
 * Helper: Normalisasi Nama Penulis (Gabungkan variasi huruf besar/kecil, spasi, dan gelar)
 * Contoh: "NINA NUR AINI", "Nina Nur Aini, S.Pd.", "NINA NURAINI" -> key "ninanuraini", display "Nina Nur Aini"
 */
function mtsn1_rekap_normalize_author( $raw_name ) {
    $raw = trim( preg_replace( '/\s+/', ' ', (string) $raw_name ) );
    if ( '' === $raw ) {
        return array(
            'key'     => 'timhumasmtsn1blitar',
            'display' => 'Tim Humas MTsN 1 Blitar',
        );
    }

    // 1. Hilangkan gelar belakang setelah koma (contoh: ", S.Pd.", ", M.Pd.I", dll.)
    $no_suffix = preg_replace( '/,.*$/u', '', $raw );
    // Hilangkan juga gelar belakang tanpa koma jika ada di akhir nama
    $no_suffix = preg_replace( '/\b(s\.?\s*pd\.?\s*i?|m\.?\s*pd\.?\s*i?|s\.?\s*ag\.?|m\.?\s*ag\.?|s\.?\s*si\.?|m\.?\s*si\.?|s\.?\s*kom\.?|s\.?\s*e\.?|s\.?\s*h\.?|s\.?\s*sos\.?|m\.?\s*m\.?)\b\.?$/iu', '', $no_suffix );
    $no_suffix = trim( preg_replace( '/\s+/', ' ', $no_suffix ), " \t\n\r\0\x0B,." );

    // 2. Buat kunci kanonik tanpa gelar depan, tanpa spasi, tanpa tanda baca, huruf kecil semua
    $for_key = preg_replace( '/^(prof\.?|dr\.?|drs\.?|dra\.?|k\.?h\.?|h\.?|hj\.?|ust\.?|ustadz\.?|ustadzah\.?)\s+/iu', '', $no_suffix );
    $for_key = preg_replace( '/^(prof\.?|dr\.?|drs\.?|dra\.?|k\.?h\.?|h\.?|hj\.?|ust\.?|ustadz\.?|ustadzah\.?)\s+/iu', '', $for_key );
    $key     = preg_replace( '/[^a-z0-9]/', '', strtolower( $for_key ) );
    if ( '' === $key ) {
        $key = preg_replace( '/[^a-z0-9]/', '', strtolower( $raw ) );
    }

    // 3. Rapikan tampilan Title Case (hindari ALL CAPS atau all lowercase)
    $clean_display = $no_suffix ? $no_suffix : $raw;
    $words         = explode( ' ', strtolower( $clean_display ) );
    $formatted     = array();
    $special_map   = array(
        'mtsn'  => 'MTsN',
        'drs.'  => 'Drs.',
        'drs'   => 'Drs.',
        'dra.'  => 'Dra.',
        'dra'   => 'Dra.',
        'dr.'   => 'Dr.',
        'h.'    => 'H.',
        'hj.'   => 'Hj.',
        'kh.'   => 'KH.',
        'prof.' => 'Prof.',
    );

    foreach ( $words as $w ) {
        if ( '' === $w ) {
            continue;
        }
        if ( isset( $special_map[ $w ] ) ) {
            $formatted[] = $special_map[ $w ];
        } else {
            $formatted[] = ucfirst( $w );
        }
    }

    $display = implode( ' ', $formatted );

    return array(
        'key'     => $key,
        'display' => $display ? $display : $raw,
    );
}

/**
 * Helper: Kumpulkan & Olah Data Rekapitulasi Sesuai Filter
 */
function mtsn1_rekap_collect_data( $params = array() ) {
    global $wpdb;

    $months_id    = mtsn1_rekap_get_months_id();
    $months_short = mtsn1_rekap_get_months_short();

    // Jenis konten: post (Berita), blog (Artikel Guru), all (Semua)
    $ptype = isset( $params['ptype'] ) ? sanitize_key( $params['ptype'] ) : 'post';
    if ( ! in_array( $ptype, array( 'post', 'blog', 'all' ), true ) ) {
        $ptype = 'post';
    }
    $query_post_types = ( 'all' === $ptype ) ? array( 'post', 'blog' ) : array( $ptype );

    // Ambil semua tahun tersedia untuk jenis konten terpilih
    $placeholders_pt = implode( ',', array_fill( 0, count( $query_post_types ), '%s' ) );
    $available_years = $wpdb->get_col(
        $wpdb->prepare(
            "SELECT DISTINCT YEAR(post_date) AS th
             FROM {$wpdb->posts}
             WHERE post_type IN ({$placeholders_pt}) AND post_status = 'publish'
             ORDER BY th DESC",
            ...$query_post_types
        )
    );
    $available_years = array_map( 'intval', $available_years );
    $current_year    = (int) current_time( 'Y' );
    if ( ! in_array( $current_year, $available_years, true ) ) {
        array_unshift( $available_years, $current_year );
    }
    if ( empty( $available_years ) ) {
        $available_years = array( $current_year );
    }

    // Mode periode: bulanan | tahunan | semua
    $mode = isset( $params['mode'] ) ? sanitize_key( $params['mode'] ) : 'tahunan';
    if ( ! in_array( $mode, array( 'bulanan', 'tahunan', 'semua' ), true ) ) {
        $mode = 'tahunan';
    }

    $selected_year = isset( $params['tahun'] ) ? absint( $params['tahun'] ) : $available_years[0];
    if ( ! in_array( $selected_year, $available_years, true ) ) {
        $selected_year = $available_years[0];
    }

    $selected_month = isset( $params['bulan'] ) ? absint( $params['bulan'] ) : (int) current_time( 'n' );
    if ( $selected_month < 1 || $selected_month > 12 ) {
        $selected_month = (int) current_time( 'n' );
    }

    $selected_cat    = isset( $params['kat'] ) ? absint( $params['kat'] ) : 0;
    $selected_author = isset( $params['penulis'] ) ? sanitize_text_field( wp_unslash( $params['penulis'] ) ) : '';

    // Bangun argumen WP_Query
    $args = array(
        'post_type'      => $query_post_types,
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    );

    if ( 'bulanan' === $mode ) {
        $args['date_query'] = array(
            array(
                'year'  => $selected_year,
                'month' => $selected_month,
            ),
        );
    } elseif ( 'tahunan' === $mode ) {
        $args['date_query'] = array(
            array(
                'year' => $selected_year,
            ),
        );
    }

    if ( $selected_cat > 0 ) {
        if ( 'blog' === $ptype ) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'blog-kat',
                    'field'    => 'term_id',
                    'terms'    => $selected_cat,
                ),
            );
        } elseif ( 'post' === $ptype ) {
            $args['cat'] = $selected_cat;
        }
    }

    $query = new WP_Query( $args );

    $selected_author_key   = ( '' !== $selected_author ) ? mtsn1_rekap_normalize_author( $selected_author )['key'] : '';
    $author_canonical_map  = array(); // key => best display name
    $temp_rows             = array();

    if ( $query->have_posts() ) {
        foreach ( $query->posts as $p ) {
            $pid    = (int) $p->ID;
            $p_type = $p->post_type;

            // Tentukan nama penulis (prioritaskan metadata redaksi / blog author agar akurat)
            if ( 'blog' === $p_type && function_exists( 'mtsn1_get_blog_author_data' ) ) {
                $b_auth = mtsn1_get_blog_author_data( $pid );
                $author_raw = ! empty( $b_auth['name'] ) ? trim( $b_auth['name'] ) : get_the_author_meta( 'display_name', $p->post_author );
            } elseif ( 'post' === $p_type && function_exists( 'mtsn1_get_berita_redaksi' ) ) {
                $red        = mtsn1_get_berita_redaksi( $pid );
                $author_raw = ! empty( $red['penulis'] ) ? trim( $red['penulis'] ) : get_the_author_meta( 'display_name', $p->post_author );
            } else {
                $author_raw = get_the_author_meta( 'display_name', $p->post_author );
            }
            if ( empty( $author_raw ) ) {
                $author_raw = 'Tim Humas MTsN 1 Blitar';
            }

            $norm       = mtsn1_rekap_normalize_author( $author_raw );
            $author_key = $norm['key'];
            $author_dsp = $norm['display'];

            // Pilih label tampilan paling rapi (utamakan yang memiliki spasi/gelar depan lengkap)
            if ( ! isset( $author_canonical_map[ $author_key ] ) ) {
                $author_canonical_map[ $author_key ] = $author_dsp;
            } else {
                $cur_dsp = $author_canonical_map[ $author_key ];
                if ( substr_count( $author_dsp, ' ' ) > substr_count( $cur_dsp, ' ' ) ) {
                    $author_canonical_map[ $author_key ] = $author_dsp;
                }
            }

            // Kategori / Rubrik
            if ( 'blog' === $p_type ) {
                $terms    = get_the_terms( $pid, 'blog-kat' );
                $cat_name = ( ! empty( $terms ) && ! is_wp_error( $terms ) ) ? $terms[0]->name : 'Artikel Guru';
            } else {
                $cats     = get_the_category( $pid );
                $cat_name = ! empty( $cats ) ? $cats[0]->name : 'Berita';
            }

            $views = function_exists( 'mtsn1_get_post_views' ) ? (int) mtsn1_get_post_views( $pid ) : 0;
            $ts    = strtotime( $p->post_date );

            $temp_rows[] = array(
                'id'         => $pid,
                'post_type'  => $p_type,
                'title'      => get_the_title( $pid ),
                'permalink'  => get_permalink( $pid ),
                'edit_link'  => get_edit_post_link( $pid ),
                'date_raw'   => $p->post_date,
                'date_fmt'   => sprintf( '%02d %s %04d', (int) date( 'd', $ts ), $months_id[ (int) date( 'n', $ts ) ], (int) date( 'Y', $ts ) ),
                'year'       => (int) date( 'Y', $ts ),
                'month'      => (int) date( 'n', $ts ),
                'day'        => (int) date( 'j', $ts ),
                'author_key' => $author_key,
                'author_raw' => $author_raw,
                'category'   => $cat_name,
                'views'      => $views,
            );
        }
    }

    // Terapkan nama tampilan kanonik & filter penulis (toleran gelar/kapitalisasi/spasi)
    $rows = array();
    foreach ( $temp_rows as $tr ) {
        $tr['author'] = $author_canonical_map[ $tr['author_key'] ] ?? $tr['author_raw'];
        if ( '' !== $selected_author_key && $tr['author_key'] !== $selected_author_key ) {
            continue;
        }
        $rows[] = $tr;
    }

    // Jika parameter penulis dipilih, pastikan nama tampilannya selaras dengan dropdown kanonik
    if ( '' !== $selected_author_key && isset( $author_canonical_map[ $selected_author_key ] ) ) {
        $selected_author = $author_canonical_map[ $selected_author_key ];
    }

    $author_options = array_values( $author_canonical_map );
    sort( $author_options, SORT_NATURAL | SORT_FLAG_CASE );

    // Hitung KPI & Agregasi Grafik
    $total_posts    = count( $rows );
    $total_views    = 0;
    $author_counts  = array();
    $cat_counts     = array();
    $summary_table  = array();
    $chart_labels   = array();
    $chart_counts   = array();
    $chart_views    = array();

    foreach ( $rows as $r ) {
        $total_views += $r['views'];
        if ( ! isset( $author_counts[ $r['author'] ] ) ) {
            $author_counts[ $r['author'] ] = array( 'count' => 0, 'views' => 0 );
        }
        $author_counts[ $r['author'] ]['count']++;
        $author_counts[ $r['author'] ]['views'] += $r['views'];

        if ( ! isset( $cat_counts[ $r['category'] ] ) ) {
            $cat_counts[ $r['category'] ] = 0;
        }
        $cat_counts[ $r['category'] ]++;
    }

    // Urutkan penulis & kategori dari tertinggi
    uasort( $author_counts, function( $a, $b ) {
        if ( $b['count'] === $a['count'] ) {
            return $b['views'] <=> $a['views'];
        }
        return $b['count'] <=> $a['count'];
    } );
    arsort( $cat_counts );

    $top_author_name  = '-';
    $top_author_count = 0;
    if ( ! empty( $author_counts ) ) {
        $top_author_name  = array_key_first( $author_counts );
        $top_author_count = $author_counts[ $top_author_name ]['count'];
    }

    $avg_views = $total_posts > 0 ? (int) round( $total_views / $total_posts ) : 0;

    // Susun data grafik & tabel ringkasan berdasarkan mode
    if ( 'tahunan' === $mode ) {
        for ( $m = 1; $m <= 12; $m++ ) {
            $summary_table[ $m ] = array(
                'label' => $months_id[ $m ],
                'short' => $months_short[ $m ],
                'count' => 0,
                'views' => 0,
                'link'  => add_query_arg(
                    array(
                        'page'    => 'mtsn1-rekap-berita',
                        'ptype'   => $ptype,
                        'mode'    => 'bulanan',
                        'tahun'   => $selected_year,
                        'bulan'   => $m,
                        'kat'     => $selected_cat,
                        'penulis' => $selected_author,
                    ),
                    admin_url( 'edit.php' )
                ),
            );
        }
        foreach ( $rows as $r ) {
            $m = $r['month'];
            if ( isset( $summary_table[ $m ] ) ) {
                $summary_table[ $m ]['count']++;
                $summary_table[ $m ]['views'] += $r['views'];
            }
        }
        foreach ( $summary_table as $item ) {
            $chart_labels[] = $item['short'];
            $chart_counts[] = $item['count'];
            $chart_views[]  = $item['views'];
        }
    } elseif ( 'bulanan' === $mode ) {
        $days_in_month = (int) date( 't', mktime( 0, 0, 0, $selected_month, 1, $selected_year ) );
        $week_ranges   = array(
            1 => array( 'label' => 'Minggu 1 (Tgl 1–7)',   'short' => 'Mgg 1 (1-7)',   'count' => 0, 'views' => 0 ),
            2 => array( 'label' => 'Minggu 2 (Tgl 8–14)',  'short' => 'Mgg 2 (8-14)',  'count' => 0, 'views' => 0 ),
            3 => array( 'label' => 'Minggu 3 (Tgl 15–21)', 'short' => 'Mgg 3 (15-21)', 'count' => 0, 'views' => 0 ),
            4 => array( 'label' => 'Minggu 4 (Tgl 22–28)', 'short' => 'Mgg 4 (22-28)', 'count' => 0, 'views' => 0 ),
        );
        if ( $days_in_month > 28 ) {
            $week_ranges[5] = array(
                'label' => 'Minggu 5 (Tgl 29–' . $days_in_month . ')',
                'short' => 'Mgg 5 (29-' . $days_in_month . ')',
                'count' => 0,
                'views' => 0,
            );
        }
        foreach ( $rows as $r ) {
            $wk = min( count( $week_ranges ), (int) ceil( $r['day'] / 7 ) );
            $week_ranges[ $wk ]['count']++;
            $week_ranges[ $wk ]['views'] += $r['views'];
        }
        $summary_table = $week_ranges;
        foreach ( $summary_table as $item ) {
            $chart_labels[] = $item['short'];
            $chart_counts[] = $item['count'];
            $chart_views[]  = $item['views'];
        }
    } else {
        // Mode: Semua Tahun
        $years_asc = $available_years;
        sort( $years_asc );
        foreach ( $years_asc as $yr ) {
            $summary_table[ $yr ] = array(
                'label' => 'Tahun ' . $yr,
                'short' => (string) $yr,
                'count' => 0,
                'views' => 0,
                'link'  => add_query_arg(
                    array(
                        'page'    => 'mtsn1-rekap-berita',
                        'ptype'   => $ptype,
                        'mode'    => 'tahunan',
                        'tahun'   => $yr,
                        'kat'     => $selected_cat,
                        'penulis' => $selected_author,
                    ),
                    admin_url( 'edit.php' )
                ),
            );
        }
        foreach ( $rows as $r ) {
            $yr = $r['year'];
            if ( ! isset( $summary_table[ $yr ] ) ) {
                $summary_table[ $yr ] = array( 'label' => 'Tahun ' . $yr, 'short' => (string) $yr, 'count' => 0, 'views' => 0, 'link' => '' );
            }
            $summary_table[ $yr ]['count']++;
            $summary_table[ $yr ]['views'] += $r['views'];
        }
        ksort( $summary_table );
        foreach ( $summary_table as $item ) {
            $chart_labels[] = $item['short'];
            $chart_counts[] = $item['count'];
            $chart_views[]  = $item['views'];
        }
    }

    // Label judul laporan
    $ptype_label = ( 'blog' === $ptype ) ? 'ARTIKEL & OPINI GURU' : ( ( 'all' === $ptype ) ? 'BERITA & ARTIKEL GURU' : 'BERITA MADRASAH' );
    if ( 'bulanan' === $mode ) {
        $period_title = 'BULAN ' . strtoupper( $months_id[ $selected_month ] ) . ' ' . $selected_year;
        $period_short = $months_id[ $selected_month ] . ' ' . $selected_year;
    } elseif ( 'tahunan' === $mode ) {
        $period_title = 'TAHUN ' . $selected_year . ' (JANUARI – DESEMBER)';
        $period_short = 'Tahun ' . $selected_year;
    } else {
        $min_y        = ! empty( $available_years ) ? min( $available_years ) : $current_year;
        $max_y        = ! empty( $available_years ) ? max( $available_years ) : $current_year;
        $period_title = 'LINTAS TAHUN (' . $min_y . ' – ' . $max_y . ')';
        $period_short = 'Semua Tahun (' . $min_y . '-' . $max_y . ')';
    }

    return array(
        'ptype'            => $ptype,
        'ptype_label'      => $ptype_label,
        'mode'             => $mode,
        'tahun'            => $selected_year,
        'bulan'            => $selected_month,
        'kat'              => $selected_cat,
        'penulis'          => $selected_author,
        'available_years'  => $available_years,
        'author_options'   => $author_options,
        'period_title'     => $period_title,
        'period_short'     => $period_short,
        'total_posts'      => $total_posts,
        'total_views'      => $total_views,
        'avg_views'        => $avg_views,
        'top_author_name'  => $top_author_name,
        'top_author_count' => $top_author_count,
        'author_counts'    => $author_counts,
        'cat_counts'       => $cat_counts,
        'summary_table'    => $summary_table,
        'chart_labels'     => $chart_labels,
        'chart_counts'     => $chart_counts,
        'chart_views'      => $chart_views,
        'rows'             => $rows,
    );
}

/**
 * 3. Handler Export ke Microsoft Excel (.xls)
 */
add_action( 'admin_init', 'mtsn1_handle_rekap_berita_export_excel' );
function mtsn1_handle_rekap_berita_export_excel() {
    if ( ! isset( $_GET['page'] ) || 'mtsn1-rekap-berita' !== $_GET['page'] ) {
        return;
    }
    if ( empty( $_GET['export_excel'] ) || '1' !== $_GET['export_excel'] ) {
        return;
    }
    if ( ! current_user_can( 'edit_posts' ) ) {
        wp_die( 'Anda tidak memiliki izin untuk mengunduh rekap ini.' );
    }
    if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'mtsn1_rekap_export_excel' ) ) {
        wp_die( 'Token keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.' );
    }

    $data     = mtsn1_rekap_collect_data( $_GET );
    $slug_per = sanitize_title( $data['ptype'] . '-' . $data['mode'] . '-' . $data['period_short'] );
    $filename = 'rekap-publikasi-mtsn1-blitar-' . $slug_per . '.xls';

    header( 'Content-Type: application/vnd.ms-excel; charset=UTF-8' );
    header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
    header( 'Pragma: no-cache' );
    header( 'Expires: 0' );

    echo "\xEF\xBB\xBF";
    ?>
    <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Calibri, Arial, sans-serif; font-size: 11pt; }
            table { border-collapse: collapse; width: 100%; }
            th, td { border: 1px solid #94a3b8; padding: 6px 8px; vertical-align: middle; }
            th { background-color: #064e3b; color: #ffffff; font-weight: bold; text-align: center; }
            .title { font-size: 14pt; font-weight: bold; text-align: center; border: none; }
            .subtitle { font-size: 11pt; text-align: center; border: none; color: #334155; }
            .sec { font-size: 12pt; font-weight: bold; background: #ecfdf5; color: #065f46; }
            .num { text-align: right; }
            .ctr { text-align: center; }
        </style>
    </head>
    <body>
        <table>
            <tr><td colspan="7" class="title">REKAPITULASI PUBLIKASI <?php echo esc_html( $data['ptype_label'] ); ?> &mdash; MTsN 1 BLITAR</td></tr>
            <tr><td colspan="7" class="subtitle">Periode: <?php echo esc_html( $data['period_title'] ); ?> | Dicetak: <?php echo esc_html( current_time( 'd/m/Y H:i' ) ); ?> WIB</td></tr>
            <tr><td colspan="7" style="border:none;">&nbsp;</td></tr>

            <tr><td colspan="7" class="sec">I. RINGKASAN STATISTIK</td></tr>
            <tr>
                <th colspan="2">Total Terbit</th>
                <th colspan="2">Total Pembaca (Views)</th>
                <th>Rata-rata Pembaca</th>
                <th colspan="2">Penulis Teraktif</th>
            </tr>
            <tr>
                <td colspan="2" class="ctr"><strong><?php echo (int) $data['total_posts']; ?></strong></td>
                <td colspan="2" class="ctr"><strong><?php echo (int) $data['total_views']; ?></strong></td>
                <td class="ctr"><strong><?php echo (int) $data['avg_views']; ?></strong></td>
                <td colspan="2" class="ctr"><strong><?php echo esc_html( $data['top_author_name'] ); ?> (<?php echo (int) $data['top_author_count']; ?>)</strong></td>
            </tr>
            <tr><td colspan="7" style="border:none;">&nbsp;</td></tr>

            <tr><td colspan="7" class="sec">II. REKAPITULASI PER PERIODE</td></tr>
            <tr>
                <th>No</th>
                <th colspan="2">Periode</th>
                <th>Jumlah Terbit</th>
                <th>Persentase</th>
                <th>Total Pembaca</th>
                <th>Rata-rata Pembaca</th>
            </tr>
            <?php
            $no_s = 1;
            foreach ( $data['summary_table'] as $st ) :
                $pct = $data['total_posts'] > 0 ? round( ( $st['count'] / $data['total_posts'] ) * 100, 1 ) : 0;
                $avg = $st['count'] > 0 ? round( $st['views'] / $st['count'] ) : 0;
            ?>
                <tr>
                    <td class="ctr"><?php echo $no_s++; ?></td>
                    <td colspan="2"><?php echo esc_html( $st['label'] ); ?></td>
                    <td class="num"><?php echo (int) $st['count']; ?></td>
                    <td class="num"><?php echo esc_html( $pct ); ?>%</td>
                    <td class="num"><?php echo (int) $st['views']; ?></td>
                    <td class="num"><?php echo (int) $avg; ?></td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="3"><strong>TOTAL KESELURUHAN</strong></td>
                <td class="num"><strong><?php echo (int) $data['total_posts']; ?></strong></td>
                <td class="num"><strong>100%</strong></td>
                <td class="num"><strong><?php echo (int) $data['total_views']; ?></strong></td>
                <td class="num"><strong><?php echo (int) $data['avg_views']; ?></strong></td>
            </tr>
            <tr><td colspan="7" style="border:none;">&nbsp;</td></tr>

            <tr><td colspan="7" class="sec">III. DAFTAR RINCIAN PUBLIKASI</td></tr>
            <tr>
                <th>No</th>
                <th>Tanggal Terbit</th>
                <th>Judul Berita / Artikel</th>
                <th>Kategori / Rubrik</th>
                <th>Penulis / Redaksi</th>
                <th>Dibaca (Views)</th>
                <th>Tautan</th>
            </tr>
            <?php
            $no = 1;
            foreach ( $data['rows'] as $row ) :
            ?>
                <tr>
                    <td class="ctr"><?php echo $no++; ?></td>
                    <td class="ctr"><?php echo esc_html( $row['date_fmt'] ); ?></td>
                    <td><?php echo esc_html( $row['title'] ); ?></td>
                    <td class="ctr"><?php echo esc_html( $row['category'] ); ?></td>
                    <td><?php echo esc_html( $row['author'] ); ?></td>
                    <td class="num"><?php echo (int) $row['views']; ?></td>
                    <td><?php echo esc_url( $row['permalink'] ); ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </body>
    </html>
    <?php
    exit;
}

/**
 * 4. Render Halaman Admin "Rekap Berita"
 */
function mtsn1_render_admin_rekap_berita_page() {
    if ( ! current_user_can( 'edit_posts' ) ) {
        wp_die( 'Anda tidak memiliki izin mengakses halaman ini.' );
    }

    $data      = mtsn1_rekap_collect_data( $_GET );
    $months_id = mtsn1_rekap_get_months_id();

    // Kategori / Rubrik untuk dropdown filter
    $categories = ( 'blog' === $data['ptype'] )
        ? get_terms( array( 'taxonomy' => 'blog-kat', 'hide_empty' => false ) )
        : get_categories( array( 'hide_empty' => false ) );
    if ( is_wp_error( $categories ) ) {
        $categories = array();
    }

    // URL Export Excel
    $export_url = wp_nonce_url(
        add_query_arg(
            array(
                'page'         => 'mtsn1-rekap-berita',
                'ptype'        => $data['ptype'],
                'mode'         => $data['mode'],
                'tahun'        => $data['tahun'],
                'bulan'        => $data['bulan'],
                'kat'          => $data['kat'],
                'penulis'      => $data['penulis'],
                'export_excel' => '1',
            ),
            admin_url( 'edit.php' )
        ),
        'mtsn1_rekap_export_excel'
    );

    // Data Kop Surat & Tanda Tangan
    $logo_url        = home_url( '/wp-content/uploads/2024/01/ikon_mtsn1blitar.png' );
    $medsos_data     = function_exists( 'mtsn1_get_medsos' ) ? mtsn1_get_medsos() : array();
    $madrasah_alamat = ! empty( $medsos_data['alamat'] ) ? $medsos_data['alamat'] : 'Jl. Raya Kunir No. 01, Wonodadi, Blitar, Jatim';
    $kepala_nama     = get_theme_mod( 'kepala_sekolah', 'Drs. H. SIHABBUDIN' );
    $today_indo      = sprintf( '%d %s %04d', (int) current_time( 'j' ), $months_id[ (int) current_time( 'n' ) ], (int) current_time( 'Y' ) );

    // Siapkan data Top 8 Penulis untuk grafik
    $top_authors_slice  = array_slice( $data['author_counts'], 0, 8, true );
    $author_chart_names = array_keys( $top_authors_slice );
    $author_chart_vals  = array_values( array_map( function( $v ) { return $v['count']; }, $top_authors_slice ) );

    // Siapkan data Kategori untuk grafik
    $cat_slice       = array_slice( $data['cat_counts'], 0, 8, true );
    $cat_chart_names = array_keys( $cat_slice );
    $cat_chart_vals  = array_values( $cat_slice );
    ?>

    <style>
        /* Layout Modern Halaman Rekap Berita di WP-Admin */
        .mtsn1-rekap-wrap {
            margin: 18px 20px 32px 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
            color: #0f172a;
        }
        .mtsn1-rekap-hero {
            background: linear-gradient(135deg, #064e3b 0%, #047857 60%, #059669 100%);
            color: #ffffff;
            border-radius: 16px;
            padding: 22px 26px;
            margin-bottom: 18px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            box-shadow: 0 8px 24px -6px rgba(6, 78, 59, 0.28);
        }
        .mtsn1-rekap-hero h1 {
            color: #ffffff;
            margin: 0 0 4px 0;
            font-size: 22px;
            font-weight: 800;
            letter-spacing: -0.01em;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .mtsn1-rekap-hero p {
            margin: 0;
            color: #d1fae5;
            font-size: 13px;
        }
        .mtsn1-hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }
        .mtsn1-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.16s ease;
        }
        .mtsn1-btn-print {
            background: #fbbf24;
            color: #0f172a;
            box-shadow: 0 4px 12px rgba(251, 191, 36, 0.35);
        }
        .mtsn1-btn-print:hover {
            background: #f59e0b;
            color: #0f172a;
        }
        .mtsn1-btn-excel {
            background: rgba(255, 255, 255, 0.14);
            color: #ffffff;
            border-color: rgba(255, 255, 255, 0.32);
        }
        .mtsn1-btn-excel:hover {
            background: rgba(255, 255, 255, 0.24);
            color: #ffffff;
        }
        .mtsn1-btn-primary {
            background: #047857;
            color: #ffffff;
        }
        .mtsn1-btn-primary:hover {
            background: #065f46;
            color: #ffffff;
        }
        .mtsn1-btn-ghost {
            background: #f1f5f9;
            color: #334155;
            border-color: #cbd5e1;
        }
        .mtsn1-btn-ghost:hover {
            background: #e2e8f0;
            color: #0f172a;
        }

        /* Panel Filter */
        .mtsn1-filter-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 16px 20px;
            margin-bottom: 18px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        }
        .mtsn1-filter-grid {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 12px;
        }
        .mtsn1-field {
            display: flex;
            flex-direction: column;
            gap: 5px;
            min-width: 140px;
        }
        .mtsn1-field label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #475569;
        }
        .mtsn1-field select,
        .mtsn1-field input[type="text"] {
            height: 36px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            padding: 0 10px;
            font-size: 13px;
            color: #0f172a;
            background: #f8fafc;
        }
        .mtsn1-field select:focus,
        .mtsn1-field input[type="text"]:focus {
            border-color: #059669;
            background: #ffffff;
            outline: none;
            box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.15);
        }
        .mtsn1-print-options {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px dashed #e2e8f0;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 12.5px;
            color: #475569;
        }
        .mtsn1-print-options label {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            font-weight: 600;
        }

        /* Kartu KPI */
        .mtsn1-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }
        .mtsn1-kpi-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 16px 18px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            position: relative;
            overflow: hidden;
        }
        .mtsn1-kpi-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; bottom: 0;
            width: 4px;
            background: var(--kpi-accent, #059669);
        }
        .mtsn1-kpi-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            margin-bottom: 6px;
        }
        .mtsn1-kpi-val {
            font-size: 26px;
            font-weight: 900;
            color: #0f172a;
            line-height: 1.15;
        }
        .mtsn1-kpi-sub {
            font-size: 11.5px;
            color: #64748b;
            margin-top: 5px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Grafik Grid */
        .mtsn1-charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 16px;
            margin-bottom: 18px;
        }
        .mtsn1-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px 20px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            margin-bottom: 18px;
        }
        .mtsn1-charts-grid .mtsn1-card {
            margin-bottom: 0;
        }
        .mtsn1-card-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f1f5f9;
        }
        .mtsn1-card-title {
            font-size: 14.5px;
            font-weight: 800;
            color: #0f172a;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .mtsn1-card-title .dot {
            width: 8px;
            height: 18px;
            border-radius: 4px;
            background: #059669;
            display: inline-block;
        }
        .mtsn1-chart-box {
            position: relative;
            width: 100%;
            height: 290px;
        }
        .mtsn1-chart-print-img {
            display: none;
            width: 100%;
            height: auto;
        }

        /* Toggle Tipe Grafik */
        .mtsn1-pill-group {
            display: inline-flex;
            background: #f1f5f9;
            border-radius: 8px;
            padding: 3px;
            gap: 2px;
        }
        .mtsn1-pill-btn {
            border: none;
            background: transparent;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11.5px;
            font-weight: 700;
            color: #475569;
            cursor: pointer;
        }
        .mtsn1-pill-btn.active {
            background: #047857;
            color: #ffffff;
        }

        /* Tabel Modern */
        .mtsn1-table-wrap {
            overflow-x: auto;
        }
        .mtsn1-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .mtsn1-table th {
            background: #f8fafc;
            color: #334155;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 10px 12px;
            border-top: 1px solid #e2e8f0;
            border-bottom: 2px solid #cbd5e1;
            text-align: left;
        }
        .mtsn1-table td {
            padding: 9px 12px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        .mtsn1-table tbody tr:hover {
            background: #f8fafc;
        }
        .mtsn1-table tfoot td {
            background: #ecfdf5;
            font-weight: 800;
            color: #065f46;
            border-top: 2px solid #a7f3d0;
            border-bottom: 2px solid #a7f3d0;
        }
        .mtsn1-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }
        .mtsn1-badge-blog {
            background: #eff6ff;
            color: #1d4ed8;
            border-color: #bfdbfe;
        }
        .mtsn1-views-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-weight: 700;
            color: #047857;
            font-variant-numeric: tabular-nums;
        }
        .mtsn1-bar-mini-bg {
            width: 90px;
            height: 7px;
            background: #e2e8f0;
            border-radius: 999px;
            overflow: hidden;
            display: inline-block;
            vertical-align: middle;
            margin-right: 6px;
        }
        .mtsn1-bar-mini-fill {
            height: 100%;
            background: linear-gradient(90deg, #059669, #10b981);
            border-radius: 999px;
        }

        /* Kop Surat & Blok TTD (Tampil Hanya di Mode Cetak / Preview Pengaturan TTD) */
        .mtsn1-print-only {
            display: none;
        }
        .mtsn1-ttd-config {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 14px;
            margin-top: 12px;
            display: none;
        }
        .mtsn1-ttd-config.open {
            display: block;
        }
        .mtsn1-ttd-config-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        /* Responsif Layar Kecil */
        @media (max-width: 1100px) {
            .mtsn1-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .mtsn1-charts-grid { grid-template-columns: 1fr; }
            .mtsn1-ttd-config-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 640px) {
            .mtsn1-kpi-grid { grid-template-columns: 1fr; }
            .mtsn1-ttd-config-grid { grid-template-columns: 1fr; }
        }

        /* =====================================================================
           STYLING CETAK RESMI FORMAT A4 (PRINT / SIMPAN PDF)
           ===================================================================== */
        @media print {
            @page {
                size: A4 portrait;
                margin-top: 12mm;
                margin-bottom: 16mm;
                margin-left: 14mm;
                margin-right: 14mm;

                /* Running Footer di Setiap Lembar Halaman Cetak (Sisi Kiri) */
                @bottom-left {
                    content: "Rekapitulasi Publikasi Humas MTsN 1 Blitar \2022  <?php echo esc_js( $data['period_short'] ); ?>";
                    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
                    font-size: 8pt;
                    font-weight: 700;
                    color: #334155;
                    border-top: 1.5px solid #047857;
                    padding-top: 3mm;
                    vertical-align: top;
                }

                /* Garis Penyambung Footer Tengah */
                @bottom-center {
                    content: "";
                    border-top: 1.5px solid #047857;
                    padding-top: 3mm;
                    vertical-align: top;
                }

                /* Nomor Halaman Otomatis di Setiap Lembar Halaman Cetak (Sisi Kanan) */
                @bottom-right {
                    content: "Halaman " counter(page) " dari " counter(pages);
                    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
                    font-size: 8pt;
                    font-weight: 700;
                    color: #64748b;
                    border-top: 1.5px solid #047857;
                    padding-top: 3mm;
                    vertical-align: top;
                }
            }
            html, body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
                height: auto !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            #adminmenumain, #adminmenuback, #adminmenuwrap, #wpadminbar, #wpfooter,
            .update-nag, .notice, .no-print, .mtsn1-rekap-hero, .mtsn1-filter-card,
            .mtsn1-pill-group, .col-aksi {
                display: none !important;
            }
            #wpcontent, #wpbody, #wpbody-content {
                margin: 0 !important;
                padding: 0 !important;
                float: none !important;
                width: 100% !important;
            }
            .mtsn1-rekap-wrap {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }
            .mtsn1-print-only {
                display: block !important;
            }
            /* Kop Resmi Kemenag RI - MTsN 1 Blitar */
            .official-kop {
                display: flex !important;
                align-items: center;
                gap: 14px;
                padding-bottom: 10px;
                border-bottom: 3px solid #047857;
                position: relative;
                margin-bottom: 14px;
            }
            .official-kop::after {
                content: '';
                position: absolute;
                bottom: -5px;
                left: 0; right: 0;
                height: 1px;
                background: #d97706;
            }
            .official-kop img {
                width: 56px;
                height: 56px;
                object-fit: contain;
            }
            .official-kop-text {
                flex: 1;
                text-align: center;
                line-height: 1.25;
            }
            .official-kop-text h4 { font-size: 10.5pt; font-weight: 800; text-transform: uppercase; margin: 0; color: #0f172a; }
            .official-kop-text h3 { font-size: 11pt; font-weight: 800; text-transform: uppercase; margin: 1px 0; color: #0f172a; }
            .official-kop-text h2 { font-size: 13.5pt; font-weight: 900; text-transform: uppercase; margin: 1px 0; color: #047857; }
            .official-kop-text p  { font-size: 8.5pt; margin: 2px 0 0 0; color: #475569; }

            .print-report-header {
                text-align: center;
                margin-bottom: 14px;
            }
            .print-report-header h2 {
                font-size: 12pt;
                font-weight: 900;
                text-transform: uppercase;
                margin: 0 0 3px 0;
                color: #0f172a;
            }
            .print-report-header p {
                font-size: 9pt;
                margin: 0;
                color: #475569;
            }

            .mtsn1-kpi-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
                gap: 8px !important;
                margin-bottom: 12px !important;
                break-inside: avoid;
            }
            .mtsn1-kpi-card {
                padding: 8px 10px !important;
                border-radius: 8px !important;
                box-shadow: none !important;
                border: 1px solid #cbd5e1 !important;
            }
            .mtsn1-kpi-label { font-size: 7.5pt !important; margin-bottom: 2px !important; }
            .mtsn1-kpi-val   { font-size: 14pt !important; }
            .mtsn1-kpi-sub   { font-size: 7.5pt !important; margin-top: 2px !important; }

            .mtsn1-charts-grid {
                grid-template-columns: 1.75fr 1fr !important;
                gap: 10px !important;
                margin-bottom: 12px !important;
                break-inside: avoid;
            }
            .mtsn1-card {
                box-shadow: none !important;
                border: 1px solid #cbd5e1 !important;
                border-radius: 8px !important;
                padding: 10px 12px !important;
                margin-bottom: 12px !important;
            }
            .mtsn1-card-head {
                margin-bottom: 8px !important;
                padding-bottom: 6px !important;
                break-after: avoid !important;
                page-break-after: avoid !important;
            }
            .mtsn1-page-break-detail {
                break-before: page !important;
                page-break-before: always !important;
            }
            .mtsn1-card-title { font-size: 10pt !important; }
            .mtsn1-chart-box { height: auto !important; }
            .mtsn1-chart-box canvas { display: none !important; }
            .mtsn1-chart-print-img { display: block !important; max-height: 210px !important; object-fit: contain !important; margin: 0 auto !important; }

            .mtsn1-table { font-size: 8.5pt !important; }
            .mtsn1-table th { padding: 4.5px 6px !important; font-size: 7.5pt !important; border: 1px solid #94a3b8 !important; background: #ecfdf5 !important; color: #064e3b !important; }
            .mtsn1-table td { padding: 4px 6px !important; border: 1px solid #cbd5e1 !important; }
            .mtsn1-table thead { display: table-header-group; }
            .mtsn1-table tr { break-inside: avoid; page-break-inside: avoid; }
            .mtsn1-table a { color: #0f172a !important; text-decoration: none !important; }
            .mtsn1-bar-mini-bg { display: none !important; }

            body.mtsn1-hide-details-on-print #mtsn1-detail-card {
                display: none !important;
            }
            body.mtsn1-hide-charts-on-print .mtsn1-charts-grid {
                display: none !important;
            }
            body.mtsn1-hide-ttd-on-print #mtsn1-ttd-block {
                display: none !important;
            }

            /* Blok Penutup & Tanda Tangan Resmi (Menyatu Utuh - TTD Tidak Pernah Sendirian di Halaman Baru) */
            #mtsn1-ttd-block {
                margin-top: 14px !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
            .print-closing-text {
                font-size: 9pt !important;
                line-height: 1.55 !important;
                color: #1e293b !important;
                text-align: justify !important;
                margin: 0 0 14px 0 !important;
                text-indent: 24px !important;
            }
            .print-ttd-block {
                margin-top: 6px;
                display: grid !important;
                grid-template-columns: 1fr 1fr;
                gap: 30px;
                break-inside: avoid;
                page-break-inside: avoid;
                font-size: 9.5pt;
                color: #0f172a;
            }
            .print-ttd-col {
                text-align: center;
                line-height: 1.4;
            }
            .print-ttd-space {
                height: 54px;
            }
            .print-ttd-name {
                font-weight: 800;
                text-decoration: underline;
            }
            .print-ttd-nip {
                font-size: 8.5pt;
                color: #334155;
            }
        }
    </style>

    <div class="mtsn1-rekap-wrap">

        <!-- KOP SURAT RESMI (Tampil Otomatis Saat Cetak / Print A4) -->
        <div class="mtsn1-print-only">
            <header class="official-kop">
                <img src="<?php echo esc_url( $logo_url ); ?>" alt="Logo MTsN 1 Blitar" onerror="this.style.display='none';">
                <div class="official-kop-text">
                    <h4>Kementerian Agama Republik Indonesia</h4>
                    <h3>Kantor Kementerian Agama Kabupaten Blitar</h3>
                    <h2>Madrasah Tsanawiyah Negeri 1 Blitar</h2>
                    <p><?php echo esc_html( $madrasah_alamat ); ?> &bull; Website: mtsn1blitar.sch.id</p>
                </div>
            </header>
            <div class="print-report-header">
                <h2>LAPORAN REKAPITULASI PUBLIKASI <?php echo esc_html( $data['ptype_label'] ); ?></h2>
                <p>
                    Periode: <strong><?php echo esc_html( $data['period_title'] ); ?></strong>
                    <?php if ( '' !== $data['penulis'] ) : ?>
                        &bull; Penulis: <strong><?php echo esc_html( $data['penulis'] ); ?></strong>
                    <?php endif; ?>
                    &bull; Tanggal Cetak: <?php echo esc_html( $today_indo ); ?>
                </p>
            </div>
        </div>

        <!-- HEADER HERO (Layar Admin) -->
        <div class="mtsn1-rekap-hero no-print">
            <div>
                <h1>
                    <span class="dashicons dashicons-chart-bar" style="font-size:24px;width:24px;height:24px;"></span>
                    Rekapitulasi &amp; Grafik Publikasi Berita
                </h1>
                <p>
                    Menampilkan laporan <strong><?php echo esc_html( ucwords( strtolower( $data['ptype_label'] ) ) ); ?></strong> &mdash;
                    Periode <strong><?php echo esc_html( $data['period_short'] ); ?></strong>
                    <?php if ( '' !== $data['penulis'] ) : ?>
                        (Penulis: <?php echo esc_html( $data['penulis'] ); ?>)
                    <?php endif; ?>
                </p>
            </div>
            <div class="mtsn1-hero-actions">
                <button type="button" id="mtsn1BtnPrint" class="mtsn1-btn mtsn1-btn-print">
                    <span class="dashicons dashicons-printer"></span>
                    Cetak Laporan (A4 / PDF)
                </button>
                <a href="<?php echo esc_url( $export_url ); ?>" class="mtsn1-btn mtsn1-btn-excel">
                    <span class="dashicons dashicons-media-spreadsheet"></span>
                    Export Excel (.xls)
                </a>
            </div>
        </div>

        <!-- PANEL FILTER PERIODE & PENGATURAN CETAK -->
        <div class="mtsn1-filter-card no-print">
            <form method="get" action="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" id="mtsn1RekapFilterForm">
                <input type="hidden" name="page" value="mtsn1-rekap-berita">
                <div class="mtsn1-filter-grid">

                    <div class="mtsn1-field">
                        <label for="f_ptype">Jenis Konten</label>
                        <select name="ptype" id="f_ptype" onchange="this.form.submit()">
                            <option value="post" <?php selected( $data['ptype'], 'post' ); ?>>Berita Madrasah (Posts)</option>
                            <option value="blog" <?php selected( $data['ptype'], 'blog' ); ?>>Artikel &amp; Opini Guru (Blog)</option>
                            <option value="all" <?php selected( $data['ptype'], 'all' ); ?>>Gabungan (Berita + Blog)</option>
                        </select>
                    </div>

                    <div class="mtsn1-field">
                        <label for="f_mode">Periode Rekap</label>
                        <select name="mode" id="f_mode" onchange="mtsn1TogglePeriodFields()">
                            <option value="bulanan" <?php selected( $data['mode'], 'bulanan' ); ?>>Per Bulan</option>
                            <option value="tahunan" <?php selected( $data['mode'], 'tahunan' ); ?>>Per Tahun (Jan–Des)</option>
                            <option value="semua" <?php selected( $data['mode'], 'semua' ); ?>>Semua Tahun (Lintas Tahun)</option>
                        </select>
                    </div>

                    <div class="mtsn1-field" id="wrap_tahun" style="<?php echo ( 'semua' === $data['mode'] ) ? 'display:none;' : ''; ?>">
                        <label for="f_tahun">Tahun</label>
                        <select name="tahun" id="f_tahun">
                            <?php foreach ( $data['available_years'] as $yr ) : ?>
                                <option value="<?php echo esc_attr( $yr ); ?>" <?php selected( $data['tahun'], $yr ); ?>><?php echo esc_html( $yr ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mtsn1-field" id="wrap_bulan" style="<?php echo ( 'bulanan' !== $data['mode'] ) ? 'display:none;' : ''; ?>">
                        <label for="f_bulan">Bulan</label>
                        <select name="bulan" id="f_bulan">
                            <?php foreach ( $months_id as $m_num => $m_name ) : ?>
                                <option value="<?php echo esc_attr( $m_num ); ?>" <?php selected( $data['bulan'], $m_num ); ?>><?php echo esc_html( $m_name ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php if ( 'all' !== $data['ptype'] && ! empty( $categories ) ) : ?>
                        <div class="mtsn1-field">
                            <label for="f_kat"><?php echo ( 'blog' === $data['ptype'] ) ? 'Rubrik' : 'Kategori'; ?></label>
                            <select name="kat" id="f_kat">
                                <option value="0">Semua Kategori</option>
                                <?php foreach ( $categories as $c ) : ?>
                                    <option value="<?php echo esc_attr( $c->term_id ); ?>" <?php selected( $data['kat'], (int) $c->term_id ); ?>>
                                        <?php echo esc_html( $c->name ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="mtsn1-field">
                        <label for="f_penulis">Penulis / Redaksi</label>
                        <select name="penulis" id="f_penulis">
                            <option value="">Semua Penulis</option>
                            <?php foreach ( $data['author_options'] as $auth_opt ) : ?>
                                <option value="<?php echo esc_attr( $auth_opt ); ?>" <?php selected( $data['penulis'], $auth_opt ); ?>>
                                    <?php echo esc_html( $auth_opt ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mtsn1-field" style="min-width:auto; flex-direction:row; align-items:center; gap:8px;">
                        <button type="submit" class="mtsn1-btn mtsn1-btn-primary">
                            <span class="dashicons dashicons-filter"></span> Tampilkan
                        </button>
                        <a href="<?php echo esc_url( admin_url( 'edit.php?page=mtsn1-rekap-berita' ) ); ?>" class="mtsn1-btn mtsn1-btn-ghost">
                            Reset
                        </a>
                    </div>
                </div>
            </form>

            <!-- Opsi Tampilan Cetak & Pengaturan Tanda Tangan -->
            <div class="mtsn1-print-options">
                <div style="display:flex; flex-wrap:wrap; gap:16px; align-items:center;">
                    <span style="font-weight:800; color:#0f172a;">Opsi Cetak:</span>
                    <label>
                        <input type="checkbox" id="optPrintCharts" checked> Sertakan Grafik
                    </label>
                    <label>
                        <input type="checkbox" id="optPrintDetails" checked> Sertakan Daftar Rincian Berita
                    </label>
                    <label>
                        <input type="checkbox" id="optPrintTTD" checked> Sertakan Blok Tanda Tangan
                    </label>
                </div>
                <button type="button" id="mtsn1ToggleTtdBtn" class="mtsn1-btn mtsn1-btn-ghost" style="padding:5px 11px; font-size:12px;">
                    <span class="dashicons dashicons-edit"></span> Atur Nama Pejabat TTD
                </button>
            </div>

            <div class="mtsn1-ttd-config" id="mtsn1TtdConfig">
                <div class="mtsn1-ttd-config-grid">
                    <div class="mtsn1-field">
                        <label for="ttd_kepala_jab">Jabatan Kolom Kiri</label>
                        <input type="text" id="ttd_kepala_jab" value="Kepala MTsN 1 Blitar">
                    </div>
                    <div class="mtsn1-field">
                        <label for="ttd_kepala_nama">Nama Pejabat Kiri</label>
                        <input type="text" id="ttd_kepala_nama" value="<?php echo esc_attr( $kepala_nama ); ?>">
                    </div>
                    <div class="mtsn1-field">
                        <label for="ttd_kepala_nip">NIP Pejabat Kiri</label>
                        <input type="text" id="ttd_kepala_nip" placeholder="NIP. 19xxxxxxxxxxxxxx" value="">
                    </div>
                    <div class="mtsn1-field">
                        <label for="ttd_humas_jab">Jabatan Kolom Kanan</label>
                        <input type="text" id="ttd_humas_jab" value="Koordinator Humas / Admin Web">
                    </div>
                    <div class="mtsn1-field">
                        <label for="ttd_humas_nama">Nama Pejabat Kanan</label>
                        <input type="text" id="ttd_humas_nama" value="Tim Humas MTsN 1 Blitar">
                    </div>
                    <div class="mtsn1-field">
                        <label for="ttd_humas_nip">NIP Pejabat Kanan</label>
                        <input type="text" id="ttd_humas_nip" placeholder="NIP. 19xxxxxxxxxxxxxx" value="">
                    </div>
                </div>
            </div>
        </div>

        <!-- 4 KARTU STATISTIK RINGKASAN (KPI) -->
        <div class="mtsn1-kpi-grid">
            <div class="mtsn1-kpi-card" style="--kpi-accent:#059669;">
                <div class="mtsn1-kpi-label">Total Publikasi Terbit</div>
                <div class="mtsn1-kpi-val"><?php echo esc_html( number_format_i18n( $data['total_posts'] ) ); ?></div>
                <div class="mtsn1-kpi-sub">Periode <?php echo esc_html( $data['period_short'] ); ?></div>
            </div>
            <div class="mtsn1-kpi-card" style="--kpi-accent:#d97706;">
                <div class="mtsn1-kpi-label">Total Pembaca (Views)</div>
                <div class="mtsn1-kpi-val"><?php echo esc_html( number_format_i18n( $data['total_views'] ) ); ?></div>
                <div class="mtsn1-kpi-sub">Akumulasi pembaca seluruh artikel</div>
            </div>
            <div class="mtsn1-kpi-card" style="--kpi-accent:#2563eb;">
                <div class="mtsn1-kpi-label">Rata-rata Pembaca</div>
                <div class="mtsn1-kpi-val"><?php echo esc_html( number_format_i18n( $data['avg_views'] ) ); ?></div>
                <div class="mtsn1-kpi-sub">Pembaca per berita terbit</div>
            </div>
            <div class="mtsn1-kpi-card" style="--kpi-accent:#7c3aed;">
                <div class="mtsn1-kpi-label">Penulis Teraktif</div>
                <div class="mtsn1-kpi-val" style="font-size:18px; padding-top:4px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="<?php echo esc_attr( $data['top_author_name'] ); ?>">
                    <?php echo esc_html( $data['top_author_name'] ); ?>
                </div>
                <div class="mtsn1-kpi-sub"><?php echo esc_html( $data['top_author_count'] ); ?> publikasi pada periode ini</div>
            </div>
        </div>

        <!-- GRAFIK VISUALISASI -->
        <div class="mtsn1-charts-grid">
            <!-- Grafik Utama: Tren Publikasi & Pembaca -->
            <div class="mtsn1-card">
                <div class="mtsn1-card-head">
                    <h2 class="mtsn1-card-title">
                        <span class="dot"></span>
                        <?php
                        if ( 'tahunan' === $data['mode'] ) {
                            echo 'Grafik Publikasi Per Bulan (' . esc_html( $data['tahun'] ) . ')';
                        } elseif ( 'bulanan' === $data['mode'] ) {
                            echo 'Grafik Sebaran Mingguan (' . esc_html( $data['period_short'] ) . ')';
                        } else {
                            echo 'Grafik Perbandingan Publikasi Antar Tahun';
                        }
                        ?>
                    </h2>
                    <div class="mtsn1-pill-group no-print">
                        <button type="button" class="mtsn1-pill-btn active" data-chart-type="bar">Batang</button>
                        <button type="button" class="mtsn1-pill-btn" data-chart-type="line">Garis</button>
                    </div>
                </div>
                <div class="mtsn1-chart-box">
                    <canvas id="mtsn1MainChart"></canvas>
                    <img id="mtsn1MainChartImg" class="mtsn1-chart-print-img" alt="Grafik Publikasi Berita">
                </div>
            </div>

            <!-- Grafik Samping: Kontribusi Penulis -->
            <div class="mtsn1-card">
                <div class="mtsn1-card-head">
                    <h2 class="mtsn1-card-title">
                        <span class="dot" style="background:#d97706;"></span>
                        Kontribusi Penulis (Top 8)
                    </h2>
                </div>
                <div class="mtsn1-chart-box">
                    <canvas id="mtsn1AuthorChart"></canvas>
                    <img id="mtsn1AuthorChartImg" class="mtsn1-chart-print-img" alt="Grafik Kontribusi Penulis">
                </div>
            </div>
        </div>

        <!-- TABEL 1: RINGKASAN PER PERIODE -->
        <div class="mtsn1-card">
            <div class="mtsn1-card-head">
                <h2 class="mtsn1-card-title">
                    <span class="dot" style="background:#2563eb;"></span>
                    <?php
                    if ( 'tahunan' === $data['mode'] ) {
                        echo 'Rekapitulasi Bulanan Tahun ' . esc_html( $data['tahun'] );
                    } elseif ( 'bulanan' === $data['mode'] ) {
                        echo 'Rekapitulasi Mingguan ' . esc_html( $data['period_short'] );
                    } else {
                        echo 'Rekapitulasi Publikasi Per Tahun';
                    }
                    ?>
                </h2>
                <span class="no-print" style="font-size:12px; color:#64748b;">
                    <?php echo ( 'bulanan' !== $data['mode'] ) ? 'Klik nama periode untuk melihat rincian lebih spesifik' : 'Sebaran mingguan bulan terpilih'; ?>
                </span>
            </div>
            <div class="mtsn1-table-wrap">
                <table class="mtsn1-table">
                    <thead>
                        <tr>
                            <th style="width:45px; text-align:center;">No</th>
                            <th>Periode</th>
                            <th style="text-align:right;">Jumlah Terbit</th>
                            <th style="width:170px;">Proporsi</th>
                            <th style="text-align:right;">Total Pembaca</th>
                            <th style="text-align:right;">Rata-rata Pembaca</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no_sum = 1;
                        foreach ( $data['summary_table'] as $st ) :
                            $pct = $data['total_posts'] > 0 ? round( ( $st['count'] / $data['total_posts'] ) * 100, 1 ) : 0;
                            $avg = $st['count'] > 0 ? (int) round( $st['views'] / $st['count'] ) : 0;
                        ?>
                            <tr>
                                <td style="text-align:center; color:#64748b;"><?php echo $no_sum++; ?></td>
                                <td style="font-weight:700;">
                                    <?php if ( ! empty( $st['link'] ) ) : ?>
                                        <a href="<?php echo esc_url( $st['link'] ); ?>" style="color:#047857; text-decoration:none;">
                                            <?php echo esc_html( $st['label'] ); ?>
                                        </a>
                                    <?php else : ?>
                                        <?php echo esc_html( $st['label'] ); ?>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align:right; font-weight:800;"><?php echo esc_html( number_format_i18n( $st['count'] ) ); ?></td>
                                <td>
                                    <span class="mtsn1-bar-mini-bg">
                                        <span class="mtsn1-bar-mini-fill" style="width:<?php echo esc_attr( min( 100, $pct ) ); ?>%;"></span>
                                    </span>
                                    <span style="font-size:12px; color:#475569; font-weight:600;"><?php echo esc_html( $pct ); ?>%</span>
                                </td>
                                <td style="text-align:right; font-weight:600;"><?php echo esc_html( number_format_i18n( $st['views'] ) ); ?></td>
                                <td style="text-align:right; color:#475569;"><?php echo esc_html( number_format_i18n( $avg ) ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2" style="text-align:center;">TOTAL KESELURUHAN</td>
                            <td style="text-align:right;"><?php echo esc_html( number_format_i18n( $data['total_posts'] ) ); ?></td>
                            <td>100%</td>
                            <td style="text-align:right;"><?php echo esc_html( number_format_i18n( $data['total_views'] ) ); ?></td>
                            <td style="text-align:right;"><?php echo esc_html( number_format_i18n( $data['avg_views'] ) ); ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- TABEL 2: DAFTAR RINCIAN BERITA -->
        <div class="mtsn1-card <?php echo ( count( $data['summary_table'] ) >= 6 ) ? 'mtsn1-page-break-detail' : ''; ?>" id="mtsn1-detail-card">
            <div class="mtsn1-card-head">
                <h2 class="mtsn1-card-title">
                    <span class="dot" style="background:#059669;"></span>
                    Daftar Rincian Publikasi (<?php echo esc_html( number_format_i18n( $data['total_posts'] ) ); ?> Item)
                </h2>
                <div class="no-print" style="display:flex; align-items:center; gap:8px;">
                    <input type="text" id="mtsn1DetailSearch" placeholder="Cari cepat judul / penulis..." style="height:32px; padding:0 10px; border-radius:8px; border:1px solid #cbd5e1; font-size:12.5px; width:220px;">
                </div>
            </div>

            <?php if ( ! empty( $data['rows'] ) ) : ?>
                <div class="mtsn1-table-wrap">
                    <table class="mtsn1-table" id="mtsn1DetailTable">
                        <thead>
                            <tr>
                                <th style="width:42px; text-align:center;">No</th>
                                <th style="width:128px;">Tanggal Terbit</th>
                                <th>Judul Berita / Artikel</th>
                                <th style="width:125px;">Kategori</th>
                                <th style="width:165px;">Penulis / Redaksi</th>
                                <th style="width:92px; text-align:right;">Dibaca</th>
                                <th class="col-aksi" style="width:92px; text-align:center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            foreach ( $data['rows'] as $row ) :
                                $is_blog_row = ( 'blog' === $row['post_type'] );
                                $print_single = add_query_arg( 'print', 'berita', $row['permalink'] );
                            ?>
                                <tr class="mtsn1-detail-row" data-search="<?php echo esc_attr( strtolower( $row['title'] . ' ' . $row['author'] . ' ' . $row['category'] ) ); ?>">
                                    <td style="text-align:center; color:#64748b;"><?php echo $no++; ?></td>
                                    <td style="white-space:nowrap; font-size:12.5px; color:#334155;"><?php echo esc_html( $row['date_fmt'] ); ?></td>
                                    <td style="font-weight:700; line-height:1.35;">
                                        <a href="<?php echo esc_url( $row['permalink'] ); ?>" target="_blank" style="color:#0f172a; text-decoration:none;">
                                            <?php echo esc_html( $row['title'] ); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="mtsn1-badge <?php echo $is_blog_row ? 'mtsn1-badge-blog' : ''; ?>">
                                            <?php echo esc_html( $row['category'] ); ?>
                                        </span>
                                    </td>
                                    <td style="font-size:12.5px; color:#334155;"><?php echo esc_html( $row['author'] ); ?></td>
                                    <td style="text-align:right;">
                                        <span class="mtsn1-views-pill"><?php echo esc_html( number_format_i18n( $row['views'] ) ); ?></span>
                                    </td>
                                    <td class="col-aksi" style="text-align:center; white-space:nowrap;">
                                        <?php if ( ! $is_blog_row ) : ?>
                                            <a href="<?php echo esc_url( $print_single ); ?>" target="_blank" title="Cetak Berita A4" style="color:#047857; text-decoration:none; margin-right:6px;">
                                                <span class="dashicons dashicons-printer" style="font-size:16px;"></span>
                                            </a>
                                        <?php endif; ?>
                                        <a href="<?php echo esc_url( $row['edit_link'] ); ?>" title="Edit Postingan" style="color:#475569; text-decoration:none;">
                                            <span class="dashicons dashicons-edit" style="font-size:16px;"></span>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else : ?>
                <div style="text-align:center; padding:36px 16px; color:#64748b;">
                    <span class="dashicons dashicons-media-text" style="font-size:36px; width:36px; height:36px; color:#cbd5e1; margin-bottom:8px;"></span>
                    <p style="margin:0; font-weight:700; color:#334155;">Belum ada publikasi pada periode atau filter yang dipilih.</p>
                    <p style="margin:4px 0 0 0; font-size:12.5px;">Silakan ubah filter bulan, tahun, atau penulis di bagian atas.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- BLOK PENUTUP & TANDA TANGAN RESMI (Menyatu Utuh Saat Cetak A4) -->
        <div class="mtsn1-print-only" id="mtsn1-ttd-block">
            <p class="print-closing-text">
                Demikian laporan rekapitulasi publikasi <strong><?php echo esc_html( strtolower( $data['ptype_label'] ) ); ?></strong>
                Madrasah Tsanawiyah Negeri 1 Blitar periode <strong><?php echo esc_html( $data['period_short'] ); ?></strong>
                dengan total <strong><?php echo esc_html( number_format_i18n( $data['total_posts'] ) ); ?> publikasi</strong>
                dan akumulasi <strong><?php echo esc_html( number_format_i18n( $data['total_views'] ) ); ?> pembaca</strong>
                ini disusun dengan sebenar-benarnya sebagai bahan evaluasi, dokumentasi arsip, serta pertanggungjawaban kegiatan kehumasan madrasah.
                Atas perhatian dan kerja sama seluruh pihak, disampaikan terima kasih.
            </p>
            <div class="print-ttd-block">
                <div class="print-ttd-col">
                    <div>Mengetahui,</div>
                    <div id="printTtdKepalaJab">Kepala MTsN 1 Blitar</div>
                    <div class="print-ttd-space"></div>
                    <div class="print-ttd-name" id="printTtdKepalaNama"><?php echo esc_html( $kepala_nama ); ?></div>
                    <div class="print-ttd-nip" id="printTtdKepalaNip"></div>
                </div>
                <div class="print-ttd-col">
                    <div>Blitar, <?php echo esc_html( $today_indo ); ?></div>
                    <div id="printTtdHumasJab">Koordinator Humas / Admin Web</div>
                    <div class="print-ttd-space"></div>
                    <div class="print-ttd-name" id="printTtdHumasNama">Tim Humas MTsN 1 Blitar</div>
                    <div class="print-ttd-nip" id="printTtdHumasNip"></div>
                </div>
            </div>
        </div>

    </div>

    <script>
    function mtsn1TogglePeriodFields() {
        var mode = document.getElementById('f_mode').value;
        var wrapTahun = document.getElementById('wrap_tahun');
        var wrapBulan = document.getElementById('wrap_bulan');
        if (wrapTahun) wrapTahun.style.display = (mode === 'semua') ? 'none' : 'flex';
        if (wrapBulan) wrapBulan.style.display = (mode === 'bulanan') ? 'flex' : 'none';
    }

    document.addEventListener('DOMContentLoaded', function() {
        // 1. Live Search Tabel Rincian (Toleran Spasi: "nina nuraini" tetap cocok dengan "Nina Nur Aini")
        var searchInput = document.getElementById('mtsn1DetailSearch');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                var q = this.value.toLowerCase().trim();
                var qNoSpace = q.replace(/\s+/g, '');
                document.querySelectorAll('#mtsn1DetailTable .mtsn1-detail-row').forEach(function(tr) {
                    var hay = tr.getAttribute('data-search') || '';
                    var hayNoSpace = hay.replace(/\s+/g, '');
                    var matched = (hay.indexOf(q) !== -1) || (qNoSpace !== '' && hayNoSpace.indexOf(qNoSpace) !== -1);
                    tr.style.display = matched ? '' : 'none';
                });
            });
        }

        // 2. Toggle & Simpan Pengaturan Nama Pejabat TTD (localStorage)
        var toggleTtdBtn = document.getElementById('mtsn1ToggleTtdBtn');
        var ttdConfig    = document.getElementById('mtsn1TtdConfig');
        if (toggleTtdBtn && ttdConfig) {
            toggleTtdBtn.addEventListener('click', function() {
                ttdConfig.classList.toggle('open');
            });
        }

        var ttdMap = [
            { input: 'ttd_kepala_jab',  target: 'printTtdKepalaJab',  key: 'mtsn1_rekap_kepala_jab'  },
            { input: 'ttd_kepala_nama', target: 'printTtdKepalaNama', key: 'mtsn1_rekap_kepala_nama' },
            { input: 'ttd_kepala_nip',  target: 'printTtdKepalaNip',  key: 'mtsn1_rekap_kepala_nip'  },
            { input: 'ttd_humas_jab',   target: 'printTtdHumasJab',   key: 'mtsn1_rekap_humas_jab'   },
            { input: 'ttd_humas_nama',  target: 'printTtdHumasNama',  key: 'mtsn1_rekap_humas_nama'  },
            { input: 'ttd_humas_nip',   target: 'printTtdHumasNip',   key: 'mtsn1_rekap_humas_nip'   }
        ];

        ttdMap.forEach(function(item) {
            var inp = document.getElementById(item.input);
            var tgt = document.getElementById(item.target);
            if (!inp || !tgt) return;
            try {
                var saved = localStorage.getItem(item.key);
                if (saved !== null) {
                    inp.value = saved;
                }
            } catch (e) {}
            tgt.textContent = inp.value;
            inp.addEventListener('input', function() {
                tgt.textContent = inp.value;
                try { localStorage.setItem(item.key, inp.value); } catch (e) {}
            });
        });

        // 3. Opsi Checkbox Cetak
        var optCharts  = document.getElementById('optPrintCharts');
        var optDetails = document.getElementById('optPrintDetails');
        var optTTD     = document.getElementById('optPrintTTD');

        function syncPrintClasses() {
            document.body.classList.toggle('mtsn1-hide-charts-on-print', optCharts && !optCharts.checked);
            document.body.classList.toggle('mtsn1-hide-details-on-print', optDetails && !optDetails.checked);
            document.body.classList.toggle('mtsn1-hide-ttd-on-print', optTTD && !optTTD.checked);
        }
        [optCharts, optDetails, optTTD].forEach(function(cb) {
            if (cb) cb.addEventListener('change', syncPrintClasses);
        });
        syncPrintClasses();

        // 4. Inisialisasi Chart.js
        var mainLabels   = <?php echo wp_json_encode( $data['chart_labels'] ); ?>;
        var mainCounts   = <?php echo wp_json_encode( $data['chart_counts'] ); ?>;
        var mainViews    = <?php echo wp_json_encode( $data['chart_views'] ); ?>;
        var authorLabels = <?php echo wp_json_encode( $author_chart_names ); ?>;
        var authorVals   = <?php echo wp_json_encode( $author_chart_vals ); ?>;

        var mainChartInstance   = null;
        var authorChartInstance = null;

        // Plugin ringan untuk menampilkan angka nilai tepat di ujung batang grafik (sangat jelas saat cetak A4)
        var mtsn1BarValuePlugin = {
            id: 'mtsn1BarValuePlugin',
            afterDatasetsDraw: function(chart) {
                var ctx = chart.ctx;
                var isHorizontal = chart.options.indexAxis === 'y';
                var meta = chart.getDatasetMeta(0);
                if (!meta || !meta.data) return;
                ctx.save();
                ctx.font = 'bold 11.5px -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif';
                ctx.fillStyle = '#0f172a';
                meta.data.forEach(function(bar, i) {
                    var val = chart.data.datasets[0].data[i];
                    if (val === null || val === undefined || val === 0) return;
                    if (isHorizontal) {
                        ctx.textAlign = 'left';
                        ctx.textBaseline = 'middle';
                        ctx.fillText(String(val), bar.x + 6, bar.y);
                    } else if (chart.config.type === 'bar') {
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'bottom';
                        ctx.fillText(String(val), bar.x, bar.y - 4);
                    }
                });
                ctx.restore();
            }
        };

        function buildMainChart(type) {
            var ctx = document.getElementById('mtsn1MainChart');
            if (!ctx || typeof Chart === 'undefined') return;
            if (mainChartInstance) {
                mainChartInstance.destroy();
            }

            mainChartInstance = new Chart(ctx, {
                type: type,
                plugins: [mtsn1BarValuePlugin],
                data: {
                    labels: mainLabels,
                    datasets: [
                        {
                            label: 'Jumlah Berita / Artikel',
                            data: mainCounts,
                            backgroundColor: type === 'bar' ? 'rgba(5, 150, 105, 0.85)' : 'rgba(5, 150, 105, 0.16)',
                            borderColor: '#047857',
                            borderWidth: 2,
                            borderRadius: type === 'bar' ? 6 : 0,
                            fill: type === 'line',
                            tension: 0.32,
                            yAxisID: 'y'
                        },
                        {
                            label: 'Total Pembaca (Views)',
                            data: mainViews,
                            type: 'line',
                            backgroundColor: 'rgba(217, 119, 6, 0.12)',
                            borderColor: '#d97706',
                            borderWidth: 2,
                            pointRadius: 3.5,
                            pointBackgroundColor: '#d97706',
                            tension: 0.3,
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 400 },
                    interaction: { mode: 'index', intersect: false },
                    layout: { padding: { top: 10 } },
                    plugins: {
                        legend: { position: 'top', labels: { usePointStyle: true, boxWidth: 8, font: { size: 11.5, weight: 'bold' }, color: '#0f172a' } },
                        tooltip: { padding: 10 }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { font: { size: 11.5, weight: '700' }, color: '#1e293b' } },
                        y: {
                            type: 'linear',
                            position: 'left',
                            beginAtZero: true,
                            grace: '15%',
                            ticks: { precision: 0, font: { size: 11 }, color: '#334155' },
                            title: { display: true, text: 'Jumlah Publikasi', font: { size: 11, weight: 'bold' }, color: '#047857' }
                        },
                        y1: {
                            type: 'linear',
                            position: 'right',
                            beginAtZero: true,
                            grid: { drawOnChartArea: false },
                            ticks: { precision: 0, font: { size: 11 }, color: '#334155' },
                            title: { display: true, text: 'Pembaca (Views)', font: { size: 11, weight: 'bold' }, color: '#b45309' }
                        }
                    }
                }
            });
        }

        function buildAuthorChart() {
            var ctx = document.getElementById('mtsn1AuthorChart');
            if (!ctx || typeof Chart === 'undefined') return;
            if (!authorLabels.length) {
                ctx.parentElement.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:#94a3b8;font-size:12.5px;">Belum ada data penulis pada periode ini.</div>';
                return;
            }
            authorChartInstance = new Chart(ctx, {
                type: 'bar',
                plugins: [mtsn1BarValuePlugin],
                data: {
                    labels: authorLabels,
                    datasets: [{
                        label: 'Jumlah Publikasi',
                        data: authorVals,
                        backgroundColor: [
                            '#047857', '#059669', '#10b981', '#d97706',
                            '#f59e0b', '#2563eb', '#3b82f6', '#7c3aed'
                        ],
                        borderRadius: 6,
                        maxBarThickness: 28
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 400 },
                    layout: { padding: { right: 26 } },
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: { beginAtZero: true, grace: '15%', ticks: { precision: 0, font: { size: 11 }, color: '#334155' } },
                        y: { grid: { display: false }, ticks: { font: { size: 12, weight: '700' }, color: '#0f172a' } }
                    }
                }
            });
        }

        function initChartsWhenReady() {
            if (typeof Chart === 'undefined') {
                setTimeout(initChartsWhenReady, 150);
                return;
            }
            buildMainChart('bar');
            buildAuthorChart();
        }
        initChartsWhenReady();

        // Toggle Batang / Garis
        document.querySelectorAll('.mtsn1-pill-btn[data-chart-type]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.mtsn1-pill-btn[data-chart-type]').forEach(function(b) { b.classList.remove('active'); });
                this.classList.add('active');
                buildMainChart(this.getAttribute('data-chart-type'));
            });
        });

        // 5. Konversi Canvas Grafik ke Gambar Tajam Sebelum Print agar Tercetak 100% Rapi
        function prepareChartsForPrint() {
            syncPrintClasses();
            var mainCanvas   = document.getElementById('mtsn1MainChart');
            var mainImg      = document.getElementById('mtsn1MainChartImg');
            var authorCanvas = document.getElementById('mtsn1AuthorChart');
            var authorImg    = document.getElementById('mtsn1AuthorChartImg');

            if (mainCanvas && mainImg && mainChartInstance) {
                mainImg.src = mainChartInstance.toBase64Image('image/png', 1);
            }
            if (authorCanvas && authorImg && authorChartInstance) {
                authorImg.src = authorChartInstance.toBase64Image('image/png', 1);
            }
        }

        window.addEventListener('beforeprint', prepareChartsForPrint);

        var printBtn = document.getElementById('mtsn1BtnPrint');
        if (printBtn) {
            printBtn.addEventListener('click', function() {
                prepareChartsForPrint();
                setTimeout(function() {
                    window.print();
                }, 120);
            });
        }
    });
    </script>
    <?php
}
