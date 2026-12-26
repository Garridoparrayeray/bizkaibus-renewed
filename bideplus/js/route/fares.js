// Lo que cuesta un viaje con billete sencillo, sin tarjeta: el precio de cada tramo en vehículo y la suma. El de una
// red sale de su ficha (fares en BideNetworks): uno para toda la red (price, o el de su línea en lines) o, con gtfs, el
// de las reglas de su GTFS por línea y zonas (fares.json, de scripts/build-fares.php). Con through_ticket (Metro,
// Euskotren) un transbordo dentro de la red va con el mismo billete. Sin dato, null: nunca se inventa.
const FARES_URL = '/planificador/build/data/fares.json';
const CENTS = 100;
const SECONDS_PER_MINUTE = 60;
// Lo que se anda como mucho en un transbordo sin salir a la calle: más lejos, es otro billete.
const TRANSFER_WALK_METERS = 300;
// Una regla sin línea o sin zona vale para cualquiera.
const ANY = '';

// Por red con gtfs: sus reglas [línea, zona de origen, zona de destino, precio] y la zona de cada parada.
const tables = new Map();

const byStop = (zones) => {
    const map = new Map();
    Object.keys(zones || {}).forEach((sZone) => zones[sZone].forEach((sStop) => map.set(sStop, sZone)));
    return map;
};

export const setFares = (json) => {
    tables.clear();
    Object.entries((json && json.networks) || {}).forEach(([sSlug, network]) => {
        tables.set(sSlug, { rules: network.rules || [], zones: byStop(network.zones) });
    });
};

// Las reglas de las redes con gtfs (se guardan sin conexión como los demás datos del planificador). Si no llegan,
// esas redes se quedan sin precio y el resto sigue.
export const loadFares = () => fetch(FARES_URL).then((response) => {
    if (!response.ok) {
        return null;
    }
    return response.json();
}).then(setFares).catch(() => null);

const cents = (sPrice) => Math.round(Number(sPrice) * CENTS);

// Las reglas que valen para el tramo (su línea, o las de los tramos del mismo billete, y las zonas de sus paradas): con
// un solo precio entre todas, ese.
const gtfsCents = (table, leg) => {
    if (!table) {
        return null;
    }
    const sFrom = table.zones.get(String(leg.from.id)) || ANY;
    const sTo = table.zones.get(String(leg.to.id)) || ANY;
    const prices = new Set();
    const aLines = (leg.lines || [leg.line]).map((line) => String(line.id));
    table.rules.forEach(([sLine, sOrigin, sDestination, sPrice]) => {
        const bLine = sLine === ANY || aLines.includes(sLine);
        const bFrom = sOrigin === ANY || (sOrigin === sFrom && sFrom !== ANY);
        const bTo = sDestination === ANY || (sDestination === sTo && sTo !== ANY);
        if (bLine && bFrom && bTo) {
            prices.add(sPrice);
        }
    });
    if (prices.size !== 1) {
        return null;
    }
    return cents([...prices][0]);
};

const hasOwnPrice = (fares, leg) => Object.prototype.hasOwnProperty.call(fares.lines || {}, leg.line.code);

// Un precio para toda la red, salvo el de las líneas de lines (null: esa línea no tiene precio comprobado).
const flatCents = (fares, leg) => {
    if (hasOwnPrice(fares, leg)) {
        if (fares.lines[leg.line.code] === null) {
            return null;
        }
        return cents(fares.lines[leg.line.code]);
    }
    if (!fares.price) {
        return null;
    }
    return cents(fares.price);
};

// El precio de un tramo en céntimos con la ficha de su red ($fares) y sus reglas del GTFS ($table), o null.
export const legCents = (fares, table, leg) => {
    if (!fares || fares.kind === 'none') {
        return null;
    }
    if (fares.gtfs && !hasOwnPrice(fares, leg)) {
        return gtfsCents(table, leg);
    }
    return flatCents(fares, leg);
};

// Los tramos en vehículo que van con un mismo billete: con through_ticket, los seguidos de esa red con un transbordo a
// pie corto entre medias; los demás, cada uno el suyo.
const ticketsOf = (legs, faresOf) => {
    const aTickets = [];
    let iWalked = 0;
    legs.forEach((leg) => {
        if (leg.kind !== 'ride') {
            iWalked += leg.meters || 0;
            return;
        }
        const last = aTickets[aTickets.length - 1];
        const fares = faresOf(leg.network);
        if (last && last[0].network === leg.network && fares && fares.through_ticket && iWalked <= TRANSFER_WALK_METERS) {
            last.push(leg);
        } else {
            aTickets.push([leg]);
        }
        iWalked = 0;
    });
    return aTickets;
};

