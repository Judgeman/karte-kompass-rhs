/* Folien: Betrachter, Übersicht zum Umsortieren und Editor. Ohne JavaScript stehen die Folien untereinander. */
(() => {
    /** Verkleinert die Schrift einer Folie, bis der Text auf das Blatt passt. */
    const fit = (slide) => {
        const page = slide.querySelector('.slide-page');
        const content = slide.querySelector('.slide-content');
        if (!content || !slide.offsetWidth) return;
        page.style.removeProperty('--fit');
        // Auf dem Handy wächst die Folie mit ihrem Text
        if (getComputedStyle(page).aspectRatio === 'auto') return;
        const bottom = () => page.getBoundingClientRect().bottom - parseFloat(getComputedStyle(page).paddingBottom) + 1;
        const overflows = () => [...slide.querySelectorAll('.slide-text')].some((text) => {
            const area = text.getBoundingClientRect();
            return area.bottom > bottom() || area.top < content.getBoundingClientRect().top - 1 || text.scrollWidth > text.clientWidth + 1;
        });
        for (let size = 1; size > .4 && overflows(); size -= .04) page.style.setProperty('--fit', size.toFixed(2));
    };

    const setupDeck = (deck) => {
        const slides = [...deck.querySelectorAll('.slide')];
        const select = deck.querySelector('[data-deck-select]');
        const previous = deck.querySelector('[data-deck-previous]');
        const next = deck.querySelector('[data-deck-next]');
        const fullscreen = deck.querySelector('[data-deck-fullscreen]');
        const fromHash = () => Number(location.hash.match(/^#folie-(\d+)$/)?.[1]) || 1;
        let current = -1;

        const show = (index, scroll = true) => {
            index = Math.max(0, Math.min(slides.length - 1, index));
            if (index === current) return;
            slides[current]?.classList.remove('current');
            current = index;
            slides[index].classList.add('current');
            fit(slides[index]);
            select.value = index + 1;
            previous.disabled = index === 0;
            next.disabled = index === slides.length - 1;
            if (index > 0 || location.hash) history.replaceState(null, '', `#folie-${index + 1}`);
            // Nachbarfolie schon laden, damit beim Blättern nichts nachkommt
            slides[index + 1]?.querySelectorAll('img').forEach((image) => { image.loading = 'eager'; });
            // Auf dem Handy können Folien länger als der Bildschirm sein
            if (scroll && deck.getBoundingClientRect().top < 0) deck.scrollIntoView();
            if (document.fullscreenElement) deck.scrollTop = 0;
        };

        deck.classList.add('paged');
        deck.querySelector('[data-deck-bar]').hidden = false;
        document.querySelector('[data-deck-help]').hidden = false;
        show(fromHash() - 1, false);

        previous.addEventListener('click', () => show(current - 1));
        next.addEventListener('click', () => show(current + 1));
        select.addEventListener('change', () => show(select.value - 1));
        window.addEventListener('hashchange', () => show(fromHash() - 1));
        document.addEventListener('keydown', (event) => {
            if (event.altKey || event.ctrlKey || event.metaKey || event.target.closest('input, select, textarea')) return;
            const target = { ArrowRight: current + 1, PageDown: current + 1, ArrowLeft: current - 1, PageUp: current - 1, Home: 0, End: slides.length - 1 }[event.key];
            if (target === undefined) return;
            event.preventDefault();
            show(target);
        });

        let start = null;
        const stage = deck.querySelector('.deck-stage');
        stage.addEventListener('touchstart', (event) => {
            const zoomed = (window.visualViewport?.scale ?? 1) > 1.05;
            start = event.touches.length === 1 && !zoomed ? event.touches[0] : null;
        }, { passive: true });
        stage.addEventListener('touchend', (event) => {
            if (!start) return;
            const x = event.changedTouches[0].clientX - start.clientX;
            const y = event.changedTouches[0].clientY - start.clientY;
            start = null;
            if (Math.abs(x) > 50 && Math.abs(x) > 2 * Math.abs(y)) show(current + (x < 0 ? 1 : -1));
        });

        if (document.fullscreenEnabled) {
            fullscreen.hidden = false;
            fullscreen.addEventListener('click', () => (document.fullscreenElement ? document.exitFullscreen() : deck.requestFullscreen()));
            document.addEventListener('fullscreenchange', () => { fullscreen.textContent = document.fullscreenElement ? 'Vollbild beenden' : 'Vollbild'; });
        }
        new ResizeObserver(() => fit(slides[current])).observe(stage);
        document.fonts.ready.then(() => fit(slides[current]));
    };

    /** Das PDF entsteht im Browser, die Werkzeuge dafür lädt er erst beim ersten Klick. */
    const setupDownload = (deck, button) => {
        const status = document.querySelector('[data-pdf-status]');
        const label = button.textContent;
        let running = false;
        button.closest('[data-pdf]').hidden = false;
        button.addEventListener('click', async () => {
            if (running) return;
            running = true;
            button.setAttribute('aria-disabled', 'true');
            status.textContent = 'Das PDF entsteht, bleib so lange auf dieser Seite.';
            try {
                if (!window.createDeckPdf) {
                    await new Promise((resolve, reject) => {
                        const script = document.createElement('script');
                        script.src = deck.dataset.pdfScript;
                        script.onload = resolve;
                        script.onerror = reject;
                        document.head.append(script);
                    });
                }
                const { file, missing } = await window.createDeckPdf(deck, fit, (number, total) => { button.textContent = `Folie ${number} von ${total} …`; });
                const link = document.createElement('a');
                link.href = URL.createObjectURL(file);
                link.download = deck.dataset.pdfName;
                document.body.append(link);
                link.click();
                link.remove();
                // Safari liest die Datei erst nach dem Klick
                setTimeout(() => URL.revokeObjectURL(link.href), 60000);
                status.textContent = missing
                    ? `Das PDF ist fertig, aber ${missing === 1 ? 'ein Bild fehlt' : `${missing} Bilder fehlen`}. Versuch es am besten noch einmal.`
                    : 'Das PDF ist fertig und liegt bei deinen Downloads.';
            } catch (error) {
                console.error(error);
                status.textContent = 'Das PDF ließ sich nicht erstellen. Prüf deine Verbindung und versuch es noch einmal.';
            }
            button.textContent = label;
            button.removeAttribute('aria-disabled');
            running = false;
        });
    };

    const setupThumbs = () => {
        const observer = new IntersectionObserver((entries) => entries.filter((entry) => entry.isIntersecting).forEach((entry) => {
            observer.unobserve(entry.target);
            fit(entry.target);
        }), { rootMargin: '400px' });
        document.fonts.ready.then(() => document.querySelectorAll('.slide-grid .slide').forEach((slide) => observer.observe(slide)));
    };

    const setupSorting = (list) => {
        let dragged = null;
        let before = null;
        const number = () => [...list.children].forEach((item, index, all) => {
            item.querySelector('[data-number]').textContent = index + 1;
            item.querySelectorAll('[data-step]').forEach((button) => {
                button.value = index + 1 + Number(button.dataset.step);
                button.disabled = button.value < 1 || button.value > all.length;
            });
            const insert = item.querySelector('[data-insert]');
            const url = new URL(insert.href);
            url.searchParams.set('position', index + 2);
            insert.href = url;
        });
        list.addEventListener('dragstart', (event) => {
            dragged = event.target.closest('[data-move]');
            before = dragged.nextElementSibling;
            event.dataTransfer.effectAllowed = 'move';
            requestAnimationFrame(() => dragged?.classList.add('dragged'));
        });
        list.addEventListener('dragover', (event) => {
            if (!dragged) return;
            event.preventDefault();
            const over = event.target.closest('[data-move]');
            if (!over || over === dragged) return;
            const area = over.getBoundingClientRect();
            over[event.clientX > area.left + area.width / 2 ? 'after' : 'before'](dragged);
        });
        list.addEventListener('drop', (event) => { if (dragged) event.preventDefault(); });
        list.addEventListener('dragend', async () => {
            const item = dragged;
            dragged = null;
            item.classList.remove('dragged');
            if (item.nextElementSibling === before) return;
            number();
            try {
                const response = await fetch(item.dataset.move, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': list.dataset.token },
                    body: JSON.stringify({ position: [...list.children].indexOf(item) + 1 }),
                });
                if (!response.ok) throw new Error();
            } catch {
                window.alert('Die neue Reihenfolge ließ sich nicht speichern. Die Seite lädt neu.');
                location.reload();
            }
        });
    };

    /** Knöpfe über dem Textfeld, damit niemand Markdown können muss */
    const setupTextTools = (box) => {
        const area = box.querySelector('textarea');
        const changed = () => area.dispatchEvent(new Event('input', { bubbles: true }));
        const editLines = (edit) => {
            const from = area.value.lastIndexOf('\n', area.selectionStart - 1) + 1;
            const last = area.value.indexOf('\n', area.selectionEnd);
            const to = last < 0 ? area.value.length : last;
            const text = area.value.slice(from, to).split('\n').map(edit).join('\n');
            area.setRangeText(text, from, to, 'end');
            area.focus();
            changed();
        };
        const marker = /^(\s*)(?:- |\d+\. )?/;
        const bar = document.createElement('div');
        bar.className = 'text-tools';
        Object.entries({
            Stichpunkt: () => editLines((line) => line.replace(marker, '$1- ')),
            Nummer: () => editLines((line, index) => line.replace(marker, `$1${index + 1}. `)),
            Einrücken: () => editLines((line) => `    ${line}`),
            Ausrücken: () => editLines((line) => line.replace(/^ {1,4}/, '')),
            Hervorheben: () => {
                const { selectionStart: from, selectionEnd: to } = area;
                area.setRangeText(`**${area.value.slice(from, to) || 'Text'}**`, from, to, 'end');
                area.focus();
                changed();
            },
        }).forEach(([label, action]) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = label;
            button.addEventListener('click', action);
            bar.append(button);
        });
        area.before(bar);
        // Eine neue Zeile führt die Liste fort, eine leere beendet sie
        area.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter' || event.shiftKey || event.isComposing || area.selectionStart !== area.selectionEnd) return;
            const from = area.value.lastIndexOf('\n', area.selectionStart - 1) + 1;
            const match = area.value.slice(from, area.selectionStart).match(/^(\s*)(- |(\d+)\. )(.*)$/);
            if (!match) return;
            event.preventDefault();
            if (match[4].trim() === '') area.setRangeText('', from, area.selectionStart, 'end');
            else area.setRangeText(`\n${match[1]}${match[3] ? `${Number(match[3]) + 1}. ` : '- '}`, area.selectionStart, area.selectionStart, 'end');
            changed();
        });
    };

    const setupEditor = (form) => {
        const preview = form.querySelector('[data-preview]');
        const refit = () => fit(preview.querySelector('.slide'));
        let timer = null;
        let running = null;
        let unsaved = false;
        const update = async () => {
            const data = new FormData(form);
            data.delete('_method');
            data.delete('uploads[]');
            try {
                const response = await fetch(form.dataset.previewUrl, { method: 'POST', headers: { Accept: 'application/json' }, body: data });
                if (!response.ok) return;
                preview.innerHTML = await response.text();
                preview.querySelector('.slide').classList.add('thumb');
                refit();
            } catch {
                // Ohne Verbindung bleibt die letzte Vorschau stehen
            }
        };
        // Immer nur eine Vorschau zur Zeit, damit keine ältere eine neuere überholt
        const start = async () => {
            await running;
            running = update();
            await running;
            running = null;
        };
        form.addEventListener('input', () => {
            unsaved = true;
            clearTimeout(timer);
            timer = setTimeout(start, 350);
        });
        form.addEventListener('submit', (event) => {
            clearTimeout(timer);
            if (running) {
                // Gleichzeitige Anfragen teilen sich die Sitzung, sonst ginge die Meldung nach dem Speichern verloren
                event.preventDefault();
                const { submitter } = event;
                running.then(() => setTimeout(() => form.requestSubmit(submitter)));
                return;
            }
            unsaved = false;
        });
        window.addEventListener('beforeunload', (event) => { if (unsaved) event.preventDefault(); });
        document.fonts.ready.then(refit);
        form.querySelectorAll('[data-text-tools]').forEach(setupTextTools);
        // Nach einem Eingabefehler stehen andere Werte im Formular als in der gespeicherten Folie
        if (form.querySelector('.error')) start();
    };

    /** Fotos vom Handy sind oft größer, als der Server annimmt */
    const setupShrinking = (input) => {
        const shrink = async (file) => {
            if (file.size < 1_000_000 || file.type === 'image/gif') return file;
            const bitmap = await createImageBitmap(file);
            const scale = Math.min(1, 2000 / Math.max(bitmap.width, bitmap.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(bitmap.width * scale);
            canvas.height = Math.round(bitmap.height * scale);
            const context = canvas.getContext('2d');
            context.fillStyle = '#fff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
            const blob = await new Promise((resolve) => { canvas.toBlob(resolve, 'image/jpeg', .85); });
            return blob && blob.size < file.size ? new File([blob], file.name.replace(/\.\w+$/, '.jpg'), { type: 'image/jpeg' }) : file;
        };
        input.addEventListener('change', async () => {
            const buttons = input.form.querySelectorAll('button:not([type=button])');
            buttons.forEach((button) => { button.disabled = true; });
            try {
                const files = await Promise.all([...input.files].map((file) => shrink(file).catch(() => file)));
                const transfer = new DataTransfer();
                files.forEach((file) => transfer.items.add(file));
                input.files = transfer.files;
            } finally {
                buttons.forEach((button) => { button.disabled = false; });
            }
        });
    };

    document.querySelectorAll('[data-deck]').forEach((deck) => {
        setupDeck(deck);
        const download = document.querySelector('[data-pdf-button]');
        if (download) setupDownload(deck, download);
    });
    document.querySelectorAll('[data-sortable]').forEach((list) => { setupThumbs(); setupSorting(list); });
    document.querySelectorAll('[data-slide-editor]').forEach(setupEditor);
    document.querySelectorAll('[data-shrink]').forEach(setupShrinking);
    document.querySelectorAll('[data-max-bytes]').forEach((form) => {
        const input = form.querySelector('input[type=file]');
        input.addEventListener('change', () => {
            const tooLarge = input.files[0]?.size > Number(form.dataset.maxBytes);
            form.querySelector('[data-too-large]').hidden = !tooLarge;
            form.querySelector('.button').disabled = tooLarge;
        });
    });
})();
