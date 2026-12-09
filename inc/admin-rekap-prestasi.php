<?php
/**
 * MTsN 1 Blitar - Modul Submenu Admin "Rekap Prestasi"
 *
 * Menambahkan submenu "Rekap Prestasi" di bawah menu Prestasi (edit.php?post_type=prestasi).
 * Fitur:
 * - Filter Per Bulan, Per Tahun (Jan–Des), atau Semua Tahun (Lintas Tahun)
 * - Filter Tingkat Kejuaraan (Internasional, Nasional, Provinsi, Kab/Kota, Kecamatan)
 * - Filter Peringkat / Medali (Juara Umum, Juara 1/Emas, Juara 2/Perak, Juara 3/Perunggu, Harapan, Finalis/Lainnya)
 * - 4 Kartu Ringkasan KPI Prestasi
 * - 3 Diagram / Grafik Interaktif (Chart.js): Tren Capaian, Diagram Donat Tingkat Kejuaraan, Diagram Batang Peringkat
 * - Tabel Ringkasan Periode (rincian tiap tingkat + persentase) & Daftar Rincian Prestasi + Pencarian Toleran Spasi
 * - Cetak Laporan Resmi Format A4 (Kop Surat Kemenag RI MTsN 1 Blitar + Diagram Tajam + Running Footer & No. Halaman + Paragraf Penutup Menyatu dengan Blok TTD 2 Kolom)
 * - Export Data ke Microsoft Excel (.xls)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 1. Daftarkan Submenu "Rekap Prestasi" di Bawah Menu Induk "Prestasi"
 */
add_action( 'admin_menu', 'mtsn1_register_rekap_prestasi_submenu', 20 );
function mtsn1_register_rekap_prestasi_submenu() {
    add_submenu_page(
        'edit.php?post_type=prestasi',
        'Rekapitulasi & Diagram Prestasi - MTsN 1 Blitar',
        'Rekap Prestasi',
        'edit_posts',
        'mtsn1-rekap-prestasi',
        'mtsn1_render_admin_rekap_prestasi_page'
    );
}

/**
 * 2. Muat Chart.js Khusus di Halaman Rekap Prestasi
 */
add_action( 'admin_enqueue_scripts', 'mtsn1_rekap_prestasi_enqueue_assets' );
function mtsn1_rekap_prestasi_enqueue_assets( $hook ) {
    if ( 'prestasi_page_mtsn1-rekap-prestasi' !== $hook ) {
        return;
    }
    wp_enqueue_script(
        'mtsn1-chartjs-prestasi',
        'https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js',
        array(),
        '4.4.4',
        true
    );
}

/**
 * Helper: Daftar Nama Bulan Bahasa Indonesia
 */
