<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Notifications\Notification as BaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

trait NotifiesAfterResponse
{
    /**
     * Sending e-mails one by one can take a while: do it once the page is back in the browser.
     * The queue runs synchronously here, so a queued notification would not help.
     */
    protected function notifyAfterResponse(Collection $notifiables, BaseNotification $notification): void
    {
        dispatch(fn () => Notification::send($notifiables, $notification))->afterResponse();
    }
}
