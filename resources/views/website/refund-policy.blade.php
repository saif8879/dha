{{-- Text of the company's Refund and Cancellation Policy, version 1.0 (config/legal.php). The Billing page does what this page says. --}}
@php($officer = config('legal.grievance_officer'))
<x-website-page title="Refund and Cancellation Policy" description="How to cancel a Dhanode plan, when you get money or credits back, and how long a refund takes." lede="How to cancel a plan, when you get money or credits back, and how long a refund takes." :updated="config('legal.updated_on')" :version="config('legal.version')">
    <div class="first">
        <strong>Read this first</strong>
        <p>Try Dhanode free for 14 days before you pay. After that, you can cancel any time and you will not be charged again. Money is refunded in the cases listed in Section 3, such as a double charge or a plan that never started.</p>
    </div>

    <div class="simple">
        <strong>In simple words: cancel any time. Pay only for what you use. Wrong charges come back to you.</strong>
        <ul>
            <li>Cancel your plan any time from Billing. You keep access until the end of the month you paid for, and you are not charged again.</li>
            <li>We do not refund part of a month you have already started.</li>
            <li>If you were charged twice, charged after you cancelled, or your plan never started, you get your money back.</li>
            <li>If an AI job fails, or you cancel a scheduled post before it runs, the credits go back to your wallet straight away.</li>
            <li>Credits you buy are not refunded as money.</li>
        </ul>
        <p>This is the short version. The full policy below is what applies.</p>
    </div>

    <h2 id="cancel">1. Cancelling your plan</h2>
    <ul>
        <li>You can cancel any time from Billing in your account, or by writing to us.</li>
        <li>Cancelling stops the next renewal. You keep using your plan until the end of the period you already paid for.</li>
        <li>We do not refund the unused days of a period that has started.</li>
        <li>Add-ons (extra users, WhatsApp numbers and branches) can be removed any time. The change applies from your next billing date.</li>
    </ul>

    <h2 id="change">2. Changing your plan</h2>
    <div class="table"><table>
        <thead><tr><th>Change</th><th>What happens</th></tr></thead>
        <tbody>
            <tr><td>Upgrade</td><td>Starts at once. You pay the new plan price, and the unused value of your current month is adjusted against it.</td></tr>
            <tr><td>Downgrade</td><td>Starts from your next billing date. Your current plan stays active until then.</td></tr>
            <tr><td>Empire</td><td>Cancellation and refunds follow the agreement signed with you.</td></tr>
        </tbody>
    </table></div>

    <h2 id="refunds">3. When we refund money</h2>
    <div class="table"><table>
        <thead><tr><th>Situation</th><th>What you get</th></tr></thead>
        <tbody>
            <tr><td>You were charged twice for the same thing</td><td>Full refund of the extra charge</td></tr>
            <tr><td>You were charged after you cancelled on time</td><td>Full refund of that charge</td></tr>
            <tr><td>Money was taken but your plan or credits were not activated within 24 hours, and we cannot fix it</td><td>Full refund</td></tr>
            <tr><td>The service was fully unavailable for more than 72 hours in a row because of a fault on our side</td><td>Free extra days added to your plan, or a part refund if you prefer</td></tr>
        </tbody>
    </table></div>
    <p>Outages caused by other platforms, such as WhatsApp or Meta, by your own internet or device, or by a suspension for breaking our terms, do not qualify.</p>

    <h2 id="credits">4. Credits</h2>
    <ul>
        <li>Credits you buy are not refunded as money, and they cannot be transferred or exchanged.</li>
        <li>Credits included in your plan expire at renewal. Credits you buy carry forward.</li>
        <li>If an AI image or reply fails because of a fault on our side, the credits are returned to your wallet automatically.</li>
        <li>If you cancel a scheduled post or creative before it runs, its credits come back to your wallet at once.</li>
        <li>Credits given in a trial, offer or referral have no cash value.</li>
    </ul>

    <h2 id="others">5. Charges paid to others</h2>
    <p>Message charges collected for Meta (WhatsApp), and any bank or currency conversion charges, are paid to those companies and cannot be refunded by us.</p>

    <h2 id="ask">6. How to ask for a refund</h2>
    <ul>
        <li>Write to <!--email_off--><a href="mailto:{{ $officer['email'] }}?subject=Refund%20request">{{ $officer['email'] }}</a><!--/email_off--> within 7 days of the charge, with your registered mobile number and the invoice or payment reference.</li>
        <li>We acknowledge your request within 48 hours and decide within 7 working days.</li>
        <li>Approved refunds go back to the same payment method. Banks usually take 5 to 7 working days to show the money.</li>
        <li>Payments made in USD are refunded in USD. Currency conversion differences are not covered.</li>
        <li>Where GST was charged, we issue a credit note as the GST rules require.</li>
    </ul>

    <h2 id="contact">7. Contact</h2>
    <p>Questions about billing, cancellation or refunds:</p>
    @include('website._grievance-officer')
</x-website-page>
