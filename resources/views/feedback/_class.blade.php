<div class="card"><h3>Class feedback &amp; support</h3>
  <p class="mut">Submit complaints, praise, feature requests, service enquiries or leave requests for this class.</p>
  <details><summary>Submit feedback</summary>@include('feedback._form', ['types' => $types, 'classroom' => $classroom])</details>
</div>
@include('feedback._list', ['types' => $types, 'tickets' => $tickets])
