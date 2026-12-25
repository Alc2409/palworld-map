<?php

namespace Alcimar\PalworldLiveMap\Filament\Server\Pages;

use App\Models\Server;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Attributes\On;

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
    public ?int $serverFps = null;

    #[On('palworld-load-paldefender')]
    public function loadPalDefender(string $identifier, string $playerName = '', string $accountName = ''): void
    {
        $server = Filament::getTenant();
        $settings = $server ? DB::table('server_variables')
            ->join('egg_variables', 'egg_variables.id', '=', 'server_variables.variable_id')
            ->where('server_variables.server_id', $server->id)
            ->whereIn('egg_variables.env_variable', ['PALDEFENDER_REST_URL', 'PALDEFENDER_REST_TOKEN'])
            ->pluck('server_variables.variable_value', 'egg_variables.env_variable') : collect();
        $url = $settings['PALDEFENDER_REST_URL'] ?? null;
        $token = $settings['PALDEFENDER_REST_TOKEN'] ?? null;
        $result = ['available' => false, 'message' => 'Not available from PalDefender'];

        if ($url && $token && $identifier !== '') {
            try {
                $cacheKey = 'paldefender:' . $server->uuid . ':' . $identifier;
                $result = Cache::remember($cacheKey, now()->addSeconds(10), function () use ($url, $token, $identifier, $playerName, $accountName) {
                    $base = rtrim($url, '/') . '/v1/pdapi/';
                    $playersResponse = Http::acceptJson()->withToken($token)->timeout(2)->get($base . 'players');
                    foreach ($playersResponse->json('Players', []) as $palDefenderPlayer) {
                        $knownIds = array_filter([(string) ($palDefenderPlayer['UserId'] ?? ''), (string) ($palDefenderPlayer['PlayerUID'] ?? '')]);
                        $palName = trim((string) ($palDefenderPlayer['Name'] ?? ''));
                        $sameName = ($playerName !== '' && strcasecmp($palName, trim($playerName)) === 0)
                            || ($accountName !== '' && strcasecmp($palName, trim($accountName)) === 0);
                        if ((in_array($identifier, $knownIds, true) || $sameName) && !empty($palDefenderPlayer['PlayerUID'])) {
                            $identifier = (string) $palDefenderPlayer['PlayerUID'];
                            break;
                        }
                    }
                    $responses = Http::pool(function (Pool $pool) use ($base, $token, $identifier) {
                        return array_map(
                            static fn (string $endpoint) => $pool->as($endpoint)->acceptJson()->withToken($token)->timeout(3)
                                ->get($base . $endpoint . '/' . rawurlencode($identifier)),
                            ['player', 'items', 'pals'],
                        );
                    });
                    $data = ['available' => true, 'player' => null, 'items' => null, 'pals' => null];
                    foreach (['player', 'items', 'pals'] as $endpoint) {
                        $response = $responses[$endpoint] ?? null;
                        $data[$endpoint] = $response?->successful() ? $response->json() : null;
                    }
                    return $data['player'] || $data['items'] || $data['pals']
                        ? $data
                        : ['available' => false, 'message' => 'Not available from PalDefender'];
                });
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        $sanitize = static function ($value) use (&$sanitize) {
            if (!is_array($value)) {
                return $value;
            }
            $clean = [];
            foreach ($value as $key => $item) {
                if (in_array(strtolower((string) $key), ['ip', 'ips', 'token'], true)) {
                    continue;
                }
                $clean[$key] = $sanitize($item);
            }
            return $clean;
        };

        $this->dispatch('paldefender-details-loaded', payload: $sanitize($result));
    }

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
        $this->serverFps = null;

        try {
            $allocation = $server->allocation;
            if (!$allocation) {
                throw new \RuntimeException('Server has no allocation.');
            }

            $hostVariable = $server->variables()->where('env_variable', 'REST_API_HOST')->first();
            $host = trim((string) ($hostVariable?->server_value ?: $hostVariable?->default_value));
            $host = $host !== '' ? $host : trim((string) ($allocation->alias ?: $allocation->ip));
            $host = is_ipv6($host) ? "[{$host}]" : $host;
            if (in_array($host, ['0.0.0.0', '::', '[::]'], true)) {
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
                ->get("http://{$host}:{$port}/v1/api/players")->throw()->json();
            $data = is_array($data) && isset($data['players']) ? $data['players'] : $data;

            try {
                $metrics = Http::acceptJson()->timeout(3)->withBasicAuth('admin', $password)
                    ->get("http://{$host}:{$port}/v1/api/metrics")->json();
                $this->serverFps = isset($metrics['serverfps']) && is_numeric($metrics['serverfps'])
                    ? max(0, (int) $metrics['serverfps'])
                    : null;
            } catch (\Throwable) {
                $this->serverFps = null;
            }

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
