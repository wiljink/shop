<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /**
     * Users created from the admin panel are employees and never hold orders.
     */
    protected function afterCreate(): void
    {
        $this->record->forceFill(['is_employee' => true])->save();
    }
}
