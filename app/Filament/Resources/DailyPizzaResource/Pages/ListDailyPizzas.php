<?php

namespace App\Filament\Resources\DailyPizzaResource\Pages;

use App\Filament\Resources\DailyPizzaResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListDailyPizzas extends ListRecords
{
    protected static string $resource = DailyPizzaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
