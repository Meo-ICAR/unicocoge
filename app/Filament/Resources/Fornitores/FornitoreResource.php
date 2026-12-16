<?php

namespace App\Filament\Resources\Fornitores;

use App\Filament\Resources\Fornitores\Pages\CreateFornitore;
use App\Filament\Resources\Fornitores\Pages\EditFornitore;
use App\Filament\Resources\Fornitores\Pages\ListFornitores;
use App\Filament\Resources\Fornitores\Pages\ViewFornitore;
use App\Filament\Resources\Fornitores\Schemas\FornitoreForm;
use App\Filament\Resources\Fornitores\Schemas\FornitoreInfoList;
use App\Filament\Resources\Fornitores\Tables\FornitoresTable;
use App\Filament\Traits\HasPlanAccess;
use App\Models\Fornitore;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class FornitoreResource extends Resource
{
    use HasPlanAccess;

    protected static ?string $model = Fornitore::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Produttori';

    public static function getNavigationBadge(): ?string
    {
        $n = Fornitore::where('isdipendente', false)
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('email')->orWhere('email', ''))
            ->where(fn ($query) => $query->whereNull('enasarco')->orWhere('enasarco', '!=', 'no'))
            ->count();

        if ($n > 0) {
            return $n;
        }

        return null;
    }

    public static function getNavigationBadgeTooltip(): Htmlable|string|null
    {
        return 'Produttori attivi senza email e con Enasarco diverso da no';
    }

    public static function getNavigationBadgeAction(): ?Action
    {
        return Action::make('filter_no_email')
            ->label('Filtra senza email')
            ->icon('heroicon-o-funnel')
            ->url('/admin/fornitori?filters[email][value]=0');
    }

    protected static ?string $modelLabel = 'Produttori';

    protected static ?string $pluralModelLabel = 'Produttori';

    // protected static UnitEnum|string|null $navigationGroup = 'Archivi';
    protected static UnitEnum|string|null $navigationGroup = 'Anagrafiche';

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return FornitoreForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return FornitoreInfoList::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FornitoresTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFornitores::route('/'),
            'create' => CreateFornitore::route('/create'),
            'view' => ViewFornitore::route('/{record}'),
            'edit' => EditFornitore::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
