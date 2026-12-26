// El precio del billete sencillo de cada tramo del planificador (js/route/fares.js). Uso: node tests/fares.mjs
const results = [];
function check(name, ok, detail = '') {
    results.push(ok);
    if (ok) {
        console.log('OK  ' + name);
        return;
    }
    console.log('MAL ' + name + ' — ' + detail);
}

const TEXTS = {
    'route.cost.unknown': 'Sin datos',
    'route.cost.partial': '{price} + {networks}: sin datos',
    'route.cost.partialShort': '{price} + ?',
    'route.cost.leg': 'Billete sencillo: {price}',
    'route.cost.included': 'incluido en el billete anterior',
    'route.cost.note': 'Con billete sencillo, sin tarjeta. Con tarjeta de transporte sale más barato.',
    'route.cost.noteCards': 'Con billete sencillo, sin tarjeta. Con tarjeta ({cards}) sale más barato.',
};
let sLang = 'es';
globalThis.I18n = {
    getLang: () => sLang,
    t: (sKey, vars = {}) => Object.keys(vars).reduce((sText, sName) => sText.replace('{' + sName + '}', vars[sName]), TEXTS[sKey]),
};

const fares = await import('../js/route/fares.js');

// Una ficha de cada tipo, como en js/networks.js, y unas reglas como las de fares.json.
const FARES = {
    bilbobus: { kind: 'flat', gtfs: false, price: '1.70', lines: { G1: null, BT: null }, cards: ['Barik'] },
    irunbus: { kind: 'flat', gtfs: false, price: '1.65', lines: { GA: '2.10' }, cards: ['Mugi'] },
    metro: { kind: 'zones', gtfs: true, through_ticket: true, cards: ['Barik'] },
    tuvisa: { kind: 'flat', gtfs: true, price: '1.40', lines: { 11: '1.40' }, cards: ['BAT'] },
    dbus: { kind: 'flat', gtfs: true, cards: ['Mugi', 'BAT', 'Barik'] },
    txiktxak: { kind: 'flat', gtfs: false, price: '1.40', transfer_minutes: 90, cards: ['Pass Liberté'] },
    renfe: { kind: 'none' },
    lurraldebus: { kind: 'zones', gtfs: false, cards: ['Mugi'] },
};
fares.setFares({
    networks: {
        metro: {
            rules: [['MB', 'A', 'A', '2.00'], ['MB', 'A', 'B1', '2.20'], ['MB', 'B1', 'A', '2.20'], ['MB', 'A', 'C', '2.25'],
                ['MB', 'C', 'C', '2.00'], ['MB', 'C', 'C', '2.10'], ['MB', 'C', 'B1', '2.20']],
            zones: { A: ['7', '8'], B1: ['20'], C: ['30', '29'] },
        },
        dbus: { rules: [['5', '', '', '1.95'], ['101', '', '', '2.65']] },
    },
});
const faresOf = (sSlug) => FARES[sSlug] || null;
// Lo que hace costOf en la app, con estas fichas: las reglas de cada red, las de setFares.
const costOf = (legs) => fares.costOfLegs(legs, faresOf, fares.tableOf);

let iClock = 36000;
const ride = (sNetwork, sLineId, sCode, sFrom, sTo, iMinutes = 20) => {
    const leg = { kind: 'ride', network: sNetwork, line: { id: sLineId, code: sCode }, from: { id: sFrom, name: sFrom }, to: { id: sTo, name: sTo },
        depart: iClock, arrive: iClock + iMinutes * 60 };
    iClock += (iMinutes + 5) * 60;
    return leg;
};
const walk = { kind: 'walk', depart: 0, arrive: 60, meters: 80 };

const metroAB = ride('metro', 'MB', 'L1', '7', '20');
check('Metro: de la zona A a la B1, 2,20 € (2 zonas)', fares.legCents(FARES.metro, fares.tableOf('metro'), metroAB) === 220);
check('Metro: dentro de la zona A, 2,00 €', fares.legCents(FARES.metro, fares.tableOf('metro'), ride('metro', 'MB', 'L1', '7', '8')) === 200);
check('Metro: una parada sin zona no tiene precio', fares.legCents(FARES.metro, fares.tableOf('metro'), ride('metro', 'MB', 'L1', '7', '99')) === null);
check('Metro: dos precios para lo mismo, sin precio (no se elige uno)', fares.legCents(FARES.metro, fares.tableOf('metro'), ride('metro', 'MB', 'L1', '30', '29')) === null);
check('Metro: otra línea que no está en las reglas, sin precio', fares.legCents(FARES.metro, fares.tableOf('metro'), ride('metro', 'XX', 'L9', '7', '8')) === null);
check('Dbus: la regla de la línea, sin zonas (1,95 € de día, 2,65 € la nocturna)',
    fares.legCents(FARES.dbus, fares.tableOf('dbus'), ride('dbus', '5', '5', '1', '2')) === 195
    && fares.legCents(FARES.dbus, fares.tableOf('dbus'), ride('dbus', '101', 'B1', '1', '2')) === 265);
check('una red con gtfs sin sus reglas (fares.json no llegó) no tiene precio', fares.legCents(FARES.dbus, null, ride('dbus', '5', '5', '1', '2')) === null);
check('Bilbobus: precio único 1,70 €', fares.legCents(FARES.bilbobus, null, ride('bilbobus', '9', '11', 'a', 'b')) === 170);
check('Bilbobus: una línea marcada sin precio (Gautxori) no lo tiene', fares.legCents(FARES.bilbobus, null, ride('bilbobus', '41', 'G1', 'a', 'b')) === null);
check('Irunbus: el precio de su línea nocturna (lines)', fares.legCents(FARES.irunbus, null, ride('irunbus', '50', 'GA', 'a', 'b')) === 210);
check('Renfe (none) y Lurraldebus (zonas sin datos de zona) no tienen precio',
    fares.legCents(FARES.renfe, null, ride('renfe', 'C1', 'C1', 'a', 'b')) === null && fares.legCents(FARES.lurraldebus, null, ride('lurraldebus', 'E1', 'E1', 'a', 'b')) === null);
