<?php

declare(strict_types=1);

require_once __DIR__ . '/PdfReportRenderer.php';

final class DonPdfExporter
{
    public function export(array $donations, array $stats, array $filters): string
    {
        $statusLabels = [
            'en_attente' => 'En attente',
            'confirme' => 'Confirme',
            'annule' => 'Annule',
            'expire' => 'Expire',
            'termine' => 'Retrait termine',
        ];
        $lines = [
            'AGRILOOP - RAPPORT HISTORIQUE DES DONS',
            'Genere le ' . date('d/m/Y H:i'),
            'Filtres : statut=' . ($statusLabels[$filters['statut']] ?? 'Tous')
                . ' | dates=' . ($filters['date_from'] ?: '...') . ' -> ' . ($filters['date_to'] ?: '...')
                . ' | recherche=' . ($filters['q'] ?: 'aucune'),
            '',
            'Indicateurs : ' . (int) ($stats['total'] ?? 0) . ' dons, '
                . number_format((float) ($stats['quantite_totale'] ?? 0), 1, ',', ' ') . ' kg au total, '
                . (int) ($stats['confirmes'] ?? 0) . ' confirmes, '
                . (int) ($stats['en_attente'] ?? 0) . ' en attente, '
                . (int) ($stats['annules'] ?? 0) . ' annules, '
                . (int) ($stats['expires'] ?? 0) . ' expires, '
                . (int) ($stats['termines'] ?? 0) . ' retraits termines, '
                . number_format((float) ($stats['quantite_terminee'] ?? 0), 1, ',', ' ')
                . ' kg remis.',
            '',
            $this->row(['ID', 'Retrait', 'Consommation', 'Produit', 'Association', 'Agriculteur', 'Quantite', 'Statut']),
            str_repeat('-', 111),
        ];

        foreach ($donations as $donation) {
            $lines[] = $this->row([
                '#' . $donation['id'],
                $this->formatDate($donation['date_retrait'] ?? null),
                $this->formatDate($donation['date_consommation'] ?? null),
                $donation['produit'] ?? '',
                $donation['association_nom'] ?? '',
                trim(($donation['agriculteur_prenom'] ?? '') . ' ' . ($donation['agriculteur_nom'] ?? '')),
                number_format((float) $donation['quantite'], 1, ',', ' ') . ' kg',
                $statusLabels[$donation['statut']] ?? (string) $donation['statut'],
            ]);
        }

        if (!$donations) {
            $lines[] = 'Aucun don ne correspond aux filtres selectionnes.';
        }

        return (new PdfReportRenderer())->render($lines);
    }

    private function row(array $values): string
    {
        $widths = [5, 10, 12, 16, 19, 18, 12, 11];
        $columns = [];
        foreach ($values as $index => $value) {
            $width = $widths[$index];
            $text = $this->singleLine((string) $value);
            if (mb_strlen($text) > $width) {
                $text = mb_substr($text, 0, $width - 1) . '.';
            }
            $columns[] = str_pad($text, $width);
        }

        return implode(' ', $columns);
    }

    private function singleLine(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private function formatDate(mixed $date): string
    {
        if (!$date) {
            return '-';
        }

        $timestamp = strtotime((string) $date);
        return $timestamp === false ? '-' : date('d/m/Y', $timestamp);
    }

}
