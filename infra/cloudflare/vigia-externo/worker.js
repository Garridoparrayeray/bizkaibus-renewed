// El vigía externo de www.bideplus.eus: un Worker de Cloudflare que, cada minuto, prueba casa desde fuera de casa. Si
// www va a casa (el túnel) y casa no responde en todo un minuto, pasa www a Vercel. Cubre lo que el vigía de casa
// (infra/serverplusa/bideplus/bin/vigia.sh) no puede: que se caiga el propio portátil, la luz o la red de casa.
//
// Solo saca www a Vercel; no la trae de vuelta. Lo hace el vigía de casa cuando casa vuelve: ve la marca que deja este
// Worker en el comentario del registro («vigia-externo <hora>»), lo toma como suyo y, cuando casa responde un buen rato
// seguido (y no hay bloqueos del fútbol), suma a casa lo que se guardó en Upstash y la devuelve a casa.
//
// Configuración (Settings › Variables and Secrets del Worker):
//   CF_DNS_TOKEN   secreto: token de Cloudflare con «Zone › DNS › Edit» solo de bideplus.eus
//   CF_ZONE_ID     el Zone ID de bideplus.eus (Overview, columna de la derecha)
//   AVISO_URL      opcional: una URL de healthchecks.io (periodo 5 minutos); recibe un ping en cada pasada buena y /fail
//                  cuando este Worker pasa www a Vercel. Sin el ping bueno solo avisaba la primera vez: healthchecks
//                  manda el correo al cambiar de estado. Mientras www siga en Vercel por él, no manda nada.
// Y un Cron Trigger «* * * * *» (Settings › Triggers).

const API = 'https://api.cloudflare.com/client/v4';
const NOMBRE = 'www.bideplus.eus';
const PRUEBA_CASA = 'https://casa.bideplus.eus/api/status';
// bideplus.eus (sin www) lo sirve Vercel, que redirige a www: si contesta, Vercel está vivo.
const PRUEBA_VERCEL = 'https://bideplus.eus/';
const VERCEL = 'f1b49ffefd2929f8.vercel-dns-017.com';
const MARCA = 'vigia-externo';
// Cuatro pruebas a casa, cada 15 segundos: un minuto entero sin respuesta antes de tocar nada.
const PRUEBAS = 4;
const ENTRE_PRUEBAS_MS = 15000;
const TIEMPO_MS = 10000;

export default {
  async scheduled(event, env, ctx) {
    ctx.waitUntil(pasada(env));
  },
  // Sin nada que enseñar por web: lo que hace queda en los registros del Worker (Observability › Logs).
  async fetch() {
    return new Response('No encontrado', { status: 404 });
  },
};

async function pasada(env) {
  if (!env.CF_DNS_TOKEN || !env.CF_ZONE_ID) {
    console.log('[vigía externo] faltan CF_DNS_TOKEN o CF_ZONE_ID: no se hace nada');
    return;
  }
  const registro = await registroWww(env);
  if (!registro) {
    return;
  }
  // Solo actúa si www va a casa (el túnel). Si ya va a Vercel, o a otro sitio, no es cosa suya.
  if (!String(registro.content).endsWith('.cfargotunnel.com')) {
    if (!String(registro.comment || '').startsWith(MARCA)) {
      await avisar(env, '');
    }
    return;
  }
  for (let i = 0; i < PRUEBAS; i++) {
    if (await responde(PRUEBA_CASA, (estado) => estado === 200)) {
      await avisar(env, '');
      return;
    }
    if (i < PRUEBAS - 1) {
      await esperar(ENTRE_PRUEBAS_MS);
    }
  }
  console.log(`[vigía externo] casa no responde desde fuera en ${PRUEBAS} pruebas seguidas`);
  // Si Vercel tampoco contesta, cambiar no arregla nada: se deja como está y se vuelve a mirar en un minuto.
  if (!(await responde(PRUEBA_VERCEL, (estado) => estado < 500))) {
    console.log('[vigía externo] Vercel tampoco responde: no se cambia nada');
    return;
  }
  const hora = new Date().toISOString();
  const respuesta = await api(env, 'PATCH', `/zones/${env.CF_ZONE_ID}/dns_records/${registro.id}`, {
    type: 'CNAME',
    name: NOMBRE,
    content: VERCEL,
    proxied: false,
    ttl: 1,
    comment: `${MARCA} ${hora}`,
  });
  if (!respuesta || !respuesta.success) {
    console.log(`[vigía externo] no se ha podido cambiar www: ${JSON.stringify(respuesta && respuesta.errors)}`);
    return;
  }
  console.log(`[vigía externo] www → Vercel (${VERCEL}). Antes iba a ${registro.content}`);
  await avisar(env, '/fail');
}

async function avisar(env, resultado) {
  if (env.AVISO_URL) {
    await fetch(`${env.AVISO_URL}${resultado}`).catch(() => null);
  }
}

// El único registro de www; si hay otro número, mejor no tocar nada.
async function registroWww(env) {
  const respuesta = await api(env, 'GET', `/zones/${env.CF_ZONE_ID}/dns_records?name=${NOMBRE}`);
  if (!respuesta || !respuesta.success) {
    console.log(`[vigía externo] no se puede leer el DNS: ${JSON.stringify(respuesta && respuesta.errors)}`);
    return null;
  }
  if (respuesta.result.length !== 1) {
    console.log(`[vigía externo] ${NOMBRE} tiene ${respuesta.result.length} registros y se esperaba uno: no se toca`);
    return null;
  }
  return respuesta.result[0];
}

async function api(env, metodo, ruta, cuerpo) {
  const opciones = {
    method: metodo,
    headers: { Authorization: `Bearer ${env.CF_DNS_TOKEN}`, 'Content-Type': 'application/json' },
  };
  if (cuerpo) {
    opciones.body = JSON.stringify(cuerpo);
  }
  try {
    const respuesta = await fetch(`${API}${ruta}`, opciones);
    return await respuesta.json();
  } catch (error) {
    return { success: false, errors: [String(error)] };
  }
}

async function responde(url, bien) {
  try {
    const separador = url.includes('?') ? '&' : '?';
    const respuesta = await fetch(`${url}${separador}vigia=${Date.now()}`, {
      redirect: 'manual',
      signal: AbortSignal.timeout(TIEMPO_MS),
      cf: { cacheTtl: 0 },
    });
    return bien(respuesta.status);
  } catch (error) {
    return false;
  }
}

function esperar(ms) {
  return new Promise((resolver) => setTimeout(resolver, ms));
}
