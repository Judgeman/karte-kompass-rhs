/*
 * Baut aus einem Foliensatz im Browser ein PDF. Jede Folie wird unsichtbar in fester Größe aufgebaut und ausgemessen,
 * danach landen Text, Bilder und Linien an denselben Stellen im PDF. So sieht es aus wie in der App, der Text bleibt
 * durchsuchbar und der Server braucht keine zusätzlichen Programme.
 */
(() => {
    const WIDTH = 1280;
    const HEIGHT = 720;
    const PAPER = '#fffdf7';
    /** So viele Bildpunkte bekommt ein Bild höchstens je Punkt der Folie */
    const SHARPNESS = 1.6;
    const FONTS = [
        ['Barlow', 'normal', 'Barlow-Regular.ttf'],
        ['Barlow', 'bold', 'Barlow-SemiBold.ttf'],
        ['Barlow Condensed', 'bold', 'BarlowCondensed-Bold.ttf'],
    ];

    const loadScript = (url) => new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = url;
        script.onload = resolve;
        script.onerror = () => reject(new Error(url));
        document.head.append(script);
    });
    const loadBase64 = async (url) => {
        const response = await fetch(url);
        if (!response.ok) throw new Error(url);
        const blob = await response.blob();
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = () => resolve(reader.result.split(',')[1]);
            reader.onerror = reject;
            reader.readAsDataURL(blob);
        });
    };
    const loadImage = async (url) => {
        const image = new Image();
        image.src = url;
        await image.decode();
        return image;
    };

    /** Eine Zeichenfläche für alle Bilder, Handys haben dafür nur wenig Speicher */
    const canvas = document.createElement('canvas');
    const paint = (width, height, draw) => {
        canvas.width = Math.max(1, Math.round(width));
        canvas.height = Math.max(1, Math.round(height));
        draw(canvas.getContext('2d'), canvas.width, canvas.height);
        return canvas;
    };
    const jpeg = (surface) => surface.toDataURL('image/jpeg', .86);

    const createDocument = async (deck) => {
        const [fonts] = await Promise.all([
            Promise.all(FONTS.map(([, , file]) => loadBase64(`${deck.dataset.pdfFonts}/${file}`))),
            window.jspdf ?? loadScript(deck.dataset.pdfLibrary),
        ]);
        const pdf = new window.jspdf.jsPDF({ unit: 'px', format: [WIDTH, HEIGHT], orientation: 'landscape', hotfixes: ['px_scaling'], compress: true, putOnlyUsedFonts: true });
        FONTS.forEach(([family, style, file], index) => {
            pdf.addFileToVFS(file, fonts[index]);
            pdf.addFont(file, family, style);
        });
        pdf.setProperties({ title: deck.dataset.pdfTitle });
        return pdf;
    };

    const useFont = (pdf, style) => {
        const family = style.fontFamily.includes('Condensed') ? 'Barlow Condensed' : 'Barlow';
        pdf.setFont(family, family === 'Barlow' && Number(style.fontWeight) < 600 ? 'normal' : 'bold');
        // Schriftgrößen erwartet jsPDF immer in Punkt
        pdf.setFontSize(parseFloat(style.fontSize) * .75);
        pdf.setTextColor(style.color);
    };
    // Hochgestellte Ziffern hat die Schrift nur zum Teil, gemischt sähen sie unruhig aus
    const canWrite = (pdf, character) => !/[⁰-ₜ]/.test(character) && pdf.internal.getFont().metadata.characterToGlyph(character.codePointAt(0)) > 0;

    /** Zusammengesetzte Emojis zählen als ein Zeichen. */
    const characters = (text) => (window.Intl?.Segmenter
        ? Array.from(new Intl.Segmenter('de', { granularity: 'grapheme' }).segment(text), ({ segment }) => segment)
        : [...text]);

    /** Zerlegt einen Textknoten in Stücke, die auf einer Zeile stehen und nur aus lesbaren oder nur aus fremden Zeichen bestehen. */
    const pieces = (pdf, node) => {
        const result = [];
        const range = document.createRange();
        let offset = 0;
        for (const character of characters(node.data)) {
            range.setStart(node, offset);
            offset += character.length;
            range.setEnd(node, offset);
            const [area] = range.getClientRects();
            if (!area) continue;
            const text = /\s/.test(character) ? ' ' : character;
            // Am Zeilenende nehmen Leerzeichen keinen Platz ein
            if (text === ' ' && area.width === 0) continue;
            const last = result.at(-1);
            const sameLine = last && Math.abs(last.top - area.top) < area.height / 2 && area.left >= last.right - 2;
            // Leerzeichen und unsichtbare Zusätze wie bei Emojis gehören zum vorigen Stück
            const joins = area.width === 0 || text === ' ';
            const known = joins && last ? last.known : canWrite(pdf, character);
            if (sameLine && last.known === known) {
                last.text += text;
                last.right = Math.max(last.right, area.right);
            } else if (area.width > 0) {
                result.push({ text, known, left: area.left, right: area.right, top: area.top, height: area.height });
            }
        }
        return result;
    };

    /** Abstand der Grundlinie von der Oberkante der Zeile */
    const baseline = (style, height) => {
        const context = canvas.getContext('2d');
        context.font = `${style.fontWeight} ${style.fontSize} ${style.fontFamily}`;
        const { fontBoundingBoxAscent: up, fontBoundingBoxDescent: down } = context.measureText('A');
        return height * up / (up + down);
    };

    const writeText = (pdf, slide, x0, y0) => {
        const walker = document.createTreeWalker(slide, NodeFilter.SHOW_TEXT);
        while (walker.nextNode()) {
            const node = walker.currentNode;
            const style = getComputedStyle(node.parentElement);
            useFont(pdf, style);
            for (const piece of pieces(pdf, node)) {
                const left = piece.left - x0;
                const y = piece.top - y0 + baseline(style, piece.height);
                if (!piece.known) {
                    drawForeignText(pdf, piece, style, left, piece.top - y0);
                    continue;
                }
                const text = piece.text.trimEnd();
                if (text === '') continue;
                // Der Browser rückt einzelne Buchstabenpaare zusammen, das PDF verteilt den Unterschied
                const count = [...piece.text].length;
                const charSpace = count > 1 ? (piece.right - piece.left - pdf.getTextWidth(piece.text)) / count : 0;
                // Eine kursive Schrift gibt es nicht, auch der Browser stellt den Text nur schräg. Das Kippen geht vom
                // unteren Blattrand aus und verschiebt den Text, deshalb der Ausgleich.
                const slant = style.fontStyle === 'italic' ? .2 : 0;
                pdf.text(text, left - slant * (HEIGHT - y), y, {
                    charSpace: Math.abs(charSpace) < 2 ? charSpace : 0,
                    ...(slant && { angle: new pdf.Matrix(1, 0, slant, 1, 0, 0) }),
                });
                if (node.parentElement.closest('a')) {
                    const size = parseFloat(style.fontSize);
                    pdf.setFillColor(style.color);
                    pdf.rect(left, y + size * .12, piece.right - piece.left, size * .06, 'F');
                }
            }
        }
    };

    /** Zeichen, die in der Schrift fehlen (etwa Emojis), kommen als kleines Bild ins PDF. */
    const drawForeignText = (pdf, piece, style, left, top) => {
        const width = piece.right - piece.left;
        if (piece.text.trim() === '' || width <= 0) return;
        const surface = paint(width * 3, piece.height * 3, (context) => {
            context.scale(3, 3);
            context.font = `${style.fontWeight} ${style.fontSize} ${style.fontFamily}`;
            context.fillStyle = style.color;
            context.fillText(piece.text, 0, baseline(style, piece.height));
        });
        pdf.addImage(surface.toDataURL('image/png'), 'PNG', left, top, width, piece.height, undefined, 'FAST');
    };

    /** Aufzählungszeichen kann man im Browser nicht ausmessen, sie stehen direkt vor der ersten Zeile. */
    const drawMarkers = (pdf, slide, x0, y0) => {
        const color = getComputedStyle(document.documentElement).getPropertyValue('--contour').trim();
        slide.querySelectorAll('.slide-text li').forEach((item) => {
            const text = document.createTreeWalker(item, NodeFilter.SHOW_TEXT, (node) => (node.data.trim() ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_SKIP)).nextNode();
            if (!text || text.parentElement.closest('li') !== item) return;
            const range = document.createRange();
            range.selectNodeContents(text);
            const [line] = range.getClientRects();
            const style = getComputedStyle(item);
            const size = parseFloat(style.fontSize);
            const right = item.getBoundingClientRect().left - x0;
            const y = line.top - y0 + baseline(getComputedStyle(text.parentElement), line.height);
            const list = item.parentElement;
            if (list.matches('ul') && !list.matches('ul ul')) {
                const radius = size * .27;
                const x = right - size * .6;
                pdf.setFillColor(color);
                pdf.lines([[radius, radius], [-radius, radius], [-radius, -radius]], x, y - size * .22 - radius, [1, 1], 'F', true);
                return;
            }
            const label = list.matches('ul') ? '–' : `${(list.start || 1) + [...list.children].indexOf(item)}.`;
            useFont(pdf, { fontFamily: 'Barlow', fontWeight: list.matches('ul') ? style.fontWeight : 600, fontSize: style.fontSize, color });
            pdf.text(label, right - pdf.getTextWidth(label) - size * (list.matches('ul') ? .43 : .25), y);
        });
    };

    const drawImages = (pdf, slide, x0, y0) => {
        const cover = slide.classList.contains('layout-cover');
        slide.querySelectorAll('.slide-images img').forEach((image) => {
            const area = image.getBoundingClientRect();
            const { naturalWidth, naturalHeight } = image;
            if (!area.width || !area.height || !naturalWidth) return;
            const scale = Math[cover ? 'max' : 'min'](area.width / naturalWidth, area.height / naturalHeight);
            const width = cover ? area.width : naturalWidth * scale;
            const height = cover ? area.height : naturalHeight * scale;
            // Kleine Bilder nicht künstlich vergrößern
            const sharpness = Math.min(SHARPNESS, 1 / scale);
            const surface = paint(width * sharpness, height * sharpness, (context, w, h) => {
                context.fillStyle = PAPER;
                context.fillRect(0, 0, w, h);
                if (!cover) context.globalCompositeOperation = 'multiply';
                context.imageSmoothingQuality = 'high';
                const [cutWidth, cutHeight] = [width / scale, height / scale];
                context.drawImage(image, (naturalWidth - cutWidth) / 2, (naturalHeight - cutHeight) / 2, cutWidth, cutHeight, 0, 0, w, h);
            });
            pdf.addImage(jpeg(surface), 'JPEG', area.left - x0 + (area.width - width) / 2, area.top - y0 + (area.height - height) / 2, width, height, undefined, 'FAST');
        });
    };

    /** Höhenlinien hinter Zwischentiteln, für alle dieselben */
    const createBackground = async (deck, color) => {
        const contours = await loadImage(deck.dataset.pdfContours);
        const [width, height] = [WIDTH * 1.25, HEIGHT * 1.25];
        const lines = document.createElement('canvas');
        [lines.width, lines.height] = [width, height];
        const context = lines.getContext('2d');
        const drawnHeight = width * 1.6 * contours.naturalHeight / contours.naturalWidth;
        context.drawImage(contours, width * -.3, (height - drawnHeight) / 2, width * 1.6, drawnHeight);
        context.globalCompositeOperation = 'source-in';
        context.fillStyle = '#fff';
        context.fillRect(0, 0, width, height);
        return jpeg(paint(width, height, (target) => {
            target.fillStyle = color;
            target.fillRect(0, 0, width, height);
            target.globalAlpha = .11;
            target.drawImage(lines, 0, 0);
        }));
    };

    const drawSlide = async (pdf, slide, deck, shared) => {
        const page = slide.querySelector('.slide-page');
        const title = slide.querySelector('.slide-title');
        const { left: x0, top: y0 } = page.getBoundingClientRect();
        const unit = WIDTH / 100;

        if (slide.classList.contains('layout-section')) {
            shared.background ??= await createBackground(deck, getComputedStyle(page).backgroundColor);
            pdf.addImage(shared.background, 'JPEG', 0, 0, WIDTH, HEIGHT, 'hoehenlinien', 'FAST');
        } else {
            pdf.setFillColor(PAPER);
            pdf.rect(0, 0, WIDTH, HEIGHT, 'F');
        }
        drawImages(pdf, slide, x0, y0);
        if (title && !slide.classList.contains('layout-cover')) {
            const area = title.getBoundingClientRect();
            const [width, height] = slide.classList.contains('layout-section') ? [14 * unit, .8 * unit] : [area.width, .35 * unit];
            pdf.setFillColor(shared.accent);
            pdf.rect(area.left - x0, area.bottom - y0 - height, width, height, 'F');
        }
        drawMarkers(pdf, slide, x0, y0);
        writeText(pdf, slide, x0, y0);
        slide.querySelectorAll('.slide-text a[href]').forEach((link) => [...link.getClientRects()].forEach((area) => {
            pdf.link(area.left - x0, area.top - y0, area.width, area.height, { url: link.href });
        }));
    };

    /** @returns {Promise<{file: Blob, missing: number}>} missing zählt Bilder, die sich nicht laden ließen */
    window.createDeckPdf = async (deck, fit, progress) => {
        const slides = [...deck.querySelectorAll('.slide')];
        const pdf = await createDocument(deck);
        await Promise.all(['400 16px Barlow', '600 16px Barlow', '700 16px "Barlow Condensed"'].map((font) => document.fonts.load(font)));
        const shared = { accent: getComputedStyle(document.documentElement).getPropertyValue('--sign').trim() };
        let missing = 0;
        const stage = document.createElement('div');
        stage.className = 'pdf-stage';
        stage.setAttribute('aria-hidden', 'true');
        stage.inert = true;
        document.body.append(stage);
        try {
            for (const [index, original] of slides.entries()) {
                progress(index + 1, slides.length);
                const slide = original.cloneNode(true);
                slide.removeAttribute('id');
                slide.querySelectorAll('img').forEach((image) => { image.loading = 'eager'; });
                stage.replaceChildren(slide);
                await Promise.all([...slide.querySelectorAll('img')].map((image) => image.decode().catch(() => {
                    missing += 1;
                    image.remove();
                })));
                fit(slide);
                if (index > 0) pdf.addPage([WIDTH, HEIGHT], 'landscape');
                await drawSlide(pdf, slide, deck, shared);
                // Kurz Luft holen, damit die Seite bedienbar bleibt
                await new Promise((resolve) => { setTimeout(resolve); });
            }
        } finally {
            stage.remove();
            canvas.width = canvas.height = 1;
        }
        return { file: pdf.output('blob'), missing };
    };
})();
