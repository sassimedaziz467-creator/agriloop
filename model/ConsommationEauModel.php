<?php
declare(strict_types=1);

final class ConsommationEauModel
{
    private const MONTHLY_INCREASE_ALERT_PERCENT = 20.0;

    // Retourne l'historique avec le nom de chaque parcelle liée.
    public function all(): array
    {
        $statement = agriloop_db()->prepare(
            'SELECT c.id, c.date_consommation, c.volume_m3, c.remarque, p.nom AS parcelle
             FROM consommations_eau c
             JOIN parcelles p ON p.id = c.parcelle_id
             ORDER BY c.date_consommation DESC, c.id DESC'
        );
        $statement->execute();

        return $statement->fetchAll();
    }

    public function monthlyWaterReport(): array
    {
        $currentMonth = new DateTimeImmutable('first day of this month');
        $nextMonth = $currentMonth->modify('+1 month');
        $previousMonth = $currentMonth->modify('-1 month');
        $statement = agriloop_db()->prepare(
            'SELECT p.id, p.nom, p.superficie_ha, p.budget_eau_m3_ha_mois,
                    COALESCE(SUM(CASE
                        WHEN c.date_consommation >= :current_start
                         AND c.date_consommation < :next_start
                        THEN c.volume_m3 ELSE 0 END), 0) AS month_volume,
                    COALESCE(SUM(CASE
                        WHEN c.date_consommation >= :previous_start
                         AND c.date_consommation < :current_end
                        THEN c.volume_m3 ELSE 0 END), 0) AS previous_month_volume
             FROM parcelles p
             LEFT JOIN consommations_eau c ON c.parcelle_id = p.id
             GROUP BY p.id, p.nom, p.superficie_ha
             ORDER BY p.nom ASC, p.id ASC'
        );
        $statement->execute([
            'current_start' => $currentMonth->format('Y-m-d'),
            'next_start' => $nextMonth->format('Y-m-d'),
            'previous_start' => $previousMonth->format('Y-m-d'),
            'current_end' => $currentMonth->format('Y-m-d'),
        ]);

        $parcels = [];
        $currentTotal = 0.0;
        $alertCount = 0;
        $budgetAlertCount = 0;
        foreach ($statement->fetchAll() as $row) {
            $area = (float) $row['superficie_ha'];
            $monthVolume = (float) $row['month_volume'];
            $previousMonthVolume = (float) $row['previous_month_volume'];
            $budgetPerHectare = $row['budget_eau_m3_ha_mois'] === null
                ? null
                : (float) $row['budget_eau_m3_ha_mois'];
            $monthlyBudget = $budgetPerHectare === null ? null : $budgetPerHectare * $area;
            $budgetUsagePercent = $monthlyBudget !== null && $monthlyBudget > 0
                ? round($monthVolume / $monthlyBudget * 100, 1)
                : null;
            $isOverBudget = $monthlyBudget !== null && $monthlyBudget > 0 && $monthVolume > $monthlyBudget;
            $monthPerHectare = $monthVolume / $area;
            $previousMonthPerHectare = $previousMonthVolume / $area;
            $changePercent = $previousMonthPerHectare > 0
                ? round(($monthPerHectare - $previousMonthPerHectare) / $previousMonthPerHectare * 100, 1)
                : null;
            $isAlert = $changePercent !== null && $changePercent > self::MONTHLY_INCREASE_ALERT_PERCENT;

            $row['month_volume'] = $monthVolume;
            $row['previous_month_volume'] = $previousMonthVolume;
            $row['monthly_budget'] = $monthlyBudget;
            $row['budget_usage_percent'] = $budgetUsagePercent;
            $row['is_over_budget'] = $isOverBudget;
            $row['month_per_ha'] = $monthPerHectare;
            $row['previous_month_per_ha'] = $previousMonthPerHectare;
            $row['change_percent'] = $changePercent;
            $row['is_alert'] = $isAlert;
            $parcels[] = $row;
            $currentTotal += $monthVolume;
            $alertCount += (int) $isAlert;
            $budgetAlertCount += (int) $isOverBudget;
        }

        return [
            'parcels' => $parcels,
            'current_total' => $currentTotal,
            'alert_count' => $alertCount,
            'budget_alert_count' => $budgetAlertCount,
            'current_month' => $currentMonth,
            'previous_month' => $previousMonth,
            'current_day' => (int) $currentMonth->format('j'),
            'days_in_current_month' => (int) $currentMonth->format('t'),
        ];
    }

    public function find(int $id): ?array
    {
        // Recherche une consommation pour l'affichage ou la modification.
        $statement = agriloop_db()->prepare(
            'SELECT id, parcelle_id, date_consommation, volume_m3, remarque
             FROM consommations_eau WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $consommation = $statement->fetch();

        return $consommation === false ? null : $consommation;
    }

    public function create(array $data): void
    {
        $statement = agriloop_db()->prepare(
            'INSERT INTO consommations_eau (parcelle_id, date_consommation, volume_m3, remarque)
             VALUES (:parcelle_id, :date_consommation, :volume_m3, :remarque)'
        );
        $statement->execute($data);
    }

    public function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $statement = agriloop_db()->prepare(
            'UPDATE consommations_eau
             SET parcelle_id = :parcelle_id, date_consommation = :date_consommation,
                 volume_m3 = :volume_m3, remarque = :remarque
             WHERE id = :id'
        );
        $statement->execute($data);
    }

    public function delete(int $id): void
    {
        $statement = agriloop_db()->prepare(
            'DELETE FROM consommations_eau WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
    }
}
