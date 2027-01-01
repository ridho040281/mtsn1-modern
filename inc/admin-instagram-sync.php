<?php
/**
 * Modul Otomatisasi Sinkronisasi Prestasi Instagram ke Website MTsN 1 Blitar
 * 
 * Mendukung:
 * 1. REST API Webhook (/wp-json/mtsn1/v1/sync-prestasi) untuk Make.com, Zapier, n8n, atau bot otomatis.
 * 2. Meta Instagram Graph API langsung dengan Token & Account ID.
 * 3. Fitur "Tarik Postingan Sekarang" (One-Click Manual Sync) di WP-Admin.
 * 4. Otomatis konversi gambar flyer IG ke format WebP ringan (< 100 KB).
 * 5. Smart Caption Parser untuk mendeteksi Peraih Prestasi & Tingkat Kejuaraan.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Pengaturan Default Sinkronisasi Instagram
 */
function mtsn1_get_default_ig_sync_settings() {
    return [
        'access_token'      => '',
        'account_id'        => '',
        'secret_key'        => 'mtsn1_' . substr( md5( wp_salt() . 'ig_sync' ), 0, 16 ),
        'keyword_filter'    => '#prestasi, #juara, #lomba, selamat dan sukses, peraih medali, kejuaraan',
        'default_status'    => 'publish', // 'publish' atau 'draft'
        'auto_cron'         => 'hourly',  // 'hourly', 'twicedaily', 'daily', 'disabled'
        'auto_webp'         => '1',
        'ai_vision_enabled' => '1',
        'ai_api_key'        => '',
        'ai_model'          => 'gemini-flash-latest',
        'ai_multi_mode'     => 'split',   // 'split' | 'merge'
        'last_sync_time'    => '',
        'sync_log'          => [],
    ];
}

/**
 * Ambil Pengaturan Tersimpan
 */
function mtsn1_get_ig_sync_settings() {
    $saved = get_option( 'mtsn1_ig_sync_settings', [] );
    $defaults = mtsn1_get_default_ig_sync_settings();
    if ( empty( $saved ) || ! is_array( $saved ) ) {
        return $defaults;
    }
    return wp_parse_args( $saved, $defaults );
}

/**
 * Daftarkan Submenu di Sidebar WP-Admin (Di bawah menu Prestasi)
 */
add_action( 'admin_menu', 'mtsn1_register_ig_sync_menu' );
function mtsn1_register_ig_sync_menu() {
    add_submenu_page(
        'edit.php?post_type=prestasi',
        'Otomatisasi Instagram',
        '⚡ Sinkronisasi IG',
        'manage_options',
        'mtsn1-ig-sync',
        'mtsn1_render_ig_sync_page'
    );
}

/**
 * Bersihkan & normalisasi kandidat nama peraih prestasi dari caption IG.
 * Mengembalikan string kosong jika kandidat hanya berupa kata generik/label (bukan nama siswa atau tim).
 */
