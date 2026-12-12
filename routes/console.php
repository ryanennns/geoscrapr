<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('app:daily-tasks')->dailyAt('04:00');

// Keeps the Algolia player index current (no-op until Algolia is configured).
// The first run after credentials are added does a full import.
Schedule::command('search:sync')->hourly()->withoutOverlapping();

// Schedule::command('elo:singleplayer')->dailyAt('04:00');
// Schedule::command('elo:teams')->dailyAt('04:15');
// Schedule::command('snapshot:generate')->dailyAt('04:30');
// Schedule::command('snapshot:percentile')->dailyAt('04:35');
// Schedule::command('rankings:generate')->dailyAt('04:40');
