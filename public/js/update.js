/* Update-Paket hochladen und einspielen */
(() => {
    'use strict';

    const wait = (ms) => new Promise((resolve) => { setTimeout(resolve, ms); });

    /** Beim Verlassen der Seite nachfragen, solange etwas läuft. */
    let busy = false;
    window.addEventListener('beforeunload', (event) => { if (busy) event.preventDefault(); });

    async function post(url, fields) {
        const body = new FormData();
        Object.entries(fields).forEach(([key, value]) => body.append(key, value));
        const response = await fetch(url, { method: 'POST', body, headers: { Accept: 'application/json' }, cache: 'no-store' });
        const answer = await response.json().catch(() => null);
        if (response.ok && answer?.ok) return;
        const error = new Error({
            413: 'Dein Server nimmt nicht einmal kleine Teile der Datei an. Leg das Paket per SFTP als storage/app/updates/paket.zip ab und lade diese Seite neu.',
            419: 'Deine Sitzung ist abgelaufen. Lade die Seite neu.',
            429: 'Zu viele Versuche. Warte eine Minute.',
        }[response.status] ?? answer?.message ?? `Der Server antwortet mit Fehler ${response.status}.`);
        error.final = response.status < 500;
        throw error;
    }

    /** Aussetzer im Netz überbrücken, klare Absagen des Servers nicht wiederholen. */
    async function insist(action) {
        for (let attempt = 1; ; attempt++) {
            try {
                return await action();
            } catch (error) {
                if (error.final || attempt === 4) throw error;
                await wait(1000 * attempt);
            }
        }
    }

    function reporter(form) {
        const status = form.querySelector('[data-update-status]');
        return (text, isError = false) => {
            status.hidden = false;
            status.className = isError ? 'error' : '';
            status.textContent = text;
        };
    }

    document.querySelectorAll('[data-update-upload]').forEach((form) => {
        const say = reporter(form);
        const button = form.querySelector('button');
        const progress = form.querySelector('progress');

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const file = form.querySelector('[type=file]').files[0];
            const size = Number(form.dataset.partBytes);
            const { value: _token } = form.elements._token;
            button.disabled = true;
            busy = true;
            progress.hidden = false;
            try {
                for (let offset = 0; offset < file.size; offset += size) {
                    const last = offset + size >= file.size;
                    say(last ? 'Paket wird geprüft …' : `Wird hochgeladen … ${Math.round((offset / file.size) * 100)} %`);
                    await insist(() => post(form.dataset.url, { _token, offset, last: last ? 1 : 0, part: file.slice(offset, offset + size) }));
                    progress.value = Math.min(100, ((offset + size) / file.size) * 100);
                }
                busy = false;
                window.location.reload();
            } catch (error) {
                say(error.message, true);
                progress.hidden = true;
                button.disabled = false;
                busy = false;
            }
        });
    });

    document.querySelectorAll('[data-update-start]').forEach((form) => {
        const say = reporter(form);
        const button = form.querySelector('button');
        const { start, finish, done } = form.dataset;

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const { value: _token } = form.elements._token;
            button.disabled = true;
            busy = true;
            try {
                say('Daten werden gesichert, das Paket wird entpackt …');
                await post(start, { _token, password: form.elements.password.value });
            } catch (error) {
                say(error.message, true);
                button.disabled = false;
                busy = false;
                return;
            }
            try {
                // Den Austausch beantwortet FileSwap, noch bevor die App startet
                say('Programmdateien werden ausgetauscht …');
                await insist(() => post(done, { update_step: 'replace' }));
                say('Neue Version wird gestartet …');
                await insist(() => post(finish, { _token }));
                busy = false;
                window.location.assign(done);
            } catch (error) {
                say(`Das hat nicht geklappt: ${error.message} Die vorherige Version wird wiederhergestellt …`, true);
                try {
                    await insist(() => post(done, { update_step: 'rollback' }));
                    say(`Das Update hat nicht geklappt: ${error.message} Die vorherige Version läuft wieder, deine Daten sind unverändert.`, true);
                } catch {
                    say(`Das Update hat nicht geklappt: ${error.message} Lade diese Seite neu. Dort kannst du die vorherige Version wiederherstellen, nach 10 Minuten passiert das von selbst.`, true);
                }
                busy = false;
            }
        });
    });
})();
