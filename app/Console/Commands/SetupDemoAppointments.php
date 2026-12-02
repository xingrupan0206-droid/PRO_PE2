<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class SetupDemoAppointments extends Command
{
    protected $signature = 'smilepro:demo-appointments';

    protected $description = 'Maak de ontbrekende tabellen voor het lokale demo-afsprakenbeheer aan';

    private const TABLES = ['rollen', 'gebruikers', 'patienten', 'medewerkers', 'behandelingen', 'beschikbaarheid', 'afspraken'];

    public function handle(): int
    {
        $database = DB::connection();

        if (! app()->isLocal() || ! in_array($database->getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->error('Deze demo-opdracht werkt alleen lokaal met MySQL of MariaDB.');

            return self::FAILURE;
        }

        $schema = $database->getSchemaBuilder();

        if (! $schema->hasTable('users')) {
            $this->error('Voer eerst php artisan migrate --seed uit op de nieuwe lokale database.');

            return self::FAILURE;
        }

        $existing = array_filter(self::TABLES, fn (string $table): bool => $schema->hasTable($table));

        if (count($existing) === count(self::TABLES)) {
            $this->info('De tabellen voor afsprakenbeheer bestaan al.');

            return self::SUCCESS;
        }

        if ($existing !== []) {
            $this->error('De database bevat al een deel van de afspraaktabellen. Gebruik voor de demo een aparte lege database.');

            return self::FAILURE;
        }

        $sql = File::get(database_path('migrations/Tanarts.sql'));
        $create = [];
        $insert = [];

        foreach (self::TABLES as $table) {
            if (! preg_match('/^CREATE TABLE '.$table.' \([^;]+;/m', $sql, $definition)
                || ! preg_match('/^INSERT INTO '.$table.' \([^;]+;/m', $sql, $records)) {
                $this->error('De definitie of demodata voor '.$table.' ontbreekt.');

                return self::FAILURE;
            }

            $create[] = $definition[0];
            $insert[] = $records[0];
        }

        foreach ($create as $statement) {
            $database->unprepared($statement);
        }

        $database->transaction(function () use ($database, $insert): void {
            foreach ($insert as $statement) {
                $database->unprepared($statement);
            }
        });

        $this->info('De tabellen voor afsprakenbeheer zijn aangemaakt met demogegevens.');

        return self::SUCCESS;
    }
}
