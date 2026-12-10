<p>{{ $event }}</p>

<p>
    <!-- <strong>Bank / ATM ID:</strong> -->
    <strong>{{ $call->atm->bank->name }} - {{ $call->atm->terminal_id }}</strong><br>
    <strong>Fault description:</strong> {{ $call->fault_description }}<br>
    <strong>Priority:</strong> {{ ucfirst($call->priority) }}<br>
    <strong>Engineer assigned:</strong> {{ $call->engineer?->name ?? 'Unassigned' }}
</p>

@if ($previousEngineer)
    <p><strong>Previously assigned engineer:</strong> {{ $previousEngineer }}</p>
@endif

@if ($call->sla_breach_at)
    <p><strong>SLA deadline:</strong> {{ $call->sla_breach_at->format('Y-m-d H:i T') }}</p>
@endif
