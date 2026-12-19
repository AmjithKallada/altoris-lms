@extends('layouts.app')
@section('content')
<section class="platform-heading">
  <div><div class="section-kicker">PLATFORM</div><h2>Website content</h2><p class="sub">Manage public About and Contact pages.</p></div>
  <div class="platform-actions"><a class="btn alt" href="/about" target="_blank" rel="noopener">View About us ↗</a><a class="btn alt" href="/contact" target="_blank" rel="noopener">View Contact us ↗</a></div>
</section>
@if(session('ok'))<div class="card">{{ session('ok') }}</div>@endif
<form method="post" action="/super/website" enctype="multipart/form-data">@csrf
  <section class="card">
    <h3>About us</h3>
    @foreach(['about_title' => 'Page title', 'about_heading' => 'Section heading'] as $key => $label)
      <label class="f">{{ $label }}<input name="{{ $key }}" value="{{ old($key, $content[$key]) }}" maxlength="120" required @if($errors->has($key)) aria-invalid="true" @endif>
        @error($key)<span class="field-error" role="alert">{{ $message }}</span>@enderror
      </label>
    @endforeach
    @foreach(['about_intro' => 'Introduction', 'about_body' => 'About description', 'mission' => 'Mission'] as $key => $label)
      <label class="f">{{ $label }}<textarea name="{{ $key }}" rows="3" @required($key !== 'mission') @if($errors->has($key)) aria-invalid="true" @endif>{{ old($key, $content[$key]) }}</textarea>
        @error($key)<span class="field-error" role="alert">{{ $message }}</span>@enderror
      </label>
    @endforeach
  </section>
  <section class="card">
    <h3>Contact us</h3>
    @foreach(['contact_title' => 'Page title', 'contact_intro' => 'Introduction', 'contact_email' => 'Email', 'contact_phone' => 'Phone', 'contact_address' => 'Address', 'contact_hours' => 'Office hours'] as $key => $label)
      <label class="f">{{ $label }}<input name="{{ $key }}" type="{{ $key === 'contact_email' ? 'email' : 'text' }}" value="{{ old($key, $content[$key]) }}" @required(in_array($key, ['contact_title', 'contact_intro'])) @if($errors->has($key)) aria-invalid="true" @endif>
        @error($key)<span class="field-error" role="alert">{{ $message }}</span>@enderror
      </label>
    @endforeach
  </section>
  <section class="card">
    <h3>Team members</h3>
    <div id="teamMembers">
      @foreach(old('team', $content['team']) as $i => $member)
        <fieldset class="card team-member-editor" data-member>
          <div class="team-member-fields">
            <label class="f">Name<input name="team[{{ $i }}][name]" value="{{ $member['name'] ?? '' }}" maxlength="120" required @if($errors->has("team.$i.name")) aria-invalid="true" @endif>
              @error("team.$i.name")<span class="field-error" role="alert">{{ $message }}</span>@enderror
            </label>
            <label class="f">Role<input name="team[{{ $i }}][role]" value="{{ $member['role'] ?? '' }}" maxlength="120" required @if($errors->has("team.$i.role")) aria-invalid="true" @endif>
              @error("team.$i.role")<span class="field-error" role="alert">{{ $message }}</span>@enderror
            </label>
            <label class="f team-member-bio">Biography<textarea name="team[{{ $i }}][bio]" maxlength="1000" @if($errors->has("team.$i.bio")) aria-invalid="true" @endif>{{ $member['bio'] ?? '' }}</textarea>
              @error("team.$i.bio")<span class="field-error" role="alert">{{ $message }}</span>@enderror
            </label>
          </div>
          @php($savedMember = $content['team'][$i] ?? [])
          <div class="team-member-photo-control">
            @if(!empty($savedMember['image']))
              <img class="team-member-preview" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($savedMember['image']) }}" alt="Current photo of {{ $member['name'] ?? 'team member' }}" width="72" height="72">
            @endif
            <label class="f">Photo<input type="file" name="team[{{ $i }}][image]" accept="image/jpeg,image/png,image/webp" @if($errors->has("team.$i.image")) aria-invalid="true" @endif><small>JPEG, PNG or WebP; up to 5 MB.</small>
              @error("team.$i.image")<span class="field-error" role="alert">{{ $message }}</span>@enderror
            </label>
          </div>
          <div class="team-member-actions"><button type="button" class="alt" data-remove>Remove member</button></div>
        </fieldset>
      @endforeach
    </div>
    <button type="button" class="alt" id="addMember">Add team member</button>
    <template id="memberTemplate">
      <fieldset class="card team-member-editor" data-member>
        <div class="team-member-fields">
          <label class="f">Name<input data-field="name" maxlength="120" required></label>
          <label class="f">Role<input data-field="role" maxlength="120" required></label>
          <label class="f team-member-bio">Biography<textarea data-field="bio" maxlength="1000"></textarea></label>
        </div>
        <div class="team-member-photo-control">
          <label class="f">Photo<input type="file" data-field="image" accept="image/jpeg,image/png,image/webp"><small>JPEG, PNG or WebP; up to 5 MB.</small></label>
        </div>
        <div class="team-member-actions"><button type="button" class="alt" data-remove>Remove member</button></div>
      </fieldset>
    </template>
  </section>
  <button type="submit">Save website content</button>
</form>
<script>
const team = document.getElementById('teamMembers');
let memberIndex = Date.now();
document.getElementById('addMember').addEventListener('click', () => {
  if (team.querySelectorAll('[data-member]').length >= 50) return;
  const fragment = document.getElementById('memberTemplate').content.cloneNode(true);
  fragment.querySelectorAll('[data-field]').forEach(field => {
    field.name = 'team[' + memberIndex + '][' + field.dataset.field + ']';
  });
  memberIndex++;
  team.append(fragment);
});
team.addEventListener('click', event => {
  if (event.target.matches('[data-remove]')) event.target.closest('[data-member]').remove();
});
</script>
@endsection
