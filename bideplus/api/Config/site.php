<?php

return [
    // La dirección de la app: la canónica, el sitemap, las vistas previas y las comprobaciones de producción salen de
    // aquí. bideplus.vercel.app y bideplus.eus redirigen a ella.
    'url' => 'https://www.bideplus.eus',
    'name' => 'Bide+',
    // Cómo se escribe la marca sin el «+» (los buscadores lo quitan): «bideplus» no se confunde con otra cosa.
    'alternate_names' => ['Bideplus', 'Bide Plus'],
    // El verde de Bide+: sale como --bide-green en css/style-networks.css y lo usan todas las hojas de estilos.
    'brand_color' => '#01573C',
    // Y su verde claro (--bide-green-light): el de la ciudad y el «+» en la pantalla de carga de Bizkaibus+.
    'brand_color_light' => '#9CCD64',
    'locale' => 'es_ES',
    // La red que se abre en «/» y cuyas direcciones no llevan ?red= (una de api/Networks).
    'default_network' => 'bus',
    // Días que una red nueva (added en su ficha) o una función nueva (data-new-since) llevan la etiqueta «Nuevo».
    'new_days' => 3,
    'author' => 'Yeray Garrido',
    'legal_name' => 'Yeray Garrido Parra',
    'author_url' => 'https://www.yeraygarrido.dev/',
    // Enlaces bajo «Hecho por», en el pie y en Info.
    'author_links' => [
        'LinkedIn' => 'https://www.linkedin.com/in/yeray-garrido',
        'Portfolio' => 'https://www.yeraygarrido.dev/',
    ],
    // El Instagram de Bide+: sale en el pie y en Info, junto a los enlaces de «Hecho por», y en los datos para buscadores.
    'instagram_url' => 'https://www.instagram.com/bideplus.eus/',
    // La ficha de Bide+ en Wikidata: en los datos para buscadores, para que unan la marca con esta web.
    'wikidata_url' => 'https://www.wikidata.org/wiki/Q142213325',
    // El aviso general: lo escribe el dueño desde GitHub (Actions, «Aviso a los usuarios») y vive en una release pública.
    'notice_url' => 'https://github.com/Garridoparrayeray/bizkaibus-renewed/releases/download/avisos/notice.json',
    // El enlace «Código en GitHub».
    'source_url' => 'https://github.com/Garridoparrayeray/bizkaibus-renewed',
    // Adonde llegan las sugerencias y los errores del formulario de Info.
    'contact_email' => 'garridoparrayeraytx@gmail.com',
    // La página de Ko-fi de «Apoya Bide+» en Info (la de todos mis proyectos). Vacía, la tarjeta no sale.
    'donate_url' => 'https://ko-fi.com/ygarrido',
    // El enlace de pago de Stripe («Invítame a un café»), el mismo en todas mis webs; la etiqueta dice de cuál viene.
    'donate_card_url' => 'https://buy.stripe.com/28E3cv7ou1F04S0ekI9IQ00?client_reference_id=bideplus',
    'gsc_verification' => 'd7akLe3xucjSHfxtm75cUFm5NyeE8X2NEX3f8knOGYU',
    // IndexNow (Bing y los buscadores que lo usan): la clave es pública y está también en /<clave>.txt.
    'indexnow_key' => '8d58558d724417215fec67b11fb10246',
];
