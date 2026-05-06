<?php

namespace App\Filament\Resources;

use App\Models\User;
use App\Models\Warehouse;
use App\Filament\Resources\UserResource\Pages;
use Filament\Forms\Form;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationLabel = 'المستخدمين';
    protected static ?string $navigationIcon = 'heroicon-o-user';

    public static function canViewAny(): bool
    {
    $user = auth()->user();

            return $user && !in_array($user->role, ['employee', 'admin']);


    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')
                    ->label('الاسم')
                    ->required()
                    ->maxLength(255),

                TextInput::make('email')
                    ->label('الايميل')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true),

                TextInput::make('password')
                    ->label('الباسورد')
                    ->password()
                    ->required(fn ($record) => $record === null)
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? bcrypt($state) : null)
                    ->dehydrated(fn ($state) => filled($state)),

                ToggleButtons::make('role')
                    ->label('الصلاحية')
                    ->options([
                        'employee' => 'موظف',
                        'admin' => 'أدمن',
                        'super_admin' => 'سوبر أدمن',
                    ])
                    ->default('employee')
                    ->inline()
                    ->required(),

                Select::make('warehouse_id')
                    ->label('مدير مخزن')
                    ->options(function () {
                        $user = auth()->user();

                        if ($user?->role === 'super_admin' || $user?->is_super_admin) {
                            return Warehouse::query()
                                ->orderBy('name')
                                ->pluck('name', 'id');
                        }

                        return Warehouse::query()
                            ->where('id', $user?->warehouse_id)
                            ->pluck('name', 'id');
                    })
                    ->searchable()
                    ->preload()
                    ->nullable(),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('الاسم')->searchable(),
                TextColumn::make('email')->label('الايميل')->searchable(),

                TextColumn::make('role')
                    ->label('الصلاحية')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'super_admin' => 'سوبر أدمن',
                        'admin' => 'أدمن',
                        'employee' => 'موظف',
                        default => $state,
                    })
                    ->color(fn ($state) => match ($state) {
                        'super_admin' => 'success',
                        'admin' => 'warning',
                        'employee' => 'gray',
                        default => 'gray',
                    }),

                TextColumn::make('warehouse.name')
                    ->label('المخزن')
                    ->placeholder('—'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
