<?php

namespace JeffersonGoncalves\Filament\CcpaAuditLog\Resources\AuditLogs;

use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Panel;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use JeffersonGoncalves\CcpaAuditLog\Models\AuditLog;
use JeffersonGoncalves\Filament\CcpaAuditLog\CcpaAuditLogPlugin;
use JeffersonGoncalves\Filament\CcpaAuditLog\Resources\AuditLogs\Pages\ListAuditLogs;
use JeffersonGoncalves\Filament\CcpaAuditLog\Resources\AuditLogs\Pages\ViewAuditLog;

/**
 * Read-only: the audit log is append-only and hash-chained.
 */
class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextEntry::make('created_at')
                            ->label(static::label('fields.created_at'))
                            ->dateTime(),
                        TextEntry::make('action')
                            ->label(static::label('fields.action'))
                            ->formatStateUsing(fn (string $state): string => static::action($state))
                            ->badge()
                            ->color(fn (string $state): string => static::actionColor($state)),
                        TextEntry::make('actor')
                            ->label(static::label('fields.actor'))
                            ->state(fn (AuditLog $record): ?string => static::morph($record, 'actor'))
                            ->placeholder(static::label('system')),
                        TextEntry::make('subject')
                            ->label(static::label('fields.subject'))
                            ->state(fn (AuditLog $record): ?string => static::morph($record, 'subject'))
                            ->placeholder('-'),
                        TextEntry::make('columns')
                            ->label(static::label('fields.columns'))
                            ->badge()
                            ->color('gray')
                            ->placeholder('-'),
                        TextEntry::make('purpose')
                            ->label(static::label('fields.purpose'))
                            ->placeholder('-'),
                        TextEntry::make('ip_address')
                            ->label(static::label('fields.ip_address'))
                            ->placeholder('-'),
                        TextEntry::make('user_agent')
                            ->label(static::label('fields.user_agent'))
                            ->placeholder('-'),
                        KeyValueEntry::make('metadata')
                            ->label(static::label('fields.metadata'))
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('hash')
                            ->label(static::label('fields.hash'))
                            ->fontFamily('mono')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label(static::label('fields.created_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('actor')
                    ->label(static::label('fields.actor'))
                    ->state(fn (AuditLog $record): ?string => static::morph($record, 'actor'))
                    ->placeholder(static::label('system')),
                TextColumn::make('action')
                    ->label(static::label('fields.action'))
                    ->formatStateUsing(fn (string $state): string => static::action($state))
                    ->badge()
                    ->color(fn (string $state): string => static::actionColor($state)),
                TextColumn::make('subject')
                    ->label(static::label('fields.subject'))
                    ->state(fn (AuditLog $record): ?string => static::morph($record, 'subject'))
                    ->placeholder('-'),
                TextColumn::make('columns')
                    ->label(static::label('fields.columns'))
                    ->badge()
                    ->color('gray')
                    ->placeholder('-'),
                TextColumn::make('purpose')
                    ->label(static::label('fields.purpose'))
                    ->limit(40)
                    ->placeholder('-')
                    ->toggleable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('action')
                    ->label(static::label('fields.action'))
                    ->options(fn (): array => AuditLog::query()->distinct()->orderBy('action')->pluck('action')
                        ->mapWithKeys(fn (string $action): array => [$action => static::action($action)])->all()),
                SelectFilter::make('subject_type')
                    ->label(static::label('fields.subject_type'))
                    ->options(fn (): array => AuditLog::query()->whereNotNull('subject_type')->distinct()->orderBy('subject_type')->pluck('subject_type')
                        ->mapWithKeys(fn (string $type): array => [$type => class_basename(Model::getActualClassNameForMorph($type))])->all()),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogs::route('/'),
            'view' => ViewAuditLog::route('/{record}'),
        ];
    }

    public static function getCreateAuthorizationResponse(): Response
    {
        return Response::deny();
    }

    public static function label(string $key): string
    {
        return __("filament-ccpa-audit-log::filament-ccpa-audit-log.{$key}");
    }

    /**
     * Known actions are translated; custom ones (CcpaAuditLog::record('exported')...) are shown as they are.
     */
    public static function action(string $action): string
    {
        $key = "filament-ccpa-audit-log::filament-ccpa-audit-log.actions.{$action}";
        $label = __($key);

        return $label === $key ? $action : $label;
    }

    public static function actionColor(string $action): string
    {
        return match ($action) {
            'anonymized', 'deleted' => 'danger',
            'updated', 'exported' => 'warning',
            default => 'gray',
        };
    }

    public static function morph(AuditLog $record, string $relation): ?string
    {
        $type = $record->getAttribute("{$relation}_type");

        return is_string($type)
            ? class_basename(Model::getActualClassNameForMorph($type)).' #'.$record->getAttribute("{$relation}_id")
            : null;
    }

    public static function getModelLabel(): string
    {
        return static::label('resource.label');
    }

    public static function getPluralModelLabel(): string
    {
        return static::label('resource.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return CcpaAuditLogPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return CcpaAuditLogPlugin::get()->getNavigationSort();
    }

    public static function getNavigationIcon(): string|BackedEnum|null
    {
        return CcpaAuditLogPlugin::get()->getNavigationIcon();
    }

    public static function getSlug(?Panel $panel = null): string
    {
        return CcpaAuditLogPlugin::get()->getSlug();
    }
}
