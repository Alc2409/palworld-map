<?php

namespace Alcimar\PalworldLiveMap;

use Filament\Contracts\Plugin;
use Filament\Panel;

class PalworldLiveMapPlugin implements Plugin
{
    public function getId(): string
    {
        return 'palworld-live-map';
    }

    public function register(Panel $panel): void
    {
        if ($panel->getId() === 'server') {
            $panel->discoverPages(plugin_path($this->getId(), 'src/Filament/Server/Pages'), 'Alcimar\\PalworldLiveMap\\Filament\\Server\\Pages');
        }
    }

    public function boot(Panel $panel): void {}
}
