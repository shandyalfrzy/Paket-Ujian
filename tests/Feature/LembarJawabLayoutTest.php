<?php

namespace Tests\Feature;

use App\Services\LembarJawabLayout;
use InvalidArgumentException;
use Tests\TestCase;

class LembarJawabLayoutTest extends TestCase
{
    public function test_bubble_count_matches_options_per_question(): void
    {
        $opsiPerSoal = [
            ['A', 'B', 'C', 'D'],
            ['A', 'B', 'C', 'D', 'E'],
            ['A', 'B', 'C', 'D'],
        ];

        $layout = new LembarJawabLayout($opsiPerSoal);
        $data = $layout->toArray();

        $this->assertCount(13, $data['answer_bubbles']);
        $this->assertCount(20, $data['absen_bubbles']);
        $this->assertCount(4, $data['corner_markers']);
        $this->assertSame(3, $data['jumlah_soal']);
    }

    public function test_no_bubbles_or_markers_overlap(): void
    {
        $opsiPerSoal = array_fill(0, 50, ['A', 'B', 'C', 'D', 'E']);
        $layout = (new LembarJawabLayout($opsiPerSoal))->toArray();

        $circles = array_merge($layout['absen_bubbles'], $layout['answer_bubbles']);
        $count = count($circles);

        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $dx = $circles[$i]['x'] - $circles[$j]['x'];
                $dy = $circles[$i]['y'] - $circles[$j]['y'];
                $dist = hypot($dx, $dy);
                $minDist = ($circles[$i]['diameter'] + $circles[$j]['diameter']) / 2;

                $this->assertGreaterThan(
                    $minDist,
                    $dist,
                    "Bulatan ke-{$i} dan ke-{$j} bertumpuk (jarak {$dist} mm, min {$minDist} mm).",
                );
            }
        }
    }

    public function test_all_points_are_inside_a4_page_bounds(): void
    {
        $opsiPerSoal = array_fill(0, 50, ['A', 'B', 'C', 'D', 'E']);
        $layout = (new LembarJawabLayout($opsiPerSoal))->toArray();

        $w = $layout['page']['width_mm'];
        $h = $layout['page']['height_mm'];

        foreach ($layout['corner_markers'] as $name => $m) {
            $this->assertGreaterThanOrEqual(0.0, $m['x'], $name);
            $this->assertGreaterThanOrEqual(0.0, $m['y'], $name);
            $this->assertLessThanOrEqual($w, $m['x'] + $m['size'], $name);
            $this->assertLessThanOrEqual($h, $m['y'] + $m['size'], $name);
        }

        $om = $layout['orientation_marker'];
        $this->assertGreaterThanOrEqual(0.0, $om['x']);
        $this->assertGreaterThanOrEqual(0.0, $om['y']);
        $this->assertLessThanOrEqual($w, $om['x'] + $om['width']);
        $this->assertLessThanOrEqual($h, $om['y'] + $om['height']);

        foreach (array_merge($layout['absen_bubbles'], $layout['answer_bubbles']) as $b) {
            $r = $b['diameter'] / 2;
            $this->assertGreaterThanOrEqual(0.0, $b['x'] - $r);
            $this->assertGreaterThanOrEqual(0.0, $b['y'] - $r);
            $this->assertLessThanOrEqual($w, $b['x'] + $r);
            $this->assertLessThanOrEqual($h, $b['y'] + $r);
        }
    }

    public function test_layout_is_deterministic_for_identical_input(): void
    {
        $opsi = [
            ['A', 'B', 'C', 'D', 'E'],
            ['A', 'B', 'C', 'D'],
            ['A', 'B', 'C', 'D', 'E'],
        ];

        $first = (new LembarJawabLayout($opsi))->toArray();
        $second = (new LembarJawabLayout($opsi))->toArray();

        $this->assertSame($first, $second);
    }

    public function test_rejects_more_than_50_questions(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new LembarJawabLayout(array_fill(0, 51, ['A', 'B', 'C', 'D']));
    }
}
