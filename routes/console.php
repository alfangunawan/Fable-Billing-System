<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('fable:billing-run')->dailyAt('02:00');
