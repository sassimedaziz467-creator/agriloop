ALTER TABLE parcelles
    ADD COLUMN budget_eau_m3_ha_mois DECIMAL(12,2) NULL
        COMMENT 'Objectif mensuel local en m3/ha';

ALTER TABLE parcelles
    ADD CONSTRAINT chk_parcelles_budget_eau
        CHECK (budget_eau_m3_ha_mois IS NULL OR budget_eau_m3_ha_mois > 0);
