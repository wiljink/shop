<?php

namespace App\Filament\Filters;

use Filament\Forms\Components\DatePicker;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class DateRangeFilter
{
    /**
     * Build a "from / until" filter on a date column, inclusive at both ends.
     */
    public static function make(string $column, string $label): Filter
    {
        return Filter::make($column)
            ->schema([
                DatePicker::make($column.'_from')->label($label.' from'),
                DatePicker::make($column.'_until')->label($label.' until'),
            ])
            ->query(fn (Builder $query, array $data): Builder => $query
                ->when($data[$column.'_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate($column, '>=', $date))
                ->when($data[$column.'_until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate($column, '<=', $date)))
            ->indicateUsing(function (array $data) use ($column, $label): array {
                $indicators = [];

                if ($data[$column.'_from'] ?? null) {
                    $indicators[] = $label.' from '.Carbon::parse($data[$column.'_from'])->toFormattedDateString();
                }

                if ($data[$column.'_until'] ?? null) {
                    $indicators[] = $label.' until '.Carbon::parse($data[$column.'_until'])->toFormattedDateString();
                }

                return $indicators;
            });
    }
}
