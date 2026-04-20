<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

if (PHP_SAPI !== 'cli') { fwrite(STDERR, "CLI only\n"); exit(1); }

// slug, name, cat_slug, town_slug, lat, lng, summary, body_md, price, mins, cruise, kid, indoor
$pois = [
    ['castillo-san-felipe-del-morro','Castillo San Felipe del Morro','history','old-san-juan',18.47091,-66.12380,
     'The 16th-century fortress guarding San Juan Bay—Puerto Rico\'s most photographed ruin and a must-do on any first visit.',
     "Built between 1539 and 1790, El Morro is a UNESCO World Heritage site and the anchor of any Old San Juan walking tour.\n\nAllow 90 minutes for the self-guided route. Combine with Castillo San Cristóbal—one NPS ticket covers both within 24 hours. Wear sunscreen; the headland is exposed.",
     1,120,1,1,0],
    ['castillo-san-cristobal','Castillo San Cristóbal','history','old-san-juan',18.46783,-66.11250,
     'The largest Spanish fort in the Americas, with tunnels, bunkers, and harbor views that El Morro can\'t match.',
     "Finished in 1783 to defend San Juan from land attacks. Less crowded than El Morro, with more interior spaces to explore. Free ranger talks most afternoons.",
     1,90,1,1,1],
    ['paseo-de-la-princesa','Paseo de la Princesa','viewpoint','old-san-juan',18.46349,-66.11800,
     'The seaside promenade tracing the old city walls, leading to the Raíces fountain and the gate of San Juan.',
     "Best at golden hour. Weekend craft vendors set up near the entrance. Loop it with the city walls walk up to El Morro for a two-hour introduction to the historic quarter.",
     0,45,1,1,0],
    ['la-factoria','La Factoría','nightlife','old-san-juan',18.46633,-66.11639,
     'A speakeasy-style bar often ranked among the world\'s 50 best, hidden behind an unmarked door on Calle San Sebastián.',
     "Five rooms, each with a distinct concept—from cocktails to dancing. Arrive before 10pm on weekends or expect a line. Cash works best.",
     2,90,0,0,1],
    ['kasalta','Kasalta','food','san-juan',18.45562,-66.05763,
     'An Ocean Park bakery and deli famous for the Medianoche sandwich Obama ordered in 2011, plus guava pastries and strong cafecito.',
     "Order at the counter, grab a tray, pay at the register. Breakfast and lunch only—closes mid-afternoon. Crowded on weekend mornings; go before 9am or after 1pm.",
     1,45,0,1,1],
    ['jose-enrique','José Enrique','food','san-juan',18.44860,-66.07180,
     'The flagship of Puerto Rican chef José Enrique Montañez—chalkboard menu, no reservations, legendary lobster mofongo.',
     "Located in La Placita de Santurce. Arrive by 5:30pm or expect a two-hour wait. The menu changes daily based on what the boats bring in.",
     3,90,0,0,1],
    ['la-placita-de-santurce','La Placita de Santurce','nightlife','san-juan',18.44841,-66.07220,
     'A daytime produce market that becomes San Juan\'s open-air nightlife hub on Thursday–Saturday evenings.',
     "Dozens of bars fan out from the central market building. Cheap drinks, live reggaetón and salsa, no cover at most spots. Take an Uber; parking is a nightmare.",
     1,180,0,0,0],
    ['pinones-kioskos','Piñones Kioskos','food','san-juan',18.44310,-65.99320,
     'A beachside string of open-air kiosks serving alcapurrias, bacalaítos, and cold Medallas—the island\'s most honest lunch.',
     "Best reached by rental car or the 8.5-mile Piñones bike path from Isla Verde. Try El Boricua or Soleil Beach Club. Cash only at most kiosks.",
     1,90,1,1,0],
    ['capilla-del-cristo','Capilla del Cristo','history','old-san-juan',18.46427,-66.12020,
     'A tiny 18th-century chapel at the end of Calle del Cristo, built to commemorate a legend involving a runaway horse.',
     "Open Tuesdays only (check ahead). The adjoining plaza with feral cats and harbor views is the real draw. Five-minute stop on any walking tour.",
     0,15,1,1,1],
    ['plaza-de-armas','Plaza de Armas','viewpoint','old-san-juan',18.46554,-66.11591,
     'Old San Juan\'s main square, ringed by the city hall and framed by four statues representing the seasons.',
     "A convenient meeting point with benches, a coffee kiosk, and free Wi-Fi. Chess players gather in the afternoons.",
     0,20,1,1,0],
    ['museo-de-arte-de-puerto-rico','Museo de Arte de Puerto Rico','history','san-juan',18.44747,-66.07633,
     'The island\'s flagship art museum with a strong collection of Puerto Rican painters from the 18th century to now.',
     "Allow 90 minutes. The sculpture garden out back is free to enter and good for kids. Closed Tuesdays.",
     2,120,0,1,1],
    ['condado-beach','Condado Beach','beaches','san-juan',18.45873,-66.07410,
     'The walkable city beach fronting Condado\'s hotel strip—easy swim conditions east of the rocks, surfable west of them.',
     "Use the public access points near Ventana al Mar. Currents can be strong; watch the flags. Restrooms at the park.",
     0,120,0,1,0],
    ['ocean-park-beach','Ocean Park Beach','beaches','san-juan',18.45670,-66.05980,
     'A quieter beach than Condado, popular with locals, kitesurfers, and anyone wanting sand without the resort bustle.',
     "Parking is street-only and scarce on weekends. Walk from Kasalta for the classic Ocean Park combo.",
     0,120,0,1,0],
    ['isla-verde-beach','Isla Verde Beach','beaches','san-juan',18.44560,-66.00100,
     'A long, flat beach with soft sand and the calmest water of the San Juan beaches—ideal for families and paddleboarding.',
     "Public access via Balneario de Carolina at the east end (small fee, parking, lifeguards). Rentals on the sand near the big hotels.",
     1,180,0,1,0],
    ['galeria-nacional','Galería Nacional','history','old-san-juan',18.46742,-66.11906,
     'A compact gallery in the old Dominican Convent focused on Puerto Rican masters from Campeche to Oller.',
     "Often overlooked in favor of larger museums—do it for the 17th-century architecture as much as the art. One hour is enough.",
     1,60,1,1,1],
    ['castillo-serralles','Castillo Serrallés','history','ponce',18.00620,-66.61170,
     'The 1930s hilltop mansion of the Don Q rum family, now a museum with gardens and views over Ponce.',
     "Forty minutes from San Juan, but worth pairing with the Cruceta del Vigía observation cross next door. Tours in English on request.",
     2,90,0,1,1],
    ['la-perla','La Perla','viewpoint','old-san-juan',18.47040,-66.11770,
     'The colorful oceanfront neighborhood made famous by the Despacito music video—best viewed from the Paseo del Morro above.',
     "Respect residents—this is a living community, not a photo set. Stay on the main street if you visit; avoid alleys at night.",
     0,20,1,0,0],
    ['santaella','Santaella','food','san-juan',18.44849,-66.07251,
     'Chef José Santaella\'s upscale Puerto Rican restaurant on the edge of La Placita—a smarter alternative when José Enrique has a line.',
     "Reservations recommended, especially Thursday–Saturday. Try the tasting menu. Cocktails are serious.",
     3,120,0,0,1],
    ['mercado-agricola-natural','Mercado Agrícola Natural','food','san-juan',18.44790,-66.07490,
     'A Sunday morning farmers\' market in Plaza del Mercado with local coffee, empanadillas, and pasteles.',
     "Only runs Sundays 8am–noon. Pair with a walk through Santurce\'s street art murals a few blocks north.",
     1,60,0,1,0],
    ['el-yunque-la-mina-falls','El Yunque — La Mina Falls','nature','rio-grande',18.30580,-65.78700,
     'A 35-foot waterfall deep in the only tropical rainforest in the US National Forest System, reached by a 0.7-mile stone trail.',
     "The main Hwy 191 entrance requires a timed reservation on recreation.gov. Wear shoes that can get wet; the trail is slippery. The swimming hole is cold and the current is stronger than it looks.",
     2,180,0,1,0],
];

