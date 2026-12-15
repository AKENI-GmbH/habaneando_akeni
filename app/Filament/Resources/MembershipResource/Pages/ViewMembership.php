<?php

namespace App\Filament\Resources\MembershipResource\Pages;

use App\Filament\Resources\MembershipResource;
use App\Models\Course;
use App\Models\Membership;
use App\Services\Abo\AboFehler;
use App\Services\Abo\AboKurse;
use App\Services\Abo\Kurswahl;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewMembership extends ViewRecord
{
    protected static string $resource = MembershipResource::class;

    public function getTitle(): string
    {
        return 'Club-Mitgliedschaft ' . $this->getRecord()->nummer;
    }

    public function getBreadcrumb(): string
    {
        return $this->getRecord()->nummer;
    }

    /** Katy ordnet Kurse zu (R-27). Geprüft wird wie im Konto (Kurswahl). */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('kursZuordnen')
                ->label('Kurs zuordnen')
                ->visible(fn () => $this->getRecord()->istLaufend())
                ->modalDescription('Das Mitglied bekommt automatisch eine Bestätigungsmail.')
                ->form([
                    Select::make('kurs')
                        ->label('Neuer Kurs')
                        ->options(fn () => Kurswahl::waehlbareKurse()->mapWithKeys(fn (Course $k) => [$k->id => $this->kursText($k)]))
                        ->searchable()
                        ->required(),
                    Select::make('statt')
                        ->label('Ersetzt (optional)')
                        ->options(fn () => $this->aenderbareKurse())
                        ->helperText('Leer lassen, wenn der Kurs dazukommt oder erst nach dem jetzigen beginnt.'),
                    Radio::make('rolle')
                        ->label('Tanzt im Paarkurs als')
                        ->options(['frau' => 'Frau', 'mann' => 'Mann'])
                        ->helperText('Nur bei Paarkursen nötig.')
                        ->visible(fn () => !$this->getRecord()->tanzrolle),
                ])
                ->action(fn (array $data, Action $action) => $this->aendern($action, fn (Kurswahl $w, Membership $m) => $w->waehlen(
                    $m,
                    (int) $data['kurs'],
                    $data['rolle'] ?? null,
                    !empty($data['statt']) ? (int) $data['statt'] : null,
                    durchSchule: true,
                )->name . ' ist eingetragen.')),
            Action::make('kursEntfernen')
                ->label('Kurs entfernen')
                ->color('gray')
                ->visible(fn () => $this->getRecord()->istLaufend() && $this->aenderbareKurse() !== [])
                ->modalDescription('Die Mitgliedschaft und der Beitrag laufen weiter. Es geht keine Mail raus.')
                ->form([Select::make('kurs')->label('Kurs')->options(fn () => $this->aenderbareKurse())->required()])
                ->action(fn (array $data, Action $action) => $this->aendern($action, fn (Kurswahl $w, Membership $m) => $w->entfernen($m, (int) $data['kurs'])->name . ' ist entfernt.')),
        ];
    }

    /** @return array<int, string> */
    private function aenderbareKurse(): array
    {
        return $this->getRecord()->kurse
            ->reject(fn (Course $k) => Kurswahl::status($k) === 'beendet')
            ->mapWithKeys(fn (Course $k) => [$k->id => $this->kursText($k)])
            ->all();
    }

    private function kursText(Course $k): string
    {
        return $k->name . ', ' . AboKurse::terminText($k);
    }

    private function aendern(Action $action, callable $tun): void
    {
        try {
            $text = $tun(app(Kurswahl::class), $this->getRecord());
        } catch (AboFehler $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            $action->halt();
        }

        $this->getRecord()->refresh()->load('kurse');
        Notification::make()->success()->title($text)->send();
    }
}
