<?php

namespace App\Http\Controllers;

use App\Services\ReminderService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Controller pusat notifikasi dan pengingat.
 */
class NotificationController extends Controller
{
    public function __construct(
        private readonly ReminderService $reminders,
    ) {}

    public function __invoke(): Response
    {
        $notifications = $this->reminders->all();

        return Inertia::render('Notifications/Index', [
            'notifications' => $notifications,
            'summary' => $this->reminders->summary($notifications),
        ]);
    }
}
