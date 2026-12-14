@php($number = fn ($value) => \App\Support\IndianNumber::format($value))
@php($leadList = route('admin.leads.lead-list'))
<div class="dash-row dash-row-top">
    <x-dash.panel title="Customer Overview" key="customers" class="dash-customers">
        <x-slot:actions><x-dash.period-menu for="customers" :period="$metrics['period']" plain /></x-slot:actions>
        <dl class="dash-facts">
            <div><dt>Customers</dt><dd data-value="customers.total">{{ $number($metrics['customers']['total']) }}</dd></div>
            <div title="Chats with at least one message in this period"><dt>WhatsApp chats</dt><dd data-value="customers.chats">{{ $number($metrics['customers']['chats']) }}</dd></div>
            <div><dt>AI wallet</dt><dd><span data-value="customers.wallet_credits">{{ $number($metrics['customers']['wallet_credits']) }}</span> <small>credits</small></dd></div>
        </dl>
        <div class="dash-chart dash-chart-line" data-chart="customers" role="group" aria-label="Total customers over time"></div>
    </x-dash.panel>

    <x-dash.panel title="Lead Management" key="assignment" class="dash-assignment">
        <x-slot:actions>
            <div class="dropdown">
                <button type="button" class="dash-more" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Lead management links"><x-lucide name="ellipsis" size="22" stroke="3" /></button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ $leadList }}">View all leads</a></li>
                    <li><a class="dropdown-item" href="{{ route('admin.leads.pipeline-kanban') }}">Pipeline board</a></li>
                    <li><a class="dropdown-item" href="{{ route('admin.leads.lead-assignment') }}">Lead assignment</a></li>
                    <li><a class="dropdown-item" href="{{ route('admin.leads.assignment-rules') }}">Assignment rules</a></li>
                </ul>
            </div>
        </x-slot:actions>
        <div class="dash-donut" data-chart="assignment">
            <div class="dash-donut-label"><strong data-value="assignment.rate" data-format="percent">{{ round($metrics['assignment']['rate']) }}%</strong><span>Assigned</span></div>
        </div>
        <p class="dash-caption" title="Leads received in this period">Leads assigned to a team member</p>
        <ul class="dash-legend-list">
            <li><i class="dash-dot is-strong"></i>Assigned <strong data-value="assignment.assigned">{{ $number($metrics['assignment']['assigned']) }}</strong></li>
            <li><i class="dash-dot is-soft"></i>Unassigned <strong data-value="assignment.unassigned">{{ $number($metrics['assignment']['unassigned']) }}</strong></li>
        </ul>
    </x-dash.panel>

    <x-dash.panel title="Conversion" key="conversion" class="dash-conversion">
        <x-slot:actions><x-dash.trend path="conversion" :data="['value' => $metrics['conversion']['rate'], 'change' => $metrics['conversion']['change']]" :comparison="$metrics['period']['comparison']" /></x-slot:actions>
        <strong class="dash-figure" data-value="conversion.rate" data-format="percent1">{{ $metrics['conversion']['rate'] + 0 }}%</strong>
        <p class="dash-figure-label">Successfully closed leads</p>
        <div class="dash-progress" role="progressbar" aria-label="Conversion rate" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $metrics['conversion']['rate'] }}" data-progress="conversion.rate"><span style="width:{{ min(100, $metrics['conversion']['rate']) }}%"></span></div>
        <p class="dash-figure-note" title="Leads received in this period"><b data-value="conversion.won">{{ $number($metrics['conversion']['won']) }}</b> won from <b data-value="conversion.total">{{ $number($metrics['conversion']['total']) }}</b> total leads</p>
        <a class="dash-open-chats" href="{{ route('admin.whatsapp.whatsapp-inbox', ['status' => 'open']) }}">Open conversations <strong data-value="conversion.open_conversations">{{ $number($metrics['conversion']['open_conversations']) }}</strong></a>
    </x-dash.panel>
</div>

<div class="dash-row dash-row-bottom">
    <x-dash.panel title="Sales Analytics" key="sales" class="dash-sales">
        <x-slot:actions><ul class="dash-legend"><li><i class="dash-dot is-strong"></i>Leads</li><li><i class="dash-dot is-soft"></i>Won</li></ul></x-slot:actions>
        <p class="dash-sales-subtitle">New leads and won conversions · <span data-period-text>{{ $metrics['period']['label'] }}</span></p>
        <div class="dash-chart dash-chart-bars" data-chart="sales" role="group" aria-label="New leads and won conversions"></div>
        <div class="dash-tiles">
            <div class="dash-tile">
                <x-lucide name="trending-up" size="32" />
                <div><strong data-value="sales.leads.value">{{ $number($metrics['sales']['leads']['value']) }}</strong><span>New leads</span><x-dash.trend path="sales.leads" :data="$metrics['sales']['leads']" :comparison="$metrics['period']['comparison']" /></div>
            </div>
            <div class="dash-tile">
                <x-lucide name="trophy" size="32" />
                <div><strong data-value="sales.won.value">{{ $number($metrics['sales']['won']['value']) }}</strong><span>Won conversions</span><x-dash.trend path="sales.won" :data="$metrics['sales']['won']" :comparison="$metrics['period']['comparison']" /></div>
            </div>
        </div>
    </x-dash.panel>

    <x-dash.panel title="Conversations" key="conversations" class="dash-conversations">
        <x-slot:hint><button type="button" class="dash-info" aria-label="About this chart" data-bs-toggle="tooltip" data-bs-title="Chats with a message in this period, grouped by where the customer first came from. All chats run on WhatsApp."><x-lucide name="info" size="20" /></button></x-slot:hint>
        <div class="dash-donut is-large" data-chart="conversations">
            <div class="dash-donut-label"><x-lucide name="message-circle-more" size="36" stroke="1.7" /><strong data-value="conversations.total">{{ $number($metrics['conversations']['total']) }}</strong><span>Total conversations</span></div>
        </div>
        <ul class="dash-channels">
            @foreach ($metrics['conversations']['channels'] as $index => $channel)
                <li>
                    <x-dash.channel-icon :channel="$channel['key']" /><span>{{ $channel['label'] }}</span>
                    <strong data-value="conversations.channels.{{ $index }}.total">{{ $number($channel['total']) }}</strong>
                </li>
            @endforeach
        </ul>
        <div class="dash-service">
            <div title="Average wait between a customer's first message in this period and the first reply"><x-lucide name="zap" size="22" /><span><small>Avg. first reply time</small><strong data-value="conversations.first_reply_seconds" data-format="duration">{{ $metrics['conversations']['first_reply_seconds'] === null ? '—' : $metrics['conversations']['first_reply_seconds'].'s' }}</strong></span></div>
            <div title="AI replies that were written without an error in this period"><x-lucide name="check" size="22" /><span><small>AI reply success</small><strong data-value="conversations.ai_success_rate" data-format="percent1">{{ $metrics['conversations']['ai_success_rate'] === null ? '—' : $metrics['conversations']['ai_success_rate'].'%' }}</strong></span></div>
        </div>
    </x-dash.panel>
</div>
