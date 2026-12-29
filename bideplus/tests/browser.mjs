import { spawn } from 'node:child_process';
import { mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

// El navegador de las pruebas de la interfaz y de los scripts que dibujan los iconos y las imágenes: Chrome o Edge sin
// ventana y en castellano (la app sigue el idioma del navegador y las pruebas miran los textos en castellano). En GitHub
// a veces no llega a responder: se le dan 20 s y, si no, se cierra y se lanza otra vez, hasta tres.
export const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
// La copia de la app que se prueba.
export const BASE = (process.env.BASE_URL || 'http://localhost:8011').replace(/\/$/, '');
// Cada cuánto se vuelve a mirar algo que se espera en la página.
const POLL_MS = 250;
// Si el navegador no contesta a una orden en este tiempo, la prueba lo dice y se para, en vez de esperar sin fin.
const ANSWER_MS = 90000;
// Al borrar el perfil, el navegador recién cerrado puede seguir escribiendo en él un momento.
const PROFILE_RM_RETRIES = 10;
const PROFILE_RM_DELAY_MS = 200;

async function launchBrowser(port, profilePrefix) {
    const chrome = process.env.CHROME_PATH || 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
    // Como root (un contenedor) Chrome no arranca con su sandbox.
    const noSandbox = process.env.CI || (process.getuid && process.getuid() === 0);
    for (let attempt = 1; attempt <= 3; attempt++) {
        const profileDir = mkdtempSync(join(tmpdir(), profilePrefix));
        const flags = ['--headless=new', '--disable-gpu', '--lang=es-ES', '--accept-lang=es-ES,es', `--remote-debugging-port=${port}`, `--user-data-dir=${profileDir}`, 'about:blank'];
        if (noSandbox) flags.unshift('--no-sandbox');
        const browser = spawn(chrome, flags, { stdio: 'ignore' });
        browser.on('error', () => { });
        // El perfil temporal (unos 100 MB) se borra al acabar la prueba: si no, cada ejecución deja uno en /tmp.
        process.on('exit', () => {
            try { browser.kill('SIGKILL'); } catch (e) { }
            try { rmSync(profileDir, { recursive: true, force: true, maxRetries: PROFILE_RM_RETRIES, retryDelay: PROFILE_RM_DELAY_MS }); } catch (e) { }
        });
        for (let i = 0; i < 40; i++) {
            await sleep(500);
            try {
                const targets = await (await fetch(`http://127.0.0.1:${port}/json`)).json();
                if (targets.some(x => x.type === 'page')) return { browser, targets };
            } catch (e) { }
        }
        try { browser.kill(); } catch (e) { }
        console.log(`(el navegador no respondió en el intento ${attempt} de 3)`);
        await sleep(1000);
    }
    return { browser: null, targets: null };
}

/*
 * Abre el navegador y su pestaña, y da con qué manejarla:
 * - send: una orden del protocolo de Chrome; ev: el valor de una expresión en la página («EXC:…» si falla).
 * - waitTrue: espera a que una expresión sea true (o false si no llega); go: abre una dirección de la app.
 * - problems: las excepciones de la página, con lo que diga where() delante; close: lo cierra todo y sale con un código.
 * onEvent recibe los avisos del protocolo (peticiones interceptadas, consola…).
 */
export async function openPage(port, profilePrefix, { onEvent = null, where = () => '', settle = 2500 } = {}) {
    const { browser, targets } = await launchBrowser(port, profilePrefix);
    if (!targets) {
        console.log('MAL no se pudo abrir el navegador; su ruta va en CHROME_PATH');
        process.exit(1);
    }
    const socket = new WebSocket(targets.find((target) => target.type === 'page').webSocketDebuggerUrl);
    await new Promise((resolve) => (socket.onopen = resolve));

    const problems = [];
    const pending = new Map();
    let lastId = 0;
    socket.onmessage = (event) => {
        const message = JSON.parse(event.data);
        if (message.id) {
            pending.get(message.id)?.(message.result);
            pending.delete(message.id);
            return;
        }
        if (message.method === 'Runtime.exceptionThrown') {
            const { exception, text } = message.params.exceptionDetails;
            problems.push(`${where()}EXCEPCION ${exception?.description?.split('\n')[0] || text}`);
        }
        if (onEvent) onEvent(message);
    };

    const close = (code) => {
        socket.close();
        try { browser.kill(); } catch (e) { }
        process.exit(code);
    };
    const send = (method, params = {}) => new Promise((resolve) => {
        lastId += 1;
        const timer = setTimeout(() => {
            console.log(`MAL el navegador no contesta a ${method} — ${JSON.stringify(params).slice(0, 200)}`);
            close(1);
        }, ANSWER_MS);
        pending.set(lastId, (result) => {
            clearTimeout(timer);
            resolve(result);
        });
        socket.send(JSON.stringify({ id: lastId, method, params }));
    });
    const ev = async (expression) => {
        const answer = await send('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
        if (answer?.exceptionDetails) return 'EXC:' + (answer.exceptionDetails.exception?.description || '').split('\n')[0];
        return answer?.result?.value;
    };
    const waitTrue = async (expression, ms = 12000) => {
        const end = Date.now() + ms;
        while (Date.now() < end) {
            if ((await ev(expression)) === true) return true;
            await sleep(POLL_MS);
        }
        return false;
    };
    const go = async (path, wait = settle) => {
        await send('Page.navigate', { url: BASE + path });
        await sleep(wait);
    };
    return { send, ev, waitTrue, go, close, problems };
}
