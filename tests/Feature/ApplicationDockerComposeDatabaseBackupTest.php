<?php

use App\Jobs\DatabaseBackupJob;
use App\Models\Application;
use App\Models\Environment;
use App\Models\Project;
use App\Models\ScheduledDatabaseBackup;
use App\Models\Server;
use App\Models\ServiceDatabase;
use App\Models\StandaloneDocker;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->team = Team::factory()->create();
    $this->user = User::factory()->create();
    $this->team->members()->attach($this->user->id, ['role' => 'owner']);
    session(['currentTeam' => $this->team]);

    $this->server = Server::factory()->create(['team_id' => $this->team->id]);
    $this->destination = StandaloneDocker::factory()->create(['server_id' => $this->server->id]);
    $this->project = Project::factory()->create(['team_id' => $this->team->id]);
    $this->environment = Environment::factory()->create(['project_id' => $this->project->id]);
});

test('git-based docker compose application creates ServiceDatabase records with backup support', function () {
    $compose = <<<'YAML'
services:
  web:
    image: node:20-alpine
    ports:
      - "3000:3000"
  postgres:
    image: postgres:16-alpine
    environment:
      POSTGRES_DB: app
      POSTGRES_USER: postgres
      POSTGRES_PASSWORD: secret
  redis:
    image: redis:7-alpine
YAML;

    $application = Application::factory()->create([
        'name' => 'fullstack-git-app',
        'environment_id' => $this->environment->id,
        'destination_id' => $this->destination->id,
        'destination_type' => StandaloneDocker::class,
        'build_pack' => 'dockercompose',
        'docker_compose_raw' => $compose,
    ]);

    parseDockerComposeFile($application, true);

    $databases = ServiceDatabase::where('application_id', $application->id)->orderBy('name')->get();

    expect($databases)->toHaveCount(2);
    expect($databases->pluck('name')->all())->toBe(['postgres', 'redis']);

    $postgres = $databases->firstWhere('name', 'postgres');
    expect($postgres->service_id)->toBeNull();
    expect($postgres->application_id)->toBe($application->id);
    expect($postgres->isBackupSolutionAvailable())->toBeTrue();
    expect($postgres->team()->id)->toBe($this->team->id);
    expect($postgres->workdir())->toEndWith("/{$application->uuid}");

    $backup = ScheduledDatabaseBackup::create([
        'enabled' => true,
        'frequency' => 'daily',
        'save_s3' => false,
        'database_id' => $postgres->id,
        'database_type' => ServiceDatabase::class,
        'team_id' => $this->team->id,
    ]);

    expect($backup->database)->toBeInstanceOf(ServiceDatabase::class);
    expect($backup->database->id)->toBe($postgres->id);
    expect(class_exists(DatabaseBackupJob::class))->toBeTrue();
});
