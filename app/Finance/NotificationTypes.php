<?php

namespace App\Finance;

/**
 * How each Spideli Finance notification the panel sends goes out (spec 5.4,
 * 6.14). The texts are the App Notification (dynamic_notification)
 * templates; this only says, per type:
 *
 *   category  the financeNotificationPrefs category the customer chooses
 *             (payments, groups, loans, investments, insurance); null =
 *             always sent (security notices and answers to the customer's
 *             own request: identity, financing, support, card security).
 *   sms       also sent by SMS (critical: withdrawals, transfers, bill
 *             codes, card security, overdue).
 *   email     also sent by e-mail (receipts and alerts).
 *
 * A type not listed goes as a push only, with the category of its prefix.
 */
class NotificationTypes
{
    /** type => [category, sms, email] */
    private const TYPES = [
        'kyc_additional_info_required' => [null, false, true],
        'kyc_approved' => [null, false, true],
        'kyc_rejected' => [null, false, true],

        'wallet_withdrawal_completed' => ['payments', true, true],
        'wallet_withdrawal_rejected' => ['payments', true, true],   // F40
        'transfer_rejected' => ['payments', true, true],            // F40
        'wallet_withdrawal_failed' => ['payments', true, true],
        'transfer_sent' => ['payments', true, true],
        'transfer_reversed' => ['payments', true, true],
        'bill_paid' => ['payments', false, true],
        'bill_token' => ['payments', true, true],
        'bill_reversed' => ['payments', true, true],

        // Virtual cards (sent once cards are built with an issuer).
        'card_created' => ['payments', false, true],
        'card_creation_failed' => ['payments', false, true],
        'card_funded' => ['payments', false, true],
        'card_funding_failed' => ['payments', false, true],
        'card_transaction_declined' => ['payments', true, true],
        'card_refund' => ['payments', false, true],
        'card_withdrawal_completed' => ['payments', false, true],
        'card_expiring' => ['payments', false, true],
        'card_renewed' => ['payments', false, true],
        'card_frozen' => [null, true, true],
        'card_unfrozen' => [null, true, true],
        'card_details_viewed' => [null, true, true],
        'card_limits_updated' => [null, true, true],
        'card_limits_rejected' => [null, true, true],
        'card_terminated' => [null, true, true],

        'savings_contribution_due' => ['groups', false, true],
        'savings_goal_completed' => ['groups', false, true],
        'savings_withdrawal_completed' => ['groups', false, true],
        'savings_withdrawal_rejected' => ['groups', false, true],
        'tontine_contribution_due' => ['groups', false, true],
        'tontine_contribution_overdue' => ['groups', true, true],
        'tontine_payout_paid' => ['groups', false, true],
        'tontine_penalty_charged' => ['groups', false, true],   // F23
        'tontine_penalty_received' => ['groups', false, true],  // sent by the app when a penalty is paid
        'tontine_penalty_waived' => ['groups', false, true],
        'tontine_autopay_paid' => ['groups', false, true],   // F29
        'tontine_autopay_failed' => ['groups', true, true],
        'tontine_ended' => ['groups', false, true],   // F31

        'loan_submitted' => ['loans', false, true],
        'loan_vote_requested' => ['loans', false, false],
        'loan_approved' => ['loans', false, true],
        'loan_published' => ['loans', false, true],   // F25: Loan Centre
        'loan_rejected' => ['loans', false, true],
        'loan_funding_open' => ['loans', false, false],
        'loan_repayment_due' => ['loans', false, true],
        'loan_repayment_overdue' => ['loans', true, true],
        'loan_lender_repayment' => ['loans', false, true],
        'loan_guarantor_warning' => ['loans', true, true],         // F35
        'loan_guarantor_will_pay' => ['loans', true, true],
        'loan_guarantor_charged' => ['loans', true, true],
        'loan_guarantor_charge_failed' => ['loans', true, true],
        'loan_guarantor_paid_for_you' => ['loans', true, true],

        'investment_payment_confirmed' => ['investments', false, true],
        'investment_units_allocated' => ['investments', false, true],
        'investment_subscription_rejected' => ['investments', false, true],
        'investment_redemption_processed' => ['investments', false, true],
        'investment_redemption_settled' => ['investments', false, true],
        'investment_redemption_rejected' => ['investments', false, true],
        'investment_report_available' => ['investments', false, true],
        'investment_terms_updated' => ['investments', false, true],
        'intelligence_new_match' => ['investments', false, false],
        'intelligence_interest_received' => ['investments', false, true],

        'insurance_quote_ready' => ['insurance', false, true],
        'insurance_quote_rejected' => ['insurance', false, true],
        'insurance_policy_active' => ['insurance', false, true],
        'insurance_policy_rejected' => ['insurance', false, true],
        'insurance_premium_due' => ['insurance', false, true],
        'insurance_premium_overdue' => ['insurance', true, true],
        'insurance_policy_lapsed' => ['insurance', true, true],
        'insurance_renewal_due' => ['insurance', false, true],
        'insurance_policy_renewed' => ['insurance', false, true],
        'insurance_policy_cancelled' => ['insurance', false, true],
        'insurance_claim_received' => ['insurance', false, true],
        'insurance_claim_info_requested' => ['insurance', false, true],
        'insurance_claim_approved' => ['insurance', false, true],
        'insurance_claim_rejected' => ['insurance', false, true],
        'insurance_claim_paid' => ['insurance', false, true],

        'financing_under_review' => [null, false, true],
        'financing_info_required' => [null, false, true],
        'financing_document_rejected' => [null, false, true],
        'financing_approved' => [null, false, true],
        'financing_rejected' => [null, false, true],
        'financing_funded' => [null, false, true],
        'financing_closed' => [null, false, true],

        'support_ticket_resolved' => [null, false, true],
        // Real Estate RE5 (client, 10 Dec, D12; user D24: push + e-mail): the tenant's rent
        're_rent_reminder' => ['payments', false, true],
        're_rent_late' => ['payments', false, true],
        // Commodities (client's answers 16 Dec): the owner of an item, the buyer of a deal through Spideli, the seller paid
        'com_item_published' => [null, false, true],
        'com_item_refused' => [null, false, true],
        'com_item_status' => [null, false, true],
        'com_deal_to_pay' => ['payments', false, true],
        'com_deal_paid' => ['payments', false, true],
        // Travel (client's answers 22 Dec): the transport company's login, when Spideli checks its documents
        'tr_company_approved' => [null, false, true],
        'tr_company_refused' => [null, false, true],
        // Car Rental marketplace (point 79): the rental company's login, and the owner of a vehicle (driver or company)
        'rm_company_approved' => [null, false, true],
        'rm_company_refused' => [null, false, true],
        'rm_listing_approved' => [null, false, true],
        'rm_listing_refused' => [null, false, true],
        'rm_listing_hidden' => [null, false, true],
        // Real Estate visit fees (F100): the visit cancelled (fee unpaid in time); the admin's answer to a no-show report
        're_visit_unpaid_cancelled' => [null, false, true],
        're_visit_report_answered' => [null, false, true],
    ];

