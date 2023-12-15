<?php

namespace App\Console;

use App\Console\Commands\SendNotaFiscal;
use Illuminate\Console\Scheduling\Schedule;
use Laravel\Lumen\Console\Kernel as ConsoleKernel;
use App\Console\Commands\GetOrders;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        GetOrders::class,
        SendNotaFiscal::class
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('get_orders:cron')->everyMinute();
        $schedule->command('send_nota_fiscal:cron')->everyMinute();
    }
}
