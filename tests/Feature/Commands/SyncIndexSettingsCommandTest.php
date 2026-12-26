<?php

namespace Laravel\Scout\Tests\Feature\Commands;

use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\MeilisearchEngine;
use Meilisearch\Client;
use Meilisearch\Endpoints\Indexes;
use Mockery as m;
use Orchestra\Testbench\Attributes\WithConfig;
use Orchestra\Testbench\Concerns\WithWorkbench;
use Orchestra\Testbench\TestCase;
use Workbench\App\Models\Chirp;

#[WithConfig('scout.driver', 'meilisearch')]
#[WithConfig('scout.soft_delete', true)]
class SyncIndexSettingsCommandTest extends TestCase
{
    use WithWorkbench;

    public function test_soft_delete_filter_is_only_added_to_soft_deleting_models()
    {
        config(['scout.meilisearch.index-settings' => [
            Chirp::class => ['filterableAttributes' => ['id']],
            'plain' => ['filterableAttributes' => ['id']],
        ]]);

        $client = m::mock(Client::class);
        $client->shouldReceive('index')->with('chirps')->andReturn($chirps = m::mock(Indexes::class));
        $client->shouldReceive('index')->with('plain')->andReturn($plain = m::mock(Indexes::class));

        $chirps->shouldReceive('updateSettings')->once()->with(['filterableAttributes' => ['id', '__soft_deleted']]);
        $plain->shouldReceive('updateSettings')->once()->with(['filterableAttributes' => ['id']]);

        $this->app->make(EngineManager::class)->extend('meilisearch', fn () => new MeilisearchEngine($client));

        $this->artisan('scout:sync-index-settings')
            ->expectsOutputToContain('Settings for the [plain] index synced successfully.')
            ->assertSuccessful();
    }
}
