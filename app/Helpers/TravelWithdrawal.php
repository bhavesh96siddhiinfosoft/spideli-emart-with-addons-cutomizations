<?php

namespace App\Helpers;

/**
 * Spideli Travel (T2: the company is paid into its wallet at each sale and withdraws when it wants): a transport company's
 * withdrawal requests, made in the Store panel (tr_withdrawals/{trw_...}: companyId, userId (the company's login), amount,
 * currency, method, details, note, status pending | paid | rejected, ...). The same rules as the Real Estate agencies'
 * (App\Helpers\RealEstateWithdrawal): the admin pays by hand and accepts, or rejects with a note and the amount goes back to
 * the company's wallet (wallet/{id}_r).
 */
class TravelWithdrawal extends RealEstateWithdrawal
{
    const COLL = 'tr_withdrawals';
    const SERVICE = Travel::FLAG;
    const TX_USER = 'company';
}
