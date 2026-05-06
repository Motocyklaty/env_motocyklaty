<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TreasuryExpenseResource\Pages;
use App\Models\Letter;
use App\Models\TreasuryExpense;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Forms\Components\Actions\Action;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class TreasuryExpenseResource extends Resource
{
    protected static ?string $model = TreasuryExpense::class;

    protected static ?string $navigationLabel = 'الخزنة';
    protected static ?string $modelLabel = 'صرف';
    protected static ?string $pluralModelLabel = 'مصروفات الخزنة';
    protected static ?string $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationGroup = 'إدارة المعرض';
    protected static ?int $navigationSort = 20;

    protected static function isSuperAdmin($user = null): bool
    {
        $user ??= Auth::user();

        return (bool) (
            $user?->is_super_admin ||
            $user?->role === 'super_admin'
        );
    }

protected static function isItemLockedForCurrentUser($itemRecord = null): bool
{
    $createdBy = is_array($itemRecord)
        ? ($itemRecord['created_by'] ?? null)
        : ($itemRecord?->created_by ?? null);

    if (! $createdBy) {
        return false;
    }

    if (static::isSuperAdmin()) {
        return false;
    }

    $creator = User::find($createdBy);

    return (bool) (
        $creator?->is_super_admin ||
        $creator?->role === 'super_admin'
    );
}

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return (bool) (
            $user?->is_super_admin ||
            $user?->role === 'super_admin' ||
            $user?->is_admin ||
            $user?->role === 'admin'
        );
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if ($user?->is_super_admin || $user?->role === 'super_admin') {
            return $query;
        }

        return $query->where('warehouse_id', $user?->warehouse_id);
    }

    protected static function getWarehouseIncome(int $warehouseId): float
    {
        return Letter::query()
            ->whereHas('inventory', fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->get()
            ->sum(function (Letter $letter) {
                $paid = (float) ($letter->paid ?? 0);
                $adminFees = (float) ($letter->admin_fees ?? 0);
                $cash = (float) ($letter->cash ?? 0);

                return $cash > 0 ? $paid + $adminFees : $paid;
            });
    }

    protected static function getWarehouseRemaining(int $warehouseId): float
    {
        return (float) Letter::query()
            ->whereHas('inventory', fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->sum('remaining');
    }

    protected static function getWarehouseExpenses(int $warehouseId): float
    {
        return (float) TreasuryExpense::query()
            ->where('warehouse_id', $warehouseId)
            ->sum('total_amount');
    }

    protected static function moneyFormat(float $amount): string
    {
        return number_format($amount, 2) . ' ج';
    }

    protected static function getBalanceDetailsHtml(int $warehouseId): HtmlString
    {
        $letters = Letter::query()
            ->whereHas('inventory', fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->with(['inventory.product'])
            ->latest()
            ->get();

        $incomeTotal = static::getWarehouseIncome($warehouseId);
        $remainingTotal = static::getWarehouseRemaining($warehouseId);
        $expensesTotal = static::getWarehouseExpenses($warehouseId);
        $balance = $incomeTotal - $expensesTotal;

        $rows = '';

        foreach ($letters as $letter) {
            $paid = (float) ($letter->paid ?? 0);
            $adminFees = (float) ($letter->admin_fees ?? 0);
            $cash = (float) ($letter->cash ?? 0);
            $remaining = (float) ($letter->remaining ?? 0);
            $income = $cash > 0 ? $paid + $adminFees : $paid;

            $type = $cash > 0 ? 'كاش' : 'قسط';
            $typeClass = $cash > 0
                ? 'background:#dcfce7;color:#166534;border:1px solid #bbf7d0;'
                : 'background:#fef3c7;color:#92400e;border:1px solid #fde68a;';

            $machine = e($letter->inventory?->product?->name ?? '-');
            $customer = e($letter->customer_name ?? '-');

            $calc = $cash > 0
                ? static::moneyFormat($paid) . ' + ' . static::moneyFormat($adminFees)
                : static::moneyFormat($paid);

            $rows .= '
                <tr>
                    <td style="padding:12px;border-bottom:1px solid #e5e7eb;font-weight:700;">' . $machine . '</td>
                    <td style="padding:12px;border-bottom:1px solid #e5e7eb;">' . $customer . '</td>
                    <td style="padding:12px;border-bottom:1px solid #e5e7eb;">
                        <span style="padding:4px 10px;border-radius:999px;font-size:13px;font-weight:700;' . $typeClass . '">' . $type . '</span>
                    </td>
                    <td style="padding:12px;border-bottom:1px solid #e5e7eb;">' . static::moneyFormat($paid) . '</td>
                    <td style="padding:12px;border-bottom:1px solid #e5e7eb;">' . static::moneyFormat($adminFees) . '</td>
                    <td style="padding:12px;border-bottom:1px solid #e5e7eb;">' . $calc . '</td>
                    <td style="padding:12px;border-bottom:1px solid #e5e7eb;font-weight:800;color:#16a34a;">' . static::moneyFormat($income) . '</td>
                    <td style="padding:12px;border-bottom:1px solid #e5e7eb;color:#dc2626;font-weight:700;">' . static::moneyFormat($remaining) . '</td>
                </tr>
            ';
        }

        if ($rows === '') {
            $rows = '
                <tr>
                    <td colspan="8" style="padding:18px;text-align:center;color:#6b7280;border-bottom:1px solid #e5e7eb;">
                        لا توجد مدخولات من الجوابات لهذا المخزن
                    </td>
                </tr>
            ';
        }

        $balanceColor = $balance < 0 ? '#dc2626' : '#16a34a';

        return new HtmlString('
            <div dir="rtl" style="display:flex;flex-direction:column;gap:18px;">

                <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;">
                    <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:16px;padding:16px;">
                        <div style="color:#166534;font-size:14px;font-weight:700;margin-bottom:8px;">إجمالي المدخولات</div>
                        <div style="font-size:24px;font-weight:900;color:#15803d;">' . static::moneyFormat($incomeTotal) . '</div>
                    </div>

                    <div style="background:#fff7ed;border:1px solid #fed7aa;border-radius:16px;padding:16px;">
                        <div style="color:#9a3412;font-size:14px;font-weight:700;margin-bottom:8px;">إجمالي المتبقي</div>
                        <div style="font-size:24px;font-weight:900;color:#c2410c;">' . static::moneyFormat($remainingTotal) . '</div>
                    </div>

                    <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:16px;padding:16px;">
                        <div style="color:#991b1b;font-size:14px;font-weight:700;margin-bottom:8px;">إجمالي الصرف</div>
                        <div style="font-size:24px;font-weight:900;color:#dc2626;">' . static::moneyFormat($expensesTotal) . '</div>
                    </div>

                    <div style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:16px;padding:16px;">
                        <div style="color:#334155;font-size:14px;font-weight:700;margin-bottom:8px;">الرصيد الحالي</div>
                        <div style="font-size:24px;font-weight:900;color:' . $balanceColor . ';">' . static::moneyFormat($balance) . '</div>
                    </div>
                </div>

                <div style="background:white;border:1px solid #e5e7eb;border-radius:16px;overflow:hidden;">
                    <div style="padding:14px 16px;background:#f9fafb;border-bottom:1px solid #e5e7eb;font-weight:900;font-size:17px;">
                        تفصيل المدخولات من الجوابات
                    </div>

                    <div style="overflow-x:auto;">
                        <table style="width:100%;border-collapse:collapse;min-width:950px;">
                            <thead>
                                <tr style="background:#f3f4f6;color:#374151;">
                                    <th style="padding:12px;text-align:right;">المكنة</th>
                                    <th style="padding:12px;text-align:right;">العميل</th>
                                    <th style="padding:12px;text-align:right;">النوع</th>
                                    <th style="padding:12px;text-align:right;">المدفوع</th>
                                    <th style="padding:12px;text-align:right;">مصاريف إدارية</th>
                                    <th style="padding:12px;text-align:right;">الحسبة</th>
                                    <th style="padding:12px;text-align:right;">داخل الخزنة</th>
                                    <th style="padding:12px;text-align:right;">المتبقي</th>
                                </tr>
                            </thead>
                            <tbody>
                                ' . $rows . '
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        ');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Hidden::make('user_id')
                ->default(fn () => Auth::id()),

            Forms\Components\Select::make('warehouse_id')
                ->label('المخزن')
                ->relationship('warehouse', 'name')
                ->searchable()
                ->preload()
                ->required()
                ->default(fn () => Auth::user()?->warehouse_id)
                ->disabled(fn () => !(Auth::user()?->is_super_admin || Auth::user()?->role === 'super_admin'))
                ->dehydrated(true),

            Forms\Components\DatePicker::make('expense_date')
                ->label('تاريخ الصرف')
                ->default(now())
                ->required(),

            Forms\Components\Section::make('تفاصيل الرصيد الحالي')
                ->schema([
                    Forms\Components\Placeholder::make('balance_details')
                        ->label('')
                        ->content(fn (?TreasuryExpense $record) => $record?->warehouse_id
                            ? static::getBalanceDetailsHtml((int) $record->warehouse_id)
                            : '-')
                        ->columnSpanFull(),
                ])
                ->visible(fn (?TreasuryExpense $record) => filled($record))
                ->columnSpanFull(),
Forms\Components\Repeater::make('items')
    ->relationship()
    ->label('بنود الصرف')
    ->schema([

        Forms\Components\Hidden::make('created_by')
            ->default(fn () => Auth::id())
            ->dehydrated(true),

        Forms\Components\Placeholder::make('created_at_display')
            ->label('وقت إضافة البند')
            ->content(fn ($record) => $record?->created_at
                ? $record->created_at->format('Y-m-d h:i A')
                : 'هيظهر بعد الحفظ')
            ->columnSpanFull(),

        Forms\Components\Placeholder::make('locked_notice')
            ->label('')
            ->content(new HtmlString('
                <div style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:10px 14px;border-radius:14px;font-weight:900;">
                    لا يمكن تعديله إلا بواسطة الحاوي
                </div>
            '))
            ->visible(fn ($record) => static::isItemLockedForCurrentUser($record))
            ->columnSpanFull(),

        Forms\Components\TextInput::make('expense_item')
            ->label('بند الصرف')
            ->required()
            ->disabled(fn ($record) => static::isItemLockedForCurrentUser($record))
            ->dehydrated(true),

        Forms\Components\TextInput::make('amount')
            ->label('المبلغ')
            ->numeric()
            ->prefix('ج')
            ->required()
            ->minValue(1)
            ->disabled(fn ($record) => static::isItemLockedForCurrentUser($record))
            ->dehydrated(true),
    ])
    ->columns(2)
    ->defaultItems(0)
    ->addActionLabel('إضافة بند')
    ->deletable(true)
    ->deleteAction(
        fn (Action $action) => $action
            ->hidden(function (array $arguments, Forms\Components\Repeater $component): bool {

                $itemKey = $arguments['item'] ?? null;

                if (! $itemKey) {
                    return false;
                }

                try {
                    $state = $component->getItemState($itemKey);
                } catch (\Throwable $e) {
                    return false;
                }

                return static::isItemLockedForCurrentUser($state);
            })
            ->disabled(function (array $arguments, Forms\Components\Repeater $component): bool {

                $itemKey = $arguments['item'] ?? null;

                if (! $itemKey) {
                    return false;
                }

                try {
                    $state = $component->getItemState($itemKey);
                } catch (\Throwable $e) {
                    return false;
                }

                return static::isItemLockedForCurrentUser($state);
            })
    )
    ->columnSpanFull()
    ->minItems(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('expense_date')
                    ->label('التاريخ')
                    ->date('Y-m-d')
                    ->sortable(),

                Tables\Columns\TextColumn::make('total_amount')
                    ->label('إجمالي الصرف')
                    ->suffix(' ج')
                    ->sortable(),

                Tables\Columns\TextColumn::make('income_total')
                    ->label('المدخولات')
                    ->state(fn (TreasuryExpense $record) => static::moneyFormat(
                        static::getWarehouseIncome((int) $record->warehouse_id)
                    )),

                Tables\Columns\TextColumn::make('remaining_total')
                    ->label('المتبقي')
                    ->state(fn (TreasuryExpense $record) => static::moneyFormat(
                        static::getWarehouseRemaining((int) $record->warehouse_id)
                    )),

                Tables\Columns\TextColumn::make('current_balance')
                    ->label('الرصيد الحالي')
                    ->state(function (TreasuryExpense $record) {
                        $income = static::getWarehouseIncome((int) $record->warehouse_id);
                        $expenses = static::getWarehouseExpenses((int) $record->warehouse_id);

                        return static::moneyFormat($income - $expenses);
                    })
                    ->color(function (TreasuryExpense $record) {
                        $income = static::getWarehouseIncome((int) $record->warehouse_id);
                        $expenses = static::getWarehouseExpenses((int) $record->warehouse_id);

                        return ($income - $expenses) < 0 ? 'danger' : 'success';
                    }),

                Tables\Columns\TextColumn::make('warehouse.name')
                    ->label('المخزن')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('المستخدم')
                    ->searchable(),
            ])
            ->defaultSort('expense_date', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make()->label('عرض'),
                Tables\Actions\EditAction::make()->label('تعديل'),
                Tables\Actions\DeleteAction::make()->label('حذف'),
            ]);
    }

    public static function mutateFormDataBeforeCreate(array $data): array
    {
        $user = Auth::user();

        $data['user_id'] = Auth::id();

        if (!($user?->is_super_admin || $user?->role === 'super_admin')) {
            $data['warehouse_id'] = $user?->warehouse_id;
        }

        $data['items'] = collect($data['items'] ?? [])
            ->map(function ($item) {
                $item['created_by'] = $item['created_by'] ?? Auth::id();

                return $item;
            })
            ->toArray();

        $data['total_amount'] = collect($data['items'] ?? [])
            ->sum(fn ($item) => (float) ($item['amount'] ?? 0));

        return $data;
    }

public static function mutateFormDataBeforeSave(array $data): array
{
    $user = Auth::user();

    if (!($user?->is_super_admin || $user?->role === 'super_admin')) {
        $data['warehouse_id'] = $user?->warehouse_id;
    }

    $recordId = request()->route('record');
    $record = $recordId ? TreasuryExpense::with('items')->find($recordId) : null;

    $incomingItems = collect($data['items'] ?? [])
        ->filter(fn ($item) =>
            !empty($item['expense_item']) &&
            !empty($item['amount'])
        )
        ->values();

    if ($record) {
        $oldItems = $record->items->keyBy('id');

        $safeItems = $incomingItems
            ->map(function ($item) use ($oldItems) {
                $id = $item['id'] ?? null;

                if ($id && $oldItems->has($id)) {
                    $oldItem = $oldItems->get($id);

                    if (static::isItemLockedForCurrentUser($oldItem)) {
                        return [
                            'id' => $oldItem->id,
                            'created_by' => $oldItem->created_by,
                            'expense_item' => $oldItem->expense_item,
                            'amount' => $oldItem->amount,
                        ];
                    }
                }

                $item['created_by'] = $item['created_by'] ?? Auth::id();

                return $item;
            })
            ->values()
            ->toArray();

        $incomingIds = $incomingItems
            ->pluck('id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        foreach ($oldItems as $oldItem) {
            if (
                static::isItemLockedForCurrentUser($oldItem) &&
                ! in_array((int) $oldItem->id, $incomingIds, true)
            ) {
                $safeItems[] = [
                    'id' => $oldItem->id,
                    'created_by' => $oldItem->created_by,
                    'expense_item' => $oldItem->expense_item,
                    'amount' => $oldItem->amount,
                ];
            }
        }

        $data['items'] = $safeItems;
    } else {
        $data['items'] = $incomingItems
            ->map(function ($item) {
                $item['created_by'] = $item['created_by'] ?? Auth::id();

                return $item;
            })
            ->values()
            ->toArray();
    }

    $data['total_amount'] = collect($data['items'] ?? [])
        ->sum(fn ($item) => (float) ($item['amount'] ?? 0));

    return $data;
}
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTreasuryExpenses::route('/'),
            'create' => Pages\CreateTreasuryExpense::route('/create'),
            'view' => Pages\ViewTreasuryExpense::route('/{record}'),
            'edit' => Pages\EditTreasuryExpense::route('/{record}/edit'),
        ];
    }
}
