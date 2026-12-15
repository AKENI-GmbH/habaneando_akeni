<?php

namespace App\Filament\Resources\MembershipResource\Pages;

use App\Filament\Resources\MembershipResource;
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

    protected function getHeaderActions(): array
    {
        return [];
    }
}
