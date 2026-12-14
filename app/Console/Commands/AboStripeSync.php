<?php

namespace App\Console\Commands;

use App\Services\Abo\StripeAbo;
use Illuminate\Console\Command;

/**
 * Legt in Stripe das Produkt „Habaneando Club-Mitgliedschaft“ und die 9 Monatspreise aus
 * config/abo.php an. Idempotent: mehrfach ausführen ist unschädlich. Funktioniert in Sandbox und Live gleich.
 */
class AboStripeSync extends Command
{
    protected $signature = 'abo:stripe-sync {--pruefen : Nur anzeigen, nichts in Stripe ändern}';

    protected $description = 'Abomodell: Stripe-Produkt und Monatspreise aus config/abo.php anlegen bzw. abgleichen';

    public function handle(StripeAbo $stripe): int
    {
        $modus = $stripe->istTestmodus() ? 'Sandbox/Testmodus' : 'LIVE';
        $this->info("Stripe-Modus: {$modus}");

        if (!$stripe->istTestmodus() && !$this->option('pruefen') && !$this->confirm('Wirklich im LIVE-Modus Preise anlegen?')) {
            return self::FAILURE;
        }

        $zeilen = $stripe->synchronisierePreise((bool) $this->option('pruefen'));

        $this->table(['lookup_key', 'Preis/Monat', 'Aktion'], array_map(fn ($z) => [$z['lookup_key'], $z['betrag'], $z['aktion']], $zeilen));

        return self::SUCCESS;
    }
}
