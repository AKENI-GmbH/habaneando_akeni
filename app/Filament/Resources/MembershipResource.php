<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MembershipResource\Pages;
use App\Models\Course;
use App\Models\Membership;
use App\Services\Abo\AboKurse;
use App\Services\Abo\Kurswahl;
use Carbon\Carbon;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

/**
 * Admin: „Club-Mitgliedschaften“ – Abomodell über Stripe (docs/01-abo.md 1.6). Nur lesen.
 * Die alten Club-Mitgliedschaften (club_members) bleiben unverändert beim Kunden.
 */
class MembershipResource extends Resource
{
    protected static ?string $model = Membership::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationGroup = 'Habaneando';

    protected static ?string $navigationLabel = 'Club-Mitgliedschaften';

    protected static ?string $modelLabel = 'Club-Mitgliedschaft';

    protected static ?string $pluralModelLabel = 'Club-Mitgliedschaften';

    protected static ?int $navigationSort = 4;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['customer', 'kurse']);
    }

    private static function statusFarbe(string $status): string
    {
        return match ($status) {
            Membership::ACTIVE, Membership::ROLLING => 'success',
            Membership::SCHEDULED => 'info',
            Membership::PENDING => 'gray',
            Membership::CANCELLED => 'warning',
            Membership::PAST_DUE => 'danger',
            default => 'gray',
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('Nr.')
                    ->formatStateUsing(fn (Membership $record) => $record->nummer)
                    ->sortable(),
                Tables\Columns\TextColumn::make('kontakt_name')
                    ->label('Kunde')
                    ->formatStateUsing(fn (Membership $record) => $record->customer?->full_name ?? $record->kontakt_name)
                    ->description(fn (Membership $record) => $record->customer?->email ?? $record->kontakt_email)
                    ->searchable(['kontakt_name', 'kontakt_email']),
                Tables\Columns\TextColumn::make('tarif')
                    ->label('Tarif')
                    ->state(fn (Membership $record) => $record->tarif_text)
                    ->description(fn (Membership $record) => $record->preis_euro . ' / Monat'),
                Tables\Columns\TextColumn::make('kurse')
                    ->label('Aktuelle Kurse / endet am')
                    ->state(fn (Membership $record) => $record->kurse
                        ->reject(fn (Course $k) => Kurswahl::status($k) === 'beendet')
                        ->map(fn (Course $k) => $k->name . ($k->end_date ? ' · ' . Carbon::parse($k->end_date)->format('d.m.Y') : ''))
                        ->values()->all())
                    ->placeholder('kein aktiver Kurs')
                    ->listWithLineBreaks(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Membership::STATUS_TEXTE[$state] ?? $state)
                    ->color(fn (string $state) => self::statusFarbe($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('start_date')
                    ->label('Start')
                    ->date('d.m.Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('next_billing_at')
                    ->label('Nächste Abbuchung')
                    ->date('d.m.Y')
                    ->placeholder('–')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(Membership::STATUS_TEXTE),
                Tables\Filters\Filter::make('ohne_aktiven_kurs')
                    ->label('Club-Mitglieder ohne aktiven Kurs')
                    ->toggle()
                    ->query(fn (Builder $query) => $query->ohneAktivenKurs()),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Ansehen'),
            ])
            ->bulkActions([]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Club-Mitgliedschaft')
                ->columns(3)
                ->schema([
                    Infolists\Components\TextEntry::make('nummer')->label('Mitgliedsnummer'),
                    Infolists\Components\TextEntry::make('status')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn (string $state) => Membership::STATUS_TEXTE[$state] ?? $state)
                        ->color(fn (string $state) => self::statusFarbe($state)),
                    Infolists\Components\TextEntry::make('tarif_text')->label('Tarif'),
                    Infolists\Components\TextEntry::make('preis_euro')->label('Beitrag / Monat'),
                    Infolists\Components\TextEntry::make('start_date')->label('Start')->date('d.m.Y'),
                    Infolists\Components\TextEntry::make('min_term_end')->label('Mindestlaufzeit bis')->date('d.m.Y'),
                    Infolists\Components\TextEntry::make('next_billing_at')->label('Nächste Abbuchung')->date('d.m.Y')->placeholder('–'),
                    Infolists\Components\TextEntry::make('ends_at')->label('Endet am')->date('d.m.Y')->placeholder('–'),
                    Infolists\Components\TextEntry::make('cancel_requested_at')->label('Gekündigt am')->dateTime('d.m.Y H:i')->placeholder('–'),
                    Infolists\Components\TextEntry::make('zahlungsart_text')->label('Zahlungsart')->placeholder('–'),
                    Infolists\Components\TextEntry::make('tanzrolle')->label('Tanzt im Paarkurs als')->formatStateUsing(fn (string $state) => ucfirst($state))->placeholder('–'),
                    Infolists\Components\TextEntry::make('confirmed_at')->label('Bestätigt (Stripe)')->dateTime('d.m.Y H:i')->placeholder('noch nicht'),
                    Infolists\Components\TextEntry::make('created_at')->label('Angemeldet am')->dateTime('d.m.Y H:i'),
                ]),
            Infolists\Components\Section::make('Kunde')
                ->columns(3)
                ->schema([
                    Infolists\Components\TextEntry::make('kunde_name')->label('Name')
                        ->state(fn (Membership $record) => $record->customer?->full_name ?? $record->kontakt_name),
                    Infolists\Components\TextEntry::make('kunde_email')->label('E-Mail')
                        ->state(fn (Membership $record) => $record->customer?->email ?? $record->kontakt_email),
                    Infolists\Components\TextEntry::make('kontakt_telefon')->label('Telefon')->placeholder('–'),
                    Infolists\Components\TextEntry::make('customer_id')->label('Kundenkonto')
                        ->formatStateUsing(fn ($state, Membership $record) => trim((string) $record->customer?->full_name) ?: "Kunde #{$state}")
                        ->color('primary')
                        ->extraAttributes(['class' => 'underline'])
                        ->url(fn (Membership $record) => $record->customer_id ? CustomerResource::getUrl('edit', ['record' => $record->customer_id]) : null)
                        ->placeholder('wird nach der Bestätigung angelegt'),
                ]),
            Infolists\Components\Section::make('Gewählte Kurse')
                ->schema([
                    Infolists\Components\TextEntry::make('kurse_liste')
                        ->hiddenLabel()
                        // Jeder Kurs verlinkt auf seine Kursansicht mit Teilnehmerliste
                        ->state(fn (Membership $record) => $record->kurse->map(fn (Course $k) => new HtmlString(sprintf(
                            '<a href="%s" class="text-primary-600 underline dark:text-primary-400">%s</a> – %s · %s',
                            e(CourseResource::getUrl('show', ['record' => $k])),
                            e($k->name),
                            e(AboKurse::terminLang($k)),
                            e(AboKurse::zeitraum($k)),
                        )))->all())
                        ->listWithLineBreaks()
                        ->bulleted(),
                ]),
            Infolists\Components\Section::make('Stripe')
                ->columns(2)
                ->schema([
                    Infolists\Components\TextEntry::make('stripe_subscription_id')
                        ->label('Subscription')
                        ->placeholder('–')
                        ->url(fn (Membership $record) => $record->stripeDashboardUrl(), shouldOpenInNewTab: true)
                        ->color('primary'),
                    Infolists\Components\TextEntry::make('stripe_customer_id')->label('Stripe-Kunde')->placeholder('–'),
                ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMemberships::route('/'),
            'view' => Pages\ViewMembership::route('/{record}'),
        ];
    }
}
