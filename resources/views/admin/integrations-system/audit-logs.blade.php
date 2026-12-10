@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Security Audit & Activity Logs" 
    subtitle="Full audit trail of user logins, role modifications, lead exports, and API key edits with IP logging"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Security' => '#', 'Audit Logs' => '#']"
>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-shield-lock me-2"></i>Security Audit Log</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0 font-monospace small">
                <thead class="table-light">
                    <tr>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Action Performed</th>
                        <th>Target Model</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>10:45:12 AM</td>
                        <td>Amit Sharma (Owner)</td>
                        <td><span class="badge bg-primary">ROLE_UPDATE</span></td>
                        <td>User #42 assigned role 'Branch Manager'</td>
                        <td><code>192.168.1.104</code></td>
                    </tr>
                    <tr>
                        <td>09:30:00 AM</td>
                        <td>Amit Sharma (Owner)</td>
                        <td><span class="badge bg-info text-dark">DATA_EXPORT</span></td>
                        <td>Exported 242 Leads to CSV</td>
                        <td><code>192.168.1.104</code></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
