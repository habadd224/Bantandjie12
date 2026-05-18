document.addEventListener('DOMContentLoaded', function() {
    const burgerBtn = document.getElementById('burgerBtn');
    const mobileSidebar = document.getElementById('mobileSidebar');

    if (burgerBtn && mobileSidebar) {
        burgerBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            burgerBtn.classList.toggle('active');
            mobileSidebar.classList.toggle('open');
        });

        document.addEventListener('click', function(e) {
            if (!mobileSidebar.contains(e.target) && !burgerBtn.contains(e.target)) {
                burgerBtn.classList.remove('active');
                mobileSidebar.classList.remove('open');
            }
        });
    }

    // Gestion de l'accordéon FAQ interactif
    document.querySelectorAll('.faq-toggle').forEach(button => {
        button.addEventListener('click', function() {
            const row = this.closest('.faq-row');
            if (!row) return;

            document.querySelectorAll('.faq-row').forEach(item => {
                if (item !== row) {
                    item.classList.remove('active');
                }
            });

            row.classList.toggle('active');
        });
    });

    // Gestion des boutons Ajouter aux favoris / panier
    const updateBadgeCount = (type, count) => {
        const badgeSelector = type === 'favoris' ? '.badge-count-favoris' : '.badge-count-panier';
        document.querySelectorAll(badgeSelector).forEach(badge => {
            badge.textContent = count;
        });
    };

    const sendToggleRequest = async (action, voitureId, button) => {
        try {
            const response = await fetch('favoris_ajax.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: new URLSearchParams({ action, voiture_id: voitureId })
            });
            const data = await response.json();

            if (!data.success) {
                if (data.redirect) {
                    window.location.href = data.redirect;
                }
                return;
            }

            if (action === 'toggle_favori') {
                button.textContent = data.status === 'added' ? '💖 Favori' : '❤️ Favori';
                updateBadgeCount('favoris', data.count);
            } else {
                button.textContent = data.status === 'added' ? '✔️ Panier' : '🛒 Panier';
                updateBadgeCount('panier', data.count);
            }
        } catch (error) {
            console.error('Erreur de mise à jour :', error);
        }
    };

    document.querySelectorAll('.btn-action-favorite').forEach(button => {
        button.addEventListener('click', () => {
            const voitureId = button.dataset.id;
            sendToggleRequest('toggle_favori', voitureId, button);
        });
    });

    document.querySelectorAll('.btn-action-cart').forEach(button => {
        button.addEventListener('click', () => {
            const voitureId = button.dataset.id;
            sendToggleRequest('toggle_panier', voitureId, button);
        });
    });
});