// Fold Ponce into existing towns if needed: add it now as a one-off so Castillo Serrallés has a home.
$existingPonce = queryOne("SELECT id FROM towns WHERE slug = ?", ['ponce']);
if (!$existingPonce) {
    execute(
        "INSERT INTO towns (slug,name,region,lat,lng) VALUES (?,?,?,?,?)",
        ['ponce','Ponce','south',18.0111,-66.6141]
    );
}

$townMap = [];
foreach (query("SELECT id, slug FROM towns", []) as $t) {
    $townMap[(string)$t['slug']] = (int)$t['id'];
}
$catMap = [];
foreach (query("SELECT id, slug FROM categories", []) as $c) {
    $catMap[(string)$c['slug']] = (int)$c['id'];
}

$inserted = 0; $updated = 0;
foreach ($pois as $p) {
    [$slug,$name,$catSlug,$townSlug,$lat,$lng,$summary,$body,$price,$mins,$cruise,$kid,$indoor] = $p;
    if (!isset($catMap[$catSlug])) { fwrite(STDERR, "skip {$slug}: unknown category {$catSlug}\n"); continue; }
    if (!isset($townMap[$townSlug])) { fwrite(STDERR, "skip {$slug}: unknown town {$townSlug}\n"); continue; }

    $existing = queryOne("SELECT id FROM pois WHERE slug = ?", [$slug]);
    $now = time();
    if ($existing) {
        execute("
            UPDATE pois SET
                name=?, category_id=?, town_id=?, lat=?, lng=?, summary=?, body_md=?,
                price_level=?, typical_minutes=?, cruise_friendly=?, kid_friendly=?, indoor_ok=?,
                status='published', updated_at=?
            WHERE id=?
        ", [
            $name, $catMap[$catSlug], $townMap[$townSlug], (float)$lat, (float)$lng,
            $summary, $body, $price, $mins, $cruise, $kid, $indoor, $now, (int)$existing['id']
        ]);
        $updated++;
    } else {
        execute("
            INSERT INTO pois
                (slug,name,category_id,town_id,lat,lng,summary,body_md,
                 price_level,typical_minutes,cruise_friendly,kid_friendly,indoor_ok,
                 status,created_at,updated_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?, 'published', ?, ?)
        ", [
            $slug, $name, $catMap[$catSlug], $townMap[$townSlug], (float)$lat, (float)$lng,
            $summary, $body, $price, $mins, $cruise, $kid, $indoor, $now, $now
        ]);
        $inserted++;
    }
}

echo "seed-demo-pois: inserted={$inserted} updated={$updated} total=" . count($pois) . "\n";
