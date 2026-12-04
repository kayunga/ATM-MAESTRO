{{ $eventTitle }}

Call: #{{ $call->id }}
ATM: {{ $call->atm->bank->name }} - {{ $call->atm->terminal_id }}
Fault: {{ $call->fault_description }}
Priority: {{ ucfirst($call->priority) }}
Engineer assigned: {{ $call->engineer?->name ?? 'Unassigned' }}
Status: {{ ucfirst(str_replace('_', ' ', $call->status)) }}
SLA deadline: {{ $call->sla_breach_at?->toDayDateTimeString() ?? 'Not set' }}
