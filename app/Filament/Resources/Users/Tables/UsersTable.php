<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Filters\DateRangeFilter;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable(),
                TextColumn::make('roles.name')
                    ->label('Roles')
                    ->badge(),
                IconColumn::make('email_verified_at')
                    ->label('Verified')
                    ->boolean(),
                TextColumn::make('orders_count')
                    ->label('Orders')
                    ->counts('orders')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('verified')
                    ->label('Email verified')
                    ->placeholder('All users')
                    ->trueLabel('Verified')
                    ->falseLabel('Not verified')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('email_verified_at'),
                        false: fn (Builder $query): Builder => $query->whereNull('email_verified_at'),
                        blank: fn (Builder $query): Builder => $query,
                    ),
                TernaryFilter::make('has_orders')
                    ->label('Has orders')
                    ->placeholder('All users')
                    ->trueLabel('With orders')
                    ->falseLabel('Without orders')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereHas('orders'),
                        false: fn (Builder $query): Builder => $query->whereDoesntHave('orders'),
                        blank: fn (Builder $query): Builder => $query,
                    ),
                DateRangeFilter::make('created_at', 'Created'),
            ])
            ->actionsColumnLabel('Actions')
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, User $record): void {
                        if ($reason = self::undeletableReason(new Collection([$record]))) {
                            self::halt($action, $reason);
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(function (DeleteBulkAction $action, Collection $records): void {
                            if ($reason = self::undeletableReason($records)) {
                                self::halt($action, $reason);
                            }
                        }),
                ]),
            ]);
    }

    /**
     * Explain why the given users cannot be deleted, or return null when they can.
     *
     * @param  Collection<int, User>  $users
     */
    protected static function undeletableReason(Collection $users): ?string
    {
        if ($users->contains('id', auth()->id())) {
            return 'You cannot delete your own account.';
        }

        if ($users->toQuery()->whereHas('orders')->exists()) {
            return 'Users who have placed orders cannot be deleted.';
        }

        return null;
    }

    protected static function halt(Action $action, string $reason): void
    {
        Notification::make()
            ->danger()
            ->title('Cannot delete user')
            ->body($reason)
            ->send();

        $action->halt();
    }
}
