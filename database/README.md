# SmilePro lokaal starten

Je hebt PHP 8.5, Composer en een draaiende MySQL-server nodig. Open een terminal in je checkout van `dev`.

Maak een lege lokale database aan, bijvoorbeeld `Tandarts`, met `utf8mb4`. Voor een nieuwe checkout op Windows:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Pas de database-instellingen in `.env` aan als die afwijken van de lokale WAMP-standaard. Voer op de lege demo-database uit:

```sh
php artisan migrate --seed
php artisan smilepro:demo-appointments
php artisan serve --host=127.0.0.1 --port=8000
```

Gebruik op een bestaande installatie de bestaande `.env` en `APP_KEY`. Voer `php artisan migrate` en `php artisan smilepro:demo-appointments` uit om de lokale afspraakpagina’s beschikbaar te maken. De demo-opdracht slaat bestaande afspraak-tabellen over en laadt voorbeeldgegevens als alle benodigde afspraak-tabellen ontbreken. Gebruik een aparte demo-database als je al een gedeeltelijke installatie hebt.

Open `http://127.0.0.1:8000/`. Bij `/login` kun je in een nieuw gevulde demo-database inloggen met wachtwoord `wachtwoord`:

- `admin@tandarts.nl` voor `/medewerkers` en `/afspraken`.
- `p.jansen@tandarts.nl` voor `/agenda`.
- `jan.smit@mail.nl` voor het patiëntendashboard.

Gebruik deze accounts uitsluitend in een lokale demo. `database/migrations/Tanarts.sql` bevat ook destructieve SQL voor het opnieuw opbouwen van het oorspronkelijke schema. De demo-opdracht selecteert alleen de benodigde `CREATE TABLE`- en `INSERT`-instructies uit dat bestand.
