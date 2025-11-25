<?php

namespace App\Core\Support;

class MapHelper
{
    /**
     * Perform a binary search in a descending map and return the matching key
     * or the closest entry with available seats greater than the requested value.
     *
     * @param array<int,int> $map
     */
    public static function binarySearchOrNext(array $map, int $value): ?int
    {
        $keys = array_keys($map);
        $values = array_values($map);

        $left = 0;
        $right = count($map) - 1;
        $resultKey = null;

        while ($left <= $right) {
            $middle = (int) floor(($left + $right) / 2);
            $middleValue = $values[$middle];
            $middleKey = $keys[$middle];

            if ($middleValue === $value) {
                return $middleKey;
            }

            if ($middleValue > $value) {
                $resultKey = $middleKey;
                $left = $middle + 1;
            } else {
                $right = $middle - 1;
            }
        }

        return $resultKey;
    }

    /**
     * Reorder a descending map to keep the collection sorted after updating one element.
     *
     * @param  array<int,int> $map
     * @return array<int,int>
     */
    public static function reorderMapElement(array $map, int $key): array
    {
        if (! array_key_exists($key, $map)) {
            return $map;
        }

        $value = $map[$key];
        unset($map[$key]);

        $element = [$key => $value];

        if (empty($map)) {
            return $element;
        }

        $firstValue = reset($map) ?: 0;
        if ($value >= $firstValue) {
            return $element + $map;
        }

        $lastValue = end($map) ?: 0;
        if ($value <= $lastValue) {
            return $map + $element;
        }

        $values = array_values($map);
        $count = count($values);
        $index = $count - 1;

        while ($index >= 0 && $value > $values[$index]) {
            $index--;
        }

        while ($index < $count && $value < $values[$index]) {
            $index++;
        }

        return array_slice($map, 0, $index, true)
            + $element
            + array_slice($map, $index, null, true);
    }
}
