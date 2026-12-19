{{-- The Grievance Officer named in every policy (config/legal.php). --}}
@php($officer = config('legal.grievance_officer'))
<dl class="officer">
    <dt>Grievance Officer</dt><dd>{{ filled($officer['name']) ? $officer['name'].', ' : '' }}{{ $officer['title'] }}</dd>
    <dt>Company</dt><dd>{{ config('company.name') }}</dd>
    <dt>Address</dt><dd>{{ config('company.address') }}</dd>
    <dt>Email</dt><dd><!--email_off--><a href="mailto:{{ $officer['email'] }}">{{ $officer['email'] }}</a><!--/email_off--></dd>
    <dt>Phone</dt><dd><a href="tel:{{ str_replace(' ', '', $officer['phone']) }}">{{ $officer['phone'] }}</a></dd>
</dl>
