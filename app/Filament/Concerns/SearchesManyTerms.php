<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Lets admins paste several codes into the table search at once, e.g. "EWF-MFPPXL, EWF-EDXNT7, EWF-MNF5HZ".
 * Terms separated by commas, semicolons or line breaks each run through every searchable column, and a record
 * matching any one of them is shown. A search without a separator behaves exactly like Filament's own.
 */
trait SearchesManyTerms
{
    protected function applyGlobalSearchToTableQuery(Builder $query): Builder
    {
        $searchTerms = static::splitSearchTerms((string) $this->getTableSearch());

        if (count($searchTerms) < 2) {
            return parent::applyGlobalSearchToTableQuery($query);
        }

        return $query->where(function (Builder $query) use ($searchTerms): void {
            foreach ($searchTerms as $searchTerm) {
                $query->orWhere(function (Builder $query) use ($searchTerm): void {
                    $isFirst = true;

                    foreach ($this->getTable()->getColumns() as $column) {
                        if ($column->getCloneForRecord(null)->isHidden() || ! $column->isGloballySearchable()) {
                            continue;
                        }

                        $column->applySearchConstraint($query, $searchTerm, $isFirst);
                    }

                    $this->getTable()->applyExtraSearchConstraints($query, $searchTerm, $isFirst);
                });
            }
        });
    }

    /**
     * @return list<string>
     */
    public static function splitSearchTerms(string $search): array
    {
        return collect(preg_split('/[,;\r\n]+/', $search))
            ->map(fn (string $term): string => trim($term))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
