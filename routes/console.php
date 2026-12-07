<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('evdms:queue-due-service-reminders')->everyFifteenMinutes()->withoutOverlapping();
