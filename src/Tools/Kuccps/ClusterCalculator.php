<?php
declare(strict_types=1);

namespace App\Tools\Kuccps;

/**
 * KUCCPS weighted cluster points:  C = sqrt((r/48) * (t/84)) * 48
 *   r = points of the 4 cluster subjects (max 48)
 *   t = aggregate points of the 7 subjects on the KCSE slip (max 84)
 */
final class ClusterCalculator
{
    public const GRADES = [
        'A' => 12, 'A-' => 11, 'B+' => 10, 'B' => 9, 'B-' => 8, 'C+' => 7,
        'C' => 6, 'C-' => 5, 'D+' => 4, 'D' => 3, 'D-' => 2, 'E' => 1,
    ];

    /** Mean grade from aggregate points (KNEC ranges). */
    public const MEAN_GRADE_FLOORS = [
        81 => 'A', 74 => 'A-', 67 => 'B+', 60 => 'B', 53 => 'B-', 46 => 'C+',
        39 => 'C', 32 => 'C-', 25 => 'D+', 18 => 'D', 11 => 'D-', 1 => 'E',
    ];

    public static function points(string $grade): ?int
    {
        return self::GRADES[strtoupper(trim($grade))] ?? null;
    }

    public static function meanGrade(int $aggregate): ?string
    {
        foreach (self::MEAN_GRADE_FLOORS as $floor => $grade) {
            if ($aggregate >= $floor) {
                return $grade;
            }
        }
        return null;
    }

    /**
     * @param list<string> $clusterGrades four grades
     * @return array<string,mixed>|null
     */
    public function compute(array $clusterGrades, int $aggregate): ?array
    {
        $points = [];
        foreach (array_slice($clusterGrades, 0, 4) as $g) {
            $p = self::points((string) $g);
            if ($p === null) {
                return null;
            }
            $points[] = $p;
        }
        if (count($points) !== 4 || $aggregate < 7 || $aggregate > 84) {
            return null;
        }
        $r = array_sum($points);
        $c = sqrt(($r / 48) * ($aggregate / 84)) * 48;
        return [
            'r' => $r,
            't' => $aggregate,
            'points' => $points,
            'cluster' => round($c, 3),
            'mean_grade' => self::meanGrade($aggregate),
            // How much each extra aggregate point or cluster point is worth here.
            'per_cluster_point' => round(sqrt((($r + 1) / 48) * ($aggregate / 84)) * 48 - $c, 3),
            'per_aggregate_point' => $aggregate < 84 ? round(sqrt(($r / 48) * (($aggregate + 1) / 84)) * 48 - $c, 3) : 0.0,
        ];
    }
}
