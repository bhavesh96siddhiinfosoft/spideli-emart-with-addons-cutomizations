<?php

namespace App\Helpers;

/**
 * Car Rental marketplace (point 79, R10): a rental company is paid into its login's Spideli wallet after each rental and
 * withdraws when it wants, from the Store panel (rental_withdrawals/{rmw_...}). The same rules as the Real Estate agencies and
 * the transport companies (App\Helpers\RealEstateWithdrawal): the admin pays by hand and accepts, or rejects with a note and the
 * amount goes back to the company's wallet. Drivers keep the existing driver payouts.
 */
class RentalWithdrawal extends RealEstateWithdrawal
{
    const COLL = 'rental_withdrawals';
    const SERVICE = Rental::FLAG;
    const TX_USER = 'company';
}
