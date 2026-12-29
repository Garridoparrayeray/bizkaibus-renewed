// Las comprobaciones de una prueba de JavaScript y su resumen: cada una sale en cuanto se hace («OK», «MAL» o «SKIP»).

export function checklist(title) {
    const count = { OK: 0, MAL: 0, SKIP: 0 };
    const note = (mark, name, detail) => {
        count[mark] += 1;
        let line = `${mark.padEnd(3)} ${name}`;
        if (detail) line += ` — ${detail}`;
        console.log(line);
    };

    const check = (name, ok, detail = '') => {
        if (ok) note('OK', name, detail);
        else note('MAL', name, detail);
    };

    const skip = (name, why) => note('SKIP', name, why);

    // El resumen, con los problemas de la página (excepciones, peticiones fallidas) si se miran, y el código de salida.
    const report = (problems = null, label = 'excepciones') => {
        const parts = [`${count.OK} OK`, `${count.MAL} MAL`];
        if (count.SKIP > 0) parts.push(`${count.SKIP} SKIP`);
        const unique = [...new Set(problems || [])];
        if (problems) parts.push(`${unique.length} ${label}`);
        console.log(`\nRESULTADO ${title}: ${parts.join(', ')}`);
        for (const problem of unique.slice(0, 25)) console.log(' -', problem);
        return Number(count.MAL > 0 || unique.length > 0);
    };

    return { check, skip, report };
}
