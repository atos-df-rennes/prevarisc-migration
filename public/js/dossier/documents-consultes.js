document.addEventListener('DOMContentLoaded', () => {
    const list = document.getElementById('documents-consultes');
    if (!list) {
        return;
    }

    function setEditing(row, editing) {
        row.querySelector('[data-document-read]').hidden = editing;
        row.querySelector('[data-document-edit]').hidden = !editing;
        list.querySelectorAll('[data-document-open], .js-confirme_delete').forEach(button => {
            button.disabled = editing;
        });
        if (editing) {
            row.querySelector('[data-document-edit] input, [data-document-edit] textarea')?.focus();
        }
    }

    list.addEventListener('click', event => {
        const open = event.target.closest('[data-document-open]');
        const cancel = event.target.closest('[data-document-cancel]');
        if (open) {
            setEditing(open.closest('[data-document-row]'), true);
        } else if (cancel) {
            const row = cancel.closest('[data-document-row]');
            if (row.dataset.invalid === 'true') {
                window.location.href = row.dataset.listUrl + '#' + row.id;
                return;
            }
            row.querySelector('form').reset();
            setEditing(row, false);
            row.querySelector('[data-document-open]').focus();
        }
    });

    const invalidRow = list.querySelector('[data-invalid="true"]');
    if (invalidRow) {
        setEditing(invalidRow, true);
    }

    $('#modalConfirmationSuppression').on('show.bs.modal', function (event) {
        $('#formSuppressionDocument').attr('action', $(event.relatedTarget).data('url'));
    });
});
