<div class="picker">
  <label>Find institution<input class="school-query" type="search" placeholder="Type a name to search" maxlength="120" autocomplete="off"></label>
  <label>Institution
    <select name="school_id" class="school-select" required>
      <option value="">Select an institution</option>
      @php($selectedSchool = is_numeric(old('school_id')) ? \App\Models\School::find(old('school_id')) : null)
      @if($selectedSchool && !$schools->contains('id', $selectedSchool->id))<option value="{{ $selectedSchool->id }}" selected>{{ $selectedSchool->name }} · #{{ $selectedSchool->id }}</option>@endif
      @foreach($schools as $school)<option value="{{ $school->id }}" @selected(old('school_id') == $school->id)>{{ $school->name }} · #{{ $school->id }}</option>@endforeach
    </select>
  </label>
  <small class="picker-status" aria-live="polite"></small>
</div>
@push('scripts')<script src="/js/company-picker.js?v=1" defer></script>@endpush