function mtsn1_rekap_pres_months_id() {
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

function mtsn1_rekap_pres_months_short() {
    return array(
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    );
}

/**
 * Helper: Normalisasi Tingkat Kejuaraan ke 5 Kategori Utama
 */
function mtsn1_rekap_pres_normalize_tingkat( $raw_tingkat ) {
    $low = strtolower( trim( (string) $raw_tingkat ) );
    if ( strpos( $low, 'internasional' ) !== false || strpos( $low, 'international' ) !== false || strpos( $low, 'world' ) !== false ) {
        return 'Internasional';
    }
    if ( strpos( $low, 'nasional' ) !== false || strpos( $low, 'national' ) !== false ) {
        return 'Nasional';
    }
    if ( strpos( $low, 'provinsi' ) !== false || strpos( $low, 'karesidenan' ) !== false || strpos( $low, 'jatim' ) !== false || strpos( $low, 'jawa' ) !== false ) {
        return 'Provinsi';
    }
    if ( strpos( $low, 'kecamatan' ) !== false || strpos( $low, 'kec' ) !== false ) {
        return 'Kecamatan';
    }
    return 'Kab/Kota';
}

/**
 * Helper: Kelompokkan Label Peringkat ke Grup Podium Utama untuk Diagram & Filter
 */
function mtsn1_rekap_pres_peringkat_group( $peringkat_label ) {
    $low = strtolower( trim( (string) $peringkat_label ) );
    if ( strpos( $low, 'umum' ) !== false ) {
        return 'Juara Umum';
    }
    if ( strpos( $low, 'harapan' ) !== false ) {
        return 'Juara Harapan';
    }
    if ( strpos( $low, 'juara 1' ) !== false || strpos( $low, 'gold' ) !== false || strpos( $low, 'emas' ) !== false || strpos( $low, 'utama' ) !== false || strpos( $low, 'terbaik' ) !== false ) {
        return 'Juara 1 / Emas';
    }
    if ( strpos( $low, 'juara 2' ) !== false || strpos( $low, 'silver' ) !== false || strpos( $low, 'perak' ) !== false ) {
        return 'Juara 2 / Perak';
    }
    if ( strpos( $low, 'juara 3' ) !== false || strpos( $low, 'bronze' ) !== false || strpos( $low, 'perunggu' ) !== false ) {
        return 'Juara 3 / Perunggu';
    }
    return 'Finalis / Lainnya';
}

/**
 * Helper: Ambil Nama Peraih Prestasi (dengan fallback cerdas)
 */
function mtsn1_rekap_pres_get_peraih( $post_id, $title ) {
    $peraih = get_post_meta( $post_id, '_peraih', true );
    if ( empty( $peraih ) ) {
        $peraih = get_post_meta( $post_id, '_nama_siswa', true );
    }
    if ( empty( $peraih ) ) {
        $peraih = get_post_meta( $post_id, 'peraih', true );
    }
    if ( empty( $peraih ) && strpos( $title, ' - ' ) !== false ) {
        $parts = explode( ' - ', $title );
        $cand  = trim( end( $parts ) );
        if ( ! preg_match( '/\b(tahun|tingkat|blitar|kabupaten|provinsi|nasional|madrasah)\b/i', $cand ) && strlen( $cand ) >= 3 && strlen( $cand ) <= 70 ) {
            $peraih = $cand;
        }
    }
    return ! empty( $peraih ) ? trim( $peraih ) : 'Kontingen MTsN 1 Blitar';
}

/**
 * Helper: Kumpulkan & Olah Data Rekapitulasi Prestasi Sesuai Filter
 */
function mtsn1_rekap_prestasi_collect_data( $params = array() ) {
    global $wpdb;

    $months_id    = mtsn1_rekap_pres_months_id();
    $months_short = mtsn1_rekap_pres_months_short();

    // Ambil semua tahun tersedia
    $available_years = $wpdb->get_col(
        "SELECT DISTINCT YEAR(post_date) AS th
         FROM {$wpdb->posts}
         WHERE post_type = 'prestasi' AND post_status = 'publish'
         ORDER BY th DESC"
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

    $tingkat_list = array( 'Internasional', 'Nasional', 'Provinsi', 'Kab/Kota', 'Kecamatan' );
    $selected_tingkat = isset( $params['tingkat'] ) ? sanitize_text_field( wp_unslash( $params['tingkat'] ) ) : '';
    if ( '' !== $selected_tingkat && ! in_array( $selected_tingkat, $tingkat_list, true ) ) {
        $selected_tingkat = '';
    }

    $peringkat_groups = array( 'Juara Umum', 'Juara 1 / Emas', 'Juara 2 / Perak', 'Juara 3 / Perunggu', 'Juara Harapan', 'Finalis / Lainnya' );
    $selected_peringkat = isset( $params['peringkat'] ) ? sanitize_text_field( wp_unslash( $params['peringkat'] ) ) : '';
    if ( '' !== $selected_peringkat && ! in_array( $selected_peringkat, $peringkat_groups, true ) ) {
        $selected_peringkat = '';
    }

    // Query postingan prestasi
    $args = array(
        'post_type'      => 'prestasi',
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

    $query = new WP_Query( $args );
    $rows  = array();

    if ( $query->have_posts() ) {
        foreach ( $query->posts as $p ) {
            $pid   = (int) $p->ID;
            $title = get_the_title( $pid );

            $tingkat_raw = function_exists( 'mtsn1_get_tingkat_prestasi' ) ? mtsn1_get_tingkat_prestasi( $pid ) : get_post_meta( $pid, '_tingkat', true );
            $tingkat     = mtsn1_rekap_pres_normalize_tingkat( $tingkat_raw );

            if ( '' !== $selected_tingkat && $tingkat !== $selected_tingkat ) {
                continue;
            }

            $peringkat_data  = function_exists( 'mtsn1_get_peringkat_data' ) ? mtsn1_get_peringkat_data( $pid ) : array( 'label' => 'Juara', 'bg' => '#fef3c7', 'color' => '#78350f', 'border' => '#f59e0b' );
            $peringkat_label = ! empty( $peringkat_data['label'] ) ? $peringkat_data['label'] : 'Prestasi';
            $peringkat_grp   = mtsn1_rekap_pres_peringkat_group( $peringkat_label );

            if ( '' !== $selected_peringkat && $peringkat_grp !== $selected_peringkat ) {
                continue;
            }

            $peraih = mtsn1_rekap_pres_get_peraih( $pid, $title );
            $views  = function_exists( 'mtsn1_get_post_views' ) ? (int) mtsn1_get_post_views( $pid ) : 0;
            $ts     = strtotime( $p->post_date );

            $rows[] = array(
                'id'               => $pid,
                'title'            => $title,
                'permalink'        => get_permalink( $pid ),
                'edit_link'        => get_edit_post_link( $pid ),
                'date_raw'         => $p->post_date,
                'date_fmt'         => sprintf( '%02d %s %04d', (int) date( 'd', $ts ), $months_id[ (int) date( 'n', $ts ) ], (int) date( 'Y', $ts ) ),
                'year'             => (int) date( 'Y', $ts ),
                'month'            => (int) date( 'n', $ts ),
                'day'              => (int) date( 'j', $ts ),
                'peraih'           => $peraih,
                'tingkat'          => $tingkat,
                'peringkat_label'  => $peringkat_label,
                'peringkat_group'  => $peringkat_grp,
                'peringkat_style'  => $peringkat_data,
                'views'            => $views,
            );
        }
    }

    // Agregasi Tingkat & Peringkat
    $tingkat_counts = array(
        'Internasional' => 0,
        'Nasional'      => 0,
        'Provinsi'      => 0,
        'Kab/Kota'      => 0,
        'Kecamatan'     => 0,
    );
    $peringkat_counts = array(
        'Juara Umum'         => 0,
        'Juara 1 / Emas'     => 0,
        'Juara 2 / Perak'    => 0,
        'Juara 3 / Perunggu' => 0,
        'Juara Harapan'      => 0,
        'Finalis / Lainnya'  => 0,
    );

    $total_prestasi = count( $rows );
    $total_views    = 0;

    foreach ( $rows as $r ) {
        $total_views += $r['views'];
        if ( isset( $tingkat_counts[ $r['tingkat'] ] ) ) {
            $tingkat_counts[ $r['tingkat'] ]++;
        }
        if ( isset( $peringkat_counts[ $r['peringkat_group'] ] ) ) {
            $peringkat_counts[ $r['peringkat_group'] ]++;
        }
    }

    $total_unggulan = $tingkat_counts['Internasional'] + $tingkat_counts['Nasional'];
    $total_regional = $tingkat_counts['Provinsi'] + $tingkat_counts['Kab/Kota'] + $tingkat_counts['Kecamatan'];
    $total_podium1  = $peringkat_counts['Juara Umum'] + $peringkat_counts['Juara 1 / Emas'];

    // Susun Tabel Ringkasan Periode + Data Grafik Tren
    $summary_table = array();
    $chart_labels  = array();
    $chart_totals  = array();
    $chart_unggul  = array();

    $blank_bucket = function( $label, $short, $link = '' ) {
        return array(
            'label'         => $label,
            'short'         => $short,
            'link'          => $link,
            'Internasional' => 0,
            'Nasional'      => 0,
            'Provinsi'      => 0,
            'Kab/Kota'      => 0,
            'Kecamatan'     => 0,
            'total'         => 0,
            'unggulan'      => 0,
        );
    };

    if ( 'tahunan' === $mode ) {
        for ( $m = 1; $m <= 12; $m++ ) {
            $link = add_query_arg(
                array(
                    'post_type' => 'prestasi',
                    'page'      => 'mtsn1-rekap-prestasi',
                    'mode'      => 'bulanan',
                    'tahun'     => $selected_year,
                    'bulan'     => $m,
                    'tingkat'   => $selected_tingkat,
                    'peringkat' => $selected_peringkat,
                ),
                admin_url( 'edit.php' )
            );
            $summary_table[ $m ] = $blank_bucket( $months_id[ $m ], $months_short[ $m ], $link );
        }
        foreach ( $rows as $r ) {
            $m = $r['month'];
            if ( isset( $summary_table[ $m ] ) ) {
                $summary_table[ $m ]['total']++;
                $summary_table[ $m ][ $r['tingkat'] ]++;
                if ( in_array( $r['tingkat'], array( 'Internasional', 'Nasional' ), true ) ) {
                    $summary_table[ $m ]['unggulan']++;
                }
            }
        }
    } elseif ( 'bulanan' === $mode ) {
        $days_in_month = (int) date( 't', mktime( 0, 0, 0, $selected_month, 1, $selected_year ) );
        $summary_table[1] = $blank_bucket( 'Minggu 1 (Tgl 1–7)',   'Mgg 1 (1-7)' );
        $summary_table[2] = $blank_bucket( 'Minggu 2 (Tgl 8–14)',  'Mgg 2 (8-14)' );
        $summary_table[3] = $blank_bucket( 'Minggu 3 (Tgl 15–21)', 'Mgg 3 (15-21)' );
        $summary_table[4] = $blank_bucket( 'Minggu 4 (Tgl 22–28)', 'Mgg 4 (22-28)' );
        if ( $days_in_month > 28 ) {
            $summary_table[5] = $blank_bucket( 'Minggu 5 (Tgl 29–' . $days_in_month . ')', 'Mgg 5 (29-' . $days_in_month . ')' );
        }
        foreach ( $rows as $r ) {
            $wk = min( count( $summary_table ), (int) ceil( $r['day'] / 7 ) );
            $summary_table[ $wk ]['total']++;
            $summary_table[ $wk ][ $r['tingkat'] ]++;
            if ( in_array( $r['tingkat'], array( 'Internasional', 'Nasional' ), true ) ) {
                $summary_table[ $wk ]['unggulan']++;
            }
        }
    } else {
        $years_asc = $available_years;
        sort( $years_asc );
        foreach ( $years_asc as $yr ) {
            $link = add_query_arg(
                array(
                    'post_type' => 'prestasi',
                    'page'      => 'mtsn1-rekap-prestasi',
                    'mode'      => 'tahunan',
                    'tahun'     => $yr,
                    'tingkat'   => $selected_tingkat,
                    'peringkat' => $selected_peringkat,
                ),
                admin_url( 'edit.php' )
            );
            $summary_table[ $yr ] = $blank_bucket( 'Tahun ' . $yr, (string) $yr, $link );
        }
        foreach ( $rows as $r ) {
            $yr = $r['year'];
            if ( ! isset( $summary_table[ $yr ] ) ) {
                $summary_table[ $yr ] = $blank_bucket( 'Tahun ' . $yr, (string) $yr );
            }
            $summary_table[ $yr ]['total']++;
            $summary_table[ $yr ][ $r['tingkat'] ]++;
            if ( in_array( $r['tingkat'], array( 'Internasional', 'Nasional' ), true ) ) {
                $summary_table[ $yr ]['unggulan']++;
            }
        }
        ksort( $summary_table );
    }

    foreach ( $summary_table as $st ) {
        $chart_labels[] = $st['short'];
        $chart_totals[] = $st['total'];
        $chart_unggul[] = $st['unggulan'];
    }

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
        'mode'               => $mode,
        'tahun'              => $selected_year,
        'bulan'              => $selected_month,
        'tingkat'            => $selected_tingkat,
        'peringkat'          => $selected_peringkat,
        'available_years'    => $available_years,
        'tingkat_list'       => $tingkat_list,
        'peringkat_groups'   => $peringkat_groups,
        'period_title'       => $period_title,
        'period_short'       => $period_short,
        'total_prestasi'     => $total_prestasi,
        'total_unggulan'     => $total_unggulan,
        'total_regional'     => $total_regional,
        'total_podium1'      => $total_podium1,
        'total_views'        => $total_views,
        'tingkat_counts'     => $tingkat_counts,
        'peringkat_counts'   => $peringkat_counts,
        'summary_table'      => $summary_table,
        'chart_labels'       => $chart_labels,
        'chart_totals'       => $chart_totals,
        'chart_unggul'       => $chart_unggul,
        'rows'               => $rows,
    );
}

/**
 * 3. Handler Export ke Microsoft Excel (.xls)
 */
add_action( 'admin_init', 'mtsn1_handle_rekap_prestasi_export_excel' );
function mtsn1_handle_rekap_prestasi_export_excel() {
    if ( ! isset( $_GET['page'] ) || 'mtsn1-rekap-prestasi' !== $_GET['page'] ) {
        return;
    }
    if ( empty( $_GET['export_excel'] ) || '1' !== $_GET['export_excel'] ) {
        return;
    }
    if ( ! current_user_can( 'edit_posts' ) ) {
        wp_die( 'Anda tidak memiliki izin untuk mengunduh rekap ini.' );
    }
    if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'mtsn1_rekap_prestasi_excel' ) ) {
        wp_die( 'Token keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.' );
    }

    $data     = mtsn1_rekap_prestasi_collect_data( $_GET );
    $slug_per = sanitize_title( $data['mode'] . '-' . $data['period_short'] );
    $filename = 'rekap-prestasi-mtsn1-blitar-' . $slug_per . '.xls';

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
            .sec { font-size: 12pt; font-weight: bold; background: #fef3c7; color: #78350f; }
            .num { text-align: right; }
            .ctr { text-align: center; }
        </style>
    </head>
    <body>
        <table>
            <tr><td colspan="9" class="title">REKAPITULASI CAPAIAN PRESTASI &amp; KEJUARAAN &mdash; MTsN 1 BLITAR</td></tr>
            <tr><td colspan="9" class="subtitle">Periode: <?php echo esc_html( $data['period_title'] ); ?> | Dicetak: <?php echo esc_html( current_time( 'd/m/Y H:i' ) ); ?> WIB</td></tr>
            <tr><td colspan="9" style="border:none;">&nbsp;</td></tr>

            <tr><td colspan="9" class="sec">I. RINGKASAN CAPAIAN PRESTASI</td></tr>
            <tr>
                <th colspan="2">Total Prestasi</th>
                <th colspan="2">Unggulan (Int. &amp; Nas.)</th>
                <th colspan="2">Regional (Prov/Kab/Kec)</th>
                <th colspan="3">Juara Umum &amp; Juara 1 / Emas</th>
            </tr>
            <tr>
                <td colspan="2" class="ctr"><strong><?php echo (int) $data['total_prestasi']; ?></strong></td>
                <td colspan="2" class="ctr"><strong><?php echo (int) $data['total_unggulan']; ?></strong></td>
                <td colspan="2" class="ctr"><strong><?php echo (int) $data['total_regional']; ?></strong></td>
                <td colspan="3" class="ctr"><strong><?php echo (int) $data['total_podium1']; ?></strong></td>
            </tr>
            <tr><td colspan="9" style="border:none;">&nbsp;</td></tr>

            <tr><td colspan="9" class="sec">II. REKAPITULASI PER PERIODE &amp; TINGKAT KEJUARAAN</td></tr>
            <tr>
                <th>No</th>
                <th>Periode</th>
                <th>Internasional</th>
                <th>Nasional</th>
                <th>Provinsi</th>
                <th>Kab/Kota</th>
                <th>Kecamatan</th>
                <th>Total</th>
                <th>Persentase</th>
            </tr>
            <?php
            $no_s = 1;
            foreach ( $data['summary_table'] as $st ) :
                $pct = $data['total_prestasi'] > 0 ? round( ( $st['total'] / $data['total_prestasi'] ) * 100, 1 ) : 0;
            ?>
                <tr>
                    <td class="ctr"><?php echo $no_s++; ?></td>
                    <td><?php echo esc_html( $st['label'] ); ?></td>
                    <td class="num"><?php echo (int) $st['Internasional']; ?></td>
                    <td class="num"><?php echo (int) $st['Nasional']; ?></td>
                    <td class="num"><?php echo (int) $st['Provinsi']; ?></td>
                    <td class="num"><?php echo (int) $st['Kab/Kota']; ?></td>
                    <td class="num"><?php echo (int) $st['Kecamatan']; ?></td>
                    <td class="num"><strong><?php echo (int) $st['total']; ?></strong></td>
                    <td class="num"><?php echo esc_html( $pct ); ?>%</td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="2"><strong>TOTAL KESELURUHAN</strong></td>
                <td class="num"><strong><?php echo (int) $data['tingkat_counts']['Internasional']; ?></strong></td>
                <td class="num"><strong><?php echo (int) $data['tingkat_counts']['Nasional']; ?></strong></td>
                <td class="num"><strong><?php echo (int) $data['tingkat_counts']['Provinsi']; ?></strong></td>
                <td class="num"><strong><?php echo (int) $data['tingkat_counts']['Kab/Kota']; ?></strong></td>
                <td class="num"><strong><?php echo (int) $data['tingkat_counts']['Kecamatan']; ?></strong></td>
                <td class="num"><strong><?php echo (int) $data['total_prestasi']; ?></strong></td>
                <td class="num"><strong>100%</strong></td>
            </tr>
            <tr><td colspan="9" style="border:none;">&nbsp;</td></tr>

            <tr><td colspan="9" class="sec">III. DAFTAR RINCIAN PRESTASI &amp; KEJUARAAN</td></tr>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th colspan="2">Judul Kejuaraan / Prestasi</th>
                <th colspan="2">Siswa / Tim Peraih</th>
                <th>Peringkat</th>
                <th>Tingkat</th>
                <th>Tautan</th>
            </tr>
            <?php
            $no = 1;
            foreach ( $data['rows'] as $row ) :
            ?>
                <tr>
                    <td class="ctr"><?php echo $no++; ?></td>
                    <td class="ctr"><?php echo esc_html( $row['date_fmt'] ); ?></td>
                    <td colspan="2"><?php echo esc_html( $row['title'] ); ?></td>
                    <td colspan="2"><?php echo esc_html( $row['peraih'] ); ?></td>
                    <td class="ctr"><?php echo esc_html( $row['peringkat_label'] ); ?></td>
                    <td class="ctr"><?php echo esc_html( $row['tingkat'] ); ?></td>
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
 * 4. Render Halaman Admin "Rekap Prestasi"
 */
function mtsn1_render_admin_rekap_prestasi_page() {
    if ( ! current_user_can( 'edit_posts' ) ) {
        wp_die( 'Anda tidak memiliki izin mengakses halaman ini.' );
    }

    $data      = mtsn1_rekap_prestasi_collect_data( $_GET );
    $months_id = mtsn1_rekap_pres_months_id();

    // URL Export Excel
    $export_url = wp_nonce_url(
        add_query_arg(
            array(
                'post_type'    => 'prestasi',
                'page'         => 'mtsn1-rekap-prestasi',
                'mode'         => $data['mode'],
                'tahun'        => $data['tahun'],
                'bulan'        => $data['bulan'],
                'tingkat'      => $data['tingkat'],
                'peringkat'    => $data['peringkat'],
                'export_excel' => '1',
            ),
            admin_url( 'edit.php' )
        ),
        'mtsn1_rekap_prestasi_excel'
    );

    // Data Kop Surat & Tanda Tangan
    $logo_url        = home_url( '/wp-content/uploads/2024/01/ikon_mtsn1blitar.png' );
    $medsos_data     = function_exists( 'mtsn1_get_medsos' ) ? mtsn1_get_medsos() : array();
    $madrasah_alamat = ! empty( $medsos_data['alamat'] ) ? $medsos_data['alamat'] : 'Jl. Ponpes Al Kamal Kunir Wonodadi Blitar';
    $kepala_nama     = get_theme_mod( 'kepala_sekolah', 'Drs. H. SIHABBUDIN' );
    $today_indo      = sprintf( '%d %s %04d', (int) current_time( 'j' ), $months_id[ (int) current_time( 'n' ) ], (int) current_time( 'Y' ) );

    $podium1_pct = $data['total_prestasi'] > 0 ? round( ( $data['total_podium1'] / $data['total_prestasi'] ) * 100, 1 ) : 0;

    // Warna Badge Tingkat untuk Tabel
    $tingkat_badge_styles = array(
        'Internasional' => 'background:#f3e8ff;color:#581c87;border-color:#c084fc;',
        'Nasional'      => 'background:#ffe4e6;color:#9f1239;border-color:#fda4af;',
        'Provinsi'      => 'background:#dbeafe;color:#1e3a8a;border-color:#93c5fd;',
        'Kab/Kota'      => 'background:#d1fae5;color:#065f46;border-color:#6ee7b7;',
        'Kecamatan'     => 'background:#ccfbf1;color:#115e59;border-color:#5eead4;',
    );
    ?>

    <style>
        .mtsn1-rp-wrap {
            margin: 18px 20px 32px 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
            color: #0f172a;
        }
        .mtsn1-rp-hero {
            background: linear-gradient(135deg, #064e3b 0%, #065f46 50%, #b45309 100%);
            color: #ffffff;
            border-radius: 16px;
            padding: 22px 26px;
            margin-bottom: 18px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            box-shadow: 0 8px 24px -6px rgba(6, 78, 59, 0.3);
        }
        .mtsn1-rp-hero h1 {
            color: #ffffff;
            margin: 0 0 4px 0;
            font-size: 22px;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .mtsn1-rp-hero p {
            margin: 0;
            color: #fef3c7;
            font-size: 13px;
        }
        .mtsn1-rp-actions {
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
        .mtsn1-btn-print:hover { background: #f59e0b; color: #0f172a; }
        .mtsn1-btn-excel {
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
            border-color: rgba(255, 255, 255, 0.35);
        }
        .mtsn1-btn-excel:hover { background: rgba(255, 255, 255, 0.26); color: #ffffff; }
        .mtsn1-btn-primary { background: #047857; color: #ffffff; }
        .mtsn1-btn-primary:hover { background: #065f46; color: #ffffff; }
        .mtsn1-btn-ghost { background: #f1f5f9; color: #334155; border-color: #cbd5e1; }
        .mtsn1-btn-ghost:hover { background: #e2e8f0; color: #0f172a; }

        /* Filter Card */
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
        .mtsn1-ttd-config {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 14px;
            margin-top: 12px;
            display: none;
        }
        .mtsn1-ttd-config.open { display: block; }
        .mtsn1-ttd-config-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        /* KPI Cards */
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
            background: var(--kpi-accent, #d97706);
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
        }

        /* Charts Grid */
        .mtsn1-charts-row-top {
            display: grid;
            grid-template-columns: 1.65fr 1fr;
            gap: 16px;
            margin-bottom: 16px;
        }
        .mtsn1-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px 20px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            margin-bottom: 18px;
        }
        .mtsn1-charts-row-top .mtsn1-card { margin-bottom: 0; }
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
            height: 270px;
        }
        .mtsn1-chart-box-sm {
            position: relative;
            width: 100%;
            height: 215px;
        }
        .mtsn1-chart-print-img {
            display: none;
            width: 100%;
            height: auto;
        }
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
        .mtsn1-pill-btn.active { background: #047857; color: #ffffff; }

        /* Tables */
        .mtsn1-table-wrap { overflow-x: auto; }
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
            padding: 10px 10px;
            border-top: 1px solid #e2e8f0;
            border-bottom: 2px solid #cbd5e1;
            text-align: left;
        }
        .mtsn1-table td {
            padding: 8.5px 10px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        .mtsn1-table tbody tr:hover { background: #f8fafc; }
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
            border: 1px solid #cbd5e1;
            white-space: nowrap;
        }
        .mtsn1-print-only { display: none; }

        @media (max-width: 1100px) {
            .mtsn1-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .mtsn1-charts-row-top { grid-template-columns: 1fr; }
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

                @bottom-left {
                    content: "Rekapitulasi Prestasi & Kejuaraan MTsN 1 Blitar \2022  <?php echo esc_js( $data['period_short'] ); ?>";
                    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
                    font-size: 8pt;
                    font-weight: 700;
                    color: #334155;
                    border-top: 1.5px solid #047857;
                    padding-top: 3mm;
                    vertical-align: top;
                }
                @bottom-center {
                    content: "";
                    border-top: 1.5px solid #047857;
                    padding-top: 3mm;
                    vertical-align: top;
                }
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
            .update-nag, .notice, .no-print, .mtsn1-rp-hero, .mtsn1-filter-card,
            .mtsn1-pill-group, .col-aksi {
                display: none !important;
            }
            #wpcontent, #wpbody, #wpbody-content {
                margin: 0 !important;
                padding: 0 !important;
                float: none !important;
                width: 100% !important;
            }
            .mtsn1-rp-wrap { margin: 0 !important; padding: 0 !important; width: 100% !important; }
            .mtsn1-print-only { display: block !important; }

            /* Kop Resmi Kemenag RI - MTsN 1 Blitar */
            .official-kop {
                display: flex !important;
                align-items: center;
                gap: 14px;
                padding-bottom: 10px;
                border-bottom: 3px solid #047857;
                position: relative;
                margin-bottom: 12px;
            }
            .official-kop::after {
                content: '';
                position: absolute;
                bottom: -5px;
                left: 0; right: 0;
                height: 1px;
                background: #d97706;
            }
            .official-kop img { width: 56px; height: 56px; object-fit: contain; }
            .official-kop-text { flex: 1; text-align: center; line-height: 1.25; }
            .official-kop-text h4 { font-size: 10.5pt; font-weight: 800; text-transform: uppercase; margin: 0; color: #0f172a; }
            .official-kop-text h3 { font-size: 11pt; font-weight: 800; text-transform: uppercase; margin: 1px 0; color: #0f172a; }
            .official-kop-text h2 { font-size: 13.5pt; font-weight: 900; text-transform: uppercase; margin: 1px 0; color: #047857; }
            .official-kop-text p  { font-size: 8.5pt; margin: 2px 0 0 0; color: #475569; }

            .print-report-header { text-align: center; margin-bottom: 12px; }
            .print-report-header h2 { font-size: 11.5pt; font-weight: 900; text-transform: uppercase; margin: 0 0 3px 0; color: #0f172a; }
            .print-report-header p  { font-size: 8.8pt; margin: 0; color: #475569; }

            .mtsn1-kpi-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
                gap: 8px !important;
                margin-bottom: 10px !important;
                break-inside: avoid;
            }
            .mtsn1-kpi-card {
                padding: 8px 10px !important;
                border-radius: 8px !important;
                box-shadow: none !important;
                border: 1px solid #cbd5e1 !important;
            }
            .mtsn1-kpi-label { font-size: 7.2pt !important; margin-bottom: 2px !important; }
            .mtsn1-kpi-val   { font-size: 14pt !important; }
            .mtsn1-kpi-sub   { font-size: 7.2pt !important; margin-top: 2px !important; }

            .mtsn1-charts-row-top {
                grid-template-columns: 1.55fr 1fr !important;
                gap: 10px !important;
                margin-bottom: 10px !important;
                break-inside: avoid;
            }
            .mtsn1-card {
                box-shadow: none !important;
                border: 1px solid #cbd5e1 !important;
                border-radius: 8px !important;
                padding: 9px 11px !important;
                margin-bottom: 10px !important;
            }
            .mtsn1-card-head {
                margin-bottom: 6px !important;
                padding-bottom: 5px !important;
                break-after: avoid !important;
                page-break-after: avoid !important;
            }
            .mtsn1-card-title { font-size: 9.5pt !important; }
            .mtsn1-chart-box, .mtsn1-chart-box-sm { height: auto !important; }
            .mtsn1-chart-box canvas, .mtsn1-chart-box-sm canvas { display: none !important; }
            .mtsn1-chart-print-img { display: block !important; max-height: 185px !important; object-fit: contain !important; margin: 0 auto !important; }
            #mtsn1PeringkatChartImg { max-height: 155px !important; }

            .mtsn1-page-break-detail {
                break-before: page !important;
                page-break-before: always !important;
            }

            .mtsn1-table { font-size: 8.2pt !important; }
            .mtsn1-table th { padding: 4.5px 5px !important; font-size: 7.3pt !important; border: 1px solid #94a3b8 !important; background: #ecfdf5 !important; color: #064e3b !important; }
            .mtsn1-table td { padding: 4px 5px !important; border: 1px solid #cbd5e1 !important; }
            .mtsn1-table thead { display: table-header-group; }
            .mtsn1-table tr { break-inside: avoid; page-break-inside: avoid; }
            .mtsn1-table a { color: #0f172a !important; text-decoration: none !important; }
            .mtsn1-badge { font-size: 7.2pt !important; padding: 1.5px 6px !important; }

            body.mtsn1-rp-hide-charts .mtsn1-charts-section { display: none !important; }
            body.mtsn1-rp-hide-details #mtsn1-rp-detail-card { display: none !important; }
            body.mtsn1-rp-hide-ttd #mtsn1-rp-ttd-block { display: none !important; }

            /* Blok Penutup & Tanda Tangan Resmi (Menyatu Utuh - Tidak Pernah Sendiri di Halaman Baru) */
            #mtsn1-rp-ttd-block {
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
            .print-ttd-col { text-align: center; line-height: 1.4; }
            .print-ttd-space { height: 54px; }
            .print-ttd-name { font-weight: 800; text-decoration: underline; }
            .print-ttd-nip  { font-size: 8.5pt; color: #334155; }
        }
    </style>

    <div class="mtsn1-rp-wrap">

        <!-- KOP SURAT RESMI (Tampil Otomatis Saat Cetak A4) -->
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
                <h2>LAPORAN REKAPITULASI CAPAIAN PRESTASI &amp; KEJUARAAN</h2>
                <p>
                    Periode: <strong><?php echo esc_html( $data['period_title'] ); ?></strong>
                    <?php if ( '' !== $data['tingkat'] ) : ?>
                        &bull; Tingkat: <strong><?php echo esc_html( $data['tingkat'] ); ?></strong>
                    <?php endif; ?>
                    <?php if ( '' !== $data['peringkat'] ) : ?>
                        &bull; Peringkat: <strong><?php echo esc_html( $data['peringkat'] ); ?></strong>
                    <?php endif; ?>
                    &bull; Tanggal Cetak: <?php echo esc_html( $today_indo ); ?>
                </p>
            </div>
        </div>

        <!-- HEADER HERO (Layar Admin) -->
        <div class="mtsn1-rp-hero no-print">
            <div>
                <h1>
                    <span class="dashicons dashicons-awards" style="font-size:26px;width:26px;height:26px;color:#fde68a;"></span>
                    Rekapitulasi &amp; Diagram Prestasi Siswa
                </h1>
                <p>
                    Laporan capaian kejuaraan MTsN 1 Blitar &mdash;
                    Periode <strong><?php echo esc_html( $data['period_short'] ); ?></strong>
                    <?php if ( '' !== $data['tingkat'] ) : ?>
                        &bull; Tingkat <strong><?php echo esc_html( $data['tingkat'] ); ?></strong>
                    <?php endif; ?>
                </p>
            </div>
            <div class="mtsn1-rp-actions">
                <button type="button" id="mtsn1RpBtnPrint" class="mtsn1-btn mtsn1-btn-print">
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
            <form method="get" action="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>">
                <input type="hidden" name="post_type" value="prestasi">
                <input type="hidden" name="page" value="mtsn1-rekap-prestasi">
                <div class="mtsn1-filter-grid">

                    <div class="mtsn1-field">
                        <label for="rp_mode">Periode Rekap</label>
                        <select name="mode" id="rp_mode" onchange="mtsn1RpTogglePeriod()">
                            <option value="bulanan" <?php selected( $data['mode'], 'bulanan' ); ?>>Per Bulan</option>
                            <option value="tahunan" <?php selected( $data['mode'], 'tahunan' ); ?>>Per Tahun (Jan–Des)</option>
                            <option value="semua" <?php selected( $data['mode'], 'semua' ); ?>>Semua Tahun (Lintas Tahun)</option>
                        </select>
                    </div>

                    <div class="mtsn1-field" id="rp_wrap_tahun" style="<?php echo ( 'semua' === $data['mode'] ) ? 'display:none;' : ''; ?>">
                        <label for="rp_tahun">Tahun</label>
                        <select name="tahun" id="rp_tahun">
                            <?php foreach ( $data['available_years'] as $yr ) : ?>
                                <option value="<?php echo esc_attr( $yr ); ?>" <?php selected( $data['tahun'], $yr ); ?>><?php echo esc_html( $yr ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mtsn1-field" id="rp_wrap_bulan" style="<?php echo ( 'bulanan' !== $data['mode'] ) ? 'display:none;' : ''; ?>">
                        <label for="rp_bulan">Bulan</label>
                        <select name="bulan" id="rp_bulan">
                            <?php foreach ( $months_id as $m_num => $m_name ) : ?>
                                <option value="<?php echo esc_attr( $m_num ); ?>" <?php selected( $data['bulan'], $m_num ); ?>><?php echo esc_html( $m_name ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mtsn1-field">
                        <label for="rp_tingkat">Tingkat Kejuaraan</label>
                        <select name="tingkat" id="rp_tingkat">
                            <option value="">Semua Tingkat</option>
                            <?php foreach ( $data['tingkat_list'] as $t_opt ) : ?>
                                <option value="<?php echo esc_attr( $t_opt ); ?>" <?php selected( $data['tingkat'], $t_opt ); ?>><?php echo esc_html( $t_opt ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mtsn1-field">
                        <label for="rp_peringkat">Peringkat / Medali</label>
                        <select name="peringkat" id="rp_peringkat">
                            <option value="">Semua Peringkat</option>
                            <?php foreach ( $data['peringkat_groups'] as $p_opt ) : ?>
                                <option value="<?php echo esc_attr( $p_opt ); ?>" <?php selected( $data['peringkat'], $p_opt ); ?>><?php echo esc_html( $p_opt ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mtsn1-field" style="min-width:auto; flex-direction:row; align-items:center; gap:8px;">
                        <button type="submit" class="mtsn1-btn mtsn1-btn-primary">
                            <span class="dashicons dashicons-filter"></span> Tampilkan
                        </button>
                        <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=prestasi&page=mtsn1-rekap-prestasi' ) ); ?>" class="mtsn1-btn mtsn1-btn-ghost">
                            Reset
                        </a>
                    </div>
                </div>
            </form>

            <!-- Opsi Cetak & Pengaturan Pejabat TTD -->
            <div class="mtsn1-print-options">
                <div style="display:flex; flex-wrap:wrap; gap:16px; align-items:center;">
                    <span style="font-weight:800; color:#0f172a;">Opsi Cetak:</span>
                    <label><input type="checkbox" id="rpOptCharts" checked> Sertakan Diagram &amp; Grafik</label>
                    <label><input type="checkbox" id="rpOptDetails" checked> Sertakan Daftar Rincian Prestasi</label>
                    <label><input type="checkbox" id="rpOptTTD" checked> Sertakan Blok Tanda Tangan</label>
                </div>
                <button type="button" id="mtsn1RpToggleTtdBtn" class="mtsn1-btn mtsn1-btn-ghost" style="padding:5px 11px; font-size:12px;">
                    <span class="dashicons dashicons-edit"></span> Atur Nama Pejabat TTD
                </button>
            </div>

            <div class="mtsn1-ttd-config" id="mtsn1RpTtdConfig">
                <div class="mtsn1-ttd-config-grid">
                    <div class="mtsn1-field">
                        <label for="rp_ttd_kiri_jab">Jabatan Kolom Kiri</label>
                        <input type="text" id="rp_ttd_kiri_jab" value="Kepala MTsN 1 Blitar">
                    </div>
                    <div class="mtsn1-field">
                        <label for="rp_ttd_kiri_nama">Nama Pejabat Kiri</label>
                        <input type="text" id="rp_ttd_kiri_nama" value="<?php echo esc_attr( $kepala_nama ); ?>">
                    </div>
                    <div class="mtsn1-field">
                        <label for="rp_ttd_kiri_nip">NIP Pejabat Kiri</label>
                        <input type="text" id="rp_ttd_kiri_nip" placeholder="NIP. 19xxxxxxxxxxxxxx" value="">
                    </div>
                    <div class="mtsn1-field">
                        <label for="rp_ttd_kanan_jab">Jabatan Kolom Kanan</label>
                        <input type="text" id="rp_ttd_kanan_jab" value="Wakil Kepala Kesiswaan">
                    </div>
                    <div class="mtsn1-field">
                        <label for="rp_ttd_kanan_nama">Nama Pejabat Kanan</label>
                        <input type="text" id="rp_ttd_kanan_nama" value="Tim Pembina Prestasi MTsN 1 Blitar">
                    </div>
                    <div class="mtsn1-field">
                        <label for="rp_ttd_kanan_nip">NIP Pejabat Kanan</label>
                        <input type="text" id="rp_ttd_kanan_nip" placeholder="NIP. 19xxxxxxxxxxxxxx" value="">
                    </div>
                </div>
            </div>
        </div>

        <!-- 4 KARTU STATISTIK RINGKASAN (KPI) -->
        <div class="mtsn1-kpi-grid">
            <div class="mtsn1-kpi-card" style="--kpi-accent:#059669;">
                <div class="mtsn1-kpi-label">Total Capaian Prestasi</div>
                <div class="mtsn1-kpi-val"><?php echo esc_html( number_format_i18n( $data['total_prestasi'] ) ); ?></div>
                <div class="mtsn1-kpi-sub">Periode <?php echo esc_html( $data['period_short'] ); ?></div>
            </div>
            <div class="mtsn1-kpi-card" style="--kpi-accent:#be123c;">
                <div class="mtsn1-kpi-label">Unggulan (Int. &amp; Nas.)</div>
                <div class="mtsn1-kpi-val"><?php echo esc_html( number_format_i18n( $data['total_unggulan'] ) ); ?></div>
                <div class="mtsn1-kpi-sub">
                    Int: <strong><?php echo (int) $data['tingkat_counts']['Internasional']; ?></strong> &bull;
                    Nas: <strong><?php echo (int) $data['tingkat_counts']['Nasional']; ?></strong>
                </div>
            </div>
            <div class="mtsn1-kpi-card" style="--kpi-accent:#2563eb;">
                <div class="mtsn1-kpi-label">Regional (Prov / Kab / Kec)</div>
                <div class="mtsn1-kpi-val"><?php echo esc_html( number_format_i18n( $data['total_regional'] ) ); ?></div>
                <div class="mtsn1-kpi-sub">
                    Prov: <strong><?php echo (int) $data['tingkat_counts']['Provinsi']; ?></strong> &bull;
                    Kab: <strong><?php echo (int) $data['tingkat_counts']['Kab/Kota']; ?></strong> &bull;
                    Kec: <strong><?php echo (int) $data['tingkat_counts']['Kecamatan']; ?></strong>
                </div>
            </div>
            <div class="mtsn1-kpi-card" style="--kpi-accent:#d97706;">
                <div class="mtsn1-kpi-label">Juara Umum &amp; Juara 1 / Emas</div>
                <div class="mtsn1-kpi-val"><?php echo esc_html( number_format_i18n( $data['total_podium1'] ) ); ?></div>
                <div class="mtsn1-kpi-sub"><?php echo esc_html( $podium1_pct ); ?>% dari total prestasi</div>
            </div>
        </div>

        <!-- BAGIAN DIAGRAM & GRAFIK VISUAL -->
        <div class="mtsn1-charts-section">
            <div class="mtsn1-charts-row-top">
                <!-- Diagram 1: Grafik Tren Prestasi -->
                <div class="mtsn1-card">
                    <div class="mtsn1-card-head">
                        <h2 class="mtsn1-card-title">
                            <span class="dot" style="background:#059669;"></span>
                            <?php
                            if ( 'tahunan' === $data['mode'] ) {
                                echo 'Diagram Tren Prestasi Per Bulan (' . esc_html( $data['tahun'] ) . ')';
                            } elseif ( 'bulanan' === $data['mode'] ) {
                                echo 'Diagram Sebaran Mingguan (' . esc_html( $data['period_short'] ) . ')';
                            } else {
                                echo 'Diagram Perbandingan Prestasi Antar Tahun';
                            }
                            ?>
                        </h2>
                        <div class="mtsn1-pill-group no-print">
                            <button type="button" class="mtsn1-pill-btn active" data-rp-chart="bar">Batang</button>
                            <button type="button" class="mtsn1-pill-btn" data-rp-chart="line">Garis</button>
                        </div>
                    </div>
                    <div class="mtsn1-chart-box">
                        <canvas id="mtsn1RpTrendChart"></canvas>
                        <img id="mtsn1RpTrendChartImg" class="mtsn1-chart-print-img" alt="Diagram Tren Prestasi">
                    </div>
                </div>

                <!-- Diagram 2: Diagram Lingkaran / Donat Tingkat Kejuaraan -->
                <div class="mtsn1-card">
                    <div class="mtsn1-card-head">
                        <h2 class="mtsn1-card-title">
                            <span class="dot" style="background:#7c3aed;"></span>
                            Diagram Tingkat Kejuaraan
                        </h2>
                    </div>
                    <div class="mtsn1-chart-box">
                        <canvas id="mtsn1RpTingkatChart"></canvas>
                        <img id="mtsn1RpTingkatChartImg" class="mtsn1-chart-print-img" alt="Diagram Tingkat Kejuaraan">
                    </div>
                </div>
            </div>

            <!-- Diagram 3: Sebaran Peringkat / Medali -->
            <div class="mtsn1-card">
                <div class="mtsn1-card-head">
                    <h2 class="mtsn1-card-title">
                        <span class="dot" style="background:#d97706;"></span>
                        Diagram Sebaran Peringkat &amp; Medali
                    </h2>
                </div>
                <div class="mtsn1-chart-box-sm">
                    <canvas id="mtsn1RpPeringkatChart"></canvas>
                    <img id="mtsn1PeringkatChartImg" class="mtsn1-chart-print-img" alt="Diagram Sebaran Peringkat">
                </div>
            </div>
        </div>

        <!-- TABEL 1: REKAPITULASI PERIODE & TINGKAT -->
        <div class="mtsn1-card">
            <div class="mtsn1-card-head">
                <h2 class="mtsn1-card-title">
                    <span class="dot" style="background:#2563eb;"></span>
                    <?php
                    if ( 'tahunan' === $data['mode'] ) {
                        echo 'Tabel Rekapitulasi Bulanan Tahun ' . esc_html( $data['tahun'] );
                    } elseif ( 'bulanan' === $data['mode'] ) {
                        echo 'Tabel Rekapitulasi Mingguan ' . esc_html( $data['period_short'] );
                    } else {
                        echo 'Tabel Rekapitulasi Prestasi Per Tahun';
                    }
                    ?>
                </h2>
                <span class="no-print" style="font-size:12px; color:#64748b;">
                    <?php echo ( 'bulanan' !== $data['mode'] ) ? 'Klik nama periode untuk melihat rincian spesifik' : 'Sebaran mingguan bulan terpilih'; ?>
                </span>
            </div>
            <div class="mtsn1-table-wrap">
                <table class="mtsn1-table">
                    <thead>
                        <tr>
                            <th style="width:40px; text-align:center;">No</th>
                            <th>Periode</th>
                            <th style="text-align:center;">Int.</th>
                            <th style="text-align:center;">Nas.</th>
                            <th style="text-align:center;">Prov.</th>
                            <th style="text-align:center;">Kab/Kota</th>
                            <th style="text-align:center;">Kec.</th>
                            <th style="text-align:right;">Total</th>
                            <th style="text-align:right;">Persentase</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no_sum = 1;
                        foreach ( $data['summary_table'] as $st ) :
                            $pct = $data['total_prestasi'] > 0 ? round( ( $st['total'] / $data['total_prestasi'] ) * 100, 1 ) : 0;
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
                                <td style="text-align:center;"><?php echo (int) $st['Internasional']; ?></td>
                                <td style="text-align:center;"><?php echo (int) $st['Nasional']; ?></td>
                                <td style="text-align:center;"><?php echo (int) $st['Provinsi']; ?></td>
                                <td style="text-align:center;"><?php echo (int) $st['Kab/Kota']; ?></td>
                                <td style="text-align:center;"><?php echo (int) $st['Kecamatan']; ?></td>
                                <td style="text-align:right; font-weight:800; color:#0f172a;"><?php echo esc_html( number_format_i18n( $st['total'] ) ); ?></td>
                                <td style="text-align:right; color:#475569; font-weight:600;"><?php echo esc_html( $pct ); ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2" style="text-align:center;">TOTAL KESELURUHAN</td>
                            <td style="text-align:center;"><?php echo (int) $data['tingkat_counts']['Internasional']; ?></td>
                            <td style="text-align:center;"><?php echo (int) $data['tingkat_counts']['Nasional']; ?></td>
                            <td style="text-align:center;"><?php echo (int) $data['tingkat_counts']['Provinsi']; ?></td>
                            <td style="text-align:center;"><?php echo (int) $data['tingkat_counts']['Kab/Kota']; ?></td>
                            <td style="text-align:center;"><?php echo (int) $data['tingkat_counts']['Kecamatan']; ?></td>
                            <td style="text-align:right;"><?php echo esc_html( number_format_i18n( $data['total_prestasi'] ) ); ?></td>
                            <td style="text-align:right;">100%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- TABEL 2: DAFTAR RINCIAN PRESTASI -->
        <div class="mtsn1-card mtsn1-page-break-detail" id="mtsn1-rp-detail-card">
            <div class="mtsn1-card-head">
                <h2 class="mtsn1-card-title">
                    <span class="dot" style="background:#d97706;"></span>
                    Daftar Rincian Prestasi &amp; Kejuaraan (<?php echo esc_html( number_format_i18n( $data['total_prestasi'] ) ); ?> Item)
                </h2>
                <div class="no-print" style="display:flex; align-items:center; gap:8px;">
                    <input type="text" id="mtsn1RpDetailSearch" placeholder="Cari cepat lomba / nama siswa..." style="height:32px; padding:0 10px; border-radius:8px; border:1px solid #cbd5e1; font-size:12.5px; width:235px;">
                </div>
            </div>

            <?php if ( ! empty( $data['rows'] ) ) : ?>
                <div class="mtsn1-table-wrap">
                    <table class="mtsn1-table" id="mtsn1RpDetailTable">
                        <thead>
                            <tr>
                                <th style="width:38px; text-align:center;">No</th>
                                <th style="width:112px;">Tanggal</th>
                                <th>Kejuaraan / Lomba</th>
                                <th style="width:175px;">Siswa / Tim Peraih</th>
                                <th style="width:112px; text-align:center;">Peringkat</th>
                                <th style="width:98px; text-align:center;">Tingkat</th>
                                <th class="col-aksi" style="width:65px; text-align:center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            foreach ( $data['rows'] as $row ) :
                                $t_style = $tingkat_badge_styles[ $row['tingkat'] ] ?? 'background:#f1f5f9;color:#334155;border-color:#cbd5e1;';
                                $p_st    = $row['peringkat_style'];
                                $p_css   = sprintf(
                                    'background:%s;color:%s;border-color:%s;',
                                    esc_attr( $p_st['bg'] ?? '#fef3c7' ),
                                    esc_attr( $p_st['color'] ?? '#78350f' ),
                                    esc_attr( $p_st['border'] ?? '#f59e0b' )
                                );
                            ?>
                                <tr class="mtsn1-rp-row" data-search="<?php echo esc_attr( strtolower( $row['title'] . ' ' . $row['peraih'] . ' ' . $row['tingkat'] . ' ' . $row['peringkat_label'] ) ); ?>">
                                    <td style="text-align:center; color:#64748b;"><?php echo $no++; ?></td>
                                    <td style="white-space:nowrap; font-size:12px; color:#334155;"><?php echo esc_html( $row['date_fmt'] ); ?></td>
                                    <td style="font-weight:700; line-height:1.35;">
                                        <a href="<?php echo esc_url( $row['permalink'] ); ?>" target="_blank" style="color:#0f172a; text-decoration:none;">
                                            <?php echo esc_html( $row['title'] ); ?>
                                        </a>
                                    </td>
                                    <td style="font-size:12px; font-weight:600; color:#1e293b;"><?php echo esc_html( $row['peraih'] ); ?></td>
                                    <td style="text-align:center;">
                                        <span class="mtsn1-badge" style="<?php echo $p_css; ?>">
                                            <?php echo esc_html( $row['peringkat_label'] ); ?>
                                        </span>
                                    </td>
                                    <td style="text-align:center;">
                                        <span class="mtsn1-badge" style="<?php echo esc_attr( $t_style ); ?>">
                                            <?php echo esc_html( $row['tingkat'] ); ?>
                                        </span>
                                    </td>
                                    <td class="col-aksi" style="text-align:center; white-space:nowrap;">
                                        <a href="<?php echo esc_url( $row['edit_link'] ); ?>" title="Edit Prestasi" style="color:#047857; text-decoration:none;">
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
                    <span class="dashicons dashicons-awards" style="font-size:36px; width:36px; height:36px; color:#cbd5e1; margin-bottom:8px;"></span>
                    <p style="margin:0; font-weight:700; color:#334155;">Belum ada data prestasi pada periode atau filter yang dipilih.</p>
                    <p style="margin:4px 0 0 0; font-size:12.5px;">Silakan ubah pilihan periode, tahun, tingkat, atau peringkat di bagian atas.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- BLOK PENUTUP & TANDA TANGAN RESMI (Menyatu Utuh Saat Cetak A4) -->
        <div class="mtsn1-print-only" id="mtsn1-rp-ttd-block">
            <p class="print-closing-text">
                Demikian laporan rekapitulasi capaian prestasi dan kejuaraan Madrasah Tsanawiyah Negeri 1 Blitar periode
                <strong><?php echo esc_html( $data['period_short'] ); ?></strong>
                dengan total <strong><?php echo esc_html( number_format_i18n( $data['total_prestasi'] ) ); ?> prestasi</strong>
                (terdiri atas <strong><?php echo (int) $data['tingkat_counts']['Internasional']; ?> Internasional</strong>,
                <strong><?php echo (int) $data['tingkat_counts']['Nasional']; ?> Nasional</strong>,
                <strong><?php echo (int) $data['tingkat_counts']['Provinsi']; ?> Provinsi</strong>,
                <strong><?php echo (int) $data['tingkat_counts']['Kab/Kota']; ?> Kabupaten/Kota</strong>, dan
                <strong><?php echo (int) $data['tingkat_counts']['Kecamatan']; ?> Kecamatan</strong>)
                ini disusun dengan sebenar-benarnya sebagai bahan evaluasi, dokumentasi arsip, serta pertanggungjawaban pembinaan prestasi madrasah.
                Atas perhatian dan dukungan semua pihak, disampaikan terima kasih.
            </p>
            <div class="print-ttd-block">
                <div class="print-ttd-col">
                    <div>Mengetahui,</div>
                    <div id="rpPrintTtdKiriJab">Kepala MTsN 1 Blitar</div>
                    <div class="print-ttd-space"></div>
                    <div class="print-ttd-name" id="rpPrintTtdKiriNama"><?php echo esc_html( $kepala_nama ); ?></div>
                    <div class="print-ttd-nip" id="rpPrintTtdKiriNip"></div>
                </div>
                <div class="print-ttd-col">
                    <div>Blitar, <?php echo esc_html( $today_indo ); ?></div>
                    <div id="rpPrintTtdKananJab">Wakil Kepala Kesiswaan</div>
                    <div class="print-ttd-space"></div>
                    <div class="print-ttd-name" id="rpPrintTtdKananNama">Tim Pembina Prestasi MTsN 1 Blitar</div>
                    <div class="print-ttd-nip" id="rpPrintTtdKananNip"></div>
                </div>
            </div>
        </div>

    </div>

    <script>
    function mtsn1RpTogglePeriod() {
        var mode = document.getElementById('rp_mode').value;
        var wrapTahun = document.getElementById('rp_wrap_tahun');
        var wrapBulan = document.getElementById('rp_wrap_bulan');
        if (wrapTahun) wrapTahun.style.display = (mode === 'semua') ? 'none' : 'flex';
        if (wrapBulan) wrapBulan.style.display = (mode === 'bulanan') ? 'flex' : 'none';
    }

    document.addEventListener('DOMContentLoaded', function() {
        // 1. Pencarian Cepat Toleran Spasi
        var searchInp = document.getElementById('mtsn1RpDetailSearch');
        if (searchInp) {
            searchInp.addEventListener('input', function() {
                var q = this.value.toLowerCase().trim();
                var qNoSpace = q.replace(/\s+/g, '');
                document.querySelectorAll('#mtsn1RpDetailTable .mtsn1-rp-row').forEach(function(tr) {
                    var hay = tr.getAttribute('data-search') || '';
                    var hayNoSpace = hay.replace(/\s+/g, '');
                    var match = (hay.indexOf(q) !== -1) || (qNoSpace !== '' && hayNoSpace.indexOf(qNoSpace) !== -1);
                    tr.style.display = match ? '' : 'none';
                });
            });
        }

        // 2. Pengaturan Pejabat TTD (Tersimpan Otomatis di localStorage)
        var toggleTtdBtn = document.getElementById('mtsn1RpToggleTtdBtn');
        var ttdConfig    = document.getElementById('mtsn1RpTtdConfig');
        if (toggleTtdBtn && ttdConfig) {
            toggleTtdBtn.addEventListener('click', function() {
                ttdConfig.classList.toggle('open');
            });
        }

        var ttdMap = [
            { input: 'rp_ttd_kiri_jab',   target: 'rpPrintTtdKiriJab',   key: 'mtsn1_rp_kiri_jab',   fallbackKey: 'mtsn1_rekap_kepala_jab'  },
            { input: 'rp_ttd_kiri_nama',  target: 'rpPrintTtdKiriNama',  key: 'mtsn1_rp_kiri_nama',  fallbackKey: 'mtsn1_rekap_kepala_nama' },
            { input: 'rp_ttd_kiri_nip',   target: 'rpPrintTtdKiriNip',   key: 'mtsn1_rp_kiri_nip',   fallbackKey: 'mtsn1_rekap_kepala_nip'  },
            { input: 'rp_ttd_kanan_jab',  target: 'rpPrintTtdKananJab',  key: 'mtsn1_rp_kanan_jab',  fallbackKey: '' },
            { input: 'rp_ttd_kanan_nama', target: 'rpPrintTtdKananNama', key: 'mtsn1_rp_kanan_nama', fallbackKey: '' },
            { input: 'rp_ttd_kanan_nip',  target: 'rpPrintTtdKananNip',  key: 'mtsn1_rp_kanan_nip',  fallbackKey: '' }
        ];

        ttdMap.forEach(function(item) {
            var inp = document.getElementById(item.input);
            var tgt = document.getElementById(item.target);
            if (!inp || !tgt) return;
            try {
                var saved = localStorage.getItem(item.key);
                if (saved === null && item.fallbackKey) {
                    saved = localStorage.getItem(item.fallbackKey);
                }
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
        var optCharts  = document.getElementById('rpOptCharts');
        var optDetails = document.getElementById('rpOptDetails');
        var optTTD     = document.getElementById('rpOptTTD');

        function syncPrintClasses() {
            document.body.classList.toggle('mtsn1-rp-hide-charts', optCharts && !optCharts.checked);
            document.body.classList.toggle('mtsn1-rp-hide-details', optDetails && !optDetails.checked);
            document.body.classList.toggle('mtsn1-rp-hide-ttd', optTTD && !optTTD.checked);
        }
        [optCharts, optDetails, optTTD].forEach(function(cb) {
            if (cb) cb.addEventListener('change', syncPrintClasses);
        });
        syncPrintClasses();

        // 4. Data Grafik & Diagram Chart.js
        var trendLabels     = <?php echo wp_json_encode( $data['chart_labels'] ); ?>;
        var trendTotals     = <?php echo wp_json_encode( $data['chart_totals'] ); ?>;
        var trendUnggulan   = <?php echo wp_json_encode( $data['chart_unggul'] ); ?>;
        var tingkatLabels   = <?php echo wp_json_encode( array_keys( $data['tingkat_counts'] ) ); ?>;
        var tingkatVals     = <?php echo wp_json_encode( array_values( $data['tingkat_counts'] ) ); ?>;
        var peringkatLabels = <?php echo wp_json_encode( array_keys( $data['peringkat_counts'] ) ); ?>;
        var peringkatVals   = <?php echo wp_json_encode( array_values( $data['peringkat_counts'] ) ); ?>;

        var trendChart     = null;
        var tingkatChart   = null;
        var peringkatChart = null;

        // Plugin ringan: tampilkan angka nilai langsung di batang grafik (sangat jelas saat cetak A4)
        var barValuePlugin = {
            id: 'mtsn1RpBarVal',
            afterDatasetsDraw: function(chart) {
                var ctx = chart.ctx;
                var isHoriz = chart.options.indexAxis === 'y';
                var meta = chart.getDatasetMeta(0);
                if (!meta || !meta.data) return;
                ctx.save();
                ctx.font = 'bold 11.5px -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif';
                ctx.fillStyle = '#0f172a';
                meta.data.forEach(function(bar, i) {
                    var val = chart.data.datasets[0].data[i];
                    if (!val) return;
                    if (isHoriz) {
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

        function buildTrendChart(type) {
            var ctx = document.getElementById('mtsn1RpTrendChart');
            if (!ctx || typeof Chart === 'undefined') return;
            if (trendChart) trendChart.destroy();

            trendChart = new Chart(ctx, {
                type: type,
                plugins: [barValuePlugin],
                data: {
                    labels: trendLabels,
                    datasets: [
                        {
                            label: 'Total Prestasi',
                            data: trendTotals,
                            backgroundColor: type === 'bar' ? 'rgba(5, 150, 105, 0.86)' : 'rgba(5, 150, 105, 0.16)',
                            borderColor: '#047857',
                            borderWidth: 2,
                            borderRadius: type === 'bar' ? 6 : 0,
                            fill: type === 'line',
                            tension: 0.3
                        },
                        {
                            label: 'Unggulan (Int. & Nas.)',
                            data: trendUnggulan,
                            type: 'line',
                            backgroundColor: 'rgba(190, 18, 60, 0.12)',
                            borderColor: '#be123c',
                            borderWidth: 2,
                            pointRadius: 3.5,
                            pointBackgroundColor: '#be123c',
                            tension: 0.3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 350 },
                    layout: { padding: { top: 10 } },
                    plugins: {
                        legend: { position: 'top', labels: { usePointStyle: true, boxWidth: 8, font: { size: 11.5, weight: 'bold' }, color: '#0f172a' } }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { font: { size: 11.5, weight: '700' }, color: '#1e293b' } },
                        y: { beginAtZero: true, grace: '15%', ticks: { precision: 0, font: { size: 11 }, color: '#334155' } }
                    }
                }
            });
        }

        function buildTingkatChart() {
            var ctx = document.getElementById('mtsn1RpTingkatChart');
            if (!ctx || typeof Chart === 'undefined') return;
            var totalAll = tingkatVals.reduce(function(a, b) { return a + b; }, 0);
            if (!totalAll) {
                ctx.parentElement.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:#94a3b8;font-size:12.5px;">Belum ada data pada periode ini.</div>';
                return;
            }
            var labelsWithCounts = tingkatLabels.map(function(lbl, idx) {
                var v = tingkatVals[idx];
                var pct = totalAll > 0 ? Math.round((v / totalAll) * 100) : 0;
                return lbl + ' (' + v + ' • ' + pct + '%)';
            });
            tingkatChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: labelsWithCounts,
                    datasets: [{
                        data: tingkatVals,
                        backgroundColor: ['#7c3aed', '#e11d48', '#2563eb', '#059669', '#0d9488'],
                        borderColor: '#ffffff',
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '54%',
                    animation: { duration: 350 },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { usePointStyle: true, boxWidth: 9, padding: 10, font: { size: 11, weight: '700' }, color: '#1e293b' }
                        }
                    }
                }
            });
        }

        function buildPeringkatChart() {
            var ctx = document.getElementById('mtsn1RpPeringkatChart');
            if (!ctx || typeof Chart === 'undefined') return;
            var totalAll = peringkatVals.reduce(function(a, b) { return a + b; }, 0);
            if (!totalAll) {
                ctx.parentElement.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:#94a3b8;font-size:12.5px;">Belum ada data peringkat pada periode ini.</div>';
                return;
            }
            peringkatChart = new Chart(ctx, {
                type: 'bar',
                plugins: [barValuePlugin],
                data: {
                    labels: peringkatLabels,
                    datasets: [{
                        label: 'Jumlah Prestasi',
                        data: peringkatVals,
                        backgroundColor: ['#9333ea', '#f59e0b', '#64748b', '#ea580c', '#10b981', '#3b82f6'],
                        borderRadius: 6,
                        maxBarThickness: 24
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 350 },
                    layout: { padding: { right: 32 } },
                    plugins: { legend: { display: false } },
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
            buildTrendChart('bar');
            buildTingkatChart();
            buildPeringkatChart();
        }
        initChartsWhenReady();

        // Toggle Batang / Garis
        document.querySelectorAll('.mtsn1-pill-btn[data-rp-chart]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.mtsn1-pill-btn[data-rp-chart]').forEach(function(b) { b.classList.remove('active'); });
                this.classList.add('active');
                buildTrendChart(this.getAttribute('data-rp-chart'));
            });
        });

        // 5. Konversi Canvas Diagram ke PNG Tajam Sebelum Cetak A4
        function prepareChartsForPrint() {
            syncPrintClasses();
            var pairs = [
                { chart: trendChart,     imgId: 'mtsn1RpTrendChartImg' },
                { chart: tingkatChart,   imgId: 'mtsn1RpTingkatChartImg' },
                { chart: peringkatChart, imgId: 'mtsn1PeringkatChartImg' }
            ];
            pairs.forEach(function(pair) {
                var img = document.getElementById(pair.imgId);
                if (img && pair.chart) {
                    img.src = pair.chart.toBase64Image('image/png', 1);
                }
            });
        }

        window.addEventListener('beforeprint', prepareChartsForPrint);

        var printBtn = document.getElementById('mtsn1RpBtnPrint');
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