function mtsn1_clean_ig_peraih_candidate( $raw ) {
    $name = trim( html_entity_decode( (string) $raw, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
    // Hapus hashtag, tag @mention di belakang, dan variasi tanda hubung unicode
    $name = preg_replace( '/#\S+/u', '', $name );
    $name = str_replace( [ '–', '—' ], '-', $name );
    $name = preg_replace( '/\s+/', ' ', $name );
    // Potong lanjutan kalimat jika regex menangkap keterangan lomba
    $name = preg_replace( '/\s+(?:sebagai|sebegai|meraih|memperoleh|mendapat(?:kan)?|dalam\s+ajang|pada\s+(?:ajang|kejuaraan|lomba|kompetisi)|yang\s+(?:diselenggarakan|berlangsung)|di\s+(?:ajang|gor|stadion|aula))\b.*$/iu', '', $name );
    // Hapus awalan sopan santun jika ikut terbawa
    $name = preg_replace( '/^(?:ananda|saudara|sdr\.?|siswa(?:\/i)?|siswi|tim\s+dari)\s+/iu', '', trim( $name ) );
    $name = trim( $name, " \t\n\r\0\x0B.,;:!-_\"'" );
    // Pastikan kurung kelas yang terpotong dibuang atau rapi
    if ( substr_count( $name, '(' ) > substr_count( $name, ')' ) ) {
        $name = trim( preg_replace( '/\([^)]*$/', '', $name ) );
    }

    if ( mb_strlen( $name ) < 3 || mb_strlen( $name ) > 120 ) {
        return '';
    }

    // Tolak jika hanya frasa generik ("peserta didik MTsN 1 Blitar", "perwakilan MTsN 1 Blitar", dll.)
    $generic_pattern = '/^(?:para\s+)?(?:peserta\s+didik|siswa(?:\s*-\s*siswi|\/i)?|siswi|murid|putra\s*-?\s*putri|perwakilan|delegasi|pelajar|santri|anak\s+didik|kontingen)(?:\s+(?:mtsn\s*1\s*blitar|madrasah(?:\s+tsanawiyah\s+negeri\s+1\s+blitar)?))?$/iu';
    if ( preg_match( $generic_pattern, $name ) ) {
        return '';
    }

    // Tolak jika sebenarnya merupakan label lomba/kategori/judul umum
    $non_name_pattern = '/^(?:juara\b|kategori\b|tingkat\b|bidang\b|cabang\b|pada\s+kejuaraan\b|selamat\b|alhamdulillah\b|mtsn\s*1\s*blitar$)/iu';
    if ( preg_match( $non_name_pattern, $name ) ) {
        return '';
    }

    return $name;
}

/**
 * Ekstrak Nama Siswa / Tim Peraih Prestasi dari baris-baris & teks caption Instagram.
 */
function mtsn1_extract_ig_peraih( $lines, $clean_caption ) {
    $strip_leading_symbol = function( $s ) {
        return trim( preg_replace( '/^[^\p{L}\p{N}#]+/u', '', (string) $s ) );
    };

    // 1. Format berlabel eksplisit ("Nama: ...", "Peraih: ...", "Atlet: ...", "Tim: ...", dll.)
    foreach ( $lines as $line ) {
        $clean_l = $strip_leading_symbol( $line );
        if ( preg_match( '/^(?:nama(?:\s+(?:siswa|siswi|peserta|peraih|tim))?|peraih(?:\s+(?:prestasi|medali|juara))?|atlet|atlit|peserta|siswa(?:\/i)?|siswi|tim|kontingen|ananda|oleh)\s*[:\-]\s*(.+)$/iu', $clean_l, $matches ) ) {
            $cand = mtsn1_clean_ig_peraih_candidate( $matches[1] );
            if ( ! empty( $cand ) ) {
                return $cand;
            }
        }
    }

    // 2. Baris berdiri sendiri berpola "Nama Siswa (Kelas VIII - 8)" atau "Nama Siswa Kelas IX-2"
    $class_winners = [];
    foreach ( $lines as $line ) {
        $line_norm = $strip_leading_symbol( preg_replace( '/#\S+/u', '', $line ) );
        $line_norm = trim( preg_replace( '/\s+/', ' ', str_replace( [ '–', '—' ], '-', $line_norm ) ) );
        if ( empty( $line_norm ) ) {
            continue;
        }
        // Hindari baris deskripsi/kategori/juara
        if ( preg_match( '/^(?:kategori|juara|pada|dalam|selamat|alhamdulillah|catatan|diselenggarakan|tingkat)\b/iu', $line_norm ) ) {
            continue;
        }

        if ( preg_match( '/^([A-Za-z\p{L}\.\'\`\-\s]{3,70}?\(\s*(?:(?:Kelas|Kls\.?)\s+)?(?:VII|VIII|IX|[789])(?:\s*[-\.\/\s]*[A-Za-z0-9]{1,3})?\s*\))\s*\.?$/iu', $line_norm, $matches )
            || preg_match( '/^([A-Za-z\p{L}\.\'\`\-\s]{3,70}?\s+Kelas\s+(?:VII|VIII|IX|[789])(?:\s*[-\.\/\s]*[A-Za-z0-9]{1,3})?)\s*\.?$/iu', $line_norm, $matches ) ) {
            $cand = mtsn1_clean_ig_peraih_candidate( $matches[1] );
            if ( ! empty( $cand ) ) {
                $class_winners[] = $cand;
            }
        }
    }
    if ( ! empty( $class_winners ) ) {
        return implode( ', ', array_slice( array_unique( $class_winners ), 0, 4 ) );
    }

    // 3. Baris tepat setelah baris peringkat ("Juara : 3" diikuti baris nama tanpa label kelas)
    $count_lines = count( $lines );
    for ( $i = 0; $i < $count_lines - 1; $i++ ) {
        $curr = $strip_leading_symbol( str_replace( [ '–', '—' ], '-', $lines[ $i ] ) );
        if ( preg_match( '/^(?:juara(?:\s+(?:umum|harapan))?\s*[:\-]?\s*(?:\d+(?:\s*(?:&|,|dan)\s*\d+)*|I{1,3}|pertama|kedua|ketiga)?|peraih\s+medali\s+\w+|medali\s+(?:emas|perak|perunggu)|gold\s+medal|silver\s+medal|bronze\s+medal)$/iu', $curr ) ) {
            $next = $strip_leading_symbol( preg_replace( '/#\S+/u', '', $lines[ $i + 1 ] ) );
            $word_count = count( array_filter( explode( ' ', preg_replace( '/\s+/', ' ', $next ) ) ) );
            if ( $word_count >= 2 && $word_count <= 7
                && ! preg_match( '/^(?:kategori|pada|dalam|selamat|juara|kejuaraan|olimpiade|kompetisi|turnamen|tournament|festival|lomba|porseni|ksm|osn|percasi|bidang|cabang|tingkat|hari|tanggal|tempat|alhamdulillah)\b/iu', $next )
                && ! preg_match( '/[:\.!\?]/', trim( $next, '.' ) ) ) {
                $cand = mtsn1_clean_ig_peraih_candidate( $next );
                if ( ! empty( $cand ) ) {
                    return $cand;
                }
            }
        }
    }

    // 4. Pola kalimat narasi ("yang diraih oleh ...", "ditorehkan oleh ...", "mengantarkan ... meraih ...", "atas nama ...", "ananda ...")
    $caption_flat = preg_replace( '/\s+/', ' ', str_replace( [ '–', '—' ], '-', $clean_caption ) );
    $prose_patterns = [
        '/(?:diraih|ditorehkan|diperoleh|dipersembahkan|dimenangkan)\s+oleh\s+([^\n]+?)(?=\s+(?:dalam\s+(?:ajang|rangka)|pada\s+(?:ajang|kejuaraan|lomba)|sebagai|sebegai|meraih)\b|(?<!\b[A-Za-z])(?<!\bMuh)(?<!\bMoh)(?<!\bAch)(?<!\bMoch)(?<!\bDrs)(?<!\bDra)\.(?:\s|$)|[!\?\n]|$)/iu',
        '/\bmengantarkan\s+((?:tim|regu|kontingen|marching\s+band|ekstra\s*kurikuler|ekskul)\s+[^\n]+?)\s+meraih\b/iu',
        '/\b(?:atas\s+nama|ananda)\s+([A-Za-z\p{L}0-9\s\.\'\`\(\)\-]+?)(?=[!\?\n,;]|(?<!\b[A-Za-z])(?<!\bMuh)(?<!\bMoh)(?<!\bAch)(?<!\bMoch)(?<!\bDrs)(?<!\bDra)\.(?:\s|$)|\s+(?:siswa|dalam|pada|sebagai|sebegai|meraih)\b|$)/iu',
    ];

    foreach ( $prose_patterns as $pattern ) {
        if ( preg_match( $pattern, $caption_flat, $matches ) ) {
            $cand = mtsn1_clean_ig_peraih_candidate( $matches[1] );
            if ( ! empty( $cand ) ) {
                // Rapikan huruf kapital awal untuk frasa tim huruf kecil ("tim futsal..." -> "Tim Futsal...")
                if ( preg_match( '/^(?:tim|regu|kontingen)\s+/i', $cand ) && ctype_lower( substr( $cand, 0, 1 ) ) ) {
                    $cand = preg_replace_callback( '/\b(tim|futsal|voli|basket|pramuka|robotik|paskibra|mtsn)\b/i', function( $m ) {
                        return strcasecmp( $m[1], 'mtsn' ) === 0 ? 'MTsN' : ucfirst( strtolower( $m[1] ) );
                    }, $cand );
                }
                return $cand;
            }
        }
    }

    return '';
}

/**
 * Susun Judul Postingan yang Deskriptif dari Caption IG
 */
function mtsn1_build_ig_title( $lines, $clean_caption ) {
    $is_greeting_only = function( $str ) {
        $s = trim( preg_replace( '/[^\p{L}\p{N}\s&]/u', '', $str ) );
        return (bool) preg_match( '/^(?:selamat(?:\s*(?:dan|&)\s*sukses)?|alhamdulillah(?:\s+wasyukurillah)?|tahniah|congratulations|proud|bangga)$/iu', $s );
    };
    $is_bare_rank = function( $str ) {
        return (bool) preg_match( '/^(?:juara(?:\s+(?:umum|harapan))?\s*[:\-]?\s*(?:\d+(?:\s*(?:&|,|dan)\s*\d+)*|I{1,3}|pertama|kedua|ketiga)?|medali\s+(?:emas|perak|perunggu)|gold\s+medal|silver\s+medal|bronze\s+medal)$/iu', trim( $str ) );
    };
    $extract_rank = function( $text ) {
        if ( preg_match( '/\b(Juara\s+(?:Harapan\s+(?:[123]|I{1,3})|Umum\s*(?:\d+|I{1,3})?|I{1,3}|\d+(?:\s*(?:&|,|dan)\s*\d+)*)|Juara\s*[:\-]\s*(?:I{1,3}|\d+(?:\s*(?:&|,|dan)\s*\d+)*)|Medali\s+(?:Emas|Perak|Perunggu)|(?:Gold|Silver|Bronze)\s+Medals?)\b/iu', $text, $m ) ) {
            return trim( preg_replace( '/\s*[:\-]\s*/', ' ', preg_replace( '/\s+/', ' ', $m[1] ) ) );
        }
        return '';
    };

    // 1. Cek jika format terstruktur (mis. baris "Juara : 3" + baris "Pada Kejuaraan ..." / "Dalam ajang ...")
    $found_rank     = '';
    $found_kategori = '';
    $found_event    = '';

    // 1. Cek jika format terstruktur (mis. baris "Juara : 3" + baris "Pada Kejuaraan ..." / "Kejuaraan ...")
    $found_rank     = '';
    $found_kategori = '';
    $found_event    = '';

    foreach ( $lines as $line ) {
        $cl = trim( preg_replace( '/#\S+/u', '', $line ) );
        $cl = trim( preg_replace( '/^[^\p{L}\p{N}]+/u', '', $cl ) );
        $cl = trim( preg_replace( '/\s+/', ' ', $cl ) );
        if ( empty( $cl ) ) {
            continue;
        }
        if ( empty( $found_rank ) && $is_bare_rank( $cl ) ) {
            $found_rank = $extract_rank( $cl );
        } elseif ( preg_match( '/^Kategori\s*[:\-]\s*(.+)$/iu', $cl, $km ) ) {
            $found_kategori = trim( $km[1], " .," );
        } elseif ( empty( $found_event ) && preg_match( '/^(?:(?:Pada|Dalam)\s+(?:ajang\s+)?)?((?:Kejuaraan|Olimpiade|Kompetisi|Turnamen|Tournament|Festival|Lomba|Porseni|KSM|OSN|Percasi|Ajang|Event)\b.+)$/iu', $cl, $em ) ) {
            $ev = trim( $em[1] );
            $ev = preg_replace( '/\s*\(\s*Catatan\s*:.*$/iu', '', $ev );
            $ev = preg_replace( '/\s+(?:yang\s+diselenggarakan|pada\s+tanggal|bertujuan|bertempat)\b.*$/iu', '', $ev );
            $found_event = trim( $ev, " .,-" );
        }
    }

    if ( ! empty( $found_rank ) && ! empty( $found_event ) ) {
        $composed = $found_rank . ' ' . $found_event;
        if ( ! empty( $found_kategori ) && mb_strlen( $composed . ' (' . $found_kategori . ')' ) <= 135 ) {
            $composed .= ' (' . $found_kategori . ')';
        }
        return $composed;
    }

    // Ekstrak nama ajang dari kalimat "dalam ajang ..." / "pada ajang ..." sebagai pengayaan judul narasi
    $ajang_event = $found_event;
    if ( empty( $ajang_event ) && preg_match( '/\b(?:dalam|pada)\s+(?:ajang|kejuaraan)\s+([^\.!?\n]+?)(?=\s+(?:yang\s+diselenggarakan|di\s+kota|bertujuan|bertempat)|[\.!?\n]|$)/iu', $clean_caption, $am ) ) {
        $ajang_cand = trim( preg_replace( '/#\S+/u', '', $am[1] ), " .,-" );
        if ( mb_strlen( $ajang_cand ) >= 4 && mb_strlen( $ajang_cand ) <= 80 ) {
            $ajang_event = $ajang_cand;
        }
    }

    // 2. Cari baris headline yang mengandung kata kunci prestasi (abaikan sapaan singkat "Selamat & Sukses" dan baris angka "Juara : 3")
    $title = '';
    foreach ( $lines as $line ) {
        $cleaned_line = trim( preg_replace( '/#\S+/u', '', $line ) );
        $cleaned_line = trim( preg_replace( '/\s+/', ' ', $cleaned_line ) );
        $struct_line  = trim( preg_replace( '/^[^\p{L}\p{N}]+/u', '', $cleaned_line ) );
        if ( empty( $struct_line ) || $is_greeting_only( $struct_line ) || $is_bare_rank( $struct_line ) ) {
            continue;
        }
        if ( preg_match( '/\b(Juara|Medal|Medali|Emas|Perak|Perunggu|Gold|Silver|Bronze|Finalis|Terbaik|Pemenang|Kompetisi|Kejuaraan|Olimpiade)\b/iu', $struct_line ) ) {
            // Jika berupa kalimat pembuka panjang ("Dengan kekompakan..., berhasil meraih JUARA..."), ringkas ke inti kejuaraan
            if ( preg_match( '/^Dengan\s+.+?\bberhasil\s+meraih\s+([^\.!?\n]+?)(?:[\.!?\n]|$)/iu', $struct_line, $pm ) ) {
                $core_achievement = trim( preg_replace( '/[^\p{L}\p{N}\s\-\(\)\/\.&\'\’]/u', '', $pm[1] ) );
                if ( ! empty( $core_achievement ) ) {
                    $title = $core_achievement;
                    if ( ! empty( $ajang_event ) && stripos( $title, $ajang_event ) === false && mb_strlen( $title . ' – ' . $ajang_event ) <= 135 ) {
                        $title .= ' – ' . $ajang_event;
                    }
                    break;
                }
            }
            $title = $cleaned_line;
            break;
        }
    }

    // Fallback ke baris yang menyebut 'Selamat' hanya jika memang kalimat panjang (bukan sekadar 'Selamat & Sukses')
    if ( empty( $title ) ) {
        foreach ( $lines as $line ) {
            $cleaned_line = trim( preg_replace( '/#\S+/u', '', $line ) );
            if ( ! empty( $cleaned_line ) && ! $is_greeting_only( $cleaned_line ) && stripos( $cleaned_line, 'Selamat' ) !== false ) {
                $title = $cleaned_line;
                break;
            }
        }
    }

    // Fallback ke baris pertama non-greeting
    if ( empty( $title ) ) {
        foreach ( $lines as $line ) {
            $cleaned_line = trim( preg_replace( '/#\S+/u', '', $line ) );
            $alpha_only   = trim( preg_replace( '/[^\p{L}\p{N}]/u', '', $cleaned_line ) );
            if ( ! empty( $alpha_only ) && ! $is_greeting_only( $cleaned_line ) && ! $is_bare_rank( $cleaned_line ) ) {
                $title = $cleaned_line;
                break;
            }
        }
    }

    if ( ! empty( $found_rank ) && ! empty( $title ) && ! preg_match( '/\b(Juara|Medal|Medali|Emas|Perak|Perunggu|Gold|Silver|Bronze|Finalis|Harapan|Umum)\b/iu', $title ) ) {
        $title = $found_rank . ' ' . $title;
    }

    $title = trim( strip_tags( $title ) );
    if ( mb_strlen( $title ) > 140 ) {
        $title = mb_substr( $title, 0, 137 ) . '...';
    }
    if ( empty( $title ) ) {
        $title = 'Prestasi Siswa MTsN 1 Blitar';
    }

    return $title;
}

/**
 * Normalisasi Label Tingkat Kejuaraan ke 5 Kategori Baku Website
 */
function mtsn1_normalize_tingkat_label( $raw ) {
    $cap_upper = strtoupper( trim( (string) $raw ) );
    if ( strpos( $cap_upper, 'INTERNASIONAL' ) !== false || strpos( $cap_upper, 'INTERNATIONAL' ) !== false || strpos( $cap_upper, 'WORLD' ) !== false ) {
        return 'Internasional';
    }
    if ( strpos( $cap_upper, 'NASIONAL' ) !== false || strpos( $cap_upper, 'INDONESIA' ) !== false || strpos( $cap_upper, 'SE-INDONESIA' ) !== false ) {
        return 'Nasional';
    }
    if ( strpos( $cap_upper, 'PROVINSI' ) !== false || strpos( $cap_upper, 'JAWA TIMUR' ) !== false || strpos( $cap_upper, 'SE-JATIM' ) !== false || strpos( $cap_upper, 'JATIM' ) !== false || strpos( $cap_upper, 'KARESIDENAN' ) !== false || strpos( $cap_upper, 'SE-EKS' ) !== false || strpos( $cap_upper, 'SE-JAWA' ) !== false ) {
        return 'Provinsi';
    }
    if ( strpos( $cap_upper, 'KECAMATAN' ) !== false || strpos( $cap_upper, 'KEC.' ) !== false || strpos( $cap_upper, 'WONODADI' ) !== false ) {
        return 'Kecamatan';
    }
    return 'Kabupaten/Kota';
}

/**
 * Bandingkan prioritas tingkat (untuk memilih tingkat tertinggi saat menggabungkan multi-prestasi)
 */
function mtsn1_pick_highest_tingkat( $tingkat_list ) {
    $rank_map = [
        'Internasional'  => 5,
        'Nasional'       => 4,
        'Provinsi'       => 3,
        'Kabupaten/Kota' => 2,
        'Kecamatan'      => 1,
    ];
    $best       = 'Kabupaten/Kota';
    $best_score = 0;

    foreach ( (array) $tingkat_list as $raw ) {
        $norm  = mtsn1_normalize_tingkat_label( $raw );
        $score = $rank_map[ $norm ] ?? 2;
        if ( $score > $best_score ) {
            $best_score = $score;
            $best       = $norm;
        }
    }

    return $best;
}

/**
 * Smart Parser Caption Instagram
 * Mengekstrak Judul, Peraih Prestasi, dan Tingkat Kejuaraan dari teks postingan IG
 */
function mtsn1_parse_ig_caption( $caption ) {
    $clean_caption = trim( html_entity_decode( (string) $caption, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
    $lines = array_values( array_filter( array_map( 'trim', explode( "\n", $clean_caption ) ) ) );

    // 1. Ekstrak Tingkat
    $tingkat = mtsn1_normalize_tingkat_label( $clean_caption );

    // 2. Ekstrak Nama Peraih (mendukung label, format "Nama (Kelas)", baris setelah Juara, dan kalimat narasi)
    $peraih = mtsn1_extract_ig_peraih( $lines, $clean_caption );

    // 3. Tentukan Judul Postingan yang Deskriptif
    $title = mtsn1_build_ig_title( $lines, $clean_caption );

    return [
        'title'   => $title,
        'peraih'  => $peraih,
        'tingkat' => $tingkat,
        // Hanya simpan judul/peringkat/tingkat/nama peraih tanpa memasukkan caption & hashtag IG ke artikel
        'content' => '',
    ];
}

/**
 * Cari model Gemini Flash aktif dari endpoint v1beta/models bila model default tidak ditemukan (404)
 */
function mtsn1_discover_gemini_flash_model( $api_key ) {
    $cache_key = 'mtsn1_gemini_live_model_' . substr( md5( $api_key ), 0, 8 );
    $cached    = get_transient( $cache_key );
    if ( is_string( $cached ) && ! empty( $cached ) ) {
        return $cached;
    }

    $resp = wp_remote_get(
        'https://generativelanguage.googleapis.com/v1beta/models',
        [
            'timeout' => 15,
            'headers' => [ 'x-goog-api-key' => $api_key ],
        ]
    );
    if ( is_wp_error( $resp ) || (int) wp_remote_retrieve_response_code( $resp ) !== 200 ) {
        return '';
    }

    $body = json_decode( wp_remote_retrieve_body( $resp ), true );
    if ( empty( $body['models'] ) || ! is_array( $body['models'] ) ) {
        return '';
    }

    $flash_candidates = [];
    foreach ( $body['models'] as $m ) {
        $methods = $m['supportedGenerationMethods'] ?? [];
        $name    = $m['name'] ?? '';
        if ( ! in_array( 'generateContent', $methods, true ) ) {
            continue;
        }
        $short = preg_replace( '#^models/#', '', $name );
        if ( stripos( $short, 'flash' ) !== false && stripos( $short, 'tts' ) === false && stripos( $short, 'image-generation' ) === false && stripos( $short, 'thinking-exp' ) === false ) {
            $flash_candidates[] = $short;
        }
    }

    if ( empty( $flash_candidates ) ) {
        return '';
    }

    // Prioritaskan gemini-flash-latest atau versi flash terbaru non-lite dulu
    usort( $flash_candidates, function( $a, $b ) {
        $score = function( $s ) {
            if ( $s === 'gemini-flash-latest' ) return 1000;
            $base = ( stripos( $s, 'lite' ) === false ) ? 500 : 100;
            if ( preg_match( '/gemini-(\d+(?:\.\d+)?)/i', $s, $m ) ) {
                $base += floatval( $m[1] ) * 10;
            }
            if ( stripos( $s, 'preview' ) !== false || stripos( $s, 'exp' ) !== false ) {
                $base -= 5;
            }
            return $base;
        };
        return $score( $b ) <=> $score( $a );
    } );

    $picked = $flash_candidates[0];
    set_transient( $cache_key, $picked, HOUR_IN_SECONDS );
    return $picked;
}

/**
 * Susun daftar model Gemini kandidat secara berurutan (tanpa duplikasi)
 */
function mtsn1_get_gemini_candidate_models( $preferred_model = '' ) {
    $candidates = array_filter( array_unique( [
        trim( (string) $preferred_model ),
        'gemini-flash-latest',
        'gemini-3.5-flash',
        'gemini-2.5-flash',
        'gemini-2.5-flash-lite',
    ] ) );
    return array_values( $candidates );
}

/**
 * Siapkan data gambar lokal (maks lebar 1200px, base64) agar ringan & tajam dikirim ke Gemini Vision
 */
function mtsn1_prepare_image_for_gemini_vision( $file_path ) {
    if ( empty( $file_path ) || ! file_exists( $file_path ) || ! is_readable( $file_path ) ) {
        return new WP_Error( 'missing_image_file', 'File gambar flyer tidak ditemukan di server.' );
    }

    $img_info = @getimagesize( $file_path );
    $allowed  = [ 'image/jpeg', 'image/png', 'image/webp', 'image/gif' ];
    if ( ! $img_info || empty( $img_info['mime'] ) || ! in_array( $img_info['mime'], $allowed, true ) ) {
        return new WP_Error( 'invalid_image_mime', 'Format file bukan gambar flyer yang didukung AI.' );
    }

    $mime   = $img_info['mime'];
    $width  = (int) ( $img_info[0] ?? 0 );
    $height = (int) ( $img_info[1] ?? 0 );
    $size   = @filesize( $file_path );

    // Perkecil sementara di memori jika lebar > 1200px atau ukuran > 1.2 MB agar cepat dan hemat token
    if ( ( $width > 1200 || $size > 1200000 ) && function_exists( 'imagejpeg' ) ) {
        $src = null;
        if ( $mime === 'image/jpeg' ) $src = @imagecreatefromjpeg( $file_path );
        elseif ( $mime === 'image/png' ) $src = @imagecreatefrompng( $file_path );
        elseif ( $mime === 'image/webp' && function_exists( 'imagecreatefromwebp' ) ) $src = @imagecreatefromwebp( $file_path );
        elseif ( $mime === 'image/gif' ) $src = @imagecreatefromgif( $file_path );

        if ( $src ) {
            $max_w = 1200;
            if ( $width > $max_w ) {
                $new_w   = $max_w;
                $new_h   = max( 1, intval( $height * ( $max_w / $width ) ) );
                $resized = imagecreatetruecolor( $new_w, $new_h );
                $white   = imagecolorallocate( $resized, 255, 255, 255 );
                imagefill( $resized, 0, 0, $white );
                imagecopyresampled( $resized, $src, 0, 0, 0, 0, $new_w, $new_h, $width, $height );
                imagedestroy( $src );
                $src = $resized;
            }
            ob_start();
            imagejpeg( $src, null, 85 );
            $bytes = ob_get_clean();
            imagedestroy( $src );

            if ( ! empty( $bytes ) ) {
                return [
                    'mime_type' => 'image/jpeg',
                    'data'      => base64_encode( $bytes ),
                ];
            }
        }
    }

    $raw = @file_get_contents( $file_path );
    if ( empty( $raw ) ) {
        return new WP_Error( 'read_image_failed', 'Gagal membaca data biner gambar flyer.' );
    }

    return [
        'mime_type' => $mime,
        'data'      => base64_encode( $raw ),
    ];
}

/**
 * Ekstrak JSON bersih dari respons teks AI
 */
function mtsn1_extract_json_from_ai_text( $raw_text ) {
    $text = trim( (string) $raw_text );
    $text = preg_replace( '/^\s*```(?:json)?\s*/i', '', $text );
    $text = preg_replace( '/\s*```\s*$/', '', $text );
    $text = trim( $text );

    $decoded = json_decode( $text, true );
    if ( is_array( $decoded ) ) {
        return $decoded;
    }

    $first = strpos( $text, '{' );
    $last  = strrpos( $text, '}' );
    if ( $first !== false && $last !== false && $last > $first ) {
        $sub     = substr( $text, $first, $last - $first + 1 );
        $decoded = json_decode( $sub, true );
        if ( is_array( $decoded ) ) {
            return $decoded;
        }
    }

    return null;
}

/**
 * Panggil API Google Gemini Vision untuk mengekstrak prestasi, nama siswa, cabang, dan tingkat dari gambar flyer (+ opsional caption)
 */
function mtsn1_analyze_flyer_with_gemini_vision( $image_path, $caption = '', $settings = null ) {
    if ( null === $settings ) {
        $settings = mtsn1_get_ig_sync_settings();
    }

    $api_key = trim( (string) ( $settings['ai_api_key'] ?? '' ) );
    if ( empty( $api_key ) ) {
        return new WP_Error( 'missing_ai_key', 'Gemini API Key belum diisi.' );
    }

    $img_payload = mtsn1_prepare_image_for_gemini_vision( $image_path );
    if ( is_wp_error( $img_payload ) ) {
        return $img_payload;
    }

    $caption_clean = trim( wp_strip_all_tags( (string) $caption ) );
    $prompt = "Anda adalah sistem ekstraktor data prestasi siswa MTsN 1 Blitar dari gambar flyer Instagram.\n"
        . "TUGAS: Baca seluruh teks di dalam GAMBAR FLYER dengan sangat teliti, lalu padukan dengan CAPTION IG (jika ada informasi tambahan seperti kelas siswa atau nama ajang).\n\n"
        . "ATURAN PENTING:\n"
        . "1. Hanya ekstrak fakta yang benar-benar tertulis pada gambar atau caption. JANGAN mengarang nama siswa atau juara.\n"
        . "2. Jika pada 1 flyer terdapat LEBIH DARI 1 PRESTASI (misalnya 1 siswa meraih 2 juara sekaligus seperti 'Juara 1 Sumo 3 kg' dan 'Juara 1 Soccer berkaki', ATAU terdapat lebih dari 1 siswa berprestasi pada 1 flyer), wajib pisahkan setiap capaian menjadi elemen terpisah di dalam array `achievements`.\n"
        . "3. Untuk setiap item prestasi:\n"
        . "   - `peraih`: Nama lengkap siswa atau nama tim/ekstrakurikuler peraih prestasi. Sertakan kelas jika tercantum (contoh: 'Nadine Syafira Kusmianto' atau 'Fenita Tri Oktaviani (VIII-8)'). Kosongkan string '' jika tidak tertulis sama sekali.\n"
        . "   - `peringkat`: Peringkat kejuaraan baku, misal 'Juara 1', 'Juara 2', 'Juara 3', 'Juara Harapan 1', 'Juara Umum', 'Gold Medal', 'Silver Medal', 'Bronze Medal', 'Finalis'.\n"
        . "   - `cabang`: Bidang/lomba/kategori spesifik (misal 'Sumo 3 Kg Kategori Open', 'Soccer Berkaki', 'Kelas D Putri Pra Remaja', 'Futsal', 'Olimpiade IPA').\n"
        . "   - `title`: Judul prestasi Indonesia yang ringkas, lengkap, dan resmi tanpa hashtag dan tanpa kata 'Selamat & Sukses', maksimal 135 karakter. Format: '<Peringkat> <Cabang> – <Nama Ajang Tahun>'.\n"
        . "   - `tingkat`: Pilih PERSIS SALAH SATU dari 5 nilai ini: 'Internasional', 'Nasional', 'Provinsi', 'Kabupaten/Kota', 'Kecamatan'.\n"
        . "     Panduan tingkat: Internasional/World/Malaysia/antarnegara -> 'Internasional'; Nasional/Se-Indonesia -> 'Nasional'; Provinsi/Jawa Timur/Jatim/Se-Eks Karesidenan/Karesidenan/Se-Jawa -> 'Provinsi'; Blitar Raya/Kabupaten/Kota -> 'Kabupaten/Kota'; Kecamatan/Wonodadi -> 'Kecamatan'.\n"
        . "4. Balas HANYA dalam format JSON valid dengan struktur persis berikut:\n"
        . "{\n"
        . "  \"event_name\": \"Nama Ajang & Tahun\",\n"
        . "  \"tingkat\": \"Kabupaten/Kota\",\n"
        . "  \"achievements\": [\n"
        . "    {\n"
        . "      \"peraih\": \"...\",\n"
        . "      \"peringkat\": \"...\",\n"
        . "      \"cabang\": \"...\",\n"
        . "      \"title\": \"...\",\n"
        . "      \"tingkat\": \"...\"\n"
        . "    }\n"
        . "  ]\n"
        . "}\n\n"
        . "CAPTION IG PENDUKUNG:\n" . ( ! empty( $caption_clean ) ? $caption_clean : '(Tidak ada caption)' );

    $models         = mtsn1_get_gemini_candidate_models( $settings['ai_model'] ?? 'gemini-flash-latest' );
    $discovered_try = false;
    $last_error     = new WP_Error( 'ai_request_failed', 'Gagal menghubungi Gemini API.' );

    for ( $idx = 0; $idx < count( $models ); $idx++ ) {
        $model    = $models[ $idx ];
        $endpoint = sprintf( 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent', rawurlencode( $model ) );

        $payload = [
            'contents' => [
                [
                    'role'  => 'user',
                    'parts' => [
                        [ 'text' => $prompt ],
                        [
                            'inline_data' => [
                                'mime_type' => $img_payload['mime_type'],
                                'data'      => $img_payload['data'],
                            ],
                        ],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature'      => 0.1,
                'responseMimeType' => 'application/json',
            ],
        ];

        $response = wp_remote_post( $endpoint, [
            'timeout' => 35,
            'headers' => [
                'Content-Type'   => 'application/json',
                'x-goog-api-key' => $api_key,
            ],
            'body' => wp_json_encode( $payload ),
        ] );

        if ( is_wp_error( $response ) ) {
            $last_error = $response;
            continue;
        }

        $code = (int) wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $code === 404 ) {
            if ( ! $discovered_try ) {
                $discovered_try = true;
                $live_model     = mtsn1_discover_gemini_flash_model( $api_key );
                if ( ! empty( $live_model ) && ! in_array( $live_model, $models, true ) ) {
                    array_splice( $models, $idx + 1, 0, [ $live_model ] );
                }
            }
            $last_error = new WP_Error( 'ai_model_not_found', $body['error']['message'] ?? "Model $model tidak tersedia." );
            continue;
        }

        if ( $code !== 200 ) {
            $err_msg    = $body['error']['message'] ?? "HTTP $code dari Gemini API";
            $last_error = new WP_Error( 'ai_http_error', $err_msg );
            // Jika API Key salah (400 INVALID_ARGUMENT key / 401 / 403), hentikan loop segera
            if ( $code === 401 || $code === 403 || stripos( $err_msg, 'API key' ) !== false ) {
                break;
            }
            continue;
        }

        $raw_text = '';
        $parts    = $body['candidates'][0]['content']['parts'] ?? [];
        foreach ( $parts as $pt ) {
            if ( ! empty( $pt['text'] ) ) {
                $raw_text .= $pt['text'];
            }
        }

        $parsed_json = mtsn1_extract_json_from_ai_text( $raw_text );
        if ( ! is_array( $parsed_json ) ) {
            $last_error = new WP_Error( 'ai_invalid_json', 'Respons AI bukan JSON yang valid.' );
            continue;
        }

        $raw_items = $parsed_json['achievements'] ?? [];
        if ( empty( $raw_items ) && ! empty( $parsed_json['title'] ) ) {
            $raw_items = [ $parsed_json ];
        }

        $event_name      = trim( preg_replace( '/#\S+/u', '', strip_tags( (string) ( $parsed_json['event_name'] ?? '' ) ) ) );
        $global_tingkat  = mtsn1_normalize_tingkat_label( ( $parsed_json['tingkat'] ?? '' ) . ' ' . $event_name . ' ' . $caption_clean );
        $clean_items     = [];

        foreach ( (array) $raw_items as $it ) {
            if ( ! is_array( $it ) ) {
                continue;
            }
            $peringkat = trim( preg_replace( '/#\S+/u', '', strip_tags( (string) ( $it['peringkat'] ?? '' ) ) ) );
            $cabang    = trim( preg_replace( '/#\S+/u', '', strip_tags( (string) ( $it['cabang'] ?? '' ) ) ) );
            $title_it  = trim( preg_replace( '/#\S+/u', '', strip_tags( (string) ( $it['title'] ?? '' ) ) ) );
            $peraih_it = trim( preg_replace( '/#\S+/u', '', strip_tags( (string) ( $it['peraih'] ?? '' ) ) ) );
            $peraih_it = trim( preg_replace( '/\s+/', ' ', $peraih_it ), " .,-" );

            // Tolak nama generik jika AI tetap menuliskannya
            if ( preg_match( '/^(?:perwakilan|peserta\s+didik|siswa(?:\s+mtsn\s+1\s+blitar)?|mtsn\s+1\s+blitar)$/iu', $peraih_it ) ) {
                $peraih_it = '';
            }

            if ( empty( $title_it ) && ! empty( $peringkat ) ) {
                $title_it = trim( $peringkat . ( ! empty( $cabang ) ? ' ' . $cabang : '' ) . ( ! empty( $event_name ) ? ' – ' . $event_name : '' ) );
            }
            if ( empty( $title_it ) ) {
                continue;
            }
            if ( mb_strlen( $title_it ) > 140 ) {
                $title_it = mb_substr( $title_it, 0, 137 ) . '...';
            }

            $tingkat_it = mtsn1_normalize_tingkat_label( ( $it['tingkat'] ?? $global_tingkat ) . ' ' . $title_it . ' ' . $event_name );

            $clean_items[] = [
                'title'      => $title_it,
                'peraih'     => $peraih_it,
                'peringkat'  => $peringkat,
                'cabang'     => $cabang,
                'event_name' => $event_name,
                'tingkat'    => $tingkat_it,
                'content'    => '',
            ];
        }

        if ( empty( $clean_items ) ) {
            $last_error = new WP_Error( 'ai_empty_achievements', 'AI tidak menemukan detail prestasi di dalam gambar.' );
            continue;
        }

        return [
            'model'        => $model,
            'event_name'   => $event_name,
            'tingkat'      => mtsn1_pick_highest_tingkat( array_column( $clean_items, 'tingkat' ) ),
            'achievements' => $clean_items,
        ];
    }

    return $last_error;
}

/**
 * Gabungkan beberapa item prestasi dari 1 flyer menjadi 1 entri postingan berjudul lengkap
 */
function mtsn1_merge_ai_achievements_to_single_entry( $ai_result ) {
    $items      = $ai_result['achievements'] ?? [];
    $event_name = trim( (string) ( $ai_result['event_name'] ?? '' ) );

    $peraih_list = [];
    $short_parts = [];
    $tingkats    = [];

    foreach ( $items as $it ) {
        if ( ! empty( $it['peraih'] ) ) {
            $peraih_list[] = $it['peraih'];
        }
        if ( ! empty( $it['tingkat'] ) ) {
            $tingkats[] = $it['tingkat'];
        }
        $p = trim( (string) ( $it['peringkat'] ?? '' ) );
        $c = trim( (string) ( $it['cabang'] ?? '' ) );
        if ( ! empty( $p ) && ! empty( $c ) ) {
            $short_parts[] = $p . ' ' . $c;
        } elseif ( ! empty( $it['title'] ) ) {
            $short_parts[] = $it['title'];
        }
    }

    $short_parts = array_values( array_unique( $short_parts ) );
    $peraih_list = array_values( array_unique( $peraih_list ) );

    $title = implode( ' & ', $short_parts );
    if ( ! empty( $event_name ) && stripos( $title, $event_name ) === false ) {
        $title .= ' – ' . $event_name;
    }
    if ( mb_strlen( $title ) > 140 ) {
        $title = mb_substr( $title, 0, 137 ) . '...';
    }
    if ( empty( $title ) && ! empty( $items[0]['title'] ) ) {
        $title = $items[0]['title'];
    }

    return [
        'title'   => $title,
        'peraih'  => implode( ', ', $peraih_list ),
        'tingkat' => mtsn1_pick_highest_tingkat( $tingkats ),
        'content' => '',
    ];
}

/**
 * Buat slug ASCII bersih tanpa karakter emoji atau percent-encoding (%xx)
 * agar nama file gambar & permalink aman di semua server web (Linux/LiteSpeed/Cloudflare).
 */
function mtsn1_sanitize_ig_ascii_slug( $text, $fallback = 'prestasi-siswa', $max_len = 80 ) {
    $clean = preg_replace( '/%[0-9a-f]{2}/i', '-', (string) $text );
    $clean = remove_accents( $clean );
    $clean = preg_replace( '/[^a-zA-Z0-9\s\-_]/', ' ', $clean );
    $clean = sanitize_title( $clean );
    $clean = preg_replace( '/%[0-9a-f]{2}/i', '', $clean );
    $clean = trim( preg_replace( '/-+/', '-', $clean ), '-' );

    if ( $max_len > 0 && strlen( $clean ) > $max_len ) {
        $clean = trim( substr( $clean, 0, $max_len ), '-' );
    }

    return ! empty( $clean ) ? $clean : $fallback;
}

/**
 * Simpan file gambar lokal sementara ke Media Library dengan konversi WebP otomatis
 */
function mtsn1_save_local_image_to_webp_attachment( $tmp_file, $title_slug, $delete_tmp = true ) {
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $img_info      = @getimagesize( $tmp_file );
    $allowed_mimes = array(
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    );
    if ( ! $img_info || empty( $img_info['mime'] ) || ! isset( $allowed_mimes[ $img_info['mime'] ] ) ) {
        if ( $delete_tmp ) {
            @unlink( $tmp_file );
        }
        return new WP_Error( 'invalid_image_type', 'Berkas yang diunduh bukan gambar valid (JPG/PNG/WebP/GIF).' );
    }

    $upload_dir     = wp_upload_dir();
    $clean_slug     = mtsn1_sanitize_ig_ascii_slug( $title_slug, 'flyer', 80 );
    $base_candidate = 'prestasi-ig-' . $clean_slug . '-' . time();
    $unique_webp    = wp_unique_filename( $upload_dir['path'], $base_candidate . '.webp' );
    $filename_base  = pathinfo( $unique_webp, PATHINFO_FILENAME );
    $final_path     = $upload_dir['path'] . '/' . $filename_base . '.webp';
    $final_url      = $upload_dir['url'] . '/' . $filename_base . '.webp';

    $converted = false;

    if ( function_exists( 'imagewebp' ) ) {
        $mime    = $img_info['mime'];
        $src_img = null;

        if ( $mime === 'image/jpeg' ) {
            $src_img = @imagecreatefromjpeg( $tmp_file );
        } elseif ( $mime === 'image/png' ) {
            $src_img = @imagecreatefrompng( $tmp_file );
        } elseif ( $mime === 'image/webp' ) {
            $src_img = @imagecreatefromwebp( $tmp_file );
        } elseif ( $mime === 'image/gif' ) {
            $src_img = @imagecreatefromgif( $tmp_file );
        }

        if ( $src_img ) {
            $width  = imagesx( $src_img );
            $height = imagesy( $src_img );
            $max_w  = 1200;

            if ( $width > $max_w ) {
                $new_w       = $max_w;
                $new_h       = max( 1, intval( $height * ( $max_w / $width ) ) );
                $resized_img = imagecreatetruecolor( $new_w, $new_h );
                imagecopyresampled( $resized_img, $src_img, 0, 0, 0, 0, $new_w, $new_h, $width, $height );
                imagedestroy( $src_img );
                $src_img = $resized_img;
            }

            $converted = imagewebp( $src_img, $final_path, 85 );
            imagedestroy( $src_img );
        }
    }

    if ( ! $converted ) {
        $ext        = $allowed_mimes[ $img_info['mime'] ];
        $final_path = $upload_dir['path'] . '/' . $filename_base . '.' . $ext;
        $final_url  = $upload_dir['url'] . '/' . $filename_base . '.' . $ext;
        @copy( $tmp_file, $final_path );
    }

    if ( $delete_tmp ) {
        @unlink( $tmp_file );
    }

    $attachment = [
        'guid'           => $final_url,
        'post_mime_type' => $converted ? 'image/webp' : ( $img_info['mime'] ?? 'image/jpeg' ),
        'post_title'     => sanitize_text_field( $title_slug ),
        'post_content'   => '',
        'post_status'    => 'inherit',
    ];

    $attach_id = wp_insert_attachment( $attachment, $final_path );
    if ( ! is_wp_error( $attach_id ) ) {
        $attach_data = wp_generate_attachment_metadata( $attach_id, $final_path );
        wp_update_attachment_metadata( $attach_id, $attach_data );
        return $attach_id;
    }

    return new WP_Error( 'attach_failed', 'Gagal mendaftarkan lampiran gambar ke media library' );
}

/**
 * Unduh Gambar dan Otomatis Konversi ke WebP Ringan (< 100 KB)
 */
function mtsn1_download_and_convert_to_webp( $image_url, $title_slug ) {
    require_once ABSPATH . 'wp-admin/includes/file.php';
    $tmp_file = download_url( $image_url, 30 );
    if ( is_wp_error( $tmp_file ) ) {
        return $tmp_file;
    }
    return mtsn1_save_local_image_to_webp_attachment( $tmp_file, $title_slug, true );
}

/**
 * Eksekusi Pembuatan Post Prestasi dari Data Instagram (Mendukung AI Vision OCR & Multi-Prestasi)
 */
function mtsn1_create_prestasi_from_ig_data( $item ) {
    global $wpdb;

    $media_id   = sanitize_text_field( $item['media_id'] ?? '' );
    $permalink  = esc_url_raw( $item['permalink'] ?? '' );
    $caption    = sanitize_textarea_field( $item['caption'] ?? '' );
    $image_url  = esc_url_raw( $item['image_url'] ?? '' );
    $post_date  = ! empty( $item['timestamp'] ) ? gmdate( 'Y-m-d H:i:s', strtotime( $item['timestamp'] ) ) : current_time( 'mysql' );

    if ( empty( $image_url ) ) {
        return new WP_Error( 'no_image', 'Image URL tidak boleh kosong.' );
    }

    // Cek duplikasi: apakah media_id atau permalink sudah pernah diimport
    if ( ! empty( $media_id ) ) {
        $existing = $wpdb->get_var( $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_instagram_media_id' AND meta_value = %s LIMIT 1",
            $media_id
        ) );
        if ( $existing ) {
            return [ 'status' => 'skipped', 'message' => 'Postingan ini sudah pernah diimpor sebelumnya.', 'post_id' => $existing ];
        }
    }

    if ( ! empty( $permalink ) ) {
        $existing_url = $wpdb->get_var( $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_instagram_url' AND meta_value = %s LIMIT 1",
            $permalink
        ) );
        if ( $existing_url ) {
            return [ 'status' => 'skipped', 'message' => 'URL Instagram ini sudah ada di database.', 'post_id' => $existing_url ];
        }
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';
    $tmp_file = download_url( $image_url, 30 );
    if ( is_wp_error( $tmp_file ) ) {
        return $tmp_file;
    }

    // 1. Parsing caption teks sebagai fallback aman
    $fallback_parsed = mtsn1_parse_ig_caption( $caption );
    $settings        = mtsn1_get_ig_sync_settings();
    $status          = ! empty( $settings['default_status'] ) ? $settings['default_status'] : 'publish';
    $ai_enabled      = ! empty( $settings['ai_vision_enabled'] ) && ! empty( trim( (string) ( $settings['ai_api_key'] ?? '' ) ) );
    $ai_multi_mode   = ( ( $settings['ai_multi_mode'] ?? 'split' ) === 'merge' ) ? 'merge' : 'split';

    $entries = [ $fallback_parsed ];
    $used_ai = false;

    // 2. Jalankan AI Vision OCR membaca langsung isi gambar flyer (bila diaktifkan)
    if ( $ai_enabled ) {
        $ai_res = mtsn1_analyze_flyer_with_gemini_vision( $tmp_file, $caption, $settings );
        if ( ! is_wp_error( $ai_res ) && ! empty( $ai_res['achievements'] ) ) {
            $used_ai = true;
            if ( 'merge' === $ai_multi_mode && count( $ai_res['achievements'] ) > 1 ) {
                $entries = [ mtsn1_merge_ai_achievements_to_single_entry( $ai_res ) ];
            } else {
                $entries = $ai_res['achievements'];
            }
        }
    }

    // 3. Simpan gambar flyer ke Media Library 1x saja (dipakai bersama jika dipecah jadi >1 prestasi)
    $primary_title = ! empty( $entries[0]['title'] ) ? $entries[0]['title'] : 'prestasi-siswa';
    $attach_id     = mtsn1_save_local_image_to_webp_attachment( $tmp_file, $primary_title, true );

    $created_ids   = [];
    $created_items = [];
    $base_ts       = strtotime( $post_date );

    foreach ( $entries as $idx => $entry ) {
        $entry_ts        = $base_ts ? ( $base_ts - $idx ) : time();
        $entry_date      = gmdate( 'Y-m-d H:i:s', $entry_ts );
        $entry_title     = ! empty( $entry['title'] ) ? $entry['title'] : $fallback_parsed['title'];
        $entry_peraih    = trim( (string) ( $entry['peraih'] ?? '' ) );
        $entry_tingkat   = ! empty( $entry['tingkat'] ) ? $entry['tingkat'] : $fallback_parsed['tingkat'];

        // Lengkapi peraih dari parser caption jika AI mengosongkannya
        if ( empty( $entry_peraih ) && ! empty( $fallback_parsed['peraih'] ) ) {
            $entry_peraih = $fallback_parsed['peraih'];
        }

        $post_data = [
            'post_title'    => $entry_title,
            'post_name'     => mtsn1_sanitize_ig_ascii_slug( $entry_title, 'prestasi-siswa', 100 ),
            'post_content'  => '',
            'post_status'   => $status,
            'post_type'     => 'prestasi',
            'post_date'     => $entry_date,
            'post_date_gmt' => get_gmt_from_date( $entry_date ),
        ];

        $post_id = wp_insert_post( $post_data, true );
        if ( is_wp_error( $post_id ) ) {
            if ( empty( $created_ids ) ) {
                return $post_id;
            }
            continue;
        }

        if ( ! empty( $entry_peraih ) ) {
            update_post_meta( $post_id, '_peraih', $entry_peraih );
            update_post_meta( $post_id, '_nama_siswa', $entry_peraih );
        }
        if ( ! empty( $entry_tingkat ) ) {
            update_post_meta( $post_id, '_tingkat', $entry_tingkat );
        }
        if ( $used_ai ) {
            update_post_meta( $post_id, '_ai_extracted', '1' );
        }
        if ( ! empty( $media_id ) ) {
            $stored_media_id = ( 0 === $idx ) ? $media_id : ( $media_id . '_' . ( $idx + 1 ) );
            update_post_meta( $post_id, '_instagram_media_id', $stored_media_id );
            if ( $idx > 0 ) {
                update_post_meta( $post_id, '_instagram_parent_media_id', $media_id );
            }
        }
        if ( ! empty( $permalink ) ) {
            update_post_meta( $post_id, '_instagram_url', $permalink );
        }

        if ( ! is_wp_error( $attach_id ) ) {
            set_post_thumbnail( $post_id, $attach_id );
        }

        mtsn1_add_sync_log( [
            'post_id'   => $post_id,
            'title'     => $entry_title,
            'peraih'    => $entry_peraih,
            'tingkat'   => $entry_tingkat,
            'ai_used'   => $used_ai ? '1' : '0',
            'permalink' => $permalink,
            'date'      => current_time( 'mysql' ),
        ] );

        $created_ids[]   = $post_id;
        $created_items[] = [
            'post_id' => $post_id,
            'title'   => $entry_title,
            'peraih'  => $entry_peraih,
            'tingkat' => $entry_tingkat,
        ];
    }

    if ( empty( $created_ids ) ) {
        return new WP_Error( 'insert_failed', 'Gagal menyimpan postingan prestasi ke database.' );
    }

    return [
        'status'        => 'success',
        'ai_used'       => $used_ai,
        'created_count' => count( $created_ids ),
        'post_id'       => $created_ids[0],
        'post_ids'      => $created_ids,
        'title'         => $created_items[0]['title'],
        'peraih'        => $created_items[0]['peraih'],
        'tingkat'       => $created_items[0]['tingkat'],
        'items'         => $created_items,
    ];
}

/**
 * Catat Riwayat Sinkronisasi
 */
function mtsn1_add_sync_log( $entry ) {
    $settings = mtsn1_get_ig_sync_settings();
    $log = isset( $settings['sync_log'] ) && is_array( $settings['sync_log'] ) ? $settings['sync_log'] : [];
    array_unshift( $log, $entry );
    $log = array_slice( $log, 0, 20 ); // Simpan maksimal 20 log terakhir
    $settings['sync_log'] = $log;
    $settings['last_sync_time'] = current_time( 'mysql' );
    update_option( 'mtsn1_ig_sync_settings', $settings );
}

/**
 * Daftarkan REST API Webhook (/wp-json/mtsn1/v1/sync-prestasi)
 */
add_action( 'rest_api_init', 'mtsn1_register_ig_sync_api' );
function mtsn1_register_ig_sync_api() {
    register_rest_route( 'mtsn1/v1', '/sync-prestasi', [
        'methods'             => 'POST',
        'callback'            => 'mtsn1_handle_ig_sync_webhook',
        'permission_callback' => 'mtsn1_verify_ig_sync_permission',
    ] );
}

/**
 * Validasi Izin Akses Webhook (Menggunakan Secret API Key + Anti Brute-Force Rate Limit)
 */
function mtsn1_verify_ig_sync_permission( $request ) {
    $ip       = function_exists( 'mtsn1_sec_get_client_ip' ) ? mtsn1_sec_get_client_ip() : ( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' );
    $fail_key = 'mtsn1_ig_wh_fail_' . md5( $ip );
    $fails    = (int) get_transient( $fail_key );
    if ( $fails >= 10 ) {
        return new WP_Error( 'rest_too_many_requests', 'Terlalu banyak percobaan API Key gagal. Coba lagi nanti.', [ 'status' => 429 ] );
    }

    $settings     = mtsn1_get_ig_sync_settings();
    $expected_key = $settings['secret_key'] ?? '';

    $provided_key = $request->get_header( 'X-MTSN1-KEY' );
    if ( empty( $provided_key ) ) {
        $provided_key = $request->get_param( 'secret_key' );
    }

    if ( ! empty( $expected_key ) && hash_equals( $expected_key, (string) $provided_key ) ) {
        delete_transient( $fail_key );
        return true;
    }

    set_transient( $fail_key, $fails + 1, 30 * MINUTE_IN_SECONDS );
    if ( function_exists( 'mtsn1_sec_log_event' ) ) {
        mtsn1_sec_log_event( 'bruteforce', 'Percobaan akses webhook IG dengan API Key salah' );
    }
    return new WP_Error( 'rest_forbidden', 'Akses ditolak: Secret API Key tidak valid.', [ 'status' => 403 ] );
}

/**
 * Handler Webhook POST
 */
function mtsn1_handle_ig_sync_webhook( $request ) {
    $params = $request->get_json_params();
    if ( empty( $params ) ) {
        $params = $request->get_params();
    }

    $image_url = $params['image_url'] ?? ( $params['media_url'] ?? '' );
    $caption   = $params['caption'] ?? '';
    $permalink = $params['permalink'] ?? '';
    $media_id  = $params['media_id'] ?? ( $params['id'] ?? '' );
    $timestamp = $params['timestamp'] ?? '';

    if ( empty( $image_url ) ) {
        return new WP_REST_Response( [ 'success' => false, 'message' => 'Parameter image_url/media_url wajib diisi.' ], 400 );
    }

    // Filter Kata Kunci / Hashtag
    $settings = mtsn1_get_ig_sync_settings();
    $filters = array_filter( array_map( 'trim', explode( ',', strtolower( $settings['keyword_filter'] ) ) ) );
    
    $is_prestasi = false;
    if ( empty( $filters ) ) {
        $is_prestasi = true;
    } else {
        $cap_lower = strtolower( $caption );
        foreach ( $filters as $f ) {
            if ( ! empty( $f ) && strpos( $cap_lower, $f ) !== false ) {
                $is_prestasi = true;
                break;
            }
        }
    }

    if ( ! $is_prestasi ) {
        return new WP_REST_Response( [
            'success' => true,
            'status'  => 'ignored',
            'message' => 'Postingan diabaikan karena caption tidak mengandung kata kunci/hashtag filter prestasi.',
        ], 200 );
    }

    $res = mtsn1_create_prestasi_from_ig_data( [
        'media_id'  => $media_id,
        'permalink' => $permalink,
        'caption'   => $caption,
        'image_url' => $image_url,
        'timestamp' => $timestamp,
    ] );

    if ( is_wp_error( $res ) ) {
        return new WP_REST_Response( [ 'success' => false, 'error' => $res->get_error_message() ], 500 );
    }

    return new WP_REST_Response( [ 'success' => true, 'result' => $res ], 200 );
}

/**
 * Tarik Postingan Langsung via Meta Graph API
 */
function mtsn1_fetch_from_meta_graph_api() {
    $settings = mtsn1_get_ig_sync_settings();
    $token = trim( $settings['access_token'] ?? '' );
    $account_id = trim( $settings['account_id'] ?? '' );

    if ( empty( $token ) || empty( $account_id ) ) {
        return new WP_Error( 'missing_credentials', 'Access Token Meta atau Akun ID Instagram belum diisi di Pengaturan.' );
    }

    $url = sprintf(
        'https://graph.facebook.com/v21.0/%s/media?fields=id,caption,media_type,media_url,permalink,thumbnail_url,timestamp&access_token=%s&limit=15',
        rawurlencode( $account_id ),
        rawurlencode( $token )
    );

    $response = wp_remote_get( $url, [ 'timeout' => 25 ] );
    if ( is_wp_error( $response ) ) {
        return $response;
    }

    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );

    if ( ! empty( $data['error'] ) ) {
        return new WP_Error( 'meta_api_error', $data['error']['message'] ?? 'Meta API mengembalikan pesan kesalahan.' );
    }

    $items = $data['data'] ?? [];
    if ( empty( $items ) ) {
        return [ 'synced_count' => 0, 'message' => 'Tidak ditemukan postingan media di akun Instagram ini.' ];
    }

    $filters = array_filter( array_map( 'trim', explode( ',', strtolower( $settings['keyword_filter'] ) ) ) );
    $synced = 0;

    foreach ( $items as $item ) {
        $type = $item['media_type'] ?? '';
        if ( $type !== 'IMAGE' && $type !== 'CAROUSEL_ALBUM' ) {
            continue;
        }

        $caption = $item['caption'] ?? '';
        $is_prestasi = false;
        if ( empty( $filters ) ) {
            $is_prestasi = true;
        } else {
            $cap_lower = strtolower( $caption );
            foreach ( $filters as $f ) {
                if ( ! empty( $f ) && strpos( $cap_lower, $f ) !== false ) {
                    $is_prestasi = true;
                    break;
                }
            }
        }

        if ( ! $is_prestasi ) {
            continue;
        }

        $img_url = $item['media_url'] ?? ( $item['thumbnail_url'] ?? '' );
        if ( empty( $img_url ) ) {
            continue;
        }

        $res = mtsn1_create_prestasi_from_ig_data( [
            'media_id'  => $item['id'] ?? '',
            'permalink' => $item['permalink'] ?? '',
            'caption'   => $caption,
            'image_url' => $img_url,
            'timestamp' => $item['timestamp'] ?? '',
        ] );

        if ( is_array( $res ) && ( $res['status'] ?? '' ) === 'success' ) {
            $synced++;
        }
    }

    return [
        'synced_count' => $synced,
        'message'      => "Berhasil memeriksa " . count( $items ) . " postingan IG dan mengimpor $synced prestasi baru.",
    ];
}

/**
 * Handle Form Submission di Admin
 */
add_action( 'admin_init', 'mtsn1_handle_ig_sync_admin_actions' );
function mtsn1_handle_ig_sync_admin_actions() {
    if ( ! isset( $_POST['mtsn1_ig_nonce'] ) || ! wp_verify_nonce( $_POST['mtsn1_ig_nonce'], 'mtsn1_save_ig_sync' ) ) {
        return;
    }
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $settings = mtsn1_get_ig_sync_settings();

    // 1. Aksi Simpan Pengaturan
    if ( isset( $_POST['save_settings'] ) ) {
        $settings['access_token']      = sanitize_text_field( trim( $_POST['access_token'] ?? '' ) );
        $settings['account_id']        = sanitize_text_field( trim( $_POST['account_id'] ?? '' ) );
        $settings['secret_key']        = sanitize_text_field( trim( $_POST['secret_key'] ?? '' ) );
        $settings['keyword_filter']    = sanitize_text_field( trim( $_POST['keyword_filter'] ?? '' ) );
        $settings['default_status']    = in_array( $_POST['default_status'] ?? '', [ 'publish', 'draft' ], true ) ? $_POST['default_status'] : 'publish';
        $settings['auto_cron']         = sanitize_text_field( $_POST['auto_cron'] ?? 'hourly' );
        $settings['ai_vision_enabled'] = ! empty( $_POST['ai_vision_enabled'] ) ? '1' : '0';
        $ai_key_input                  = sanitize_text_field( trim( $_POST['ai_api_key'] ?? '' ) );
        if ( '' !== $ai_key_input || isset( $_POST['ai_api_key'] ) ) {
            $settings['ai_api_key'] = $ai_key_input;
        }
        $allowed_models = [ 'gemini-flash-latest', 'gemini-3.5-flash', 'gemini-2.5-flash', 'gemini-2.5-flash-lite' ];
        $posted_model   = sanitize_text_field( trim( $_POST['ai_model'] ?? 'gemini-flash-latest' ) );
        $settings['ai_model']      = in_array( $posted_model, $allowed_models, true ) ? $posted_model : 'gemini-flash-latest';
        $settings['ai_multi_mode'] = in_array( $_POST['ai_multi_mode'] ?? '', [ 'split', 'merge' ], true ) ? $_POST['ai_multi_mode'] : 'split';

        update_option( 'mtsn1_ig_sync_settings', $settings );
        wp_safe_redirect( add_query_arg( [ 'page' => 'mtsn1-ig-sync', 'saved' => '1' ], admin_url( 'edit.php?post_type=prestasi' ) ) );
        exit;
    }

    // 2. Aksi Tarik Postingan Sekarang (Manual Fetch)
    if ( isset( $_POST['fetch_now'] ) ) {
        $result = mtsn1_fetch_from_meta_graph_api();
        if ( is_wp_error( $result ) ) {
            wp_safe_redirect( add_query_arg( [ 'page' => 'mtsn1-ig-sync', 'error' => urlencode( $result->get_error_message() ) ], admin_url( 'edit.php?post_type=prestasi' ) ) );
            exit;
        } else {
            wp_safe_redirect( add_query_arg( [ 'page' => 'mtsn1-ig-sync', 'fetched' => $result['synced_count'], 'msg' => urlencode( $result['message'] ) ], admin_url( 'edit.php?post_type=prestasi' ) ) );
            exit;
        }
    }
}

/**
 * AJAX: Tes Koneksi Gemini Vision API Key di Halaman Sinkronisasi IG
 */
add_action( 'wp_ajax_mtsn1_test_gemini_ai', 'mtsn1_ajax_test_gemini_ai' );
function mtsn1_ajax_test_gemini_ai() {
    check_ajax_referer( 'mtsn1_test_gemini_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( [ 'message' => 'Akses ditolak.' ], 403 );
    }

    $settings = mtsn1_get_ig_sync_settings();
    $api_key  = sanitize_text_field( trim( $_POST['api_key'] ?? '' ) );
    if ( empty( $api_key ) ) {
        $api_key = trim( (string) ( $settings['ai_api_key'] ?? '' ) );
    }
    if ( empty( $api_key ) ) {
        wp_send_json_error( [ 'message' => 'Masukkan Gemini API Key terlebih dahulu.' ] );
    }

    $model = sanitize_text_field( trim( $_POST['model'] ?? ( $settings['ai_model'] ?? 'gemini-flash-latest' ) ) );
    $resp  = wp_remote_get(
        'https://generativelanguage.googleapis.com/v1beta/models',
        [
            'timeout' => 15,
            'headers' => [ 'x-goog-api-key' => $api_key ],
        ]
    );

    if ( is_wp_error( $resp ) ) {
        wp_send_json_error( [ 'message' => 'Gagal menghubungi server Google Gemini: ' . $resp->get_error_message() ] );
    }

    $code = (int) wp_remote_retrieve_response_code( $resp );
    $body = json_decode( wp_remote_retrieve_body( $resp ), true );
    if ( $code !== 200 ) {
        $err = $body['error']['message'] ?? "Kode HTTP $code";
        wp_send_json_error( [ 'message' => 'API Key tidak valid / ditolak: ' . $err ] );
    }

    $available = [];
    foreach ( ( $body['models'] ?? [] ) as $m ) {
        $short = preg_replace( '#^models/#', '', $m['name'] ?? '' );
        if ( stripos( $short, 'flash' ) !== false && in_array( 'generateContent', $m['supportedGenerationMethods'] ?? [], true ) ) {
            $available[] = $short;
        }
    }

    $active_model = in_array( $model, $available, true ) ? $model : mtsn1_discover_gemini_flash_model( $api_key );
    if ( empty( $active_model ) ) {
        $active_model = $available[0] ?? $model;
    }

    wp_send_json_success( [
        'message' => 'Koneksi Gemini Vision AI berhasil! Model aktif siap membaca gambar flyer: ' . $active_model,
    ] );
}

/**
 * Tampilan Halaman Admin: Sinkronisasi Instagram di WP-Admin
 */
function mtsn1_render_ig_sync_page() {
    $settings = mtsn1_get_ig_sync_settings();
    $webhook_url = rest_url( 'mtsn1/v1/sync-prestasi' );
    ?>
    <div class="wrap" style="max-width: 1050px; margin-top: 20px;">
        <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; display: flex; items-center; gap: 10px;">
            <span class="dashicons dashicons-update" style="font-size: 28px; width: 28px; height: 28px; color: #059669;"></span>
            Otomatisasi Sinkronisasi Prestasi Instagram &rarr; Website
        </h1>
        <p style="font-size: 14px; color: #64748b; margin-bottom: 24px;">
            Sistem otomatis untuk mendeteksi flyer prestasi baru di akun Instagram resmi <strong>@mtsn1blitar69</strong> dan menerbitkannya seketika ke Galeri Prestasi website.
        </p>

        <!-- NOTIFIKASI SUKSES / ERROR -->
        <?php if ( isset( $_GET['saved'] ) ) : ?>
            <div class="notice notice-success is-dismissible" style="padding: 12px 16px; font-size: 14px; font-weight: 600; border-left-color: #059669; background: #ecfdf5; color: #065f46; border-radius: 8px; margin-bottom: 24px;">
                <p>✓ Pengaturan Sinkronisasi Instagram berhasil disimpan!</p>
            </div>
        <?php endif; ?>

        <?php if ( isset( $_GET['fetched'] ) ) : ?>
            <div class="notice notice-success is-dismissible" style="padding: 12px 16px; font-size: 14px; font-weight: 600; border-left-color: #059669; background: #ecfdf5; color: #065f46; border-radius: 8px; margin-bottom: 24px;">
                <p>🎉 <?php echo esc_html( urldecode( $_GET['msg'] ?? 'Sinkronisasi berhasil!' ) ); ?></p>
            </div>
        <?php endif; ?>

        <?php if ( isset( $_GET['error'] ) ) : ?>
            <div class="notice notice-error is-dismissible" style="padding: 12px 16px; font-size: 14px; font-weight: 600; border-radius: 8px; margin-bottom: 24px;">
                <p>⚠️ Gagal: <?php echo esc_html( urldecode( $_GET['error'] ) ); ?></p>
            </div>
        <?php endif; ?>

        <!-- GRID 2 KOLOM PENGATURAN -->
        <div style="display: grid; grid-template-columns: 1.3fr 1fr; gap: 24px; align-items: start;">

            <!-- KOLOM KIRI: FORM PENGATURAN & TARIK MANUAL -->
            <div>
                <!-- KARTU 1: TARIK POSTINGAN SEKARANG (ONE CLICK) -->
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 22px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); margin-bottom: 24px;">
                    <h2 style="font-size: 16px; font-weight: 800; color: #1e293b; margin: 0 0 10px 0; display: flex; align-items: center; gap: 8px;">
                        <span class="dashicons dashicons-controls-play" style="color: #059669;"></span> Tarik Postingan Instagram Sekarang
                    </h2>
                    <p style="font-size: 13px; color: #64748b; margin-bottom: 16px;">
                        Klik tombol di bawah untuk langsung memeriksa dan mengimpor flyer prestasi terbaru dari Instagram menggunakan Meta Graph API.
                    </p>

                    <form method="post" action="">
                        <?php wp_nonce_field( 'mtsn1_save_ig_sync', 'mtsn1_ig_nonce' ); ?>
                        <button type="submit" name="fetch_now" value="1" class="button button-primary" style="background: #059669; border-color: #047857; font-weight: 700; font-size: 13px; padding: 6px 18px; border-radius: 8px; height: auto; box-shadow: 0 2px 4px rgba(5,150,105,0.3); cursor: pointer;">
                            🚀 Tarik Flyer Terbaru dari IG Sekarang
                        </button>
                    </form>
                </div>

                <!-- KARTU 2: KREDENSIAL & FILTER -->
                <form method="post" action="" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
                    <?php wp_nonce_field( 'mtsn1_save_ig_sync', 'mtsn1_ig_nonce' ); ?>
                    
                    <h2 style="font-size: 16px; font-weight: 800; color: #1e293b; margin: 0 0 16px 0; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; gap: 8px;">
                        <span class="dashicons dashicons-admin-settings" style="color: #059669;"></span> Pengaturan Akun & Filter
                    </h2>

                    <div style="display: flex; flex-direction: column; gap: 16px;">
                        <div>
                            <label style="display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 4px;">Instagram Business Account ID</label>
                            <input type="text" name="account_id" value="<?php echo esc_attr( $settings['account_id'] ); ?>" class="widefat" placeholder="Contoh: 17841400000000000" style="border-radius: 8px; border: 1px solid #cbd5e1; padding: 8px 12px;">
                            <span style="font-size: 11px; color: #64748b;">ID Akun Instagram Bisnis dari Meta Developer App Anda.</span>
                        </div>

                        <div>
                            <label style="display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 4px;">Meta Access Token (Long-Lived Token)</label>
                            <input type="password" name="access_token" value="<?php echo esc_attr( $settings['access_token'] ); ?>" class="widefat" placeholder="EAABw..." style="border-radius: 8px; border: 1px solid #cbd5e1; padding: 8px 12px;">
                            <span style="font-size: 11px; color: #64748b;">Token akses resmi yang memiliki izin <code>instagram_basic</code>.</span>
                        </div>

                        <div>
                            <label style="display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 4px;">Filter Kata Kunci / Hashtag Prestasi</label>
                            <input type="text" name="keyword_filter" value="<?php echo esc_attr( $settings['keyword_filter'] ); ?>" class="widefat" style="border-radius: 8px; border: 1px solid #cbd5e1; padding: 8px 12px;">
                            <span style="font-size: 11px; color: #64748b;">Hanya postingan IG yang mengandung salah satu kata kunci/hashtag ini yang akan diimpor (pisahkan dengan koma).</span>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 4px;">Status Terbit Postingan</label>
                                <select name="default_status" class="widefat" style="border-radius: 8px; border: 1px solid #cbd5e1; padding: 6px 10px;">
                                    <option value="publish" <?php selected( $settings['default_status'], 'publish' ); ?>>Langsung Terbit (Publish)</option>
                                    <option value="draft" <?php selected( $settings['default_status'], 'draft' ); ?>>Simpan Sebagai Draft (Tinjau Dulu)</option>
                                </select>
                            </div>

                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 4px;">Secret Webhook API Key</label>
                                <input type="text" name="secret_key" value="<?php echo esc_attr( $settings['secret_key'] ); ?>" class="widefat" style="border-radius: 8px; border: 1px solid #cbd5e1; padding: 6px 10px; font-family: monospace;">
                            </div>
                        </div>

                        <!-- PENGATURAN AI VISION PEMBACA GAMBAR FLYER -->
                        <div style="margin-top: 6px; padding: 16px; border-radius: 12px; background: #f0fdf4; border: 1.5px solid #86efac;">
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 10px;">
                                <strong style="font-size: 13.5px; color: #065f46;">🤖 AI Pembaca Gambar Flyer (OCR / Vision)</strong>
                                <label style="font-size: 12px; font-weight: 700; color: #065f46; display: flex; align-items: center; gap: 6px; cursor: pointer;">
                                    <input type="checkbox" name="ai_vision_enabled" value="1" <?php checked( $settings['ai_vision_enabled'] ?? '1', '1' ); ?>>
                                    Aktifkan
                                </label>
                            </div>
                            <p style="font-size: 11.5px; color: #047857; margin: 0 0 12px 0; line-height: 1.5;">
                                Saat caption IG hanya menulis tagar (misal <code>#prestasi</code>) atau di dalam gambar ada <strong>1 anak 2 juara</strong>, AI otomatis membaca teks pada gambar flyer untuk mengisi <strong>Judul, Nama Siswa, Juara, dan Tingkat</strong>.
                            </p>

                            <div style="margin-bottom: 12px;">
                                <label style="display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 4px;">
                                    Google Gemini API Key
                                    <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener noreferrer" style="font-weight: 600; color: #059669; text-decoration: underline; margin-left: 6px;">Buat Gratis di Google AI Studio &rarr;</a>
                                </label>
                                <div style="display: flex; gap: 8px;">
                                    <input type="password" id="mtsn1_ai_api_key" name="ai_api_key" value="<?php echo esc_attr( $settings['ai_api_key'] ?? '' ); ?>" class="widefat" placeholder="AIzaSy..." style="border-radius: 8px; border: 1px solid #cbd5e1; padding: 7px 12px; background: #fff; font-family: monospace;">
                                    <button type="button" id="mtsn1_test_ai_btn" class="button" style="white-space: nowrap; border-radius: 8px; font-weight: 700;">🧪 Uji Koneksi</button>
                                </div>
                                <div id="mtsn1_test_ai_result" style="font-size: 11.5px; margin-top: 6px; display: none;"></div>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1.2fr; gap: 12px;">
                                <div>
                                    <label style="display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 4px;">Model AI Vision</label>
                                    <select id="mtsn1_ai_model" name="ai_model" class="widefat" style="border-radius: 8px; border: 1px solid #cbd5e1; padding: 6px 10px; background: #fff;">
                                        <option value="gemini-flash-latest" <?php selected( $settings['ai_model'] ?? 'gemini-flash-latest', 'gemini-flash-latest' ); ?>>Gemini Flash Latest (Otomatis Terbaik)</option>
                                        <option value="gemini-3.5-flash" <?php selected( $settings['ai_model'] ?? '', 'gemini-3.5-flash' ); ?>>Gemini 3.5 Flash</option>
                                        <option value="gemini-2.5-flash" <?php selected( $settings['ai_model'] ?? '', 'gemini-2.5-flash' ); ?>>Gemini 2.5 Flash</option>
                                        <option value="gemini-2.5-flash-lite" <?php selected( $settings['ai_model'] ?? '', 'gemini-2.5-flash-lite' ); ?>>Gemini 2.5 Flash Lite</option>
                                    </select>
                                </div>

                                <div>
                                    <label style="display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 4px;">Jika 1 Flyer Memuat &gt;1 Juara / Anak</label>
                                    <select name="ai_multi_mode" class="widefat" style="border-radius: 8px; border: 1px solid #cbd5e1; padding: 6px 10px; background: #fff;">
                                        <option value="split" <?php selected( $settings['ai_multi_mode'] ?? 'split', 'split' ); ?>>Pisah per Juara/Anak (Direkomendasikan untuk Rekap)</option>
                                        <option value="merge" <?php selected( $settings['ai_multi_mode'] ?? 'split', 'merge' ); ?>>Gabung 1 Kartu dengan Judul Lengkap & Multi-Badge</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div style="padding-top: 10px;">
                            <button type="submit" name="save_settings" value="1" class="button button-primary" style="background: #0f172a; border-color: #0f172a; font-weight: 700; font-size: 13px; padding: 7px 20px; border-radius: 8px; cursor: pointer;">
                                💾 Simpan Pengaturan
                            </button>
                        </div>
                    </div>
                </form>
                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    var btn = document.getElementById('mtsn1_test_ai_btn');
                    var out = document.getElementById('mtsn1_test_ai_result');
                    if (!btn || !out) return;
                    btn.addEventListener('click', function() {
                        var apiKey = (document.getElementById('mtsn1_ai_api_key') || {}).value || '';
                        var model  = (document.getElementById('mtsn1_ai_model') || {}).value || 'gemini-flash-latest';
                        out.style.display = 'block';
                        out.style.color   = '#475569';
                        out.textContent   = 'Sedang menguji koneksi ke Google Gemini...';
                        btn.disabled      = true;

                        var fd = new FormData();
                        fd.append('action', 'mtsn1_test_gemini_ai');
                        fd.append('nonce', '<?php echo esc_js( wp_create_nonce( 'mtsn1_test_gemini_nonce' ) ); ?>');
                        fd.append('api_key', apiKey);
                        fd.append('model', model);

                        fetch(ajaxurl, { method: 'POST', body: fd })
                            .then(function(r) { return r.json(); })
                            .then(function(res) {
                                btn.disabled = false;
                                if (res && res.success) {
                                    out.style.color = '#065f46';
                                    out.textContent = '✓ ' + res.data.message;
                                } else {
                                    out.style.color = '#b91c1c';
                                    out.textContent = '✗ ' + ((res && res.data && res.data.message) ? res.data.message : 'Gagal terhubung.');
                                }
                            })
                            .catch(function() {
                                btn.disabled = false;
                                out.style.color = '#b91c1c';
                                out.textContent = '✗ Terjadi kesalahan jaringan saat menguji API.';
                            });
                    });
                });
                </script>
            </div>

            <!-- KOLOM KANAN: DOKUMENTASI WEBHOOK REAL-TIME (MAKE.COM / ZAPIER) & RIWAYAT -->
            <div>
                <!-- KARTU WEBHOOK OTOMATIS REAL-TIME -->
                <div style="background: #f8fafc; border: 1.5px dashed #059669; border-radius: 16px; padding: 22px; margin-bottom: 24px;">
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px;">
                        <span class="dashicons dashicons-rest-api" style="font-size: 22px; color: #059669;"></span>
                        <h3 style="font-size: 15px; font-weight: 800; color: #065f46; margin: 0;">Webhook REST API (Real-Time)</h3>
                    </div>
                    <p style="font-size: 12px; color: #475569; line-height: 1.6; margin-bottom: 14px;">
                        Anda dapat menghubungkan akun Instagram melalui <strong>Make.com</strong>, <strong>Zapier</strong>, atau <strong>Meta Webhook</strong> agar setiap kali upload di IG, flyer langsung masuk ke web secara <em>real-time</em>!
                    </p>

                    <div style="margin-bottom: 12px;">
                        <label style="display: block; font-size: 11px; font-weight: 700; color: #334155; margin-bottom: 4px;">Endpoint URL:</label>
                        <code style="display: block; background: #ffffff; border: 1px solid #cbd5e1; padding: 8px 10px; border-radius: 8px; font-size: 11px; color: #059669; word-break: break-all;">
                            <?php echo esc_url( $webhook_url ); ?>
                        </code>
                    </div>

                    <div style="margin-bottom: 12px;">
                        <label style="display: block; font-size: 11px; font-weight: 700; color: #334155; margin-bottom: 4px;">Header Autentikasi:</label>
                        <code style="display: block; background: #ffffff; border: 1px solid #cbd5e1; padding: 6px 10px; border-radius: 8px; font-size: 11px; color: #334155;">
                            X-MTSN1-KEY: <?php echo esc_html( $settings['secret_key'] ); ?>
                        </code>
                    </div>

                    <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px; padding: 10px 12px; font-size: 11px; color: #065f46;">
                        <strong>Format JSON Body (POST):</strong><br>
                        <code>{ "image_url": "URL_GAMBAR", "caption": "TEKS_CAPTION", "permalink": "URL_IG" }</code>
                    </div>
                </div>

                <!-- KARTU LOG RIWAYAT TERAKHIR -->
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
                    <h3 style="font-size: 14px; font-weight: 800; color: #1e293b; margin: 0 0 12px 0; display: flex; align-items: center; justify-between;">
                        <span>Riwayat Flyer Terakhir Diimpor</span>
                        <?php if ( ! empty( $settings['last_sync_time'] ) ) : ?>
                            <span style="font-size: 11px; font-weight: normal; color: #94a3b8;">Terakhir: <?php echo esc_html( $settings['last_sync_time'] ); ?></span>
                        <?php endif; ?>
                    </h3>

                    <?php
                    $logs = $settings['sync_log'] ?? [];
                    if ( empty( $logs ) ) :
                    ?>
                        <p style="font-size: 12px; color: #94a3b8; font-style: italic; margin: 0;">Belum ada riwayat impor otomatis.</p>
                    <?php else : ?>
                        <div style="display: flex; flex-direction: column; gap: 8px; max-height: 320px; overflow-y: auto;">
                            <?php foreach ( $logs as $l ) : ?>
                                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 8px 12px; font-size: 11px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2px;">
                                        <strong style="color: #0f172a;">
                                            <?php echo esc_html( $l['tingkat'] ?? 'Prestasi' ); ?>
                                            <?php if ( ! empty( $l['ai_used'] ) ) : ?>
                                                <span style="background: #dcfce7; color: #166534; font-size: 9px; padding: 1px 6px; border-radius: 999px; margin-left: 4px;">AI Vision</span>
                                            <?php endif; ?>
                                        </strong>
                                        <span style="color: #94a3b8; font-size: 10px;"><?php echo esc_html( substr( $l['date'] ?? '', 0, 16 ) ); ?></span>
                                    </div>
                                    <p style="margin: 0; color: #334155; line-height: 1.3;" class="line-clamp-1"><?php echo esc_html( $l['title'] ?? '' ); ?></p>
                                    <?php if ( ! empty( $l['post_id'] ) ) : ?>
                                        <div style="margin-top: 4px;">
                                            <a href="<?php echo esc_url( get_edit_post_link( $l['post_id'] ) ); ?>" style="color: #059669; font-weight: bold; text-decoration: none;">Edit di Web &rarr;</a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
    <?php
}

/**
 * Perbaikan otomatis satu kali untuk file gambar/slug prestasi IG lama yang terlanjur
 * mengandung percent-encoding (%f0%9f...) akibat emoji di judul caption.
 */
add_action( 'init', 'mtsn1_fix_broken_ig_emoji_filenames', 25 );
function mtsn1_fix_broken_ig_emoji_filenames() {
    $option_key = 'mtsn1_ig_emoji_filename_fix_v1';
    if ( get_option( $option_key ) === 'done' ) {
        return;
    }

    global $wpdb;
    $upload_dir = wp_upload_dir();
    $basedir    = trailingslashit( $upload_dir['basedir'] );
    $baseurl    = trailingslashit( $upload_dir['baseurl'] );
    $touched    = false;

    // 1. Rename file attachment yang mengandung karakter literal '%' di nama file
    $broken_files = $wpdb->get_results(
        "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND INSTR(meta_value, '%') > 0"
    );

    if ( ! empty( $broken_files ) ) {
        foreach ( $broken_files as $row ) {
            $att_id   = (int) $row->post_id;
            $old_rel  = ltrim( str_replace( '\\', '/', $row->meta_value ), '/' );
            $dir_rel  = dirname( $old_rel );
            $dir_rel  = ( '.' === $dir_rel || '' === $dir_rel ) ? '' : trailingslashit( $dir_rel );
            $old_base = basename( $old_rel );
            $info     = pathinfo( $old_base );
            $ext      = ! empty( $info['extension'] ) ? strtolower( $info['extension'] ) : 'webp';

            $clean_stem = mtsn1_sanitize_ig_ascii_slug( $info['filename'], 'prestasi-ig-flyer', 0 );
            $target_dir = $basedir . $dir_rel;
            $new_base   = wp_unique_filename( $target_dir, $clean_stem . '.' . $ext );
            $new_rel    = $dir_rel . $new_base;
            $old_abs    = $basedir . $old_rel;
            $new_abs    = $basedir . $new_rel;

            if ( file_exists( $old_abs ) && @rename( $old_abs, $new_abs ) ) {
                update_post_meta( $att_id, '_wp_attached_file', $new_rel );
                $wpdb->update( $wpdb->posts, [ 'guid' => $baseurl . $new_rel ], [ 'ID' => $att_id ] );

                $meta = wp_get_attachment_metadata( $att_id );
                if ( is_array( $meta ) ) {
                    $meta['file'] = $new_rel;
                    if ( ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
                        foreach ( $meta['sizes'] as $size_name => $size_data ) {
                            if ( empty( $size_data['file'] ) ) {
                                continue;
                            }
                            $old_thumb = $size_data['file'];
                            if ( $old_thumb === $old_base ) {
                                $meta['sizes'][ $size_name ]['file'] = $new_base;
                                continue;
                            }
                            $t_info    = pathinfo( $old_thumb );
                            $t_ext     = ! empty( $t_info['extension'] ) ? strtolower( $t_info['extension'] ) : $ext;
                            $new_thumb = mtsn1_sanitize_ig_ascii_slug( $t_info['filename'], $clean_stem . '-' . $size_name, 0 ) . '.' . $t_ext;

                            if ( $old_thumb !== $new_thumb && file_exists( $target_dir . $old_thumb ) && @rename( $target_dir . $old_thumb, $target_dir . $new_thumb ) ) {
                                $meta['sizes'][ $size_name ]['file'] = $new_thumb;
                            }
                        }
                    }
                    wp_update_attachment_metadata( $att_id, $meta );
                }
                clean_post_cache( $att_id );
                $touched = true;
            }
        }
    }

    // 2. Rapikan permalink slug post prestasi yang masih mengandung percent-encoding emoji (%)
    $broken_posts = $wpdb->get_results(
        "SELECT ID, post_title, post_name, post_status, post_type, post_parent FROM {$wpdb->posts} WHERE post_type = 'prestasi' AND INSTR(post_name, '%') > 0"
    );
    if ( ! empty( $broken_posts ) ) {
        foreach ( $broken_posts as $bp ) {
            $clean_slug  = mtsn1_sanitize_ig_ascii_slug( $bp->post_title, 'prestasi-siswa-' . $bp->ID, 100 );
            $unique_slug = wp_unique_post_slug( $clean_slug, (int) $bp->ID, $bp->post_status, $bp->post_type, (int) $bp->post_parent );
            if ( ! empty( $bp->post_name ) && $bp->post_name !== $unique_slug ) {
                add_post_meta( (int) $bp->ID, '_wp_old_slug', $bp->post_name );
            }
            $wpdb->update(
                $wpdb->posts,
                [ 'post_name' => $unique_slug ],
                [ 'ID' => (int) $bp->ID ]
            );
            clean_post_cache( (int) $bp->ID );
            $touched = true;
        }
    }

    update_option( $option_key, 'done', true );

    if ( $touched && has_action( 'litespeed_purge_all' ) ) {
        do_action( 'litespeed_purge_all' );
    }
}

/**
 * Perbaikan otomatis satu kali untuk postingan sinkronisasi IG yang terlanjur memiliki
 * judul generik ("Selamat & Sukses" / "Juara : 3") atau nama peraih yang masih kosong.
 */
add_action( 'init', 'mtsn1_repair_ig_synced_prestasi_meta_and_titles', 26 );
function mtsn1_repair_ig_synced_prestasi_meta_and_titles() {
    $option_key = 'mtsn1_ig_reparse_fix_v1';
    if ( get_option( $option_key ) === 'done' ) {
        return;
    }

    global $wpdb;
    $posts = $wpdb->get_results(
        "SELECT DISTINCT p.ID, p.post_title, p.post_content
         FROM {$wpdb->posts} p
         INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
         WHERE p.post_type = 'prestasi'
           AND p.post_status IN ('publish', 'draft', 'pending')
           AND pm.meta_key IN ('_instagram_media_id', '_instagram_url')"
    );

    $touched = false;
    if ( ! empty( $posts ) ) {
        foreach ( $posts as $p ) {
            $raw_content = preg_replace( '/<(?:br\s*\/?|\/p)>/i', "\n", (string) $p->post_content );
            $plain_cap   = trim( html_entity_decode( wp_strip_all_tags( $raw_content ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
            if ( empty( $plain_cap ) ) {
                continue;
            }

            $parsed = mtsn1_parse_ig_caption( $plain_cap );

            // Isi _peraih HANYA jika di database masih kosong agar editan manual admin tidak tertimpa
            $existing_peraih = trim( (string) get_post_meta( (int) $p->ID, '_peraih', true ) );
            $existing_siswa  = trim( (string) get_post_meta( (int) $p->ID, '_nama_siswa', true ) );
            if ( empty( $existing_peraih ) && empty( $existing_siswa ) && ! empty( $parsed['peraih'] ) ) {
                update_post_meta( (int) $p->ID, '_peraih', $parsed['peraih'] );
                update_post_meta( (int) $p->ID, '_nama_siswa', $parsed['peraih'] );
                $touched = true;
            }

            // Perbarui judul HANYA jika judul lama generik ("Selamat & Sukses", "Juara : 3", dll.)
            $title_norm = strtolower( trim( preg_replace( '/[^\p{L}\p{N}\s&]/u', '', html_entity_decode( (string) $p->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) );
            $is_generic_title = (bool) preg_match( '/^(?:selamat(?:\s*(?:dan|&)\s*sukses)?|juara(?:\s*[:\-]?\s*(?:\d+|i{1,3}))?|prestasi\s+siswa\s+mtsn\s+1\s+blitar|)$/', $title_norm );

            if ( $is_generic_title && ! empty( $parsed['title'] ) && $parsed['title'] !== $p->post_title ) {
                $wpdb->update(
                    $wpdb->posts,
                    [ 'post_title' => $parsed['title'] ],
                    [ 'ID' => (int) $p->ID ]
                );
                clean_post_cache( (int) $p->ID );
                $touched = true;
            }
        }
    }

    update_option( $option_key, 'done', true );

    if ( $touched && has_action( 'litespeed_purge_all' ) ) {
        do_action( 'litespeed_purge_all' );
    }
}
