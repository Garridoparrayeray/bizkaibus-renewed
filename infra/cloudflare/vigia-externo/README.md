# Vigía externo de www.bideplus.eus

Un Worker de Cloudflare que cada minuto prueba `casa.bideplus.eus` desde fuera de casa. Si `www` va a casa y casa no
responde en todo un minuto (cuatro pruebas, cada 15 segundos), pasa `www` a Vercel y deja en el comentario del registro
`vigia-externo <hora>`. Cubre lo que el vigía de casa no puede: que se caiga el portátil, la luz o la red de casa.

No trae `www` de vuelta. Lo hace el vigía de casa (`infra/serverplusa/bideplus/bin/vigia.sh`) cuando casa vuelve: ve
esa marca, la toma como suya y, tras 15 pasadas buenas seguidas y sin bloqueos del fútbol, suma a casa lo que se
guardó en Upstash y devuelve `www` a casa.

## Ponerlo en marcha (unos 10 minutos, una vez)

1. **El token.** dash.cloudflare.com › tu perfil › **API Tokens** › **Create Token** › **Edit zone DNS** (plantilla) ›
   en *Zone Resources*, **Include › Specific zone › bideplus.eus** › Continue › Create. Copia el token: solo se ve
   esta vez.
2. **El Zone ID.** dash.cloudflare.com › `bideplus.eus` › **Overview**: en la columna de la derecha, *Zone ID*. Cópialo.
3. **El Worker.** **Workers & Pages › Create › Create Worker** › nombre `bideplus-vigia-externo` › **Deploy**. Después
   **Edit code**, borra lo que trae, pega todo `worker.js` y **Deploy**.
4. **Sus datos.** En el Worker, **Settings › Variables and Secrets**:
   - **Add › Type: Secret**, nombre `CF_DNS_TOKEN`, valor: el token del paso 1.
   - **Add › Type: Text**, nombre `CF_ZONE_ID`, valor: el Zone ID del paso 2.
   - Opcional: **Add › Type: Text**, nombre `AVISO_URL`, valor: una URL de healthchecks.io (periodo 5 minutos, gracia 5) para
     que te llegue un correo cuando pase `www` a Vercel. Mientras casa responde, el Worker le manda un ping cada minuto:
     así avisa en cada caída, y también si el propio Worker deja de funcionar.
5. **Cada minuto.** **Settings › Trigger Events › Add › Cron Triggers** › `* * * * *` › Add.
6. **Comprobarlo.** En **Observability › Logs** no debe salir nada mientras casa va bien: solo escribe cuando casa no
   responde o algo le falta.

Con `npx wrangler deploy` desde esta carpeta se publica igual (`wrangler.toml` lleva el cron); el secreto, con
`npx wrangler secret put CF_DNS_TOKEN`, y el Zone ID en `wrangler.toml`.

## Qué hace en cada caso

| Caso | Qué hace |
|---|---|
| `www` va a casa y casa responde | nada |
| `www` va a casa y casa no responde en un minuto, Vercel sí | `www` a Vercel (DNS only) con la marca |
| casa y Vercel no responden | nada: cambiar no arreglaría nada |
| `www` ya va a Vercel (por el fútbol, a mano o por él) | nada |
| `www` tiene más de un registro | nada: mejor mirarlo a mano |

Los bloqueos del fútbol no le afectan: los ponen los operadores españoles y el Worker prueba casa desde la red de
Cloudflare, así que solo ve caídas de verdad. Los bloqueos los sigue llevando el vigía de casa.
