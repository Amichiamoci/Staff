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

    function card({name, surname, birthday, email, phone}) {
        const lines = [
            'BEGIN:VCARD',
            'VERSION:3.0',
            `N:${escapeText(surname)};${escapeText(name)};;;`,
            `FN:${escapeText(name + ' ' + surname)}`,
        ];
        if (/^\d{4}-\d{2}-\d{2}$/.test(birthday)) lines.push('BDAY:' + birthday);
        if (email?.trim()) lines.push('EMAIL:' + escapeText(email));
        if (phone?.trim()) lines.push('TEL:' + escapeText(phone));
        lines.push('END:VCARD', '');
        return lines.map(foldLine).join('\r\n');
    }

    function prepare(link, contacts) {
        link.href = 'data:text/vcard;charset=utf-8,' + encodeURIComponent(contacts.map(card).join(''));
    }

    $(document).on('click', 'a[download][data-contact-name]', function () {
        const {contactName, contactSurname, contactBirthday, contactEmail, contactPhone} = this.dataset;
        prepare(this, [{
            name: contactName,
            surname: contactSurname,
            birthday: contactBirthday,
            email: contactEmail,
            phone: contactPhone,
        }]);
    });

    $(document).on('click', 'a[download][data-contacts]', function () {
        prepare(this, JSON.parse(this.dataset.contacts));
    });
})();
