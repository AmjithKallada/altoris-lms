<?php
namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Services\WorkspaceAssistant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class WorkspaceAssistantController extends Controller {
  private function authorizeClass(?Classroom $classroom): void {
    if ($classroom) $classroom->authorizeView();
    else abort_unless(auth()->user()->isAdmin(), 403);
  }
  public function show(WorkspaceAssistant $assistant, ?Classroom $classroom = null) {
    $this->authorizeClass($classroom);
    $classes = $classroom ? collect([$classroom]) : Classroom::orderBy('name')->get();
    $suggestions = $assistant->suggestions($classes);
    return view('assistant.index', ['classroom' => $classroom, 'suggestions' => array_slice($suggestions, 0, 30),
      'suggestionCount' => count($suggestions), 'draftTypes' => WorkspaceAssistant::DRAFTS, 'aiConfigured' => $assistant->configured(),
      'classDrafts' => $classroom ? $assistant->classDrafts($classroom) : []]);
  }
  public function draft(Request $r, WorkspaceAssistant $assistant, ?Classroom $classroom = null) {
    $this->authorizeClass($classroom);
    $d = $r->validate(['type' => ['required', Rule::in(array_keys(WorkspaceAssistant::DRAFTS))],
      'context' => 'nullable|string|max:1000', 'mode' => 'required|in:template,ai',
      'consent' => 'required_if:mode,ai|accepted_if:mode,ai']);
    $context = trim($d['context'] ?? '');
    if ($d['mode'] === 'ai' && !$assistant->configured()) {
      $message = 'AI drafting is not configured. Choose a local template.';
      return $r->expectsJson() ? response()->json(['message' => $message], 503) : back()->withErrors(['mode' => $message])->withInput();
    }
    try {
      $draft = $d['mode'] === 'ai' ? $assistant->generate($d['type'], $context) : $assistant->template($d['type'], $context);
    } catch (Throwable $e) {
      $message = 'AI drafting is unavailable. Please try a local template.';
      return $r->expectsJson() ? response()->json(['message' => $message], 503) : back()->withErrors(['mode' => $message])->withInput();
    }
    return $r->expectsJson() ? response()->json(['draft' => $draft]) : back()->with('draft', $draft)->withInput();
  }
}