// Un billete de varios tramos, como uno solo: de la primera parada a la última, por las líneas de todos.
const wholeRide = (aRides) => ({ ...aRides[0], to: aRides[aRides.length - 1].to, lines: aRides.map((leg) => leg.line) });

// Con transfer_minutes (Txik Txak), el billete vale para subir a otra línea de la red hasta ese tiempo después de
// validarlo: ese tramo va incluido. No para volver por la misma línea.
const included = (fares, ticket, leg) => Boolean(fares && fares.transfer_minutes && ticket && ticket.line !== leg.line.code
    && leg.depart - ticket.depart <= fares.transfer_minutes * SECONDS_PER_MINUTE);

// El coste de los tramos de una opción: cada tramo en vehículo con sus céntimos (null sin dato, 0 incluido), la suma
// de lo que se sabe, las redes sin dato y las tarjetas con que sale más barato. faresOf y tableOf, por red.
export const costOfLegs = (legs, faresOf, tableOf) => {
    const tickets = new Map();
    const aLegs = ticketsOf(legs, faresOf).flatMap((aRides) => {
        const leg = aRides[0];
        const fares = faresOf(leg.network);
        if (included(fares, tickets.get(leg.network), leg)) {
            return [{ leg, cents: 0, included: true }];
        }
        const iCents = legCents(fares, tableOf(leg.network), wholeRide(aRides));
        if (iCents !== null) {
            tickets.set(leg.network, { line: leg.line.code, depart: leg.depart });
        }
        // Sin precio, los demás tramos del billete tampoco lo tienen; con él, van incluidos.
        return aRides.map((ride, iAt) => {
            if (iAt === 0 || iCents === null) {
                return { leg: ride, cents: iCents, included: false };
            }
            return { leg: ride, cents: 0, included: true };
        });
    });
    const aKnown = aLegs.filter((item) => item.cents !== null);
    const aMissing = [...new Set(aLegs.filter((item) => item.cents === null).map((item) => item.leg.network))];
    const aCards = [];
    aLegs.forEach((item) => {
        const fares = faresOf(item.leg.network);
        if (fares && Array.isArray(fares.cards)) {
            fares.cards.filter((sCard) => !aCards.includes(sCard)).forEach((sCard) => aCards.push(sCard));
        }
    });
    return { legs: aLegs, known: aKnown.length, total: aKnown.reduce((iSum, item) => iSum + item.cents, 0), missing: aMissing, cards: aCards };
};

const faresOf = (sSlug) => {
    if (BideNetworks.exists(sSlug)) {
        return BideNetworks.all[sSlug].fares || null;
    }
    return null;
};

export const tableOf = (sSlug) => tables.get(sSlug) || null;

export const costOf = (option) => costOfLegs(option.legs, faresOf, tableOf);

export const money = (iCents) => new Intl.NumberFormat(I18n.getLang(), { style: 'currency', currency: 'EUR' }).format(iCents / CENTS);

// «4,15 €», «4,15 € + Renfe Cercanías+: sin datos» o, sin nada que se sepa, «Sin datos».
export const totalText = (app, cost) => {
    if (cost.legs.length > 0 && cost.known === 0) {
        return I18n.t('route.cost.unknown');
    }
    if (cost.missing.length === 0) {
        return money(cost.total);
    }
    return I18n.t('route.cost.partial', { price: money(cost.total), networks: cost.missing.map(app.networkName).join(', ') });
};

// Lo mismo en corto, para la cifra de la pantalla del viaje: «4,15 €», «4,15 € + ?» o «Sin datos».
export const totalShort = (cost) => {
    if (cost.legs.length > 0 && cost.known === 0) {
        return I18n.t('route.cost.unknown');
    }
    if (cost.missing.length === 0) {
        return money(cost.total);
    }
    return I18n.t('route.cost.partialShort', { price: money(cost.total) });
};

// «Billete sencillo: 2,20 €» de un tramo (item de costOf), «… incluido en el billete anterior» o «… Sin datos».
export const legText = (item) => {
    let sPrice = I18n.t('route.cost.unknown');
    if (item.included) {
        sPrice = I18n.t('route.cost.included');
    } else if (item.cents !== null) {
        sPrice = money(item.cents);
    }
    return I18n.t('route.cost.leg', { price: sPrice });
};

// Que es el billete sencillo y que con tarjeta (las de esas redes, si se saben) sale más barato.
export const noteText = (cost) => {
    if (cost.cards.length > 0) {
        return I18n.t('route.cost.noteCards', { cards: cost.cards.join(', ') });
    }
    return I18n.t('route.cost.note');
};
