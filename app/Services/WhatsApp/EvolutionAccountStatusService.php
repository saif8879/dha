<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsappAccount;
use Illuminate\Support\Str;

class EvolutionAccountStatusService
{
    public function __construct(private readonly EvolutionApiGateway $evolution) {}

    public function refresh(WhatsappAccount $account): WhatsappAccount
    {
        if ($account->provider !== 'evolution' || ! config('services.evolution.enabled')) {
            return $account;
        }

        $payload = $this->evolution->connectionState($this->instanceName($account));

        return $this->applyProviderState($account, $this->stateFrom($payload));
    }

    public function updateFromWebhook(string $instance, array $data): ?WhatsappAccount
    {
        $account = WhatsappAccount::where('provider', 'evolution')
            ->where(fn ($query) => $query
                ->where('waba_id', $instance)
                ->orWhere('settings->instance_name', $instance))
            ->first();

        return $account ? $this->applyProviderState($account, $this->stateFrom($data)) : null;
    }

    public function applyProviderState(WhatsappAccount $account, string $providerState): WhatsappAccount
    {
        $connectedStates = ['open', 'connected', 'online'];
        $disconnectedStates = [
            'close',
            'closed',
            'disconnected',
            'logout',
            'logged_out',
            'loggedout',
            'not_logged',
            'notlogged',
        ];

        if (in_array($providerState, $connectedStates, true)) {
            $changes = [
                'connection_status' => 'connected',
                'connected_at' => $account->connected_at ?: now(),
                'disconnected_at' => null,
            ];
        } elseif (in_array($providerState, $disconnectedStates, true)) {
            $changes = [
                'connection_status' => 'disconnected',
                'disconnected_at' => $account->disconnected_at ?: now(),
            ];
        } else {
            return $account;
        }

        $account->fill($changes);
        if ($account->isDirty()) {
            $account->save();
        }

        return $account->fresh();
    }

    private function stateFrom(array $payload): string
    {
        foreach ([
            'instance.state',
            'instance.status',
            'state',
            'status',
            'data.instance.state',
            'data.instance.status',
            'data.state',
            'data.status',
        ] as $key) {
            $value = data_get($payload, $key);
            if (is_string($value) && $value !== '') {
                return Str::of($value)
                    ->lower()
                    ->replace(['-', ' '], '_')
                    ->toString();
            }
        }

        return '';
    }

    private function instanceName(WhatsappAccount $account): string
    {
        return (string) (data_get($account->settings, 'instance_name') ?: $account->waba_id);
    }
}
