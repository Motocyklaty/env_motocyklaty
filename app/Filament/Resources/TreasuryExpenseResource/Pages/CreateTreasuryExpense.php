<?php

namespace App\Filament\Resources\TreasuryExpenseResource\Pages;

use App\Filament\Resources\TreasuryExpenseResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateTreasuryExpense extends CreateRecord
{
    protected static string $resource = TreasuryExpenseResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = Auth::id();
        $data['warehouse_id'] = Auth::user()?->warehouse_id;
        $data['total_amount'] = 0;

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->update([
            'total_amount' => $this->record->items()->sum('amount'),
        ]);
    }
}
