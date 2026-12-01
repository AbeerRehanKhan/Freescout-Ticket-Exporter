<?php

namespace Modules\TicketExporter\Providers;

use Illuminate\Support\ServiceProvider;
use Eventy;

class TicketExporterServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'ticketexporter');
        $this->loadRoutesFrom(__DIR__ . '/../Http/routes.php');

        // Add link under "Manage" top navigation menu for Admins
        Eventy::addAction('menu.manage.append', function () {
            if (auth()->check() && auth()->user()->isAdmin()) {
                echo '<li class="' . (\Request::is('ticket-exporter*') ? 'active' : '') . '">
                        <a href="' . route('ticketexporter.index') . '">
                            <i class="glyphicon glyphicon-export"></i> Ticket Export
                        </a>
                      </li>';
            }
        });
    }

    public function register()
    {
        //
    }
}
