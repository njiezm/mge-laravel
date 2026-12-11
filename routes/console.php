<?php

use Illuminate\Support\Facades\Schedule;

// Planification intelligente (règles) : alertes de retard, risques, surcharges.
Schedule::command('planification:analyser')->dailyAt('06:30')->withoutOverlapping();
Schedule::command('planification:analyser')->dailyAt('13:00')->withoutOverlapping();

// Exports planifiés par e-mail.
Schedule::command('exports:planifies')->everyFiveMinutes()->withoutOverlapping();
