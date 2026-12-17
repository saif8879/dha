{{-- Live chat list and the open chat. The script fills both from the same endpoints as the WhatsApp inbox page. --}}
@php($canReply = app(\App\Services\Auth\RbacService::class)->allows($webPermissionCodes ?? [], 'whatsapp.update'))
<section class="dash-card dash-inbox" id="dashInbox" aria-label="Inbox" data-list-url="{{ route('admin.whatsapp.conversations') }}" data-connect-url="{{ route('admin.whatsapp.connect-whatsapp-account') }}">
    <header class="dash-inbox-head">
        <h2>Inbox</h2>
        <span class="dash-live" data-live role="status"><i></i><span>Connecting</span></span>
        <a href="{{ route('admin.whatsapp.whatsapp-inbox') }}" class="dash-inbox-open" title="Open conversation inbox"><x-lucide name="maximize-2" size="16" /><span class="visually-hidden">Open conversation inbox</span></a>
    </header>
    <div class="dash-inbox-filters" role="group" aria-label="Filter conversations" data-filters>
        @foreach (['all' => 'All', 'whatsapp' => 'WhatsApp', 'instagram' => 'Instagram', 'meta' => 'Meta ads'] as $key => $label)
            <button type="button" data-channel="{{ $key }}" aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}">{{ $label }}</button>
        @endforeach
    </div>
    <div class="dash-inbox-list" data-list aria-label="Conversations" aria-busy="true">
        @foreach (range(1, 3) as $row)<div class="dash-skeleton-row"><i></i><span></span></div>@endforeach
    </div>
    <div class="dash-chat" data-chat hidden>
        <div class="dash-chat-head">
            <button type="button" class="dash-chat-back" data-chat-back aria-label="Back to conversations"><x-lucide name="arrow-left" size="18" /></button>
            <strong data-chat-name></strong><span data-chat-mode></span>
            <a data-chat-open href="{{ route('admin.whatsapp.whatsapp-inbox') }}">Open chat</a>
        </div>
        <div class="dash-messages" data-messages tabindex="0" role="log" aria-label="Messages"></div>
        @if ($canReply)
        <form class="dash-composer" data-composer>
            <p class="dash-composer-error" data-composer-error role="alert" hidden></p>
            <div class="dash-attachment" data-attachment hidden><x-lucide name="paperclip" size="15" /><span></span><button type="button" aria-label="Remove attachment"><x-lucide name="x" size="15" /></button></div>
            <div class="dash-emoji" data-emoji-panel hidden role="group" aria-label="Choose an emoji"></div>
            <input type="file" data-file accept="image/jpeg,image/png,image/webp,.pdf,.txt,.doc,.docx" hidden>
            <button type="button" class="dash-attach" data-attach aria-label="Attach a file" title="Attach a file"><x-lucide name="plus" size="20" /></button>
            <div class="dash-composer-field">
                <textarea rows="1" maxlength="4096" data-text placeholder="Type a message..." aria-label="Type a message"></textarea>
                <button type="button" data-emoji-toggle aria-label="Emoji" aria-expanded="false"><x-lucide name="smile" size="22" /></button>
            </div>
            <button type="submit" class="dash-send" aria-label="Send message"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3.4 20.4 21.6 12 3.4 3.6l-.1 6.6L15 12 3.3 13.8z"/></svg></button>
        </form>
        @else
        <p class="dash-readonly">Your role can read chats but not reply.</p>
        @endif
    </div>
</section>
