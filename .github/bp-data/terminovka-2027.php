<?php
// Termínovka 2027: založí závody (údaje z posledního ročníku stejného závodu) a nastaví ročník 2027. Lze spustit opakovaně.
// Spuštění: wp eval-file terminovka-2027.php <cesta k PDF termínovky>
$pdf = $args[0] ?? '';
$R = array(
	array( '2027-01-01', 'Novoroční Konopiště' ),
	array( '2027-03-06', 'Vožický vytrvalostní běh' ),
	array( '2027-03-13', 'Konopišťský půlmaraton' ),
	array( '2027-03-20', 'Čerčanský Chlum' ),
	array( '2027-04-17', 'Štěpánovský trhák' ),
	array( '2027-04-24', 'Běh na Veselý vrch' ),
	array( '2027-05-01', 'Karlovský kopcovák' ),
	array( '2027-05-08', 'Memoriál obětí fašismu' ),
	array( '2027-05-15', 'Zručský májový běh' ),
	array( '2027-05-22', 'Májový běh Slapy' ),
	array( '2027-05-23', 'Teplýšovický běh' ),
	array( '2027-05-29', 'Těchobuzská sedmička' ),
	array( '2027-06-12', 'Neveklovské běhy' ),
	array( '2027-06-13', 'Konopišťská desítka' ),
	array( '2027-06-19', 'Velíšskej přespolňák' ),
	array( '2027-07-10', 'Hvězdonice - Ondřejov' ),
	array( '2027-08-07', 'Běh na Kamenný stůl' ),
	array( '2027-08-28', 'Kácovský běh' ),
	array( '2027-09-04', 'Vlašimský posvícenský běh' ),
	array( '2027-09-19', 'Benešovská osmička' ),
	array( '2027-10-02', 'Běh zámeckým parkem' ),
	array( '2027-10-28', 'Sokolský běh Louňovice' ),
	array( '2027-11-28', 'Podzimní běh lyžařů' ),
	array( '2027-12-05', 'Vyhodnocení seriálu', 'vyhodnoceni' ),
);
foreach ( $R as $r ) {
	list( $date, $title ) = $r;
	if ( bp_get_races( array( 'title' => $title, 'year' => 2027 ) ) ) {
		WP_CLI::log( "už existuje: $title" );
		continue;
	}
	$prev = get_posts( array( 'post_type' => 'bp_zavod', 'post_status' => array( 'publish', 'draft' ), 'title' => $title, 'posts_per_page' => 1, 'meta_key' => '_bp_datum', 'orderby' => 'meta_value', 'order' => 'DESC' ) );
	if ( $prev ) {
		$id   = bp_copy_race( $prev[0]->ID, 'publish', $date );
		$from = 'údaje z ' . bp_race_year( $prev[0]->ID );
	} else {
		$id = wp_insert_post( array( 'post_type' => 'bp_zavod', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => sanitize_title( $title . '-2027' ) ) );
		update_post_meta( $id, '_bp_datum', $date );
		$from = 'nový závod, bez údajů';
	}
	if ( ! empty( $r[2] ) ) {
		update_post_meta( $id, '_bp_typ', $r[2] );
	}
	$missing = array();
	foreach ( array( 'misto', 'trate', 'propozice_url' ) as $k ) {
		if ( ! get_post_meta( $id, '_bp_' . $k, true ) ) {
			$missing[] = $k;
		}
	}
	WP_CLI::log( "$date $title ($from)" . ( $missing && empty( $r[2] ) ? ' chybí: ' . implode( ', ', $missing ) : '' ) );
}
// Chybějící údaje doplnit ze starších ročníků (starý web měl stránku závodu jen u některých let).
foreach ( bp_get_races( array( 'year' => 2027 ) ) as $race ) {
	$filled = array();
	foreach ( array_keys( bp_race_fields() ) as $k ) {
		if ( in_array( $k, bp_copy_skip_keys(), true ) || '' !== (string) get_post_meta( $race->ID, '_bp_' . $k, true ) ) {
			continue;
		}
		foreach ( bp_get_races( array( 'title' => $race->post_title, 'order' => 'DESC' ) ) as $old ) {
			$v = get_post_meta( $old->ID, '_bp_' . $k, true );
			if ( $old->ID !== $race->ID && '' !== $v && array() !== $v ) {
				update_post_meta( $race->ID, '_bp_' . $k, $v );
				$filled[] = $k . ' (' . bp_race_year( $old->ID ) . ')';
				break;
			}
		}
	}
	if ( $filled ) {
		WP_CLI::log( $race->post_title . ': doplněno ' . implode( ', ', $filled ) );
	}
}
$bez = array();
foreach ( bp_get_races( array( 'year' => 2027, 'include_events' => false ) ) as $race ) {
	if ( ! get_post_meta( $race->ID, '_bp_misto', true ) ) {
		$bez[] = $race->post_title;
	}
}
WP_CLI::log( 'Bez místa a tratí: ' . ( $bez ? implode( ', ', $bez ) : 'žádný' ) );
bp_ensure_season( 2027 );
$s = bp_get_season( 2027 );
$set = array(
	'nejlepsich' => '12',
	'minimum'    => '4',
	'ocenovana'  => '1.–6.',
	'rovnost'    => 'vzájemné souboje',
	'kategorie'  => "Muži 16–39 | ročník 1988–2011\nMuži 40–49 | ročník 1978–1987\nMuži 50–59 | ročník 1968–1977\nMuži 60–69 | ročník 1958–1967\nMuži 70+ | ročník 1957 a starší\nŽeny 16–34 | ročník 1993–2011\nŽeny 35–44 | ročník 1983–1992\nŽeny 45–54 | ročník 1973–1982\nŽeny 55+ | ročník 1972 a starší",
	'body'       => "1. místo | 11 bodů\n2. místo | 9 bodů\n3. místo | 8 bodů\n4. místo | 7 bodů\n5. místo | 6 bodů\n6. místo | 5 bodů\n7. místo | 4 body\n8. místo | 3 body\n9. místo | 2 body\nDalší | 1 bod",
);
foreach ( $set as $k => $v ) {
	update_post_meta( $s->ID, '_bp_' . $k, $v );
}
if ( $pdf && file_exists( $pdf ) && ! get_post_meta( $s->ID, '_bp_terminovka_pdf', true ) ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	add_filter( 'fallback_intermediate_image_sizes', '__return_empty_array', 99 );
	$tmp = wp_tempnam( 'terminovka-2027.pdf' );
	copy( $pdf, $tmp );
	$att = media_handle_sideload( array( 'name' => 'terminovka-2027.pdf', 'tmp_name' => $tmp ), $s->ID, 'Termínovka 2027' );
	if ( ! is_wp_error( $att ) ) {
		update_post_meta( $s->ID, '_bp_terminovka_pdf', $att );
		WP_CLI::log( 'PDF termínovky nahráno.' );
	}
}
WP_CLI::success( 'Ročník 2027: ' . count( bp_get_races( array( 'year' => 2027 ) ) ) . ' položek.' );
