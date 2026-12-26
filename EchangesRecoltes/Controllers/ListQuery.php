<?php
declare(strict_types=1);

namespace Controllers;

use PDO;

/** Requêtes communes aux listes filtrées, triées et paginées. */
trait ListQuery
{
    /**
     * Une page de résultats.
     * @param string   $select requête SELECT … FROM … complète, sans WHERE
     * @param string   $from   « table alias … » utilisée pour compter le total
     * @param callable $make   transforme une ligne en entité
     * @return array{items: list<mixed>, total: int, pages: int, page: int}
     */
    private function paginate(string $select, string $from, string $where, string $order, array $params, int $page, int $perPage, callable $make): array
    {
        $count = $this->db->prepare('SELECT COUNT(*) FROM ' . $from . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);

        $stmt = $this->db->prepare($select . $where . $order . ' LIMIT :lim OFFSET :off');
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':off', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();

        return ['items' => array_map($make, $stmt->fetchAll()), 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    /**
     * ORDER BY selon « tri » et « sens » ; seules les expressions de $tris entrent dans le SQL.
     * @param array<string, string> $tris   paramètre « tri » => expression SQL
     * @param string                $defaut ordre utilisé sans tri choisi
     * @param string                $id     clé primaire : évite un ordre instable entre deux pages
     */
    private static function orderBy(array $f, array $tris, string $defaut, string $id): string
    {
        $colonne = $tris[$f['tri'] ?? ''] ?? null;
        $ordre = $colonne === null ? $defaut : $colonne . (($f['sens'] ?? '') === 'desc' ? ' DESC' : ' ASC');
        return ' ORDER BY ' . $ordre . ', ' . $id . ' DESC';
    }

    /** Ajoute la période (« du » et « au », jours compris) aux conditions. */
    private static function period(array $f, string $colonne, array &$where, array &$params): void
    {
        if (!empty($f['du'])) {
            $where[] = $colonne . ' >= :du';
            $params['du'] = $f['du'];
        }
        if (!empty($f['au'])) {
            $where[] = $colonne . ' < DATE_ADD(:au, INTERVAL 1 DAY)';
            $params['au'] = $f['au'];
        }
    }

    /** Échappe % et _ (jokers de LIKE) pour les chercher littéralement. */
    private static function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }
}
