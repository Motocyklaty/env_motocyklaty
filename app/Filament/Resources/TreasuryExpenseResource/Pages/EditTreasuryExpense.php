<?php

namespace App\Filament\Resources\TreasuryExpenseResource\Pages;

use App\Filament\Resources\TreasuryExpenseResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTreasuryExpense extends EditRecord
{
    protected static string $resource = TreasuryExpenseResource::class;

    protected function afterSave(): void
    {
        $this->record->update([
            'total_amount' => $this->record->items()->sum('amount'),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
