<?php

namespace App\Filament\Resources;

use App\Models\Warehouse;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use App\Filament\Resources\WarehouseResource\Pages;
class WarehouseResource extends Resource
{
    protected static ?string $model = Warehouse::class;

    protected static ?string $navigationLabel = 'المخازن';

	protected static ?string $navigationIcon = 'heroicon-o-building-storefront';
   public static function canViewAny(): bool
    {
    $user = auth()->user();

            return $user && !in_array($user->role, ['employee', 'admin']);


    }
    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('name')
                ->label('اسم المخزن')
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('اسم المخزن'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
		Tables\Actions\DeleteAction::make(),
           
 ]);
    }

		public static function getPages(): array
{
    return [
        'index' => Pages\ListWarehouses::route('/'),
        'create' => Pages\CreateWarehouse::route('/create'),
        'edit' => Pages\EditWarehouse::route('/{record}/edit'),
    ];
}

}
