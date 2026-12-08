<?php

function findDuplicates(array $arr): array
{
    $counts = [];
    foreach ($arr as $v) {
        if (! isset($counts[$v])) {
            $counts[$v] = 0;
        }
        $counts[$v]++;
    }
    $res = [];
    foreach ($counts as $val => $cnt) {
        if ($cnt > 1) {
            $res[] = $val;
        }
    }

    return $res;
}

// Test
print_r(findDuplicates([1, 2, 3, 2, 4, 1, 5]));
