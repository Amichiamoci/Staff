(($) => {
    const $chart = $('#event-parishes');
    if ($chart.length && window.Chart) {
        const totals = $chart.data('totals');
        new Chart($chart[0], {
            type: 'pie',
            data: {
                labels: totals.map(total => total.name),
                datasets: [{label: 'Persone', data: totals.map(total => total.count)}],
            },
            options: {plugins: {legend: {position: 'bottom'}}},
        });
    }

    $('#event-export').on('click', async function () {
        const $button = $(this).prop('disabled', true);
        let downloadUrl;
        try {
            const workbook = new ExcelJS.Workbook();
            const sheet = workbook.addWorksheet('Iscrizioni');
            const $table = $('#event-list');
            const headers = $table.find('thead th').not('[data-registration-action]').map((_, cell) => $(cell).text()).get();
            const widths = headers.map(label => Math.max(18, label.length + 5));
            sheet.mergeCells(1, 1, 1, headers.length);
            sheet.mergeCells(2, 1, 2, headers.length);
            const title = sheet.getCell('A2');
            title.value = $button.attr('data-title');
            title.font = {size: 18, bold: true};
            title.alignment = {horizontal: 'center', vertical: 'middle', wrapText: true};
            const header = sheet.addRow(headers);
            header.font = {bold: true};
            header.height = 24;
            $table.find('tbody tr, tfoot tr').each((_, tr) => {
                const $cells = $(tr).children('th, td').not('[data-registration-action]');
                const values = $cells.map((index, cell) => {
                    const value = $(cell).text();
                    for (const line of value.split('\n')) {
                        widths[index] = Math.min(64, Math.max(widths[index], line.length + 5));
                    }
                    return cell.hasAttribute('data-count') ? Number(value) : value;
                }).get();
                const row = sheet.addRow(values);
                row.alignment = {vertical: 'middle', wrapText: true};
                if ($(tr).closest('tfoot').length) {
                    row.font = {bold: true};
                }
                $cells.each((index, cell) => {
                    if ($(cell).hasClass('text-decoration-underline')) {
                        row.getCell(index + 1).font = {underline: true};
                    }
                });
            });
            widths.forEach((width, index) => { sheet.getColumn(index + 1).width = width; });
            const bannerWidth = widths.reduce((sum, width) => sum + width * 7, 0);
            sheet.getRow(2).height = 32 * Math.ceil(title.value.length * 14 / bannerWidth);

            // Pad the logo so the drawing spans the full row without stretching the image.
            const logo = new Image();
            logo.src = $button.attr('data-logo');
            await logo.decode();
            const banner = document.createElement('canvas');
            banner.width = bannerWidth;
            banner.height = 112;
            const logoHeight = banner.height - 12;
            const logoWidth = logoHeight * logo.naturalWidth / logo.naturalHeight;
            banner.getContext('2d').drawImage(logo, (banner.width - logoWidth) / 2, 6, logoWidth, logoHeight);
            sheet.getRow(1).height = banner.height * 0.75;
            const imageId = workbook.addImage({base64: banner.toDataURL('image/png'), extension: 'png'});
            sheet.addImage(imageId, {tl: {col: 0, row: 0}, br: {col: headers.length, row: 1}});

            const bytes = await workbook.xlsx.writeBuffer();
            downloadUrl = URL.createObjectURL(new Blob([bytes], {
                type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            }));
            $('<a>').attr({href: downloadUrl, download: 'Iscrizioni-evento.xlsx'})[0].click();
        } catch {
            window.alert('Impossibile esportare le iscrizioni. Riprova.');
        } finally {
            $button.prop('disabled', false);
            if (downloadUrl) {
                setTimeout(() => URL.revokeObjectURL(downloadUrl), 1000);
            }
        }
    });

    const $source = $('#description');
    if (!window.Quill || !window.QuillMarkdown || !window.markdownit || !window.TurndownService) {
        return;
    }
    const editor = new Quill('#event-editor', {
        theme: 'snow',
        modules: {toolbar: [[{header: [1, 2, 3, false]}], ['bold', 'italic', 'link', 'blockquote'],
            [{list: 'ordered'}, {list: 'bullet'}], ['code-block', 'clean']]},
    });
    const markdown = new TurndownService({headingStyle: 'atx', codeBlockStyle: 'fenced'});
    markdown.addRule('strikethrough', {
        filter: ['s', 'del', 'strike'],
        replacement: text => '~~' + text + '~~',
    });
    const html = window.markdownit({html: false}).render($source.val());
    editor.setContents(editor.clipboard.convert({html}));
    new QuillMarkdown(editor);
    $(editor.root).attr({role: 'textbox', 'aria-multiline': 'true', 'aria-labelledby': 'description-label'});
    $('#description-label').prop('hidden', false);
    $('#event-markdown-source').prop('hidden', true);
    // Keep the original Markdown verbatim for schedule-only edits.
    editor.on('text-change', () => $source.val(markdown.turndown(editor.getSemanticHTML().replaceAll('&nbsp;', ' '))));
})(jQuery);
