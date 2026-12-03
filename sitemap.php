<?php
/* Sitemap dinamic: nomes URLs canoniques (ln, sec, type, id). Veure ob_page::canonical_url() */
require('sources/ob_bbdd.php');

$base = 'https://www.satanarise.com/index.php';
$urls = [];

function add_url(&$urls, $base, $params)
{
	$urls[] = $base . '?' . http_build_query($params, '', '&');
}

/* seccions: [ES, CAT] */
$sec = [
	'inicio'   => ['inicio', 'inici'],
	'noticias' => ['noticias', 'noticies'],
	'concerts' => ['conciertos', 'concerts'],
	'reviews'  => ['criticas', 'critiques'],
	'cronicas' => ['cronicas', 'croniques'],
	'entrev'   => ['entrevistas', 'entrevistes'],
	'entrevn'  => ['entrevistasn', 'entrevistesn'],
	'opinion'  => ['opinion', 'opinio'],
];
$ln = ['ES', 'CAT'];

/* pagines de llistat */
foreach ($sec as $s) {
	foreach ($ln as $i => $l) {
		add_url($urls, $base, ['ln' => $l, 'sec' => $s[$i]]);
	}
}
add_url($urls, $base, ['ln' => 'ES', 'sec' => 'conciertos', 'type' => 'agenda']);
add_url($urls, $base, ['ln' => 'CAT', 'sec' => 'concerts', 'type' => 'agenda']);

$basedades = new ob_bbdd;
$basedades->conectar();
if ($basedades->error_conexio) {
	http_response_code(503);
	exit;
}
$bd = $basedades->__get('bd');

/* noticies: un registre per idioma a newscontent */
$r = $bd->query("select idNews, Idioma from newscontent order by idNews desc");
if ($r) {
	while ($row = $r->fetch_assoc()) {
		if ($row['Idioma'] == 'ES') add_url($urls, $base, ['ln' => 'ES', 'sec' => 'noticias', 'id' => $row['idNews']]);
		if ($row['Idioma'] == 'CAT') add_url($urls, $base, ['ln' => 'CAT', 'sec' => 'noticies', 'id' => $row['idNews']]);
	}
}

/* concerts: sense idioma, existeixen en ES i CAT */
$r = $bd->query("select idGig from concerts order by idGig desc");
if ($r) {
	while ($row = $r->fetch_assoc()) {
		add_url($urls, $base, ['ln' => 'ES', 'sec' => 'conciertos', 'type' => 'entrada', 'id' => $row['idGig']]);
		add_url($urls, $base, ['ln' => 'CAT', 'sec' => 'concerts', 'type' => 'entrada', 'id' => $row['idGig']]);
	}
}

/* critiques: nomes publicades; CAT nomes si tenen text en catala */
$r = $bd->query("select idreviews, texte_cat from reviews where release_date <= NOW() order by idreviews desc");
if ($r) {
	while ($row = $r->fetch_assoc()) {
		add_url($urls, $base, ['ln' => 'ES', 'sec' => 'criticas', 'type' => 'entrada', 'id' => $row['idreviews']]);
		if (trim($row['texte_cat']) != '') add_url($urls, $base, ['ln' => 'CAT', 'sec' => 'critiques', 'type' => 'entrada', 'id' => $row['idreviews']]);
	}
}

/* seccions amb columna idioma ES / CAT / BOTH: taula, columna id, seccio */
$tables = [
	['cronicas', 'idcronicas', 'cronicas'],
	['entrevistes', 'identrevistes', 'entrev'],
	['entrevnews', 'identrevistes', 'entrevn'],
	['opinio', 'idopinio', 'opinion'],
];
foreach ($tables as $t) {
	$r = $bd->query("select " . $t[1] . " as id, idioma from " . $t[0] . " order by " . $t[1] . " desc");
	if (!$r) continue;
	while ($row = $r->fetch_assoc()) {
		foreach ($ln as $i => $l) {
			if ($row['idioma'] == $l || $row['idioma'] == 'BOTH') {
				add_url($urls, $base, ['ln' => $l, 'sec' => $sec[$t[2]][$i], 'type' => 'entrada', 'id' => $row['id']]);
			}
		}
	}
}
$basedades->desconectar();

header('Content-Type: application/xml; charset=utf-8');
print '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
print '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
	print "<url><loc>" . htmlspecialchars($u, ENT_XML1) . "</loc></url>\n";
}
print "</urlset>\n";