check('una red sin ficha de tarifas no tiene precio', fares.legCents(null, null, ride('nueva', '1', '1', 'a', 'b')) === null);

const full = costOf([walk, metroAB, ride('bilbobus', '9', '11', 'a', 'b'), walk]);
check('un viaje con todo conocido suma (2,20 + 1,70 = 3,90 €) y solo cuenta los tramos en vehículo',
    full.total === 390 && full.missing.length === 0 && full.legs.length === 2, JSON.stringify(full));
check('el total sale con el formato del idioma', fares.totalText({ networkName: (s) => s }, full) === '3,90\u00a0€', fares.totalText({ networkName: (s) => s }, full));
sLang = 'en';
check('en inglés, «€3.90»', fares.money(390) === '€3.90', fares.money(390));
sLang = 'es';

const partial = costOf([metroAB, ride('renfe', 'C1', 'C1', 'x', 'y'), ride('renfe', 'C3', 'C3', 'y', 'z')]);
const names = { networkName: (sSlug) => ({ renfe: 'Renfe Cercanías+' })[sSlug] };
check('con un tramo sin precio, lo que se sabe y qué red falta (una vez)',
    fares.totalText(names, partial) === '2,20\u00a0€ + Renfe Cercanías+: sin datos', fares.totalText(names, partial));
check('en corto, «2,20 € + ?»', fares.totalShort(partial) === '2,20\u00a0€ + ?', fares.totalShort(partial));
check('cada tramo dice el suyo y el que no tiene, «Sin datos»',
    fares.legText(partial.legs[0]) === 'Billete sencillo: 2,20\u00a0€' && fares.legText(partial.legs[1]) === 'Billete sencillo: Sin datos');
const none = costOf([ride('renfe', 'C1', 'C1', 'x', 'y')]);
check('sin ningún precio, «Sin datos» (nunca 0 €)', fares.totalText(names, none) === 'Sin datos' && fares.totalShort(none) === 'Sin datos');
check('a pie, sin tramos en vehículo, no cuesta nada', costOf([walk]).total === 0 && costOf([walk]).missing.length === 0);

iClock = 36000;
const txik = costOf([ride('txiktxak', '3', '3', 'a', 'b', 30), ride('txiktxak', '14', '14', 'b', 'c', 30), ride('txiktxak', '3', '3', 'c', 'd', 30)]);
check('Txik Txak: el segundo autobús, a 35 min y en otra línea, va con el mismo billete; el tercero, a 70 min y en la línea del primero, no',
    txik.legs[1].included === true && txik.legs[2].included === false && txik.total === 280, JSON.stringify(txik.legs.map((item) => item.cents)));
iClock = 36000;
const late = costOf([ride('txiktxak', '3', '3', 'a', 'b', 90), ride('txiktxak', '14', '14', 'b', 'c', 20)]);
check('Txik Txak: pasada 1 h 30 desde la validación, otro billete', late.total === 280 && !late.legs[1].included);
check('el texto del tramo incluido lo dice', fares.legText(txik.legs[1]) === 'Billete sencillo: incluido en el billete anterior');

iClock = 36000;
const through = costOf([ride('metro', 'MB', 'L2', '30', '7'), { ...walk, meters: 40 }, ride('metro', 'MB', 'L1', '7', '20')]);
check('Metro con transbordo (Santurtzi-Algorta): un billete, el de la primera parada a la última (2,20 €), y no la suma (4,45 €)',
    through.total === 220 && through.legs.length === 2 && through.legs[1].included === true && through.missing.length === 0, JSON.stringify(through.legs.map((item) => item.cents)));
const throughUnknown = costOf([ride('metro', 'MB', 'L2', '20', '7'), ride('metro', 'MB', 'L1', '7', '30')]);
check('si no se sabe el precio de punta a punta, «Sin datos» en los dos tramos', throughUnknown.known === 0
    && throughUnknown.legs.every((item) => item.cents === null && !item.included), JSON.stringify(throughUnknown.legs));
const apart = costOf([ride('metro', 'MB', 'L2', '20', '8'), { ...walk, meters: 900 }, ride('metro', 'MB', 'L1', '8', '7')]);
check('saliendo a la calle (900 m a pie entre medias), dos billetes', apart.total === 420 && !apart.legs[1].included, String(apart.total));
const busBetween = costOf([ride('metro', 'MB', 'L2', '20', '8'), ride('bilbobus', '9', '11', 'a', 'b'), ride('metro', 'MB', 'L1', '8', '7')]);
check('con otra red entre medias, también dos', busBetween.total === 220 + 170 + 200, String(busBetween.total));
check('Tuvisa: la línea que no está en las reglas del GTFS lleva el precio de lines', fares.legCents(FARES.tuvisa, null, ride('tuvisa', '11', '11', 'a', 'b')) === 140);

check('la nota nombra las tarjetas de las redes del viaje, sin repetir', fares.noteText(full) === 'Con billete sencillo, sin tarjeta. Con tarjeta (Barik) sale más barato.', fares.noteText(full));
check('sin tarjetas conocidas, la nota general', fares.noteText(none) === TEXTS['route.cost.note']);

const iBad = results.filter((ok) => !ok).length;
console.log(`\nRESULTADO tarifas: ${results.length - iBad} bien, ${iBad} mal`);
if (iBad > 0) {
    process.exit(1);
}
