document.querySelectorAll('[data-donation-map]').forEach((container) => {
    const card = container.parentElement;
    const status = card.querySelector('[data-map-status]');
    const directions = card.querySelector('[data-directions-link]');
    const loadButton = card.querySelector('[data-map-load]');
    const data = JSON.parse(container.dataset.donationMap);
    const locations = [data.association, data.donor].filter((location) => (
        Number.isFinite(location.latitude) && Number.isFinite(location.longitude)
    ));

    if (locations.length === 0) {
        status.textContent = 'Aucune position GPS partagee pour ce don ou cette association.';
        return;
    }

    if (locations.length === 2) {
        const [association, donor] = locations;
        directions.href = `https://www.openstreetmap.org/directions?engine=fossgis_osrm_car&route=${association.latitude}%2C${association.longitude}%3B${donor.latitude}%2C${donor.longitude}`;
    } else {
        const [location] = locations;
        directions.href = `https://www.openstreetmap.org/?mlat=${location.latitude}&mlon=${location.longitude}#map=14/${location.latitude}/${location.longitude}`;
    }

    loadButton.hidden = false;
    loadButton.addEventListener('click', () => {
        loadButton.disabled = true;
        directions.hidden = false;
        if (!window.L) {
            status.textContent = 'Carte indisponible pour le moment. Utilisez le lien OpenStreetMap.';
            loadButton.disabled = false;
            return;
        }

        container.hidden = false;
        requestAnimationFrame(() => {
            const map = L.map(container, { scrollWheelZoom: false });
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            }).addTo(map);

            const points = locations.map((location) => {
                const point = [location.latitude, location.longitude];
                const label = document.createElement('span');
                label.textContent = location.label;
                L.marker(point).addTo(map).bindPopup(label);
                return point;
            });

            if (points.length === 2) {
                L.polyline(points, { color: '#0d7e0f', weight: 4, opacity: 0.8 }).addTo(map);
                if (points[0][0] === points[1][0] && points[0][1] === points[1][1]) {
                    map.setView(points[0], 12);
                } else {
                    map.fitBounds(points, { padding: [28, 28] });
                }
                status.textContent = 'La ligne relie les deux positions; la distance affichee est a vol d oiseau.';
            } else {
                map.setView(points[0], 12);
                status.textContent = 'Une seule position GPS est disponible.';
            }
            loadButton.hidden = true;
        });
    });
});
