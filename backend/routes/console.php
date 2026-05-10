<?php

use Illuminate\Support\Facades\Schedule;

// Fetch exchange rates every 30 minutes
Schedule::command('rates:fetch')->everyThirtyMinutes();

// Fetch bank branches once a day at 3 AM
Schedule::command('branches:fetch')->dailyAt('03:00');
