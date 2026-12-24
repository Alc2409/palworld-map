<?php

namespace Alcimar\PalworldLiveMap\Filament\Server\Pages;

use App\Models\Server;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PalworldMapPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'tabler-map-2';
    protected static ?string $navigationLabel = 'Palworld Map';
    protected static ?string $slug = 'palworld-map';
    protected string $view = 'palworld-live-map::filament.server.pages.palworld-map-page';
    protected static ?int $navigationSort = 31;

    public array $players = [];
    public ?string $error = null;
    public string $updatedAt = '';

    public static function canAccess(): bool
    {
        $server = Filament::getTenant();
        return (bool) $server?->egg && Str::contains($server->egg->name, 'Palworld', true);
    }

    public static function getNavigationIcon(): string|\BackedEnum|null
    {
        return 'tabler-map-2';
    }

    public function mount(): void
    {
        $this->refreshMap();
    }

    public function refreshMap(): void
    {
        /** @var Server $server */
        $server = Filament::getTenant();
        $this->players = [];
        $this->error = null;

        try {
            $allocation = $server->allocation;
            if (!$allocation) {
                throw new \RuntimeException('Server has no allocation.');
            }

            $ip = config('player-counter.use_alias') && is_ip($allocation->alias)
                ? $allocation->alias
                : $allocation->ip;
            $ip = is_ipv6($ip) ? "[{$ip}]" : $ip;
            if (in_array($ip, ['0.0.0.0', '::', '[::]'], true)) {
                throw new \RuntimeException('Allocation has no valid IP or alias.');
            }

            $port = (int) $allocation->port;
            $portVariable = $server->variables()->where('env_variable', 'REST_API_PORT')->first();
            $portValue = $portVariable?->server_value ?: $portVariable?->default_value;
            if ($portValue !== null && is_numeric($portValue)) {
                $port = (int) $portValue;
            }
            $passwordVariable = $server->variables()->where('env_variable', 'ADMIN_PASSWORD')->first();
            $password = $passwordVariable?->server_value ?: $passwordVariable?->default_value;
            if (!$port || !$password) {
                throw new \RuntimeException('REST_API_PORT or ADMIN_PASSWORD is missing.');
            }

            $data = Http::acceptJson()->timeout(8)->withBasicAuth('admin', $password)
                ->get("http://{$ip}:{$port}/v1/api/players")->throw()->json();
            $data = is_array($data) && isset($data['players']) ? $data['players'] : $data;

            $this->players = is_array($data) ? array_values(array_map(static fn ($player) => [
                'name' => (string) ($player['name'] ?? 'Player'),
                'accountName' => (string) ($player['accountName'] ?? ''),
                'playerId' => (string) ($player['playerId'] ?? ''),
                'userId' => (string) ($player['userId'] ?? ''),
                'x' => (float) ($player['location_x'] ?? 0),
                'y' => (float) ($player['location_y'] ?? 0),
                'level' => (int) ($player['level'] ?? 0),
                'ping' => (float) ($player['ping'] ?? 0),
                'pingDisplay' => number_format(min(999.9, max(0, (float) ($player['ping'] ?? 0))), 1, '.', ''),
                'buildingCount' => array_key_exists('building_count', $player) ? (int) $player['building_count'] : null,
            ], $data)) : [];
            $this->updatedAt = now()->format('H:i:s');
        } catch (\Throwable $exception) {
            report($exception);
            $this->error = 'REST API error: ' . Str::limit($exception->getMessage(), 180);
        }
    }
}
