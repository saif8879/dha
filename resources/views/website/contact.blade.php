<x-website-page title="Contact us" description="Phone, email and address of Dhanode.">
    <p>Call or write to us about Dhanode, your account or your data.</p>
    @include('website._contact')
    <h2>See Dhanode at work</h2>
    <p><a href="/#demo">Book a free demo</a> and our team will call you to fix a time.</p>
    <h2>Already a customer?</h2>
    <p><a href="{{ route('login') }}">Sign in</a> and open Support to create a ticket. You can follow the answer there.</p>
</x-website-page>
