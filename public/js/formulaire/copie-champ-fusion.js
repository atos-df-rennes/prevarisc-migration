document.addEventListener('DOMContentLoaded', function () {
    const bouton = document.getElementById('copie-champ-fusion')
    if (!bouton || !navigator.clipboard || !navigator.clipboard.writeText) return

    bouton.hidden = false
    bouton.classList.remove('hidden')
    const icone = bouton.querySelector('.glyphicon')
    const statut = document.getElementById('copie-champ-fusion-statut')
    let confirmation

    bouton.addEventListener('click', function () {
        clearTimeout(confirmation)
        icone.classList.replace('glyphicon-ok', 'glyphicon-copy')
        statut.textContent = ''

        navigator.clipboard.writeText(document.getElementById('nom-champ-fusion').textContent).then(function () {
            icone.classList.replace('glyphicon-copy', 'glyphicon-ok')
            statut.textContent = 'Nom du champ de fusion copié.'
            confirmation = setTimeout(function () {
                icone.classList.replace('glyphicon-ok', 'glyphicon-copy')
                statut.textContent = ''
            }, 1500)
        }).catch(function () {
            statut.textContent = 'Impossible de copier le nom du champ de fusion.'
            $.toast.error('Impossible de copier le nom du champ de fusion.')
        })
    })
})
