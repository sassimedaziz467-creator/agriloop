document.querySelectorAll('[data-location-button]').forEach((button) => {
    const form = button.closest('form');
    const latitude = form.querySelector('input[name="latitude"]');
    const longitude = form.querySelector('input[name="longitude"]');
    const status = form.querySelector('[data-location-status]');

    button.addEventListener('click', () => {
        if (!navigator.geolocation) {
            status.textContent = 'La geolocalisation n est pas disponible sur cet appareil.';
            return;
        }

        button.disabled = true;
        status.textContent = 'Recherche de votre position...';
        navigator.geolocation.getCurrentPosition(
            (position) => {
                latitude.value = position.coords.latitude.toFixed(7);
                longitude.value = position.coords.longitude.toFixed(7);
                status.textContent = `Position enregistree (precision d environ ${Math.round(position.coords.accuracy)} m).`;
                button.disabled = false;
            },
            (error) => {
                status.textContent = error.code === error.PERMISSION_DENIED
                    ? 'Autorisez la position dans votre navigateur ou laissez les coordonnees vides.'
                    : 'Position indisponible. Reessayez ou laissez les coordonnees vides.';
                button.disabled = false;
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 }
        );
    });
});