    /**
     * Texts used while a type has no App Notification template (that screen
     * edits templates, it cannot add a new type). A template always wins.
     */
    private const DEFAULT_TEXTS = [
        // F40
        'wallet_withdrawal_under_review' => ['Withdrawal under review', 'Your withdrawal of {amount} is being reviewed by Spideli. The amount stays held until the decision.'],
        'wallet_withdrawal_approved' => ['Withdrawal approved', 'Your withdrawal of {amount} was approved. It will be paid by {method}.'],
        'wallet_withdrawal_rejected' => ['Withdrawal refused', 'Your withdrawal of {amount} was refused: {reason} The amount is back in your Spideli Finance wallet.'],
        'transfer_under_review' => ['Transfer under review', 'Your transfer of {amount} to {recipientName} is being reviewed by Spideli. The amount stays held until the decision.'],
        'transfer_approved' => ['Transfer approved', 'Your transfer of {amount} to {recipientName} was approved. It will be paid by {method}.'],
        'transfer_rejected' => ['Transfer refused', 'Your transfer of {amount} to {recipientName} was refused: {reason} The amount is back in your Spideli Finance wallet.'],
        // F29
        'tontine_autopay_paid' => ['Automatic payment made', 'Your contribution of {amount} to {tontineName} (cycle {cycle}) was paid automatically from {source}.'],
        'tontine_autopay_failed' => ['Automatic payment not made', 'Your contribution of {amount} to {tontineName} (due {dueDate}) could not be paid automatically: {reason} We try again every day until the due date; you can also pay it in the app.'],
        // F35
        'loan_guarantor_warning' => ['Loan you guarantee is late', '{borrowerName} has not paid {amount} of the loan you guarantee. If it is still unpaid in {days} day(s), it will be taken from your Spideli Finance wallet.'],
        'loan_guarantor_will_pay' => ['Your loan is late', 'You have not paid {amount} of your loan. If it is still unpaid in {days} day(s), your guarantor {guarantorName} will pay it from their wallet, and you will owe it to them.'],
        'loan_guarantor_charged' => ['You paid as guarantor', '{amount} was taken from your Spideli Finance wallet to pay the late loan of {borrowerName}. {borrowerName} now owes you this amount. Still unpaid: {remaining}.'],
        'loan_guarantor_charge_failed' => ['Guarantee not paid', '{borrowerName} has not paid {due} of the loan you guarantee, and your Spideli Finance wallet holds no money to pay it. We will try again tomorrow.'],
        'loan_guarantor_paid_for_you' => ['Your guarantor paid for you', 'Your guarantor {guarantorName} paid {amount} of your late loan. You now owe {owed} to {guarantorName}, and you cannot ask for a new loan until you pay it back.'],
        // F25 (loan_approved says "by your group")
        'loan_published' => ['Loan request approved', 'Your loan request of {amount} was approved. It is now in the Loan Centre, open to lenders.'],
        // F23
        'tontine_penalty_charged' => ['Late contribution penalty', 'Your contribution to {tontineName} (cycle {cycle}, due {dueDate}) was not paid: a penalty of {amount} is due. It goes to the member(s) receiving this cycle.'],
        'tontine_ended' => ['Tontine finished', '{tontineName} is finished. In the app you can restart it with the same settings and members, or change them first. Every member accepts again.'],
        'tontine_penalty_waived' => ['Penalty cancelled', 'Your penalty of {amount} in {tontineName} (cycle {cycle}) was cancelled: {reason}'],
        // Real Estate RE5
        're_rent_reminder' => ['Rent due soon', 'Your rent of {amount} for {property} is due on {dueDate}. You can pay it on spideli.com or in the app.'],
        're_rent_late' => ['Rent late', 'Your rent of {amount} for {property} was due on {dueDate} and is not paid yet ({days} days late). Please pay it or contact your agency or owner.'],
        // Commodities
        'com_item_published' => ['Your post is published', 'Your post {code} "{title}" was checked by Spideli and is now published.'],
        'com_item_refused' => ['Your post was not published', 'Your post {code} "{title}" was not published: {reason}'],
        'com_item_status' => ['Your post changed', 'Your post {code} "{title}" is now: {status}.'],
        'com_deal_to_pay' => ['Payment to make', 'Spideli agreed a deal for {code}: please pay {amount} on spideli.com or in the app. The money is held by Spideli until the deal is done.'],
        'com_deal_paid' => ['Payment received', 'The deal for {code} is done: {amount} was added to your Spideli wallet.'],
        'tr_company_approved' => ['Your company is approved', 'Spideli checked the documents of {company}: you can now publish your routes and sell tickets.'],
        'tr_company_refused' => ['Your company was not approved', 'Spideli could not approve {company}: {reason}'],
        'rm_company_approved' => ['Your company is approved', 'Spideli checked the documents of {company}: you can now post your vehicles for rent.'],
        'rm_company_refused' => ['Your company was not approved', 'Spideli could not approve {company}: {reason}'],
        'rm_listing_approved' => ['Your vehicle is published', 'Spideli checked {vehicle}: it is now offered for rent.'],
        'rm_listing_refused' => ['Your vehicle was not published', 'Spideli could not publish {vehicle}: {reason}'],
        'rm_listing_hidden' => ['Your vehicle is hidden', '{vehicle} is no longer offered for rent: {reason}'],
        're_visit_unpaid_cancelled' => ['Visit cancelled', 'The visit of {property} on {date} was cancelled: the visit fee was not paid in time.'],
        're_visit_report_answered' => ['Your report was answered', '{property}: {decision} {note}'],
    ];

