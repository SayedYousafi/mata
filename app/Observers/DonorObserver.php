<?php

namespace App\Observers;

use App\Mail\DonationNotification;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class DonorObserver
{
    /**
     * Handle the Donation "created" event.
     */
    public function created(Donation $donation): void
    {
        // ensure donor relation is loaded
        $donation->load('donor');

        $users = User::all(); // or filter roles

        foreach ($users as $user) {
            Mail::to($user->email)->queue(new DonationNotification($donation));
        }
    }

    /**
     * Handle the Donation "updated" event.
     */
    public function updated(Donation $donation): void
    {
        //
    }

    /**
     * Handle the Donation "deleted" event.
     */
    public function deleted(Donation $donation): void
    {
        //
    }

    /**
     * Handle the Donation "restored" event.
     */
    public function restored(Donation $donation): void
    {
        //
    }

    /**
     * Handle the Donation "force deleted" event.
     */
    public function forceDeleted(Donation $donation): void
    {
        //
    }
}
