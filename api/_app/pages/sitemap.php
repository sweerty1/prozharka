<?php
// Карта сайта для поисковых систем, строится из БД.
header('Content-Type: application/xml; charset=utf-8');
$base = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$urls = [['/', '1.0', 'daily'], ['/menu', '0.9', 'daily'], ['/builder', '0.9', 'weekly'], ['/loyalty', '0.6', 'monthly'], ['/about', '0.6', 'monthly']];
foreach (categories() as $c) $urls[] = ['/menu?cat=' . $c['id'], '0.7', 'weekly'];
foreach (dishes() as $d) $urls[] = ['/dish?id=' . $d['id'], '0.8', 'weekly'];
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n", '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
foreach ($urls as [$u, $p, $f]) echo '  <url><loc>', e($base . $u), '</loc><lastmod>', date('Y-m-d'), '</lastmod><changefreq>', $f, '</changefreq><priority>', $p, "</priority></url>\n";
echo '</urlset>';
