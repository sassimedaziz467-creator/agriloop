<?php

declare(strict_types=1);

require_once __DIR__ . '/PdfReportRenderer.php';

final class EntityPdfExporter
{
    public function export(string $title, array $filters, array $summary, array $columns, array $rows): string
    {
        $lines = [
            'AGRILOOP - ' . $this->singleLine($title),
            'Genere le ' . date('d/m/Y H:i'),
            'Filtres : ' . $this->filterDescription($filters),
            '',
            ...array_map(fn (string $line): string => $this->singleLine($line), $summary),
            '',
            $this->row(array_column($columns, 'label'), $columns),
            str_repeat('-', 111),
        ];

        foreach ($rows as $item) {
            $values = [];
            foreach ($columns as $column) {
                $values[] = (string) ($item[$column['key']] ?? '');
            }
            $lines[] = $this->row($values, $columns);
        }

        if (!$rows) {
            $lines[] = 'Aucun resultat ne correspond aux filtres selectionnes.';
        }

        return (new PdfReportRenderer())->render($lines);
    }

    private function filterDescription(array $filters): string
    {
        $parts = [];
        foreach ([
            'q' => 'recherche',
            'statut' => 'statut',
            'role' => 'role',
            'actif' => 'etat',
            'date_from' => 'du',
            'date_to' => 'au',
            'sort' => 'tri',
        ] as $key => $label) {
            $value = trim((string) ($filters[$key] ?? ''));
            if ($value !== '') {
                $parts[] = $label . '=' . $value;
            }
        }

        return $parts ? $this->truncate(implode(' | ', $parts), 105) : 'aucun';
    }

    private function row(array $values, array $columns): string
    {
        $cells = [];
        foreach ($columns as $index => $column) {
            $text = $this->truncate($this->singleLine((string) ($values[$index] ?? '')), $column['width']);
            $cells[] = str_pad($text, $column['width']);
        }

        return implode(' ', $cells);
    }

    private function singleLine(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private function truncate(string $text, int $width): string
    {
        if (mb_strlen($text) <= $width) {
            return $text;
        }

        return mb_substr($text, 0, max(0, $width - 1)) . '.';
    }
}
