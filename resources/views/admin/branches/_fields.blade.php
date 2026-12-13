{{-- Shared by the create and edit branch forms. Needs $employees; $branch and $address are empty for a new branch. --}}
<div class="row g-3">
    <div class="col-md-6"><label class="form-label fw-semibold small text-secondary" for="name">Branch name</label><input id="name" type="text" name="name" maxlength="190" class="form-control" value="{{ old('name', $branch->name ?? '') }}" required></div>
    <div class="col-md-6"><label class="form-label fw-semibold small text-secondary" for="code">Branch code</label><input id="code" type="text" class="form-control" value="{{ $branch->code ?? 'Generated automatically' }}" disabled></div>
    <div class="col-md-6"><label class="form-label fw-semibold small text-secondary" for="manager_user_id">Branch manager</label>
        <select id="manager_user_id" name="manager_user_id" class="form-select">
            <option value="">No manager yet</option>
            @foreach($employees as $employee)<option value="{{ $employee->id }}" @selected((string) old('manager_user_id', $branch->manager_user_id ?? '') === (string) $employee->id)>{{ $employee->name }}{{ $employee->role ? ' ('.$employee->role.')' : '' }}</option>@endforeach
        </select>
        <div class="form-text">The manager is added to this branch. Their access still depends on their role.</div>
    </div>
    <div class="col-md-6"><label class="form-label fw-semibold small text-secondary" for="phone">Phone</label><input id="phone" type="text" name="phone" class="form-control" inputmode="numeric" maxlength="10" value="{{ old('phone', $branch->phone ?? '') }}"></div>
    <div class="col-md-6"><label class="form-label fw-semibold small text-secondary" for="email">Branch email</label><input id="email" type="email" name="email" maxlength="190" class="form-control" value="{{ old('email', $branch->email ?? '') }}"></div>
    <div class="col-12"><h2 class="h6 fw-bold text-navy mt-2 mb-0">Address</h2></div>
    <div class="col-12"><label class="form-label fw-semibold small text-secondary" for="line1">Address line 1</label><input id="line1" type="text" name="line1" maxlength="255" class="form-control" value="{{ old('line1', $address->line1 ?? '') }}" placeholder="Shop or building, street"></div>
    <div class="col-12"><label class="form-label fw-semibold small text-secondary" for="line2">Address line 2</label><input id="line2" type="text" name="line2" maxlength="255" class="form-control" value="{{ old('line2', $address->line2 ?? '') }}" placeholder="Area, landmark"></div>
    <div class="col-md-4"><label class="form-label fw-semibold small text-secondary" for="city_name">City</label><input id="city_name" type="text" name="city_name" maxlength="150" class="form-control" value="{{ old('city_name', $address->city_name ?? '') }}"></div>
    <div class="col-md-4"><label class="form-label fw-semibold small text-secondary" for="state_name">State</label><input id="state_name" type="text" name="state_name" maxlength="150" class="form-control" value="{{ old('state_name', $address->state_name ?? '') }}"></div>
    <div class="col-md-4"><label class="form-label fw-semibold small text-secondary" for="postal_code">PIN code</label><input id="postal_code" type="text" name="postal_code" maxlength="6" inputmode="numeric" class="form-control" value="{{ old('postal_code', $address->postal_code ?? '') }}"></div>
</div>
