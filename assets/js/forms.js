document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form').forEach(form => {
        const requiredFields = [...form.querySelectorAll('input[required], select[required], textarea[required]')]
            .filter(field => !['hidden', 'submit', 'button'].includes(field.type));

        if (requiredFields.length) {
            const note = document.createElement('p');
            note.className = 'form-requirements-note';
            const noteStrong = document.createElement('strong');
            const requiredNames = requiredFields.map(field => {
                const label = field.labels?.[0];
                return (label?.textContent || field.name || 'Required field').replace(/\*/g, '').trim();
            });
            noteStrong.textContent = 'Required fields:';
            note.append(noteStrong, ` ${requiredNames.join(', ')}. Fields are marked with *.`);
            if (form.classList.contains('row')) note.classList.add('col-12');
            const anchorLabel = requiredFields[0].labels?.[0];
            let anchor = anchorLabel || requiredFields[0];
            while (anchor.parentElement && anchor.parentElement !== form) anchor = anchor.parentElement;
            form.insertBefore(note, anchor);

            requiredFields.forEach(field => {
                if (!field.labels) return;
                [...field.labels].forEach(label => {
                    if (label.textContent.includes('*')) return;
                    const marker = document.createElement('span');
                    marker.className = 'required-marker';
                    marker.setAttribute('aria-hidden', 'true');
                    marker.textContent = '*';
                    label.append(' ', marker);
                });
            });
        }
    });

    document.querySelectorAll('button, a.btn, input[type="submit"]').forEach(button => {
        const label = (button.textContent || button.value || '').trim().toLowerCase();
        if (/\b(delete|permanently delete)\b/.test(label)) {
            button.classList.add('btn-delete');
        } else if (/\b(restore|reinstate)\b/.test(label)) {
            button.classList.add('btn-restore');
        } else if (/\b(edit|update|save changes)\b/.test(label)) {
            button.classList.add('btn-update');
        }
    });
});
