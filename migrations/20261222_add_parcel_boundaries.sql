ALTER TABLE parcelles
    ADD COLUMN limites_geojson LONGTEXT NULL
        COMMENT 'Limites GeoJSON de la parcelle tracee sur la carte';