    /** ['subject' => ..., 'message' => ...], or null. */
    public static function defaultText($type)
    {
        $t = self::DEFAULT_TEXTS[$type] ?? null;
        return $t ? ['subject' => $t[0], 'message' => $t[1]] : null;
    }

    /** ['category' => ..., 'sms' => bool, 'email' => bool], or null for a push-only type. */
    public static function get($type)
    {
        if (!isset(self::TYPES[$type])) {
            return null;
        }
        [$category, $sms, $email] = self::TYPES[$type];
        return compact('category', 'sms', 'email');
    }

    /** The preference category of a type (null = always sent); a type not listed counts by its prefix. */
    public static function category($type)
    {
        if (array_key_exists($type, self::TYPES)) {
            return self::TYPES[$type][0];
        }
        foreach (['loan_' => 'loans', 'savings_' => 'groups', 'tontine_' => 'groups', 'investment_' => 'investments',
                  'intelligence_' => 'investments', 'insurance_' => 'insurance', 'financing_' => null, 'kyc_' => null, 'support_' => null] as $prefix => $category) {
            if (strpos($type, $prefix) === 0) {
                return $category;
            }
        }
        return 'payments';
    }

    /** The {placeholders} of a text. */
    public static function placeholders($text)
    {
        preg_match_all('/\{([A-Za-z0-9_]+)\}/', (string)$text, $m);
        return array_values(array_unique($m[1]));
    }

    /**
     * Whether a customer allows a category on a channel. Defaults when the
     * customer never chose (spec 3.1): push everything; SMS and e-mail only
     * payments. A null category is always allowed.
     */
    public static function allowed(array $user, $channel, $category)
    {
        if ($category === null) {
            return true;
        }
        $choice = $user['financeNotificationPrefs'][$channel][$category] ?? null;
        if (is_bool($choice)) {
            return $choice;
        }
        return $channel === 'push' || $category === 'payments';
    }
}
