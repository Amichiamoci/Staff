(() => {
    const encoder = new TextEncoder();
    const escapeText = value => value.replace(/\\/g, '\\\\')
        .replace(/\r\n|\r|\n/g, '\\n').replace(/[,;]/g, '\\$&');

    function foldLine(line) {
        let folded = '';
        let bytes = 0;
        for (const character of line) {
            const width = encoder.encode(character).length;
            if (bytes + width > 75) {
                folded += '\r\n ';
                bytes = 1;
            }
            folded += character;
            bytes += width;
        }
        return folded;
    }

    $(document).on('click', 'a[download][data-contact-name]', function () {
        const {contactName, contactSurname, contactBirthday, contactEmail, contactPhone} = this.dataset;
        const lines = [
            'BEGIN:VCARD',
            'VERSION:3.0',
            `N:${escapeText(contactSurname)};${escapeText(contactName)};;;`,
            `FN:${escapeText(contactName + ' ' + contactSurname)}`,
        ];
        if (/^\d{4}-\d{2}-\d{2}$/.test(contactBirthday)) lines.push('BDAY:' + contactBirthday);
        if (contactEmail.trim()) lines.push('EMAIL:' + escapeText(contactEmail));
        if (contactPhone.trim()) lines.push('TEL:' + escapeText(contactPhone));
        lines.push('END:VCARD', '');
        const card = lines.map(foldLine).join('\r\n');
        this.href = 'data:text/vcard;charset=utf-8,' + encodeURIComponent(card);
    });
})();
