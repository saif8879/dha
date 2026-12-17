{{-- Quick lead form. It saves through the same form handler, checks and duplicate search as the full Add Lead page. --}}
@props(['sources', 'branches', 'branchId' => null])
<div class="modal fade" id="addLeadModal" tabindex="-1" aria-labelledby="addLeadTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" method="POST" action="{{ route('admin.leads.create-lead') }}" data-lead-form novalidate>
            @csrf
            <div class="modal-header">
                <div><h2 class="modal-title" id="addLeadTitle">Add Lead</h2><p class="dash-modal-note">Fields marked * are required.</p></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger" data-form-error role="alert" hidden></div>
                <div class="row g-3">
                    <div class="col-sm-6"><label class="form-label" for="qlFirst">First name *</label><input id="qlFirst" name="first_name" class="form-control" maxlength="100" autocomplete="off" required></div>
                    <div class="col-sm-6"><label class="form-label" for="qlLast">Last name</label><input id="qlLast" name="last_name" class="form-control" maxlength="100" autocomplete="off"></div>
                    <div class="col-4 col-sm-2"><label class="form-label" for="qlCountry">Code</label><input id="qlCountry" name="mobile_country_code" class="form-control" value="+91" maxlength="5" inputmode="tel"></div>
                    <div class="col-8 col-sm-4"><label class="form-label" for="qlMobile">Mobile *</label><input id="qlMobile" name="mobile" class="form-control" inputmode="numeric" maxlength="15" placeholder="10-digit number" autocomplete="off" required></div>
                    <div class="col-sm-6"><label class="form-label" for="qlEmail">Email</label><input id="qlEmail" type="email" name="email" class="form-control" maxlength="190" autocomplete="off"></div>
                    <div class="col-sm-4"><label class="form-label" for="qlSource">Source</label><select id="qlSource" name="source_id" class="form-select">
                        @unless ($sources->contains('code', 'manual'))<option value="">Manual</option>@endunless
                        @foreach ($sources as $source)<option value="{{ $source->id }}" @selected($source->code === 'manual')>{{ $source->name }}</option>@endforeach
                    </select></div>
                    {{-- The branch box is only shown to a business that has branches. --}}
                    @if ($branches->isNotEmpty())<div class="col-sm-4"><label class="form-label" for="qlBranch">Branch</label><select id="qlBranch" name="branch_id" class="form-select">
                        <option value="">All branches</option>
                        @foreach ($branches as $branch)<option value="{{ $branch->id }}" @selected((int) $branchId === (int) $branch->id)>{{ $branch->name }}</option>@endforeach
                    </select></div>@endif
                    <div class="col-sm-4"><label class="form-label" for="qlPriority">Priority</label><select id="qlPriority" name="priority" class="form-select">
                        @foreach (['LOW' => 'Low', 'NORMAL' => 'Normal', 'HIGH' => 'High', 'CRITICAL' => 'Critical'] as $value => $label)<option value="{{ $value }}" @selected($value === 'NORMAL')>{{ $label }}</option>@endforeach
                    </select></div>
                    <div class="col-12"><label class="form-label" for="qlNeed">Requirement *</label><textarea id="qlNeed" name="requirement" class="form-control" rows="3" maxlength="5000" placeholder="What is the customer looking for?" required></textarea></div>
                </div>
            </div>
            <div class="modal-footer">
                <a href="{{ route('admin.leads.create-lead') }}" class="me-auto">Open full form</a>
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" data-submit>Add Lead</button>
            </div>
        </form>
    </div>
</div>
