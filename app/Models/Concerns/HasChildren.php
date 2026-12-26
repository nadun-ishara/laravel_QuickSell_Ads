<?php

namespace App\Models\Concerns;

trait HasChildren
{
    /** Ids of everything below this item, used to stop an item becoming its own parent. */
    public function descendantIds(): array
    {
        $found = [];
        $level = [$this->id];

        while ($level) {
            $level = static::whereIn('parent_id', $level)->whereNotIn('id', $found)->pluck('id')->all();
            $found = [...$found, ...$level];
        }

        return $found;
    }
}
