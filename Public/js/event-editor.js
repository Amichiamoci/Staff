(($) => {
    $('#event-export').on('click', () => {
        const $table = $('#event-list').clone();
        $table.find('[data-registration-action]').remove();
        const workbook = XLSX.utils.table_to_book($table[0], {sheet: 'Iscrizioni'});
        XLSX.writeFile(workbook, 'Iscrizioni-evento.xlsx');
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
